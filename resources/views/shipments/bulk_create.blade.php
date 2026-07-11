@extends('layouts.app')

@section('page_title', 'Bulk Shipment Creation')
@section('page_subtitle', 'Review order details, edit dimensions/weight, choose courier partners, and create bookings in bulk')

@push('head')
<style>
    .bulk-table {
        width: 100%;
        border-collapse: collapse;
        text-align: left;
    }
    .bulk-table th, .bulk-table td {
        padding: 14px 18px;
        border-bottom: 1px solid var(--color-border);
        vertical-align: middle;
    }
    .bulk-table th {
        font-weight: 600;
        font-size: 0.88rem;
        color: var(--color-muted);
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .bulk-table td {
        font-size: 0.92rem;
    }
    .dim-group {
        display: flex;
        flex-direction: column;
        gap: 6px;
        width: 220px;
    }
    .dim-top-row {
        width: 100%;
    }
    .dim-bottom-row {
        display: flex;
        gap: 6px;
        width: 100%;
    }
    .dim-input {
        background: var(--color-surface);
        border: 1px solid var(--color-border);
        border-radius: 6px;
        padding: 6px 10px;
        font-size: 0.85rem;
        color: var(--color-text);
        outline: none;
        transition: border-color 150ms ease;
    }
    .dim-input:focus {
        border-color: var(--color-brand-strong);
    }
    .dim-input::-webkit-outer-spin-button,
    .dim-input::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }
    .dim-input[type=number] {
        -moz-appearance: textfield;
    }
    .courier-select {
        background: var(--color-surface);
        border: 1px solid var(--color-border);
        border-radius: 6px;
        padding: 8px 12px;
        font-size: 0.88rem;
        color: var(--color-text);
        outline: none;
        width: 240px;
        cursor: pointer;
        transition: border-color 150ms ease;
    }
    .courier-select:focus {
        border-color: var(--color-brand-strong);
    }
    .badge-error-status {
        color: var(--color-danger);
        font-weight: 600;
        font-size: 0.85rem;
        background: var(--color-danger-soft);
        padding: 4px 10px;
        border-radius: 6px;
        display: inline-block;
    }
    .action-menu-btn:hover {
        background: rgba(0, 0, 0, 0.05);
        color: var(--color-text);
    }
    .action-menu-item:hover {
        background: var(--color-danger-soft);
    }
    .partner-toggle-container {
        display: flex;
        flex-wrap: wrap;
        gap: 16px;
        padding: 16px 20px;
        background: var(--color-brand-soft);
        border: 1px solid var(--color-border);
        border-radius: 12px;
        margin-bottom: 24px;
        align-items: center;
    }
    .partner-toggle-item {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 0.9rem;
        font-weight: 500;
        color: var(--color-brand-strong);
        cursor: pointer;
    }
    .partner-toggle-item input {
        cursor: pointer;
        width: 16px;
        height: 16px;
        accent-color: var(--color-brand-strong);
    }
    .sticky-bar {
        position: fixed;
        bottom: 0;
        left: 0;
        right: 0;
        background: var(--color-ink);
        padding: 16px 28px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        z-index: 100;
        box-shadow: 0 -4px 24px rgba(16, 24, 38, 0.15);
    }
    .sticky-bar-info {
        color: rgba(255, 255, 255, 0.85);
        font-weight: 600;
        font-size: 0.95rem;
    }
    .sticky-bar-actions {
        display: flex;
        gap: 12px;
    }
    /* Scrollable success modal */
    .success-list {
        max-height: 200px;
        overflow-y: auto;
        border: 1px solid var(--color-border);
        border-radius: 8px;
        margin-top: 16px;
        margin-bottom: 20px;
        background: var(--color-surface-soft);
    }
    .success-item {
        display: flex;
        justify-content: space-between;
        padding: 10px 14px;
        border-bottom: 1px solid var(--color-border);
        font-size: 0.88rem;
    }
    .success-item:last-child {
        border-bottom: none;
    }
</style>
@endpush

