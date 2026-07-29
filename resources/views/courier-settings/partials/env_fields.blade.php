@php
    $fields = $partner[$env] ?? [];
@endphp

<!-- General Credentials Section -->
<div style="font-size: 0.85rem; font-weight: 700; color: var(--color-text-muted); text-transform: uppercase; margin-bottom: 12px; border-bottom: 1px solid var(--color-border); padding-bottom: 6px; margin-top: 12px;">
    General Credentials
</div>

<div style="display: flex; flex-direction: column; gap: 14px; margin-bottom: 20px;">
    <label style="display: flex; flex-direction: column; gap: 4px;">
        <span style="font-size: 0.8rem; font-weight: 600;">API Base URL</span>
        <input type="text" name="{{ $env }}[api_base_url]" value="{{ $fields['api_base_url'] ?? ($slug === 'bluedart' ? ($env === 'production' ? 'https://apigateway.bluedart.com' : 'https://apigateway-uat.bluedart.com') : '') }}" required placeholder="https://api-endpoint.com" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
    </label>

    @if($slug !== 'shreemaruti')
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
            <label style="display: flex; flex-direction: column; gap: 4px;">
                <span style="font-size: 0.8rem; font-weight: 600;">
                    @if($slug === 'bluedart') API Key / Token (Client ID) @else API Key / Token @endif
                </span>
                <input type="text" name="{{ $env }}[public_key]" value="{{ $fields['public_key'] ?? '' }}" placeholder="Enter Public Key" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
            </label>
            <label style="display: flex; flex-direction: column; gap: 4px;">
                <span style="font-size: 0.8rem; font-weight: 600;">
                    @if($slug === 'bluedart') API Secret (Client Secret) @else API Secret @endif
                </span>
                <input type="password" name="{{ $env }}[private_key]" value="{{ $fields['private_key'] ?? '' }}" placeholder="Enter Private Key" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
            </label>
        </div>
    @endif
</div>

