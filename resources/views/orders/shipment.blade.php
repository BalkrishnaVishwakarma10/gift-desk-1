@extends('layouts.app')

@php
    $from = request()->query('from');
    $previousUrl = null;
    $backLabel = 'Back ✕';

    if ($from === 'show') {
        $previousUrl = route('orders.show', $order);
        $backLabel = 'Back to Order ✕';
    } elseif ($from === 'dashboard') {
        $previousUrl = route('dashboard');
        $backLabel = 'Back to Dashboard ✕';
    } elseif ($from === 'orders') {
        $previousUrl = session('orders_last_url') ?: route('orders.index');
        $backLabel = 'Back to Orders ✕';
    } else {
        $referer = request()->headers->get('referer');
        if ($referer && $referer !== url()->current()) {
            $previousUrl = $referer;
            if (str_contains($referer, '/dashboard')) {
                $backLabel = 'Back to Dashboard ✕';
            } elseif (str_contains($referer, '/orders/' . $order->id)) {
                $backLabel = 'Back to Order ✕';
            } elseif (str_contains($referer, '/orders')) {
                $backLabel = 'Back to Orders ✕';
            }
        } else {
            $previousUrl = url()->previous();
            if (!$previousUrl || $previousUrl === url()->current()) {
                $previousUrl = route('orders.index');
            }
        }
    }
@endphp

@section('page_title')
    Create Shipment
@endsection
@section('page_subtitle')
    #{{ $order->order_number }}
@endsection

@section('page_actions')
    <a href="{{ $previousUrl }}" onclick="if(window.history.length > 1) { event.preventDefault(); window.history.back(); }" class="btn" style="background:none; border:none; cursor:pointer; padding:6px 12px; font-size:0.88rem; font-weight:600; color:var(--color-muted); border-radius:6px; transition:background 120ms; text-decoration:none; display:inline-flex; align-items:center; gap:6px;" onmouseover="this.style.background='var(--color-surface-alt)'" onmouseout="this.style.background='none'">
        {{ $backLabel }}
    </a>
@endsection

