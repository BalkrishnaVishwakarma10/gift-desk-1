@extends('layouts.app')

@section('page_title', 'Courier Configuration')
@section('page_subtitle', 'Manage multiple shipping integrations, API credentials, and review courier endpoints')

@section('page_actions')
    <button type="button" class="btn" style="background: var(--color-brand-soft); color: var(--color-brand-strong); border: none; display: flex; align-items: center; gap: 6px;" onclick="openAddPartnerModal()">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M12 5v14"/></svg>
        Add Partner
    </button>
@endsection

@section('content')
<div style="display: flex; flex-direction: column; gap: 24px;">
    {{-- Session alerts --}}
    @if(session('status'))
        <div class="alert alert-success" style="display: flex; align-items: center; gap: 8px;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
            @if(session('status') === 'partner-added') Partner added successfully. @endif
            @if(session('status') === 'partner-updated') Partner updated successfully. @endif
            @if(session('status') === 'partner-deleted') Partner deleted successfully. @endif
            @if(session('status') === 'partner-status-toggled') Partner status toggled successfully. @endif
            @if(session('status') === 'api-added') Custom API added successfully. @endif
            @if(session('status') === 'api-deleted') Custom API deleted successfully. @endif
        </div>
    @endif

    {{-- Main Partners Table --}}
    <div class="card table-wrap">
        <table id="partners-table" style="width: 100%; border-collapse: collapse; text-align: left;">
            <thead>
                <tr>
                    <th style="padding: 12px 16px;">Partner Name</th>
                    <th style="padding: 12px 16px;">API Base URL</th>
                    <th style="padding: 12px 16px;">Default Warehouse ID</th>
                    <th style="padding: 12px 16px;">Status</th>
                    <th style="padding: 12px 16px; text-align: right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($partners as $partner)
                    <tr style="border-bottom: 1px solid var(--color-border);">
                        <td style="padding: 16px; font-weight: 600;">{{ $partner['name'] }}</td>
                        <td style="padding: 16px; font-family: monospace; font-size: 0.85rem;">{{ $partner['api_base_url'] }}</td>
                        <td style="padding: 16px;">
                            @if($partner['warehouse_id'])
                                <code style="background: rgba(0,0,0,0.05); padding: 2px 6px; border-radius: 4px; font-size: 0.85rem;">{{ $partner['warehouse_id'] }}</code>
                            @else
                                <span class="muted">—</span>
                            @endif
                        </td>
                        <td style="padding: 16px;">
                            <form action="{{ route('courier-settings.toggle', $partner['id']) }}" method="POST" style="margin: 0;">
                                @csrf
                                @method('PATCH')
                                <button type="submit" style="background: none; border: none; padding: 0; cursor: pointer;">
                                    @if($partner['is_active'])
                                        <span class="badge badge-success">Active</span>
                                    @else
                                        <span class="badge badge-warning">Inactive</span>
                                    @endif
                                </button>
                            </form>
                        </td>
                        <td style="padding: 16px; text-align: right; display: flex; align-items: center; justify-content: flex-end; gap: 8px;">
                            <button type="button" class="btn" style="padding: 6px 12px; font-size: 0.8rem; background: rgba(255,255,255,0.05); border: 1px solid var(--color-border);" onclick="testRowConnection('{{ $partner['api_base_url'] }}', '{{ $partner['public_key'] }}', '{{ $partner['private_key'] }}', '{{ $partner['client_code'] ?? '' }}', '{{ $partner['username'] ?? '' }}', '{{ $partner['password'] ?? '' }}', this)">
                                Test
                            </button>
                            <button type="button" class="btn" style="padding: 6px 12px; font-size: 0.8rem; background: rgba(0,0,0,0.02); border: 1px solid var(--color-border);" onclick="openViewPartnerModal({{ json_encode($partner) }})">
                                View
                            </button>
                            <form action="{{ route('courier-settings.destroy', $partner['id']) }}" method="POST" style="margin: 0;" onsubmit="return confirm('Delete this courier partner?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger" style="padding: 6px 12px; font-size: 0.8rem;">
                                    Delete
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="padding: 40px; text-align: center; color: var(--color-text-muted);">
                            No courier partners configured. Click "Add Partner" to set one up.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- ── VIEW PARTNER MODAL ───────────────────────── --}}
