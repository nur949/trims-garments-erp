<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['company_id', 'name'])]
class Designation extends Model
{
    use BelongsToCompany, RecordsActivity;

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }
}
