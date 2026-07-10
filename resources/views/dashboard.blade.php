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
        $shipmentLabels = collect($shipmentStatus)->pluck('label');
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
            <div class="metric-label">Ready for Packing</div>
            <div class="metric-value">{{ $summary['ready_for_packing'] ?? 0 }}</div>
        </div>
        <div class="card card-pad metric">
            <div class="metric-label">Packed Orders</div>
            <div class="metric-value">{{ $summary['packed_orders'] ?? 0 }}</div>
        </div>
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
                    <h2>Packaging Status</h2>
                    <p>Current work in progress across the packing flow.</p>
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

    <section class="grid grid-2" style="margin-top: 18px;">
        <div class="card card-pad">
            <div class="section-head">
                <div>
                    <h2>Quick Actions</h2>
                    <p>Common navigation for the operations team.</p>
                </div>
            </div>
            <div class="grid grid-2">
                <a class="btn btn-primary" href="{{ route('orders.create') }}">Create Order</a>
                <a class="btn" href="{{ route('orders.index') }}">View Orders</a>
                <a class="btn" href="{{ route('projects.create') }}">Create Project</a>
                <a class="btn" href="{{ route('activity-logs.index') }}">Open Logs</a>
            </div>
        </div>
        <div class="card card-pad">
            <div class="section-head">
                <div>
                    <h2>Recent Activity</h2>
                    <p>Latest tracked changes in the system.</p>
                </div>
            </div>
            <div class="grid">
                @forelse ($recentActivities as $activity)
                    <div style="display:flex;justify-content:space-between;gap:12px;padding:12px 0;border-bottom:1px solid var(--border, #e1e5ea);">
                        <div>
                            <strong>{{ $activity->module }}</strong>
                            <div class="muted">{{ $activity->action }} by {{ optional($activity->user)->name ?? 'System' }}</div>
                        </div>
                        <span class="badge {{ $activity->status === 'success' ? 'badge-success' : 'badge-warning' }}">{{ $activity->status }}</span>
                    </div>
                @empty
                    <div class="empty">No activity recorded yet.</div>
                @endforelse
            </div>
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
                datasets: [{ data: @json($shipmentValues), backgroundColor: ['#2f6d4f', '#5b6b7c', '#8a5b00', '#b3261e'] }]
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
