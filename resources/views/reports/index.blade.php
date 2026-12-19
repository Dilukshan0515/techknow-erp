@extends('layouts.erp')
@section('title', 'Reports')

@section('content')
@php($q = ['from' => $from->toDateString(), 'to' => $to->toDateString()])

<header class="tk-header">
    <div class="tk-greeting"><h1><span>Reports &amp; Analytics</span>
        <p>{{ $from->format('d M Y') }} to {{ $to->format('d M Y') }}</p></h1></div>
    <div class="tk-report-nav align-self-center">
        <a href="{{ route('reports.index') }}" class="tk-btn active"><i class="bi bi-graph-up"></i> Sales</a>
        <a href="{{ route('reports.inventory') }}" class="tk-btn tk-btn-ghost"><i class="bi bi-boxes"></i> Inventory</a>
    </div>
</header>

@include('partials.alerts')

<section class="tk-glass tk-card mb-3">
    <form class="tk-search" method="GET">
        <input type="date" name="from" value="{{ $q['from'] }}" class="form-control tk-input" style="max-width:170px">
        <input type="date" name="to" value="{{ $q['to'] }}" class="form-control tk-input" style="max-width:170px">
        <button class="tk-btn">Apply</button>
    </form>
    <div class="tk-quick mt-2">
        <a href="{{ route('reports.index', ['from' => today()->toDateString(), 'to' => today()->toDateString()]) }}">Today</a>
        <a href="{{ route('reports.index', ['from' => today()->subDays(6)->toDateString(), 'to' => today()->toDateString()]) }}">Last 7 days</a>
        <a href="{{ route('reports.index') }}">This month</a>
        <a href="{{ route('reports.index', ['from' => today()->subMonthNoOverflow()->startOfMonth()->toDateString(), 'to' => today()->subMonthNoOverflow()->endOfMonth()->toDateString()]) }}">Last month</a>
        <a href="{{ route('reports.index', ['from' => today()->startOfYear()->toDateString(), 'to' => today()->toDateString()]) }}">This year</a>
    </div>
    <div class="mt-3 d-flex flex-wrap gap-2 align-items-center">
        <span class="tk-row-sub">Export CSV:</span>
        <a href="{{ route('reports.export', ['type' => 'sales'] + $q) }}" class="tk-btn tk-btn-ghost"><i class="bi bi-download"></i> Sales</a>
        <a href="{{ route('reports.export', ['type' => 'payments'] + $q) }}" class="tk-btn tk-btn-ghost"><i class="bi bi-download"></i> Payments</a>
        <a href="{{ route('reports.export', ['type' => 'receivables'] + $q) }}" class="tk-btn tk-btn-ghost"><i class="bi bi-download"></i> Unpaid invoices</a>
        <a href="{{ route('reports.export', ['type' => 'inventory'] + $q) }}" class="tk-btn tk-btn-ghost"><i class="bi bi-download"></i> Inventory</a>
    </div>
</section>

<div class="row g-3 mb-3">
    <div class="col-md-4"><div class="tk-glass tk-kpi-mini"><div class="l">Net sales ({{ $s['orders'] }} {{ Str::plural('order', $s['orders']) }})</div><div class="v">{{ $cur }} {{ number_format($s['net']) }}</div></div></div>
    <div class="col-md-4"><div class="tk-glass tk-kpi-mini"><div class="l">Gross profit · {{ $s['margin'] }}% margin</div><div class="v {{ $s['profit'] < 0 ? 'tk-minus' : '' }}">{{ $cur }} {{ number_format($s['profit']) }}</div></div></div>
    <div class="col-md-4"><div class="tk-glass tk-kpi-mini"><div class="l">Collected in period</div><div class="v">{{ $cur }} {{ number_format($s['collected']) }}</div></div></div>
    <div class="col-md-4"><div class="tk-glass tk-kpi-mini"><div class="l">Outstanding invoices</div><div class="v">{{ $cur }} {{ number_format($s['outstanding']) }}</div></div></div>
    <div class="col-md-4"><div class="tk-glass tk-kpi-mini"><div class="l">Of which overdue</div><div class="v {{ $s['overdue'] > 0 ? 'tk-minus' : '' }}">{{ $cur }} {{ number_format($s['overdue']) }}</div></div></div>
    <div class="col-md-4"><div class="tk-glass tk-kpi-mini"><div class="l">Purchases ordered</div><div class="v">{{ $cur }} {{ number_format($s['purchases']) }}</div></div></div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-8">
        <section class="tk-glass tk-card">
            <h2 class="tk-card-title">Net sales vs collected</h2>
            <div class="tk-chart"><canvas id="chart-daily"></canvas></div>
        </section>
    </div>
    <div class="col-lg-4">
        <section class="tk-glass tk-card h-100">
            <h2 class="tk-card-title">Sales by category</h2>
            <div class="tk-chart"><canvas id="chart-category"></canvas></div>
        </section>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-7">
        <section class="tk-glass tk-card">
            <h2 class="tk-card-title">Top products</h2>
            <div class="tk-chart tk-chart-sm"><canvas id="chart-products"></canvas></div>
        </section>
    </div>
    <div class="col-lg-5">
        <section class="tk-glass tk-card h-100">
            <h2 class="tk-card-title">Payments by method</h2>
            <div class="tk-chart tk-chart-sm"><canvas id="chart-methods"></canvas></div>
        </section>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <section class="tk-glass tk-card">
            <h2 class="tk-card-title">Best-selling products</h2>
            <div class="table-responsive">
                <table class="table tk-table align-middle mb-0">
                    <thead><tr><th>Product</th><th>Qty</th><th>Revenue</th><th class="text-end">Profit</th></tr></thead>
                    <tbody>
                    @forelse ($products as $p)
                        <tr>
                            <td>{{ $p->name }}<div class="tk-row-sub">{{ $p->sku }}</div></td>
                            <td>{{ $p->qty }}</td>
                            <td>{{ number_format($p->revenue) }}</td>
                            <td class="text-end {{ $p->profit < 0 ? 'tk-minus' : 'tk-plus' }}">{{ number_format($p->profit) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="tk-empty">No product sales in this period.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
    <div class="col-lg-5">
        <section class="tk-glass tk-card">
            <h2 class="tk-card-title">Top customers</h2>
            <div class="table-responsive">
                <table class="table tk-table align-middle mb-0">
                    <thead><tr><th>Customer</th><th>Orders</th><th class="text-end">Net sales</th></tr></thead>
                    <tbody>
                    @forelse ($customers as $c)
                        <tr><td>{{ $c->name }}</td><td>{{ $c->orders }}</td><td class="text-end">{{ number_format($c->total) }}</td></tr>
                    @empty
                        <tr><td colspan="3" class="tk-empty">No sales in this period.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>

<div class="tk-row-sub mt-3">Net sales exclude tax. Profit uses each product's current cost price, and for orders made from a PC build it uses the build's parts cost.</div>
@endsection

@push('scripts')
<script>window.TK_REPORT = @json($chart);</script>
@vite('resources/js/reports.js')
@endpush
