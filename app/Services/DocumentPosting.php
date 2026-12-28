<?php

namespace App\Services;

use App\Enums\DocumentType;
use App\Models\Account;
use App\Models\Customer;
use App\Models\Document;
use App\Models\DocumentLine;
use App\Models\Payment;
use App\Models\Product;
use App\Support\DocumentNumber;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Saving, confirming, approving and cancelling trade documents.
 *
 * Amounts on a document are in its own currency; vouchers are in the company
 * base currency (amount x exchange_rate). Purchase receipts carry a landed
 * unit cost: line value after discounts plus freight, other and customs
 * costs spread by value.
 *
 * Postings
 *   purchase_receive  stock in            Dr inventory        Cr goods received not invoiced
 *   purchase_invoice  stock in (direct)   Dr inventory or GRNI + VAT input   Cr payable
 *   purchase_return   stock out           Dr payable          Cr inventory + VAT input
 *   delivery_challan  stock out           Dr COGS             Cr inventory
 *   sales_invoice /   stock out (direct)  Dr receivable + discount   Cr sales + VAT + other income
 *   commercial_invoice                    Dr COGS Cr inventory when stock moves; commission Dr expense Cr payable
 *   sales_return      stock in            Dr sales returns + VAT   Cr receivable; Dr inventory Cr COGS
 */
class DocumentPosting
{
    /** Parents whose status follows how much of them has been used. */
    protected const TRACKED_PARENTS = ['purchase_requisition', 'supplier_quotation', 'purchase_order', 'sales_quotation', 'sales_order', 'proforma_invoice'];

    public function __construct(protected Ledger $ledger, protected Stock $stock, protected PaymentPosting $payments) {}

    /**
     * Save a draft (new or existing) with its lines and recomputed totals.
     *
     * @param  list<array<string, mixed>>  $lines
     */
    public function saveDraft(Document $document, array $data, array $lines): Document
    {
        abort_unless(! $document->exists || $document->isDraft(), 422, 'Only drafts can be changed.');

        return DB::transaction(function () use ($document, $data, $lines) {
            $document->fill($data);
            $document->status = 'draft';
            if (! $document->exists) {
                $document->number = DocumentNumber::next($document->numberType(), $document->date);
                $document->created_by = auth()->id();
            }
            $this->computeTotals($document, $lines);
            $document->save();

            $document->lines()->delete();
            foreach (array_values($lines) as $i => $line) {
                $document->lines()->create($line + ['sort' => $i]);
            }

            return $document->load('lines.product');
        });
    }

    /** @param list<array<string, mixed>> $lines (passed by reference: line_total is filled in) */
    public function computeTotals(Document $document, array &$lines): void
    {
        $subtotal = 0.0;
        $tax = 0.0;
        foreach ($lines as &$line) {
            $gross = (float) $line['qty'] * (float) $line['unit_price'];
            $net = round($gross * (1 - (float) ($line['discount_percent'] ?? 0) / 100), 2);
            $line['line_total'] = $net;
            $subtotal += $net;
            $tax += $net * (float) ($line['tax_percent'] ?? 0) / 100;
        }
        unset($line);

        $discountShare = (float) $document->discount_percent / 100;
        $document->subtotal = round($subtotal, 2);
        $document->discount_total = round($subtotal * $discountShare, 2);
        $document->tax_total = round($tax * (1 - $discountShare), 2);
        $document->total = round($document->subtotal - $document->discount_total + $document->tax_total
            + (float) $document->freight + (float) $document->other_cost + (float) $document->customs_cost, 2);
        $document->commission_amount = round(($document->subtotal - $document->discount_total) * (float) $document->exchange_rate * (float) $document->commission_percent / 100, 2);
    }

    /**
     * Confirm a draft: number stays, stock and books are posted, parents are
     * updated. Documents that need approval wait unless the person may approve.
     */
    public function confirm(Document $document, ?array $paidNow = null): Document
    {
        abort_unless($document->isDraft(), 422, 'This document is already confirmed.');
        $info = $document->info();

        return DB::transaction(function () use ($document, $info, $paidNow) {
            $document->load('lines.product', 'lines.sourceLine');
            if ($document->lines->isEmpty()) {
                throw ValidationException::withMessages(['lines' => 'Add at least one item before confirming.']);
            }

            $module = DocumentPolicyMap::module($document->type);
            if ($info['approval'] && ! auth()->user()?->canDo($module, 'approve')) {
                $document->forceFill(['status' => 'pending'])->save();

                return $document;
            }

            $this->checkCreditLimit($document);
            $this->apply($document);

            if ($paidNow && (float) ($paidNow['amount'] ?? 0) > 0 && $info['money']) {
                $this->payNow($document, (int) $paidNow['account_id'], (float) $paidNow['amount']);
            }

            return $document->refresh();
        });
    }

