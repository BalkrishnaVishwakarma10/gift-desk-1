@extends('layouts.app')

@section('page_title')
    Book Shipment — Order #{{ $order->order_number }}
@endsection
@section('page_subtitle')
    Verify dimensions, check courier serviceability, assign AWB number, and book shipment
@endsection

@section('content')
<div class="page">
    <form method="POST" action="{{ route('orders.shipment.book', $order) }}" id="shipment-form">
        @csrf

        <div style="display: grid; grid-template-columns: 1fr 1.2fr; gap: 24px; align-items: start;">
            
            {{-- Left Column: Order Details & Dimensions --}}
            <div style="display: flex; flex-direction: column; gap: 20px;">
                
                {{-- Order details card --}}
                <div class="card card-pad">
                    <h3 style="margin-top: 0; margin-bottom: 16px; font-weight: 600; font-size: 1.1rem; border-bottom: 1px solid var(--color-border); padding-bottom: 10px; display: flex; align-items: center; gap: 8px;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                        Order Details
                    </h3>
                    
                    <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 14px; font-size: 0.9rem;">
                        <div>
                            <span class="muted" style="display: block; font-size: 0.8rem; margin-bottom: 2px;">Customer Name</span>
                            <strong>{{ $order->customer_name }}</strong>
                        </div>
                        <div>
                            <span class="muted" style="display: block; font-size: 0.8rem; margin-bottom: 2px;">Phone Number</span>
                            <strong>{{ $order->customer_phone ?: '—' }}</strong>
                            @if($order->alternate_phone)
                                <div class="muted" style="font-size: 0.78rem; margin-top: 2px;">Alt: {{ $order->alternate_phone }}</div>
                            @endif
                        </div>
                        <div style="grid-column: span 2;">
                            <span class="muted" style="display: block; font-size: 0.8rem; margin-bottom: 2px;">Shipping Address</span>
                            @if($order->address_line1)
                                <strong style="line-height: 1.4; display:block;">{{ $order->address_line1 }}</strong>
                                @if($order->address_line2)
                                    <div style="line-height: 1.4;">{{ $order->address_line2 }}</div>
                                @endif
                                @if($order->landmark)
                                    <div style="font-size: 0.8rem; color: var(--color-brand); margin-top: 1px;"><strong>Landmark:</strong> {{ $order->landmark }}</div>
                                @endif
                                @if($order->city || $order->pincode)
                                    <div style="font-size: 0.8rem; color: var(--color-muted); margin-top: 1px;">{{ $order->city ? $order->city : '' }}{{ ($order->city && $order->pincode) ? ' - ' : '' }}{{ $order->pincode ? $order->pincode : '' }}</div>
                                @endif
                            @else
                                <strong style="line-height: 1.4;">{{ $order->shipping_address ?: '—' }}</strong>
                            @endif
                        </div>
                        <div>
                            <span class="muted" style="display: block; font-size: 0.8rem; margin-bottom: 2px;">Order Date</span>
                            <strong>{{ optional($order->order_date)->format('d M Y') }}</strong>
                        </div>
                        <div>
                            <span class="muted" style="display: block; font-size: 0.8rem; margin-bottom: 2px;">Total Value</span>
                            <strong style="color: var(--color-brand); font-family: 'IBM Plex Mono', monospace;">₹{{ number_format($order->amount, 2) }}</strong>
                        </div>
                    </div>
                </div>

                {{-- Dimensions card --}}
                <div class="card card-pad">
                    <h3 style="margin-top: 0; margin-bottom: 16px; font-weight: 600; font-size: 1.1rem; border-bottom: 1px solid var(--color-border); padding-bottom: 10px; display: flex; align-items: center; gap: 8px;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/></svg>
                        Package Dimensions & Weight
                    </h3>
                    
                    <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 14px;">
                        <label style="display: flex; flex-direction: column; gap: 4px;">
                            <span class="muted" style="font-size: 0.8rem; font-weight: 500;">Length (cm) <span style="color: var(--color-danger)">*</span></span>
                            <input class="dim-form-input" type="number" step="0.01" name="length" id="field-length" value="{{ old('length', floatval($order->length)) }}" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--color-border); background: var(--color-surface); color: var(--color-text); font-size: 0.9rem;">
                        </label>
                        
                        <label style="display: flex; flex-direction: column; gap: 4px;">
                            <span class="muted" style="font-size: 0.8rem; font-weight: 500;">Width (cm) <span style="color: var(--color-danger)">*</span></span>
                            <input class="dim-form-input" type="number" step="0.01" name="width" id="field-width" value="{{ old('width', floatval($order->width)) }}" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--color-border); background: var(--color-surface); color: var(--color-text); font-size: 0.9rem;">
                        </label>
                        
                        <label style="display: flex; flex-direction: column; gap: 4px;">
                            <span class="muted" style="font-size: 0.8rem; font-weight: 500;">Height (cm) <span style="color: var(--color-danger)">*</span></span>
                            <input class="dim-form-input" type="number" step="0.01" name="height" id="field-height" value="{{ old('height', floatval($order->height)) }}" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--color-border); background: var(--color-surface); color: var(--color-text); font-size: 0.9rem;">
                        </label>
                        
                        <label style="display: flex; flex-direction: column; gap: 4px;">
                            <span class="muted" style="font-size: 0.8rem; font-weight: 500;">Weight (grams) <span style="color: var(--color-danger)">*</span></span>
                            <input class="dim-form-input" type="number" step="1" name="weight" id="field-weight" value="{{ old('weight', floatval($order->weight)) }}" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--color-border); background: var(--color-surface); color: var(--color-text); font-size: 0.9rem;">
                        </label>
                    </div>
                </div>

            </div>

            {{-- Right Column: Serviceability, Couriers, and AWB --}}
            <div style="display: flex; flex-direction: column; gap: 20px;">
                
                {{-- Courier serviceability card --}}
                <div class="card card-pad">
                    <h3 style="margin-top: 0; margin-bottom: 16px; font-weight: 600; font-size: 1.1rem; border-bottom: 1px solid var(--color-border); padding-bottom: 10px; display: flex; align-items: center; gap: 8px;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                        Serviceability & Couriers
                    </h3>

                    <label style="display: flex; flex-direction: column; gap: 4px; margin-bottom: 16px;">
                        <span class="muted" style="font-size: 0.8rem; font-weight: 500;">Shipping Pincode</span>
                        <div style="display: flex; gap: 8px;">
                            <input type="text" name="pincode" id="field-pincode" value="{{ old('pincode', $pincode) }}" maxlength="6" style="flex: 1; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--color-border); background: var(--color-surface); color: var(--color-text); font-size: 0.9rem;" placeholder="Enter 6-digit pincode">
                            <button type="button" class="btn" id="btn-check-serviceability" style="padding: 8px 16px;">Check</button>
                        </div>
                    </label>

                    {{-- Serviceable couriers container --}}
                    <div style="display: flex; flex-direction: column; gap: 10px;" id="courier-list-container">
                        {{-- Injected dynamically --}}
                    </div>
                    <input type="hidden" name="courier_name" id="selected-courier-field" value="">
                </div>

                {{-- AWB generator card --}}
                <div class="card card-pad" id="awb-assignment-section" style="opacity: 0.5; pointer-events: none; transition: opacity 200ms ease;">
                    <h3 style="margin-top: 0; margin-bottom: 16px; font-weight: 600; font-size: 1.1rem; border-bottom: 1px solid var(--color-border); padding-bottom: 10px; display: flex; align-items: center; gap: 8px;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="10" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        AWB / Tracking Number Assignment
                    </h3>

                    <label style="display: flex; flex-direction: column; gap: 4px; margin-bottom: 16px;">
                        <span class="muted" style="font-size: 0.8rem; font-weight: 500;">AWB tracking number</span>
                        <div style="display: flex; gap: 8px;">
                            <input type="text" name="tracking_number" id="field-tracking-number" readonly required style="flex: 1; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--color-border); background: var(--color-surface-alt); color: var(--color-text); font-size: 0.9rem; font-family: 'IBM Plex Mono', monospace;" placeholder="Select courier and generate AWB">
                            <button type="button" class="btn btn-primary" id="btn-generate-awb" style="padding: 8px 16px;">Generate AWB</button>
                        </div>
                    </label>
                </div>

                {{-- Action Panel --}}
                <div style="display: flex; justify-content: flex-end; gap: 12px; margin-top: 10px;">
                    <a href="{{ route('orders.index') }}" class="btn" style="padding: 10px 20px;">Cancel</a>
                    <button type="submit" class="btn btn-primary" id="btn-create-shipment" disabled style="padding: 10px 24px;">Create Shipment</button>
                </div>

            </div>

        </div>
    </form>