<div id="view-partner-modal" class="modal-backdrop" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 200; align-items: center; justify-content: center;">
    <div class="card card-pad" style="width: 100%; max-width: 550px; position: relative;">
        <button type="button" onclick="closeViewPartnerModal()" style="position: absolute; right: 16px; top: 16px; background: none; border: none; cursor: pointer; color: var(--color-text-muted);">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
        <h3 style="margin-top: 0; margin-bottom: 20px; font-weight: 600; font-size: 1.1rem; border-bottom: 1px solid var(--color-border); padding-bottom: 12px; display: flex; align-items: center; gap: 8px;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
            Partner Details: <span id="view_partner_title"></span>
        </h3>
        
        <div style="display: flex; flex-direction: column; gap: 14px; font-size: 0.9rem; color: var(--color-text);">
            <div style="display: flex; justify-content: space-between; border-bottom: 1px dashed var(--color-border); padding-bottom: 8px;">
                <span class="muted">Partner Name</span>
                <strong id="detail_name"></strong>
            </div>
            <div style="display: flex; justify-content: space-between; border-bottom: 1px dashed var(--color-border); padding-bottom: 8px;">
                <span class="muted">API Base URL</span>
                <span id="detail_api_base_url" style="font-family: monospace; font-size: 0.85rem;"></span>
            </div>
            <div style="display: flex; justify-content: space-between; border-bottom: 1px dashed var(--color-border); padding-bottom: 8px;">
                <span class="muted">Public Key</span>
                <span id="detail_public_key" style="font-family: monospace; font-size: 0.85rem;"></span>
            </div>
            <div style="display: flex; justify-content: space-between; border-bottom: 1px dashed var(--color-border); padding-bottom: 8px;">
                <span class="muted">Private Key</span>
                <span id="detail_private_key" style="font-family: monospace; font-size: 0.85rem;"></span>
            </div>
            <div style="display: flex; justify-content: space-between; border-bottom: 1px dashed var(--color-border); padding-bottom: 8px;">
                <span class="muted">Client Code</span>
                <span id="detail_client_code" style="font-family: monospace; font-size: 0.85rem;"></span>
            </div>
            <div style="display: flex; justify-content: space-between; border-bottom: 1px dashed var(--color-border); padding-bottom: 8px;">
                <span class="muted">Username</span>
                <span id="detail_username" style="font-size: 0.85rem;"></span>
            </div>
            <div style="display: flex; justify-content: space-between; border-bottom: 1px dashed var(--color-border); padding-bottom: 8px;">
                <span class="muted">Password</span>
                <span id="detail_password" style="font-family: monospace; font-size: 0.85rem;"></span>
            </div>
            <div style="display: flex; justify-content: space-between; border-bottom: 1px dashed var(--color-border); padding-bottom: 8px;">
                <span class="muted">Default Warehouse ID</span>
                <code id="detail_warehouse_id" style="font-size: 0.85rem;"></code>
            </div>
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <span class="muted">Status</span>
                <span id="detail_status"></span>
            </div>
        </div>
        
        <div style="margin-top: 24px; border-top: 1px solid var(--color-border); padding-top: 16px; display: flex; justify-content: space-between; align-items: center;">
            <div style="display: flex; gap: 8px;">
                <button type="button" class="btn" style="background: var(--color-brand-soft); color: var(--color-brand-strong); border: none;" onclick="triggerEditFromView()">
                    Edit
                </button>
                <button type="button" class="btn btn-primary" onclick="triggerApiListFromView()">
                    API List
                </button>
            </div>
            <button type="button" class="btn" onclick="closeViewPartnerModal()">Close</button>
        </div>
    </div>
