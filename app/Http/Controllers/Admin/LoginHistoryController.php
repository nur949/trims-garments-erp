<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LoginHistory;
use App\Models\User;
use App\Support\CompanyContext;
use Illuminate\Http\Request;

/** Every sign in attempt, successful or not, for the people of the current company. */
class LoginHistoryController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'user' => ['nullable', 'integer'],
            'result' => ['nullable', 'in:ok,failed'],
        ]);

        $people = User::withTrashed()->worksIn(CompanyContext::id())->orderBy('name')->pluck('name', 'id');

        $logins = LoginHistory::query()
            ->with('user:id,name')
            // Attempts with an unknown email belong to nobody; only super admins see those.
            ->where(fn ($q) => $q->whereIn('user_id', $people->keys())->when($request->user()->is_admin, fn ($q) => $q->orWhereNull('user_id')))
            ->when($filters['user'] ?? null, fn ($q, $id) => $q->where('user_id', $id))
            ->when(($filters['result'] ?? null) === 'ok', fn ($q) => $q->where('successful', true))
            ->when(($filters['result'] ?? null) === 'failed', fn ($q) => $q->where('successful', false))
            ->latest('id')
            ->cursorPaginate(50)
            ->withQueryString();

        return view('admin.activity.logins', compact('logins', 'people', 'filters'));
    }
}