    public function approve(Document $document): Document
    {
        abort_unless($document->status === 'pending', 422, 'Only documents waiting for approval can be approved.');

        return DB::transaction(function () use ($document) {
            $document->load('lines.product', 'lines.sourceLine');
            $this->apply($document);
            $document->forceFill(['approved_by' => auth()->id(), 'approved_at' => now()])->save();

            return $document;
        });
    }

    /** Undo a confirmed document. Payments and later documents must go first. */
    public function cancel(Document $document): Document
    {
        abort_if($document->status === 'cancelled', 422, 'Already cancelled.');

        return DB::transaction(function () use ($document) {
            if ($document->allocations()->whereHas('payment')->exists()) {
                throw ValidationException::withMessages(['status' => 'Payments are set against this document. Delete or move them first.']);
            }
            $later = $document->children()->whereNotIn('status', ['draft', 'cancelled'])->pluck('number');
            if ($later->isNotEmpty()) {
                throw ValidationException::withMessages(['status' => 'Cancel '.$later->implode(', ').' first; they were made from this document.']);
            }

            if ($document->isLive()) {
                $this->stock->reverse($document);
                $this->ledger->removeFor($document);
                $this->releaseSources($document);
            }

            $document->forceFill(['status' => 'cancelled', 'cancelled_at' => now()])->save();

            return $document;
        });
    }

    /** Stock, books and parents, for a document that is now live. */
    protected function apply(Document $document): void
    {
        $info = $document->info();
        $costTotal = 0.0;

        if ($info['stock'] && $document->moves_stock) {
            $costTotal = $this->moveStock($document, $info['stock']);
        }

        $document->cost_total = in_array($document->type, ['sales_invoice', 'commercial_invoice', 'delivery_challan'], true) && ! $document->moves_stock
            ? $this->costFromSources($document)
            : $costTotal;

        $document->status = match (true) {
            in_array($document->type, self::TRACKED_PARENTS, true) => 'approved',
            default => 'completed',
        };
        $document->payment_status = $info['money'] ? 'unpaid' : null;
        $document->save();

        $this->postBooks($document, $costTotal);
        $this->consumeSources($document);
    }

    /** @return float cost in base currency of what moved */
    protected function moveStock(Document $document, string $direction): float
    {
        if (! $document->warehouse_id) {
            throw ValidationException::withMessages(['warehouse_id' => 'Pick the warehouse the goods go to or come from.']);
        }
        $landed = $direction === 'in' && in_array($document->type, ['purchase_receive', 'purchase_invoice'], true) ? $this->landedCosts($document) : [];
        $total = 0.0;

        foreach ($document->lines as $line) {
            $qty = (float) $line->qty;
            $unitCost = match (true) {
                isset($landed[$line->id]) => $landed[$line->id],
                $document->type === 'sales_return' => (float) ($line->sourceLine?->unit_cost ?: $line->product->avg_cost),
                default => (float) $line->product->avg_cost,
            };

            $this->stock->move([
                'branch_id' => $document->branch_id,
                'warehouse_id' => $document->warehouse_id,
                'product_id' => $line->product_id,
                'variant_id' => $line->variant_id,
                'rack_id' => $line->rack_id,
                'batch_no' => $line->batch_no,
                'expiry_date' => $line->expiry_date,
                'date' => $document->date,
                'type' => Stock::forDocument($document),
                'qty' => $direction === 'in' ? $qty : -$qty,
                'unit_cost' => $unitCost,
                'update_cost' => $document->type !== 'sales_return',
                'note' => $document->info()['label'].' '.$document->number,
            ], $document);

            $line->forceFill(['unit_cost' => round($unitCost, 4)])->save();
            $total += $qty * $unitCost;
        }

        return round($total, 2);
    }