</div>

<style>
    .courier-card {
        border: 1px solid var(--color-border);
        border-radius: 12px;
        padding: 14px 16px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: space-between;
        transition: all 140ms ease;
        background: var(--color-surface);
    }
    .courier-card:hover {
        background: var(--color-surface-alt);
        border-color: var(--color-muted);
    }
    .courier-card.selected {
        border-color: var(--color-brand);
        background: var(--color-brand-soft);
    }
    .courier-name {
        font-weight: 600;
        font-size: 0.95rem;
    }
    .courier-rate {
        font-family: 'IBM Plex Mono', monospace;
        font-size: 0.9rem;
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const pincodeField = document.getElementById('field-pincode');
    const checkBtn = document.getElementById('btn-check-serviceability');
    const container = document.getElementById('courier-list-container');
    const selectedCourierField = document.getElementById('selected-courier-field');
    const awbSection = document.getElementById('awb-assignment-section');
    const trackingField = document.getElementById('field-tracking-number');
    const generateAwbBtn = document.getElementById('btn-generate-awb');
    const createShipmentBtn = document.getElementById('btn-create-shipment');

    // Courier definitions & rules
    const courierOptions = [
        /*
        {
            id: 'Shree Maruti',
            name: 'Shree Maruti',
            rateText: 'Rs 35',
            etaText: 'ETA None',
            isServiceable: (pin) => {
                // Shree Maruti: odd starting digit pincodes
                return /^\d{6}$/.test(pin) && (parseInt(pin.charAt(0)) % 2 !== 0);
            }
        },
        */
        {
            id: 'Bluedart',
            name: 'Bluedart',
            rateText: '', // Bluedart ETA 1 day (no price displayed as per mockup)
            etaText: 'ETA 1 day',
            isServiceable: (pin) => {
                // Bluedart: even starting digit pincodes
                return /^\d{6}$/.test(pin) && (parseInt(pin.charAt(0)) % 2 === 0);
            }
        },
        {
            id: 'Shipmozo',
            name: 'Shipmozo',
            rateText: '', // Shipmozo ETA None (no price displayed as per mockup)
            etaText: 'ETA None',
            isServiceable: (pin) => {
                // Shipmozo: pincodes starting with 3, 4, 5
                return /^\d{6}$/.test(pin) && ['3', '4', '5'].includes(pin.charAt(0));
            }
        }
    ];

    function renderCouriers() {
        const pin = pincodeField.value.trim();
        container.innerHTML = '';
        
        // Reset selected courier
        selectedCourierField.value = '';
        trackingField.value = '';
        awbSection.style.opacity = '0.5';
        awbSection.style.pointerEvents = 'none';
        createShipmentBtn.disabled = true;

        if (!/^\d{6}$/.test(pin)) {
            container.innerHTML = `<div style="padding: 12px; color: var(--color-warning); background: var(--color-warning-soft); border-radius: 8px; font-size: 0.85rem; text-align: center;">Enter a valid 6-digit pincode to check available couriers.</div>`;
            return;
        }

        const serviceable = courierOptions.filter(c => c.isServiceable(pin));

        if (serviceable.length === 0) {
            container.innerHTML = `<div style="padding: 12px; color: var(--color-danger); background: var(--color-danger-soft); border-radius: 8px; font-size: 0.85rem; text-align: center;">No courier providers are currently serviceable for pincode ${pin}.</div>`;
            return;
        }

        serviceable.forEach(c => {
            const card = document.createElement('div');
            card.className = 'courier-card';
            card.dataset.courier = c.id;

            let details = '';
            if (c.id === 'Shree Maruti') {
                details = `<span class="courier-name" style="color: var(--color-brand);">${c.name}</span>
                           <span class="muted" style="font-size: 0.85rem;"><strong class="courier-rate">${c.rateText}</strong> | ${c.etaText}</span>`;
            } else if (c.id === 'Bluedart') {
                details = `<span class="courier-name" style="color: #c27d38;">${c.name}</span>
                           <span class="muted" style="font-size: 0.85rem;">${c.etaText}</span>`;
            } else {
                details = `<span class="courier-name" style="color: #c27d38;">${c.name}</span>
                           <span class="muted" style="font-size: 0.85rem;">${c.etaText}</span>`;
            }

            card.innerHTML = details;
            
            card.addEventListener('click', function () {
                document.querySelectorAll('.courier-card').forEach(el => el.classList.remove('selected'));
                card.classList.add('selected');
                selectedCourierField.value = c.id;
                
                // Reset tracking number when changing couriers
                trackingField.value = '';
                awbSection.style.opacity = '1';
                awbSection.style.pointerEvents = 'auto';
                createShipmentBtn.disabled = true;
            });

            container.appendChild(card);
        });
    }

    // Trigger serviceability render on page load
    renderCouriers();

    checkBtn.addEventListener('click', renderCouriers);
    pincodeField.addEventListener('input', function() {
        if (pincodeField.value.trim().length === 6) {
            renderCouriers();
        }
    });

    // Generate AWB tracking code dynamically
    generateAwbBtn.addEventListener('click', function () {
        const courier = selectedCourierField.value;
        if (!courier) return;

        const randomNum = Math.floor(1000000000 + Math.random() * 9000000000);
        let prefix = courier.substring(0, 4).toUpperCase();
        if (courier === 'Shree Maruti') prefix = 'MARU';
        if (courier === 'Bluedart') prefix = 'BLUE';
        if (courier === 'Shipmozo') prefix = 'MOZO';

        trackingField.value = `${prefix}-${randomNum}`;
        createShipmentBtn.disabled = false;
    });

    const shipmentForm = document.getElementById('shipment-form');
    let isConfirmed = false;

    if (shipmentForm) {
        shipmentForm.addEventListener('submit', function (e) {
            if (isConfirmed) return;
            e.preventDefault();

            const courier = selectedCourierField.value || 'selected courier';
            const awb = trackingField.value;

            if (typeof window.customConfirm === 'function') {
                window.customConfirm({
                    title: 'Confirm Shipment Booking',
                    message: `Are you sure you want to book shipment for Order <strong>#{{ $order->order_number }}</strong> via <strong>${courier}</strong>?<br><br><span style="font-size:0.84rem; color:var(--color-text-muted);">Assigned AWB tracking number: <strong>${awb}</strong></span>`,
                    confirmText: 'Create Shipment',
                    cancelText: 'Cancel'
                }, function () {
                    isConfirmed = true;
                    createShipmentBtn.disabled = true;
                    shipmentForm.submit();
                });
            } else if (confirm(`Are you sure you want to book shipment for Order #{{ $order->order_number }} via ${courier}?`)) {
                isConfirmed = true;
                createShipmentBtn.disabled = true;
                shipmentForm.submit();
            }
        });
    }
});
</script>
@endsection
