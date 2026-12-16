@php($order = $order ?? null)

<style>
.form-card {
    background: #ffffff;
    border: 1px solid var(--color-border);
    border-radius: 10px;
    padding: 16px 20px;
    margin-bottom: 16px;
    box-shadow: 0 4px 14px -2px rgba(15, 23, 42, 0.08), 0 2px 6px -1px rgba(15, 23, 42, 0.04);
    transition: box-shadow 0.2s ease;
}
.form-card:hover {
    box-shadow: 0 8px 20px -4px rgba(15, 23, 42, 0.11), 0 3px 8px -2px rgba(15, 23, 42, 0.05);
}
.form-card-title {
    font-size: 0.90rem;
    font-weight: 700;
    color: var(--color-text);
    margin: 0 0 12px 0;
    padding-bottom: 8px;
    border-bottom: 1px solid var(--color-border);
    display: flex;
    align-items: center;
    gap: 8px;
}
.form-card-title svg {
    width: 16px;
    height: 16px;
    color: var(--color-brand);
}
.form-grid-12 {
    display: grid;
    grid-template-columns: repeat(12, minmax(0, 1fr));
    gap: 12px 14px;
    align-items: start;
}
.form-grid-order-info {
    display: grid;
    grid-template-columns: minmax(0, 1.4fr) minmax(0, 1fr) minmax(0, 1fr);
    gap: 12px 14px;
    align-items: start;
}
.form-grid-dims {
    display: grid;
    grid-template-columns: repeat(5, minmax(95px, 1fr)) minmax(130px, 1.35fr);
    gap: 12px 14px;
    align-items: start;
}
.form-grid-address-meta {
    display: grid;
    grid-template-columns: minmax(0, 1.5fr) repeat(3, minmax(0, 1fr));
    gap: 12px 14px;
    align-items: start;
}
.col-span-2 { grid-column: span 2; }
.col-span-3 { grid-column: span 3; }
.col-span-4 { grid-column: span 4; }
.col-span-5 { grid-column: span 5; }
.col-span-6 { grid-column: span 6; }
.col-span-7 { grid-column: span 7; }
.col-span-8 { grid-column: span 8; }
.col-span-12 { grid-column: span 12; }

