@php($order = $order ?? null)

<style>
.form-card {
    background: #ffffff;
    border: 1px solid var(--color-border);
    border-radius: 12px;
    padding: 24px;
    margin-bottom: 24px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.02);
}
.form-card-title {
    font-size: 1.05rem;
    font-weight: 700;
    color: var(--color-text);
    margin: 0 0 18px 0;
    padding-bottom: 12px;
    border-bottom: 1px solid var(--color-border);
    display: flex;
    align-items: center;
    gap: 10px;
}
.form-card-title svg {
    color: var(--color-brand);
}
.form-grid-3 {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 16px;
}
.form-grid-2 {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 16px;
}
.form-grid-4 {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
}
@media (max-width: 992px) {
    .form-grid-3, .form-grid-4 { grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 640px) {
    .form-grid-2, .form-grid-3, .form-grid-4 { grid-template-columns: 1fr; }
}

.form-label {
    display: flex;
    flex-direction: column;
    gap: 6px;
    font-size: 0.85rem;
    font-weight: 600;
    color: var(--color-muted);
}
.form-label span.req {
    color: var(--color-danger);
    margin-left: 2px;
}
.form-control {
    width: 100%;
    border-radius: 8px;
    border: 1px solid var(--color-border);
    padding: 10px 12px;
    font-size: 0.9rem;
    color: var(--color-text);
    background: #fff;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
}
.form-control:focus {
    outline: none;
    border-color: var(--color-brand);
    box-shadow: 0 0 0 3px var(--color-brand-soft);
}
select.form-control:not([multiple]) {
    appearance: none;
    -webkit-appearance: none;
    background-image: url("data:image/svg+xml;charset=utf-8,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%2364748B' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 12px center;
    background-size: 14px;
    padding-right: 32px;
}

.form-actions-sticky {
    position: sticky;
    bottom: 12px;
    z-index: 40;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    padding: 14px 20px;
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    border: 1px solid var(--color-border);
    border-radius: 12px;
    box-shadow: 0 -4px 16px rgba(16, 24, 38, 0.08), 0 4px 12px rgba(16, 24, 38, 0.04);
}
</style>

<div style="max-width: 1200px; margin: 0 auto;">

    {{-- Card 1: Order & Project Information --}}
    <div class="form-card">
        <div class="form-card-title">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
            Order Information
        </div>
        <div class="form-grid-3">
            @php($lockedProject = ! isset($order) && isset($activeProject) && $activeProject ? $activeProject : null)
            <label class="form-label">
                <span>Project<span class="req">*</span></span>
                @if($lockedProject)
                    <input type="hidden" name="project_id" value="{{ $lockedProject->id }}">
                    <select id="project_select" class="form-control @error('project_id') field-invalid @enderror" disabled style="background: var(--color-surface-alt); cursor: not-allowed;">
                        <option value="{{ $lockedProject->id }}" data-products="{{ $lockedProject->product_name ?? '' }}" data-amount="{{ $lockedProject->amount ?? '0.00' }}" selected>{{ $lockedProject->name }}</option>
                    </select>
                @else
                    <select name="project_id" id="project_select" class="form-control @error('project_id') field-invalid @enderror" required>
                        @foreach ($projects as $project)
                            <option value="{{ $project->id }}" data-products="{{ $project->product_name ?? '' }}" data-amount="{{ $project->amount ?? '0.00' }}" @selected((string) old('project_id', $order->project_id ?? request('project_id', '')) === (string) $project->id)>{{ $project->name }}</option>
                        @endforeach
                    </select>
                @endif
                @error('project_id')<small class="input-error">{{ $message }}</small>@enderror
            </label>

            <label class="form-label" style="position: relative;">
                <span>Order Number<span class="req">*</span></span>
                <input class="form-control @error('order_number') field-invalid @enderror" type="text" name="order_number" id="order_number_input" value="{{ old('order_number', $order->order_number ?? '') }}" placeholder="e.g. ORD-2026-1001" required autocomplete="off">
                <div id="order_number_feedback" style="display:none; font-size:0.8rem; margin-top:4px; font-weight:600;"></div>
                @error('order_number')<small class="input-error" id="order_number_server_error">{{ $message }}</small>@enderror
            </label>

            <label class="form-label">
                <span>Order Date<span class="req">*</span></span>
                <input class="form-control @error('order_date') field-invalid @enderror" type="date" name="order_date" value="{{ old('order_date', isset($order->order_date) ? \Illuminate\Support\Carbon::parse($order->order_date)->format('Y-m-d') : date('Y-m-d')) }}" required>
                @error('order_date')<small class="input-error">{{ $message }}</small>@enderror
            </label>

            <label class="form-label">
                <span style="display:flex; justify-content:space-between; align-items:center;">
                    <span>Target Delivery Date / Event Date</span>
                </span>
                <input class="form-control @error('target_date') @error('dob') field-invalid @enderror @enderror" type="date" name="target_date" id="target_date_input" value="{{ old('target_date', old('dob', isset($order->target_date) ? \Illuminate\Support\Carbon::parse($order->target_date)->format('Y-m-d') : (isset($order->dob) ? \Illuminate\Support\Carbon::parse($order->dob)->format('Y-m-d') : ''))) }}">
                @error('target_date')<small class="input-error">{{ $message }}</small>@enderror
                @error('dob')<small class="input-error">{{ $message }}</small>@enderror
            </label>

            <label class="form-label">
                <span>Order Item<span class="req">*</span></span>
                <select name="items[0][product_name]" id="product_select" class="form-control @error('items.0.product_name') field-invalid @enderror" required>
                    <!-- Populated dynamically by JS -->
                </select>
                @error('items.0.product_name')<small class="input-error">{{ $message }}</small>@enderror
            </label>

            <label class="form-label">
                <span>Order Amount (₹)<span class="req">*</span></span>
                <input class="form-control @error('amount') field-invalid @enderror" type="number" step="0.01" name="amount" id="amount_input" value="{{ old('amount', isset($order->amount) ? floatval($order->amount) : '') }}" placeholder="e.g. 1000.00" required min="0">
                @error('amount')<small class="input-error">{{ $message }}</small>@enderror
            </label>

            <label class="form-label">
                <span>Order Status<span class="req">*</span></span>
                <select name="status" id="order_status_select" class="form-control @error('status') field-invalid @enderror" required>
                    <option value="pending" @selected(old('status', $order->status ?? 'pending') === 'pending')>Pending</option>
                    <option value="processing" @selected(old('status', $order->status ?? '') === 'processing')>Processing</option>
                    <option value="completed" @selected(old('status', $order->status ?? '') === 'completed')>Completed</option>
                    <option value="cancelled" @selected(old('status', $order->status ?? '') === 'cancelled')>Cancelled</option>
                </select>
                @error('status')<small class="input-error">{{ $message }}</small>@enderror
            </label>
        </div>

        {{-- Hidden Item Inputs --}}
        <input type="hidden" name="items[0][sku]" value="">
        <input type="hidden" name="items[0][quantity]" value="1">
        <input type="hidden" name="items[0][unit_price]" id="item_unit_price" value="0.00">
        <input type="hidden" name="items[0][line_total]" id="item_line_total" value="0.00">
    </div>

    {{-- Card 2: Customer Information --}}
    <div class="form-card">
        <div class="form-card-title">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            Customer Details
        </div>
        <div class="form-grid-4">
            <label class="form-label">
                <span>Customer Name<span class="req">*</span></span>
                <input class="form-control @error('customer_name') field-invalid @enderror" type="text" name="customer_name" value="{{ old('customer_name', $order->customer_name ?? '') }}" placeholder="e.g. John Doe" required>
                @error('customer_name')<small class="input-error">{{ $message }}</small>@enderror
            </label>

            <label class="form-label">
                <span>Customer Email</span>
                <input class="form-control @error('customer_email') field-invalid @enderror" type="email" name="customer_email" value="{{ old('customer_email', $order->customer_email ?? '') }}" placeholder="customer@example.com">
                @error('customer_email')<small class="input-error">{{ $message }}</small>@enderror
            </label>

            <label class="form-label">
                <span>Customer Phone<span class="req">*</span></span>
                <input class="form-control @error('customer_phone') field-invalid @enderror" type="text" name="customer_phone" value="{{ old('customer_phone', $order->customer_phone ?? '') }}" placeholder="+91 9876543210">
                @error('customer_phone')<small class="input-error">{{ $message }}</small>@enderror
            </label>

            <label class="form-label">
                <span>Alternate Phone</span>
                <input class="form-control @error('alternate_phone') field-invalid @enderror" type="text" name="alternate_phone" value="{{ old('alternate_phone', $order->alternate_phone ?? '') }}" placeholder="+91 9876543211">
                @error('alternate_phone')<small class="input-error">{{ $message }}</small>@enderror
            </label>
        </div>
    </div>

    {{-- Card 3: Parcel & Dimensions --}}
    <div class="form-card">
        <div class="form-card-title">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
            Parcel & Dimensions
        </div>
        <div class="form-grid-4">
            <label class="form-label">
                <span>Length (cm)<span class="req">*</span></span>
                <input class="form-control @error('length') field-invalid @enderror" type="number" step="0.01" name="length" value="{{ old('length', $order->length ?? '') }}" placeholder="e.g. 10.00" required min="0.01">
                @error('length')<small class="input-error">{{ $message }}</small>@enderror
            </label>

            <label class="form-label">
                <span>Width (cm)<span class="req">*</span></span>
                <input class="form-control @error('width') field-invalid @enderror" type="number" step="0.01" name="width" value="{{ old('width', $order->width ?? '') }}" placeholder="e.g. 10.00" required min="0.01">
                @error('width')<small class="input-error">{{ $message }}</small>@enderror
            </label>

            <label class="form-label">
                <span>Height (cm)<span class="req">*</span></span>
                <input class="form-control @error('height') field-invalid @enderror" type="number" step="0.01" name="height" value="{{ old('height', $order->height ?? '') }}" placeholder="e.g. 10.00" required min="0.01">
                @error('height')<small class="input-error">{{ $message }}</small>@enderror
            </label>

            <label class="form-label">
                <span>Weight (grams)<span class="req">*</span></span>
                <input class="form-control @error('weight') field-invalid @enderror" type="number" step="1" name="weight" value="{{ old('weight', $order->weight ?? '') }}" placeholder="e.g. 500 (min > 100g)" required min="101">
                @error('weight')<small class="input-error">{{ $message }}</small>@enderror
            </label>
        </div>
    </div>

    {{-- Card 4: Delivery & Address --}}
    <div class="form-card">
        <div class="form-card-title">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
            Delivery & Address
        </div>

        <div style="display: flex; flex-direction: column; gap: 16px;">
            {{-- Address Line 1 (Required) --}}
            <label class="form-label">
                <span>Address Line 1 (House/Flat No., Building, Street)<span class="req">*</span></span>
                <input class="form-control @error('address_line1') field-invalid @enderror" type="text" name="address_line1" value="{{ old('address_line1', $order->address_line1 ?? $order->shipping_address ?? '') }}" placeholder="e.g. Flat 402, Sunshine Heights, MG Road" required>
                @error('address_line1')<small class="input-error">{{ $message }}</small>@enderror
            </label>

            {{-- Address Line 2 & Landmark (Grid 2) --}}
            <div class="form-grid-2">
                <label class="form-label">
                    <span>Address Line 2 (Area / Sector / Locality) <span style="font-weight: normal; color: var(--color-muted); font-size: 0.8rem;">(optional)</span></span>
                    <input class="form-control @error('address_line2') field-invalid @enderror" type="text" name="address_line2" value="{{ old('address_line2', $order->address_line2 ?? '') }}" placeholder="e.g. Near Hiranandani Estate, Sector 4">
                    @error('address_line2')<small class="input-error">{{ $message }}</small>@enderror
                </label>

                <label class="form-label">
                    <span>Landmark <span style="font-weight: normal; color: var(--color-muted); font-size: 0.8rem;">(optional)</span></span>
                    <input class="form-control @error('landmark') field-invalid @enderror" type="text" name="landmark" value="{{ old('landmark', $order->landmark ?? '') }}" placeholder="e.g. Opp. City Mall / Behind Metro Station">
                    @error('landmark')<small class="input-error">{{ $message }}</small>@enderror
                </label>
            </div>

            {{-- City, Pincode & Zone (Grid 3) --}}
            <div class="form-grid-3">
                <label class="form-label">
                    <span>City</span>
                    <input class="form-control @error('city') field-invalid @enderror" type="text" name="city" value="{{ old('city', $order->city ?? '') }}" placeholder="e.g. Mumbai">
                    @error('city')<small class="input-error">{{ $message }}</small>@enderror
                </label>

                <label class="form-label">
                    <span>Pincode</span>
                    <input class="form-control @error('pincode') field-invalid @enderror" type="text" name="pincode" value="{{ old('pincode', $order->pincode ?? '') }}" placeholder="e.g. 400001">
                    @error('pincode')<small class="input-error">{{ $message }}</small>@enderror
                </label>

                <label class="form-label">
                    <span>Zone <span style="font-weight: normal; color: var(--color-muted); font-size: 0.8rem;">(optional)</span></span>
                    <input class="form-control @error('zone') field-invalid @enderror" type="text" name="zone" list="zone-suggestions" value="{{ old('zone', $order->zone ?? '') }}" placeholder="e.g. West, North, South, East">
                    <datalist id="zone-suggestions">
                        <option value="North">
                        <option value="South">
                        <option value="East">
                        <option value="West">
                        <option value="North East">
                    </datalist>
                    @error('zone')<small class="input-error">{{ $message }}</small>@enderror
                </label>
            </div>

            {{-- Billing Address --}}
            <label class="form-label">
                <span>Billing Address <span style="font-weight: normal; color: var(--color-muted); font-size: 0.8rem;">(optional - leave empty if same as shipping address)</span></span>
                <textarea class="form-control @error('billing_address') field-invalid @enderror" name="billing_address" rows="2" placeholder="Billing address if different from shipping address...">{{ old('billing_address', $order->billing_address ?? '') }}</textarea>
                @error('billing_address')<small class="input-error">{{ $message }}</small>@enderror
            </label>
        </div>
    </div>

    {{-- Card 5: Notes --}}
    <div class="form-card">
        <div class="form-card-title">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5Z"/></svg>
            Special Instructions & Notes
        </div>
        <label class="form-label">
            <span>Notes</span>
            <textarea class="form-control @error('notes') field-invalid @enderror" name="notes" rows="3" placeholder="Additional remarks or special handling instructions...">{{ old('notes', $order->notes ?? '') }}</textarea>
            @error('notes')<small class="input-error">{{ $message }}</small>@enderror
        </label>
    </div>

    {{-- Fixed / Sticky Bottom Action Bar --}}
    <div class="form-actions-sticky">
        <div style="display: flex; align-items: center; gap: 10px;">
            <button class="btn btn-primary" type="submit" style="padding: 10px 24px; font-weight: 600; display: inline-flex; align-items: center; gap: 8px;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                {{ isset($order) ? 'Update Order' : 'Save Order' }}
            </button>
            <a class="btn" href="{{ isset($order) ? route('orders.show', [$order, 'from' => 'orders']) : route('orders.index') }}" style="padding: 10px 20px; font-weight: 600; display: inline-flex; align-items: center; gap: 6px;">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                Close
            </a>
        </div>
        @if(isset($order))
            <span style="font-size: 0.82rem; color: var(--color-muted); font-weight: 500;">
                Editing Order #<strong style="font-family:'IBM Plex Mono',monospace; color:var(--color-text);">{{ $order->order_number }}</strong>
            </span>
        @endif
    </div>

</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const projectSelect = document.getElementById('project_select');
        const productSelect = document.getElementById('product_select');
        const initialSelected = "{{ old('items.0.product_name', isset($order) ? ($order->items->first()->product_name ?? '') : '') }}";
        let isInitialLoad = true;

        function updateProducts() {
            const selectedOption = projectSelect.options[projectSelect.selectedIndex];
            const productsStr = selectedOption ? (selectedOption.getAttribute('data-products') || '') : '';
            const amount = selectedOption ? (selectedOption.getAttribute('data-amount') || '0.00') : '0.00';
            
            const unitPriceInput = document.getElementById('item_unit_price');
            const lineTotalInput = document.getElementById('item_line_total');
            if (unitPriceInput) unitPriceInput.value = amount;
            if (lineTotalInput) lineTotalInput.value = amount;

            const amountInput = document.getElementById('amount_input');
            if (amountInput && (!isInitialLoad || amountInput.value === '')) {
                amountInput.value = amount;
            }
            
            productSelect.innerHTML = '';
            
            if (productsStr.trim() === '') {
                const opt = document.createElement('option');
                opt.value = '';
                opt.textContent = '-- No products configured for this project --';
                productSelect.appendChild(opt);
                return;
            }

            const products = productsStr.split(',').map(p => p.trim()).filter(p => p !== '');
            products.forEach(product => {
                const opt = document.createElement('option');
                opt.value = product;
                opt.textContent = product;
                if (product === initialSelected) {
                    opt.selected = true;
                }
                productSelect.appendChild(opt);
            });
        }

        if (projectSelect && productSelect) {
            projectSelect.addEventListener('change', updateProducts);
            updateProducts();
            isInitialLoad = false;
        }

        // ── Order Number Duplicate Check & Popup Alert ────────────────────
        const orderNumberInput    = document.getElementById('order_number_input');
        const orderNumberFeedback = document.getElementById('order_number_feedback');
        const orderId             = "{{ $order->id ?? '' }}";
        let isDuplicateOrder      = false;
        let lastCheckedValue      = '';

        async function verifyOrderNumber(showAlert = false) {
            if (!orderNumberInput) return true;
            const val = orderNumberInput.value.trim();
            if (!val) {
                isDuplicateOrder = false;
                if (orderNumberFeedback) orderNumberFeedback.style.display = 'none';
                orderNumberInput.classList.remove('field-invalid');
                return true;
            }

            if (val === lastCheckedValue && !showAlert) {
                return !isDuplicateOrder;
            }
            lastCheckedValue = val;

            try {
                let url = '{{ route("orders.check-duplicate") }}?order_number=' + encodeURIComponent(val);
                if (orderId) {
                    url += '&ignore_id=' + encodeURIComponent(orderId);
                }
                const res = await fetch(url);
                const data = await res.json();

                if (data.exists) {
                    isDuplicateOrder = true;
                    orderNumberInput.classList.add('field-invalid');
                    if (orderNumberFeedback) {
                        orderNumberFeedback.style.display = 'block';
                        orderNumberFeedback.style.color = 'var(--color-danger)';
                        orderNumberFeedback.textContent = '⚠️ Duplicate order number! Already exists in system.';
                    }
                    if (showAlert) {
                        const custName = data.order && data.order.customer_name ? data.order.customer_name : 'N/A';
                        const projName = data.order && data.order.project_name ? data.order.project_name : 'N/A';
                        const ordDate  = data.order && data.order.order_date ? ' (Date: ' + data.order.order_date + ')' : '';
                        
                        if (typeof window.customAlert === 'function') {
                            window.customAlert({
                                title: 'Duplicate Order Detected',
                                message: 'Order number "' + val + '" already exists for customer "' + custName + '" in project "' + projName + '"' + ordDate + '. Please enter a unique order number.',
                                isDanger: true
                            });
                        }
                    }
                    return false;
                } else {
                    isDuplicateOrder = false;
                    orderNumberInput.classList.remove('field-invalid');
                    if (orderNumberFeedback) {
                        orderNumberFeedback.style.display = 'block';
                        orderNumberFeedback.style.color = '#16a34a';
                        orderNumberFeedback.textContent = '✓ Order number is available';
                        setTimeout(() => {
                            if (!isDuplicateOrder && orderNumberFeedback) {
                                orderNumberFeedback.style.display = 'none';
                            }
                        }, 2500);
                    }
                    return true;
                }
            } catch (err) {
                console.error('Error verifying order number:', err);
                return true;
            }
        }

        if (orderNumberInput) {
            orderNumberInput.addEventListener('blur', function() {
                verifyOrderNumber(true);
            });
            orderNumberInput.addEventListener('input', function() {
                if (orderNumberFeedback) orderNumberFeedback.style.display = 'none';
            });
        }

        const orderForm = orderNumberInput ? orderNumberInput.closest('form') : null;
        if (orderForm) {
            orderForm.addEventListener('submit', async function(e) {
                if (isDuplicateOrder) {
                    e.preventDefault();
                    e.stopPropagation();
                    const val = orderNumberInput.value.trim();
                    if (typeof window.customAlert === 'function') {
                        window.customAlert({
                            title: 'Duplicate Order Detected',
                            message: 'Cannot save order: Order number "' + val + '" already exists in the database. Please change the order number to a unique value.',
                            isDanger: true
                        });
                    }
                    orderNumberInput.focus();
                    return false;
                }
            });
        }

        @if ($errors->has('order_number'))
            setTimeout(function() {
                if (typeof window.customAlert === 'function') {
                    window.customAlert({
                        title: 'Duplicate Order Detected',
                        message: @json($errors->first('order_number')),
                        isDanger: true
                    });
                }
            }, 250);
        @endif
    });
</script>
