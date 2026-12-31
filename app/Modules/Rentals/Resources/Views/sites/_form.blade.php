@php
    use App\Modules\Rentals\Models\RentalSite;

    $selectedStaffIds = array_map('intval', (array) old('assigned_staff_ids', $site->selected_staff_ids));
    $initialPlants = old('plant_items', $site->plant_items ?? []);
    if (! is_array($initialPlants) || empty($initialPlants)) {
        $initialPlants = [['name' => '', 'qty' => '']];
    }
    $initialPots = old('pot_items', $site->pot_items ?? []);
    if (! is_array($initialPots) || empty($initialPots)) {
        $initialPots = [['name' => '', 'size' => '', 'qty' => '']];
    }
@endphp

<div class="sf-wrap">
    {{-- 1. Basic Site Information --}}
    <section class="card sf-card">
        <header class="sf-head">
            <span class="sf-step">1</span>
            <div>
                <h3>Basic Site Info</h3>
                <p>Core identity, status, mode, and optional linked project</p>
            </div>
        </header>

        <div class="sf-grid-12">
            <label class="sf-field sf-c4">
                <span>Company Name <em class="sf-req">*</em></span>
                <input type="text" name="company_name" value="{{ old('company_name', $site->company_name) }}" required placeholder="e.g. Acme Tech Pvt Ltd">
                @error('company_name') <span class="sf-err">{{ $message }}</span> @enderror
            </label>

            <label class="sf-field sf-c3">
                <span>Area / Branch <em class="sf-req">*</em></span>
                <input type="text" name="site_name" value="{{ old('site_name', $site->site_name) }}" required placeholder="e.g. Baner HQ">
                @error('site_name') <span class="sf-err">{{ $message }}</span> @enderror
            </label>

            <label class="sf-field sf-c2">
                <span>Status <em class="sf-req">*</em></span>
                <select name="status" required>
                    @foreach (RentalSite::STATUSES as $value => $label)
                        <option value="{{ $value }}" {{ old('status', $site->status ?: 'prospect') === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                @error('status') <span class="sf-err">{{ $message }}</span> @enderror
            </label>

            <label class="sf-field sf-c3">
                <span>Site Mode</span>
                <select name="site_mode">
                    <option value="">— Select mode —</option>
                    @foreach (RentalSite::SITE_MODES as $value => $label)
                        <option value="{{ $value }}" {{ old('site_mode', $site->site_mode) === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                @error('site_mode') <span class="sf-err">{{ $message }}</span> @enderror
            </label>

            <label class="sf-field sf-c5">
                <span>Linked Project <small>(optional)</small></span>
                <select name="project_id">
                    <option value="">— None —</option>
                    @foreach ($projects as $project)
                        <option value="{{ $project->id }}" {{ (string) old('project_id', $site->project_id) === (string) $project->id ? 'selected' : '' }}>
                            {{ $project->name }} ({{ $project->code }})
                        </option>
                    @endforeach
                </select>
                @error('project_id') <span class="sf-err">{{ $message }}</span> @enderror
            </label>
        </div>
    </section>

    {{-- 2. Contract, PO & Billing --}}
    <section class="card sf-card">
        <header class="sf-head">
            <span class="sf-step">2</span>
            <div>
                <h3>Contract, PO &amp; Billing</h3>
                <p>Monthly rent, contract period, purchase order, GST, and signed document</p>
            </div>
        </header>

        <div class="sf-grid-12">
            <label class="sf-field sf-c2">
                <span>Monthly Rent (₹)</span>
                <input type="number" name="monthly_rent" min="0" step="0.01" value="{{ old('monthly_rent', $site->monthly_rent) }}" placeholder="25000">
                @error('monthly_rent') <span class="sf-err">{{ $message }}</span> @enderror
            </label>

            <label class="sf-field sf-c2">
                <span>Start Date</span>
                <input type="date" name="contract_start_date" value="{{ old('contract_start_date', $site->contract_start_date?->format('Y-m-d')) }}">
                @error('contract_start_date') <span class="sf-err">{{ $message }}</span> @enderror
            </label>

            <label class="sf-field sf-c2">
                <span>End Date</span>
                <input type="date" name="contract_end_date" value="{{ old('contract_end_date', $site->contract_end_date?->format('Y-m-d')) }}">
                @error('contract_end_date') <span class="sf-err">{{ $message }}</span> @enderror
            </label>

            <label class="sf-field sf-c2">
                <span>PO No.</span>
                <input type="text" name="po_number" value="{{ old('po_number', $site->po_number) }}" placeholder="PO-2026-042">
                @error('po_number') <span class="sf-err">{{ $message }}</span> @enderror
            </label>

            <label class="sf-field sf-c2">
                <span>PO Date</span>
                <input type="date" name="po_date" value="{{ old('po_date', $site->po_date?->format('Y-m-d')) }}">
                @error('po_date') <span class="sf-err">{{ $message }}</span> @enderror
            </label>

            <label class="sf-field sf-c2">
                <span>GST No.</span>
                <input type="text" name="gst_number" value="{{ old('gst_number', $site->gst_number) }}" placeholder="27ABCDE1234F1Z5" style="text-transform:uppercase;">
                @error('gst_number') <span class="sf-err">{{ $message }}</span> @enderror
            </label>

            <div class="sf-field sf-c6">
                <span>Contract Document <small>(PDF, JPG, PNG, DOC, DOCX · max 10 MB)</small></span>
                <div class="sf-upload-row">
                    <input type="file" name="contract_doc" id="contract_doc" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                    @if ($site->contract_doc_path)
                        <a href="{{ route('rentals.sites.contract', $site) }}" target="_blank" rel="noopener" class="sf-doc-chip">
                            {{ $site->contract_doc_name ?: 'View Document' }} ↗
                        </a>
                    @endif
                </div>
                @error('contract_doc') <span class="sf-err">{{ $message }}</span> @enderror
            </div>
        </div>
    </section>

    {{-- 3. Contact & Location --}}
    <section class="card sf-card">
        <header class="sf-head">
            <span class="sf-step">3</span>
            <div>
                <h3>Contact &amp; Location</h3>
                <p>On-site point of contact and office address details</p>
            </div>
        </header>

        <div class="sf-grid-12">
            <label class="sf-field sf-c3">
                <span>Contact Person</span>
                <input type="text" name="contact_name" value="{{ old('contact_name', $site->contact_name) }}" placeholder="Priya Sharma">
                @error('contact_name') <span class="sf-err">{{ $message }}</span> @enderror
            </label>

            <label class="sf-field sf-c2">
                <span>Phone</span>
                <input type="text" name="contact_phone" value="{{ old('contact_phone', $site->contact_phone) }}" placeholder="9876543210">
                @error('contact_phone') <span class="sf-err">{{ $message }}</span> @enderror
            </label>

            <label class="sf-field sf-c2">
                <span>Alternate Phone</span>
                <input type="text" name="contact_alternate_phone" value="{{ old('contact_alternate_phone', $site->contact_alternate_phone) }}" placeholder="9822001122">
                @error('contact_alternate_phone') <span class="sf-err">{{ $message }}</span> @enderror
            </label>

            <label class="sf-field sf-c5">
                <span>Email</span>
                <input type="email" name="contact_email" value="{{ old('contact_email', $site->contact_email) }}" placeholder="priya@acme.com">
                @error('contact_email') <span class="sf-err">{{ $message }}</span> @enderror
            </label>

            <label class="sf-field sf-c2">
                <span>City</span>
                <input type="text" name="city" value="{{ old('city', $site->city) }}" placeholder="Pune">
                @error('city') <span class="sf-err">{{ $message }}</span> @enderror
            </label>

            <label class="sf-field sf-c2">
                <span>Pincode</span>
                <input type="text" name="pincode" value="{{ old('pincode', $site->pincode) }}" placeholder="411045" maxlength="10">
                @error('pincode') <span class="sf-err">{{ $message }}</span> @enderror
            </label>

            <label class="sf-field sf-c4">
                <span>Google Maps Link</span>
                <input type="url" name="map_link" value="{{ old('map_link', $site->map_link) }}" placeholder="https://maps.google.com/...">
                @error('map_link') <span class="sf-err">{{ $message }}</span> @enderror
            </label>

            <label class="sf-field sf-c4">
                <span>Full Address</span>
                <input type="text" name="address" value="{{ old('address', $site->address) }}" placeholder="Building, floor, street, landmark">
                @error('address') <span class="sf-err">{{ $message }}</span> @enderror
            </label>
        </div>
    </section>

    {{-- 4. Plants & Pots (Dynamic Multi-Add) --}}
    <section class="card sf-card">
        <header class="sf-head">
            <span class="sf-step">4</span>
            <div>
                <h3>Plants &amp; Pots</h3>
                <p>Add multiple plants and pots placed at this site (totals calculate automatically)</p>
            </div>
        </header>

        <div class="sf-grid sf-cols-2" style="align-items:start;">
            {{-- Plants Repeater --}}
            <div class="sf-rep-box">
                <div class="sf-rep-head">
                    <div>
                        <strong>Plants</strong>
                        <span class="sf-rep-total" id="plants-total-label">Total: 0</span>
                    </div>
                    <button type="button" class="btn sf-add-btn" onclick="addPlantRow()">+ Add Plant</button>
                </div>

                <div class="sf-rep-cols-plants">
                    <span>Plant Name</span>
                    <span>Qty</span>
                    <span></span>
                </div>
                <div id="plants-rows" class="sf-rep-list">
                    @foreach ($initialPlants as $i => $plant)
                        <div class="sf-rep-row sf-rep-cols-plants">
                            <input type="text" name="plant_items[{{ $i }}][name]" value="{{ $plant['name'] ?? '' }}" placeholder="e.g. Areca Palm">
                            <input type="number" name="plant_items[{{ $i }}][qty]" value="{{ $plant['qty'] ?? '' }}" min="0" placeholder="0" class="sf-plant-qty" oninput="updateTotals()">
                            <button type="button" class="sf-del-btn" onclick="removeRepRow(this, 'plants')" aria-label="Remove">✕</button>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Pots Repeater --}}
            <div class="sf-rep-box">
                <div class="sf-rep-head">
                    <div>
                        <strong>Pots</strong>
                        <span class="sf-rep-total" id="pots-total-label">Total: 0</span>
                    </div>
                    <button type="button" class="btn sf-add-btn" onclick="addPotRow()">+ Add Pot</button>
                </div>

                <div class="sf-rep-cols-pots">
                    <span>Pot Type</span>
                    <span>Size / Color</span>
                    <span>Qty</span>
                    <span></span>
                </div>
                <div id="pots-rows" class="sf-rep-list">
                    @foreach ($initialPots as $i => $pot)
                        <div class="sf-rep-row sf-rep-cols-pots">
                            <input type="text" name="pot_items[{{ $i }}][name]" value="{{ $pot['name'] ?? '' }}" placeholder="e.g. Ceramic">
                            <input type="text" name="pot_items[{{ $i }}][size]" value="{{ $pot['size'] ?? '' }}" placeholder="e.g. 10&quot; White">
                            <input type="number" name="pot_items[{{ $i }}][qty]" value="{{ $pot['qty'] ?? '' }}" min="0" placeholder="0" class="sf-pot-qty" oninput="updateTotals()">
                            <button type="button" class="sf-del-btn" onclick="removeRepRow(this, 'pots')" aria-label="Remove">✕</button>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- 5. Field Staff, Visit Frequency & Notes --}}
    <section class="card sf-card">
        <header class="sf-head">
            <span class="sf-step">5</span>
            <div>
                <h3>Field Staff, Schedule &amp; Notes</h3>
                <p>Select one or more field staff members, set repeat frequency, and add site instructions</p>
            </div>
        </header>

        <div class="sf-grid-12" style="align-items:end;">
            <div class="sf-field sf-c4">
                <span>Field Staff <small>(multi-select)</small></span>
                <div class="sf-ms" id="sf-staff-ms">
                    <button type="button" class="sf-ms-trigger" onclick="toggleStaffMs(event)" aria-haspopup="true" aria-expanded="false">
                        <span id="sf-ms-label" class="sf-ms-label">— Select field staff —</span>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                    </button>
                    <div class="sf-ms-menu" id="sf-staff-ms-menu">
                        @forelse ($staffMembers as $staff)
                            @php $isChecked = in_array((int) $staff->id, $selectedStaffIds, true); @endphp
                            <label class="sf-ms-option">
                                <input type="checkbox"
                                       name="assigned_staff_ids[]"
                                       value="{{ $staff->id }}"
                                       data-name="{{ $staff->name }}"
                                       {{ $isChecked ? 'checked' : '' }}
                                       onchange="updateStaffMsLabel()">
                                <span>
                                    <strong>{{ $staff->name }}</strong>
                                    <small>{{ ucfirst(str_replace('_', ' ', $staff->role)) }}</small>
                                </span>
                            </label>
                        @empty
                            <div class="muted" style="padding:8px 10px; font-size:0.80rem;">No staff members available yet.</div>
                        @endforelse
                    </div>
                </div>
                @error('assigned_staff_ids') <span class="sf-err">{{ $message }}</span> @enderror
            </div>

            <label class="sf-field sf-c3">
                <span>Visit Frequency <em class="sf-req">*</em></span>
                <select id="visit_frequency" name="visit_frequency" required onchange="toggleIntervalDays()">
                    @foreach (RentalSite::FREQUENCIES as $value => $label)
                        <option value="{{ $value }}" {{ old('visit_frequency', $site->visit_frequency ?: 'weekly') === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                @error('visit_frequency') <span class="sf-err">{{ $message }}</span> @enderror
            </label>

            <label class="sf-field sf-c2" id="interval-days-wrap" style="display: {{ old('visit_frequency', $site->visit_frequency) === 'custom' ? 'flex' : 'none' }};">
                <span>Custom Days <em class="sf-req">*</em></span>
                <input type="number" id="visit_interval_days" name="visit_interval_days" min="1" max="365" value="{{ old('visit_interval_days', $site->visit_interval_days) }}" placeholder="10">
                @error('visit_interval_days') <span class="sf-err">{{ $message }}</span> @enderror
            </label>

            <label class="sf-field sf-c5">
                <span>Site Notes <small>(entry timing, parking, gate pass)</small></span>
                <input type="text" name="notes" value="{{ old('notes', $site->notes) }}" placeholder="Any access rules or care instructions">
                @error('notes') <span class="sf-err">{{ $message }}</span> @enderror
            </label>
        </div>
    </section>
</div>

<style>
    .sf-wrap { display: flex; flex-direction: column; gap: 14px; max-width: 1080px; margin: 0 auto; width: 100%; }
    .sf-card { padding: 14px 18px; border-radius: 12px; }
    .sf-head {
        display: flex; align-items: center; gap: 10px;
        padding-bottom: 10px; margin-bottom: 13px;
        border-bottom: 1px solid #eef1f4;
    }
    .sf-step {
        width: 24px; height: 24px; border-radius: 7px; flex-shrink: 0;
        background: var(--color-brand-soft); color: var(--color-brand-strong);
        font-size: 0.76rem; font-weight: 700;
        display: inline-flex; align-items: center; justify-content: center;
    }
    .sf-head h3 { margin: 0; font-size: 0.90rem; font-weight: 700; color: var(--color-text); }
    .sf-head p { margin: 1px 0 0; font-size: 0.74rem; color: var(--color-muted); }

    .sf-grid { display: grid; gap: 11px 12px; }
    .sf-cols-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .sf-grid-12 {
        display: grid;
        grid-template-columns: repeat(12, minmax(0, 1fr));
        gap: 11px 12px;
    }
    .sf-c2 { grid-column: span 2; }
    .sf-c3 { grid-column: span 3; }
    .sf-c4 { grid-column: span 4; }
    .sf-c5 { grid-column: span 5; }
    .sf-c6 { grid-column: span 6; }
    .sf-c7 { grid-column: span 7; }

    @media (max-width: 960px) {
        .sf-grid-12 { grid-template-columns: repeat(6, minmax(0, 1fr)); }
        .sf-c4, .sf-c5, .sf-c6, .sf-c7 { grid-column: span 6; }
        .sf-c2, .sf-c3 { grid-column: span 3; }
    }
    @media (max-width: 640px) {
        .sf-cols-2, .sf-grid-12 { grid-template-columns: 1fr; }
        .sf-c2, .sf-c3, .sf-c4, .sf-c5, .sf-c6, .sf-c7 { grid-column: 1 / -1; }
    }

    .sf-field { display: flex; flex-direction: column; gap: 4px; }
    .sf-field > span { font-size: 0.75rem; font-weight: 600; color: var(--color-text); }
    .sf-field > span small { font-weight: 400; color: var(--color-muted); }
    .sf-req { color: var(--color-danger); font-style: normal; font-weight: 700; }
    .sf-field input[type="text"],
    .sf-field input[type="email"],
    .sf-field input[type="url"],
    .sf-field input[type="number"],
    .sf-field input[type="date"],
    .sf-field select,
    .sf-field textarea {
        width: 100%; padding: 6px 9px; border-radius: 7px;
        border: 1px solid #d5dbe1; background: #f9fafb;
        color: var(--color-text); font-size: 0.82rem; font-family: inherit;
        box-sizing: border-box; transition: border-color 140ms ease, background 140ms ease, box-shadow 140ms ease;
    }
    .sf-field input:not([type="file"]):not([type="checkbox"]),
    .sf-field select { height: 34px; }
    .sf-field select {
        appearance: none;
        -webkit-appearance: none;
        -moz-appearance: none;
        padding-right: 30px;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='%235b6b7c' stroke-width='2.2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 10px center;
        background-size: 13px;
        cursor: pointer;
    }
    .sf-field select:focus {
        background-color: #fff;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='%232f6d4f' stroke-width='2.2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 10px center;
        background-size: 13px;
    }
    .sf-field textarea { min-height: 58px; resize: vertical; }
    .sf-field input:focus, .sf-field select:focus, .sf-field textarea:focus {
        outline: none; background-color: #fff; border-color: var(--color-brand);
        box-shadow: 0 0 0 3px rgba(47, 109, 79, 0.12);
    }
    .sf-err { font-size: 0.76rem; color: var(--color-danger); }

    .sf-upload-row {
        display: flex; flex-wrap: wrap; align-items: center; gap: 10px;
        padding: 9px 12px; border-radius: 8px;
        border: 1px dashed #cbd5e1; background: #f9fafb;
    }
    .sf-upload-row input[type="file"] { font-size: 0.82rem; }
    .sf-doc-chip {
        display: inline-flex; align-items: center; padding: 4px 10px;
        border-radius: 999px; background: var(--color-brand-soft);
        color: var(--color-brand-strong); font-size: 0.76rem; font-weight: 600;
    }

    /* Repeaters */
    .sf-rep-box {
        border: 1px solid #e3e7ec; border-radius: 10px;
        background: #fafcfb; padding: 12px;
    }
    .sf-rep-head {
        display: flex; justify-content: space-between; align-items: center;
        gap: 8px; margin-bottom: 10px;
    }
    .sf-rep-head strong { font-size: 0.88rem; color: var(--color-text); }
    .sf-rep-total {
        margin-left: 8px; padding: 2px 8px; border-radius: 999px;
        background: var(--color-brand-soft); color: var(--color-brand-strong);
        font-size: 0.72rem; font-weight: 700;
    }
    .sf-add-btn { height: 28px; padding: 0 10px; font-size: 0.76rem; font-weight: 600; }
    .sf-rep-cols-plants {
        display: grid; grid-template-columns: minmax(0, 1fr) 76px 32px; gap: 8px; align-items: center;
    }
    .sf-rep-cols-pots {
        display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr) 72px 32px; gap: 8px; align-items: center;
    }
    .sf-rep-cols-plants > span, .sf-rep-cols-pots > span {
        font-size: 0.69rem; font-weight: 700; text-transform: uppercase; color: var(--color-muted); margin-bottom: 5px;
    }
    .sf-rep-list { display: flex; flex-direction: column; gap: 7px; }
    .sf-rep-row input {
        width: 100%; height: 34px; padding: 0 9px; border-radius: 7px;
        border: 1px solid #d5dbe1; background: #fff; color: var(--color-text);
        font-size: 0.83rem; font-family: inherit; box-sizing: border-box;
    }
    .sf-rep-row input:focus {
        outline: none; border-color: var(--color-brand); box-shadow: 0 0 0 2px rgba(47, 109, 79, 0.12);
    }
    .sf-del-btn {
        width: 32px; height: 34px; border-radius: 7px;
        border: 1px solid #f4c7c3; background: #fbeae8; color: var(--color-danger);
        font-size: 0.78rem; font-weight: 700; cursor: pointer;
    }
    .sf-del-btn:hover { background: #f8d4d1; }

    /* Field Staff Multi-Select Checkbox Dropdown */
    .sf-ms { position: relative; width: 100%; }
    .sf-ms-trigger {
        width: 100%; height: 34px; padding: 0 10px;
        border-radius: 7px; border: 1px solid #d5dbe1; background: #f9fafb;
        color: var(--color-text); font-size: 0.82rem; font-family: inherit;
        display: flex; align-items: center; justify-content: space-between; gap: 8px;
        cursor: pointer; text-align: left;
    }
    .sf-ms-trigger:hover { border-color: var(--color-brand); }
    .sf-ms.is-open .sf-ms-trigger {
        background: #fff; border-color: var(--color-brand);
        box-shadow: 0 0 0 3px rgba(47, 109, 79, 0.12);
    }
    .sf-ms-label { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .sf-ms-menu {
        display: none; position: absolute; left: 0; right: 0; top: calc(100% + 4px);
        max-height: 220px; overflow-y: auto; z-index: 80;
        background: #fff; border: 1px solid #d5dbe1; border-radius: 9px;
        box-shadow: 0 12px 28px rgba(16, 24, 38, 0.15); padding: 5px;
    }
    .sf-ms.is-open .sf-ms-menu { display: block; }
    .sf-ms-option {
        display: flex; align-items: center; gap: 8px;
        padding: 7px 9px; border-radius: 6px; cursor: pointer;
    }
    .sf-ms-option:hover { background: #f3f7f4; }
    .sf-ms-option input[type="checkbox"] {
        width: 15px; height: 15px; accent-color: var(--color-brand); flex-shrink: 0; margin: 0;
    }
    .sf-ms-option span { display: flex; flex-direction: column; line-height: 1.2; }
    .sf-ms-option strong { font-size: 0.82rem; color: var(--color-text); font-weight: 600; }
    .sf-ms-option small { font-size: 0.69rem; color: var(--color-muted); }

    .sf-sticky-bar {
        display: flex; justify-content: flex-end; gap: 10px;
        max-width: 1080px; width: 100%;
        margin: 14px auto 0; padding: 11px 16px;
        background: var(--color-surface); border: 1px solid var(--color-border);
        border-radius: 12px;
    }
</style>

<script>
    let plantIndex = {{ count($initialPlants) }};
    let potIndex = {{ count($initialPots) }};

    function toggleIntervalDays() {
        const freq = document.getElementById('visit_frequency').value;
        document.getElementById('interval-days-wrap').style.display = freq === 'custom' ? 'flex' : 'none';
    }

    function addPlantRow() {
        const wrap = document.getElementById('plants-rows');
        const row = document.createElement('div');
        row.className = 'sf-rep-row sf-rep-cols-plants';
        row.innerHTML = `
            <input type="text" name="plant_items[${plantIndex}][name]" placeholder="e.g. Snake Plant">
            <input type="number" name="plant_items[${plantIndex}][qty]" min="0" placeholder="0" class="sf-plant-qty" oninput="updateTotals()">
            <button type="button" class="sf-del-btn" onclick="removeRepRow(this, 'plants')" aria-label="Remove">✕</button>
        `;
        wrap.appendChild(row);
        plantIndex++;
        row.querySelector('input').focus();
    }

    function addPotRow() {
        const wrap = document.getElementById('pots-rows');
        const row = document.createElement('div');
        row.className = 'sf-rep-row sf-rep-cols-pots';
        row.innerHTML = `
            <input type="text" name="pot_items[${potIndex}][name]" placeholder="e.g. FRP Planter">
            <input type="text" name="pot_items[${potIndex}][size]" placeholder="e.g. 14&quot; Grey">
            <input type="number" name="pot_items[${potIndex}][qty]" min="0" placeholder="0" class="sf-pot-qty" oninput="updateTotals()">
            <button type="button" class="sf-del-btn" onclick="removeRepRow(this, 'pots')" aria-label="Remove">✕</button>
        `;
        wrap.appendChild(row);
        potIndex++;
        row.querySelector('input').focus();
    }

    function removeRepRow(btn, type) {
        const container = document.getElementById(type === 'plants' ? 'plants-rows' : 'pots-rows');
        if (container.children.length <= 1) {
            btn.closest('.sf-rep-row').querySelectorAll('input').forEach(i => i.value = '');
        } else {
            btn.closest('.sf-rep-row').remove();
        }
        updateTotals();
    }

    function updateTotals() {
        let pTotal = 0;
        document.querySelectorAll('.sf-plant-qty').forEach(el => {
            pTotal += Math.max(0, parseInt(el.value || '0', 10));
        });
        let potTotal = 0;
        document.querySelectorAll('.sf-pot-qty').forEach(el => {
            potTotal += Math.max(0, parseInt(el.value || '0', 10));
        });
        document.getElementById('plants-total-label').textContent = `Total: ${pTotal}`;
        document.getElementById('pots-total-label').textContent = `Total: ${potTotal}`;
    }

    function toggleStaffMs(e) {
        e.stopPropagation();
        document.getElementById('sf-staff-ms')?.classList.toggle('is-open');
    }

    function updateStaffMsLabel() {
        const checked = Array.from(document.querySelectorAll('#sf-staff-ms-menu input[type="checkbox"]:checked'));
        const label = document.getElementById('sf-ms-label');
        if (!label) return;
        if (checked.length === 0) {
            label.textContent = '— Select field staff —';
            label.style.color = 'var(--color-muted)';
        } else if (checked.length <= 2) {
            label.textContent = checked.map(c => c.dataset.name).join(', ');
            label.style.color = 'var(--color-text)';
        } else {
            label.textContent = `${checked.length} staff selected`;
            label.style.color = 'var(--color-text)';
        }
    }

    document.addEventListener('click', function (e) {
        if (!e.target.closest('#sf-staff-ms')) {
            document.getElementById('sf-staff-ms')?.classList.remove('is-open');
        }
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') document.getElementById('sf-staff-ms')?.classList.remove('is-open');
    });

    updateStaffMsLabel();
    updateTotals();
</script>
