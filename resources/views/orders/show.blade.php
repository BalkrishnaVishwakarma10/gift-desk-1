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

    {{-- Download Label Button (Hidden after manifested) --}}
    @if(in_array($order->shipment_status, ['booked', 'manifest_pending']))
        <button type="button" class="btn" id="btn-download-label" onclick="confirmDownloadLabels([{{ $order->id }}])" style="cursor:pointer; display:inline-flex; align-items:center;">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:4px;"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
            Download Label
        </button>
    @endif

    {{-- Print Label Button (Only if Downloaded or Printed and not yet manifested) --}}
    @if(in_array($order->shipment_status, ['booked', 'manifest_pending']) && in_array($order->printing_status, ['downloaded', 'printed']))
        <button type="button" class="btn" id="btn-print-label" onclick="directPrintLabels([{{ $order->id }}])" style="cursor:pointer; display:inline-flex; align-items:center;">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:4px;"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
            Print Label
        </button>
    @endif

    {{-- Create/Download Invoice Button --}}
    <form action="{{ route('orders.invoice', $order) }}" method="POST" style="margin:0; display:inline-flex;">
        @csrf
        <button type="submit" class="btn" style="cursor:pointer;">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:4px;"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
            Invoice
        </button>
    </form>

    {{-- Refresh Shipment Status Button --}}
    @if(in_array($order->shipment_status, ['manifested', 'in_transit', 'ofd', 'OFD', 'delivered', 'rto', 'RTO', 'ndr', 'NDR',]))
        <button type="button" onclick="syncOrderTrackingStatus({{ $order->id }})" class="btn" style="cursor:pointer;">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:4px;"><path d="M23 4v6h-6"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
            Refresh Status
        </button>
    @endif

    {{-- Manual Booking Button --}}
    @if($order->shipment_status === 'not_booked' || $order->shipment_status === 'ready_for_packing' || $order->shipment_status === 'cancelled')
        <button type="button" class="btn" onclick="openShowManualBookingModal()" style="cursor:pointer; display:inline-flex; align-items:center;">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:4px;"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5Z"/></svg>
            Manual Booking
        </button>
    @endif

    {{-- Edit Order Button --}}
    @if (auth()->user()?->isAdmin() && ($order->shipment_status === 'not_booked' || $order->shipment_status === 'ready_for_packing' || $order->shipment_status === 'cancelled'))
        <a class="btn btn-primary" href="{{ route('orders.edit', $order) }}">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:4px;"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5Z"/></svg>
            Edit Order
        </a>
    @endif
@endsection

@section('content')
{{-- ── Manual Booking Modal ───────────────────────── --}}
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

