@extends('layouts.erp')
@section('title', 'Purchases')

@section('content')
<header class="tk-header">
    <div class="tk-greeting"><h1><span>Purchases</span></h1><p>Order stock from suppliers and receive it into inventory</p></div>
    @can('purchases.create')
        <a href="{{ route('purchases.create') }}" class="tk-btn align-self-center"><i class="bi bi-plus"></i> New Purchase Order</a>
    @endcan
</header>

@include('partials.alerts')

<section class="tk-glass tk-card">
    <form class="tk-search mb-3" method="GET">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search PO number or supplier..." class="form-control tk-input">
        <select name="status" class="form-select tk-input" style="max-width:180px">
            <option value="">All statuses</option>
            @foreach ($statuses as $s)
                <option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>
            @endforeach
        </select>
        <button class="tk-btn">Filter</button>
        @if (request()->hasAny(['q', 'status'])) <a href="{{ route('purchases.index') }}" class="tk-btn tk-btn-ghost">Clear</a> @endif
    </form>

    <div class="table-responsive">
        <table class="table tk-table table-hover align-middle mb-0">
            <thead><tr><th>PO</th><th>Supplier</th><th>Status</th><th>Total</th><th>Ordered</th><th>Expected</th><th></th></tr></thead>
            <tbody>
            @forelse ($purchases as $p)
                <tr>
                    <td>{{ $p->purchase_number }}</td>
                    <td>{{ $p->supplier?->name ?? '-' }}</td>
                    <td><span class="tk-pill {{ $p->statusPill() }}">{{ ucfirst($p->status) }}</span></td>
                    <td>{{ number_format($p->total, 2) }}</td>
                    <td>{{ $p->order_date->format('d M Y') }}</td>
                    <td>{{ $p->expected_date?->format('d M Y') ?? '-' }}</td>
                    <td class="tk-actions">
                        <a href="{{ route('purchases.show', $p) }}" class="btn btn-tk" title="View"><i class="bi bi-eye"></i></a>
                        @can('purchases.edit')
                            @if ($p->isEditable())
                                <a href="{{ route('purchases.edit', $p) }}" class="btn btn-tk" title="Edit"><i class="bi bi-pencil"></i></a>
                            @endif
                        @endcan
                        @can('purchases.delete')
                            @if ($p->status === 'cancelled')
                                <form method="POST" action="{{ route('purchases.destroy', $p) }}" class="d-inline"
                                      onsubmit="return confirm('Delete this purchase order?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-tk del" title="Delete"><i class="bi bi-trash"></i></button>
                                </form>
                            @endif
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="tk-empty">No purchase orders yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $purchases->links() }}</div>
</section>
@endsection
