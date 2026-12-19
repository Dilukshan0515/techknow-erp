@extends('layouts.erp')
@section('title', 'Suppliers')

@section('content')
<header class="tk-header">
    <div class="tk-greeting"><h1><span>Suppliers</span></h1><p>Manage your supplier records</p></div>
    <a href="{{ route('suppliers.create') }}" class="tk-btn align-self-center"><i class="bi bi-plus"></i> New Supplier</a>
</header>

@include('partials.alerts')

<section class="tk-glass tk-card">
    <form class="tk-search mb-3" method="GET">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search name, contact, email..." class="form-control tk-input">
        <button class="tk-btn">Search</button>
        @if (request()->has('q')) <a href="{{ route('suppliers.index') }}" class="tk-btn tk-btn-ghost">Clear</a> @endif
    </form>

    <div class="table-responsive">
        <table class="table tk-table table-hover align-middle mb-0">
            <thead><tr><th>Name</th><th>Contact Person</th><th>Contact</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($suppliers as $s)
                <tr>
                    <td>{{ $s->name }}</td>
                    <td>{{ $s->contact_person ?? '-' }}</td>
                    <td>{{ $s->email ?? '-' }}<div class="tk-row-sub">{{ $s->phone ?? '-' }}</div></td>
                    <td><span class="tk-pill {{ $s->is_active ? 'low' : 'danger' }}">{{ $s->is_active ? 'Active' : 'Inactive' }}</span></td>
                    <td class="tk-actions">
                        <a href="{{ route('suppliers.edit', $s) }}" class="btn btn-tk" title="Edit"><i class="bi bi-pencil"></i></a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="tk-empty">No suppliers found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $suppliers->links() }}</div>
</section>
@endsection
