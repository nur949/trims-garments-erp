<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['document_id', 'product_id', 'variant_id', 'source_line_id', 'description', 'qty', 'done_qty', 'unit_price', 'discount_percent', 'tax_percent', 'line_total', 'unit_cost', 'batch_no', 'expiry_date', 'rack_id', 'cartons', 'net_weight', 'gross_weight', 'sort'])]
class DocumentLine extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return ['qty' => 'decimal:3', 'done_qty' => 'decimal:3', 'unit_price' => 'decimal:4', 'discount_percent' => 'decimal:2', 'tax_percent' => 'decimal:3', 'line_total' => 'decimal:2', 'unit_cost' => 'decimal:4', 'expiry_date' => 'date', 'net_weight' => 'decimal:3', 'gross_weight' => 'decimal:3'];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function sourceLine(): BelongsTo
    {
        return $this->belongsTo(DocumentLine::class, 'source_line_id');
    }

    public function rack(): BelongsTo
    {
        return $this->belongsTo(Rack::class);
    }

    public function remainingQty(): float
    {
        return max(0, round((float) $this->qty - (float) $this->done_qty, 3));
    }
}
