@php($order = $order ?? null)

<div class="card card-pad">
    <div class="form-grid">
        <div class="grid grid-2">
            <label>
                <span>Project</span>
                <select name="project_id" required>
                    @foreach ($projects as $project)
                        <option value="{{ $project->id }}" @selected((string) old('project_id', $order->project_id ?? '') === (string) $project->id)>{{ $project->name }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                <span>Order Number</span>
                <input class="@error('order_number') field-invalid @enderror" type="text" name="order_number" value="{{ old('order_number', $order->order_number ?? '') }}" required>
                @error('order_number')<small class="input-error">{{ $message }}</small>@enderror
            </label>
        </div>
        <div class="grid grid-2">
            <label>
                <span>Customer Name</span>
                <input class="@error('customer_name') field-invalid @enderror" type="text" name="customer_name" value="{{ old('customer_name', $order->customer_name ?? '') }}" required>
                @error('customer_name')<small class="input-error">{{ $message }}</small>@enderror
            </label>
            <label>
                <span>Customer Email</span>
                <input class="@error('customer_email') field-invalid @enderror" type="email" name="customer_email" value="{{ old('customer_email', $order->customer_email ?? '') }}">
                @error('customer_email')<small class="input-error">{{ $message }}</small>@enderror
            </label>
        </div>
        <div class="grid grid-2">
            <label>
                <span>Customer Phone</span>
                <input class="@error('customer_phone') field-invalid @enderror" type="text" name="customer_phone" value="{{ old('customer_phone', $order->customer_phone ?? '') }}">
                @error('customer_phone')<small class="input-error">{{ $message }}</small>@enderror
            </label>
            <label>
                <span>Order Date</span>
                <input class="@error('order_date') field-invalid @enderror" type="date" name="order_date" value="{{ old('order_date', isset($order->order_date) ? \Illuminate\Support\Carbon::parse($order->order_date)->format('Y-m-d') : '') }}" required>
                @error('order_date')<small class="input-error">{{ $message }}</small>@enderror
            </label>
        </div>
        <div class="grid grid-2">
            <label>
                <span>Status</span>
                <select name="status">
                    @foreach (['pending' => 'Pending', 'confirmed' => 'Confirmed', 'cancelled' => 'Cancelled', 'completed' => 'Completed'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('status', $order->status ?? 'pending') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                <span>Packaging Status</span>
                <select name="packaging_status">
                    @foreach (['pending' => 'Pending', 'ready_for_packing' => 'Ready for Packing', 'packed' => 'Packed', 'shipped' => 'Shipped'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('packaging_status', $order->packaging_status ?? 'pending') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
        </div>
        <div class="grid grid-4" style="margin-bottom:12px;">
            <label>
                <span>Length (cm) <span style="color:var(--color-danger);">*</span></span>
                <input class="@error('length') field-invalid @enderror" type="number" step="0.01" name="length" value="{{ old('length', $order->length ?? '') }}" required>
                @error('length')<small class="input-error">{{ $message }}</small>@enderror
            </label>
            <label>
                <span>Width (cm) <span style="color:var(--color-danger);">*</span></span>
                <input class="@error('width') field-invalid @enderror" type="number" step="0.01" name="width" value="{{ old('width', $order->width ?? '') }}" required>
                @error('width')<small class="input-error">{{ $message }}</small>@enderror
            </label>
            <label>
                <span>Height (cm) <span style="color:var(--color-danger);">*</span></span>
                <input class="@error('height') field-invalid @enderror" type="number" step="0.01" name="height" value="{{ old('height', $order->height ?? '') }}" required>
                @error('height')<small class="input-error">{{ $message }}</small>@enderror
            </label>
            <label>
                <span>Weight (kg) <span style="color:var(--color-danger);">*</span></span>
                <input class="@error('weight') field-invalid @enderror" type="number" step="0.01" name="weight" value="{{ old('weight', $order->weight ?? '') }}" required>
                @error('weight')<small class="input-error">{{ $message }}</small>@enderror
            </label>
        </div>
        <div class="grid grid-3">
            <label><span>Subtotal</span><input class="@error('subtotal') field-invalid @enderror" type="number" step="0.01" name="subtotal" value="{{ old('subtotal', $order->subtotal ?? 0) }}"><small class="input-error">@error('subtotal'){{ $message }}@enderror</small></label>
            <label><span>Shipping Cost</span><input class="@error('shipping_cost') field-invalid @enderror" type="number" step="0.01" name="shipping_cost" value="{{ old('shipping_cost', $order->shipping_cost ?? 0) }}"><small class="input-error">@error('shipping_cost'){{ $message }}@enderror</small></label>
            <label><span>Tax Amount</span><input class="@error('tax_amount') field-invalid @enderror" type="number" step="0.01" name="tax_amount" value="{{ old('tax_amount', $order->tax_amount ?? 0) }}"><small class="input-error">@error('tax_amount'){{ $message }}@enderror</small></label>
        </div>
        <label>
            <span>Grand Total</span>
            <input class="@error('grand_total') field-invalid @enderror" type="number" step="0.01" name="grand_total" value="{{ old('grand_total', $order->grand_total ?? 0) }}">
            @error('grand_total')<small class="input-error">{{ $message }}</small>@enderror
        </label>
        <label>
            <span>Courier Name</span>
            <input class="@error('courier_name') field-invalid @enderror" type="text" name="courier_name" value="{{ old('courier_name', $order->courier_name ?? '') }}">
            @error('courier_name')<small class="input-error">{{ $message }}</small>@enderror
        </label>
        <label>
            <span>Shipping Address</span>
            <textarea class="@error('shipping_address') field-invalid @enderror" name="shipping_address">{{ old('shipping_address', $order->shipping_address ?? '') }}</textarea>
            @error('shipping_address')<small class="input-error">{{ $message }}</small>@enderror
        </label>
        <label>
            <span>Billing Address</span>
            <textarea class="@error('billing_address') field-invalid @enderror" name="billing_address">{{ old('billing_address', $order->billing_address ?? '') }}</textarea>
            @error('billing_address')<small class="input-error">{{ $message }}</small>@enderror
        </label>
        <label>
            <span>Notes</span>
            <textarea class="@error('notes') field-invalid @enderror" name="notes">{{ old('notes', $order->notes ?? '') }}</textarea>
            @error('notes')<small class="input-error">{{ $message }}</small>@enderror
        </label>
    </div>
</div>
