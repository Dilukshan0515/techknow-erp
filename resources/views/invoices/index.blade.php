@extends('layouts.erp')
@section('title', 'Invoices')

@section('content')
<header class="tk-header">
    <div class="tk-greeting"><h1><span>Invoices &amp; Payments</span></h1><p>Create invoices from confirmed orders</p></div>
</header>

@include('partials.alerts')

<div class="row g-3 mb-3">
    <div class="col-md-6"><div class="tk-glass tk-kpi-mini"><div class="l">Outstanding</div><div class="v">Rs. {{ number_format($outstanding, 2) }}</div></div></div>
    <div class="col-md-6"><div class="tk-glass tk-kpi-mini"><div class="l">Overdue invoices</div><div class="v">{{ $overdueCount }}</div></div></div>
</div>

<section class="tk-glass tk-card">
    <form class="tk-search mb-3" method="GET">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search invoice or customer..." class="form-control tk-input">
        <select name="status" class="form-select tk-input" style="max-width:180px">
            <option value="">All statuses</option>
            @foreach (['unpaid', 'partial', 'paid', 'overdue', 'cancelled'] as $s)
                <option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>
            @endforeach
        </select>
        <button class="tk-btn">Filter</button>
        @if (request()->hasAny(['q', 'status'])) <a href="{{ route('invoices.index') }}" class="tk-btn tk-btn-ghost">Clear</a> @endif
    </form>

    <div class="table-responsive">
        <table class="table tk-table table-hover align-middle mb-0">
            <thead><tr><th>Invoice</th><th>Customer</th><th>Total</th><th>Paid</th><th>Due</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($invoices as $i)
                <tr>
                    <td>{{ $i->invoice_number }}</td>
                    <td>{{ $i->customer?->name ?? '-' }}</td>
                    <td>{{ number_format($i->total, 2) }}</td>
                    <td>{{ number_format($i->paid_amount, 2) }}</td>
                    <td>{{ $i->due_date?->format('d M Y') ?? '-' }}</td>
                    <td><span class="tk-pill {{ $i->statusPill() }}">{{ ucfirst($i->displayStatus()) }}</span></td>
                    <td class="tk-actions">
                        <a href="{{ route('invoices.show', $i) }}" class="btn btn-tk" title="View"><i class="bi bi-eye"></i></a>
                        <a href="{{ route('invoices.pdf', $i) }}" class="btn btn-tk" title="Download PDF"><i class="bi bi-file-earmark-pdf"></i></a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="tk-empty">No invoices yet. Confirm an order, then create its invoice.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $invoices->links() }}</div>
</section>
@endsection
