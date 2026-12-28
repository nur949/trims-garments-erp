<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['company_id', 'shipment_id', 'number', 'size', 'seal_number', 'cartons', 'gross_weight'])]
class Container extends Model
{
    use BelongsToCompany, RecordsActivity;

    protected function casts(): array
    {
        return ['gross_weight' => 'decimal:3'];
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function activityName(): string
    {
        return $this->number;
    }
}
