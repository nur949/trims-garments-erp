<?php

namespace App\Models\Concerns;

use App\Models\JournalLine;
use App\Models\PartyCategory;
use App\Services\Ledger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Shared by Customer and Supplier. The balance is read from journal lines
 * tagged with the party, so it always agrees with the ledger. The opening
 * balance is posted as its own automatic voucher and kept in step on edit.
 */
trait IsParty
{
    public const TYPES = ['local' => 'Local', 'international' => 'International'];

    public static function bootIsParty(): void
    {
        static::saved(function (self $party) {
            if ($party->wasRecentlyCreated || $party->wasChanged(['opening_balance', 'opening_date'])) {
                app(Ledger::class)->postPartyOpening($party);
            }
        });
    }

    abstract public function partyType(): string;

    public function category(): BelongsTo
    {
        return $this->belongsTo(PartyCategory::class, 'party_category_id');
    }

    /** Customer: what they owe us. Supplier: what we owe them. Negative means an advance. */
    public function balance(?string $until = null): float
    {
        $sum = JournalLine::query()
            ->where('party_type', $this->partyType())
            ->where('party_id', $this->id)
            ->whereHas('entry', fn ($q) => $q->when($until, fn ($q) => $q->whereDate('date', '<=', $until)))
            ->selectRaw('COALESCE(SUM(debit - credit), 0) as bal')
            ->value('bal');

        return round($this->partyType() === 'customer' ? (float) $sum : -(float) $sum, 2);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /** @return array<int, string> "Ha-Meem Group (C-0004)" */
    public static function options(): array
    {
        return static::active()->orderBy('company_name')->get(['id', 'company_name', 'code'])
            ->mapWithKeys(fn ($p) => [$p->id => $p->company_name.' ('.$p->code.')'])->all();
    }

    public function activityName(): string
    {
        return $this->company_name;
    }

    public function getNameAttribute(): string
    {
        return $this->company_name;
    }
}
