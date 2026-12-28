<?php

namespace App\Services;

use App\Models\Document;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Customer collections and supplier payments.
 *
 * receive: Dr cash/bank, Cr receivable (customer)
 * pay:     Dr payable (supplier), Cr cash/bank
 *
 * Allocations set the payment against invoices; whatever is left is an
 * advance and shows as a negative balance on the party.
 */
class PaymentPosting
{
    public function __construct(protected Ledger $ledger) {}

    /**
     * @param  array<int, float>  $allocations  document id => amount
     */
    public function record(Payment $payment, array $allocations = []): Payment
    {
        return DB::transaction(function () use ($payment, $allocations) {
            $payment->save();

            $allocated = 0.0;
            foreach ($allocations as $documentId => $amount) {
                $amount = round((float) $amount, 2);
                if ($amount <= 0) {
                    continue;
                }
                $document = Document::whereKey($documentId)->lockForUpdate()->firstOrFail();
                $this->guardAllocation($payment, $document, $amount);
                $payment->allocations()->create(['document_id' => $document->id, 'amount' => $amount]);
                $allocated += $amount;
                $this->syncPaid($document);
            }
            if ($allocated - (float) $payment->amount > 0.009) {
                throw ValidationException::withMessages(['amount' => 'The amounts set against invoices are more than the payment.']);
            }

            $this->post($payment);

            return $payment;
        });
    }

    public function post(Payment $payment): void
    {
        $this->ledger->removeFor($payment);
        $base = round((float) $payment->amount * (float) $payment->exchange_rate, 2);
        $receive = $payment->direction === 'receive';
        $party = $receive ? ['customer', $payment->customer_id] : ['supplier', $payment->supplier_id];
        $name = $receive ? $payment->customer?->company_name : $payment->supplier?->company_name;

        $this->ledger->post([
            'date' => $payment->date,
            'type' => $receive ? 'receipt' : 'payment',
            'number' => $payment->number,
            'branch_id' => $payment->branch_id,
            'narration' => ($receive ? 'Received from ' : 'Paid to ').$name.($payment->reference ? ', ref '.$payment->reference : ''),
            'source' => $payment,
        ], $receive ? [
            ['account' => $payment->account_id, 'debit' => $base],
            ['kind' => 'receivable', 'credit' => $base, 'party' => $party],
        ] : [
            ['kind' => 'payable', 'debit' => $base, 'party' => $party],
            ['account' => $payment->account_id, 'credit' => $base],
        ]);
    }

    /** Delete a payment: its voucher goes, invoices get their due back. */
    public function delete(Payment $payment): void
    {
        DB::transaction(function () use ($payment) {
            $documents = $payment->allocations()->pluck('document_id');
            $payment->allocations()->delete();
            $this->ledger->removeFor($payment);
            $payment->delete();
            Document::whereIn('id', $documents)->get()->each(fn ($d) => $this->syncPaid($d));
        });
    }

    /** Recount paid_total and payment_status from allocations. */
    public function syncPaid(Document $document): void
    {
        $paid = round((float) $document->allocations()
            ->whereHas('payment')
            ->sum('amount'), 2);
        $status = $paid <= 0 ? 'unpaid' : ($paid + 0.009 >= (float) $document->total ? 'paid' : 'partial');
        $document->forceFill(['paid_total' => $paid, 'payment_status' => $status])->saveQuietly();
    }

    protected function guardAllocation(Payment $payment, Document $document, float $amount): void
    {
        $partyColumn = $payment->direction === 'receive' ? 'customer_id' : 'supplier_id';
        if ((int) $document->{$partyColumn} !== (int) $payment->{$partyColumn} || ! $document->info()['money'] || ! $document->isLive()) {
            throw ValidationException::withMessages(['allocations' => $document->number.' is not an open invoice of this party.']);
        }
        if ($amount - $document->due() > 0.009) {
            throw ValidationException::withMessages(['allocations' => $document->number.' has only '.number_format($document->due(), 2).' due.']);
        }
    }
}
