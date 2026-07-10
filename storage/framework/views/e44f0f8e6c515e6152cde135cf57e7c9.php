<?php $__env->startSection('page_title', 'Orders'); ?>
<?php $__env->startSection('page_subtitle', 'Search, import, and manage every order'); ?>

<?php $__env->startSection('page_actions'); ?>
    <a class="btn btn-primary" href="<?php echo e(route('orders.create')); ?>">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
        Create Order
    </a>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('head'); ?>
<style type="text/tailwindcss">
    @layer components {
        /* ── Bulk action bar ───────────────────────────── */
        #bulk-bar {
            @apply fixed bottom-0 left-0 right-0 z-40 flex items-center gap-3 px-6 py-4;
            background: var(--color-ink);
            transform: translateY(100%);
            transition: transform 240ms cubic-bezier(.4,0,.2,1);
            box-shadow: 0 -4px 24px rgba(16,24,38,.22);
        }
        #bulk-bar.is-visible { transform: translateY(0); }
        #bulk-bar-count {
            @apply text-sm font-semibold shrink-0;
            color: rgba(255,255,255,.85);
        }
        #bulk-bar .bulk-divider {
            @apply h-6 w-px shrink-0;
            background: rgba(255,255,255,.14);
        }
        .bulk-btn {
            @apply inline-flex items-center gap-2 px-3.5 py-2 rounded-lg text-sm font-medium border cursor-pointer;
            background: rgba(255,255,255,.08);
            border-color: rgba(255,255,255,.14);
            color: #fff;
            transition: background 140ms ease;
        }
        .bulk-btn:hover { background: rgba(255,255,255,.16); }
        .bulk-btn-danger {
            background: rgba(179,38,30,.25);
            border-color: rgba(179,38,30,.4);
            color: #fca5a5;
        }
        .bulk-btn-danger:hover { background: rgba(179,38,30,.4); }
        #bulk-bar-cancel {
            @apply ml-auto inline-flex items-center gap-1.5 text-sm cursor-pointer;
            color: rgba(255,255,255,.55);
            background: transparent;
            border: none;
            transition: color 120ms ease;
        }
        #bulk-bar-cancel:hover { color: #fff; }

        /* ── Checkboxes ────────────────────────────────── */
        .order-cb {
            @apply w-4 h-4 rounded cursor-pointer;
            accent-color: var(--color-brand);
        }
        tr.is-selected { background: var(--color-brand-soft); }

        /* ── Filter bar enhancements ───────────────────── */
        .filter-active-pill {
            @apply inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium;
            background: var(--color-brand-soft);
            color: var(--color-brand-strong);
        }
    }
