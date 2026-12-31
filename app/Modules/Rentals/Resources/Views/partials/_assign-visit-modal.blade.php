@php
    use App\Modules\Rentals\Models\RentalVisit;
@endphp

<div id="global-assign-modal" class="av-backdrop" role="dialog" aria-modal="true" aria-labelledby="av-modal-title" onclick="if (event.target === this) closeAssignVisitModal();">
    <div class="av-dialog">
        <div class="av-head">
            <div>
                <h3 id="av-modal-title" style="margin:0; font-size:1rem; font-weight:700;">Assign Visit</h3>
                <div id="av-modal-sub" class="muted" style="font-size:0.75rem;">Schedule a survey or maintenance visit</div>
            </div>
            <button type="button" onclick="closeAssignVisitModal()" class="av-close" aria-label="Close">✕</button>
        </div>

        <form method="POST" action="{{ route('rentals.visits.store') }}" style="padding:16px 18px 18px;">
            @csrf
            <input type="hidden" name="rental_site_id" id="av-site-hidden" disabled>

            <div style="display:grid; grid-template-columns: 1fr 1fr; gap:11px;">
                <div class="av-field" style="grid-column: 1 / -1;">
                    <span>Site <span style="color:var(--color-danger);">*</span></span>
                    <select name="rental_site_id" id="av-site-select" required>
                        <option value="">— Select site —</option>
                        @foreach ($modalSites as $mSite)
                            <option value="{{ $mSite->id }}" data-staff="{{ $mSite->assigned_staff_id ?? '' }}">
                                {{ $mSite->company_name }} — {{ $mSite->site_name }} ({{ $mSite->site_code }})
                            </option>
                        @endforeach
                    </select>
                    <input type="text" id="av-site-locked" readonly style="display:none; background:var(--color-surface-alt); color:var(--color-muted); cursor:not-allowed;">
                </div>

                <label class="av-field">
                    <span>Visit Type <span style="color:var(--color-danger);">*</span></span>
                    <select name="visit_type" required>
                        @foreach (RentalVisit::TYPES as $val => $label)
                            <option value="{{ $val }}" {{ $val === 'maintenance' ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>

                <label class="av-field">
                    <span>Assign Field Staff</span>
                    <select name="assigned_staff_id" id="av-staff-select">
                        <option value="">— Site default staff —</option>
                        @foreach ($staffMembers as $staff)
                            <option value="{{ $staff->id }}">{{ $staff->name }}</option>
                        @endforeach
                    </select>
                </label>

                <label class="av-field">
                    <span>Date <span style="color:var(--color-danger);">*</span></span>
                    <input type="date" name="scheduled_date" required value="{{ today()->toDateString() }}">
                </label>

                <label class="av-field">
                    <span>Time Slot</span>
                    <input type="text" name="scheduled_time_slot" value="10:00 AM - 12:00 PM" placeholder="e.g. 10:00 AM - 12:00 PM">
                </label>

                <label class="av-field" style="grid-column: 1 / -1;">
                    <span>Instructions / Notes</span>
                    <input type="text" name="visit_notes" placeholder="e.g. Bring 2 Areca palms for replacement">
                </label>
            </div>

            <div style="margin-top:16px; padding-top:12px; border-top:1px solid var(--color-border); display:flex; justify-content:flex-end; gap:8px;">
                <button type="button" onclick="closeAssignVisitModal()" class="btn">Cancel</button>
                <button type="submit" class="btn btn-primary">Assign Visit</button>
            </div>
        </form>
    </div>
</div>

<style>
    .av-backdrop {
        position: fixed; inset: 0; z-index: 1000; display: none;
        align-items: center; justify-content: center; padding: 16px;
        background: rgba(16, 24, 38, 0.52); backdrop-filter: blur(2px);
    }
    .av-backdrop.is-open { display: flex; }
    .av-dialog {
        width: 100%; max-width: 480px; background: var(--color-surface);
        border: 1px solid var(--color-border); border-radius: 14px;
        box-shadow: 0 24px 60px rgba(16, 24, 38, 0.28); overflow: hidden;
    }
    .av-head {
        display: flex; align-items: center; justify-content: space-between;
        padding: 14px 18px; border-bottom: 1px solid var(--color-border); background: var(--color-surface-alt);
    }
    .av-close {
        width: 30px; height: 30px; border-radius: 8px;
        border: 1px solid var(--color-border); background: var(--color-surface); color: var(--color-muted); cursor: pointer;
    }
    .av-close:hover { color: var(--color-text); background: #eef1ee; }
    .av-field { display: flex; flex-direction: column; gap: 4px; }
    .av-field span { font-size: 0.76rem; font-weight: 600; color: var(--color-text); }
    .av-field input, .av-field select {
        width: 100%; height: 36px; padding: 0 10px; border-radius: 7px;
        border: 1px solid var(--color-border); background: var(--color-surface);
        color: var(--color-text); font-size: 0.84rem; font-family: inherit; box-sizing: border-box;
    }
</style>

<script>
    function openAssignVisitModal(siteId, siteLabel, defaultStaffId) {
        const selectEl = document.getElementById('av-site-select');
        const hiddenEl = document.getElementById('av-site-hidden');
        const lockedEl = document.getElementById('av-site-locked');
        const staffEl = document.getElementById('av-staff-select');
        const subEl = document.getElementById('av-modal-sub');

        if (siteId) {
            selectEl.style.display = 'none';
            selectEl.disabled = true;
            selectEl.required = false;
            hiddenEl.disabled = false;
            hiddenEl.value = siteId;
            lockedEl.style.display = 'block';
            lockedEl.value = siteLabel || '';
            subEl.textContent = siteLabel || 'Locked to selected site';
            if (defaultStaffId) staffEl.value = defaultStaffId;
        } else {
            selectEl.style.display = 'block';
            selectEl.disabled = false;
            selectEl.required = true;
            selectEl.value = '';
            hiddenEl.disabled = true;
            hiddenEl.value = '';
            lockedEl.style.display = 'none';
            subEl.textContent = 'Schedule a survey or maintenance visit';
            staffEl.value = '';
        }

        document.getElementById('global-assign-modal').classList.add('is-open');
        document.body.style.overflow = 'hidden';
    }

    function closeAssignVisitModal() {
        document.getElementById('global-assign-modal')?.classList.remove('is-open');
        document.body.style.overflow = '';
    }

    document.getElementById('av-site-select')?.addEventListener('change', function () {
        const opt = this.options[this.selectedIndex];
        const staffId = opt?.dataset?.staff || '';
        if (staffId) document.getElementById('av-staff-select').value = staffId;
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeAssignVisitModal();
    });
</script>
