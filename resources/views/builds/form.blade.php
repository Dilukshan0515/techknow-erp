@extends('layouts.erp')
@section('title', $build->exists ? 'Edit Build' : 'New Build')

@section('content')
<header class="tk-header">
    <div class="tk-greeting"><h1><span>{{ $build->exists ? 'Edit ' . $build->build_number : 'New PC Build' }}</span></h1></div>
    <a href="{{ route('builds.index') }}" class="tk-btn tk-btn-ghost align-self-center">Back</a>
</header>

@include('partials.alerts')

<form method="POST" action="{{ $build->exists ? route('builds.update', $build) : route('builds.store') }}">
    @csrf
    @if ($build->exists) @method('PUT') @endif

    <div class="row g-3">
        <div class="col-lg-8">
            <section class="tk-glass tk-card mb-3">
                <div class="tk-section-label">Build details</div>
                <div class="row">
                    <div class="col-md-6"><x-field name="name" label="Build name" :value="$build->name" required /></div>
                    <div class="col-md-6">
                        <x-select name="customer_id" label="Customer">
                            <option value="">Walk-in / none</option>
                            @foreach ($customers as $c)
                                <option value="{{ $c->id }}" @selected(old('customer_id', $build->customer_id) == $c->id)>{{ $c->name }}</option>
                            @endforeach
                        </x-select>
                    </div>
                    <div class="col-md-6">
                        <x-select name="technician_id" label="Technician">
                            <option value="">Unassigned</option>
                            @foreach ($technicians as $t)
                                <option value="{{ $t->id }}" @selected(old('technician_id', $build->technician_id) == $t->id)>{{ $t->name }}</option>
                            @endforeach
                        </x-select>
                    </div>
                    <div class="col-md-6"><x-field name="due_date" label="Due date" type="date" :value="$build->due_date?->format('Y-m-d')" /></div>
                    <div class="col-12">
                        <div class="tk-label">Notes</div>
                        <textarea name="notes" class="form-control tk-input">{{ old('notes', $build->notes) }}</textarea>
                    </div>
                </div>
            </section>

            <section class="tk-glass tk-card">
                <h2 class="tk-card-title">
                    Components
                    <button type="button" class="tk-btn" id="add-row"><i class="bi bi-plus"></i> Add component</button>
                </h2>

                @error('items') <div class="alert alert-danger tk-alert">{{ $message }}</div> @enderror
                @foreach (collect($errors->get('items.*'))->flatten()->unique() as $m)
                    <div class="alert alert-danger tk-alert">{{ $m }}</div>
                @endforeach

                <div id="items"></div>
            </section>
        </div>

        <div class="col-lg-4">
            <div class="tk-sticky">
                <section class="tk-glass tk-card mb-3">
                    <h2 class="tk-card-title">Price</h2>
                    <div class="tk-sum-line"><span class="tk-muted">Parts total</span><span id="sum-parts">0.00</span></div>
                    <div class="tk-sum-line">
                        <span class="tk-muted">Labor cost</span>
                        <span style="width:120px"><x-field name="labor_cost" id="labor" type="number" step="0.01" min="0" :value="$build->labor_cost ?? 0" required /></span>
                    </div>
                    <div class="tk-sum-line tk-sum-total"><span>Total</span><span id="sum-total">0.00</span></div>
                </section>

                <section class="tk-glass tk-card mb-3">
                    <h2 class="tk-card-title">Compatibility <span class="tk-row-sub" id="watts"></span></h2>
                    <ul class="tk-check-list" id="check-list">
                        <li class="warn"><i class="bi bi-info-circle"></i>Add components to run the check.</li>
                    </ul>
                </section>

                <button class="tk-btn tk-submit">{{ $build->exists ? 'Update' : 'Save' }} Build</button>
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
    const CHECK_URL = @json(route('builds.check'));
    const csrf = document.querySelector('meta[name="csrf-token"]').content;

    const byId = {};
    const groups = {};
    PRODUCTS.forEach(p => { byId[p.id] = p; (groups[p.category] = groups[p.category] || []).push(p); });

    // One reusable <select>, cloned for every row
    const template = document.createElement('select');
    template.className = 'form-select tk-input';
    template.add(new Option('Select component', ''));
    Object.keys(groups).sort().forEach(cat => {
        const og = document.createElement('optgroup');
        og.label = cat;
        groups[cat].forEach(p => og.appendChild(new Option(`${p.name} (${p.sku})`, p.id)));
        template.appendChild(og);
    });

    const list = document.getElementById('items');
    const labor = document.getElementById('labor');
    const fmt = n => Number(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    let counter = 0, timer = null;

    function addRow(pid, qty) {
        const i = counter++;
        const row = document.createElement('div');
        row.className = 'tk-item-row';

        const sel = template.cloneNode(true);
        sel.name = `items[${i}][product_id]`;
        sel.value = pid || '';

        const q = document.createElement('input');
        q.type = 'number'; q.min = 1; q.max = 100; q.value = qty || 1;
        q.name = `items[${i}][quantity]`;
        q.className = 'form-control tk-input q-input';

        const total = document.createElement('span');
        total.className = 'line-total';

        const rm = document.createElement('button');
        rm.type = 'button'; rm.className = 'btn btn-tk';
        rm.innerHTML = '<i class="bi bi-x-lg"></i>';
        rm.addEventListener('click', () => { row.remove(); refresh(); });

        [sel, q].forEach(el => { el.addEventListener('input', refresh); el.addEventListener('change', refresh); });
        row.append(sel, q, total, rm);
        list.appendChild(row);
    }

    function rows() {
        return [...list.querySelectorAll('.tk-item-row')].map(row => ({
            product_id: row.querySelector('select').value,
            quantity: parseInt(row.querySelector('input').value) || 1,
            el: row,
        }));
    }

    function refresh() {
        let parts = 0;
        rows().forEach(r => {
            const p = byId[r.product_id];
            const line = p ? p.price * r.quantity : 0;
            r.el.querySelector('.line-total').textContent = p ? fmt(line) : '';
            parts += line;
        });
        const lab = parseFloat(labor.value) || 0;
        document.getElementById('sum-parts').textContent = fmt(parts);
        document.getElementById('sum-total').textContent = fmt(parts + lab);

        clearTimeout(timer);
        timer = setTimeout(runCheck, 400);
    }

    function render(d) {
        const ul = document.getElementById('check-list');
        ul.innerHTML = '';
        const add = (cls, icon, text) => {
            const li = document.createElement('li');
            li.className = cls;
            const i = document.createElement('i');
            i.className = 'bi ' + icon;
            li.append(i, document.createTextNode(text));
            ul.appendChild(li);
        };
        d.errors.forEach(m => add('err', 'bi-x-octagon', m));
        d.warnings.forEach(m => add('warn', 'bi-exclamation-triangle', m));
        if (!d.errors.length && !d.warnings.length) add('ok', 'bi-check-circle', 'All compatibility checks passed.');
        document.getElementById('watts').textContent = d.estimated_watts ? `~${d.estimated_watts}W needed` : '';
    }

    function runCheck() {
        const items = rows().filter(r => r.product_id).map(r => ({ product_id: r.product_id, quantity: r.quantity }));
        if (!items.length) {
            render({ errors: [], warnings: ['Add components to run the check.'], estimated_watts: 0 });
            return;
        }
        fetch(CHECK_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify({ items }),
        }).then(r => r.json()).then(render).catch(() => {});
    }

    document.getElementById('add-row').addEventListener('click', () => addRow());
    labor.addEventListener('input', refresh);

    if (EXISTING.length) { EXISTING.forEach(r => addRow(r.product_id, r.quantity)); } else { addRow(); }
    refresh();
})();
</script>
@endpush
