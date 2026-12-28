@extends('admin.layout')
@section('title', 'Reports')
@section('subtitle', 'Every report opens with this month and can be filtered by date, warehouse or party, exported to Excel (CSV) and printed or saved as PDF.')

@section('content')
<div class="report-groups">
    @foreach ($groups as $group => $reports)
        <section class="card">
            <div class="card-header"><h2 class="card-title">{{ $group }}</h2></div>
            <ul class="report-list">
                @foreach ($reports as $key => [$title, $subtitle])
                    <li>
                        <a href="{{ route('admin.page', 'reports.show.'.$key) }}">{{ $title }}</a>
                        <span>{{ $subtitle }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endforeach
</div>
@endsection
