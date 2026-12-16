@extends('layouts.app')

@section('content')
<div class="container-fluid" style="max-width: 1400px; margin: 0 auto; padding: 0;">
    @php
        $defaultWh = isset($warehouses) ? $warehouses->firstWhere('is_default', true) : null;
        $defaultWhId = $defaultWh ? $defaultWh->warehouse_id : (auth()->user()->warehouse ?: optional($warehouses->first())->warehouse_id);

        $from = request()->query('from');
        $backUrl = null;
        $backText = 'Back to Orders';

        if ($from === 'dashboard') {
            $backUrl = route('dashboard');
            $backText = 'Back to Dashboard';
        } elseif ($from === 'orders') {
            $backUrl = session('orders_last_url') ?: route('orders.index');
            $backText = 'Back to Orders';
        } else {
            $referer = request()->headers->get('referer');
            if ($referer && $referer !== url()->current()) {
                $backUrl = $referer;
                if (str_contains($referer, '/dashboard')) {
                    $backText = 'Back to Dashboard';
                } elseif (str_contains($referer, '/orders')) {
                    $backText = 'Back to Orders';
                }
            } else {
                $backUrl = url()->previous() && url()->previous() !== url()->current() ? url()->previous() : route('orders.index');
                if (str_contains($backUrl, '/dashboard')) {
                    $backText = 'Back to Dashboard';
                }
            }
        }
    @endphp
    <input type="hidden" id="global-warehouse" value="{{ $defaultWhId }}">

    {{-- Header Navigation Bar --}}
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; flex-wrap: wrap; gap: 12px;">
        <div style="display: flex; align-items: center; gap: 12px;">
            <a href="{{ $backUrl }}" onclick="if(window.history.length > 1) { event.preventDefault(); window.history.back(); }" class="btn" style="background: var(--color-surface); border: 1px solid var(--color-border); padding: 5px 12px; font-weight: 600; border-radius: 6px; display: inline-flex; align-items: center; gap: 6px; height: 30px;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
                {{ $backText }}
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
            <button type="button" id="btn-check-rates" class="btn" onclick="fetchRatesForAllOrders()" style="background: var(--color-brand); border: 1.5px solid var(--color-brand); color: #fff; font-weight: 600; padding: 5px 14px; border-radius: 6px; cursor: pointer; transition: all 0.15s ease; display: inline-flex; align-items: center; gap: 6px; height: 30px;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <span id="btn-check-rates-text">Check Rates</span>
            </button>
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
            <span id="rate-calc-status" style="font-size: 0.80rem; color: var(--color-muted); font-weight: 500;">
                Click "Check Rates" to fetch courier options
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
                        <th style="width: 175px; padding: 6px 8px;">Box Pack & Value</th>
                        <th style="width: 220px; padding: 6px 8px;">Dimensions & Weight</th>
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
                    @php
                        $bulkOrderStates = [];
                    @endphp
                    @foreach($orders as $order)
                        @php
                            $len = floatval($order->length > 0 ? $order->length : 10);
                            $wid = floatval($order->width > 0 ? $order->width : 10);
                            $hgt = floatval($order->height > 0 ? $order->height : 10);
                            $wgt = floatval($order->weight > 0 ? $order->weight : 500); // grams
                            $deadWtKg = $wgt > 0 ? ($wgt / 1000) : 0;
                            $deadWtFormatted = $deadWtKg > 0 ? (rtrim(rtrim(number_format($deadWtKg, 2), '0'), '.') . 'kg') : '0kg';
                            $volumetricKg = ($len > 0 && $wid > 0 && $hgt > 0) ? (($len * $wid * $hgt) / 5000) : 0;
                            $volFormatted = $volumetricKg > 0 ? (rtrim(rtrim(number_format($volumetricKg, 2), '0'), '.') . 'kg') : '0kg';
                            $blueDartVolKg = ($len > 0 && $wid > 0 && $hgt > 0) ? (($len * $wid * $hgt * 7) / 27000) : 0;
                            $blueDartVolFormatted = $blueDartVolKg > 0 ? (rtrim(rtrim(number_format($blueDartVolKg, 2), '0'), '.') . 'kg') : '0kg';
                            $resolvedPackData = $order->resolveBookingItemsAndPackSize();
                            $bulkOrderStates[$order->id] = $resolvedPackData;
                            $totalPlantsCount = collect($resolvedPackData['items'])->sum('quantity');
                        @endphp
                        <tr id="order-row-{{ $order->id }}" class="order-row" data-order-id="{{ $order->id }}">
                            <td style="text-align: center; vertical-align: middle; padding: 4px 8px;">
                                <input type="checkbox" class="order-cb" value="{{ $order->id }}" checked onchange="recalculateTotals()" style="accent-color: var(--color-brand); width: 14px; height: 14px; cursor: pointer; vertical-align: middle;">
                            </td>
                            <td style="vertical-align: middle; padding: 4px 8px;">
                                <div style="font-weight: 600; font-size: 0.84rem; color: var(--color-text);">
                                    {{ $order->customer_name ?: '—' }}
                                </div>
                                <div style="font-weight: 700; font-family: 'IBM Plex Mono', monospace; color: var(--color-brand); font-size: 0.84rem;">
                                    #{{ $order->order_number }}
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
                            <td style="vertical-align: middle; padding: 6px 8px;">
                                <div style="display: flex; align-items: center; gap: 6px; margin-bottom: 4px;">
                                    <label for="bulk-pack-size-{{ $order->id }}" style="font-size: 0.70rem; color: var(--color-muted); margin: 0; white-space: nowrap;">Pack:</label>
                                    <input type="number"
                                           min="1"
                                           step="1"
                                           id="bulk-pack-size-{{ $order->id }}"
                                           class="form-control bulk-pack-size-input"
                                           value="{{ $resolvedPackData['box_pack_size'] }}"
                                           oninput="onBulkPackSizeChange({{ $order->id }}, this.value)"
                                           style="width: 68px; padding: 3px 6px; font-size: 0.80rem; font-weight: 700; font-family: 'IBM Plex Mono', monospace; text-align: center; border-radius: 5px; border: 1px solid var(--color-border); background: var(--color-surface); color: var(--color-text);">
                                </div>
                                <div style="font-size: 0.72rem; color: var(--color-muted); line-height: 1.25;">
                                    <span id="bulk-total-qty-{{ $order->id }}">{{ $totalPlantsCount }}</span> plant{{ $totalPlantsCount === 1 ? '' : 's' }} ·
                                    <strong id="bulk-order-amount-{{ $order->id }}" style="font-family: 'IBM Plex Mono', monospace; color: var(--color-text);">₹{{ number_format((float) $resolvedPackData['amount'], 2, '.', '') }}</strong>
                                </div>
                            </td>
                            <td style="vertical-align: middle; padding: 6px 8px;">
                                <input type="hidden" class="dim-len" value="{{ $len }}">
                                <input type="hidden" class="dim-wid" value="{{ $wid }}">
                                <input type="hidden" class="dim-hgt" value="{{ $hgt }}">
                                <input type="hidden" class="dim-wgt" value="{{ $wgt }}">

                                <div class="dimensions-cell" id="dim-cell-{{ $order->id }}">
                                    <div class="dim-values">
                                        <div class="dim-text-dims" style="font-weight:600; color:var(--color-text);">
                                            {{ $len }} x {{ $wid }} x {{ $hgt }} (cm)
                                        </div>
                                        <div class="dim-text-dead" style="color:var(--color-text-muted, #64748b); font-size:0.73rem;">
                                            Weight: <span class="val" style="color:var(--color-text); font-weight:600;">{{ $deadWtFormatted }}</span>
                                        </div>
                                        <div class="dim-text-vol-bd" style="color:var(--color-text-muted, #64748b); font-size:0.73rem;">
                                            Blue Dart Vol: <span class="val-bd" style="color:var(--color-text); font-weight:600;">{{ $blueDartVolFormatted }}</span>
                                        </div>
                                        <div class="dim-text-vol" style="color:var(--color-text-muted, #64748b); font-size:0.73rem;">
                                            Other Vol (/5000): <span class="val" style="color:var(--color-text); font-weight:600;">{{ $volFormatted }}</span>
                                        </div>
                                    </div>
                                    <div>
                                        <button type="button" 
                                                class="btn-edit-dimensions" 
                                                id="dim-btn-{{ $order->id }}"
                                                data-order-id="{{ $order->id }}"
                                                data-length="{{ $len }}"
                                                data-width="{{ $wid }}"
                                                data-height="{{ $hgt }}"
                                                data-weight="{{ $wgt }}"
                                                data-ordernum="{{ $order->order_number }}"
                                                onclick="openEditDimensionsModal({{ $order->id }}, event)"
                                                title="Edit Dimensions & Weight">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M17 3a2.828 2.828 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z"></path>
                                            </svg>
                                        </button>
                                    </div>
                                </div>
                            </td>
                            <td style="vertical-align: middle; padding: 4px 8px;">
                                <div id="courier-options-{{ $order->id }}" class="courier-options-container">
                                    <span style="color: var(--color-muted); font-size: 0.76rem;">Rates not checked yet</span>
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
            <div>
                <span style="font-size: 0.75rem; font-weight: 700; color: var(--color-muted); display: block; letter-spacing: 0.5px; text-transform: uppercase;">TOTAL ORDER VALUE</span>
                <strong id="footer-total-order-value" style="font-size: 1.15rem; font-family: 'IBM Plex Mono', monospace; color: var(--color-brand);">₹0.00</strong>
            </div>
        </div>

        <div style="display: flex; align-items: center; gap: 14px;">
            <a href="{{ $backUrl }}" onclick="if(window.history.length > 1) { event.preventDefault(); window.history.back(); }" class="btn" style="padding: 10px 20px; font-weight: 600; border-radius: 10px; background: var(--color-surface-alt); border: 1px solid var(--color-border); text-decoration: none;">Cancel</a>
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

