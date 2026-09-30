@php
    $fields = $partner[$env] ?? [];
@endphp

<!-- General Credentials Section -->
<div style="font-size: 0.85rem; font-weight: 700; color: var(--color-text-muted); text-transform: uppercase; margin-bottom: 12px; border-bottom: 1px solid var(--color-border); padding-bottom: 6px; margin-top: 12px;">
    General Credentials
</div>

<div style="display: flex; flex-direction: column; gap: 14px; margin-bottom: 20px;">
    @php
        $defaultUrl = '';
        if ($slug === 'bluedart') {
            $defaultUrl = $env === 'production' ? 'https://apigateway.bluedart.com' : 'https://apigateway-uat.bluedart.com';
        } elseif ($slug === 'shreemaruti') {
            $defaultUrl = $env === 'production' ? 'https://bookingapis.innofulfill.com/shipment/clientbooking_v6' : 'https://bookingapis.innofulfill.com/shipment/clientbookingbeta_v6';
        } elseif ($slug === 'shipmozo') {
            $defaultUrl = $env === 'production' ? 'https://shipping-api.com/app/api/v1' : 'https://sandbox.shipping-api.com/app/api/v1';
        }
    @endphp
    <label style="display: flex; flex-direction: column; gap: 4px;">
        <span style="font-size: 0.8rem; font-weight: 600;">API Base URL</span>
        <input type="text" name="{{ $env }}[api_base_url]" value="{{ $fields['api_base_url'] ?? $defaultUrl }}" required placeholder="https://api-endpoint.com" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
    </label>

    @if($slug !== 'shreemaruti')
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
            <label style="display: flex; flex-direction: column; gap: 4px;">
                <span style="font-size: 0.8rem; font-weight: 600;">
                    {{ $slug === 'bluedart' ? 'Client ID' : 'Public Key' }}
                </span>
                <input type="text" name="{{ $env }}[public_key]" value="{{ $fields['public_key'] ?? '' }}" placeholder="Enter {{ $slug === 'bluedart' ? 'Client ID' : 'Public Key' }}" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
            </label>
            <label style="display: flex; flex-direction: column; gap: 4px;">
                <span style="font-size: 0.8rem; font-weight: 600;">
                    {{ $slug === 'bluedart' ? 'Client Secret' : 'Private Key' }}
                </span>
                <input type="password" name="{{ $env }}[private_key]" value="{{ $fields['private_key'] ?? '' }}" placeholder="Enter {{ $slug === 'bluedart' ? 'Client Secret' : 'Private Key' }}" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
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
            <span style="font-size: 0.8rem; font-weight: 600;">Fuel Surcharge (%)</span>
            <input type="number" step="0.01" min="0" max="100" name="{{ $env }}[fuel_surcharge]" value="{{ $fields['fuel_surcharge'] ?? '20' }}" placeholder="e.g. 20 for 20%" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
        </label>
        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.8rem; font-weight: 600;">GST Rate (%)</span>
            <input type="number" step="0.01" min="0" max="100" name="{{ $env }}[gst_percentage]" value="{{ $fields['gst_percentage'] ?? '18' }}" placeholder="e.g. 18 for 18%" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
        </label>
        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.8rem; font-weight: 600;">Docket Fee (Rs.)</span>
            <input type="number" step="0.01" name="{{ $env }}[docket_fee]" value="{{ $fields['docket_fee'] ?? '50' }}" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
        </label>
    </div>

    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 16px; margin-bottom: 20px;">
        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.8rem; font-weight: 600;">Volumetric Divisor</span>
            <input type="number" step="0.1" name="{{ $env }}[volumetric_divisor]" value="{{ $fields['volumetric_divisor'] ?? '3539.6' }}" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
        </label>
        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.8rem; font-weight: 600;">Min Weight (Kg)</span>
            <input type="number" step="0.01" name="{{ $env }}[min_weight]" value="{{ $fields['min_weight'] ?? '10' }}" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
        </label>
        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.8rem; font-weight: 600;">Min Base Freight (Rs.)</span>
            <input type="number" step="0.01" name="{{ $env }}[min_base_freight]" value="{{ $fields['min_base_freight'] ?? '150' }}" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
        </label>
    </div>

    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 16px; margin-bottom: 20px;">
        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.8rem; font-weight: 600;">RAS Rate (Rs./Kg)</span>
            <input type="number" step="0.01" name="{{ $env }}[ras_rate]" value="{{ $fields['ras_rate'] ?? '4' }}" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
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
    <div style="font-size: 0.85rem; font-weight: 700; color: var(--color-text-muted); text-transform: uppercase; margin-bottom: 8px; border-bottom: 1px solid var(--color-border); padding-bottom: 6px; margin-top: 24px;">
        Shree Maruti Courier Credentials & Settings (API v6)
    </div>
    
    <!-- Growdesk Token Key -->
    <div style="margin-bottom: 20px;">
        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.8rem; font-weight: 600;">Growdesk Token Key (token_key) *</span>
            <input type="password" name="{{ $env }}[token_key]" value="{{ $fields['token_key'] ?? ($fields['growdesk_token_key'] ?? '') }}" placeholder="Enter Token Key for Growdesk Maruti Token API" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
        </label>
    </div>

    <!-- Client Identification -->
    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 16px; margin-bottom: 20px;">
        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.8rem; font-weight: 600;">Client Name</span>
            <input type="text" name="{{ $env }}[client_name]" value="{{ $fields['client_name'] ?? '' }}" placeholder="e.g. Plantsguru" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
        </label>

        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.8rem; font-weight: 600;">Client Code (clientcode) *</span>
            <input type="text" name="{{ $env }}[client_code]" value="{{ $fields['client_code'] ?? '' }}" placeholder="e.g. 100234" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
        </label>

        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.8rem; font-weight: 600;">Client Ref ID</span>
            <input type="text" name="{{ $env }}[client_ref_id]" value="{{ $fields['client_ref_id'] ?? '' }}" placeholder="Same as Client Code" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
        </label>
    </div>

    <!-- API Secret Key (Environment Specific) -->
    <div style="margin-bottom: 20px;">
        @if($env === 'production')
            <label style="display: flex; flex-direction: column; gap: 4px;">
                <span style="font-size: 0.8rem; font-weight: 600;">Courier API Secret Key – Prod (secretkey) *</span>
                <input type="password" name="production[secret_key_prod]" value="{{ $fields['secret_key_prod'] ?? ($fields['private_key'] ?? '') }}" placeholder="Enter Live Secret Key issued by Shree Maruti" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
            </label>
        @else
            <label style="display: flex; flex-direction: column; gap: 4px;">
                <span style="font-size: 0.8rem; font-weight: 600;">Courier API Secret Key - Beta (secretkey) *</span>
                <input type="password" name="test[secret_key_beta]" value="{{ $fields['secret_key_beta'] ?? '' }}" placeholder="Enter Beta Secret Key issued by Shree Maruti" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
            </label>
        @endif
    </div>

    <!-- Optional Legacy Fields (Collapsible / Secondary) -->
    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 16px; margin-bottom: 20px; opacity: 0.85;">
        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.8rem; font-weight: 600;">User ID (Optional)</span>
            <input type="text" name="{{ $env }}[user_id]" value="{{ $fields['user_id'] ?? '' }}" placeholder="ClientRefID / UserID" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
        </label>

        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.8rem; font-weight: 600;">Username (Legacy)</span>
            <input type="text" name="{{ $env }}[username]" value="{{ $fields['username'] ?? '' }}" placeholder="Optional in v6" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
        </label>

        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.8rem; font-weight: 600;">Password (Legacy)</span>
            <input type="password" name="{{ $env }}[password]" value="{{ $fields['password'] ?? '' }}" placeholder="Optional in v6" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
        </label>
    </div>


    <!-- Shipping Modes & Configurations -->
    <div style="font-size: 0.85rem; font-weight: 700; color: var(--color-text-muted); text-transform: uppercase; margin-bottom: 12px; border-bottom: 1px solid var(--color-border); padding-bottom: 6px; margin-top: 16px;">
        Shipping Service Preferences
    </div>
    
    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr 1fr; gap: 16px; margin-bottom: 20px;">
        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.8rem; font-weight: 600;">Shipment Type</span>
            <select name="{{ $env }}[shipment_type]" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
                <option value="Dox" {{ ($fields['shipment_type'] ?? '') === 'Dox' ? 'selected' : '' }}>Dox</option>
                <option value="Non Dox" {{ ($fields['shipment_type'] ?? 'Non Dox') === 'Non Dox' ? 'selected' : '' }}>Non Dox</option>
            </select>
        </label>

        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.8rem; font-weight: 600;">Shipping Mode</span>
            <select name="{{ $env }}[shipping_mode]" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
                <option value="Surface" {{ ($fields['shipping_mode'] ?? 'Surface') === 'Surface' ? 'selected' : '' }}>Surface</option>
                <option value="Air" {{ ($fields['shipping_mode'] ?? '') === 'Air' ? 'selected' : '' }}>Air</option>
            </select>
        </label>

        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.8rem; font-weight: 600;">Service Type</span>
            <select name="{{ $env }}[service_type]" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
                <option value="Standard" {{ ($fields['service_type'] ?? 'Standard') === 'Standard' ? 'selected' : '' }}>Standard</option>
                <option value="fastTrack" {{ ($fields['service_type'] ?? '') === 'fastTrack' ? 'selected' : '' }}>fastTrack</option>
            </select>
        </label>

        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.8rem; font-weight: 600;">Is DP *</span>
            <select name="{{ $env }}[is_dp]" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
                <option value="0" {{ ((string)($fields['is_dp'] ?? '0')) === '0' ? 'selected' : '' }}>0</option>
                <option value="1" {{ ((string)($fields['is_dp'] ?? '')) === '1' ? 'selected' : '' }}>1</option>
            </select>
        </label>
    </div>

    <!-- Fuel Surcharge & GST Configuration -->
    <div style="font-size: 0.85rem; font-weight: 700; color: var(--color-text-muted); text-transform: uppercase; margin-bottom: 12px; border-bottom: 1px solid var(--color-border); padding-bottom: 6px; margin-top: 20px;">
        Surcharge & Tax Preferences
    </div>

    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 20px;">
        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.8rem; font-weight: 600;">Fuel & Surcharge (%)</span>
            <input type="number" step="0.01" min="0" max="100" name="{{ $env }}[fuel_surcharge]" value="{{ $fields['fuel_surcharge'] ?? '0' }}" placeholder="e.g. 10 for 10%" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
        </label>

        <label style="display: flex; flex-direction: column; gap: 4px;">
            <span style="font-size: 0.8rem; font-weight: 600;">GST Rate (%)</span>
            <input type="number" step="0.01" min="0" max="100" name="{{ $env }}[gst_percentage]" value="{{ $fields['gst_percentage'] ?? '18' }}" placeholder="e.g. 18 for 18%" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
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
                {{ $wh->address_title }} ({{ $wh->warehouse_id }})
            </option>
        @endforeach
    </select>
</label>
