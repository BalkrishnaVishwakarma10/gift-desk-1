@extends('layouts.app')

@section('page_title', 'Shipment Management')
@section('page_subtitle', 'Track and manage booked and manifested shipments by project')

@push('head')
<style>
    /* ── Table ─────────────────────────────────────── */
    #shipments-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.88rem;
    }
    #shipments-table th {
        padding: 11px 14px;
        background: var(--color-surface-alt);
        border-bottom: 2px solid var(--color-border);
        font-weight: 600;
        font-size: 0.78rem;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: var(--color-muted);
        white-space: nowrap;
    }
    #shipments-table td {
        padding: 12px 14px;
        border-bottom: 1px solid var(--color-border);
        vertical-align: middle;
    }
    #shipments-table tbody tr:hover td {
        background: var(--color-surface-alt);
    }
    #shipments-table tbody tr.row-selected td {
        background: var(--color-brand-soft);
    }
    .row-cb { cursor: pointer; width: 16px; height: 16px; }

    /* ── Status Badge ───────────────────────────────── */
    .status-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 0.75rem;
        font-weight: 600;
        white-space: nowrap;
    }
    .status-booked {
        background: var(--color-brand-soft);
        color: var(--color-brand);
    }
    .status-manifested {
        background: #dcfce7;
        color: #16a34a;
    }

    /* ── AWB Block ──────────────────────────────────── */
    .awb-block {
        font-family: 'IBM Plex Mono', monospace;
        font-size: 0.82rem;
        font-weight: 600;
        color: var(--color-brand);
        letter-spacing: 0.03em;
    }
    .courier-name-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 0.8rem;
        font-weight: 600;
        color: var(--color-text);
        background: var(--color-surface-alt);
        border: 1px solid var(--color-border);
        border-radius: 6px;
        padding: 3px 9px;
    }

    /* ── Row Actions Dropdown ───────────────────────── */
    .row-actions-wrap { position: relative; display: flex; justify-content: flex-end; }
    .dropdown-menu {
        position: absolute;
        top: calc(100% + 4px);
        right: 0;
        z-index: 200;
        background: var(--color-surface);
        border: 1px solid var(--color-border);
        border-radius: 10px;
        box-shadow: 0 8px 24px rgba(0,0,0,.12);
        min-width: 185px;
        overflow: hidden;
        text-align: left;
        display: none;
    }
    .dropdown-menu.is-open { display: block; }
    .dropdown-item {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 10px 14px;
        font-size: 0.85rem;
        color: var(--color-text);
        text-decoration: none;
        transition: background 120ms ease;
        cursor: pointer;
        border: none;
        background: none;
        width: 100%;
        text-align: left;
    }
    .dropdown-item:hover { background: var(--color-surface-alt) !important; }
    .dropdown-item-danger { color: var(--color-danger) !important; }
    .dropdown-item-danger:hover { background: var(--color-danger-soft) !important; color: var(--color-danger) !important; }

    /* ── Bulk Bar ───────────────────────────────────── */
    #bulk-bar {
        position: fixed; bottom: 0; left: 0; right: 0;
        z-index: 40;
        display: flex; align-items: center; gap: 12px;
        padding: 14px 24px;
        background: var(--color-ink);
        transform: translateY(100%);
        transition: transform 240ms cubic-bezier(.4,0,.2,1);
        box-shadow: 0 -4px 24px rgba(16,24,38,.22);
    }
    #bulk-bar.is-visible { transform: translateY(0); }
    #bulk-bar-count { font-size: 0.85rem; font-weight: 600; color: rgba(255,255,255,.85); white-space: nowrap; flex-shrink: 0; }
    .bulk-divider { height: 24px; width: 1px; background: rgba(255,255,255,.14); flex-shrink: 0; }
    .bulk-btn {
        display: inline-flex; align-items: center; gap: 8px;
        padding: 8px 16px; border-radius: 8px;
        font-size: 0.85rem; font-weight: 600;
        border: 1px solid rgba(255,255,255,.14);
        background: rgba(255,255,255,.08); color: #fff;
        cursor: pointer; transition: background 150ms; white-space: nowrap;
    }
    .bulk-btn:hover { background: rgba(255,255,255,.16); }
    .bulk-btn-danger { background: rgba(179,38,30,.25); border-color: rgba(179,38,30,.4); color: #fca5a5; }
    .bulk-btn-danger:hover { background: rgba(179,38,30,.4); }
    #bulk-bar-deselect {
        margin-left: auto; font-size: 0.85rem; color: rgba(255,255,255,.55);
        background: transparent; border: none; cursor: pointer;
        transition: color 120ms; display: flex; align-items: center; gap: 6px;
    }
    #bulk-bar-deselect:hover { color: #fff; }

    /* ── Confirm Modal ──────────────────────────────── */
    .modal-overlay {
        position: fixed; inset: 0;
        background: rgba(0,0,0,.45); z-index: 999;
        display: none; align-items: center; justify-content: center;
    }
    .modal-overlay.is-open { display: flex; }
    .modal-box {
        background: var(--color-surface); border: 1px solid var(--color-border);
        border-radius: 14px; padding: 28px 32px;
        max-width: 420px; width: 90%;
        box-shadow: 0 20px 60px rgba(0,0,0,.2);
    }
    .modal-title { font-size: 1.1rem; font-weight: 700; margin-bottom: 8px; }
    .modal-body { font-size: 0.9rem; color: var(--color-muted); line-height: 1.6; margin-bottom: 22px; }
    .modal-actions { display: flex; gap: 10px; justify-content: flex-end; }

    @keyframes spin { to { transform: rotate(360deg); } }
