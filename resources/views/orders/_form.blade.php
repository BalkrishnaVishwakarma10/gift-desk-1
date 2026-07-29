@php($order = $order ?? null)

<div class="card card-pad">
    <div class="form-grid">
        <div class="grid grid-2">
            <label>
                <span>Project</span>
                <select name="project_id" id="project_select" required>
                    @foreach ($projects as $project)
                        <option value="{{ $project->id }}" data-products="{{ $project->product_name ?? '' }}" data-amount="{{ $project->amount ?? '0.00' }}" @selected((string) old('project_id', $order->project_id ?? '') === (string) $project->id)>{{ $project->name }}</option>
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
                <span>City</span>
                <input class="@error('city') field-invalid @enderror" type="text" name="city" value="{{ old('city', $order->city ?? '') }}">
                @error('city')<small class="input-error">{{ $message }}</small>@enderror
            </label>
            <label>
                <span>Pincode</span>
                <input class="@error('pincode') field-invalid @enderror" type="text" name="pincode" value="{{ old('pincode', $order->pincode ?? '') }}">
                @error('pincode')<small class="input-error">{{ $message }}</small>@enderror
            </label>
        </div>

        <div style="display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 14px; margin-bottom:12px;">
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
            <label>
                <span>Amount (₹) <span style="color:var(--color-danger);">*</span></span>
                <input class="@error('amount') field-invalid @enderror" type="number" step="0.01" name="amount" id="amount_input" value="{{ old('amount', isset($order->amount) ? floatval($order->amount) : '') }}" required>
                @error('amount')<small class="input-error">{{ $message }}</small>@enderror
            </label>
        </div>
        <div style="grid-column: 1 / -1; margin-bottom: 20px;">
            <label>
                <span>Order Item <span style="color:var(--color-danger);">*</span></span>
                <select name="items[0][product_name]" id="product_select" required>
                    <!-- Will be populated dynamically by JS -->
                </select>
            </label>
            <input type="hidden" name="items[0][sku]" value="">
            <input type="hidden" name="items[0][quantity]" value="1">
            <input type="hidden" name="items[0][unit_price]" id="item_unit_price" value="0.00">
            <input type="hidden" name="items[0][line_total]" id="item_line_total" value="0.00">
        </div>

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
    });
</script>
