@extends('layouts.app')

@section('content')
<div class="container-fluid" style="max-width: 1400px; margin: 0 auto; padding: 0;">
    @php
        $defaultWh = isset($warehouses) ? $warehouses->firstWhere('is_default', true) : null;
        $defaultWhId = $defaultWh ? $defaultWh->warehouse_id : (auth()->user()->warehouse ?: optional($warehouses->first())->warehouse_id);
    @endphp
    <input type="hidden" id="global-warehouse" value="{{ $defaultWhId }}">

    {{-- Header Navigation Bar --}}
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; flex-wrap: wrap; gap: 12px;">
        <div style="display: flex; align-items: center; gap: 12px;">
            <a href="{{ route('orders.index') }}" class="btn" style="background: var(--color-surface); border: 1px solid var(--color-border); padding: 5px 12px; font-weight: 600; border-radius: 6px; display: inline-flex; align-items: center; gap: 6px; height: 30px;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
                Back to Orders
            </a>
            <div>
                <h1 style="margin: 0; font-size: 1.25rem; font-weight: 700; color: var(--color-text); display: flex; align-items: center; gap: 8px;">
                    Bulk Shipment Booking
                    <span style="font-size: 0.75rem; font-weight: 700; padding: 2px 8px; border-radius: 999px; background: var(--color-brand-soft); color: var(--color-brand);">
                        {{ count($orders) }} {{ Str::plural('Order', count($orders)) }} Selected
                    </span>
                </h1>
            </div>
        </div>

        <div style="display: flex; align-items: center; gap: 8px;">
            <button type="button" class="btn" onclick="autoSelectCheapest()" style="background: var(--color-surface); border: 1.5px solid var(--color-brand); color: var(--color-brand); font-weight: 600; padding: 5px 14px; border-radius: 6px; cursor: pointer; transition: all 0.15s ease; display: inline-flex; align-items: center; gap: 6px; height: 30px;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
                Auto-Select Cheapest Courier
            </button>
        </div>
    </div>

    {{-- Orders List Table Card --}}
    <div class="card" style="overflow: hidden; margin-bottom: 70px; border-radius: 10px; border: 1px solid var(--color-border);">
        <div style="padding: 10px 14px; border-bottom: 1px solid var(--color-border); display: flex; justify-content: space-between; align-items: center; background: var(--color-surface-alt);">
            <h3 style="margin: 0; font-size: 0.92rem; font-weight: 700; color: var(--color-text);">Shipment Details & Rate Comparison</h3>
            <span id="rate-calc-status" style="font-size: 0.80rem; color: var(--color-brand); font-weight: 600;">
                <span class="spinner" style="display:inline-block; width:12px; height:12px; border:2px solid currentColor; border-right-color:transparent; border-radius:50%; animation:spin 0.6s linear infinite; vertical-align:middle; margin-right:4px;"></span>
                Calculating live courier rates...
            </span>
        </div>

        <div style="overflow-x: auto;">
            <table class="bulk-table">
                <thead>
                    <tr>
                        <th style="width: 36px; text-align: center; padding: 6px 8px;">
                            <input type="checkbox" id="select-all-orders" checked onchange="toggleSelectAll(this.checked)" style="accent-color: var(--color-brand); width: 14px; height: 14px; margin: 0; cursor: pointer; vertical-align: middle;">
                        </th>
                        <th style="width: 150px; padding: 6px 8px;">Order Details</th>
                        <th style="width: 130px; padding: 6px 8px;">Destination</th>
                        <th style="width: 270px; padding: 6px 8px;">Package Dimensions</th>
                        <th style="width: 320px; padding: 6px 8px; position: relative;">
                            {{-- Integrated Dropdown Column Header --}}
                            <div style="position: relative; display: inline-block;">
                                <button type="button" id="courier-filter-btn" onclick="toggleCourierFilterDropdown()" style="background: transparent; border: none; padding: 0; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; color: var(--color-muted); cursor: pointer; display: inline-flex; align-items: center; gap: 4px; font-family: inherit;">
                                    <span>COURIER OPTIONS</span>
                                    <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg>
                                </button>

                                <div id="courier-filter-menu" style="display: none; position: absolute; left: 0; top: 100%; margin-top: 6px; background: var(--color-surface); border: 1px solid var(--color-border); border-radius: 8px; box-shadow: 0 8px 20px rgba(0,0,0,0.15); padding: 10px; z-index: 1000; min-width: 180px; text-transform: none; font-weight: normal; text-align: left;">
                                    <div style="font-size: 0.72rem; font-weight: 700; color: var(--color-muted); letter-spacing: 0.03em; text-transform: uppercase; margin-bottom: 6px; padding-bottom: 3px; border-bottom: 1px solid var(--color-border);">
                                        FILTER COURIERS
                                    </div>
                                    <label style="display: flex; align-items: center; gap: 6px; font-size: 0.81rem; padding: 3px 0; cursor: pointer; color: var(--color-text);">
                                        <input type="checkbox" id="header-select-all-couriers" checked onchange="toggleAllHeaderCouriers(this.checked)" style="accent-color: var(--color-brand); width: 13px; height: 13px; cursor: pointer;">
                                        <strong>Select All Couriers</strong>
                                    </label>
                                    <div style="height: 1px; background: var(--color-border); margin: 4px 0;"></div>
                                    <label style="display: flex; align-items: center; gap: 6px; font-size: 0.81rem; padding: 2px 0; cursor: pointer; color: var(--color-text);">
                                        <input type="checkbox" class="courier-filter-item" value="Blue Dart" checked onchange="onHeaderCourierFilterChange()" style="accent-color: var(--color-brand); width: 13px; height: 13px; cursor: pointer;">
                                        Blue Dart
                                    </label>
                                    <label style="display: flex; align-items: center; gap: 6px; font-size: 0.81rem; padding: 2px 0; cursor: pointer; color: var(--color-text);">
                                        <input type="checkbox" class="courier-filter-item" value="Delhivery" checked onchange="onHeaderCourierFilterChange()" style="accent-color: var(--color-brand); width: 13px; height: 13px; cursor: pointer;">
                                        Delhivery
                                    </label>
                                    <label style="display: flex; align-items: center; gap: 6px; font-size: 0.81rem; padding: 2px 0; cursor: pointer; color: var(--color-text);">
                                        <input type="checkbox" class="courier-filter-item" value="Shipmozo" checked onchange="onHeaderCourierFilterChange()" style="accent-color: var(--color-brand); width: 13px; height: 13px; cursor: pointer;">
                                        Shipmozo
                                    </label>
                                    <label style="display: flex; align-items: center; gap: 6px; font-size: 0.81rem; padding: 2px 0; cursor: pointer; color: var(--color-text);">
                                        <input type="checkbox" class="courier-filter-item" value="Amazon ATS" checked onchange="onHeaderCourierFilterChange()" style="accent-color: var(--color-brand); width: 13px; height: 13px; cursor: pointer;">
                                        Amazon ATS
                                    </label>
                                    <label style="display: flex; align-items: center; gap: 6px; font-size: 0.81rem; padding: 2px 0; cursor: pointer; color: var(--color-text);">
                                        <input type="checkbox" class="courier-filter-item" value="Shree Maruti" checked onchange="onHeaderCourierFilterChange()" style="accent-color: var(--color-brand); width: 13px; height: 13px; cursor: pointer;">
                                        Shree Maruti
                                    </label>
                                    <label style="display: flex; align-items: center; gap: 6px; font-size: 0.81rem; padding: 2px 0; cursor: pointer; color: var(--color-text);">
                                        <input type="checkbox" class="courier-filter-item" value="XpressBees" checked onchange="onHeaderCourierFilterChange()" style="accent-color: var(--color-brand); width: 13px; height: 13px; cursor: pointer;">
                                        XpressBees
                                    </label>
                                </div>
                            </div>
                        </th>
                        <th style="width: 120px; text-align: right; padding: 6px 12px; font-size: 0.75rem;">Selected Rate</th>
                    </tr>
                </thead>
                <tbody id="bulk-orders-tbody">
                    @foreach($orders as $order)
                        @php
                            $len = floatval($order->length > 0 ? $order->length : 10);
                            $wid = floatval($order->width > 0 ? $order->width : 10);
                            $hgt = floatval($order->height > 0 ? $order->height : 10);
                            $wgt = floatval($order->weight > 0 ? $order->weight : 500); // grams
                        @endphp
                        <tr id="order-row-{{ $order->id }}" class="order-row" data-order-id="{{ $order->id }}">
                            <td style="text-align: center; vertical-align: middle; padding: 4px 8px;">
                                <input type="checkbox" class="order-cb" value="{{ $order->id }}" checked onchange="recalculateTotals()" style="accent-color: var(--color-brand); width: 14px; height: 14px; cursor: pointer; vertical-align: middle;">
                            </td>
                            <td style="vertical-align: middle; padding: 4px 8px;">
                                <div style="font-weight: 700; font-family: 'IBM Plex Mono', monospace; color: var(--color-brand); font-size: 0.84rem;">
                                    #{{ $order->order_number }}
                                </div>
                                <div style="font-size: 0.74rem; color: var(--color-muted);">
                                    Project: {{ optional($order->project)->name ?: '—' }}
                                </div>
                                @if($order->effective_target_date)
                                    @php
                                        $targetDate = $order->effective_target_date;
                                        $occ = $order->occasion_context;
                                        $dispatchStatus = $order->target_dispatch_status;
                                        $statusPrefix = match($dispatchStatus) {
                                            'overdue'   => 'Overdue: ',
                                            'due_today' => '⚡ Ship Today: ',
                                            default     => '',
                                        };
                                    @endphp
                                    <div style="font-size: 0.70rem; margin-top: 2px; font-weight: 600; color: {{ $occ['color'] }};" title="{{ $occ['label'] }}: {{ $targetDate->format('d M Y') }} | Lead time: 6 days">
                                        {{ $occ['icon'] }} {{ $statusPrefix }}{{ $targetDate->format('d M') }} (Ship: {{ $order->ship_by_date?->format('d M') }})
                                    </div>
                                @endif
                            </td>
                            <td style="vertical-align: middle; padding: 4px 8px;">
                                <div style="font-weight: 600; font-size: 0.84rem; color: var(--color-text);">
                                    {{ $order->city ?: '—' }}
                                </div>
                                <div style="font-size: 0.74rem; color: var(--color-muted);">
                                    <span class="order-pincode" style="font-family: 'IBM Plex Mono', monospace; font-weight: 600; color: var(--color-muted); font-size: 0.78rem;">{{ $order->pincode }}</span>
                                </div>
                            </td>
                            <td style="vertical-align: middle; padding: 4px 8px;">
                                <div class="dim-input-group">
                                    <div>
                                        <span class="dim-field-label">L (cm)</span>
                                        <input type="number" step="0.1" value="{{ $len }}" class="dim-input-field dim-len" onchange="onDimensionChange({{ $order->id }})">
                                    </div>
                                    <div>
                                        <span class="dim-field-label">W (cm)</span>
                                        <input type="number" step="0.1" value="{{ $wid }}" class="dim-input-field dim-wid" onchange="onDimensionChange({{ $order->id }})">
                                    </div>
                                    <div>
                                        <span class="dim-field-label">H (cm)</span>
                                        <input type="number" step="0.1" value="{{ $hgt }}" class="dim-input-field dim-hgt" onchange="onDimensionChange({{ $order->id }})">
                                    </div>
                                    <div>
                                        <span class="dim-field-label">Weight (g)</span>
                                        <input type="number" step="1" value="{{ $wgt }}" class="dim-input-field dim-wgt" onchange="onDimensionChange({{ $order->id }})">
                                    </div>
                                </div>
                            </td>
                            <td style="vertical-align: middle; padding: 4px 8px;">
                                <div id="courier-options-{{ $order->id }}" class="courier-options-container">
                                    <span style="color: var(--color-muted); font-size: 0.76rem;">Loading live rates...</span>
                                </div>
                            </td>
                            <td style="text-align: right; vertical-align: middle; padding: 4px 12px; font-weight: 700; font-family: 'IBM Plex Mono', monospace; font-size: 0.92rem; color: var(--color-brand);" id="selected-rate-{{ $order->id }}">
                                ₹0.00
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Sticky Action Footer Bar --}}
    <div id="bulk-footer-bar" style="position: fixed; bottom: 0; left: 0; right: 0; background: var(--color-surface); border-top: 1px solid var(--color-border); padding: 16px 28px; display: flex; justify-content: space-between; align-items: center; z-index: 100; box-shadow: 0 -4px 20px rgba(0,0,0,0.12);">
        <div style="display: flex; align-items: center; gap: 24px;">
            <div>
                <span style="font-size: 0.75rem; font-weight: 700; color: var(--color-muted); display: block; letter-spacing: 0.5px; text-transform: uppercase;">SELECTED ORDERS</span>
                <strong id="footer-selected-count" style="font-size: 1.15rem; color: var(--color-text);">0 Orders</strong>
            </div>
        </div>

        <div style="display: flex; align-items: center; gap: 14px;">
            <a href="{{ route('orders.index') }}" class="btn" style="padding: 10px 20px; font-weight: 600; border-radius: 10px; background: var(--color-surface-alt); border: 1px solid var(--color-border);">Cancel</a>
            <button type="button" id="bulk-book-submit-btn" class="btn btn-primary" onclick="submitBulkBooking()" style="padding: 10px 26px; font-weight: 700; font-size: 0.95rem; border-radius: 10px; display: inline-flex; align-items: center; gap: 8px;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 16l3-8 3 8-3-2-3 2z"/><path d="M2 12h14"/><path d="M16 6l3 6-3 6"/></svg>
                Book All Shipments Now
            </button>
        </div>
    </div>
