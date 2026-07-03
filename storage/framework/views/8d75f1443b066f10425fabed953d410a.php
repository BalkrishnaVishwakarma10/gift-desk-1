<?php $__env->startSection('page_title', 'Edit Project'); ?>
<?php $__env->startSection('page_subtitle', 'Update project details and timeline'); ?>

<?php $__env->startSection('content'); ?>
    <form method="POST" action="<?php echo e(route('projects.update', $project)); ?>">
        <?php echo csrf_field(); ?>
        <?php echo method_field('PUT'); ?>
        <?php echo $__env->make('projects._form', ['project' => $project], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <div class="toolbar" style="margin-top: 16px;">
            <button class="btn btn-primary" type="submit">Update Project</button>
            <a class="btn" href="<?php echo e(route('projects.index')); ?>">Cancel</a>
        </div>
    </form>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Dell Inspiron\OneDrive\Documents\Plantsguru\resources\views/projects/edit.blade.php ENDPATH**/ ?>