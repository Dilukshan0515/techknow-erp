@extends('layouts.erp')
@section('title', $invoice->invoice_number)

@section('content')
<header class="tk-header">
    <div class="tk-greeting">
        <h1><span>{{ $invoice->invoice_number }}</span></h1>
        <p><span class="tk-pill {{ $invoice->statusPill() }}">{{ ucfirst($invoice->displayStatus()) }}</span></p>
    </div>
    <div class="align-self-center d-flex gap-2">
        <a href="{{ route('invoices.pdf', $invoice) }}" class="tk-btn"><i class="bi bi-file-earmark-pdf"></i> Download PDF</a>
        <a href="{{ route('invoices.index') }}" class="tk-btn tk-btn-ghost">Back</a>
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
                    @foreach ($invoice->order->items as $item)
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
                <div class="tk-sum-line"><span class="tk-muted">Subtotal</span><span>{{ number_format($invoice->subtotal, 2) }}</span></div>
                <div class="tk-sum-line"><span class="tk-muted">Discount</span><span>- {{ number_format($invoice->discount, 2) }}</span></div>
                <div class="tk-sum-line"><span class="tk-muted">Tax</span><span>{{ number_format($invoice->tax, 2) }}</span></div>
                <div class="tk-sum-line tk-sum-total"><span>Total</span><span>{{ number_format($invoice->total, 2) }}</span></div>
                <div class="tk-sum-line"><span class="tk-muted">Paid</span><span>{{ number_format($invoice->paid_amount, 2) }}</span></div>
                <div class="tk-sum-line"><span class="tk-muted">Balance due</span><span>{{ number_format($invoice->balance(), 2) }}</span></div>
            </div>
        </section>

        <section class="tk-glass tk-card">
            <h2 class="tk-card-title">Payment history</h2>
            <div class="table-responsive">
                <table class="table tk-table align-middle mb-0">
                    <thead><tr><th>Date</th><th>Method</th><th>Reference</th><th>Recorded by</th><th class="text-end">Amount</th></tr></thead>
                    <tbody>
                    @forelse ($invoice->payments as $payment)
                        <tr>
                            <td>{{ $payment->paid_at?->format('d M Y, H:i') ?? '-' }}</td>
                            <td>{{ ucfirst(str_replace('_', ' ', $payment->method)) }}</td>
                            <td>{{ $payment->reference ?: '-' }}</td>
                            <td>{{ $payment->user?->name ?? '-' }}</td>
                            <td class="text-end">{{ number_format($payment->amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="tk-empty">No payments recorded.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <div class="col-lg-4">
        <section class="tk-glass tk-card mb-3">
            <h2 class="tk-card-title">Invoice details</h2>
            <div class="tk-sum-line"><span class="tk-muted">Customer</span><span>{{ $invoice->customer?->name ?? '-' }}</span></div>
            <div class="tk-sum-line"><span class="tk-muted">Order</span><a href="{{ route('orders.show', $invoice->order) }}" style="color:var(--tk-accent)">{{ $invoice->order->order_number }}</a></div>
            <div class="tk-sum-line"><span class="tk-muted">Issue date</span><span>{{ $invoice->issue_date?->format('d M Y') ?? '-' }}</span></div>
            <div class="tk-sum-line"><span class="tk-muted">Due date</span><span>{{ $invoice->due_date?->format('d M Y') ?? '-' }}</span></div>
        </section>

        @can('payments.create')
            @if ($invoice->status !== 'cancelled' && $invoice->balance() > 0)
                <section class="tk-glass tk-card">
                    <h2 class="tk-card-title">Record payment</h2>
                    <form method="POST" action="{{ route('invoices.payments.store', $invoice) }}">
                        @csrf
                        <div class="mb-3">
                            <label for="amount" class="tk-label">Amount</label>
                            <input id="amount" name="amount" type="number" class="form-control tk-input" min="0.01" max="{{ number_format($invoice->balance(), 2, '.', '') }}" step="0.01" value="{{ old('amount') }}" required>
                            @error('amount') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        </div>
                        <div class="mb-3">
                            <label for="method" class="tk-label">Method</label>
                            <select id="method" name="method" class="form-select tk-input" required>
                                @foreach (['cash', 'card', 'bank_transfer', 'online'] as $method)
                                    <option value="{{ $method }}" @selected(old('method', 'cash') === $method)>{{ ucfirst(str_replace('_', ' ', $method)) }}</option>
                                @endforeach
                            </select>
                            @error('method') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        </div>
                        <div class="mb-3">
                            <label for="reference" class="tk-label">Reference <span class="tk-muted">(optional)</span></label>
                            <input id="reference" name="reference" type="text" class="form-control tk-input" value="{{ old('reference') }}">
                            @error('reference') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        </div>
                        <button class="tk-btn tk-submit">Record Payment</button>
                    </form>
                </section>
            @endif
        @endcan
    </div>
</div>
@endsection
