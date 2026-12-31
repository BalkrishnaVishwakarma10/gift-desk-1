@extends(auth()->user()?->isFieldStaff() ? 'rentals::layouts.mobile' : 'layouts.app')

@php
    use App\Modules\Rentals\Models\RentalVisit;
    use App\Modules\Rentals\Models\RentalVisitPhoto;

    $user = auth()->user();
    $isStaff = $user?->isFieldStaff() ?? false;
    $statusKey = $visit->is_overdue ? 'overdue' : $visit->status;
    $statusStyle = match ($statusKey) {
        'completed' => ['bg' => '#e6f4ec', 'fg' => '#166534', 'dot' => '#16a34a'],
        'overdue', 'missed' => ['bg' => '#fbeae8', 'fg' => '#b3261e', 'dot' => '#dc2626'],
        'cancelled' => ['bg' => '#f1f5f9', 'fg' => '#475569', 'dot' => '#94a3b8'],
        default => ['bg' => '#e7eefc', 'fg' => '#1d4ed8', 'dot' => '#2563eb'],
    };
    $durationText = $visit->duration_formatted;
    $checklistDoneCount = is_array($visit->checklist) ? count(array_filter($visit->checklist)) : 0;
    $checklistTotalCount = count(RentalVisit::DEFAULT_CHECKLIST);

    $workDoneItems = [];
    if ($visit->status === RentalVisit::STATUS_COMPLETED) {
        if ($visit->check_in_at && $visit->check_out_at && $durationText) {
            $workDoneItems[] = 'Spent '.$durationText.' on site ('.$visit->check_in_at->format('h:i A').' – '.$visit->check_out_at->format('h:i A').')';
        } elseif ($durationText) {
            $workDoneItems[] = 'Spent '.$durationText.' on site';
        }

        if ($visit->visit_type === RentalVisit::TYPE_SURVEY && is_array($visit->survey_details)) {
            $est = $visit->survey_details['estimated_plants'] ?? null;
            $workDoneItems[] = 'Completed site survey'.($est ? ' (estimated '.$est.' plants)' : '');
            if (! empty($visit->survey_details['lighting_condition'])) {
                $workDoneItems[] = 'Assessed lighting: '.(RentalVisit::LIGHTING_OPTIONS[$visit->survey_details['lighting_condition']] ?? $visit->survey_details['lighting_condition']);
            }
            if (! empty($visit->survey_details['ac_exposure'])) {
                $workDoneItems[] = 'Assessed AC: '.(RentalVisit::AC_OPTIONS[$visit->survey_details['ac_exposure']] ?? $visit->survey_details['ac_exposure']);
            }
            $workDoneItems[] = ! empty($visit->survey_details['water_source_available'])
                ? 'Confirmed water source available'
                : 'Noted no water source available';
        } else {
            if (is_array($visit->checklist)) {
                foreach (RentalVisit::DEFAULT_CHECKLIST as $key => $label) {
                    if (! empty($visit->checklist[$key])) {
                        $workDoneItems[] = $label;
                    }
                }
            }
            if ($visit->plants_checked !== null) {
                $healthyPart = $visit->plants_healthy !== null ? ' ('.$visit->plants_healthy.' healthy)' : '';
                $workDoneItems[] = 'Checked '.$visit->plants_checked.' plants'.$healthyPart;
            }
            if ($visit->plants_replaced > 0) {
                $workDoneItems[] = 'Replaced '.$visit->plants_replaced.' '.($visit->plants_replaced === 1 ? 'plant' : 'plants');
            }
            if ($visit->plants_added > 0) {
                $workDoneItems[] = 'Added '.$visit->plants_added.' '.($visit->plants_added === 1 ? 'plant' : 'plants');
            }
            if ($visit->plants_removed > 0) {
                $workDoneItems[] = 'Removed '.$visit->plants_removed.' '.($visit->plants_removed === 1 ? 'plant' : 'plants');
            }
        }

        if ($visit->photos->isNotEmpty()) {
            $pCount = $visit->photos->count();
            $workDoneItems[] = 'Uploaded '.$pCount.' '.($pCount === 1 ? 'photo' : 'photos');
        }
    }
