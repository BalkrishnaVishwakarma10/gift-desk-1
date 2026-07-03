<?php $__env->startSection('page_title', 'Projects'); ?>
<?php $__env->startSection('page_subtitle', 'Manage client projects, timelines, and search filters'); ?>

<?php $__env->startSection('page_actions'); ?>
    <a class="btn btn-primary" href="<?php echo e(route('projects.create')); ?>">Create Project</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <div class="card card-pad">
        <form method="GET" action="<?php echo e(route('projects.index')); ?>" class="grid grid-2" style="align-items:end;">
            <label>
                <span>Search projects</span>
                <input type="text" name="search" value="<?php echo e(request('search')); ?>" placeholder="Name, code, or client">
            </label>
            <div class="toolbar">
                <button class="btn btn-primary" type="submit">Search</button>
                <a class="btn" href="<?php echo e(route('projects.index')); ?>">Reset</a>
            </div>
        </form>
    </div>

    <div class="section-head">
        <div>
            <h2>Project List</h2>
            <p><?php echo e($projects->total()); ?> records found</p>
        </div>
    </div>

    <div class="card table-wrap">
        <table>
            <thead>
            <tr>
                <th>Name</th>
                <th>Code</th>
                <th>Client</th>
                <th>Status</th>
                <th>Orders</th>
                <th>Timeline</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $projects; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $project): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                    <td>
                        <strong><?php echo e($project->name); ?></strong>
                        <div class="muted"><?php echo e($project->description ?: 'No description'); ?></div>
                    </td>
                    <td><?php echo e($project->code); ?></td>
                    <td>
                        <div><?php echo e($project->client_name); ?></div>
                        <div class="muted"><?php echo e($project->client_email ?: 'No email'); ?></div>
                    </td>
                    <td><span class="badge badge-info"><?php echo e(str_replace('_', ' ', $project->status)); ?></span></td>
                    <td><?php echo e($project->orders_count ?? $project->orders()->count()); ?></td>
                    <td>
                        <div class="muted"><?php echo e(optional($project->start_date)->format('d M Y') ?: 'Not started'); ?></div>
                        <div class="muted"><?php echo e(optional($project->end_date)->format('d M Y') ?: 'No end date'); ?></div>
                    </td>
                    <td>
                        <div class="toolbar">
                            <a class="btn" href="<?php echo e(route('projects.edit', $project)); ?>">Edit</a>
                            <form method="POST" action="<?php echo e(route('projects.destroy', $project)); ?>" onsubmit="return confirm('Delete this project?')">
                                <?php echo csrf_field(); ?>
                                <?php echo method_field('DELETE'); ?>
                                <button class="btn btn-danger" type="submit">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr>
                    <td colspan="7">
                        <div class="empty">No projects available yet.</div>
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div style="margin-top: 16px;">
        <?php echo e($projects->links()); ?>

    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Dell Inspiron\OneDrive\Documents\Plantsguru\resources\views/projects/index.blade.php ENDPATH**/ ?>