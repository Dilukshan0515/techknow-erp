@extends('layouts.erp')
@section('title', $product->exists ? 'Edit Product' : 'New Product')

@section('content')
<header class="tk-header">
    <div class="tk-greeting"><h1><span>{{ $product->exists ? 'Edit ' . $product->name : 'New Product' }}</span></h1></div>
    <a href="{{ route('products.index') }}" class="tk-btn tk-btn-ghost align-self-center">Back</a>
</header>

@include('partials.alerts')

<form method="POST" action="{{ $product->exists ? route('products.update', $product) : route('products.store') }}" class="tk-glass tk-card" style="max-width:800px">
    @csrf
    @if ($product->exists) @method('PUT') @endif

    <div class="row">
        <div class="col-md-6">
            <x-select name="category_id" label="Category" required>
                <option value="">Select category</option>
                @foreach ($categories as $c)
                    <option value="{{ $c->id }}" @selected(old('category_id', $product->category_id) == $c->id)>{{ $c->name }}</option>
                @endforeach
            </x-select>
        </div>
        <div class="col-md-6">
            <x-select name="supplier_id" label="Supplier">
                <option value="">Select supplier</option>
                @foreach ($suppliers as $s)
                    <option value="{{ $s->id }}" @selected(old('supplier_id', $product->supplier_id) == $s->id)>{{ $s->name }}</option>
                @endforeach
            </x-select>
        </div>
    </div>

    <x-field name="sku" label="SKU" :value="$product->sku" required />
    <x-field name="name" label="Name" :value="$product->name" required />
    <x-field name="brand" label="Brand" :value="$product->brand" />
    <x-field name="model" label="Model" :value="$product->model" />

    <div class="row">
        <div class="col-md-6"><x-field name="cost_price" label="Cost Price" type="number" step="0.01" :value="$product->cost_price" /></div>
        <div class="col-md-6"><x-field name="sell_price" label="Sell Price" type="number" step="0.01" :value="$product->sell_price" required /></div>
    </div>

    <div class="row">
        <div class="col-md-4"><x-field name="reorder_level" label="Reorder Level" type="number" :value="$product->reorder_level" /></div>
        <div class="col-md-4"><x-field name="warranty_months" label="Warranty (months)" type="number" :value="$product->warranty_months" /></div>
        <div class="col-md-4 d-flex align-items-end">
            <div class="form-check mb-3">
                <input type="checkbox" name="is_active" id="is_active" {{ old('is_active', $product->is_active) ? 'checked' : '' }} class="form-check-input">
                <label class="form-check-label" for="is_active">Active</label>
            </div>
        </div>
    </div>

    <div class="mb-3">
        <div class="tk-label">Description</div>
        <textarea name="description" class="form-control tk-input">{{ old('description', $product->description) }}</textarea>
    </div>

    <div class="mb-3">
        <div class="tk-label">Specs (JSON: socket, ram_type, tdp, wattage, form_factor...)</div>
        <textarea name="specs" class="form-control tk-input" rows="3">{{ old('specs', is_string($product->specs) ? $product->specs : json_encode($product->specs, JSON_PRETTY_PRINT)) }}</textarea>
    </div>

    <button class="tk-btn px-4">{{ $product->exists ? 'Update' : 'Save' }} Product</button>
</form>
@endsection
