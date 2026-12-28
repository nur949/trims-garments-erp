<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Read-only audit line. There is no edit or delete in the app. */
#[Fillable(['company_id', 'user_id', 'event', 'subject_type', 'subject_id', 'description', 'changes', 'ip_address', 'user_agent'])]
class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return ['changes' => 'array', 'created_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /** Lines of the current company, plus sign ins and other lines that belong to no company. */
    public function scopeVisible(Builder $query, ?int $companyId): void
    {
        $query->where(fn ($q) => $q->where('company_id', $companyId)->orWhereNull('company_id'));
    }
}