{{-- ── Edit Dimensions Modal ──────────────────────── --}}
<div id="edit-dimensions-modal" style="
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(15, 23, 42, 0.5);
    backdrop-filter: blur(5px);
    -webkit-backdrop-filter: blur(5px);
    z-index: 99999;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transition: opacity 180ms ease;
">
    <div class="edit-dimensions-card" style="
        background: var(--color-surface);
        border: 1px solid var(--color-border);
        border-radius: 16px;
        box-shadow: 0 20px 50px rgba(15, 23, 42, 0.2);
        width: 100%;
        max-width: 440px;
        padding: 24px;
        transform: scale(0.95);
        transition: transform 180ms cubic-bezier(0.34, 1.56, 0.64, 1);
        position: relative;
    ">
        {{-- Header --}}
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:18px; border-bottom:1px solid var(--color-border); padding-bottom:14px;">
            <div>
                <h3 style="font-size:1.1rem; font-weight:700; color:var(--color-text); margin:0; display:flex; align-items:center; gap:8px;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:var(--color-brand);"><path d="M17 3a2.828 2.828 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z"></path></svg>
                    Edit Dimensions & Weight
                </h3>
                <div style="font-size:0.78rem; color:var(--color-muted); margin-top:2px;">
                    Order: <strong id="modal-dim-ordernum" style="font-family:'IBM Plex Mono',monospace; color:var(--color-text);">—</strong>
                </div>
            </div>
            <button type="button" onclick="closeEditDimensionsModal()" style="background:none; border:none; color:var(--color-muted); cursor:pointer; padding:6px; border-radius:6px; display:inline-flex; align-items:center; justify-content:center; transition:background 120ms ease;" onmouseover="this.style.background='var(--color-surface-hover, rgba(0,0,0,0.05))'" onmouseout="this.style.background='none'">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>

        <input type="hidden" id="modal-dim-order-id" value="">

        {{-- Inputs Grid --}}
        <div style="display:flex; flex-direction:column; gap:14px; margin-bottom:18px;">
            {{-- Dimensions L x W x H --}}
            <div>
                <label style="display:block; font-size:0.82rem; font-weight:600; color:var(--color-text); margin-bottom:6px;">
                    Package Dimensions (cm)
                </label>
                <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:8px;">
                    <div>
                        <span style="font-size:0.72rem; color:var(--color-muted); display:block; margin-bottom:2px;">Length (L)</span>
                        <input type="number" step="0.01" min="0" id="modal-dim-length" class="form-control" style="width:100%; padding:7px 10px; font-size:0.85rem; border-radius:6px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text);" placeholder="L (cm)" oninput="updateModalCalculations()">
                    </div>
                    <div>
                        <span style="font-size:0.72rem; color:var(--color-muted); display:block; margin-bottom:2px;">Width (W)</span>
                        <input type="number" step="0.01" min="0" id="modal-dim-width" class="form-control" style="width:100%; padding:7px 10px; font-size:0.85rem; border-radius:6px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text);" placeholder="W (cm)" oninput="updateModalCalculations()">
                    </div>
                    <div>
                        <span style="font-size:0.72rem; color:var(--color-muted); display:block; margin-bottom:2px;">Height (H)</span>
                        <input type="number" step="0.01" min="0" id="modal-dim-height" class="form-control" style="width:100%; padding:7px 10px; font-size:0.85rem; border-radius:6px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text);" placeholder="H (cm)" oninput="updateModalCalculations()">
                    </div>
                </div>
            </div>

            {{-- Dead Weight --}}
            <div>
                <label style="display:block; font-size:0.82rem; font-weight:600; color:var(--color-text); margin-bottom:4px;">
                    Dead Weight (grams)
                </label>
                <input type="number" step="1" min="0" id="modal-dim-weight" class="form-control" style="width:100%; padding:7px 10px; font-size:0.85rem; border-radius:6px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text);" placeholder="e.g. 1000 for 1kg" oninput="updateModalCalculations()">
                <div style="font-size:0.72rem; color:var(--color-muted); margin-top:3px;">
                    Enter weight in grams (e.g. 1000 = 1 kg, 500 = 0.5 kg)
                </div>
            </div>

            {{-- Live Calculation Box (Display Only) --}}
            <div style="background:var(--color-surface-alt, rgba(0,0,0,0.02)); border:1px solid var(--color-border); border-radius:8px; padding:10px 14px;">
                <div style="font-size:0.75rem; font-weight:700; text-transform:uppercase; letter-spacing:0.5px; color:var(--color-muted); margin-bottom:6px;">Calculated Weights</div>
                <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:10px; font-size:0.80rem;">
                    <div>
                        <div style="color:var(--color-muted); font-size:0.72rem;">Dead Wt:</div>
                        <div style="font-weight:700; color:var(--color-text); font-family:'IBM Plex Mono',monospace;" id="modal-calc-dead">0kg</div>
                    </div>
                    <div>
                        <div style="color:var(--color-muted); font-size:0.72rem;">Blue Dart Vol:</div>
                        <div style="font-weight:700; color:var(--color-text); font-family:'IBM Plex Mono',monospace;" id="modal-calc-vol-bd">0kg</div>
                    </div>
                    <div>
                        <div style="color:var(--color-muted); font-size:0.72rem;">Other Vol (/5000):</div>
                        <div style="font-weight:700; color:var(--color-text); font-family:'IBM Plex Mono',monospace;" id="modal-calc-vol">0kg</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Actions --}}
        <div style="display:flex; justify-content:flex-end; gap:10px; border-top:1px solid var(--color-border); padding-top:14px;">
            <button type="button" class="btn" onclick="closeEditDimensionsModal()" style="padding:7px 16px; font-size:0.85rem;">Cancel</button>
            <button type="button" class="btn btn-primary" id="modal-dim-save-btn" onclick="submitDimensionsModal()" style="padding:7px 18px; font-size:0.85rem; display:inline-flex; align-items:center; gap:6px;">
                <span id="modal-dim-save-text">Save Changes</span>
            </button>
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

