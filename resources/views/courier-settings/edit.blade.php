@extends('layouts.app')

@section('page_title', 'Courier Configuration')
@section('page_subtitle', 'Manage multiple shipping integrations, API credentials, and review courier endpoints')

@section('content')
<div style="display: flex; flex-direction: column; gap: 24px;">
    {{-- Session alerts --}}
    @if(session('status'))
        <div class="alert alert-success" style="display: flex; align-items: center; gap: 8px;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
            @if(session('status') === 'partner-updated') Settings saved successfully. @endif
            @if(session('status') === 'api-added') Custom API added successfully. @endif
            @if(session('status') === 'api-deleted') Custom API deleted successfully. @endif
        </div>
    @endif

    <div style="display: grid; grid-template-columns: 300px 1fr; gap: 24px; min-height: 70vh;">
        <!-- Left Sidebar: Configured Couriers -->
        <div class="card" style="padding: 24px; display: flex; flex-direction: column; gap: 4px; height: fit-content; border: 1.5px solid var(--color-border); border-radius: 12px; background: var(--color-background-soft);">
            <div style="font-weight: 700; font-size: 1.05rem; color: var(--color-text); margin-bottom: 2px;">Configured Couriers</div>
            <div style="font-size: 0.8rem; color: var(--color-text-muted); margin-bottom: 20px;">Choose a courier to manage its API settings.</div>

            <div style="display: flex; flex-direction: column; gap: 12px;">
                @foreach($partners as $p)
                    @php
                        $slug = strtolower(str_replace(' ', '', $p['name']));
                        if ($slug === 'shreemaruti') continue;
                    @endphp
                    <div id="sidebar-item-{{ $slug }}" class="sidebar-courier-item" onclick="switchPartner('{{ $slug }}')" style="display: flex; align-items: center; gap: 14px; padding: 14px; border-radius: 12px; border: 1.5px solid var(--color-border); cursor: pointer; transition: all 0.2s; background: var(--color-background);">
                        <div id="sidebar-avatar-{{ $slug }}" style="width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.9rem; text-transform: uppercase; transition: all 0.2s;">
                            {{ substr($p['name'], 0, 2) }}
                        </div>
                        <div style="flex-grow: 1; min-width: 0;">
                            <div style="display: flex; align-items: center; justify-content: space-between; gap: 6px; margin-bottom: 4px;">
                                <strong style="font-size: 0.95rem; color: var(--color-text); font-weight: 600;">{{ $p['name'] }}</strong>
                                <span class="badge {{ $p['is_active'] ? 'badge-success' : 'badge-secondary' }}" style="font-size: 0.65rem; padding: 2px 6px; border-radius: 4px; border: none;">
                                    {{ $p['is_active'] ? 'Enabled' : 'Disabled' }}
                                </span>
                            </div>
                            <div style="font-size: 0.72rem; color: var(--color-text-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; line-height: 1.3;">
                                @if($slug === 'bluedart')
                                    Account, customer code, service profile
                                @elseif($slug === 'shreemaruti')
                                    Client code, login, secret key
                                @elseif($slug === 'shipmozo')
                                    Aggregator keys, warehouse mapping, booking defaults
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Right Side: Configuration Panels -->
        <div style="display: flex; flex-direction: column;">
            @foreach($partners as $p)
                @php
                    $slug = strtolower(str_replace(' ', '', $p['name']));
                    if ($slug === 'shreemaruti') continue;
                    $isActive = (bool)$p['is_active'];
                    $activeEnv = $p['active_environment'] ?? 'production';
                @endphp
                <div id="config-panel-{{ $slug }}" class="config-panel-container card" style="display: none; padding: 28px; border-radius: 12px; border: 1.5px solid var(--color-border); position: relative; background: var(--color-background-soft);">
                    <form method="POST" action="{{ route('courier-settings.update', $p['id']) }}">
                        @csrf
                        @method('PUT')

                        <!-- Header -->
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                            <h2 style="margin: 0; font-size: 1.4rem; font-weight: 600; display: flex; align-items: center; gap: 10px; color: var(--color-text);">
                                {{ $p['name'] }}
                                <span class="badge {{ $isActive ? 'badge-success' : 'badge-secondary' }}" id="header-badge-{{ $slug }}" style="font-size: 0.75rem; padding: 4px 8px; border-radius: 6px; border: none;">
                                    {{ $isActive ? 'Enabled' : 'Disabled' }}
                                </span>
                            </h2>
                            <label style="display: flex; align-items: center; gap: 8px; font-weight: 600; cursor: pointer; font-size: 0.9rem; color: var(--color-text);">
                                <input type="checkbox" name="is_active" value="1" {{ $isActive ? 'checked' : '' }} onchange="toggleHeaderStatus('{{ $slug }}', this)" style="width: 16px; height: 16px; accent-color: var(--color-brand);">
                                Active
                            </label>
                        </div>
                        <p style="color: var(--color-text-muted); margin-top: 0; margin-bottom: 24px; font-size: 0.88rem;">
                            Configure your {{ $p['name'] }} account and partner integration details.
                        </p>

                        <!-- Row 1: Environment Selection -->
                        <div style="display: grid; grid-template-columns: 1fr 1fr 1.2fr; gap: 20px; align-items: start; margin-bottom: 24px;">
                            <label style="display: flex; flex-direction: column; gap: 6px;">
                                <span style="font-size: 0.8rem; font-weight: 600; color: var(--color-text-muted);">Active Environment</span>
                                <select name="active_environment" id="active_env_{{ $slug }}" onchange="setEditingEnv('{{ $slug }}', this.value)" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: var(--color-background); color: var(--color-text);">
                                    <option value="production" {{ $activeEnv === 'production' ? 'selected' : '' }}>Production / Live</option>
                                    <option value="test" {{ $activeEnv === 'test' ? 'selected' : '' }}>Test / Sandbox</option>
                                </select>
                            </label>

                            <div style="display: flex; flex-direction: column; gap: 6px;">
                                <span style="font-size: 0.8rem; font-weight: 600; color: var(--color-text-muted);">Editing Environment</span>
                                <div style="display: flex; background: var(--color-background); padding: 4px; border-radius: 8px; gap: 4px; border: 1.5px solid var(--color-border); height: 44px; align-items: center;">
                                    <button type="button" class="btn btn-env-toggle-{{ $slug }}" id="btn-prod-{{ $slug }}" onclick="setEditingEnv('{{ $slug }}', 'production')" style="flex: 1; padding: 6px; font-size: 0.82rem; border: none; border-radius: 6px; font-weight: 600; cursor: pointer; transition: all 0.2s; height: 100%;">
                                        Production
                                    </button>
                                    <button type="button" class="btn btn-env-toggle-{{ $slug }}" id="btn-test-{{ $slug }}" onclick="setEditingEnv('{{ $slug }}', 'test')" style="flex: 1; padding: 6px; font-size: 0.82rem; border: none; border-radius: 6px; font-weight: 600; cursor: pointer; transition: all 0.2s; height: 100%;">
                                        Test
                                    </button>
                                </div>
                            </div>

                            <div style="background: rgba(59, 130, 246, 0.04); border: 1.5px dashed var(--color-border); border-radius: 10px; padding: 12px; font-size: 0.78rem; line-height: 1.45; color: var(--color-text-muted);">
                                <strong style="color: var(--color-text); font-weight: 600;">Separate environment storage</strong><br>
                                Edit test and production independently, then choose which one GrowDesk should use live.
                            </div>
                        </div>

                        <!-- Row 2: Status Info -->
                        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 20px; margin-bottom: 28px;">
                            <label style="display: flex; flex-direction: column; gap: 6px;">
                                <span style="font-size: 0.8rem; font-weight: 600; color: var(--color-text-muted);">Account Mode</span>
                                <input type="text" id="mode_input_{{ $slug }}" readonly value="production" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: rgba(0,0,0,0.02); color: var(--color-text-muted); cursor: not-allowed; text-transform: capitalize;">
                            </label>
                            <label style="display: flex; flex-direction: column; gap: 6px;">
                                <span style="font-size: 0.8rem; font-weight: 600; color: var(--color-text-muted);">Account Code</span>
                                <input type="text" id="code_input_{{ $slug }}" readonly value="" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: rgba(0,0,0,0.02); color: var(--color-text-muted); cursor: not-allowed;">
                            </label>
                            <label style="display: flex; flex-direction: column; gap: 6px;">
                                <span style="font-size: 0.8rem; font-weight: 600; color: var(--color-text-muted);">Environment Status</span>
                                <input type="text" id="status_input_{{ $slug }}" readonly value="Production / Live configured" style="padding: 10px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; background: rgba(0,0,0,0.02); color: var(--color-text-muted); cursor: not-allowed;">
                            </label>
                        </div>

                        <!-- CONTAINER FOR PRODUCTION FIELDS -->
                        <div class="env-fields-{{ $slug }}" id="fields-production-{{ $slug }}">
                            @include('courier-settings.partials.env_fields', ['partner' => $p, 'env' => 'production', 'slug' => $slug, 'warehouses' => $warehouses])
                        </div>

                        <!-- CONTAINER FOR TEST FIELDS -->
                        <div class="env-fields-{{ $slug }}" id="fields-test-{{ $slug }}" style="display: none;">
                            @include('courier-settings.partials.env_fields', ['partner' => $p, 'env' => 'test', 'slug' => $slug, 'warehouses' => $warehouses])
                        </div>

                        <!-- Submit & Actions Footer -->
                        <div style="margin-top: 32px; border-top: 1px solid var(--color-border); padding-top: 20px; display: flex; justify-content: space-between; align-items: center;">
                            <div style="display: flex; gap: 10px;">
                                <button type="button" class="btn" id="test-conn-btn-{{ $slug }}" style="background: rgba(255,255,255,0.03); border: 1.5px solid var(--color-border);" onclick="testEnvConnection('{{ $slug }}')">
                                    Test Connection
                                </button>
                                <button type="button" class="btn" style="background: rgba(255,255,255,0.03); border: 1.5px solid var(--color-border);" onclick="openApiListModal({{ json_encode($p) }})">
                                    API List
                                </button>
                            </div>
                            <button type="submit" class="btn btn-primary" style="padding: 10px 24px; font-weight: 600;">
                                Save Settings
                            </button>
                        </div>
                    </form>
                </div>
            @endforeach
        </div>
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
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                API List: <span id="apis_partner_name"></span>
            </h3>
            <button type="button" class="btn btn-primary" style="padding: 6px 12px; font-size: 0.8rem;" onclick="toggleAddApiForm()">
                + Add Custom API
            </button>
        </div>

        {{-- Add Custom API Section --}}
        <div id="add-api-section" style="display: none; background: var(--color-background-soft); border: 1.5px solid var(--color-border); padding: 16px; border-radius: 8px; margin-bottom: 16px;">
            <form id="add-api-form" method="POST" action="">
                @csrf
                <div style="display: grid; grid-template-columns: 1fr 100px 1.5fr; gap: 12px; margin-bottom: 12px;">
                    <label style="display: flex; flex-direction: column; gap: 4px;">
                        <span style="font-size: 0.75rem; font-weight: 600;">API Name</span>
                        <input type="text" name="name" required placeholder="e.g. Generate Label" style="padding: 8px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.85rem; background: var(--color-background); color: var(--color-text);">
                    </label>
                    <label style="display: flex; flex-direction: column; gap: 4px;">
                        <span style="font-size: 0.75rem; font-weight: 600;">HTTP Method</span>
                        <select name="method" style="padding: 8px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.85rem; background: var(--color-background); color: var(--color-text);">
                            <option value="GET">GET</option>
                            <option value="POST">POST</option>
                            <option value="PUT">PUT</option>
                            <option value="DELETE">DELETE</option>
                            <option value="PATCH">PATCH</option>
                        </select>
                    </label>
                    <label style="display: flex; flex-direction: column; gap: 4px;">
                        <span style="font-size: 0.75rem; font-weight: 600;">Endpoint Path</span>
                        <input type="text" name="endpoint" required placeholder="e.g. /v2/shipment/label" style="padding: 8px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.85rem; background: var(--color-background); color: var(--color-text);">
                    </label>
                </div>
                <div style="display: flex; flex-direction: column; gap: 4px; margin-bottom: 14px;">
                    <label style="display: flex; flex-direction: column; gap: 4px;">
                        <span style="font-size: 0.75rem; font-weight: 600;">Description</span>
                        <input type="text" name="description" placeholder="Briefly describe what this endpoint does..." style="padding: 8px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.85rem; background: var(--color-background); color: var(--color-text);">
                    </label>
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 8px;">
                    <button type="button" class="btn" style="padding: 6px 12px; font-size: 0.8rem;" onclick="toggleAddApiForm()">Cancel</button>
                    <button type="submit" class="btn btn-primary" style="padding: 6px 12px; font-size: 0.8rem;">Save Endpoint</button>
                </div>
            </form>
        </div>

        {{-- APIs List Container --}}
        <div id="apis_list_container" style="flex-grow: 1; overflow-y: auto; display: flex; flex-direction: column; gap: 12px; padding-right: 6px;">
            {{-- Rendered dynamically in Javascript --}}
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
    let selectedPartnerSlug = 'bluedart'; // default on load
    let editingEnvironments = {}; // keeps track of selected editing env per partner slug

    // Initialize editing environments and sync initial text inputs
    allPartners.forEach(p => {
        const slug = strtolowerName(p.name);
        editingEnvironments[slug] = p.active_environment || 'production';
    });

    document.addEventListener("DOMContentLoaded", () => {
        // Find default or first active partner slug to show on load
        const activePartner = allPartners.find(p => p.is_active);
        if (activePartner) {
            selectedPartnerSlug = strtolowerName(activePartner.name);
        }
        switchPartner(selectedPartnerSlug);
    });

    function strtolowerName(name) {
        return name.toLowerCase().replace(/\s+/g, '');
    }

    function switchPartner(slug) {
        selectedPartnerSlug = slug;

        // Update sidebar visual active states
        document.querySelectorAll('.sidebar-courier-item').forEach(el => {
            el.style.border = '1.5px solid var(--color-border)';
            el.style.background = 'var(--color-background)';
        });
        document.querySelectorAll('[id^="sidebar-avatar-"]').forEach(el => {
            el.style.background = 'var(--color-border)';
            el.style.color = 'var(--color-text-muted)';
        });

        const activeItem = document.getElementById('sidebar-item-' + slug);
        if (activeItem) {
            activeItem.style.border = '1.5px solid var(--color-brand-strong)';
            activeItem.style.background = 'rgba(59, 130, 246, 0.05)';
        }
        const activeAvatar = document.getElementById('sidebar-avatar-' + slug);
        if (activeAvatar) {
            activeAvatar.style.background = 'var(--color-brand-soft)';
            activeAvatar.style.color = 'var(--color-brand-strong)';
        }

        // Hide all panels, show active
        document.querySelectorAll('.config-panel-container').forEach(el => {
            el.style.display = 'none';
        });
        const activePanel = document.getElementById('config-panel-' + slug);
        if (activePanel) {
            activePanel.style.display = 'block';
        }

        // Apply editing env values and toggles
        setEditingEnv(slug, editingEnvironments[slug] || 'production');
    }

    function setEditingEnv(slug, env) {
        editingEnvironments[slug] = env;

        // Sync dropdown selection
        const select = document.getElementById('active_env_' + slug);
        if (select) {
            select.value = env;
        }

        // Toggle buttons active state class
        const btnProd = document.getElementById('btn-prod-' + slug);
        const btnTest = document.getElementById('btn-test-' + slug);

        if (env === 'production') {
            btnProd.style.background = 'var(--color-brand-strong)';
            btnProd.style.color = '#ffffff';
            btnTest.style.background = 'transparent';
            btnTest.style.color = 'var(--color-text-muted)';
        } else {
            btnTest.style.background = 'var(--color-brand-strong)';
            btnTest.style.color = '#ffffff';
            btnProd.style.background = 'transparent';
            btnProd.style.color = 'var(--color-text-muted)';
        }

        // Toggle field divs visibility
        document.getElementById('fields-production-' + slug).style.display = (env === 'production') ? 'block' : 'none';
        document.getElementById('fields-test-' + slug).style.display = (env === 'test') ? 'block' : 'none';

        // Update Mode inputs
        document.getElementById('mode_input_' + slug).value = env;

        // Update Status & Code inputs based on values in the environment container
        updateDynamicInputs(slug, env);
    }

    function updateDynamicInputs(slug, env) {
        // Resolve code
        let codeVal = '';
        let baseUrl = '';

        const inputs = document.querySelectorAll(`#fields-${env}-${slug} input`);
        inputs.forEach(input => {
            if (input.name.includes('[client_code]')) {
                codeVal = input.value;
            }
            if (input.name.includes('[api_base_url]')) {
                baseUrl = input.value;
            }
        });

        // Set Account Code value
        document.getElementById('code_input_' + slug).value = codeVal || '—';

        // Set Environment Status value
        const statusInput = document.getElementById('status_input_' + slug);
        const envLabel = (env === 'production') ? 'Production / Live' : 'Test / Sandbox';
        if (baseUrl) {
            statusInput.value = `${envLabel} configured`;
        } else {
            statusInput.value = `${envLabel} not configured`;
        }
    }

    function updateActiveEnvText(slug) {
        const curEditing = editingEnvironments[slug] || 'production';
        updateDynamicInputs(slug, curEditing);
    }

    function toggleHeaderStatus(slug, checkbox) {
        const badge = document.getElementById('header-badge-' + slug);
        if (checkbox.checked) {
            badge.innerText = 'Enabled';
            badge.className = 'badge badge-success';
        } else {
            badge.innerText = 'Disabled';
            badge.className = 'badge badge-secondary';
        }
    }

    // APIs List Modal Functions
    let currentSelectedPartner = null;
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
            card.style.background = 'var(--color-background)';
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
        window.customConfirm({
            title: 'Delete Endpoint',
            message: 'Are you sure you want to delete this custom API endpoint? This action cannot be undone.',
            isDanger: true
        }, function() {
            const form = document.getElementById('delete-api-form');
            form.action = "{{ url('/courier-settings') }}/" + partnerId + "/api/" + apiId;
            form.submit();
        });
    }

    // AJAX Test connection helper
    function testEnvConnection(slug) {
        const env = editingEnvironments[slug] || 'production';
        const btn = document.getElementById('test-conn-btn-' + slug);
        const originalText = btn.innerText;

        // Resolve field values from UI
        let baseUrl = '';
        let publicKey = '';
        let privateKey = '';
        let clientCode = '';
        let username = '';
        let password = '';

        const inputs = document.querySelectorAll(`#fields-${env}-${slug} input`);
        inputs.forEach(input => {
            if (input.name.includes('[api_base_url]')) baseUrl = input.value;
            if (input.name.includes('[public_key]')) publicKey = input.value;
            if (input.name.includes('[private_key]')) privateKey = input.value;
            if (input.name.includes('[client_code]')) clientCode = input.value;
            if (input.name.includes('[username]')) username = input.value;
            if (input.name.includes('[password]')) password = input.value;
            // Map Blue Dart specific fields if applicable
            if (input.name.includes('[login_id]') && !username) username = input.value;
            if (input.name.includes('[licence_key]') && !password) password = input.value;
        });

        if (!baseUrl && slug !== 'bluedart') {
            window.customConfirm({
                title: 'Validation Error',
                message: 'API Base URL is required to test connection.',
                alertOnly: true,
                isDanger: true
            });
            return;
        }

        // For Blue Dart, always use the static base URL if not resolved from hidden field
        if (slug === 'bluedart' && !baseUrl) {
            baseUrl = env === 'production' ? 'https://apigateway.bluedart.com' : 'https://apigateway-uat.bluedart.com';
        }

        btn.disabled = true;
        btn.innerText = 'Testing...';

        fetch("{{ route('courier-settings.test') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({
                name: slug,
                active_environment: env,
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
                window.customConfirm({
                    title: 'Connection Successful',
                    message: data.message,
                    alertOnly: true
                });
            } else {
                window.customConfirm({
                    title: 'Connection Failed',
                    message: data.message,
                    alertOnly: true,
                    isDanger: true
                });
            }
        })
        .catch(err => {
            window.customConfirm({
                title: 'Connection Error',
                message: err.message,
                alertOnly: true,
                isDanger: true
            });
        })
        .finally(() => {
            btn.disabled = false;
            btn.innerText = originalText;
        });
    }

    function refreshBlueDartToken(env) {
        const slug = 'bluedart';
        const container = document.getElementById('fields-' + env + '-' + slug);
        if (!container) return;

        // Resolve credentials
        let baseUrl = env === 'production' ? 'https://apigateway.bluedart.com' : 'https://apigateway-uat.bluedart.com';
        let publicKey = '';
        let privateKey = '';

        const inputs = container.querySelectorAll('input');
        inputs.forEach(input => {
            if (input.name.includes('[public_key]')) publicKey = input.value;
            if (input.name.includes('[private_key]')) privateKey = input.value;
        });

        if (!publicKey || !privateKey) {
            window.customConfirm({
                title: 'Missing Credentials',
                message: 'API Key (Client ID) and API Secret (Client Secret) are required to generate token.',
                alertOnly: true,
                isDanger: true
            });
            return;
        }

        // Disable button during call
        const btn = event.target;
        const originalText = btn.innerText;
        btn.disabled = true;
        btn.innerText = 'Refreshing...';

        fetch("{{ route('courier-settings.test') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({
                name: slug,
                active_environment: env,
                api_base_url: baseUrl,
                public_key: publicKey,
                private_key: privateKey
            })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                const tokenInput = document.getElementById('token_' + env + '_' + slug);
                if (tokenInput) {
                    const tokenValue = data.token || '';
                    if (tokenValue) {
                        tokenInput.value = tokenValue;
                        window.customConfirm({
                            title: 'Token Refreshed',
                            message: 'Blue Dart JWT Token refreshed and filled successfully! Please click "Save Settings" to persist changes.',
                            alertOnly: true
                        });
                    } else {
                        window.customConfirm({
                            title: 'Token Generated',
                            message: data.message,
                            alertOnly: true
                        });
                    }
                }
            } else {
                window.customConfirm({
                    title: 'Token Generation Failed',
                    message: data.message,
                    alertOnly: true,
                    isDanger: true
                });
            }
        })
        .catch(err => {
            window.customConfirm({
                title: 'Error',
                message: err.message,
                alertOnly: true,
                isDanger: true
            });
        })
        .finally(() => {
            btn.disabled = false;
            btn.innerText = originalText;
        });
    }

    // Auto-open modal if redirected from API actions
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
</script>
@endpush
