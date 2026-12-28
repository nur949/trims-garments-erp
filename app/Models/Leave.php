<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['company_id', 'employee_id', 'type', 'from_date', 'to_date', 'days', 'reason', 'status', 'approved_by'])]
class Leave extends Model
{
    use BelongsToCompany, RecordsActivity;

    protected function casts(): array
    {
        return ['from_date' => 'date', 'to_date' => 'date', 'days' => 'decimal:1'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public const TYPES = ['casual' => 'Casual', 'sick' => 'Sick', 'annual' => 'Annual', 'unpaid' => 'Unpaid'];
}
