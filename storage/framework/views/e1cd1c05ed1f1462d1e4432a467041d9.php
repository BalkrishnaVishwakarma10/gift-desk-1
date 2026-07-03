<?php $__env->startSection('page_title', 'Dashboard'); ?>
<?php $__env->startSection('page_subtitle', 'Operational overview for projects, orders, packing, shipping, and logs'); ?>

<?php $__env->startSection('page_actions'); ?>
    <a class="btn btn-primary" href="<?php echo e(route('orders.create')); ?>">New Order</a>
    <a class="btn" href="<?php echo e(route('projects.create')); ?>">New Project</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <?php
        $ordersByProjectLabels = collect($ordersByProject)->pluck('label');
        $ordersByProjectValues = collect($ordersByProject)->pluck('value');
        $shipmentLabels = collect($shipmentStatus)->pluck('label');
        $shipmentValues = collect($shipmentStatus)->pluck('value');
        $dailyOrderLabels = collect($dailyOrders)->pluck('label');
        $dailyOrderValues = collect($dailyOrders)->pluck('value');
        $dailyShipmentLabels = collect($dailyShipments)->pluck('label');
        $dailyShipmentValues = collect($dailyShipments)->pluck('value');
    ?>

    <section class="grid grid-3">
        <div class="card card-pad metric">
            <div class="metric-label">Total Projects</div>
            <div class="metric-value"><?php echo e($summary['total_projects'] ?? 0); ?></div>
            <div class="metric-note">All active and archived projects</div>
        </div>
        <div class="card card-pad metric">
            <div class="metric-label">Total Orders</div>
            <div class="metric-value"><?php echo e($summary['total_orders'] ?? 0); ?></div>
            <div class="metric-note">Imported and manually created orders</div>
        </div>
        <div class="card card-pad metric">
            <div class="metric-label">Pending Orders</div>
            <div class="metric-value"><?php echo e($summary['pending_orders'] ?? 0); ?></div>
            <div class="metric-note">Waiting for packaging and review</div>
        </div>
    </section>

    <section class="grid grid-4" style="margin-top: 18px;">
        <div class="card card-pad metric">
            <div class="metric-label">Ready for Packing</div>
            <div class="metric-value"><?php echo e($summary['ready_for_packing'] ?? 0); ?></div>
        </div>
        <div class="card card-pad metric">
            <div class="metric-label">Packed Orders</div>
            <div class="metric-value"><?php echo e($summary['packed_orders'] ?? 0); ?></div>
        </div>
        <div class="card card-pad metric">
            <div class="metric-label">Shipped Orders</div>
            <div class="metric-value"><?php echo e($summary['shipped_orders'] ?? 0); ?></div>
        </div>
        <div class="card card-pad metric">
            <div class="metric-label">Daily Shipments</div>
            <div class="metric-value"><?php echo e(collect($dailyShipments)->sum('value')); ?></div>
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
                <a class="btn btn-primary" href="<?php echo e(route('orders.create')); ?>">Create Order</a>
                <a class="btn" href="<?php echo e(route('orders.index')); ?>">View Orders</a>
                <a class="btn" href="<?php echo e(route('projects.create')); ?>">Create Project</a>
                <a class="btn" href="<?php echo e(route('activity-logs.index')); ?>">Open Logs</a>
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
                <?php $__empty_1 = true; $__currentLoopData = $recentActivities; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $activity): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <div style="display:flex;justify-content:space-between;gap:12px;padding:12px 0;border-bottom:1px solid var(--border);">
                        <div>
                            <strong><?php echo e($activity->module); ?></strong>
                            <div class="muted"><?php echo e($activity->action); ?> by <?php echo e(optional($activity->user)->name ?? 'System'); ?></div>
                        </div>
                        <span class="badge <?php echo e($activity->status === 'success' ? 'badge-success' : 'badge-warning'); ?>"><?php echo e($activity->status); ?></span>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <div class="empty">No activity recorded yet.</div>
                <?php endif; ?>
            </div>
        </div>
    </section>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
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
                labels: <?php echo json_encode($ordersByProjectLabels, 15, 512) ?>,
                datasets: [{ data: <?php echo json_encode($ordersByProjectValues, 15, 512) ?>, backgroundColor: '#1f6feb' }]
            },
            options: chartOptions
        });

        new Chart(document.getElementById('shipmentStatusChart'), {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode($shipmentLabels, 15, 512) ?>,
                datasets: [{ data: <?php echo json_encode($shipmentValues, 15, 512) ?>, backgroundColor: ['#1f6feb', '#22c55e', '#f59e0b', '#ef4444'] }]
            },
            options: chartOptions
        });

        new Chart(document.getElementById('dailyOrdersChart'), {
            type: 'line',
            data: {
                labels: <?php echo json_encode($dailyOrderLabels, 15, 512) ?>,
                datasets: [{ data: <?php echo json_encode($dailyOrderValues, 15, 512) ?>, borderColor: '#1f6feb', backgroundColor: 'rgba(31,110,235,0.12)', tension: 0.35 }]
            },
            options: chartOptions
        });

        new Chart(document.getElementById('dailyShipmentsChart'), {
            type: 'line',
            data: {
                labels: <?php echo json_encode($dailyShipmentLabels, 15, 512) ?>,
                datasets: [{ data: <?php echo json_encode($dailyShipmentValues, 15, 512) ?>, borderColor: '#22c55e', backgroundColor: 'rgba(34,197,94,0.12)', tension: 0.35 }]
            },
            options: chartOptions
        });
    </script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Dell Inspiron\OneDrive\Documents\Plantsguru\resources\views/dashboard.blade.php ENDPATH**/ ?>