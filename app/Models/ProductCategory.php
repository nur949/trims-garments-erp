<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Category, or a subcategory when parent_id is set. */
#[Fillable(['company_id', 'parent_id', 'name', 'code', 'sort_order', 'is_active'])]
class ProductCategory extends Model
{
    use BelongsToCompany, RecordsActivity, SoftDeletes;

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(ProductCategory::class, 'parent_id');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'category_id');
    }

    /** "Buttons" or "Buttons / Metal buttons". */
    public function getFullNameAttribute(): string
    {
        return $this->parent ? $this->parent->name.' / '.$this->name : $this->name;
    }

    /** @return array<int, string> top level categories */
    public static function topOptions(): array
    {
        return static::whereNull('parent_id')->where('is_active', true)->orderBy('sort_order')->orderBy('name')->pluck('name', 'id')->all();
    }

    /** @return array<int, string> subcategories as "Parent / Child" */
    public static function subOptions(): array
    {
        return static::whereNotNull('parent_id')->where('is_active', true)->with('parent:id,name')->orderBy('name')->get()
            ->mapWithKeys(fn ($c) => [$c->id => $c->full_name])->all();
    }
}
