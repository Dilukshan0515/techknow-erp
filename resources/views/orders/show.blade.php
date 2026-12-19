@extends('layouts.erp')
@section('title', $order->order_number)

@section('content')
@php($invoice = $order->invoices->first(fn ($i) => $i->status !== 'cancelled'))

<header class="tk-header">
    <div class="tk-greeting">
        <h1><span>{{ $order->order_number }}</span></h1>
        <p><span class="tk-pill {{ $order->statusPill() }}">{{ ucfirst($order->status) }}</span></p>
    </div>
    <div class="align-self-center d-flex gap-2">
        @can('orders.edit')
            @if ($order->isEditable())
                <a href="{{ route('orders.edit', $order) }}" class="tk-btn"><i class="bi bi-pencil"></i> Edit</a>
            @endif
        @endcan
        <a href="{{ route('orders.index') }}" class="tk-btn tk-btn-ghost">Back</a>
    </div>
</header>

@include('partials.alerts')

<div class="row g-3">
    <div class="col-lg-8">
        <section class="tk-glass tk-card mb-3">
            <h2 class="tk-card-title">Items</h2>
            <div class="table-responsive">
                <table class="table tk-table align-middle mb-0">
                    <thead><tr><th>Description</th><th>Qty</th><th>Unit price</th><th class="text-end">Line total</th></tr></thead>
                    <tbody>
                    @foreach ($order->items as $item)
                        <tr>
                            <td>{{ $item->description }}</td>
                            <td>{{ $item->quantity }}</td>
                            <td>{{ number_format($item->unit_price, 2) }}</td>
                            <td class="text-end">{{ number_format($item->line_total, 2) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-3" style="max-width:320px;margin-left:auto">
                <div class="tk-sum-line"><span class="tk-muted">Subtotal</span><span>{{ number_format($order->subtotal, 2) }}</span></div>
                <div class="tk-sum-line"><span class="tk-muted">Discount</span><span>- {{ number_format($order->discount, 2) }}</span></div>
                <div class="tk-sum-line"><span class="tk-muted">Tax</span><span>{{ number_format($order->tax, 2) }}</span></div>
                <div class="tk-sum-line tk-sum-total"><span>Total</span><span>{{ number_format($order->total, 2) }}</span></div>
            </div>
        </section>

        <section class="tk-glass tk-card">
            <h2 class="tk-card-title">Details</h2>
            <div class="tk-sum-line"><span class="tk-muted">Customer</span><span>{{ $order->customer?->name ?? '-' }}</span></div>
            <div class="tk-sum-line"><span class="tk-muted">Order date</span><span>{{ $order->order_date->format('d M Y') }}</span></div>
            <div class="tk-sum-line"><span class="tk-muted">Delivery date</span><span>{{ $order->delivery_date?->format('d M Y') ?? '-' }}</span></div>
            <div class="tk-sum-line"><span class="tk-muted">Taken by</span><span>{{ $order->user?->name ?? '-' }}</span></div>
            @if ($order->build)
                <div class="tk-sum-line"><span class="tk-muted">PC build</span>
                    <a href="{{ route('builds.show', $order->build) }}" style="color:var(--tk-accent)">{{ $order->build->build_number }}</a></div>
            @endif
            @if ($order->notes) <div class="tk-row-sub mt-2">{{ $order->notes }}</div> @endif
        </section>
    </div>

    <div class="col-lg-4">
        <section class="tk-glass tk-card mb-3">
            <h2 class="tk-card-title">Invoice</h2>
            @if ($invoice)
                <div class="tk-sum-line"><span>{{ $invoice->invoice_number }}</span>
                    <span class="tk-pill {{ $invoice->statusPill() }}">{{ ucfirst($invoice->displayStatus()) }}</span></div>
                @can('invoices.view')
                    <a href="{{ route('invoices.show', $invoice) }}" class="tk-btn tk-submit text-center d-block mt-2">Open Invoice</a>
                @endcan
            @elseif (\App\Models\Order::consumesStock($order->status))
                @can('invoices.create')
                    <form method="POST" action="{{ route('orders.invoice', $order) }}">
                        @csrf
                        <button class="tk-btn tk-submit"><i class="bi bi-receipt"></i> Create Invoice</button>
                    </form>
                @endcan
            @else
                <div class="tk-row-sub">Confirm the order to create an invoice.</div>
            @endif
        </section>

        @can('orders.edit')
            @if ($order->nextStatuses())
                <section class="tk-glass tk-card">
                    <h2 class="tk-card-title">Update status</h2>
                    <form method="POST" action="{{ route('orders.status', $order) }}">
                        @csrf @method('PATCH')
                        <select name="status" class="form-select tk-input mb-3">
                            @foreach ($order->nextStatuses() as $s)
                                <option value="{{ $s }}">{{ ucfirst($s) }}</option>
                            @endforeach
                        </select>
                        <button class="tk-btn tk-submit">Change Status</button>
                    </form>
                    <div class="tk-row-sub mt-2">Moving to <strong>Confirmed</strong> deducts the products from stock. Cancelling afterwards returns them.</div>
                </section>
            @endif
        @endcan
    </div>
</div>
@endsection
