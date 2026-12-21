@extends('layouts.app')

@php
    $from = request()->query('from');
    $backUrl = session('orders_last_url') ?: route('orders.index');
    $backText = 'Back to Orders';

    if ($from === 'manifest') {
        $backUrl = route('manifest.index');
        $backText = 'Back to Manifest';
    } elseif ($from === 'shipments') {
        $backUrl = route('shipments.index');
        $backText = 'Back to Shipment';
    } elseif ($from === 'dashboard') {
        $backUrl = route('dashboard');
        $backText = 'Back to Dashboard';
    } elseif ($from === 'orders') {
        $backUrl = session('orders_last_url') ?: route('orders.index');
        $backText = 'Back to Orders';
    } else {
        $referer = request()->headers->get('referer');
        if ($referer && $referer !== url()->current()) {
            $backUrl = $referer;
            if (str_contains($referer, '/manifest')) {
                $backText = 'Back to Manifest';
            } elseif (str_contains($referer, '/shipments')) {
                $backText = 'Back to Shipment';
            } elseif (str_contains($referer, '/dashboard')) {
                $backText = 'Back to Dashboard';
            }
        } elseif (session()->has('orders_last_url')) {
            $backUrl = session('orders_last_url');
        }
    }
@endphp

@section('page_title', 'Order #' . $order->order_number)
@section('page_subtitle', 'Review order specifications, shipping destination, fulfillment status, and activity history')

@section('page_actions')
    <a class="btn" href="{{ $backUrl }}">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:4px;"><polyline points="15 18 9 12 15 6"/></svg>
        {{ $backText }}
    </a>

    {{-- Direct Edit Order Button --}}
    @if (auth()->user()?->isAdmin() && ($order->shipment_status === 'not_booked' || $order->shipment_status === 'ready_for_packing' || $order->shipment_status === 'cancelled'))
        <a class="btn btn-primary" href="{{ route('orders.edit', $order) }}">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:4px;"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5Z"/></svg>
            Edit Order
        </a>
    @endif

    {{-- Actions Dropdown --}}
    <div id="order-actions-dropdown-wrap" style="position:relative; display:inline-block;">
        <button type="button" class="btn" id="order-actions-btn" onclick="toggleOrderActionsDropdown(event)" style="cursor:pointer; display:inline-flex; align-items:center; gap:6px;">
            <span>Actions</span>
            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg>
        </button>

        <div id="order-actions-menu" style="display:none; position:absolute; right:0; top:calc(100% + 4px); background:var(--color-surface); border:1px solid var(--color-border); border-radius:8px; box-shadow:0 10px 25px rgba(0,0,0,0.12); z-index:1000; min-width:185px; overflow:hidden; padding:4px 0; text-align:left;">
            {{-- Invoice --}}
            <form id="order-header-invoice-form" action="{{ route('orders.invoice', $order) }}" method="POST" style="margin:0; display:none;">
                @csrf
            </form>
            <button type="button" class="order-action-item" onclick="document.getElementById('order-header-invoice-form').submit()" style="width:100%; display:flex; align-items:center; gap:8px; padding:8px 14px; font-size:0.80rem; color:var(--color-text); background:transparent; border:none; text-align:left; cursor:pointer;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:var(--color-muted);"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
                <span>Invoice</span>
            </button>

            {{-- Create Shipment --}}
            @if(($order->shipment_status === 'not_booked' || $order->shipment_status === 'ready_for_packing' || $order->shipment_status === 'cancelled') && $order->rto_decision !== 'closed')
                <a class="order-action-item" href="{{ route('orders.shipment.form', $order) }}" style="width:100%; display:flex; align-items:center; gap:8px; padding:8px 14px; font-size:0.80rem; color:var(--color-text); text-decoration:none; text-align:left;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:var(--color-muted);"><rect x="1" y="3" width="15" height="13" rx="1"/><path d="M16 8h4l3 3v5h-7V8Z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                    <span>Create Shipment</span>
                </a>
            @endif

            {{-- Manual Booking --}}
            @if(($order->shipment_status === 'not_booked' || $order->shipment_status === 'ready_for_packing' || $order->shipment_status === 'cancelled') && $order->rto_decision !== 'closed')
                <button type="button" class="order-action-item" onclick="closeOrderActionsDropdown(); openShowManualBookingModal();" style="width:100%; display:flex; align-items:center; gap:8px; padding:8px 14px; font-size:0.80rem; color:var(--color-text); background:transparent; border:none; text-align:left; cursor:pointer;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:var(--color-muted);"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5Z"/></svg>
                    <span>Manual Booking</span>
                </button>
            @endif

            {{-- Download Label --}}
            @if(in_array($order->shipment_status, ['booked', 'manifest_pending']))
                <button type="button" class="order-action-item" id="btn-download-label" onclick="closeOrderActionsDropdown(); confirmDownloadLabels([{{ $order->id }}]);" style="width:100%; display:flex; align-items:center; gap:8px; padding:8px 14px; font-size:0.80rem; color:var(--color-text); background:transparent; border:none; text-align:left; cursor:pointer;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:var(--color-muted);"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    <span>Download Label</span>
                </button>
                @if(in_array($order->printing_status, ['downloaded', 'printed']))
                    <button type="button" class="order-action-item" id="btn-print-label" onclick="closeOrderActionsDropdown(); directPrintLabels([{{ $order->id }}]);" style="width:100%; display:flex; align-items:center; gap:8px; padding:8px 14px; font-size:0.80rem; color:var(--color-text); background:transparent; border:none; text-align:left; cursor:pointer;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:var(--color-muted);"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
                        <span>Print Label</span>
                    </button>
                @endif
            @endif

            {{-- Refresh Shipment Status --}}
            @if(in_array($order->shipment_status, ['manifested', 'in_transit', 'ofd', 'OFD', 'delivered', 'rto', 'RTO', 'ndr', 'NDR',]))
                <button type="button" class="order-action-item" onclick="closeOrderActionsDropdown(); syncOrderTrackingStatus({{ $order->id }});" style="width:100%; display:flex; align-items:center; gap:8px; padding:8px 14px; font-size:0.80rem; color:var(--color-text); background:transparent; border:none; text-align:left; cursor:pointer;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:var(--color-muted);"><path d="M23 4v6h-6"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
                    <span>Refresh Status</span>
                </button>
            @endif

            {{-- Mark RTO Delivered (only for RTO in-transit) --}}
            @if(strtolower((string)$order->shipment_status) === 'rto' && !$order->isRtoDelivered() && $order->rto_decision !== 'closed')
                <button type="button" class="order-action-item btn-mark-rto-delivered" onclick="closeOrderActionsDropdown(); markShowRtoDelivered();" style="width:100%; display:flex; align-items:center; gap:8px; padding:8px 14px; font-size:0.80rem; color:#047857; font-weight:600; background:transparent; border:none; text-align:left; cursor:pointer;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                    <span>Mark RTO Delivered</span>
                </button>
            @endif

            {{-- Reship Order --}}
            @if($order->isRtoDelivered() && $order->rto_decision !== 'closed')
                <button type="button" class="order-action-item" onclick="closeOrderActionsDropdown(); openReshipRtoModal();" style="width:100%; display:flex; align-items:center; gap:8px; padding:8px 14px; font-size:0.80rem; color:#0284c7; background:transparent; border:none; text-align:left; cursor:pointer;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="1 4 1 10 7 10"/><polyline points="23 20 23 14 17 14"/><path d="M20.49 9A9 9 0 0 0 5.64 5.64L1 10m22 4l-4.64 4.36A9 9 0 0 1 3.51 15"/></svg>
                    <span>Reship Order</span>
                </button>
            @endif

            {{-- Mark as Lost --}}
            @if(!empty($order->awb_number) && !in_array(strtolower((string)$order->shipment_status), ['delivered', 'cancelled'], true))
                <button type="button" class="order-action-item" onclick="closeOrderActionsDropdown(); openMarkLostModal();" style="width:100%; display:flex; align-items:center; gap:8px; padding:8px 14px; font-size:0.80rem; color:#dc2626; background:transparent; border:none; text-align:left; cursor:pointer;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <span>Mark as Lost</span>
                </button>
            @endif

            {{-- Discard Order --}}
            @if($order->hasLostShipment() && $order->rto_decision !== 'closed')
                <div style="height:1px; background:var(--color-border); margin:4px 0;"></div>
                <button type="button" class="order-action-item" onclick="closeOrderActionsDropdown(); openCloseRtoModal();" style="width:100%; display:flex; align-items:center; gap:8px; padding:8px 14px; font-size:0.80rem; color:#dc2626; background:transparent; border:none; text-align:left; cursor:pointer;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><line x1="9" y1="9" x2="15" y2="15"/><line x1="15" y1="9" x2="9" y2="15"/></svg>
                    <span>Discard Order</span>
                </button>
            @elseif($order->isRtoDelivered() && $order->rto_decision !== 'closed')
                <div style="height:1px; background:var(--color-border); margin:4px 0;"></div>
                <button type="button" class="order-action-item" onclick="closeOrderActionsDropdown(); openCloseRtoModal();" style="width:100%; display:flex; align-items:center; gap:8px; padding:8px 14px; font-size:0.80rem; color:#dc2626; background:transparent; border:none; text-align:left; cursor:pointer;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><line x1="9" y1="9" x2="15" y2="15"/><line x1="15" y1="9" x2="9" y2="15"/></svg>
                    <span>Discard Order</span>
                </button>
            @endif
        </div>
    </div>
@endsection

@section('content')
{{-- ── Manual Booking Modal ───────────────────────── --}}
<form id="show-mark-rto-delivered-form" method="POST" action="{{ route('orders.rto.mark-delivered', $order) }}" style="display:none;">
    @csrf
