<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['company_id', 'name', 'contact_person', 'phone', 'email', 'address', 'is_active'])]
class ShippingLine extends Model
{
    use BelongsToCompany, RecordsActivity;

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