{{-- Quick Status & Meta Banner --}}
<div class="card card-pad" style="margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px; background: var(--color-surface); border: 1px solid var(--color-border); border-radius: 12px;">
    <div style="display: flex; align-items: center; gap: 14px; flex-wrap: wrap;">
        <div>
            <span class="muted" style="display: block; font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em;">Project</span>
            <strong style="font-size: 0.95rem; color: var(--color-text);">{{ optional($order->project)->name ?? 'Unassigned Project' }}</strong>
            @if(optional($order->project)->code)
                <span style="font-family:'IBM Plex Mono',monospace; font-size: 0.78rem; color: var(--color-muted); margin-left: 4px;">({{ $order->project->code }})</span>
            @endif
        </div>
        <div style="width: 1px; height: 28px; background: var(--color-border);" class="hidden md:block"></div>
        <div>
            <span class="muted" style="display: block; font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em;">Order Date</span>
            <span style="font-size: 0.9rem; font-weight: 600; color: var(--color-text);">{{ optional($order->order_date)->format('d M Y') ?: 'Not specified' }}</span>
        </div>
        <div style="width: 1px; height: 28px; background: var(--color-border);" class="hidden md:block"></div>
        <div>
            <span class="muted" style="display: block; font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em;">Total Amount</span>
            <strong style="font-size: 1rem; color: var(--color-brand); font-family: 'IBM Plex Mono', monospace;">₹{{ number_format((float) $order->amount, 2) }}</strong>
        </div>
    </div>

    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
        @php
            $normalizedStatus = strtolower((string)($order->shipment_status ?? ''));
            $shipmentStatusBadge = match($normalizedStatus) {
                'packed', 'manifested', 'delivered' => 'badge-success',
                'shipped', 'booked', 'in_transit', 'ofd' => 'badge-info',
                'cancelled', 'rto', 'ndr'           => 'badge-danger',
                default                             => 'badge-warning',
            };
            $displayShipmentStatus = match($normalizedStatus) {
                'ofd' => 'Out for Delivery',
                'ndr' => 'NDR (Non-Delivery Report)',
                'rto' => 'RTO',
                default => str_replace('_', ' ', (string)$order->shipment_status)
            };
        @endphp

        <div style="display: inline-flex; align-items: center; border: 1px solid var(--color-border); background: var(--color-surface-alt, #f8fafc); border-radius: 999px; padding: 2px 10px; font-size: 0.76rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.02em;">
            <span style="color: var(--color-muted); font-size: 0.70rem; margin-right: 4px;">Order:</span>
            <form id="order-status-quick-form" action="{{ route('orders.status.update', $order) }}" method="POST" style="margin: 0; display: inline-flex; align-items: center;">
                @csrf
                @method('PATCH')
                <select name="status" id="order_status_select" onchange="submitQuickOrderStatus(this)" title="Click to manually change order status" style="border: none; background: transparent; font-size: 0.76rem; font-weight: 700; text-transform: uppercase; color: var(--color-brand, #2f6d4f); cursor: pointer; outline: none; padding: 2px 0;">
                    <option value="pending" @selected($order->status === 'pending')>Pending</option>
                    <option value="processing" @selected($order->status === 'processing')>Processing</option>
                    <option value="completed" @selected($order->status === 'completed')>Completed</option>
                    <option value="cancelled" @selected($order->status === 'cancelled')>Cancelled</option>
                </select>
            </form>
        </div>
        <span style="display: inline-flex; align-items: center; border: 1px solid var(--color-border); background: var(--color-surface-alt, #f8fafc); color: var(--color-text); border-radius: 999px; padding: 4px 12px; font-size: 0.76rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.02em;">
            Shipment: {{ $displayShipmentStatus }}
        </span>
        <span style="display: inline-flex; align-items: center; border: 1px solid var(--color-border); background: var(--color-surface-alt, #f8fafc); color: var(--color-text); border-radius: 999px; padding: 4px 12px; font-size: 0.76rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.02em;">
            Label: {{ str_replace('_', ' ', $order->printing_status) }}
        </span>
    </div>
</div>

