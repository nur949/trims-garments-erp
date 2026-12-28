<?php

namespace App\Models;

use App\Enums\DocumentType;
use App\Models\Concerns\BelongsToBranch;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Every purchase, sales and export paper with item lines: requisition,
 * supplier quotation, PO, goods received, purchase invoice and return,
 * quotation, sales order, challan, invoice and return, proforma and
 * commercial invoice, packing list.
 *
 * A document is a draft until confirmed. Confirming posts its stock and
 * accounting effects (App\Services\DocumentPosting); cancelling reverses them.
 * Only drafts can be edited.
 */
#[Fillable(['company_id', 'branch_id', 'warehouse_id', 'type', 'number', 'reference', 'date', 'due_date', 'customer_id', 'supplier_id', 'parent_id', 'status', 'payment_status', 'sale_type', 'channel', 'currency', 'exchange_rate', 'subtotal', 'discount_percent', 'discount_total', 'tax_total', 'freight', 'other_cost', 'customs_cost', 'total', 'paid_total', 'cost_total', 'commission_percent', 'commission_amount', 'salesperson_id', 'lc_id', 'is_exchange', 'moves_stock', 'incoterm', 'payment_terms', 'port_of_loading', 'port_of_discharge', 'shipping_address', 'notes', 'terms', 'created_by', 'approved_by', 'approved_at', 'cancelled_at'])]
class Document extends Model
{
    use BelongsToBranch, BelongsToCompany, RecordsActivity, SoftDeletes;

    /**
     * side: purchase or sales. party: supplier or customer. stock: in, out or null
     * (when moves_stock is on). books: posts a voucher. money: can be paid against.
     * from: document types it can be made from. approval: needs approval before use.
     */
    public const TYPES = [
        'purchase_requisition' => ['label' => 'Purchase requisition', 'plural' => 'Purchase requisitions', 'side' => 'purchase', 'party' => 'supplier', 'party_optional' => true, 'stock' => null, 'books' => false, 'money' => false, 'from' => [], 'approval' => true],
        'supplier_quotation' => ['label' => 'Supplier quotation', 'plural' => 'Supplier quotations', 'side' => 'purchase', 'party' => 'supplier', 'stock' => null, 'books' => false, 'money' => false, 'from' => ['purchase_requisition']],
        'purchase_order' => ['label' => 'Purchase order', 'plural' => 'Purchase orders', 'side' => 'purchase', 'party' => 'supplier', 'stock' => null, 'books' => false, 'money' => false, 'from' => ['purchase_requisition', 'supplier_quotation'], 'approval' => true],
        'purchase_receive' => ['label' => 'Goods received note', 'plural' => 'Goods received', 'side' => 'purchase', 'party' => 'supplier', 'stock' => 'in', 'books' => false, 'money' => false, 'from' => ['purchase_order'], 'partial_of' => 'purchase_order'],
        'purchase_invoice' => ['label' => 'Purchase invoice', 'plural' => 'Purchase invoices', 'side' => 'purchase', 'party' => 'supplier', 'stock' => 'in', 'books' => true, 'money' => true, 'from' => ['purchase_order', 'purchase_receive']],
        'purchase_return' => ['label' => 'Purchase return', 'plural' => 'Purchase returns', 'side' => 'purchase', 'party' => 'supplier', 'stock' => 'out', 'books' => true, 'money' => false, 'from' => ['purchase_invoice'], 'partial_of' => 'purchase_invoice'],
        'sales_quotation' => ['label' => 'Quotation', 'plural' => 'Quotations', 'side' => 'sales', 'party' => 'customer', 'stock' => null, 'books' => false, 'money' => false, 'from' => []],
        'sales_order' => ['label' => 'Sales order', 'plural' => 'Sales orders', 'side' => 'sales', 'party' => 'customer', 'stock' => null, 'books' => false, 'money' => false, 'from' => ['sales_quotation']],
        'delivery_challan' => ['label' => 'Delivery challan', 'plural' => 'Delivery challans', 'side' => 'sales', 'party' => 'customer', 'stock' => 'out', 'books' => false, 'money' => false, 'from' => ['sales_order'], 'partial_of' => 'sales_order'],
        'sales_invoice' => ['label' => 'Sales invoice', 'plural' => 'Sales invoices', 'side' => 'sales', 'party' => 'customer', 'stock' => 'out', 'books' => true, 'money' => true, 'from' => ['sales_quotation', 'sales_order', 'delivery_challan']],
        'sales_return' => ['label' => 'Sales return', 'plural' => 'Sales returns', 'side' => 'sales', 'party' => 'customer', 'stock' => 'in', 'books' => true, 'money' => false, 'from' => ['sales_invoice', 'commercial_invoice'], 'partial_of' => 'sales_invoice'],
        'proforma_invoice' => ['label' => 'Proforma invoice', 'plural' => 'Proforma invoices', 'side' => 'sales', 'party' => 'customer', 'stock' => null, 'books' => false, 'money' => false, 'from' => ['sales_quotation', 'sales_order'], 'export' => true],
        'commercial_invoice' => ['label' => 'Commercial invoice', 'plural' => 'Commercial invoices', 'side' => 'sales', 'party' => 'customer', 'stock' => 'out', 'books' => true, 'money' => true, 'from' => ['proforma_invoice', 'sales_order'], 'export' => true],
        'packing_list' => ['label' => 'Packing list', 'plural' => 'Packing lists', 'side' => 'sales', 'party' => 'customer', 'stock' => null, 'books' => false, 'money' => false, 'from' => ['commercial_invoice'], 'export' => true],
    ];

