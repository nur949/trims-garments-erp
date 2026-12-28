<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Opening stock, stock in and out, adjustment, damage, wastage, return, transfer and physical count. */
#[Fillable(['company_id', 'branch_id', 'type', 'number', 'date', 'warehouse_id', 'to_warehouse_id', 'status', 'reason', 'notes', 'created_by', 'approved_by', 'posted_at'])]
class StockEntry extends Model
{
    use BelongsToBranch, BelongsToCompany, RecordsActivity, SoftDeletes;

    protected function casts(): array
    {
        return ['date' => 'date', 'posted_at' => 'datetime'];
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function toWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'to_warehouse_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(StockEntryLine::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public const TYPES = [
        'opening' => 'Opening stock',
        'stock_in' => 'Stock in',
        'stock_out' => 'Stock out',
        'adjustment' => 'Stock adjustment',
        'damage' => 'Damaged stock',
        'wastage' => 'Wastage',
        'return' => 'Stock return',
        'transfer' => 'Stock transfer',
        'count' => 'Physical count',
    ];

    public function activityName(): string
    {
        return (self::TYPES[$this->type] ?? $this->type).' '.$this->number;
    }

    public function isPosted(): bool
    {
        return $this->status === 'posted';
    }
}
