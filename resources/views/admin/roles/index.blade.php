@extends('admin.layout')
@section('title', 'Roles and permissions')
@section('subtitle', 'A role decides which sections a person can open and what they can do there. Company and branch limits are set on each user.')
@section('actions')
    @can('roles.create')
        <a href="{{ route('admin.roles.create') }}" class="btn btn-primary">{!! icon('plus') !!} Add role</a>
    @endcan
@endsection

@section('content')
<div class="card">
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead><tr><th>Role</th><th>Access</th><th class="text-end">People</th><th class="w-1"></th></tr></thead>
            <tbody>
            @forelse ($roles as $role)
                <tr>
                    <td>
                        @can('roles.edit')
                            <a href="{{ route('admin.roles.edit', $role) }}" class="fw-medium text-reset">{{ $role->name }}</a>
                        @else
                            <span class="fw-medium">{{ $role->name }}</span>
                        @endcan
                        @if ($role->description)<div class="small text-secondary">{{ $role->description }}</div>@endif
                    </td>
                    <td class="text-secondary">{{ $role->summary() }}</td>
                    <td class="text-end tabular">{{ $role->users_count }}</td>
                    <td>
                        <div class="btn-list flex-nowrap">
                            @can('roles.edit')
                                <a href="{{ route('admin.roles.edit', $role) }}" class="btn btn-sm">Edit</a>
                            @endcan
                            @can('roles.delete')
                                <form method="POST" action="{{ route('admin.roles.destroy', $role) }}" data-confirm="Delete the {{ $role->name }} role?">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-ghost-danger btn-icon" aria-label="Delete {{ $role->name }}">{!! icon('trash') !!}</button>
                                </form>
                            @endcan
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4"><div class="empty-state"><p>No roles yet.</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
