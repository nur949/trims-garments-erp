<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Pcs, Dozen (12 pcs), Gross (144 pcs), Kg, Meter, Yard, Roll, Box. */
#[Fillable(['company_id', 'name', 'short_name', 'base_unit_id', 'factor', 'allows_decimal', 'is_active'])]
class Unit extends Model
{
    use BelongsToCompany, RecordsActivity, SoftDeletes;

    protected function casts(): array
    {
        return ['factor' => 'decimal:4', 'allows_decimal' => 'boolean', 'is_active' => 'boolean'];
    }

    public function baseUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'base_unit_id');
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('name');
    }
}
