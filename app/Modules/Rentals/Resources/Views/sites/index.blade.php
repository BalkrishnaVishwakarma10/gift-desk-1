@extends('layouts.app')

@section('page_title', 'Rental Sites')
@section('page_subtitle', 'Manage office plant rental locations, contracts, and visit schedules')

@section('page_actions')
    <a class="btn btn-primary" href="{{ route('rentals.sites.create') }}">+ Add Site</a>
@endsection

@section('content')
    @php $activeStatus = (string) request('status', ''); @endphp

    {{-- 5 Site Status Summary Cards (Clickable Filters) --}}
    <div class="rs-stats">
        <a href="{{ route('rentals.sites.index', request()->except('status', 'page')) }}"
           class="rs-stat {{ $activeStatus === '' ? 'is-selected' : '' }}">
            <span class="rs-stat-label">Total Sites</span>
            <span class="rs-stat-val">{{ $summary['total_sites'] }}</span>
        </a>
        <a href="{{ route('rentals.sites.index', array_merge(request()->except('page'), ['status' => 'active'])) }}"
           class="rs-stat {{ $activeStatus === 'active' ? 'is-selected' : '' }}">
            <span class="rs-stat-label">Active Sites</span>
            <span class="rs-stat-val" style="color:#166534;">{{ $summary['active_sites'] }}</span>
        </a>
        <a href="{{ route('rentals.sites.index', array_merge(request()->except('page'), ['status' => 'completed'])) }}"
           class="rs-stat {{ $activeStatus === 'completed' ? 'is-selected' : '' }}">
            <span class="rs-stat-label">Completed Sites</span>
            <span class="rs-stat-val" style="color:#0f766e;">{{ $summary['completed_sites'] }}</span>
        </a>
        <a href="{{ route('rentals.sites.index', array_merge(request()->except('page'), ['status' => 'hold'])) }}"
           class="rs-stat {{ $activeStatus === 'hold' ? 'is-selected' : '' }}">
            <span class="rs-stat-label">Hold Sites</span>
            <span class="rs-stat-val" style="color:#b45309;">{{ $summary['hold_sites'] }}</span>
        </a>
        <a href="{{ route('rentals.sites.index', array_merge(request()->except('page'), ['status' => 'cancelled'])) }}"
           class="rs-stat {{ $activeStatus === 'cancelled' ? 'is-selected' : '' }}">
            <span class="rs-stat-label">Cancelled Sites</span>
            <span class="rs-stat-val" style="color:#b3261e;">{{ $summary['cancelled_sites'] }}</span>
        </a>
    </div>

    {{-- Clean Search & Area Filter Bar --}}
    <div class="card rs-filter-card">
        <form method="GET" action="{{ route('rentals.sites.index') }}" class="rs-filter-form">
            @if ($activeStatus !== '')
                <input type="hidden" name="status" value="{{ $activeStatus }}">
            @endif

            <div class="rs-field rs-field-search">
                <label for="site-search">Search</label>
                <div class="rs-search-wrap">
                    <svg class="rs-search-ico" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                    <input id="site-search" type="text" name="search" value="{{ request('search') }}" placeholder="Site ID, client, contact, phone, city…" class="rs-input rs-input-search">
                </div>
            </div>

            <div class="rs-field rs-field-area">
                <label for="site-area">Area</label>
                <select id="site-area" name="area" class="rs-input">
                    <option value="">All areas</option>
                    @foreach ($areas as $area)
                        <option value="{{ $area }}" {{ request('area') === $area ? 'selected' : '' }}>{{ $area }}</option>
                    @endforeach
                </select>
            </div>

            <div class="rs-filter-btns">
                <button class="btn btn-primary rs-btn" type="submit">Apply</button>
                <a class="btn rs-btn" href="{{ route('rentals.sites.index') }}">Reset</a>
            </div>
        </form>
    </div>

    {{-- Sites Table (8 Evenly Spaced Columns) --}}
    <div class="card table-wrap" style="overflow:visible;">
        <table class="rs-table">
            <colgroup>
                <col style="width:10%;">
                <col style="width:18%;">
                <col style="width:16%;">
                <col style="width:10%;">
                <col style="width:13%;">
                <col style="width:11%;">
                <col style="width:12%;">
                <col style="width:10%;">
            </colgroup>
            <thead>
                <tr>
                    <th>Site ID</th>
                    <th>Client Name</th>
                    <th>Contact Person</th>
                    <th>City</th>
                    <th>Plants &amp; Pots</th>
                    <th>Status</th>
                    <th>Next Visit</th>
                    <th style="text-align:right;">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($sites as $site)
                    <tr>
                        <td style="white-space:nowrap;">
                            <a href="{{ route('rentals.sites.show', $site) }}" style="font-weight:700; color:var(--color-brand-strong); font-family:'IBM Plex Mono', monospace; font-size:0.82rem;">
                                {{ $site->site_code }}
                            </a>
                        </td>
                        <td>
                            <a href="{{ route('rentals.sites.show', $site) }}" style="font-weight:600; color:var(--color-text);">
                                {{ $site->company_name }}
                            </a>
                            @if ($site->site_name)
                                <div class="muted" style="font-size:0.74rem;">{{ $site->site_name }}</div>
                            @endif
                        </td>
                        <td>
                            @if ($site->contact_name || $site->contact_phone)
                                <div style="font-weight:600; font-size:0.83rem;">{{ $site->contact_name ?: '—' }}</div>
                                @if ($site->contact_phone)
                                    <a href="tel:{{ $site->contact_phone }}" class="muted" style="font-size:0.74rem;">{{ $site->contact_phone }}</a>
                                @else
                                    <div class="muted" style="font-size:0.74rem;">No phone</div>
                                @endif
                            @else
                                <span class="muted">—</span>
                            @endif
                        </td>
                        <td style="font-size:0.83rem;">{{ $site->city ?: '—' }}</td>
                        <td style="white-space:nowrap; font-size:0.83rem;">
                            <strong>{{ $site->total_plants }}</strong> <span class="muted">plants</span>
                            <span class="muted">·</span>
                            <strong>{{ $site->total_pots }}</strong> <span class="muted">pots</span>
                        </td>
                        <td>
                            @php
                                $statusBadge = match($site->status) {
                                    'active' => 'background:#e6f4ec; color:#166534;',
                                    'prospect' => 'background:#e7eefc; color:#1d4ed8;',
                                    'hold', 'paused' => 'background:#fef3c7; color:#b45309;',
                                    'completed', 'closed' => 'background:#e6f4f3; color:#0f766e;',
                                    'cancelled' => 'background:#fbeae8; color:#b3261e;',
                                    default => 'background:#f1f5f9; color:#475569;',
                                };
                            @endphp
                            <span class="badge" style="{{ $statusBadge }}">{{ $site->status_label }}</span>
                            @if ($site->overdue_visits_count > 0)
                                <div style="margin-top:3px;"><span class="badge badge-danger">{{ $site->overdue_visits_count }} overdue</span></div>
                            @endif
                        </td>
                        <td style="white-space:nowrap;">
                            @if ($site->next_visit_date)
                                <div style="font-size:0.83rem; font-weight:600; color:{{ $site->next_visit_date->lt(today()) ? 'var(--color-danger)' : 'inherit' }};">
                                    {{ $site->next_visit_date->format('d M Y') }}
                                </div>
                                <div class="muted" style="font-size:0.72rem;">{{ $site->frequency_label }}</div>
                            @else
                                <span class="muted">Not scheduled</span>
                            @endif
                        </td>
                        <td style="text-align:right; white-space:nowrap;">
                            <div class="rs-act-menu">
                                <button type="button" class="btn" onclick="toggleRsMenu(event, this)" style="height:28px; padding:0 10px; font-size:0.76rem;">
                                    Action ▾
                                </button>
                                <div class="rs-act-dropdown" role="menu">
                                    <a href="{{ route('rentals.sites.show', $site) }}" class="rs-drop-item" role="menuitem">View</a>
                                    @if (!in_array($site->status, ['completed', 'closed'], true))
                                        <form method="POST" action="{{ route('rentals.sites.status', $site) }}" style="margin:0;">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="completed">
                                            <button type="submit" class="rs-drop-item" role="menuitem">Mark Complete</button>
                                        </form>
                                    @endif
                                    @if (!in_array($site->status, ['hold', 'paused'], true))
                                        <form method="POST" action="{{ route('rentals.sites.status', $site) }}" style="margin:0;">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="hold">
                                            <button type="submit" class="rs-drop-item" role="menuitem">Mark Hold</button>
                                        </form>
                                    @endif
                                    @if ($site->status !== 'cancelled')
                                        <form method="POST" action="{{ route('rentals.sites.status', $site) }}" data-confirm="Mark site '{{ addslashes($site->company_name) }}' as cancelled?" style="margin:0;">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="cancelled">
                                            <button type="submit" class="rs-drop-item" role="menuitem">Mark Cancelled</button>
                                        </form>
                                    @endif
                                    @if (auth()->user()?->isAdmin())
                                        <div style="border-top:1px solid var(--color-border); margin:4px 0;"></div>
                                        <form method="POST" action="{{ route('rentals.sites.destroy', $site) }}" data-confirm="Delete site '{{ addslashes($site->company_name) }}'?" style="margin:0;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rs-drop-item is-danger" role="menuitem">Delete</button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align:center; padding: 28px;" class="muted">
                            No rental sites found. <a href="{{ route('rentals.sites.create') }}" style="color:var(--color-brand); font-weight:600;">Add your first office site</a>.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top: 12px;">
        {{ $sites->links() }}
    </div>

    <style>
        .rs-stats {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 10px;
            margin-bottom: 12px;
        }
        @media (max-width: 900px) {
            .rs-stats { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        }
        @media (max-width: 560px) {
            .rs-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        .rs-stat {
            background: var(--color-surface);
            border: 1px solid var(--color-border);
            border-radius: 10px;
            padding: 10px 14px;
            display: flex;
            flex-direction: column;
            gap: 2px;
            transition: border-color 140ms ease, box-shadow 140ms ease;
        }
        .rs-stat:hover {
            border-color: var(--color-brand);
            box-shadow: 0 4px 12px rgba(16, 24, 38, 0.05);
        }
        .rs-stat.is-selected {
            border-color: var(--color-brand);
            box-shadow: 0 0 0 2px rgba(47, 109, 79, 0.14);
        }
        .rs-stat-label {
            font-size: 0.68rem; font-weight: 700; text-transform: uppercase;
            letter-spacing: 0.04em; color: var(--color-muted);
        }
        .rs-stat-val {
            font-size: 1.45rem; font-weight: 700; color: var(--color-text); line-height: 1.15;
        }

        .rs-filter-card {
            padding: 12px 14px;
            margin-bottom: 12px;
        }
        .rs-filter-form {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: flex-end;
            margin: 0;
        }
        .rs-field {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        .rs-field label {
            font-size: 0.70rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: var(--color-muted);
        }
        .rs-field-search { flex: 1; min-width: 240px; }
        .rs-field-area { min-width: 190px; }
        .rs-search-wrap { position: relative; display: flex; align-items: center; }
        .rs-search-ico {
            position: absolute; left: 10px; color: #94a3b8; pointer-events: none;
        }
        .rs-input {
            width: 100%;
            height: 36px;
            padding: 0 11px;
            border-radius: 8px;
            border: 1px solid #d5dbe1;
            background: #f8fafc;
            color: var(--color-text);
            font-size: 0.84rem;
            font-family: inherit;
            box-sizing: border-box;
            transition: border-color 140ms ease, background 140ms ease, box-shadow 140ms ease;
        }
        .rs-input-search { padding-left: 32px; }
        .rs-input:focus {
            outline: none;
            background: #ffffff;
            border-color: var(--color-brand);
            box-shadow: 0 0 0 3px rgba(47, 109, 79, 0.12);
        }
        .rs-filter-btns { display: flex; gap: 6px; align-items: center; }
        .rs-btn { height: 36px; padding: 0 15px; font-size: 0.83rem; font-weight: 600; border-radius: 8px; }

        .rs-table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .rs-table th, .rs-table td {
            padding: 11px 16px;
            vertical-align: middle;
        }
        .rs-act-menu { position: relative; display: inline-block; }
        .rs-act-dropdown {
            display: none; position: absolute; right: 0; top: calc(100% + 4px);
            min-width: 158px; background: var(--color-surface);
            border: 1px solid var(--color-border); border-radius: 10px;
            box-shadow: 0 10px 28px rgba(16, 24, 38, 0.16); padding: 4px;
            z-index: 70; text-align: left;
        }
        .rs-act-menu.is-open .rs-act-dropdown { display: block; }
        .rs-drop-item {
            display: flex; align-items: center; width: 100%; text-align: left;
            padding: 7px 10px; border: none; border-radius: 6px; background: transparent;
            color: var(--color-text); font-size: 0.82rem; font-weight: 500;
            cursor: pointer; font-family: inherit;
        }
        .rs-drop-item:hover { background: var(--color-surface-alt); }
        .rs-drop-item.is-danger { color: var(--color-danger); }
        .rs-drop-item.is-danger:hover { background: #fbeae8; }
    </style>

    <script>
        function toggleRsMenu(e, btn) {
            e.stopPropagation();
            const menu = btn.closest('.rs-act-menu');
            const isOpen = menu.classList.contains('is-open');
            document.querySelectorAll('.rs-act-menu.is-open').forEach(m => m.classList.remove('is-open'));
            if (!isOpen) menu.classList.add('is-open');
        }
        document.addEventListener('click', function (e) {
            if (!e.target.closest('.rs-act-menu')) {
                document.querySelectorAll('.rs-act-menu.is-open').forEach(m => m.classList.remove('is-open'));
            }
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                document.querySelectorAll('.rs-act-menu.is-open').forEach(m => m.classList.remove('is-open'));
            }
        });
    </script>
@endsection