</div>

{{-- ── ADD PARTNER MODAL ───────────────────────── --}}
<div id="add-partner-modal" class="modal-backdrop" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 200; align-items: center; justify-content: center;">
    <div class="card card-pad" style="width: 100%; max-width: 550px; position: relative;">
        <button type="button" onclick="closeAddPartnerModal()" style="position: absolute; right: 16px; top: 16px; background: none; border: none; cursor: pointer; color: var(--color-text-muted);">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
        <h3 style="margin-top: 0; margin-bottom: 20px; font-weight: 600; font-size: 1.1rem; border-bottom: 1px solid var(--color-border); padding-bottom: 12px;">Add Courier Partner</h3>
        <form method="POST" action="{{ route('courier-settings.store') }}">
            @csrf
            <div style="display: flex; flex-direction: column; gap: 14px;">
                <label style="display: flex; flex-direction: column; gap: 4px;">
                    <span style="font-size: 0.8rem; font-weight: 600;">Partner Name</span>
                    <input type="text" name="name" required placeholder="e.g. Shipmozo, Shree Maruti" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
                </label>
                <label style="display: flex; flex-direction: column; gap: 4px;">
                    <span style="font-size: 0.8rem; font-weight: 600;">API Base URL</span>
                    <input type="text" name="api_base_url" required placeholder="https://shipping-api.com/app/api/v1" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
                </label>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <label style="display: flex; flex-direction: column; gap: 4px;">
                        <span style="font-size: 0.8rem; font-weight: 600;">Public Key</span>
                        <input type="text" name="public_key" placeholder="Enter Public Key" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
                    </label>
                    <label style="display: flex; flex-direction: column; gap: 4px;">
                        <span style="font-size: 0.8rem; font-weight: 600;">Private Key</span>
                        <input type="password" name="private_key" placeholder="Enter Private Key" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
                    </label>
                </div>
                <div style="display: flex; flex-direction: column; gap: 8px; border: 1px dashed var(--color-border); padding: 12px; border-radius: 8px; background: rgba(255,255,255,0.01);">
                    <div style="font-size: 0.8rem; font-weight: 700; color: var(--color-text-muted); text-transform: uppercase; margin-bottom: 4px;">Custom Auth (Optional)</div>
                    <label style="display: flex; flex-direction: column; gap: 4px; margin-bottom: 6px;">
                        <span style="font-size: 0.8rem; font-weight: 600;">Client Code</span>
                        <input type="text" name="client_code" placeholder="Client Code" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
                    </label>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                        <label style="display: flex; flex-direction: column; gap: 4px;">
                            <span style="font-size: 0.8rem; font-weight: 600;">Username</span>
                            <input type="text" name="username" placeholder="Login Username" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
                        </label>
                        <label style="display: flex; flex-direction: column; gap: 4px;">
                            <span style="font-size: 0.8rem; font-weight: 600;">Password</span>
                            <input type="password" name="password" placeholder="Login Password" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
                        </label>
                    </div>
                </div>
                <label style="display: flex; flex-direction: column; gap: 4px;">
                    <span style="font-size: 0.8rem; font-weight: 600;">Default Warehouse ID</span>
                    <select name="warehouse_id" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
                        <option value="">-- Choose a warehouse --</option>
                        @foreach($warehouses as $wh)
                            <option value="{{ $wh->warehouse_id }}">{{ $wh->name }} ({{ $wh->warehouse_id }})</option>
                        @endforeach
                    </select>
                </label>
                <label style="display: flex; align-items: center; gap: 8px; margin-top: 6px; cursor: pointer;">
                    <input type="checkbox" name="is_active" value="1" checked style="width: 16px; height: 16px; accent-color: var(--color-brand);">
                    <span style="font-size: 0.85rem; font-weight: 600;">Set as Active Partner</span>
                </label>
            </div>
            <div style="margin-top: 20px; border-top: 1px solid var(--color-border); padding-top: 14px; display: flex; justify-content: flex-end; gap: 10px;">
                <button type="button" class="btn" onclick="closeAddPartnerModal()">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Partner</button>
            </div>
        </form>
    </div>
