<?php

namespace App\Models;

use App\Enums\DocumentType;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\RecordsActivity;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['company_id', 'document_type', 'prefix', 'next_number', 'padding', 'yearly_reset'])]
class NumberSeries extends Model
{
    use BelongsToCompany, RecordsActivity;

    protected $table = 'number_series';

    protected function casts(): array
    {
        return [
            'document_type' => DocumentType::class,
            'next_number' => 'integer',
            'padding' => 'integer',
            'yearly_reset' => 'boolean',
            'current_year' => 'integer',
        ];
    }

    public function activityName(): string
    {
        return $this->document_type->label();
    }

    /** INV-26-00042 with a yearly reset, INV-00042 without. */
    public function format(int $number, ?CarbonInterface $date = null): string
    {
        $parts = [$this->prefix];
        if ($this->yearly_reset) {
            $parts[] = ($date ?? now())->format('y');
        }
        $parts[] = str_pad((string) $number, max(1, $this->padding), '0', STR_PAD_LEFT);

        return implode('-', $parts);
    }

    /** What the next document will be numbered today. */
    public function getPreviewAttribute(): string
    {
        $resets = $this->yearly_reset && $this->current_year !== (int) now()->format('Y');

        return $this->format($resets ? 1 : $this->next_number);
    }
}
