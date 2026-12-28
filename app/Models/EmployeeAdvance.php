<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['company_id', 'employee_id', 'date', 'amount', 'recovered', 'account_id', 'note'])]
class EmployeeAdvance extends Model
{
    use BelongsToCompany, RecordsActivity;

    protected function casts(): array
    {
        return ['date' => 'date', 'amount' => 'decimal:2', 'recovered' => 'decimal:2'];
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
        return 'Advance '.$this->date?->format('d M Y');
    }
}
