@extends('layouts.erp')
@section('title', 'Inventory')

@section('content')
<header class="tk-header">
    <div class="tk-greeting">
        <h1><span>Inventory</span></h1>
        <p>{{ $lowCount }} {{ Str::plural('item', $lowCount) }} at or below the alert level</p>
    </div>
    <div class="align-self-center d-flex gap-2">
        <a href="{{ route('inventory.movements') }}" class="tk-btn tk-btn-ghost"><i class="bi bi-clock-history"></i> History</a>
        @can('inventory.create')
            <a href="{{ route('inventory.adjust') }}" class="tk-btn"><i class="bi bi-plus-slash-minus"></i> Adjust Stock</a>
        @endcan
    </div>
</header>

@include('partials.alerts')

<section class="tk-glass tk-card">
    <form class="tk-search mb-3" method="GET">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search name, SKU, brand..." class="form-control tk-input">
        <select name="stock" class="form-select tk-input" style="max-width:160px">
            <option value="">All stock</option>
            <option value="low" @selected(request('stock') === 'low')>Low stock only</option>
        </select>
        <button class="tk-btn">Filter</button>
        @if (request()->hasAny(['q', 'stock'])) <a href="{{ route('inventory.index') }}" class="tk-btn tk-btn-ghost">Clear</a> @endif
    </form>

    <div class="table-responsive">
        <table class="table tk-table table-hover align-middle mb-0">
            <thead><tr><th>Product</th><th>Category</th><th>In stock</th><th>Alert level</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($products as $p)
                <tr>
                    <td>{{ $p->name }}<div class="tk-row-sub">{{ $p->sku }}</div></td>
                    <td>{{ $p->category->name }}</td>
                    <td><strong>{{ $p->stock_qty }}</strong></td>
                    <td>{{ $p->reorder_level }}</td>
                    <td><span class="tk-pill {{ $p->isLowStock() ? 'danger' : 'low' }}">{{ $p->isLowStock() ? 'Low' : 'OK' }}</span></td>
                    <td class="tk-actions">
                        @can('inventory.create')
                            <a href="{{ route('inventory.adjust', ['product' => $p->id]) }}" class="btn btn-tk" title="Adjust"><i class="bi bi-plus-slash-minus"></i></a>
                        @endcan
                        <a href="{{ route('inventory.movements', ['product' => $p->id]) }}" class="btn btn-tk" title="History"><i class="bi bi-clock-history"></i></a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="tk-empty">No products found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $products->links() }}</div>
</section>
@endsection
