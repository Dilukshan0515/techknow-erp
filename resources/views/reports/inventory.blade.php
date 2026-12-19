@extends('layouts.erp')
@section('title', 'Inventory Report')

@section('content')
<header class="tk-header">
    <div class="tk-greeting"><h1><span>Inventory Report</span></h1><p>Stock value and items that need re-ordering</p></div>
    <div class="tk-report-nav align-self-center">
        <a href="{{ route('reports.index') }}" class="tk-btn tk-btn-ghost"><i class="bi bi-graph-up"></i> Sales</a>
        <a href="{{ route('reports.inventory') }}" class="tk-btn active"><i class="bi bi-boxes"></i> Inventory</a>
        <a href="{{ route('reports.export', 'inventory') }}" class="tk-btn tk-btn-ghost"><i class="bi bi-download"></i> Export CSV</a>
    </div>
</header>

<div class="row g-3 mb-3">
    <div class="col-md-3"><div class="tk-glass tk-kpi-mini"><div class="l">Products</div><div class="v">{{ number_format($totals->products) }}</div></div></div>
    <div class="col-md-3"><div class="tk-glass tk-kpi-mini"><div class="l">Units in stock</div><div class="v">{{ number_format($totals->units) }}</div></div></div>
    <div class="col-md-3"><div class="tk-glass tk-kpi-mini"><div class="l">Stock value (cost)</div><div class="v">{{ $cur }} {{ number_format($totals->cost) }}</div></div></div>
    <div class="col-md-3"><div class="tk-glass tk-kpi-mini"><div class="l">Stock value (retail)</div><div class="v">{{ $cur }} {{ number_format($totals->retail) }}</div></div></div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-5">
        <section class="tk-glass tk-card h-100">
            <h2 class="tk-card-title">Stock value by category (cost)</h2>
            <div class="tk-chart"><canvas id="chart-category"></canvas></div>
        </section>
    </div>
    <div class="col-lg-7">
        <section class="tk-glass tk-card h-100">
            <h2 class="tk-card-title">By category</h2>
            <div class="table-responsive">
                <table class="table tk-table align-middle mb-0">
                    <thead><tr><th>Category</th><th>Products</th><th>Units</th><th>Cost value</th><th class="text-end">Retail value</th></tr></thead>
                    <tbody>
                    @foreach ($byCategory as $c)
                        <tr><td>{{ $c->name }}</td><td>{{ $c->products }}</td><td>{{ $c->units }}</td>
                            <td>{{ number_format($c->cost) }}</td><td class="text-end">{{ number_format($c->retail) }}</td></tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>

<section class="tk-glass tk-card">
    <h2 class="tk-card-title">Needs re-ordering <span class="tk-pill danger">{{ $low->count() }} items</span></h2>
    <div class="table-responsive">
        <table class="table tk-table align-middle mb-0">
            <thead><tr><th>Product</th><th>Category</th><th>In stock</th><th>Alert level</th><th></th></tr></thead>
            <tbody>
            @forelse ($low as $p)
                <tr>
                    <td>{{ $p->name }}<div class="tk-row-sub">{{ $p->sku }}</div></td>
                    <td>{{ $p->category?->name }}</td>
                    <td><strong class="{{ $p->stock_qty <= $p->reorder_level / 3 ? 'tk-minus' : '' }}">{{ $p->stock_qty }}</strong></td>
                    <td>{{ $p->reorder_level }}</td>
                    <td class="tk-actions">
                        @can('purchases.create')
                            <a href="{{ route('purchases.create') }}" class="btn btn-tk" title="Create purchase order"><i class="bi bi-bag-plus"></i></a>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="tk-empty">Everything is above its alert level.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection

@push('scripts')
<script>window.TK_REPORT = @json($chart);</script>
@vite('resources/js/reports.js')
@endpush