@section('content')
<div style="margin-bottom: 80px;"> {{-- Spacer for sticky bar --}}

    {{-- Main Table Card --}}
    <div class="card table-wrap" style="overflow: visible; min-height: 320px;">
        <table class="bulk-table" id="bulk-shipment-table">
            <thead>
                <tr>
                    <th style="width: 44px; text-align: center;">
                        <input type="checkbox" id="select-all-rows" checked style="width: 16px; height: 16px; accent-color: var(--color-brand-strong); cursor: pointer;">
                    </th>
                    <th>Order</th>
                    <th>Destination</th>
                    <th>Dimensions & Weight</th>
                    <th style="overflow: visible;">
                        <div style="position: relative; display: inline-block;">
                            <button type="button" id="courier-header-btn" onclick="toggleCourierHeaderDropdown(event)" style="background: none; border: 1px solid var(--color-border); border-radius: 6px; padding: 6px 12px; font-size: 0.82rem; font-weight: 600; color: var(--color-muted); display: inline-flex; align-items: center; gap: 8px; cursor: pointer; text-transform: uppercase;">
                                Courier Selection
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
                            </button>
                            <div id="courier-header-dropdown" style="display: none; position: absolute; left: 0; top: 100%; margin-top: 6px; background: var(--color-surface); border: 1px solid var(--color-border); border-radius: 8px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); z-index: 1000; min-width: 180px; padding: 12px; text-align: left; text-transform: none;">
                                <label class="partner-toggle-item" style="display: flex; align-items: center; gap: 8px; margin-bottom: 8px; cursor: pointer; font-size: 0.88rem; font-weight: 500; color: var(--color-text);">
                                    <input type="checkbox" class="partner-checkbox" value="Delhivery" checked style="cursor: pointer; width: 15px; height: 15px; accent-color: var(--color-brand-strong);"> Delhivery
                                </label>
                                <label class="partner-toggle-item" style="display: flex; align-items: center; gap: 8px; margin-bottom: 8px; cursor: pointer; font-size: 0.88rem; font-weight: 500; color: var(--color-text);">
                                    <input type="checkbox" class="partner-checkbox" value="Shree Maruti" checked style="cursor: pointer; width: 15px; height: 15px; accent-color: var(--color-brand-strong);"> Shree Maruti
                                </label>
                                <label class="partner-toggle-item" style="display: flex; align-items: center; gap: 8px; margin-bottom: 8px; cursor: pointer; font-size: 0.88rem; font-weight: 500; color: var(--color-text);">
                                    <input type="checkbox" class="partner-checkbox" value="Blue Dart" checked style="cursor: pointer; width: 15px; height: 15px; accent-color: var(--color-brand-strong);"> Blue Dart
                                </label>
                                <label class="partner-toggle-item" style="display: flex; align-items: center; gap: 8px; cursor: pointer; font-size: 0.88rem; font-weight: 500; color: var(--color-text);">
                                    <input type="checkbox" class="partner-checkbox" value="Shipmozo" checked style="cursor: pointer; width: 15px; height: 15px; accent-color: var(--color-brand-strong);"> Shipmozo
                                </label>
                            </div>
                        </div>
                    </th>
                    <th style="width: 80px; text-align: center;">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $order)
                <tr id="row-{{ $order->id }}" class="order-row" data-id="{{ $order->id }}" data-pincode="{{ $order->pincode }}" data-city="{{ $order->city }}">
                    <td style="text-align: center;">
                        <input type="checkbox" class="row-checkbox" checked style="width: 16px; height: 16px; accent-color: var(--color-brand-strong); cursor: pointer;">
                    </td>
                    <td>
                        <strong style="font-family:'IBM Plex Mono', monospace; font-size:.9rem; color:var(--color-text);">{{ $order->order_number }}</strong>
                        @if($order->project)
                            <div class="muted" style="font-size:0.78rem; margin-top:2px;">{{ $order->project->name }}</div>
                        @endif
                    </td>
                    <td>
                        <div style="font-weight: 500;">{{ $order->city ?: 'N/A' }}</div>
                        <div class="muted" style="font-size: 0.8rem; margin-top: 2px;">{{ $order->pincode }}</div>
                    </td>
                    <td>
                        <div class="dim-group">
                            <div class="dim-top-row">
                                <input type="number" step="0.01" class="dim-input weight-input" style="width: 100%;" placeholder="Weight (kg)" value="{{ $order->weight ?: '' }}" required>
                            </div>
                            <div class="dim-bottom-row">
                                <input type="number" step="0.01" class="dim-input length-input" placeholder="L (cm)" value="{{ $order->length ?: '' }}" required>
                                <input type="number" step="0.01" class="dim-input width-input" placeholder="W (cm)" value="{{ $order->width ?: '' }}" required>
                                <input type="number" step="0.01" class="dim-input height-input" placeholder="H (cm)" value="{{ $order->height ?: '' }}" required>
                            </div>
                        </div>
                    </td>
                    <td class="courier-cell">
                        <div style="display:flex; align-items:center; gap:8px;">
                            <span class="muted" style="font-size:0.85rem;">Checking serviceability...</span>
                        </div>
                    </td>
                    <td style="text-align: center; overflow: visible;">
                        <div style="position: relative; display: inline-block;">
                            <button type="button" class="action-menu-btn" onclick="toggleActionMenu(event, {{ $order->id }})" style="background: none; border: none; color: var(--color-muted); cursor: pointer; padding: 6px; border-radius: 50%; width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center; transition: background 150ms ease, color 150ms ease;" title="Actions">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/><circle cx="5" cy="12" r="1"/></svg>
                            </button>
                            <div id="action-menu-{{ $order->id }}" class="action-menu-dropdown" style="display: none; position: absolute; right: 0; top: 100%; margin-top: 4px; background: var(--color-surface); border: 1px solid var(--color-border); border-radius: 8px; box-shadow: 0 4px 18px rgba(0,0,0,0.08); z-index: 1000; min-width: 120px; padding: 4px;">
                                <button type="button" class="action-menu-item" onclick="removeRow({{ $order->id }})" style="display: flex; align-items: center; gap: 8px; color: var(--color-danger); background: none; border: none; width: 100%; padding: 8px 12px; font-size: 0.88rem; font-weight: 500; cursor: pointer; text-align: left; border-radius: 6px; transition: background 150ms ease;">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg>
                                    Remove
                                </button>
                            </div>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" style="text-align: center; color: var(--color-muted); padding: 40px 0;">
                        No serviceable orders found to book.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

