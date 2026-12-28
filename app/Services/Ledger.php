<?php

namespace App\Services;

use App\Enums\DocumentType;
use App\Models\Account;
use App\Models\FinancialYear;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Support\CompanyContext;
use App\Support\DocumentNumber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Double entry book keeping. Every posting is a voucher whose debits equal its
 * credits, in the company base currency. Automatic vouchers point at their
 * source (a document, payment, expense, stock entry...) so they can be
 * replaced or reversed when the source changes.
 *
 * Lines name an account by id or by kind ('receivable', 'sales', ...).
 * Party lines carry party => [type, id] so customer and supplier balances
 * come straight from the ledger.
 */
class Ledger
{
    /** @var array<string, int> */
    protected array $kindCache = [];

    public const VOUCHER_NUMBERS = [
        'journal' => DocumentType::JournalVoucher,
        'payment' => DocumentType::PaymentVoucher,
        'receipt' => DocumentType::ReceiptVoucher,
        'contra' => DocumentType::ContraVoucher,
        'debit' => DocumentType::PaymentVoucher,
        'credit' => DocumentType::ReceiptVoucher,
        'system' => DocumentType::JournalVoucher,
    ];

    public function accountId(string $kind): int
    {
        $key = CompanyContext::id().':'.$kind;

        return $this->kindCache[$key] ??= Account::where('kind', $kind)->where('is_group', false)->orderBy('id')->value('id')
            ?? throw new RuntimeException("No account of kind \"$kind\" in this company. Add one in the chart of accounts.");
    }

    /**
     * @param  array{date: mixed, type?: string, narration?: string, branch_id?: ?int, source?: ?Model, number?: string}  $header
     * @param  list<array{account?: int, kind?: string, debit?: float, credit?: float, party?: array{0: string, 1: int}|null, memo?: string}>  $lines
     */
    public function post(array $header, array $lines): ?JournalEntry
    {
        $rows = [];
        foreach ($lines as $line) {
            $debit = round((float) ($line['debit'] ?? 0), 2);
            $credit = round((float) ($line['credit'] ?? 0), 2);
            if ($debit == 0.0 && $credit == 0.0) {
                continue;
            }
            // A negative amount on one side is a positive amount on the other.
            if ($debit < 0 || $credit < 0) {
                [$debit, $credit] = [max(0, $debit) + max(0, -$credit), max(0, $credit) + max(0, -$debit)];
            }
            $rows[] = [
                'account_id' => $line['account'] ?? $this->accountId($line['kind']),
                'party_type' => $line['party'][0] ?? null,
                'party_id' => $line['party'][1] ?? null,
                'debit' => $debit,
                'credit' => $credit,
                'memo' => isset($line['memo']) ? mb_substr($line['memo'], 0, 255) : null,
            ];
        }

        if ($rows === []) {
            return null;
        }

        $debits = round(array_sum(array_column($rows, 'debit')), 2);
        $credits = round(array_sum(array_column($rows, 'credit')), 2);
        if (abs($debits - $credits) > 0.009) {
            throw ValidationException::withMessages(['lines' => 'Debits ('.number_format($debits, 2).') and credits ('.number_format($credits, 2).') must be equal.']);
        }

        return DB::transaction(function () use ($header, $rows) {
            $type = $header['type'] ?? 'system';
            $date = Carbon::parse($header['date']);
            $this->guardClosedYear($date);

            $entry = JournalEntry::create([
                'branch_id' => $header['branch_id'] ?? null,
                'number' => $header['number'] ?? DocumentNumber::next(self::VOUCHER_NUMBERS[$type], $date),
                'date' => $date,
                'type' => $type,
                'narration' => isset($header['narration']) ? mb_substr($header['narration'], 0, 255) : null,
                'source_type' => isset($header['source']) ? $header['source']->getMorphClass() : null,
                'source_id' => isset($header['source']) ? $header['source']->getKey() : null,
                'created_by' => auth()->id(),
            ]);
            foreach ($rows as $row) {
                $entry->lines()->create($row + ['company_id' => $entry->company_id]);
            }

            return $entry;
        });
    }

    /** Remove the automatic vouchers of a source (soft delete keeps the history). */
    public function removeFor(Model $source, ?string $narrationLike = null): void
    {
        JournalEntry::where('source_type', $source->getMorphClass())
            ->where('source_id', $source->getKey())
            ->when($narrationLike, fn ($q) => $q->where('narration', 'like', $narrationLike.'%'))
            ->get()
            ->each->delete();
    }

    /** Re-post the opening voucher of a customer or supplier. */
    public function postPartyOpening(Model $party): void
    {
        $this->removeFor($party, 'Opening balance');
        $amount = round((float) $party->opening_balance, 2);
        if ($amount == 0.0) {
            return;
        }

        $type = $party->partyType();
        $control = $type === 'customer' ? 'receivable' : 'payable';
        $partyDebit = $type === 'customer' ? $amount : -$amount;

        $this->post([
            'date' => $party->opening_date ?? today(),
            'narration' => 'Opening balance: '.$party->company_name,
            'source' => $party,
        ], [
            ['kind' => $control, 'debit' => $partyDebit, 'party' => [$type, $party->id]],
            ['kind' => 'opening_equity', 'credit' => $partyDebit],
        ]);
    }

    /** Re-post the opening voucher of an account (cash in hand, bank balance on day one...). */
    public function postAccountOpening(Account $account): void
    {
        if ($account->kind === 'opening_equity' || $account->is_group) {
            return;
        }
        $this->removeFor($account, 'Opening balance');
        $net = round((float) $account->opening_debit - (float) $account->opening_credit, 2);
        if ($net == 0.0) {
            return;
        }

        $this->post([
            'date' => $account->opening_date ?? today(),
            'narration' => 'Opening balance: '.$account->name,
            'source' => $account,
        ], [
            ['account' => $account->id, 'debit' => $net],
            ['kind' => 'opening_equity', 'credit' => $net],
        ]);
    }

    /** Balance of an account kind across the company (normal direction of its type). */
    public function kindBalance(string $kind, ?string $until = null): float
    {
        $accounts = Account::where('kind', $kind)->get(['id', 'type']);
        if ($accounts->isEmpty()) {
            return 0.0;
        }
        $sum = (float) JournalLine::whereIn('account_id', $accounts->pluck('id'))
            ->whereHas('entry', fn ($q) => $q->when($until, fn ($q) => $q->whereDate('date', '<=', $until)))
            ->sum(DB::raw('debit - credit'));

        return round(in_array($accounts->first()->type, ['asset', 'expense'], true) ? $sum : -$sum, 2);
    }

    protected function guardClosedYear($date): void
    {
        $closed = FinancialYear::where('is_closed', true)
            ->whereDate('starts_on', '<=', $date)->whereDate('ends_on', '>=', $date)->exists();
        if ($closed) {
            throw ValidationException::withMessages(['date' => 'That date is in a closed financial year. Pick a date in an open year.']);
        }
    }
}
