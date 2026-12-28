<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Money received from a customer or paid to a supplier. Unallocated amounts are advances. */
#[Fillable(['company_id', 'branch_id', 'number', 'direction', 'date', 'customer_id', 'supplier_id', 'account_id', 'amount', 'currency', 'exchange_rate', 'method', 'reference', 'notes', 'created_by'])]
class Payment extends Model
{
    use BelongsToBranch, BelongsToCompany, RecordsActivity, SoftDeletes;

    protected function casts(): array
    {
        return ['date' => 'date', 'amount' => 'decimal:2', 'exchange_rate' => 'decimal:6'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public const METHODS = ['cash' => 'Cash', 'cheque' => 'Cheque', 'bank_transfer' => 'Bank transfer', 'bkash' => 'bKash', 'nagad' => 'Nagad', 'rocket' => 'Rocket', 'tt' => 'TT / wire'];

    public function activityName(): string
    {
        return $this->number;
    }

    public function party(): ?Model
    {
        return $this->direction === 'receive' ? $this->customer : $this->supplier;
    }

    /** Amount not set against any invoice: an advance. */
    public function unallocated(): float
    {
        return round((float) $this->amount - (float) $this->allocations->sum('amount'), 2);
    }
}