</div>

{{-- Sticky Bottom Action Bar --}}
<div class="sticky-bar">
    <div class="sticky-bar-info" id="selected-summary">
        0 orders selected
    </div>
    <div class="sticky-bar-actions">
        <button type="button" class="btn" style="background:rgba(255,255,255,0.08); border-color:rgba(255,255,255,0.15); color:#fff;" onclick="cancelFlow()">
            Cancel
        </button>
        <button type="button" class="btn btn-primary" id="submit-booking-btn" onclick="submitBulkShipment()" style="display: inline-flex; align-items: center; gap: 8px;">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 8h4l3 3v5h-7V8Z"/><rect x="1" y="3" width="15" height="13" rx="1"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
            Create Shipment
        </button>
    </div>
</div>

{{-- Success Confirmation Modal --}}
<div id="success-confirmation-modal" style="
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
">
    <div class="success-card" style="
        background: var(--color-surface);
        border: 1px solid var(--color-border);
        border-radius: 20px;
        box-shadow: 0 20px 50px rgba(15, 23, 42, 0.18);
        width: 100%;
        max-width: 520px;
        padding: 28px;
        transform: scale(0.95);
        transition: transform 200ms cubic-bezier(0.34, 1.56, 0.64, 1);
    ">
        <div style="text-align: center; margin-bottom: 18px;">
            <div style="width: 48px; height: 48px; border-radius: 50%; background: var(--color-brand-soft); display: inline-flex; align-items: center; justify-content: center; margin-bottom: 12px; color: var(--color-brand-strong);">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            </div>
            <h2 style="font-size: 1.35rem; font-weight: 800; color: var(--color-text); margin: 0;">Shipments Booked Successfully</h2>
            <p style="font-size: 0.88rem; color: var(--color-muted); margin-top: 6px;" id="success-count-text">
                Booked 0 shipments.
            </p>
        </div>

        <div class="success-list" id="booked-shipments-list">
            {{-- Injected by JS --}}
        </div>

        <div style="display: flex; gap: 12px; justify-content: stretch; margin-top: 10px;">
            <button type="button" class="btn" style="flex: 1;" onclick="closeSuccessModal()">
                Close
            </button>
            <button type="button" class="btn btn-primary" style="flex: 1; display: inline-flex; align-items: center; justify-content: center; gap: 8px;" onclick="printAllLabels()">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 14h12v8H6z"/></svg>
                Print Label for All Booked
            </button>
        </div>
    </div>
