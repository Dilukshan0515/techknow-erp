@extends('layouts.erp')
@section('title', 'Settings')

@section('content')
<header class="tk-header">
    <div class="tk-greeting"><h1><span>System Settings</span></h1><p>Company details, tax, numbering and targets</p></div>
</header>

@include('partials.alerts')

<form method="POST" action="{{ route('settings.update') }}" style="max-width:900px">
    @csrf @method('PUT')

    <section class="tk-glass tk-card mb-3">
        <div class="tk-section-label">Company</div>
        <div class="row">
            <div class="col-md-6"><x-field name="company_name" label="Company name" :value="$s->get('company_name', 'TechKnow Computers')" required /></div>
            <div class="col-md-6"><x-field name="company_phone" label="Phone" :value="$s->get('company_phone')" /></div>
            <div class="col-md-6"><x-field name="company_email" label="Email" type="email" :value="$s->get('company_email')" /></div>
            <div class="col-md-6"><x-field name="company_address" label="Address" :value="$s->get('company_address')" /></div>
        </div>
    </section>

    <section class="tk-glass tk-card mb-3">
        <div class="tk-section-label">Sales &amp; invoices</div>
        <div class="row">
            <div class="col-md-4"><x-field name="currency" label="Currency symbol" :value="$s->get('currency', 'Rs.')" required /></div>
            <div class="col-md-4"><x-field name="tax_percent" label="Default tax %" type="number" step="0.01" min="0" max="100" :value="$s->get('tax_percent', 0)" required /></div>
            <div class="col-md-4"><x-field name="invoice_prefix" label="Invoice prefix" :value="$s->get('invoice_prefix', 'INV')" required /></div>
        </div>
    </section>

    <section class="tk-glass tk-card mb-3">
        <div class="tk-section-label">Inventory &amp; targets</div>
        <div class="row">
            <div class="col-md-6"><x-field name="low_stock_default" label="Default low-stock alert level (new products)" type="number" min="0" :value="$s->get('low_stock_default', 5)" required /></div>
            <div class="col-md-6"><x-field name="monthly_target" label="Monthly sales target" type="number" step="1" min="0" :value="$s->get('monthly_target', 1500000)" required /></div>
        </div>
    </section>

    @can('settings.edit')
        <button class="tk-btn px-4">Save Settings</button>
    @endcan
</form>
@endsection
