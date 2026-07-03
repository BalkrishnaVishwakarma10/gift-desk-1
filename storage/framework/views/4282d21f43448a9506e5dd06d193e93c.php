<?php $__env->startSection('page_title', 'Create Order'); ?>
<?php $__env->startSection('page_subtitle', 'Record a new order manually'); ?>

<?php $__env->startSection('content'); ?>
    <form method="POST" action="<?php echo e(route('orders.store')); ?>">
        <?php echo csrf_field(); ?>
        <?php echo $__env->make('orders._form', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <div class="toolbar" style="margin-top: 16px;">
            <button class="btn btn-primary" type="submit">Save Order</button>
            <a class="btn" href="<?php echo e(route('orders.index')); ?>">Cancel</a>
        </div>
    </form>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Dell Inspiron\OneDrive\Documents\Plantsguru\resources\views/orders/create.blade.php ENDPATH**/ ?>