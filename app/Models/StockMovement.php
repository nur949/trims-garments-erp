<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** One line of the stock ledger. Never edited; corrections are new lines. */
#[Fillable(['company_id', 'branch_id', 'warehouse_id', 'product_id', 'variant_id', 'rack_id', 'batch_no', 'expiry_date', 'date', 'type', 'qty_in', 'qty_out', 'unit_cost', 'source_type', 'source_id', 'note', 'user_id'])]
class StockMovement extends Model
{
    use BelongsToBranch, BelongsToCompany;

    protected function casts(): array
    {
        return ['date' => 'date', 'expiry_date' => 'date', 'qty_in' => 'decimal:3', 'qty_out' => 'decimal:3', 'unit_cost' => 'decimal:4', 'created_at' => 'datetime'];
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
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

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public const UPDATED_AT = null;

    public function source(): MorphTo
    {
        return $this->morphTo();
    }
}
