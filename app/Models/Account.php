<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\RecordsActivity;
use App\Services\Ledger;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Chart of accounts. Group accounts only hold children; postings go to
 * leaf accounts. 'kind' marks the accounts automatic postings look for
 * (cash, bank, receivable, sales, cogs, vat_output...).
 */
#[Fillable(['company_id', 'parent_id', 'code', 'name', 'type', 'kind', 'is_group', 'bank_name', 'account_number', 'bank_branch', 'opening_debit', 'opening_credit', 'opening_date', 'is_active'])]
class Account extends Model
{
    use BelongsToCompany, RecordsActivity, SoftDeletes;

    public const TYPES = ['asset' => 'Asset', 'liability' => 'Liability', 'equity' => 'Equity', 'income' => 'Income', 'expense' => 'Expense'];

    /** Money accounts people pay from or into. */
    public const MONEY_KINDS = ['cash', 'bank', 'mobile'];

    public const KINDS = [
        'cash' => 'Cash in hand', 'bank' => 'Bank account', 'mobile' => 'Mobile banking',
        'receivable' => 'Customer receivable', 'payable' => 'Supplier payable',
        'inventory' => 'Inventory', 'vat_input' => 'VAT input', 'vat_output' => 'VAT payable',
        'employee_advance' => 'Employee advance', 'salary_payable' => 'Salary payable',
        'sales' => 'Sales', 'sales_return' => 'Sales returns', 'sales_discount' => 'Sales discount', 'other_income' => 'Other income', 'exchange_gain' => 'Exchange gain or loss',
        'cogs' => 'Cost of goods sold', 'purchase_discount' => 'Purchase discount', 'freight' => 'Freight and transport', 'customs' => 'Customs and clearing',
        'stock_loss' => 'Stock loss and damage', 'commission' => 'Sales commission', 'salary' => 'Salary', 'expense' => 'Expense',
        'opening_equity' => 'Opening balance equity', 'capital' => 'Capital', 'retained' => 'Retained earnings',
    ];

    protected function casts(): array
    {
        return [
            'is_group' => 'boolean',
            'is_system' => 'boolean',
            'is_active' => 'boolean',
            'opening_debit' => 'decimal:2',
            'opening_credit' => 'decimal:2',
            'opening_date' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (self $account) {
            if ($account->wasRecentlyCreated || $account->wasChanged(['opening_debit', 'opening_credit', 'opening_date'])) {
                app(Ledger::class)->postAccountOpening($account);
            }
        });
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Account::class, 'parent_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(JournalLine::class);
    }

    public function scopePostable(Builder $query): void
    {
        $query->where('is_group', false)->where('is_active', true);
    }

    public function scopeMoney(Builder $query): void
    {
        $query->postable()->whereIn('kind', self::MONEY_KINDS);
    }

    /** Debit-normal for assets and expenses, credit-normal for the rest. */
    public function isDebitNormal(): bool
    {
        return in_array($this->type, ['asset', 'expense'], true);
    }

    /** Balance in the account's normal direction, up to a date. */
    public function balance(?string $until = null, ?string $from = null): float
    {
        $sum = JournalLine::query()
            ->where('account_id', $this->id)
            ->whereHas('entry', fn ($q) => $q
                ->when($from, fn ($q) => $q->whereDate('date', '>=', $from))
                ->when($until, fn ($q) => $q->whereDate('date', '<=', $until)))
            ->selectRaw('COALESCE(SUM(debit - credit), 0) as bal')
            ->value('bal');

        return round($this->isDebitNormal() ? (float) $sum : -(float) $sum, 2);
    }

    public function getLabelAttribute(): string
    {
        return $this->code.' '.$this->name;
    }

    /** @return array<int, string> leaf accounts, optionally of some types */
    public static function options(array $types = []): array
    {
        return static::postable()->when($types, fn ($q) => $q->whereIn('type', $types))->orderBy('code')->get(['id', 'code', 'name'])
            ->mapWithKeys(fn ($a) => [$a->id => $a->code.' '.$a->name])->all();
    }

    public static function moneyOptions(): array
    {
        return static::money()->orderBy('code')->get(['id', 'code', 'name'])->mapWithKeys(fn ($a) => [$a->id => $a->name])->all();
    }

    public static function expenseOptions(): array
    {
        return static::options(['expense']);
    }

    public static function incomeOptions(): array
    {
        return static::options(['income']);
    }

    public static function groupOptions(): array
    {
        return static::where('is_group', true)->orderBy('code')->get(['id', 'code', 'name'])->mapWithKeys(fn ($a) => [$a->id => $a->code.' '.$a->name])->all();
    }

    public function activityName(): string
    {
        return $this->code.' '.$this->name;
    }
}