</div>

{{-- Progress & Results Modal Overlay --}}
<div id="booking-modal-overlay" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.6); z-index: 9999; backdrop-filter: blur(4px); align-items: center; justify-content: center; padding: 20px;">
    <div style="background: var(--color-surface); width: 100%; max-width: 620px; border-radius: 16px; border: 1px solid var(--color-border); box-shadow: 0 10px 40px rgba(0,0,0,0.3); overflow: hidden; display: flex; flex-direction: column;">
        <div style="padding: 20px 24px; border-bottom: 1px solid var(--color-border); background: var(--color-surface-alt); display: flex; justify-content: space-between; align-items: center;">
            <h3 id="booking-modal-title" style="margin: 0; font-size: 1.1rem; font-weight: 700;">Processing Bulk Shipments</h3>
        </div>

        <div style="padding: 24px; max-height: 420px; overflow-y: auto;" id="booking-modal-body">
            <div id="booking-spinner-container" style="text-align: center; padding: 30px 10px;">
                <div style="width: 48px; height: 48px; border: 4px solid var(--color-brand); border-right-color: transparent; border-radius: 50%; animation: spin 0.8s linear infinite; margin: 0 auto 16px;"></div>
                <h4 style="margin: 0 0 6px; font-weight: 600;">Generating Waybills...</h4>
                <p style="margin: 0; color: var(--color-muted); font-size: 0.88rem;" id="booking-progress-text">Communicating with courier gateways. Please do not close this window.</p>
            </div>

            <div id="booking-results-container" style="display: none;">
                {{-- Results dynamically populated --}}
            </div>
        </div>

        <div style="padding: 16px 24px; border-top: 1px solid var(--color-border); background: var(--color-surface-alt); display: flex; justify-content: flex-end; gap: 12px;" id="booking-modal-footer">
            {{-- Buttons dynamically updated --}}
        </div>
    </div>
