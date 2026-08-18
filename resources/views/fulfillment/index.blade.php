@extends('layouts.app')

@section('page_title', 'Project Fulfillment')
@section('page_subtitle', 'Monitor project-wise plant procurement, pot & packaging readiness, and courier dispatch progress')

@section('content')
<div style="display: flex; flex-direction: column; gap: 24px;">

    <!-- Metrics Cards Row -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px;">
        <div class="card" style="padding: 20px; border-radius: 12px; border: 1.5px solid var(--color-border); background: var(--color-background-soft);">
            <div style="font-size: 0.8rem; font-weight: 600; color: var(--color-text-muted); text-transform: uppercase; margin-bottom: 6px;">Total Projects</div>
            <div style="font-size: 1.8rem; font-weight: 700; color: var(--color-text);">{{ $totalProjectsCount }}</div>
            <div style="font-size: 0.78rem; color: var(--color-text-muted); margin-top: 4px;">Active projects tracked</div>
        </div>

        <div class="card" style="padding: 20px; border-radius: 12px; border: 1.5px solid var(--color-border); background: var(--color-background-soft);">
            <div style="font-size: 0.8rem; font-weight: 600; color: var(--color-text-muted); text-transform: uppercase; margin-bottom: 6px;">Plant Procurement</div>
            <div style="display: flex; align-items: baseline; gap: 8px;">
                <div style="font-size: 1.8rem; font-weight: 700; color: var(--color-brand-strong);">{{ $totalPurchasedPlants }}</div>
                <div style="font-size: 0.9rem; color: var(--color-text-muted); font-weight: 600;">/ {{ $totalTargetPlants }}</div>
            </div>
            <div style="margin-top: 8px; background: var(--color-border); height: 6px; border-radius: 3px; overflow: hidden;">
                <div style="width: {{ $plantProgressPercent }}%; background: var(--color-brand-strong); height: 100%;"></div>
            </div>
        </div>

        <div class="card" style="padding: 20px; border-radius: 12px; border: 1.5px solid var(--color-border); background: var(--color-background-soft);">
            <div style="font-size: 0.8rem; font-weight: 600; color: var(--color-text-muted); text-transform: uppercase; margin-bottom: 6px;">Courier Dispatch</div>
            <div style="display: flex; align-items: baseline; gap: 8px;">
                <div style="font-size: 1.8rem; font-weight: 700; color: #10b981;">{{ $totalShippedOrders }}</div>
                <div style="font-size: 0.9rem; color: var(--color-text-muted); font-weight: 600;">/ {{ $totalOrdersCount }} orders</div>
            </div>
            <div style="margin-top: 8px; background: var(--color-border); height: 6px; border-radius: 3px; overflow: hidden;">
                <div style="width: {{ $dispatchProgressPercent }}%; background: #10b981; height: 100%;"></div>
            </div>
        </div>
    </div>

    <!-- Filter & Search Toolbar -->
    <div class="card" style="padding: 20px; border-radius: 12px; border: 1.5px solid var(--color-border); background: var(--color-background-soft);">
        <form method="GET" action="{{ route('fulfillment.index') }}" style="display: flex; flex-wrap: wrap; gap: 14px; align-items: center; justify-content: space-between;">
            <div style="display: flex; flex-wrap: wrap; gap: 12px; align-items: center; flex: 1; min-width: 280px;">
                <div style="position: relative; flex: 1; min-width: 200px;">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by Project Name, Code, Client..." style="width: 100%; padding: 9px 12px 9px 36px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.88rem; background: var(--color-background); color: var(--color-text);">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--color-text-muted);"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                </div>

                <select name="status" style="padding: 9px 12px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.88rem; background: var(--color-background); color: var(--color-text);">
                    <option value="">All Fulfillment Statuses</option>
                    <option value="planning" {{ request('status') === 'planning' ? 'selected' : '' }}>Planning</option>
                    <option value="in_procurement" {{ request('status') === 'in_procurement' ? 'selected' : '' }}>In Procurement</option>
                    <option value="ready_for_dispatch" {{ request('status') === 'ready_for_dispatch' ? 'selected' : '' }}>Ready For Dispatch</option>
                    <option value="partially_shipped" {{ request('status') === 'partially_shipped' ? 'selected' : '' }}>Partially Shipped</option>
                    <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
                </select>

                <button type="submit" class="btn btn-primary" style="padding: 9px 16px; font-size: 0.88rem; font-weight: 600;">Filter</button>
                @if(request()->hasAny(['search', 'status']))
                    <a href="{{ route('fulfillment.index') }}" class="btn" style="padding: 9px 14px; font-size: 0.88rem; border: 1.5px solid var(--color-border);">Clear</a>
                @endif
            </div>
        </form>
    </div>

    <!-- Fulfillment Table -->
    <div class="card" style="padding: 0; border-radius: 12px; border: 1.5px solid var(--color-border); overflow: hidden; background: var(--color-background-soft);">
        <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.88rem;">
            <thead>
                <tr style="background: rgba(0,0,0,0.02); border-bottom: 1.5px solid var(--color-border);">
                    <th style="padding: 14px 18px; font-weight: 600; color: var(--color-text-muted);">PROJECT</th>
                    <th style="padding: 14px 18px; font-weight: 600; color: var(--color-text-muted);">CLIENT</th>
                    <th style="padding: 14px 18px; font-weight: 600; color: var(--color-text-muted);">PLANTS PROCURED</th>
                    <th style="padding: 14px 18px; font-weight: 600; color: var(--color-text-muted);">PACKAGING & POTS</th>
                    <th style="padding: 14px 18px; font-weight: 600; color: var(--color-text-muted);">DISPATCH</th>
                    <th style="padding: 14px 18px; font-weight: 600; color: var(--color-text-muted);">STATUS</th>
                    <th style="padding: 14px 18px; font-weight: 600; color: var(--color-text-muted); text-align: right;">ACTION</th>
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
                        $shippedCount = $p->orders->whereIn('shipment_status', ['booked', 'manifested', 'in_transit', 'delivered'])->count();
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
                    <tr style="border-bottom: 1px solid var(--color-border); transition: background 0.15s;">
                        <td style="padding: 16px 18px; vertical-align: top;">
                            <strong style="color: var(--color-text); font-size: 0.95rem;">{{ $p->name }}</strong>
                            <div style="font-size: 0.78rem; color: var(--color-text-muted); margin-top: 2px;">
                                Code: <code>{{ $p->code }}</code> &bull; Mode: {{ ucfirst($p->project_mode ?? 'Direct') }}
                            </div>
                        </td>
                        <td style="padding: 16px 18px; vertical-align: top;">
                            <div style="color: var(--color-text); font-weight: 500;">{{ $p->client_name ?: '—' }}</div>
                            <div style="font-size: 0.78rem; color: var(--color-text-muted);">{{ $p->client_phone ?: 'No Phone' }}</div>
                        </td>
                        <td style="padding: 16px 18px; vertical-align: top; width: 190px;">
                            <div style="display: flex; justify-content: space-between; font-size: 0.8rem; margin-bottom: 4px;">
                                <span style="font-weight: 600; color: var(--color-text);">{{ $f->purchased_plants_count }} / {{ $f->target_plants_count }}</span>
                                <span style="color: var(--color-brand-strong); font-weight: 600;">{{ $plantPct }}%</span>
                            </div>
                            <div style="background: var(--color-border); height: 6px; border-radius: 3px; overflow: hidden;">
                                <div style="width: {{ $plantPct }}%; background: var(--color-brand-strong); height: 100%;"></div>
                            </div>
                            <div style="font-size: 0.72rem; color: var(--color-text-muted); margin-top: 4px;">
                                Rem: {{ $f->remaining_plants }} plants
                            </div>
                        </td>
                        <td style="padding: 16px 18px; vertical-align: top;">
                            <div style="font-size: 0.8rem; display: flex; flex-direction: column; gap: 3px;">
                                <div><strong style="color: var(--color-text-muted);">Pot:</strong> {{ $f->pot_type ?: ($p->pot_type ?: 'Standard') }} ({{ $f->pot_size ?: ($p->pot_size ?: '—') }}, {{ $f->pot_color ?: 'Std' }})</div>
                                <div><strong style="color: var(--color-text-muted);">Pots Procured:</strong> {{ $f->purchased_pots_count }} / {{ $f->target_pots_count }} ({{ $potsPct }}%)</div>
                                <div><strong style="color: var(--color-text-muted);">Boxes Procured:</strong> {{ $f->purchased_boxes_count }} / {{ $f->target_boxes_count }} ({{ $boxesPct }}%)</div>
                            </div>
                        </td>
                        <td style="padding: 16px 18px; vertical-align: top; width: 160px;">
                            <div style="display: flex; justify-content: space-between; font-size: 0.8rem; margin-bottom: 4px;">
                                <span style="font-weight: 600; color: var(--color-text);">{{ $shippedCount }} / {{ $ordersCount }}</span>
                                <span style="color: #10b981; font-weight: 600;">{{ $dispatchPct }}%</span>
                            </div>
                            <div style="background: var(--color-border); height: 6px; border-radius: 3px; overflow: hidden;">
                                <div style="width: {{ $dispatchPct }}%; background: #10b981; height: 100%;"></div>
                            </div>
                            <div style="font-size: 0.72rem; color: var(--color-text-muted); margin-top: 4px;">
                                Courier: {{ $p->delivery_mode ?: 'Standard' }}
                            </div>
                        </td>
                        <td style="padding: 16px 18px; vertical-align: top;">
                            <span class="badge {{ $statusBadgeClass }}" style="font-size: 0.75rem; padding: 4px 8px; border-radius: 6px; border: none;">
                                {{ $statusLabel }}
                            </span>
                        </td>
                        <td style="padding: 16px 18px; vertical-align: top; text-align: right;">
                            <a href="{{ route('fulfillment.show', $p) }}" class="btn btn-primary" style="padding: 6px 12px; font-size: 0.8rem; font-weight: 600;">
                                Monitor & Manage
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="padding: 36px; text-align: center; color: var(--color-text-muted);">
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