</form>
<div id="show-manual-booking-modal" style="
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
    <div class="manual-booking-card" style="
        background: var(--color-surface);
        border: 1px solid var(--color-border);
        border-radius: 16px;
        box-shadow: 0 20px 50px rgba(15, 23, 42, 0.2);
        width: 100%;
        max-width: 580px;
        max-height: 90vh;
        overflow-y: auto;
        padding: 24px;
        transform: scale(0.95);
        transition: transform 180ms cubic-bezier(0.34, 1.56, 0.64, 1);
        position: relative;
    ">
        {{-- Header --}}
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; border-bottom:1px solid var(--color-border); padding-bottom:12px;">
            <div>
                <h3 style="font-size:1.15rem; font-weight:700; color:var(--color-text); margin:0; display:flex; align-items:center; gap:8px;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:var(--color-brand);"><rect x="1" y="3" width="15" height="13" rx="1"/><path d="M16 8h4l3 3v5h-7V8Z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                    Manual Courier Booking
                </h3>
                <div style="font-size:0.78rem; color:var(--color-muted); margin-top:2px;">
                    Record external/offline booking details into the application
                </div>
            </div>
            <button type="button" onclick="closeShowManualBookingModal()" style="background:none; border:none; color:var(--color-muted); cursor:pointer; padding:6px; border-radius:6px; display:inline-flex; align-items:center; justify-content:center; transition:background 120ms ease;" onmouseover="this.style.background='var(--color-surface-hover, rgba(0,0,0,0.05))'" onmouseout="this.style.background='none'">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>

        {{-- Order Summary Pill --}}
        <div style="background:var(--color-surface-alt, rgba(0,0,0,0.02)); border:1px solid var(--color-border); border-radius:8px; padding:10px 14px; margin-bottom:16px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
            <div>
                <span style="font-size:0.72rem; color:var(--color-muted); display:block;">Order Number</span>
                <strong style="font-family:'IBM Plex Mono',monospace; font-size:0.90rem; color:var(--color-text);">#{{ $order->order_number }}</strong>
            </div>
            <div>
                <span style="font-size:0.72rem; color:var(--color-muted); display:block;">Customer</span>
                <strong style="font-size:0.85rem; color:var(--color-text);">{{ $order->customer_name }}</strong>
            </div>
            <div>
                <span style="font-size:0.72rem; color:var(--color-muted); display:block;">Destination</span>
                <strong style="font-size:0.85rem; color:var(--color-text);">{{ $order->extracted_city ?: $order->city }} ({{ $order->extracted_pincode ?: $order->pincode }})</strong>
            </div>
        </div>

        @php
            $mbResolvedBooking = $order->resolveBookingItemsAndPackSize();
        @endphp

        {{-- Master Box Items & Quantities (Total Shipment Price) --}}
        <div id="show-modal-mb-pack-section" style="background:var(--color-surface-alt, rgba(0,0,0,0.02)); border:1px solid var(--color-border); border-radius:8px; padding:12px 14px; margin-bottom:16px;">
            <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; margin-bottom:10px;">
                <div>
                    <span style="font-size:0.80rem; font-weight:700; color:var(--color-text); display:block;">Master Box Items (Pack Size)</span>
                    <span style="font-size:0.70rem; color:var(--color-muted);">Uncheck to remove or adjust quantity per item (<span id="show-modal-mb-total-qty">{{ collect($mbResolvedBooking['items'])->sum('quantity') }}</span> plants)</span>
                </div>
                <div style="text-align:right;">
                    <span style="font-size:0.70rem; color:var(--color-muted); display:block;">Total Shipment Value</span>
                    <strong id="show-modal-mb-total-amount" style="font-family:'IBM Plex Mono',monospace; font-size:0.95rem; font-weight:800; color:var(--color-brand);">₹{{ number_format((float) $mbResolvedBooking['amount'], 2, '.', '') }}</strong>
                </div>
            </div>
            <div id="show-modal-mb-items-list" style="display:flex; flex-direction:column; gap:6px; max-height:155px; overflow-y:auto;"></div>
        </div>

        {{-- Form Fields --}}
        <div style="display:flex; flex-direction:column; gap:14px; margin-bottom:18px;">
            {{-- Courier Partner & Custom Courier --}}
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                <div>
                    <label style="display:block; font-size:0.82rem; font-weight:600; color:var(--color-text); margin-bottom:4px;">
                        Courier Partner <span style="color:#ef4444;">*</span>
                    </label>
                    <select id="show-modal-mb-courier-select" class="form-control" style="width:100%; padding:7px 10px; font-size:0.85rem; border-radius:6px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text);" onchange="onShowManualCourierChange()">
                        <option value="Blue Dart" {{ stripos($order->courier_name ?? '', 'blue') !== false ? 'selected' : '' }}>Blue Dart</option>
                        <option value="Shree Maruti" {{ stripos($order->courier_name ?? '', 'maruti') !== false ? 'selected' : '' }}>Shree Maruti</option>
                        <option value="Delhivery Surface 5KG" {{ stripos($order->courier_name ?? '', '5kg') !== false ? 'selected' : '' }}>Delhivery Surface 5KG</option>
                        <option value="Delhivery 2Kg" {{ stripos($order->courier_name ?? '', '2kg') !== false ? 'selected' : '' }}>Delhivery 2Kg</option>
                        <option value="Delhivery Surface 10kg MPS" {{ stripos($order->courier_name ?? '', '10kg') !== false ? 'selected' : '' }}>Delhivery Surface 10kg MPS</option>
                        <option value="Delhivery Heavy MPS" {{ stripos($order->courier_name ?? '', 'heavy') !== false ? 'selected' : '' }}>Delhivery Heavy MPS</option>
                        <option value="Delhivery 1Kg" {{ stripos($order->courier_name ?? '', '1kg') !== false ? 'selected' : '' }}>Delhivery 1Kg</option>
                        <option value="Delhivery Surface 0.5Kg" {{ stripos($order->courier_name ?? '', '0.5') !== false ? 'selected' : '' }}>Delhivery Surface 0.5Kg</option>
                        <option value="Other">Other / Custom</option>
                    </select>
                </div>
                <div id="show-modal-mb-custom-courier-wrap" style="display:none;">
                    <label style="display:block; font-size:0.82rem; font-weight:600; color:var(--color-text); margin-bottom:4px;">
                        Custom Courier Name <span style="color:#ef4444;">*</span>
                    </label>
                    <input type="text" id="show-modal-mb-custom-courier" class="form-control" style="width:100%; padding:7px 10px; font-size:0.85rem; border-radius:6px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text);" placeholder="e.g. Local Courier / Porter" oninput="updateShowManualTrackingUrl()">
                </div>
                <div id="show-modal-mb-booking-date-wrap">
                    <label style="display:block; font-size:0.82rem; font-weight:600; color:var(--color-text); margin-bottom:4px;">
                        Booking Date
                    </label>
                    <input type="date" id="show-modal-mb-booking-date" value="{{ date('Y-m-d') }}" class="form-control" style="width:100%; padding:7px 10px; font-size:0.85rem; border-radius:6px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text);">
                </div>
            </div>

            {{-- AWB / Tracking Number --}}
            <div>
                <label style="display:block; font-size:0.82rem; font-weight:600; color:var(--color-text); margin-bottom:4px;">
                    AWB / Tracking Number <span style="color:#ef4444;">*</span>
                </label>
                <input type="text" id="show-modal-mb-awb" value="{{ $order->awb_number }}" class="form-control" style="width:100%; padding:8px 10px; font-size:0.90rem; font-family:'IBM Plex Mono',monospace; font-weight:600; border-radius:6px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text);" placeholder="Enter AWB / Consignment Number" oninput="onShowManualAwbInput()">
            </div>

            {{-- Tracking URL --}}
            <div>
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:4px;">
                    <label style="font-size:0.82rem; font-weight:600; color:var(--color-text); margin:0;">
                        Tracking URL
                    </label>
                    <span style="font-size:0.72rem; color:var(--color-muted);">Auto-generated / Editable</span>
                </div>
                <input type="url" id="show-modal-mb-tracking-url" value="{{ $order->tracking_url !== '#' ? $order->tracking_url : '' }}" class="form-control" style="width:100%; padding:7px 10px; font-size:0.82rem; border-radius:6px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text);" placeholder="https://...">
            </div>

            {{-- Package Dimensions (cm) & Weight --}}
            <div>
                <label style="display:block; font-size:0.82rem; font-weight:600; color:var(--color-text); margin-bottom:6px;">
                    Package Dimensions (cm) & Weight
                </label>
                <div style="display:grid; grid-template-columns:1fr 1fr 1fr 1fr; gap:8px;">
                    <div>
                        <span style="font-size:0.72rem; color:var(--color-muted); display:block; margin-bottom:2px;">Length (cm)</span>
                        <input type="number" step="0.01" min="0" id="show-modal-mb-length" value="{{ floatval($order->length) ?: '' }}" class="form-control" style="width:100%; padding:7px 8px; font-size:0.85rem; border-radius:6px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text);" placeholder="L" oninput="updateShowManualModalCalculations()">
                    </div>
                    <div>
                        <span style="font-size:0.72rem; color:var(--color-muted); display:block; margin-bottom:2px;">Width (cm)</span>
                        <input type="number" step="0.01" min="0" id="show-modal-mb-width" value="{{ floatval($order->width) ?: '' }}" class="form-control" style="width:100%; padding:7px 8px; font-size:0.85rem; border-radius:6px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text);" placeholder="W" oninput="updateShowManualModalCalculations()">
                    </div>
                    <div>
                        <span style="font-size:0.72rem; color:var(--color-muted); display:block; margin-bottom:2px;">Height (cm)</span>
                        <input type="number" step="0.01" min="0" id="show-modal-mb-height" value="{{ floatval($order->height) ?: '' }}" class="form-control" style="width:100%; padding:7px 8px; font-size:0.85rem; border-radius:6px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text);" placeholder="H" oninput="updateShowManualModalCalculations()">
                    </div>
                    <div>
                        <span style="font-size:0.72rem; color:var(--color-muted); display:block; margin-bottom:2px;">Dead Wt (g)</span>
                        <input type="number" step="1" min="0" id="show-modal-mb-weight" value="{{ floatval($order->weight) ?: '' }}" class="form-control" style="width:100%; padding:7px 8px; font-size:0.85rem; border-radius:6px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text);" placeholder="grams" oninput="updateShowManualModalCalculations()">
                    </div>
                </div>
            </div>

            {{-- Calculated Weights Pill & Shipping Cost --}}
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                <div style="background:var(--color-surface-alt, rgba(0,0,0,0.02)); border:1px solid var(--color-border); border-radius:8px; padding:8px 12px; display:flex; justify-content:space-around; align-items:center;">
                    <div>
                        <div style="color:var(--color-muted); font-size:0.70rem;">Dead Wt:</div>
                        <div style="font-weight:700; color:var(--color-text); font-family:'IBM Plex Mono',monospace; font-size:0.82rem;" id="show-modal-mb-calc-dead">0kg</div>
                    </div>
                    <div style="height:24px; width:1px; background:var(--color-border);"></div>
                    <div>
                        <div style="color:var(--color-muted); font-size:0.70rem;">Volumetric Wt:</div>
                        <div style="font-weight:700; color:var(--color-text); font-family:'IBM Plex Mono',monospace; font-size:0.82rem;" id="show-modal-mb-calc-vol">0kg</div>
                    </div>
                </div>
                <div>
                    <label style="display:block; font-size:0.82rem; font-weight:600; color:var(--color-text); margin-bottom:4px;">
                        Shipping Cost (₹)
                    </label>
                    <input type="number" step="0.01" min="0" id="show-modal-mb-cost" value="{{ floatval($order->shipping_cost) ?: '' }}" class="form-control" style="width:100%; padding:7px 10px; font-size:0.85rem; border-radius:6px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text);" placeholder="0.00">
                </div>
            </div>

            {{-- Remarks --}}
            <div>
                <label style="display:block; font-size:0.82rem; font-weight:600; color:var(--color-text); margin-bottom:4px;">
                    Remarks / Booking Note
                </label>
                <input type="text" id="show-modal-mb-remarks" class="form-control" style="width:100%; padding:7px 10px; font-size:0.85rem; border-radius:6px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text);" placeholder="e.g. Dispatched via offline counter / special air cargo">
            </div>
        </div>

        {{-- Error banner --}}
        <div id="show-modal-mb-error" style="display:none; background:rgba(239,68,68,0.1); border:1px solid rgba(239,68,68,0.3); border-radius:6px; padding:8px 12px; margin-bottom:14px; font-size:0.80rem; color:#dc2626;"></div>

        {{-- Actions --}}
        <div style="display:flex; justify-content:flex-end; gap:10px; border-top:1px solid var(--color-border); padding-top:14px;">
            <button type="button" class="btn" onclick="closeShowManualBookingModal()" style="padding:7px 16px; font-size:0.85rem;">Cancel</button>
            <button type="button" class="btn btn-primary" id="show-modal-mb-save-btn" onclick="submitShowManualBooking()" style="padding:7px 18px; font-size:0.85rem; display:inline-flex; align-items:center; gap:6px;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                <span id="show-modal-mb-save-text">Save Booking</span>
            </button>
        </div>
    </div>
</div>

{{-- ── Mark as Lost Modal ───────────────────────── --}}
<div id="mark-lost-modal" style="
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.5);
    backdrop-filter: blur(5px);
    -webkit-backdrop-filter: blur(5px);
    z-index: 99999;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transition: opacity 180ms ease;
