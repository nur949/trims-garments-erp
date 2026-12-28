@extends('admin.layout')
@section('title', 'My profile')

@section('content')
<form method="POST" action="{{ route('admin.profile.update') }}">
    @csrf @method('PUT')
    <div class="card form-narrow">
        <div class="card-body">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label required" for="name">Name</label>
                    <input id="name" name="name" value="{{ old('name', $user->name) }}" class="form-control" required maxlength="120">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label" for="phone">Mobile</label>
                    <input id="phone" name="phone" value="{{ old('phone', $user->phone) }}" class="form-control" inputmode="tel">
                </div>
                <div class="col-12 mb-3">
                    <label class="form-label" for="email">Email</label>
                    <input id="email" value="{{ $user->email }}" class="form-control" disabled>
                    <div class="form-hint">Ask an admin to change your sign in email.</div>
                </div>
                <hr class="my-3">
                <div class="col-md-4 mb-3">
                    <label class="form-label" for="current_password">Current password</label>
                    <input type="password" id="current_password" name="current_password" class="form-control" autocomplete="current-password">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label" for="password">New password</label>
                    <input type="password" id="password" name="password" class="form-control" autocomplete="new-password">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label" for="password_confirmation">Repeat new password</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" autocomplete="new-password">
                </div>
            </div>
        </div>
    </div>
    <div class="form-actions">
        <button class="btn btn-primary">Save profile</button>
    </div>
</form>
@endsection
