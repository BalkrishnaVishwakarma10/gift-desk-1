@php($project = $project ?? null)

<div class="card card-pad">
    <div class="form-grid">
        <div class="grid grid-2">
            <label>
                <span>Project Name</span>
                <input class="@error('name') field-invalid @enderror" type="text" name="name" value="{{ old('name', $project->name ?? '') }}" required>
                @error('name')<small class="input-error">{{ $message }}</small>@enderror
            </label>
            <label>
                <span>Project Code</span>
                @if(isset($project))
                    <input type="text" name="code" value="{{ $project->code }}" readonly style="background:var(--color-surface-alt);color:var(--color-muted);cursor:not-allowed;">
                @else
                    <input type="text" value="Auto-generated" disabled style="background:var(--color-surface-alt);color:var(--color-muted);cursor:not-allowed;">
                @endif
            </label>
        </div>
        <div class="grid grid-2">
            <label>
                <span>Client Name</span>
                <input class="@error('client_name') field-invalid @enderror" type="text" name="client_name" value="{{ old('client_name', $project->client_name ?? '') }}" required>
                @error('client_name')<small class="input-error">{{ $message }}</small>@enderror
            </label>
            <label>
                <span>Client Email</span>
                <input class="@error('client_email') field-invalid @enderror" type="email" name="client_email" value="{{ old('client_email', $project->client_email ?? '') }}">
                @error('client_email')<small class="input-error">{{ $message }}</small>@enderror
            </label>
        </div>
        <div class="grid grid-2">
            <label>
                <span>Client Phone</span>
                <input class="@error('client_phone') field-invalid @enderror" type="text" name="client_phone" value="{{ old('client_phone', $project->client_phone ?? '') }}">
                @error('client_phone')<small class="input-error">{{ $message }}</small>@enderror
            </label>
            <label>
                <span>Status</span>
                <select name="status">
                    @foreach (['active' => 'Active', 'on_hold' => 'On Hold', 'completed' => 'Completed', 'archived' => 'Archived'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('status', $project->status ?? 'active') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
        </div>
        <div style="grid-column: 1 / -1;">
            <label>
                <span>Product Name(s) <span style="font-weight:400;color:var(--color-muted);">(comma-separated)</span> <span style="color:var(--color-danger);">*</span></span>
                <input class="@error('product_name') field-invalid @enderror" type="text" name="product_name" value="{{ old('product_name', $project->product_name ?? '') }}" placeholder="e.g. Bamboo Palm, Neem" required>
                @error('product_name')<small class="input-error">{{ $message }}</small>@enderror
            </label>
        </div>
        <div class="grid grid-2">
            <label>
                <span>Box Pack Size <span style="font-weight:400;color:var(--color-muted);">(qty per box)</span> <span style="color:var(--color-danger);">*</span></span>
                <input class="@error('box_pack_size') field-invalid @enderror" type="number" name="box_pack_size" value="{{ old('box_pack_size', $project->box_pack_size ?? '') }}" placeholder="e.g. 20" required min="1">
                @error('box_pack_size')<small class="input-error">{{ $message }}</small>@enderror
            </label>
            <label>
                <span>Order Amount (₹) <span style="color:var(--color-danger);">*</span></span>
                <input class="@error('amount') field-invalid @enderror" type="number" step="0.01" name="amount" value="{{ old('amount', $project->amount ?? '') }}" placeholder="e.g. 1000.00" required min="0">
                @error('amount')<small class="input-error">{{ $message }}</small>@enderror
            </label>
        </div>
        <label>
            <span>Description</span>
            <textarea class="@error('description') field-invalid @enderror" name="description">{{ old('description', $project->description ?? '') }}</textarea>
            @error('description')<small class="input-error">{{ $message }}</small>@enderror
        </label>
        <label>
            <span>Notes</span>
            <textarea class="@error('notes') field-invalid @enderror" name="notes">{{ old('notes', $project->notes ?? '') }}</textarea>
            @error('notes')<small class="input-error">{{ $message }}</small>@enderror
        </label>
        <div class="grid grid-2">
            <label>
                <span>Start Date</span>
                <input class="@error('start_date') field-invalid @enderror" type="date" name="start_date" value="{{ old('start_date', isset($project->start_date) ? \Illuminate\Support\Carbon::parse($project->start_date)->format('Y-m-d') : '') }}">
                @error('start_date')<small class="input-error">{{ $message }}</small>@enderror
            </label>
            <label>
                <span>End Date</span>
                <input class="@error('end_date') field-invalid @enderror" type="date" name="end_date" value="{{ old('end_date', isset($project->end_date) ? \Illuminate\Support\Carbon::parse($project->end_date)->format('Y-m-d') : '') }}">
                @error('end_date')<small class="input-error">{{ $message }}</small>@enderror
            </label>
        </div>
    </div>
</div>
