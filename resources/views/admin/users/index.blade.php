@extends('admin.layout')
@section('title', 'Users')
@section('actions')
    @can('users.create')
        <a href="{{ route('admin.users.create') }}" class="btn btn-primary">{!! icon('plus') !!} Add user</a>
    @endcan
@endsection

@section('content')
<div class="card">
    <div class="card-body border-bottom py-3">
        <form class="d-flex flex-wrap gap-2 align-items-center" method="GET">
            <input type="search" class="form-control list-search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Name, email or mobile" aria-label="Search users">
            <select name="role" class="form-select w-auto" aria-label="Role" data-autosubmit>
                <option value="">All roles</option>
                @foreach ($roles as $roleId => $roleName)
                    <option value="{{ $roleId }}" @selected((string) ($filters['role'] ?? '') === (string) $roleId)>{{ $roleName }}</option>
                @endforeach
            </select>
            <button class="btn btn-outline-secondary">Search</button>
            @if (array_filter($filters))
                <a href="{{ route('admin.users.index') }}" class="btn btn-link">Clear</a>
            @endif
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead><tr><th>Name</th><th>Role</th><th>Last sign in</th><th>Status</th><th class="w-1"></th></tr></thead>
            <tbody>
            @forelse ($users as $user)
                @php $canTouch = ! $user->is_admin || $me->is_admin; @endphp
                <tr>
                    <td>
                        <div class="fw-medium">{{ $user->name }}</div>
                        <div class="small text-secondary text-break-all">{{ $user->email }}</div>
                    </td>
                    <td>
                        {{ $user->role_label }}
                    </td>
                    <td class="text-secondary text-nowrap">{{ $user->last_login_at ? dhaka_time($user->last_login_at) : 'Never' }}</td>
                    <td>@if ($user->is_active)<span class="badge bg-green-lt">Active</span>@else<span class="badge bg-secondary-lt">Switched off</span>@endif</td>
                    <td>
                        <div class="btn-list flex-nowrap">
                            @if ($canTouch && $me->canDo('users', 'edit'))
                                <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-sm">Edit</a>
                            @endif
                            @if ($canTouch && ! $user->is($me) && $me->canDo('users', 'delete'))
                                <form method="POST" action="{{ route('admin.users.destroy', $user) }}" data-confirm="Remove {{ $user->name }}? They can no longer sign in. Their history is kept.">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-ghost-danger btn-icon" aria-label="Remove {{ $user->name }}">{!! icon('trash') !!}</button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5"><div class="empty-state"><p>No users match that search.</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($users->hasPages())
        <div class="card-footer">{{ $users->links() }}</div>
    @endif
</div>
@endsection
