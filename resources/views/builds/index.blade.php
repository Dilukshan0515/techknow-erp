@extends('layouts.erp')
@section('title', 'PC Builds')

@section('content')
<header class="tk-header">
    <div class="tk-greeting"><h1><span>PC Builds</span></h1><p>Configure, price and track custom PCs</p></div>
    @can('builds.create')
        <a href="{{ route('builds.create') }}" class="tk-btn align-self-center"><i class="bi bi-plus"></i> New Build</a>
    @endcan
</header>

@include('partials.alerts')

<section class="tk-glass tk-card">
    <form class="tk-search mb-3" method="GET">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search name or build number..." class="form-control tk-input">
        <select name="status" class="form-select tk-input" style="max-width:180px">
            <option value="">All statuses</option>
            @foreach ($statuses as $s)
                <option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>
            @endforeach
        </select>
        <button class="tk-btn">Filter</button>
        @if (request()->hasAny(['q', 'status'])) <a href="{{ route('builds.index') }}" class="tk-btn tk-btn-ghost">Clear</a> @endif
    </form>

    <div class="table-responsive">
        <table class="table tk-table table-hover align-middle mb-0">
            <thead><tr><th>Build</th><th>Customer</th><th>Status</th><th>Total</th><th>Due</th><th></th></tr></thead>
            <tbody>
            @forelse ($builds as $b)
                <tr>
                    <td>{{ $b->name }}<div class="tk-row-sub">{{ $b->build_number }}</div></td>
                    <td>{{ $b->customer?->name ?? 'Walk-in' }}</td>
                    <td><span class="tk-pill {{ $b->statusPill() }}">{{ ucfirst($b->status) }}</span></td>
                    <td>{{ number_format($b->total_price, 2) }}</td>
                    <td>{{ $b->due_date?->format('d M Y') ?? '-' }}</td>
                    <td class="tk-actions">
                        <a href="{{ route('builds.show', $b) }}" class="btn btn-tk" title="View"><i class="bi bi-eye"></i></a>
                        @can('builds.edit')
                            @if ($b->isEditable())
                                <a href="{{ route('builds.edit', $b) }}" class="btn btn-tk" title="Edit"><i class="bi bi-pencil"></i></a>
                            @endif
                        @endcan
                        @can('builds.delete')
                            <form method="POST" action="{{ route('builds.destroy', $b) }}" class="d-inline"
                                  onsubmit="return confirm('Delete this build?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-tk del" title="Delete"><i class="bi bi-trash"></i></button>
                            </form>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="tk-empty">No builds yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $builds->links() }}</div>
</section>
@endsection