@endphp

@section('title', $visit->type_label.' Visit')
@section('back_url', route('rentals.my-visits'))
@section('header_title', $visit->site->company_name)
@section('header_subtitle', $visit->type_label.' · '.$visit->scheduled_date?->format('d M Y'))

@section('page_title', $visit->site->company_name)
@section('page_subtitle', $visit->site->site_code.' · '.$visit->site->site_name.' · '.$visit->type_label)

@section('page_actions')
    @if ($user?->canManageOffice())
        <a class="btn" href="{{ route('rentals.sites.show', $visit->site) }}">← Site</a>
        <a class="btn" href="{{ route('rentals.visits.index') }}">All Visits</a>
    @endif

    @if ($visit->canBeCompleted() && $user?->isFieldStaff())
        <a class="btn btn-primary" href="{{ route('rentals.visits.complete-form', $visit) }}">Log Visit</a>
    @endif

    @php
        $showMarkOptions = $user?->canManageOffice() && $visit->canBeCompleted();
        $showDeleteOption = $user?->isAdmin() ?? false;
    @endphp

    @if ($showMarkOptions || $showDeleteOption)
        <div class="vd-actions-menu" id="vd-actions-menu">
            <button type="button" class="btn" onclick="toggleVdActions(event)" aria-haspopup="true" aria-expanded="false">
                Actions ▾
            </button>
            <div class="vd-actions-dropdown" role="menu">
                @if ($showMarkOptions)
                    <form method="POST" action="{{ route('rentals.visits.mark-done', $visit) }}" style="margin:0;">
                        @csrf
                        <button type="submit" class="vd-drop-item" role="menuitem">Mark Done</button>
                    </form>
                    @if ($visit->status !== RentalVisit::STATUS_MISSED)
                        <form method="POST" action="{{ route('rentals.visits.mark-missed', $visit) }}" style="margin:0;">
                            @csrf
                            <button type="submit" class="vd-drop-item" role="menuitem">Mark Missed</button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('rentals.visits.cancel', $visit) }}" data-confirm="Cancel this visit?" style="margin:0;">
                        @csrf
                        <button type="submit" class="vd-drop-item" role="menuitem">Cancel</button>
                    </form>
                @endif
                @if ($showDeleteOption)
                    @if ($showMarkOptions)
                        <div style="border-top:1px solid #e1e5ea; margin:4px 0;"></div>
                    @endif
                    <form method="POST" action="{{ route('rentals.visits.destroy', $visit) }}" data-confirm="Delete this visit?" style="margin:0;">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="vd-drop-item is-danger" role="menuitem">Delete</button>
                    </form>
                @endif
            </div>
        </div>
    @endif
@endsection