</div>

<style>
@keyframes spin { to { transform: rotate(360deg); } }

.bulk-table {
    width: 100%;
    border-collapse: collapse;
    text-align: left;
    font-size: 0.84rem;
}
.bulk-table th {
    padding: 5px 8px;
    background: var(--color-surface-alt);
    border-bottom: 1px solid var(--color-border);
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    color: var(--color-muted);
    vertical-align: middle;
}
.bulk-table td {
    padding: 4px 8px;
    border-bottom: 1px solid var(--color-border);
    box-sizing: border-box;
    vertical-align: middle;
}

/* Courier Dropdown Styling */
.courier-options-container {
    display: flex;
    flex-direction: column;
    width: 100%;
}

.courier-select-dropdown {
    width: 100%;
    max-width: 320px;
    padding: 3px 6px;
    height: 26px;
    border-radius: 4px;
    border: 1px solid var(--color-border);
    background: var(--color-surface);
    color: var(--color-text);
    font-size: 0.78rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.15s ease-in-out;
    outline: none;
    box-sizing: border-box;
}

.courier-select-dropdown:focus, .courier-select-dropdown:hover {
    border-color: var(--color-brand);
    box-shadow: 0 0 0 2px rgba(47, 109, 79, 0.1);
}

/* Dimensions Grid: Single Horizontal Row */
.dim-input-group {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 4px;
    width: 100%;
    min-width: 260px;
}