</style>
@endpush

@section('content')

    {{-- Top Controls --}}
    <div class="card card-pad" style="margin-bottom: 20px;">
        <div style="display: flex; flex-wrap: wrap; align-items: flex-end; gap: 16px;">
            <div style="flex: 1; min-width: 200px; max-width: 320px;">
                <label style="display: flex; flex-direction: column; gap: 4px;">
                    <span class="muted" style="font-size: 0.8rem; font-weight: 600;">Search Order ID</span>
                    <input type="text" id="order-search" placeholder="Search order ID..." style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--color-border); background: var(--color-surface); color: var(--color-text); font-size: 0.9rem; box-sizing: border-box;">
                </label>
            </div>
            <div style="flex: 1; min-width: 250px; max-width: 360px;">
                <label style="display: flex; flex-direction: column; gap: 4px;">
                    <span class="muted" style="font-size: 0.8rem; font-weight: 600;">Select Project</span>
                    <select id="project-selector" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--color-border); background: var(--color-surface); color: var(--color-text); font-size: 0.9rem;">
                        <option value="">-- Choose a project --</option>
                        <option value="all" selected>All Projects</option>
                        @foreach ($projects as $project)
                            <option value="{{ $project->id }}">{{ $project->name }} ({{ $project->code }})</option>
                        @endforeach
                    </select>
                </label>
            </div>
        </div>
    </div>

    {{-- Main Table --}}
    <div id="shipment-module-container" style="display: none;">
        <div class="section-head" style="margin-bottom: 12px;">
            <div>
                <h2 id="project-title" style="margin: 0 0 4px;">Shipments</h2>
                <p id="order-count" class="muted" style="margin: 0; font-size: 0.85rem;">Loading...</p>
            </div>
        </div>

        <div class="card table-wrap" style="position: relative; overflow: visible;">
            {{-- Loading Overlay --}}
            <div id="table-overlay-loader" style="display:none; position:absolute; inset:0; background:rgba(255,255,255,0.7); z-index:10; align-items:center; justify-content:center; border-radius:inherit;">
                <div style="display:flex; flex-direction:column; align-items:center; gap:10px;">
                    <div style="border:3px solid rgba(0,0,0,.08); border-top-color:var(--color-brand); border-radius:50%; width:36px; height:36px; animation:spin 0.7s linear infinite;"></div>
                    <span class="muted" style="font-weight:600; font-size:0.85rem;">Loading shipments...</span>
                </div>
            </div>

            <table id="shipments-table">
                <thead>
                    <tr>
                        <th style="width:44px;"><input type="checkbox" id="select-all" class="row-cb"></th>
                        <th>Order</th>
                        <th>Customer &amp; Delivery</th>
                        <th>Courier &amp; AWB</th>
                        <th>Dimensions / Weight</th>
                        <th>Status</th>
                        <th style="text-align:right; padding-right:16px;">Actions</th>
                    </tr>
                </thead>
                <tbody id="shipments-table-body"></tbody>
            </table>
        </div>
    </div>

    {{-- Empty Placeholder --}}
    <div id="empty-placeholder" class="card card-pad" style="text-align:center; padding:48px 24px;">
        <div style="max-width:320px; margin:0 auto; display:flex; flex-direction:column; align-items:center; gap:14px;">
            <svg width="52" height="52" viewBox="0 0 24 24" fill="none" stroke="var(--color-muted)" stroke-width="1.3">
                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
            </svg>
            <h3 id="empty-title" style="margin:0; font-size:1.1rem;">Select a Project</h3>
            <p id="empty-msg" class="muted" style="margin:0; font-size:0.88rem; line-height:1.6;">
                Choose a project above to view its booked and manifested shipments.
            </p>
        </div>
    </div>

    {{-- Bulk Action Bar --}}
    <div id="bulk-bar">
        <span id="bulk-bar-count">0 selected</span>
        <div class="bulk-divider"></div>
        <button type="button" class="bulk-btn" onclick="exportSelectedCSV()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/></svg>
            Export CSV
        </button>
        <button type="button" class="bulk-btn" onclick="syncBulkTracking()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M23 4v6h-6"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
            Sync Status
        </button>
        <button type="button" class="bulk-btn bulk-btn-danger" onclick="confirmBulkCancel()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
            Cancel Selected
        </button>
        <button type="button" id="bulk-bar-deselect" onclick="clearSelection()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            Deselect All
        </button>
    </div>

    {{-- Cancel Single Modal --}}
    <div class="modal-overlay" id="cancel-modal">
        <div class="modal-box">
            <div class="modal-title">Cancel Shipment?</div>
            <div class="modal-body" id="cancel-modal-body">This will revert the order back to unbooked status.</div>
            <div class="modal-actions">
                <button class="btn" type="button" onclick="closeCancelModal()">Keep Shipment</button>
                <button class="btn btn-danger" type="button" id="cancel-confirm-btn">Yes, Cancel</button>
            </div>
        </div>
    </div>

    {{-- Bulk Cancel Modal --}}
    <div class="modal-overlay" id="bulk-cancel-modal">
        <div class="modal-box">
            <div class="modal-title">Cancel Selected Shipments?</div>
            <div class="modal-body" id="bulk-cancel-modal-body">All selected shipments will be cancelled.</div>
            <div class="modal-actions">
                <button class="btn" type="button" onclick="closeBulkCancelModal()">Go Back</button>
                <button class="btn btn-danger" type="button" id="bulk-cancel-confirm-btn">Yes, Cancel All</button>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {

    let loadedOrders = [];
    let selectedIds  = new Set();

    const projectSelector  = document.getElementById('project-selector');
    const orderSearch      = document.getElementById('order-search');
    const container        = document.getElementById('shipment-module-container');
    const emptyPlaceholder = document.getElementById('empty-placeholder');
    const tableBody        = document.getElementById('shipments-table-body');
    const tableOverlay     = document.getElementById('table-overlay-loader');
    const orderCount       = document.getElementById('order-count');
    const projectTitle     = document.getElementById('project-title');
    const selectAll        = document.getElementById('select-all');
    const bulkBar          = document.getElementById('bulk-bar');
    const bulkCount        = document.getElementById('bulk-bar-count');
    const emptyTitle       = document.getElementById('empty-title');
    const emptyMsg         = document.getElementById('empty-msg');
    const csrfToken        = document.querySelector('meta[name="csrf-token"]').content;

    // ── Load Orders ──────────────────────────────────────
    function loadOrders(projectId, searchQuery = '') {
        container.style.display = 'none';
        emptyPlaceholder.style.display = 'block';
        emptyTitle.textContent = 'Loading…';
        emptyMsg.textContent   = 'Fetching shipments for the selected criteria.';
        tableOverlay.style.display = 'flex';
        selectedIds.clear();
        updateBulkBar();

        fetch(`/api/shipments/booked?project_id=${projectId}&search=${encodeURIComponent(searchQuery)}`, {
            headers: { 'X-CSRF-TOKEN': csrfToken }
        })
        .then(r => r.json())
        .then(orders => {
            loadedOrders = orders;
            tableOverlay.style.display = 'none';

            if (orders.length === 0) {
                emptyTitle.textContent = 'No Shipments Found';
                emptyMsg.textContent   = 'There are no booked or manifested shipments matching your search.';
                emptyPlaceholder.style.display = 'block';
                container.style.display = 'none';
                return;
            }

            emptyPlaceholder.style.display = 'none';
            container.style.display = 'block';
            renderTable();
        })
        .catch(err => {
            tableOverlay.style.display = 'none';
            emptyTitle.textContent = 'Error Loading Shipments';
            emptyMsg.textContent   = 'There was a problem fetching data. Please try again.';
            console.error(err);
        });
    }

    // ── Render Table ─────────────────────────────────────
    function renderTable() {
        tableBody.innerHTML = '';
        orderCount.textContent = `${loadedOrders.length} shipment${loadedOrders.length !== 1 ? 's' : ''} found`;

        loadedOrders.forEach(order => {
            const isManifested = order.shipment_status === 'manifested';
            const statusLabel  = isManifested ? 'Manifested' : 'Booked';
            const statusClass  = isManifested ? 'status-manifested' : 'status-booked';
            const dimText      = (order.length > 0 && order.width > 0 && order.height > 0)
                ? `${order.length} × ${order.width} × ${order.height} cm` : '—';
            const weightText   = order.weight > 0 ? `${order.weight} kg` : '—';
            const cityPin      = [order.city, order.pincode].filter(Boolean).join(', ') || '—';

            const tr = document.createElement('tr');
            tr.id = `order-row-${order.id}`;
            if (selectedIds.has(order.id)) tr.classList.add('row-selected');

            tr.innerHTML = `
                <td>
                    <input type="checkbox" class="row-cb order-cb" data-id="${order.id}"
                        ${selectedIds.has(order.id) ? 'checked' : ''}>
                </td>
                <td>
                    <div style="font-weight:600; font-size:0.9rem;">#${order.order_number}</div>
                    <div class="muted" style="font-size:0.78rem; margin-top:2px;">₹${parseFloat(order.grand_total || 0).toFixed(2)}</div>
                </td>
                <td>
                    <div style="font-weight:600;">${order.customer_name || '—'}</div>
                    <div class="muted" style="font-size:0.8rem; margin-top:2px;">${cityPin}</div>
                </td>
                <td>
                    <div>
                        <span class="courier-name-badge">
                            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="1" y="3" width="15" height="13" rx="1"/><path d="M16 8h4l3 3v5h-7V8Z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                            ${order.courier_name || '—'}
                        </span>
                    </div>
                    ${order.awb_number
                        ? `<div class="awb-block" style="margin-top:5px;">${order.awb_number}</div>`
                        : `<div class="muted" style="font-size:0.78rem; margin-top:5px;">No AWB assigned</div>`
                    }
                </td>
                <td>
                    <div style="font-size:0.82rem;">${dimText}</div>
                    <div class="muted" style="font-size:0.78rem; margin-top:2px;">${weightText}</div>
                </td>
                <td>
                    <span class="status-badge ${statusClass}">
                        <svg width="8" height="8" viewBox="0 0 8 8" fill="currentColor"><circle cx="4" cy="4" r="4"/></svg>
                        ${statusLabel}
                    </span>
                </td>
                <td>
                    <div class="row-actions-wrap">
                        <button type="button"
                            style="padding:6px 12px; font-weight:bold; border-radius:6px; cursor:pointer; background:var(--color-surface); border:1px solid var(--color-border); color:var(--color-text); line-height:1; font-size:1rem;"
                            onclick="toggleOptionsDropdown(event, ${order.id})">
                            •••
                        </button>
                        <div id="options-menu-${order.id}" class="dropdown-menu">
                            <a class="dropdown-item" href="/orders/${order.id}">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                View Order
                            </a>
                            ${order.awb_number && order.tracking_url ? `
                            <a class="dropdown-item" href="${order.tracking_url}" target="_blank">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/><path d="M2 12h20"/></svg>
                                Track Shipment
                            </a>
                            ` : ''}
                            ${order.awb_number && (order.shipment_status === 'manifested' || order.shipment_status === 'in_transit') ? `
                            <button type="button" class="dropdown-item" onclick="syncTrackingStatus(${order.id})">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M23 4v6h-6"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
                                Sync Status
                            </button>
                            ` : ''}
                            ${!isManifested ? `
                            <button type="button" class="dropdown-item dropdown-item-danger" onclick="cancelShipment(${order.id})">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                                Cancel Shipment
                            </button>
                            ` : ''}
                        </div>
                    </div>
                </td>
            `;
            tableBody.appendChild(tr);
        });

        // Attach checkbox listeners
        document.querySelectorAll('.order-cb').forEach(cb => {
            cb.addEventListener('change', function () {
                const id = parseInt(this.dataset.id);
                const tr = document.getElementById(`order-row-${id}`);
                if (this.checked) {
                    selectedIds.add(id);
                    tr?.classList.add('row-selected');
                } else {
                    selectedIds.delete(id);
                    tr?.classList.remove('row-selected');
                }
                updateBulkBar();
                updateSelectAll();
            });
        });
    }

    // ── Select All ───────────────────────────────────────
    selectAll.addEventListener('change', function () {
        document.querySelectorAll('.order-cb').forEach(cb => {
            const id = parseInt(cb.dataset.id);
            cb.checked = this.checked;
            const tr = document.getElementById(`order-row-${id}`);
            if (this.checked) { selectedIds.add(id); tr?.classList.add('row-selected'); }
            else               { selectedIds.delete(id); tr?.classList.remove('row-selected'); }
        });
        updateBulkBar();
    });

    function updateSelectAll() {
        const total = document.querySelectorAll('.order-cb').length;
        selectAll.checked = total > 0 && selectedIds.size === total;
        selectAll.indeterminate = selectedIds.size > 0 && selectedIds.size < total;
    }

    function updateBulkBar() {
        if (selectedIds.size > 0) {
            bulkBar.classList.add('is-visible');
            bulkCount.textContent = `${selectedIds.size} selected`;
        } else {
            bulkBar.classList.remove('is-visible');
        }
    }

    window.clearSelection = function () {
        selectedIds.clear();
        document.querySelectorAll('.order-cb').forEach(cb => cb.checked = false);
        selectAll.checked = false;
        document.querySelectorAll('tr.row-selected').forEach(tr => tr.classList.remove('row-selected'));
        updateBulkBar();
    };

    // ── Project Selector ─────────────────────────────────
    projectSelector.addEventListener('change', function () {
        const pid = this.value;
        const search = orderSearch.value.trim();
        if (pid || search) {
            projectTitle.textContent = this.options[this.selectedIndex].text || 'All Projects';
            loadOrders(pid, search);
        } else {
            container.style.display = 'none';
            emptyPlaceholder.style.display = 'block';
            emptyTitle.textContent = 'Select a Project';
            emptyMsg.textContent   = 'Choose a project above to view its booked and manifested shipments.';
        }
    });

    // ── Order Search ─────────────────────────────────────
    orderSearch.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            triggerSearch();
        }
    });
    orderSearch.addEventListener('change', triggerSearch);

    function triggerSearch() {
        const pid = projectSelector.value;
        const search = orderSearch.value.trim();
        if (pid || search) {
            projectTitle.textContent = projectSelector.options[projectSelector.selectedIndex].text || 'Search Results';
            loadOrders(pid, search);
        } else {
            container.style.display = 'none';
            emptyPlaceholder.style.display = 'block';
            emptyTitle.textContent = 'Select a Project';
            emptyMsg.textContent   = 'Choose a project above to view its booked and manifested shipments.';
        }
    }

    // ── Row Dropdown ─────────────────────────────────────
    window.toggleOptionsDropdown = function (event, orderId) {
        event.stopPropagation();
        const menu   = document.getElementById(`options-menu-${orderId}`);
        const isOpen = menu.classList.contains('is-open');
        document.querySelectorAll('.dropdown-menu.is-open').forEach(m => m.classList.remove('is-open'));
        if (!isOpen) menu.classList.add('is-open');
    };
    document.addEventListener('click', function () {
        document.querySelectorAll('.dropdown-menu.is-open').forEach(m => m.classList.remove('is-open'));
    });

    // ── Cancel Single ────────────────────────────────────
    window.cancelShipment = function (orderId) {
        const order = loadedOrders.find(o => o.id === orderId);
        document.getElementById('cancel-modal-body').textContent =
            `Cancel shipment for Order #${order?.order_number}? The order will revert to unbooked status.`;
        document.getElementById('cancel-confirm-btn').onclick = function () {
            doCancel([orderId]);
            closeCancelModal();
        };
        document.getElementById('cancel-modal').classList.add('is-open');
    };
    window.closeCancelModal = function () {
        document.getElementById('cancel-modal').classList.remove('is-open');
    };

    // ── Bulk Cancel ──────────────────────────────────────
    window.confirmBulkCancel = function () {
        if (selectedIds.size === 0) return;
        document.getElementById('bulk-cancel-modal-body').textContent =
            `Cancel ${selectedIds.size} selected shipment(s)? All will revert to unbooked status.`;
        document.getElementById('bulk-cancel-confirm-btn').onclick = function () {
            doCancel(Array.from(selectedIds));
            closeBulkCancelModal();
        };
        document.getElementById('bulk-cancel-modal').classList.add('is-open');
    };
    window.closeBulkCancelModal = function () {
        document.getElementById('bulk-cancel-modal').classList.remove('is-open');
    };

    function doCancel(orderIds) {
        tableOverlay.style.display = 'flex';
        const promises = orderIds.map(id =>
            fetch('/api/shipments/cancel', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: JSON.stringify({ order_id: id })
            }).then(r => r.json())
        );

        Promise.all(promises).then(results => {
            tableOverlay.style.display = 'none';
            const cancelled = results.filter(r => r.success).length;
            loadedOrders = loadedOrders.filter(o => !orderIds.includes(o.id));
            selectedIds.clear();
            updateBulkBar();
            if (loadedOrders.length === 0) {
                container.style.display = 'none';
                emptyTitle.textContent = 'No Shipments Found';
                emptyMsg.textContent   = 'There are no booked or manifested shipments for this project.';
                emptyPlaceholder.style.display = 'block';
            } else {
                renderTable();
            }
            alert(`${cancelled} shipment(s) cancelled successfully.`);
        }).catch(err => {
            tableOverlay.style.display = 'none';
            console.error(err);
            alert('Failed to cancel shipment(s). Please try again.');
        });
    }

    // ── Export CSV ───────────────────────────────────────
    window.exportSelectedCSV = function () {
        const toExport = selectedIds.size > 0
            ? loadedOrders.filter(o => selectedIds.has(o.id))
            : loadedOrders;

        const headers = ['Order Number','Customer Name','City','Pincode','Courier','AWB Number','Status','Weight (kg)','L×W×H (cm)','Total (₹)'];
        const rows = toExport.map(o => [
            o.order_number, o.customer_name, o.city, o.pincode,
            o.courier_name, o.awb_number, o.shipment_status, o.weight,
            `${o.length}×${o.width}×${o.height}`,
            parseFloat(o.grand_total || 0).toFixed(2)
        ]);

        const csv = [headers, ...rows]
            .map(r => r.map(v => `"${(v ?? '').toString().replace(/"/g, '""')}"`).join(','))
            .join('\n');

        const blob = new Blob([csv], { type: 'text/csv' });
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = `shipments_export_${Date.now()}.csv`;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    };

    // ── Sync Tracking Status ─────────────────────────────
    window.syncTrackingStatus = function (orderId) {
        tableOverlay.style.display = 'flex';
        fetch('/api/shipments/sync-tracking', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
            body: JSON.stringify({ order_id: orderId })
        })
        .then(r => r.json())
        .then(result => {
            tableOverlay.style.display = 'none';
            if (result.success && result.results && result.results.length > 0) {
                const res = result.results[0];
                window.customConfirm({
                    title: 'Status Refreshed',
                    message: `Order #${res.order_number} tracking synced. New Status: ${res.status}`,
                    alertOnly: true,
                    confirmText: 'OK'
                }, function() {
                    const search = orderSearch.value.trim();
                    loadOrders(projectSelector.value, search);
                });
            } else {
                window.customConfirm({
                    title: 'Sync Failed',
                    message: 'Failed to sync tracking status: ' + (result.message || 'Unknown error'),
                    alertOnly: true,
                    confirmText: 'OK',
                    isDanger: true
                });
            }
        })
        .catch(err => {
            tableOverlay.style.display = 'none';
            console.error(err);
            window.customConfirm({
                title: 'Error',
                message: 'Failed to sync tracking status. Please try again.',
                alertOnly: true,
                confirmText: 'OK',
                isDanger: true
            });
        });
    };

    window.syncBulkTracking = function () {
        if (selectedIds.size === 0) return;
        tableOverlay.style.display = 'flex';
        fetch('/api/shipments/sync-tracking', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
            body: JSON.stringify({ order_ids: Array.from(selectedIds) })
        })
        .then(r => r.json())
        .then(result => {
            tableOverlay.style.display = 'none';
            if (result.success && result.results) {
                window.customConfirm({
                    title: 'Sync Complete',
                    message: `Successfully checked live tracking for ${result.results.length} shipments.`,
                    alertOnly: true,
                    confirmText: 'OK'
                }, function() {
                    selectedIds.clear();
                    updateBulkBar();
                    const search = orderSearch.value.trim();
                    loadOrders(projectSelector.value, search);
                });
            } else {
                window.customConfirm({
                    title: 'Sync Failed',
                    message: 'Failed to sync tracking status: ' + (result.message || 'Unknown error'),
                    alertOnly: true,
                    confirmText: 'OK',
                    isDanger: true
                });
            }
        })
        .catch(err => {
            tableOverlay.style.display = 'none';
            console.error(err);
            window.customConfirm({
                title: 'Error',
                message: 'Failed to sync tracking status. Please try again.',
                alertOnly: true,
                confirmText: 'OK',
                isDanger: true
            });
        });
    };

    // Trigger initial load for "All Projects"
    projectTitle.textContent = 'All Projects';
    loadOrders('all');
    updateBulkBar();
});
</script>
@endpush

