@extends('admin.layout')
@section('title', 'Overview')
@section('subtitle', $company->name.($year ? ', '.$year->name : ''))

@section('content')
<p class="template-note">{!! icon('layers') !!} Trading figures below are samples that show the layout. They switch to live numbers as each module is built.</p>

<div class="overview-cards">
    @foreach ($sample['cards'] as [$label, $value, $note, $trend, $direction, $iconName, $tone, $page])
        @php $url = $page ? route('admin.page', $page) : route('admin.resource.index', 'lcs'); @endphp
        <a href="{{ $url }}" class="card overview-card">
            <div class="overview-card-top">
                <span class="overview-icon tone-{{ $tone }}">{!! icon($iconName) !!}</span>
                <span class="overview-trend {{ $direction === 'up' ? 'is-up' : 'is-down' }}">{{ $trend }}</span>
            </div>
            <div class="overview-value">{{ $value }}</div>
            <div class="overview-label">{{ $label }}</div>
            <div class="overview-note">{{ $note }}</div>
        </a>
    @endforeach
</div>

<div class="row row-cards">
    <div class="col-xl-8">
        <div class="card h-100">
            <div class="card-header">
                <h2 class="card-title">Sales summary</h2>
            </div>
            <div class="card-body chart-tabs">
                @foreach (['daily' => 'Daily', 'monthly' => 'Monthly', 'yearly' => 'Yearly'] as $period => $label)
                    <input type="radio" name="sales-period" id="period-{{ $period }}" class="chart-tab-input" @checked($loop->first)>
                    <label for="period-{{ $period }}" class="chart-tab">{{ $label }}</label>
                @endforeach
                @foreach ($sample['sales'] as $period => $bars)
                    @php $max = max(array_column($bars, 1)) ?: 1; @endphp
                    <div class="chart-panel chart-panel-{{ $period }}" role="img" aria-label="{{ ucfirst($period) }} sales">
                        <div class="bar-chart" style="--bars: {{ count($bars) }}">
                            @foreach ($bars as [$name, $value])
                                <div class="bar-col">
                                    <span class="bar-value">{{ $value ?: '-' }}</span>
                                    <span class="bar" style="height: {{ max(2, round($value / $max * 100)) }}%"></span>
                                    <span class="bar-label">{{ $name }}</span>
                                </div>
                            @endforeach
                        </div>
                        <p class="chart-unit">{{ $period === 'daily' ? 'Tk thousand, last 7 days' : ($period === 'monthly' ? 'Tk million per month' : 'Tk million per financial year') }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card h-100">
            <div class="card-header"><h2 class="card-title">Purchase summary</h2></div>
            <div class="table-responsive">
                <table class="table card-table table-vcenter">
                    <thead><tr><th>This month</th><th class="text-end">Docs</th><th class="text-end">Tk</th></tr></thead>
                    <tbody>
                    @foreach ($sample['purchase'] as [$label, $count, $amount])
                        <tr><td>{{ $label }}</td><td class="text-end tabular">{{ $count }}</td><td class="text-end tabular">{{ $amount }}</td></tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><h2 class="card-title">Top selling products</h2></div>
            <div class="table-responsive">
                <table class="table card-table table-vcenter">
                    <thead><tr><th>Product</th><th class="text-end">Sold</th><th class="text-end">Tk</th></tr></thead>
                    <tbody>
                    @foreach ($sample['top'] as [$name, $qty, $amount])
                        <tr><td>{{ $name }}</td><td class="text-end tabular text-nowrap">{{ $qty }}</td><td class="text-end tabular">{{ $amount }}</td></tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><h2 class="card-title">Low stock alerts</h2></div>
            <div class="table-responsive">
                <table class="table card-table table-vcenter">
                    <thead><tr><th>Product</th><th>Warehouse</th><th class="text-end">On hand</th><th class="text-end">Min</th></tr></thead>
                    <tbody>
                    @foreach ($sample['low'] as [$name, $warehouse, $onHand, $min])
                        <tr><td>{{ $name }}</td><td class="text-secondary">{{ $warehouse }}</td><td class="text-end tabular text-danger">{{ $onHand }}</td><td class="text-end tabular">{{ $min }}</td></tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><h2 class="card-title">Recent transactions</h2></div>
            <div class="table-responsive">
                <table class="table card-table table-vcenter">
                    <tbody>
                    @foreach ($sample['recent'] as [$number, $type, $party, $amount])
                        <tr><td class="fw-medium text-nowrap">{{ $number }}</td><td>{{ $type }}<div class="small text-secondary">{{ $party }}</div></td><td class="text-end tabular text-nowrap">{{ $amount }}</td></tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><h2 class="card-title">Pending orders and approvals</h2></div>
            <div class="table-responsive">
                <table class="table card-table table-vcenter">
                    <tbody>
                    @foreach ($sample['pending'] as [$number, $type, $party, $status])
                        <tr><td class="fw-medium text-nowrap">{{ $number }}</td><td>{{ $type }}<div class="small text-secondary">{{ $party }}</div></td><td class="text-end"><span class="badge bg-yellow-lt">{{ $status }}</span></td></tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><h2 class="card-title">Stock movement this month</h2></div>
            <div class="table-responsive">
                <table class="table card-table table-vcenter">
                    <thead><tr><th>Movement</th><th class="text-end">In</th><th class="text-end">Out</th></tr></thead>
                    <tbody>
                    @foreach ($sample['movement'] as [$type, $in, $out])
                        <tr><td>{{ $type }}</td><td class="text-end tabular">{{ $in ? number_format($in) : '-' }}</td><td class="text-end tabular">{{ $out ? number_format($out) : '-' }}</td></tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @if ($me->canDo('activity'))
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">
                    <h2 class="card-title">Recent activity</h2>
                    <a href="{{ route('admin.activity.index') }}" class="ms-auto small">See all</a>
                </div>
                @if ($activity->isEmpty())
                    <div class="empty-state">{!! icon('activity') !!}<p>Changes people make show up here.</p></div>
                @else
                    <ul class="feed">
                        @foreach ($activity as $log)
                            <li>
                                <span class="event-dot event-{{ $log->event }}" aria-hidden="true"></span>{{ $log->description }}
                                <div class="feed-meta">{{ $log->user?->name ?? 'System' }}, {{ dhaka_time($log->created_at) }}</div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    @endif

    @if ($setup)
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Company setup</h2>
                    <span class="ms-auto text-secondary small">{{ collect($setup)->where('done', true)->count() }} of {{ count($setup) }} done</span>
                </div>
                <ul class="setup-list">
                    @foreach ($setup as $step)
                        <li class="{{ $step['done'] ? 'setup-done' : 'setup-todo' }}">
                            {!! icon($step['done'] ? 'check-circle' : 'circle') !!}
                            <div>
                                <div class="fw-medium">{{ $step['label'] }}</div>
                                <div class="setup-hint">{{ $step['hint'] }}</div>
                            </div>
                            <a href="{{ $step['url'] }}" class="btn btn-sm {{ $step['done'] ? 'btn-ghost-secondary' : 'btn-outline-primary' }}">{{ $step['done'] ? 'Review' : 'Set up' }}</a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif
</div>
@endsection
