<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Expense (or extra income) waiting for approval; approval posts the voucher. */
#[Fillable(['company_id', 'branch_id', 'number', 'direction', 'date', 'account_id', 'paid_account_id', 'employee_id', 'amount', 'payee', 'reference', 'notes', 'status', 'created_by', 'approved_by', 'approved_at'])]
class Expense extends Model
{
    use BelongsToBranch, BelongsToCompany, RecordsActivity, SoftDeletes;

    protected function casts(): array
    {
        return ['date' => 'date', 'amount' => 'decimal:2', 'approved_at' => 'datetime'];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function paidAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'paid_account_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function activityName(): string
    {
        return $this->number;
    }
}