    /** @return array<int, float> line id => landed unit cost in base currency */
    protected function landedCosts(Document $document): array
    {
        $rate = (float) $document->exchange_rate;
        $subtotal = max(0.01, (float) $document->subtotal);
        $extras = (float) $document->freight + (float) $document->other_cost + (float) $document->customs_cost;
        $discountShare = (float) $document->discount_percent / 100;
        $out = [];
        foreach ($document->lines as $line) {
            $net = (float) $line->line_total * (1 - $discountShare);
            $share = (float) $line->line_total / $subtotal * $extras;
            $out[$line->id] = (float) $line->qty > 0 ? round(($net + $share) * $rate / (float) $line->qty, 4) : 0.0;
        }

        return $out;
    }

    /** Cost of goods already taken out by the challans an invoice was made from. */
    protected function costFromSources(Document $document): float
    {
        return round($document->lines->sum(fn (DocumentLine $l) => (float) $l->qty * (float) ($l->sourceLine?->unit_cost ?: $l->product->avg_cost)), 2);
    }

    protected function postBooks(Document $document, float $stockCost): void
    {
        $r = (float) $document->exchange_rate;
        $net = round(((float) $document->subtotal - (float) $document->discount_total) * $r, 2);
        $gross = round((float) $document->subtotal * $r, 2);
        $discount = round((float) $document->discount_total * $r, 2);
        $tax = round((float) $document->tax_total * $r, 2);
        $charges = round(((float) $document->freight + (float) $document->other_cost) * $r, 2);
        $customs = round((float) $document->customs_cost * $r, 2);
        $total = round((float) $document->total * $r, 2);
        $customer = ['customer', $document->customer_id];
        $supplier = ['supplier', $document->supplier_id];
        $header = ['date' => $document->date, 'branch_id' => $document->branch_id, 'source' => $document,
            'narration' => $document->info()['label'].' '.$document->number.($document->party() ? ', '.$document->party()->company_name : '')];

        $lines = match ($document->type) {
            'purchase_receive' => [
                ['kind' => 'inventory', 'debit' => $stockCost],
                ['kind' => 'grni', 'credit' => $stockCost],
            ],
            'purchase_invoice' => [
                ['kind' => $document->moves_stock ? 'inventory' : 'grni', 'debit' => $net],
                ['kind' => 'inventory', 'debit' => $charges + $customs],
                ['kind' => 'vat_input', 'debit' => $tax],
                ['kind' => 'payable', 'credit' => $total, 'party' => $supplier],
            ],
            'purchase_return' => [
                ['kind' => 'payable', 'debit' => $total, 'party' => $supplier],
                ['kind' => 'inventory', 'credit' => $total - $tax],
                ['kind' => 'vat_input', 'credit' => $tax],
            ],
            'delivery_challan' => [
                ['kind' => 'cogs', 'debit' => $stockCost],
                ['kind' => 'inventory', 'credit' => $stockCost],
            ],
            'sales_invoice', 'commercial_invoice' => array_merge([
                ['kind' => 'receivable', 'debit' => $total, 'party' => $customer],
                ['kind' => 'sales_discount', 'debit' => $discount],
                ['kind' => 'sales', 'credit' => $gross],
                ['kind' => 'vat_output', 'credit' => $tax],
                ['kind' => 'other_income', 'credit' => $total - $net - $tax],
            ], $document->moves_stock ? [
                ['kind' => 'cogs', 'debit' => $stockCost],
                ['kind' => 'inventory', 'credit' => $stockCost],
            ] : [], (float) $document->commission_amount > 0 ? [
                ['kind' => 'commission', 'debit' => $document->commission_amount, 'memo' => 'Commission'],
                ['kind' => 'salary_payable', 'credit' => $document->commission_amount, 'memo' => 'Commission'],
            ] : []),
            'sales_return' => [
                ['kind' => 'sales_return', 'debit' => $total - $tax],
                ['kind' => 'vat_output', 'debit' => $tax],
                ['kind' => 'receivable', 'credit' => $total, 'party' => $customer],
                ['kind' => 'inventory', 'debit' => $stockCost],
                ['kind' => 'cogs', 'credit' => $stockCost],
            ],
            default => [],
        };

        if ($lines) {
            $this->ledger->post($header, $lines);
        }
    }

    /** Count what this document used up on the lines it was made from. */
    protected function consumeSources(Document $document): void
    {
        foreach ($document->lines as $line) {
            if ($line->source_line_id) {
                DocumentLine::whereKey($line->source_line_id)->increment('done_qty', (float) $line->qty);
            }
        }
        $this->refreshParent($document);
    }

