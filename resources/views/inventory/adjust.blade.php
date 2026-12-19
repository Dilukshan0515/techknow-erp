@extends('layouts.erp')
@section('title', 'Adjust Stock')

@section('content')
<header class="tk-header">
    <div class="tk-greeting"><h1><span>Adjust Stock</span></h1><p>Every change is recorded in the stock history</p></div>
    <a href="{{ route('inventory.index') }}" class="tk-btn tk-btn-ghost align-self-center">Back</a>
</header>

@include('partials.alerts')

<form method="POST" action="{{ route('inventory.adjust.store') }}" class="tk-glass tk-card" style="max-width:640px">
    @csrf

    <x-select name="product_id" label="Product" required>
        <option value="">Select product</option>
        @foreach ($products as $p)
            <option value="{{ $p->id }}" @selected(old('product_id', $selected) == $p->id)>{{ $p->name }} ({{ $p->sku }}), stock: {{ $p->stock_qty }}</option>
        @endforeach
    </x-select>

    <div class="row">
        <div class="col-md-4">
            <x-select name="direction" label="Direction" required>
                <option value="in" @selected(old('direction') === 'in')>Stock in (+)</option>
                <option value="out" @selected(old('direction') === 'out')>Stock out (-)</option>
            </x-select>
        </div>
        <div class="col-md-4">
            <x-select name="type" label="Reason type" required>
                <option value="adjustment" @selected(old('type') === 'adjustment')>Adjustment</option>
                <option value="return" @selected(old('type') === 'return')>Return</option>
            </x-select>
        </div>
        <div class="col-md-4"><x-field name="quantity" label="Quantity" type="number" min="1" :value="old('quantity', 1)" required /></div>
    </div>

    <x-field name="note" label="Note (why is stock changing?)" :value="old('note')" required />

    <button class="tk-btn px-4">Save Adjustment</button>
</form>
@endsection
