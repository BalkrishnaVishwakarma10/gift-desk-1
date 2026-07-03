<?php $__env->startSection('page_title', 'Profile'); ?>
<?php $__env->startSection('page_subtitle', 'Update your details, image, and password'); ?>

<?php $__env->startSection('content'); ?>
    <section class="grid grid-2">
        <div class="card card-pad">
            <div class="section-head">
                <div>
                    <h2>Profile Details</h2>
                    <p>Edit account details and upload an avatar.</p>
                </div>
            </div>

            <form method="POST" action="<?php echo e(route('profile.update')); ?>" enctype="multipart/form-data" class="form-grid">
                <?php echo csrf_field(); ?>
                <?php echo method_field('PUT'); ?>
                <label>
                    <span>Name</span>
                    <input type="text" name="name" value="<?php echo e(old('name', auth()->user()->name)); ?>" required>
                </label>
                <label>
                    <span>Email</span>
                    <input type="email" name="email" value="<?php echo e(old('email', auth()->user()->email)); ?>" required>
                </label>
                <label>
                    <span>Phone</span>
                    <input type="text" name="phone" value="<?php echo e(old('phone', auth()->user()->phone)); ?>">
                </label>
                <label>
                    <span>Profile Image</span>
                    <input type="file" name="profile_image" accept="image/*">
                </label>
                <?php if(auth()->user()->profile_image): ?>
                    <div>
                        <div class="muted">Current image</div>
                        <img src="<?php echo e(asset('storage/' . auth()->user()->profile_image)); ?>" alt="Profile image" style="max-width:120px;border-radius:16px;">
                    </div>
                <?php endif; ?>
                <button class="btn btn-primary" type="submit">Update Profile</button>
            </form>
        </div>

        <div class="card card-pad">
            <div class="section-head">
                <div>
                    <h2>Change Password</h2>
                    <p>Keep the account secure with a new password.</p>
                </div>
            </div>
            <form method="POST" action="<?php echo e(route('password.update')); ?>" class="form-grid">
                <?php echo csrf_field(); ?>
                <?php echo method_field('PUT'); ?>
                <label>
                    <span>Current Password</span>
                    <input type="password" name="current_password" required>
                </label>
                <label>
                    <span>New Password</span>
                    <input type="password" name="password" required>
                </label>
                <label>
                    <span>Confirm Password</span>
                    <input type="password" name="password_confirmation" required>
                </label>
                <button class="btn btn-primary" type="submit">Update Password</button>
            </form>
        </div>
    </section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Dell Inspiron\OneDrive\Documents\Plantsguru\resources\views/profile/edit.blade.php ENDPATH**/ ?>