    public const STATUSES = [
        'draft' => 'Draft',
        'pending' => 'Waiting for approval',
        'approved' => 'Open',
        'partial' => 'Partly done',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ];

    public const CHANNELS = ['wholesale' => 'Wholesale', 'retail' => 'Retail', 'local' => 'Local', 'export' => 'Export'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'due_date' => 'date',
            'exchange_rate' => 'decimal:6',
            'subtotal' => 'decimal:2',
            'discount_percent' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'tax_total' => 'decimal:2',
            'freight' => 'decimal:2',
            'other_cost' => 'decimal:2',
            'customs_cost' => 'decimal:2',
            'total' => 'decimal:2',
            'paid_total' => 'decimal:2',
            'cost_total' => 'decimal:2',
            'commission_percent' => 'decimal:2',
            'commission_amount' => 'decimal:2',
            'is_exchange' => 'boolean',
            'moves_stock' => 'boolean',
            'approved_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public static function meta(string $type): array
    {
        abort_unless(isset(self::TYPES[$type]), 404);

        return self::TYPES[$type] + ['key' => $type, 'approval' => false, 'party_optional' => false, 'export' => false, 'partial_of' => null];
    }

    public function info(): array
    {
        return self::meta($this->type);
    }

    public function numberType(): DocumentType
    {
        return DocumentType::from($this->type);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(DocumentLine::class)->orderBy('sort')->orderBy('id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class)->withTrashed();
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Document::class, 'parent_id');
    }

    public function lc(): BelongsTo
    {
        return $this->belongsTo(Lc::class);
    }

    public function salesperson(): BelongsTo
    {
        return $this->belongsTo(User::class, 'salesperson_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    public function party(): ?Model
    {
        return $this->info()['party'] === 'customer' ? $this->customer : $this->supplier;
    }

    public function scopeOfType(Builder $query, string $type): void
    {
        $query->where('type', $type);
    }

    /** Confirmed and not cancelled: counts in reports. */
    public function scopeLive(Builder $query): void
    {
        $query->whereNotIn('status', ['draft', 'pending', 'cancelled']);
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isLive(): bool
    {
        return ! in_array($this->status, ['draft', 'pending', 'cancelled'], true);
    }

    public function due(): float
    {
        return round((float) $this->total - (float) $this->paid_total, 2);
    }

    /** Total in the company base currency. */
    public function baseTotal(): float
    {
        return round((float) $this->total * (float) $this->exchange_rate, 2);
    }

    public function profit(): float
    {
        $net = ((float) $this->subtotal - (float) $this->discount_total) * (float) $this->exchange_rate;

        return round($net - (float) $this->cost_total - (float) $this->commission_amount, 2);
    }

    public function isOverdue(): bool
    {
        return $this->due_date && $this->due() > 0 && $this->due_date->isPast();
    }

    /** @return array<int, string> live commercial invoices, for linking shipments */
    public static function commercialInvoiceOptions(): array
    {
        return static::ofType('commercial_invoice')->live()->orderByDesc('date')->pluck('number', 'id')->all();
    }

    public function activityName(): string
    {
        return $this->info()['label'].' '.$this->number;
    }
}
