@extends('layouts.erp')
@section('title', $customer->exists ? 'Edit Customer' : 'New Customer')

@section('content')
<header class="tk-header">
    <div class="tk-greeting"><h1><span>{{ $customer->exists ? 'Edit ' . $customer->name : 'New Customer' }}</span></h1></div>
    <a href="{{ route('customers.index') }}" class="tk-btn tk-btn-ghost align-self-center">Back</a>
</header>

@include('partials.alerts')

<form method="POST" action="{{ $customer->exists ? route('customers.update', $customer) : route('customers.store') }}" class="tk-glass tk-card" style="max-width:640px">
    @csrf
    @if ($customer->exists) @method('PUT') @endif

    <x-field name="name" label="Name" :value="$customer->name" required />
    <x-select name="type" label="Type" required>
        <option value="individual" @selected(old('type', $customer->type) === 'individual')">Individual</option>
        <option value="business" @selected(old('type', $customer->type) === 'business')">Business</option>
    </x-select>
    <x-field name="company" label="Company" :value="$customer->company" />
    <x-field name="email" label="Email" type="email" :value="$customer->email" />
    <x-field name="phone" label="Phone" :value="$customer->phone" />
    <x-field name="address" label="Address" :value="$customer->address" />
    <x-field name="city" label="City" :value="$customer->city" />
    <div class="mb-3">
        <div class="tk-label">Notes</div>
        <textarea name="notes" class="form-control tk-input">{{ old('notes', $customer->notes) }}</textarea>
    </div>

    <button class="tk-btn px-4">{{ $customer->exists ? 'Update' : 'Save' }} Customer</button>
</form>
@endsection
