<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['company_id', 'type', 'name'])]
class PartyCategory extends Model
{
    use BelongsToCompany, RecordsActivity;

    /** @return array<int, string> */
    public static function optionsFor(string $type): array
    {
        return static::where('type', $type)->orderBy('name')->pluck('name', 'id')->all();
    }

    public static function customerOptions(): array
    {
        return static::optionsFor('customer');
    }

    public static function supplierOptions(): array
    {
        return static::optionsFor('supplier');
    }
}
