@extends('layouts.app')

@section('page_title', 'Profile')
@section('page_subtitle', 'Update your details, image, and password')

@section('content')
    <section class="grid grid-2">
        <div class="card card-pad">
            <div class="section-head">
                <div>
                    <h2>Profile Details</h2>
                    <p>Edit account details and upload an avatar.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="form-grid">
                @csrf
                @method('PUT')
                <label>
                    <span>Name</span>
                    <input type="text" name="name" value="{{ old('name', auth()->user()->name) }}" required>
                </label>
                <label>
                    <span>Email</span>
                    <input type="email" name="email" value="{{ old('email', auth()->user()->email) }}" required>
                </label>
                <label>
                    <span>Phone</span>
                    <input type="text" name="phone" value="{{ old('phone', auth()->user()->phone) }}">
                </label>
                <label>
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                        <span>Warehouse / Default Pickup Location</span>
                        <button type="button" class="btn" style="padding: 4px 10px; font-size: 0.78rem; border-radius: 6px;" onclick="openAddWarehouseModal()">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right:2px; vertical-align:middle; display:inline-block;"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                            Add Warehouse
                        </button>
                    </div>
                    <select name="warehouse">
                        <option value="">-- Choose a default warehouse --</option>
                        <option value="main-pune" {{ old('warehouse', auth()->user()->warehouse) === 'main-pune' ? 'selected' : '' }}>Main Warehouse — Pune, MH (411001)</option>
                        <option value="secondary-delhi" {{ old('warehouse', auth()->user()->warehouse) === 'secondary-delhi' ? 'selected' : '' }}>Secondary Warehouse — Delhi (110001)</option>
                        <option value="fulfillment-mumbai" {{ old('warehouse', auth()->user()->warehouse) === 'fulfillment-mumbai' ? 'selected' : '' }}>Fulfillment Center — Mumbai (400001)</option>
                        @if(isset($warehouses) && count($warehouses) > 0)
                            <optgroup label="Custom Warehouses">
                                @foreach($warehouses as $wh)
                                    <option value="{{ $wh->warehouse_id }}" {{ old('warehouse', auth()->user()->warehouse) === $wh->warehouse_id ? 'selected' : '' }}>
                                        {{ $wh->name }} — {{ $wh->city }}, {{ $wh->state }} ({{ $wh->pincode }}) [{{ $wh->warehouse_id }}]
                                    </option>
                                @endforeach
                            </optgroup>
                        @endif
                    </select>
                </label>
                <label>
                    <span>Profile Image</span>
                    <input type="file" name="profile_image" accept="image/*">
                </label>
                @if (auth()->user()->profile_image)
                    <div>
                        <div class="muted">Current image</div>
                        <img src="{{ asset('storage/' . auth()->user()->profile_image) }}" alt="Profile image" style="max-width:120px;border-radius:16px;">
                    </div>
                @endif
                <button class="btn btn-primary" type="submit">Update Profile</button>
            </form>
        </div>

        <div class="card card-pad">
            <div class="section-head">
                <div>
                    <h2>Change Password</h2>
                    <p>Keep the account secure with a new password.</p>
                </div>
            </div>
            <form method="POST" action="{{ route('password.update') }}" class="form-grid">
                @csrf
                @method('PUT')
                <label>
                    <span>Current Password</span>
                    <input type="password" name="current_password" required>
                </label>
                <label>
                    <span>New Password</span>
                    <input type="password" name="password" required>
                </label>
                <label>
                    <span>Confirm Password</span>
                    <input type="password" name="password_confirmation" required>
                </label>
                <button class="btn btn-primary" type="submit">Update Password</button>
            </form>
        </div>
    </section>

    {{-- Add Warehouse Modal --}}
    <div id="add-warehouse-modal" style="
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(15, 23, 42, 0.45);
        backdrop-filter: blur(5px);
        -webkit-backdrop-filter: blur(5px);
        z-index: 99999;
        align-items: center;
        justify-content: center;
        opacity: 0;
        transition: opacity 200ms ease;
    ">
        <div class="confirm-card" style="
            background: var(--color-surface);
            border: 1px solid var(--color-border);
            border-radius: 20px;
            box-shadow: 0 20px 50px rgba(15, 23, 42, 0.18);
            width: 100%;
            max-width: 580px;
            padding: 28px;
            transform: scale(0.95);
            transition: transform 200ms cubic-bezier(0.34, 1.56, 0.64, 1);
        ">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:18px;">
                <h2 style="font-size:1.3rem; font-weight:700; color:var(--color-text); margin:0;">Add Warehouse</h2>
                <button type="button" onclick="closeAddWarehouseModal()" style="background:none; border:none; color:var(--color-muted); cursor:pointer; padding:4px;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
            
            <form method="POST" action="{{ route('warehouses.store') }}" class="form-grid" style="display: flex; flex-direction: column; gap: 16px;">
                @csrf
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
                    <label>
                        <span style="font-weight:600; font-size:0.82rem; color:var(--color-muted); margin-bottom:6px; display:block;">Warehouse Name</span>
                        <input type="text" name="name" placeholder="e.g. Pune Central" required style="width:100%;">
                    </label>
                    <label>
                        <span style="font-weight:600; font-size:0.82rem; color:var(--color-muted); margin-bottom:6px; display:block;">Organization Name</span>
                        <input type="text" name="organization_name" placeholder="e.g. Plantsguru Pvt Ltd" required style="width:100%;">
                    </label>
                </div>
                
                <label>
                    <span style="font-weight:600; font-size:0.82rem; color:var(--color-muted); margin-bottom:6px; display:block;">User Name</span>
                    <input type="text" name="user_name" placeholder="e.g. Warehouse Manager" required style="width:100%;">
                </label>
                
                <label>
                    <span style="font-weight:600; font-size:0.82rem; color:var(--color-muted); margin-bottom:6px; display:block;">Street Address</span>
                    <input type="text" name="street" placeholder="e.g. Flat 101, Phase 2" required style="width:100%;">
                </label>
                
                <label>
                    <span style="font-weight:600; font-size:0.82rem; color:var(--color-muted); margin-bottom:6px; display:block;">Optional Field (Building/landmark)</span>
                    <input type="text" name="optional_field" placeholder="e.g. Near Metro Station" style="width:100%;">
                </label>
                
                <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:16px;">
                    <label>
                        <span style="font-weight:600; font-size:0.82rem; color:var(--color-muted); margin-bottom:6px; display:block;">City</span>
                        <input type="text" name="city" placeholder="e.g. Pune" required style="width:100%;">
                    </label>
                    <label>
                        <span style="font-weight:600; font-size:0.82rem; color:var(--color-muted); margin-bottom:6px; display:block;">Pincode</span>
                        <input type="text" name="pincode" placeholder="e.g. 411001" required style="width:100%;">
                    </label>
                    <label>
                        <span style="font-weight:600; font-size:0.82rem; color:var(--color-muted); margin-bottom:6px; display:block;">State</span>
                        <input type="text" name="state" placeholder="e.g. Maharashtra" required style="width:100%;">
                    </label>
                </div>
                
                <div style="display:flex; gap:12px; justify-content:flex-end; margin-top:8px;">
                    <button type="button" class="btn" onclick="closeAddWarehouseModal()">Cancel</button>
                    <button class="btn btn-primary" type="submit">Save Warehouse</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Warehouse Created Success Modal --}}
    @if (session('status') === 'warehouse-created')
        <div id="warehouse-success-modal" style="
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(15, 23, 42, 0.45);
            backdrop-filter: blur(5px);
            -webkit-backdrop-filter: blur(5px);
            z-index: 99999;
            display: flex;
            align-items: center;
            justify-content: center;
        ">
            <div class="confirm-card" style="
                background: var(--color-surface);
                border: 1px solid var(--color-border);
                border-radius: 20px;
                box-shadow: 0 20px 50px rgba(15, 23, 42, 0.18);
                width: 100%;
                max-width: 480px;
                padding: 28px;
                text-align: center;
            ">
                <div style="
                    display: inline-flex;
                    align-items: center;
                    justify-content: center;
                    width: 56px;
                    height: 56px;
                    border-radius: 50%;
                    background: var(--color-brand-soft);
                    color: var(--color-brand-strong);
                    margin-bottom: 18px;
                ">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                </div>
                <h3 style="font-size:1.2rem; font-weight:700; margin-bottom:8px; color:var(--color-text); margin-top:0;">Warehouse Created!</h3>
                <p style="font-size:0.9rem; color:var(--color-muted); line-height:1.5; margin-bottom:20px;">
                    Your new pickup warehouse has been registered.
                </p>
                <div style="background:var(--color-surface-alt); border:1px solid var(--color-border); border-radius:10px; padding:12px; margin-bottom:24px;">
                    <div style="font-size:0.75rem; color:var(--color-muted); text-transform:uppercase; font-weight:600; letter-spacing:0.05em; margin-bottom:4px;">Generated Warehouse ID</div>
                    <code style="font-family:'IBM Plex Mono',monospace; font-size:1.15rem; font-weight:700; color:var(--color-brand-strong);">{{ session('created_warehouse_id') }}</code>
                </div>
                <button type="button" class="btn btn-primary" style="width:100%; padding:10px;" onclick="document.getElementById('warehouse-success-modal').style.display='none'">Awesome</button>
            </div>
        </div>
    @endif

    <script>
        function openAddWarehouseModal() {
            const modal = document.getElementById('add-warehouse-modal');
            const card = modal.querySelector('.confirm-card');
            modal.style.display = 'flex';
            requestAnimationFrame(() => {
                modal.style.opacity = '1';
                card.style.transform = 'scale(1)';
            });
        }
        
        function closeAddWarehouseModal() {
            const modal = document.getElementById('add-warehouse-modal');
            const card = modal.querySelector('.confirm-card');
            modal.style.opacity = '0';
            card.style.transform = 'scale(0.95)';
            setTimeout(() => {
                modal.style.display = 'none';
            }, 200);
        }
    </script>
@endsection
