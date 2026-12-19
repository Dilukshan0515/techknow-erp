@extends('layouts.erp')
@section('title', 'Stock History')

@section('content')
<header class="tk-header">
    <div class="tk-greeting">
        <h1><span>Stock History</span></h1>
        <p>{{ $product ? 'Movements for ' . $product->name : 'Every stock change, newest first' }}</p>
    </div>
    <a href="{{ route('inventory.index') }}" class="tk-btn tk-btn-ghost align-self-center">Back</a>
</header>

<section class="tk-glass tk-card">
    <form class="tk-search mb-3" method="GET">
        @if (request('product')) <input type="hidden" name="product" value="{{ request('product') }}"> @endif
        <select name="type" class="form-select tk-input" style="max-width:200px">
            <option value="">All types</option>
            @foreach (['purchase', 'sale', 'build', 'adjustment', 'return'] as $t)
                <option value="{{ $t }}" @selected(request('type') === $t)>{{ ucfirst($t) }}</option>
            @endforeach
        </select>
        <button class="tk-btn">Filter</button>
        @if (request()->hasAny(['product', 'type'])) <a href="{{ route('inventory.movements') }}" class="tk-btn tk-btn-ghost">Clear</a> @endif
    </form>

    <div class="table-responsive">
        <table class="table tk-table table-hover align-middle mb-0">
            <thead><tr><th>Date</th><th>Product</th><th>Type</th><th>Qty</th><th>By</th><th>Note</th></tr></thead>
            <tbody>
            @forelse ($movements as $m)
                <tr>
                    <td>{{ $m->created_at->format('d M Y H:i') }}</td>
                    <td>{{ $m->product?->name ?? '-' }}</td>
                    <td><span class="tk-pill {{ in_array($m->type, ['purchase', 'return']) ? 'low' : ($m->type === 'adjustment' ? 'high' : 'medium') }}">{{ ucfirst($m->type) }}</span></td>
                    <td><span class="{{ $m->quantity > 0 ? 'tk-plus' : 'tk-minus' }}">{{ $m->quantity > 0 ? '+' : '' }}{{ $m->quantity }}</span></td>
                    <td>{{ $m->user?->name ?? '-' }}</td>
                    <td>{{ $m->note ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="tk-empty">No movements yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $movements->links() }}</div>
</section>
@endsection
