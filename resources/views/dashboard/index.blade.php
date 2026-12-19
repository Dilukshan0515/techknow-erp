@extends('layouts.erp')

@section('title', 'Dashboard')

@section('content')
<header class="tk-header">
    <div class="tk-greeting">
        <h1><span id="tk-greet">Hello,</span><br><span>{{ Auth::user()->name }} 👋</span></h1>
        <p>Build · Sell · Deliver · Grow</p>
    </div>
    <div class="tk-clock-wrap">
        <div class="tk-clock" id="tk-clock">00:00</div>
        <div class="tk-date" id="tk-date"></div>
    </div>
</header>

<div class="tk-grid">
    <section class="tk-glass tk-card c-4">
        <h2 class="tk-card-title">Calendar</h2>
        <div class="tk-cal-nav">
            <button id="tk-cal-prev"><i class="bi bi-chevron-left"></i></button>
            <span id="tk-cal-title" class="tk-muted"></span>
            <button id="tk-cal-next"><i class="bi bi-chevron-right"></i></button>
        </div>
        <div class="tk-cal-grid" id="tk-cal"></div>
    </section>

    <section class="tk-glass tk-card c-4">
        <h2 class="tk-card-title">Today's Schedule</h2>
        @foreach ($schedule as $s)
            <div class="tk-sched-item {{ $s['color'] }}">
                <div class="tk-sched-time">{{ $s['start'] }}<br>{{ $s['end'] }}</div>
                <div>
                    <div class="tk-sched-title">{{ $s['title'] }}</div>
                    <div class="tk-sched-sub">{{ $s['sub'] }}</div>
                </div>
            </div>
        @endforeach
    </section>

    <section class="tk-glass tk-card c-4 tk-kpi">
        <h2 class="tk-card-title">Collected Today</h2>
        <div class="tk-kpi-icon"><i class="bi bi-graph-up-arrow"></i></div>
        <div class="tk-kpi-value">{{ $kpi['revenue'] }}</div>
        @php($trend = $kpi['trend'])
        <div class="{{ $trend === 'down' ? 'tk-minus' : ($trend === 'up' ? 'tk-up' : 'tk-muted') }}">
            @if ($trend !== 'flat')<i class="bi bi-arrow-{{ $trend }}-short"></i>@endif{{ $kpi['growth'] }}
        </div>
        <div class="tk-kpi-split">
            <div><strong>{{ $kpi['orders'] }}</strong>Orders</div>
            <div><strong>{{ $kpi['profit'] }}</strong>Profit</div>
            <div><strong>{{ $kpi['builds'] }}</strong>Active builds</div>
        </div>
    </section>

    <section class="tk-glass tk-card c-7">
        <h2 class="tk-card-title">
            Pending Orders &amp; Builds
            <a href="{{ route('orders.create') }}" class="tk-btn"><i class="bi bi-plus"></i> New Order</a>
        </h2>
        <div class="tk-tabs" data-tk-tabs="#tk-orders">
            <button class="tk-tab active" data-filter="all">All</button>
            <button class="tk-tab" data-filter="today">Today</button>
            <button class="tk-tab" data-filter="upcoming">Upcoming</button>
            <button class="tk-tab" data-filter="completed">Completed</button>
        </div>
        <div id="tk-orders">
            @foreach ($orders as $o)
                <div class="tk-row" data-group="{{ $o['group'] }}">
                    <i class="bi {{ $o['done'] ? 'bi-check-circle-fill done' : 'bi-circle tk-muted' }}"></i>
                    <div class="tk-row-main">
                        <div class="tk-row-title">{{ $o['title'] }}</div>
                        <div class="tk-row-sub">{{ $o['sub'] }}</div>
                    </div>
                    <span class="tk-row-when">{{ $o['when'] }}</span>
                </div>
            @endforeach
        </div>
    </section>

    <section class="tk-glass tk-card c-5">
        <h2 class="tk-card-title">Monthly Sales Target</h2>
        <div class="tk-ring-wrap">
            <svg width="170" height="170" viewBox="0 0 120 120">
                <circle class="tk-ring-track" cx="60" cy="60" r="52"/>
                <circle class="tk-ring-bar" cx="60" cy="60" r="52"
                        stroke-dasharray="326.7"
                        stroke-dashoffset="{{ round(326.7 * (1 - $target['percent'] / 100), 1) }}"/>
            </svg>
            <div class="tk-ring-center">
                <strong>{{ $target['percent'] }}%</strong>
                <span>achieved</span>
            </div>
        </div>
        <p class="text-center tk-muted mt-2 mb-0" style="font-size:.82rem">{{ $target['label'] }}</p>
    </section>

    <section class="tk-glass tk-card c-7">
        <h2 class="tk-card-title">
            Upcoming Payments &amp; Invoices
            <a href="{{ route('invoices.index') }}" class="tk-btn tk-btn-ghost">View All</a>
        </h2>
        @foreach ($invoices as $i)
            <div class="tk-row">
                <div class="tk-icon-tile {{ $i['tile'] }}"><i class="bi {{ $i['icon'] }}"></i></div>
                <div class="tk-row-main">
                    <div class="tk-row-title">{{ $i['title'] }}</div>
                    <div class="tk-row-sub">{{ $i['sub'] }}</div>
                </div>
                <span class="tk-pill {{ $i['level'] }}">{{ $i['text'] }}</span>
            </div>
        @endforeach
    </section>

    <section class="tk-glass tk-card c-5">
        <h2 class="tk-card-title">Staff Notes <span class="tk-pill medium">{{ count($notes) }}</span></h2>
        <form method="POST" action="{{ route('notes.store') }}" class="d-flex gap-2 mb-2">
            @csrf
            <input type="text" name="body" maxlength="200" required placeholder="Add a note..."
                   class="form-control tk-input" style="padding:6px 12px;font-size:.85rem">
            <button class="tk-btn"><i class="bi bi-plus"></i></button>
        </form>
        @error('body') <div class="text-danger mb-2" style="font-size:.78rem">{{ $message }}</div> @enderror

        <ul class="tk-notes">
            @forelse ($notes as $n)
                <li class="d-flex justify-content-between align-items-start gap-2">
                    <span>{{ $n['body'] }}<span class="tk-row-sub d-block">{{ $n['by'] }}</span></span>
                    @if ($n['can'])
                        <form method="POST" action="{{ route('notes.destroy', $n['id']) }}" class="tk-actions">
                            @csrf @method('DELETE')
                            <button class="btn btn-tk del" title="Delete"><i class="bi bi-x"></i></button>
                        </form>
                    @endif
                </li>
            @empty
                <li>No notes yet. Add the first one above.</li>
            @endforelse
        </ul>
        <div class="tk-note-foot">Keep going! You're doing great. <i class="bi bi-heart-fill" style="color:var(--tk-accent)"></i></div>
    </section>

    <section class="tk-glass tk-card c-5">
        <h2 class="tk-card-title">
            Low Stock Alerts
            <span class="tk-pill danger">{{ count($lowStock) }} items</span>
        </h2>
        @foreach ($lowStock as $item)
            <div class="tk-row">
                <div class="tk-icon-tile bg-orange2"><i class="bi bi-exclamation-triangle"></i></div>
                <div class="tk-row-main">
                    <div class="tk-row-title">{{ $item['name'] }}</div>
                    <div class="tk-row-sub">{{ $item['qty'] }} left · minimum {{ $item['min'] }}</div>
                    <div class="tk-stock-bar"><span class="{{ !empty($item['crit']) ? 'crit' : '' }}" style="width: {{ $item['percent'] }}%"></span></div>
                </div>
            </div>
        @endforeach
    </section>

    <section class="tk-glass tk-card c-7">
        <h2 class="tk-card-title">Weekly Activity</h2>
        <div class="tk-week">
            <div></div>
            @foreach (['M', 'T', 'W', 'T', 'F', 'S', 'S'] as $d)
                <div class="tk-week-head">{{ $d }}</div>
            @endforeach
            @foreach ($week as $label => $days)
                <div class="tk-week-label">{{ $label }}</div>
                @foreach ($days as $on)
                    <div class="tk-dot {{ $on ? 'on' : '' }}">@if ($on)<i class="bi bi-check"></i>@endif</div>
                @endforeach
            @endforeach
        </div>
    </section>
</div>
@endsection
