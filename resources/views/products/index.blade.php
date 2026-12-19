@extends('layouts.erp')
@section('title', 'Products')

@section('content')
<header class="tk-header">
    <div class="tk-greeting"><h1><span>Products</span></h1><p>Manage your product catalog</p></div>
    <a href="{{ route('products.create') }}" class="tk-btn align-self-center"><i class="bi bi-plus"></i> New Product</a>
</header>

@include('partials.alerts')

<section class="tk-glass tk-card">
    <form class="tk-search mb-3" method="GET">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search name, SKU, brand..." class="form-control tk-input">
        <button class="tk-btn">Search</button>
        @if (request()->has('q')) <a href="{{ route('products.index') }}" class="tk-btn tk-btn-ghost">Clear</a> @endif
    </form>

    <div class="table-responsive">
        <table class="table tk-table table-hover align-middle mb-0">
            <thead><tr><th>Product</th><th>Category</th><th>SKU</th><th>Stock</th><th>Sell Price</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($products as $p)
                <tr>
                    <td>{{ $p->name }}<div class="tk-row-sub">{{ $p->brand }}</div></td>
                    <td>{{ $p->category->name }}</td>
                    <td>{{ $p->sku }}</td>
                    <td>{{ $p->stock_qty }}</td>
                    <td>{{ number_format($p->sell_price, 2) }}</td>
                    <td><span class="tk-pill {{ $p->is_active ? 'low' : 'danger' }}">{{ $p->is_active ? 'Active' : 'Inactive' }}</span></td>
                    <td class="tk-actions">
                        <a href="{{ route('products.edit', $p) }}" class="btn btn-tk" title="Edit"><i class="bi bi-pencil"></i></a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="tk-empty">No products found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $products->links() }}</div>
</section>
@endsection
