@extends('admin.layout')
@section('title', $trashed ? $res['title'].': bin' : $res['title'])
@php
    $can = fn (string $action) => $me->canDo($res['module'], $action);
    $editable = $can('edit');
@endphp
@section('actions')
    @foreach ($res['links'] ?? [] as $link)
        <a href="{{ route($link['route']) }}" class="btn btn-outline-secondary">{!! icon($link['icon'] ?? 'arrow-right') !!} {{ $link['label'] }}</a>
    @endforeach
    @if (($res['export'] ?? false) && $can('export') && ! $trashed)
        <a href="{{ request()->fullUrlWithQuery(['export' => 1]) }}" class="btn btn-outline-secondary" data-no-ajax>{!! icon('download') !!} Export CSV</a>
    @endif
    @if ($res['creatable'] && $can('create') && ! $trashed)
        <a href="{{ route('admin.resource.create', $res['key']) }}" class="btn btn-primary">{!! icon('plus') !!} Add {{ lc_label($res['singular']) }}</a>
    @endif
@endsection

@section('content')
<div class="card">
    <div class="card-body border-bottom py-3">
        <div class="list-toolbar">
            <form class="d-flex flex-wrap gap-2 align-items-center flex-fill" method="GET">
                @if ($trashed)<input type="hidden" name="trashed" value="1">@endif
                <input type="search" class="form-control list-search" name="q" value="{{ request('q') }}" placeholder="Search {{ strtolower($res['title']) }}" aria-label="Search">
                @if ($filterOptions && $filterOptions->count())
                    <select name="filter" class="form-select w-auto" aria-label="Filter" data-autosubmit>
                        <option value="">All</option>
                        @foreach ($filterOptions as $optionValue => $optionLabel)
                            <option value="{{ $optionValue }}" @selected((string) request('filter') === (string) $optionValue)>{{ $optionLabel }}</option>
                        @endforeach
                    </select>
                @endif
                <button class="btn btn-outline-secondary">Search</button>
                @if (request('q') || request('filter'))
                    <a href="{{ route('admin.resource.index', array_filter([$res['key'], 'trashed' => $trashed ? 1 : null])) }}" class="btn btn-link">Clear</a>
                @endif
            </form>
            @if ($res['soft_deletes'] && $can('delete') && ($trashed || $trashCount))
                <nav class="list-tabs" aria-label="Show">
                    <a href="{{ route('admin.resource.index', $res['key']) }}" class="{{ $trashed ? '' : 'is-current' }}">In use</a>
                    <a href="{{ route('admin.resource.index', [$res['key'], 'trashed' => 1]) }}" class="{{ $trashed ? 'is-current' : '' }}">Bin{{ $trashCount ? ' ('.$trashCount.')' : '' }}</a>
                </nav>
            @endif
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead>
            <tr>
                @foreach ($res['columns'] as $name => $col)
                    <th class="{{ in_array($col['type'] ?? '', ['image', 'toggle']) ? 'w-1' : '' }} {{ in_array($col['type'] ?? '', ['money', 'number', 'count']) ? 'text-end' : '' }}">{{ $col['label'] ?? '' }}</th>
                @endforeach
                <th class="w-1"><span class="visually-hidden">Actions</span></th>
            </tr>
            </thead>
            <tbody>
            @forelse ($items as $item)
                @php $editUrl = $editable && ! $trashed ? route('admin.resource.edit', [$res['key'], $item->id]) : null; @endphp
                <tr>
                    @foreach ($res['columns'] as $name => $col)
                        @php
                            $value = $item->{$name};
                            $raw = $value instanceof \BackedEnum ? $value->value : $value;
                        @endphp
                        @switch($col['type'] ?? 'text')
                            @case('image')
                                <td>
                                    @if ($value)
                                        <img src="{{ media($value) }}" class="thumb" alt="" loading="lazy">
                                    @else
                                        <span class="thumb" aria-hidden="true">{!! icon('image') !!}</span>
                                    @endif
                                </td>
                                @break
                            @case('toggle')
                                <td>
                                    <label class="form-check form-switch m-0">
                                        <input class="form-check-input" type="checkbox" @checked($value)
                                               @if ($editable && ! $trashed && ($res['fields'][$name]['type'] ?? null) === 'toggle') data-toggle-url="{{ route('admin.resource.toggle', [$res['key'], $item->id]) }}" data-field="{{ $name }}" @else disabled @endif
                                               aria-label="{{ $col['label'] }}">
                                    </label>
                                    <span class="print-only">{{ $value ? 'Yes' : 'No' }}</span>
                                </td>
                                @break
                            @case('relation')
                                <td class="text-secondary">{{ $value?->{$col['attribute']} ?? '-' }}</td>
                                @break
                            @case('count')
                            @case('number')
                                <td class="text-end tabular">{{ is_numeric($value) ? qty($value) : $value }}</td>
                                @break
                            @case('money')
                                <td class="text-end tabular text-nowrap">{{ $value !== null ? money($value) : '-' }}</td>
                                @break
                            @case('option')
                                <td>{{ $col['options'][$raw] ?? $raw }}</td>
                                @break
                            @case('date')
                                <td class="text-secondary text-nowrap">{{ $value ? fmt_date($value) : '-' }}</td>
                                @break
                            @default
                                <td>
                                    @if ($loop->index === 0 || ($loop->index === 1 && (array_values($res['columns'])[0]['type'] ?? '') === 'image'))
                                        @if ($editUrl)
                                            <a href="{{ $editUrl }}" class="fw-medium text-reset">{{ \Illuminate\Support\Str::limit($raw, 70) }}</a>
                                        @else
                                            <span class="fw-medium">{{ \Illuminate\Support\Str::limit($raw, 70) }}</span>
                                        @endif
                                    @else
                                        {{ \Illuminate\Support\Str::limit($raw, 60) ?: '-' }}
                                    @endif
                                </td>
                        @endswitch
                    @endforeach
                    <td class="text-end">
                        <div class="btn-list flex-nowrap justify-content-end">
                            @if ($trashed)
                                <form method="POST" action="{{ route('admin.resource.restore', [$res['key'], $item->id]) }}">
                                    @csrf
                                    <button class="btn btn-sm">{!! icon('restore') !!} Restore</button>
                                </form>
                            @else
                                @if ($editUrl)
                                    <a href="{{ $editUrl }}" class="btn btn-sm">Edit</a>
                                @endif
                                @if ($res['deletable'] && $can('delete'))
                                    <form method="POST" action="{{ route('admin.resource.destroy', [$res['key'], $item->id]) }}"
                                          data-confirm="{{ $res['soft_deletes'] ? 'Move this '.lc_label($res['singular']).' to the bin? You can restore it later.' : 'Delete this '.lc_label($res['singular']).'? This cannot be undone.' }}">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-ghost-danger btn-icon" aria-label="Delete">{!! icon('trash') !!}</button>
                                    </form>
                                @endif
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($res['columns']) + 1 }}">
                        <div class="empty-state">
                            @if (request('q') || request('filter'))
                                <p>Nothing matches that search.</p>
                            @elseif ($trashed)
                                <p>The bin is empty.</p>
                            @else
                                <p>No {{ strtolower($res['title']) }} yet.</p>
                                @if ($res['creatable'] && $can('create'))
                                    <a href="{{ route('admin.resource.create', $res['key']) }}" class="btn btn-primary btn-sm">{!! icon('plus') !!} Add the first one</a>
                                @endif
                            @endif
                        </div>
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($items->hasPages())
        <div class="card-footer">{{ $items->links() }}</div>
    @endif
</div>
@endsection
