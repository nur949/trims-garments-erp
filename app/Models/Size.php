<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['company_id', 'name', 'sort_order', 'is_active'])]
class Size extends Model
{
    use BelongsToCompany, RecordsActivity;

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