">
    <div class="mark-lost-card" style="
        background: var(--color-surface);
        border: 1px solid var(--color-border);
        border-radius: 16px;
        box-shadow: 0 20px 50px rgba(15, 23, 42, 0.2);
        width: 100%;
        max-width: 520px;
        max-height: 90vh;
        overflow-y: auto;
        padding: 24px;
        transform: scale(0.95);
        transition: transform 180ms cubic-bezier(0.34, 1.56, 0.64, 1);
        position: relative;
    ">
        {{-- Header --}}
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; border-bottom:1px solid var(--color-border); padding-bottom:12px;">
            <div>
                <h3 style="font-size:1.15rem; font-weight:700; color:#dc2626; margin:0; display:flex; align-items:center; gap:8px;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    Mark Shipment as Lost
                </h3>
                <div style="font-size:0.78rem; color:var(--color-muted); margin-top:2px;">
                    Report transit loss or damage and prepare order for re-booking
                </div>
            </div>
            <button type="button" onclick="closeMarkLostModal()" style="background:none; border:none; color:var(--color-muted); cursor:pointer; padding:6px; border-radius:6px; display:inline-flex; align-items:center; justify-content:center;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>

        {{-- Order & Shipment Pill --}}
        <div style="background:rgba(239,68,68,0.05); border:1px solid rgba(239,68,68,0.2); border-radius:8px; padding:10px 14px; margin-bottom:16px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
            <div>
                <span style="font-size:0.72rem; color:var(--color-muted); display:block;">Order</span>
                <strong style="font-family:'IBM Plex Mono',monospace; font-size:0.88rem; color:var(--color-text);">#{{ $order->order_number }}</strong>
            </div>
            <div>
                <span style="font-size:0.72rem; color:var(--color-muted); display:block;">Current Courier</span>
                <strong style="font-size:0.85rem; color:var(--color-text);">{{ $order->courier_name ?: '—' }}</strong>
            </div>
            <div>
                <span style="font-size:0.72rem; color:var(--color-muted); display:block;">Current AWB</span>
                <strong style="font-family:'IBM Plex Mono',monospace; font-size:0.85rem; color:var(--color-text);">{{ $order->awb_number ?: '—' }}</strong>
            </div>
            <div>
                <span style="font-size:0.72rem; color:var(--color-muted); display:block;">Shipping Cost</span>
                <strong style="font-family:'IBM Plex Mono',monospace; font-size:0.85rem; color:#b45309;">₹{{ number_format((float)$order->shipping_cost, 2) }}</strong>
            </div>
        </div>

        <form action="{{ route('orders.mark-lost', $order) }}" method="POST" id="mark-lost-form">
            @csrf
            <div style="display:flex; flex-direction:column; gap:14px; margin-bottom:18px;">
                {{-- Incident Reason --}}
                <div>
                    <label style="display:block; font-size:0.82rem; font-weight:600; color:var(--color-text); margin-bottom:4px;">
                        Incident Reason <span style="color:#ef4444;">*</span>
                    </label>
                    <select name="reason" id="mark-lost-reason" class="form-control" style="width:100%; padding:8px 10px; font-size:0.85rem; border-radius:6px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text);" required>
                        <option value="Lost in Transit" selected>Lost in Transit</option>
                        <option value="Damaged in Transit">Damaged in Transit</option>
                        <option value="Courier Misplaced">Courier Misplaced</option>
                        <option value="Other Transit Exception">Other Transit Exception</option>
                    </select>
                </div>

                {{-- Incident Note --}}
                <div>
                    <label style="display:block; font-size:0.82rem; font-weight:600; color:var(--color-text); margin-bottom:4px;">
                        Incident Note / Remarks
                    </label>
                    <textarea name="note" id="mark-lost-note" rows="3" class="form-control" style="width:100%; padding:8px 10px; font-size:0.85rem; border-radius:6px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text); resize:vertical;" placeholder="Enter details (e.g. Courier ticket number, missing at hub, customer discussion)..."></textarea>
                </div>
            </div>

            {{-- Actions --}}
            <div style="display:flex; justify-content:flex-end; gap:10px; border-top:1px solid var(--color-border); padding-top:14px;">
                <button type="button" class="btn" onclick="closeMarkLostModal()" style="padding:7px 16px; font-size:0.85rem;">Cancel</button>
                <button type="submit" class="btn" style="padding:7px 18px; font-size:0.85rem; background:#dc2626; color:#ffffff; border-color:#dc2626; display:inline-flex; align-items:center; gap:6px;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                    Confirm & Mark as Lost
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ── RTO Decision Status Banner ───────────────────────── --}}
@if($order->rto_decision === 'reship')
    @php
        $reshipUserName = $order->rtoDecidedByUser?->name 
            ?? (!empty($order->rto_decided_by) ? \App\Models\User::find($order->rto_decided_by)?->name : null);
        if (!$reshipUserName && $order->relationLoaded('orderNotes')) {
            $reshipNote = $order->orderNotes->first(fn($n) => str_starts_with($n->note, 'RTO Reship Requested') || str_starts_with($n->note, 'Order Reshipped'));
            $reshipUserName = $reshipNote?->user?->name;
        }
    @endphp
    <div style="margin-bottom: 20px; padding: 12px 18px; background: #eff6ff; border: 1px solid #bfdbfe; border-left: 4px solid #3b82f6; border-radius: 10px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
        <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap; font-size: 0.85rem;">
            <span style="display: inline-flex; align-items: center; gap: 5px; color: #1d4ed8; font-weight: 700; text-transform: uppercase; font-size: 0.78rem; letter-spacing: 0.02em;">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="1 4 1 10 7 10"/><polyline points="23 20 23 14 17 14"/><path d="M20.49 9A9 9 0 0 0 5.64 5.64L1 10m22 4l-4.64 4.36A9 9 0 0 1 3.51 15"/></svg>
                RTO Reshipped (Cycle #{{ $order->reship_count }})
            </span>
            @if($reshipUserName)
                <span style="color: var(--color-muted);">•</span>
                <span style="color: var(--color-muted);">By: <strong style="color: var(--color-text); font-weight: 600;">{{ $reshipUserName }}</strong></span>
            @endif
            @if($order->rto_decision_notes)
                <span style="color: var(--color-muted);">•</span>
                <span style="color: var(--color-muted); font-style: italic;">“{{ $order->rto_decision_notes }}”</span>
            @endif
        </div>
        @if($order->rto_decided_at)
            <div style="font-size: 0.75rem; color: var(--color-muted); font-family: 'IBM Plex Mono', monospace;">
                Reshipped on {{ $order->rto_decided_at->format('d M Y, h:i A') }}
            </div>
        @endif
    </div>
@endif

{{-- Quick Status & Meta Banner --}}
<div class="card" style="margin-bottom: 20px; padding: 14px 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px; background: var(--color-surface); border: 1px solid var(--color-border); border-radius: 12px; box-shadow: 0 1px 2px rgba(0,0,0,0.02);">
    <div style="display: flex; align-items: center; gap: 18px; flex-wrap: wrap;">
        <div>
            <span style="display: block; font-size: 0.68rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: var(--color-muted);">Project</span>
            <div style="display: flex; align-items: center; gap: 6px; margin-top: 2px;">
                <strong style="font-size: 0.94rem; color: var(--color-text);">{{ optional($order->project)->name ?? 'Unassigned Project' }}</strong>
                @if(optional($order->project)->code)
                    <span style="font-family:'IBM Plex Mono',monospace; font-size: 0.72rem; padding: 1.5px 6px; border-radius: 4px; background: var(--color-surface-alt, #f7f8fa); color: var(--color-muted); border: 1px solid var(--color-border);">{{ $order->project->code }}</span>
                @endif
            </div>
        </div>
        <div style="width: 1px; height: 26px; background: var(--color-border);" class="hidden md:block"></div>
        <div>
            <span style="display: block; font-size: 0.68rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: var(--color-muted);">Order Date</span>
            <span style="display: block; font-size: 0.88rem; font-weight: 600; color: var(--color-text); margin-top: 2px;">{{ optional($order->order_date)->format('d M Y') ?: 'Not specified' }}</span>
        </div>
        <div style="width: 1px; height: 26px; background: var(--color-border);" class="hidden md:block"></div>
    </div>

    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
        @php
            $normalizedStatus = strtolower((string)($order->shipment_status ?? ''));
            $shipmentStyle = match($normalizedStatus) {
                'packed', 'manifested', 'delivered' => ['bg' => '#dcfce7', 'text' => '#15803d', 'border' => '#bbf7d0'],
                'shipped', 'booked', 'in_transit', 'ofd' => ['bg' => '#e0f2fe', 'text' => '#0369a1', 'border' => '#bae6fd'],
                'cancelled', 'rto', 'rto_delivered', 'ndr' => ['bg' => '#fee2e2', 'text' => '#b91c1c', 'border' => '#fecaca'],
                default                                     => ['bg' => '#fef3c7', 'text' => '#92400e', 'border' => '#fde68a'],
            };
            $displayShipmentStatus = match($normalizedStatus) {
                'ofd' => 'Out for Delivery',
                'ndr' => 'NDR (Non-Delivery Report)',
                'rto_delivered' => 'RTO Delivered',
                'rto' => ($order->isRtoDelivered() ? 'RTO Delivered' : 'RTO'),
                default => str_replace('_', ' ', (string)$order->shipment_status)
            };
        @endphp

        {{-- Order Status Pill with Select --}}
        <div style="display: inline-flex; align-items: center; gap: 4px; border: 1px solid var(--color-border); background: var(--color-surface-alt, #f7f8fa); border-radius: 6px; padding: 3px 10px; font-size: 0.74rem; font-weight: 700; text-transform: uppercase;">
            <span style="color: var(--color-muted); font-size: 0.68rem;">Order:</span>
            <form id="order-status-quick-form" action="{{ route('orders.status.update', $order) }}" method="POST" style="margin: 0; display: inline-flex; align-items: center;">
                @csrf
                @method('PATCH')
                <select name="status" id="order_status_select" onchange="submitQuickOrderStatus(this)" title="Click to change order status" style="border: none; background: transparent; font-size: 0.74rem; font-weight: 700; text-transform: uppercase; color: var(--color-brand, #2f6d4f); cursor: pointer; outline: none; padding: 0;">
                    <option value="pending" @selected($order->status === 'pending')>Pending</option>
                    <option value="processing" @selected($order->status === 'processing')>Processing</option>
                    <option value="completed" @selected($order->status === 'completed')>Completed</option>
                    <option value="cancelled" @selected($order->status === 'cancelled')>Cancelled</option>
                </select>
            </form>
        </div>

        {{-- Shipment Status Pill --}}
        <span style="display: inline-flex; align-items: center; gap: 4px; border: 1px solid {{ $shipmentStyle['border'] }}; background: {{ $shipmentStyle['bg'] }}; color: {{ $shipmentStyle['text'] }}; border-radius: 6px; padding: 4px 10px; font-size: 0.74rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.02em;">
            <span style="opacity: 0.8; font-size: 0.68rem;">Shipment:</span> {{ $displayShipmentStatus }}
        </span>

        {{-- Label Status Pill --}}
        <span style="display: inline-flex; align-items: center; gap: 4px; border: 1px solid var(--color-border); background: var(--color-surface-alt, #f7f8fa); color: var(--color-text); border-radius: 6px; padding: 4px 10px; font-size: 0.74rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.02em;">
            <span style="color: var(--color-muted); font-size: 0.68rem;">Label:</span> {{ str_replace('_', ' ', $order->printing_status) }}
        </span>

        {{-- RTO Disposition Pill --}}
        @if($order->rto_decision === 'closed')
            <span style="display: inline-flex; align-items: center; gap: 4px; border: 1px solid #cbd5e1; background: #f1f5f9; color: #475569; border-radius: 6px; padding: 4px 10px; font-size: 0.74rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.02em;">
                <span style="opacity: 0.8; font-size: 0.68rem;">RTO:</span> RTO Closed: {{ ucfirst(str_replace('_', ' ', (string)($order->rto_disposition ?: 'closed'))) }}
            </span>
        @elseif($order->rto_decision === 'reship')
            <span style="display: inline-flex; align-items: center; gap: 4px; border: 1px solid #bfdbfe; background: #eff6ff; color: #1d4ed8; border-radius: 6px; padding: 4px 10px; font-size: 0.74rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.02em;">
                <span style="opacity: 0.8; font-size: 0.68rem;">RTO:</span> RTO Reshipped (Cycle #{{ $order->reship_count }})
            </span>
        @endif
    </div>
</div>

{{-- ── Incident & Disposition Alerts (Unified Single Box) ───────────────────────── --}}
@if($order->hasLostShipment() || $order->rto_decision === 'closed')
    <div style="margin-bottom: 16px; background: var(--color-surface); border: 1px solid var(--color-border); border-left: 3px solid #dc2626; border-radius: 8px; overflow: hidden; font-size: 0.82rem;">
        {{-- Lost / Damaged Shipment Row --}}
        @if($order->hasLostShipment())
            @php
                $lostLog = $order->latestLostShipmentLog();
                $lostUserNote = $lostLog?->metadata['user_note'] ?? null;
                $retainedCost = (float) ($lostLog?->metadata['previous_shipping_cost'] ?? $order->shipping_cost);
                $lostUserName = $lostLog?->metadata['marked_by_name'] 
                    ?? (!empty($lostLog?->metadata['marked_by']) ? \App\Models\User::find($lostLog->metadata['marked_by'])?->name : null);
                if (!$lostUserName && $order->relationLoaded('orderNotes')) {
                    $lostNote = $order->orderNotes->first(fn($n) => str_starts_with($n->note, 'Lost Shipment'));
                    $lostUserName = $lostNote?->user?->name;
                }
            @endphp
            <div style="padding: 10px 14px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;">
                <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                    <span style="display: inline-flex; align-items: center; gap: 5px; color: #dc2626; font-weight: 700; font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.02em;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                        Lost / Damaged Shipment
                    </span>
                    <span style="color: var(--color-muted);">•</span>
                    <span style="font-weight: 600; color: var(--color-text);">{{ $lostLog?->cancel_reason ?: 'Lost in Transit' }}</span>
                    @if($lostLog?->courier_name)
                        <span style="color: var(--color-muted);">•</span>
                        <span style="color: var(--color-muted);">{{ $lostLog->courier_name }}</span>
                    @endif
                    @if($retainedCost > 0)
                        <span style="color: var(--color-muted);">•</span>
                        <span style="color: var(--color-muted);">
                            Retained Cost: <strong style="font-family:'IBM Plex Mono',monospace; color: #b45309;">₹{{ number_format($retainedCost, 2) }}</strong>
                        </span>
                    @endif
                    @if($lostUserName)
                        <span style="color: var(--color-muted);">•</span>
                        <span style="color: var(--color-muted);">By: <strong style="color: var(--color-text); font-weight: 600;">{{ $lostUserName }}</strong></span>
                    @endif
                    @if($lostUserNote)
                        <span style="color: var(--color-muted);">•</span>
                        <span style="color: var(--color-muted); font-style: italic;">“{{ $lostUserNote }}”</span>
                    @endif
                </div>
                @if($lostLog?->created_at)
                    <div style="font-size: 0.74rem; color: var(--color-muted); font-family: 'IBM Plex Mono', monospace;">
                        {{ $lostLog->created_at->format('d M Y, h:i A') }}
                    </div>
                @endif
            </div>
        @endif

        {{-- Discarded Shipment Row --}}
        @if($order->rto_decision === 'closed')
            @php
                $dispositionLabel = match ($order->rto_disposition) {
                    'carrier_lost' => 'Carrier Lost / Written Off',
                    'damaged' => 'Damaged / Discarded',
                    'restocked' => 'Restocked to Inventory',
                    'customer_cancelled' => 'Customer Cancelled',
                    'project_completed' => 'Client Project Completed',
                    default => ucfirst(str_replace('_', ' ', (string)($order->rto_disposition ?: 'Discarded'))),
                };
                $discardUserName = $order->rtoDecidedByUser?->name 
                    ?? (!empty($order->rto_decided_by) ? \App\Models\User::find($order->rto_decided_by)?->name : null);
                if (!$discardUserName && $order->relationLoaded('orderNotes')) {
                    $discardNote = $order->orderNotes->first(fn($n) => str_starts_with($n->note, 'Shipment Discarded'));
                    $discardUserName = $discardNote?->user?->name;
                }
            @endphp
            <div style="padding: 10px 14px; {{ $order->hasLostShipment() ? 'border-top: 1px solid var(--color-border);' : '' }} display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;">
                <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                    <span style="display: inline-flex; align-items: center; gap: 5px; color: #dc2626; font-weight: 700; font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.02em;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><line x1="9" y1="9" x2="15" y2="15"/><line x1="15" y1="9" x2="9" y2="15"/></svg>
                        Discarded Shipment
                    </span>
                    <span style="color: var(--color-muted);">•</span>
                    <span style="font-weight: 600; color: var(--color-text);">{{ $dispositionLabel }}</span>
                    @if($discardUserName)
                        <span style="color: var(--color-muted);">•</span>
                        <span style="color: var(--color-muted);">By: <strong style="color: var(--color-text); font-weight: 600;">{{ $discardUserName }}</strong></span>
                    @endif
                    @if($order->rto_decision_notes)
                        <span style="color: var(--color-muted);">•</span>
                        <span style="color: var(--color-muted); font-style: italic;">“{{ $order->rto_decision_notes }}”</span>
                    @endif
                </div>
                @if($order->rto_decided_at)
                    <div style="font-size: 0.74rem; color: var(--color-muted); font-family: 'IBM Plex Mono', monospace;">
                        {{ $order->rto_decided_at->format('d M Y, h:i A') }}
                    </div>
                @endif
            </div>
        @endif
    </div>
@endif

<div class="grid grid-2" style="gap: 20px;">
    {{-- Card 1: Customer Information --}}
    <div class="card card-pad" style="background: var(--color-surface); border: 1px solid var(--color-border); border-radius: 12px; box-shadow: 0 1px 2px rgba(0,0,0,0.02);">
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px; padding-bottom: 10px; border-bottom: 1px solid var(--color-border);">
            <h3 style="margin: 0; font-size: 0.95rem; font-weight: 700; color: var(--color-text); display: flex; align-items: center; gap: 8px;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color: var(--color-muted);"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                Customer & Delivery Details
            </h3>
        </div>
        <div style="display: flex; flex-direction: column;">
            <div style="display: flex; justify-content: space-between; align-items: center; padding: 7px 0; border-bottom: 1px solid rgba(0,0,0,0.04);">
                <span style="color: var(--color-muted); font-size: 0.82rem;">Customer Name</span>
                <strong style="font-size: 0.86rem; color: var(--color-text);">{{ $order->customer_name }}</strong>
            </div>
            <div style="display: flex; justify-content: space-between; align-items: center; padding: 7px 0; border-bottom: 1px solid rgba(0,0,0,0.04);">
                <span style="color: var(--color-muted); font-size: 0.82rem;">Phone Number</span>
                <span style="font-family:'IBM Plex Mono',monospace; font-weight:600; font-size:0.84rem; color:var(--color-text);">{{ $order->customer_phone ?: '—' }}</span>
            </div>
            @if($order->alternate_phone)
            <div style="display: flex; justify-content: space-between; align-items: center; padding: 7px 0; border-bottom: 1px solid rgba(0,0,0,0.04);">
                <span style="color: var(--color-muted); font-size: 0.82rem;">Alternate Phone</span>
                <span style="font-family:'IBM Plex Mono',monospace; font-size:0.84rem; color:var(--color-muted);">{{ $order->alternate_phone }}</span>
            </div>
            @endif
            <div style="display: flex; justify-content: space-between; align-items: center; padding: 7px 0; border-bottom: 1px solid rgba(0,0,0,0.04);">
                <span style="color: var(--color-muted); font-size: 0.82rem;">Customer Email</span>
                <span style="font-size: 0.84rem; color: {{ $order->customer_email ? 'var(--color-text)' : 'var(--color-muted)' }};">{{ $order->customer_email ?: '—' }}</span>
            </div>
            @php
                $targetDate = $order->effective_target_date;
            @endphp
            @if($targetDate)
            @php
                $occ = $order->occasion_context;
            @endphp
            <div style="display: flex; justify-content: space-between; align-items: center; padding: 7px 0; border-bottom: 1px solid rgba(0,0,0,0.04);">
                <span style="color: var(--color-muted); font-size: 0.82rem; display: inline-flex; align-items: center; gap: 4px;">
                    <span>{{ $occ['icon'] }}</span>
                    <span>{{ $occ['label'] ?: 'Target Delivery Date' }}</span>
                </span>
                <div style="text-align: right;">
                    <strong style="font-size: 0.86rem; color: var(--color-text);">{{ $targetDate->format('d M Y') }}</strong>
                    <div style="font-size: 0.72rem; color: var(--color-muted);">Ship by: <strong>{{ $order->ship_by_date?->format('d M Y') }}</strong> (6d lead)</div>
                </div>
            </div>
            @endif

            {{-- Shipping Address --}}
            <div style="padding: 10px 0 6px 0; border-bottom: 1px solid rgba(0,0,0,0.04);">
                <span style="display: block; font-size: 0.70rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; color: var(--color-muted); margin-bottom: 6px;">Shipping Address</span>
                <div style="font-size: 0.85rem; line-height: 1.5; background: var(--color-surface-alt, #f7f8fa); padding: 10px 14px; border-radius: 8px; border: 1px solid var(--color-border); color: var(--color-text);">
                    @if($order->address_line1)
                        <div style="font-weight: 600;">{{ $order->address_line1 }}</div>
                        @if($order->address_line2)
                            <div style="color: var(--color-text); margin-top: 1px;">{{ $order->address_line2 }}</div>
                        @endif
                        @if($order->landmark)
                            <div style="font-size: 0.78rem; color: var(--color-brand); margin-top: 2px;">
                                <strong>Landmark:</strong> {{ $order->landmark }}
                            </div>
                        @endif
                        <div style="display: flex; align-items: center; gap: 8px; font-size: 0.78rem; color: var(--color-muted); margin-top: 4px; flex-wrap: wrap;">
                            @if($order->city || $order->pincode)
                                <span>{{ $order->city }}{{ ($order->city && $order->pincode) ? ' - ' : '' }}{{ $order->pincode }}</span>
                            @endif
                            @if($order->zone || $order->extracted_zone)
                                <span style="display: inline-block; padding: 1px 6px; border-radius: 4px; background: var(--color-surface); border: 1px solid var(--color-border); font-size: 0.70rem; font-weight: 600; color: var(--color-text);">Zone: {{ $order->zone ?: $order->extracted_zone }}</span>
                            @endif
                        </div>
                    @elseif($order->shipping_address)
                        <div style="font-weight: 600;">{{ $order->shipping_address }}</div>
                        @if($order->city || $order->pincode)
                            <div style="font-size: 0.78rem; color: var(--color-muted); margin-top: 4px;">
                                {{ $order->city }}{{ ($order->city && $order->pincode) ? ' - ' : '' }}{{ $order->pincode }}
                            </div>
                        @endif
                        @if($order->zone || $order->extracted_zone)
                            <div style="margin-top: 4px;">
                                <span style="display: inline-block; padding: 1px 6px; border-radius: 4px; background: var(--color-surface); border: 1px solid var(--color-border); font-size: 0.70rem; font-weight: 600; color: var(--color-text);">Zone: {{ $order->zone ?: $order->extracted_zone }}</span>
                            </div>
                        @endif
                    @else
                        <span style="color: var(--color-muted);">—</span>
                    @endif
                </div>
            </div>

            {{-- Billing Address --}}
            @if($order->billing_address)
                @php
                    $isBillingSame = trim((string)$order->billing_address) === trim((string)($order->shipping_address ?: $order->address_line1));
                @endphp
                <div style="padding: 8px 0; {{ $order->notes ? 'border-bottom: 1px solid rgba(0,0,0,0.04);' : '' }}">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <span style="font-size: 0.70rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; color: var(--color-muted);">Billing Address</span>
                        @if($isBillingSame)
                            <span style="font-size: 0.74rem; color: var(--color-muted); font-style: italic;">Same as shipping address</span>
                        @endif
                    </div>
                    @if(!$isBillingSame)
                        <div style="font-size: 0.84rem; line-height: 1.45; background: var(--color-surface-alt, #f7f8fa); padding: 8px 12px; border-radius: 8px; border: 1px solid var(--color-border); color: var(--color-text); margin-top: 4px;">
                            {{ $order->billing_address }}
                        </div>
                    @endif
                </div>
            @endif

            {{-- Special Instructions / Notes --}}
            @if($order->notes)
            <div style="padding-top: 8px;">
                <span style="display: block; font-size: 0.70rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; color: var(--color-muted); margin-bottom: 4px;">Special Instructions / Notes</span>
                <div style="font-size: 0.84rem; line-height: 1.45; background: var(--color-surface-alt, #f7f8fa); padding: 8px 12px; border-radius: 8px; border: 1px solid var(--color-border); color: var(--color-text);">
                    {{ $order->notes }}
                </div>
            </div>
            @endif
        </div>
    </div>

    {{-- Card 2: Fulfillment & Courier Information --}}
    <div class="card card-pad" style="background: var(--color-surface); border: 1px solid var(--color-border); border-radius: 12px; box-shadow: 0 1px 2px rgba(0,0,0,0.02);">
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px; padding-bottom: 10px; border-bottom: 1px solid var(--color-border);">
            <h3 style="margin: 0; font-size: 0.95rem; font-weight: 700; color: var(--color-text); display: flex; align-items: center; gap: 8px;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color: var(--color-muted);"><rect x="1" y="3" width="15" height="13" rx="1"/><path d="M16 8h4l3 3v5h-7V8Z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                Shipment & Package Logistics
            </h3>
        </div>
        <div style="display: flex; flex-direction: column;">
            <div style="display: flex; justify-content: space-between; align-items: center; padding: 7px 0; border-bottom: 1px solid rgba(0,0,0,0.04);">
                <span style="color: var(--color-muted); font-size: 0.82rem;">Courier Partner</span>
                <strong style="font-size: 0.86rem; color: var(--color-text);">{{ $order->courier_name ?: ($order->latest_shipment_log ? $order->latest_shipment_log->courier_name : '—') }}</strong>
            </div>
            <div style="display: flex; justify-content: space-between; align-items: center; padding: 7px 0; border-bottom: 1px solid rgba(0,0,0,0.04);">
                <span style="color: var(--color-muted); font-size: 0.82rem;">Shipping Cost</span>
                <span style="font-family:'IBM Plex Mono',monospace; font-weight:700; font-size:0.90rem; color:var(--color-brand);">₹{{ number_format((float)($order->shipping_cost ?? 0), 2) }}</span>
            </div>
            <div style="display: flex; justify-content: space-between; align-items: center; padding: 7px 0; border-bottom: 1px solid rgba(0,0,0,0.04);">
                <span style="color: var(--color-muted); font-size: 0.82rem;">AWB / Tracking Number</span>
                @if($order->awb_number)
                    <div style="display: flex; align-items: center; gap: 6px;">
                        <span style="font-family:'IBM Plex Mono',monospace; font-size:0.86rem; font-weight:700; color:var(--color-brand); background: var(--color-brand-soft, #e6f0ea); padding: 2px 7px; border-radius: 4px; border: 1px solid rgba(47,109,79,0.2); cursor:pointer;" onclick="copyAwbToClipboard('{{ $order->awb_number }}')" title="Click to copy AWB">{{ $order->awb_number }}</span>
                        @if($order->tracking_url && $order->tracking_url !== '#')
                            <a href="{{ $order->tracking_url }}" target="_blank" rel="noopener noreferrer" style="display: inline-flex; align-items: center; gap: 3px; padding: 2px 8px; font-size: 0.72rem; font-weight: 600; text-decoration: none; border-radius: 4px; border: 1px solid var(--color-border); background: var(--color-surface); color: var(--color-text);" title="Track Order">Track ↗</a>
                        @endif
                    </div>
                @else
                    <span style="color: var(--color-muted); font-size: 0.82rem;">Not assigned</span>
                @endif
            </div>
            @php
                $wtVal = floatval($order->weight);
                $wtDisplay = $wtVal >= 1000 ? (number_format($wtVal / 1000, 2) + 0) . ' kg (' . $wtVal . ' g)' : ($wtVal > 0 ? $wtVal . ' g' : '—');
                $hasDims = floatval($order->length) > 0 || floatval($order->width) > 0 || floatval($order->height) > 0;
            @endphp
            <div style="display: flex; justify-content: space-between; align-items: center; padding: 7px 0; border-bottom: 1px solid rgba(0,0,0,0.04);">
                <span style="color: var(--color-muted); font-size: 0.82rem;">Package Weight</span>
                <span style="font-family:'IBM Plex Mono',monospace; font-weight:600; font-size:0.84rem; color:var(--color-text);">{{ $wtDisplay }}</span>
            </div>
            <div style="display: flex; justify-content: space-between; align-items: center; padding: 7px 0; border-bottom: 1px solid rgba(0,0,0,0.04);">
                <span style="color: var(--color-muted); font-size: 0.82rem;">Package Dimensions (L × W × H)</span>
                <span style="font-family:'IBM Plex Mono',monospace; font-size:0.84rem; color:var(--color-text);">{{ $hasDims ? (floatval($order->length) . ' × ' . floatval($order->width) . ' × ' . floatval($order->height) . ' cm') : '—' }}</span>
            </div>
            @if($order->is_stuck && in_array(strtolower((string) $order->shipment_status), ['in_transit', 'ofd', 'ndr', 'shipped']))
            <div style="background:#fee2e2; border:1px solid #fecaca; border-radius:8px; padding:10px 12px; margin: 8px 0; display:flex; flex-direction:column; gap:4px;">
                <div style="display:flex; align-items:center; gap:6px; color:#991b1b; font-weight:700; font-size:0.84rem;">
                    <span>🚨 Stuck Shipment / No Movement Detected</span>
                </div>
                <div style="font-size:0.80rem; color:#b91c1c;">
                    <strong>Reason:</strong> {{ $order->stuck_reason }}
                </div>
                @if($order->current_location)
                <div style="font-size:0.78rem; color:#7f1d1d;">
                    <strong>Current Hub:</strong> {{ $order->current_location }}
                </div>
                @endif
                @if($order->last_movement_at)
                <div style="font-size:0.75rem; color:#991b1b;">
                    <strong>Last Movement:</strong> {{ $order->last_movement_at->format('d M Y, h:i A') }} ({{ $order->last_movement_at->diffForHumans() }})
                </div>
                @endif
            </div>
            @endif
            <div style="display: flex; justify-content: space-between; align-items: center; padding: 7px 0;">
                <span style="color: var(--color-muted); font-size: 0.82rem;">Last Updated</span>
                <span style="color: var(--color-muted); font-size: 0.78rem;">{{ $order->updated_at ? $order->updated_at->format('d M Y, h:i A') : '—' }}</span>
            </div>
        </div>
    </div>

    {{-- Card 3: Products & Plant Requirements --}}
    <div class="card card-pad" style="grid-column: 1 / -1; background: var(--color-surface); border: 1px solid var(--color-border); border-radius: 12px; box-shadow: 0 1px 2px rgba(0,0,0,0.02);">
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px; padding-bottom: 10px; border-bottom: 1px solid var(--color-border);">
            <div style="display: flex; align-items: center; gap: 8px;">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color: var(--color-muted);"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                <span style="font-size: 0.95rem; font-weight: 700; color: var(--color-text);">Ordered Products & Pack Items</span>
            </div>
            <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                <span style="font-size: 0.72rem; font-weight: 700; padding: 2px 8px; border-radius: 999px; background: var(--color-brand-soft, #e6f0ea); color: var(--color-brand); border: 1px solid rgba(26, 77, 51, 0.2);">
                    Box Pack Size: {{ $order->effective_box_pack_size }}
                </span>
                <span style="font-size: 0.72rem; font-weight: 700; padding: 2px 8px; border-radius: 999px; background: var(--color-surface-alt, #f7f8fa); color: var(--color-muted); border: 1px solid var(--color-border);">
                    {{ $order->items->count() }} item(s)
                </span>
            </div>
        </div>

        <div class="table-wrap" style="min-height: auto; overflow-x: auto; border: 1px solid var(--color-border); border-radius: 8px;">
            <table style="min-width: 100%; font-size: 0.84rem; border-collapse: collapse;">
                <thead>
                    <tr style="background: var(--color-surface-alt, #f7f8fa); border-bottom: 1px solid var(--color-border);">
                        <th style="width: 45%; padding: 8px 14px; text-align: left; font-size: 0.70rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: var(--color-muted);">Product / Plant Name</th>
                        <th style="padding: 8px 12px; text-align: left; font-size: 0.70rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: var(--color-muted);">SKU</th>
                        <th style="padding: 8px 12px; text-align: center; font-size: 0.70rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: var(--color-muted);">Pack Quantity</th>
                        <th style="padding: 8px 12px; text-align: right; font-size: 0.70rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: var(--color-muted);">Unit Price</th>
                        <th style="padding: 8px 14px; text-align: right; font-size: 0.70rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: var(--color-muted);">Line Total</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $displayItems = $order->items->isNotEmpty() ? $order->items : collect($order->resolvePlantItems());
                    @endphp
                    @forelse($displayItems as $item)
                        @php
                            $pName = is_array($item) ? ($item['product_name'] ?? '') : ($item->product_name ?? '');
                            $pSku  = is_array($item) ? ($item['sku'] ?? '—') : ($item->sku ?? '—');
                            $pQty  = is_array($item) ? ($item['quantity'] ?? 1) : ($item->quantity ?? 1);
                            $pUnit = is_array($item) ? (float)($item['unit_price'] ?? 0) : (float)($item->unit_price ?? 0);
                            $pTot  = is_array($item) ? (float)($item['line_total'] ?? 0) : (float)($item->line_total ?? 0);
                        @endphp
                        <tr style="border-bottom: 1px solid var(--color-border);">
                            <td style="padding: 10px 14px;">
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <div style="width: 26px; height: 26px; border-radius: 6px; background: var(--color-brand-soft, #e6f0ea); color: var(--color-brand); display: flex; align-items: center; justify-content: center; font-size: 0.85rem; flex-shrink: 0;">
                                        🌿
                                    </div>
                                    <div>
                                        <strong style="color: var(--color-text); font-size: 0.84rem;">{{ $pName ?: 'Plant Item' }}</strong>
                                    </div>
                                </div>
                            </td>
                            <td style="padding: 10px 12px; font-family: 'IBM Plex Mono', monospace; font-size: 0.78rem; color: var(--color-muted);">
                                {{ $pSku }}
                            </td>
                            <td style="padding: 10px 12px; text-align: center;">
                                <span style="display: inline-block; padding: 2px 8px; border-radius: 4px; background: var(--color-surface-alt, #f7f8fa); border: 1px solid var(--color-border); font-weight: 700; color: var(--color-brand); font-size: 0.82rem;">
                                    {{ $pQty }}
                                </span>
                            </td>
                            <td style="padding: 10px 12px; text-align: right; font-family: 'IBM Plex Mono', monospace; color: var(--color-muted); font-size: 0.80rem;">
                                ₹{{ number_format($pUnit, 2) }}
                            </td>
                            <td style="padding: 10px 14px; text-align: right; font-family: 'IBM Plex Mono', monospace; font-weight: 700; color: var(--color-text); font-size: 0.84rem;">
                                ₹{{ number_format($pTot, 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="empty" style="padding: 20px; text-align: center; font-size: 0.84rem; color: var(--color-muted);">No specific item breakdown found for this order.</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr style="background: var(--color-surface-alt, #f7f8fa); font-weight: 700;">
                        <td colspan="4" style="text-align: right; padding: 10px 14px; text-transform: uppercase; font-size: 0.72rem; letter-spacing: 0.04em; color: var(--color-muted);">
                            Total Order Value:
                        </td>
                        <td style="text-align: right; padding: 10px 14px; font-family: 'IBM Plex Mono', monospace; font-size: 0.94rem; color: var(--color-brand);">
                            ₹{{ number_format((float) $order->amount, 2) }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    {{-- Card 4: Tracking Timeline --}}
    <div class="card card-pad" style="grid-column: 1 / -1; background: var(--color-surface); border: 1px solid var(--color-border); border-radius: 12px; box-shadow: 0 1px 2px rgba(0,0,0,0.02);">
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px; padding-bottom: 10px; border-bottom: 1px solid var(--color-border);">
            <div style="display: flex; align-items: center; gap: 8px;">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color: var(--color-muted);"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                <span style="font-size: 0.95rem; font-weight: 700; color: var(--color-text);">Tracking Timeline</span>
            </div>
            <span style="font-size: 0.72rem; font-weight: 700; padding: 2px 8px; border-radius: 999px; background: var(--color-surface-alt, #f7f8fa); color: var(--color-muted); border: 1px solid var(--color-border);">
                {{ count($timeline) }} recorded event(s)
            </span>
        </div>

        @if(count($timeline) > 0)
            <div style="position: relative; padding-left: 28px; display: flex; flex-direction: column; gap: 18px; margin: 8px 0 4px 6px;">
                {{-- Vertical Line --}}
                <div style="position: absolute; left: 5px; top: 6px; bottom: 6px; width: 2px; background: var(--color-border, #e2e8f0);"></div>

                @foreach($timeline as $index => $event)
                    @php
                        $eventLabel = $event['label'] ?? $event['action'] ?? 'Tracking Event';
                        $eventLocation = $event['location'] ?? '';
                        $eventUser = ($event['type'] ?? '') !== 'tracking_event' ? ($event['user'] ?? '') : '';
                        $eventDate = $event['date'] ?? null;
                        $isLatest = $index === 0;
                    @endphp
                    <div style="position: relative; display: flex; flex-direction: column; gap: 3px;">
                        {{-- Bullet Dot --}}
                        <div style="position: absolute; left: -28px; top: 3px; width: 12px; height: 12px; border-radius: 50%; background: {{ $isLatest ? 'var(--color-brand, #2f6d4f)' : '#cbd5e1' }}; border: 2px solid var(--color-surface, #fff); box-shadow: 0 0 0 2px {{ $isLatest ? 'var(--color-brand-soft, #e6f0ea)' : 'transparent' }}; z-index: 2;"></div>

                        {{-- Status, Location & Gift Desk User --}}
                        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                            <strong style="font-size: 0.88rem; font-weight: 700; color: var(--color-text);">
                                {{ $eventLabel }}
                            </strong>
                            @if(!empty($eventLocation))
                                <span style="font-size: 0.74rem; font-weight: 500; color: var(--color-muted); background: var(--color-surface-alt, #f7f8fa); padding: 1px 6px; border-radius: 4px; border: 1px solid var(--color-border);">
                                    Location: {{ $eventLocation }}
                                </span>
                            @endif
                            @if(!empty($eventUser))
                                <span style="display: inline-flex; align-items: center; gap: 4px; font-size: 0.74rem; font-weight: 600; color: var(--color-brand, #2f6d4f); background: rgba(47, 109, 79, 0.08); padding: 1px 7px; border-radius: 4px; border: 1px solid rgba(47, 109, 79, 0.18);">
                                    <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                    By: {{ $eventUser }}
                                </span>
                            @endif
                        </div>

                        {{-- Time Stamp (Left-aligned) --}}
                        @if($eventDate)
                            @php
                                $carbonDate = $eventDate instanceof \Carbon\Carbon ? $eventDate : \Carbon\Carbon::parse($eventDate);
                            @endphp
                            <div style="font-size: 0.75rem; color: var(--color-muted); font-family: 'IBM Plex Mono', monospace;">
                                {{ $carbonDate->format('d M Y, h:i A') }}
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @else
            <div class="empty" style="padding: 24px; text-align: center; font-size: 0.84rem; color: var(--color-muted);">
                No activity or tracking logs found for this order yet.
            </div>
        @endif
    </div>
</div>

{{-- ── Label Download Confirmation Modal ──────────────────────────────── --}}
<div id="label-download-confirm-modal" class="modal-backdrop" style="display:none; position:fixed; inset:0; z-index:1050; background:rgba(0,0,0,0.5); backdrop-filter:blur(3px); align-items:center; justify-content:center;">
    <div class="modal-dialog" style="max-width:420px; width:90%; background:var(--color-surface, #fff); border:1px solid var(--color-border); border-radius:14px; box-shadow:0 12px 36px rgba(0,0,0,0.25); overflow:hidden; animation:modalPopIn 160ms cubic-bezier(0.16, 1, 0.3, 1);">
        <div style="padding:16px 20px; border-bottom:1px solid var(--color-border); display:flex; align-items:center; justify-content:space-between; background:var(--color-surface-alt, #f8fafc);">
            <div style="display:flex; align-items:center; gap:8px; font-weight:700; font-size:0.95rem; color:var(--color-text);">
                <div style="width:28px; height:28px; border-radius:6px; background:rgba(99,102,241,0.12); color:#6366f1; display:flex; align-items:center; justify-content:center;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                </div>
                <span>Download Shipping Label</span>
            </div>
            <button type="button" onclick="closeDownloadConfirmModal()" style="border:none; background:transparent; font-size:1.2rem; cursor:pointer; color:var(--color-muted); line-height:1;">&times;</button>
        </div>
        <div style="padding:20px; font-size:0.90rem; color:var(--color-text); line-height:1.5;">
            <p style="margin:0;">Are you sure you want to download the shipping label?</p>
        </div>
        <div style="padding:12px 20px 16px 20px; display:flex; justify-content:flex-end; gap:10px; background:var(--color-surface-alt, #f8fafc); border-top:1px solid var(--color-border);">
            <button type="button" class="btn" onclick="closeDownloadConfirmModal()" style="font-size:0.82rem; padding:7px 14px;">
                Cancel
            </button>
            <button type="button" class="btn btn-primary" id="confirm-download-action-btn" onclick="executePendingDownload()" style="font-size:0.82rem; padding:7px 16px; background:#6366f1; border-color:#6366f1; display:inline-flex; align-items:center; gap:6px;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                <span>Download Label</span>
            </button>
        </div>
    </div>
</div>

{{-- ── RTO Reship Modal ───────────────────────── --}}
<div id="rto-reship-modal" style="
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.5);
    backdrop-filter: blur(5px);
    -webkit-backdrop-filter: blur(5px);
    z-index: 99999;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transition: opacity 180ms ease;
">
    <div class="rto-reship-card" style="
        background: var(--color-surface, #fff);
        border: 1px solid var(--color-border);
        border-radius: 16px;
        box-shadow: 0 20px 50px rgba(15, 23, 42, 0.2);
        width: 100%;
        max-width: 620px;
        max-height: 90vh;
        overflow-y: auto;
        padding: 24px;
        transform: scale(0.95);
        transition: transform 180ms cubic-bezier(0.34, 1.56, 0.64, 1);
        position: relative;
    ">
        {{-- Header --}}
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; border-bottom:1px solid var(--color-border); padding-bottom:12px;">
            <div>
                <h3 style="font-size:1.15rem; font-weight:700; color:#0284c7; margin:0; display:flex; align-items:center; gap:8px;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="1 4 1 10 7 10"/><polyline points="23 20 23 14 17 14"/><path d="M20.49 9A9 9 0 0 0 5.64 5.64L1 10m22 4l-4.64 4.36A9 9 0 0 1 3.51 15"/></svg>
                    Reship Order
                </h3>
                <div style="font-size:0.78rem; color:var(--color-muted); margin-top:2px;">
                    Update destination address and queue order for re-dispatch
                </div>
            </div>
            <button type="button" onclick="closeReshipRtoModal()" style="background:none; border:none; color:var(--color-muted); cursor:pointer; padding:6px; border-radius:6px; display:inline-flex; align-items:center; justify-content:center;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>

        {{-- Order Info Pill --}}
        <div style="background:rgba(2,132,199,0.05); border:1px solid rgba(2,132,199,0.2); border-radius:8px; padding:10px 14px; margin-bottom:16px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
            <div>
                <span style="font-size:0.72rem; color:var(--color-muted); display:block;">Order</span>
                <strong style="font-family:'IBM Plex Mono',monospace; font-size:0.88rem; color:var(--color-text);">#{{ $order->order_number }}</strong>
            </div>
            <div>
                <span style="font-size:0.72rem; color:var(--color-muted); display:block;">Returned Courier</span>
                <strong style="font-size:0.85rem; color:var(--color-text);">{{ $order->courier_name ?: ($order->latest_shipment_log?->courier_name ?? '—') }}</strong>
            </div>
            <div>
                <span style="font-size:0.72rem; color:var(--color-muted); display:block;">Returned AWB</span>
                <strong style="font-family:'IBM Plex Mono',monospace; font-size:0.85rem; color:var(--color-text);">{{ $order->awb_number ?: ($order->latest_shipment_log?->tracking_number ?? '—') }}</strong>
            </div>
            <div>
                <span style="font-size:0.72rem; color:var(--color-muted); display:block;">Cycle</span>
                <strong style="font-size:0.85rem; color:#0284c7;">#{{ (int)$order->reship_count }} &rarr; #{{ (int)$order->reship_count + 1 }}</strong>
            </div>
        </div>

        <form action="{{ route('orders.rto.reship', $order) }}" method="POST" id="rto-reship-form">
            @csrf
            <div style="display:flex; flex-direction:column; gap:12px; margin-bottom:18px;">
                {{-- Customer Name & Phone --}}
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                    <div>
                        <label style="display:block; font-size:0.82rem; font-weight:600; color:var(--color-text); margin-bottom:4px;">
                            Customer Name <span style="color:#ef4444;">*</span>
                        </label>
                        <input type="text" name="customer_name" value="{{ old('customer_name', $order->customer_name) }}" required class="form-control" style="width:100%; padding:8px 10px; font-size:0.85rem; border-radius:6px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text);">
                    </div>
                    <div>
                        <label style="display:block; font-size:0.82rem; font-weight:600; color:var(--color-text); margin-bottom:4px;">
                            Customer Phone <span style="color:#ef4444;">*</span>
                        </label>
                        <input type="text" name="customer_phone" value="{{ old('customer_phone', $order->customer_phone) }}" required class="form-control" style="width:100%; padding:8px 10px; font-size:0.85rem; border-radius:6px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text);">
                    </div>
                </div>

                {{-- Address Line 1 --}}
                <div>
                    <label style="display:block; font-size:0.82rem; font-weight:600; color:var(--color-text); margin-bottom:4px;">
                        Address Line 1 <span style="color:#ef4444;">*</span>
                    </label>
                    <input type="text" name="address_line1" value="{{ old('address_line1', $order->address_line1) }}" required class="form-control" style="width:100%; padding:8px 10px; font-size:0.85rem; border-radius:6px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text);">
                </div>

                {{-- Address Line 2 & Landmark --}}
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                    <div>
                        <label style="display:block; font-size:0.82rem; font-weight:600; color:var(--color-text); margin-bottom:4px;">
                            Address Line 2
                        </label>
                        <input type="text" name="address_line2" value="{{ old('address_line2', $order->address_line2) }}" class="form-control" style="width:100%; padding:8px 10px; font-size:0.85rem; border-radius:6px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text);">
                    </div>
                    <div>
                        <label style="display:block; font-size:0.82rem; font-weight:600; color:var(--color-text); margin-bottom:4px;">
                            Landmark
                        </label>
                        <input type="text" name="landmark" value="{{ old('landmark', $order->landmark) }}" class="form-control" style="width:100%; padding:8px 10px; font-size:0.85rem; border-radius:6px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text);">
                    </div>
                </div>

                {{-- City, State, Pincode --}}
                <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:12px;">
                    <div>
                        <label style="display:block; font-size:0.82rem; font-weight:600; color:var(--color-text); margin-bottom:4px;">
                            City <span style="color:#ef4444;">*</span>
                        </label>
                        <input type="text" name="city" value="{{ old('city', $order->extracted_city ?: ($order->city ?? '')) }}" required class="form-control" style="width:100%; padding:8px 10px; font-size:0.85rem; border-radius:6px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text);">
                    </div>
                    <div>
                        <label style="display:block; font-size:0.82rem; font-weight:600; color:var(--color-text); margin-bottom:4px;">
                            State
                        </label>
                        <input type="text" name="state" value="{{ old('state', $order->extracted_state ?: ($order->state ?? '')) }}" class="form-control" style="width:100%; padding:8px 10px; font-size:0.85rem; border-radius:6px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text);">
                    </div>
                    <div>
                        <label style="display:block; font-size:0.82rem; font-weight:600; color:var(--color-text); margin-bottom:4px;">
                            Pincode <span style="color:#ef4444;">*</span>
                        </label>
                        <input type="text" name="pincode" value="{{ old('pincode', $order->extracted_pincode ?: ($order->pincode ?? '')) }}" required class="form-control" style="width:100%; padding:8px 10px; font-size:0.85rem; border-radius:6px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text);">
                    </div>
                </div>

                {{-- Reship Reason --}}
                <div>
                    <label style="display:block; font-size:0.82rem; font-weight:600; color:var(--color-text); margin-bottom:4px;">
                        Reship Reason <span style="color:#ef4444;">*</span>
                    </label>
                    <input type="text" name="reason" value="{{ old('reason', 'Customer confirmed updated address') }}" required placeholder="e.g. Customer confirmed updated address, re-attempt requested" class="form-control" style="width:100%; padding:8px 10px; font-size:0.85rem; border-radius:6px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text);">
                </div>

                {{-- Notes --}}
                <div>
                    <label style="display:block; font-size:0.82rem; font-weight:600; color:var(--color-text); margin-bottom:4px;">
                        Internal Notes / Dispatch Instructions
                    </label>
                    <textarea name="notes" rows="2" placeholder="Optional notes for packing or dispatch team..." class="form-control" style="width:100%; padding:8px 10px; font-size:0.85rem; border-radius:6px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text); resize:vertical;">{{ old('notes') }}</textarea>
                </div>
            </div>

            {{-- Actions --}}
            <div style="display:flex; justify-content:flex-end; gap:10px; border-top:1px solid var(--color-border); padding-top:14px;">
                <button type="button" class="btn" onclick="closeReshipRtoModal()" style="padding:7px 16px; font-size:0.85rem;">Cancel</button>
                <button type="submit" class="btn" style="padding:7px 18px; font-size:0.85rem; background:#0284c7; color:#ffffff; border-color:#0284c7; display:inline-flex; align-items:center; gap:6px; font-weight:600;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="1 4 1 10 7 10"/><polyline points="23 20 23 14 17 14"/><path d="M20.49 9A9 9 0 0 0 5.64 5.64L1 10m22 4l-4.64 4.36A9 9 0 0 1 3.51 15"/></svg>
                    Confirm & Queue Reshipment
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ── RTO Close Modal ───────────────────────── --}}
<div id="rto-close-modal" style="
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.5);
    backdrop-filter: blur(5px);
    -webkit-backdrop-filter: blur(5px);
    z-index: 99999;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transition: opacity 180ms ease;
">
    <div class="rto-close-card" style="
        background: var(--color-surface, #fff);
        border: 1px solid var(--color-border);
        border-radius: 16px;
        box-shadow: 0 20px 50px rgba(15, 23, 42, 0.2);
        width: 100%;
        max-width: 520px;
        max-height: 90vh;
        overflow-y: auto;
        padding: 24px;
        transform: scale(0.95);
        transition: transform 180ms cubic-bezier(0.34, 1.56, 0.64, 1);
        position: relative;
    ">
        {{-- Header --}}
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; border-bottom:1px solid var(--color-border); padding-bottom:12px;">
            <div>
                <h3 style="font-size:1.15rem; font-weight:700; color:#dc2626; margin:0; display:flex; align-items:center; gap:8px;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><line x1="9" y1="9" x2="15" y2="15"/><line x1="15" y1="9" x2="9" y2="15"/></svg>
                    {{ $order->hasLostShipment() ? 'Close Lost Order' : 'Close RTO' }}
                </h3>
                <div style="font-size:0.78rem; color:var(--color-muted); margin-top:2px;">
                    {{ $order->hasLostShipment() ? 'Record lost shipment disposition and close order handling' : 'Record physical parcel disposition and close order handling' }}
                </div>
            </div>
            <button type="button" onclick="closeCloseRtoModal()" style="background:none; border:none; color:var(--color-muted); cursor:pointer; padding:6px; border-radius:6px; display:inline-flex; align-items:center; justify-content:center;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>

        {{-- Order Info Pill --}}
        <div style="background:rgba(239,68,68,0.05); border:1px solid rgba(239,68,68,0.2); border-radius:8px; padding:10px 14px; margin-bottom:16px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
            <div>
                <span style="font-size:0.72rem; color:var(--color-muted); display:block;">Order</span>
                <strong style="font-family:'IBM Plex Mono',monospace; font-size:0.88rem; color:var(--color-text);">#{{ $order->order_number }}</strong>
            </div>
            <div>
                <span style="font-size:0.72rem; color:var(--color-muted); display:block;">Customer</span>
                <strong style="font-size:0.85rem; color:var(--color-text);">{{ $order->customer_name }}</strong>
            </div>
            <div>
                <span style="font-size:0.72rem; color:var(--color-muted); display:block;">AWB / Tracking</span>
                <strong style="font-family:'IBM Plex Mono',monospace; font-size:0.85rem; color:var(--color-text);">{{ $order->awb_number ?: ($order->latest_shipment_log?->tracking_number ?? '—') }}</strong>
            </div>
        </div>

        <form action="{{ route('orders.rto.close', $order) }}" method="POST" id="rto-close-form">
            @csrf
            <div style="display:flex; flex-direction:column; gap:14px; margin-bottom:18px;">
                {{-- Disposition --}}
                <div>
                    <label style="display:block; font-size:0.82rem; font-weight:600; color:var(--color-text); margin-bottom:4px;">
                        Parcel Disposition <span style="color:#ef4444;">*</span>
                    </label>
                    <select name="disposition" id="rto-close-disposition" required class="form-control" style="width:100%; padding:8px 10px; font-size:0.85rem; border-radius:6px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text);">
                        @if($order->hasLostShipment())
                            <option value="carrier_lost" selected>Carrier Lost / Written Off</option>
                        @endif
                        <option value="restocked" {{ old('disposition') === 'restocked' ? 'selected' : '' }}>Restocked</option>
                        <option value="damaged" {{ old('disposition') === 'damaged' ? 'selected' : '' }}>Damaged</option>
                        <option value="customer_cancelled" {{ old('disposition') === 'customer_cancelled' ? 'selected' : '' }}>Customer Cancelled</option>
                        <option value="project_completed" {{ old('disposition') === 'project_completed' ? 'selected' : '' }}>Project Completed</option>
                        @if(!$order->hasLostShipment())
                            <option value="carrier_lost" {{ old('disposition') === 'carrier_lost' ? 'selected' : '' }}>Carrier Lost / Written Off</option>
                        @endif
                        <option value="other" {{ old('disposition') === 'other' ? 'selected' : '' }}>Other</option>
                    </select>
                </div>

                {{-- Order Status --}}
                <div>
                    <label style="display:block; font-size:0.82rem; font-weight:600; color:var(--color-text); margin-bottom:4px;">
                        Final Order Status <span style="color:#ef4444;">*</span>
                    </label>
                    <select name="order_status" id="rto-close-order-status" required class="form-control" style="width:100%; padding:8px 10px; font-size:0.85rem; border-radius:6px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text);">
                        <option value="completed" {{ old('order_status', 'completed') === 'completed' ? 'selected' : '' }}>Completed</option>
                        <option value="cancelled" {{ old('order_status') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                    </select>
                    <div style="font-size:0.75rem; color:var(--color-muted); margin-top:3px;">
                        Choose "Completed" if items were restocked or handled; choose "Cancelled" if the order is completely terminated.
                    </div>
                </div>

                {{-- Notes --}}
                <div>
                    <label style="display:block; font-size:0.82rem; font-weight:600; color:var(--color-text); margin-bottom:4px;">
                        Disposition Notes / Parcel Condition
                    </label>
                    <textarea name="notes" rows="3" placeholder="Enter physical inspection remarks (e.g. Plant healthy and restocked, broken pot, customer unreachable)..." class="form-control" style="width:100%; padding:8px 10px; font-size:0.85rem; border-radius:6px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text); resize:vertical;">{{ old('notes') }}</textarea>
                </div>
            </div>

            {{-- Actions --}}
            <div style="display:flex; justify-content:flex-end; gap:10px; border-top:1px solid var(--color-border); padding-top:14px;">
                <button type="button" class="btn" onclick="closeCloseRtoModal()" style="padding:7px 16px; font-size:0.85rem;">Cancel</button>
                <button type="submit" class="btn" style="padding:7px 18px; font-size:0.85rem; background:#dc2626; color:#ffffff; border-color:#dc2626; display:inline-flex; align-items:center; gap:6px; font-weight:600;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                    Confirm Close RTO
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function syncOrderTrackingStatus(orderId) {
        const btn = document.querySelector('[onclick^="syncOrderTrackingStatus"]');
        if (!btn) return;

        const origContent = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = `
            <svg class="animate-spin w-4 h-4 text-gray-500" fill="none" viewBox="0 0 24 24" style="animation: spin 1s linear infinite; display:inline-block; vertical-align:middle; margin-right:4px;">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
            </svg>
            Refreshing...
        `;

        fetch('/api/shipments/track', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({
                order_id: orderId,
                awb: '{{ $order->awb_number }}'
            })
        })
        .then(response => response.json())
        .then(data => {
            btn.disabled = false;
            btn.innerHTML = origContent;

            if (data.success) {
                const rawStatus = data.status || data.tracking_status || 'Updated';
                const formattedStatus = rawStatus.replace(/_/g, ' ').toUpperCase();
                const successMsg = `Order #${orderId} live tracking updated successfully.<br><div style="margin-top:8px; font-size:0.95rem; font-weight:700; color:var(--color-brand, #16a34a);">Current Status: ${formattedStatus}</div>`;
                
                if (typeof window.customConfirm === 'function') {
                    window.customConfirm({
                        title: 'Tracking Status Updated',
                        message: successMsg,
                        alertOnly: true,
                        confirmText: 'OK',
                        isDanger: false
                    }, function() {
                        window.location.reload();
                    });
                } else {
                    alert(`Tracking status: ${formattedStatus}`);
                    window.location.reload();
                }
            } else {
                const errorMsg = data.message || 'Not able to track shipment.';
                const noticeMsg = `<strong>${errorMsg}</strong><br><span style="color:#6b7280; font-size:12px; margin-top:6px; display:inline-block;">Shipment status kept at current status.</span>`;
                
                if (typeof window.customConfirm === 'function') {
                    window.customConfirm({
                        title: 'Tracking Notice',
                        message: noticeMsg,
                        alertOnly: true,
                        confirmText: 'OK',
                        isDanger: true
                    });
                } else {
                    alert(errorMsg);
                }
            }
        })
        .catch(err => {
            console.error(err);
            btn.disabled = false;
            btn.innerHTML = origContent;
            
            const errMsg = 'Not able to track shipment. Please try again.';
            if (typeof window.customConfirm === 'function') {
                window.customConfirm({
                    title: 'Error',
                    message: errMsg,
                    alertOnly: true,
                    confirmText: 'OK',
                    isDanger: true
                });
            } else {
                alert(errMsg);
            }
        });
    }

    /* ── Label Download Confirmation Modal Logic ──── */
    let pendingDownloadOrderIds = [];
    window._currentPrintingStatus = '{{ $order->printing_status }}';

    window.confirmDownloadLabels = function(orderIds) {
        if (!orderIds || orderIds.length === 0) return;
        pendingDownloadOrderIds = orderIds;
        const modal = document.getElementById('label-download-confirm-modal');
        if (modal) modal.style.display = 'flex';
    };

    window.closeDownloadConfirmModal = function() {
        const modal = document.getElementById('label-download-confirm-modal');
        if (modal) modal.style.display = 'none';
        pendingDownloadOrderIds = [];
    };

    window.executePendingDownload = function() {
        const ids = [...pendingDownloadOrderIds];
        closeDownloadConfirmModal();
        if (ids.length === 0) return;

        if (typeof window.showToast === 'function') {
            window.showToast('Downloading shipping label...', 'info');
        }

        const token = '{{ csrf_token() }}';

        fetch('{{ route("orders.bulk-label-sheet") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'text/html, application/json, */*',
                'X-CSRF-TOKEN': token
            },
            body: JSON.stringify({
                ids: ids,
                mode: 'download_labels'
            })
        })
        .then(async response => {
            if (!response.ok) throw new Error('Download failed with status ' + response.status);

            let filename = ids.length === 1 ? `shipping_label_{{ $order->order_number }}.html` : `shipping_labels_${ids.length}_orders.html`;
            const disposition = response.headers.get('content-disposition') || response.headers.get('Content-Disposition');
            if (disposition && disposition.includes('filename=')) {
                const match = disposition.match(/filename[^;=\n]*=((['"]).*?\2|[^;\n]*)/);
                if (match && match[1]) {
                    filename = match[1].replace(/['"]/g, '').trim();
                }
            }

            const blob = await response.blob();
            const blobUrl = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.style.display = 'none';
            a.href = blobUrl;
            a.setAttribute('download', filename);
            document.body.appendChild(a);
            a.click();

            // Retain blob URL until download completes, then cleanup
            setTimeout(() => {
                window.URL.revokeObjectURL(blobUrl);
                a.remove();
            }, 60000);

            markOrdersAsPrinted(ids, 'downloaded');
        })
        .catch(err => {
            console.warn('Fetch download failed, falling back to native form download:', err);
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '{{ route("orders.bulk-label-sheet") }}';
            form.style.display = 'none';

            const csrfInp = document.createElement('input');
            csrfInp.type = 'hidden';
            csrfInp.name = '_token';
            csrfInp.value = token;
            form.appendChild(csrfInp);

            const modeInp = document.createElement('input');
            modeInp.type = 'hidden';
            modeInp.name = 'mode';
            modeInp.value = 'download_labels';
            form.appendChild(modeInp);

            ids.forEach(id => {
                const idInp = document.createElement('input');
                idInp.type = 'hidden';
                idInp.name = 'ids[]';
                idInp.value = id;
                form.appendChild(idInp);
            });

            document.body.appendChild(form);
            form.submit();
            setTimeout(() => form.remove(), 2000);

            markOrdersAsPrinted(ids, 'downloaded');
        });
    };

    /* ── Direct Browser Printing (Hidden Iframe) ────── */
    window.directPrintLabels = function(orderIds) {
        if (!orderIds || orderIds.length === 0) return;

        // Prerequisite: Check if current order is downloaded or printed
        if (window._currentPrintingStatus !== 'downloaded' && window._currentPrintingStatus !== 'printed') {
            if (typeof window.showToast === 'function') {
                window.showToast('Please download the label before printing.', 'error');
            } else {
                alert('Please download the label before printing.');
            }
            return;
        }

        const oldIframe = document.getElementById('direct-print-iframe');
        if (oldIframe) oldIframe.remove();

        if (typeof window.showToast === 'function') {
            window.showToast('Preparing label for printer...', 'info', 2000);
        }

        const iframe = document.createElement('iframe');
        iframe.id = 'direct-print-iframe';
        iframe.name = 'direct-print-iframe';
        iframe.style.position = 'fixed';
        iframe.style.right = '0';
        iframe.style.bottom = '0';
        iframe.style.width = '0';
        iframe.style.height = '0';
        iframe.style.border = '0';
        iframe.style.opacity = '0';
        iframe.style.pointerEvents = 'none';
        document.body.appendChild(iframe);

        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '{{ route("orders.bulk-label-sheet") }}';
        form.target = 'direct-print-iframe';
        form.style.display = 'none';

        const csrf = document.createElement('input');
        csrf.type = 'hidden';
        csrf.name = '_token';
        csrf.value = '{{ csrf_token() }}';
        form.appendChild(csrf);

        const mode = document.createElement('input');
        mode.type = 'hidden';
        mode.name = 'mode';
        mode.value = 'print_labels';
        form.appendChild(mode);

        orderIds.forEach(id => {
            const inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = 'ids[]';
            inp.value = id;
            form.appendChild(inp);
        });

        document.body.appendChild(form);

        iframe.onload = function() {
            form.remove();
            try {
                const iframeWin = iframe.contentWindow;
                if (!iframeWin) return;

                setTimeout(function() {
                    let hasHandledFinish = false;

                    const triggerFinish = function() {
                        if (hasHandledFinish) return;
                        hasHandledFinish = true;

                        // Automatically mark as printed immediately when print job executes
                        markOrdersAsPrinted(orderIds, 'printed');

                        setTimeout(() => {
                            if (iframe && iframe.parentNode) iframe.remove();
                        }, 5000);
                    };

                    try {
                        iframeWin.addEventListener('afterprint', function() {
                            setTimeout(triggerFinish, 100);
                        });
                        iframeWin.onafterprint = function() {
                            setTimeout(triggerFinish, 100);
                        };
                    } catch (e) {}

                    try {
                        window.addEventListener('afterprint', function() {
                            setTimeout(triggerFinish, 100);
                        }, { once: true });
                    } catch (e) {}

                    iframeWin.focus();
                    iframeWin.print();

                    setTimeout(triggerFinish, 250);

                }, 400);
            } catch (err) {
                console.error('Direct print failed:', err);
                form.target = '_blank';
                document.body.appendChild(form);
                form.submit();
                form.remove();
                iframe.remove();
            }
        };

        form.submit();
    };

    function markOrdersAsPrinted(orderIds, targetStatus = 'printed') {
        fetch('{{ route("orders.bulk-mark-printed") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ ids: orderIds, status: targetStatus })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                window._currentPrintingStatus = targetStatus;
                document.querySelectorAll('span').forEach(el => {
                    if (el.textContent.includes('Label:')) {
                        el.textContent = 'Label: ' + targetStatus.replace('_', ' ');
                    }
                });

                if (targetStatus === 'downloaded') {
                    // If Print button is not present, add it dynamically
                    if (!document.getElementById('btn-print-label')) {
                        const downloadBtn = document.getElementById('btn-download-label');
                        if (downloadBtn) {
                            const printBtn = document.createElement('button');
                            printBtn.type = 'button';
                            printBtn.className = 'btn';
                            printBtn.id = 'btn-print-label';
                            printBtn.style.cssText = 'cursor:pointer; display:inline-flex; align-items:center;';
                            printBtn.onclick = function() { directPrintLabels([{{ $order->id }}]); };
                            printBtn.innerHTML = `
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:4px;"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
                                Print Label
                            `;
                            downloadBtn.parentNode.insertBefore(printBtn, downloadBtn.nextSibling);
                        }
                    }
                    if (typeof window.showToast === 'function') {
                        window.showToast('✓ Shipping label downloaded! Ready for printing.', 'success');
                    }
                } else if (targetStatus === 'printed') {
                    if (typeof window.showToast === 'function') {
                        window.showToast('✓ Order marked as Printed!', 'success');
                    }
                } else {
                    if (typeof window.showToast === 'function') {
                        window.showToast('Order status updated.', 'info');
                    }
                }
            } else {
                if (typeof window.showToast === 'function') {
                    window.showToast('Error: ' + (data.message || 'Could not update status'), 'error');
                }
            }
        })
        .catch(err => {
            console.error('Error marking printed:', err);
            if (typeof window.showToast === 'function') {
                window.showToast('Failed to update printing status on server.', 'error');
            }
        });
    }

    function submitQuickOrderStatus(selectEl) {
        const form = document.getElementById('order-status-quick-form');
        if (!form) return;
        const newStatus = selectEl.value;
        const formData = new FormData(form);

        if (typeof window.showToast === 'function') {
            window.showToast('Updating order status to ' + newStatus.toUpperCase() + '...', 'info', 1500);
        }

        fetch(form.action, {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                if (typeof window.showToast === 'function') {
                    window.showToast('✓ Order status changed to ' + newStatus.toUpperCase(), 'success');
                }
            } else {
                form.submit();
            }
        })
        .catch(err => {
            console.error('Error changing order status:', err);
            form.submit();
        });
    }

    window.addEventListener('message', function(e) {
        if (e.data && (e.data.type === 'LABELS_PRINTED' || e.data.type === 'LABELS_DOWNLOADED')) {
            window.location.reload();
        }
    });

    /* ── Show Manual Booking Modal Functions ── */
    window.openShowManualBookingModal = function() {
        const modal = document.getElementById('show-manual-booking-modal');
        if (!modal) return;
        updateShowManualModalCalculations();
        updateShowManualTrackingUrl();
        renderShowManualBookingItems();

        const card = modal.querySelector('.manual-booking-card');
        modal.style.display = 'flex';
        requestAnimationFrame(() => {
            modal.style.opacity = '1';
            if (card) card.style.transform = 'scale(1)';
            setTimeout(() => {
                const awbInput = document.getElementById('show-modal-mb-awb');
                if (awbInput) awbInput.focus();
            }, 60);
        });
    };

    window.closeShowManualBookingModal = function() {
        const modal = document.getElementById('show-manual-booking-modal');
        if (!modal) return;
        const card = modal.querySelector('.manual-booking-card');
        modal.style.opacity = '0';
        if (card) card.style.transform = 'scale(0.95)';
        setTimeout(() => {
            modal.style.display = 'none';
        }, 180);
    };

    window.onShowManualCourierChange = function() {
        const select = document.getElementById('show-modal-mb-courier-select');
        const customWrap = document.getElementById('show-modal-mb-custom-courier-wrap');
        const customInput = document.getElementById('show-modal-mb-custom-courier');

        if (select.value === 'Other') {
            customWrap.style.display = 'block';
            customInput.focus();
        } else {
            customWrap.style.display = 'none';
        }
        updateShowManualTrackingUrl();
    };

    window.onShowManualAwbInput = function() {
        updateShowManualTrackingUrl();
    };

    window.updateShowManualTrackingUrl = function() {
        const select = document.getElementById('show-modal-mb-courier-select');
        const customInput = document.getElementById('show-modal-mb-custom-courier');
        const awb = document.getElementById('show-modal-mb-awb').value.trim();
        const trackingUrlInput = document.getElementById('show-modal-mb-tracking-url');

        let courier = select.value === 'Other' ? customInput.value.trim() : select.value;
        courier = courier.toLowerCase();

        if (!awb) {
            trackingUrlInput.placeholder = 'https://...';
            return;
        }

        let generatedUrl = '';
        if (courier.includes('maruti') || courier.includes('shree')) {
            generatedUrl = `https://www.shreemaruticourier.com/track-consignment/?consignment_no=${encodeURIComponent(awb)}`;
        } else if (courier.includes('bluedart') || courier.includes('blue')) {
            generatedUrl = `https://www.bluedart.com/tracking?handler=tracking&awb=${encodeURIComponent(awb)}`;
        } else if (courier.includes('mozo') || courier.includes('shipmozo')) {
            generatedUrl = `https://shipmozo.com/track?awb=${encodeURIComponent(awb)}`;
        } else if (courier.includes('delhivery')) {
            generatedUrl = `https://www.delhivery.com/track/package/${encodeURIComponent(awb)}`;
        } else {
            generatedUrl = `https://www.google.com/search?q=track+package+${encodeURIComponent(awb)}`;
        }

        trackingUrlInput.value = generatedUrl;
    };

    window.updateShowManualModalCalculations = function() {
        const l = parseFloat(document.getElementById('show-modal-mb-length').value) || 0;
        const w = parseFloat(document.getElementById('show-modal-mb-width').value) || 0;
        const h = parseFloat(document.getElementById('show-modal-mb-height').value) || 0;
        const wt = parseFloat(document.getElementById('show-modal-mb-weight').value) || 0;

        const deadKg = wt > 0 ? (wt / 1000) : 0;
        const volKg = (l > 0 && w > 0 && h > 0) ? ((l * w * h) / 5000) : 0;

        document.getElementById('show-modal-mb-calc-dead').textContent = (deadKg > 0 ? parseFloat(deadKg.toFixed(2)) + 'kg' : '0kg');
        document.getElementById('show-modal-mb-calc-vol').textContent = (volKg > 0 ? parseFloat(volKg.toFixed(2)) + 'kg' : '0kg');
    };

    const showManualBookingItems = @json($mbResolvedBooking['items']).map(it => Object.assign({}, it, { selected: true }));

    function updateShowManualTotalsDisplay() {
        let totalQty = 0;
        let totalAmt = 0;
        showManualBookingItems.forEach(it => {
            if (it.selected === false) return;
            totalQty += Math.max(1, parseInt(it.quantity) || 1);
            totalAmt += parseFloat(it.line_total) || 0;
        });
        const qtyEl = document.getElementById('show-modal-mb-total-qty');
        const amtEl = document.getElementById('show-modal-mb-total-amount');
        if (qtyEl) qtyEl.textContent = totalQty;
        if (amtEl) amtEl.textContent = '₹' + totalAmt.toFixed(2);
    }

    function renderShowManualBookingItems() {
        const listEl = document.getElementById('show-modal-mb-items-list');
        if (!listEl) return;

        if (!showManualBookingItems.length) {
            listEl.innerHTML = '<div style="font-size:0.76rem; color:var(--color-muted);">No plant items configured.</div>';
            updateShowManualTotalsDisplay();
            return;
        }

        const esc = str => String(str ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
        listEl.innerHTML = showManualBookingItems.map((it, idx) => {
            const isChecked = it.selected !== false;
            return `
            <div id="show-modal-mb-item-row-${idx}" style="display:flex; align-items:center; justify-content:space-between; gap:8px; padding:6px 8px; background:var(--color-surface); border:1px solid var(--color-border); border-radius:6px; font-size:0.78rem; opacity:${isChecked ? '1' : '0.45'};">
                <input type="checkbox" ${isChecked ? 'checked' : ''} id="show-modal-mb-item-cb-${idx}" onchange="onShowManualItemToggle(${idx}, this.checked)" style="width:14px; height:14px; cursor:pointer; accent-color:var(--color-brand); flex-shrink:0;" title="Include or remove item from master box">
                <div style="min-width:0; flex:1;">
                    <div style="font-weight:600; color:var(--color-text); white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">${esc(it.product_name || 'Plant Item')}</div>
                    <div style="font-size:0.70rem; color:var(--color-muted);">${it.sku ? esc(it.sku) + ' · ' : ''}₹${parseFloat(it.unit_price || 0).toFixed(2)} / unit</div>
                </div>
                <div style="display:flex; align-items:center; gap:6px;">
                    <input type="number" min="1" step="1" value="${Math.max(1, parseInt(it.quantity) || 1)}" ${isChecked ? '' : 'disabled'} id="show-modal-mb-item-qty-${idx}" class="form-control" style="width:68px; padding:4px 6px; font-size:0.78rem; text-align:center; font-family:'IBM Plex Mono',monospace;" oninput="onShowManualItemQtyChange(${idx}, this.value)">
                    <strong id="show-modal-mb-item-total-${idx}" style="min-width:74px; text-align:right; font-family:'IBM Plex Mono',monospace; color:var(--color-text);">₹${isChecked ? parseFloat(it.line_total || 0).toFixed(2) : '0.00'}</strong>
                </div>
            </div>
            `;
        }).join('');

        updateShowManualTotalsDisplay();
    }

    window.onShowManualItemToggle = function(idx, checked) {
        const it = showManualBookingItems[idx];
        if (!it) return;
        it.selected = !!checked;
        const row = document.getElementById(`show-modal-mb-item-row-${idx}`);
        const qtyInput = document.getElementById(`show-modal-mb-item-qty-${idx}`);
        const lineEl = document.getElementById(`show-modal-mb-item-total-${idx}`);
        if (row) row.style.opacity = it.selected ? '1' : '0.45';
        if (qtyInput) qtyInput.disabled = !it.selected;
        if (lineEl) lineEl.textContent = it.selected ? ('₹' + parseFloat(it.line_total || 0).toFixed(2)) : '₹0.00';
        updateShowManualTotalsDisplay();
    };

    window.onShowManualItemQtyChange = function(idx, rawVal) {
        const it = showManualBookingItems[idx];
        if (!it) return;
        const qty = Math.max(1, parseInt(rawVal) || 1);
        it.quantity = qty;
        it.line_total = parseFloat((qty * (parseFloat(it.unit_price) || 0)).toFixed(2));

        const lineEl = document.getElementById(`show-modal-mb-item-total-${idx}`);
        if (lineEl && it.selected !== false) lineEl.textContent = '₹' + it.line_total.toFixed(2);
        updateShowManualTotalsDisplay();
    };

    window.submitShowManualBooking = function() {
        const select = document.getElementById('show-modal-mb-courier-select');
        const customInput = document.getElementById('show-modal-mb-custom-courier');
        let courierName = select.value === 'Other' ? customInput.value.trim() : select.value.trim();
        const awbNumber = document.getElementById('show-modal-mb-awb').value.trim();
        const trackingUrl = document.getElementById('show-modal-mb-tracking-url').value.trim();
        const bookingDate = document.getElementById('show-modal-mb-booking-date').value;
        const length = parseFloat(document.getElementById('show-modal-mb-length').value) || null;
        const width = parseFloat(document.getElementById('show-modal-mb-width').value) || null;
        const height = parseFloat(document.getElementById('show-modal-mb-height').value) || null;
        const weight = parseFloat(document.getElementById('show-modal-mb-weight').value) || null;
        const shippingCost = document.getElementById('show-modal-mb-cost').value !== '' ? parseFloat(document.getElementById('show-modal-mb-cost').value) : null;
        const remarks = document.getElementById('show-modal-mb-remarks').value.trim();
        const selectedItems = showManualBookingItems
            .filter(it => it.selected !== false)
            .map(it => ({
                product_name: it.product_name,
                sku: it.sku,
                quantity: Math.max(1, parseInt(it.quantity) || 1),
                unit_price: parseFloat(it.unit_price) || 0,
                line_total: parseFloat(it.line_total) || 0,
            }));

        const errBox = document.getElementById('show-modal-mb-error');
        errBox.style.display = 'none';
        errBox.textContent = '';

        if (showManualBookingItems.length > 0 && selectedItems.length === 0) {
            errBox.textContent = 'Please select at least one item in the master box.';
            errBox.style.display = 'block';
            return;
        }

        if (!courierName) {
            errBox.textContent = 'Please specify a courier partner.';
            errBox.style.display = 'block';
            return;
        }

        if (!awbNumber) {
            errBox.textContent = 'Please enter an AWB / Tracking number.';
            errBox.style.display = 'block';
            return;
        }

        const saveBtn = document.getElementById('show-modal-mb-save-btn');
        const saveText = document.getElementById('show-modal-mb-save-text');
        const executeManualBooking = function() {
            saveBtn.disabled = true;
            saveText.textContent = 'Saving...';

            fetch('{{ route("orders.manual-booking", $order) }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    courier_name: courierName,
                    awb_number: awbNumber,
                    tracking_url: trackingUrl,
                    booking_date: bookingDate,
                    length: length,
                    width: width,
                    height: height,
                    weight: weight,
                    shipping_cost: shippingCost,
                    box_pack_size: selectedItems.length ? selectedItems[0].quantity : null,
                    items: selectedItems.length ? selectedItems : null,
                    remarks: remarks
                })
            })
            .then(response => {
                if (!response.ok) {
                    return response.json().then(err => { throw err; });
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    if (typeof window.showToast === 'function') {
                        window.showToast(data.message || 'Order booked successfully!', 'success');
                    }
                    setTimeout(() => {
                        window.location.reload();
                    }, 600);
                } else {
                    errBox.textContent = data.message || 'Failed to save manual booking.';
                    errBox.style.display = 'block';
                    saveBtn.disabled = false;
                    saveText.textContent = 'Save Booking';
                }
            })
            .catch(err => {
                console.error(err);
                let msg = err.message || 'Failed to save manual booking.';
                if (err.errors) {
                    msg = Object.values(err.errors).flat().join('\n');
                }
                errBox.textContent = msg;
                errBox.style.display = 'block';
                saveBtn.disabled = false;
                saveText.textContent = 'Save Booking';
            });
        };

        if (typeof window.customConfirm === 'function') {
            window.customConfirm({
                title: 'Confirm Manual Booking',
                message: `Are you sure you want to save manual booking for Order <strong>#{{ $order->order_number }}</strong> via <strong>${courierName}</strong>?<br><br><span style="font-size:0.84rem; color:var(--color-text-muted);">AWB Tracking Number: <strong>${awbNumber}</strong></span>`,
                confirmText: 'Save Booking',
                cancelText: 'Cancel'
            }, executeManualBooking);
        } else if (confirm(`Are you sure you want to save manual booking for Order #{{ $order->order_number }} via ${courierName}?`)) {
            executeManualBooking();
        }
    };

    window.openMarkLostModal = function() {
        const modal = document.getElementById('mark-lost-modal');
        if (!modal) return;
        modal.style.display = 'flex';
        requestAnimationFrame(() => {
            modal.style.opacity = '1';
            const card = modal.querySelector('.mark-lost-card');
            if (card) card.style.transform = 'scale(1)';
        });
    };

    window.closeMarkLostModal = function() {
        const modal = document.getElementById('mark-lost-modal');
        if (!modal) return;
        modal.style.opacity = '0';
        const card = modal.querySelector('.mark-lost-card');
        if (card) card.style.transform = 'scale(0.95)';
        setTimeout(() => {
            modal.style.display = 'none';
        }, 180);
    };

    /* ── RTO Reship & Close Modals ── */
    window.openReshipRtoModal = function() {
        const modal = document.getElementById('rto-reship-modal');
        if (!modal) return;
        modal.style.display = 'flex';
        requestAnimationFrame(() => {
            modal.style.opacity = '1';
            const card = modal.querySelector('.rto-reship-card');
            if (card) card.style.transform = 'scale(1)';
        });
    };

    window.closeReshipRtoModal = function() {
        const modal = document.getElementById('rto-reship-modal');
        if (!modal) return;
        modal.style.opacity = '0';
        const card = modal.querySelector('.rto-reship-card');
        if (card) card.style.transform = 'scale(0.95)';
        setTimeout(() => {
            modal.style.display = 'none';
        }, 180);
    };

    window.openCloseRtoModal = function() {
        const modal = document.getElementById('rto-close-modal');
        if (!modal) return;
        modal.style.display = 'flex';
        requestAnimationFrame(() => {
            modal.style.opacity = '1';
            const card = modal.querySelector('.rto-close-card');
            if (card) card.style.transform = 'scale(1)';
        });
    };

    window.closeCloseRtoModal = function() {
        const modal = document.getElementById('rto-close-modal');
        if (!modal) return;
        modal.style.opacity = '0';
        const card = modal.querySelector('.rto-close-card');
        if (card) card.style.transform = 'scale(0.95)';
        setTimeout(() => {
            modal.style.display = 'none';
        }, 180);
    };

    window.toggleOrderActionsDropdown = function(e) {
        if (e) e.stopPropagation();
        const menu = document.getElementById('order-actions-menu');
        if (!menu) return;
        menu.style.display = menu.style.display === 'block' ? 'none' : 'block';
    };

    window.closeOrderActionsDropdown = function() {
        const menu = document.getElementById('order-actions-menu');
        if (menu) menu.style.display = 'none';
    };

    window.markShowRtoDelivered = function() {
        const form = document.getElementById('show-mark-rto-delivered-form');
        if (!form) return;
        const submitAction = () => form.submit();
        if (typeof window.customConfirm === 'function') {
            window.customConfirm({
                title: 'Mark RTO as Delivered',
                message: 'Confirm that this RTO shipment has been physically delivered back to your warehouse?',
                confirmText: 'Mark RTO Delivered',
                cancelText: 'Cancel',
            }, submitAction);
        } else if (confirm('Mark this RTO in-transit shipment as RTO Delivered?')) {
            submitAction();
        }
    };

    document.addEventListener('DOMContentLoaded', function() {
        document.addEventListener('click', function(e) {
            const wrap = document.getElementById('order-actions-dropdown-wrap');
            if (wrap && !wrap.contains(e.target)) {
                closeOrderActionsDropdown();
            }
        });

        const modal = document.getElementById('show-manual-booking-modal');
        if (modal) {
            modal.addEventListener('click', function(e) {
                if (e.target === modal) {
                    closeShowManualBookingModal();
                }
            });
        }
        const lostModal = document.getElementById('mark-lost-modal');
        if (lostModal) {
            lostModal.addEventListener('click', function(e) {
                if (e.target === lostModal) {
                    closeMarkLostModal();
                }
            });
        }
        const reshipModal = document.getElementById('rto-reship-modal');
        if (reshipModal) {
            reshipModal.addEventListener('click', function(e) {
                if (e.target === reshipModal) {
                    closeReshipRtoModal();
                }
            });
        }
        const closeRtoModal = document.getElementById('rto-close-modal');
        if (closeRtoModal) {
            closeRtoModal.addEventListener('click', function(e) {
                if (e.target === closeRtoModal) {
                    closeCloseRtoModal();
                }
            });
        }
    });
</script>
<style>
    @keyframes spin {
        to { transform: rotate(360deg); }
    }
    .order-action-item:hover {
        background: var(--color-surface-alt, #f1f5f9) !important;
    }
</style>
@endpush
