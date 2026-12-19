@extends('layouts.erp')
@section('title', $purchase->purchase_number)

@section('content')
@php($canReceive = $purchase->canReceive() && auth()->user()->can('purchases.edit'))

<header class="tk-header">
    <div class="tk-greeting">
        <h1><span>{{ $purchase->purchase_number }}</span></h1>
        <p><span class="tk-pill {{ $purchase->statusPill() }}">{{ ucfirst($purchase->status) }}</span></p>
    </div>
    <div class="align-self-center d-flex gap-2">
        @can('purchases.edit')
            @if ($purchase->isEditable())
                <a href="{{ route('purchases.edit', $purchase) }}" class="tk-btn"><i class="bi bi-pencil"></i> Edit</a>
            @endif
        @endcan
        <a href="{{ route('purchases.index') }}" class="tk-btn tk-btn-ghost">Back</a>
    </div>
</header>

@include('partials.alerts')

<div class="row g-3">
    <div class="col-lg-8">
        <section class="tk-glass tk-card mb-3">
            <h2 class="tk-card-title">
                Items
                @if ($canReceive)
                    <button form="receive-form" class="tk-btn"><i class="bi bi-box-arrow-in-down"></i> Receive Stock</button>
                @endif
            </h2>
            @if ($canReceive)
                <form id="receive-form" method="POST" action="{{ route('purchases.receive', $purchase) }}">@csrf</form>
            @endif
            <div class="table-responsive">
                <table class="table tk-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Product</th><th>Ordered</th><th>Received</th><th>Unit cost</th>
                            @if ($canReceive)<th style="width:120px">Receive now</th>@endif
                            <th class="text-end">Line total</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach ($purchase->items as $item)
                        <tr>
                            <td>{{ $item->product->name }}<div class="tk-row-sub">{{ $item->product->sku }}</div></td>
                            <td>{{ $item->quantity }}</td>
                            <td>{{ $item->received_qty }}</td>
                            <td>{{ number_format($item->unit_cost, 2) }}</td>
                            @if ($canReceive)
                                <td>
                                    @if ($item->remaining() > 0)
                                        <input type="number" form="receive-form" name="receive[{{ $item->id }}]"
                                               min="0" max="{{ $item->remaining() }}" value="{{ $item->remaining() }}"
                                               class="form-control tk-input" style="padding:5px 10px">
                                    @else
                                        <span class="tk-pill low">Done</span>
                                    @endif
                                </td>
                            @endif
                            <td class="text-end">{{ number_format($item->quantity * $item->unit_cost, 2) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-3" style="max-width:320px;margin-left:auto">
                <div class="tk-sum-line tk-sum-total"><span>Total</span><span>{{ number_format($purchase->total, 2) }}</span></div>
            </div>
        </section>
    </div>

    <div class="col-lg-4">
        <section class="tk-glass tk-card mb-3">
            <h2 class="tk-card-title">Details</h2>
            <div class="tk-sum-line"><span class="tk-muted">Supplier</span><span>{{ $purchase->supplier?->name }}</span></div>
            <div class="tk-sum-line"><span class="tk-muted">Ordered</span><span>{{ $purchase->order_date->format('d M Y') }}</span></div>
            <div class="tk-sum-line"><span class="tk-muted">Expected</span><span>{{ $purchase->expected_date?->format('d M Y') ?? '-' }}</span></div>
            <div class="tk-sum-line"><span class="tk-muted">Fully received</span><span>{{ $purchase->received_date?->format('d M Y') ?? '-' }}</span></div>
            <div class="tk-sum-line"><span class="tk-muted">Created by</span><span>{{ $purchase->user?->name ?? '-' }}</span></div>
            @if ($purchase->notes) <div class="tk-row-sub mt-2">{{ $purchase->notes }}</div> @endif
        </section>

        @if ($canReceive)
            <section class="tk-glass tk-card">
                <h2 class="tk-card-title">Receiving</h2>
                <div class="tk-row-sub">Enter what arrived in the <strong>Receive now</strong> column, then click <strong>Receive Stock</strong>. You can receive in several deliveries. Each one adds stock and updates the product's cost price.</div>
                @if ($purchase->status === 'ordered')
                    <form method="POST" action="{{ route('purchases.cancel', $purchase) }}" class="mt-3"
                          onsubmit="return confirm('Cancel this purchase order?')">
                        @csrf @method('PATCH')
                        <button class="tk-btn tk-btn-ghost tk-submit">Cancel Purchase Order</button>
                    </form>
                @endif
            </section>
        @endif
    </div>
</div>
@endsection
