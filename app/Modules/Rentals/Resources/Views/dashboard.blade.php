@extends('layouts.app')

@php
    $user = auth()->user();
    $hour = (int) now()->format('G');
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
@endphp

@section('content')
    <div class="rdx">
        {{-- Hero Command Banner --}}
        <section class="rdx-hero">
            <div class="rdx-hero-info">
                <div class="rdx-eyebrow">
                    <span class="rdx-live-dot"></span>
                    Rental Desk · {{ today()->format('l, d M Y') }}
                </div>
                <h1>{{ $greeting }}, {{ explode(' ', trim($user?->name ?? 'Admin'))[0] }}</h1>
            </div>
            <div class="rdx-hero-actions">
                <a href="{{ route('rentals.sites.create') }}" class="rdx-btn rdx-btn-ghost">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
                    New Site
                </a>
                <button type="button" onclick="openAssignVisitModal()" class="rdx-btn rdx-btn-primary" style="cursor:pointer; font-family:inherit;">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                    Assign Visit
                </button>
            </div>
        </section>

        {{-- 5 Elevated KPI Cards --}}
        <section class="rdx-kpis">
            <a href="{{ route('rentals.sites.index', ['status' => 'active']) }}" class="rdx-kpi">
                <div class="rdx-kpi-top">
                    <span class="rdx-kpi-title">Active Sites</span>
                    <span class="rdx-icon is-green">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/><path d="M9 21v-4a3 3 0 0 1 6 0v4"/></svg>
                    </span>
                </div>
                <div class="rdx-kpi-num">{{ $kpis['active_sites'] }}</div>
                <div class="rdx-kpi-foot">
                    <span>{{ number_format($kpis['total_pots']) }} pots</span>
                    @if ($kpis['prospect_sites'] > 0)
                        <span class="rdx-chip is-green">+{{ $kpis['prospect_sites'] }} lead</span>
                    @endif
                </div>
            </a>

            <a href="{{ route('rentals.sites.index') }}" class="rdx-kpi">
                <div class="rdx-kpi-top">
                    <span class="rdx-kpi-title">Monthly Rent</span>
                    <span class="rdx-icon is-teal">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3h12M6 8h12M6 13l8.5 8M6 13h3a4 4 0 0 0 0-8"/></svg>
                    </span>
                </div>
                <div class="rdx-kpi-num">₹{{ number_format($kpis['monthly_rent'], 0) }}</div>
                <div class="rdx-kpi-foot">
                    <span>Active contract value</span>
                </div>
            </a>

            <a href="{{ route('rentals.sites.index', ['status' => 'active']) }}" class="rdx-kpi">
                <div class="rdx-kpi-top">
                    <span class="rdx-kpi-title">Total Rental Plants</span>
                    <span class="rdx-icon is-green">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22V10"/><path d="M12 10C12 5 8 2 3 2c0 5 3 8 9 8Z"/><path d="M12 14c0-5 4-8 9-8 0 5-3 8-9 8Z"/></svg>
                    </span>
                </div>
                <div class="rdx-kpi-num">{{ number_format($kpis['total_plants']) }}</div>
                <div class="rdx-kpi-foot">
                    <span>Across {{ $kpis['active_sites'] }} active {{ $kpis['active_sites'] === 1 ? 'site' : 'sites' }}</span>
                </div>
            </a>

            <a href="{{ route('rentals.visits.index', ['tab' => 'completed']) }}" class="rdx-kpi {{ $kpis['damaged_plants'] > 0 ? 'is-alert' : '' }}">
                <div class="rdx-kpi-top">
                    <span class="rdx-kpi-title">Damaged Plants</span>
                    <span class="rdx-icon {{ $kpis['damaged_plants'] > 0 ? 'is-amber' : 'is-slate' }}">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                    </span>
                </div>
                <div class="rdx-kpi-num" style="color:{{ $kpis['damaged_plants'] > 0 ? '#b45309' : '#101826' }};">{{ number_format($kpis['damaged_plants']) }}</div>
                <div class="rdx-kpi-foot">
                    <span>{{ number_format($kpis['replaced_plants']) }} replaced · {{ $kpis['damaged_flagged_visits'] }} flagged</span>
                </div>
            </a>

            <a href="{{ route('rentals.visits.index', ['tab' => $kpis['overdue_visits'] > 0 ? 'overdue' : 'unassigned']) }}"
               class="rdx-kpi {{ $kpis['needs_attention'] > 0 ? 'is-alert' : '' }}">
                <div class="rdx-kpi-top">
                    <span class="rdx-kpi-title">Needs Attention</span>
                    <span class="rdx-icon {{ $kpis['needs_attention'] > 0 ? 'is-red' : 'is-slate' }}">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    </span>
                </div>
                <div class="rdx-kpi-num" style="color:{{ $kpis['needs_attention'] > 0 ? '#b3261e' : '#101826' }};">{{ $kpis['needs_attention'] }}</div>
                <div class="rdx-kpi-foot">
                    <span class="rdx-chip {{ $kpis['overdue_visits'] > 0 ? 'is-red' : 'is-slate' }}">{{ $kpis['overdue_visits'] }} overdue</span>
                    <span class="rdx-chip {{ $kpis['unassigned_visits'] > 0 ? 'is-amber' : 'is-slate' }}">{{ $kpis['unassigned_visits'] }} unassigned</span>
                </div>
            </a>
        </section>

        {{-- Main Content Grid --}}
        <div class="rdx-grid">
            {{-- Left Column --}}
            <div class="rdx-col">
                {{-- Today's Schedule (Modern Row Cards) --}}
                <section class="rdx-card">
                    <header class="rdx-card-head">
                        <div class="rdx-head-title">
                            <h2>Today's Schedule</h2>
                            <span class="rdx-badge">{{ $kpis['today_visits'] }}</span>
                        </div>
                        <a href="{{ route('rentals.visits.index', ['tab' => 'today']) }}" class="rdx-link">View all →</a>
                    </header>

                    @if ($todaySchedule->isEmpty())
                        <div class="rdx-empty">
                            <span class="rdx-empty-icon">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                            </span>
                            <div class="rdx-empty-title">Clear schedule today</div>
                            <div class="rdx-empty-sub">No visits are scheduled for {{ today()->format('d M Y') }}.</div>
                        </div>
                    @else
                        <div class="rdx-list">
                            @foreach ($todaySchedule as $visit)
                                <div class="rdx-visit-row">
                                    <div class="rdx-time-pill">
                                        {{ $visit->scheduled_time_slot ? explode('-', $visit->scheduled_time_slot)[0] : 'Anytime' }}
                                    </div>
                                    <div class="rdx-visit-info">
                                        <a href="{{ route('rentals.sites.show', $visit->site) }}" class="rdx-row-title">{{ $visit->site->company_name }}</a>
                                        <div class="rdx-row-sub">
                                            {{ $visit->site->site_name }}
                                            @if ($visit->assignedStaff)
                                                · {{ $visit->assignedStaff->name }}
                                            @endif
                                            @if ($visit->replacementStaff)
                                                <span class="rdx-cover">· Covered by {{ $visit->replacementStaff->name }}</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="rdx-visit-right">
                                        <span class="rdx-chip {{ $visit->visit_type === 'survey' ? 'is-blue' : 'is-green' }}">
                                            {{ $visit->visit_type === 'survey' ? 'Survey' : 'Maintenance' }}
                                        </span>
                                        <a href="{{ route('rentals.visits.show', $visit) }}" class="rdx-open-btn">Open</a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>

                {{-- Overdue & Unassigned Quick-Assign Queue --}}
                <section class="rdx-card">
                    <header class="rdx-card-head">
                        <div class="rdx-head-title">
                            <h2>Overdue &amp; Unassigned</h2>
                            <span class="rdx-badge {{ $kpis['needs_attention'] > 0 ? 'is-red' : '' }}">{{ $kpis['needs_attention'] }}</span>
                        </div>
                        <a href="{{ route('rentals.visits.index', ['tab' => 'overdue']) }}" class="rdx-link">Manage →</a>
                    </header>

                    @if ($actionQueue->isEmpty())
                        <div class="rdx-empty">
                            <span class="rdx-empty-icon is-ok">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                            </span>
                            <div class="rdx-empty-title">Everything is on track</div>
                            <div class="rdx-empty-sub">No overdue or unassigned visits right now.</div>
                        </div>
                    @else
                        <div class="rdx-list">
                            @foreach ($actionQueue as $visit)
                                <div class="rdx-visit-row is-action">
                                    <div class="rdx-date-badge {{ $visit->is_overdue ? 'is-red' : 'is-amber' }}">
                                        <strong>{{ $visit->scheduled_date?->format('d') }}</strong>
                                        <span>{{ $visit->scheduled_date?->format('M') }}</span>
                                    </div>
                                    <div class="rdx-visit-info">
                                        <a href="{{ route('rentals.visits.show', $visit) }}" class="rdx-row-title">{{ $visit->site->company_name }}</a>
                                        <div class="rdx-row-sub">
                                            {{ $visit->site->site_name }}
                                            ·
                                            @if (!$visit->assigned_staff_id)
                                                <span style="color:#b45309; font-weight:600;">Unassigned</span>
                                            @else
                                                <span style="color:#b3261e; font-weight:600;">Overdue</span>
                                            @endif
                                        </div>
                                    </div>
                                    <form method="POST" action="{{ route('rentals.visits.assign', $visit) }}" style="margin:0; flex-shrink:0;">
                                        @csrf
                                        @method('PATCH')
                                        <select name="assigned_staff_id" onchange="this.form.submit()" class="rdx-select">
                                            <option value="">Assign staff…</option>
                                            @foreach ($staffMembers as $staff)
                                                <option value="{{ $staff->id }}" {{ (int) $visit->assigned_staff_id === (int) $staff->id ? 'selected' : '' }}>
                                                    {{ $staff->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>
            </div>

            {{-- Right Rail --}}
            <aside class="rdx-col">
                {{-- Field Staff Team Card --}}
                <section class="rdx-card">
                    <header class="rdx-card-head">
                        <h2>Field Staff</h2>
                        @if ($user?->isAdmin())
                            <a href="{{ route('rentals.staff.index') }}" class="rdx-link">Manage →</a>
                        @endif
                    </header>

                    @if ($staffWorkload->isEmpty())
                        <div class="rdx-empty">
                            <div class="rdx-empty-title">No field staff yet</div>
                            @if ($user?->isAdmin())
                                <a href="{{ route('rentals.staff.create') }}" class="rdx-link" style="display:inline-block; margin-top:6px;">+ Add Field Staff</a>
                            @endif
                        </div>
                    @else
                        <div class="rdx-staff-list">
                            @foreach ($staffWorkload as $member)
                                <a href="{{ route('rentals.visits.index', ['staff_id' => $member->id]) }}" class="rdx-staff-item">
                                    <div class="rdx-staff-left">
                                        <span class="rdx-avatar">{{ strtoupper(substr($member->name, 0, 1)) }}</span>
                                        <div>
                                            <div class="rdx-staff-name">{{ $member->name }}</div>
                                            <div class="rdx-staff-meta">{{ $member->done_month_count }} done this month</div>
                                        </div>
                                    </div>
                                    <div class="rdx-staff-pills">
                                        <span class="rdx-chip is-green">{{ $member->today_count }} today</span>
                                        @if ($member->overdue_count > 0)
                                            <span class="rdx-chip is-red">{{ $member->overdue_count }} late</span>
                                        @endif
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </section>
            </aside>
        </div>
    </div>

    <style>
        .rdx {
            display: flex;
            flex-direction: column;
            gap: 18px;
            font-variant-numeric: tabular-nums;
        }

        /* ── Hero Command Banner ── */
        .rdx-hero {
            background: linear-gradient(125deg, #0f172a 0%, #162a2e 55%, #1e4635 100%);
            border-radius: 12px;
            padding: 12px 20px;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            color: #ffffff;
            box-shadow: 0 6px 18px rgba(15, 23, 42, 0.10);
        }
        .rdx-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 0.69rem;
            font-weight: 600;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: #a7f3d0;
            margin-bottom: 2px;
        }
        .rdx-live-dot {
            width: 6px; height: 6px; border-radius: 999px;
            background: #34d399;
            box-shadow: 0 0 0 3px rgba(52, 211, 153, 0.25);
        }
        .rdx-hero h1 {
            margin: 0;
            font-size: 1.28rem;
            font-weight: 700;
            letter-spacing: -0.02em;
            color: #ffffff;
        }

        .rdx-hero-actions { display: flex; flex-wrap: wrap; gap: 9px; }
        .rdx-btn {
            display: inline-flex; align-items: center; gap: 6px;
            height: 36px; padding: 0 15px; border-radius: 9px;
            font-size: 0.84rem; font-weight: 600; transition: all 140ms ease;
        }
        .rdx-btn-ghost {
            background: rgba(255, 255, 255, 0.10);
            border: 1px solid rgba(255, 255, 255, 0.18);
            color: #ffffff;
        }
        .rdx-btn-ghost:hover { background: rgba(255, 255, 255, 0.18); }
        .rdx-btn-primary {
            background: #2f855a;
            border: 1px solid #38a169;
            color: #ffffff;
            box-shadow: 0 4px 14px rgba(47, 133, 90, 0.4);
        }
        .rdx-btn-primary:hover { background: #276749; }

        /* ── Compact Minimal KPI Cards ── */
        .rdx-kpis {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 11px;
        }
        @media (max-width: 1120px) {
            .rdx-kpis { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        }
        @media (max-width: 680px) {
            .rdx-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 440px) {
            .rdx-kpis { grid-template-columns: 1fr; }
        }
        .rdx-kpi {
            background: #ffffff;
            border: 1px solid #e3e7ec;
            border-radius: 11px;
            padding: 11px 14px;
            display: flex;
            flex-direction: column;
            gap: 4px;
            box-shadow: 0 1px 2px rgba(16, 24, 38, 0.03);
            transition: transform 140ms ease, border-color 140ms ease, box-shadow 140ms ease;
        }
        a.rdx-kpi:hover {
            transform: translateY(-1px);
            border-color: #2f6d4f;
            box-shadow: 0 6px 16px rgba(16, 24, 38, 0.06);
        }
        .rdx-kpi.is-alert { border-color: #f3c4c0; background: #fffcfc; }
        .rdx-kpi-top { display: flex; justify-content: space-between; align-items: center; gap: 6px; }
        .rdx-kpi-title {
            font-size: 0.68rem; font-weight: 700; text-transform: uppercase;
            letter-spacing: 0.04em; color: #64748b;
        }
        .rdx-icon {
            width: 26px; height: 26px; border-radius: 7px;
            display: inline-flex; align-items: center; justify-content: center;
        }
        .rdx-icon svg { width: 13px; height: 13px; }
        .rdx-icon.is-green { background: #e6f4ec; color: #1f7a4c; }
        .rdx-icon.is-teal { background: #e6f4f3; color: #0f766e; }
        .rdx-icon.is-amber { background: #fef3c7; color: #b45309; }
        .rdx-icon.is-red { background: #fbeae8; color: #b3261e; }
        .rdx-icon.is-slate { background: #f1f5f9; color: #475569; }
        .rdx-kpi-num {
            font-size: 1.38rem; font-weight: 700; color: #0f172a;
            letter-spacing: -0.02em; line-height: 1.15;
        }
        .rdx-kpi-foot {
            display: flex; align-items: center; flex-wrap: wrap; gap: 5px;
            font-size: 0.72rem; color: #64748b;
        }

        /* ── Main Asymmetric Grid ── */
        .rdx-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.65fr) minmax(290px, 0.9fr);
            gap: 16px;
            align-items: start;
        }
        @media (max-width: 1000px) {
            .rdx-grid { grid-template-columns: 1fr; }
        }
        .rdx-col { display: flex; flex-direction: column; gap: 16px; min-width: 0; }

        /* ── Cards ── */
        .rdx-card {
            background: #ffffff;
            border: 1px solid #e3e7ec;
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(16, 24, 38, 0.04);
        }
        .rdx-card-head {
            display: flex; justify-content: space-between; align-items: center; gap: 10px;
            padding: 14px 18px;
            border-bottom: 1px solid #f0f2f5;
        }
        .rdx-head-title { display: inline-flex; align-items: center; gap: 8px; }
        .rdx-card-head h2 {
            margin: 0; font-size: 0.95rem; font-weight: 700; color: #0f172a;
        }
        .rdx-badge {
            display: inline-flex; align-items: center; justify-content: center;
            min-width: 22px; height: 22px; padding: 0 7px; border-radius: 999px;
            background: #eef2f0; color: #1f4d36; font-size: 0.72rem; font-weight: 700;
        }
        .rdx-badge.is-red { background: #fbeae8; color: #b3261e; }
        .rdx-link { font-size: 0.78rem; font-weight: 600; color: #2f6d4f; white-space: nowrap; }
        .rdx-link:hover { text-decoration: underline; }
        .rdx-total-red { font-size: 0.90rem; font-weight: 700; color: #b3261e; }

        /* ── Visit Row Cards ── */
        .rdx-list { display: flex; flex-direction: column; }
        .rdx-visit-row {
            display: flex; align-items: center; gap: 12px;
            padding: 12px 18px;
            border-bottom: 1px solid #f2f4f7;
            transition: background 120ms ease;
        }
        .rdx-visit-row:last-child { border-bottom: none; }
        .rdx-visit-row:hover { background: #f8faf9; }

        .rdx-time-pill {
            min-width: 72px; text-align: center; flex-shrink: 0;
            padding: 6px 8px; border-radius: 8px;
            background: #f1f5f3; color: #1f4d36;
            font-size: 0.74rem; font-weight: 700; white-space: nowrap;
        }
        .rdx-date-badge {
            width: 44px; height: 44px; border-radius: 10px; flex-shrink: 0;
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            line-height: 1;
        }
        .rdx-date-badge strong { font-size: 0.98rem; font-weight: 700; }
        .rdx-date-badge span { font-size: 0.65rem; font-weight: 700; text-transform: uppercase; margin-top: 2px; }
        .rdx-date-badge.is-red { background: #fbeae8; color: #b3261e; }
        .rdx-date-badge.is-amber { background: #fef3c7; color: #b45309; }

        .rdx-visit-info { flex: 1; min-width: 0; }
        .rdx-row-title {
            display: block; font-size: 0.88rem; font-weight: 600; color: #0f172a;
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
        }
        .rdx-row-title:hover { color: #2f6d4f; }
        .rdx-row-sub {
            font-size: 0.76rem; color: #64748b; margin-top: 2px;
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
        }
        .rdx-cover { color: #b45309; font-weight: 600; }

        .rdx-visit-right { display: flex; align-items: center; gap: 8px; flex-shrink: 0; }
        .rdx-open-btn {
            height: 28px; padding: 0 10px; border-radius: 7px;
            border: 1px solid #d7dde4; background: #fff; color: #1e293b;
            font-size: 0.76rem; font-weight: 600; display: inline-flex; align-items: center;
        }
        .rdx-open-btn:hover { border-color: #2f6d4f; color: #1f4d36; }

        .rdx-select {
            height: 32px; padding: 0 10px; border-radius: 8px;
            border: 1px solid #d5dbe1; background: #f8fafc; color: #0f172a;
            font-size: 0.79rem; font-weight: 500; min-width: 138px; font-family: inherit;
            cursor: pointer;
        }
        .rdx-select:focus { outline: none; border-color: #2f6d4f; background: #fff; }

        /* ── Chips ── */
        .rdx-chip {
            display: inline-flex; align-items: center;
            padding: 2px 8px; border-radius: 999px;
            font-size: 0.69rem; font-weight: 700; white-space: nowrap;
        }
        .rdx-chip.is-green { background: #e6f4ec; color: #166534; }
        .rdx-chip.is-blue { background: #e7eefc; color: #1d4ed8; }
        .rdx-chip.is-amber { background: #fef3c7; color: #b45309; }
        .rdx-chip.is-red { background: #fbeae8; color: #b3261e; }
        .rdx-chip.is-slate { background: #f1f5f9; color: #475569; }

        /* ── Staff List ── */
        .rdx-staff-list { display: flex; flex-direction: column; }
        .rdx-staff-item {
            display: flex; justify-content: space-between; align-items: center; gap: 10px;
            padding: 11px 18px; border-bottom: 1px solid #f2f4f7;
            transition: background 120ms ease;
        }
        .rdx-staff-item:last-child { border-bottom: none; }
        .rdx-staff-item:hover { background: #f8faf9; }
        .rdx-staff-left { display: flex; align-items: center; gap: 10px; min-width: 0; }
        .rdx-avatar {
            width: 34px; height: 34px; border-radius: 10px; flex-shrink: 0;
            background: linear-gradient(135deg, #e6f4ec, #d1e9db);
            color: #1f4d36; font-size: 0.82rem; font-weight: 700;
            display: inline-flex; align-items: center; justify-content: center;
        }
        .rdx-staff-name { font-size: 0.86rem; font-weight: 600; color: #0f172a; }
        .rdx-staff-meta { font-size: 0.72rem; color: #64748b; margin-top: 1px; }
        .rdx-staff-pills { display: flex; align-items: center; gap: 5px; flex-shrink: 0; }

        /* ── Empty States ── */
        .rdx-empty {
            padding: 28px 18px; text-align: center;
            display: flex; flex-direction: column; align-items: center; gap: 4px;
        }
        .rdx-empty-icon {
            width: 40px; height: 40px; border-radius: 12px;
            background: #f1f5f9; color: #64748b;
            display: inline-flex; align-items: center; justify-content: center;
            margin-bottom: 4px;
        }
        .rdx-empty-icon.is-ok { background: #e6f4ec; color: #166534; }
        .rdx-empty-title { font-size: 0.88rem; font-weight: 700; color: #1e293b; }
        .rdx-empty-sub { font-size: 0.78rem; color: #64748b; }
    </style>

    @include('rentals::partials._assign-visit-modal')
@endsection
