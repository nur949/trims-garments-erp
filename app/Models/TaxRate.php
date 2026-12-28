<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['company_id', 'name', 'type', 'rate', 'is_active'])]
class TaxRate extends Model
{
    use BelongsToCompany, RecordsActivity, SoftDeletes;

    public const TYPES = ['vat' => 'VAT', 'sd' => 'Supplementary duty', 'ait' => 'Advance income tax', 'tax' => 'Other tax'];

    protected function casts(): array
    {
        return ['rate' => 'decimal:3', 'is_active' => 'boolean'];
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('rate');
    }
}
