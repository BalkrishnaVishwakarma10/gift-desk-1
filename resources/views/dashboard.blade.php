@extends('layouts.app')

@section('page_title', 'Dashboard')
@section('page_subtitle', 'Operational overview for projects, orders, packing, shipping, and logs')

@section('page_actions')
    <a class="btn btn-primary" href="{{ route('orders.create') }}">New Order</a>
    <a class="btn" href="{{ route('projects.create') }}">New Project</a>
@endsection

@section('content')
    @php
        $ordersByProjectLabels = collect($ordersByProject)->pluck('label');
        $ordersByProjectValues = collect($ordersByProject)->pluck('value');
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
                'rto'               => 'RTO',
                'cancelled'         => 'Cancelled',
                default             => ucwords(str_replace('_', ' ', (string) $lbl)),
            };
        });
        $shipmentValues = collect($shipmentStatus)->pluck('value');
        $dailyOrderLabels = collect($dailyOrders)->pluck('label');
        $dailyOrderValues = collect($dailyOrders)->pluck('value');
        $dailyShipmentLabels = collect($dailyShipments)->pluck('label');
        $dailyShipmentValues = collect($dailyShipments)->pluck('value');
    @endphp

    <section class="grid grid-3">
        <div class="card card-pad metric">
            <div class="metric-label">Total Projects</div>
            <div class="metric-value">{{ $summary['total_projects'] ?? 0 }}</div>
            <div class="metric-note">All active and archived projects</div>
        </div>
        <div class="card card-pad metric">
            <div class="metric-label">Total Orders</div>
            <div class="metric-value">{{ $summary['total_orders'] ?? 0 }}</div>
            <div class="metric-note">Imported and manually created orders</div>
        </div>
        <div class="card card-pad metric">
            <div class="metric-label">Pending Orders</div>
            <div class="metric-value">{{ $summary['pending_orders'] ?? 0 }}</div>
            <div class="metric-note">Waiting for packaging and review</div>
        </div>
    </section>

    <section class="grid grid-4" style="margin-top: 18px;">
        <div class="card card-pad metric">
            <div class="metric-label">Shipped Orders</div>
            <div class="metric-value">{{ $summary['shipped_orders'] ?? 0 }}</div>
        </div>
        <div class="card card-pad metric">
            <div class="metric-label">Daily Shipments</div>
            <div class="metric-value">{{ collect($dailyShipments)->sum('value') }}</div>
        </div>
    </section>

    <section class="grid grid-2" style="margin-top: 18px;">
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
            <div class="section-head">
                <div>
                    <h2>Shipping Status</h2>
                    <p>Current work in progress across the Shipping flow.</p>
                </div>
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

        new Chart(document.getElementById('ordersByProjectChart'), {
            type: 'bar',
            data: {
                labels: @json($ordersByProjectLabels),
                datasets: [{ data: @json($ordersByProjectValues), backgroundColor: '#2f6d4f' }]
            },
            options: chartOptions
        });

        new Chart(document.getElementById('shipmentStatusChart'), {
            type: 'doughnut',
            data: {
                labels: @json($shipmentLabels),
                datasets: [{ data: @json($shipmentValues), backgroundColor: ['#2f6d4f', '#2563eb', '#d97706', '#dc2626', '#7c3aed', '#059669', '#4b5563', '#ea580c', '#0891b2'] }]
            },
            options: chartOptions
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
    </script>
@endpush
