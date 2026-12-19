@extends('layouts.erp')
@section('title', 'Users')

@section('content')
<header class="tk-header">
    <div class="tk-greeting"><h1><span>Users &amp; Roles</span></h1><p>Staff accounts and what they can access</p></div>
    <div class="align-self-center d-flex gap-2">
        <a href="{{ route('roles.index') }}" class="tk-btn tk-btn-ghost"><i class="bi bi-shield-lock"></i> Roles</a>
        @can('users.create')
            <a href="{{ route('users.create') }}" class="tk-btn"><i class="bi bi-plus"></i> New User</a>
        @endcan
    </div>
</header>

@include('partials.alerts')

<section class="tk-glass tk-card">
    <form class="tk-search mb-3" method="GET">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search name, email, phone..." class="form-control tk-input">
        <button class="tk-btn">Search</button>
        @if (request('q')) <a href="{{ route('users.index') }}" class="tk-btn tk-btn-ghost">Clear</a> @endif
    </form>

    <div class="table-responsive">
        <table class="table tk-table table-hover align-middle mb-0">
            <thead><tr><th>User</th><th>Phone</th><th>Role</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($users as $u)
                <tr>
                    <td>{{ $u->name }}@if ($u->id === auth()->id()) <span class="tk-row-sub d-inline">(you)</span>@endif
                        <div class="tk-row-sub">{{ $u->email }}</div></td>
                    <td>{{ $u->phone ?? '-' }}</td>
                    <td><span class="tk-pill {{ $u->getRoleNames()->first() ? 'high' : 'danger' }}">{{ $u->getRoleNames()->first() ?? 'No role' }}</span></td>
                    <td><span class="tk-pill {{ $u->is_active ? 'low' : 'danger' }}">{{ $u->is_active ? 'Active' : 'Inactive' }}</span></td>
                    <td class="tk-actions">
                        @can('users.edit')
                            <a href="{{ route('users.edit', $u) }}" class="btn btn-tk" title="Edit"><i class="bi bi-pencil"></i></a>
                        @endcan
                        @can('users.delete')
                            @if ($u->id !== auth()->id())
                                <form method="POST" action="{{ route('users.destroy', $u) }}" class="d-inline"
                                      onsubmit="return confirm('Delete this user?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-tk del" title="Delete"><i class="bi bi-trash"></i></button>
                                </form>
                            @endif
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="tk-empty">No users found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $users->links() }}</div>
</section>
@endsection