</div>

{{-- ── EDIT PARTNER MODAL ───────────────────────── --}}
<div id="edit-partner-modal" class="modal-backdrop" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 200; align-items: center; justify-content: center;">
    <div class="card card-pad" style="width: 100%; max-width: 550px; position: relative;">
        <button type="button" onclick="closeEditPartnerModal()" style="position: absolute; right: 16px; top: 16px; background: none; border: none; cursor: pointer; color: var(--color-text-muted);">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
        <h3 style="margin-top: 0; margin-bottom: 20px; font-weight: 600; font-size: 1.1rem; border-bottom: 1px solid var(--color-border); padding-bottom: 12px;">Edit Courier Partner</h3>
        <form id="edit-partner-form" method="POST" action="">
            @csrf
            @method('PUT')
            <div style="display: flex; flex-direction: column; gap: 14px;">
                <label style="display: flex; flex-direction: column; gap: 4px;">
                    <span style="font-size: 0.8rem; font-weight: 600;">Partner Name</span>
                    <input type="text" name="name" id="edit_name" required style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
                </label>
                <label style="display: flex; flex-direction: column; gap: 4px;">
                    <span style="font-size: 0.8rem; font-weight: 600;">API Base URL</span>
                    <input type="text" name="api_base_url" id="edit_api_base_url" required style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
                </label>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <label style="display: flex; flex-direction: column; gap: 4px;">
                        <span style="font-size: 0.8rem; font-weight: 600;">Public Key</span>
                        <input type="text" name="public_key" id="edit_public_key" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
                    </label>
                    <label style="display: flex; flex-direction: column; gap: 4px;">
                        <span style="font-size: 0.8rem; font-weight: 600;">Private Key</span>
                        <input type="password" name="private_key" id="edit_private_key" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
                    </label>
                </div>
                <div style="display: flex; flex-direction: column; gap: 8px; border: 1px dashed var(--color-border); padding: 12px; border-radius: 8px; background: rgba(255,255,255,0.01);">
                    <div style="font-size: 0.8rem; font-weight: 700; color: var(--color-text-muted); text-transform: uppercase; margin-bottom: 4px;">Maruti / Custom Auth (Optional)</div>
                    <label style="display: flex; flex-direction: column; gap: 4px; margin-bottom: 6px;">
                        <span style="font-size: 0.8rem; font-weight: 600;">Client Code</span>
                        <input type="text" name="client_code" id="edit_client_code" placeholder="Shree Maruti Client Code" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
                    </label>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                        <label style="display: flex; flex-direction: column; gap: 4px;">
                            <span style="font-size: 0.8rem; font-weight: 600;">Username</span>
                            <input type="text" name="username" id="edit_username" placeholder="Login Username" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
                        </label>
                        <label style="display: flex; flex-direction: column; gap: 4px;">
                            <span style="font-size: 0.8rem; font-weight: 600;">Password</span>
                            <input type="password" name="password" id="edit_password" placeholder="Login Password" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
                        </label>
                    </div>
                </div>
                <label style="display: flex; flex-direction: column; gap: 4px;">
                    <span style="font-size: 0.8rem; font-weight: 600;">Default Warehouse ID</span>
                    <select name="warehouse_id" id="edit_warehouse_id" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
                        <option value="">-- Choose a warehouse --</option>
                        @foreach($warehouses as $wh)
                            <option value="{{ $wh->warehouse_id }}">{{ $wh->name }} ({{ $wh->warehouse_id }})</option>
                        @endforeach
                    </select>
                </label>
                <label style="display: flex; align-items: center; gap: 8px; margin-top: 6px; cursor: pointer;">
                    <input type="checkbox" name="is_active" id="edit_is_active" value="1" style="width: 16px; height: 16px; accent-color: var(--color-brand);">
                    <span style="font-size: 0.85rem; font-weight: 600;">Set as Active Partner</span>
                </label>
            </div>
            <div style="margin-top: 20px; border-top: 1px solid var(--color-border); padding-top: 14px; display: flex; justify-content: flex-end; gap: 10px;">
                <button type="button" class="btn" onclick="closeEditPartnerModal()">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

