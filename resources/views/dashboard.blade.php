@extends('layouts.app')

@section('page_title', 'Dashboard')
@section('page_subtitle', 'Operational overview for projects, orders, packing, shipping, and logs')

@section('page_actions')
    @if(auth()->user()?->isAdmin())
        <a class="btn btn-primary" href="{{ route('orders.create') }}">New Order</a>
        <a class="btn" href="{{ route('projects.create') }}">New Project</a>
    @endif
@endsection

@section('content')
    @php
        $ordersByProjectLabels = collect($ordersByProject)->pluck('label');
        $ordersByProjectValues = collect($ordersByProject)->pluck('value');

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
                'not_booked'        => 'Not Booked',
                'ready_for_packing' => 'Ready for Packing',
                'booked'            => 'Booked',
                'packed'            => 'Packed',
                'manifest_pending'  => 'Manifest Pending',
                'manifested'        => 'Manifested',
                'in_transit'        => 'In Transit',
                'shipped'           => 'Shipped',
                'delivered'         => 'Delivered',
                'ofd', 'out_for_delivery', 'out for delivery' => 'Out For Delivery',
                'ndr', 'ndr (non-delivery report)' => 'NDR',
                'rto'               => 'RTO',
                'cancelled'         => 'Cancelled',
                default             => ucwords(str_replace('_', ' ', (string) $lbl)),
            };
        });
        $shipmentValues = collect($shipmentStatus)->pluck('value');
        $shipmentColors = $shipmentLabels->map(fn($label) => $statusColorMap[$label] ?? '#64748b');

        $dailyOrderLabels = collect($dailyOrders)->pluck('label');
        $dailyOrderValues = collect($dailyOrders)->pluck('value');
        $dailyShipmentLabels = collect($dailyShipments)->pluck('label');
        $dailyShipmentValues = collect($dailyShipments)->pluck('value');
    @endphp

    {{-- ── Occasion / Target Delivery Date Dispatch Notification Strip ── --}}
    @if (($birthdayAlerts['total_actionable'] ?? 0) > 0)
        @php
            $isUrgent = ($birthdayAlerts['total_due_count'] ?? 0) > 0;
            $overdueCount = $birthdayAlerts['overdue_count'] ?? 0;
            $dueTodayCount = $birthdayAlerts['due_today_count'] ?? 0;
            $upcomingCount = $birthdayAlerts['upcoming_count'] ?? 0;
            $totalDue = $birthdayAlerts['total_due_count'] ?? 0;
        @endphp

        <style>
            @keyframes pulse-ring {
                0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7); }
                70% { transform: scale(1); box-shadow: 0 0 0 6px rgba(239, 68, 68, 0); }
                100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); }
            }
        </style>

        <div id="dob-alert-banner" style="
            margin-bottom: 10px;
            background: linear-gradient(135deg, #fffbfc 0%, #fff5f5 100%);
            border: 2px solid rgba(179, 38, 30, 0.15);
            border-left: 5px solid var(--color-danger);
            border-radius: var(--radius-app, 12px);
            padding: 10px 14px;
            box-shadow: 0 1px 5px rgba(179, 38, 30, 0.04);
            transition: all 0.2s ease;
        ">
            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
                <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                    <div style="
                        width: 36px;
                        height: 36px;
                        border-radius: 8px;
                        background: #fee2e2;
                        border: 1px solid #fecaca;
                        color: #991b1b;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        font-size: 1.2rem;
                        flex-shrink: 0;
                        position: relative;
                    ">
                        🎯
                        @if($isUrgent)
                            <span style="
                                position: absolute;
                                top: -2px;
                                right: -2px;
                                width: 8px;
                                height: 8px;
                                background: var(--color-danger);
                                border-radius: 50%;
                                border: 1.5px solid #fff;
                                animation: pulse-ring 1.5s infinite;
                            "></span>
                        @endif
                    </div>

                    <div>
                        <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap; margin-bottom: 2px;">
                            <strong style="font-size: 0.92rem; color: var(--color-text); font-weight: 700;">
                                Target Delivery & Event Dispatch Alerts
                            </strong>
                            @if ($overdueCount > 0)
                                <span style="background: var(--color-danger-soft); color: var(--color-danger); border: 1px solid rgba(179, 38, 30, 0.2); font-size: 0.70rem; font-weight: 700; padding: 1.5px 7px; border-radius: 999px;">
                                    Overdue ({{ $overdueCount }})
                                </span>
                            @endif
                            @if ($dueTodayCount > 0)
                                <span style="background: var(--color-warning-soft); color: var(--color-warning); border: 1px solid rgba(138, 91, 0, 0.2); font-size: 0.70rem; font-weight: 700; padding: 1.5px 7px; border-radius: 999px;">
                                    ⚡ {{ $dueTodayCount }} Due Today
                                </span>
                            @endif
                            @if ($upcomingCount > 0)
                                <span style="background: var(--color-brand-soft); color: var(--color-brand-strong); border: 1px solid rgba(47, 109, 79, 0.2); font-size: 0.70rem; font-weight: 700; padding: 1.5px 7px; border-radius: 999px;">
                                    🗓️ Upcoming ({{ $upcomingCount }})
                                </span>
                            @endif
                        </div>

                        <p style="margin: 0; font-size: 0.80rem; color: var(--color-muted); line-height: 1.35;">
                            @if ($totalDue > 0)
                                <strong>Action Required:</strong> You have <strong>{{ $totalDue }} order(s)</strong> that need to be shipped today to ensure on-time delivery for birthdays, anniversaries & occasions (Lead time: 6 days).
                            @else
                                All current occasion delivery orders are on schedule. <strong>{{ $upcomingCount }} order(s)</strong> will enter the 6-day dispatch window soon.
                            @endif
                        </p>
                    </div>
                </div>

                <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                    <button type="button" onclick="toggleDobDrawer()" class="btn" style="
                        height: 30px;
                        padding: 0 10px;
                        background: var(--color-surface);
                        border: 1px solid var(--color-border);
                        font-weight: 600;
                        font-size: 0.80rem;
                        display: inline-flex;
                        align-items: center;
                        gap: 5px;
                        cursor: pointer;
                        border-radius: 6px;
                    ">
                        <svg id="dob-chevron-icon" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="transition:transform 0.2s;"><polyline points="6 9 12 15 18 9"/></svg>
                        <span id="dob-toggle-text">Quick View & Ship ({{ count($birthdayAlerts['all_orders']) }})</span>
                    </button>

                    <a href="{{ route('orders.index', ['target_date_filter' => 'due_soon']) }}" class="btn btn-primary" style="
                        height: 30px;
                        padding: 0 12px;
                        font-weight: 600;
                        font-size: 0.80rem;
                        display: inline-flex;
                        align-items: center;
                        gap: 5px;
                        border-radius: 6px;
                        text-decoration: none;
                    ">
                        <span>View in Orders</span>
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                    </a>
                </div>
            </div>

            {{-- ── Quick Select & Bulk Shipment Section inside Banner ── --}}
            <div id="dob-orders-drawer" style="display: none; margin-top: 12px; padding-top: 12px; border-top: 1px solid rgba(179, 38, 30, 0.12);">
                <form id="dob-bulk-shipment-form" method="GET" action="{{ route('orders.bulk-shipment') }}">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; flex-wrap: wrap; gap: 8px;">
                        <div style="font-size: 0.80rem; font-weight: 600; color: var(--color-text);">
                            Select orders below and click <strong>Create Shipment</strong> to proceed directly to Bulk Shipment booking:
                        </div>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <button type="submit" id="btn-dob-create-shipment" class="btn btn-primary" style="
                                height: 28px;
                                font-size: 0.78rem;
                                font-weight: 700;
                                padding: 0 12px;
                                border-radius: 6px;
                                display: inline-flex;
                                align-items: center;
                                gap: 5px;
                            " disabled>
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="3" width="15" height="13" rx="1"/><path d="M16 8h4l3 3v5h-7V8Z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                                <span>Create Shipment (<span id="dob-selected-count">0</span>)</span>
                            </button>
                        </div>
                    </div>

                    <div style="max-height: 280px; overflow-y: auto; border: 1px solid var(--color-border); border-radius: 8px; background: var(--color-surface);">
                        <table style="width: 100%; border-collapse: collapse; font-size: 0.84rem;">
                            <thead style="background: var(--color-surface-alt, #f8fafc); position: sticky; top: 0; z-index: 10; border-bottom: 1px solid var(--color-border);">
                                <tr>
                                    <th style="padding: 5px 8px; width: 32px; text-align: center;">
                                        <input type="checkbox" id="dob-select-all" onchange="toggleSelectAllDob(this)" title="Select all unbooked orders" style="accent-color: var(--color-brand);">
                                    </th>
                                    <th style="padding: 5px 8px; text-align: left; font-size: 0.75rem; text-transform: uppercase;">Order Number</th>
                                    <th style="padding: 5px 8px; text-align: left; font-size: 0.75rem; text-transform: uppercase;">Customer</th>
                                    <th style="padding: 5px 8px; text-align: left; font-size: 0.75rem; text-transform: uppercase;">City</th>
                                    <th style="padding: 5px 8px; text-align: left; font-size: 0.75rem; text-transform: uppercase;">Project</th>
                                    <th style="padding: 5px 8px; text-align: left; font-size: 0.75rem; text-transform: uppercase;">Occasion / Target Date</th>
                                    <th style="padding: 5px 8px; text-align: left; font-size: 0.75rem; text-transform: uppercase;">Dispatch Status</th>
                                    <th style="padding: 5px 8px; text-align: right; font-size: 0.75rem; text-transform: uppercase; width: 80px;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($birthdayAlerts['all_orders'] as $bOrder)
                                    @php
                                        $isBooked = in_array(strtolower($bOrder['shipment_status'] ?? ''), ['booked', 'manifested', 'in_transit', 'delivered']);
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
                                    <tr style="border-bottom: 1px solid var(--color-border); {{ $isBooked ? 'opacity: 0.6;' : '' }}">
                                        <td style="padding: 4px 8px; text-align: center; vertical-align: middle;">
                                            <input type="checkbox" class="dob-order-cb" name="ids[]" value="{{ $bOrder['id'] }}" onchange="updateDobSelection()" {{ $isBooked ? 'disabled' : '' }} style="accent-color: var(--color-brand);">
                                        </td>
                                        <td style="padding: 4px 8px; vertical-align: middle;">
                                            <a href="{{ route('orders.show', $bOrder['id']) }}" style="font-weight: 700; font-family: 'IBM Plex Mono', monospace; color: var(--color-brand); text-decoration: none; font-size: 0.84rem;">
                                                #{{ $bOrder['order_number'] }}
                                            </a>
                                        </td>
                                        <td style="padding: 4px 8px; font-weight: 600; color: var(--color-text); vertical-align: middle; font-size: 0.84rem;">
                                            {{ $bOrder['customer_name'] }}
                                        </td>
                                        <td style="padding: 4px 8px; color: var(--color-text-muted, var(--color-muted)); vertical-align: middle; font-size: 0.84rem;">
                                            {{ $bOrder['city'] ?: '—' }}
                                        </td>
                                        <td style="padding: 4px 8px; color: var(--color-muted); vertical-align: middle; font-size: 0.84rem;">
                                            {{ $bOrder['project_name'] ?? '—' }}
                                        </td>
                                        <td style="padding: 4px 8px; vertical-align: middle; font-size: 0.84rem;">
                                            <div style="display: inline-flex; align-items: center; gap: 4px; font-weight: 600; color: var(--color-text);">
                                                <span>{{ $occCtx['icon'] ?? '🎯' }}</span>
                                                <span>{{ $targetCarbon ? $targetCarbon->format('d M Y') : '—' }}</span>
                                            </div>
                                            @if(!empty($occCtx['label']) && $occCtx['label'] !== 'Target Delivery')
                                                <div style="font-size: 0.70rem; color: {{ $occCtx['color'] ?? 'var(--color-muted)' }}; font-weight: 600; margin-top: 1px;">
                                                    {{ $occCtx['label'] }}
                                                </div>
                                            @endif
                                        </td>
                                        <td style="padding: 4px 8px; vertical-align: middle;">
                                            @if($isOverdue)
                                                <span class="badge badge-danger" style="font-size: 0.72rem;">Overdue</span>
                                            @elseif($isDueToday)
                                                <span class="badge badge-warning" style="font-size: 0.72rem;">⚡ Ship Today (6d)</span>
                                            @elseif($isDueSoon)
                                                <span class="badge badge-warning" style="font-size: 0.72rem;">⚡ {{ $daysRemaining }}d left</span>
                                            @else
                                                <span class="badge badge-success" style="font-size: 0.72rem;">🗓️ {{ $daysRemaining }}d left</span>
                                            @endif
                                            <span style="font-size: 0.74rem; color: var(--color-muted); margin-left: 4px;">
                                                ({{ ucfirst(str_replace('_', ' ', $bOrder['shipment_status'])) }})
                                            </span>
                                        </td>
                                        <td style="padding: 4px 8px; text-align: right; vertical-align: middle;">
                                            @if(!$isBooked)
                                                <a href="{{ route('orders.bulk-shipment', ['ids' => [$bOrder['id']]]) }}" class="btn btn-primary" style="padding: 1px 8px; font-size: 0.75rem; height: 23px; display: inline-flex; align-items: center; border-radius: 4px; text-decoration: none;">
                                                    Ship Now
                                                </a>
                                            @else
                                                <span style="font-size: 0.75rem; color: var(--color-muted);">Booked</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <section style="display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 10px;">
        <div class="card card-pad metric" style="padding: 12px 14px;">
            <div class="metric-label">Total Projects</div>
            <div class="metric-value">{{ $summary['total_projects'] ?? 0 }}</div>
            <div class="metric-note">All active &amp; archived</div>
        </div>
        <div class="card card-pad metric" style="padding: 12px 14px;">
            <div class="metric-label">Total Orders</div>
            <div class="metric-value">{{ $summary['total_orders'] ?? 0 }}</div>
            <div class="metric-note">All imported &amp; created</div>
        </div>
        <div class="card card-pad metric" style="padding: 12px 14px;">
            <div class="metric-label">Pending Orders</div>
            <div class="metric-value">{{ $summary['pending_orders'] ?? 0 }}</div>
            <div class="metric-note">Waiting for packaging</div>
        </div>
        <div class="card card-pad metric" style="padding: 12px 14px;">
            <div class="metric-label">Shipped Orders</div>
            <div class="metric-value">{{ $summary['shipped_orders'] ?? 0 }}</div>
            <div class="metric-note">In transit or delivered</div>
        </div>
        <div class="card card-pad metric" style="padding: 12px 14px;">
            <div class="metric-label">Daily Shipments</div>
            <div class="metric-value">{{ collect($dailyShipments)->sum('value') }}</div>
            <div class="metric-note">Dispatched today</div>
        </div>
    </section>

    <section class="grid grid-2" style="margin-top: 10px;">
        <div class="card card-pad">
            <div class="section-head">
                <div>
                    <h2>Orders by Project</h2>
                    <p>Compare order volumes across projects.</p>
                </div>
            </div>
            <div class="chart-box"><canvas id="ordersByProjectChart"></canvas></div>
        </div>
        <div class="card card-pad">
            <div class="section-head" style="margin-bottom: 8px;">
                <div>
                    <h2>Shipping Status</h2>
                    <p>Current work in progress across the Shipping flow.</p>
                </div>
            </div>

            {{-- Color Code Legend for Status Identification --}}
            <div style="display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 12px;">
                @foreach($shipmentStatus as $item)
                    @php
                        $rawLabel = is_array($item) ? ($item['label'] ?? '') : (string) $item;
                        $count = is_array($item) ? ($item['value'] ?? 0) : 0;
                        $formatted = match (strtolower((string) $rawLabel)) {
                            'not_booked'        => 'Not Booked',
                            'ready_for_packing' => 'Ready for Packing',
                            'booked'            => 'Booked',
                            'packed'            => 'Packed',
                            'manifest_pending'  => 'Manifest Pending',
                            'manifested'        => 'Manifested',
                            'in_transit'        => 'In Transit',
                            'shipped'           => 'Shipped',
                            'delivered'         => 'Delivered',
                            'ofd', 'out_for_delivery', 'out for delivery' => 'Out For Delivery',
                            'ndr', 'ndr (non-delivery report)' => 'NDR',
                            'rto'               => 'RTO',
                            'cancelled'         => 'Cancelled',
                            default             => ucwords(str_replace('_', ' ', (string) $rawLabel)),
                        };
                        $color = $statusColorMap[$formatted] ?? '#64748b';
                    @endphp
                    <div style="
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
                    ">
                        <span style="width: 8px; height: 8px; border-radius: 50%; background: {{ $color }}; flex-shrink: 0; display: inline-block;"></span>
                        <span>{{ $formatted }}:</span>
                        <strong style="color: {{ $color }}; font-family: 'IBM Plex Mono', monospace;">{{ $count }}</strong>
                    </div>
                @endforeach
            </div>

            <div class="chart-box"><canvas id="shipmentStatusChart"></canvas></div>
        </div>
    </section>

    <section class="grid grid-2" style="margin-top: 18px;">
        <div class="card card-pad">
            <div class="section-head">
                <div>
                    <h2>Daily Orders</h2>
                    <p>Incoming order trend by day.</p>
                </div>
            </div>
            <div class="chart-box"><canvas id="dailyOrdersChart"></canvas></div>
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

@endsection


@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        const chartOptions = {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } }
        };

        const rawProjectLabels = @json($ordersByProjectLabels);
        const projectValues = @json($ordersByProjectValues);

        new Chart(document.getElementById('ordersByProjectChart'), {
            type: 'bar',
            data: {
                labels: rawProjectLabels,
                datasets: [{
                    label: 'Orders',
                    data: projectValues,
                    backgroundColor: '#2f6d4f',
                    borderRadius: 6,
                    maxBarThickness: 26
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            title: function(items) {
                                if (!items.length) return '';
                                const idx = items[0].dataIndex;
                                return rawProjectLabels[idx] || '';
                            },
                            label: function(context) {
                                return ` ${context.raw} orders`;
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        ticks: { precision: 0 },
                        grid: { color: 'rgba(0, 0, 0, 0.05)' }
                    },
                    y: {
                        grid: { display: false },
                        ticks: {
                            font: { size: 11, weight: '600' },
                            color: '#334155',
                            autoSkip: false,
                            callback: function(val, index) {
                                const label = rawProjectLabels[index] || this.getLabelForValue(val) || '';
                                return label.length > 26 ? label.slice(0, 24) + '…' : label;
                            }
                        }
                    }
                }
            }
        });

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

        new Chart(document.getElementById('dailyOrdersChart'), {
            type: 'line',
            data: {
                labels: @json($dailyOrderLabels),
                datasets: [{ data: @json($dailyOrderValues), borderColor: '#101826', backgroundColor: 'rgba(16,24,38,0.08)', tension: 0.35 }]
            },
            options: chartOptions
        });

        new Chart(document.getElementById('dailyShipmentsChart'), {
            type: 'line',
            data: {
                labels: @json($dailyShipmentLabels),
                datasets: [{ data: @json($dailyShipmentValues), borderColor: '#2f6d4f', backgroundColor: 'rgba(47,109,79,0.10)', tension: 0.35 }]
            },
            options: chartOptions
        });

        function toggleDobDrawer() {
            const drawer = document.getElementById('dob-orders-drawer');
            const icon = document.getElementById('dob-chevron-icon');
            if (!drawer) return;
            const isHidden = drawer.style.display === 'none';
            drawer.style.display = isHidden ? 'block' : 'none';
            if (icon) {
                icon.style.transform = isHidden ? 'rotate(180deg)' : 'rotate(0deg)';
            }
        }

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
            }
        }
    </script>
@endpush
