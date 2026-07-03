<?php $__env->startSection('page_title', 'Edit Order'); ?>
<?php $__env->startSection('page_subtitle', 'Update order information and packaging status'); ?>

<?php $__env->startSection('content'); ?>
    <form method="POST" action="<?php echo e(route('orders.update', $order)); ?>">
        <?php echo csrf_field(); ?>
        <?php echo method_field('PUT'); ?>
        <?php echo $__env->make('orders._form', ['order' => $order], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <div class="toolbar" style="margin-top: 16px;">
            <button class="btn btn-primary" type="submit">Update Order</button>
            <a class="btn" href="<?php echo e(route('orders.index')); ?>">Cancel</a>
        </div>
    </form>

    <section class="grid grid-2" style="margin-top: 18px;">
        <div class="card card-pad">
            <div class="section-head">
                <div>
                    <h2>Packaging Update</h2>
                    <p>Move the order through the allowed sequence only.</p>
                </div>
            </div>
            <form method="POST" action="<?php echo e(route('orders.packaging.update', $order)); ?>" class="form-grid">
                <?php echo csrf_field(); ?>
                <?php echo method_field('PATCH'); ?>
                <label>
                    <span>Status</span>
                    <select name="status" class="<?php $__errorArgs = ['status'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> field-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
                        <?php $__currentLoopData = ['pending' => 'Pending', 'ready_for_packing' => 'Ready for Packing', 'packed' => 'Packed', 'shipped' => 'Shipped']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($value); ?>" <?php if(old('status', $order->packaging_status) === $value): echo 'selected'; endif; ?>><?php echo e($label); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                    <?php $__errorArgs = ['status'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><small class="input-error"><?php echo e($message); ?></small><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </label>
                <label>
                    <span>Notes</span>
                    <textarea name="notes" class="<?php $__errorArgs = ['notes'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> field-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"><?php echo e(old('notes')); ?></textarea>
                    <?php $__errorArgs = ['notes'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><small class="input-error"><?php echo e($message); ?></small><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </label>
                <button class="btn btn-primary" type="submit">Update Packaging</button>
            </form>
        </div>

        <div class="card card-pad">
            <div class="section-head">
                <div>
                    <h2>Documents</h2>
                    <p>Labels and invoices are enabled after packed or shipped.</p>
                </div>
            </div>
            <div class="grid">
                <form method="POST" action="<?php echo e(route('orders.label', $order)); ?>">
                    <?php echo csrf_field(); ?>
                    <button class="btn <?php echo e(in_array($order->packaging_status, ['packed', 'shipped']) ? 'btn-primary' : ''); ?>" type="submit" <?php if(! in_array($order->packaging_status, ['packed', 'shipped'])): echo 'disabled'; endif; ?>>
                        Print Label
                    </button>
                </form>
                <form method="POST" action="<?php echo e(route('orders.invoice', $order)); ?>">
                    <?php echo csrf_field(); ?>
                    <button class="btn <?php echo e(in_array($order->packaging_status, ['packed', 'shipped']) ? 'btn-primary' : ''); ?>" type="submit" <?php if(! in_array($order->packaging_status, ['packed', 'shipped'])): echo 'disabled'; endif; ?>>
                        Print Invoice
                    </button>
                </form>
                <div class="muted">Use the packaging flow before generating documents.</div>
            </div>
        </div>
    </section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Dell Inspiron\OneDrive\Documents\Plantsguru\resources\views/orders/edit.blade.php ENDPATH**/ ?>