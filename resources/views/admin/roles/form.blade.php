@extends('admin.layout')
@section('title', $role->exists ? 'Edit role' : 'Add role')
@if ($role->exists)
    @section('crumb', $role->name)
@endif
@section('actions')
    <a href="{{ route('admin.roles.index') }}" class="btn btn-outline-secondary">{!! icon('arrow-left') !!} Back</a>
@endsection

@php
    $actions = config('permissions.actions');
    $granted = old('permissions', $role->permissions ?? []);
@endphp

@section('content')
<form method="POST" action="{{ $role->exists ? route('admin.roles.update', $role) : route('admin.roles.store') }}">
    @csrf
    @if ($role->exists) @method('PUT') @endif

    <div class="card mb-3">
        <div class="card-body">
            <div class="row">
                <div class="col-md-5 mb-3 mb-md-0">
                    <label class="form-label required" for="name">Role name</label>
                    <input id="name" name="name" value="{{ old('name', $role->name) }}" class="form-control" required maxlength="80" placeholder="For example Store keeper">
                </div>
                <div class="col-md-7">
                    <label class="form-label" for="description">What this role is for</label>
                    <input id="description" name="description" value="{{ old('description', $role->description) }}" class="form-control" maxlength="255" placeholder="For example Receives goods and moves stock between godowns">
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Permissions</h2>
            <span class="ms-auto small text-secondary d-none d-md-inline">A section needs View before anything else counts.</span>
        </div>
        <div class="table-responsive">
            <table class="table card-table perm-table">
                <thead>
                <tr>
                    <th>Section</th>
                    @foreach ($actions as $label)
                        <th>{{ $label }}</th>
                    @endforeach
                </tr>
                </thead>
                <tbody>
                @foreach (config('permissions.groups') as $groupName => $modules)
                    <tr class="perm-group"><td colspan="{{ count($actions) + 1 }}">{{ $groupName }}</td></tr>
                    @foreach ($modules as $module => $definition)
                        <tr>
                            <td>{{ $definition['label'] }}</td>
                            @foreach ($actions as $action => $label)
                                <td>
                                    @if (in_array($action, $definition['actions'], true))
                                        <label class="form-check" title="{{ $label }}: {{ $definition['label'] }}">
                                            <input type="checkbox" class="form-check-input" name="permissions[{{ $module }}][]" value="{{ $action }}"
                                                   @checked(in_array($action, $granted[$module] ?? [], true))
                                                   aria-label="{{ $label }} {{ strtolower($definition['label']) }}">
                                        </label>
                                    @else
                                        <span class="perm-none" aria-hidden="true">-</span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="form-actions">
        <button class="btn btn-primary">{{ $role->exists ? 'Save role' : 'Add role' }}</button>
        <a href="{{ route('admin.roles.index') }}" class="btn btn-link">Cancel</a>
    </div>
</form>
@endsection
