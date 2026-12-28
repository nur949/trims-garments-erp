@extends('admin.layout')
@section('title', 'Activity log')
@section('subtitle', 'Every change to records in this company, with who made it and when. Lines cannot be edited or removed.')
@section('actions')
    @can('activity.export')
        <a href="{{ request()->fullUrlWithQuery(['export' => 1]) }}" class="btn btn-outline-secondary" data-no-ajax>{!! icon('download') !!} Export CSV</a>
    @endcan
@endsection

@section('content')
<div class="card">
    <div class="card-body border-bottom py-3">
        <form class="row g-2 align-items-end" method="GET">
            <div class="col-12 col-md-4 col-xl-3">
                <label class="form-label small" for="q">Search</label>
                <input type="search" id="q" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="For example Ashulia">
            </div>
            <div class="col-6 col-md-3 col-xl-2">
                <label class="form-label small" for="user">Person</label>
                <select id="user" name="user" class="form-select">
                    <option value="">Everyone</option>
                    @foreach ($people as $personId => $personName)
                        <option value="{{ $personId }}" @selected((string) ($filters['user'] ?? '') === (string) $personId)>{{ $personName }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2 col-xl-2">
                <label class="form-label small" for="event">What</label>
                <select id="event" name="event" class="form-select">
                    <option value="">Anything</option>
                    @foreach ($events as $eventKey => $eventLabel)
                        <option value="{{ $eventKey }}" @selected(($filters['event'] ?? '') === $eventKey)>{{ $eventLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-3 col-xl-2">
                <label class="form-label small" for="from">From</label>
                <input type="date" id="from" name="from" value="{{ $filters['from'] ?? '' }}" class="form-control">
            </div>
            <div class="col-6 col-md-3 col-xl-2">
                <label class="form-label small" for="to">To</label>
                <input type="date" id="to" name="to" value="{{ $filters['to'] ?? '' }}" class="form-control">
            </div>
            <div class="col-12 col-xl-1 d-flex gap-2">
                <button class="btn btn-outline-secondary flex-fill">Show</button>
            </div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table card-table">
            <thead><tr><th class="w-1">When</th><th>What happened</th><th>Who</th><th class="d-none d-lg-table-cell">From</th></tr></thead>
            <tbody>
            @forelse ($logs as $log)
                <tr>
                    <td class="text-secondary text-nowrap small">{{ dhaka_time($log->created_at) }}</td>
                    <td>
                        <span class="event-dot event-{{ $log->event }}" aria-hidden="true"></span>{{ $log->description }}
                        @if ($log->changes)
                            <ul class="change-list">
                                @foreach ($log->changes as $field => [$old, $new])
                                    <li>{{ \Illuminate\Support\Str::headline($field) }}: <del>{{ $old === null || $old === '' ? 'empty' : \Illuminate\Support\Str::limit((string) $old, 80) }}</del> to <ins>{{ $new === null || $new === '' ? 'empty' : \Illuminate\Support\Str::limit((string) $new, 80) }}</ins></li>
                                @endforeach
                            </ul>
                        @endif
                    </td>
                    <td class="text-nowrap">{{ $log->user?->name ?? 'System' }}</td>
                    <td class="text-secondary small d-none d-lg-table-cell">{{ $log->ip_address }}</td>
                </tr>
            @empty
                <tr><td colspan="4"><div class="empty-state">{!! icon('activity') !!}<p>Nothing recorded for these filters.</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($logs->hasPages())
        <div class="card-footer">{{ $logs->links() }}</div>
    @endif
</div>
@endsection
