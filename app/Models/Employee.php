<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['company_id', 'branch_id', 'department_id', 'designation_id', 'user_id', 'code', 'name', 'phone', 'email', 'nid_number', 'address', 'join_date', 'basic_salary', 'allowance', 'commission_percent', 'is_active'])]
class Employee extends Model
{
    use BelongsToBranch, BelongsToCompany, RecordsActivity, SoftDeletes;

    protected function casts(): array
    {
        return ['join_date' => 'date', 'basic_salary' => 'decimal:2', 'allowance' => 'decimal:2', 'commission_percent' => 'decimal:2', 'is_active' => 'boolean', 'nid_number' => 'encrypted'];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function designation(): BelongsTo
    {
        return $this->belongsTo(Designation::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function leaves(): HasMany
    {
        return $this->hasMany(Leave::class);
    }

    public function payrolls(): HasMany
    {
        return $this->hasMany(Payroll::class);
    }

    public function advances(): HasMany
    {
        return $this->hasMany(EmployeeAdvance::class);
    }

    protected $hidden = ['nid_number'];

    /** @return array<int, string> */
    public static function options(): array
    {
        return static::where('is_active', true)->orderBy('name')->get(['id', 'name', 'code'])->mapWithKeys(fn ($e) => [$e->id => $e->name.' ('.$e->code.')'])->all();
    }
}
