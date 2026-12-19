@extends('layouts.erp')
@section('title', 'Sales Orders')

@section('content')
<header class="tk-header">
    <div class="tk-greeting"><h1><span>Sales Orders</span></h1><p>Customer orders from quote to delivery</p></div>
    @can('orders.create')
        <a href="{{ route('orders.create') }}" class="tk-btn align-self-center"><i class="bi bi-plus"></i> New Order</a>
    @endcan
</header>

@include('partials.alerts')

<section class="tk-glass tk-card">
    <form class="tk-search mb-3" method="GET">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search order number or customer..." class="form-control tk-input">
        <select name="status" class="form-select tk-input" style="max-width:180px">
            <option value="">All statuses</option>
            @foreach ($statuses as $s)
                <option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>
            @endforeach
        </select>
        <button class="tk-btn">Filter</button>
        @if (request()->hasAny(['q', 'status'])) <a href="{{ route('orders.index') }}" class="tk-btn tk-btn-ghost">Clear</a> @endif
    </form>

    <div class="table-responsive">
        <table class="table tk-table table-hover align-middle mb-0">
            <thead><tr><th>Order</th><th>Customer</th><th>Status</th><th>Total</th><th>Date</th><th></th></tr></thead>
            <tbody>
            @forelse ($orders as $o)
                <tr>
                    <td>{{ $o->order_number }}@if ($o->build_id)<div class="tk-row-sub">From PC build</div>@endif</td>
                    <td>{{ $o->customer?->name ?? '-' }}</td>
                    <td><span class="tk-pill {{ $o->statusPill() }}">{{ ucfirst($o->status) }}</span></td>
                    <td>{{ number_format($o->total, 2) }}</td>
                    <td>{{ $o->order_date->format('d M Y') }}</td>
                    <td class="tk-actions">
                        <a href="{{ route('orders.show', $o) }}" class="btn btn-tk" title="View"><i class="bi bi-eye"></i></a>
                        @can('orders.edit')
                            @if ($o->isEditable())
                                <a href="{{ route('orders.edit', $o) }}" class="btn btn-tk" title="Edit"><i class="bi bi-pencil"></i></a>
                            @endif
                        @endcan
                        @can('orders.delete')
                            <form method="POST" action="{{ route('orders.destroy', $o) }}" class="d-inline"
                                  onsubmit="return confirm('Delete this order?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-tk del" title="Delete"><i class="bi bi-trash"></i></button>
                            </form>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="tk-empty">No orders yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $orders->links() }}</div>
</section>
@endsection