.dim-field-label {
    font-size: 0.68rem;
    font-weight: 600;
    color: var(--color-muted);
    display: block;
    margin-bottom: 1px;
    white-space: nowrap;
}

.dim-input-field {
    width: 100%;
    height: 22px;
    padding: 2px 4px;
    border-radius: 4px;
    border: 1px solid var(--color-border);
    font-size: 0.78rem;
    font-weight: 600;
    background: var(--color-surface);
    color: var(--color-text);
    transition: border-color 0.15s;
    box-sizing: border-box;
}

.dim-input-field:focus {
    outline: none;
    border-color: var(--color-brand);
}
</style>

<script>
(function() {
    'use strict';
    const CSRF = () => document.querySelector('meta[name="csrf-token"]').content;
    let rateCache = {};

    document.addEventListener('DOMContentLoaded', function() {
        fetchRatesForAllOrders();
    });

    // Toggle Header Filter Dropdown Menu
    window.toggleCourierFilterDropdown = function() {
        const menu = document.getElementById('courier-filter-menu');
        if (menu) {
            menu.style.display = (menu.style.display === 'none' || !menu.style.display) ? 'block' : 'none';
        }
    };

    document.addEventListener('click', function(e) {
        const btn = document.getElementById('courier-filter-btn');
        const menu = document.getElementById('courier-filter-menu');
        if (btn && menu && !btn.contains(e.target) && !menu.contains(e.target)) {
            menu.style.display = 'none';
        }
    });

    window.toggleAllHeaderCouriers = function(checked) {
        document.querySelectorAll('.courier-filter-item').forEach(cb => cb.checked = checked);
        onHeaderCourierFilterChange();
    };

    window.onHeaderCourierFilterChange = function() {
        const enabledCouriers = Array.from(document.querySelectorAll('.courier-filter-item:checked')).map(cb => cb.value.toLowerCase());
        const allCb = document.getElementById('header-select-all-couriers');
        const totalItems = document.querySelectorAll('.courier-filter-item').length;
        if (allCb) {
            allCb.checked = enabledCouriers.length === totalItems;
        }

        Object.keys(rateCache).forEach(orderId => {
            renderRateOptionsForOrder(orderId, rateCache[orderId], enabledCouriers);
        });

        autoSelectCheapest();
    };

    window.toggleSelectAll = function(checked) {
        document.querySelectorAll('.order-cb').forEach(cb => cb.checked = checked);
        recalculateTotals();
    };

    window.autoSelectCheapest = function() {
        document.querySelectorAll('.order-row').forEach(row => {
            const orderId = row.getAttribute('data-order-id');
            const selectEl = row.querySelector('.courier-select-dropdown');
            if (!selectEl) return;

            let cheapestOpt = null;
            let minRate = Infinity;

            Array.from(selectEl.options).forEach(opt => {
                if (!opt.disabled) {
                    const rate = parseFloat(opt.dataset.rate || Infinity);
                    if (!isNaN(rate) && rate > 0 && rate < minRate) {
                        minRate = rate;
                        cheapestOpt = opt;
                    }
                }
            });

            if (cheapestOpt) {
                selectEl.value = cheapestOpt.value;
                selectCourierFromDropdown(orderId, selectEl);
            }
        });
        recalculateTotals();
    };

    window.onDimensionChange = function(orderId) {
        if (window.dimTimers && window.dimTimers[orderId]) clearTimeout(window.dimTimers[orderId]);
        if (!window.dimTimers) window.dimTimers = {};

        window.dimTimers[orderId] = setTimeout(() => {
            fetchRatesForSingleOrder(orderId);
        }, 500);
    };

    function fetchRatesForAllOrders() {
        const statusEl = document.getElementById('rate-calc-status');
        if (statusEl) statusEl.style.display = 'inline-block';

        const payloadOrders = [];
        document.querySelectorAll('.order-row').forEach(row => {
            const orderId = row.getAttribute('data-order-id');
            const pincode = row.querySelector('.order-pincode').textContent.trim();
            const len = parseFloat(row.querySelector('.dim-len').value) || 10;
            const wid = parseFloat(row.querySelector('.dim-wid').value) || 10;
            const hgt = parseFloat(row.querySelector('.dim-hgt').value) || 10;
            const wgt = parseFloat(row.querySelector('.dim-wgt').value) || 500;

            payloadOrders.push({
                id: parseInt(orderId),
                length: len,
                width: wid,
                height: hgt,
                weight: wgt,
                pincode: pincode
            });
        });

        fetch('/api/shipments/check-all-rates', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CSRF()
            },
            body: JSON.stringify({ orders: payloadOrders })
        })
        .then(r => r.json())
        .then(data => {
            if (statusEl) statusEl.style.display = 'none';
            rateCache = data;
            
            const enabledCouriers = Array.from(document.querySelectorAll('.courier-filter-item:checked')).map(cb => cb.value.toLowerCase());
            renderRateOptions(data, enabledCouriers);
            autoSelectCheapest();
        })
        .catch(err => {
            console.error(err);
            if (statusEl) statusEl.innerHTML = '<span style="color:var(--color-danger)">Rate calculation error</span>';
        });
    }

    function fetchRatesForSingleOrder(orderId) {
        const row = document.getElementById('order-row-' + orderId);
        if (!row) return;

        const optionsContainer = document.getElementById('courier-options-' + orderId);
        if (optionsContainer) {
            optionsContainer.innerHTML = '<span style="color:var(--color-muted); font-size:0.8rem;">Recalculating rates...</span>';
        }

        const pincode = row.querySelector('.order-pincode').textContent.trim();
        const len = parseFloat(row.querySelector('.dim-len').value) || 10;
        const wid = parseFloat(row.querySelector('.dim-wid').value) || 10;
        const hgt = parseFloat(row.querySelector('.dim-hgt').value) || 10;
        const wgt = parseFloat(row.querySelector('.dim-wgt').value) || 500;

        fetch('/api/shipments/check-all-rates', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CSRF()
            },
            body: JSON.stringify({
                orders: [{
                    id: parseInt(orderId),
                    length: len, width: wid, height: hgt, weight: wgt, pincode: pincode
                }]
            })
        })
        .then(r => r.json())
        .then(data => {
            rateCache[orderId] = data[orderId] || [];
            const enabledCouriers = Array.from(document.querySelectorAll('.courier-filter-item:checked')).map(cb => cb.value.toLowerCase());
            renderRateOptionsForOrder(orderId, rateCache[orderId], enabledCouriers);
            recalculateTotals();
        });
    }

    function renderRateOptions(data, enabledCouriers = null) {
        Object.keys(data).forEach(orderId => {
            renderRateOptionsForOrder(orderId, data[orderId], enabledCouriers);
        });
        recalculateTotals();
    }

    function renderRateOptionsForOrder(orderId, couriers, enabledCouriers = null) {
        const container = document.getElementById('courier-options-' + orderId);
        if (!container) return;

        if (!couriers || couriers.length === 0) {
            container.innerHTML = '<span style="color:var(--color-danger); font-size:0.82rem; font-weight:600;">No serviceable couriers found</span>';
            return;
        }

        let filteredCouriers = couriers;
        if (enabledCouriers && Array.isArray(enabledCouriers) && enabledCouriers.length > 0) {
            filteredCouriers = couriers.filter(c => {
                return enabledCouriers.some(ec => {
                    const ecNorm = ec.toLowerCase().replace(/\s+/g, '');
                    const cNameNorm = (c.name || '').toLowerCase().replace(/\s+/g, '');
                    const cPartnerNorm = (c.partner || '').toLowerCase().replace(/\s+/g, '');
                    return cNameNorm.includes(ecNorm) || ecNorm.includes(cNameNorm) || cPartnerNorm.includes(ecNorm) || ecNorm.includes(cPartnerNorm);
                });
            });
        }

        if (filteredCouriers.length === 0) {
            container.innerHTML = '<span style="color:var(--color-muted); font-size:0.82rem; font-weight:600;">Filtered out by header selection</span>';
            const selectedRateEl = document.getElementById('selected-rate-' + orderId);
            if (selectedRateEl) selectedRateEl.textContent = '₹0.00';
            return;
        }

        // Identify lowest rate among serviceable filtered options (> 0)
        let minRate = Infinity;
        filteredCouriers.forEach(c => {
            const r = parseFloat(c.rate);
            if (c.serviceable && !isNaN(r) && r > 0 && r < minRate) {
                minRate = r;
            }
        });

        let selectHtml = `<select id="courier-select-${orderId}" class="courier-select-dropdown" onchange="selectCourierFromDropdown(${orderId}, this)">`;
        
        filteredCouriers.forEach((c) => {
            const isServ = c.serviceable;
            const etaStr = c.eta ? c.eta : '';
            const rateVal = parseFloat(c.rate || 0);
            const rateStr = isServ ? (rateVal > 0 ? '₹' + rateVal.toFixed(2) : 'Free') : 'N/A';
            const isCheapest = isServ && rateVal > 0 && (Math.abs(rateVal - minRate) < 0.01);
            const cheapestText = isCheapest ? ' ★ CHEAPEST' : '';

            const displayText = `${c.name} - ${rateStr}${etaStr ? ' (' + etaStr + ')' : ''}${cheapestText}`;

            selectHtml += `
                <option value="${c.name}" data-courier="${c.name}" data-rate="${c.rate}" data-eta="${etaStr}" data-cheapest="${isCheapest}" ${isServ ? '' : 'disabled'}>
                    ${displayText}
                </option>
            `;
        });
        selectHtml += `</select>`;

        container.innerHTML = selectHtml;

        const selectEl = document.getElementById(`courier-select-${orderId}`);
        if (selectEl) {
            selectCourierFromDropdown(orderId, selectEl);
        }
    }

    window.selectCourierFromDropdown = function(orderId, selectEl) {
        if (!selectEl || selectEl.selectedIndex < 0) return;
        const selectedOpt = selectEl.options[selectEl.selectedIndex];
        if (!selectedOpt) return;

        const rate = parseFloat(selectedOpt.dataset.rate || 0);
        const isServ = !selectedOpt.disabled;

        const selectedRateEl = document.getElementById('selected-rate-' + orderId);
        if (selectedRateEl) {
            selectedRateEl.textContent = isServ ? '₹' + rate.toFixed(2) : '₹0.00';
        }

        recalculateTotals();
    };

    window.recalculateTotals = function() {
        let selectedCount = 0;

        document.querySelectorAll('.order-row').forEach(row => {
            const cb = row.querySelector('.order-cb');
            if (cb && cb.checked) {
                selectedCount++;
            }
        });

        const countEl = document.getElementById('footer-selected-count');
        if (countEl) countEl.textContent = selectedCount + ' ' + (selectedCount === 1 ? 'Order' : 'Orders');
    };

    window.submitBulkBooking = function() {
        const globalWh = document.getElementById('global-warehouse').value;
        const selectedShipments = [];
        let validationError = null;

        document.querySelectorAll('.order-row').forEach(row => {
            const cb = row.querySelector('.order-cb');
            if (!cb || !cb.checked) return;

            const orderId = row.getAttribute('data-order-id');
            const pincode = row.querySelector('.order-pincode').textContent.trim();
            const len = parseFloat(row.querySelector('.dim-len').value) || 10;
            const wid = parseFloat(row.querySelector('.dim-wid').value) || 10;
            const hgt = parseFloat(row.querySelector('.dim-hgt').value) || 10;
            const wgt = parseFloat(row.querySelector('.dim-wgt').value) || 500;
            const selectEl = row.querySelector('.courier-select-dropdown');
            const selectedOpt = selectEl && selectEl.selectedIndex >= 0 ? selectEl.options[selectEl.selectedIndex] : null;

            if (!selectEl || !selectedOpt || selectedOpt.disabled) {
                const orderNum = row.querySelector('div').textContent.trim();
                validationError = `Please select a valid courier option for Order ${orderNum}`;
                return;
            }

            selectedShipments.push({
                order_id: parseInt(orderId),
                courier_name: selectedOpt.value,
                pincode: pincode,
                length: len,
                width: wid,
                height: hgt,
                weight: wgt,
                warehouse_id: globalWh || ''
            });
        });

        if (validationError) {
            if (typeof window.customConfirm === 'function') {
                window.customConfirm({
                    title: 'Validation Error',
                    message: validationError,
                    confirmText: 'OK',
                    alertOnly: true,
                    isDanger: true
                });
            } else {
                alert(validationError);
            }
            return;
        }

        if (selectedShipments.length === 0) {
            if (typeof window.customConfirm === 'function') {
                window.customConfirm({
                    title: 'No Orders Selected',
                    message: 'Please select at least one order to book.',
                    confirmText: 'OK',
                    alertOnly: true
                });
            } else {
                alert('Please select at least one order to book.');
            }
            return;
        }

        const count = selectedShipments.length;
        const confirmMsg = `Are you sure you want to book shipments for <strong>${count} selected order${count > 1 ? 's' : ''}</strong>?<br><br><span style="font-size:0.84rem; color:var(--color-text-muted);">Consignments will be booked with their selected courier partners and AWB tracking numbers will be generated.</span>`;

        const executeBulkBooking = function() {
            const modalOverlay = document.getElementById('booking-modal-overlay');
            const spinner = document.getElementById('booking-spinner-container');
            const resultsContainer = document.getElementById('booking-results-container');
            const footer = document.getElementById('booking-modal-footer');

            modalOverlay.style.display = 'flex';
            spinner.style.display = 'block';
            resultsContainer.style.display = 'none';
            footer.innerHTML = '';

            fetch('/api/shipments/bulk-create', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CSRF()
            },
            body: JSON.stringify({ shipments: selectedShipments })
        })
        .then(r => r.json())
        .then(res => {
            spinner.style.display = 'none';
            resultsContainer.style.display = 'block';

            let html = '';
            const hasBooked = res.results && res.results.length > 0;
            const hasFailed = res.failed && res.failed.length > 0;

            if (res.success && hasBooked) {
                const bannerBg = hasFailed ? '#fef3c7' : '#dcfce7';
                const bannerColor = hasFailed ? '#b45309' : '#16a34a';
                const bannerBorder = hasFailed ? '#fde68a' : '#bbf7d0';

                html += `<div style="padding:12px 16px; background:${bannerBg}; color:${bannerColor}; border:1px solid ${bannerBorder}; border-radius:10px; font-weight:600; margin-bottom:16px;">
                            ${res.message || 'Bulk shipments processed!'}
                         </div>`;

                html += `<div style="font-weight:700; font-size:0.88rem; margin-bottom:8px; color:var(--color-text);">Successfully Booked (${res.results.length})</div>`;
                html += `<table style="width:100%; border-collapse:collapse; font-size:0.84rem; margin-bottom:${hasFailed ? '20px' : '0'};">
                            <thead>
                                <tr style="background:var(--color-surface-alt); text-align:left;">
                                    <th style="padding:6px 10px; font-size:0.75rem; text-transform:uppercase; color:var(--color-muted);">Order #</th>
                                    <th style="padding:6px 10px; font-size:0.75rem; text-transform:uppercase; color:var(--color-muted);">Courier</th>
                                    <th style="padding:6px 10px; font-size:0.75rem; text-transform:uppercase; color:var(--color-muted);">Tracking / AWB Number</th>
                                    <th style="padding:6px 10px; font-size:0.75rem; text-transform:uppercase; color:var(--color-muted);">Status</th>
                                </tr>
                            </thead><tbody>`;

                res.results.forEach(item => {
                    html += `<tr style="border-bottom:1px solid var(--color-border);">
                                <td style="padding:6px 10px; font-weight:600; font-size:0.84rem;">#${item.order_number || item.order_id}</td>
                                <td style="padding:6px 10px; font-size:0.82rem;">${item.courier_name || '—'}</td>
                                <td style="padding:6px 10px; font-family:'IBM Plex Mono',monospace; font-weight:700; color:var(--color-brand); font-size:0.78rem;">
                                    ${item.tracking_number || '—'}
                                </td>
                                <td style="padding:6px 10px;">
                                    <span style="background:#dcfce7; color:#16a34a; padding:2px 6px; border-radius:4px; font-size:0.72rem; font-weight:700;">Booked</span>
                                </td>
                             </tr>`;
                });
                html += `</tbody></table>`;

                if (hasFailed) {
                    html += `<div style="font-weight:700; font-size:0.88rem; margin-bottom:8px; color:#dc2626;">Failed Bookings (${res.failed.length})</div>`;
                    html += `<table style="width:100%; border-collapse:collapse; font-size:0.84rem;">
                                <thead>
                                    <tr style="background:var(--color-surface-alt); text-align:left;">
                                        <th style="padding:6px 10px; font-size:0.75rem; text-transform:uppercase; color:var(--color-muted);">Order #</th>
                                        <th style="padding:6px 10px; font-size:0.75rem; text-transform:uppercase; color:var(--color-muted);">Courier</th>
                                        <th style="padding:6px 10px; font-size:0.75rem; text-transform:uppercase; color:var(--color-muted);">Error Reason</th>
                                    </tr>
                                </thead><tbody>`;

                    res.failed.forEach(item => {
                        html += `<tr style="border-bottom:1px solid var(--color-border);">
                                    <td style="padding:6px 10px; font-weight:600; font-size:0.84rem; color:#dc2626;">#${item.order_number || item.order_id}</td>
                                    <td style="padding:6px 10px; font-size:0.82rem;">${item.courier_name || '—'}</td>
                                    <td style="padding:6px 10px; font-size:0.80rem; color:#b91c1c;">
                                        ${item.error || 'Booking failed'}
                                    </td>
                                 </tr>`;
                    });
                    html += `</tbody></table>`;
                }
            } else {
                html += `<div style="padding:12px 16px; background:#fee2e2; color:#dc2626; border:1px solid #fecaca; border-radius:10px; font-weight:600; margin-bottom:16px;">
                            ${res.message || 'Failed to create bulk shipments.'}
                         </div>`;

                if (hasFailed) {
                    html += `<table style="width:100%; border-collapse:collapse; font-size:0.84rem;">
                                <thead>
                                    <tr style="background:var(--color-surface-alt); text-align:left;">
                                        <th style="padding:6px 10px; font-size:0.75rem; text-transform:uppercase; color:var(--color-muted);">Order #</th>
                                        <th style="padding:6px 10px; font-size:0.75rem; text-transform:uppercase; color:var(--color-muted);">Courier</th>
                                        <th style="padding:6px 10px; font-size:0.75rem; text-transform:uppercase; color:var(--color-muted);">Error Reason</th>
                                    </tr>
                                </thead><tbody>`;

                    res.failed.forEach(item => {
                        html += `<tr style="border-bottom:1px solid var(--color-border);">
                                    <td style="padding:6px 10px; font-weight:600; font-size:0.84rem; color:#dc2626;">#${item.order_number || item.order_id}</td>
                                    <td style="padding:6px 10px; font-size:0.82rem;">${item.courier_name || '—'}</td>
                                    <td style="padding:6px 10px; font-size:0.80rem; color:#b91c1c;">
                                        ${item.error || 'Booking failed'}
                                    </td>
                                 </tr>`;
                    });
                    html += `</tbody></table>`;
                } else if (res.errors) {
                    html += `<ul style="margin:0; padding-left:18px; font-size:0.84rem; color:#dc2626;">`;
                    Object.keys(res.errors).forEach(key => {
                        const errList = Array.isArray(res.errors[key]) ? res.errors[key] : [res.errors[key]];
                        errList.forEach(e => {
                            html += `<li style="margin-bottom:4px;">Order #${key}: ${e}</li>`;
                        });
                    });
                    html += `</ul>`;
                }
            }

            resultsContainer.innerHTML = html;

            if (hasBooked) {
                footer.innerHTML = `
                    <button type="button" class="btn" style="padding:10px 20px; border-radius:10px; background:var(--color-surface-alt); margin-right:8px;" onclick="document.getElementById('booking-modal-overlay').style.display='none'">Close</button>
                    <a href="{{ route('orders.index') }}" class="btn btn-primary" style="padding:10px 24px; font-weight:700; border-radius:10px;">
                        Return to Orders
                    </a>
                `;
            } else {
                footer.innerHTML = `
                    <button type="button" class="btn btn-primary" style="padding:10px 20px; border-radius:10px;" onclick="document.getElementById('booking-modal-overlay').style.display='none'">Close</button>
                `;
            }
        })
        .catch(err => {
            console.error(err);
            spinner.style.display = 'none';
            resultsContainer.style.display = 'block';
            resultsContainer.innerHTML = `<div style="padding:12px 16px; background:#fee2e2; color:#dc2626; border-radius:10px; font-weight:600;">
                Connection Exception: ${err.message}
            </div>`;
            footer.innerHTML = `<button type="button" class="btn" style="padding:10px 20px; border-radius:10px; background:var(--color-surface-alt);" onclick="document.getElementById('booking-modal-overlay').style.display='none'">Close</button>`;
        });
        };

        if (typeof window.customConfirm === 'function') {
            window.customConfirm({
                title: 'Confirm Bulk Shipment Booking',
                message: confirmMsg,
                confirmText: `Book ${count} Shipment${count > 1 ? 's' : ''}`,
                cancelText: 'Cancel'
            }, executeBulkBooking);
        } else if (confirm(`Are you sure you want to book shipments for ${count} selected order(s)?`)) {
            executeBulkBooking();
        }
    };
})();
</script>
@endsection
