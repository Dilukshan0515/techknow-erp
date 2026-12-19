@extends('layouts.erp')
@section('title', $role->exists ? 'Edit Role' : 'New Role')

@section('content')
<header class="tk-header">
    <div class="tk-greeting"><h1><span>{{ $role->exists ? 'Edit Role: ' . $role->name : 'New Role' }}</span></h1></div>
    <a href="{{ route('roles.index') }}" class="tk-btn tk-btn-ghost align-self-center">Back</a>
</header>

@include('partials.alerts')

<form method="POST" action="{{ $role->exists ? route('roles.update', $role) : route('roles.store') }}">
    @csrf
    @if ($role->exists) @method('PUT') @endif

    <section class="tk-glass tk-card mb-3" style="max-width:420px">
        @if ($locked)
            <div class="tk-label">Role name</div>
            <input class="form-control tk-input" value="{{ $role->name }}" disabled>
            <div class="tk-row-sub mt-1">Built-in role names cannot be changed.</div>
        @else
            <x-field name="name" label="Role name" :value="$role->name" required />
        @endif
    </section>

    @error('permissions.*') <div class="alert alert-danger tk-alert">{{ $message }}</div> @enderror

    <section class="tk-glass tk-card mb-3">
        <h2 class="tk-card-title">Permissions</h2>
        <div class="table-responsive">
            <table class="table tk-table tk-matrix align-middle mb-0">
                <thead>
                    <tr><th>Module</th>@foreach ($actions as $a)<th>{{ ucfirst($a) }}</th>@endforeach<th>All</th></tr>
                </thead>
                <tbody>
                @foreach ($modules as $m)
                    <tr>
                        <td>{{ ucfirst($m) }}</td>
                        @foreach ($actions as $a)
                            <td>
                                <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $m }}.{{ $a }}"
                                       @checked(in_array("$m.$a", old('permissions', $granted)))>
                            </td>
                        @endforeach
                        <td>
                            <input class="form-check-input" type="checkbox"
                                   onclick="this.closest('tr').querySelectorAll('input[name]').forEach(c => c.checked = this.checked)">
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="tk-row-sub mt-2">"View" lets a role open the module. The sidebar icon appears only with View.</div>
    </section>

    <button class="tk-btn px-4">{{ $role->exists ? 'Update' : 'Create' }} Role</button>
</form>
@endsection