</style>
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>

    
    <?php
        $flashMsg = match(session('status')) {
            'bulk-orders-deleted'    => ['🗑 ' . session('bulk_count', '') . ' order(s) deleted.', 'warning'],
            'bulk-labels-generated'  => ['🏷 Shipping labels generated for ' . session('bulk_count', '') . ' order(s).', 'success'],
            'bulk-shipment-created'  => ['🚚 Shipment created for ' . session('bulk_count', '') . ' order(s).', 'success'],
            'bulk-labels-downloaded' => ['⬇ Labels downloaded for ' . session('bulk_count', '') . ' order(s).', 'success'],
            'bulk-labels-printed'    => ['🖨 Labels sent to print for ' . session('bulk_count', '') . ' order(s).', 'success'],
            'orders-deleted'         => ['🗑 Order deleted.', 'warning'],
            'order-created'          => ['✅ Order created.', 'success'],
            'order-updated'          => ['✅ Order updated.', 'success'],
            'orders-imported'        => ['✅ Orders imported successfully.', 'success'],
            default                  => null,
        };
    ?>
    <?php if($flashMsg): ?>
        <?php [$msg, $type] = $flashMsg; ?>
        <div class="flash" style="
            margin-bottom:18px;
            <?php echo e($type === 'success' ? 'background:var(--color-brand-soft);color:var(--color-brand-strong);border-color:#b3d9c5;' : ''); ?>

            <?php echo e($type === 'warning' ? 'background:var(--color-warning-soft);color:var(--color-warning);border-color:#f0d08a;' : ''); ?>

        "><?php echo e($msg); ?></div>
    <?php endif; ?>

    
    <div class="card card-pad" style="margin-bottom:18px;">
        <form method="GET" action="<?php echo e(route('orders.index')); ?>" id="filter-form">
            <div class="grid grid-4" style="align-items:end; gap:14px;">
                
                <label>
                    <span>Search</span>
                    <div style="position:relative;">
                        <svg style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--color-muted);pointer-events:none;" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                        <input type="text" name="search" value="<?php echo e(request('search')); ?>" placeholder="Order #, customer name, email…" style="padding-left:36px;">
                    </div>
                </label>

                
                <label>
                    <span>Project</span>
                    <select name="project_name">
                        <option value="">All projects</option>
                        <?php $__currentLoopData = $projects; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $project): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($project->name); ?>"
                                <?php echo e(request('project_name') === $project->name ? 'selected' : ''); ?>>
                                <?php echo e($project->name); ?>

                            </option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </label>

                
                <label>
                    <span>Order Status</span>
                    <select name="status">
                        <option value="">All statuses</option>
                        <option value="pending"   <?php echo e(request('status') === 'pending'   ? 'selected' : ''); ?>>Pending</option>
                        <option value="confirmed" <?php echo e(request('status') === 'confirmed' ? 'selected' : ''); ?>>Confirmed</option>
                        <option value="completed" <?php echo e(request('status') === 'completed' ? 'selected' : ''); ?>>Completed</option>
                        <option value="cancelled" <?php echo e(request('status') === 'cancelled' ? 'selected' : ''); ?>>Cancelled</option>
                    </select>
                </label>

                
                <label>
                    <span>Packaging Status</span>
                    <select name="packaging_status">
                        <option value="">All packaging</option>
                        <option value="pending"          <?php echo e(request('packaging_status') === 'pending'          ? 'selected' : ''); ?>>Pending</option>
                        <option value="ready_for_packing"<?php echo e(request('packaging_status') === 'ready_for_packing'? 'selected' : ''); ?>>Ready for Packing</option>
                        <option value="packed"           <?php echo e(request('packaging_status') === 'packed'           ? 'selected' : ''); ?>>Packed</option>
                        <option value="shipped"          <?php echo e(request('packaging_status') === 'shipped'          ? 'selected' : ''); ?>>Shipped</option>
                    </select>
                </label>
            </div>

            
            <div style="display:flex;align-items:center;justify-content:space-between;margin-top:12px;flex-wrap:wrap;gap:8px;">
                <div style="display:flex;flex-wrap:wrap;gap:6px;">
                    <?php if(request('search')): ?>
                        <span class="filter-active-pill">Search: <?php echo e(request('search')); ?></span>
                    <?php endif; ?>
                    <?php if(request('project_name')): ?>
                        <span class="filter-active-pill">Project: <?php echo e(request('project_name')); ?></span>
                    <?php endif; ?>
                    <?php if(request('status')): ?>
                        <span class="filter-active-pill">Status: <?php echo e(request('status')); ?></span>
                    <?php endif; ?>
                    <?php if(request('packaging_status')): ?>
                        <span class="filter-active-pill">Packaging: <?php echo e(str_replace('_',' ',request('packaging_status'))); ?></span>
                    <?php endif; ?>
                </div>
                <div class="toolbar">
                    <button class="btn btn-primary" type="submit">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
                        Filter
                    </button>
                    <a class="btn" href="<?php echo e(route('orders.index')); ?>">Reset</a>
                </div>
            </div>
        </form>
    </div>

    
    <section class="grid grid-2" style="margin-bottom:18px;">
        <div class="card card-pad">
            <div class="section-head" style="margin:0 0 14px;">
                <div><h2>Bulk Import CSV</h2><p>Upload a CSV file with the order columns.</p></div>
            </div>
            <form method="POST" action="<?php echo e(route('orders.import')); ?>" enctype="multipart/form-data" class="form-grid">
                <?php echo csrf_field(); ?>
                <label>
                    <span>Project</span>
                    <select name="project_id" required>
                        <option value="">— select project —</option>
                        <?php $__currentLoopData = $projects; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $project): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($project->id); ?>" <?php echo e(old('project_id') == $project->id ? 'selected' : ''); ?>>
                                <?php echo e($project->name); ?>

                            </option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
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
            <div class="section-head" style="margin:0 0 14px;">
                <div><h2>Packaging Flow</h2><p>Orders move in one direction only.</p></div>
            </div>
            <div style="display:flex;flex-direction:column;gap:10px;">
                <?php $__currentLoopData = ['pending'=>['Pending','badge-warning'],'ready_for_packing'=>['Ready for Packing','badge-warning'],'packed'=>['Packed','badge-success'],'shipped'=>['Shipped','badge-info']]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $val=>[$label,$cls]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div style="display:flex;align-items:center;gap:10px;">
                        <span class="badge <?php echo e($cls); ?>"><?php echo e($label); ?></span>
                        <?php if($val !== 'shipped'): ?>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="var(--color-muted)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12l7 7 7-7"/></svg>
                        <?php endif; ?>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        </div>
    </section>

    
    <div class="section-head">
        <div>
            <h2>Order List</h2>
            <p><?php echo e($orders->total()); ?> records found</p>
        </div>
        <div id="select-info" style="display:none; font-size:.88rem; color:var(--color-muted);">
            <span id="selected-count">0</span> selected
        </div>
    </div>

    
    <form method="POST" action="<?php echo e(route('orders.bulk-action')); ?>" id="bulk-form">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="bulk_action" id="bulk-action-input" value="">

        <div class="card table-wrap">
            <table id="orders-table">
                <thead>
                <tr>
                    <th style="width:44px;">
                        <input type="checkbox" class="order-cb" id="select-all" title="Select all on this page">
                    </th>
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
                    <?php
                        $pkgCls = match($order->packaging_status) {
                            'packed'            => 'badge-success',
                            'shipped'           => 'badge-info',
                            'ready_for_packing' => 'badge-warning',
                            default             => 'badge-warning',
                        };
                    ?>
                    <tr data-id="<?php echo e($order->id); ?>">
                        <td>
                            <input type="checkbox" class="order-cb row-cb" name="ids[]" value="<?php echo e($order->id); ?>">
                        </td>
                        <td>
                            <strong style="font-family:'IBM Plex Mono',monospace; font-size:.88rem;"><?php echo e($order->order_number); ?></strong>
                            <div class="muted" style="font-size:.8rem;"><?php echo e(optional($order->order_date)->format('d M Y')); ?></div>
                        </td>
                        <td>
                            <div><?php echo e($order->customer_name); ?></div>
                            <div class="muted" style="font-size:.82rem;"><?php echo e($order->customer_email ?: '—'); ?></div>
                        </td>
                        <td><?php echo e(optional($order->project)->name ?? '—'); ?></td>
                        <td>
                            <span class="badge"><?php echo e(ucfirst($order->status)); ?></span>
                        </td>
                        <td>
                            <span class="badge <?php echo e($pkgCls); ?>"><?php echo e(str_replace('_', ' ', $order->packaging_status)); ?></span>
                        </td>
                        <td style="font-family:'IBM Plex Mono',monospace; font-size:.88rem;">
                            ₹<?php echo e(number_format((float) $order->grand_total, 2)); ?>

                        </td>
                        <td>
                            <div class="toolbar">
                                <a class="btn" href="<?php echo e(route('orders.edit', $order)); ?>">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5Z"/></svg>
                                    Edit
                                </a>
                                <form method="POST" action="<?php echo e(route('orders.destroy', $order)); ?>"
                                      onsubmit="return confirm('Delete order <?php echo e($order->order_number); ?>?')">
                                    <?php echo csrf_field(); ?>
                                    <?php echo method_field('DELETE'); ?>
                                    <button class="btn btn-danger" type="submit">
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg>
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="8"><div class="empty">No orders found. Try adjusting your filters.</div></td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </form>

    <div style="margin-top:16px;"><?php echo e($orders->links()); ?></div>

    
    <div id="bulk-bar" role="toolbar" aria-label="Bulk actions">
        <span id="bulk-bar-count">0 orders selected</span>
        <div class="bulk-divider"></div>

        <button type="button" class="bulk-btn" onclick="submitBulk('create_shipment')">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13" rx="1"/><path d="M16 8h4l3 3v5h-7V8Z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
            Create Shipment
        </button>

        <button type="button" class="bulk-btn" onclick="submitBulk('generate_labels')">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82Z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>
            Generate Labels
        </button>

        <button type="button" class="bulk-btn" onclick="submitBulk('download_labels')">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
            Download Labels
        </button>

        <button type="button" class="bulk-btn" onclick="submitBulk('print_labels')">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 14h12v8H6z"/></svg>
            Print Labels
        </button>

        <div class="bulk-divider"></div>

        <button type="button" class="bulk-btn bulk-btn-danger" onclick="submitBulk('delete', true)">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg>
            Delete Orders
        </button>

        <button type="button" id="bulk-bar-cancel" onclick="clearSelection()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
            Cancel
        </button>
    </div>

