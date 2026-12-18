@extends('layouts.app')

@section('page_title', 'Dashboard')
@section('page_subtitle', 'Operational overview for projects, orders, packing, shipping, and logs')

@section('content')
    @php
        $statusColorMap = [
            'Delivered'                 => '#10b981',
            'In Transit'                => '#6366f1',
            'Shipped'                   => '#6366f1',
            'Out For Delivery'          => '#0d9488',
            'Out for Delivery'          => '#0d9488',
            'OFD'                       => '#0d9488',
            'Booked'                    => '#f59e0b',
            'Packed'                    => '#f59e0b',
            'Manifest Pending'          => '#f59e0b',
            'Manifested'                => '#3b82f6',
            'Not Booked'                => '#64748b',
            'Ready for Packing'         => '#64748b',
            'Unbooked'                  => '#64748b',
            'NDR'                       => '#ea580c',
            'NDR (Non-Delivery Report)' => '#ea580c',
            'RTO'                       => '#9333ea',
            'Cancelled'                 => '#ef4444',
        ];

        $shipmentLabels = collect($shipmentStatus)->map(function ($item) {
            $lbl = is_array($item) ? ($item['label'] ?? '') : (string) $item;
            return match (strtolower((string) $lbl)) {
                'pending', 'not_booked', 'not booked' => 'Not Booked',
                'ready_for_packing', 'ready for packing' => 'Ready for Packing',
                'booked'            => 'Booked',
                'packed'            => 'Packed',
                'manifest_pending', 'manifest pending' => 'Manifest Pending',
                'manifested'        => 'Manifested',
                'in_transit', 'in transit' => 'In Transit',
                'shipped'           => 'Shipped',
                'delivered'         => 'Delivered',
                'ofd', 'out_for_delivery', 'out for delivery' => 'Out For Delivery',
                'ndr', 'ndr (non-delivery report)' => 'NDR',
                'rto'               => 'RTO',
                'cancelled'         => 'Cancelled',
                default             => ucwords(str_replace('_', ' ', (string) $lbl)),
            };
        })->values();
        $shipmentValues = collect($shipmentStatus)->pluck('value');
        $shipmentColors = $shipmentLabels->map(fn($label) => $statusColorMap[$label] ?? '#64748b');

        $dailyShipmentLabels = collect($dailyShipments)->pluck('label');
        $dailyShipmentValues = collect($dailyShipments)->pluck('value');
    @endphp


    <style>
        .metric-card-interactive {
            transition: transform 0.18s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.18s cubic-bezier(0.16, 1, 0.3, 1), border-color 0.18s ease;
            border: 1px solid var(--color-border);
            border-radius: 10px;
            background: var(--color-surface, #ffffff);
            padding: 11px 13px;
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 94px;
            box-shadow: 0 5px 3px rgba(15, 23, 42, 0.07), 0 1px 2px rgba(15, 23, 42, 0.04);
        }
        .metric-card-interactive:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 14px -2px rgba(16, 24, 40, 0.10), 0 2px 4px -1px rgba(16, 24, 40, 0.05);
            border-color: rgba(47, 109, 79, 0.35);
        }
        .metric-icon-box {
            width: 24px;
            height: 24px;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.06);
            transition: transform 0.18s ease;
        }
        .metric-card-interactive:hover .metric-icon-box {
            transform: scale(1.06);
        }
        @keyframes pulse-ring {
            0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7); }
            70% { transform: scale(1); box-shadow: 0 0 0 6px rgba(239, 68, 68, 0); }
            100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); }
        }
    </style>

    <section style="display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 10px;">
        <!-- Total Projects -->
        <div class="metric-card-interactive">
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px;">
                <span class="metric-label" style="font-size: 0.74rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.03em; color: var(--color-muted);">Total Projects</span>
                <span class="metric-icon-box" style="background: #eef2ff; color: #4f46e5;" title="Projects">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/></svg>
                </span>
            </div>
            <div class="metric-value" style="font-size: 1.55rem; font-weight: 700; font-family: 'IBM Plex Mono', monospace; line-height: 1.1; margin: 5px 0 3px; color: var(--color-text);">
                {{ $summary['total_projects'] ?? 0 }}
            </div>
            <div class="metric-note" style="font-size: 0.70rem; color: var(--color-muted); display: flex; align-items: center; gap: 5px;">
                <span style="width: 5px; height: 5px; border-radius: 50%; background: #94a3b8; display: inline-block;"></span>
                <span>All active &amp; archived</span>
            </div>
        </div>

        <!-- Total Orders -->
        <div class="metric-card-interactive">
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px;">
                <span class="metric-label" style="font-size: 0.74rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.03em; color: var(--color-muted);">Total Orders</span>
                <span class="metric-icon-box" style="background: #dcfce7; color: #15803d;" title="Orders">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>
                </span>
            </div>
            <div class="metric-value" style="font-size: 1.55rem; font-weight: 700; font-family: 'IBM Plex Mono', monospace; line-height: 1.1; margin: 5px 0 3px; color: var(--color-text);">
                {{ $summary['total_orders'] ?? 0 }}
            </div>
            <div class="metric-note" style="font-size: 0.70rem; color: var(--color-muted); display: flex; align-items: center; gap: 5px;">
                <span style="width: 5px; height: 5px; border-radius: 50%; background: #16a34a; display: inline-block;"></span>
                <span>All imported &amp; created</span>
            </div>
        </div>

        <!-- Pending Orders -->
        <div class="metric-card-interactive">
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px;">
                <span class="metric-label" style="font-size: 0.74rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.03em; color: var(--color-muted);">Pending Orders</span>
                <span class="metric-icon-box" style="background: #fef3c7; color: #b45309;" title="Pending">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                </span>
            </div>
            <div class="metric-value" style="font-size: 1.55rem; font-weight: 700; font-family: 'IBM Plex Mono', monospace; line-height: 1.1; margin: 5px 0 3px; color: var(--color-text);">
                {{ $summary['pending_orders'] ?? 0 }}
            </div>
            <div class="metric-note" style="font-size: 0.70rem; color: var(--color-muted); display: flex; align-items: center; justify-content: space-between; gap: 5px; flex-wrap: wrap;">
                <span style="display: inline-flex; align-items: center; gap: 4px;">
                    <span style="width: 5px; height: 5px; border-radius: 50%; background: #f59e0b; display: inline-block;"></span>
                    <span>{{ $summary['unbooked_count'] ?? 0 }} unbooked</span>
                </span>
                @if(($summary['manifest_queue_count'] ?? 0) > 0)
                    <a href="{{ route('manifest.create') }}" style="color: var(--color-brand); font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 2px;" title="Booked orders ready to generate courier manifest">
                        <span>{{ $summary['manifest_queue_count'] }} in manifest queue &rarr;</span>
                    </a>
                @endif
            </div>
        </div>

        <!-- Shipped Orders -->
        <div class="metric-card-interactive">
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px;">
                <span class="metric-label" style="font-size: 0.74rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.03em; color: var(--color-muted);">Shipped Orders</span>
                <span class="metric-icon-box" style="background: #dbeafe; color: #1d4ed8;" title="Shipped">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13" rx="1"/><path d="M16 8h4l3 3v5h-7V8Z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                </span>
            </div>
            <div class="metric-value" style="font-size: 1.55rem; font-weight: 700; font-family: 'IBM Plex Mono', monospace; line-height: 1.1; margin: 5px 0 3px; color: var(--color-text);">
                {{ $summary['shipped_orders'] ?? 0 }}
            </div>
            <div class="metric-note" style="font-size: 0.70rem; color: var(--color-muted); display: flex; align-items: center; gap: 5px;">
                <span style="width: 5px; height: 5px; border-radius: 50%; background: #2563eb; display: inline-block;"></span>
                <span>In transit or delivered</span>
            </div>
        </div>

        <!-- Daily Shipments -->
        <div class="metric-card-interactive">
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px;">
                <span class="metric-label" style="font-size: 0.74rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.03em; color: var(--color-muted);">Daily Shipments</span>
                <span class="metric-icon-box" style="background: #f3e8ff; color: #7e22ce;" title="Daily Velocity">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg>
                </span>
            </div>
            <div class="metric-value" style="font-size: 1.55rem; font-weight: 700; font-family: 'IBM Plex Mono', monospace; line-height: 1.1; margin: 5px 0 3px; color: var(--color-text);">
                {{ collect($dailyShipments)->sum('value') }}
            </div>
            <div class="metric-note" style="font-size: 0.70rem; color: var(--color-muted); display: flex; align-items: center; gap: 5px;">
                <span style="width: 5px; height: 5px; border-radius: 50%; background: #9333ea; display: inline-block;"></span>
                <span>Dispatched today: <strong style="font-weight: 600; color: var(--color-text);">{{ $summary['dispatched_today'] ?? 0 }}</strong></span>
            </div>
        </div>
    </section>

    <section class="grid grid-2" style="margin-top: 10px;">
        <div class="card card-pad" style="display: flex; flex-direction: column; box-shadow: 0 1px 3px rgba(15, 23, 42, 0.06), 0 1px 2px rgba(15, 23, 42, 0.04);">
            @php
                $allOrders = array_values(array_filter($birthdayAlerts['all_orders'] ?? [], function($o) {
                    $st = strtolower($o['shipment_status'] ?? '');
                    return in_array($st, ['not_booked', 'ready_for_packing', 'pending', '', null], true);
                }));
                $overdueCount = $birthdayAlerts['overdue_count'] ?? 0;
                $dueTodayCount = $birthdayAlerts['due_today_count'] ?? 0;
                $upcomingCount = $birthdayAlerts['upcoming_count'] ?? 0;
                $isUrgent = ($overdueCount > 0 || $dueTodayCount > 0);
            @endphp

            <div class="section-head" style="margin-bottom: 8px; display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 8px;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div style="
                        width: 30px;
                        height: 30px;
                        border-radius: 7px;
                        background: {{ $isUrgent ? '#fee2e2' : 'var(--color-surface-alt, #f1f5f9)' }};
                        border: 1px solid {{ $isUrgent ? '#fecaca' : 'var(--color-border)' }};
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        font-size: 1.05rem;
                        flex-shrink: 0;
                        position: relative;
                        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
                    ">
                        🎯
                        @if($isUrgent)
                            <span style="
                                position: absolute;
                                top: -2px;
                                right: -2px;
                                width: 7px;
                                height: 7px;
                                background: var(--color-danger, #ef4444);
                                border-radius: 50%;
                                border: 1.5px solid #fff;
                                animation: pulse-ring 1.5s infinite;
                            "></span>
                        @endif
                    </div>
                    <div>
                        <h2 style="margin: 0; font-size: 0.98rem; font-weight: 700; line-height: 1.2;">
                            Target Delivery & Event Dispatch Alerts
                        </h2>
                        <p style="margin: 2px 0 0; font-size: 0.76rem; color: var(--color-muted);">Upcoming birthdays, anniversaries &amp; scheduled dispatches.</p>
                    </div>
                </div>
                <div style="display: flex; align-items: center; gap: 6px;">
                    <a href="{{ route('orders.index', ['target_date_filter' => 'due_soon']) }}" class="btn" style="height: 28px; padding: 0 10px; font-size: 0.76rem; font-weight: 600; display: inline-flex; align-items: center; gap: 4px; border-radius: 6px; text-decoration: none;" title="View all target delivery orders in Orders table">
                        <span>View in Orders</span>
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                    </a>
                </div>
            </div>

            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 6px; margin-bottom: 10px; min-height: 28px;">
                <div style="display: flex; flex-wrap: wrap; gap: 6px; align-items: center;">
                    <div style="display: inline-flex; align-items: center; gap: 5px; padding: 2px 8px; border-radius: 6px; background: {{ $overdueCount > 0 ? 'var(--color-danger-soft, #fef2f2)' : 'var(--color-surface, #ffffff)' }}; border: 1px solid {{ $overdueCount > 0 ? 'rgba(179,38,30,0.25)' : 'var(--color-border)' }}; font-size: 0.74rem; font-weight: 600; color: {{ $overdueCount > 0 ? 'var(--color-danger)' : 'var(--color-muted)' }}; box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);">
                        <span style="width: 7px; height: 7px; border-radius: 50%; background: var(--color-danger); flex-shrink: 0;"></span>
                        <span>Overdue:</span>
                        <strong style="font-family: 'IBM Plex Mono', monospace;">{{ $overdueCount }}</strong>
                    </div>

                    <div style="display: inline-flex; align-items: center; gap: 5px; padding: 2px 8px; border-radius: 6px; background: {{ $dueTodayCount > 0 ? 'var(--color-warning-soft, #fffbeb)' : 'var(--color-surface, #ffffff)' }}; border: 1px solid {{ $dueTodayCount > 0 ? 'rgba(138,91,0,0.25)' : 'var(--color-border)' }}; font-size: 0.74rem; font-weight: 600; color: {{ $dueTodayCount > 0 ? 'var(--color-warning)' : 'var(--color-muted)' }}; box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);">
                        <span style="width: 7px; height: 7px; border-radius: 50%; background: #f59e0b; flex-shrink: 0;"></span>
                        <span>Due Today:</span>
                        <strong style="font-family: 'IBM Plex Mono', monospace;">{{ $dueTodayCount }}</strong>
                    </div>

                    <div style="display: inline-flex; align-items: center; gap: 5px; padding: 2px 8px; border-radius: 6px; background: var(--color-surface, #ffffff); border: 1px solid var(--color-border); font-size: 0.74rem; font-weight: 600; color: var(--color-text); box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);">
                        <span style="width: 7px; height: 7px; border-radius: 50%; background: #10b981; flex-shrink: 0;"></span>
                        <span>Upcoming:</span>
                        <strong style="font-family: 'IBM Plex Mono', monospace; color: #10b981;">{{ $upcomingCount }}</strong>
                    </div>
                </div>

                @if(!empty($allOrders))
                    <div>
                        <button type="submit" form="dob-bulk-shipment-form" id="btn-dob-create-shipment" class="btn btn-primary" style="
                            height: 26px;
                            font-size: 0.74rem;
                            font-weight: 700;
                            padding: 0 10px;
                            border-radius: 6px;
                            display: inline-flex;
                            align-items: center;
                            gap: 5px;
                        " disabled>
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="3" width="15" height="13" rx="1"/><path d="M16 8h4l3 3v5h-7V8Z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                            <span>Create Shipment (<span id="dob-selected-count">0</span>)</span>
                        </button>
                    </div>
                @endif
            </div>

            @if(!empty($allOrders))
                <form id="dob-bulk-shipment-form" method="GET" action="{{ route('orders.bulk-shipment') }}" style="flex: 1; display: flex; flex-direction: column; min-width: 0;">
                    <input type="hidden" name="from" value="dashboard">
                    <div style="height: 255px; overflow-y: auto; overflow-x: hidden; border: 1px solid var(--color-border); border-radius: 8px; background: var(--color-surface); width: 100%;">
                        <table style="width: 100% !important; min-width: 0 !important; max-width: 100%; border-collapse: collapse; font-size: 0.80rem; table-layout: fixed;">
                            <colgroup>
                                <col style="width: 32px;">
                                <col style="width: 17%;">
                                <col style="width: 26%;">
                                <col style="width: 24%;">
                                <col style="width: 16%;">
                                <col style="width: 17%;">
                            </colgroup>
                            <thead style="background: var(--color-surface-alt, #f8fafc); position: sticky; top: 0; z-index: 10; border-bottom: 1px solid var(--color-border);">
                                <tr>
                                    <th style="padding: 6px 4px; text-align: center; width: 32px;">
                                        <input type="checkbox" id="dob-select-all" onchange="toggleSelectAllDob(this)" title="Select all unbooked orders" style="accent-color: var(--color-brand); cursor: pointer; vertical-align: middle;">
                                    </th>
                                    <th style="padding: 6px 8px; text-align: left; font-size: 0.70rem; text-transform: uppercase; color: var(--color-muted); font-weight: 700;">Order</th>
                                    <th style="padding: 6px 8px; text-align: left; font-size: 0.70rem; text-transform: uppercase; color: var(--color-muted); font-weight: 700;">Customer</th>
                                    <th style="padding: 6px 8px; text-align: left; font-size: 0.70rem; text-transform: uppercase; color: var(--color-muted); font-weight: 700;">Occasion</th>
                                    <th style="padding: 6px 8px; text-align: center; font-size: 0.70rem; text-transform: uppercase; color: var(--color-muted); font-weight: 700;">Status</th>
                                    <th style="padding: 6px 8px; text-align: right; font-size: 0.70rem; text-transform: uppercase; color: var(--color-muted); font-weight: 700;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($allOrders as $bOrder)
                                    @php
                                        $targetDateVal = $bOrder['target_date'] ?? $bOrder['dob'] ?? null;
                                        $targetCarbon = !empty($targetDateVal) ? \Carbon\Carbon::parse($targetDateVal) : null;
                                        $daysRemaining = $targetCarbon ? (int) now()->startOfDay()->diffInDays($targetCarbon->copy()->startOfDay(), false) : null;
                                        $isOverdue = $daysRemaining !== null && $daysRemaining <= 0;
                                        $isDueToday = $daysRemaining !== null && $daysRemaining === 6;
                                        $isDueSoon = $daysRemaining !== null && $daysRemaining > 0 && $daysRemaining <= 6;
                                        $occCtx = $bOrder['occasion_context'] ?? [
                                            'icon' => '🎯',
                                            'label' => 'Target Delivery',
                                            'color' => 'var(--color-brand)',
                                        ];
                                    @endphp
                                    <tr style="border-bottom: 1px solid var(--color-border);">
                                        <td style="padding: 5px 4px; text-align: center; vertical-align: middle;">
                                            <input type="checkbox" class="dob-order-cb" name="ids[]" value="{{ $bOrder['id'] }}" onchange="updateDobSelection()" style="accent-color: var(--color-brand); cursor: pointer; vertical-align: middle;">
                                        </td>
                                        <td style="padding: 5px 8px; vertical-align: middle; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                            <a href="{{ route('orders.show', [$bOrder['id'], 'from' => 'dashboard']) }}" style="font-weight: 700; font-family: 'IBM Plex Mono', monospace; color: var(--color-brand); text-decoration: none; font-size: 0.78rem;" title="#{{ $bOrder['order_number'] }}">
                                                #{{ $bOrder['order_number'] }}
                                            </a>
                                        </td>
                                        <td style="padding: 5px 8px; vertical-align: middle; min-width: 0;">
                                            <div style="font-weight: 600; color: var(--color-text); font-size: 0.80rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="{{ $bOrder['customer_name'] }}">
                                                {{ $bOrder['customer_name'] }}
                                            </div>
                                            <div style="font-size: 0.70rem; color: var(--color-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="{{ $bOrder['city'] ?: '—' }}">
                                                {{ $bOrder['city'] ?: '—' }}
                                            </div>
                                        </td>
                                        <td style="padding: 5px 8px; vertical-align: middle; min-width: 0;">
                                            <div style="display: flex; align-items: center; gap: 3px; font-weight: 600; color: var(--color-text); font-size: 0.76rem; white-space: nowrap;">
                                                <span>{{ $occCtx['icon'] ?? '🎯' }}</span>
                                                <span>{{ $targetCarbon ? $targetCarbon->format('d M') : '—' }}</span>
                                            </div>
                                            @if(!empty($occCtx['label']) && $occCtx['label'] !== 'Target Delivery')
                                                <div style="font-size: 0.68rem; color: {{ $occCtx['color'] ?? 'var(--color-muted)' }}; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="{{ $occCtx['label'] }}">
                                                    {{ $occCtx['label'] }}
                                                </div>
                                            @endif
                                        </td>
                                        <td style="padding: 5px 8px; vertical-align: middle; text-align: center; white-space: nowrap;">
                                            @if($isOverdue)
                                                <span class="badge badge-danger" style="font-size: 0.68rem; padding: 1px 5px; white-space: nowrap;">Overdue</span>
                                            @elseif($isDueToday)
                                                <span class="badge badge-warning" style="font-size: 0.68rem; padding: 1px 5px; white-space: nowrap;">Due Today</span>
                                            @elseif($isDueSoon)
                                                <span class="badge badge-warning" style="font-size: 0.68rem; padding: 1px 5px; white-space: nowrap;">⚡ {{ $daysRemaining }}d</span>
                                            @else
                                                <span class="badge badge-success" style="font-size: 0.68rem; padding: 1px 5px; white-space: nowrap;">🗓️ {{ $daysRemaining }}d</span>
                                            @endif
                                        </td>
                                        <td style="padding: 5px 8px; text-align: right; vertical-align: middle; white-space: nowrap;">
                                            <a href="{{ route('orders.shipment.form', ['order' => $bOrder['id'], 'from' => 'dashboard']) }}" class="btn btn-primary" style="padding: 2px 8px; font-size: 0.70rem; height: 22px; display: inline-flex; align-items: center; justify-content: center; border-radius: 4px; text-decoration: none; white-space: nowrap;">
                                                Ship Now
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </form>
            @else
                <div style="height: 255px; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; border: 1px dashed var(--color-border); border-radius: 8px; background: var(--color-surface-alt, #f8fafc); padding: 20px;">
                    <div style="width: 38px; height: 38px; border-radius: 50%; background: #dcfce7; color: #15803d; display: flex; align-items: center; justify-content: center; font-size: 1.15rem; margin-bottom: 8px;">
                        ✓
                    </div>
                    <div style="font-weight: 700; font-size: 0.88rem; color: var(--color-text); margin-bottom: 2px;">
                        All Occasion Orders on Schedule
                    </div>
                    <p style="font-size: 0.76rem; color: var(--color-muted); margin: 0; max-width: 280px; line-height: 1.4;">
                        No orders are currently due or overdue for dispatch. Orders entering the 6-day dispatch window will appear here automatically.
                    </p>
                </div>
            @endif
        </div>
        {{-- ── Right Side: Return & Incident Action Required Table (RTO, Lost) ── --}}
        <div class="card card-pad" style="display: flex; flex-direction: column; box-shadow: 0 1px 3px rgba(15, 23, 42, 0.06), 0 1px 2px rgba(15, 23, 42, 0.04);">
            @php
                $incidentOrders = $actionRequiredAlerts['all_orders'] ?? [];
                $rtoCount = $actionRequiredAlerts['rto_count'] ?? 0;
                $ndrCount = $actionRequiredAlerts['ndr_count'] ?? 0;
                $lostCount = $actionRequiredAlerts['lost_count'] ?? 0;
                $isActionUrgent = ($rtoCount > 0 || $ndrCount > 0 || $lostCount > 0);
            @endphp

            <div class="section-head" style="margin-bottom: 8px; display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 8px;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div style="
                        width: 30px;
                        height: 30px;
                        border-radius: 7px;
                        background: {{ $isActionUrgent ? '#fee2e2' : 'var(--color-surface-alt, #f1f5f9)' }};
                        border: 1px solid {{ $isActionUrgent ? '#fecaca' : 'var(--color-border)' }};
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        font-size: 1.05rem;
                        flex-shrink: 0;
                        position: relative;
                        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
                    ">
                        ↩️
                        @if($isActionUrgent)
                            <span style="
                                position: absolute;
                                top: -2px;
                                right: -2px;
                                width: 7px;
                                height: 7px;
                                background: #ef4444;
                                border-radius: 50%;
                                border: 1.5px solid #fff;
                                animation: pulse-ring 1.5s infinite;
                            "></span>
                        @endif
                    </div>
                    <div>
                        <h2 style="margin: 0; font-size: 0.98rem; font-weight: 700; line-height: 1.2;">
                            Return & Incident Action Required
                        </h2>
                        <p style="margin: 2px 0 0; font-size: 0.76rem; color: var(--color-muted);">RTO, NDR &amp; lost shipments awaiting action.</p>
                    </div>
                </div>
                <div style="display: flex; align-items: center; gap: 6px;">
                    <a href="{{ route('orders.index', ['shipment_status' => 'rto']) }}" class="btn" style="height: 28px; padding: 0 10px; font-size: 0.76rem; font-weight: 600; display: inline-flex; align-items: center; gap: 4px; border-radius: 6px; text-decoration: none;" title="View all RTO &amp; exception orders in Orders table">
                        <span>View in Orders</span>
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                    </a>
                </div>
            </div>

            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 6px; margin-bottom: 10px; min-height: 28px;">
                <div style="display: flex; flex-wrap: wrap; gap: 6px; align-items: center;">
                    <div style="display: inline-flex; align-items: center; gap: 5px; padding: 2px 8px; border-radius: 6px; background: {{ $rtoCount > 0 ? '#faf5ff' : 'var(--color-surface, #ffffff)' }}; border: 1px solid {{ $rtoCount > 0 ? '#e9d5ff' : 'var(--color-border)' }}; font-size: 0.74rem; font-weight: 600; color: {{ $rtoCount > 0 ? '#7e22ce' : 'var(--color-muted)' }}; box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);">
                        <span style="width: 7px; height: 7px; border-radius: 50%; background: #9333ea; flex-shrink: 0;"></span>
                        <span>RTO:</span>
                        <strong style="font-family: 'IBM Plex Mono', monospace;">{{ $rtoCount }}</strong>
                    </div>

                    <div style="display: inline-flex; align-items: center; gap: 5px; padding: 2px 8px; border-radius: 6px; background: {{ $ndrCount > 0 ? '#fff7ed' : 'var(--color-surface, #ffffff)' }}; border: 1px solid {{ $ndrCount > 0 ? '#fed7aa' : 'var(--color-border)' }}; font-size: 0.74rem; font-weight: 600; color: {{ $ndrCount > 0 ? '#c2410c' : 'var(--color-muted)' }}; box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);">
                        <span style="width: 7px; height: 7px; border-radius: 50%; background: #ea580c; flex-shrink: 0;"></span>
                        <span>NDR:</span>
                        <strong style="font-family: 'IBM Plex Mono', monospace;">{{ $ndrCount }}</strong>
                    </div>

                    <div style="display: inline-flex; align-items: center; gap: 5px; padding: 2px 8px; border-radius: 6px; background: {{ $lostCount > 0 ? 'var(--color-danger-soft, #fef2f2)' : 'var(--color-surface, #ffffff)' }}; border: 1px solid {{ $lostCount > 0 ? 'rgba(179,38,30,0.25)' : 'var(--color-border)' }}; font-size: 0.74rem; font-weight: 600; color: {{ $lostCount > 0 ? 'var(--color-danger)' : 'var(--color-muted)' }}; box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);">
                        <span style="width: 7px; height: 7px; border-radius: 50%; background: var(--color-danger); flex-shrink: 0;"></span>
                        <span>Lost:</span>
                        <strong style="font-family: 'IBM Plex Mono', monospace;">{{ $lostCount }}</strong>
                    </div>
                </div>

                @if(!empty($incidentOrders))
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <span style="font-size: 0.72rem; color: var(--color-muted); font-weight: 600;">
                            {{ count($incidentOrders) }} order{{ count($incidentOrders) === 1 ? '' : 's' }} pending
                        </span>
                        <button type="submit" form="incident-bulk-shipment-form" id="btn-incident-create-shipment" class="btn btn-primary" style="
                            height: 26px;
                            font-size: 0.74rem;
                            font-weight: 700;
                            padding: 0 10px;
                            border-radius: 6px;
                            display: inline-flex;
                            align-items: center;
                            gap: 5px;
                        " disabled>
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="3" width="15" height="13" rx="1"/><path d="M16 8h4l3 3v5h-7V8Z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                            <span>Create Shipment (<span id="incident-selected-count">0</span>)</span>
                        </button>
                    </div>
                @endif
            </div>

            @if(!empty($incidentOrders))
                <form id="incident-bulk-shipment-form" method="GET" action="{{ route('orders.bulk-shipment') }}" style="flex: 1; display: flex; flex-direction: column; min-width: 0;">
                    <input type="hidden" name="from" value="dashboard">
                    <div style="height: 255px; overflow-y: auto; overflow-x: hidden; border: 1px solid var(--color-border); border-radius: 8px; background: var(--color-surface); width: 100%;">
                        <table style="width: 100% !important; min-width: 0 !important; max-width: 100%; border-collapse: collapse; font-size: 0.80rem; table-layout: fixed;">
                            <colgroup>
                                <col style="width: 32px;">
                                <col style="width: 16%;">
                                <col style="width: 25%;">
                                <col style="width: 14%;">
                                <col style="width: 19%;">
                                <col style="width: 22%;">
                            </colgroup>
                            <thead style="background: var(--color-surface-alt, #f8fafc); position: sticky; top: 0; z-index: 10; border-bottom: 1px solid var(--color-border);">
                                <tr>
                                    <th style="padding: 6px 4px; text-align: center; width: 32px;">
                                        <input type="checkbox" id="incident-select-all" onchange="toggleSelectAllIncident(this)" title="Select all actionable orders" style="accent-color: var(--color-brand); cursor: pointer; vertical-align: middle;">
                                    </th>
                                    <th style="padding: 6px 8px; text-align: left; font-size: 0.70rem; text-transform: uppercase; color: var(--color-muted); font-weight: 700; letter-spacing: 0.02em;">Order</th>
                                    <th style="padding: 6px 8px; text-align: left; font-size: 0.70rem; text-transform: uppercase; color: var(--color-muted); font-weight: 700; letter-spacing: 0.02em;">Customer</th>
                                    <th style="padding: 6px 8px; text-align: center; font-size: 0.70rem; text-transform: uppercase; color: var(--color-muted); font-weight: 700; letter-spacing: 0.02em;">Status</th>
                                    <th style="padding: 6px 8px; text-align: left; font-size: 0.70rem; text-transform: uppercase; color: var(--color-muted); font-weight: 700; letter-spacing: 0.02em;">Details</th>
                                    <th style="padding: 6px 8px; text-align: right; font-size: 0.70rem; text-transform: uppercase; color: var(--color-muted); font-weight: 700; letter-spacing: 0.03em;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($incidentOrders as $item)
                                    @php
                                        $canReship = ($item['type'] === 'lost') || ($item['type'] === 'rto' && !empty($item['is_rto_delivered']));
                                    @endphp
                                    <tr style="border-bottom: 1px solid var(--color-border);">
                                        <td style="padding: 5px 4px; text-align: center; vertical-align: middle;">
                                            <input type="checkbox"
                                                   class="incident-order-cb"
                                                   name="ids[]"
                                                   value="{{ $item['id'] }}"
                                                   onchange="updateIncidentSelection()"
                                                   {{ $canReship ? '' : 'disabled title="' . ($item['type'] === 'ndr' ? 'NDR shipment is still active with courier.' : 'RTO in transit. Reship will be enabled after delivered to warehouse.') . '"' }}
                                                   style="accent-color: var(--color-brand); cursor: {{ $canReship ? 'pointer' : 'not-allowed' }}; vertical-align: middle;">
                                        </td>
                                        <td style="padding: 6px 8px; vertical-align: middle; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                            <a href="{{ route('orders.show', [$item['id'], 'from' => 'dashboard']) }}" style="font-weight: 700; font-family: 'IBM Plex Mono', monospace; color: var(--color-brand); text-decoration: none; font-size: 0.78rem;" title="#{{ $item['order_number'] }}">
                                                #{{ $item['order_number'] }}
                                            </a>
                                        </td>
                                        <td style="padding: 6px 8px; vertical-align: middle; min-width: 0; overflow: hidden;">
                                            <div style="font-weight: 600; color: var(--color-text); font-size: 0.80rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; line-height: 1.25;" title="{{ $item['customer_name'] }}">
                                                {{ $item['customer_name'] }}
                                            </div>
                                            <div style="font-size: 0.70rem; color: var(--color-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-top: 2px;" title="{{ $item['city'] ?: '—' }}">
                                                {{ $item['city'] ?: '—' }}
                                            </div>
                                        </td>
                                        <td style="padding: 6px 8px; vertical-align: middle; text-align: center; white-space: nowrap;">
                                            <span style="display: inline-block; padding: 2px 8px; border-radius: 9999px; font-size: 0.68rem; font-weight: 700; color: {{ $item['badge_color'] }}; background: {{ $item['badge_bg'] }}; border: 1px solid {{ $item['badge_color'] }}33; line-height: 1.3;">
                                                {{ $item['badge_label'] }}
                                            </span>
                                        </td>
                                        <td style="padding: 6px 8px; vertical-align: middle; min-width: 0; overflow: hidden;">
                                            <div style="font-size: 0.73rem; color: var(--color-text); font-weight: 500; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; line-height: 1.25;" title="{{ $item['reason'] }}">
                                                {{ $item['reason'] }}
                                            </div>
                                            <div style="font-size: 0.68rem; color: var(--color-muted); white-space: nowrap; margin-top: 2px;">
                                                {{ $item['date_formatted'] }}
                                            </div>
                                        </td>
                                        <td style="padding: 6px 8px; text-align: right; vertical-align: middle; white-space: nowrap;">
                                            <div style="display: inline-flex; align-items: center; justify-content: flex-end; gap: 6px;">
                                                @if($item['type'] === 'rto')
                                                    @if(!empty($item['is_rto_delivered']))
                                                        <a href="{{ route('orders.shipment.form', ['order' => $item['id'], 'from' => 'dashboard']) }}"
                                                           class="btn btn-primary"
                                                           style="width: 58px; height: 24px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: 5px; text-decoration: none; white-space: nowrap; font-size: 0.72rem; font-weight: 600; box-sizing: border-box;"
                                                           title="Reship RTO order #{{ $item['order_number'] }}">
                                                            Reship
                                                        </a>
                                                        <button type="button"
                                                                onclick='openDashRtoCloseModal(@json($item))'
                                                                class="btn"
                                                                style="width: 58px; height: 24px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: 5px; color: #dc2626; border: 1px solid rgba(220,38,38,0.35); background: #ffffff; cursor: pointer; white-space: nowrap; font-size: 0.72rem; font-weight: 600; box-sizing: border-box;"
                                                                title="Discard / Close RTO order #{{ $item['order_number'] }}">
                                                            Discard
                                                        </button>
                                                    @else
                                                        <button type="button"
                                                                onclick="markDashRtoDelivered({{ $item['id'] }}, @js($item['order_number']))"
                                                                class="btn btn-mark-rto-delivered"
                                                                style="height: 24px; padding: 0 9px; display: inline-flex; align-items: center; justify-content: center; gap: 4px; border-radius: 5px; color: #047857; border: 1px solid rgba(5,150,105,0.35); background: #ecfdf5; cursor: pointer; white-space: nowrap; font-size: 0.71rem; font-weight: 700; box-sizing: border-box;"
                                                                title="Manually mark RTO in-transit order #{{ $item['order_number'] }} as RTO Delivered">
                                                            Mark Delivered
                                                        </button>
                                                    @endif
                                                @elseif($item['type'] === 'ndr')
                                                    <a href="{{ route('orders.show', [$item['id'], 'from' => 'dashboard']) }}"
                                                       class="btn"
                                                       style="width: 56px; height: 24px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: 5px; text-decoration: none; white-space: nowrap; font-size: 0.72rem; font-weight: 600; box-sizing: border-box; color: var(--color-text); border: 1px solid var(--color-border); background: var(--color-surface);"
                                                       title="Open NDR order #{{ $item['order_number'] }}">
                                                        View
                                                    </a>
                                                    <button type="button"
                                                            onclick="syncDashNdrOrder({{ $item['id'] }}, this)"
                                                            class="btn"
                                                            style="width: 58px; height: 24px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: 5px; color: #c2410c; border: 1px solid rgba(234,88,12,0.35); background: #fff7ed; cursor: pointer; white-space: nowrap; font-size: 0.72rem; font-weight: 600; box-sizing: border-box;"
                                                            title="Refresh tracking status for #{{ $item['order_number'] }}">
                                                        Refresh
                                                    </button>
                                                @else
                                                    <a href="{{ route('orders.shipment.form', ['order' => $item['id'], 'from' => 'dashboard']) }}"
                                                       class="btn btn-primary"
                                                       style="width: 58px; height: 24px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: 5px; text-decoration: none; white-space: nowrap; font-size: 0.72rem; font-weight: 600; box-sizing: border-box;"
                                                       title="Reship {{ $item['type'] }} order #{{ $item['order_number'] }}">
                                                        Reship
                                                    </a>
                                                    <button type="button"
                                                            onclick='openDashRtoCloseModal(@json($item))'
                                                            class="btn"
                                                            style="width: 58px; height: 24px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: 5px; color: #dc2626; border: 1px solid rgba(220,38,38,0.35); background: #ffffff; cursor: pointer; white-space: nowrap; font-size: 0.72rem; font-weight: 600; box-sizing: border-box;"
                                                            title="Discard / Close {{ $item['type'] }} order #{{ $item['order_number'] }}">
                                                        Discard
                                                    </button>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </form>
            @else
                <div style="height: 255px; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; border: 1px dashed var(--color-border); border-radius: 8px; background: var(--color-surface-alt, #f8fafc); padding: 20px;">
                    <div style="width: 38px; height: 38px; border-radius: 50%; background: #dcfce7; color: #15803d; display: flex; align-items: center; justify-content: center; font-size: 1.15rem; margin-bottom: 8px;">
                        ✓
                    </div>
                    <div style="font-weight: 700; font-size: 0.88rem; color: var(--color-text); margin-bottom: 2px;">
                        All Returns &amp; Incidents Clear
                    </div>
                    <p style="font-size: 0.76rem; color: var(--color-muted); margin: 0; max-width: 280px; line-height: 1.4;">
                        No pending RTO, NDR, or lost orders require action. New exceptions will appear here automatically.
                    </p>
                </div>
            @endif
        </div>
    </section>

    {{-- ── Shipping Status & Daily Velocity Section (Daily Orders removed per request) ── --}}
    <section class="grid grid-2" style="margin-top: 18px;">
        <div class="card card-pad">
            <div class="section-head" style="margin-bottom: 8px; display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 8px;">
                <div>
                    <h2>Shipping Status</h2>
                    <p>Current work in progress across the Shipping flow.</p>
                </div>
                @if(!empty($summary['ndr_count']) && $summary['ndr_count'] > 0)
                    <a href="{{ route('orders.index', ['shipment_status' => 'ndr']) }}"
                       class="ndr-urgent-badge"
                       style="
                           display: inline-flex;
                           align-items: center;
                           gap: 6px;
                           padding: 5px 12px;
                           border-radius: 9999px;
                           background: #fef2f2;
                           border: 1px solid #fecaca;
                           color: #b91c1c;
                           font-size: 0.76rem;
                           font-weight: 700;
                           text-decoration: none;
                           box-shadow: 0 1px 3px rgba(239, 68, 68, 0.15);
                           transition: all 0.2s ease;
                       "
                       title="View {{ $summary['ndr_count'] }} orders with delivery exceptions requiring immediate action">
                        <span style="display: inline-block; width: 7px; height: 7px; border-radius: 50%; background: #ef4444; animation: alertPulse 1.8s infinite;"></span>
                        <span>⚠️ {{ $summary['ndr_count'] }} NDR Issue{{ $summary['ndr_count'] > 1 ? 's' : '' }}</span>
                        <span style="font-size: 0.7rem; font-weight: 600; opacity: 0.85;">Resolve &rarr;</span>
                    </a>
                @elseif(!empty($summary['stuck_count']) && $summary['stuck_count'] > 0)
                    <a href="{{ route('orders.index', ['shipment_status' => 'no_movement']) }}"
                       style="
                           display: inline-flex;
                           align-items: center;
                           gap: 6px;
                           padding: 5px 12px;
                           border-radius: 9999px;
                           background: #fffbeb;
                           border: 1px solid #fde68a;
                           color: #b45309;
                           font-size: 0.76rem;
                           font-weight: 700;
                           text-decoration: none;
                           box-shadow: 0 1px 2px rgba(245, 158, 11, 0.12);
                           transition: all 0.2s ease;
                       "
                       title="View {{ $summary['stuck_count'] }} orders with tracking delay/stuck in transit">
                        <span>⏳ {{ $summary['stuck_count'] }} Delayed in Transit</span>
                        <span style="font-size: 0.7rem; font-weight: 600; opacity: 0.85;">Inspect &rarr;</span>
                    </a>
                @endif
            </div>

            {{-- Color Code Legend for Status Identification with Direct Order Filtering --}}
            <div style="display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 12px;">
                @foreach($shipmentStatus as $item)
                    @php
                        $rawKey = is_array($item) ? ($item['key'] ?? '') : '';
                        $rawLabel = is_array($item) ? ($item['label'] ?? '') : (string) $item;
                        $count = is_array($item) ? ($item['value'] ?? 0) : 0;
                        $formatted = match (strtolower((string) ($rawKey ?: $rawLabel))) {
                            'pending', 'not_booked', 'not booked' => 'Not Booked',
                            'ready_for_packing', 'ready for packing' => 'Ready for Packing',
                            'booked'            => 'Booked',
                            'packed'            => 'Packed',
                            'manifest_pending', 'manifest pending' => 'Manifest Pending',
                            'manifested'        => 'Manifested',
                            'in_transit', 'in transit' => 'In Transit',
                            'shipped'           => 'Shipped',
                            'delivered'         => 'Delivered',
                            'ofd', 'out_for_delivery', 'out for delivery' => 'Out For Delivery',
                            'ndr', 'ndr (non-delivery report)' => 'NDR',
                            'rto'               => 'RTO',
                            'cancelled'         => 'Cancelled',
                            default             => ucwords(str_replace('_', ' ', (string) $rawLabel)),
                        };
                        $color = $statusColorMap[$formatted] ?? '#64748b';
                        $statusParam = match (strtolower((string) ($rawKey ?: $rawLabel))) {
                            'pending', 'not_booked', 'not booked' => 'not_booked',
                            'ready_for_packing', 'ready for packing' => 'ready_for_packing',
                            'manifest_pending', 'manifest pending' => 'manifest_pending',
                            'in_transit', 'in transit' => 'in_transit',
                            'ofd', 'out_for_delivery', 'out for delivery' => 'ofd',
                            'ndr', 'ndr (non-delivery report)' => 'ndr',
                            'rto' => 'rto',
                            'cancelled' => 'cancelled',
                            'delivered' => 'delivered',
                            'booked' => 'booked',
                            'packed' => 'packed',
                            'manifested' => 'manifested',
                            'shipped' => 'shipped',
                            default => str_replace(' ', '_', strtolower((string) ($rawKey ?: $rawLabel))),
                        };
                    @endphp
                    <a href="{{ route('orders.index', ['shipment_status' => $statusParam]) }}"
                       class="status-pill-filter"
                       title="Filter orders by {{ $formatted }} ({{ $count }})"
                       style="
                           display: inline-flex;
                           align-items: center;
                           gap: 6px;
                           padding: 3px 9px;
                           border-radius: 6px;
                           background: var(--color-surface, #ffffff);
                           border: 1px solid var(--color-border);
                           font-size: 0.74rem;
                           font-weight: 600;
                           color: var(--color-text);
                           text-decoration: none;
                           transition: all 0.15s ease;
                       "
                       onmouseover="this.style.borderColor='{{ $color }}'; this.style.boxShadow='0 2px 6px rgba(0,0,0,0.06)';"
                       onmouseout="this.style.borderColor='var(--color-border)'; this.style.boxShadow='none';">
                        <span style="width: 8px; height: 8px; border-radius: 50%; background: {{ $color }}; flex-shrink: 0; display: inline-block;"></span>
                        <span>{{ $formatted }}:</span>
                        <strong style="color: {{ $color }}; font-family: 'IBM Plex Mono', monospace;">{{ $count }}</strong>
                    </a>
                @endforeach
            </div>

            <div class="chart-box"><canvas id="shipmentStatusChart"></canvas></div>
        </div>

        <div class="card card-pad">
            <div class="section-head">
                <div>
                    <h2>Daily Shipments</h2>
                    <p>Shipping activity over time.</p>
                </div>
            </div>
            <div class="chart-box"><canvas id="dailyShipmentsChart"></canvas></div>
        </div>
    </section>

    {{-- Hidden form for marking RTO in-transit orders as RTO Delivered --}}
    <form id="dash-mark-rto-delivered-form" method="POST" style="display: none;">
        @csrf
    </form>

    {{-- ── Dashboard RTO Reship Modal ───────────────────────── --}}
    <div id="dash-rto-reship-modal" style="
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.55);
        backdrop-filter: blur(4px);
        z-index: 9999;
        align-items: center;
        justify-content: center;
        padding: 16px;
        opacity: 0;
        transition: opacity 0.2s ease-in-out;
    ">
        <div class="dash-reship-card" style="
            background: var(--color-surface, #ffffff);
            border-radius: 14px;
            box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1), 0 8px 10px -6px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 580px;
            max-height: 92vh;
            overflow-y: auto;
            border: 1px solid var(--color-border);
            transform: scale(0.96);
            transition: transform 0.2s ease-in-out;
        ">
            <form id="dash-rto-reship-form" method="POST" action="">
                @csrf
                <input type="hidden" name="redirect_to" value="{{ route('dashboard') }}">

                <div style="padding: 18px 22px; border-bottom: 1px solid var(--color-border); display: flex; align-items: center; justify-content: space-between;">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <div style="width: 32px; height: 32px; border-radius: 8px; background: #e0f2fe; color: #0284c7; display: flex; align-items: center; justify-content: center;">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="1 4 1 10 7 10"/><polyline points="23 20 23 14 17 14"/><path d="M20.49 9A9 9 0 0 0 5.64 5.64L1 10m22 4l-4.64 4.36A9 9 0 0 1 3.51 15"/></svg>
                        </div>
                        <div>
                            <h3 style="margin: 0; font-size: 1.02rem; font-weight: 700; color: var(--color-text);">Reship Order <span id="dash-reship-order-number" style="color: var(--color-brand); font-family: 'IBM Plex Mono', monospace;"></span></h3>
                            <p style="margin: 2px 0 0 0; font-size: 0.76rem; color: var(--color-muted);">Verify or update shipping address before queuing for new dispatch.</p>
                        </div>
                    </div>
                    <button type="button" onclick="closeDashRtoReshipModal()" style="background: none; border: none; font-size: 1.25rem; color: var(--color-muted); cursor: pointer; padding: 4px 8px; line-height: 1;">&times;</button>
                </div>

                <div style="padding: 18px 22px; display: grid; gap: 12px;">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                        <div>
                            <label style="display: block; font-size: 0.74rem; font-weight: 600; color: var(--color-muted); margin-bottom: 4px;">Customer Name *</label>
                            <input type="text" name="customer_name" id="dash-reship-name" required class="form-control" style="width: 100%; padding: 7px 10px; font-size: 0.85rem; border: 1px solid var(--color-border); border-radius: 6px;">
                        </div>
                        <div>
                            <label style="display: block; font-size: 0.74rem; font-weight: 600; color: var(--color-muted); margin-bottom: 4px;">Customer Phone *</label>
                            <input type="text" name="customer_phone" id="dash-reship-phone" required class="form-control" style="width: 100%; padding: 7px 10px; font-size: 0.85rem; border: 1px solid var(--color-border); border-radius: 6px;">
                        </div>
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.74rem; font-weight: 600; color: var(--color-muted); margin-bottom: 4px;">Address Line 1 *</label>
                        <input type="text" name="address_line1" id="dash-reship-addr1" required class="form-control" style="width: 100%; padding: 7px 10px; font-size: 0.85rem; border: 1px solid var(--color-border); border-radius: 6px;">
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                        <div>
                            <label style="display: block; font-size: 0.74rem; font-weight: 600; color: var(--color-muted); margin-bottom: 4px;">Address Line 2</label>
                            <input type="text" name="address_line2" id="dash-reship-addr2" class="form-control" style="width: 100%; padding: 7px 10px; font-size: 0.85rem; border: 1px solid var(--color-border); border-radius: 6px;">
                        </div>
                        <div>
                            <label style="display: block; font-size: 0.74rem; font-weight: 600; color: var(--color-muted); margin-bottom: 4px;">Landmark</label>
                            <input type="text" name="landmark" id="dash-reship-landmark" class="form-control" style="width: 100%; padding: 7px 10px; font-size: 0.85rem; border: 1px solid var(--color-border); border-radius: 6px;">
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px;">
                        <div>
                            <label style="display: block; font-size: 0.74rem; font-weight: 600; color: var(--color-muted); margin-bottom: 4px;">City *</label>
                            <input type="text" name="city" id="dash-reship-city" required class="form-control" style="width: 100%; padding: 7px 10px; font-size: 0.85rem; border: 1px solid var(--color-border); border-radius: 6px;">
                        </div>
                        <div>
                            <label style="display: block; font-size: 0.74rem; font-weight: 600; color: var(--color-muted); margin-bottom: 4px;">State</label>
                            <input type="text" name="state" id="dash-reship-state" class="form-control" style="width: 100%; padding: 7px 10px; font-size: 0.85rem; border: 1px solid var(--color-border); border-radius: 6px;">
                        </div>
                        <div>
                            <label style="display: block; font-size: 0.74rem; font-weight: 600; color: var(--color-muted); margin-bottom: 4px;">Pincode *</label>
                            <input type="text" name="pincode" id="dash-reship-pincode" required class="form-control" style="width: 100%; padding: 7px 10px; font-size: 0.85rem; border: 1px solid var(--color-border); border-radius: 6px;">
                        </div>
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.74rem; font-weight: 600; color: var(--color-muted); margin-bottom: 4px;">Reship Reason *</label>
                        <select name="reason" id="dash-reship-reason" required class="form-control" style="width: 100%; padding: 7px 10px; font-size: 0.85rem; border: 1px solid var(--color-border); border-radius: 6px; background: var(--color-surface);">
                            <option value="Customer Requested Redelivery">Customer Requested Redelivery</option>
                            <option value="Address Corrected / Verified">Address Corrected / Verified</option>
                            <option value="Customer Phone Reached / Confirmed">Customer Phone Reached / Confirmed</option>
                            <option value="Fresh Plant Replacement Packaged">Fresh Plant Replacement Packaged</option>
                            <option value="Courier Delivery Issue / Alternative Courier">Courier Delivery Issue / Alternative Courier</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.74rem; font-weight: 600; color: var(--color-muted); margin-bottom: 4px;">Notes / Remarks (Optional)</label>
                        <textarea name="notes" id="dash-reship-notes" rows="2" class="form-control" placeholder="Add operational notes or customer communication summary..." style="width: 100%; padding: 7px 10px; font-size: 0.85rem; border: 1px solid var(--color-border); border-radius: 6px; resize: vertical;"></textarea>
                    </div>
                </div>

                <div style="padding: 14px 22px; background: var(--color-surface-alt, #f8fafc); border-top: 1px solid var(--color-border); display: flex; justify-content: flex-end; gap: 8px; border-bottom-left-radius: 14px; border-bottom-right-radius: 14px;">
                    <button type="button" onclick="closeDashRtoReshipModal()" class="btn" style="padding: 6px 14px; font-size: 0.82rem;">Cancel</button>
                    <button type="submit" class="btn btn-primary" style="padding: 6px 16px; font-size: 0.82rem; font-weight: 600; background: #0284c7; border-color: #0284c7;">Confirm &amp; Queue Reship</button>
                </div>
            </form>
        </div>
    </div>

    {{-- ── Dashboard RTO Close / Discard Modal ───────────────────────── --}}
    <div id="dash-rto-close-modal" style="
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.55);
        backdrop-filter: blur(4px);
        z-index: 9999;
        align-items: center;
        justify-content: center;
        padding: 16px;
        opacity: 0;
        transition: opacity 0.2s ease-in-out;
    ">
        <div class="dash-close-card" style="
            background: var(--color-surface, #ffffff);
            border-radius: 14px;
            box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1), 0 8px 10px -6px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 490px;
            overflow: hidden;
            border: 1px solid var(--color-border);
            transform: scale(0.96);
            transition: transform 0.2s ease-in-out;
        ">
            <form id="dash-rto-close-form" method="POST" action="">
                @csrf
                <input type="hidden" name="redirect_to" value="{{ route('dashboard') }}">

                <div style="padding: 18px 22px; border-bottom: 1px solid var(--color-border); display: flex; align-items: center; justify-content: space-between;">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <div style="width: 32px; height: 32px; border-radius: 8px; background: #fef2f2; color: #dc2626; display: flex; align-items: center; justify-content: center;">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><line x1="9" y1="9" x2="15" y2="15"/><line x1="15" y1="9" x2="9" y2="15"/></svg>
                        </div>
                        <div>
                            <h3 style="margin: 0; font-size: 1.02rem; font-weight: 700; color: var(--color-text);"><span id="dash-close-modal-title">Discard / Close Incident</span> <span id="dash-close-order-number" style="color: #dc2626; font-family: 'IBM Plex Mono', monospace;"></span></h3>
                            <p id="dash-close-modal-desc" style="margin: 2px 0 0 0; font-size: 0.76rem; color: var(--color-muted);">Record parcel disposition and close order without reshipment.</p>
                        </div>
                    </div>
                    <button type="button" onclick="closeDashRtoCloseModal()" style="background: none; border: none; font-size: 1.25rem; color: var(--color-muted); cursor: pointer; padding: 4px 8px; line-height: 1;">&times;</button>
                </div>

                <div style="padding: 18px 22px; display: grid; gap: 12px;">
                    <div>
                        <label style="display: block; font-size: 0.74rem; font-weight: 600; color: var(--color-muted); margin-bottom: 4px;">Parcel Disposition *</label>
                        <select name="disposition" id="dash-close-disposition" required class="form-control" style="width: 100%; padding: 7px 10px; font-size: 0.85rem; border: 1px solid var(--color-border); border-radius: 6px; background: var(--color-surface);">
                            <option value="carrier_lost">Carrier Lost</option>
                            <option value="damaged">Damaged in Transit</option>
                            <option value="customer_cancelled">Customer Cancelled</option>
                            <option value="project_completed">Client Project Completed</option>
                            <option value="other">Other Closed Disposition</option>
                        </select>
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.74rem; font-weight: 600; color: var(--color-muted); margin-bottom: 4px;">Final Order Status *</label>
                        <select name="order_status" id="dash-close-order-status" required class="form-control" style="width: 100%; padding: 7px 10px; font-size: 0.85rem; border: 1px solid var(--color-border); border-radius: 6px; background: var(--color-surface);">
                            <option value="cancelled">Cancelled</option>
                            <option value="completed">Completed</option>
                        </select>
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.74rem; font-weight: 600; color: var(--color-muted); margin-bottom: 4px;">Inspection Remarks (Optional)</label>
                        <textarea name="notes" id="dash-close-notes" rows="2" class="form-control" placeholder="Plant health status, write-off details, or manager remarks..." style="width: 100%; padding: 7px 10px; font-size: 0.85rem; border: 1px solid var(--color-border); border-radius: 6px; resize: vertical;"></textarea>
                    </div>
                </div>

                <div style="padding: 14px 22px; background: var(--color-surface-alt, #f8fafc); border-top: 1px solid var(--color-border); display: flex; justify-content: flex-end; gap: 8px;">
                    <button type="button" onclick="closeDashRtoCloseModal()" class="btn" style="padding: 6px 14px; font-size: 0.82rem;">Cancel</button>
                    <button type="submit" class="btn" style="padding: 6px 16px; font-size: 0.82rem; font-weight: 600; background: #dc2626; color: #ffffff; border-color: #dc2626;">Confirm &amp; Discard / Close</button>
                </div>
            </form>
        </div>
    </div>

