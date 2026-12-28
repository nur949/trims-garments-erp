<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use App\Support\CompanyContext;
use App\Support\Navigation;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/** is_admin and is_active are not mass assignable; set them with forceFill. */
#[Fillable(['name', 'email', 'phone', 'password', 'role_id', 'branch_id', 'theme'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, RecordsActivity, SoftDeletes;

    public const THEMES = ['light', 'dark', 'system'];

    /** @var list<int>|null */
    protected ?array $companyIdCache = null;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /** Branch the person works at; empty means every branch of their companies. */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class)->withoutGlobalScopes();
    }

    public function companies(): BelongsToMany
    {
        return $this->belongsToMany(Company::class);
    }

    /** Warehouses the person may move stock in; none listed means every warehouse they can see. */
    public function warehouses(): BelongsToMany
    {
        return $this->belongsToMany(Warehouse::class);
    }

    /** @return list<int> active companies this account works in; super admins get all of them */
    public function companyIds(): array
    {
        // Oldest company first: it is the one people land in after signing in.
        return $this->companyIdCache ??= ($this->is_admin
            ? Company::where('is_active', true)->orderBy('id')->pluck('id')
            : $this->companies()->where('companies.is_active', true)->orderBy('companies.id')->pluck('companies.id')
        )->map(fn ($id) => (int) $id)->all();
    }

    /** People who work in the company: its members plus super admins. */
    public function scopeWorksIn(Builder $query, ?int $companyId): void
    {
        $query->where(fn ($q) => $q->where('is_admin', true)->orWhereHas('companies', fn ($c) => $c->whereKey($companyId)));
    }

    /** @return array<int, string> active people working in the current company, for pickers */
    public static function companyOptions(): array
    {
        return static::where('is_active', true)->worksIn(CompanyContext::id())->orderBy('name')->pluck('name', 'id')->all();
    }

    public function forgetCompanies(): void
    {
        $this->companyIdCache = null;
    }

    public function canAccessAdmin(): bool
    {
        return $this->is_active && ($this->is_admin || $this->role_id !== null);
    }

    public function canDo(string $module, string $action = 'view'): bool
    {
        return $this->is_admin || (bool) $this->role?->allows($module, $action);
    }

    /** Kept for the navigation: can the person open this section at all. */
    public function canSection(string $module): bool
    {
        return $this->canDo($module, 'view');
    }

    /** First page a person can open, for accounts without dashboard access. */
    public function homeUrl(): string
    {
        foreach (app(Navigation::class)->items($this) as $item) {
            return $item['url'];
        }

        return route('admin.profile');
    }

    public function getRoleLabelAttribute(): string
    {
        return $this->is_admin ? 'Super admin' : ($this->role->name ?? 'No role');
    }

    public function activityName(): string
    {
        return $this->name.' ('.$this->email.')';
    }
}
