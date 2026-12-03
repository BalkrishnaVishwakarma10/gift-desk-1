@php
    $activeProjectIdStr = isset($activeProject) && $activeProject ? (string) $activeProject->id : null;

    $exportDropdowns = [
        [
            'id' => 'export-ms-projects',
            'label' => 'Projects',
            'name' => 'project_ids[]',
            'placeholder' => 'All Projects',
            'searchable' => true,
            'fullWidth' => false,
            'openUpward' => false,
            'requireOne' => false,
            'options' => collect($exportProjects ?? [])->map(fn ($p) => [
                'value' => (string) $p->id,
                'label' => $p->name,
                'checked' => $activeProjectIdStr !== null && (string) $p->id === $activeProjectIdStr,
            ])->all(),
        ],
        [
            'id' => 'export-ms-shipments',
            'label' => 'Shipment Status',
            'name' => 'shipment_statuses[]',
            'placeholder' => 'All Shipment Statuses',
            'searchable' => false,
            'fullWidth' => false,
            'openUpward' => false,
            'requireOne' => false,
            'options' => [
                ['value' => 'not_booked', 'label' => 'Pending', 'checked' => false],
                ['value' => 'booked', 'label' => 'Booked', 'checked' => false],
                ['value' => 'manifest_pending', 'label' => 'Manifest Pending', 'checked' => false],
                ['value' => 'manifested', 'label' => 'Manifested', 'checked' => false],
                ['value' => 'in_transit', 'label' => 'In Transit', 'checked' => false],
                ['value' => 'ofd', 'label' => 'Out for Delivery', 'checked' => false],
                ['value' => 'ndr', 'label' => 'NDR (Non-Delivery Report)', 'checked' => false],
                ['value' => 'delivered', 'label' => 'Delivered', 'checked' => false],
                ['value' => 'rto', 'label' => 'RTO', 'checked' => false],
                ['value' => 'cancelled', 'label' => 'Cancelled', 'checked' => false],
                ['value' => 'no_movement', 'label' => 'No Movement', 'checked' => false],
            ],
        ],
        [
            'id' => 'export-ms-order-statuses',
            'label' => 'Order Status',
            'name' => 'order_statuses[]',
            'placeholder' => 'All Order Statuses',
            'searchable' => false,
            'fullWidth' => false,
            'openUpward' => false,
            'requireOne' => false,
            'options' => [
                ['value' => 'pending', 'label' => 'Pending', 'checked' => false],
                ['value' => 'processing', 'label' => 'Processing', 'checked' => false],
                ['value' => 'confirmed', 'label' => 'Confirmed', 'checked' => false],
                ['value' => 'completed', 'label' => 'Completed', 'checked' => false],
                ['value' => 'cancelled', 'label' => 'Cancelled', 'checked' => false],
            ],
        ],
        [
            'id' => 'export-ms-labels',
            'label' => 'Label Status',
            'name' => 'printing_statuses[]',
            'placeholder' => 'All Label Statuses',
            'searchable' => false,
            'fullWidth' => false,
            'openUpward' => false,
            'requireOne' => false,
            'options' => [
                ['value' => 'not_printed', 'label' => 'Not Printed', 'checked' => false],
                ['value' => 'generated', 'label' => 'Generated', 'checked' => false],
                ['value' => 'downloaded', 'label' => 'Downloaded', 'checked' => false],
                ['value' => 'printed', 'label' => 'Printed', 'checked' => false],
            ],
        ],
        [
            'id' => 'export-ms-couriers',
            'label' => 'Courier Partner',
            'name' => 'courier_partners[]',
            'placeholder' => 'All Couriers',
            'searchable' => false,
            'fullWidth' => false,
            'openUpward' => false,
            'requireOne' => false,
            'options' => collect($exportCouriers ?? ['Bluedart', 'Shipmozo', 'Shree Maruti'])->map(fn ($c) => [
                'value' => (string) $c,
                'label' => (string) $c,
                'checked' => false,
            ])->all(),
        ],
        [
            'id' => 'export-ms-zones',
            'label' => 'Zones',
            'name' => 'zones[]',
            'placeholder' => 'All Zones',
            'searchable' => false,
            'fullWidth' => false,
            'openUpward' => false,
            'requireOne' => false,
            'options' => collect($exportZones ?? ['North', 'South', 'East', 'West', 'North East'])->map(fn ($z) => [
                'value' => (string) $z,
                'label' => (string) $z,
                'checked' => false,
            ])->all(),
        ],
        [
            'id' => 'export-ms-columns',
            'label' => 'Report Columns',
            'name' => 'columns[]',
            'placeholder' => 'Select Columns',
            'searchable' => true,
            'fullWidth' => true,
            'openUpward' => true,
            'requireOne' => true,
            'options' => collect($exportColumns ?? [])->map(fn ($label, $key) => [
                'value' => (string) $key,
                'label' => (string) $label,
                'checked' => true,
            ])->values()->all(),
        ],
    ];