@endsection


@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        const chartOptions = {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } }
        };


        new Chart(document.getElementById('shipmentStatusChart'), {
            type: 'bar',
            data: {
                labels: @json($shipmentLabels),
                datasets: [{
                    label: 'Orders',
                    data: @json($shipmentValues),
                    backgroundColor: @json($shipmentColors),
                    borderColor: @json($shipmentColors),
                    borderWidth: 1,
                    borderRadius: 6,
                    maxBarThickness: 45
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return ` ${context.label}: ${context.raw} orders`;
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: {
                            maxRotation: 0,
                            minRotation: 0,
                            font: { size: 11, weight: '600' }
                        }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0 }
                    }
                }
            }
        });

        new Chart(document.getElementById('dailyShipmentsChart'), {
            type: 'line',
            data: {
                labels: @json($dailyShipmentLabels),
                datasets: [{ data: @json($dailyShipmentValues), borderColor: '#2f6d4f', backgroundColor: 'rgba(47,109,79,0.10)', tension: 0.35 }]
            },
            options: chartOptions
        });

        /* ── Dashboard RTO Reship & Close Modal Handlers ── */
        window.openDashRtoReshipModal = function(order) {
            const modal = document.getElementById('dash-rto-reship-modal');
            const form = document.getElementById('dash-rto-reship-form');
            if (!modal || !form || !order) return;
            if (!order.is_rto_delivered) {
                alert('This RTO order is still in transit. Reship will be enabled after it is delivered to the warehouse.');
                return;
            }

            form.action = `/orders/${order.id}/rto/reship`;
            const numSpan = document.getElementById('dash-reship-order-number');
            if (numSpan) numSpan.textContent = '#' + (order.order_number || order.id);

            const nameInput = document.getElementById('dash-reship-name');
            if (nameInput) nameInput.value = order.customer_name || '';

            const phoneInput = document.getElementById('dash-reship-phone');
            if (phoneInput) phoneInput.value = order.customer_phone || '';

            const addr1Input = document.getElementById('dash-reship-addr1');
            if (addr1Input) addr1Input.value = order.address_line1 || '';

            const addr2Input = document.getElementById('dash-reship-addr2');
            if (addr2Input) addr2Input.value = order.address_line2 || '';

            const landmarkInput = document.getElementById('dash-reship-landmark');
            if (landmarkInput) landmarkInput.value = order.landmark || '';

            const cityInput = document.getElementById('dash-reship-city');
            if (cityInput) cityInput.value = order.city || '';

            const stateInput = document.getElementById('dash-reship-state');
            if (stateInput) stateInput.value = order.state || '';

            const pinInput = document.getElementById('dash-reship-pincode');
            if (pinInput) pinInput.value = order.pincode || '';

            modal.style.display = 'flex';
            requestAnimationFrame(() => {
                modal.style.opacity = '1';
                const card = modal.querySelector('.dash-reship-card');
                if (card) card.style.transform = 'scale(1)';
            });
        };

        window.closeDashRtoReshipModal = function() {
            const modal = document.getElementById('dash-rto-reship-modal');
            if (!modal) return;
            modal.style.opacity = '0';
            const card = modal.querySelector('.dash-reship-card');
            if (card) card.style.transform = 'scale(0.96)';
            setTimeout(() => {
                modal.style.display = 'none';
            }, 180);
        };

        window.openDashRtoCloseModal = function(order) {
            const modal = document.getElementById('dash-rto-close-modal');
            const form = document.getElementById('dash-rto-close-form');
            if (!modal || !form || !order) return;
            if (order.type === 'rto' && !order.is_rto_delivered) {
                alert('This RTO order is still in transit. Discard will be enabled after it is delivered to the warehouse.');
                return;
            }

            form.action = `/orders/${order.id}/rto/close`;
            const numSpan = document.getElementById('dash-close-order-number');
            if (numSpan) numSpan.textContent = '#' + (order.order_number || order.id);

            const titleSpan = document.getElementById('dash-close-modal-title');
            const descP = document.getElementById('dash-close-modal-desc');
            const dispSelect = document.getElementById('dash-close-disposition');
            const notesTextarea = document.getElementById('dash-close-notes');

            if (notesTextarea) notesTextarea.value = '';

            if (order.type === 'lost') {
                if (titleSpan) titleSpan.textContent = 'Discard / Close Lost Order';
                if (descP) descP.textContent = 'Record lost shipment disposition and close order without reshipment.';
                if (dispSelect) dispSelect.value = 'carrier_lost';
            } else if (order.type === 'cancelled') {
                if (titleSpan) titleSpan.textContent = 'Discard / Close Cancelled Order';
                if (descP) descP.textContent = 'Record cancellation disposition and close incident.';
                if (dispSelect) dispSelect.value = 'customer_cancelled';
            } else {
                if (titleSpan) titleSpan.textContent = 'Discard / Close RTO';
                if (descP) descP.textContent = 'Record parcel inspection disposition and close returned order.';
                if (dispSelect) dispSelect.value = 'damaged';
            }

            modal.style.display = 'flex';
            requestAnimationFrame(() => {
                modal.style.opacity = '1';
                const card = modal.querySelector('.dash-close-card');
                if (card) card.style.transform = 'scale(1)';
            });
        };

        window.closeDashRtoCloseModal = function() {
            const modal = document.getElementById('dash-rto-close-modal');
            if (!modal) return;
            modal.style.opacity = '0';
            const card = modal.querySelector('.dash-close-card');
            if (card) card.style.transform = 'scale(0.96)';
            setTimeout(() => {
                modal.style.display = 'none';
            }, 180);
        };

        document.addEventListener('DOMContentLoaded', function() {
            const reshipModal = document.getElementById('dash-rto-reship-modal');
            if (reshipModal) {
                reshipModal.addEventListener('click', function(e) {
                    if (e.target === reshipModal) closeDashRtoReshipModal();
                });
            }
            const closeModal = document.getElementById('dash-rto-close-modal');
            if (closeModal) {
                closeModal.addEventListener('click', function(e) {
                    if (e.target === closeModal) closeDashRtoCloseModal();
                });
            }
        });


        function toggleSelectAllDob(masterCb) {
            const cbs = document.querySelectorAll('.dob-order-cb');
            cbs.forEach(cb => cb.checked = masterCb.checked);
            updateDobSelection();
        }

        function updateDobSelection() {
            const checked = document.querySelectorAll('.dob-order-cb:checked');
            const countSpan = document.getElementById('dob-selected-count');
            const submitBtn = document.getElementById('btn-dob-create-shipment');
            const selectAll = document.getElementById('dob-select-all');
            const allCbs = document.querySelectorAll('.dob-order-cb');

            if (countSpan) countSpan.textContent = checked.length;
            if (submitBtn) submitBtn.disabled = checked.length === 0;
            if (selectAll && allCbs.length > 0) {
                selectAll.checked = checked.length === allCbs.length;
                selectAll.indeterminate = checked.length > 0 && checked.length < allCbs.length;
            }
        }

        function toggleSelectAllIncident(masterCb) {
            const cbs = document.querySelectorAll('.incident-order-cb:not(:disabled)');
            cbs.forEach(cb => cb.checked = masterCb.checked);
            updateIncidentSelection();
        }

        function updateIncidentSelection() {
            const checked = document.querySelectorAll('.incident-order-cb:checked');
            const countSpan = document.getElementById('incident-selected-count');
            const submitBtn = document.getElementById('btn-incident-create-shipment');
            const selectAll = document.getElementById('incident-select-all');
            const allCbs = document.querySelectorAll('.incident-order-cb:not(:disabled)');

            if (countSpan) countSpan.textContent = checked.length;
            if (submitBtn) submitBtn.disabled = checked.length === 0;
            if (selectAll && allCbs.length > 0) {
                selectAll.checked = checked.length === allCbs.length;
                selectAll.indeterminate = checked.length > 0 && checked.length < allCbs.length;
            }
        }

        function markDashRtoDelivered(orderId, orderNumber) {
            const form = document.getElementById('dash-mark-rto-delivered-form');
            if (!form) return;
            const runSubmit = () => {
                form.action = `/orders/${orderId}/rto/mark-delivered`;
                form.submit();
            };
            if (typeof window.customConfirm === 'function') {
                window.customConfirm({
                    title: 'Mark RTO as Delivered',
                    message: `Confirm that RTO shipment for order <strong>#${orderNumber}</strong> has been received back at your warehouse?`,
                    confirmText: 'Mark Delivered',
                    cancelText: 'Cancel',
                }, runSubmit);
            } else if (confirm(`Mark RTO order #${orderNumber} as RTO Delivered?`)) {
                runSubmit();
            }
        }

        function syncDashNdrOrder(orderId, btn) {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}';
            if (btn) {
                btn.disabled = true;
                btn.textContent = '...';
            }
            fetch('/api/shipments/sync-tracking', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({ order_id: orderId }),
            })
            .then(r => r.json())
            .then(data => {
                if (data && data.success) {
                    window.location.reload();
                } else {
                    alert(data?.message || 'Could not refresh tracking.');
                    if (btn) { btn.disabled = false; btn.textContent = 'Refresh'; }
                }
            })
            .catch(() => {
                alert('Failed to refresh tracking.');
                if (btn) { btn.disabled = false; btn.textContent = 'Refresh'; }
            });
        }
    </script>
@endpush
