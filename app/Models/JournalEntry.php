<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Voucher header. Lines always balance (see App\Services\Ledger). */
#[Fillable(['company_id', 'branch_id', 'number', 'date', 'type', 'narration', 'source_type', 'source_id', 'created_by'])]
class JournalEntry extends Model
{
    use BelongsToCompany, RecordsActivity, SoftDeletes;

    protected function casts(): array
    {
        return ['date' => 'date'];
    }

    public function lines(): HasMany
    {
        return $this->hasMany(JournalLine::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public const TYPES = [
        'journal' => 'Journal voucher',
        'payment' => 'Payment voucher',
        'receipt' => 'Receipt voucher',
        'contra' => 'Contra voucher',
        'debit' => 'Debit voucher',
        'credit' => 'Credit voucher',
        'system' => 'Automatic entry',
    ];

    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    public function activityName(): string
    {
        return $this->number;
    }

    public function total(): float
    {
        return round((float) $this->lines->sum('debit'), 2);
    }
}