@endphp

<style>
    .export-ms {
        position: relative;
        width: 100%;
    }
    .export-ms-trigger {
        width: 100%;
        height: 36px;
        padding: 0 30px 0 10px;
        border-radius: 8px;
        border: 1px solid var(--color-border);
        background: var(--color-surface);
        color: var(--color-text);
        font-size: 0.84rem;
        font-family: inherit;
        text-align: left;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
        position: relative;
        transition: border-color 140ms ease, box-shadow 140ms ease;
    }
    .export-ms-trigger:hover,
    .export-ms.is-open .export-ms-trigger {
        border-color: var(--color-brand);
    }
    .export-ms-trigger-text {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .export-ms-chevron {
        position: absolute;
        right: 10px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--color-muted);
        pointer-events: none;
        transition: transform 150ms ease;
    }
    .export-ms.is-open .export-ms-chevron {
        transform: translateY(-50%) rotate(180deg);
    }
    .export-ms-menu {
        display: none;
        position: absolute;
        left: 0;
        right: 0;
        top: calc(100% + 4px);
        z-index: 100050;
        background: var(--color-surface);
        border: 1px solid var(--color-border);
        border-radius: 10px;
        box-shadow: 0 12px 28px rgba(15, 23, 42, 0.16);
        padding: 8px;
    }
    .export-ms-menu.is-upward {
        top: auto;
        bottom: calc(100% + 4px);
    }
    .export-ms.is-open .export-ms-menu {
        display: block;
    }
    .export-ms-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 4px 4px 6px;
        border-bottom: 1px solid var(--color-border);
        margin-bottom: 6px;
        font-size: 0.78rem;
    }
    .export-ms-search {
        width: 100%;
        height: 28px;
        padding: 0 8px;
        margin-bottom: 6px;
        border-radius: 6px;
        border: 1px solid var(--color-border);
        background: var(--color-surface-alt);
        color: var(--color-text);
        font-size: 0.78rem;
        box-sizing: border-box;
    }
    .export-ms-list {
        max-height: 175px;
        overflow-y: auto;
        display: flex;
        flex-direction: column;
        gap: 2px;
    }
    .export-ms-option {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 4px 6px;
        border-radius: 6px;
        font-size: 0.81rem;
        color: var(--color-text);
        cursor: pointer;
        user-select: none;
    }
    .export-ms-option:hover {
        background: var(--color-surface-alt);
    }
    .export-ms-option input[type="checkbox"] {
        accent-color: var(--color-brand);
        width: 14px;
        height: 14px;
        cursor: pointer;
        flex-shrink: 0;
    }
</style>

{{-- Global Export Report Modal --}}
<div id="export-orders-modal" style="
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(15, 23, 42, 0.45);
    backdrop-filter: blur(5px);
    -webkit-backdrop-filter: blur(5px);
    z-index: 99999;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transition: opacity 200ms ease;
    padding: 16px;
