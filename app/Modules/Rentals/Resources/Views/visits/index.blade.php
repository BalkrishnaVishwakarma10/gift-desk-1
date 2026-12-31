@extends('layouts.app')

@php
    use App\Modules\Rentals\Models\RentalVisit;
@endphp

@section('page_title', 'Rental Visits')
@section('page_subtitle', 'Schedule visits, assign field staff, and track completions across all office sites')

@section('page_actions')
    <button type="button" class="btn btn-primary" onclick="openAssignVisitModal()">+ Assign Visit</button>
@endsection

@section('content')
    {{-- Tabs --}}
    <div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:12px;">
        @php
            $tabs = [
                'all' => 'All Visits',
                'unassigned' => 'Unassigned ('.$counts['unassigned'].')',
                'overdue' => 'Overdue ('.$counts['overdue'].')',
                'today' => 'Today ('.$counts['today'].')',
                'upcoming' => 'Upcoming ('.$counts['upcoming'].')',
                'completed' => 'Completed ('.$counts['completed'].')',
                'missed' => 'Missed',
            ];
        @endphp
        @foreach ($tabs as $key => $label)
            <a href="{{ route('rentals.visits.index', array_merge(request()->except('page', 'tab'), ['tab' => $key])) }}"
               class="btn {{ $tab === $key ? 'btn-primary' : '' }}"
               style="height:32px; font-size:0.80rem;">
                {{ $label }}
            </a>
        @endforeach
    </div>

    {{-- Filters --}}
    <div class="card" style="padding:10px 12px; margin-bottom:12px;">
        <form method="GET" action="{{ route('rentals.visits.index') }}" style="display:flex; gap:8px; flex-wrap:wrap; align-items:flex-end; margin:0;">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <label style="flex:1; min-width:180px; display:flex; flex-direction:column; gap:3px; font-size:0.72rem; font-weight:700; text-transform:uppercase; color:var(--color-muted);">
                <span>Search Site</span>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Site code or company…" style="height:32px; padding:0 9px; border-radius:6px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text); font-size:0.82rem;">
            </label>
            <label style="min-width:150px; display:flex; flex-direction:column; gap:3px; font-size:0.72rem; font-weight:700; text-transform:uppercase; color:var(--color-muted);">
                <span>Visit Type</span>
                <select name="visit_type" style="height:32px; padding:0 8px; border-radius:6px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text); font-size:0.82rem;">
                    <option value="">All types</option>
                    @foreach (RentalVisit::TYPES as $val => $label)
                        <option value="{{ $val }}" {{ request('visit_type') === $val ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label style="min-width:150px; display:flex; flex-direction:column; gap:3px; font-size:0.72rem; font-weight:700; text-transform:uppercase; color:var(--color-muted);">
                <span>Assigned Staff</span>
                <select name="staff_id" style="height:32px; padding:0 8px; border-radius:6px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text); font-size:0.82rem;">
                    <option value="">All staff</option>
                    @foreach ($staffMembers as $staff)
                        <option value="{{ $staff->id }}" {{ (string) request('staff_id') === (string) $staff->id ? 'selected' : '' }}>{{ $staff->name }}</option>
                    @endforeach
                </select>
            </label>
            <button class="btn btn-primary" type="submit" style="height:32px;">Filter</button>
            <a class="btn" href="{{ route('rentals.visits.index', ['tab' => $tab]) }}" style="height:32px;">Reset</a>
        </form>
    </div>

    <div class="card table-wrap" style="overflow:visible;">
        <table>
            <thead>
                <tr>
                    <th>Scheduled Date</th>
                    <th>Office Site</th>
                    <th>Type</th>
                    <th>Assign Field Staff</th>
                    <th>Status</th>
                    <th>Time Spent</th>
                    <th>Done By</th>
                    <th style="text-align:right;">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($visits as $visit)
                    <tr>
                        <td>
                            <div style="font-weight:600; color: {{ $visit->is_overdue ? 'var(--color-danger)' : 'inherit' }};">
                                {{ $visit->scheduled_date?->format('d M Y') }}
                            </div>
                            <div class="muted" style="font-size:0.74rem;">{{ $visit->scheduled_time_slot ?: 'Any time' }}</div>
                        </td>
                        <td>
                            <a href="{{ route('rentals.sites.show', $visit->site) }}" style="font-weight:600; color:var(--color-text); text-decoration:none;">
                                {{ $visit->site->company_name }}
                            </a>
                            <div class="muted" style="font-size:0.74rem;">{{ $visit->site->site_code }} · {{ $visit->site->site_name }}</div>
                        </td>
                        <td><span class="badge {{ $visit->visit_type === 'survey' ? 'badge-info' : 'badge-success' }}">{{ $visit->visit_type === 'survey' ? 'Survey' : 'Maintenance' }}</span></td>
                        <td>
                            @if ($visit->canBeCompleted())
                                <form method="POST" action="{{ route('rentals.visits.assign', $visit) }}" style="margin:0;">
                                    @csrf
                                    @method('PATCH')
                                    <select name="assigned_staff_id" onchange="this.form.submit()" style="height:28px; padding:0 8px; border-radius:6px; border:1px solid {{ $visit->assigned_staff_id ? 'var(--color-border)' : '#d97706' }}; background:var(--color-surface); font-size:0.78rem; min-width:135px;">
                                        <option value="">— Unassigned —</option>
                                        @foreach ($staffMembers as $staff)
                                            <option value="{{ $staff->id }}" {{ (int) $visit->assigned_staff_id === (int) $staff->id ? 'selected' : '' }}>
                                                {{ $staff->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </form>
                            @else
                                <span>{{ $visit->assignedStaff?->name ?? 'Unassigned' }}</span>
                            @endif
                            @if ($visit->replacementStaff)
                                <div class="muted" style="font-size:0.71rem; color:#b45309; font-weight:600; margin-top:2px;">Covered by: {{ $visit->replacementStaff->name }}</div>
                            @endif
                        </td>
                        <td>
                            @php
                                $badge = match($visit->status) {
                                    'completed' => 'badge-success',
                                    'missed' => 'badge-danger',
                                    'cancelled' => '',
                                    default => $visit->is_overdue ? 'badge-danger' : 'badge-info',
                                };
                            @endphp
                            <span class="badge {{ $badge }}">{{ $visit->is_overdue ? 'Overdue' : $visit->status_label }}</span>
                        </td>
                        <td style="white-space:nowrap; font-size:0.82rem;">
                            @if ($visit->duration_formatted)
                                <strong style="color:#166534;">{{ $visit->duration_formatted }}</strong>
                            @else
                                <span class="muted">—</span>
                            @endif
                        </td>
                        <td style="white-space:nowrap; font-size:0.82rem;">
                            @if ($visit->status === 'completed' && $visit->completedBy)
                                <div style="font-weight:600;">{{ $visit->completedBy->name }}</div>
                                <div class="muted" style="font-size:0.70rem;">{{ $visit->completedBy->isFieldStaff() ? 'Field Staff' : ($visit->completedBy->isAdmin() ? 'Admin' : 'Back Office') }}</div>
                            @else
                                <span class="muted">—</span>
                            @endif
                        </td>
                        <td style="text-align:right;">
                            <div class="row-actions-menu">
                                <button type="button" class="btn" onclick="toggleVisitMenu(event, this)" style="height:28px; padding:0 10px; font-size:0.76rem;">
                                    Action ▾
                                </button>
                                <div class="row-actions-dropdown" role="menu">
                                    <a href="{{ route('rentals.visits.show', $visit) }}" class="v-drop-item" role="menuitem">View</a>
                                    @if ($visit->canBeCompleted())
                                        <button type="button" class="v-drop-item" role="menuitem"
                                                onclick="closeAllVisitMenus(); openAssignAnotherModal('{{ route('rentals.visits.assign-another', $visit) }}', '{{ addslashes($visit->scheduled_date?->format('d M Y') ?? '') }}', '{{ addslashes($visit->assignedStaff?->name ?? 'Unassigned') }}', '{{ $visit->replacement_staff_id ?? '' }}', '{{ addslashes($visit->replacement_staff_note ?? '') }}');">
                                            Assign Another
                                        </button>
                                        <form method="POST" action="{{ route('rentals.visits.mark-done', $visit) }}" style="margin:0;">
                                            @csrf
                                            <button type="submit" class="v-drop-item" role="menuitem">Mark Done</button>
                                        </form>
                                    @endif
                                    @if (auth()->user()?->isAdmin())
                                        <div style="border-top:1px solid var(--color-border); margin:4px 0;"></div>
                                        <form method="POST" action="{{ route('rentals.visits.destroy', $visit) }}" data-confirm="Delete this visit?" style="margin:0;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="v-drop-item is-danger" role="menuitem">Delete</button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align:center; padding:28px;" class="muted">No visits match this view.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top:12px;">
        {{ $visits->links() }}
    </div>

    {{-- Assign Another Staff Popup Modal --}}
    <div id="assign-another-modal" class="aa-backdrop" role="dialog" aria-modal="true" onclick="if (event.target === this) closeAssignAnotherModal();">
        <div class="aa-dialog">
            <div class="aa-head">
                <div>
                    <h3 style="margin:0; font-size:1rem; font-weight:700;">Assign Another Staff</h3>
                    <div id="aa-modal-sub" class="muted" style="font-size:0.76rem;">Original staff stays unchanged</div>
                </div>
                <button type="button" onclick="closeAssignAnotherModal()" class="aa-close" aria-label="Close">✕</button>
            </div>
            <form method="POST" id="aa-form" action="" style="padding:16px 18px 18px;">
                @csrf
                @method('PATCH')
                <div style="display:flex; flex-direction:column; gap:12px;">
                    <div class="aa-field">
                        <span>Original Assigned Staff (kept)</span>
                        <input type="text" id="aa-original-staff" readonly style="background:var(--color-surface-alt); color:var(--color-muted); cursor:not-allowed;">
                    </div>
                    <label class="aa-field">
                        <span>Replacement Staff</span>
                        <select name="replacement_staff_id" id="aa-staff-select">
                            <option value="">— Remove replacement staff —</option>
                            @foreach ($staffMembers as $staff)
                                <option value="{{ $staff->id }}">{{ $staff->name }} ({{ ucfirst(str_replace('_', ' ', $staff->role)) }})</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="aa-field">
                        <span>Reason / Note (optional)</span>
                        <input type="text" name="replacement_staff_note" id="aa-note-input" placeholder="e.g. Original staff on leave">
                    </label>
                </div>
                <div style="margin-top:16px; padding-top:12px; border-top:1px solid var(--color-border); display:flex; justify-content:flex-end; gap:8px;">
                    <button type="button" onclick="closeAssignAnotherModal()" class="btn">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save</button>
                </div>
            </form>
        </div>
    </div>

    <style>
        .aa-backdrop {
            position: fixed; inset: 0; z-index: 1000; display: none;
            align-items: center; justify-content: center; padding: 16px;
            background: rgba(16, 24, 38, 0.52); backdrop-filter: blur(2px);
        }
        .aa-backdrop.is-open { display: flex; }
        .aa-dialog {
            width: 100%; max-width: 440px; background: var(--color-surface);
            border: 1px solid var(--color-border); border-radius: 14px;
            box-shadow: 0 24px 60px rgba(16, 24, 38, 0.28); overflow: hidden;
        }
        .aa-head {
            display: flex; align-items: center; justify-content: space-between;
            padding: 14px 18px; border-bottom: 1px solid var(--color-border); background: var(--color-surface-alt);
        }
        .aa-close {
            width: 30px; height: 30px; border-radius: 8px;
            border: 1px solid var(--color-border); background: var(--color-surface); color: var(--color-muted); cursor: pointer;
        }
        .aa-field { display: flex; flex-direction: column; gap: 4px; }
        .aa-field span { font-size: 0.76rem; font-weight: 600; color: var(--color-text); }
        .aa-field input, .aa-field select {
            width: 100%; height: 36px; padding: 0 10px; border-radius: 7px;
            border: 1px solid var(--color-border); background: var(--color-surface);
            color: var(--color-text); font-size: 0.84rem; font-family: inherit; box-sizing: border-box;
        }
        .row-actions-menu { position: relative; display: inline-block; }
        .row-actions-dropdown {
            display: none; position: absolute; right: 0; top: calc(100% + 4px);
            min-width: 140px; background: var(--color-surface);
            border: 1px solid var(--color-border); border-radius: 10px;
            box-shadow: 0 10px 28px rgba(16, 24, 38, 0.16); padding: 4px; z-index: 70; text-align: left;
        }
        .row-actions-menu.is-open .row-actions-dropdown { display: block; }
        .v-drop-item {
            display: flex; align-items: center; width: 100%; text-align: left;
            padding: 7px 10px; border: none; border-radius: 6px; background: transparent;
            color: var(--color-text); font-size: 0.82rem; font-weight: 500; cursor: pointer; font-family: inherit;
        }
        .v-drop-item:hover { background: var(--color-surface-alt); }
        .v-drop-item.is-danger { color: var(--color-danger); }
        .v-drop-item.is-danger:hover { background: #fbeae8; }
    </style>

    <script>
        function toggleVisitMenu(e, btn) {
            e.stopPropagation();
            const menu = btn.closest('.row-actions-menu');
            const isOpen = menu.classList.contains('is-open');
            document.querySelectorAll('.row-actions-menu.is-open').forEach(m => m.classList.remove('is-open'));
            if (!isOpen) menu.classList.add('is-open');
        }
        function closeAllVisitMenus() {
            document.querySelectorAll('.row-actions-menu.is-open').forEach(m => m.classList.remove('is-open'));
        }
        function openAssignAnotherModal(actionUrl, dateLabel, originalName, currentReplacementId, currentNote) {
            document.getElementById('aa-form').action = actionUrl;
            document.getElementById('aa-modal-sub').textContent = 'Visit on ' + dateLabel + ' · Original staff stays unchanged';
            document.getElementById('aa-original-staff').value = originalName;
            document.getElementById('aa-staff-select').value = currentReplacementId || '';
            document.getElementById('aa-note-input').value = currentNote || '';
            document.getElementById('assign-another-modal').classList.add('is-open');
            document.body.style.overflow = 'hidden';
        }
        function closeAssignAnotherModal() {
            document.getElementById('assign-another-modal').classList.remove('is-open');
            document.body.style.overflow = '';
        }
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape') { closeAssignAnotherModal(); closeAllVisitMenus(); }
        });
        document.addEventListener('click', function (e) {
            if (!e.target.closest('.row-actions-menu')) closeAllVisitMenus();
        });
    </script>

    @include('rentals::partials._assign-visit-modal')
@endsection
