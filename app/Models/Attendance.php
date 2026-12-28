<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['company_id', 'employee_id', 'date', 'status', 'check_in', 'check_out', 'note'])]
class Attendance extends Model
{
    use BelongsToCompany;

    protected function casts(): array
    {
        return ['date' => 'date'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public const STATUSES = ['present' => 'Present', 'late' => 'Late', 'absent' => 'Absent', 'leave' => 'On leave', 'holiday' => 'Holiday'];
}