@section('content')
    <div class="vd-wrap">
        {{-- Minimal Status Strip --}}
        <div class="vd-hero">
            <div class="vd-hero-left">
                <span class="vd-status-pill" style="background:{{ $statusStyle['bg'] }}; color:{{ $statusStyle['fg'] }};">
                    <span class="vd-dot" style="background:{{ $statusStyle['dot'] }};"></span>
                    {{ $visit->is_overdue ? 'Overdue' : $visit->status_label }}
                </span>
                <span class="vd-meta-pill">{{ $visit->visit_type === 'survey' ? 'Site Survey' : 'Maintenance' }}</span>
                <span class="vd-meta-pill">{{ $visit->scheduled_date?->format('d M Y') }}{{ $visit->scheduled_time_slot ? ' · '.$visit->scheduled_time_slot : '' }}</span>
            </div>

            <div class="vd-hero-right">
                @if ($durationText)
                    <span class="vd-duration-pill">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                        {{ $durationText }}
                    </span>
                @else
                    <span class="vd-duration-pill is-empty">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                        Time not logged
                    </span>
                @endif
            </div>
        </div>

        <div class="vd-grid">
            {{-- Main Column --}}
            <div class="vd-main">
                {{-- Compact Work Done by Staff Summary --}}
                @if ($visit->status === RentalVisit::STATUS_COMPLETED && !empty($workDoneItems))
                    <div class="vd-card vd-work-card">
                        <div class="vd-card-head">
                            <h3>Work Done by Staff</h3>
                            <span class="vd-subtle">{{ $visit->completedBy?->name ?? $visit->assignedStaff?->name ?? 'Staff' }}</span>
                        </div>
                        <ul class="vd-work-list">
                            @foreach ($workDoneItems as $item)
                                <li>
                                    <span class="vd-work-dot">✓</span>
                                    <span>{{ $item }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- Plant Summary Tiles (Completed Maintenance) --}}
                @if ($visit->status === RentalVisit::STATUS_COMPLETED && $visit->visit_type === RentalVisit::TYPE_MAINTENANCE)
                    <div class="vd-card">
                        <div class="vd-card-head">
                            <h3>Plant Summary</h3>
                            @if ($visit->completed_at)
                                <span class="vd-subtle">Updated {{ $visit->completed_at->format('d M Y') }}</span>
                            @endif
                        </div>
                        <div class="vd-stats-grid">
                            <div class="vd-stat">
                                <span class="vd-stat-label">Checked</span>
                                <span class="vd-stat-val">{{ $visit->plants_checked ?? '—' }}</span>
                            </div>
                            <div class="vd-stat is-green">
                                <span class="vd-stat-label">Healthy</span>
                                <span class="vd-stat-val">{{ $visit->plants_healthy ?? '—' }}</span>
                            </div>
                            <div class="vd-stat {{ $visit->plants_replaced > 0 ? 'is-amber' : '' }}">
                                <span class="vd-stat-label">Replaced</span>
                                <span class="vd-stat-val">{{ $visit->plants_replaced }}</span>
                            </div>
                            <div class="vd-stat {{ $visit->plants_added > 0 ? 'is-green' : '' }}">
                                <span class="vd-stat-label">Added</span>
                                <span class="vd-stat-val">{{ $visit->plants_added }}</span>
                            </div>
                            <div class="vd-stat {{ $visit->plants_removed > 0 ? 'is-red' : '' }}">
                                <span class="vd-stat-label">Removed</span>
                                <span class="vd-stat-val">{{ $visit->plants_removed }}</span>
                            </div>
                        </div>
                    </div>
                @endif

                {{-- Maintenance Checklist --}}
                @if ($visit->visit_type === RentalVisit::TYPE_MAINTENANCE && $visit->checklist)
                    <div class="vd-card">
                        <div class="vd-card-head">
                            <h3>Checklist</h3>
                            <span class="vd-subtle">{{ $checklistDoneCount }} / {{ $checklistTotalCount }} completed</span>
                        </div>
                        <div class="vd-checklist">
                            @foreach (RentalVisit::DEFAULT_CHECKLIST as $key => $label)
                                @php $done = !empty($visit->checklist[$key]); @endphp
                                <div class="vd-check-item {{ $done ? 'is-done' : '' }}">
                                    <span class="vd-check-icon">{{ $done ? '✓' : '' }}</span>
                                    <span>{{ $label }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Survey Details --}}
                @if ($visit->visit_type === RentalVisit::TYPE_SURVEY && $visit->survey_details)
                    <div class="vd-card">
                        <div class="vd-card-head"><h3>Site Survey Details</h3></div>
                        <div class="vd-info-grid">
                            <div><span class="vd-dl-label">Estimated Plants</span><strong>{{ $visit->survey_details['estimated_plants'] ?? '—' }}</strong></div>
                            <div><span class="vd-dl-label">Lighting</span><strong>{{ RentalVisit::LIGHTING_OPTIONS[$visit->survey_details['lighting_condition'] ?? ''] ?? '—' }}</strong></div>
                            <div><span class="vd-dl-label">AC Exposure</span><strong>{{ RentalVisit::AC_OPTIONS[$visit->survey_details['ac_exposure'] ?? ''] ?? '—' }}</strong></div>
                            <div><span class="vd-dl-label">Water Source</span><strong>{{ !empty($visit->survey_details['water_source_available']) ? 'Available' : 'Not available' }}</strong></div>
                            <div><span class="vd-dl-label">Preferred Setup</span><strong>{{ $visit->survey_details['preferred_install_date'] ?? '—' }}</strong></div>
                        </div>
                    </div>
                @endif

                {{-- Notes & Client Feedback --}}
                @if ($visit->replacement_notes || $visit->visit_notes || $visit->client_feedback)
                    <div class="vd-card">
                        <div class="vd-card-head"><h3>Notes &amp; Feedback</h3></div>
                        <div class="vd-notes-stack">
                            @if ($visit->replacement_notes)
                                <div class="vd-note-box is-amber">
                                    <span class="vd-note-label">Replacement Notes</span>
                                    <p>{{ $visit->replacement_notes }}</p>
                                </div>
                            @endif
                            @if ($visit->visit_notes)
                                <div class="vd-note-box">
                                    <span class="vd-note-label">{{ $visit->status === RentalVisit::STATUS_COMPLETED ? 'Visit Notes' : 'Instructions' }}</span>
                                    <p>{{ $visit->visit_notes }}</p>
                                </div>
                            @endif
                            @if ($visit->client_feedback)
                                <div class="vd-note-box is-green">
                                    <span class="vd-note-label">Client Feedback</span>
                                    <p>{{ $visit->client_feedback }}</p>
                                </div>
                            @endif
                        </div>
                    </div>
                @endif

                {{-- Photos Gallery --}}
                <div class="vd-card">
                    <div class="vd-card-head">
                        <h3>Photos <span class="vd-count">{{ $visit->photos->count() }}</span></h3>
                    </div>

                    @if ($visit->photos->isNotEmpty())
                        <div class="vd-photo-grid">
                            @foreach ($visit->photos as $photo)
                                <div class="vd-photo-card">
                                    <button type="button" class="vd-photo-thumb" onclick="openLightbox('{{ $photo->url }}', '{{ addslashes($photo->caption ?: $photo->category_label) }}')" aria-label="View photo">
                                        <img src="{{ $photo->url }}" alt="{{ $photo->caption ?: $photo->category_label }}" loading="lazy">
                                    </button>
                                    <div class="vd-photo-meta">
                                        <div style="min-width:0;">
                                            <span class="vd-photo-tag">{{ $photo->category_label }}</span>
                                            @if ($photo->caption)
                                                <div class="vd-photo-cap">{{ $photo->caption }}</div>
                                            @endif
                                        </div>
                                        @if ($user?->canManageOffice() || ((int) $photo->uploaded_by === (int) $user?->id && $visit->status !== RentalVisit::STATUS_CANCELLED))
                                            <form method="POST" action="{{ route('rentals.photos.destroy', $photo) }}" data-confirm="Delete this photo?" style="margin:0;">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="vd-photo-del" title="Delete photo" aria-label="Delete photo">✕</button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="vd-empty-photos">No photos uploaded for this visit yet.</div>
                    @endif

                    @if ($visit->status !== RentalVisit::STATUS_CANCELLED)
                        <form method="POST" action="{{ route('rentals.visits.photos.store', $visit) }}" enctype="multipart/form-data" class="vd-upload-bar">
                            @csrf
                            <select name="category" required class="vd-input" style="max-width:120px;">
                                @foreach (RentalVisitPhoto::CATEGORIES as $val => $label)
                                    <option value="{{ $val }}" {{ ($visit->visit_type === 'survey' && $val === 'survey') || ($visit->visit_type !== 'survey' && $val === 'after') ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                            <input type="text" name="caption" placeholder="Caption (optional)" class="vd-input" style="flex:1; min-width:130px;">
                            <label class="vd-file-btn">
                                {{ $isStaff ? 'Take Photo (Camera)' : 'Choose Photos' }}
                                @if ($isStaff)
                                    <input type="file" name="photos[]" accept="image/*" capture="environment" required onchange="this.closest('form').querySelector('.vd-file-count').textContent = this.files.length ? this.files.length + ' selected' : ''" style="display:none;">
                                @else
                                    <input type="file" name="photos[]" multiple accept="image/jpeg,image/png,image/webp" required onchange="this.closest('form').querySelector('.vd-file-count').textContent = this.files.length ? this.files.length + ' selected' : ''" style="display:none;">
                                @endif
                            </label>
                            <span class="vd-file-count vd-subtle"></span>
                            <button type="submit" class="btn btn-primary" style="height:34px; padding:0 14px;">Upload</button>
                        </form>
                    @endif
                </div>
            </div>

            {{-- Side Column --}}
            <aside class="vd-side">
                {{-- Visit Timing & Meta --}}
                <div class="vd-card">
                    <div class="vd-card-head"><h3>Visit Details</h3></div>
                    <dl class="vd-dl">
                        <div>
                            <dt>Staff</dt>
                            <dd>
                                <span class="vd-avatar">{{ strtoupper(substr($visit->assignedStaff?->name ?? 'U', 0, 1)) }}</span>
                                {{ $visit->assignedStaff?->name ?? 'Unassigned' }}
                            </dd>
                        </div>
                        <div>
                            <dt>Staff Phone</dt>
                            <dd>
                                @if ($visit->assignedStaff?->phone)
                                    <a href="tel:{{ $visit->assignedStaff->phone }}" class="vd-link">{{ $visit->assignedStaff->phone }}</a>
                                @else
                                    <span class="vd-subtle">—</span>
                                @endif
                            </dd>
                        </div>
                        @if ($visit->replacementStaff)
                            <div>
                                <dt>Covered By</dt>
                                <dd>
                                    <span class="vd-avatar" style="background:#fef3c7; color:#b45309;">{{ strtoupper(substr($visit->replacementStaff->name, 0, 1)) }}</span>
                                    <strong>{{ $visit->replacementStaff->name }}</strong>
                                    @if ($visit->replacementStaff->phone)
                                        <div style="margin-top:2px;"><a href="tel:{{ $visit->replacementStaff->phone }}" class="vd-link">{{ $visit->replacementStaff->phone }}</a></div>
                                    @endif
                                    @if ($visit->replacement_staff_note)
                                        <div class="vd-subtle" style="margin-top:2px;">{{ $visit->replacement_staff_note }}</div>
                                    @endif
                                </dd>
                            </div>
                        @endif
                        <div>
                            <dt>Time Period</dt>
                            <dd>
                                @if ($visit->check_in_at || $visit->check_out_at)
                                    {{ $visit->check_in_at?->format('h:i A') ?? '—' }} → {{ $visit->check_out_at?->format('h:i A') ?? '—' }}
                                @else
                                    <span class="vd-subtle">Not recorded</span>
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt>Time Spent</dt>
                            <dd>
                                @if ($durationText)
                                    <strong style="color:#166534;">{{ $durationText }}</strong>
                                @else
                                    <span class="vd-subtle">—</span>
                                @endif
                            </dd>
                        </div>
                        @if ($visit->completed_at)
                            <div>
                                <dt>Completed</dt>
                                <dd>{{ $visit->completed_at->format('d M Y, h:i A') }}<div class="vd-subtle">by {{ $visit->completedBy?->name ?? '—' }}</div></dd>
                            </div>
                        @endif
                        @if ($visit->nextVisit)
                            <div>
                                <dt>Next Visit</dt>
                                <dd><a href="{{ route('rentals.visits.show', $visit->nextVisit) }}" class="vd-link">{{ $visit->nextVisit->scheduled_date->format('d M Y') }} →</a></dd>
                            </div>
                        @endif
                    </dl>
                </div>

                {{-- Site Contact --}}
                <div class="vd-card">
                    <div class="vd-card-head"><h3>Site Contact</h3></div>
                    <dl class="vd-dl">
                        <div><dt>Office</dt><dd><strong>{{ $visit->site->company_name }}</strong><div class="vd-subtle">{{ $visit->site->site_name }} ({{ $visit->site->site_code }})</div></dd></div>
                        <div><dt>Contact</dt><dd>{{ $visit->site->contact_name ?: '—' }}</dd></div>
                        <div>
                            <dt>Phone</dt>
                            <dd>
                                @if ($visit->site->contact_phone)
                                    <a href="tel:{{ $visit->site->contact_phone }}" class="vd-link">{{ $visit->site->contact_phone }}</a>
                                @else — @endif
                            </dd>
                        </div>
                        <div>
                            <dt>Address</dt>
                            <dd>
                                {{ $visit->site->full_address ?: '—' }}
                                @if ($visit->site->map_link)
                                    <div style="margin-top:4px;"><a href="{{ $visit->site->map_link }}" target="_blank" rel="noopener" class="vd-link">Open in Maps ↗</a></div>
                                @endif
                            </dd>
                        </div>
                    </dl>
                </div>
            </aside>
        </div>
    </div>

    {{-- Photo Lightbox --}}
    <div id="vd-lightbox" class="vd-lightbox" onclick="closeLightbox()">
        <button type="button" class="vd-lightbox-close" onclick="closeLightbox()" aria-label="Close">✕</button>
        <img id="vd-lightbox-img" src="" alt="" onclick="event.stopPropagation()">
        <div id="vd-lightbox-cap"></div>
    </div>

    <style>
        .vd-wrap { display: flex; flex-direction: column; gap: 14px; }
        .vd-actions-menu { position: relative; display: inline-block; }
        .vd-actions-dropdown {
            display: none; position: absolute; right: 0; top: calc(100% + 6px);
            min-width: 160px; background: #fff; border: 1px solid #e1e5ea;
            border-radius: 10px; box-shadow: 0 12px 32px rgba(16, 24, 38, 0.16);
            padding: 5px; z-index: 60; text-align: left;
        }
        .vd-actions-menu.is-open .vd-actions-dropdown { display: block; }
        .vd-drop-item {
            display: flex; align-items: center; width: 100%; text-align: left;
            padding: 8px 11px; border: none; border-radius: 7px; background: transparent;
            color: #101826; font-size: 0.84rem; font-weight: 500; cursor: pointer; font-family: inherit;
        }
        .vd-drop-item:hover { background: #f4f6f8; }
        .vd-drop-item.is-danger { color: #b3261e; }
        .vd-drop-item.is-danger:hover { background: #fbeae8; }
        .vd-hero {
            display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px;
            background: #fff; border: 1px solid #e1e5ea; border-radius: 12px; padding: 11px 16px;
        }
        .vd-hero-left, .vd-hero-right { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
        .vd-status-pill {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 4px 11px; border-radius: 999px; font-size: 0.78rem; font-weight: 700;
        }
        .vd-dot { width: 7px; height: 7px; border-radius: 999px; }
        .vd-meta-pill {
            display: inline-flex; align-items: center;
            padding: 4px 10px; border-radius: 999px; font-size: 0.76rem; font-weight: 500;
            background: #f4f6f8; color: #334155;
        }
        .vd-duration-pill {
            display: inline-flex; align-items: center; gap: 5px;
            padding: 4px 11px; border-radius: 999px; font-size: 0.78rem; font-weight: 700;
            background: #e6f0ea; color: #1f4d36;
        }
        .vd-duration-pill.is-empty { background: #f4f6f8; color: #64748b; font-weight: 500; }

        .vd-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.6fr) minmax(260px, 0.85fr);
            gap: 14px;
            align-items: start;
        }
        @media (max-width: 900px) {
            .vd-grid { grid-template-columns: 1fr; }
        }
        .vd-main, .vd-side { display: flex; flex-direction: column; gap: 14px; min-width: 0; }

        .vd-card {
            background: #fff; border: 1px solid #e1e5ea; border-radius: 12px; padding: 16px 18px;
        }
        .vd-card-head {
            display: flex; justify-content: space-between; align-items: center; gap: 8px;
            margin-bottom: 12px;
        }
        .vd-card-head h3 {
            margin: 0; font-size: 0.90rem; font-weight: 700; color: #101826;
            display: inline-flex; align-items: center; gap: 6px;
        }
        .vd-subtle { font-size: 0.75rem; color: #64748b; font-weight: 400; }
        .vd-count {
            display: inline-flex; align-items: center; justify-content: center;
            min-width: 20px; height: 20px; padding: 0 6px; border-radius: 999px;
            background: #edf1ee; color: #1f4d36; font-size: 0.72rem; font-weight: 700;
        }

        .vd-work-card { background: #fbfdfb; border-color: #d6e6dc; }
        .vd-work-list {
            list-style: none; margin: 0; padding: 0;
            display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 6px 14px;
        }
        .vd-work-list li {
            display: flex; align-items: flex-start; gap: 8px;
            font-size: 0.83rem; color: #1e293b; line-height: 1.4;
        }
        .vd-work-dot {
            color: #2f6d4f; font-weight: 700; flex-shrink: 0; margin-top: 1px;
        }

        .vd-stats-grid {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 8px;
        }
        @media (max-width: 560px) {
            .vd-stats-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        }
        .vd-stat {
            border: 1px solid #e8ecef; border-radius: 10px; padding: 10px 12px;
            background: #f9fafb; display: flex; flex-direction: column; gap: 2px;
        }
        .vd-stat.is-green { background: #f2f8f4; border-color: #cde3d5; }
        .vd-stat.is-amber { background: #fffbeb; border-color: #fde68a; }
        .vd-stat.is-red { background: #fef2f2; border-color: #fecaca; }
        .vd-stat-label { font-size: 0.70rem; font-weight: 600; text-transform: uppercase; color: #64748b; letter-spacing: 0.03em; }
        .vd-stat-val { font-size: 1.35rem; font-weight: 700; color: #101826; line-height: 1.15; }

        .vd-checklist {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 8px;
        }
        .vd-check-item {
            display: flex; align-items: center; gap: 10px;
            padding: 9px 11px; border-radius: 9px;
            border: 1px solid #e8ecef; background: #fafbfc;
            font-size: 0.84rem; color: #64748b;
        }
        .vd-check-item.is-done {
            background: #f4f9f6; border-color: #cce2d4; color: #14532d; font-weight: 500;
        }
        .vd-check-icon {
            width: 20px; height: 20px; border-radius: 999px; flex-shrink: 0;
            display: inline-flex; align-items: center; justify-content: center;
            border: 1.5px solid #cbd5e1; font-size: 0.72rem; font-weight: 700; color: #fff;
        }
        .vd-check-item.is-done .vd-check-icon {
            background: #2f6d4f; border-color: #2f6d4f;
        }

        .vd-info-grid {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 10px; font-size: 0.85rem;
        }
        .vd-dl-label { display: block; font-size: 0.72rem; color: #64748b; margin-bottom: 2px; }

        .vd-notes-stack { display: flex; flex-direction: column; gap: 9px; }
        .vd-note-box {
            padding: 10px 12px; border-radius: 9px; background: #f8fafc; border-left: 3px solid #94a3b8;
        }
        .vd-note-box.is-amber { background: #fffbeb; border-left-color: #d97706; }
        .vd-note-box.is-green { background: #f2f8f4; border-left-color: #2f6d4f; }
        .vd-note-label { display: block; font-size: 0.70rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; color: #475569; margin-bottom: 3px; }
        .vd-note-box p { margin: 0; font-size: 0.85rem; color: #1e293b; line-height: 1.45; }

        .vd-photo-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(170px, 1fr));
            gap: 10px;
        }
        .vd-photo-card {
            border: 1px solid #e1e5ea; border-radius: 10px; overflow: hidden; background: #fff;
        }
        .vd-photo-thumb {
            display: block; width: 100%; aspect-ratio: 4 / 3; padding: 0; border: none;
            background: #f1f5f3; cursor: zoom-in; overflow: hidden;
        }
        .vd-photo-thumb img {
            width: 100%; height: 100%; object-fit: cover; display: block; transition: transform 160ms ease;
        }
        .vd-photo-thumb:hover img { transform: scale(1.03); }
        .vd-photo-meta {
            display: flex; align-items: center; justify-content: space-between; gap: 6px; padding: 8px 9px;
        }
        .vd-photo-tag {
            display: inline-block; font-size: 0.68rem; font-weight: 700; text-transform: uppercase;
            letter-spacing: 0.03em; padding: 2px 7px; border-radius: 999px;
            background: #edf1ee; color: #1f4d36;
        }
        .vd-photo-cap { font-size: 0.74rem; color: #475569; margin-top: 3px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 130px; }
        .vd-photo-del {
            width: 24px; height: 24px; border-radius: 6px; border: 1px solid #f4c7c3;
            background: #fbeae8; color: #b3261e; font-size: 0.70rem; cursor: pointer; flex-shrink: 0;
        }
        .vd-empty-photos {
            padding: 20px; text-align: center; border-radius: 9px;
            background: #f8fafc; border: 1px dashed #cbd5e1; color: #64748b; font-size: 0.82rem;
        }

        .vd-upload-bar {
            display: flex; flex-wrap: wrap; align-items: center; gap: 8px;
            margin-top: 12px; padding-top: 12px; border-top: 1px solid #e8ecef;
        }
        .vd-input {
            height: 34px; padding: 0 9px; border-radius: 7px;
            border: 1px solid #d5dbe1; background: #fff; color: #101826;
            font-size: 0.80rem; font-family: inherit;
        }
        .vd-file-btn {
            display: inline-flex; align-items: center; height: 34px; padding: 0 12px;
            border-radius: 7px; border: 1px dashed #2f6d4f; background: #f2f8f4;
            color: #1f4d36; font-size: 0.78rem; font-weight: 600; cursor: pointer;
        }

        .vd-dl { margin: 0; display: flex; flex-direction: column; gap: 11px; font-size: 0.84rem; }
        .vd-dl > div { display: grid; grid-template-columns: 88px 1fr; gap: 8px; align-items: start; }
        .vd-dl dt { color: #64748b; font-size: 0.78rem; }
        .vd-dl dd { margin: 0; color: #101826; }
        .vd-avatar {
            display: inline-flex; align-items: center; justify-content: center;
            width: 22px; height: 22px; border-radius: 999px; margin-right: 5px;
            background: #e6f0ea; color: #1f4d36; font-size: 0.70rem; font-weight: 700; vertical-align: middle;
        }
        .vd-link { color: #2f6d4f; font-weight: 600; }
        .vd-link:hover { text-decoration: underline; }

        .vd-lightbox {
            display: none; position: fixed; inset: 0; z-index: 1100;
            background: rgba(16, 24, 38, 0.88); backdrop-filter: blur(4px);
            flex-direction: column; align-items: center; justify-content: center; padding: 20px;
        }
        .vd-lightbox.is-open { display: flex; }
        .vd-lightbox img { max-width: 92vw; max-height: 80vh; border-radius: 10px; box-shadow: 0 20px 50px rgba(0,0,0,0.45); }
        #vd-lightbox-cap { color: #e2e8f0; margin-top: 10px; font-size: 0.86rem; font-weight: 500; }
        .vd-lightbox-close {
            position: absolute; top: 18px; right: 20px;
            width: 36px; height: 36px; border-radius: 999px;
            border: 1px solid rgba(255,255,255,0.25); background: rgba(255,255,255,0.12);
            color: #fff; font-size: 1rem; cursor: pointer;
        }
    </style>

    <script>
        function toggleVdActions(e) {
            e.stopPropagation();
            document.getElementById('vd-actions-menu')?.classList.toggle('is-open');
        }
        document.addEventListener('click', function (e) {
            if (!e.target.closest('#vd-actions-menu')) {
                document.getElementById('vd-actions-menu')?.classList.remove('is-open');
            }
        });
        function openLightbox(src, caption) {
            document.getElementById('vd-lightbox-img').src = src;
            document.getElementById('vd-lightbox-cap').textContent = caption || '';
            document.getElementById('vd-lightbox').classList.add('is-open');
        }
        function closeLightbox() {
            document.getElementById('vd-lightbox').classList.remove('is-open');
        }
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape') {
                closeLightbox();
                document.getElementById('vd-actions-menu')?.classList.remove('is-open');
            }
        });
    </script>
@endsection
