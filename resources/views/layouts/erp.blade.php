<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') | TechKnow ERP</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    @vite(['resources/sass/app.scss', 'resources/css/techknow.css', 'resources/js/app.js', 'resources/js/techknow.js'])
</head>
<body class="tk-body">
@php
    // [icon, label, url, route-pattern, permission]
    $menu = [
        ['bi-house-door-fill', 'Dashboard',     route('dashboard'),        'dashboard',   null],
        ['bi-people',          'Customers',     route('customers.index'),  'customers.*', 'customers.view'],
        ['bi-cpu',             'Products',      route('products.index'),   'products.*',  'products.view'],
        ['bi-pc-display',      'PC Builds',     route('builds.index'),     'builds.*',    'builds.view'],
        ['bi-boxes',           'Inventory',     route('inventory.index'),  'inventory.*', 'inventory.view'],
        ['bi-truck',           'Suppliers',     route('suppliers.index'),  'suppliers.*', 'suppliers.view'],
        ['bi-cart3',           'Sales Orders',  route('orders.index'),     'orders.*',    'orders.view'],
        ['bi-bag-check',       'Purchases',     route('purchases.index'),  'purchases.*', 'purchases.view'],
        ['bi-receipt',         'Invoices',      route('invoices.index'),   'invoices.*',  'invoices.view'],
        ['bi-bar-chart-line',  'Reports',       route('reports.index'),    'reports.*',   'reports.view'],
        ['bi-person-gear',     'Users & Roles', route('users.index'),     ['users.*', 'roles.*'], 'users.view'],
        ['bi-clock-history',   'Activity Log',  route('activity.index'),  'activity.*', 'users.view'],
        ['bi-gear',            'Settings',      route('settings.edit'),   'settings.*', 'settings.view'],
    ];
@endphp

<nav class="tk-sidebar tk-glass">
    @foreach ($menu as [$icon, $label, $url, $pattern, $perm])
        @if (!$perm || auth()->user()->can($perm))
            <a href="{{ $url }}" title="{{ $label }}" class="{{ request()->routeIs($pattern) ? 'active' : '' }}">
                <i class="bi {{ $icon }}"></i>
            </a>
        @endif
    @endforeach

    <div class="tk-spacer"></div>

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" title="Logout"><i class="bi bi-box-arrow-right"></i></button>
    </form>
</nav>
<main class="tk-main">
    @php($lowStockCount = \App\Models\Product::lowStock()->where('is_active', true)->count())

    <header class="tk-topbar tk-glass">
        <a href="{{ route('dashboard') }}" class="tk-brand" title="TechKnow ERP">
            <img src="{{ asset('images/logo.png') }}" alt="TechKnow ERP" class="tk-brand-img tk-brand-full">
            <img src="{{ asset('images/logo-icon.png') }}" alt="TechKnow ERP" class="tk-brand-img tk-brand-mini">
        </a>

        @can('products.view')
            <form class="tk-topsearch" action="{{ route('products.index') }}" method="GET">
                <i class="bi bi-search"></i>
                <input type="text" name="q" placeholder="Search products, SKU, brand...">
            </form>
        @else
            <div class="tk-topsearch-spacer"></div>
        @endcan

        <div class="tk-top-actions">
            @can('products.view')
                <a href="{{ route('products.index', ['stock' => 'low']) }}" class="tk-bell" title="Low stock items">
                    <i class="bi bi-bell"></i>
                    @if ($lowStockCount)
                        <span class="tk-bell-badge">{{ $lowStockCount }}</span>
                    @endif
                </a>
            @endcan

            <div class="tk-userchip">
                <div class="tk-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div>
                <div class="tk-userchip-text">
                    <div class="tk-userchip-name">{{ auth()->user()->name }}</div>
                    <div class="tk-userchip-role">{{ auth()->user()->getRoleNames()->first() ?? 'No role' }}</div>
                </div>
            </div>
        </div>
    </header>

    @yield('content')
</main>
@canany(['orders.create', 'builds.create', 'invoices.view', 'products.create', 'customers.create'])
<div class="tk-dock tk-glass">
    @can('orders.create')
        <a href="{{ route('orders.create') }}" title="New Order" class="bg-violet"><i class="bi bi-cart-plus"></i></a>
    @endcan
    @can('builds.create')
        <a href="{{ route('builds.create') }}" title="New PC Build" class="bg-blue2"><i class="bi bi-pc-display-horizontal"></i></a>
    @endcan
    @can('invoices.view')
        <a href="{{ route('invoices.index') }}" title="Invoices" class="bg-orange2"><i class="bi bi-receipt-cutoff"></i></a>
    @endcan
    @can('products.create')
        <a href="{{ route('products.create') }}" title="Add Product" class="bg-green2"><i class="bi bi-plus-square"></i></a>
    @endcan
    @can('customers.create')
        <a href="{{ route('customers.create') }}" title="New Customer" class="bg-red2"><i class="bi bi-person-plus"></i></a>
    @endcan
</div>
@endcanany
@stack('scripts')
</body>
</html>
