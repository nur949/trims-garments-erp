<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\IsParty;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Buyer: a local garment factory or an international buyer. */
#[Fillable(['company_id', 'party_category_id', 'code', 'type', 'company_name', 'contact_person', 'phone', 'email', 'address', 'country', 'currency', 'credit_limit', 'payment_terms_days', 'opening_balance', 'opening_date', 'bin_number', 'notes', 'is_active'])]
class Customer extends Model
{
    use BelongsToCompany, IsParty, RecordsActivity, SoftDeletes;

    protected function casts(): array
    {
        return ['credit_limit' => 'decimal:2', 'opening_balance' => 'decimal:2', 'opening_date' => 'date', 'is_active' => 'boolean'];
    }

    public function partyType(): string
    {
        return 'customer';
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function prices(): HasMany
    {
        return $this->hasMany(CustomerPrice::class);
    }

    /** Credit left before the limit; null when there is no limit. */
    public function creditLeft(): ?float
    {
        return (float) $this->credit_limit > 0 ? round((float) $this->credit_limit - $this->balance(), 2) : null;
    }
}