/* Dimensions Cell & Edit Button (matching orders table) */
.dimensions-cell {
    display: inline-flex;
    align-items: center;
    justify-content: flex-start;
    gap: 8px;
}
.dimensions-cell .dim-values {
    display: flex;
    flex-direction: column;
    gap: 2px;
    font-size: 0.76rem;
    color: var(--color-text);
    line-height: 1.25;
}
.btn-edit-dimensions {
    background: none;
    border: none;
    padding: 4px;
    border-radius: 4px;
    color: var(--color-muted);
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: all 140ms ease;
}
.btn-edit-dimensions:hover:not(:disabled) {
    color: var(--color-brand);
    background: var(--color-surface-alt);
}
.btn-edit-dimensions:disabled {
    opacity: 0.35;
    cursor: not-allowed;
}
</style>

<script>
(function() {
    'use strict';
    const CSRF = () => document.querySelector('meta[name="csrf-token"]').content;
    const bulkPackState = @json($bulkOrderStates ?? []);
    let rateCache = {};
    let isFetchingRates = false;

    document.addEventListener('DOMContentLoaded', function() {
        recalculateTotals();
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

        if (Object.keys(rateCache).length > 0) {
            autoSelectCheapest();
        }
    };

    window.toggleSelectAll = function(checked) {
        document.querySelectorAll('.order-cb').forEach(cb => cb.checked = checked);
        recalculateTotals();
    };

    window.autoSelectCheapest = function() {
        if (!rateCache || Object.keys(rateCache).length === 0) {
            fetchRatesForAllOrders();
            return;
        }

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

    function formatWeightDisplay(gramsOrKg) {
        const val = parseFloat(gramsOrKg) || 0;
        if (val <= 0) return '0kg';
        const kg = val / 1000;
        return parseFloat(kg.toFixed(2)) + 'kg';
    }

    function formatVolumetricDisplay(length, width, height) {
        if (length <= 0 || width <= 0 || height <= 0) return '0kg';
        const volKg = (length * width * height) / 5000;
        return parseFloat(volKg.toFixed(2)) + 'kg';
    }

    function formatBlueDartVolumetricDisplay(length, width, height) {
        if (length <= 0 || width <= 0 || height <= 0) return '0kg';
        const volKg = (length * width * height * 7) / 27000;
        return parseFloat(volKg.toFixed(2)) + 'kg';
    }

    window.openEditDimensionsModal = function(orderId, event) {
        if (event) {
            event.stopPropagation();
        }
        const btn = document.getElementById(`dim-btn-${orderId}`);
        if (!btn) return;

        const length = btn.getAttribute('data-length') || '0';
        const width = btn.getAttribute('data-width') || '0';
        const height = btn.getAttribute('data-height') || '0';
        const weight = btn.getAttribute('data-weight') || '0';
        const orderNum = btn.getAttribute('data-ordernum') || '';

        document.getElementById('modal-dim-order-id').value = orderId;
        document.getElementById('modal-dim-ordernum').textContent = orderNum ? `#${orderNum}` : `#${orderId}`;
        document.getElementById('modal-dim-length').value = parseFloat(length) || '';
        document.getElementById('modal-dim-width').value = parseFloat(width) || '';
        document.getElementById('modal-dim-height').value = parseFloat(height) || '';
        document.getElementById('modal-dim-weight').value = parseFloat(weight) || '';

        updateModalCalculations();

        const modal = document.getElementById('edit-dimensions-modal');
        const card = modal.querySelector('.edit-dimensions-card');
        modal.style.display = 'flex';
        requestAnimationFrame(() => {
            modal.style.opacity = '1';
            if (card) card.style.transform = 'scale(1)';
            setTimeout(() => {
                const lInput = document.getElementById('modal-dim-length');
                if (lInput) lInput.focus();
            }, 50);
        });
    };

    window.closeEditDimensionsModal = function() {
        const modal = document.getElementById('edit-dimensions-modal');
        if (!modal) return;
        const card = modal.querySelector('.edit-dimensions-card');
        modal.style.opacity = '0';
        if (card) card.style.transform = 'scale(0.95)';
        setTimeout(() => {
            modal.style.display = 'none';
        }, 180);
    };

    window.updateModalCalculations = function() {
        const l = parseFloat(document.getElementById('modal-dim-length').value) || 0;
        const w = parseFloat(document.getElementById('modal-dim-width').value) || 0;
        const h = parseFloat(document.getElementById('modal-dim-height').value) || 0;
        const wt = parseFloat(document.getElementById('modal-dim-weight').value) || 0;

        document.getElementById('modal-calc-dead').textContent = formatWeightDisplay(wt);
        document.getElementById('modal-calc-vol-bd').textContent = formatBlueDartVolumetricDisplay(l, w, h);
        document.getElementById('modal-calc-vol').textContent = formatVolumetricDisplay(l, w, h);
    };

    window.submitDimensionsModal = function() {
        const orderId = document.getElementById('modal-dim-order-id').value;
        if (!orderId) return;

        const length = parseFloat(document.getElementById('modal-dim-length').value) || 0;
        const width = parseFloat(document.getElementById('modal-dim-width').value) || 0;
        const height = parseFloat(document.getElementById('modal-dim-height').value) || 0;
        const weight = parseFloat(document.getElementById('modal-dim-weight').value) || 0;

        const saveBtn = document.getElementById('modal-dim-save-btn');
        const saveText = document.getElementById('modal-dim-save-text');
        saveBtn.disabled = true;
        saveText.textContent = 'Saving...';

        fetch(`/orders/${orderId}/dimensions`, {
            method: 'PATCH',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CSRF(),
                'Accept': 'application/json'
            },
            body: JSON.stringify({ length, width, height, weight })
        })
        .then(response => {
            if (!response.ok) {
                return response.json().then(err => { throw err; });
            }
            return response.json();
        })
        .then(data => {
            saveBtn.disabled = false;
            saveText.textContent = 'Save Changes';

            if (data.success) {
                // Update hidden inputs in the row
                const row = document.getElementById(`order-row-${orderId}`);
                if (row) {
                    const lenInp = row.querySelector('.dim-len');
                    const widInp = row.querySelector('.dim-wid');
                    const hgtInp = row.querySelector('.dim-hgt');
                    const wgtInp = row.querySelector('.dim-wgt');
                    if (lenInp) lenInp.value = length;
                    if (widInp) widInp.value = width;
                    if (hgtInp) hgtInp.value = height;
                    if (wgtInp) wgtInp.value = weight;
                }

                // Update dimensions cell text
                const cell = document.getElementById(`dim-cell-${orderId}`);
                const btn = document.getElementById(`dim-btn-${orderId}`);
                if (cell) {
                    const dimsEl = cell.querySelector('.dim-text-dims');
                    const deadEl = cell.querySelector('.dim-text-dead .val');
                    const volBdEl = cell.querySelector('.dim-text-vol-bd .val-bd');
                    const volEl = cell.querySelector('.dim-text-vol .val');

                    if (dimsEl) dimsEl.textContent = `${length} x ${width} x ${height} (cm)`;
                    if (deadEl) deadEl.textContent = formatWeightDisplay(weight);
                    if (volBdEl) volBdEl.textContent = formatBlueDartVolumetricDisplay(length, width, height);
                    if (volEl) volEl.textContent = formatVolumetricDisplay(length, width, height);

                    // Flash cell feedback
                    cell.style.transition = 'background 250ms ease';
                    cell.style.background = 'rgba(16, 185, 129, 0.15)';
                    cell.style.borderRadius = '6px';
                    setTimeout(() => {
                        cell.style.background = 'transparent';
                    }, 1000);
                }

                if (btn) {
                    btn.setAttribute('data-length', length);
                    btn.setAttribute('data-width', width);
                    btn.setAttribute('data-height', height);
                    btn.setAttribute('data-weight', weight);
                }

                closeEditDimensionsModal();

                // If rates were already fetched, recalculate for this order
                if (rateCache && Object.keys(rateCache).length > 0) {
                    fetchRatesForSingleOrder(orderId);
                }
            }
        })
        .catch(err => {
            saveBtn.disabled = false;
            saveText.textContent = 'Save Changes';
            console.error(err);
            let msg = 'Failed to save dimensions.';
            if (err && err.errors) {
                msg += '\n' + Object.values(err.errors).flat().join('\n');
            } else if (err && err.message) {
                msg += '\n' + err.message;
            }
            alert(msg);
        });
    };

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeEditDimensionsModal();
        } else if (e.key === 'Enter') {
            const modal = document.getElementById('edit-dimensions-modal');
            if (modal && modal.style.display === 'flex') {
                submitDimensionsModal();
            }
        }
    });

    document.addEventListener('click', function(e) {
        const modal = document.getElementById('edit-dimensions-modal');
        if (modal && e.target === modal) {
            closeEditDimensionsModal();
        }
    });

    function refreshBulkOrderPackRowUI(orderId) {
        const state = bulkPackState[orderId];
        if (!state) return;

        let totalQty = 0;
        let totalAmt = 0;
        (state.items || []).forEach(it => {
            totalQty += Math.max(1, parseInt(it.quantity) || 1);
            totalAmt += parseFloat(it.line_total) || 0;
        });
        state.amount = parseFloat(totalAmt.toFixed(2));
        if ((state.items || []).length > 0) {
            state.box_pack_size = Math.max(1, parseInt(state.items[0].quantity) || 1);
        }

        const packInput = document.getElementById(`bulk-pack-size-${orderId}`);
        const qtyEl = document.getElementById(`bulk-total-qty-${orderId}`);
        const amtEl = document.getElementById(`bulk-order-amount-${orderId}`);

        if (packInput && parseInt(packInput.value) !== state.box_pack_size) {
            packInput.value = state.box_pack_size;
        }
        if (qtyEl) {
            qtyEl.textContent = totalQty;
            if (qtyEl.nextSibling && qtyEl.nextSibling.nodeType === Node.TEXT_NODE) {
                qtyEl.nextSibling.textContent = ` plant${totalQty === 1 ? '' : 's'} · `;
            }
        }
        if (amtEl) {
            amtEl.textContent = '₹' + state.amount.toFixed(2);
        }

        recalculateTotals();
    }

    window.onBulkPackSizeChange = function(orderId, rawVal) {
        const state = bulkPackState[orderId];
        if (!state) return;
        const newPack = Math.max(1, parseInt(rawVal) || 1);
        state.box_pack_size = newPack;

        (state.items || []).forEach(it => {
            it.quantity = newPack;
            it.line_total = parseFloat((newPack * (parseFloat(it.unit_price) || 0)).toFixed(2));
        });

        refreshBulkOrderPackRowUI(orderId);
    };

    window.fetchRatesForAllOrders = function() {
        if (isFetchingRates) return;
        isFetchingRates = true;

        const btn = document.getElementById('btn-check-rates');
        const btnText = document.getElementById('btn-check-rates-text');
        if (btn) btn.disabled = true;
        if (btnText) btnText.innerHTML = '<span class="spinner" style="display:inline-block; width:11px; height:11px; border:2px solid currentColor; border-right-color:transparent; border-radius:50%; animation:spin 0.6s linear infinite; vertical-align:middle; margin-right:4px;"></span> Checking...';

        const statusEl = document.getElementById('rate-calc-status');
        if (statusEl) {
            statusEl.style.display = 'inline-block';
            statusEl.style.color = 'var(--color-brand)';
            statusEl.style.fontWeight = '600';
            statusEl.innerHTML = '<span class="spinner" style="display:inline-block; width:12px; height:12px; border:2px solid currentColor; border-right-color:transparent; border-radius:50%; animation:spin 0.6s linear infinite; vertical-align:middle; margin-right:4px;"></span> Calculating live courier rates...';
        }

        // Show fetching in row containers if options not yet loaded
        document.querySelectorAll('.order-row').forEach(row => {
            const orderId = row.getAttribute('data-order-id');
            const container = document.getElementById('courier-options-' + orderId);
            if (container && (!rateCache[orderId] || rateCache[orderId].length === 0)) {
                container.innerHTML = '<span style="color:var(--color-muted); font-size:0.76rem;">Fetching live rates...</span>';
            }
        });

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
            isFetchingRates = false;
            if (btn) btn.disabled = false;
            if (btnText) btnText.textContent = 'Refresh Rates';
            if (statusEl) {
                statusEl.style.color = 'var(--color-brand)';
                statusEl.style.fontWeight = '600';
                statusEl.innerHTML = '✓ Live rates loaded';
            }
            rateCache = data;
            
            const enabledCouriers = Array.from(document.querySelectorAll('.courier-filter-item:checked')).map(cb => cb.value.toLowerCase());
            renderRateOptions(data, enabledCouriers);
            autoSelectCheapest();
        })
        .catch(err => {
            console.error(err);
            isFetchingRates = false;
            if (btn) btn.disabled = false;
            if (btnText) btnText.textContent = 'Check Rates';
            if (statusEl) statusEl.innerHTML = '<span style="color:var(--color-danger)">Rate calculation error</span>';
        });
    };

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
        let selectedTotalValue = 0;

        document.querySelectorAll('.order-row').forEach(row => {
            const cb = row.querySelector('.order-cb');
            if (cb && cb.checked) {
                selectedCount++;
                const orderId = row.getAttribute('data-order-id');
                if (bulkPackState[orderId]) {
                    selectedTotalValue += parseFloat(bulkPackState[orderId].amount) || 0;
                }
            }
        });

        const countEl = document.getElementById('footer-selected-count');
        if (countEl) countEl.textContent = selectedCount + ' ' + (selectedCount === 1 ? 'Order' : 'Orders');
        const valEl = document.getElementById('footer-total-order-value');
        if (valEl) valEl.textContent = '₹' + selectedTotalValue.toFixed(2);
    };

    window.submitBulkBooking = function() {
        if (!rateCache || Object.keys(rateCache).length === 0) {
            const msg = 'Please click "Check Rates" to load courier options before booking shipments.';
            if (typeof window.customConfirm === 'function') {
                window.customConfirm({
                    title: 'Check Rates Required',
                    message: msg,
                    confirmText: 'OK',
                    alertOnly: true,
                    isDanger: true
                });
            } else {
                alert(msg);
            }
            return;
        }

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

            const packState = bulkPackState[orderId] || null;
            const packInputEl = document.getElementById(`bulk-pack-size-${orderId}`);
            const boxPackSize = packInputEl
                ? Math.max(1, parseInt(packInputEl.value) || 1)
                : (packState ? Math.max(1, parseInt(packState.box_pack_size) || 1) : 1);
            const selectedItems = packState && Array.isArray(packState.items)
                ? packState.items
                    .filter(it => it.selected !== false)
                    .map(it => ({
                        product_name: it.product_name,
                        sku: it.sku,
                        quantity: Math.max(1, parseInt(it.quantity) || 1),
                        unit_price: parseFloat(it.unit_price) || 0,
                        line_total: parseFloat(it.line_total) || 0,
                    }))
                : null;

            if (packState && Array.isArray(packState.items) && packState.items.length > 0 && (!selectedItems || selectedItems.length === 0)) {
                const orderNum = row.querySelector('div').textContent.trim();
                validationError = `Please keep at least one item in the master box for Order ${orderNum}`;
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
                box_pack_size: boxPackSize,
                items: selectedItems && selectedItems.length ? selectedItems : null,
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
                        const shipBadge = item.order_created_on_shipmozo
                            ? `<div style="margin-bottom:4px;"><span style="background:#fef3c7; color:#b45309; padding:2px 6px; border-radius:4px; font-size:0.70rem; font-weight:700;">Created on Shipmozo${item.ship_id ? ' (ID: ' + item.ship_id + ')' : ''}</span></div>`
                            : '';
                        html += `<tr style="border-bottom:1px solid var(--color-border);">
                                    <td style="padding:6px 10px; font-weight:600; font-size:0.84rem; color:#dc2626;">#${item.order_number || item.order_id}</td>
                                    <td style="padding:6px 10px; font-size:0.82rem;">${item.courier_name || '—'}</td>
                                    <td style="padding:6px 10px; font-size:0.80rem; color:${item.order_created_on_shipmozo ? '#92400e' : '#b91c1c'};">
                                        ${shipBadge}
                                        ${item.error || 'Booking failed'}
                                    </td>
                                 </tr>`;
                    });
                    html += `</tbody></table>`;
                }
            } else {
                const hasShipmozoPartial = hasFailed && res.failed.some(item => item.order_created_on_shipmozo);
                html += `<div style="padding:12px 16px; background:${hasShipmozoPartial ? '#fef3c7' : '#fee2e2'}; color:${hasShipmozoPartial ? '#b45309' : '#dc2626'}; border:1px solid ${hasShipmozoPartial ? '#fde68a' : '#fecaca'}; border-radius:10px; font-weight:600; margin-bottom:16px;">
                            ${hasShipmozoPartial ? 'Not serviceable for selected courier, but order(s) created on Shipmozo.' : (res.message || 'Failed to create bulk shipments.')}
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
                        const shipBadge = item.order_created_on_shipmozo
                            ? `<div style="margin-bottom:4px;"><span style="background:#fef3c7; color:#b45309; padding:2px 6px; border-radius:4px; font-size:0.70rem; font-weight:700;">Created on Shipmozo${item.ship_id ? ' (ID: ' + item.ship_id + ')' : ''}</span></div>`
                            : '';
                        html += `<tr style="border-bottom:1px solid var(--color-border);">
                                    <td style="padding:6px 10px; font-weight:600; font-size:0.84rem; color:#dc2626;">#${item.order_number || item.order_id}</td>
                                    <td style="padding:6px 10px; font-size:0.82rem;">${item.courier_name || '—'}</td>
                                    <td style="padding:6px 10px; font-size:0.80rem; color:${item.order_created_on_shipmozo ? '#92400e' : '#b91c1c'};">
                                        ${shipBadge}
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
                    <button type="button" class="btn" style="padding:10px 20px; border-radius:10px; background:var(--color-surface-alt); margin-right:8px;" onclick="if(window.history.length > 1){window.history.back();}else{window.location.href='{{ $backUrl }}';}">Close</button>
                    <a href="{{ $backUrl }}" class="btn btn-primary" style="padding:10px 24px; font-weight:700; border-radius:10px; text-decoration: none;">
                        {{ $backText }}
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
