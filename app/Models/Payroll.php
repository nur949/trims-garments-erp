<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['company_id', 'employee_id', 'month', 'basic', 'allowance', 'commission', 'bonus', 'deduction', 'advance_deduction', 'net', 'status', 'paid_on', 'account_id'])]
class Payroll extends Model
{
    use BelongsToCompany, RecordsActivity;

    protected function casts(): array
    {
        return ['month' => 'date', 'paid_on' => 'date', 'basic' => 'decimal:2', 'allowance' => 'decimal:2', 'commission' => 'decimal:2', 'bonus' => 'decimal:2', 'deduction' => 'decimal:2', 'advance_deduction' => 'decimal:2', 'net' => 'decimal:2'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function activityName(): string
    {
        return 'Payroll '.$this->month?->format('M Y');
    }
}
