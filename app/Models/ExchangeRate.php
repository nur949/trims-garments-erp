<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\RecordsActivity;
use App\Support\CompanyContext;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** How many units of the company base currency one unit of a foreign currency buys, from a date on. */
#[Fillable(['company_id', 'currency_code', 'rate', 'effective_on', 'note'])]
class ExchangeRate extends Model
{
    use BelongsToCompany, RecordsActivity;

    protected function casts(): array
    {
        return ['rate' => 'decimal:6', 'effective_on' => 'date'];
    }

    public function activityName(): string
    {
        return $this->currency_code.' '.$this->effective_on?->format('d M Y');
    }

    /** Latest rate on or before the date; 1 for the base currency, null when none is set. */
    public static function rateFor(string $currency, $date = null): ?float
    {
        if ($currency === (CompanyContext::current()?->base_currency ?? 'BDT')) {
            return 1.0;
        }

        $rate = static::where('currency_code', $currency)
            ->whereDate('effective_on', '<=', $date ?? today())
            ->orderByDesc('effective_on')
            ->value('rate');

        return $rate === null ? null : (float) $rate;
    }
}
