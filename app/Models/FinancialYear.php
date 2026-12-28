<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Bangladesh default: 1 July to 30 June. Closed years take no new postings. */
#[Fillable(['company_id', 'name', 'starts_on', 'ends_on', 'is_current', 'is_closed'])]
class FinancialYear extends Model
{
    use BelongsToCompany, RecordsActivity;

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date', 'is_current' => 'boolean', 'is_closed' => 'boolean'];
    }

    protected static function booted(): void
    {
        // Only one current year per company.
        static::saved(function (self $year) {
            if ($year->is_current && ($year->wasRecentlyCreated || $year->wasChanged('is_current'))) {
                static::whereKeyNot($year->id)->where('is_current', true)->update(['is_current' => false]);
            }
        });
    }

    public static function current(): ?self
    {
        return static::where('is_current', true)->first();
    }
}
