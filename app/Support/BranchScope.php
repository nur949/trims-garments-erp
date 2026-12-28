<?php

namespace App\Support;

use App\Models\Branch;
use Illuminate\Database\Eloquent\Model;

/**
 * Which branch the panel is showing inside the current company. Staff tied to
 * a branch only ever see that branch; head office accounts pick one from the
 * top bar or see all branches of the company.
 */
class BranchScope
{
    /** Staff member is tied to one branch and cannot switch. */
    public static function locked(): bool
    {
        return auth()->user()?->branch_id !== null;
    }

    /** Branch id to filter by, or null for "all branches". */
    public static function id(): ?int
    {
        $user = auth()->user();
        if (! $user) {
            return null;
        }
        if ($user->branch_id) {
            return (int) $user->branch_id;
        }

        $chosen = request()->hasSession() ? (int) session('admin_branch') : 0;
        if (! $chosen) {
            return null;
        }

        // Branch is company scoped, so a branch of another company never matches.
        // Checked once per request: this runs for every branch-scoped query.
        $memo = request()->attributes;
        if (! $memo->has('branch_scope_ok')) {
            $memo->set('branch_scope_ok', Branch::whereKey($chosen)->exists());
        }

        return $memo->get('branch_scope_ok') ? $chosen : null;
    }

    public static function current(): ?Branch
    {
        $id = self::id();

        return $id ? Branch::find($id) : null;
    }

    public static function choose(?int $branchId): void
    {
        if (! self::locked()) {
            session(['admin_branch' => $branchId]);
        }
    }

    public static function allows(?int $branchId): bool
    {
        $scope = self::locked() ? self::id() : null;

        return $scope === null || (int) $branchId === $scope;
    }

    /** 404 rather than 403, so staff cannot probe which records exist at other branches. */
    public static function authorize(Model $model): void
    {
        abort_unless(self::allows($model->branch_id), 404);
    }
}
