@extends('admin.layout')
@section('title', 'Login history')
@section('subtitle', 'Sign in attempts by people of this company. Many failed attempts on one account can mean someone is guessing its password.')

@section('content')
<div class="card">
    <div class="card-body border-bottom py-3">
        <form class="d-flex flex-wrap gap-2 align-items-center" method="GET">
            <select name="user" class="form-select w-auto" aria-label="Person" data-autosubmit>
                <option value="">Everyone</option>
                @foreach ($people as $personId => $personName)
                    <option value="{{ $personId }}" @selected((string) ($filters['user'] ?? '') === (string) $personId)>{{ $personName }}</option>
                @endforeach
            </select>
            <select name="result" class="form-select w-auto" aria-label="Result" data-autosubmit>
                <option value="">All attempts</option>
                <option value="ok" @selected(($filters['result'] ?? '') === 'ok')>Signed in</option>
                <option value="failed" @selected(($filters['result'] ?? '') === 'failed')>Failed</option>
            </select>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead><tr><th>When</th><th>Account</th><th>Result</th><th>Signed out</th><th class="d-none d-md-table-cell">IP address</th><th class="d-none d-xl-table-cell">Device</th></tr></thead>
            <tbody>
            @forelse ($logins as $login)
                <tr>
                    <td class="text-nowrap">{{ dhaka_time($login->created_at) }}</td>
                    <td>
                        {{ $login->user?->name ?? 'Unknown account' }}
                        <div class="small text-secondary text-break-all">{{ $login->email }}</div>
                    </td>
                    <td>@if ($login->successful)<span class="badge bg-green-lt">Signed in</span>@else<span class="badge bg-red-lt">Failed</span>@endif</td>
                    <td class="text-secondary text-nowrap">{{ $login->logged_out_at ? dhaka_time($login->logged_out_at, 'h:i A') : '-' }}</td>
                    <td class="text-secondary d-none d-md-table-cell">{{ $login->ip_address }}</td>
                    <td class="text-secondary small d-none d-xl-table-cell">{{ \Illuminate\Support\Str::limit($login->user_agent, 70) }}</td>
                </tr>
            @empty
                <tr><td colspan="6"><div class="empty-state"><p>No sign in attempts recorded yet.</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($logins->hasPages())
        <div class="card-footer">{{ $logins->links() }}</div>
    @endif
</div>
@endsection