    protected function releaseSources(Document $document): void
    {
        foreach ($document->lines()->get() as $line) {
            if ($line->source_line_id) {
                DocumentLine::whereKey($line->source_line_id)->decrement('done_qty', (float) $line->qty);
            }
        }
        $this->refreshParent($document);
    }

    protected function refreshParent(Document $document): void
    {
        $parent = $document->parent_id ? Document::with('lines')->find($document->parent_id) : null;
        if (! $parent || ! in_array($parent->type, self::TRACKED_PARENTS, true) || ! $parent->isLive()) {
            return;
        }
        $remaining = $parent->lines->sum(fn ($l) => $l->remainingQty());
        $used = $parent->lines->sum(fn ($l) => (float) $l->done_qty);
        $parent->forceFill(['status' => $remaining <= 0.0005 ? 'completed' : ($used > 0 ? 'partial' : 'approved')])->save();
    }

    protected function checkCreditLimit(Document $document): void
    {
        if (! in_array($document->type, ['sales_invoice', 'commercial_invoice'], true) || $document->sale_type === 'cash' || ! $document->customer) {
            return;
        }
        $left = $document->customer->creditLeft();
        if ($left !== null && $document->baseTotal() > $left && ! auth()->user()?->canDo('sales', 'approve')) {
            throw ValidationException::withMessages(['customer_id' => $document->customer->company_name.' has only '.money($left).' credit left. A manager with approval rights must confirm this invoice.']);
        }
    }

    /** Cash sale or a payment made on the spot: a payment set against this invoice. */
    protected function payNow(Document $document, int $accountId, float $amount): void
    {
        abort_unless(Account::money()->whereKey($accountId)->exists(), 422, 'Pick a cash, bank or mobile account.');
        if ($amount - $document->due() > 0.009) {
            throw ValidationException::withMessages(['paid_amount' => 'Paid now cannot be more than the invoice total.']);
        }
        $receive = $document->info()['side'] === 'sales';

        $payment = new Payment([
            'branch_id' => $document->branch_id,
            'number' => DocumentNumber::next($receive ? DocumentType::ReceiptVoucher : DocumentType::PaymentVoucher, $document->date),
            'direction' => $receive ? 'receive' : 'pay',
            'date' => $document->date,
            'customer_id' => $receive ? $document->customer_id : null,
            'supplier_id' => $receive ? null : $document->supplier_id,
            'account_id' => $accountId,
            'amount' => round($amount, 2),
            'currency' => $document->currency,
            'exchange_rate' => $document->exchange_rate,
            'method' => 'cash',
            'reference' => $document->number,
            'created_by' => auth()->id(),
        ]);
        $this->payments->record($payment, [$document->id => round($amount, 2)]);
    }

    /** Lines to copy into a new document made from $source. */
    public function linesFrom(Document $source, string $targetType): array
    {
        $partial = Document::meta($targetType)['partial_of'] === $source->type
            || ($targetType === 'sales_invoice' && $source->type === 'sales_order')
            || ($targetType === 'purchase_invoice' && $source->type === 'purchase_order');

        return $source->lines->map(function (DocumentLine $line) use ($partial) {
            $qty = $partial ? $line->remainingQty() : (float) $line->qty;

            return $qty <= 0 ? null : [
                'product_id' => $line->product_id,
                'variant_id' => $line->variant_id,
                'source_line_id' => $line->id,
                'description' => $line->description,
                'qty' => $qty,
                'unit_price' => (float) $line->unit_price,
                'discount_percent' => (float) $line->discount_percent,
                'tax_percent' => (float) $line->tax_percent,
                'batch_no' => $line->batch_no,
                'expiry_date' => $line->expiry_date?->format('Y-m-d'),
                'cartons' => $line->cartons,
                'net_weight' => $line->net_weight,
                'gross_weight' => $line->gross_weight,
            ];
        })->filter()->values()->all();
    }

    /** Which product price a new line starts with. */
    public static function defaultPrice(Product $product, string $side, ?Customer $customer, ?string $channel): float
    {
        return $side === 'purchase' ? (float) $product->purchase_price : $product->priceFor($customer, $channel === 'retail' ? 'retail' : 'wholesale');
    }
}