">
    <div class="export-card" style="
        background: var(--color-surface);
        border: 1px solid var(--color-border);
        border-radius: 20px;
        box-shadow: 0 20px 50px rgba(15, 23, 42, 0.18);
        width: 100%;
        max-width: 680px;
        padding: 24px 26px;
        transform: scale(0.95);
        transition: transform 200ms cubic-bezier(0.34, 1.56, 0.64, 1);
    ">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
            <div>
                <h2 style="font-size:1.25rem; font-weight:700; color:var(--color-text); margin:0;">Export Orders Report</h2>
                <p style="font-size:0.84rem; color:var(--color-muted); margin:4px 0 0;">
                    Choose multiple options across filters and columns to generate a customised CSV report.
                </p>
            </div>
            <button type="button" onclick="closeExportModal()" style="background:none; border:none; color:var(--color-muted); cursor:pointer; padding:4px;" aria-label="Close">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>

        <form method="POST" action="{{ route('orders.export-report') }}" id="export-report-form" style="margin-top:16px;">
            @csrf
            <div style="display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:14px; margin-bottom:18px;">
                <label style="display:flex; flex-direction:column; gap:5px;">
                    <span style="font-size:0.78rem; font-weight:600; color:var(--color-muted);">Start Date</span>
                    <input type="date" name="start_date" id="export-start-date" style="width:100%; height:36px; padding:0 10px; border-radius:8px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text); font-size:0.84rem;">
                </label>
                <label style="display:flex; flex-direction:column; gap:5px;">
                    <span style="font-size:0.78rem; font-weight:600; color:var(--color-muted);">End Date</span>
                    <input type="date" name="end_date" id="export-end-date" style="width:100%; height:36px; padding:0 10px; border-radius:8px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text); font-size:0.84rem;">
                </label>

                @foreach($exportDropdowns as $dd)
                    <div style="display:flex; flex-direction:column; gap:5px; {{ $dd['fullWidth'] ? 'grid-column: 1 / -1;' : '' }}">
                        <span style="font-size:0.78rem; font-weight:600; color:var(--color-muted);">{{ $dd['label'] }}</span>
                        <div class="export-ms"
                             id="{{ $dd['id'] }}"
                             data-placeholder="{{ $dd['placeholder'] }}"
                             data-require-one="{{ $dd['requireOne'] ? '1' : '0' }}">
                            <button type="button" class="export-ms-trigger" onclick="toggleExportMs(this)">
                                <span class="export-ms-trigger-text">{{ $dd['placeholder'] }}</span>
                                <svg class="export-ms-chevron" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
                            </button>
                            <div class="export-ms-menu {{ $dd['openUpward'] ? 'is-upward' : '' }}">
                                <div class="export-ms-head">
                                    <label style="display:inline-flex; align-items:center; gap:6px; cursor:pointer; font-weight:600; color:var(--color-text);">
                                        <input type="checkbox" class="export-ms-select-all" onchange="toggleAllExportMs(this)" style="accent-color:var(--color-brand); width:14px; height:14px; cursor:pointer;">
                                        <span>Select All</span>
                                    </label>
                                    <button type="button" onclick="clearExportMs(this)" style="background:none; border:none; padding:0; cursor:pointer; font-size:0.74rem; font-weight:600; color:var(--color-brand);">
                                        {{ $dd['requireOne'] ? 'Reset All' : 'Clear' }}
                                    </button>
                                </div>
                                @if($dd['searchable'])
                                    <input type="text" class="export-ms-search" placeholder="Search {{ strtolower($dd['label']) }}..." oninput="filterExportMsOptions(this)">
                                @endif
                                <div class="export-ms-list">
                                    @foreach($dd['options'] as $opt)
                                        <label class="export-ms-option" data-label="{{ strtolower($opt['label']) }}">
                                            <input type="checkbox"
                                                   class="export-ms-item"
                                                   name="{{ $dd['name'] }}"
                                                   value="{{ $opt['value'] }}"
                                                   data-default-checked="{{ $opt['checked'] ? '1' : '0' }}"
                                                   data-display-label="{{ $opt['label'] }}"
                                                   {{ $opt['checked'] ? 'checked' : '' }}
                                                   onchange="syncExportMsState(this.closest('.export-ms'))">
                                            <span>{{ $opt['label'] }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div style="display:flex; gap:10px; justify-content:space-between; align-items:center; padding-top:12px; border-top:1px solid var(--color-border);">
                <button type="button" class="btn" onclick="resetExportReportFilters()">Reset Filters</button>
                <div style="display:flex; gap:10px;">
                    <button type="button" class="btn" onclick="closeExportModal()">Cancel</button>
                    <button class="btn btn-primary" type="submit">Export CSV</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
    (function () {
        function closeAllExportMs(exceptEl = null) {
            document.querySelectorAll('#export-orders-modal .export-ms.is-open').forEach((ms) => {
                if (ms !== exceptEl) ms.classList.remove('is-open');
            });
        }

        window.syncExportMsState = function (ms) {
            if (!ms) return;
            const items = Array.from(ms.querySelectorAll('.export-ms-item'));
            const checked = items.filter((cb) => cb.checked);
            const selectAll = ms.querySelector('.export-ms-select-all');
            const textEl = ms.querySelector('.export-ms-trigger-text');
            const placeholder = ms.dataset.placeholder || 'All';
            const requireOne = ms.dataset.requireOne === '1';

            if (selectAll) {
                selectAll.checked = items.length > 0 && checked.length === items.length;
                selectAll.indeterminate = checked.length > 0 && checked.length < items.length;
            }

            if (textEl) {
                if (requireOne) {
                    if (checked.length === items.length) {
                        textEl.textContent = 'All Columns (' + items.length + ')';
                    } else if (checked.length === 0) {
                        textEl.textContent = 'No columns selected';
                    } else if (checked.length === 1) {
                        textEl.textContent = checked[0].dataset.displayLabel || checked[0].value;
                    } else {
                        textEl.textContent = checked.length + ' of ' + items.length + ' columns';
                    }
                } else {
                    if (checked.length === 0) {
                        textEl.textContent = placeholder;
                    } else if (checked.length === 1) {
                        textEl.textContent = checked[0].dataset.displayLabel || checked[0].value;
                    } else if (checked.length === items.length) {
                        textEl.textContent = placeholder + ' (' + items.length + ')';
                    } else {
                        textEl.textContent = checked.length + ' selected';
                    }
                }
            }
        };

        window.toggleExportMs = function (triggerBtn) {
            const ms = triggerBtn.closest('.export-ms');
            if (!ms) return;
            const willOpen = !ms.classList.contains('is-open');
            closeAllExportMs(ms);
            ms.classList.toggle('is-open', willOpen);
            if (willOpen) {
                const search = ms.querySelector('.export-ms-search');
                if (search) {
                    search.value = '';
                    filterExportMsOptions(search);
                    search.focus();
                }
            }
        };

        window.toggleAllExportMs = function (selectAllCb) {
            const ms = selectAllCb.closest('.export-ms');
            if (!ms) return;
            ms.querySelectorAll('.export-ms-item').forEach((cb) => {
                cb.checked = selectAllCb.checked;
            });
            window.syncExportMsState(ms);
        };

        window.clearExportMs = function (btn) {
            const ms = btn.closest('.export-ms');
            if (!ms) return;
            const requireOne = ms.dataset.requireOne === '1';
            ms.querySelectorAll('.export-ms-item').forEach((cb) => {
                cb.checked = requireOne;
            });
            window.syncExportMsState(ms);
        };

        window.filterExportMsOptions = function (input) {
            const term = (input.value || '').trim().toLowerCase();
            const ms = input.closest('.export-ms');
            if (!ms) return;
            ms.querySelectorAll('.export-ms-option').forEach((opt) => {
                const label = opt.dataset.label || '';
                opt.style.display = term === '' || label.includes(term) ? 'flex' : 'none';
            });
        };

        window.resetExportReportFilters = function () {
            const startDate = document.getElementById('export-start-date');
            const endDate = document.getElementById('export-end-date');
            if (startDate) startDate.value = '';
            if (endDate) endDate.value = '';

            document.querySelectorAll('#export-orders-modal .export-ms').forEach((ms) => {
                ms.querySelectorAll('.export-ms-item').forEach((cb) => {
                    cb.checked = cb.dataset.defaultChecked === '1';
                });
                window.syncExportMsState(ms);
            });
        };

        window.openExportModal = function () {
            const modal = document.getElementById('export-orders-modal');
            if (!modal) return;
            const card = modal.querySelector('.export-card');
            document.querySelectorAll('#export-orders-modal .export-ms').forEach((ms) => window.syncExportMsState(ms));
            modal.style.display = 'flex';
            requestAnimationFrame(() => {
                modal.style.opacity = '1';
                if (card) card.style.transform = 'scale(1)';
            });
        };

        window.closeExportModal = function () {
            const modal = document.getElementById('export-orders-modal');
            if (!modal) return;
            closeAllExportMs();
            const card = modal.querySelector('.export-card');
            modal.style.opacity = '0';
            if (card) card.style.transform = 'scale(0.95)';
            setTimeout(() => {
                modal.style.display = 'none';
            }, 200);
        };

        document.addEventListener('click', (e) => {
            if (!e.target.closest('#export-orders-modal .export-ms')) {
                closeAllExportMs();
            }
            const modal = document.getElementById('export-orders-modal');
            if (modal && e.target === modal) {
                window.closeExportModal();
            }
        });

        document.addEventListener('keydown', (e) => {
            const modal = document.getElementById('export-orders-modal');
            if (e.key === 'Escape' && modal && modal.style.display === 'flex') {
                window.closeExportModal();
            }
        });

        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('#export-orders-modal .export-ms').forEach((ms) => window.syncExportMsState(ms));

            const exportForm = document.getElementById('export-report-form');
            if (exportForm) {
                exportForm.addEventListener('submit', (e) => {
                    const checkedCols = exportForm.querySelectorAll('input[name="columns[]"]:checked');
                    if (checkedCols.length === 0) {
                        e.preventDefault();
                        if (typeof window.showToast === 'function') {
                            window.showToast('Please select at least one column to export.', 'warning', 4000);
                        }
                    }
                });
            }
        });
    })();
</script>