@media (max-width: 960px) {
    .col-span-2, .col-span-3, .col-span-4, .col-span-5 { grid-column: span 6; }
    .col-span-7, .col-span-8 { grid-column: span 12; }
    .form-grid-order-info { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .form-grid-dims { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .form-grid-address-meta { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 640px) {
    .form-grid-12 { grid-template-columns: 1fr; }
    .col-span-2, .col-span-3, .col-span-4, .col-span-5, .col-span-6, .col-span-7, .col-span-8, .col-span-12 { grid-column: span 1; }
    .form-grid-order-info { grid-template-columns: 1fr; }
    .form-grid-dims { grid-template-columns: repeat(2, 1fr); }
    .form-grid-address-meta { grid-template-columns: 1fr; }
}

.form-label {
    display: flex;
    flex-direction: column;
    gap: 4px;
    font-size: 0.78rem;
    font-weight: 600;
    color: var(--color-muted);
    min-width: 0;
}
.form-label span.req {
    color: var(--color-danger);
    margin-left: 2px;
}
.form-control {
    width: 100%;
    height: 35px;
    border-radius: 6px;
    border: 1px solid var(--color-border);
    padding: 6px 10px;
    font-size: 0.84rem;
    color: var(--color-text);
    background: #fff;
    box-sizing: border-box;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
}
textarea.form-control {
    height: auto;
    min-height: 58px;
    padding: 8px 10px;
}
.form-control:focus {
    outline: none;
    border-color: var(--color-brand);
    box-shadow: 0 0 0 2px var(--color-brand-soft);
}
select.form-control:not([multiple]) {
    appearance: none;
    -webkit-appearance: none;
    background-image: url("data:image/svg+xml;charset=utf-8,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%2364748B' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 10px center;
    background-size: 13px;
    padding-right: 28px;
}

.form-actions-sticky {
    position: sticky;
    bottom: 10px;
    z-index: 40;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 10px 16px;
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    border: 1px solid var(--color-border);
    border-radius: 10px;
    box-shadow: 0 -4px 14px rgba(16, 24, 38, 0.07), 0 2px 8px rgba(16, 24, 38, 0.04);
}
</style>

<div style="max-width: 980px; margin: 0 auto;">

    {{-- Card 1: Order & Project Information --}}
    <div class="form-card">
        <div class="form-card-title">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
            Order Information
        </div>
        <div class="form-grid-order-info">
            @php($lockedProject = ! isset($order) && isset($activeProject) && $activeProject ? $activeProject : null)
            @php($initialPackSize = (int) old('box_pack_size', isset($order) ? $order->effective_box_pack_size : max(1, (int) ($lockedProject?->box_pack_size ?? 1))))
            @php($projectDefaultPack = isset($order) && $order->project ? max(1, (int) ($order->project->box_pack_size ?? 1)) : max(1, (int) ($lockedProject?->box_pack_size ?? 1)))
            @php($initialUnitPrice = isset($order) && $initialPackSize > 0 ? round(floatval($order->amount) / $initialPackSize, 2) : 0)
            <label class="form-label">
                <span>Project<span class="req">*</span></span>
                @if($lockedProject)
                    <input type="hidden" name="project_id" value="{{ $lockedProject->id }}">
                    <select id="project_select" class="form-control @error('project_id') field-invalid @enderror" disabled style="background: var(--color-surface-alt); cursor: not-allowed;">
                        <option value="{{ $lockedProject->id }}" data-products="{{ $lockedProject->product_name ?? '' }}" data-amount="{{ $lockedProject->amount ?? '0.00' }}" data-pack-size="{{ max(1, (int) ($lockedProject->box_pack_size ?? 1)) }}" selected>{{ $lockedProject->name }}</option>
                    </select>
                @else
                    <select name="project_id" id="project_select" class="form-control @error('project_id') field-invalid @enderror" required>
                        @foreach ($projects as $project)
                            <option value="{{ $project->id }}" data-products="{{ $project->product_name ?? '' }}" data-amount="{{ $project->amount ?? '0.00' }}" data-pack-size="{{ max(1, (int) ($project->box_pack_size ?? 1)) }}" @selected((string) old('project_id', $order->project_id ?? request('project_id', '')) === (string) $project->id)>{{ $project->name }}</option>
                        @endforeach
                    </select>
                @endif
                @error('project_id')<small class="input-error">{{ $message }}</small>@enderror
            </label>

            <label class="form-label" style="position: relative;">
                <span>Order Number<span class="req">*</span></span>
                <input class="form-control @error('order_number') field-invalid @enderror" type="text" name="order_number" id="order_number_input" value="{{ old('order_number', $order->order_number ?? '') }}" placeholder="ORD-2026-1001" style="font-family: 'IBM Plex Mono', monospace; font-weight: 600;" required autocomplete="off">
                <div id="order_number_feedback" style="display:none; font-size:0.75rem; margin-top:2px; font-weight:600;"></div>
                @error('order_number')<small class="input-error" id="order_number_server_error">{{ $message }}</small>@enderror
            </label>

            <label class="form-label">
                <span>Order Date<span class="req">*</span></span>
                <input class="form-control @error('order_date') field-invalid @enderror" type="date" name="order_date" value="{{ old('order_date', isset($order->order_date) ? \Illuminate\Support\Carbon::parse($order->order_date)->format('Y-m-d') : date('Y-m-d')) }}" required>
                @error('order_date')<small class="input-error">{{ $message }}</small>@enderror
            </label>

            <label class="form-label">
                <span>Order Item<span class="req">*</span></span>
                <select name="items[0][product_name]" id="product_select" class="form-control @error('items.0.product_name') field-invalid @enderror" required>
                    <!-- Populated dynamically by JS -->
                </select>
                @error('items.0.product_name')<small class="input-error">{{ $message }}</small>@enderror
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

            <label class="form-label">
                <span>Target / Event Date</span>
                <input class="form-control @error('target_date') @error('dob') field-invalid @enderror @enderror" type="date" name="target_date" id="target_date_input" value="{{ old('target_date', old('dob', isset($order->target_date) ? \Illuminate\Support\Carbon::parse($order->target_date)->format('Y-m-d') : (isset($order->dob) ? \Illuminate\Support\Carbon::parse($order->dob)->format('Y-m-d') : ''))) }}">
                @error('target_date')<small class="input-error">{{ $message }}</small>@enderror
                @error('dob')<small class="input-error">{{ $message }}</small>@enderror
            </label>
        </div>

        {{-- Hidden Item Inputs --}}
        <input type="hidden" name="items[0][sku]" value="{{ old('items.0.sku', isset($order) ? ($order->items->first()->sku ?? '') : '') }}">
        <input type="hidden" name="items[0][quantity]" id="item_quantity" value="{{ old('items.0.quantity', $initialPackSize) }}">
        <input type="hidden" name="items[0][unit_price]" id="item_unit_price" value="{{ old('items.0.unit_price', number_format($initialUnitPrice, 2, '.', '')) }}">
        <input type="hidden" name="items[0][line_total]" id="item_line_total" value="{{ old('items.0.line_total', isset($order->amount) ? number_format((float) $order->amount, 2, '.', '') : '0.00') }}">
    </div>

    {{-- Card 2: Customer Information --}}
    <div class="form-card">
        <div class="form-card-title">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            Customer Details
        </div>
        <div class="form-grid-12">
            <label class="form-label col-span-4">
                <span>Customer Name<span class="req">*</span></span>
                <input class="form-control @error('customer_name') field-invalid @enderror" type="text" name="customer_name" value="{{ old('customer_name', $order->customer_name ?? '') }}" placeholder="John Doe" required>
                @error('customer_name')<small class="input-error">{{ $message }}</small>@enderror
            </label>

            <label class="form-label col-span-4">
                <span>Customer Email</span>
                <input class="form-control @error('customer_email') field-invalid @enderror" type="email" name="customer_email" value="{{ old('customer_email', $order->customer_email ?? '') }}" placeholder="customer@example.com">
                @error('customer_email')<small class="input-error">{{ $message }}</small>@enderror
            </label>

            <label class="form-label col-span-2">
                <span>Phone<span class="req">*</span></span>
                <input class="form-control @error('customer_phone') field-invalid @enderror" type="text" name="customer_phone" value="{{ old('customer_phone', $order->customer_phone ?? '') }}" placeholder="9876543210" style="font-family: 'IBM Plex Mono', monospace;">
                @error('customer_phone')<small class="input-error">{{ $message }}</small>@enderror
            </label>

            <label class="form-label col-span-2">
                <span>Alt. Phone</span>
                <input class="form-control @error('alternate_phone') field-invalid @enderror" type="text" name="alternate_phone" value="{{ old('alternate_phone', $order->alternate_phone ?? '') }}" placeholder="Optional" style="font-family: 'IBM Plex Mono', monospace;">
                @error('alternate_phone')<small class="input-error">{{ $message }}</small>@enderror
            </label>
        </div>
    </div>

    {{-- Card 3: Parcel & Dimensions --}}
    <div class="form-card">
        <div class="form-card-title">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
            Parcel & Dimensions
        </div>
        <div class="form-grid-dims">
            <label class="form-label">
                <span>Length (cm)<span class="req">*</span></span>
                <input class="form-control @error('length') field-invalid @enderror" type="number" step="0.01" name="length" value="{{ old('length', $order->length ?? '') }}" placeholder="10" style="font-family: 'IBM Plex Mono', monospace;" required min="0.01">
                @error('length')<small class="input-error">{{ $message }}</small>@enderror
            </label>

            <label class="form-label">
                <span>Width (cm)<span class="req">*</span></span>
                <input class="form-control @error('width') field-invalid @enderror" type="number" step="0.01" name="width" value="{{ old('width', $order->width ?? '') }}" placeholder="10" style="font-family: 'IBM Plex Mono', monospace;" required min="0.01">
                @error('width')<small class="input-error">{{ $message }}</small>@enderror
            </label>

            <label class="form-label">
                <span>Height (cm)<span class="req">*</span></span>
                <input class="form-control @error('height') field-invalid @enderror" type="number" step="0.01" name="height" value="{{ old('height', $order->height ?? '') }}" placeholder="10" style="font-family: 'IBM Plex Mono', monospace;" required min="0.01">
                @error('height')<small class="input-error">{{ $message }}</small>@enderror
            </label>

            <label class="form-label">
                <span>Weight (g)<span class="req">*</span></span>
                <input class="form-control @error('weight') field-invalid @enderror" type="number" step="1" name="weight" value="{{ old('weight', $order->weight ?? '') }}" placeholder="500" style="font-family: 'IBM Plex Mono', monospace;" required min="101">
                @error('weight')<small class="input-error">{{ $message }}</small>@enderror
            </label>

            <label class="form-label">
                <span>Box Pack Size</span>
                <input class="form-control @error('box_pack_size') field-invalid @enderror" type="number" step="1" min="1" name="box_pack_size" id="box_pack_size_input" value="{{ $initialPackSize }}" placeholder="5" style="font-family: 'IBM Plex Mono', monospace; font-weight: 700; text-align: center;" required>
                <small id="project_pack_size_hint" style="color: var(--color-muted); font-size: 0.70rem; font-weight: 500; white-space: nowrap;">
                    Project default: {{ $projectDefaultPack }}
                </small>
                @error('box_pack_size')<small class="input-error">{{ $message }}</small>@enderror
            </label>

            <label class="form-label">
                <span>Order Amount (₹)<span class="req">*</span></span>
                <input class="form-control @error('amount') field-invalid @enderror" type="number" step="0.01" name="amount" id="amount_input" value="{{ old('amount', isset($order->amount) ? floatval($order->amount) : '') }}" placeholder="1000.00" style="font-family: 'IBM Plex Mono', monospace; font-weight: 600;" required min="0">
                @error('amount')<small class="input-error">{{ $message }}</small>@enderror
            </label>
        </div>
    </div>

    {{-- Card 4: Delivery & Address --}}
    <div class="form-card">
        <div class="form-card-title">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
            Delivery & Address
        </div>

        <div class="form-grid-12">
            {{-- Address Line 1 & Address Line 2 --}}
            <label class="form-label col-span-6">
                <span>Address Line 1 (House/Flat No., Building, Street)<span class="req">*</span></span>
                <input class="form-control @error('address_line1') field-invalid @enderror" type="text" name="address_line1" value="{{ old('address_line1', $order->address_line1 ?? $order->shipping_address ?? '') }}" placeholder="Flat 402, Sunshine Heights, MG Road" required>
                @error('address_line1')<small class="input-error">{{ $message }}</small>@enderror
            </label>

            <label class="form-label col-span-6">
                <span>Address Line 2 (Area / Locality) <span style="font-weight: normal; color: var(--color-muted); font-size: 0.72rem;">(optional)</span></span>
                <input class="form-control @error('address_line2') field-invalid @enderror" type="text" name="address_line2" value="{{ old('address_line2', $order->address_line2 ?? '') }}" placeholder="Near Hiranandani Estate, Sector 4">
                @error('address_line2')<small class="input-error">{{ $message }}</small>@enderror
            </label>

            {{-- Single Row: Landmark, City, Pincode & Zone --}}
            <div class="col-span-12 form-grid-address-meta">
                <label class="form-label">
                    <span>Landmark <span style="font-weight: normal; color: var(--color-muted); font-size: 0.72rem;">(optional)</span></span>
                    <input class="form-control @error('landmark') field-invalid @enderror" type="text" name="landmark" value="{{ old('landmark', $order->landmark ?? '') }}" placeholder="Opp. City Mall">
                    @error('landmark')<small class="input-error">{{ $message }}</small>@enderror
                </label>

                <label class="form-label">
                    <span>City</span>
                    <input class="form-control @error('city') field-invalid @enderror" type="text" name="city" value="{{ old('city', $order->city ?? '') }}" placeholder="Mumbai">
                    @error('city')<small class="input-error">{{ $message }}</small>@enderror
                </label>

                <label class="form-label">
                    <span>Pincode</span>
                    <input class="form-control @error('pincode') field-invalid @enderror" type="text" name="pincode" value="{{ old('pincode', $order->pincode ?? '') }}" placeholder="400001" style="font-family: 'IBM Plex Mono', monospace;">
                    @error('pincode')<small class="input-error">{{ $message }}</small>@enderror
                </label>

                <label class="form-label">
                    <span>Zone <span style="font-weight: normal; color: var(--color-muted); font-size: 0.72rem;">(optional)</span></span>
                    <input class="form-control @error('zone') field-invalid @enderror" type="text" name="zone" list="zone-suggestions" value="{{ old('zone', $order->zone ?? '') }}" placeholder="West, North, South, East">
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
            <label class="form-label col-span-12">
                <span>Billing Address <span style="font-weight: normal; color: var(--color-muted); font-size: 0.72rem;">(optional - leave empty if same as shipping address)</span></span>
                <textarea class="form-control @error('billing_address') field-invalid @enderror" name="billing_address" rows="2" placeholder="Billing address if different from shipping address...">{{ old('billing_address', $order->billing_address ?? '') }}</textarea>
                @error('billing_address')<small class="input-error">{{ $message }}</small>@enderror
            </label>
        </div>
    </div>

    {{-- Card 5: Notes --}}
    <div class="form-card">
        <div class="form-card-title">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5Z"/></svg>
            Special Instructions & Notes
        </div>
        <label class="form-label">
            <span>Notes</span>
            <textarea class="form-control @error('notes') field-invalid @enderror" name="notes" rows="2" placeholder="Additional remarks or special handling instructions...">{{ old('notes', $order->notes ?? '') }}</textarea>
            @error('notes')<small class="input-error">{{ $message }}</small>@enderror
        </label>
    </div>

    {{-- Fixed / Sticky Bottom Action Bar --}}
    <div class="form-actions-sticky">
        <div style="display: flex; align-items: center; gap: 8px;">
            <button class="btn btn-primary" type="submit" style="padding: 8px 18px; font-size: 0.84rem; font-weight: 600; display: inline-flex; align-items: center; gap: 6px;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                {{ isset($order) ? 'Update Order' : 'Save Order' }}
            </button>
            <a class="btn" href="{{ isset($order) ? route('orders.show', [$order, 'from' => 'orders']) : route('orders.index') }}" style="padding: 8px 16px; font-size: 0.84rem; font-weight: 600; display: inline-flex; align-items: center; gap: 5px;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                Close
            </a>
        </div>
        @if(isset($order))
            <span style="font-size: 0.78rem; color: var(--color-muted); font-weight: 500;">
                Editing Order #<strong style="font-family:'IBM Plex Mono',monospace; color:var(--color-text);">{{ $order->order_number }}</strong>
            </span>
        @endif
    </div>

</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const projectSelect = document.getElementById('project_select');
        const productSelect = document.getElementById('product_select');
        const boxPackInput = document.getElementById('box_pack_size_input');
        const amountInput = document.getElementById('amount_input');
        const packHintEl = document.getElementById('project_pack_size_hint');
        const itemQtyInput = document.getElementById('item_quantity');
        const unitPriceInput = document.getElementById('item_unit_price');
        const lineTotalInput = document.getElementById('item_line_total');
        const initialSelected = "{{ old('items.0.product_name', isset($order) ? ($order->items->first()->product_name ?? '') : '') }}";
        let isInitialLoad = true;
        let currentUnitPrice = {{ isset($order) ? (float) $initialUnitPrice : 0 }};

        function syncHiddenItemPricing() {
            const qty = Math.max(1, parseInt(boxPackInput ? boxPackInput.value : '1') || 1);
            const amt = parseFloat(amountInput ? amountInput.value : '0') || 0;
            if (itemQtyInput) itemQtyInput.value = qty;
            if (amt > 0) {
                const computedUnit = currentUnitPrice > 0 ? currentUnitPrice : (amt / qty);
                if (unitPriceInput) unitPriceInput.value = computedUnit.toFixed(2);
                if (lineTotalInput) lineTotalInput.value = amt.toFixed(2);
            }
        }

        function updateProducts() {
            const selectedOption = projectSelect.options[projectSelect.selectedIndex];
            const productsStr = selectedOption ? (selectedOption.getAttribute('data-products') || '') : '';
            const amount = selectedOption ? (selectedOption.getAttribute('data-amount') || '0.00') : '0.00';
            const projPackSize = Math.max(1, parseInt(selectedOption ? (selectedOption.getAttribute('data-pack-size') || '1') : '1') || 1);

            if (packHintEl) {
                packHintEl.textContent = `Project default: ${projPackSize}`;
            }

            if (boxPackInput && (!isInitialLoad || boxPackInput.value === '')) {
                boxPackInput.value = projPackSize;
            }

            if (amountInput && (!isInitialLoad || amountInput.value === '')) {
                amountInput.value = amount;
                const qty = Math.max(1, parseInt(boxPackInput ? boxPackInput.value : projPackSize) || 1);
                currentUnitPrice = (parseFloat(amount) || 0) / qty;
            } else if (isInitialLoad && amountInput) {
                const qty = Math.max(1, parseInt(boxPackInput ? boxPackInput.value : projPackSize) || 1);
                const initAmt = parseFloat(amountInput.value) || 0;
                if (initAmt > 0) {
                    currentUnitPrice = initAmt / qty;
                }
            }

            syncHiddenItemPricing();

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

        if (boxPackInput) {
            boxPackInput.addEventListener('input', function() {
                const qty = Math.max(1, parseInt(this.value) || 1);
                if (itemQtyInput) itemQtyInput.value = qty;
                if (amountInput && currentUnitPrice > 0) {
                    const updatedAmt = (qty * currentUnitPrice).toFixed(2);
                    amountInput.value = updatedAmt;
                    if (unitPriceInput) unitPriceInput.value = currentUnitPrice.toFixed(2);
                    if (lineTotalInput) lineTotalInput.value = updatedAmt;
                }
            });
        }

        if (amountInput) {
            amountInput.addEventListener('input', function() {
                const qty = Math.max(1, parseInt(boxPackInput ? boxPackInput.value : '1') || 1);
                const amt = parseFloat(this.value) || 0;
                if (amt >= 0) {
                    currentUnitPrice = amt / qty;
                    if (unitPriceInput) unitPriceInput.value = currentUnitPrice.toFixed(2);
                    if (lineTotalInput) lineTotalInput.value = amt.toFixed(2);
                }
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
