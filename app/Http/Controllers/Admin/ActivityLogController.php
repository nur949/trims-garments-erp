<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Support\CompanyContext;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Audit trail: who did what, when and from where. Read only. */
class ActivityLogController extends Controller
{
    public const EVENTS = [
        'created' => 'Added',
        'updated' => 'Changed',
        'deleted' => 'Deleted',
        'restored' => 'Restored',
        'login' => 'Signed in',
        'logout' => 'Signed out',
        'settings' => 'Settings',
    ];

    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'user' => ['nullable', 'integer'],
            'event' => ['nullable', 'string', 'in:'.implode(',', array_keys(self::EVENTS))],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        // Lines without a company (console work, global currencies) are for super admins only.
        $query = ActivityLog::query()
            ->when($request->user()->is_admin, fn ($q) => $q->visible(CompanyContext::id()), fn ($q) => $q->where('company_id', CompanyContext::id()))
            ->with('user:id,name')
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where('description', 'like', '%'.addcslashes($term, '%_\\').'%'))
            ->when($filters['user'] ?? null, fn ($q, $id) => $q->where('user_id', $id))
            ->when($filters['event'] ?? null, fn ($q, $event) => $q->where('event', $event))
            ->when($filters['from'] ?? null, fn ($q, $d) => $q->where('created_at', '>=', Carbon::parse($d, 'Asia/Dhaka')->startOfDay()->utc()))
            ->when($filters['to'] ?? null, fn ($q, $d) => $q->where('created_at', '<=', Carbon::parse($d, 'Asia/Dhaka')->endOfDay()->utc()))
            ->latest('id');

        if ($request->boolean('export')) {
            abort_unless($request->user()->canDo('activity', 'export'), 403);

            return $this->export($query);
        }

        return view('admin.activity.index', [
            'logs' => $query->cursorPaginate(50)->withQueryString(),
            'people' => User::withTrashed()->worksIn(CompanyContext::id())->orderBy('name')->pluck('name', 'id'),
            'events' => self::EVENTS,
            'filters' => $filters,
        ]);
    }

    protected function export($query)
    {
        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['When', 'Who', 'Event', 'What', 'Changes', 'IP address']);
            $query->lazyById(500)->each(function (ActivityLog $log) use ($out) {
                $changes = collect($log->changes ?? [])->map(fn ($c, $k) => $k.': '.json_encode($c[0]).' > '.json_encode($c[1]))->implode('; ');
                fputcsv($out, array_map(fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'".$v : $v, [
                    dhaka_time($log->created_at, 'Y-m-d H:i'),
                    $log->user?->name ?? 'System',
                    self::EVENTS[$log->event] ?? $log->event,
                    $log->description,
                    $changes,
                    $log->ip_address,
                ]));
            });
            fclose($out);
        }, 'activity-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
