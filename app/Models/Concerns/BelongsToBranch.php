<?php

namespace App\Models\Concerns;

use App\Models\Branch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToBranch
{
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** Limit to one branch; null means every branch of the company (head office view). */
    public function scopeForBranch(Builder $query, ?int $branchId): void
    {
        $query->when($branchId, fn ($q) => $q->where($this->qualifyColumn('branch_id'), $branchId));
    }
}
