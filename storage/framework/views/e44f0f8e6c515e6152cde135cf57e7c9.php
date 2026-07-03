<?php $__env->startSection('page_title', 'Orders'); ?>
<?php $__env->startSection('page_subtitle', 'Search, import, edit, and manage every order'); ?>

<?php $__env->startSection('page_actions'); ?>
    <a class="btn btn-primary" href="<?php echo e(route('orders.create')); ?>">Create Order</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <div class="card card-pad">
        <form method="GET" action="<?php echo e(route('orders.index')); ?>" class="grid grid-4" style="align-items:end;">
            <label>
                <span>Search</span>
                <input type="text" name="search" value="<?php echo e(request('search')); ?>" placeholder="Order or customer">
            </label>
            <label>
                <span>Project ID</span>
                <input type="text" name="project_id" value="<?php echo e(request('project_id')); ?>" placeholder="Numeric project id">
            </label>
            <label>
                <span>Status</span>
                <input type="text" name="status" value="<?php echo e(request('status')); ?>" placeholder="pending / completed">
            </label>
            <div class="toolbar">
                <button class="btn btn-primary" type="submit">Filter</button>
                <a class="btn" href="<?php echo e(route('orders.index')); ?>">Reset</a>
            </div>
        </form>
    </div>

    <section class="grid grid-2" style="margin-top: 18px;">
        <div class="card card-pad">
            <div class="section-head">
                <div>
                    <h2>Bulk Import CSV</h2>
                    <p>Upload a CSV file with the order columns.</p>
                </div>
            </div>
            <form method="POST" action="<?php echo e(route('orders.import')); ?>" enctype="multipart/form-data" class="form-grid">
                <?php echo csrf_field(); ?>
                <label>
                    <span>Project ID</span>
                    <input type="number" name="project_id" value="<?php echo e(old('project_id')); ?>" required>
                </label>
                <label>
                    <span>CSV File</span>
                    <input type="file" name="csv_file" accept=".csv,.txt" required>
                </label>
                <div>
                    <button class="btn btn-primary" type="submit">Import Orders</button>
                </div>
            </form>
        </div>
        <div class="card card-pad">
            <div class="section-head">
                <div>
                    <h2>Packaging Flow</h2>
                    <p>Orders move in one direction only.</p>
                </div>
            </div>
            <div class="grid">
                <span class="badge badge-warning">Pending</span>
                <span class="badge badge-warning">Ready for Packing</span>
                <span class="badge badge-success">Packed</span>
                <span class="badge badge-info">Shipped</span>
            </div>
        </div>
    </section>

    <div class="section-head">
        <div>
            <h2>Order List</h2>
            <p><?php echo e($orders->total()); ?> records found</p>
        </div>
    </div>

    <div class="card table-wrap">
        <table>
            <thead>
            <tr>
                <th>Order</th>
                <th>Customer</th>
                <th>Project</th>
                <th>Status</th>
                <th>Packaging</th>
                <th>Total</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $orders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $order): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                    <td>
                        <strong><?php echo e($order->order_number); ?></strong>
                        <div class="muted"><?php echo e(optional($order->order_date)->format('d M Y')); ?></div>
                    </td>
                    <td>
                        <div><?php echo e($order->customer_name); ?></div>
                        <div class="muted"><?php echo e($order->customer_email ?: 'No email'); ?></div>
                    </td>
                    <td><?php echo e(optional($order->project)->name); ?></td>
                    <td><?php echo e($order->status); ?></td>
                    <td><span class="badge badge-info"><?php echo e(str_replace('_', ' ', $order->packaging_status)); ?></span></td>
                    <td><?php echo e(number_format((float) $order->grand_total, 2)); ?></td>
                    <td>
                        <div class="toolbar">
                            <a class="btn" href="<?php echo e(route('orders.edit', $order)); ?>">Edit</a>
                            <form method="POST" action="<?php echo e(route('orders.destroy', $order)); ?>" onsubmit="return confirm('Delete this order?')">
                                <?php echo csrf_field(); ?>
                                <?php echo method_field('DELETE'); ?>
                                <button class="btn btn-danger" type="submit">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr>
                    <td colspan="7"><div class="empty">No orders available yet.</div></td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div style="margin-top: 16px;">
        <?php echo e($orders->links()); ?>

    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Dell Inspiron\OneDrive\Documents\Plantsguru\resources\views/orders/index.blade.php ENDPATH**/ ?>