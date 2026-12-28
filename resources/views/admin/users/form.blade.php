@extends('admin.layout')
@section('title', $user->exists ? 'Edit user' : 'Add user')
@if ($user->exists)
    @section('crumb', $user->name)
@endif
@section('actions')
    <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">{!! icon('arrow-left') !!} Back</a>
@endsection

@php
    $chosenCompanies = array_map('intval', old('companies', $companyIds));
    $chosenWarehouses = array_map('intval', old('warehouses', $warehouseIds));
    $isAdmin = (bool) old('is_admin', $user->is_admin);
@endphp

@section('content')
<form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" autocomplete="off">
    @csrf
    @if ($user->exists) @method('PUT') @endif

    <div class="row row-cards">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header"><h2 class="card-title">Account</h2></div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label required" for="name">Full name</label>
                            <input id="name" name="name" value="{{ old('name', $user->name) }}" class="form-control" required maxlength="120">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="phone">Mobile</label>
                            <input id="phone" name="phone" value="{{ old('phone', $user->phone) }}" class="form-control" inputmode="tel" placeholder="01XXXXXXXXX">
                        </div>
                        <div class="col-12 mb-3">
                            <label class="form-label required" for="email">Email (used to sign in)</label>
                            <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" class="form-control" required autocomplete="off">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label {{ $user->exists ? '' : 'required' }}" for="password">{{ $user->exists ? 'New password' : 'Password' }}</label>
                            <input type="password" id="password" name="password" class="form-control" autocomplete="new-password" @required(! $user->exists) aria-describedby="password_hint">
                            <div class="form-hint" id="password_hint">{{ $user->exists ? 'Leave empty to keep the current one. ' : '' }}10 or more characters with upper and lower case, a number and a symbol.</div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="password_confirmation">Repeat password</label>
                            <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" autocomplete="new-password">
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mt-3">
                <div class="card-header"><h2 class="card-title">Where they work</h2></div>
                <div class="card-body">
                    <fieldset class="mb-3">
                        <legend class="form-label required">Companies</legend>
                        <div class="check-grid">
                            @foreach ($companies as $company)
                                <label class="form-check">
                                    <input type="checkbox" class="form-check-input" name="companies[]" value="{{ $company->id }}" @checked(in_array($company->id, $chosenCompanies, true))>
                                    <span class="form-check-label">{{ $company->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    @if ($warehouses->isNotEmpty())
                        <fieldset>
                            <legend class="form-label">Warehouses they may move stock in</legend>
                            <div class="check-grid">
                                @foreach ($warehouses as $warehouse)
                                    <label class="form-check">
                                        <input type="checkbox" class="form-check-input" name="warehouses[]" value="{{ $warehouse->id }}" @checked(in_array($warehouse->id, $chosenWarehouses, true))>
                                        <span class="form-check-label">{{ $warehouse->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                            <div class="form-hint">Leave all unticked to allow every warehouse they can see.</div>
                        </fieldset>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-header"><h2 class="card-title">Access</h2></div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label {{ $isAdmin ? '' : 'required' }}" for="role_id">Role</label>
                        <select id="role_id" name="role_id" class="form-select">
                            <option value="">{{ $isAdmin ? 'None needed' : 'Choose' }}</option>
                            @foreach ($roles as $role)
                                <option value="{{ $role->id }}" @selected((string) old('role_id', $user->role_id) === (string) $role->id)>{{ $role->name }}</option>
                            @endforeach
                        </select>
                        @can('roles.create')
                            <a href="{{ route('admin.roles.create') }}" class="small d-inline-block mt-1">Make a new role</a>
                        @endcan
                    </div>
                    @if ($canGrantAdmin)
                        <label class="form-check form-switch mb-3">
                            <input type="hidden" name="is_admin" value="0">
                            <input type="checkbox" class="form-check-input" name="is_admin" value="1" @checked($isAdmin) aria-describedby="admin_hint">
                            <span class="form-check-label">Super admin</span>
                        </label>
                        <div class="form-hint mt-n2 mb-3" id="admin_hint">Sees every company and can do everything. Keep this to one or two people.</div>
                    @endif
                    <label class="form-check form-switch m-0">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" class="form-check-input" name="is_active" value="1" @checked(old('is_active', $user->is_active))>
                        <span class="form-check-label">Can sign in</span>
                    </label>
                </div>
            </div>
            @if ($user->exists)
                <p class="small text-secondary px-1 mt-2">Last sign in {{ $user->last_login_at ? dhaka_time($user->last_login_at) : 'never' }}</p>
            @endif
        </div>
    </div>

    <div class="form-actions">
        <button class="btn btn-primary">{{ $user->exists ? 'Save changes' : 'Add user' }}</button>
        <a href="{{ route('admin.users.index') }}" class="btn btn-link">Cancel</a>
    </div>
</form>
@endsection