<div class="grid grid-2" style="gap: 20px;">
    {{-- Card 1: Customer Information --}}
    <div class="card card-pad">
        <h3 style="margin-top:0; margin-bottom:16px; border-bottom:1px solid var(--color-border); padding-bottom:8px; display:flex; align-items:center; gap:8px;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            Customer & Delivery Details
        </h3>
        <div style="display:flex; flex-direction:column; gap:12px;">
            <div style="display:flex; justify-content:space-between; border-bottom:1px dashed var(--color-border); padding-bottom:6px;">
                <span class="muted">Customer Name</span>
                <strong>{{ $order->customer_name }}</strong>
            </div>
            <div style="display:flex; justify-content:space-between; border-bottom:1px dashed var(--color-border); padding-bottom:6px;">
                <span class="muted">Phone Number</span>
                <span style="font-family:'IBM Plex Mono',monospace; font-weight:600;">{{ $order->customer_phone ?: '—' }}</span>
            </div>
            @if($order->alternate_phone)
            <div style="display:flex; justify-content:space-between; border-bottom:1px dashed var(--color-border); padding-bottom:6px;">
                <span class="muted">Alternate Phone</span>
                <span style="font-family:'IBM Plex Mono',monospace;">{{ $order->alternate_phone }}</span>
            </div>
            @endif
            <div style="display:flex; justify-content:space-between; border-bottom:1px dashed var(--color-border); padding-bottom:6px;">
                <span class="muted">Customer Email</span>
                <span>{{ $order->customer_email ?: '—' }}</span>
            </div>
            @php
                $targetDate = $order->effective_target_date;
            @endphp
            @if($targetDate)
            @php
                $occ = $order->occasion_context;
            @endphp
            <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px dashed var(--color-border); padding-bottom:6px;">
                <span class="muted">
                    <span style="display:inline-flex; align-items:center; gap:4px;">
                        <span>{{ $occ['icon'] }}</span>
                        <span>{{ $occ['label'] ?: 'Target Delivery Date' }}</span>
                    </span>
                </span>
                <div style="text-align:right;">
                    <strong>{{ $targetDate->format('d M Y') }}</strong>
                    <div style="font-size:0.75rem; color:var(--color-muted);">Ship by: <strong>{{ $order->ship_by_date?->format('d M Y') }}</strong> (6 days lead time)</div>
                </div>
            </div>
            @endif
            <div style="display:flex; flex-direction:column; gap:4px; border-bottom:1px dashed var(--color-border); padding-bottom:8px;">
                <span class="muted">Shipping Address</span>
                <div style="font-size:0.88rem; line-height:1.5; background:var(--color-surface-alt, #f8fafc); padding:10px 12px; border-radius:8px; border:1px solid var(--color-border);">
                    @if($order->address_line1)
                        <div style="font-weight:600; color:var(--color-text);">{{ $order->address_line1 }}</div>
                        @if($order->address_line2)
                            <div style="color:var(--color-text);">{{ $order->address_line2 }}</div>
                        @endif
                        @if($order->landmark)
                            <div style="font-size:0.82rem; color:var(--color-brand); margin-top:2px;">
                                <strong>Landmark:</strong> {{ $order->landmark }}
                            </div>
                        @endif
                        @if($order->city || $order->pincode)
                            <div style="font-size:0.82rem; color:var(--color-muted); margin-top:3px;">
                                {{ $order->city ? $order->city : '' }}{{ ($order->city && $order->pincode) ? ' - ' : '' }}{{ $order->pincode ? $order->pincode : '' }}
                            </div>
                        @endif
                        @if($order->zone || $order->extracted_zone)
                            <div style="font-size:0.80rem; color:var(--color-text); margin-top:3px;">
                                <span class="muted">Zone:</span> <strong>{{ $order->zone ?: $order->extracted_zone }}</strong>
                            </div>
                        @endif
                    @elseif($order->shipping_address)
                        <div>{{ $order->shipping_address }}</div>
                        @if($order->city || $order->pincode)
                            <div style="font-size:0.82rem; color:var(--color-muted); margin-top:3px;">
                                {{ $order->city ? $order->city : '' }}{{ ($order->city && $order->pincode) ? ' - ' : '' }}{{ $order->pincode ? $order->pincode : '' }}
                            </div>
                        @endif
                        @if($order->zone || $order->extracted_zone)
                            <div style="font-size:0.80rem; color:var(--color-text); margin-top:3px;">
                                <span class="muted">Zone:</span> <strong>{{ $order->zone ?: $order->extracted_zone }}</strong>
                            </div>
                        @endif
                    @else
                        <span class="muted">—</span>
                    @endif
                </div>
            </div>
            @if($order->billing_address)
            <div style="display:flex; flex-direction:column; gap:4px; border-bottom:1px dashed var(--color-border); padding-bottom:8px;">
                <span class="muted">Billing Address</span>
                <div style="font-size:0.88rem; line-height:1.45; background:var(--color-surface-alt, #f8fafc); padding:10px 12px; border-radius:8px; border:1px solid var(--color-border);">
                    {{ $order->billing_address }}
                </div>
            </div>
            @endif
            @if($order->notes)
            <div style="display:flex; flex-direction:column; gap:4px;">
                <span class="muted">Special Instructions / Notes</span>
                <div style="font-size:0.88rem; line-height:1.45; background:var(--color-surface-alt, #f8fafc); padding:10px 12px; border-radius:8px; border:1px solid var(--color-border); color:var(--color-text);">
                    {{ $order->notes }}
                </div>
            </div>
            @endif
        </div>
    </div>

    {{-- Card 2: Fulfillment & Courier Information --}}
    <div class="card card-pad">
        <h3 style="margin-top:0; margin-bottom:16px; border-bottom:1px solid var(--color-border); padding-bottom:8px; display:flex; align-items:center; gap:8px;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="3" width="15" height="13" rx="1"/><path d="M16 8h4l3 3v5h-7V8Z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
            Shipment & Package Logistics
        </h3>
        <div style="display:flex; flex-direction:column; gap:12px;">
            <div style="display:flex; justify-content:space-between; border-bottom:1px dashed var(--color-border); padding-bottom:6px; align-items:center;">
                <span class="muted">Fulfillment Status</span>
                <span class="badge {{ $shipmentStatusBadge }}" style="text-transform:uppercase; font-size:0.75rem; font-weight:700;">
                    {{ $displayShipmentStatus }}
                </span>
            </div>
            <div style="display:flex; justify-content:space-between; border-bottom:1px dashed var(--color-border); padding-bottom:6px;">
                <span class="muted">Courier Partner</span>
                <strong>{{ $order->courier_name ?: ($order->latest_shipment_log ? $order->latest_shipment_log->courier_name : '—') }}</strong>
            </div>
            <div style="display:flex; justify-content:space-between; border-bottom:1px dashed var(--color-border); padding-bottom:6px;">
                <span class="muted">Shipping Cost</span>
                <span style="font-family:'IBM Plex Mono',monospace; font-weight:600; color:var(--color-brand, #16a34a);">₹{{ number_format((float)($order->shipping_cost ?? 0), 2) }}</span>
            </div>
            <div style="display:flex; justify-content:space-between; border-bottom:1px dashed var(--color-border); padding-bottom:6px; align-items:center;">
                <span class="muted">AWB / Tracking Number</span>
                @if($order->awb_number)
                    <div style="display:flex; align-items:center; gap:8px;">
                        <strong style="font-family:'IBM Plex Mono',monospace; font-size:0.92rem; color:var(--color-brand); cursor:pointer;" onclick="copyAwbToClipboard('{{ $order->awb_number }}')" title="Click to copy AWB">{{ $order->awb_number }}</strong>
                        @if($order->tracking_url && $order->tracking_url !== '#')
                            <a href="{{ $order->tracking_url }}" target="_blank" rel="noopener noreferrer" onclick="copyAwbToClipboard('{{ $order->awb_number }}')" class="btn" style="padding:2px 8px; font-size:0.75rem; height:auto; text-decoration:none;" title="Track Order">Track ↗</a>
                        @endif
                    </div>
                @else
                    <span class="muted">Not assigned</span>
                @endif
            </div>
            <div style="display:flex; justify-content:space-between; border-bottom:1px dashed var(--color-border); padding-bottom:6px;">
                <span class="muted">Package Weight</span>
                <span style="font-family:'IBM Plex Mono',monospace; font-weight:600;">{{ floatval($order->weight) }} g</span>
            </div>
            <div style="display:flex; justify-content:space-between; border-bottom:1px dashed var(--color-border); padding-bottom:6px;">
                <span class="muted">Package Dimensions (L × W × H)</span>
                <span style="font-family:'IBM Plex Mono',monospace;">{{ floatval($order->length) }} × {{ floatval($order->width) }} × {{ floatval($order->height) }} cm</span>
            </div>
            @if($order->is_stuck && in_array(strtolower((string) $order->shipment_status), ['in_transit', 'ofd', 'ndr', 'shipped']))
            <div style="background:#fee2e2; border:1px solid #fecaca; border-radius:8px; padding:10px 12px; display:flex; flex-direction:column; gap:4px;">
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
            <div style="display:flex; justify-content:space-between;">
                <span class="muted">Last Updated</span>
                <span>{{ $order->updated_at ? $order->updated_at->format('d M Y, h:i A') : '—' }}</span>
            </div>
        </div>
    </div>

    {{-- Card 3: Products & Plant Requirements --}}
    <div class="card card-pad" style="grid-column: 1 / -1;">
        <h3 style="margin-top:0; margin-bottom:16px; border-bottom:1px solid var(--color-border); padding-bottom:8px; display:flex; align-items:center; justify-content:space-between;">
            <div style="display:flex; align-items:center; gap:8px;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                <span>Ordered Products & Pack Items</span>
            </div>
            <span style="font-size:0.78rem; font-weight:600; color:var(--color-muted);">
                {{ $order->items->count() }} item(s)
            </span>
        </h3>

        <div class="table-wrap" style="min-height: auto; overflow-x: auto;">
            <table style="min-width: 100%; font-size: 0.84rem;">
                <thead>
                    <tr>
                        <th style="width: 50%;">Product / Plant Name</th>
                        <th>SKU</th>
                        <th style="text-align: center;">Pack Quantity</th>
                        <th style="text-align: right;">Unit Price</th>
                        <th style="text-align: right;">Line Total</th>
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
                        <tr>
                            <td style="display: flex; align-items: center; gap: 8px;">
                                <div style="width: 24px; height: 24px; border-radius: 4px; background: var(--color-surface-alt, #f8fafc); border: 1px solid var(--color-border); display: flex; align-items: center; justify-content: center; font-size: 0.85rem;">
                                    🌿
                                </div>
                                <div>
                                    <strong style="color: var(--color-text); font-size: 0.84rem;">{{ $pName ?: 'Plant Item' }}</strong>
                                </div>
                            </td>
                            <td style="font-family: 'IBM Plex Mono', monospace; font-size: 0.78rem; color: var(--color-muted);">
                                {{ $pSku }}
                            </td>
                            <td style="text-align: center; font-weight: 700; color: var(--color-brand); font-size: 0.84rem;">
                                {{ $pQty }}
                            </td>
                            <td style="text-align: right; font-family: 'IBM Plex Mono', monospace; color: var(--color-muted); font-size: 0.80rem;">
                                ₹{{ number_format($pUnit, 2) }}
                            </td>
                            <td style="text-align: right; font-family: 'IBM Plex Mono', monospace; font-weight: 700; color: var(--color-text); font-size: 0.84rem;">
                                ₹{{ number_format($pTot, 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="empty" style="padding: 16px; text-align: center; font-size: 0.84rem;">No specific item breakdown found for this order.</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr style="background: var(--color-surface-alt, #f8fafc); font-weight: 700;">
                        <td colspan="4" style="text-align: right; padding: 6px 10px; text-transform: uppercase; font-size: 0.75rem; letter-spacing: 0.03em; color: var(--color-muted);">
                            Total Order Value:
                        </td>
                        <td style="text-align: right; padding: 6px 10px; font-family: 'IBM Plex Mono', monospace; font-size: 0.92rem; color: var(--color-brand);">
                            ₹{{ number_format((float) $order->amount, 2) }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    {{-- Card 4: Tracking Timeline --}}
    <div class="card card-pad" style="grid-column: 1 / -1;">
        <h3 style="margin-top:0; margin-bottom:16px; border-bottom:1px solid var(--color-border); padding-bottom:8px; display:flex; align-items:center; justify-content:space-between;">
            <div style="display:flex; align-items:center; gap:8px;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                <span>Tracking Timeline</span>
            </div>
            <span style="font-size:0.78rem; font-weight:600; color:var(--color-muted);">
                {{ count($timeline) }} recorded event(s)
            </span>
        </h3>

        @if(count($timeline) > 0)
            <div style="position: relative; padding-left: 32px; display: flex; flex-direction: column; gap: 20px; margin-top: 16px;">
                {{-- Vertical Line --}}
                <div style="position: absolute; left: 7px; top: 8px; bottom: 8px; width: 2px; background: #e2e8f0;"></div>

                @foreach($timeline as $event)
                    @php
                        $eventLabel = $event['label'] ?? $event['action'] ?? 'Tracking Event';
                        $eventLocation = $event['location'] ?? '';
                        $eventDesc = $event['description'] ?? $event['details'] ?? '';
                        $eventDate = $event['date'] ?? null;
                    @endphp
                    <div style="position: relative; display: flex; flex-direction: column; gap: 3px;">
                        {{-- Bullet Dot (Outer circle with inner dot) --}}
                        <div style="position: absolute; left: -32px; top: 2px; width: 16px; height: 16px; border-radius: 50%; background: #f8fafc; border: 2px solid #94a3b8; display: flex; align-items: center; justify-content: center; z-index: 2;">
                            <div style="width: 6px; height: 6px; border-radius: 50%; background: #475569;"></div>
                        </div>

                        {{-- Event Heading --}}
                        <strong style="font-size: 0.95rem; font-weight: 700; color: var(--color-text, #1e293b); line-height: 1.3;">
                            {{ $eventLabel }}
                        </strong>

                        {{-- Location --}}
                        @if(!empty($eventLocation))
                            <div style="font-size: 0.85rem; color: #475569; line-height: 1.45;">
                                Location: {{ $eventLocation }}
                            </div>
                        @endif

                        {{-- Note --}}
                        @if(!empty($eventDesc))
                            <div style="font-size: 0.85rem; color: #475569; line-height: 1.45; word-break: break-word;">
                                Note: {{ $eventDesc }}
                            </div>
                        @endif

                        {{-- Time --}}
                        @if($eventDate)
                            @php
                                $carbonDate = $eventDate instanceof \Carbon\Carbon ? $eventDate : \Carbon\Carbon::parse($eventDate);
                            @endphp
                            <div style="font-size: 0.82rem; color: #64748b; line-height: 1.45;">
                                Time: {{ $carbonDate->format('d M Y | h:i:s A') }}
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @else
            <div class="empty">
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

        const deadKg = wt >= 50 ? (wt / 1000) : wt;
        const volKg = (l > 0 && w > 0 && h > 0) ? ((l * w * h) / 5000) : 0;

        document.getElementById('show-modal-mb-calc-dead').textContent = (deadKg > 0 ? deadKg.toFixed(2).replace(/\.?0+$/, '') + 'kg' : '0kg');
        document.getElementById('show-modal-mb-calc-vol').textContent = (volKg > 0 ? volKg.toFixed(2).replace(/\.?0+$/, '') + 'kg' : '0kg');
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

        const errBox = document.getElementById('show-modal-mb-error');
        errBox.style.display = 'none';
        errBox.textContent = '';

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

    document.addEventListener('DOMContentLoaded', function() {
        const modal = document.getElementById('show-manual-booking-modal');
        if (modal) {
            modal.addEventListener('click', function(e) {
                if (e.target === modal) {
                    closeShowManualBookingModal();
                }
            });
        }
    });
</script>
<style>
    @keyframes spin {
        to { transform: rotate(360deg); }
    }
</style>
@endpush