<!-- Courier Specific Fields Section -->
@if($slug === 'bluedart')
    <div style="font-size: 0.85rem; font-weight: 700; color: var(--color-text-muted); text-transform: uppercase; margin-bottom: 12px; border-bottom: 1px solid var(--color-border); padding-bottom: 6px; margin-top: 24px;">
        Bluedart Specific Fields
    </div>
    
    <!-- JWT Token and Refresh Button -->
    <div style="display: grid; grid-template-columns: 1fr 140px; gap: 12px; align-items: flex-end; margin-bottom: 20px;">
        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.8rem; font-weight: 600;">JWT Authentication Token</span>
            <input type="text" id="token_{{ $env }}_{{ $slug }}" name="{{ $env }}[password]" value="{{ $fields['password'] ?? '' }}" placeholder="Generated JWT token value will appear here" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
        </label>
        <button type="button" class="btn btn-primary" onclick="refreshBlueDartToken('{{ $env }}')" style="padding: 10px; height: 44px; font-weight: 600; display: flex; justify-content: center; align-items: center; background: var(--color-brand-strong); color: #fff;">
            Refresh Token
        </button>
    </div>
    
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 20px;">
        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.8rem; font-weight: 600;">Customer Code (Account Code) *</span>
            <input type="text" name="{{ $env }}[client_code]" value="{{ $fields['client_code'] ?? '' }}" placeholder="Enter Customer Code (e.g. BOM00001)" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
        </label>
        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.8rem; font-weight: 600;">Login ID *</span>
            <input type="text" name="{{ $env }}[login_id]" value="{{ $fields['login_id'] ?? '' }}" placeholder="Enter Login ID" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
        </label>
    </div>
    
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 20px;">
        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.8rem; font-weight: 600;">Licence Key *</span>
            <input type="password" name="{{ $env }}[licence_key]" value="{{ $fields['licence_key'] ?? '' }}" placeholder="Enter Licence Key" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
        </label>
        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.8rem; font-weight: 600;">Tracking Licence Key *</span>
            <input type="password" name="{{ $env }}[tracking_licence_key]" value="{{ $fields['tracking_licence_key'] ?? '' }}" placeholder="Enter Tracking Licence Key" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
        </label>
    </div>

    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 20px;">
        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.8rem; font-weight: 600;">API Type (T/S) *</span>
            <select name="{{ $env }}[api_type]" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
                <option value="S" {{ ($fields['api_type'] ?? '') === 'S' ? 'selected' : '' }}>S = Shipping</option>
                <option value="T" {{ ($fields['api_type'] ?? '') === 'T' ? 'selected' : '' }}>T = Tracking</option>
            </select>
        </label>
    </div>

    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 20px;">
        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.8rem; font-weight: 600;">Origin Area *</span>
            <input type="text" name="{{ $env }}[origin_area]" value="{{ $fields['origin_area'] ?? '' }}" placeholder="Enter Origin Area (e.g. PNQ)" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
        </label>
        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.8rem; font-weight: 600;">Product Code *</span>
            <input type="text" name="{{ $env }}[product_code]" value="{{ $fields['product_code'] ?? '' }}" placeholder="Enter Product Code (e.g. A or E)" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
        </label>
    </div>

    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 20px;">
        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.8rem; font-weight: 600;">Sub Product Code *</span>
            <input type="text" name="{{ $env }}[sub_product_code]" value="{{ $fields['sub_product_code'] ?? '' }}" placeholder="Enter Sub Product Code (e.g. P or DP)" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
        </label>
        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.8rem; font-weight: 600;">Pack Type *</span>
            <input type="text" name="{{ $env }}[pack_type]" value="{{ $fields['pack_type'] ?? '' }}" placeholder="Enter Pack Type (e.g. B)" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
        </label>
    </div>

    <!-- Blue Dart Rate and Surcharge Configurations -->
    <div style="font-size: 0.85rem; font-weight: 700; color: var(--color-text-muted); text-transform: uppercase; margin-bottom: 12px; border-bottom: 1px solid var(--color-border); padding-bottom: 6px; margin-top: 24px;">
        Blue Dart Rate & Surcharge Configuration
    </div>

    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 16px; margin-bottom: 20px;">
        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.8rem; font-weight: 600;">Diesel Price (Rs./Litre)</span>
            <input type="number" step="0.01" name="{{ $env }}[diesel_price]" value="{{ $fields['diesel_price'] ?? '90' }}" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
        </label>
        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.8rem; font-weight: 600;">Docket Fee (Rs.)</span>
            <input type="number" step="0.01" name="{{ $env }}[docket_fee]" value="{{ $fields['docket_fee'] ?? '50' }}" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
        </label>
        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.8rem; font-weight: 600;">Volumetric Divisor</span>
            <input type="number" step="0.1" name="{{ $env }}[volumetric_divisor]" value="{{ $fields['volumetric_divisor'] ?? '3539.6' }}" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
        </label>
    </div>

    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 16px; margin-bottom: 20px;">
        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.8rem; font-weight: 600;">Min Weight (Kg)</span>
            <input type="number" step="0.01" name="{{ $env }}[min_weight]" value="{{ $fields['min_weight'] ?? '10' }}" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
        </label>
        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.8rem; font-weight: 600;">Min Base Freight (Rs.)</span>
            <input type="number" step="0.01" name="{{ $env }}[min_base_freight]" value="{{ $fields['min_base_freight'] ?? '150' }}" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
        </label>
        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.8rem; font-weight: 600;">RAS Rate (Rs./Kg)</span>
            <input type="number" step="0.01" name="{{ $env }}[ras_rate]" value="{{ $fields['ras_rate'] ?? '4' }}" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
        </label>
    </div>

    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 16px; margin-bottom: 20px;">
        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.8rem; font-weight: 600;">RVP Fee (Rs.)</span>
            <input type="number" step="0.01" name="{{ $env }}[rvp_fee]" value="{{ $fields['rvp_fee'] ?? '100' }}" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
        </label>
    </div>

    <div style="font-size: 0.8rem; font-weight: 700; color: var(--color-text-muted); margin-bottom: 8px; margin-top: 16px;">
        Zone Rates (Rs. / Kg)
    </div>
    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr 1fr 1fr; gap: 12px; margin-bottom: 20px;">
        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.75rem; font-weight: 600;">Zone 1</span>
            <input type="number" step="0.01" name="{{ $env }}[zone1_rate]" value="{{ $fields['zone1_rate'] ?? '8.60' }}" style="padding: 8px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.85rem; background: var(--color-background); color: var(--color-text);">
        </label>
        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.75rem; font-weight: 600;">Zone 2</span>
            <input type="number" step="0.01" name="{{ $env }}[zone2_rate]" value="{{ $fields['zone2_rate'] ?? '11.00' }}" style="padding: 8px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.85rem; background: var(--color-background); color: var(--color-text);">
        </label>
        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.75rem; font-weight: 600;">Zone 3</span>
            <input type="number" step="0.01" name="{{ $env }}[zone3_rate]" value="{{ $fields['zone3_rate'] ?? '12.00' }}" style="padding: 8px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.85rem; background: var(--color-background); color: var(--color-text);">
        </label>
        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.75rem; font-weight: 600;">Zone 4</span>
            <input type="number" step="0.01" name="{{ $env }}[zone4_rate]" value="{{ $fields['zone4_rate'] ?? '14.00' }}" style="padding: 8px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.85rem; background: var(--color-background); color: var(--color-text);">
        </label>
        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.75rem; font-weight: 600;">Zone 5</span>
            <input type="number" step="0.01" name="{{ $env }}[zone5_rate]" value="{{ $fields['zone5_rate'] ?? '20.00' }}" style="padding: 8px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.85rem; background: var(--color-background); color: var(--color-text);">
        </label>
    </div>
@endif

