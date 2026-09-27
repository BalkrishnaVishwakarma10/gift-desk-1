@extends('layouts.app')

@section('page_title', 'Project Fulfillment')
@section('page_subtitle', 'Monitor project-wise plant procurement, pot & packaging readiness, and courier dispatch progress')

@section('content')
<div style="display: flex; flex-direction: column; gap: 10px;">

    <!-- Metrics Cards Row -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 10px;">
        <div class="card" style="padding: 10px 14px; border-radius: 8px; border: 1.5px solid var(--color-border); background: var(--color-surface);">
            <div style="font-size: 0.72rem; font-weight: 700; color: var(--color-muted); text-transform: uppercase; letter-spacing: 0.04em; margin-bottom: 2px;">Total Projects</div>
            <div style="font-size: 1.35rem; font-weight: 700; color: var(--color-text); line-height: 1.2;">{{ $totalProjectsCount }}</div>
            <div style="font-size: 0.74rem; color: var(--color-muted); margin-top: 2px;">Active projects tracked</div>
        </div>

        <div class="card" style="padding: 10px 14px; border-radius: 8px; border: 1.5px solid var(--color-border); background: var(--color-surface);">
            <div style="font-size: 0.72rem; font-weight: 700; color: var(--color-muted); text-transform: uppercase; letter-spacing: 0.04em; margin-bottom: 2px;">Plant Procurement</div>
            <div style="display: flex; align-items: baseline; gap: 6px; line-height: 1.2;">
                <div style="font-size: 1.35rem; font-weight: 700; color: var(--color-brand-strong);">{{ $totalPurchasedPlants }}</div>
                <div style="font-size: 0.82rem; color: var(--color-muted); font-weight: 600;">/ {{ $totalTargetPlants }}</div>
            </div>
            <div style="margin-top: 4px; background: var(--color-border); height: 4px; border-radius: 2px; overflow: hidden;">
                <div style="width: {{ $plantProgressPercent }}%; background: var(--color-brand-strong); height: 100%;"></div>
            </div>
        </div>

        <div class="card" style="padding: 10px 14px; border-radius: 8px; border: 1.5px solid var(--color-border); background: var(--color-surface);">
            <div style="font-size: 0.72rem; font-weight: 700; color: var(--color-muted); text-transform: uppercase; letter-spacing: 0.04em; margin-bottom: 2px;">Courier Dispatch</div>
            <div style="display: flex; align-items: baseline; gap: 6px; line-height: 1.2;">
                <div style="font-size: 1.35rem; font-weight: 700; color: #10b981;">{{ $totalShippedOrders }}</div>
                <div style="font-size: 0.82rem; color: var(--color-muted); font-weight: 600;">/ {{ $totalOrdersCount }} orders</div>
            </div>
            <div style="margin-top: 4px; background: var(--color-border); height: 4px; border-radius: 2px; overflow: hidden;">
                <div style="width: {{ $dispatchProgressPercent }}%; background: #10b981; height: 100%;"></div>
            </div>
        </div>
    </div>

    <!-- Filter & Search Toolbar (Single Row) -->
    <div class="card" style="padding: 6px 12px; border-radius: 8px; border: 1.5px solid var(--color-border); background: var(--color-surface);">
        <form method="GET" action="{{ route('fulfillment.index') }}" style="display: flex; gap: 8px; align-items: center; width: 100%; margin: 0;">
            <div style="position: relative; width: 280px; max-width: 100%; flex-shrink: 0;">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by Project Name, Code, Client..." style="width: 100%; height: 30px; padding: 0 10px 0 30px; border: 1px solid var(--color-border); border-radius: 5px; font-size: 0.80rem; background: var(--color-surface); color: var(--color-text); box-sizing: border-box;">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="position: absolute; left: 9px; top: 50%; transform: translateY(-50%); color: var(--color-muted); pointer-events: none;"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            </div>

            <select name="status" style="width: auto; min-width: 170px; height: 30px; padding: 0 20px 0 8px; border: 1px solid var(--color-border); border-radius: 5px; font-size: 0.80rem; background: var(--color-surface); color: var(--color-text); cursor: pointer; flex-shrink: 0; box-sizing: border-box; appearance: none; -webkit-appearance: none; background-image: url('data:image/svg+xml;charset=utf-8,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 24 24\' fill=\'none\' stroke=\'%2364748B\' stroke-width=\'2\' stroke-linecap=\'round\' stroke-linejoin=\'round\'%3E%3Cpolyline points=\'6 9 12 15 18 9\'/%3E%3C/svg%3E'); background-repeat: no-repeat; background-position: right 6px center; background-size: 11px;">
                <option value="">All Fulfillment Statuses</option>
                <option value="planning" {{ request('status') === 'planning' ? 'selected' : '' }}>Planning</option>
                <option value="in_procurement" {{ request('status') === 'in_procurement' ? 'selected' : '' }}>In Procurement</option>
                <option value="ready_for_dispatch" {{ request('status') === 'ready_for_dispatch' ? 'selected' : '' }}>Ready For Dispatch</option>
                <option value="partially_shipped" {{ request('status') === 'partially_shipped' ? 'selected' : '' }}>Partially Shipped</option>
                <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
            </select>

            <button type="submit" class="btn btn-primary" style="height: 30px; padding: 0 12px; font-size: 0.80rem; font-weight: 600; display: inline-flex; align-items: center; justify-content: center; border-radius: 5px; flex-shrink: 0; white-space: nowrap;">
                Filter
            </button>
            @if(request()->hasAny(['search', 'status']))
                <a href="{{ route('fulfillment.index') }}" class="btn" style="height: 30px; padding: 0 10px; font-size: 0.80rem; border: 1px solid var(--color-border); display: inline-flex; align-items: center; justify-content: center; border-radius: 5px; flex-shrink: 0; white-space: nowrap; color: var(--color-text); background: var(--color-surface);">
                    Clear
                </a>
            @endif
        </form>
    </div>

    <!-- Fulfillment Table -->
    <div class="card table-wrap" style="border-radius: 8px; border: 1px solid var(--color-border); background: var(--color-surface);">
        <table>
            <thead>
                <tr>
                    <th>PROJECT</th>
                    <th>CLIENT</th>
                    <th>PLANTS PROCURED</th>
                    <th>PACKAGING & POTS</th>
                    <th>DISPATCH</th>
                    <th>STATUS</th>
                    <th style="text-align: right;">ACTION</th>
                </tr>
            </thead>
            <tbody>
                @forelse($projects as $p)
                    @php
                        $f = $p->fulfillment ?? $p->getOrCreateFulfillment();
                        $plantPct = $f->plants_progress_percent;
                        $potsPct = $f->pots_progress_percent;
                        $boxesPct = $f->boxes_progress_percent;
                        $ordersCount = $p->orders->count();
                        $shippedCount = $p->orders->whereIn('shipment_status', ['booked', 'manifested', 'in_transit', 'delivered', 'ofd', 'OFD', 'ndr', 'NDR'])->count();
                        $dispatchPct = $ordersCount > 0 ? (int) round(($shippedCount / $ordersCount) * 100) : 0;

                        $statusBadgeClass = match($f->fulfillment_status) {
                            'completed' => 'badge-success',
                            'ready_for_dispatch' => 'badge-info',
                            'partially_shipped' => 'badge-info',
                            'in_procurement' => 'badge-warning',
                            default => 'badge-secondary',
                        };
                        $statusLabel = ucwords(str_replace('_', ' ', $f->fulfillment_status));
                    @endphp
                    <tr>
                        <td>
                            <strong style="color: var(--color-text); font-size: 0.84rem;">{{ $p->name }}</strong>
                            <div class="muted" style="font-size: 0.74rem; margin-top: 1px;">
                                Code: <code>{{ $p->code }}</code> &bull; Mode: {{ ucfirst($p->project_mode ?? 'Direct') }}
                            </div>
                        </td>
                        <td>
                            <div style="color: var(--color-text); font-weight: 500; font-size: 0.84rem;">{{ $p->client_name ?: '—' }}</div>
                            <div class="muted" style="font-size: 0.74rem;">{{ $p->client_phone ?: 'No Phone' }}</div>
                        </td>
                        <td style="width: 170px;">
                            <div style="display: flex; justify-content: space-between; font-size: 0.78rem; margin-bottom: 2px;">
                                <span style="font-weight: 600; color: var(--color-text);">{{ $f->purchased_plants_count }} / {{ $f->target_plants_count }}</span>
                                <span style="color: var(--color-brand-strong); font-weight: 600;">{{ $plantPct }}%</span>
                            </div>
                            <div style="background: var(--color-border); height: 4px; border-radius: 2px; overflow: hidden;">
                                <div style="width: {{ $plantPct }}%; background: var(--color-brand-strong); height: 100%;"></div>
                            </div>
                            <div class="muted" style="font-size: 0.72rem; margin-top: 2px;">
                                Rem: {{ $f->remaining_plants }} plants
                            </div>
                        </td>
                        <td>
                            <div style="font-size: 0.78rem; display: flex; flex-direction: column; gap: 1px;">
                                <div><span class="muted">Pot:</span> {{ $f->pot_type ?: ($p->pot_type ?: 'Standard') }} ({{ $f->pot_size ?: ($p->pot_size ?: '—') }})</div>
                                <div><span class="muted">Pots:</span> {{ $f->purchased_pots_count }}/{{ $f->target_pots_count }} ({{ $potsPct }}%) &bull; <span class="muted">Boxes:</span> {{ $f->purchased_boxes_count }}/{{ $f->target_boxes_count }} ({{ $boxesPct }}%)</div>
                            </div>
                        </td>
                        <td style="width: 150px;">
                            <div style="display: flex; justify-content: space-between; font-size: 0.78rem; margin-bottom: 2px;">
                                <span style="font-weight: 600; color: var(--color-text);">{{ $shippedCount }} / {{ $ordersCount }}</span>
                                <span style="color: #10b981; font-weight: 600;">{{ $dispatchPct }}%</span>
                            </div>
                            <div style="background: var(--color-border); height: 4px; border-radius: 2px; overflow: hidden;">
                                <div style="width: {{ $dispatchPct }}%; background: #10b981; height: 100%;"></div>
                            </div>
                            <div class="muted" style="font-size: 0.72rem; margin-top: 2px;">
                                {{ $p->delivery_mode ?: 'Standard' }}
                            </div>
                        </td>
                        <td>
                            <span class="badge {{ $statusBadgeClass }}">
                                {{ $statusLabel }}
                            </span>
                        </td>
                        <td style="text-align: right;">
                            <a href="{{ route('fulfillment.show', $p) }}" class="btn btn-primary" style="padding: 2px 8px; font-size: 0.75rem; font-weight: 600; height: 23px; border-radius: 4px;">
                                Manage
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="padding: 24px; text-align: center; color: var(--color-text-muted);">
                            No projects found matching the specified criteria.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Pagination Links -->
    <div style="display: flex; justify-content: flex-end;">
        {{ $projects->links() }}
    </div>

</div>
@endsection
