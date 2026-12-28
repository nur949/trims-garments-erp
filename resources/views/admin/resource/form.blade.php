@extends('admin.layout')
@section('title', $item->exists ? 'Edit '.lc_label($res['singular']) : 'Add '.lc_label($res['singular']))
@if ($item->exists)
    @section('crumb', \Illuminate\Support\Str::limit((string) ($item->{$res['label'] ?? 'name'} ?? $res['singular']), 40))
@endif
@section('actions')
    <a href="{{ isset($res['index_route']) ? route($res['index_route']) : route('admin.resource.index', $res['key']) }}" class="btn btn-outline-secondary">{!! icon('arrow-left') !!} Back</a>
@endsection

@php
    $fields = collect($res['fields'])
        ->reject(fn ($f) => $item->exists && ! empty($f['create_only']))
        ->reject(fn ($f, $name) => $name === 'branch_id' && \App\Support\BranchScope::locked());
    $main = $fields->filter(fn ($f) => empty($f['group']));
    $side = $fields->filter(fn ($f) => ! empty($f['group']))->groupBy(fn ($f) => $f['group'], true);
@endphp

@section('content')
<form method="POST" enctype="multipart/form-data"
      action="{{ $item->exists ? route('admin.resource.update', [$res['key'], $item->id]) : route('admin.resource.store', $res['key']) }}">
    @csrf
    @if ($item->exists) @method('PUT') @endif

    <div class="row row-cards">
        <div class="{{ $side->isNotEmpty() ? 'col-lg-8' : 'col-lg-9' }}">
            <div class="card">
                <div class="card-body">
                    <div class="row">
                        @foreach ($main as $name => $field)
                            <div class="col-md-{{ $field['col'] ?? 12 }}">
                                @include('admin.partials.field', ['name' => $name, 'field' => $field, 'value' => $item->{$name}])
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        @if ($side->isNotEmpty())
            <div class="col-lg-4">
                @foreach ($side as $groupName => $groupFields)
                    <div class="card mb-3">
                        <div class="card-header"><h2 class="card-title">{{ $groupName }}</h2></div>
                        <div class="card-body">
                            @foreach ($groupFields as $name => $field)
                                @include('admin.partials.field', ['name' => $name, 'field' => $field, 'value' => $item->{$name}])
                            @endforeach
                        </div>
                    </div>
                @endforeach
                @if ($item->exists && $item->updated_at)
                    <p class="small text-secondary px-1">Last changed {{ dhaka_time($item->updated_at) }}</p>
                @endif
            </div>
        @endif
    </div>

    <div class="form-actions">
        <button class="btn btn-primary">{{ $item->exists ? 'Save changes' : 'Add '.lc_label($res['singular']) }}</button>
        <a href="{{ isset($res['index_route']) ? route($res['index_route']) : route('admin.resource.index', $res['key']) }}" class="btn btn-link">Cancel</a>
    </div>
</form>
@endsection
