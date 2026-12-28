<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['company_id', 'warehouse_id', 'code', 'name', 'is_active'])]
class Rack extends Model
{
    use BelongsToCompany, RecordsActivity;

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function activityName(): string
    {
        return $this->code;
    }

    /** @return array<int, string> "Ashulia godown: A-01" */
    public static function options(): array
    {
        return static::where('is_active', true)->with('warehouse:id,name')->orderBy('code')->get()
            ->mapWithKeys(fn ($r) => [$r->id => $r->warehouse?->name.': '.$r->code])->all();
    }
}
