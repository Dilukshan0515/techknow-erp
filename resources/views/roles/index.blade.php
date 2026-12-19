@extends('layouts.erp')
@section('title', 'Roles')

@section('content')
<header class="tk-header">
    <div class="tk-greeting"><h1><span>Roles &amp; Permissions</span></h1><p>Decide what each role can see and do</p></div>
    <div class="align-self-center d-flex gap-2">
        <a href="{{ route('users.index') }}" class="tk-btn tk-btn-ghost"><i class="bi bi-people"></i> Users</a>
        @can('users.create')
            <a href="{{ route('roles.create') }}" class="tk-btn"><i class="bi bi-plus"></i> New Role</a>
        @endcan
    </div>
</header>

@include('partials.alerts')

<section class="tk-glass tk-card">
    <div class="table-responsive">
        <table class="table tk-table table-hover align-middle mb-0">
            <thead><tr><th>Role</th><th>Users</th><th>Permissions</th><th></th></tr></thead>
            <tbody>
            @foreach ($roles as $r)
                <tr>
                    <td>{{ $r->name }}
                        @if (in_array($r->name, $builtin)) <span class="tk-row-sub d-inline">· built-in</span> @endif</td>
                    <td>{{ $r->users_count }}</td>
                    <td>{{ $r->name === 'Admin' ? 'All' : $r->permissions_count }}</td>
                    <td class="tk-actions">
                        @if ($r->name === 'Admin')
                            <i class="bi bi-lock tk-muted" title="Admin is locked"></i>
                        @else
                            @can('users.edit')
                                <a href="{{ route('roles.edit', $r) }}" class="btn btn-tk" title="Edit"><i class="bi bi-pencil"></i></a>
                            @endcan
                            @can('users.delete')
                                @if (!in_array($r->name, $builtin))
                                    <form method="POST" action="{{ route('roles.destroy', $r) }}" class="d-inline"
                                          onsubmit="return confirm('Delete this role?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-tk del" title="Delete"><i class="bi bi-trash"></i></button>
                                    </form>
                                @endif
                            @endcan
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</section>
@endsection
