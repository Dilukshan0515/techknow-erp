@extends('layouts.erp')
@section('title', $order->exists ? 'Edit Order' : 'New Order')

@section('content')
<header class="tk-header">
    <div class="tk-greeting"><h1><span>{{ $order->exists ? 'Edit ' . $order->order_number : 'New Sales Order' }}</span></h1></div>
    <a href="{{ route('orders.index') }}" class="tk-btn tk-btn-ghost align-self-center">Back</a>
</header>

@include('partials.alerts')

<form method="POST" action="{{ $order->exists ? route('orders.update', $order) : route('orders.store') }}">
    @csrf
    @if ($order->exists) @method('PUT') @endif

    <div class="row g-3">
        <div class="col-lg-8">
            <section class="tk-glass tk-card mb-3">
                <div class="tk-section-label">Order details</div>
                <div class="row">
                    <div class="col-md-6">
                        <x-select name="customer_id" label="Customer" required>
                            <option value="">Select customer</option>
                            @foreach ($customers as $c)
                                <option value="{{ $c->id }}" @selected(old('customer_id', $order->customer_id) == $c->id)>{{ $c->name }}</option>
                            @endforeach
                        </x-select>
                    </div>
                    <div class="col-md-3"><x-field name="order_date" label="Order date" type="date" :value="$order->order_date?->format('Y-m-d') ?? now()->format('Y-m-d')" required /></div>
                    <div class="col-md-3"><x-field name="delivery_date" label="Delivery date" type="date" :value="$order->delivery_date?->format('Y-m-d')" /></div>
                    <div class="col-12">
                        <div class="tk-label">Notes</div>
                        <textarea name="notes" class="form-control tk-input">{{ old('notes', $order->notes) }}</textarea>
                    </div>
                </div>
            </section>

            <section class="tk-glass tk-card">
                <h2 class="tk-card-title">
                    Products
                    <button type="button" class="tk-btn" id="add-row"><i class="bi bi-plus"></i> Add product</button>
                </h2>

                @error('items') <div class="alert alert-danger tk-alert">{{ $message }}</div> @enderror
                @foreach (collect($errors->get('items.*'))->flatten()->unique() as $m)
                    <div class="alert alert-danger tk-alert">{{ $m }}</div>
                @endforeach

                <div class="tk-row-sub mb-2">Product, quantity, unit price (you can change the price).</div>
                <div id="items"></div>
            </section>
        </div>

        <div class="col-lg-4">
            <div class="tk-sticky">
                <section class="tk-glass tk-card mb-3">
                    <h2 class="tk-card-title">Summary</h2>
                    <div class="tk-sum-line"><span class="tk-muted">Subtotal</span><span id="sum-sub">0.00</span></div>
                    <div class="tk-sum-line">
                        <span class="tk-muted">Discount</span>
                        <span style="width:120px"><x-field name="discount" id="discount" type="number" step="0.01" min="0" :value="$order->discount ?? 0" required /></span>
                    </div>
                    <div class="tk-sum-line">
                        <span class="tk-muted">Tax %</span>
                        <span style="width:120px"><x-field name="tax_percent" id="tax" type="number" step="0.01" min="0" max="100" :value="$taxPercent" required /></span>
                    </div>
                    <div class="tk-sum-line"><span class="tk-muted">Tax amount</span><span id="sum-tax">0.00</span></div>
                    <div class="tk-sum-line tk-sum-total"><span>Total</span><span id="sum-total">0.00</span></div>
                </section>

                <button class="tk-btn tk-submit">{{ $order->exists ? 'Update' : 'Save' }} Order</button>
                <div class="tk-row-sub mt-2">Stock is deducted when the order is moved to <strong>Confirmed</strong>.</div>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
(function () {
    const PRODUCTS = @json($productData);
    const EXISTING = @json(old('items', $existing));

    const byId = {}, groups = {};
    PRODUCTS.forEach(p => { byId[p.id] = p; (groups[p.category] = groups[p.category] || []).push(p); });

    const template = document.createElement('select');
    template.className = 'form-select tk-input';
    template.add(new Option('Select product', ''));
    Object.keys(groups).sort().forEach(cat => {
        const og = document.createElement('optgroup');
        og.label = cat;
        groups[cat].forEach(p => og.appendChild(new Option(`${p.name} (${p.sku}) · stock ${p.stock}`, p.id)));
        template.appendChild(og);
    });

    const list = document.getElementById('items');
    const discount = document.getElementById('discount');
    const tax = document.getElementById('tax');
    const fmt = n => Number(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    let counter = 0;

    function addRow(pid, qty, price) {
        const i = counter++;
        const row = document.createElement('div');
        row.className = 'tk-item-row';

        const sel = template.cloneNode(true);
        sel.name = `items[${i}][product_id]`;
        sel.value = pid || '';

        const q = document.createElement('input');
        q.type = 'number'; q.min = 1; q.max = 1000; q.value = qty || 1;
        q.name = `items[${i}][quantity]`;
        q.className = 'form-control tk-input q-input';

        const pr = document.createElement('input');
        pr.type = 'number'; pr.min = 0; pr.step = '0.01';
        pr.value = (price !== undefined && price !== null && price !== '') ? price : '';
        pr.name = `items[${i}][unit_price]`;
        pr.className = 'form-control tk-input p-input';

        const total = document.createElement('span');
        total.className = 'line-total';

        const rm = document.createElement('button');
        rm.type = 'button'; rm.className = 'btn btn-tk';
        rm.innerHTML = '<i class="bi bi-x-lg"></i>';
        rm.addEventListener('click', () => { row.remove(); refresh(); });

        sel.addEventListener('change', () => {
            const p = byId[sel.value];
            if (p) pr.value = p.price;
            refresh();
        });
        q.addEventListener('input', refresh);
        pr.addEventListener('input', refresh);

        row.append(sel, q, pr, total, rm);
        list.appendChild(row);
    }

    function refresh() {
        let sub = 0;
        list.querySelectorAll('.tk-item-row').forEach(row => {
            const qty = parseInt(row.querySelector('.q-input').value) || 0;
            const price = parseFloat(row.querySelector('.p-input').value) || 0;
            const has = row.querySelector('select').value;
            const line = qty * price;
            row.querySelector('.line-total').textContent = has ? fmt(line) : '';
            if (has) sub += line;
        });
        const disc = parseFloat(discount.value) || 0;
        const taxAmt = Math.max(0, sub - disc) * (parseFloat(tax.value) || 0) / 100;
        document.getElementById('sum-sub').textContent = fmt(sub);
        document.getElementById('sum-tax').textContent = fmt(taxAmt);
        document.getElementById('sum-total').textContent = fmt(sub - disc + taxAmt);
    }

    document.getElementById('add-row').addEventListener('click', () => addRow());
    discount.addEventListener('input', refresh);
    tax.addEventListener('input', refresh);

    if (EXISTING.length) { EXISTING.forEach(r => addRow(r.product_id, r.quantity, r.unit_price)); } else { addRow(); }
    refresh();
})();
</script>
@endpush