@if($slug === 'shreemaruti')
    <div style="font-size: 0.85rem; font-weight: 700; color: var(--color-text-muted); text-transform: uppercase; margin-bottom: 12px; border-bottom: 1px solid var(--color-border); padding-bottom: 6px; margin-top: 24px;">
        Shree Maruti Specific Fields
    </div>
    
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 20px;">
        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.8rem; font-weight: 600;">Client Code *</span>
            <input type="text" name="{{ $env }}[client_code]" value="{{ $fields['client_code'] ?? '' }}" placeholder="Enter Client Code" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
        </label>
        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.8rem; font-weight: 600;">Secret Key *</span>
            <input type="password" name="{{ $env }}[private_key]" value="{{ $fields['private_key'] ?? '' }}" placeholder="Enter Secret Key" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
        </label>
    </div>
    
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 20px;">
        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.8rem; font-weight: 600;">Username *</span>
            <input type="text" name="{{ $env }}[username]" value="{{ $fields['username'] ?? '' }}" placeholder="Enter Username" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
        </label>
        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.8rem; font-weight: 600;">Password *</span>
            <input type="password" name="{{ $env }}[password]" value="{{ $fields['password'] ?? '' }}" placeholder="Enter Password" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
        </label>
    </div>
@endif

@if($slug === 'shipmozo')
    <!-- Shipmozo Rate and Surcharge Configurations -->
    <div style="font-size: 0.85rem; font-weight: 700; color: var(--color-text-muted); text-transform: uppercase; margin-bottom: 12px; border-bottom: 1px solid var(--color-border); padding-bottom: 6px; margin-top: 24px;">
        Shipmozo Rate & Surcharge Configuration
    </div>

    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 16px; margin-bottom: 20px;">
        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.8rem; font-weight: 600;">Docket Fee (Rs.)</span>
            <input type="number" step="0.01" name="{{ $env }}[docket_fee]" value="{{ $fields['docket_fee'] ?? '0' }}" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
        </label>
        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.8rem; font-weight: 600;">Volumetric Divisor</span>
            <input type="number" step="0.1" name="{{ $env }}[volumetric_divisor]" value="{{ $fields['volumetric_divisor'] ?? '5000' }}" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
        </label>
        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.8rem; font-weight: 600;">Min Weight (Kg)</span>
            <input type="number" step="0.01" name="{{ $env }}[min_weight]" value="{{ $fields['min_weight'] ?? '0.5' }}" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
        </label>
    </div>

    <div style="font-size: 0.8rem; font-weight: 700; color: var(--color-text-muted); margin-bottom: 8px; margin-top: 16px;">
        Zone Rates (Rs. / Kg)
    </div>
    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr 1fr 1fr; gap: 12px; margin-bottom: 20px;">
        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.75rem; font-weight: 600;">Zone A (City)</span>
            <input type="number" step="0.01" name="{{ $env }}[zone1_rate]" value="{{ $fields['zone1_rate'] ?? '30.00' }}" style="padding: 8px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.85rem; background: var(--color-background); color: var(--color-text);">
        </label>
        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.75rem; font-weight: 600;">Zone B (State)</span>
            <input type="number" step="0.01" name="{{ $env }}[zone2_rate]" value="{{ $fields['zone2_rate'] ?? '41.00' }}" style="padding: 8px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.85rem; background: var(--color-background); color: var(--color-text);">
        </label>
        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.75rem; font-weight: 600;">Zone C (Metro)</span>
            <input type="number" step="0.01" name="{{ $env }}[zone3_rate]" value="{{ $fields['zone3_rate'] ?? '47.00' }}" style="padding: 8px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.85rem; background: var(--color-background); color: var(--color-text);">
        </label>
        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.75rem; font-weight: 600;">Zone D (ROI)</span>
            <input type="number" step="0.01" name="{{ $env }}[zone4_rate]" value="{{ $fields['zone4_rate'] ?? '53.00' }}" style="padding: 8px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.85rem; background: var(--color-background); color: var(--color-text);">
        </label>
        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.75rem; font-weight: 600;">Zone E (NE/JK)</span>
            <input type="number" step="0.01" name="{{ $env }}[zone5_rate]" value="{{ $fields['zone5_rate'] ?? '65.00' }}" style="padding: 8px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.85rem; background: var(--color-background); color: var(--color-text);">
        </label>
    </div>
@endif

<!-- Warehouse ID Selector -->
<div style="font-size: 0.85rem; font-weight: 700; color: var(--color-text-muted); text-transform: uppercase; margin-bottom: 12px; border-bottom: 1px solid var(--color-border); padding-bottom: 6px; margin-top: 24px;">
    Warehouse Setup
</div>
<label style="display: flex; flex-direction: column; gap: 4px; margin-bottom: 12px;">
    <span style="font-size: 0.8rem; font-weight: 600;">Default Warehouse ID</span>
    <select name="{{ $env }}[warehouse_id]" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
        <option value="">-- Choose a warehouse --</option>
        @foreach($warehouses as $wh)
            <option value="{{ $wh->warehouse_id }}" {{ ($fields['warehouse_id'] ?? '') === $wh->warehouse_id ? 'selected' : '' }}>
                {{ $wh->name }} ({{ $wh->warehouse_id }})
            </option>
        @endforeach
    </select>
</label>
