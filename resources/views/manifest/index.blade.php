@extends('layouts.app')

@section('page_title', 'Manifest')
@section('page_subtitle', 'Courier handover manifests — scan packed orders and mark them shipped')

@section('page_actions')
    <a class="btn btn-primary" href="{{ route('manifest.create') }}">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
        New Manifest
    </a>
@endsection

@section('content')
    {{-- Filters --}}
    <div class="card card-pad" style="margin-bottom: 18px;">
        <form method="GET" action="{{ route('manifest.index') }}" class="grid grid-4" style="align-items:end;">
            <label>
                <span>Project</span>
                <select name="project_id">
                    <option value="">All projects</option>
                    @foreach ($projects as $project)
                        <option value="{{ $project->id }}" {{ request('project_id') == $project->id ? 'selected' : '' }}>
                            {{ $project->name }}
                        </option>
                    @endforeach
                </select>
            </label>
            <label>
                <span>Status</span>
                <select name="status">
                    <option value="">All statuses</option>
                    <option value="draft"     {{ request('status') === 'draft'     ? 'selected' : '' }}>Draft</option>
                    <option value="finalized" {{ request('status') === 'finalized' ? 'selected' : '' }}>Finalized</option>
                </select>
            </label>
            <div class="toolbar">
                <button class="btn btn-primary" type="submit">Filter</button>
                <a class="btn" href="{{ route('manifest.index') }}">Reset</a>
            </div>
        </form>
    </div>

    <div class="section-head">
        <div>
            <h2>All Manifests</h2>
            <p>{{ $manifests->total() }} manifests found</p>
        </div>
    </div>

    <div class="card table-wrap">
        <table>
            <thead>
            <tr>
                <th>Manifest</th>
                <th>Project</th>
                <th>Orders</th>
                <th>Status</th>
                <th>Created By</th>
                <th>Manifested At</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            @forelse ($manifests as $manifest)
                <tr>
                    <td>
                        <strong>MFT-{{ str_pad($manifest->id, 4, '0', STR_PAD_LEFT) }}</strong>
                        <div class="muted" style="font-size:.82rem;">{{ $manifest->created_at->format('d M Y') }}</div>
                    </td>
                    <td>{{ optional($manifest->project)->name ?? '—' }}</td>
                    <td>
                        <span class="badge badge-info">{{ $manifest->items_count }} orders</span>
                    </td>
                    <td>
                        @if ($manifest->status === 'finalized')
                            <span class="badge badge-success">Finalized</span>
                        @else
                            <span class="badge badge-warning">Draft</span>
                        @endif
                    </td>
                    <td>{{ optional($manifest->creator)->name ?? '—' }}</td>
                    <td class="muted">{{ $manifest->manifested_at ? $manifest->manifested_at->format('d M Y, H:i') : '—' }}</td>
                    <td>
                        <div class="toolbar">
                            <a class="btn" href="{{ route('manifest.show', $manifest) }}">View Report</a>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7"><div class="empty">No manifests yet. Click "New Manifest" to get started.</div></td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top: 16px;">
        {{ $manifests->links() }}
    </div>
@endsection
