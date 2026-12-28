<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['company_id', 'name', 'code', 'country', 'kind', 'is_active'])]
class Port extends Model
{
    use BelongsToCompany, RecordsActivity;

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** @return array<int, string> */
    public static function options(): array
    {
        return static::where('is_active', true)->orderBy('name')->get(['id', 'name', 'country'])->mapWithKeys(fn ($p) => [$p->id => $p->name.', '.$p->country])->all();
    }
}