@section('content')
<div style="max-width: 900px; margin: 0 auto; display: flex; flex-direction: column; gap: 24px; padding-bottom: 40px;">

    {{-- Order Summary Info Card --}}
    <div id="cs-order-info" style="background:var(--color-surface-alt); border:1px solid var(--color-border); border-radius:10px; padding:16px 20px; display:flex; flex-wrap:wrap; justify-content:space-between; align-items:flex-start; gap:12px;">
        <div>
            <div id="cs-customer-name" style="font-weight:700; font-size:1rem; color:var(--color-text);">
                {{ $order->customer_name ?: '—' }}
            </div>
            <div id="cs-address" class="muted" style="font-size:0.82rem; margin-top:4px; line-height:1.55;">
                @if($order->extracted_city || $order->city)
                    {{ $order->extracted_city ?: $order->city }}{{ ($order->extracted_pincode || $order->pincode) ? ' — ' . ($order->extracted_pincode ?: $order->pincode) : '' }}
                @endif
                @if($order->address_line1)
                    <br>{{ $order->address_line1 }}
                    @if($order->address_line2)
                        <br>{{ $order->address_line2 }}
                    @endif
                    @if($order->landmark)
                        <br><span style="font-size:0.78rem; color:var(--color-brand);"><strong>Landmark:</strong> {{ $order->landmark }}</span>
                    @endif
                @elseif($order->shipping_address)
                    <br>{{ $order->shipping_address }}
                @endif
            </div>
        </div>
        <div style="text-align:right;">
            <div class="muted" style="font-size:0.75rem; text-transform:uppercase; letter-spacing:.05em; font-weight:600;">Order Value</div>
            <div id="cs-order-value" style="font-size:1.15rem; font-weight:700; color:var(--color-brand); font-family:'IBM Plex Mono',monospace; margin-top:2px;">
                ₹{{ number_format($calculatedAmount, 2) }}
            </div>
            <div id="cs-box-pack-size-pill" style="margin-top:6px; display:inline-block; font-size:0.75rem; padding:3px 10px; border-radius:12px; background:var(--color-brand-soft); color:var(--color-brand); font-weight:600;">
                📦 Box Pack Size: {{ $packSize }} {{ $packSize === 1 ? 'unit' : 'units' }}
            </div>
        </div>
    </div>

    {{-- Section 1: Select Items (Plants) to Ship --}}
    <div id="cs-section-items" class="card card-pad" style="border:1px solid var(--color-border); border-radius:10px; padding:20px;">
        <div style="display:flex; align-items:center; justify-content:space-between; gap:10px; margin-bottom:14px; flex-wrap:wrap;">
            <div style="display:flex; align-items:center; gap:10px;">
                <div style="width:26px; height:26px; border-radius:50%; background:var(--color-brand); color:#fff; display:flex; align-items:center; justify-content:center; font-size:0.78rem; font-weight:700; flex-shrink:0;">1</div>
                <div style="font-weight:700; font-size:0.98rem; color:var(--color-text);">Select Items (Plants) to Ship</div>
            </div>
            <div class="muted" style="font-size:0.80rem;">
                Plant quantities are based on box pack size. Check/uncheck or edit quantities as needed.
            </div>
        </div>

        <div style="border:1px solid var(--color-border); border-radius:8px; overflow:hidden;">
            <table style="width:100%; border-collapse:collapse; font-size:0.84rem;">
                <thead>
                    <tr style="background:var(--color-surface-alt);">
                        <th style="padding:8px 10px; text-align:center; font-size:0.75rem; color:var(--color-muted); text-transform:uppercase; letter-spacing:.03em; width:38px;">
                            <input type="checkbox" id="cs-select-all" checked title="Select / Deselect All Plants"
                                style="width:15px; height:15px; cursor:pointer; accent-color:var(--color-brand);"
                                onchange="csToggleSelectAll(this.checked)">
                        </th>
                        <th style="padding:8px 10px; text-align:left; font-size:0.75rem; color:var(--color-muted); text-transform:uppercase; letter-spacing:.03em;">PLANT / PRODUCT</th>
                        <th style="padding:8px 10px; text-align:left; font-size:0.75rem; color:var(--color-muted); text-transform:uppercase; letter-spacing:.03em; width:160px; min-width:150px; white-space:nowrap;">SKU</th>
                        <th style="padding:8px 10px; text-align:right; font-size:0.75rem; color:var(--color-muted); text-transform:uppercase; letter-spacing:.03em; width:90px; white-space:nowrap;">PACK QTY</th>
                        <th style="padding:8px 10px; text-align:right; font-size:0.75rem; color:var(--color-muted); text-transform:uppercase; letter-spacing:.03em; width:90px; white-space:nowrap;">SHIP QTY</th>
                    </tr>
                </thead>
                <tbody id="cs-items-tbody">
                    @forelse($items as $item)
                        @php
                            $itemId = $item['id'] ?? $loop->iteration;
                            $itemQty = (int) ($item['quantity'] ?? 1);
                            $maxQty = (int) ($item['max_qty'] ?? $itemQty);
                            $unitPrice = (float) ($item['unit_price'] ?? 0);
                        @endphp
                        <tr id="cs-item-row-{{ $itemId }}" style="border-top:1px solid var(--color-border); transition:background 0.15s ease, opacity 0.15s ease;">
                            <td style="padding:8px 10px; text-align:center; vertical-align:middle;">
                                <input type="checkbox" checked data-item-id="{{ $itemId }}" id="cs-cb-{{ $itemId }}" class="cs-item-cb"
                                    style="width:15px; height:15px; cursor:pointer; accent-color:var(--color-brand);"
                                    onchange="csItemToggle('{{ $itemId }}', this.checked)">
                            </td>
                            <td style="padding:8px 10px; font-weight:600; vertical-align:middle; font-size:0.86rem;">
                                <div style="display:flex; align-items:center; gap:6px;">
                                    <span style="font-size:0.95rem; line-height:1;">🌿</span>
                                    <span style="color:var(--color-text);">{{ $item['product_name'] ?? 'Plant Item' }}</span>
                                </div>
                            </td>
                            <td style="padding:8px 10px; vertical-align:middle; white-space:nowrap;">
                                <span style="display:inline-block; white-space:nowrap; background:var(--color-surface-alt); border:1px solid var(--color-border); padding:3px 7px; border-radius:4px; font-family:'IBM Plex Mono',monospace; font-size:0.76rem; font-weight:600; color:var(--color-text); letter-spacing:0.02em;">
                                    {{ $item['sku'] ?: '—' }}
                                </span>
                            </td>
                            <td id="cs-pack-qty-{{ $itemId }}" style="padding:8px 10px; text-align:right; font-weight:700; font-family:'IBM Plex Mono',monospace; font-size:0.86rem; color:var(--color-muted); vertical-align:middle; white-space:nowrap;">
                                {{ $itemQty }}
                            </td>
                            <td style="padding:8px 10px; text-align:right; vertical-align:middle; white-space:nowrap;">
                                <input type="number" value="{{ $itemQty }}" min="1"
                                    id="cs-ship-qty-{{ $itemId }}" data-item-id="{{ $itemId }}"
                                    oninput="csQtyChange('{{ $itemId }}', this.value)"
                                    style="width:70px; height:28px; padding:3px 8px; border-radius:4px; border:1px solid var(--color-border); text-align:right; font-size:0.86rem; font-weight:700; font-family:'IBM Plex Mono',monospace; background:var(--color-surface); color:var(--color-text); box-sizing:border-box;">
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="padding:20px; text-align:center; color:var(--color-muted);">No plant items available for this order.</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr style="border-top:1px solid var(--color-border); background:var(--color-surface-alt);">
                        <td colspan="4" style="padding:10px; font-weight:600;">
                            <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                                <span>Total Ship Quantity</span>
                                <span id="cs-selected-count-badge" class="badge badge-success" style="font-size:0.74rem; padding:2px 6px; border-radius:4px; background:#dcfce7; color:#16a34a; font-weight:600;">
                                    {{ count($items) }} {{ count($items) === 1 ? 'plant' : 'plants' }} selected
                                </span>
                                <span id="cs-box-size-info" class="muted" style="font-size:0.76rem;">(Pack Size: {{ $packSize }})</span>
                            </div>
                        </td>
                        <td style="padding:10px; text-align:right; font-weight:700; font-family:'IBM Plex Mono',monospace; font-size:0.95rem; color:var(--color-brand);" id="cs-total-ship-qty">
                            {{ array_sum(array_column($items, 'quantity')) ?: $packSize }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    {{-- Section 2: Package Details --}}
    <div id="cs-section-package" class="card card-pad" style="border:1px solid var(--color-border); border-radius:10px; padding:20px;">
        <div style="display:flex; align-items:center; gap:10px; margin-bottom:16px;">
            <div style="width:26px; height:26px; border-radius:50%; background:var(--color-brand); color:#fff; display:flex; align-items:center; justify-content:center; font-size:0.78rem; font-weight:700; flex-shrink:0;">2</div>
            <div style="font-weight:700; font-size:0.98rem; color:var(--color-text);">Package Details</div>
        </div>

        <div style="margin-bottom:16px;">
            <label style="display:block; font-size:0.84rem; font-weight:600; color:var(--color-muted); margin-bottom:6px;">Warehouse / Pickup Location</label>
            <select id="cs-warehouse" style="width:100%; padding:10px 12px; border-radius:8px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text); font-size:0.90rem;">
                <option value="">Select warehouse...</option>
                @if(isset($warehouses) && count($warehouses) > 0)
                    @php
                        $defaultWh = $warehouses->firstWhere('is_default', true);
                        $defaultWhId = $defaultWh ? $defaultWh->warehouse_id : (auth()->user()->warehouse ?? '');
                    @endphp
                    @foreach($warehouses as $wh)
                        <option value="{{ $wh->warehouse_id }}" data-pincode="{{ $wh->pin_code }}" {{ $defaultWhId === $wh->warehouse_id ? 'selected' : '' }}>
                            {{ $wh->address_title }} — {{ $wh->address_line_one }} ({{ $wh->pin_code }}) [{{ $wh->warehouse_id }}]
                        </option>
                    @endforeach
                @endif
            </select>
        </div>

        <div style="display:grid; grid-template-columns:repeat(4, 1fr); gap:14px;">
            <div>
                <label style="display:block; font-size:0.82rem; font-weight:600; color:var(--color-muted); margin-bottom:6px;">
                    Weight (grams) <span style="color:var(--color-danger);">*</span>
                </label>
                <input type="number" id="cs-weight" min="1" step="1" placeholder="500"
                    value="{{ old('weight', floatval($order->weight) > 0 ? floatval($order->weight) : 500) }}"
                    oninput="updateWeightInfo()"
                    style="width:100%; padding:10px 12px; border-radius:8px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text); font-size:0.90rem; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-size:0.82rem; font-weight:600; color:var(--color-muted); margin-bottom:6px;">
                    Length (cm) <span style="color:var(--color-danger);">*</span>
                </label>
                <input type="number" id="cs-length" min="1" step="0.1" placeholder="10"
                    value="{{ old('length', floatval($order->length) > 0 ? floatval($order->length) : 10) }}"
                    oninput="updateWeightInfo()"
                    style="width:100%; padding:10px 12px; border-radius:8px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text); font-size:0.90rem; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-size:0.82rem; font-weight:600; color:var(--color-muted); margin-bottom:6px;">
                    Breadth (cm) <span style="color:var(--color-danger);">*</span>
                </label>
                <input type="number" id="cs-width" min="1" step="0.1" placeholder="10"
                    value="{{ old('width', floatval($order->width) > 0 ? floatval($order->width) : 10) }}"
                    oninput="updateWeightInfo()"
                    style="width:100%; padding:10px 12px; border-radius:8px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text); font-size:0.90rem; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-size:0.82rem; font-weight:600; color:var(--color-muted); margin-bottom:6px;">
                    Height (cm) <span style="color:var(--color-danger);">*</span>
                </label>
                <input type="number" id="cs-height" min="1" step="0.1" placeholder="10"
                    value="{{ old('height', floatval($order->height) > 0 ? floatval($order->height) : 10) }}"
                    oninput="updateWeightInfo()"
                    style="width:100%; padding:10px 12px; border-radius:8px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text); font-size:0.90rem; box-sizing:border-box;">
            </div>
        </div>
        <div id="cs-weight-info" style="margin-top:10px; font-size:0.82rem; color:var(--color-muted);"></div>
    </div>

    {{-- Section 3: Rate Comparison --}}
    <div id="cs-section-rates" class="card card-pad" style="border:1px solid var(--color-border); border-radius:10px; padding:20px;">
        <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:16px; flex-wrap:wrap; gap:10px;">
            <div style="display:flex; align-items:center; gap:10px;">
                <div style="width:26px; height:26px; border-radius:50%; background:var(--color-brand); color:#fff; display:flex; align-items:center; justify-content:center; font-size:0.78rem; font-weight:700; flex-shrink:0;">3</div>
                <div style="font-weight:700; font-size:0.98rem; color:var(--color-text);">Rate Comparison</div>
            </div>
            <button type="button" id="cs-check-rates-btn" onclick="checkRates()" style="background:var(--color-brand); color:#fff; border:none; padding:8px 18px; border-radius:8px; font-size:0.86rem; font-weight:600; cursor:pointer; display:flex; align-items:center; gap:7px; transition:opacity 150ms;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/></svg>
                Check Rates
            </button>
        </div>
        <div id="cs-rates-list" style="display:flex; flex-direction:column; gap:10px;">
            <div id="cs-rates-placeholder" style="text-align:center; padding:32px; border:1px dashed var(--color-border); border-radius:10px; color:var(--color-muted); font-size:0.88rem;">
                Fill in package details above then click <strong>Check Rates</strong>
            </div>
        </div>
    </div>

    {{-- Action Footer --}}
    <div style="display:flex; align-items:center; justify-content:space-between; padding:16px 20px; border:1px solid var(--color-border); border-radius:10px; background:var(--color-surface); flex-wrap:wrap; gap:12px;">
        <div id="cs-footer-info" class="muted" style="font-size:0.84rem; font-weight:500;"></div>
        <div style="display:flex; gap:12px; align-items:center; margin-left:auto;">
            <a href="{{ $previousUrl }}" onclick="if(window.history.length > 1) { event.preventDefault(); window.history.back(); }" class="btn" style="text-decoration:none; padding:9px 18px; font-size:0.88rem; font-weight:600; border-radius:8px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text);">
                Cancel
            </a>
            <button type="button" id="cs-submit-btn" onclick="submitCreateShipment()" class="btn btn-primary" disabled style="opacity:0.5; cursor:not-allowed; padding:9px 20px; font-size:0.88rem; font-weight:600; border-radius:8px; display:inline-flex; align-items:center; gap:8px;">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                Create Shipment
            </button>
        </div>
    </div>

</div>

{{-- Single Shipment Success Details Modal --}}
<div id="shipment-success-modal" style="
    display: none; position: fixed; inset: 0;
    background: rgba(16, 24, 38, 0.65); backdrop-filter: blur(6px);
    z-index: 9999; align-items: center; justify-content: center;
    padding: 16px;
">
    <div style="
        background: var(--color-surface);
        border: 1px solid var(--color-border);
        border-radius: 16px;
        box-shadow: 0 24px 60px rgba(0,0,0,0.25);
        width: 100%; max-width: 540px;
        overflow: hidden;
        animation: cs-pop-in 0.25s cubic-bezier(0.34, 1.56, 0.64, 1);
    ">
        {{-- Success Banner --}}
        <div style="background: linear-gradient(135deg, #15803d, #166534); padding: 22px 24px 18px; color: #fff; text-align: center; position: relative;">
            <div style="width: 52px; height: 52px; border-radius: 50%; background: rgba(255,255,255,0.2); display: flex; align-items: center; justify-content: center; margin: 0 auto 10px; box-shadow: 0 4px 12px rgba(0,0,0,0.15);">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="20 6 9 17 4 12"/>
                </svg>
            </div>
            <div style="font-size: 1.15rem; font-weight: 700; letter-spacing: -0.01em;">Shipment Created Successfully!</div>
            <div style="font-size: 0.82rem; opacity: 0.9; margin-top: 3px;">AWB tracking number has been generated & booked.</div>
        </div>

        {{-- Details Body --}}
        <div style="padding: 20px 24px; display: flex; flex-direction: column; gap: 14px;">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; background: var(--color-surface-alt); padding: 14px 16px; border-radius: 10px; border: 1px solid var(--color-border);">
                <div>
                    <span class="muted" style="display:block; font-size:0.72rem; text-transform:uppercase; letter-spacing:.04em; font-weight:600;">Order</span>
                    <strong id="success-order-number" style="font-family:'IBM Plex Mono',monospace; font-size:0.95rem; color:var(--color-text);">#{{ $order->order_number }}</strong>
                </div>
                <div>
                    <span class="muted" style="display:block; font-size:0.72rem; text-transform:uppercase; letter-spacing:.04em; font-weight:600;">Courier</span>
                    <strong id="success-courier-name" style="font-size:0.95rem; color:var(--color-brand);">—</strong>
                </div>
                <div style="grid-column: span 2; border-top: 1px dashed var(--color-border); padding-top: 10px;">
                    <span class="muted" style="display:block; font-size:0.72rem; text-transform:uppercase; letter-spacing:.04em; font-weight:600;">AWB / Tracking Number</span>
                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-top: 3px;">
                        <span id="success-awb-number" style="font-family:'IBM Plex Mono',monospace; font-size:1.1rem; font-weight:700; color:var(--color-brand); letter-spacing:0.04em;">—</span>
                        <a id="success-track-btn" href="#" target="_blank" class="btn btn-sm" style="font-size:0.75rem; padding:3px 10px; border-radius:6px; display:none; align-items:center; gap:4px; background:var(--color-brand-soft); color:var(--color-brand); border:1px solid var(--color-brand); text-decoration:none;">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                            Track
                        </a>
                    </div>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; font-size: 0.82rem; padding: 0 4px;">
                <div>
                    <span class="muted" style="display:block; font-size:0.72rem;">Customer</span>
                    <span id="success-customer-name" style="font-weight:600;">—</span>
                    <div id="success-customer-phone" class="muted" style="font-size:0.75rem;"></div>
                </div>
                <div>
                    <span class="muted" style="display:block; font-size:0.72rem;">Destination</span>
                    <span id="success-address" style="font-weight:600; line-height:1.35; display:block;">—</span>
                </div>
                <div>
                    <span class="muted" style="display:block; font-size:0.72rem;">Weight</span>
                    <span id="success-weight" style="font-weight:600; font-family:'IBM Plex Mono',monospace;">—</span>
                </div>
                <div>
                    <span class="muted" style="display:block; font-size:0.72rem;">Dimensions (L×W×H)</span>
                    <span id="success-dimensions" style="font-weight:600; font-family:'IBM Plex Mono',monospace;">—</span>
                </div>
                <div>
                    <span class="muted" style="display:block; font-size:0.72rem;">Shipping Cost</span>
                    <span id="success-rate" style="font-weight:700; color:var(--color-brand); font-family:'IBM Plex Mono',monospace;">—</span>
                </div>
            </div>

            {{-- Extra API Details Container --}}
            <div id="success-extra-details-container" style="display: none; background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 8px; padding: 10px 14px; font-size: 0.78rem; color: #475569;">
                <div style="font-weight: 600; color: #0f172a; margin-bottom: 4px; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.04em;">Shipment Meta</div>
                <div id="success-extra-details" style="line-height: 1.5;"></div>
            </div>
        </div>

        {{-- Footer Actions --}}
        <div style="padding: 14px 24px 18px; border-top: 1px solid var(--color-border); display: flex; align-items: center; justify-content: flex-end; gap: 10px; background: var(--color-surface);">
            <button type="button" id="success-download-btn" class="btn" style="display: inline-flex; align-items: center; gap: 6px; font-size: 0.84rem; padding: 8px 16px;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                Download Label
            </button>
            <button type="button" id="success-close-btn" class="btn" style="font-size: 0.84rem; padding: 8px 16px; border: 1px solid var(--color-border); background: var(--color-surface-alt);">
                Close
            </button>
            <a href="{{ route('orders.show', $order) }}" class="btn btn-primary" style="font-size: 0.84rem; padding: 8px 20px; text-decoration: none;">
                View Order Details
            </a>
        </div>
    </div>
</div>

<style>
    @keyframes cs-spin {
        from { transform: rotate(0deg); }
        to   { transform: rotate(360deg); }
    }
    @keyframes cs-pop-in {
        from { transform: scale(0.92); opacity: 0; }
        to   { transform: scale(1); opacity: 1; }
    }
    .cs-courier-row {
        display: flex; align-items: center; gap: 14px;
        padding: 14px 16px; border: 1px solid var(--color-border);
        border-radius: 10px; cursor: pointer;
        transition: border-color 140ms, background 140ms;
        background: var(--color-surface);
    }
    .cs-courier-row:hover { background: var(--color-surface-alt); }
    .cs-courier-row.selected {
        border-color: var(--color-brand);
        background: var(--color-brand-soft);
    }
    .cs-courier-row.unavailable {
        opacity: 0.6; cursor: default;
        background: var(--color-surface-alt);
    }
    .cs-badge-serviceable {
        display: inline-flex; align-items: center; gap: 4px;
        padding: 2px 8px; border-radius: 999px; font-size: 0.72rem; font-weight: 700;
        background: #dcfce7; color: #16a34a;
    }
    .cs-badge-unavailable {
        display: inline-flex; align-items: center; gap: 4px;
        padding: 2px 8px; border-radius: 999px; font-size: 0.72rem; font-weight: 700;
        background: var(--color-danger-soft, #fee2e2); color: var(--color-danger, #dc2626);
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const orderId = {{ $order->id }};
    const orderNumber = "{{ $order->order_number }}";
    const initialPincode = "{{ $pincode }}";
    const packSize = {{ $packSize }};
    const defaultUnitPrice = {{ (float) ($order->project?->amount ?? 0) }};

    let csSelectedCourier = null;
    let csItemSelections = {};

    const CSRF = () => document.querySelector('meta[name="csrf-token"]').content;

    // DOM Elements
    const submitBtn = document.getElementById('cs-submit-btn');
    const footerInfo = document.getElementById('cs-footer-info');
    const ratesList = document.getElementById('cs-rates-list');

    // Initialize item selections from PHP data
    @foreach($items as $item)
        @php
            $itemId = $item['id'] ?? $loop->iteration;
            $itemQty = (int) ($item['quantity'] ?? 1);
            $maxQty = (int) ($item['max_qty'] ?? $itemQty);
            $unitPrice = (float) ($item['unit_price'] ?? 0);
            $lineTotal = (float) ($item['line_total'] ?? ($itemQty * $unitPrice));
        @endphp
        csItemSelections['{{ $itemId }}'] = {
            id: '{{ $itemId }}',
            product_name: "{{ addslashes($item['product_name'] ?? 'Plant Item') }}",
            sku: "{{ addslashes($item['sku'] ?? '') }}",
            quantity: {{ $itemQty }},
            max_qty: {{ $maxQty }},
            unit_price: {{ $unitPrice }},
            line_total: {{ $lineTotal }},
            selected: true
        };
    @endforeach

    window.csItemToggle = function (itemId, checked) {
        if (!csItemSelections[itemId]) return;
        csItemSelections[itemId].selected = checked;

        const row = document.getElementById('cs-item-row-' + itemId);
        const qtyInput = document.getElementById('cs-ship-qty-' + itemId);
        if (qtyInput) qtyInput.disabled = !checked;
        if (row) {
            row.style.opacity = checked ? '1' : '0.45';
            row.style.background = checked ? '' : 'var(--color-surface-alt)';
        }

        const allCbs = document.querySelectorAll('.cs-item-cb');
        const checkedCbs = document.querySelectorAll('.cs-item-cb:checked');
        const selectAllCb = document.getElementById('cs-select-all');
        if (selectAllCb) {
            selectAllCb.checked = allCbs.length > 0 && allCbs.length === checkedCbs.length;
            selectAllCb.indeterminate = checkedCbs.length > 0 && checkedCbs.length < allCbs.length;
        }

        updateDeclaredValue();
    };

    window.csToggleSelectAll = function (checked) {
        Object.keys(csItemSelections).forEach(id => {
            csItemSelections[id].selected = checked;
            const cb = document.getElementById('cs-cb-' + id);
            const qtyInput = document.getElementById('cs-ship-qty-' + id);
            const row = document.getElementById('cs-item-row-' + id);
            if (cb) cb.checked = checked;
            if (qtyInput) qtyInput.disabled = !checked;
            if (row) {
                row.style.opacity = checked ? '1' : '0.45';
                row.style.background = checked ? '' : 'var(--color-surface-alt)';
            }
        });
        updateDeclaredValue();
    };

    window.csQtyChange = function (itemId, newQty) {
        if (!csItemSelections[itemId]) return;
        const val = Math.max(1, parseInt(newQty) || 1);
        csItemSelections[itemId].quantity = val;
        const lineTotal = val * csItemSelections[itemId].unit_price;
        csItemSelections[itemId].line_total = lineTotal;
        updateDeclaredValue();
    };

    function updateDeclaredValue() {
        let totalVal = 0;
        let totalQty = 0;
        let selectedCount = 0;

        Object.values(csItemSelections).forEach(item => {
            const itemPackQtyEl = document.getElementById('cs-pack-qty-' + item.id);
            if (item.selected) {
                selectedCount++;
                totalQty += item.quantity;
                totalVal += item.quantity * item.unit_price;
                if (itemPackQtyEl) itemPackQtyEl.textContent = item.quantity;
            } else {
                if (itemPackQtyEl) itemPackQtyEl.textContent = '0';
            }
        });

        const badge = document.getElementById('cs-selected-count-badge');
        if (badge) {
            badge.textContent = `${selectedCount} ${selectedCount === 1 ? 'plant' : 'plants'} selected`;
            badge.className = selectedCount > 0 ? 'badge badge-success' : 'badge badge-danger';
            badge.style.background = selectedCount > 0 ? '#dcfce7' : '#fee2e2';
            badge.style.color = selectedCount > 0 ? '#16a34a' : '#dc2626';
        }

        const qtyEl = document.getElementById('cs-total-ship-qty');
        if (qtyEl) qtyEl.textContent = totalQty;

        const packPill = document.getElementById('cs-box-pack-size-pill');
        if (packPill) {
            packPill.textContent = `📦 Box Pack Size: ${totalQty} ${totalQty === 1 ? 'unit' : 'units'}`;
        }

        const boxSizeInfo = document.getElementById('cs-box-size-info');
        if (boxSizeInfo) {
            boxSizeInfo.textContent = `(Pack Size: ${totalQty})`;
        }

        const orderValEl = document.getElementById('cs-order-value');
        if (orderValEl) {
            orderValEl.textContent = '₹' + totalVal.toFixed(2);
        }
    }

    window.updateWeightInfo = function () {
        const w = parseFloat(document.getElementById('cs-weight').value) || 0;
        const l = parseFloat(document.getElementById('cs-length').value) || 0;
        const b = parseFloat(document.getElementById('cs-width').value)  || 0;
        const h = parseFloat(document.getElementById('cs-height').value) || 0;
        const infoEl = document.getElementById('cs-weight-info');
        if (!infoEl) return;

        if (w > 0 && l > 0 && b > 0 && h > 0) {
            const deadKg = w / 1000;
            const blueDartVolKg = (l * b * h * 7) / 27000;
            const blueDartChargeKg = Math.max(deadKg, blueDartVolKg);
            const otherVolKg = (l * b * h) / 5000;
            const otherChargeKg = Math.max(deadKg, otherVolKg);

            infoEl.innerHTML = `
                <div style="display:flex; flex-wrap:wrap; gap:8px 18px; align-items:center; background:var(--color-surface-alt, rgba(0,0,0,0.02)); border:1px solid var(--color-border); border-radius:8px; padding:8px 12px;">
                    <div><strong style="color:var(--color-text);">Blue Dart:</strong> Volumetric <span style="font-family:'IBM Plex Mono',monospace; font-weight:600; color:var(--color-text);">${blueDartVolKg.toFixed(3)} kg</span> · Chargeable <span style="font-family:'IBM Plex Mono',monospace; font-weight:700; color:var(--color-brand);">${blueDartChargeKg.toFixed(3)} kg</span></div>
                    <div><strong style="color:var(--color-text);">Other Couriers:</strong> Volumetric <span style="font-family:'IBM Plex Mono',monospace; font-weight:600; color:var(--color-text);">${otherVolKg.toFixed(3)} kg</span> · Chargeable <span style="font-family:'IBM Plex Mono',monospace; font-weight:700; color:var(--color-brand);">${otherChargeKg.toFixed(3)} kg</span></div>
                </div>
            `;
        } else {
            infoEl.innerHTML = '';
        }
    };

    updateWeightInfo();

    window.checkRates = function () {
        const warehouse = document.getElementById('cs-warehouse');
        const weight = document.getElementById('cs-weight').value;
        const length = document.getElementById('cs-length').value;
        const width = document.getElementById('cs-width').value;
        const height = document.getElementById('cs-height').value;
        const pincode = initialPincode;

        if (!warehouse.value) {
            if (window.customConfirm) {
                window.customConfirm({
                    title: 'Warehouse Required',
                    message: 'Please select a warehouse / pickup location.',
                    confirmText: 'OK',
                    alertOnly: true
                });
            } else {
                alert('Please select a warehouse / pickup location.');
            }
            return;
        }

        if (!weight || !length || !width || !height) {
            if (window.customConfirm) {
                window.customConfirm({
                    title: 'Invalid Dimensions',
                    message: 'Please fill in all weight and dimension fields before checking rates.',
                    confirmText: 'OK',
                    alertOnly: true
                });
            } else {
                alert('Please fill in all weight and dimension fields before checking rates.');
            }
            return;
        }

        if (!pincode || !/^\d{6}$/.test(pincode)) {
            if (window.customConfirm) {
                window.customConfirm({
                    title: 'Invalid Delivery Address',
                    message: 'Delivery pincode is missing or invalid (' + (pincode || 'blank') + '). Please verify the order address.',
                    confirmText: 'OK',
                    alertOnly: true
                });
            } else {
                alert('Delivery pincode is missing or invalid.');
            }
            return;
        }

        const btn = document.getElementById('cs-check-rates-btn');
        btn.disabled = true;
        btn.innerHTML = `<svg width="14" height="14" viewBox="0 0 24 24" style="animation:cs-spin 0.7s linear infinite; flex-shrink:0;"><circle cx="12" cy="12" r="10" stroke="rgba(255,255,255,.4)" stroke-width="3" fill="none"/><path d="M22 12a10 10 0 0 0-10-10" stroke="#fff" stroke-width="3" fill="none"/></svg> Checking...`;

        ratesList.innerHTML = `<div style="text-align:center; padding:24px; color:var(--color-muted); font-size:0.86rem;">Checking serviceability and rates...</div>`;
        csSelectedCourier = null;
        submitBtn.disabled = true;
        submitBtn.style.opacity = '0.5';
        submitBtn.style.cursor = 'not-allowed';

        fetch('/api/shipments/check-rates-sample', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF() },
            body: JSON.stringify({ pincode, weight, length, width, height, warehouse: warehouse.value })
        })
        .then(r => r.json())
        .then(data => {
            btn.disabled = false;
            btn.innerHTML = `<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/></svg> Check Rates`;
            renderRates(data.couriers || []);
        })
        .catch(err => {
            btn.disabled = false;
            btn.innerHTML = `Check Rates`;
            ratesList.innerHTML = `<div style="text-align:center; padding:24px; color:var(--color-danger); font-size:0.86rem;">Failed to fetch rates. Please try again.</div>`;
            console.error(err);
        });
    };

    function renderRates(couriers) {
        ratesList.innerHTML = '';
        if (couriers.length === 0) {
            ratesList.innerHTML = `<div style="text-align:center; padding:24px; color:var(--color-muted); font-size:0.86rem;">No couriers available for this destination pincode.</div>`;
            return;
        }

        couriers.forEach((c, idx) => {
            const row = document.createElement('div');
            row.className = 'cs-courier-row' + (c.serviceable ? '' : ' unavailable');
            row.id = `cs-courier-row-${idx}`;
            row.innerHTML = `
                <div style="flex-shrink:0;">
                    ${c.serviceable
                        ? `<input type="radio" name="cs_courier" value="${idx}" style="width:16px; height:16px; cursor:pointer; accent-color:var(--color-brand);" onchange="csSelectCourier(${idx})">`
                        : `<input type="radio" name="cs_courier" disabled style="width:16px; height:16px; opacity:0.4;">`
                    }
                </div>
                <div style="flex:1;">
                    <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                        <span style="font-weight:700; font-size:0.9rem;">${c.courier}</span>
                        <span class="${c.serviceable ? 'cs-badge-serviceable' : 'cs-badge-unavailable'}">
                            ${c.serviceable ? '● Serviceable' : '● Unavailable'}
                        </span>
                    </div>
                    <div style="font-size:0.8rem; color:var(--color-muted); margin-top:3px;">${c.service || ''}${c.eta ? ' | ' + c.eta : ''}${c.note ? ' — ' + c.note : ''}</div>
                </div>
                <div style="text-align:right; flex-shrink:0;">
                    ${c.serviceable
                        ? `<div style="font-weight:700; font-size:0.95rem; font-family:'IBM Plex Mono',monospace;">₹${parseFloat(c.rate).toFixed(2)}</div>
                           <div style="font-size:0.75rem; color:var(--color-muted);">Shipping cost</div>`
                        : `<div style="font-size:0.86rem; color:var(--color-muted);">Unavailable</div>`
                    }
                </div>
            `;
            if (c.serviceable) {
                row.dataset.courierData = JSON.stringify(c);
                row.addEventListener('click', function () { csSelectCourier(idx); });
            }
            ratesList.appendChild(row);
        });
    }

    window.csSelectCourier = function (idx) {
        document.querySelectorAll('.cs-courier-row').forEach(r => r.classList.remove('selected'));
        document.querySelectorAll('input[name="cs_courier"]').forEach(r => r.checked = false);

        const row = document.getElementById(`cs-courier-row-${idx}`);
        if (!row || row.classList.contains('unavailable')) return;
        row.classList.add('selected');
        const radio = row.querySelector('input[type="radio"]');
        if (radio) radio.checked = true;

        try {
            csSelectedCourier = JSON.parse(row.dataset.courierData);
        } catch(e) { return; }

        submitBtn.disabled = false;
        submitBtn.style.opacity = '1';
        submitBtn.style.cursor = 'pointer';
        footerInfo.textContent = `Selected: ${csSelectedCourier.courier} — ₹${parseFloat(csSelectedCourier.rate).toFixed(2)} | ${csSelectedCourier.eta || ''}`;
    };

    window.submitCreateShipment = function () {
        if (!csSelectedCourier || !orderId) return;

        const selectedItemsPayload = Object.values(csItemSelections)
            .filter(i => i.selected)
            .map(i => ({
                id: i.id,
                product_name: i.product_name,
                sku: i.sku,
                quantity: i.quantity,
                unit_price: i.unit_price,
                line_total: i.quantity * i.unit_price
            }));

        if (selectedItemsPayload.length === 0) {
            if (window.customConfirm) {
                window.customConfirm({
                    title: 'No Plants Selected',
                    message: 'Please select at least one plant to ship.',
                    confirmText: 'OK',
                    alertOnly: true
                });
            } else {
                alert('Please select at least one plant to ship.');
            }
            return;
        }

        const weight = parseFloat(document.getElementById('cs-weight').value);
        const length = parseFloat(document.getElementById('cs-length').value);
        const width  = parseFloat(document.getElementById('cs-width').value);
        const height = parseFloat(document.getElementById('cs-height').value);

        submitBtn.disabled = true;
        submitBtn.style.opacity = '0.7';
        submitBtn.innerHTML = `<span style="border:2px solid rgba(255,255,255,.4); border-top-color:#fff; border-radius:50%; width:14px; height:14px; animation:cs-spin 0.7s linear infinite; display:inline-block;"></span> Creating...`;

        const selectedCourierName = (csSelectedCourier.partner === 'Shipmozo' && csSelectedCourier.courier === 'Shipmozo' && csSelectedCourier.service)
            ? csSelectedCourier.service
            : csSelectedCourier.courier;

        fetch('/api/shipments/create', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF() },
            body: JSON.stringify({
                order_ids: [orderId],
                courier_selection: selectedCourierName,
                weight_override: weight,
                length: length,
                width: width,
                height: height,
                items: selectedItemsPayload,
            })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success && data.results && data.results.length > 0) {
                const result = data.results[0];
                showSuccessModal(result);
            } else {
                submitBtn.disabled = false;
                submitBtn.style.opacity = '1';
                submitBtn.innerHTML = `<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg> Create Shipment`;

                const msg = data.errors ? Object.values(data.errors).flat().join('\n') : (data.message || 'Failed to create shipment.');
                const isShipmozoPartial = Boolean(data.order_created_on_shipmozo) || msg.toLowerCase().includes('created on shipmozo');
                if (window.customConfirm) {
                    if (isShipmozoPartial) {
                        const shipIdHtml = data.ship_id ? `<div style="margin-top:8px; font-size:0.84rem; color:var(--color-muted);">Shipmozo Order ID: <strong style="font-family:'IBM Plex Mono',monospace; color:var(--color-text);">${data.ship_id}</strong></div>` : '';
                        window.customConfirm({
                            title: 'Not Serviceable — Order Created on Shipmozo',
                            message: `<div style="line-height:1.45;">Selected courier is <strong>not serviceable</strong>, but your <strong>order is created on Shipmozo</strong>.${shipIdHtml}<div style="margin-top:8px; font-size:0.82rem; color:var(--color-muted);">Please select another serviceable courier or assign a courier directly from your Shipmozo panel.</div></div>`,
                            confirmText: 'OK',
                            alertOnly: true,
                            isWarning: true
                        });
                    } else {
                        window.customConfirm({
                            title: 'Creation Failed',
                            message: msg,
                            confirmText: 'OK',
                            alertOnly: true
                        });
                    }
                } else {
                    alert(isShipmozoPartial ? ('Not serviceable, but your order is created on Shipmozo.\n\n' + msg) : ('Creation Failed: ' + msg));
                }
            }
        })
        .catch(err => {
            submitBtn.disabled = false;
            submitBtn.style.opacity = '1';
            submitBtn.innerHTML = `<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg> Create Shipment`;
            console.error(err);
            if (window.customConfirm) {
                window.customConfirm({
                    title: 'Network Error',
                    message: 'A network error occurred while booking shipment.',
                    confirmText: 'OK',
                    alertOnly: true
                });
            } else {
                alert('A network error occurred while booking shipment.');
            }
        });
    };

    function showSuccessModal(result) {
        document.getElementById('success-order-number').textContent = '#' + (result.order_number || orderNumber);
        document.getElementById('success-courier-name').textContent = result.courier_name || '—';
        document.getElementById('success-awb-number').textContent = result.tracking_number || '—';
        document.getElementById('success-customer-name').textContent = result.customer_name || '—';
        document.getElementById('success-customer-phone').textContent = result.customer_phone || '—';
        document.getElementById('success-address').textContent = (result.shipping_address || '') + (result.city ? ', ' + result.city : '') + (result.pincode ? ' - ' + result.pincode : '');
        document.getElementById('success-weight').textContent = result.weight ? (result.weight >= 1000 ? (result.weight / 1000).toFixed(2) + ' kg' : result.weight + ' g') : '—';
        document.getElementById('success-dimensions').textContent = result.dimensions || '—';
        document.getElementById('success-rate').textContent = result.rate ? '₹' + parseFloat(result.rate).toFixed(2) : '—';

        const trackBtn = document.getElementById('success-track-btn');
        if (result.tracking_url) {
            trackBtn.href = result.tracking_url;
            trackBtn.style.display = 'inline-flex';
        } else {
            trackBtn.style.display = 'none';
        }

        const extraContainer = document.getElementById('success-extra-details-container');
        const extraDiv = document.getElementById('success-extra-details');
        if (result.shipment_details && typeof result.shipment_details === 'object') {
            const sd = result.shipment_details;
            let infoHtml = [];
            if (sd.WayBillNo || sd.TrackingNo) infoHtml.push(`<strong>Waybill/AWB:</strong> ${sd.WayBillNo || sd.TrackingNo}`);
            if (sd.ServiceType) infoHtml.push(`<strong>Service:</strong> ${sd.ServiceType}`);
            if (sd.ShippingMode || sd.TravelType) infoHtml.push(`<strong>Mode:</strong> ${sd.ShippingMode || sd.TravelType}`);
            if (sd.DocumentNoRef) infoHtml.push(`<strong>Ref:</strong> ${sd.DocumentNoRef}`);
            if (sd.Piece || sd.TotalPiece) infoHtml.push(`<strong>Pieces:</strong> ${sd.Piece || sd.TotalPiece}`);
            if (sd.ActualWeight) infoHtml.push(`<strong>Actual Wt:</strong> ${sd.ActualWeight} g`);
            if (sd.bookingdate || sd.BookingDate) infoHtml.push(`<strong>Booking Date:</strong> ${sd.bookingdate || sd.BookingDate}`);

            if (infoHtml.length > 0) {
                extraDiv.innerHTML = infoHtml.join(' &bull; ');
                extraContainer.style.display = 'block';
            } else {
                extraContainer.style.display = 'none';
            }
        } else {
            extraContainer.style.display = 'none';
        }

        const downloadBtn = document.getElementById('success-download-btn');
        if (downloadBtn) {
            downloadBtn.onclick = function() {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = "{{ route('orders.label', $order) }}";
                form.target = '_blank';
                const csrfInput = document.createElement('input');
                csrfInput.type = 'hidden';
                csrfInput.name = '_token';
                csrfInput.value = CSRF();
                form.appendChild(csrfInput);
                document.body.appendChild(form);
                form.submit();
                form.remove();
            };
        }

        document.getElementById('success-close-btn').onclick = function() {
            if (window.history.length > 1) {
                window.history.back();
            } else {
                window.location.href = "{{ $previousUrl }}";
            }
        };

        document.getElementById('shipment-success-modal').style.display = 'flex';
    }
});
</script>
@endsection
