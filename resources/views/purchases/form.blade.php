@extends('layouts.erp')
@section('title', $purchase->exists ? 'Edit Purchase Order' : 'New Purchase Order')

@section('content')
<header class="tk-header">
    <div class="tk-greeting"><h1><span>{{ $purchase->exists ? 'Edit ' . $purchase->purchase_number : 'New Purchase Order' }}</span></h1></div>
    <a href="{{ route('purchases.index') }}" class="tk-btn tk-btn-ghost align-self-center">Back</a>
</header>

@include('partials.alerts')

<form method="POST" action="{{ $purchase->exists ? route('purchases.update', $purchase) : route('purchases.store') }}">
    @csrf
    @if ($purchase->exists) @method('PUT') @endif

    <div class="row g-3">
        <div class="col-lg-8">
            <section class="tk-glass tk-card mb-3">
                <div class="tk-section-label">Order details</div>
                <div class="row">
                    <div class="col-md-6">
                        <x-select name="supplier_id" label="Supplier" required>
                            <option value="">Select supplier</option>
                            @foreach ($suppliers as $s)
                                <option value="{{ $s->id }}" @selected(old('supplier_id', $purchase->supplier_id) == $s->id)>{{ $s->name }}</option>
                            @endforeach
                        </x-select>
                    </div>
                    <div class="col-md-3"><x-field name="order_date" label="Order date" type="date" :value="$purchase->order_date?->format('Y-m-d') ?? now()->format('Y-m-d')" required /></div>
                    <div class="col-md-3"><x-field name="expected_date" label="Expected date" type="date" :value="$purchase->expected_date?->format('Y-m-d')" /></div>
                    <div class="col-12">
                        <div class="tk-label">Notes</div>
                        <textarea name="notes" class="form-control tk-input">{{ old('notes', $purchase->notes) }}</textarea>
                    </div>
                </div>
            </section>

            <section class="tk-glass tk-card">
                <h2 class="tk-card-title">
                    Products to order
                    <button type="button" class="tk-btn" id="add-row"><i class="bi bi-plus"></i> Add product</button>
                </h2>
                @error('items') <div class="alert alert-danger tk-alert">{{ $message }}</div> @enderror
                @foreach (collect($errors->get('items.*'))->flatten()->unique() as $m)
                    <div class="alert alert-danger tk-alert">{{ $m }}</div>
                @endforeach
                <div class="tk-row-sub mb-2">Product, quantity, unit cost (you can change the cost).</div>
                <div id="items"></div>
            </section>
        </div>

        <div class="col-lg-4">
            <div class="tk-sticky">
                <section class="tk-glass tk-card mb-3">
                    <h2 class="tk-card-title">Summary</h2>
                    <div class="tk-sum-line"><span class="tk-muted">Items</span><span id="sum-count">0</span></div>
                    <div class="tk-sum-line tk-sum-total"><span>Total cost</span><span id="sum-total">0.00</span></div>
                </section>
                <button class="tk-btn tk-submit">{{ $purchase->exists ? 'Update' : 'Save' }} Purchase Order</button>
                <div class="tk-row-sub mt-2">Stock is added when you click <strong>Receive Stock</strong> on the order page.</div>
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
    const fmt = n => Number(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    let counter = 0;

    function addRow(pid, qty, cost) {
        const i = counter++;
        const row = document.createElement('div');
        row.className = 'tk-item-row';

        const sel = template.cloneNode(true);
        sel.name = `items[${i}][product_id]`;
        sel.value = pid || '';

        const q = document.createElement('input');
        q.type = 'number'; q.min = 1; q.max = 10000; q.value = qty || 1;
        q.name = `items[${i}][quantity]`;
        q.className = 'form-control tk-input q-input';

        const c = document.createElement('input');
        c.type = 'number'; c.min = 0; c.step = '0.01';
        c.value = (cost !== undefined && cost !== null && cost !== '') ? cost : '';
        c.name = `items[${i}][unit_cost]`;
        c.className = 'form-control tk-input p-input';

        const total = document.createElement('span');
        total.className = 'line-total';

        const rm = document.createElement('button');
        rm.type = 'button'; rm.className = 'btn btn-tk';
        rm.innerHTML = '<i class="bi bi-x-lg"></i>';
        rm.addEventListener('click', () => { row.remove(); refresh(); });

        sel.addEventListener('change', () => {
            const p = byId[sel.value];
            if (p) c.value = p.cost;
            refresh();
        });
        q.addEventListener('input', refresh);
        c.addEventListener('input', refresh);

        row.append(sel, q, c, total, rm);
        list.appendChild(row);
    }

    function refresh() {
        let sum = 0, count = 0;
        list.querySelectorAll('.tk-item-row').forEach(row => {
            const has = row.querySelector('select').value;
            const qty = parseInt(row.querySelector('.q-input').value) || 0;
            const cost = parseFloat(row.querySelector('.p-input').value) || 0;
            row.querySelector('.line-total').textContent = has ? fmt(qty * cost) : '';
            if (has) { sum += qty * cost; count += 1; }
        });
        document.getElementById('sum-count').textContent = count;
        document.getElementById('sum-total').textContent = fmt(sum);
    }

    document.getElementById('add-row').addEventListener('click', () => addRow());
    if (EXISTING.length) { EXISTING.forEach(r => addRow(r.product_id, r.quantity, r.unit_cost)); } else { addRow(); }
    refresh();
})();
</script>
@endpush
