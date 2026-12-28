<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['stock_entry_id', 'product_id', 'variant_id', 'rack_id', 'to_rack_id', 'batch_no', 'expiry_date', 'qty', 'system_qty', 'unit_cost', 'note'])]
class StockEntryLine extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return ['qty' => 'decimal:3', 'system_qty' => 'decimal:3', 'unit_cost' => 'decimal:4', 'expiry_date' => 'date'];
    }

    public function entry(): BelongsTo
    {
        return $this->belongsTo(StockEntry::class, 'stock_entry_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function rack(): BelongsTo
    {
        return $this->belongsTo(Rack::class);
    }

    public function toRack(): BelongsTo
    {
        return $this->belongsTo(Rack::class, 'to_rack_id');
    }
}
