@extends('layouts.erp')
@section('title', 'Activity Log')

@section('content')
<header class="tk-header">
    <div class="tk-greeting"><h1><span>Activity Log</span></h1><p>Who did what, and when</p></div>
</header>

<section class="tk-glass tk-card">
    <form class="tk-search mb-3" method="GET">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search description..." class="form-control tk-input">
        <select name="action" class="form-select tk-input" style="max-width:160px">
            <option value="">All actions</option>
            @foreach ($actions as $a)
                <option value="{{ $a }}" @selected(request('action') === $a)>{{ ucfirst($a) }}</option>
            @endforeach
        </select>
        <select name="user" class="form-select tk-input" style="max-width:200px">
            <option value="">All users</option>
            @foreach ($users as $u)
                <option value="{{ $u->id }}" @selected(request('user') == $u->id)>{{ $u->name }}</option>
            @endforeach
        </select>
        <button class="tk-btn">Filter</button>
        @if (request()->hasAny(['q', 'action', 'user'])) <a href="{{ route('activity.index') }}" class="tk-btn tk-btn-ghost">Clear</a> @endif
    </form>

    <div class="table-responsive">
        <table class="table tk-table table-hover align-middle mb-0">
            <thead><tr><th>When</th><th>User</th><th>Action</th><th>Details</th><th>IP</th></tr></thead>
            <tbody>
            @forelse ($logs as $log)
                <tr>
                    <td>{{ $log->created_at->format('d M Y H:i') }}</td>
                    <td>{{ $log->user?->name ?? 'System' }}</td>
                    <td><span class="tk-pill {{ match ($log->action) { 'created' => 'low', 'updated' => 'medium', 'deleted' => 'danger', default => 'high' } }}">{{ ucfirst($log->action) }}</span></td>
                    <td>{{ $log->description }}
                        @foreach (($log->properties['changes'] ?? []) as $field => [$old, $new])
                            <div class="tk-diff">{{ $field }}: <b>{{ \Illuminate\Support\Str::limit((string) ($old ?? '-'), 30) }}</b> &rarr; <b>{{ \Illuminate\Support\Str::limit((string) ($new ?? '-'), 30) }}</b></div>
                        @endforeach
                    </td>
                    <td class="tk-row-sub">{{ $log->ip_address }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="tk-empty">No activity recorded yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $logs->links() }}</div>
</section>
@endsection
