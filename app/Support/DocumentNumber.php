<?php

namespace App\Support;

use App\Enums\DocumentType;
use App\Models\NumberSeries;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Next number of a document series, for example INV-26-00042.
 * The series row is locked, so two people saving at the same moment never get
 * the same number. Call it inside the transaction that saves the document,
 * so a failed save does not burn a number.
 */
class DocumentNumber
{
    public static function next(DocumentType $type, ?CarbonInterface $date = null): string
    {
        $date ??= now();

        return DB::transaction(function () use ($type, $date) {
            $series = NumberSeries::where('document_type', $type->value)->lockForUpdate()->first()
                ?? NumberSeries::create([
                    'document_type' => $type->value,
                    'prefix' => $type->defaultPrefix(),
                ]);

            $year = (int) $date->format('Y');
            if ($series->yearly_reset && $series->current_year !== $year) {
                $series->current_year = $year;
                $series->next_number = 1;
            }

            $number = $series->format($series->next_number, $date);
            $series->next_number++;
            $series->save();

            return $number;
        });
    }
}
