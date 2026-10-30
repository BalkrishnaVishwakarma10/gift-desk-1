<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>{{ $project->name }} | Tracking Portal</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --brand: #2f6d4f;
            --brand-dark: #234f3a;
            --brand-soft: #eaf3ed;
            --surface: #ffffff;
            --canvas: #f6f8fa;
            --border: #e2e8f0;
            --text-main: #0f172a;
            --text-muted: #64748b;
            --success: #16a34a;
            --success-soft: #dcfce7;
            --info: #0284c7;
            --info-soft: #e0f2fe;
            --warning: #d97706;
            --warning-soft: #fef3c7;
            --danger: #dc2626;
            --danger-soft: #fee2e2;
        }

        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html {
            width: 100%;
            max-width: 100%;
            overflow-x: hidden;
            -webkit-text-size-adjust: 100%;
        }

        body {
            font-family: 'IBM Plex Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: var(--canvas);
            color: var(--text-main);
            line-height: 1.45;
            font-size: 13px;
            width: 100%;
            max-width: 100%;
            overflow-x: hidden;
            position: relative;
            -webkit-font-smoothing: antialiased;
        }

        /* Minimal Header */
        .portal-header {
            background: #0f172a;
            color: #ffffff;
            padding: 8px 16px;
            border-bottom: 1px solid #1e293b;
            position: sticky;
            top: 0;
            z-index: 40;
            width: 100%;
            box-sizing: border-box;
        }
        .header-container {
            max-width: 1180px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            width: 100%;
            box-sizing: border-box;
            min-width: 0;
        }
        .brand-badge {
            display: flex;
            align-items: center;
            gap: 8px;
            min-width: 0;
        }
        .brand-logo {
            width: 26px;
            height: 26px;
            background: rgba(47, 109, 79, 0.3);
            border: 1px solid #2f6d4f;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #4ade80;
            flex-shrink: 0;
        }
        .header-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
            min-width: 0;
        }
        .access-pill {
            background: rgba(255,255,255,0.08);
            border: 1px solid rgba(255,255,255,0.12);
            padding: 3px 9px;
            border-radius: 12px;
            font-size: 0.72rem;
            color: #cbd5e1;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            white-space: nowrap;
        }

        .portal-main {
            max-width: 1180px;
            margin: 14px auto;
            padding: 0 16px;
            display: flex;
            flex-direction: column;
            gap: 12px;
            width: 100%;
            box-sizing: border-box;
            min-width: 0;
        }

        .card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 14px 18px;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.06), 0 1px 3px rgba(15, 23, 42, 0.04);
            width: 100%;
            max-width: 100%;
            box-sizing: border-box;
            min-width: 0;
            overflow: hidden;
        }

        /* Project Banner */
        .project-banner {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            width: 100%;
            min-width: 0;
        }
        .project-title {
            font-size: 1.15rem;
            font-weight: 700;
            color: var(--text-main);
            letter-spacing: -0.01em;
            margin-bottom: 2px;
            word-break: break-word;
        }
        .project-subtitle {
            font-size: 0.76rem;
            color: var(--text-muted);
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }

        /* Shipping Status Single-Row Metric Boxes */
        .status-boxes-row {
            display: grid;
            grid-auto-flow: column;
            grid-auto-columns: 1fr;
            gap: 10px;
            width: 100%;
        }
        .col-sno {
            width: 45px;
            text-align: center;
        }

        /* Desktop Proportional Column Widths & Balanced Gapping */
        @media (min-width: 769px) {
            table {
                table-layout: fixed;
            }
            .col-sno {
                width: 48px;
                text-align: center;
            }
            .col-customer {
                width: 20%;
            }
            .col-destination {
                width: 17%;
            }
            .col-status {
                width: 11%;
            }
            .col-awb {
                width: 15%;
            }
            .col-courier {
                width: 14%;
            }
            .col-date {
                width: 14%;
            }
        }

        .status-metric-card {
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            background: #ffffff;
            padding: 8px 11px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 68px;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.14), 0 1px 4px rgba(15, 23, 42, 0.08);
            cursor: default;
            user-select: none;
            box-sizing: border-box;
            transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
        }
        .status-metric-card:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 18px rgba(15, 23, 42, 0.20), 0 2px 6px rgba(15, 23, 42, 0.10);
            border-color: #94a3b8;
        }
        .status-metric-title {
            font-size: 0.63rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: var(--text-muted);
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .status-metric-icon {
            width: 22px;
            height: 22px;
            border-radius: 5px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .status-metric-val {
            font-size: 1.25rem;
            font-weight: 700;
            line-height: 1.15;
            margin: 3px 0 2px;
            color: var(--text-main);
            letter-spacing: -0.02em;
        }
        .status-metric-sub {
            font-size: 0.69rem;
            color: var(--text-muted);
            display: flex;
            align-items: center;
            gap: 4px;
            white-space: nowrap;
        }
        @media (max-width: 768px) {
            .status-boxes-row {
                display: grid !important;
                grid-auto-flow: row !important;
                grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
                gap: 8px !important;
                overflow-x: visible !important;
                padding-bottom: 0 !important;
            }
            .status-metric-card {
                min-width: 0 !important;
                flex: initial !important;
            }
            .status-boxes-row > .status-metric-card:last-child:nth-child(odd) {
                grid-column: span 2;
            }

            .table-card {
                background: transparent !important;
                border: none !important;
                box-shadow: none !important;
                padding: 0 !important;
                border-radius: 0 !important;
            }
            .table-section-head {
                margin-bottom: 6px;
                padding: 0 2px;
            }

            .col-sno {
                text-align: left !important;
                width: auto !important;
            }

            table {
                table-layout: auto !important;
            }
            .col-customer,
            .col-destination,
            .col-status,
            .col-awb,
            .col-courier,
            .col-date {
                width: auto !important;
            }
        }

        .btn-action {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            padding: 5px 12px;
            border-radius: 6px;
            font-size: 0.76rem;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid transparent;
            transition: all 0.12s ease;
            white-space: nowrap;
            flex-shrink: 0;
        }
        .btn-brand {
            background: var(--brand);
            color: #ffffff;
        }
        .btn-brand:hover {
            background: var(--brand-dark);
        }
        .btn-outline {
            background: #ef2424;
            border-color: var(--border);
            color: #fffdfdff;
        }
        .btn-outline:hover {
            background: #971717ff;
            color: #fffdfdff;
            border-color: #cbd5e1;
        }

        /* Orders Table */
        .table-section-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 8px;
        }
        .table-section-title {
            font-size: 0.84rem;
            font-weight: 700;
            color: var(--text-main);
        }
        .table-responsive {
            width: 100%;
            max-width: 100%;
            min-width: 0;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            border-radius: 6px;
            border: 1px solid var(--border);
            background: #ffffff;
            display: block;
            margin-bottom: 10px;
            box-sizing: border-box;
        }
        table {
            width: 100%;
            min-width: 580px;
            border-collapse: collapse;
            text-align: left;
            font-size: 0.78rem;
        }
        th {
            background: #f8fafc;
            color: var(--text-muted);
            font-weight: 600;
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            padding: 8px 10px;
            border-bottom: 1px solid var(--border);
            white-space: nowrap;
        }
        td {
            padding: 8px 10px;
            border-bottom: 1px solid var(--border);
            color: var(--text-main);
            vertical-align: middle;
        }
        tbody tr:hover {
            background: #fafbfd;
        }
        tbody tr:last-child td {
            border-bottom: none;
        }

        .mobile-scroll-hint {
            display: none;
            text-align: right;
            font-size: 0.68rem;
            color: var(--text-muted);
            margin-bottom: 4px;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 2px 7px;
            border-radius: 4px;
            font-size: 0.72rem;
            font-weight: 600;
            text-transform: capitalize;
            white-space: nowrap;
        }
        .badge-delivered { background: var(--success-soft); color: var(--success); }
        .badge-transit { background: var(--info-soft); color: var(--info); }
        .badge-dispatched { background: #e0e7ff; color: #4338ca; }
        .badge-booked { background: #fef3c7; color: #b45309; }
        .badge-exception { background: var(--danger-soft); color: var(--danger); }
        .badge-pending { background: #f1f5f9; color: #64748b; }

        /* Strict Pagination Fix (Eliminating Giant Arrow SVGs) */
        nav[role="navigation"] {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
            font-size: 0.76rem !important;
            color: var(--text-muted) !important;
            width: 100%;
            max-width: 100%;
        }
        nav[role="navigation"] svg {
            width: 14px !important;
            height: 14px !important;
            min-width: 14px !important;
            min-height: 14px !important;
            max-width: 14px !important;
            max-height: 14px !important;
            display: inline-block !important;
            vertical-align: middle !important;
        }
        nav[role="navigation"] a,
        nav[role="navigation"] span {
            font-size: 0.76rem !important;
        }
        nav[role="navigation"] a,
        nav[role="navigation"] span[aria-current="page"] span,
        nav[role="navigation"] span[aria-disabled="true"] span {
            padding: 3px 8px !important;
            border-radius: 5px !important;
            border: 1px solid var(--border) !important;
            background: var(--surface) !important;
            color: var(--text-main) !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            text-decoration: none !important;
            line-height: 1.2 !important;
        }
        nav[role="navigation"] span[aria-current="page"] span {
            background: var(--brand) !important;
            color: #ffffff !important;
            border-color: var(--brand) !important;
            font-weight: 600 !important;
        }
        nav[role="navigation"] p {
            font-size: 0.74rem !important;
            color: var(--text-muted) !important;
            margin: 0 !important;
        }

        /* Comprehensive Mobile Responsiveness (Phones) */
        @media (max-width: 640px) {
            .portal-header {
                padding: 8px 10px;
            }
            .header-container {
                flex-direction: column;
                align-items: stretch;
                gap: 8px;
            }
            .brand-badge {
                width: 100%;
            }
            .header-actions {
                width: 100%;
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 6px;
            }
            .header-actions .access-pill {
                flex: 1 1 auto;
                font-size: 0.68rem;
                padding: 4px 6px;
                justify-content: center;
            }
            .header-actions .btn-action {
                font-size: 0.72rem;
                padding: 4px 8px;
                flex: 1 1 auto;
            }
            .header-actions .btn-exit {
                flex: 0 0 auto;
                padding: 4px 10px;
                background-color: #b72e2eff;
            }

            .portal-main {
                margin: 8px auto;
                padding: 0 10px;
                gap: 8px;
            }
            .card {
                padding: 12px 12px;
                border-radius: 8px;
            }

            .project-title {
                font-size: 1.02rem;
            }
            .project-subtitle {
                font-size: 0.72rem;
            }

            .mobile-scroll-hint {
                display: block;
            }
            th, td {
                padding: 6px 8px;
                font-size: 0.72rem;
            }

            nav[role="navigation"] {
                flex-direction: column;
                align-items: center;
                gap: 8px;
            }
            nav[role="navigation"] > div {
                width: 100%;
                display: flex;
                justify-content: space-between;
                align-items: center;
            }
            nav[role="navigation"] p {
                text-align: center;
            }
        }
    </style>
</head>
<body>

    {{-- Minimal Header --}}
    <header class="portal-header">
        <div class="header-container">
            <div class="brand-badge">
                <div class="brand-logo">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/>
                    </svg>
                </div>
                <div>
                    <div style="font-weight: 600; font-size: 0.88rem; line-height: 1.2;">Plantsguru Client Portal</div>
                    <div style="font-size: 0.7rem; color: #94a3b8;">Real-Time Shipment Progress</div>
                </div>
            </div>

            <div class="header-actions">
                {{-- Daily Access Indicator --}}
                <div class="access-pill">
                    <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="#4ade80" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    <span>Today's Access: <strong>{{ $project->today_views_count }}/{{ $project->daily_access_limit }}</strong></span>
                </div>

                <a href="{{ route('portal.project.export', array_merge(['token' => $token], request()->query())) }}" class="btn-action btn-brand" style="height: 28px;">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    <span>Download Report</span>
                </a>

                <a href="{{ route('portal.logout') }}" class="btn-action btn-outline btn-exit" style="height: 28px; border-color: rgba(255,255,255,0.18);">
                    <span>Exit</span>
                </a>
            </div>
        </div>
    </header>

    <main class="portal-main">

        {{-- Minimal Project Info Banner --}}
        <div class="card project-banner">
            <div>
                <h1 class="project-title">{{ $project->name }}</h1>
                <div class="project-subtitle">
                    <span>Client: <strong>{{ $project->client_name ?: 'Valued Client' }}</strong></span>
                    @if($project->start_date)
                        <span>•</span>
                        <span>Start: {{ $project->start_date->format('d M Y') }}</span>
                    @endif
                    @if($project->end_date)
                        <span>•</span>
                        <span>Target: {{ $project->end_date->format('d M Y') }}</span>
                    @endif
                </div>
            </div>

            <div>
                <span class="status-badge {{ $project->status === 'completed' ? 'badge-delivered' : 'badge-transit' }}">
                    ● {{ ucwords(str_replace('_', ' ', (string) $project->status)) }}
                </span>
            </div>
        </div>

        {{-- Shipping Status Card --}}
        <div class="card" id="projectStatusChart" style="padding: 10px 13px;">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 6px; margin-bottom: 8px;">
                <div>
                    <h2 style="font-size: 0.84rem; font-weight: 700; color: var(--text-main); margin: 0 0 1px 0;">Shipping Status</h2>
                    <p style="font-size: 0.69rem; color: var(--text-muted); margin: 0;">Current work in progress across the shipping flow.</p>
                </div>
                <div style="font-size: 0.70rem; color: var(--text-muted); font-weight: 600; background: #f8fafc; border: 1px solid var(--border); padding: 2px 7px; border-radius: 5px;">
                    Total: <strong style="color: var(--text-main); font-family: 'IBM Plex Mono', monospace;">{{ number_format($metrics['total']) }}</strong> Shipments
                </div>
            </div>

            @php
                $rtoCount = (int) ($metrics['rto'] ?? 0);
                $onTheWayCount = (int) ($metrics['dispatched'] + $metrics['in_transit'] + $metrics['ofd'] + ($metrics['ndr'] ?? 0));
                $unbookedCount = max(0, $metrics['total'] - ($metrics['delivered'] + $onTheWayCount + $rtoCount + $metrics['booked']));

                $shipmentStatusCards = [
                    [
                        'label' => 'Pending',
                        'value' => (int) $unbookedCount,
                        'color' => '#64748b',
                        'bg'    => '#f1f5f9',
                        'icon'  => '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>',
                    ],
                    [
                        'label' => 'Ready For Pick Up',
                        'value' => (int) $metrics['booked'],
                        'color' => '#d97706',
                        'bg'    => '#fef3c7',
                        'icon'  => '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>',
                    ],
                    [
                        'label' => 'On The Way',
                        'value' => (int) $onTheWayCount,
                        'color' => '#2563eb',
                        'bg'    => '#dbeafe',
                        'icon'  => '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>',
                    ],
                    [
                        'label' => 'Delivered',
                        'value' => (int) $metrics['delivered'],
                        'color' => '#16a34a',
                        'bg'    => '#dcfce7',
                        'icon'  => '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>',
                    ],
                    [
                        'label' => 'RTO',
                        'value' => (int) $rtoCount,
                        'color' => '#dc2626',
                        'bg'    => '#fee2e2',
                        'icon'  => '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 14L4 9l5-5"/><path d="M4 9h10.5a5.5 5.5 0 0 1 5.5 5.5v0a5.5 5.5 0 0 1-5.5 5.5H11"/></svg>',
                    ],
                ];

                if ((int) ($metrics['booked'] ?? 0) <= 0) {
                    $shipmentStatusCards = array_values(array_filter($shipmentStatusCards, fn($c) => $c['label'] !== 'Ready For Pick Up'));
                }
            @endphp

            {{-- 5 Shipping Status Metric Boxes in a Single Row --}}
            <div class="status-boxes-row">
                @foreach($shipmentStatusCards as $card)
                    @php
                        $percent = $metrics['total'] > 0 ? round(($card['value'] / $metrics['total']) * 100, 1) : 0;
                    @endphp
                    <div class="status-metric-card">
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 4px;">
                            <span class="status-metric-title" title="{{ $card['label'] }}">
                                {{ $card['label'] }}
                            </span>
                            <span class="status-metric-icon" style="background: {{ $card['bg'] }}; color: {{ $card['color'] }};">
                                {!! $card['icon'] !!}
                            </span>
                        </div>
                        <div class="status-metric-val">
                            {{ $percent }}%
                        </div>
                        <div class="status-metric-sub">
                            <span style="width: 5px; height: 5px; border-radius: 50%; background: {{ $card['color'] }}; display: inline-block; flex-shrink: 0;"></span>
                            <strong style="color: {{ $card['color'] }}; font-family: 'IBM Plex Mono', monospace; font-size: 0.74rem; font-weight: 600;">{{ number_format($card['value']) }}</strong> <span>{{ $card['value'] === 1 ? 'order' : 'orders' }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Shipments Table Section (S.No column) --}}
        <div class="card table-card">
            <div class="table-section-head">
                <div class="table-section-title">Shipment Orders</div>
                <div class="mobile-scroll-hint">← Swipe horizontally to see all columns →</div>
            </div>

            {{-- Table --}}
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th class="col-sno">S.No</th>
                            <th class="col-customer">Name</th>
                            <th class="col-destination">Address</th>
                            <th class="col-status">Status</th>
                            <th class="col-awb">AWB Number</th>
                            <th class="col-courier">Courier</th>
                            <th class="col-date">Expected / Delivered</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($orders as $order)
                            @php
                                $status = strtolower((string) ($order->shipment_status ?: 'not_booked'));
                                [$statusLabel, $badgeClass] = match($status) {
                                    'delivered' => ['Delivered', 'badge-delivered'],
                                    'rto' => ['RTO', 'badge-exception'],
                                    'manifested', 'manifest_pending', 'in_transit', 'ofd', 'ndr', 'dispatched' => ['On The Way', 'badge-transit'],
                                    'booked' => ['Ready For Pick Up', 'badge-booked'],
                                    default => ['Pending', 'badge-pending'],
                                };
                            @endphp
                            <tr>
                                <td class="col-sno" style="font-family:'IBM Plex Mono',monospace; font-weight:600; color:var(--text-muted);">
                                    {{ $orders->firstItem() ? ($orders->firstItem() + $loop->index) : $loop->iteration }}
                                </td>
                                <td class="col-customer">
                                    <strong>{{ $order->customer_name }}</strong>
                                </td>
                                <td class="col-destination">
                                    <div>{{ $order->city ?: '—' }}</div>
                                    @if($order->pincode)
                                        <small style="color:var(--text-muted); font-family:'IBM Plex Mono',monospace; font-size:0.7rem;">{{ $order->pincode }}</small>
                                    @endif
                                </td>
                                <td class="col-status">
                                    <span class="status-badge {{ $badgeClass }}">
                                        {{ $statusLabel }}
                                    </span>
                                </td>
                                <td class="col-awb" style="font-family:'IBM Plex Mono',monospace;">
                                    @if($order->awb_number)
                                        <span style="font-weight:600;">{{ $order->awb_number }}</span>
                                    @else
                                        <span style="color:var(--text-muted);">—</span>
                                    @endif
                                </td>
                                <td class="col-courier">
                                    {{ $order->courier_name ?: '—' }}
                                </td>
                                <td class="col-date" style="font-size:0.76rem; color:var(--text-muted); white-space:nowrap;">
                                    @if($order->expected_delivery_at)
                                        {{ $order->expected_delivery_at->format('d M Y') }}
                                    @elseif($order->shipped_at)
                                        {{ $order->shipped_at->format('d M Y') }}
                                    @else
                                        {{ $order->order_date ? $order->order_date->format('d M Y') : '—' }}
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" style="text-align:center; padding: 24px 16px; color: var(--text-muted);">
                                    <div style="font-size: 0.88rem; font-weight: 600; margin-bottom: 2px;">No shipments found</div>
                                    <div style="font-size: 0.74rem;">No orders found for this project.</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Strict Compact Pagination --}}
            @if($orders->hasPages())
                <div style="margin-top: 10px;">
                    {{ $orders->links() }}
                </div>
            @endif
        </div>

    </main>

    <footer style="max-width: 1180px; margin: 16px auto 30px auto; padding: 0 16px; text-align: center; font-size: 0.74rem; color: var(--text-muted); width: 100%; box-sizing: border-box;">
        <p>Plantsguru Client Portal • Automated Real-time Order Tracking • Confidential Client View</p>
    </footer>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Auto-redirect to login when 30-minute session expires
            (function() {
                const remainingMs = Math.max(1, {{ (int) ($sessionRemainingSeconds ?? 1800) }} * 1000);
                setTimeout(function() {
                    window.location.href = "{{ route('portal.login') }}";
                }, remainingMs);
            })();
        });
    </script>
</body>
</html>