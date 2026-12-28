<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A trims item: button, zipper, label, thread, poly bag. Stock is never stored
 * here; it is the sum of stock_movements. avg_cost is the moving weighted
 * average, updated on every receipt (App\Services\Stock).
 */
#[Fillable(['company_id', 'category_id', 'subcategory_id', 'brand_id', 'unit_id', 'tax_rate_id', 'sku', 'barcode', 'name', 'description', 'image', 'purchase_price', 'wholesale_price', 'retail_price', 'min_price', 'discount_percent', 'min_stock', 'max_stock', 'has_variants', 'track_batch', 'track_expiry', 'status'])]
class Product extends Model
{
    use BelongsToCompany, RecordsActivity, SoftDeletes;

    public const STATUSES = ['active' => 'Active', 'inactive' => 'Inactive', 'discontinued' => 'Discontinued'];

    protected function casts(): array
    {
        return [
            'purchase_price' => 'decimal:4',
            'wholesale_price' => 'decimal:4',
            'retail_price' => 'decimal:4',
            'min_price' => 'decimal:4',
            'discount_percent' => 'decimal:2',
            'avg_cost' => 'decimal:4',
            'min_stock' => 'decimal:3',
            'max_stock' => 'decimal:3',
            'has_variants' => 'boolean',
            'track_batch' => 'boolean',
            'track_expiry' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'category_id');
    }

    public function subcategory(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'subcategory_id');
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function taxRate(): BelongsTo
    {
        return $this->belongsTo(TaxRate::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function customerPrices(): HasMany
    {
        return $this->hasMany(CustomerPrice::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('status', 'active');
    }

    /** Adds on_hand (all warehouses, or one) as a selected column. */
    public function scopeWithStock(Builder $query, ?int $warehouseId = null, ?int $branchId = null): void
    {
        $query->addSelect(['on_hand' => StockMovement::query()
            ->selectRaw('COALESCE(SUM(qty_in - qty_out), 0)')
            ->whereColumn('stock_movements.product_id', 'products.id')
            ->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId))
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId)),
        ]);
    }

    public function taxPercent(): float
    {
        return (float) ($this->taxRate?->rate ?? 0);
    }

    /** Price for a sale: the customer's own price first, then wholesale or retail. */
    public function priceFor(?Customer $customer = null, string $channel = 'wholesale'): float
    {
        if ($customer) {
            $own = CustomerPrice::where('customer_id', $customer->id)->where('product_id', $this->id)->value('price');
            if ($own !== null) {
                return (float) $own;
            }
        }

        return (float) ($channel === 'retail' ? $this->retail_price : $this->wholesale_price);
    }

    /** @return array<int, string> "BTN-1001, 4-hole shirt button" */
    public static function options(): array
    {
        return static::active()->orderBy('name')->get(['id', 'sku', 'name'])->mapWithKeys(fn ($p) => [$p->id => $p->sku.', '.$p->name])->all();
    }

    public function activityName(): string
    {
        return $this->sku.' '.$this->name;
    }
}