<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
<script>
(function () {
    const selectAll   = document.getElementById('select-all');
    const bulkBar     = document.getElementById('bulk-bar');
    const bulkCount   = document.getElementById('bulk-bar-count');
    const selectInfo  = document.getElementById('select-info');
    const selectedCnt = document.getElementById('selected-count');
    const bulkForm    = document.getElementById('bulk-form');
    const actionInput = document.getElementById('bulk-action-input');

    function getChecked() {
        return [...document.querySelectorAll('.row-cb:checked')];
    }

    function updateBar() {
        const checked = getChecked();
        const n = checked.length;

        // Bulk bar
        if (n > 0) {
            bulkBar.classList.add('is-visible');
            bulkCount.textContent = n + ' order' + (n !== 1 ? 's' : '') + ' selected';
        } else {
            bulkBar.classList.remove('is-visible');
        }

        // Info above table
        selectInfo.style.display = n > 0 ? '' : 'none';
        selectedCnt.textContent = n;

        // Row highlight
        document.querySelectorAll('.row-cb').forEach(cb => {
            cb.closest('tr').classList.toggle('is-selected', cb.checked);
        });

        // Select-all indeterminate state
        const total = document.querySelectorAll('.row-cb').length;
        selectAll.indeterminate = n > 0 && n < total;
        selectAll.checked = total > 0 && n === total;
    }

    // Select-all toggle
    selectAll.addEventListener('change', function () {
        document.querySelectorAll('.row-cb').forEach(cb => cb.checked = this.checked);
        updateBar();
    });

    // Individual checkboxes
    document.querySelectorAll('.row-cb').forEach(cb => {
        cb.addEventListener('change', updateBar);
    });

    // Submit bulk action
    window.submitBulk = function (action, confirmNeeded = false) {
        const checked = getChecked();
        if (checked.length === 0) return;

        if (confirmNeeded) {
            if (!confirm(`Delete ${checked.length} order(s)? This cannot be undone.`)) return;
        }

        actionInput.value = action;
        bulkForm.submit();
    };

    // Clear selection
    window.clearSelection = function () {
        document.querySelectorAll('.row-cb').forEach(cb => cb.checked = false);
        selectAll.checked = false;
        updateBar();
    };

    // Add some bottom padding to page when bulk bar is visible so content isn't hidden
    const observer = new MutationObserver(() => {
        document.body.style.paddingBottom = bulkBar.classList.contains('is-visible') ? '80px' : '';
    });
    observer.observe(bulkBar, { attributes: true, attributeFilter: ['class'] });
})();
</script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Dell Inspiron\OneDrive\Documents\Plantsguru\resources\views/orders/index.blade.php ENDPATH**/ ?>