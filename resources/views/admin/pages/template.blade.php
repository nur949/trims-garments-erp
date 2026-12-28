@extends('admin.layout')
@section('title', $page['title'])
@section('subtitle', $page['subtitle'])
@section('actions')
    @if (($page['kind'] ?? null) === 'report')
        <button type="button" class="btn btn-outline-secondary">{!! icon('download') !!} Excel (CSV)</button>
    @elseif ($page['action'])
        <button type="button" class="btn btn-primary">{!! icon('plus') !!} {{ $page['action'] }}</button>
    @endif
@endsection

@php
    use App\Support\SampleRows;

    $isReport = ($page['kind'] ?? null) === 'report';
    $rows = $page['rows'];
    $columns = $page['columns'];
    $statement = collect($rows)->contains(fn ($r) => in_array(substr((string) $r[0], 0, 1), ['#', '='], true));

    // A column adds up when every filled cell is a plain amount and the heading is not a rate.
    $summable = [];
    $decimals = [];
    foreach ($columns as $i => [$label, $align]) {
        $values = array_filter(array_column($rows, $i), fn ($v) => $v !== '');
        $plain = $values && collect($values)->every(fn ($v) => SampleRows::amount((string) $v) !== null);
        if ($align === 'end' && $plain && ! preg_match('/%|avg|rate|balance|margin|min|max|code|days|rating/i', $label)) {
            $summable[$i] = array_sum(array_map(fn ($v) => SampleRows::amount((string) $v), $values));
            $decimals[$i] = collect($values)->contains(fn ($v) => str_contains((string) $v, '.')) ? 2 : 0;
        }
    }
    $showTotals = ! $statement && $summable && ($isReport || ($page['totals'] ?? false));
    // A chart only helps when every row has a value in that column (not for debit / credit pairs).
    $chartColumn = $isReport && ! $statement && count($rows) >= 3 ? array_key_last($summable) : null;
    if ($chartColumn !== null && collect($rows)->contains(fn ($r) => ($r[$chartColumn] ?? '') === '')) {
        $chartColumn = null;
    }
    $chartMax = $chartColumn !== null ? max(array_map(fn ($r) => abs(SampleRows::amount((string) ($r[$chartColumn] ?? '0')) ?? 0), $rows)) : 0;
    $fmt = fn (float $n, int $i) => number_format($n, $decimals[$i] ?? 0);
@endphp

@section('content')
<p class="template-note">{!! icon('layers') !!} Demo screen. The layout and columns are final; the figures are samples.</p>

@if ($isReport)
    <div class="report-periods" role="group" aria-label="Period">
        @foreach (['Today', 'This week', 'This month', 'This year', 'Custom'] as $period)
            <button type="button" class="report-period {{ $period === 'This month' ? 'is-current' : '' }}">{{ $period }}</button>
        @endforeach
    </div>

    @if (! $statement && $summable)
        <div class="report-summary">
            @foreach (array_slice($summable, 0, 4, true) as $i => $sum)
                <div class="card report-stat">
                    <div class="report-stat-label">{{ $columns[$i][0] }}</div>
                    <div class="report-stat-value">{{ $fmt($sum, $i) }}</div>
                    <div class="report-stat-note">Total for {{ count($rows) }} rows</div>
                </div>
            @endforeach
        </div>
    @endif

    @if ($chartColumn !== null && $chartMax > 0)
        <div class="card mb-3">
            <div class="card-header"><h2 class="card-title">{{ $columns[$chartColumn][0] }} by {{ strtolower($columns[0][0]) }}</h2></div>
            <div class="card-body">
                <ul class="hbar-chart">
                    @foreach ($rows as $row)
                        @php $value = SampleRows::amount((string) ($row[$chartColumn] ?? '0')) ?? 0; @endphp
                        <li>
                            <span class="hbar-label">{{ $row[0] }}</span>
                            <span class="hbar-track"><span class="hbar-fill {{ $value < 0 ? 'is-negative' : '' }}" style="width: {{ max(1, round(abs($value) / $chartMax * 100)) }}%"></span></span>
                            <span class="hbar-value">{{ $row[$chartColumn] }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif
@endif

<div class="card">
    @if ($page['filters'])
        <div class="card-body border-bottom py-3">
            <form class="template-filters" method="GET">
                @foreach ($page['filters'] as $filter)
                    <label class="visually-hidden" for="filter-{{ $loop->index }}">{{ $filter }}</label>
                    @if (str_contains(strtolower($filter), 'date') || $filter === 'Month' || $filter === 'Statement date')
                        <input type="{{ $filter === 'Month' ? 'month' : 'date' }}" id="filter-{{ $loop->index }}" class="form-control" aria-label="{{ $filter }}">
                    @elseif (str_starts_with($filter, 'Search'))
                        <input type="search" id="filter-{{ $loop->index }}" class="form-control" placeholder="{{ $filter }}">
                    @else
                        <select id="filter-{{ $loop->index }}" class="form-select">
                            <option>{{ $filter }}: all</option>
                        </select>
                    @endif
                @endforeach
                <button type="button" class="btn btn-outline-secondary">Show</button>
            </form>
        </div>
    @endif
    <div class="table-responsive">
        <table class="table table-vcenter card-table {{ $statement ? 'statement-table' : '' }}">
            <thead>
            <tr>
                @foreach ($columns as [$label, $align])
                    <th class="{{ $align === 'end' ? 'text-end' : '' }}">{{ $label }}</th>
                @endforeach
            </tr>
            </thead>
            <tbody>
            @foreach ($rows as $row)
                @php
                    $marker = substr((string) $row[0], 0, 1);
                    $rowClass = $marker === '#' ? 'statement-heading' : ($marker === '=' ? 'statement-total' : '');
                @endphp
                <tr class="{{ $rowClass }}">
                    @foreach ($row as $i => $cell)
                        @php
                            [$label, $align] = $columns[$i] ?? ['', 'start'];
                            $cell = $i === 0 && $rowClass ? substr((string) $cell, 1) : (string) $cell;
                            $negative = $align === 'end' && str_starts_with($cell, '-');
                        @endphp
                        <td class="{{ $align === 'end' ? 'text-end tabular text-nowrap' : '' }} {{ $i === 0 && ! $statement ? 'fw-medium text-nowrap' : '' }} {{ in_array($label, ['Date', 'Status', 'From', 'To'], true) ? 'text-nowrap' : '' }} {{ $negative ? 'amount-negative' : '' }}">
                            @if ($label === 'Status' || $label === 'Alert')
                                <span class="badge {{ match (true) {
                                    in_array($cell, ['Draft', 'Waiting', 'Waiting for approval', 'Not yet', 'Booked', 'Planned'], true) => 'bg-yellow-lt',
                                    in_array($cell, ['Unpaid', 'Below minimum', 'Inactive'], true) || str_contains($cell, 'expires') => 'bg-red-lt',
                                    in_array($cell, ['Open', 'Partly done', 'Partly paid', 'Shipped', 'Above maximum'], true) => 'bg-blue-lt',
                                    default => 'bg-green-lt',
                                } }}">{{ $cell }}</span>
                            @elseif ($negative)
                                ({{ ltrim($cell, '-') }})
                            @else
                                {{ $cell }}
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
            </tbody>
            @if ($showTotals)
                <tfoot>
                <tr class="report-total">
                    @foreach ($columns as $i => [$label, $align])
                        <td class="{{ $align === 'end' ? 'text-end tabular text-nowrap' : '' }}">{{ $i === 0 ? 'Total' : (isset($summable[$i]) ? $fmt($summable[$i], $i) : '') }}</td>
                    @endforeach
                </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>
@endsection
