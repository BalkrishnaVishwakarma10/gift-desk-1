@extends('layouts.app')

@section('page_title', 'Manifests')
@section('page_subtitle', 'Courier handover manifests — manage, download receipts, and track dispatched shipments')

@push('head')
<style type="text/tailwindcss">
    @layer components {
        /* ── Bulk action bar ───────────────────────────── */
        #bulk-bar {
            @apply fixed bottom-0 left-0 right-0 z-40 flex items-center gap-3 px-6 py-4;
            background: var(--color-ink);
            transform: translateY(100%);
            transition: transform 240ms cubic-bezier(.4,0,.2,1);
            box-shadow: 0 -4px 24px rgba(16,24,38,.22);
        }
        #bulk-bar.is-visible { transform: translateY(0); }
        #bulk-bar-count {
            @apply text-sm font-semibold shrink-0;
            color: rgba(255,255,255,.85);
        }
        #bulk-bar .bulk-divider {
            @apply h-6 w-px shrink-0;
            background: rgba(255,255,255,.14);
        }
        .bulk-btn {
            @apply inline-flex items-center gap-2 px-3.5 py-2 rounded-lg text-sm font-medium border cursor-pointer;
            background: rgba(255,255,255,.08);
            border-color: rgba(255,255,255,.14);
            color: #fff;
            transition: background 140ms ease;
        }
        .bulk-btn:hover { background: rgba(255,255,255,.16); }
        .bulk-btn-danger {
            background: rgba(179,38,30,.25);
            border-color: rgba(179,38,30,.4);
            color: #fca5a5;
        }
        .bulk-btn-danger:hover { background: rgba(179,38,30,.4); }
        #bulk-bar-cancel {
            @apply ml-auto inline-flex items-center gap-1.5 text-sm cursor-pointer;
            color: rgba(255,255,255,.55);
            background: transparent;
            border: none;
            transition: color 120ms ease;
        }
        #bulk-bar-cancel:hover { color: #fff; }

        /* ── Checkboxes ────────────────────────────────── */
        .order-cb {
            @apply w-4 h-4 rounded cursor-pointer;
            accent-color: var(--color-brand);
        }
        tr.is-selected { background: var(--color-brand-soft); }

        /* ── Action Dropdown ───────────────────────────── */
        .dropdown-menu {
            display: none;
            position: absolute;
            right: 0;
            top: 100%;
            margin-top: 2px;
            background: var(--color-surface);
            border: 1px solid var(--color-border);
            border-radius: 6px;
            box-shadow: 0 8px 16px rgba(0,0,0,0.1);
            z-index: 100;
            min-width: 150px;
            overflow: hidden;
            text-align: left;
        }
        .dropdown-item {
            display: flex;
            align-items: center;
            gap: 6px;
            padding: 6px 10px;
            font-size: 0.78rem;
            color: var(--color-text);
            text-decoration: none;
            transition: background 120ms ease;
            cursor: pointer;
            border: none;
            background: none;
            width: 100%;
        }
        .dropdown-item:hover {
            background: var(--color-surface-alt);
        }
        .dropdown-item-danger {
            color: var(--color-danger);
        }
        .dropdown-item-danger:hover {
            background: var(--color-danger-soft);
        }

        /* ── Compact Minimal Table Styles ──────────────── */
        .table-wrap { min-height: 380px !important; }
        .section-head { margin: 12px 0 8px !important; }
        .section-head h2 { font-size: 1.05rem !important; font-weight: 700 !important; }
        .section-head p { font-size: 0.82rem !important; }

        .table-wrap {
            min-height: 380px;
        }
        .table-wrap table {
            width: 100%;
            border-collapse: collapse;
        }
        .table-wrap table thead th {
            padding: 8px 10px !important;
            font-size: 0.75rem !important;
            font-weight: 700 !important;
            text-transform: uppercase !important;
            letter-spacing: 0.03em !important;
            color: var(--color-muted) !important;
            background: var(--color-surface-alt) !important;
            border-bottom: 1px solid var(--color-border) !important;
            white-space: nowrap !important;
            vertical-align: middle !important;
        }
        .table-wrap table tbody td {
            padding: 9px 10px !important;
            font-size: 0.82rem !important;
            vertical-align: middle !important;
            border-bottom: 1px solid var(--color-border) !important;
            line-height: 1.35 !important;
        }
        .table-wrap table tbody tr:hover {
            background-color: rgba(0, 0, 0, 0.015);
        }

        /* ── Action Dropdown ───────────────────────────── */
        .options-trigger {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 30px;
            height: 26px;
            padding: 0;
            font-size: 0.82rem;
            font-weight: 700;
            letter-spacing: 0.05em;
            border-radius: 6px;
            cursor: pointer;
            background: var(--color-surface, #ffffff);
            border: 1px solid var(--color-border, #cbd5e1);
            color: var(--color-text, #334155);
            transition: all 120ms ease;
            box-shadow: 0 1px 2px rgba(0,0,0,0.04);
        }
        .options-trigger:hover, .options-trigger:focus {
            background: var(--color-surface-alt, #f1f5f9);
            border-color: #94a3b8;
            color: #0f172a;
        }
        .dropdown-menu {
            display: none;
            position: absolute;
            right: 0;
            top: 100%;
            margin-top: 4px;
            background: var(--color-surface, #ffffff);
            border: 1px solid var(--color-border, #e2e8f0);
            border-radius: 8px;
            box-shadow: 0 10px 25px -5px rgba(0,0,0,0.12), 0 8px 10px -6px rgba(0,0,0,0.08);
            z-index: 100;
            min-width: 220px;
            overflow: hidden;
            text-align: left;
            padding: 4px 0;
        }
        .dropdown-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 12px;
            font-size: 0.78rem;
            color: var(--color-text);
            text-decoration: none;
            transition: background 120ms ease;
            cursor: pointer;
            border: none;
            background: none;
            width: 100%;
            box-sizing: border-box;
            text-align: left;
        }
        .dropdown-item:hover {
            background: var(--color-surface-alt, #f1f5f9);
        }

        /* ── Modal Overlay & Card ────────────────────── */
        .modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.6);
            backdrop-filter: blur(2px);
            z-index: 999;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 16px;
            opacity: 0;
            transition: opacity 200ms ease;
        }
        .modal-overlay.is-active {
            display: flex;
            opacity: 1;
        }
        .modal-dialog {
            background: var(--color-surface, #ffffff);
            border-radius: 12px;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.2), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
            border: 1px solid var(--color-border, #e2e8f0);
            width: 100%;
            max-width: 480px;
            overflow: hidden;
            transform: scale(0.95);
            transition: transform 200ms ease;
        }
        .modal-overlay.is-active .modal-dialog {
            transform: scale(1);
        }
        .drop-zone {
            border: 2px dashed #cbd5e1;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            background: #f8fafc;
            cursor: pointer;
            transition: all 160ms ease;
        }
        .drop-zone:hover, .drop-zone.dragover {
            border-color: #047857;
            background: #f0fdf4;
        }
    }
</style>
@endpush

@section('page_actions')
    <a class="btn btn-primary" href="{{ route('manifest.create') }}" style="display:inline-flex; align-items:center; gap:6px;">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
        New Manifest
    </a>
@endsection

@section('content')

    {{-- Filter Bar --}}
    <div class="card" style="padding: 8px 14px; margin-bottom: 12px; border: 1.5px solid var(--color-border); background: var(--color-surface); border-radius: 8px;">
        <form id="manifest-filter-form" method="GET" action="{{ route('manifest.index') }}" style="display: flex; gap: 10px; align-items: flex-end; flex-wrap: wrap; margin: 0;">
            <input type="hidden" name="from_date" id="manifest-filter-from-date" value="{{ request('from_date', request('date')) }}">
            <input type="hidden" name="to_date" id="manifest-filter-to-date" value="{{ request('to_date') }}">
            {{-- Search --}}
            <label style="flex: 1; min-width: 180px; max-width: 260px; display: flex; flex-direction: column; gap: 2px; font-size: 0.70rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; color: var(--color-muted); margin: 0;">
                <span>Search</span>
                <div style="position:relative;">
                    <svg style="position:absolute;left:8px;top:50%;transform:translateY(-50%);color:var(--color-muted);pointer-events:none;" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Manifest ID, AWB, Courier…" style="width: 100%; height: 32px; padding: 0 8px 0 28px; border-radius: 6px; border: 1px solid var(--color-border); background: var(--color-surface); color: var(--color-text); box-sizing: border-box; font-size: 0.80rem;">
                </div>
            </label>

            {{-- Project --}}
            <label style="flex: 1; min-width: 140px; max-width: 190px; display: flex; flex-direction: column; gap: 2px; font-size: 0.70rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; color: var(--color-muted); margin: 0;">
                <span>Project</span>
                <select name="project_id" style="width: 100%; height: 32px; padding: 0 20px 0 8px; border-radius: 6px; border: 1px solid var(--color-border); background: var(--color-surface); color: var(--color-text); box-sizing: border-box; font-size: 0.80rem; appearance: none; -webkit-appearance: none; background-image: url('data:image/svg+xml;charset=utf-8,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 24 24\' fill=\'none\' stroke=\'%2364748B\' stroke-width=\'2\' stroke-linecap=\'round\' stroke-linejoin=\'round\'%3E%3Cpolyline points=\'6 9 12 15 18 9\'/%3E%3C/svg%3E'); background-repeat: no-repeat; background-position: right 6px center; background-size: 11px;">
                    <option value="">All Projects</option>
                    @foreach ($projects as $project)
                        <option value="{{ $project->id }}" {{ request('project_id') == $project->id ? 'selected' : '' }}>
                            {{ $project->name }}
                        </option>
                    @endforeach
                </select>
            </label>

            {{-- Courier --}}
            <label style="flex: 1; min-width: 130px; max-width: 170px; display: flex; flex-direction: column; gap: 2px; font-size: 0.70rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; color: var(--color-muted); margin: 0;">
                <span>Courier</span>
                <select name="courier" style="width: 100%; height: 32px; padding: 0 20px 0 8px; border-radius: 6px; border: 1px solid var(--color-border); background: var(--color-surface); color: var(--color-text); box-sizing: border-box; font-size: 0.80rem; appearance: none; -webkit-appearance: none; background-image: url('data:image/svg+xml;charset=utf-8,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 24 24\' fill=\'none\' stroke=\'%2364748B\' stroke-width=\'2\' stroke-linecap=\'round\' stroke-linejoin=\'round\'%3E%3Cpolyline points=\'6 9 12 15 18 9\'/%3E%3C/svg%3E'); background-repeat: no-repeat; background-position: right 6px center; background-size: 11px;">
                    <option value="">All Couriers</option>
                    @foreach ($couriers as $c)
                        <option value="{{ $c }}" {{ request('courier') === $c ? 'selected' : '' }}>{{ $c }}</option>
                    @endforeach
                </select>
            </label>

            {{-- Date Filter (Calendar Symbol Button + Dropdown Just Below) --}}
            @php
                $mHasDateFilter = request()->filled('from_date') || request()->filled('to_date') || request()->filled('date');
            @endphp
            <div style="position: relative; display: inline-flex; align-items: flex-end; flex-shrink: 0;">
                <button type="button"
                        id="manifest-date-filter-btn"
                        onclick="toggleDateFilterMenu(event)"
                        style="width: 32px; height: 32px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: 6px; border: 1px solid {{ $mHasDateFilter ? 'var(--color-brand)' : 'var(--color-border)' }}; background: {{ $mHasDateFilter ? 'rgba(79, 70, 229, 0.08)' : 'var(--color-surface)' }}; color: {{ $mHasDateFilter ? 'var(--color-brand)' : 'var(--color-muted)' }}; cursor: pointer; transition: all 0.15s; position: relative;"
                        title="Filter by Date"
                        aria-label="Filter by Date">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect width="18" height="18" x="3" y="4" rx="2" ry="2"/>
                        <line x1="16" x2="16" y1="2" y2="6"/>
                        <line x1="8" x2="8" y1="2" y2="6"/>
                        <line x1="3" x2="21" y1="10" y2="10"/>
                    </svg>
                    @if($mHasDateFilter)
                        <span style="position: absolute; top: 3px; right: 3px; width: 5px; height: 5px; background: var(--color-brand); border-radius: 50%;"></span>
                    @endif
                </button>

                {{-- Minimal Dropdown Popup Just Below Date Button --}}
                <div id="manifest-date-filter-menu" style="display: none; position: absolute; left: 0; top: calc(100% + 5px); z-index: 1050; width: 280px; background: var(--color-surface, #ffffff); border: 1px solid var(--color-border, #e2e8f0); border-radius: 8px; box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.12), 0 8px 10px -6px rgba(0, 0, 0, 0.08); padding: 12px 14px; text-transform: none; font-weight: normal; text-align: left;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; padding-bottom: 6px; border-bottom: 1px solid var(--color-border, #f1f5f9);">
                        <div>
                            <span style="font-size: 0.82rem; font-weight: 700; color: var(--color-text, #0f172a);">Filter By Date</span>
                            <span style="display: block; font-size: 0.70rem; color: var(--color-muted, #64748b); margin-top: 1px;">Select date range</span>
                        </div>
                        <button type="button" onclick="closeDateFilterMenu()" style="background: none; border: none; cursor: pointer; color: var(--color-muted); padding: 2px 4px; font-size: 1.1rem; line-height: 1; border-radius: 4px;" title="Close">&times;</button>
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 8px; margin-bottom: 12px;">
                        <div>
                            <label for="modal-from-date" style="display: block; font-size: 0.70rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.03em; color: var(--color-muted); margin-bottom: 2px;">From</label>
                            <input type="date" id="modal-from-date" value="{{ request('from_date', request('date')) }}" style="width: 100%; height: 30px; padding: 0 8px; border-radius: 5px; border: 1px solid var(--color-border); background: var(--color-surface); color: var(--color-text); font-size: 0.78rem; box-sizing: border-box;">
                        </div>
                        <div>
                            <label for="modal-to-date" style="display: block; font-size: 0.70rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.03em; color: var(--color-muted); margin-bottom: 2px;">To</label>
                            <input type="date" id="modal-to-date" value="{{ request('to_date') }}" style="width: 100%; height: 30px; padding: 0 8px; border-radius: 5px; border: 1px solid var(--color-border); background: var(--color-surface); color: var(--color-text); font-size: 0.78rem; box-sizing: border-box;">
                        </div>
                    </div>

                    <div style="display: flex; justify-content: space-between; align-items: center; padding-top: 8px; border-top: 1px solid var(--color-border, #f1f5f9);">
                        <button type="button" onclick="clearDateFilter()" style="cursor: pointer; background: transparent; border: 1px solid var(--color-border); border-radius: 5px; padding: 4px 10px; font-size: 0.75rem; font-weight: 600; color: var(--color-muted);">
                            Clear
                        </button>
                        <div style="display: flex; gap: 6px;">
                            <button type="button" onclick="closeDateFilterMenu()" style="cursor: pointer; background: transparent; border: 1px solid var(--color-border); border-radius: 5px; padding: 4px 10px; font-size: 0.75rem; font-weight: 500; color: var(--color-text);">
                                Cancel
                            </button>
                            <button type="button" onclick="applyDateFilter()" class="btn btn-primary" style="cursor: pointer; border-radius: 5px; padding: 4px 14px; font-size: 0.75rem; font-weight: 600;">
                                Apply
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Status --}}
            <label style="flex: 1; min-width: 130px; max-width: 170px; display: flex; flex-direction: column; gap: 2px; font-size: 0.70rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; color: var(--color-muted); margin: 0;">
                <span>Status</span>
                <select name="status" style="width: 100%; height: 32px; padding: 0 20px 0 8px; border-radius: 6px; border: 1px solid var(--color-border); background: var(--color-surface); color: var(--color-text); box-sizing: border-box; font-size: 0.80rem; appearance: none; -webkit-appearance: none; background-image: url('data:image/svg+xml;charset=utf-8,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 24 24\' fill=\'none\' stroke=\'%2364748B\' stroke-width=\'2\' stroke-linecap=\'round\' stroke-linejoin=\'round\'%3E%3Cpolyline points=\'6 9 12 15 18 9\'/%3E%3C/svg%3E'); background-repeat: no-repeat; background-position: right 6px center; background-size: 11px;">
                    <option value="">All Statuses ({{ $counts['all'] }})</option>
                    <option value="manifested" {{ request('status') === 'manifested' ? 'selected' : '' }}>Manifested ({{ $counts['manifested'] }})</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending/Draft ({{ $counts['pending'] }})</option>
                </select>
            </label>

            <div style="display: flex; gap: 6px; align-items: center;">
                <button class="btn btn-primary" type="submit" style="height: 32px; padding: 0 12px; font-size: 0.80rem; font-weight: 600; border-radius: 6px; display: inline-flex; align-items: center; gap: 5px;">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
                    Filter
                </button>
                <a class="btn" href="{{ route('manifest.index') }}" style="height: 32px; padding: 0 10px; font-size: 0.80rem; border-radius: 6px; border: 1px solid var(--color-border); color: var(--color-text); background: var(--color-surface); display:inline-flex; align-items:center;">Reset</a>
            </div>
        </form>
    </div>

    {{-- Section Header --}}
    <div class="section-head">
        <div>
            <h2>Manifest Handover Records</h2>
            <p>{{ $manifests->total() }} manifest(s) recorded in the system</p>
        </div>
    </div>

    {{-- Manifest Table --}}
    <div class="card table-wrap">
        <table>
            <thead>
            <tr>
                <th style="width: 15%;">Manifest ID</th>
                <th style="width: 15%;">User</th>
                <th style="width: 15%; text-align: center;">No. of Shipment</th>
                <th style="width: 15%;">Pickup Location</th>
                <th style="width: 15%;">Handover Date Time</th>
                <th style="width: 15%;">Courier Name</th>
                <th style="width: 4%; text-align: right;"></th>
            </tr>
            </thead>
            <tbody>
            @forelse ($manifests as $manifest)
                @php
                    $handoverDate = $manifest->handover_at;
                    $creationDate = $manifest->manifested_at ?? $manifest->created_at;
                    $userName = $manifest->creator->name ?? ($manifest->manager_name ?? '—');
                    $userEmail = $manifest->creator->email ?? '';
                    $hasReceipt = $manifest->hasSignedReceipt();
                @endphp
                <tr id="manifest-row-{{ $manifest->id }}">
                    {{-- 1. Manifest ID with date time --}}
                    <td>
                        <a href="{{ route('manifest.show', $manifest) }}" style="font-family:'IBM Plex Mono',monospace; font-weight:700; font-size:0.85rem; color:var(--color-brand); text-decoration:none;" title="View Manifest Details">
                            {{ $manifest->formatted_id }}
                        </a>
                        <div class="muted" style="font-size:0.70rem; line-height:1.2; margin-top:2px;">
                            {{ $creationDate ? $creationDate->format('d M Y, H:i') : '—' }}
                        </div>
                    </td>

                    {{-- 2. User --}}
                    <td>
                        <div style="font-size:0.82rem; font-weight:700; color:var(--color-text); line-height:1.2;">
                            {{ $userName }}
                        </div>
                        @if($userEmail)
                            <div class="muted" style="font-size:0.70rem; line-height:1.1; margin-top:1px; max-width:140px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;" title="{{ $userEmail }}">
                                {{ $userEmail }}
                            </div>
                        @endif
                    </td>

                    {{-- 3. No. of shipment --}}
                    <td style="text-align:center;">
                        <span class="badge badge-info" style="font-size:0.75rem; font-weight:700; padding:2px 8px; border-radius:6px; font-family:'IBM Plex Mono',monospace;">
                            {{ $manifest->items_count }} {{ $manifest->items_count === 1 ? 'Shipment' : 'Shipments' }}
                        </span>
                    </td>

                    {{-- 4. Pickup location --}}
                    <td>
                        <div style="font-size:0.82rem; font-weight:600; color:var(--color-text); line-height:1.2; max-width:220px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;" title="{{ $manifest->pickup_location }}">
                            {{ $manifest->pickup_location ?: 'Plantsguru Theur' }}
                        </div>
                    </td>

                    {{-- 5. Handover date time --}}
                    <td id="handover-cell-{{ $manifest->id }}">
                        @if ($handoverDate)
                            <div style="font-size:0.80rem; font-weight:600; color:var(--color-text); line-height:1.2;">
                                {{ $handoverDate->format('d M Y') }}
                            </div>
                            <div class="muted" style="font-size:0.72rem; line-height:1.1; margin-top:1px; font-family:'IBM Plex Mono',monospace;">
                                {{ $handoverDate->format('h:i A') }}
                            </div>
                        @else
                            <span class="muted" style="font-size:0.80rem;">—</span>
                        @endif
                    </td>

                    {{-- 6. Courier name --}}
                    <td>
                        @if ($manifest->courier_name)
                            <span style="display:inline-block; font-size:0.78rem; font-weight:700; color:#0f172a; background:#f1f5f9; padding:2px 7px; border-radius:4px; border:1px solid #cbd5e1;">
                                {{ $manifest->courier_name }}
                            </span>
                        @else
                            <span class="muted">—</span>
                        @endif
                    </td>

                    {{-- 7. Action buttons (Three-dot Dropdown) --}}
                    <td style="text-align:right;">
                        <div class="options-dropdown" style="position:relative; display:inline-block;">
                            <button type="button" class="options-trigger" onclick="toggleManifestDropdown(event, {{ $manifest->id }})" title="Actions">
                                •••
                            </button>
                            <div id="manifest-menu-{{ $manifest->id }}" class="dropdown-menu">
                                @if ($hasReceipt)
                                    {{-- Option when signed receipt is uploaded --}}
                                    <a class="dropdown-item" href="{{ route('manifest.download-uploaded-receipt', $manifest) }}" style="color:#6b21a8; font-weight:600;">
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                                        Signed Receipt
                                    </a>
                                    <button type="button" class="dropdown-item" onclick="openUploadModal({{ $manifest->id }}, '{{ $manifest->formatted_id }}', '{{ addslashes($manifest->courier_name ?? '') }}')">
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                                        Re-upload
                                    </button>
                                @else
                                    {{-- 1. Download Handover Receipt (PDF standard A4) --}}
                                    <a class="dropdown-item" href="{{ route('manifest.download-receipt', $manifest) }}" style="color:#166534; font-weight:600;">
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
                                        Download Handover Receipt
                                    </a>

                                    {{-- 2. Upload Receipt (Modal popup) --}}
                                    <button type="button" class="dropdown-item" onclick="openUploadModal({{ $manifest->id }}, '{{ $manifest->formatted_id }}', '{{ addslashes($manifest->courier_name ?? '') }}')" style="color:#1e40af; font-weight:600;">
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                                        Upload Receipt
                                    </button>
                                @endif

                                {{-- 3. Download AWB (CSV) --}}
                                <a class="dropdown-item" href="{{ route('manifest.download-awb', $manifest) }}" style="color:#92400e; font-weight:600;">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="16" y2="17"/><line x1="10" y1="9" x2="8" y2="9"/></svg>
                                    Download AWB
                                </a>
                            </div>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7"><div class="empty">No manifests found. Click <strong>"New Manifest"</strong> to start scanning shipments for handover.</div></td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>

    {{-- Pagination --}}
    <div style="margin-top: 14px;">
        {{ $manifests->links() }}
    </div>



    {{-- Upload Receipt Popup Modal --}}
    <div id="upload-modal" class="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="modal-title">
        <div class="modal-dialog">
            <div style="display:flex; align-items:center; justify-content:space-between; padding:16px 20px; border-bottom:1px solid var(--color-border); background:var(--color-surface-alt);">
                <div>
                    <h3 id="modal-title" style="margin:0; font-size:1.05rem; font-weight:700; color:var(--color-text);">Upload Handover Receipt</h3>
                    <p id="modal-subtitle" style="margin:2px 0 0; font-size:0.80rem; color:var(--color-muted);">Attach signed copy for <strong id="modal-manifest-id" style="font-family:'IBM Plex Mono',monospace;"></strong></p>
                </div>
                <button type="button" onclick="closeUploadModal()" style="border:none; background:none; cursor:pointer; color:var(--color-muted); padding:4px; border-radius:4px; display:inline-flex; align-items:center; justify-content:center;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>

            <form id="upload-receipt-form" method="POST" enctype="multipart/form-data" action="" style="padding: 20px; margin: 0;">
                @csrf

                {{-- File Drop Zone --}}
                <div class="drop-zone" id="drop-zone" onclick="document.getElementById('receipt-file-input').click()">
                    <input type="file" name="receipt" id="receipt-file-input" accept=".pdf,.png,.jpg,.jpeg" style="display:none;" required>
                    <svg style="margin:0 auto 10px; color:#64748b;" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                    <div style="font-size:0.88rem; font-weight:700; color:var(--color-text);" id="file-label-main">Click or Drag &amp; Drop signed receipt</div>
                    <div style="font-size:0.75rem; color:var(--color-muted); margin-top:3px;" id="file-label-sub">Supported formats: PDF, PNG, JPG (Max 20MB)</div>
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-top:16px;">
                    <label style="margin:0; font-size:0.75rem; font-weight:700; color:var(--color-muted); text-transform:uppercase; letter-spacing:0.02em;">
                        <span>Picked By Person Name</span>
                        <input type="text" name="pickup_person_name" id="modal-pickup-name" placeholder="Courier driver/agent name" style="width:100%; height:34px; padding:0 10px; border-radius:6px; border:1px solid var(--color-border); font-size:0.82rem; margin-top:3px; box-sizing:border-box;">
                    </label>

                    <label style="margin:0; font-size:0.75rem; font-weight:700; color:var(--color-muted); text-transform:uppercase; letter-spacing:0.02em;">
                        <span>Phone</span>
                        <input type="text" name="pickup_person_phone" id="modal-pickup-phone" placeholder="Contact number" style="width:100%; height:34px; padding:0 10px; border-radius:6px; border:1px solid var(--color-border); font-size:0.82rem; margin-top:3px; box-sizing:border-box;">
                    </label>
                </div>

                <div style="display:flex; justify-content:flex-end; gap:8px; margin-top:20px; border-top:1px solid var(--color-border); padding-top:16px;">
                    <button type="button" class="btn" onclick="closeUploadModal()" style="padding:6px 14px; font-size:0.82rem;">Cancel</button>
                    <button type="submit" id="modal-submit-btn" class="btn btn-primary" style="padding:6px 18px; font-size:0.82rem; font-weight:700; display:inline-flex; align-items:center; gap:6px;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                        Upload &amp; Save Receipt
                    </button>
                </div>
            </form>
        </div>
    </div>

@endsection

@push('scripts')
<script>
(function () {
    const modal          = document.getElementById('upload-modal');
    const form           = document.getElementById('upload-receipt-form');
    const fileInput      = document.getElementById('receipt-file-input');
    const dropZone       = document.getElementById('drop-zone');
    const manifestIdText = document.getElementById('modal-manifest-id');
    const submitBtn      = document.getElementById('modal-submit-btn');
    const fileLabelMain  = document.getElementById('file-label-main');
    const fileLabelSub   = document.getElementById('file-label-sub');

    let currentManifestId = null;

    // ── Three-Dot Dropdown Toggle ─────────────────────────────────
    window.toggleManifestDropdown = function(event, id) {
        event.stopPropagation();
        document.querySelectorAll('.dropdown-menu').forEach(menu => {
            if (menu.id !== 'manifest-menu-' + id) {
                menu.style.display = 'none';
            }
        });
        const menu = document.getElementById('manifest-menu-' + id);
        if (!menu) return;
        if (menu.style.display === 'block') {
            menu.style.display = 'none';
        } else {
            menu.style.display = 'block';
            const rect = menu.getBoundingClientRect();
            if (window.innerHeight - rect.bottom < 10 && rect.top > rect.height) {
                menu.style.top = 'auto';
                menu.style.bottom = '100%';
                menu.style.marginTop = '0';
                menu.style.marginBottom = '2px';
            } else {
                menu.style.top = '100%';
                menu.style.bottom = 'auto';
                menu.style.marginTop = '2px';
                menu.style.marginBottom = '0';
            }
        }
    };

    document.addEventListener('click', function() {
        document.querySelectorAll('.dropdown-menu').forEach(menu => {
            menu.style.display = 'none';
        });
    });

    window.openUploadModal = function(manifestId, formattedId, courierName) {
        // Close any open dropdown menus
        document.querySelectorAll('.dropdown-menu').forEach(m => m.style.display = 'none');

        currentManifestId = manifestId;
        form.action = `/manifest/${manifestId}/upload-receipt`;
        manifestIdText.textContent = formattedId;
        fileInput.value = '';
        fileLabelMain.textContent = 'Click or Drag & Drop signed receipt';
        fileLabelSub.textContent = 'Supported formats: PDF, PNG, JPG (Max 20MB)';
        dropZone.style.borderColor = '#cbd5e1';
        dropZone.style.backgroundColor = '#f8fafc';
        modal.classList.add('is-active');
    };

    window.closeUploadModal = function() {
        modal.classList.remove('is-active');
        currentManifestId = null;
    };

    // Close on escape key or clicking backdrop
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape' && modal.classList.contains('is-active')) {
            closeUploadModal();
        }
    });
    modal.addEventListener('click', e => {
        if (e.target === modal) {
            closeUploadModal();
        }
    });

    // File input change
    fileInput.addEventListener('change', function () {
        if (this.files && this.files[0]) {
            const file = this.files[0];
            fileLabelMain.textContent = `Selected: ${file.name}`;
            fileLabelSub.textContent = `(${(file.size / (1024 * 1024)).toFixed(2)} MB)`;
            dropZone.style.borderColor = '#047857';
            dropZone.style.backgroundColor = '#f0fdf4';
        }
    });

    // Drag and Drop
    ['dragenter', 'dragover'].forEach(eventName => {
        dropZone.addEventListener(eventName, (e) => {
            e.preventDefault();
            e.stopPropagation();
            dropZone.classList.add('dragover');
        });
    });
    ['dragleave', 'drop'].forEach(eventName => {
        dropZone.addEventListener(eventName, (e) => {
            e.preventDefault();
            e.stopPropagation();
            dropZone.classList.remove('dragover');
        });
    });
    dropZone.addEventListener('drop', (e) => {
        const dt = e.dataTransfer;
        const files = dt.files;
        if (files && files.length > 0) {
            fileInput.files = files;
            const file = files[0];
            fileLabelMain.textContent = `Selected: ${file.name}`;
            fileLabelSub.textContent = `(${(file.size / (1024 * 1024)).toFixed(2)} MB)`;
            dropZone.style.borderColor = '#047857';
            dropZone.style.backgroundColor = '#f0fdf4';
        }
    });

    // Form submission via AJAX for instant feedback and action dropdown update
    form.addEventListener('submit', function (e) {
        e.preventDefault();
        if (!fileInput.files || fileInput.files.length === 0) {
            alert('Please choose a file to upload.');
            return;
        }

        submitBtn.disabled = true;
        submitBtn.innerHTML = `
            <svg class="animate-spin" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="10" r="10" stroke-opacity="0.25"/><path d="M12 2a10 10 0 0 1 10 10"/></svg>
            Uploading…
        `;

        const formData = new FormData(form);
        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

        fetch(form.action, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
            },
            body: formData,
        })
        .then(response => response.json().then(data => ({ status: response.status, data })))
        .then(({ status, data }) => {
            if (status === 200 && data.success) {
                closeUploadModal();
                
                // Update handover date time cell immediately
                const handoverCell = document.getElementById(`handover-cell-${currentManifestId}`);
                if (handoverCell && data.handover_date) {
                    handoverCell.innerHTML = `
                        <div style="font-size:0.80rem; font-weight:600; color:var(--color-text); line-height:1.2;">
                            ${data.handover_date}
                        </div>
                        <div class="muted" style="font-size:0.72rem; line-height:1.1; margin-top:1px; font-family:'IBM Plex Mono',monospace;">
                            ${data.handover_time}
                        </div>
                    `;
                }

                // Update dropdown menu items for this manifest row
                const menu = document.getElementById(`manifest-menu-${currentManifestId}`);
                if (menu) {
                    menu.innerHTML = `
                        <a class="dropdown-item" href="${data.download_url}" style="color:#6b21a8; font-weight:600;">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                            Download Signed Receipt
                        </a>
                        <button type="button" class="dropdown-item" onclick="openUploadModal(${currentManifestId}, '${manifestIdText.textContent}', '')">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                            Re-upload
                        </button>
                        <a class="dropdown-item" href="/manifest/${currentManifestId}/download-awb" style="color:#92400e; font-weight:600;">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="16" y2="17"/><line x1="10" y1="9" x2="8" y2="9"/></svg>
                            Download AWB
                        </a>
                    `;
                }

                if (typeof window.customAlert === 'function') {
                    window.customAlert({
                        title: 'Receipt Uploaded',
                        message: 'Signed handover receipt uploaded successfully.',
                        confirmText: 'OK',
                        isDanger: false
                    });
                } else {
                    alert('Signed handover receipt uploaded successfully.');
                }
            } else {
                alert(data.message || 'Error uploading receipt. Please try again.');
            }
        })
        .catch(err => {
            console.error(err);
            alert('Upload failed due to network error.');
        })
        .finally(() => {
            submitBtn.disabled = false;
            submitBtn.innerHTML = `
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                Upload &amp; Save Receipt
            `;
        });
    });

    /* ── Date Filter Dropdown ────────────────────────────── */
    window.toggleDateFilterMenu = function(e) {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
        }
        const menu = document.getElementById('manifest-date-filter-menu');
        if (!menu) return;
        const isHidden = menu.style.display === 'none' || menu.style.display === '';
        menu.style.display = isHidden ? 'block' : 'none';
    };

    window.closeDateFilterMenu = function() {
        const menu = document.getElementById('manifest-date-filter-menu');
        if (menu) menu.style.display = 'none';
    };

    window.openDateFilterModal = window.toggleDateFilterMenu;
    window.closeDateFilterModal = window.closeDateFilterMenu;

    window.applyDateFilter = function() {
        const fromVal = document.getElementById('modal-from-date')?.value || '';
        const toVal = document.getElementById('modal-to-date')?.value || '';
        const filterForm = document.getElementById('manifest-filter-form');
        if (!filterForm) return;

        let fromInput = document.getElementById('manifest-filter-from-date');
        if (!fromInput) {
            fromInput = document.createElement('input');
            fromInput.type = 'hidden';
            fromInput.name = 'from_date';
            fromInput.id = 'manifest-filter-from-date';
            filterForm.appendChild(fromInput);
        }
        fromInput.value = fromVal;

        let toInput = document.getElementById('manifest-filter-to-date');
        if (!toInput) {
            toInput = document.createElement('input');
            toInput.type = 'hidden';
            toInput.name = 'to_date';
            toInput.id = 'manifest-filter-to-date';
            filterForm.appendChild(toInput);
        }
        toInput.value = toVal;

        // Clear legacy single date input
        const dInput = filterForm.querySelector('input[name="date"]');
        if (dInput) dInput.remove();

        filterForm.submit();
    };

    window.clearDateFilter = function() {
        const fromInput = document.getElementById('modal-from-date');
        const toInput = document.getElementById('modal-to-date');
        if (fromInput) fromInput.value = '';
        if (toInput) toInput.value = '';

        const filterForm = document.getElementById('manifest-filter-form');
        if (!filterForm) return;

        const fFrom = document.getElementById('manifest-filter-from-date');
        if (fFrom) fFrom.value = '';
        const fTo = document.getElementById('manifest-filter-to-date');
        if (fTo) fTo.value = '';

        ['date', 'from_date', 'to_date'].forEach(name => {
            const inp = filterForm.querySelector(`input[name="${name}"]`);
            if (inp) inp.value = '';
        });

        filterForm.submit();
    };

    document.addEventListener('click', function(e) {
        const menu = document.getElementById('manifest-date-filter-menu');
        const btn = document.getElementById('manifest-date-filter-btn');
        if (menu && menu.style.display === 'block') {
            if (!menu.contains(e.target) && (!btn || !btn.contains(e.target))) {
                menu.style.display = 'none';
            }
        }
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeDateFilterMenu();
        }
    });

})();
</script>
@endpush