{{-- ── COURIER APIS LIST MODAL ────────────────── --}}
<div id="apis-list-modal" class="modal-backdrop" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 210; align-items: center; justify-content: center;">
    <div class="card card-pad" style="width: 90%; max-width: 900px; height: 85vh; display: flex; flex-direction: column; position: relative; padding: 24px;">
        <button type="button" onclick="closeApiListModal()" style="position: absolute; right: 20px; top: 20px; background: none; border: none; cursor: pointer; color: var(--color-text-muted); z-index: 10;">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
        
        <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--color-border); padding-bottom: 12px; margin-bottom: 16px;">
            <h3 style="margin: 0; font-weight: 600; font-size: 1.25rem; display: flex; align-items: center; gap: 8px;">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1-2.5-2.5Z"/><path d="M6 6h10M6 10h10"/></svg>
                APIs for Partner: <span id="apis_partner_name"></span>
            </h3>
            
            <button type="button" class="btn" style="background: var(--color-brand-soft); color: var(--color-brand-strong); border: none;" onclick="toggleAddApiForm()">
                + Add Custom API
            </button>
        </div>

        {{-- Add Custom API Form --}}
        <div id="add-api-section" style="display: none; background: rgba(0,0,0,0.02); border: 1px solid var(--color-border); border-radius: 8px; padding: 16px; margin-bottom: 20px;">
            <h4 style="margin-top: 0; margin-bottom: 12px; font-weight: 600;">Add Custom Endpoint</h4>
            <form id="add-api-form" method="POST" action="">
                @csrf
                <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; margin-bottom: 12px;">
                    <label style="display: flex; flex-direction: column; gap: 4px;">
                        <span style="font-size: 0.8rem; font-weight: 600;">API Name</span>
                        <input type="text" name="name" required placeholder="e.g. Rate-Calculator API" style="padding: 8px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.85rem; background: var(--color-background); color: var(--color-text);">
                    </label>
                    <label style="display: flex; flex-direction: column; gap: 4px;">
                        <span style="font-size: 0.8rem; font-weight: 600;">Method</span>
                        <select name="method" required style="padding: 8px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.85rem; background: var(--color-background); color: var(--color-text);">
                            <option value="GET">GET</option>
                            <option value="POST">POST</option>
                            <option value="PUT">PUT</option>
                            <option value="DELETE">DELETE</option>
                            <option value="PATCH">PATCH</option>
                        </select>
                    </label>
                    <label style="display: flex; flex-direction: column; gap: 4px;">
                        <span style="font-size: 0.8rem; font-weight: 600;">Endpoint</span>
                        <input type="text" name="endpoint" required placeholder="e.g. /rate-calculator" style="padding: 8px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.85rem; background: var(--color-background); color: var(--color-text);">
                    </label>
                </div>
                <div style="margin-bottom: 12px;">
                    <label style="display: flex; flex-direction: column; gap: 4px;">
                        <span style="font-size: 0.8rem; font-weight: 600;">Description</span>
                        <textarea name="description" placeholder="Enter API description..." rows="2" style="padding: 8px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.85rem; background: var(--color-background); color: var(--color-text); font-family: inherit; resize: vertical;"></textarea>
                    </label>
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 8px;">
                    <button type="button" class="btn" style="padding: 6px 12px;" onclick="toggleAddApiForm()">Cancel</button>
                    <button type="submit" class="btn btn-primary" style="padding: 6px 12px;">Save API</button>
                </div>
            </form>
        </div>
        
        {{-- List --}}
        <div id="apis_list_container" style="flex-grow: 1; overflow-y: auto; padding-right: 8px; display: flex; flex-direction: column; gap: 16px;">
        </div>

        <div style="margin-top: 16px; border-top: 1px solid var(--color-border); padding-top: 12px; display: flex; justify-content: flex-end;">
            <button type="button" class="btn" onclick="closeApiListModal()">Close</button>
        </div>
    </div>
