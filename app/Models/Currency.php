<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** ISO currencies, shared by every company. */
#[Fillable(['code', 'name', 'symbol', 'decimals', 'is_active'])]
class Currency extends Model
{
    use RecordsActivity;

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'decimals' => 'integer'];
    }

    public function activityName(): string
    {
        return $this->code;
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('code');
    }

    /** @return array<string, string> code => "USD, US Dollar" */
    public static function options(): array
    {
        return static::active()->get(['code', 'name'])->mapWithKeys(fn ($c) => [$c->code => $c->code.', '.$c->name])->all();
    }
}
