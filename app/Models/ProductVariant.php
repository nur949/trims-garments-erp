<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['company_id', 'product_id', 'size_id', 'color_id', 'sku', 'barcode', 'price_adjust', 'is_active'])]
class ProductVariant extends Model
{
    use BelongsToCompany, RecordsActivity;

    protected function casts(): array
    {
        return ['price_adjust' => 'decimal:4', 'is_active' => 'boolean'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function size(): BelongsTo
    {
        return $this->belongsTo(Size::class);
    }

    public function color(): BelongsTo
    {
        return $this->belongsTo(Color::class);
    }

    public function activityName(): string
    {
        return $this->sku;
    }

    /** "Red / 24L" */
    public function getLabelAttribute(): string
    {
        return collect([$this->color?->name, $this->size?->name])->filter()->implode(' / ') ?: $this->sku;
    }
}
