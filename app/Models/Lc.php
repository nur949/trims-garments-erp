<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Letter of credit, export (from a buyer) or import (to a supplier). */
#[Fillable(['company_id', 'direction', 'number', 'customer_id', 'supplier_id', 'issuing_bank', 'advising_bank', 'value', 'currency', 'tolerance_percent', 'issue_date', 'expiry_date', 'last_shipment_date', 'exp_number', 'ud_number', 'up_number', 'status', 'notes'])]
class Lc extends Model
{
    use BelongsToCompany, RecordsActivity, SoftDeletes;

    protected $table = 'lcs';

    protected function casts(): array
    {
        return ['value' => 'decimal:2', 'tolerance_percent' => 'decimal:2', 'issue_date' => 'date', 'expiry_date' => 'date', 'last_shipment_date' => 'date'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }

    public const STATUSES = ['open' => 'Open', 'partially_shipped' => 'Partly shipped', 'shipped' => 'Shipped', 'closed' => 'Closed', 'expired' => 'Expired'];

    public function activityName(): string
    {
        return 'LC '.$this->number;
    }

    /** @return array<int, string> */
    public static function options(): array
    {
        return static::whereNotIn('status', ['closed', 'expired'])->orderByDesc('issue_date')->pluck('number', 'id')->all();
    }

    public function daysToExpiry(): ?int
    {
        return $this->expiry_date ? (int) today()->diffInDays($this->expiry_date, false) : null;
    }
}
