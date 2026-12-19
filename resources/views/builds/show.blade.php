@extends('layouts.erp')
@section('title', $build->build_number)

@section('content')
<header class="tk-header">
    <div class="tk-greeting">
        <h1><span>{{ $build->name }}</span></h1>
        <p>{{ $build->build_number }} · <span class="tk-pill {{ $build->statusPill() }}">{{ ucfirst($build->status) }}</span></p>
    </div>
    <div class="align-self-center d-flex gap-2">
        @can('orders.create')
            @if ($build->status !== 'cancelled')
                <form method="POST" action="{{ route('orders.from-build', $build) }}">
                    @csrf
                    <button class="tk-btn"><i class="bi bi-cart-plus"></i> Create Order</button>
                </form>
            @endif
        @endcan
        @can('builds.edit')
            @if ($build->isEditable())
                <a href="{{ route('builds.edit', $build) }}" class="tk-btn"><i class="bi bi-pencil"></i> Edit</a>
            @endif
        @endcan
        <a href="{{ route('builds.index') }}" class="tk-btn tk-btn-ghost">Back</a>
    </div>
</header>

@include('partials.alerts')

<div class="row g-3">
    <div class="col-lg-8">
        <section class="tk-glass tk-card mb-3">
            <h2 class="tk-card-title">Components</h2>
            <div class="table-responsive">
                <table class="table tk-table align-middle mb-0">
                    <thead><tr><th>Part</th><th>Category</th><th>Qty</th><th>Unit price</th><th class="text-end">Line total</th></tr></thead>
                    <tbody>
                    @foreach ($build->items as $item)
                        <tr>
                            <td>{{ $item->product->name }}<div class="tk-row-sub">{{ $item->product->sku }}</div></td>
                            <td>{{ $item->product->category->name }}</td>
                            <td>{{ $item->quantity }}</td>
                            <td>{{ number_format($item->unit_price, 2) }}</td>
                            <td class="text-end">{{ number_format($item->unit_price * $item->quantity, 2) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-3" style="max-width:320px;margin-left:auto">
                <div class="tk-sum-line"><span class="tk-muted">Parts total</span><span>{{ number_format($build->parts_total, 2) }}</span></div>
                <div class="tk-sum-line"><span class="tk-muted">Labor</span><span>{{ number_format($build->labor_cost, 2) }}</span></div>
                <div class="tk-sum-line tk-sum-total"><span>Total</span><span>{{ number_format($build->total_price, 2) }}</span></div>
            </div>
        </section>

        <section class="tk-glass tk-card">
            <h2 class="tk-card-title">Details</h2>
            <div class="tk-sum-line"><span class="tk-muted">Customer</span><span>{{ $build->customer?->name ?? 'Walk-in' }}</span></div>
            <div class="tk-sum-line"><span class="tk-muted">Technician</span><span>{{ $build->technician?->name ?? 'Unassigned' }}</span></div>
            <div class="tk-sum-line"><span class="tk-muted">Created by</span><span>{{ $build->creator?->name ?? '-' }}</span></div>
            <div class="tk-sum-line"><span class="tk-muted">Due date</span><span>{{ $build->due_date?->format('d M Y') ?? '-' }}</span></div>
            @if ($build->notes) <div class="tk-row-sub mt-2">{{ $build->notes }}</div> @endif
        </section>
    </div>

    <div class="col-lg-4">
        <section class="tk-glass tk-card mb-3">
            <h2 class="tk-card-title">Compatibility
                @if ($check['estimated_watts']) <span class="tk-row-sub">~{{ $check['estimated_watts'] }}W needed</span> @endif
            </h2>
            <ul class="tk-check-list">
                @foreach ($check['errors'] as $m) <li class="err"><i class="bi bi-x-octagon"></i>{{ $m }}</li> @endforeach
                @foreach ($check['warnings'] as $m) <li class="warn"><i class="bi bi-exclamation-triangle"></i>{{ $m }}</li> @endforeach
                @if (!$check['errors'] && !$check['warnings'])
                    <li class="ok"><i class="bi bi-check-circle"></i>All compatibility checks passed.</li>
                @endif
            </ul>
        </section>

        @can('builds.edit')
            @if ($build->nextStatuses())
                <section class="tk-glass tk-card">
                    <h2 class="tk-card-title">Update status</h2>
                    <form method="POST" action="{{ route('builds.status', $build) }}">
                        @csrf @method('PATCH')
                        <select name="status" class="form-select tk-input mb-3">
                            @foreach ($build->nextStatuses() as $s)
                                <option value="{{ $s }}">{{ ucfirst($s) }}</option>
                            @endforeach
                        </select>
                        <button class="tk-btn tk-submit">Change Status</button>
                    </form>
                    <div class="tk-row-sub mt-2">Moving to <strong>Assembling</strong> deducts the parts from stock. Cancelling afterwards returns them.</div>
                </section>
            @endif
        @endcan
    </div>
</div>
@endsection
