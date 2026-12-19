@extends('layouts.erp')
@section('title', $supplier->exists ? 'Edit Supplier' : 'New Supplier')

@section('content')
<header class="tk-header">
    <div class="tk-greeting"><h1><span>{{ $supplier->exists ? 'Edit ' . $supplier->name : 'New Supplier' }}</span></h1></div>
    <a href="{{ route('suppliers.index') }}" class="tk-btn tk-btn-ghost align-self-center">Back</a>
</header>

@include('partials.alerts')

<form method="POST" action="{{ $supplier->exists ? route('suppliers.update', $supplier) : route('suppliers.store') }}" class="tk-glass tk-card" style="max-width:640px">
    @csrf
    @if ($supplier->exists) @method('PUT') @endif

    <x-field name="name" label="Name" :value="$supplier->name" required />
    <x-field name="contact_person" label="Contact Person" :value="$supplier->contact_person" />
    <x-field name="email" label="Email" type="email" :value="$supplier->email" />
    <x-field name="phone" label="Phone" :value="$supplier->phone" />
    <x-field name="address" label="Address" :value="$supplier->address" />
    <div class="mb-3">
        <div class="tk-label">Notes</div>
        <textarea name="notes" class="form-control tk-input">{{ old('notes', $supplier->notes) }}</textarea>
    </div>
    <div class="form-check mb-3">
        <input type="checkbox" name="is_active" id="is_active" {{ old('is_active', $supplier->is_active) ? 'checked' : '' }} class="form-check-input">
        <label class="form-check-label" for="is_active">Active</label>
    </div>

    <button class="tk-btn px-4">{{ $supplier->exists ? 'Update' : 'Save' }} Supplier</button>
</form>
@endsection