</div>

{{-- Hidden Form for Deleting APIs --}}
<form id="delete-api-form" method="POST" action="" style="display: none;">
    @csrf
    @method('DELETE')
</form>

@endsection

@push('scripts')
<script>
    const allPartners = @json($partners);
    let currentSelectedPartner = null;

    // View Partner Modal
    function openViewPartnerModal(partner) {
        currentSelectedPartner = partner;
        
        document.getElementById('view_partner_title').innerText = partner.name;
        document.getElementById('detail_name').innerText = partner.name;
        document.getElementById('detail_api_base_url').innerText = partner.api_base_url;
        document.getElementById('detail_public_key').innerText = partner.public_key || '—';
        document.getElementById('detail_private_key').innerText = partner.private_key ? '••••••••' : '—';
        document.getElementById('detail_client_code').innerText = partner.client_code || '—';
        document.getElementById('detail_username').innerText = partner.username || '—';
        document.getElementById('detail_password').innerText = partner.password ? '••••••••' : '—';
        document.getElementById('detail_warehouse_id').innerText = partner.warehouse_id || '—';
        
        const statusEl = document.getElementById('detail_status');
        if (partner.is_active) {
            statusEl.innerHTML = '<span class="badge badge-success">Active</span>';
        } else {
            statusEl.innerHTML = '<span class="badge badge-warning">Inactive</span>';
        }

        document.getElementById('view-partner-modal').style.display = 'flex';
    }

    function closeViewPartnerModal() {
        document.getElementById('view-partner-modal').style.display = 'none';
        currentSelectedPartner = null;
    }

    function triggerEditFromView() {
        if (currentSelectedPartner) {
            const partner = currentSelectedPartner;
            closeViewPartnerModal();
            setTimeout(() => {
                openEditPartnerModal(partner);
            }, 150);
        }
    }

    function triggerApiListFromView() {
        if (currentSelectedPartner) {
            const partner = currentSelectedPartner;
            closeViewPartnerModal();
            setTimeout(() => {
                openApiListModal(partner);
            }, 150);
        }
    }

    // Add Partner Modal
    function openAddPartnerModal() {
        document.getElementById('add-partner-modal').style.display = 'flex';
    }
    function closeAddPartnerModal() {
        document.getElementById('add-partner-modal').style.display = 'none';
    }

    // Edit Partner Modal
    function openEditPartnerModal(partner) {
        const form = document.getElementById('edit-partner-form');
        form.action = "{{ url('/courier-settings') }}/" + partner.id;
        
        document.getElementById('edit_name').value = partner.name;
        document.getElementById('edit_api_base_url').value = partner.api_base_url;
        document.getElementById('edit_public_key').value = partner.public_key || '';
        document.getElementById('edit_private_key').value = partner.private_key || '';
        document.getElementById('edit_client_code').value = partner.client_code || '';
        document.getElementById('edit_username').value = partner.username || '';
        document.getElementById('edit_password').value = partner.password || '';
        document.getElementById('edit_warehouse_id').value = partner.warehouse_id || '';
        document.getElementById('edit_is_active').checked = !!partner.is_active;

        document.getElementById('edit-partner-modal').style.display = 'flex';
    }
    function closeEditPartnerModal() {
        document.getElementById('edit-partner-modal').style.display = 'none';
    }

    // APIs List Modal
    function openApiListModal(partner) {
        currentSelectedPartner = partner;
        document.getElementById('apis_partner_name').innerText = partner.name;
        
        // Setup Form Action
        const form = document.getElementById('add-api-form');
        form.action = "{{ url('/courier-settings') }}/" + partner.id + "/api";

        // Render List
        const container = document.getElementById('apis_list_container');
        container.innerHTML = '';
        
        const apis = partner.apis || [];
        apis.forEach(api => {
            const card = document.createElement('div');
            card.style.border = '1.5px solid var(--color-border)';
            card.style.borderRadius = '8px';
            card.style.padding = '14px 16px';
            card.style.background = 'var(--color-background-soft)';
            card.style.display = 'flex';
            card.style.justifyContent = 'space-between';
            card.style.alignItems = 'flex-start';
            card.style.gap = '16px';

            const methodColor = api.method === 'GET' ? 'var(--color-brand-soft)' : 'rgba(30,64,175,0.1)';
            const methodTextColor = api.method === 'GET' ? 'var(--color-brand-strong)' : 'rgb(30,64,175)';

            card.innerHTML = `
                <div style="flex-grow: 1;">
                    <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 6px;">
                        <span style="background: ${methodColor}; color: ${methodTextColor}; font-weight: 700; padding: 2px 6px; border-radius: 4px; font-size: 0.72rem; text-transform: uppercase;">
                            ${api.method}
                        </span>
                        <strong style="font-size: 0.95rem;">${api.name}</strong>
                        <span style="font-family: monospace; font-size: 0.82rem; color: var(--color-text-muted); margin-left: 6px;">
                            ${api.endpoint}
                        </span>
                    </div>
                    <p style="margin: 0; font-size: 0.85rem; color: var(--color-text-muted);">${api.description || 'No description provided.'}</p>
                </div>
                <button type="button" class="btn btn-danger" style="padding: 4px 8px; font-size: 0.75rem;" onclick="deleteApi('${partner.id}', '${api.id}')">
                    Delete
                </button>
            `;
            container.appendChild(card);
        });

        // Hide form by default
        document.getElementById('add-api-section').style.display = 'none';

        document.getElementById('apis-list-modal').style.display = 'flex';
    }

    function closeApiListModal() {
        document.getElementById('apis-list-modal').style.display = 'none';
        currentSelectedPartner = null;
    }

    function toggleAddApiForm() {
        const sect = document.getElementById('add-api-section');
        sect.style.display = sect.style.display === 'none' ? 'block' : 'none';
    }

    function deleteApi(partnerId, apiId) {
        if (confirm('Are you sure you want to delete this custom API endpoint?')) {
            const form = document.getElementById('delete-api-form');
            form.action = "{{ url('/courier-settings') }}/" + partnerId + "/api/" + apiId;
            form.submit();
        }
    }

    // Auto-open modal if redirected from action
    @if(session('open_api_modal_partner_id'))
        (function() {
            const targetId = "{{ session('open_api_modal_partner_id') }}";
            const partner = allPartners.find(p => p.id === targetId);
            if (partner) {
                setTimeout(() => {
                    openApiListModal(partner);
                }, 300);
            }
        })();
    @endif

    // AJAX Test connection helper
    function testRowConnection(baseUrl, publicKey, privateKey, clientCode, username, password, btnEl) {
        const originalText = btnEl.innerText;
        btnEl.disabled = true;
        btnEl.innerText = 'Testing...';

        fetch("{{ route('courier-settings.test') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({
                api_base_url: baseUrl,
                public_key: publicKey,
                private_key: privateKey,
                client_code: clientCode,
                username: username,
                password: password
            })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                alert('Connection Successful:\n' + data.message);
            } else {
                alert('Connection Failed:\n' + data.message);
            }
        })
        .catch(err => {
            alert('Connection Error:\n' + err.message);
        })
        .finally(() => {
            btnEl.disabled = false;
            btnEl.innerText = originalText;
        });
    }
</script>
@endpush