</div>

{{-- Hidden form for printing bulk labels --}}
<form method="POST" action="{{ route('orders.bulk-label-sheet') }}" id="bulk-print-form" target="_blank" style="display:none;">
    @csrf
    <input type="hidden" name="mode" value="print_labels">
</form>

@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const fromParam = '{{ $from }}';
        let rateCache = {}; // Cache results by order data

        // ── Courier Header Dropdown toggle ────────────────────────────
        window.toggleCourierHeaderDropdown = function(event) {
            event.stopPropagation();
            
            // Close any open action menus first
            document.querySelectorAll('.action-menu-dropdown').forEach(dd => {
                dd.style.display = 'none';
            });
            
            const dd = document.getElementById('courier-header-dropdown');
            dd.style.display = dd.style.display === 'none' ? 'block' : 'none';
        };

        // ── Action Menu Dropdown toggle ──────────────────────────────
        window.toggleActionMenu = function(event, orderId) {
            event.stopPropagation();
            
            // Close courier header dropdown
            const courierDd = document.getElementById('courier-header-dropdown');
            if (courierDd) courierDd.style.display = 'none';
            
            // Close any other open action menus first
            document.querySelectorAll('.action-menu-dropdown').forEach(dd => {
                if (dd.id !== 'action-menu-' + orderId) {
                    dd.style.display = 'none';
                }
            });
            
            const dd = document.getElementById('action-menu-' + orderId);
            if (dd) {
                dd.style.display = dd.style.display === 'none' ? 'block' : 'none';
            }
        };

        document.addEventListener('click', function(event) {
            // Close courier header dropdown
            const courierDd = document.getElementById('courier-header-dropdown');
            if (courierDd && !courierDd.contains(event.target) && event.target.id !== 'courier-header-btn') {
                courierDd.style.display = 'none';
            }
            
            // Close all action menus if clicking outside
            if (!event.target.closest('.action-menu-btn') && !event.target.closest('.action-menu-dropdown')) {
                document.querySelectorAll('.action-menu-dropdown').forEach(dd => {
                    dd.style.display = 'none';
                });
            }
        });

        // Elements
        const selectAllRows = document.getElementById('select-all-rows');
        const rowCheckboxes = document.querySelectorAll('.row-checkbox');
        const partnerCheckboxes = document.querySelectorAll('.partner-checkbox');
        const stickyBarInfo = document.getElementById('selected-summary');

        // Select All Handler
        if (selectAllRows) {
            selectAllRows.addEventListener('change', function () {
                document.querySelectorAll('.row-checkbox').forEach(cb => {
                    cb.checked = selectAllRows.checked;
                });
                updateStickySummary();
            });
        }

        // Row Checkboxes listener
        document.querySelector('#bulk-shipment-table tbody').addEventListener('change', function (e) {
            if (e.target.classList.contains('row-checkbox')) {
                updateStickySummary();
            }
        });

        // Globally Enabled Couriers change
        partnerCheckboxes.forEach(cb => {
            cb.addEventListener('change', function () {
                recalculateAllServiceabilities();
            });
        });

        // Input Change listener (de-bounced)
        let debounceTimer;
        document.querySelector('#bulk-shipment-table tbody').addEventListener('input', function (e) {
            if (e.target.classList.contains('dim-input')) {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(() => {
                    const tr = e.target.closest('tr');
                    fetchRatesForOrder(tr);
                }, 500);
            }
        });

        // Intercept Enter key in inputs
        document.querySelector('#bulk-shipment-table tbody').addEventListener('keydown', function (e) {
            if (e.target.classList.contains('dim-input') && e.key === 'Enter') {
                e.preventDefault();
                e.target.blur();
            }
        });

        // ── Helper: Remove Row ──────────────────────────────────────────
        window.removeRow = function (id) {
            const tr = document.getElementById('row-' + id);
            if (tr) {
                tr.remove();
                updateStickySummary();

                // If table is now empty, redirect back
                const rows = document.querySelectorAll('.order-row');
                if (rows.length === 0) {
                    cancelFlow();
                }
            }
        };

        // ── Helper: Update Sticky summary count ──────────────────────
        function updateStickySummary() {
            const checked = document.querySelectorAll('.row-checkbox:checked');
            stickyBarInfo.textContent = `${checked.length} order${checked.length !== 1 ? 's' : ''} selected`;
            document.getElementById('submit-booking-btn').disabled = (checked.length === 0);
        }

        // ── Helper: Cancel/Go Back ────────────────────────────────────
        window.cancelFlow = function () {
            if (fromParam === 'shipments') {
                window.location.href = '{{ route("shipments.index") }}';
            } else {
                window.location.href = '{{ route("orders.index") }}';
            }
        };

        // ── Helper: Recalculate Serviceability based on Globals ───────
        function recalculateAllServiceabilities() {
            document.querySelectorAll('.order-row').forEach(tr => {
                renderCourierDropdown(tr);
            });
        }

        // ── Helper: Get Enabled Courier Partners ──────────────────────
        function getEnabledCouriers() {
            const list = [];
            document.querySelectorAll('.partner-checkbox:checked').forEach(cb => {
                list.push(cb.value);
            });
            return list;
        }

        // ── Helper: Fetch Rates for a specific Row ────────────────────
        function fetchRatesForOrder(tr) {
            const orderId = tr.getAttribute('data-id');
            const pincode = tr.getAttribute('data-pincode');
            const weight = parseFloat(tr.querySelector('.weight-input').value) || 0;
            const length = parseFloat(tr.querySelector('.length-input').value) || 0;
            const width = parseFloat(tr.querySelector('.width-input').value) || 0;
            const height = parseFloat(tr.querySelector('.height-input').value) || 0;
            const cell = tr.querySelector('.courier-cell');

            if (weight <= 0 || length <= 0 || width <= 0 || height <= 0) {
                cell.innerHTML = `<span class="badge-error-status">Missing weights/dimensions</span>`;
                return;
            }

            cell.innerHTML = `<span class="muted" style="font-size:0.85rem;">Checking serviceability...</span>`;

            // Cache check
            const cacheKey = `${orderId}_${pincode}_${weight}_${length}_${width}_${height}`;
            if (rateCache[cacheKey]) {
                tr.setAttribute('data-rates', JSON.stringify(rateCache[cacheKey]));
                renderCourierDropdown(tr);
                return;
            }

            fetch('{{ url("/api/shipments/check-all-rates") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    orders: [
                        { id: orderId, length: length, width: width, height: height, weight: weight, pincode: pincode }
                    ]
                })
            })
            .then(res => res.json())
            .then(data => {
                const rates = data[orderId] || [];
                rateCache[cacheKey] = rates;
                tr.setAttribute('data-rates', JSON.stringify(rates));
                renderCourierDropdown(tr);
            })
            .catch(err => {
                console.error(err);
                cell.innerHTML = `<span class="badge-error-status">Rate check error</span>`;
            });
        }

        // ── Helper: Render Dropdown based on row rates & enabled partners ──
        function renderCourierDropdown(tr) {
            const cell = tr.querySelector('.courier-cell');
            const ratesAttr = tr.getAttribute('data-rates');
            if (!ratesAttr) return;

            const allRates = JSON.parse(ratesAttr);
            const enabledCouriers = getEnabledCouriers();

            // Filter by: serviceable + enabled globally
            const serviceable = allRates.filter(c => c.serviceable && enabledCouriers.includes(c.name));

            if (serviceable.length === 0) {
                cell.innerHTML = `<span class="badge-error-status">Not Serviceable</span>`;
                tr.setAttribute('data-serviceable', 'false');
                return;
            }

            // Sort by rate (cheapest first)
            serviceable.sort((a, b) => {
                if (a.rate === b.rate) {
                    return a.eta_days - b.eta_days;
                }
                return a.rate - b.rate;
            });

            tr.setAttribute('data-serviceable', 'true');

            if (serviceable.length === 1) {
                // Only one serviceable option
                const option = serviceable[0];
                cell.innerHTML = `
                    <div style="font-weight:600; color:var(--color-text);">${option.name}</div>
                    <div class="muted" style="font-size:0.78rem; margin-top:2px;">₹${option.rate.toFixed(2)} | ${option.eta}</div>
                    <input type="hidden" class="selected-courier-val" value="${option.name}">
                `;
            } else {
                // Multiple serviceable options: render dropdown
                let selectHtml = `<select class="courier-select selected-courier-val" onchange="updateSelectedCourierMeta(this)">`;
                serviceable.forEach((c, idx) => {
                    const selected = idx === 0 ? 'selected' : '';
                    selectHtml += `<option value="${c.name}" data-rate="${c.rate}" data-eta="${c.eta}" ${selected}>${c.name} - ₹${c.rate.toFixed(2)} (${c.eta})</option>`;
                });
                selectHtml += `</select>`;
                
                // Details div under select
                const defaultOption = serviceable[0];
                cell.innerHTML = `
                    <div style="display:flex; flex-direction:column; gap:4px;">
                        ${selectHtml}
                        <div class="muted courier-meta-desc" style="font-size:0.78rem; padding-left:2px;">Cheapest: ₹${defaultOption.rate.toFixed(2)} | ${defaultOption.eta}</div>
                    </div>
                `;
            }
        }

        // ── Helper: Update Courier Description Metadata when selection changes ──
        window.updateSelectedCourierMeta = function (selectEl) {
            const option = selectEl.options[selectEl.selectedIndex];
            const rate = parseFloat(option.getAttribute('data-rate'));
            const eta = option.getAttribute('data-eta');
            const descDiv = selectEl.parentNode.querySelector('.courier-meta-desc');
            if (descDiv) {
                descDiv.textContent = `Selected: ₹${rate.toFixed(2)} | ${eta}`;
            }
        };

        // ── Trigger Initial Rates check for all rows on page load ──
        document.querySelectorAll('.order-row').forEach(tr => {
            fetchRatesForOrder(tr);
        });

        updateStickySummary();

        // ── Bulk Create Shipments action ──
        let bookedOrderIds = []; // Track IDs of successfully booked orders for printing

        window.submitBulkShipment = function () {
            const checkedRows = document.querySelectorAll('.order-row:has(.row-checkbox:checked)');
            if (checkedRows.length === 0) return;

            // Check if any checked row is not serviceable
            let hasErrors = false;
            const shipmentsPayload = [];

            checkedRows.forEach(tr => {
                const orderId = tr.getAttribute('data-id');
                const isServiceable = tr.getAttribute('data-serviceable');
                
                if (isServiceable !== 'true') {
                    tr.style.background = 'var(--color-danger-soft)';
                    hasErrors = true;
                } else {
                    tr.style.background = '';
                    
                    const weight = parseFloat(tr.querySelector('.weight-input').value) || 0;
                    const length = parseFloat(tr.querySelector('.length-input').value) || 0;
                    const width = parseFloat(tr.querySelector('.width-input').value) || 0;
                    const height = parseFloat(tr.querySelector('.height-input').value) || 0;
                    const courier = tr.querySelector('.selected-courier-val').value;

                    shipmentsPayload.push({
                        order_id: parseInt(orderId),
                        courier_name: courier,
                        weight: weight,
                        length: length,
                        width: width,
                        height: height
                    });
                }
            });

            if (hasErrors) {
                window.customConfirm({
                    title: 'Non-serviceable Orders',
                    message: 'Some of your selected orders are not serviceable by the enabled couriers. Please adjust weights/dimensions, enable more couriers, or remove them before creating shipments.',
                    isDanger: true,
                    confirmText: 'OK',
                    alertOnly: true
                });
                return;
            }

            // Disable submit button during call
            const submitBtn = document.getElementById('submit-booking-btn');
            submitBtn.disabled = true;
            submitBtn.textContent = 'Processing...';

            fetch('{{ url("/api/shipments/bulk-create") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ shipments: shipmentsPayload })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    showSuccessModal(data.results);
                } else {
                    alert('Booking failed. Please check validation rules.');
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = `
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 8h4l3 3v5h-7V8Z"/><rect x="1" y="3" width="15" height="13" rx="1"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                        Create Shipment
                    `;
                }
            })
            .catch(err => {
                console.error(err);
                alert('An error occurred during shipment booking. Please try again.');
                submitBtn.disabled = false;
                submitBtn.innerHTML = `
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 8h4l3 3v5h-7V8Z"/><rect x="1" y="3" width="15" height="13" rx="1"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                    Create Shipment
                `;
            });
        };

        // ── Success Confirmation Popup ────────────────────────────────
        function showSuccessModal(results) {
            const modal = document.getElementById('success-confirmation-modal');
            const card = modal.querySelector('.success-card');
            const listDiv = document.getElementById('booked-shipments-list');
            const countText = document.getElementById('success-count-text');

            bookedOrderIds = results.map(r => r.order_id);
            countText.textContent = `Successfully booked ${results.length} shipment${results.length !== 1 ? 's' : ''}.`;

            // Clear previous items
            listDiv.innerHTML = '';
            results.forEach(res => {
                const item = document.createElement('div');
                item.className = 'success-item';
                item.innerHTML = `
                    <div>
                        <strong style="font-family:'IBM Plex Mono', monospace;">${res.order_number}</strong>
                        <div class="muted" style="font-size:0.75rem; margin-top:2px;">${res.courier_name}</div>
                    </div>
                    <div style="text-align:right;">
                        <a href="${res.tracking_url}" target="_blank" style="color:var(--color-brand-strong); font-weight:600; text-decoration:none; font-family:'IBM Plex Mono', monospace;">${res.tracking_number}</a>
                    </div>
                `;
                listDiv.appendChild(item);
            });

            // Display modal
            modal.style.display = 'flex';
            requestAnimationFrame(() => {
                modal.style.opacity = '1';
                card.style.transform = 'scale(1)';
            });
        }

        window.closeSuccessModal = function () {
            const modal = document.getElementById('success-confirmation-modal');
            const card = modal.querySelector('.success-card');
            modal.style.opacity = '0';
            card.style.transform = 'scale(0.95)';
            setTimeout(() => {
                modal.style.display = 'none';
                cancelFlow(); // Redirect back and refresh
            }, 200);
        };

        window.printAllLabels = function () {
            if (bookedOrderIds.length === 0) return;

            const printForm = document.getElementById('bulk-print-form');
            // Remove previous id inputs
            printForm.querySelectorAll('input[name="ids[]"]').forEach(el => el.remove());

            // Inject selected IDs
            bookedOrderIds.forEach(id => {
                const inp = document.createElement('input');
                inp.type  = 'hidden';
                inp.name  = 'ids[]';
                inp.value = id;
                printForm.appendChild(inp);
            });

            printForm.submit();
        };

    });
</script>
@endpush
