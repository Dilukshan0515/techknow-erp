@extends('layouts.erp')
@section('title', 'Customers')

@section('content')
<header class="tk-header">
    <div class="tk-greeting"><h1><span>Customers</span></h1><p>Manage your customer records</p></div>
    <a href="{{ route('customers.create') }}" class="tk-btn align-self-center"><i class="bi bi-plus"></i> New Customer</a>
</header>

@include('partials.alerts')

<section class="tk-glass tk-card">
    <form class="tk-search mb-3" method="GET">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search name, email, phone..." class="form-control tk-input">
        <button class="tk-btn">Search</button>
        @if (request()->has('q')) <a href="{{ route('customers.index') }}" class="tk-btn tk-btn-ghost">Clear</a> @endif
    </form>

    <div class="table-responsive">
        <table class="table tk-table table-hover align-middle mb-0">
            <thead><tr><th>Name</th><th>Type</th><th>Contact</th><th>Location</th><th></th></tr></thead>
            <tbody>
            @forelse ($customers as $c)
                <tr>
                    <td>{{ $c->name }}@if ($c->company) <div class="tk-row-sub">{{ $c->company }}</div> @endif</td>
                    <td>{{ ucfirst($c->type) }}</td>
                    <td>{{ $c->email ?? '-' }}<div class="tk-row-sub">{{ $c->phone ?? '-' }}</div></td>
                    <td>{{ $c->city ?? '-' }}</td>
                    <td class="tk-actions">
                        <a href="{{ route('customers.edit', $c) }}" class="btn btn-tk" title="Edit"><i class="bi bi-pencil"></i></a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="tk-empty">No customers found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $customers->links() }}</div>
</section>
@endsection
