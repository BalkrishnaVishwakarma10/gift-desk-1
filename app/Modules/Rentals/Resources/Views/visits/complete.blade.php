@extends('rentals::layouts.mobile')

@php
    use App\Modules\Rentals\Models\RentalVisit;
    use App\Modules\Rentals\Models\RentalVisitPhoto;
    $isSurvey = $visit->visit_type === RentalVisit::TYPE_SURVEY;
@endphp

@section('title', 'Log '.$visit->type_label)
@section('back_url', route('rentals.my-visits'))
@section('header_title', $visit->site->company_name)
@section('header_subtitle', $visit->type_label.' · '.$visit->site->site_name)

@section('content')
    {{-- Quick Site Contact Bar --}}
    <div class="m-card" style="margin-bottom:12px; display:flex; flex-direction:column; gap:10px;">
        <div style="font-size:13px; color:#334155; line-height:1.4;">
            <strong>{{ $visit->site->site_name }}</strong>
            @if ($visit->site->full_address)
                <div style="color:var(--muted); margin-top:2px;">{{ $visit->site->full_address }}</div>
            @endif
        </div>
        @if ($visit->site->contact_phone || $visit->site->map_link)
            <div style="display:flex; gap:8px;">
                @if ($visit->site->contact_phone)
                    <a href="tel:{{ $visit->site->contact_phone }}" class="m-btn" style="flex:1; min-height:40px; font-size:13px;">
                        Call {{ $visit->site->contact_name ?: 'Contact' }}
                    </a>
                @endif
                @if ($visit->site->map_link)
                    <a href="{{ $visit->site->map_link }}" target="_blank" rel="noopener" class="m-btn" style="flex:1; min-height:40px; font-size:13px;">
                        Open Map ↗
                    </a>
                @endif
            </div>
        @endif
    </div>

    <form id="complete-visit-form" method="POST" action="{{ route('rentals.visits.complete', $visit) }}" enctype="multipart/form-data">
        @csrf

        {{-- Visit Time Period (Check-In / Check-Out) --}}
        <div class="m-card" style="margin-bottom:12px;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
                <span style="font-size:13px; font-weight:700; text-transform:uppercase; color:var(--muted);">Visit Time Period</span>
                <span id="visit-duration-badge" class="m-badge m-badge-green" style="display:none;"></span>
            </div>
            <div style="display:grid; grid-template-columns: 1fr 1fr; gap:10px;">
                <div>
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:4px;">
                        <label for="check_in_time" style="font-size:12px; font-weight:600;">Start (Check-in)</label>
                        <button type="button" onclick="setNowTime('check_in_time')" style="border:none; background:none; color:var(--brand); font-size:11.5px; font-weight:700; cursor:pointer; padding:0;">Now</button>
                    </div>
                    <input class="m-input" type="time" id="check_in_time" name="check_in_time" value="{{ old('check_in_time', $visit->check_in_at?->format('H:i')) }}" onchange="calcDuration()">
                </div>
                <div>
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:4px;">
                        <label for="check_out_time" style="font-size:12px; font-weight:600;">End (Check-out)</label>
                        <button type="button" onclick="setNowTime('check_out_time')" style="border:none; background:none; color:var(--brand); font-size:11.5px; font-weight:700; cursor:pointer; padding:0;">Now</button>
                    </div>
                    <input class="m-input" type="time" id="check_out_time" name="check_out_time" value="{{ old('check_out_time', $visit->check_out_at?->format('H:i')) }}" onchange="calcDuration()">
                </div>
            </div>
        </div>

        @if ($isSurvey)
            <div class="m-card" style="margin-bottom:12px;">
                <div style="font-size:13px; font-weight:700; text-transform:uppercase; color:var(--muted); margin-bottom:10px;">Site Survey Details</div>
                <div style="display:flex; flex-direction:column; gap:12px;">
                    <div>
                        <label style="display:block; font-size:12.5px; font-weight:600; margin-bottom:4px;">Estimated Plants Needed</label>
                        <input class="m-input" type="number" name="survey_details[estimated_plants]" min="0" inputmode="numeric" value="{{ old('survey_details.estimated_plants', $visit->survey_details['estimated_plants'] ?? '') }}" placeholder="e.g. 25">
                    </div>
                    <div>
                        <label style="display:block; font-size:12.5px; font-weight:600; margin-bottom:4px;">Lighting Condition</label>
                        <select class="m-input" name="survey_details[lighting_condition]">
                            <option value="">— Select —</option>
                            @foreach (RentalVisit::LIGHTING_OPTIONS as $val => $label)
                                <option value="{{ $val }}" {{ old('survey_details.lighting_condition', $visit->survey_details['lighting_condition'] ?? '') === $val ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label style="display:block; font-size:12.5px; font-weight:600; margin-bottom:4px;">AC Exposure</label>
                        <select class="m-input" name="survey_details[ac_exposure]">
                            <option value="">— Select —</option>
                            @foreach (RentalVisit::AC_OPTIONS as $val => $label)
                                <option value="{{ $val }}" {{ old('survey_details.ac_exposure', $visit->survey_details['ac_exposure'] ?? '') === $val ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label style="display:block; font-size:12.5px; font-weight:600; margin-bottom:4px;">Preferred Setup Date</label>
                        <input class="m-input" type="date" name="survey_details[preferred_install_date]" value="{{ old('survey_details.preferred_install_date', $visit->survey_details['preferred_install_date'] ?? '') }}">
                    </div>
                    <label class="m-check-row">
                        <input type="checkbox" name="survey_details[water_source_available]" value="1" {{ old('survey_details.water_source_available', $visit->survey_details['water_source_available'] ?? false) ? 'checked' : '' }}>
                        <span>Water source available at site</span>
                    </label>
                </div>
            </div>
        @else
            {{-- Maintenance Checklist (Large Thumb-Friendly Cards) --}}
            <div class="m-card" style="margin-bottom:12px;">
                <div style="font-size:13px; font-weight:700; text-transform:uppercase; color:var(--muted); margin-bottom:10px;">Checklist</div>
                <div style="display:flex; flex-direction:column; gap:8px;">
                    @foreach (RentalVisit::DEFAULT_CHECKLIST as $key => $label)
                        @php $checked = (bool) old('checklist.'.$key, $visit->checklist[$key] ?? false); @endphp
                        <label class="m-check-row {{ $checked ? 'is-checked' : '' }}">
                            <input type="checkbox" name="checklist[{{ $key }}]" value="1" {{ $checked ? 'checked' : '' }} onchange="this.closest('label').classList.toggle('is-checked', this.checked)">
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            {{-- Plant Counts with - / + Stepper Buttons --}}
            <div class="m-card" style="margin-bottom:12px;">
                <div style="font-size:13px; font-weight:700; text-transform:uppercase; color:var(--muted); margin-bottom:10px;">Plant Counts</div>
                <div style="display:flex; flex-direction:column; gap:8px;">
                    @php
                        $counters = [
                            ['name' => 'plants_checked', 'label' => 'Checked', 'value' => old('plants_checked', $visit->site->total_plants)],
                            ['name' => 'plants_healthy', 'label' => 'Healthy', 'value' => old('plants_healthy', $visit->site->total_plants)],
                            ['name' => 'plants_replaced', 'label' => 'Replaced', 'value' => old('plants_replaced', 0)],
                            ['name' => 'plants_added', 'label' => 'Added (+)', 'value' => old('plants_added', 0)],
                            ['name' => 'plants_removed', 'label' => 'Removed (−)', 'value' => old('plants_removed', 0)],
                        ];
                    @endphp
                    @foreach ($counters as $c)
                        <div style="display:flex; align-items:center; justify-content:space-between; padding:6px 0; border-bottom:1px solid #f1f5f3;">
                            <span style="font-size:14px; font-weight:600;">{{ $c['label'] }}</span>
                            <div style="display:flex; align-items:center; gap:8px;">
                                <button type="button" onclick="stepVal('{{ $c['name'] }}', -1)" class="m-stepper-btn" aria-label="Decrease">−</button>
                                <input id="cnt-{{ $c['name'] }}" type="number" name="{{ $c['name'] }}" min="0" inputmode="numeric" value="{{ $c['value'] }}" style="width:58px; height:38px; text-align:center; border:1px solid var(--border); border-radius:9px; font-size:16px; font-weight:700; font-family:inherit;">
                                <button type="button" onclick="stepVal('{{ $c['name'] }}', 1)" class="m-stepper-btn" aria-label="Increase">+</button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Notes --}}
        <div class="m-card" style="margin-bottom:12px; display:flex; flex-direction:column; gap:12px;">
            <div style="font-size:13px; font-weight:700; text-transform:uppercase; color:var(--muted);">Notes</div>
            @if (! $isSurvey)
                <div>
                    <label style="display:block; font-size:12.5px; font-weight:600; margin-bottom:4px;">Replacement / Issue Notes</label>
                    <textarea class="m-input" name="replacement_notes" placeholder="Which plants were replaced or need attention?">{{ old('replacement_notes', $visit->replacement_notes) }}</textarea>
                </div>
            @endif
            <div>
                <label style="display:block; font-size:12.5px; font-weight:600; margin-bottom:4px;">Visit Notes</label>
                <textarea class="m-input" name="visit_notes" placeholder="Summary of work completed">{{ old('visit_notes', $visit->visit_notes) }}</textarea>
            </div>
            <div>
                <label style="display:block; font-size:12.5px; font-weight:600; margin-bottom:4px;">Client Feedback (optional)</label>
                <input class="m-input" type="text" name="client_feedback" value="{{ old('client_feedback', $visit->client_feedback) }}" placeholder="e.g. Client happy with plants">
            </div>
        </div>

        {{-- Photos: Separate Accumulating Before / After / Issue / Survey Slots --}}
        @php
            $photoGroups = $isSurvey
                ? [['key' => 'survey', 'name' => 'survey_photos', 'label' => 'Survey Photos', 'hint' => 'Site corners, light, AC vents, water source']]
                : [
                    ['key' => 'before', 'name' => 'before_photos', 'label' => 'Before Photos', 'hint' => 'Condition before starting work'],
                    ['key' => 'after', 'name' => 'after_photos', 'label' => 'After Photos', 'hint' => 'Condition after finishing work'],
                    ['key' => 'issue', 'name' => 'issue_photos', 'label' => 'Issue Photos (optional)', 'hint' => 'Damaged plants, pests, or pot issues'],
                ];
        @endphp

        <div class="m-card" style="margin-bottom:12px; display:flex; flex-direction:column; gap:14px;">
            <div style="font-size:13px; font-weight:700; text-transform:uppercase; color:var(--muted);">Photos (Multiple Allowed)</div>

            @foreach ($photoGroups as $grp)
                <div class="m-photo-group" data-photo-group="{{ $grp['key'] }}">
                    <div style="display:flex; justify-content:space-between; align-items:baseline; margin-bottom:6px;">
                        <span style="font-size:13.5px; font-weight:700;">{{ $grp['label'] }}</span>
                        <span id="cnt-photo-{{ $grp['key'] }}" style="font-size:11.5px; font-weight:600; color:var(--muted);">0 / 10</span>
                    </div>
                    <div style="font-size:11.5px; color:var(--muted); margin-bottom:8px;">{{ $grp['hint'] }}</div>

                    {{-- Hidden real file input submitted with the form (accumulated via DataTransfer) --}}
                    <input type="file" name="{{ $grp['name'] }}[]" id="store-{{ $grp['key'] }}" multiple accept="image/jpeg,image/png,image/webp" style="display:none;">

                    <label class="m-btn m-photo-btn" style="width:100%;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                        Take Photo (Camera)
                        <input type="file" accept="image/*" capture="environment" onchange="addPhotos('{{ $grp['key'] }}', this)" style="display:none;">
                    </label>

                    <div id="preview-{{ $grp['key'] }}" class="m-preview-grid"></div>
                </div>
            @endforeach
        </div>

        @if (! $isSurvey)
            <div class="m-card" style="display:flex; flex-direction:column; gap:10px;">
                <label class="m-check-row {{ old('auto_schedule_next', $suggestedNextDate ? '1' : '') ? 'is-checked' : '' }}">
                    <input type="checkbox" name="auto_schedule_next" value="1" {{ old('auto_schedule_next', $suggestedNextDate ? '1' : '') ? 'checked' : '' }} onchange="this.closest('label').classList.toggle('is-checked', this.checked)">
                    <span>Auto-schedule next maintenance visit</span>
                </label>
                <div>
                    <label style="display:block; font-size:12px; font-weight:600; color:var(--muted); margin-bottom:4px;">Next Visit Date</label>
                    <input class="m-input" type="date" name="next_visit_date" value="{{ old('next_visit_date', $suggestedNextDate) }}">
                </div>
            </div>
        @endif
    </form>
@endsection

@section('bottom_bar')
    <button type="submit" form="complete-visit-form" class="m-btn m-btn-primary" style="width:100%; min-height:48px; font-size:15.5px;">
        Mark Visit Completed
    </button>
@endsection

@push('head')
<style>
    .m-check-row {
        display: flex; align-items: center; gap: 12px;
        padding: 12px; border-radius: 11px;
        border: 1.5px solid var(--border); background: #fff;
        font-size: 14.5px; font-weight: 500; cursor: pointer;
    }
    .m-check-row input[type="checkbox"] {
        width: 22px; height: 22px; accent-color: var(--brand); flex-shrink: 0;
    }
    .m-check-row.is-checked {
        border-color: var(--brand); background: var(--brand-soft); color: var(--brand-dark); font-weight: 600;
    }
    .m-stepper-btn {
        width: 40px; height: 38px; border-radius: 10px;
        border: 1px solid var(--border); background: #f8faf9;
        color: var(--text); font-size: 20px; font-weight: 700;
        display: inline-flex; align-items: center; justify-content: center; cursor: pointer;
    }
    .m-stepper-btn:active { background: var(--brand-soft); color: var(--brand); }
    .m-photo-group {
        padding-bottom: 12px; border-bottom: 1px solid #edf1ee;
    }
    .m-photo-group:last-child { padding-bottom: 0; border-bottom: none; }
    .m-photo-btn {
        min-height: 44px; font-size: 13.5px;
        border-style: dashed; border-width: 1.5px;
        border-color: var(--brand); color: var(--brand-dark); background: var(--brand-soft);
        cursor: pointer;
    }
    .m-preview-grid {
        display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin-top: 8px;
    }
    .m-preview-grid:empty { display: none; }
    .m-thumb-wrap {
        position: relative; aspect-ratio: 1 / 1; border-radius: 9px; overflow: hidden;
        border: 1px solid var(--border); background: #f1f5f3;
    }
    .m-thumb-wrap img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .m-thumb-del {
        position: absolute; top: 4px; right: 4px;
        width: 24px; height: 24px; border-radius: 999px;
        border: none; background: rgba(16, 24, 38, 0.78); color: #fff;
        font-size: 12px; font-weight: 700; display: inline-flex;
        align-items: center; justify-content: center; cursor: pointer;
    }
</style>
@endpush

@push('scripts')
<script>
    function stepVal(name, delta) {
        const input = document.getElementById('cnt-' + name);
        const current = parseInt(input.value || '0', 10);
        input.value = Math.max(0, current + delta);
    }

    function setNowTime(fieldId) {
        const now = new Date();
        const hh = String(now.getHours()).padStart(2, '0');
        const mm = String(now.getMinutes()).padStart(2, '0');
        document.getElementById(fieldId).value = `${hh}:${mm}`;
        calcDuration();
    }

    function calcDuration() {
        const start = document.getElementById('check_in_time')?.value;
        const end = document.getElementById('check_out_time')?.value;
        const badge = document.getElementById('visit-duration-badge');
        if (!start || !end || !badge) {
            if (badge) badge.style.display = 'none';
            return;
        }
        const [sh, sm] = start.split(':').map(Number);
        const [eh, em] = end.split(':').map(Number);
        let diff = (eh * 60 + em) - (sh * 60 + sm);
        if (diff < 0) diff += 1440;
        const hrs = Math.floor(diff / 60);
        const mins = diff % 60;
        badge.textContent = hrs > 0
            ? (mins > 0 ? `${hrs} hr ${mins} mins` : `${hrs} hr`)
            : `${mins} mins`;
        badge.style.display = 'inline-flex';
    }
    calcDuration();

    const photoBuckets = {
        before: [],
        after: [],
        issue: [],
        survey: [],
    };
    const MAX_PHOTOS_PER_GROUP = 10;

    function addPhotos(group, pickerInput) {
        const files = Array.from(pickerInput.files || []);
        if (!files.length) return;

        const bucket = photoBuckets[group];
        for (const file of files) {
            if (bucket.length >= MAX_PHOTOS_PER_GROUP) {
                alert(`Maximum ${MAX_PHOTOS_PER_GROUP} photos allowed for ${group}.`);
                break;
            }
            bucket.push(file);
        }

        // Clear picker so taking another photo with the same camera always fires onchange
        pickerInput.value = '';
        syncPhotoBucket(group);
    }

    function removePhoto(group, index) {
        photoBuckets[group].splice(index, 1);
        syncPhotoBucket(group);
    }

    function syncPhotoBucket(group) {
        const bucket = photoBuckets[group];
        const storeInput = document.getElementById('store-' + group);
        const countEl = document.getElementById('cnt-photo-' + group);
        const previewEl = document.getElementById('preview-' + group);

        if (storeInput && typeof DataTransfer !== 'undefined') {
            const dt = new DataTransfer();
            bucket.forEach(file => dt.items.add(file));
            storeInput.files = dt.files;
        }

        if (countEl) {
            countEl.textContent = `${bucket.length} / ${MAX_PHOTOS_PER_GROUP}`;
            countEl.style.color = bucket.length > 0 ? 'var(--brand)' : 'var(--muted)';
        }

        if (!previewEl) return;
        previewEl.innerHTML = '';

        bucket.forEach((file, idx) => {
            const wrap = document.createElement('div');
            wrap.className = 'm-thumb-wrap';

            const img = document.createElement('img');
            img.alt = file.name || `${group} photo`;
            const objectUrl = URL.createObjectURL(file);
            img.src = objectUrl;
            img.onload = () => URL.revokeObjectURL(objectUrl);

            const del = document.createElement('button');
            del.type = 'button';
            del.className = 'm-thumb-del';
            del.setAttribute('aria-label', 'Remove photo');
            del.textContent = '✕';
            del.onclick = () => removePhoto(group, idx);

            wrap.appendChild(img);
            wrap.appendChild(del);
            previewEl.appendChild(wrap);
        });
    }
</script>
@endpush
