<?php $__env->startSection('page_title', 'Activity Logs'); ?>
<?php $__env->startSection('page_subtitle', 'Audit trail for every logged system action'); ?>

<?php $__env->startSection('content'); ?>
    <div class="card card-pad">
        <form method="GET" action="<?php echo e(route('activity-logs.index')); ?>" class="grid grid-4" style="align-items:end;">
            <label>
                <span>Module</span>
                <input type="text" name="module" value="<?php echo e(request('module')); ?>">
            </label>
            <label>
                <span>Action</span>
                <input type="text" name="action" value="<?php echo e(request('action')); ?>">
            </label>
            <label>
                <span>Status</span>
                <input type="text" name="status" value="<?php echo e(request('status')); ?>">
            </label>
            <div class="toolbar">
                <button class="btn btn-primary" type="submit">Filter</button>
                <a class="btn" href="<?php echo e(route('activity-logs.index')); ?>">Reset</a>
            </div>
        </form>
    </div>

    <div class="section-head">
        <div>
            <h2>Audit Records</h2>
            <p><?php echo e($logs->total()); ?> records found</p>
        </div>
    </div>

    <div class="card table-wrap">
        <table>
            <thead>
            <tr>
                <th>Date & Time</th>
                <th>User</th>
                <th>Module</th>
                <th>Action</th>
                <th>Status</th>
            </tr>
            </thead>
            <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $logs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $log): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                    <td><?php echo e($log->created_at->format('d M Y, h:i A')); ?></td>
                    <td><?php echo e(optional($log->user)->name ?? 'System'); ?></td>
                    <td><?php echo e($log->module); ?></td>
                    <td><?php echo e($log->action); ?></td>
                    <td><span class="badge <?php echo e($log->status === 'success' ? 'badge-success' : 'badge-warning'); ?>"><?php echo e($log->status); ?></span></td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr>
                    <td colspan="5"><div class="empty">No activity logs yet.</div></td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div style="margin-top: 16px;">
        <?php echo e($logs->links()); ?>

    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Dell Inspiron\OneDrive\Documents\Plantsguru\resources\views/activity-logs/index.blade.php ENDPATH**/ ?>