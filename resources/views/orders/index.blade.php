@extends('layouts.app')

@section('page_title', 'Orders')
@section('page_subtitle', 'Search, import, and manage every order')

@section('page_actions')
    @if(auth()->user()?->isAdmin())
        <button type="button" class="btn btn-secondary" onclick="openImportModal()" style="display:inline-flex; align-items:center; gap:6px; margin-right:8px;">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
            Import Orders
        </button>
        <a class="btn btn-primary" href="{{ route('orders.create') }}">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
            Create Order
        </a>
    @endif
@endsection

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

        /* ── Filter bar enhancements ───────────────────── */
        .filter-active-pill {
            @apply inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium;
            background: var(--color-brand-soft);
            color: var(--color-brand-strong);
        }
        /* ── Dropdown options styles ───────────────────── */
        .dropdown-item:hover {
            background: var(--color-surface-alt) !important;
        }
        .dropdown-item-danger:hover {
            background: var(--color-danger-soft) !important;
            color: var(--color-danger) !important;
        }
        
        /* ── Compact Minimal Order Table Styles ──────────────── */
        .table-wrap { min-height: 380px !important; }
        .section-head { margin: 12px 0 8px !important; }
        .section-head h2 { font-size: 1.0rem !important; font-weight: 700 !important; }
        .section-head p { font-size: 0.82rem !important; }

        #orders-table {
            width: 100%;
            min-width: 1180px;
            table-layout: fixed;
            border-collapse: collapse;
        }
        #orders-table thead th {
            padding: 6px 10px !important;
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
        #orders-table tbody td {
            padding: 5px 10px !important;
            font-size: 0.84rem !important;
            vertical-align: middle !important;
            border-bottom: 1px solid var(--color-border) !important;
            line-height: 1.3 !important;
        }
        #orders-table tbody tr:hover {
            background-color: rgba(0, 0, 0, 0.015);
        }
        #orders-table .order-cb {
            width: 14px !important;
            height: 14px !important;
            vertical-align: middle;
            margin: 0 auto;
            display: block;
        }
        #orders-table .badge {
            font-size: 0.72rem !important;
            font-weight: 600 !important;
            padding: 1.5px 6px !important;
            border-radius: 4px !important;
            line-height: 1.2 !important;
            letter-spacing: 0.01em !important;
        }
        .dimensions-cell {
            display: inline-flex;
            align-items: center;
            justify-content: flex-start;
            gap: 6px;
        }
        .dimensions-cell .dim-values {
            display: flex;
            flex-direction: column;
            gap: 2px;
            font-size: 0.76rem;
            color: var(--color-text);
            line-height: 1.25;
        }
        .btn-edit-dimensions {
            background: none;
            border: none;
            padding: 4px;
            border-radius: 4px;
            color: var(--color-muted);
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 140ms ease;
        }
        .btn-edit-dimensions:hover:not(:disabled) {
            color: var(--color-brand);
            background: var(--color-surface-alt);
        }
        .btn-edit-dimensions:disabled {
            opacity: 0.35;
            cursor: not-allowed;
        }
        .btn-copy-awb {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 18px;
            height: 18px;
            padding: 0;
            margin-left: 3px;
            border-radius: 4px;
            border: 1px solid var(--color-border);
            background: var(--color-surface);
            color: var(--color-muted);
            cursor: pointer;
            vertical-align: middle;
            transition: all 140ms ease;
        }
        .btn-copy-awb:hover {
            color: var(--color-brand);
            border-color: var(--color-brand);
            background: var(--color-brand-soft);
        }
        .btn-copy-awb.is-copied {
            color: #059669;
            border-color: rgba(16, 185, 129, 0.45);
            background: rgba(16, 185, 129, 0.12);
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    }
</style>
@endpush

@section('content')
    @php
        $selectedZones = (array) request('zones', request('zone', []));
        $selectedZones = array_values(array_filter(is_array($selectedZones) ? $selectedZones : [$selectedZones]));

        $selectedLabels = (array) request('printing_statuses', request('printing_status', []));
        $selectedLabels = array_values(array_filter(is_array($selectedLabels) ? $selectedLabels : [$selectedLabels]));

        $selectedShipments = (array) request('shipment_statuses', request('shipment_status', []));
        $selectedShipments = array_values(array_filter(is_array($selectedShipments) ? $selectedShipments : [$selectedShipments]));
    @endphp

    {{-- ── Filter card ─────────────────────────────────── --}}
    <div class="card" style="padding: 6px 12px; margin-bottom: 8px; border: 1.5px solid var(--color-border); background: var(--color-surface); border-radius: 8px;">
        <form method="GET" action="{{ route('orders.index') }}" id="filter-form" style="margin: 0;">
            @foreach($selectedZones as $sz)
                <input type="hidden" name="zones[]" value="{{ $sz }}" class="form-zone-hidden">
            @endforeach
            @foreach($selectedLabels as $sl)
                <input type="hidden" name="printing_statuses[]" value="{{ $sl }}" class="form-label-hidden">
            @endforeach
            @foreach($selectedShipments as $ss)
                <input type="hidden" name="shipment_statuses[]" value="{{ $ss }}" class="form-shipment-hidden">
            @endforeach
            <input type="hidden" name="from_date" id="filter-from-date" value="{{ request('from_date', request('date')) }}">
            <input type="hidden" name="to_date" id="filter-to-date" value="{{ request('to_date') }}">
            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px; width: 100%;">
                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 6px;">
                    {{-- Search --}}
                    <div style="position: relative; width: 210px;">
                        <svg style="position:absolute;left:9px;top:50%;transform:translateY(-50%);color:var(--color-muted);pointer-events:none;" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Order #, AWB, Phone, Name..." aria-label="Search Orders" style="width: 100%; height: 30px; padding: 0 8px 0 28px; border-radius: 5px; border: 1px solid var(--color-border); background: var(--color-surface); color: var(--color-text); box-sizing: border-box; font-size: 0.80rem;">
                    </div>

                    @php
                        $currentCourierReq = (string) request('courier_partner', request('courier_name', ''));
                        $currLower = strtolower(trim($currentCourierReq));
                    @endphp
                    <input type="hidden" name="courier_partner" id="courier-partner-input" value="{{ $currentCourierReq }}">

                    {{-- Date Filter (Calendar Symbol Button + Dropdown Just Below) --}}
                @php
                    $hasDateFilter = request()->filled('from_date') || request()->filled('to_date') || request()->filled('date') || request()->filled('order_date');
                @endphp
                <div style="position: relative; display: inline-flex; align-items: flex-end; flex-shrink: 0;">
                    <button type="button"
                            id="date-filter-btn"
                            onclick="toggleDateFilterMenu(event)"
                            style="width: 30px; height: 30px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: 5px; border: 1px solid {{ $hasDateFilter ? 'var(--color-brand)' : 'var(--color-border)' }}; background: {{ $hasDateFilter ? 'rgba(79, 70, 229, 0.08)' : 'var(--color-surface)' }}; color: {{ $hasDateFilter ? 'var(--color-brand)' : 'var(--color-muted)' }}; cursor: pointer; transition: all 0.15s; position: relative;"
                            title="Filter by Date"
                            aria-label="Filter by Date">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect width="18" height="18" x="3" y="4" rx="2" ry="2"/>
                            <line x1="16" x2="16" y1="2" y2="6"/>
                            <line x1="8" x2="8" y1="2" y2="6"/>
                            <line x1="3" x2="21" y1="10" y2="10"/>
                        </svg>
                        @if($hasDateFilter)
                            <span style="position: absolute; top: 3px; right: 3px; width: 5px; height: 5px; background: var(--color-brand); border-radius: 50%;"></span>
                        @endif
                    </button>

                    {{-- Minimal Dropdown Popup Just Below Date Button --}}
                    <div id="date-filter-menu" style="display: none; position: absolute; left: 0; top: calc(100% + 5px); z-index: 1050; width: 290px; background: var(--color-surface, #ffffff); border: 1px solid var(--color-border, #e2e8f0); border-radius: 10px; box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.12), 0 8px 10px -6px rgba(0, 0, 0, 0.08); padding: 12px 14px; text-transform: none; font-weight: normal; text-align: left;">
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

                {{-- Symbolic Sort Button & Dropdown --}}
                @php
                    $currentSort = request('sort', 'date_desc');
                    $hasCustomSort = $currentSort && $currentSort !== 'date_desc';
                @endphp
                <div style="position: relative; display: inline-flex; align-items: flex-end; flex-shrink: 0;">
                    <input type="hidden" name="sort" id="order-sort-input" value="{{ $currentSort }}">
                    <button type="button"
                            id="sort-filter-btn"
                            onclick="toggleSortFilterMenu(event)"
                            style="width: 30px; height: 30px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: 5px; border: 1px solid {{ $hasCustomSort ? 'var(--color-brand)' : 'var(--color-border)' }}; background: {{ $hasCustomSort ? 'rgba(79, 70, 229, 0.08)' : 'var(--color-surface)' }}; color: {{ $hasCustomSort ? 'var(--color-brand)' : 'var(--color-muted)' }}; cursor: pointer; transition: all 0.15s; position: relative;"
                            title="Sort Orders"
                            aria-label="Sort Orders">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m3 16 4 4 4-4"/>
                            <path d="M7 20V4"/>
                            <path d="m21 8-4-4-4 4"/>
                            <path d="M17 4v16"/>
                        </svg>
                        @if($hasCustomSort)
                            <span style="position: absolute; top: 3px; right: 3px; width: 5px; height: 5px; background: var(--color-brand); border-radius: 50%;"></span>
                        @endif
                    </button>

                    {{-- Dropdown Popup Menu Just Below Sort Button --}}
                    <div id="sort-filter-menu" style="display: none; position: absolute; left: 0; top: calc(100% + 5px); z-index: 1050; width: 210px; background: var(--color-surface, #ffffff); border: 1px solid var(--color-border, #e2e8f0); border-radius: 10px; box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.12), 0 8px 10px -6px rgba(0, 0, 0, 0.08); padding: 10px 12px; text-transform: none; font-weight: normal; text-align: left;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; padding-bottom: 6px; border-bottom: 1px solid var(--color-border, #f1f5f9);">
                            <div>
                                <span style="font-size: 0.82rem; font-weight: 700; color: var(--color-text, #0f172a);">Sort Orders</span>
                            </div>
                            <button type="button" onclick="closeSortFilterMenu()" style="background: none; border: none; cursor: pointer; color: var(--color-muted); padding: 2px 4px; font-size: 1.1rem; line-height: 1; border-radius: 4px;" title="Close">&times;</button>
                        </div>

                        <div style="display: flex; flex-direction: column; gap: 3px;">
                            @php
                                $sortList = [
                                    'date_desc'  => 'Date (Newest first)',
                                    'date_asc'   => 'Date (Oldest first)',
                                    'order_asc'  => 'Order ID (A → Z)',
                                    'order_desc' => 'Order ID (Z → A)',
                                    'age_desc'   => 'Age (Highest first)',
                                    'age_asc'    => 'Age (Lowest first)',
                                ];
                            @endphp
                            @foreach($sortList as $sKey => $sLabel)
                                <button type="button"
                                        onclick="selectSortOption('{{ $sKey }}')"
                                        style="display: flex; align-items: center; justify-content: space-between; padding: 6px 8px; border-radius: 5px; border: none; background: {{ $currentSort === $sKey ? 'rgba(79, 70, 229, 0.08)' : 'transparent' }}; color: {{ $currentSort === $sKey ? 'var(--color-brand)' : 'var(--color-text)' }}; font-weight: {{ $currentSort === $sKey ? '700' : '500' }}; font-size: 0.78rem; cursor: pointer; text-align: left; transition: background 0.12s;"
                                        onmouseover="if('{{ $currentSort }}' !== '{{ $sKey }}') this.style.background='var(--color-surface-alt, #f8fafc)';"
                                        onmouseout="if('{{ $currentSort }}' !== '{{ $sKey }}') this.style.background='transparent';">
                                    <span>{{ $sLabel }}</span>
                                    @if($currentSort === $sKey)
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="color: var(--color-brand);"><polyline points="20 6 9 17 4 12"/></svg>
                                    @endif
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>

                    {{-- Action Buttons --}}
                    <div style="display: flex; gap: 5px; flex-shrink: 0; align-items: center;">
                        <button class="btn btn-primary justify-center" type="submit" style="white-space: nowrap; height: 30px; padding: 0 12px; display: inline-flex; align-items: center; border-radius: 5px; font-size: 0.80rem; font-weight: 600;">
                            Apply
                        </button>
                        <a class="btn justify-center" href="{{ route('orders.index') }}" style="min-width: 50px; white-space: nowrap; height: 30px; padding: 0 10px; display: inline-flex; align-items: center; border-radius: 5px; border: 1px solid var(--color-border); color: var(--color-text); text-decoration: none; font-size: 0.80rem; font-weight: 500; background: var(--color-surface);">Reset</a>
                        <button type="button" id="btn-refresh-tracking" class="btn btn-secondary justify-center" onclick="refreshTrackingStatuses()" style="white-space: nowrap; height: 30px; padding: 0 11px; display: inline-flex; align-items: center; gap: 5px; border-radius: 5px; font-size: 0.80rem; font-weight: 500;" title="{{ isset($activeProject) && $activeProject ? 'Refresh tracking status for active shipments in ' . $activeProject->name : 'Refresh tracking status for all active shipments' }}">
                            <svg class="refresh-icon" xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21.5 2v6h-6M21.34 15.57a10 10 0 1 1-.57-8.38l5.67-5.67"/>
                            </svg>
                            <span>Refresh Tracking</span>
                        </button>
                    </div>
                </div>

                {{-- Courier Partner Clickable Filter Buttons (Right Side) --}}
                <div class="courier-pill-group" id="courier-filter-group" role="group" aria-label="Filter by courier partner">
                    <button type="submit"
                            data-courier-value=""
                            onclick="document.getElementById('courier-partner-input').value = ''"
                            class="courier-pill-btn {{ $currLower === '' ? 'is-active' : '' }}"
                            aria-pressed="{{ $currLower === '' ? 'true' : 'false' }}">
                        All Couriers
                    </button>
                    @foreach ($availableCouriers ?? ['Bluedart', 'Shipmozo', 'Shree Maruti'] as $courier)
                        @php
                            $optLower = strtolower(trim((string) $courier));
                            $isSelected = ($currentCourierReq === $courier)
                                || ($currLower !== '' && $currLower === $optLower)
                                || (str_contains($optLower, 'maruti') && (str_contains($currLower, 'maruti') || str_contains($currLower, 'shree')))
                                || (str_contains($optLower, 'blue') && (str_contains($currLower, 'blue') || str_contains($currLower, 'dart')))
                                || (str_contains($optLower, 'mozo') && (str_contains($currLower, 'mozo') || str_contains($currLower, 'shipmozo')));
                        @endphp
                        <button type="submit"
                                data-courier-value="{{ $courier }}"
                                onclick="document.getElementById('courier-partner-input').value = @js($courier)"
                                class="courier-pill-btn {{ $isSelected ? 'is-active' : '' }}"
                                aria-pressed="{{ $isSelected ? 'true' : 'false' }}">
                            {{ $courier }}
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Active filter pills --}}
            @if(request('search') || request('courier_partner') || request('courier_name') || request('from_date') || request('to_date') || request('date') || request('order_date') || (request('sort') && request('sort') !== 'date_desc') || !empty($selectedLabels) || !empty($selectedShipments) || !empty($selectedZones))
                <div style="display:flex;align-items:center;justify-content:space-between;margin-top:12px;flex-wrap:wrap;gap:8px;">
                    <div style="display:flex;flex-wrap:wrap;gap:6px;">
                        @if(request('search'))
                            <span class="filter-active-pill">Search: {{ request('search') }}</span>
                        @endif
                        @if(request('courier_partner') || request('courier_name'))
                            <span class="filter-active-pill">Courier: {{ request('courier_partner', request('courier_name')) }}</span>
                        @endif
                        @if(request('from_date') && request('to_date'))
                            <span class="filter-active-pill" style="display:inline-flex; align-items:center; gap:4px;">
                                Date: {{ request('from_date') }} to {{ request('to_date') }}
                                <a href="javascript:void(0)" onclick="clearDateFilter()" style="color:inherit; text-decoration:none; margin-left:3px; font-weight:bold;" title="Clear Date Filter">&times;</a>
                            </span>
                        @elseif(request('from_date'))
                            <span class="filter-active-pill" style="display:inline-flex; align-items:center; gap:4px;">
                                Date: From {{ request('from_date') }}
                                <a href="javascript:void(0)" onclick="clearDateFilter()" style="color:inherit; text-decoration:none; margin-left:3px; font-weight:bold;" title="Clear Date Filter">&times;</a>
                            </span>
                        @elseif(request('to_date'))
                            <span class="filter-active-pill" style="display:inline-flex; align-items:center; gap:4px;">
                                Date: Up to {{ request('to_date') }}
                                <a href="javascript:void(0)" onclick="clearDateFilter()" style="color:inherit; text-decoration:none; margin-left:3px; font-weight:bold;" title="Clear Date Filter">&times;</a>
                            </span>
                        @elseif(request('date') || request('order_date'))
                            <span class="filter-active-pill" style="display:inline-flex; align-items:center; gap:4px;">
                                Date: {{ request('date', request('order_date')) }}
                                <a href="javascript:void(0)" onclick="clearDateFilter()" style="color:inherit; text-decoration:none; margin-left:3px; font-weight:bold;" title="Clear Date Filter">&times;</a>
                            </span>
                        @endif
                        @if(request('sort') && request('sort') !== 'date_desc')
                            @php
                                $sortLabels = [
                                    'date_asc'   => 'Date: Oldest first',
                                    'order_asc'  => 'Order ID: A → Z',
                                    'order_desc' => 'Order ID: Z → A',
                                    'age_desc'   => 'Age: Highest first',
                                    'age_asc'    => 'Age: Lowest first',
                                ];
                            @endphp
                            <span class="filter-active-pill">Sort: {{ $sortLabels[request('sort')] ?? request('sort') }}</span>
                        @endif
                        @if(!empty($selectedLabels))
                            <span class="filter-active-pill" style="display:inline-flex; align-items:center; gap:4px;">
                                Label: {{ implode(', ', array_map(fn($l) => ucwords(str_replace('_', ' ', $l)), $selectedLabels)) }}
                                <a href="javascript:void(0)" onclick="clearLabelFilter()" style="color:inherit; text-decoration:none; margin-left:3px; font-weight:bold;" title="Clear Label Filter">&times;</a>
                            </span>
                        @endif
                        @if(!empty($selectedShipments))
                            <span class="filter-active-pill" style="display:inline-flex; align-items:center; gap:4px;">
                                Shipment: {{ implode(', ', array_map(fn($s) => $s === 'not_booked' ? 'Pending' : ($s === 'no_movement' ? 'No Movement' : (in_array(strtolower($s), ['ofd', 'ndr', 'rto']) ? strtoupper($s) : ucwords(str_replace('_', ' ', $s)))), $selectedShipments)) }}
                                <a href="javascript:void(0)" onclick="clearShipmentFilter()" style="color:inherit; text-decoration:none; margin-left:3px; font-weight:bold;" title="Clear Shipment Filter">&times;</a>
                            </span>
                        @endif
                        @if(!empty($selectedZones))
                            <span class="filter-active-pill" style="display:inline-flex; align-items:center; gap:4px;">
                                Zone: {{ implode(', ', $selectedZones) }}
                                <a href="javascript:void(0)" onclick="clearZoneFilter()" style="color:inherit; text-decoration:none; margin-left:3px; font-weight:bold;" title="Clear Zone Filter">&times;</a>
                            </span>
                        @endif
                    </div>
                </div>
            @endif
        </form>
    </div>



    @if(auth()->user()?->isAdmin())
    {{-- Bulk Import CSV Modal --}}
    <div id="import-orders-modal" style="
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(15, 23, 42, 0.45);
        backdrop-filter: blur(5px);
        -webkit-backdrop-filter: blur(5px);
        z-index: 99999;
        align-items: center;
        justify-content: center;
        opacity: 0;
        transition: opacity 200ms ease;
    ">
        <div class="import-card" style="
            background: var(--color-surface);
            border: 1px solid var(--color-border);
            border-radius: 20px;
            box-shadow: 0 20px 50px rgba(15, 23, 42, 0.18);
            width: 100%;
            max-width: 480px;
            padding: 28px;
            transform: scale(0.95);
            transition: transform 200ms cubic-bezier(0.34, 1.56, 0.64, 1);
        ">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:18px;">
                <h2 style="font-size:1.3rem; font-weight:700; color:var(--color-text); margin:0;">Bulk Import CSV</h2>
                <button type="button" onclick="closeImportModal()" style="background:none; border:none; color:var(--color-muted); cursor:pointer; padding:4px;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
            <p style="font-size:0.9rem; color:var(--color-muted); margin-bottom:20px; line-height:1.5;">
                @if(isset($activeProject) && $activeProject)
                    Upload a CSV file to import orders into <strong>{{ $activeProject->name }}</strong>.
                @else
                    Select a project and upload a CSV file.
                @endif
                Required columns: <strong>order_number</strong>, <strong>customer_name</strong>, <strong>customer_phone</strong>, <strong>shipping_address</strong>, <strong>city</strong>, <strong>pincode</strong>, <strong>order_date</strong>. (Optional: <strong>alternate_phone</strong>, Dimensions &amp; Weight).
            </p>
            <form method="POST" action="{{ route('orders.import') }}" enctype="multipart/form-data" class="form-grid">
                @csrf
                <label style="margin-bottom:16px;">
                    <span>Project <span style="color:var(--color-danger);">*</span></span>
                    @if(isset($activeProject) && $activeProject)
                        <input type="hidden" name="project_id" value="{{ $activeProject->id }}">
                        <select id="import_project_id" disabled style="width:100%; background: var(--color-surface-alt); cursor: not-allowed;">
                            <option value="{{ $activeProject->id }}" selected>{{ $activeProject->name }}</option>
                        </select>
                    @else
                        <select name="project_id" id="import_project_id" required style="width:100%;">
                            <option value="">— select project —</option>
                            @foreach ($projects as $project)
                                <option value="{{ $project->id }}" {{ (string) old('project_id', request('project_id')) === (string) $project->id ? 'selected' : '' }}>
                                    {{ $project->name }}
                                </option>
                            @endforeach
                        </select>
                    @endif
                </label>
                <label style="margin-bottom:24px;">
                    <span>CSV File <span style="color:var(--color-danger);">*</span></span>
                    <input type="file" name="csv_file" accept=".csv,.txt" required style="width:100%;">
                </label>
                <div style="display:flex; gap:12px; justify-content:flex-end; align-items:center;">
                    <a href="{{ route('orders.download-sample') }}" class="btn" style="margin-right:auto; text-decoration:none; display:inline-flex; align-items:center; gap:6px;">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                        Sample CSV
                    </a>
                    <button type="button" class="btn" onclick="closeImportModal()">Cancel</button>
                    <button class="btn btn-primary" type="submit">Import Orders</button>
                </div>
            </form>
        </div>
    </div>

    {{-- ── Validation Errors Alert Modal ──────────────────────── --}}
    @php
        $valErrorData = session('validation_import_error');
    @endphp
    <div id="validation-import-modal" style="
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(15, 23, 42, 0.55);
        backdrop-filter: blur(6px);
        -webkit-backdrop-filter: blur(6px);
        z-index: 999999;
        align-items: center;
        justify-content: center;
        opacity: 0;
        transition: opacity 200ms ease;
    ">
        <div class="validation-card" style="
            background: var(--color-surface);
            border: 1px solid var(--color-border);
            border-radius: 20px;
            box-shadow: 0 25px 60px rgba(15, 23, 42, 0.25);
            width: 100%;
            max-width: 600px;
            padding: 28px;
            transform: scale(0.95);
            transition: transform 200ms cubic-bezier(0.34, 1.56, 0.64, 1);
            max-height: 90vh;
            display: flex;
            flex-direction: column;
        ">
            <div style="display:flex; align-items:flex-start; gap:16px; margin-bottom:16px;">
                <div style="
                    width: 44px; height: 44px; border-radius: 12px;
                    background: var(--color-danger-soft); color: var(--color-danger);
                    display: flex; align-items: center; justify-content: center; flex-shrink: 0;
                ">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                </div>
                <div style="flex:1;">
                    <h2 style="font-size:1.25rem; font-weight:800; color:var(--color-danger); margin:0 0 4px 0;">CSV Validation Errors Detected</h2>
                    <p style="font-size:0.88rem; color:var(--color-muted); margin:0; line-height:1.4;">
                        Import was stopped because some rows in your CSV have missing or invalid data. Please correct the errors below before importing.
                    </p>
                </div>
                <button type="button" onclick="closeValidationImportModal()" style="background:none; border:none; color:var(--color-muted); cursor:pointer; padding:4px;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>

            <div style="overflow-y:auto; max-height:400px; padding-right:4px; margin-bottom:20px; display:flex; flex-direction:column; gap:12px;">
                @if ($valErrorData && !empty($valErrorData['errors']))
                    @foreach ($valErrorData['errors'] as $item)
                        <div style="background:var(--color-surface-alt); border:1px solid var(--color-border); border-radius:12px; padding:12px 14px;">
                            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                                <span style="font-size:0.85rem; font-weight:700; color:var(--color-text);">
                                    CSV Row #{{ $item['row'] }}
                                </span>
                                @if(!empty($item['order_number']) && $item['order_number'] !== ('Row #' . ($item['row'] ?? '')))
                                    <span style="font-family:monospace; font-size:0.82rem; font-weight:600; padding:2px 8px; border-radius:6px; background:#fee2e2; color:#991b1b; border:1px solid #fecaca;">
                                        {{ $item['order_number'] }}
                                    </span>
                                @endif
                            </div>
                            <ul style="margin:0; padding-left:18px; font-size:0.84rem; color:var(--color-danger); line-height:1.5;">
                                @foreach ($item['errors'] as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                @endif
            </div>

            <div style="display:flex; gap:8px; justify-content:flex-end; align-items:center; flex-wrap:wrap;">
                @if ($valErrorData)
                    @if (!empty($valErrorData['xlsx_token']) || !empty($valErrorData['error_file_token']))
                        <a href="{{ route('orders.download-import-errors', ['token' => $valErrorData['xlsx_token'] ?? $valErrorData['error_file_token']]) }}" class="btn" style="margin-right:auto; text-decoration:none; display:inline-flex; align-items:center; gap:6px; background:#fee2e2; color:#991b1b; border:1px solid #fca5a5; font-weight:600; font-size:0.86rem;" title="Download Excel spreadsheet with red-highlighted invalid rows">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                            Download Error Excel
                        </a>
                    @endif
                    @if (!empty($valErrorData['csv_token']))
                        <a href="{{ route('orders.download-import-errors', ['token' => $valErrorData['csv_token']]) }}" class="btn" style="text-decoration:none; display:inline-flex; align-items:center; gap:6px; background:var(--color-surface); color:var(--color-text); border:1px solid var(--color-border); font-weight:500; font-size:0.86rem;" title="Download plain CSV file">
                            Download CSV
                        </a>
                    @endif
                @endif
                <button type="button" class="btn" onclick="closeValidationImportModal()">Close</button>
                <button type="button" class="btn btn-primary" onclick="closeValidationImportModal(); openImportModal();">Upload Corrected CSV</button>
            </div>
        </div>
    </div>

    {{-- ── Duplicate Orders Alert Modal ──────────────────────── --}}
    @php
        $dupData = session('duplicate_import_error');
    @endphp
    <div id="duplicate-import-modal" style="
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(15, 23, 42, 0.55);
        backdrop-filter: blur(6px);
        -webkit-backdrop-filter: blur(6px);
        z-index: 999999;
        align-items: center;
        justify-content: center;
        opacity: 0;
        transition: opacity 200ms ease;
    ">
        <div class="duplicate-card" style="
            background: var(--color-surface);
            border: 1px solid var(--color-border);
            border-radius: 20px;
            box-shadow: 0 25px 60px rgba(15, 23, 42, 0.25);
            width: 100%;
            max-width: 520px;
            padding: 28px;
            transform: scale(0.95);
            transition: transform 200ms cubic-bezier(0.34, 1.56, 0.64, 1);
            max-height: 90vh;
            display: flex;
            flex-direction: column;
        ">
            <div style="display:flex; align-items:flex-start; gap:16px; margin-bottom:16px;">
                <div style="
                    width: 44px; height: 44px; border-radius: 12px;
                    background: var(--color-danger-soft); color: var(--color-danger);
                    display: flex; align-items: center; justify-content: center; flex-shrink: 0;
                ">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                </div>
                <div style="flex:1;">
                    <h2 style="font-size:1.25rem; font-weight:800; color:var(--color-danger); margin:0 0 4px 0;">Duplicate Orders Detected</h2>
                    <p style="font-size:0.88rem; color:var(--color-muted); margin:0; line-height:1.4;">
                        Import was stopped to prevent duplicate data in the system. Please resolve the following duplicates before importing.
                    </p>
                </div>
                <button type="button" onclick="closeDuplicateImportModal()" style="background:none; border:none; color:var(--color-muted); cursor:pointer; padding:4px;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>

            <div style="overflow-y:auto; max-height:400px; padding-right:4px; margin-bottom:20px; display:flex; flex-direction:column; gap:14px;">
                @if ($dupData && !empty($dupData['db_duplicates']))
                    <div style="background:var(--color-surface-alt); border:1px solid var(--color-border); border-radius:12px; padding:14px;">
                        <div style="font-size:0.85rem; font-weight:700; color:var(--color-text); margin-bottom:8px; display:flex; align-items:center; justify-content:space-between;">
                            <span>Already Exists in Database</span>
                            <span class="badge badge-danger">{{ count($dupData['db_duplicates']) }} order(s)</span>
                        </div>
                        <div style="display:flex; flex-wrap:wrap; gap:6px; max-height:120px; overflow-y:auto;">
                            @foreach ($dupData['db_duplicates'] as $dup)
                                <span style="display:inline-block; font-family:monospace; font-size:0.82rem; font-weight:600; padding:3px 8px; border-radius:6px; background:#fee2e2; color:#991b1b; border:1px solid #fecaca;">
                                    {{ $dup }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if ($dupData && !empty($dupData['file_duplicates']))
                    <div style="background:var(--color-surface-alt); border:1px solid var(--color-border); border-radius:12px; padding:14px;">
                        <div style="font-size:0.85rem; font-weight:700; color:var(--color-text); margin-bottom:8px; display:flex; align-items:center; justify-content:space-between;">
                            <span>Duplicated Inside CSV File</span>
                            <span class="badge badge-warning">{{ count($dupData['file_duplicates']) }} order(s)</span>
                        </div>
                        <div style="display:flex; flex-wrap:wrap; gap:6px; max-height:120px; overflow-y:auto;">
                            @foreach ($dupData['file_duplicates'] as $dup)
                                <span style="display:inline-block; font-family:monospace; font-size:0.82rem; font-weight:600; padding:3px 8px; border-radius:6px; background:#fef3c7; color:#92400e; border:1px solid #fde68a;">
                                    {{ $dup }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <div style="display:flex; gap:8px; justify-content:flex-end; align-items:center; flex-wrap:wrap;">
                @if ($dupData)
                    @if (!empty($dupData['xlsx_token']) || !empty($dupData['error_file_token']))
                        <a href="{{ route('orders.download-import-errors', ['token' => $dupData['xlsx_token'] ?? $dupData['error_file_token']]) }}" class="btn" style="margin-right:auto; text-decoration:none; display:inline-flex; align-items:center; gap:6px; background:#fee2e2; color:#991b1b; border:1px solid #fca5a5; font-weight:600; font-size:0.86rem;" title="Download Excel spreadsheet with red-highlighted duplicate rows">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                            Download Error Excel
                        </a>
                    @endif
                    @if (!empty($dupData['csv_token']))
                        <a href="{{ route('orders.download-import-errors', ['token' => $dupData['csv_token']]) }}" class="btn" style="text-decoration:none; display:inline-flex; align-items:center; gap:6px; background:var(--color-surface); color:var(--color-text); border:1px solid var(--color-border); font-weight:500; font-size:0.86rem;" title="Download plain CSV file">
                            Download CSV
                        </a>
                    @endif
                @endif
                <button type="button" class="btn" onclick="closeDuplicateImportModal()">Close</button>
                <button type="button" class="btn btn-primary" onclick="closeDuplicateImportModal(); openImportModal();">Upload Corrected CSV</button>
            </div>
        </div>
    </div>
    @endif

    {{-- ── Edit Dimensions Modal ──────────────────────── --}}
    <div id="edit-dimensions-modal" style="
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(15, 23, 42, 0.5);
        backdrop-filter: blur(5px);
        -webkit-backdrop-filter: blur(5px);
        z-index: 99999;
        align-items: center;
        justify-content: center;
        opacity: 0;
        transition: opacity 180ms ease;
    ">
        <div class="edit-dimensions-card" style="
            background: var(--color-surface);
            border: 1px solid var(--color-border);
            border-radius: 16px;
            box-shadow: 0 20px 50px rgba(15, 23, 42, 0.2);
            width: 100%;
            max-width: 440px;
            padding: 24px;
            transform: scale(0.95);
            transition: transform 180ms cubic-bezier(0.34, 1.56, 0.64, 1);
            position: relative;
        ">
            {{-- Header --}}
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:18px; border-bottom:1px solid var(--color-border); padding-bottom:14px;">
                <div>
                    <h3 style="font-size:1.1rem; font-weight:700; color:var(--color-text); margin:0; display:flex; align-items:center; gap:8px;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:var(--color-brand);"><path d="M17 3a2.828 2.828 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z"></path></svg>
                        Edit Dimensions & Weight
                    </h3>
                    <div style="font-size:0.78rem; color:var(--color-muted); margin-top:2px;">
                        Order: <strong id="modal-dim-ordernum" style="font-family:'IBM Plex Mono',monospace; color:var(--color-text);">—</strong>
                    </div>
                </div>
                <button type="button" onclick="closeEditDimensionsModal()" style="background:none; border:none; color:var(--color-muted); cursor:pointer; padding:6px; border-radius:6px; display:inline-flex; align-items:center; justify-content:center; transition:background 120ms ease;" onmouseover="this.style.background='var(--color-surface-hover, rgba(0,0,0,0.05))'" onmouseout="this.style.background='none'">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>

            <input type="hidden" id="modal-dim-order-id" value="">

            {{-- Locked Banner if Booked --}}
            <div id="modal-dim-locked-notice" style="display:none; background:rgba(239,68,68,0.08); border:1px solid rgba(239,68,68,0.25); border-radius:8px; padding:10px 12px; margin-bottom:16px; font-size:0.80rem; color:#dc2626; align-items:center; gap:8px;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                <span>This order has an active AWB. Dimensions cannot be edited.</span>
            </div>

            {{-- Inputs Grid --}}
            <div style="display:flex; flex-direction:column; gap:14px; margin-bottom:18px;">
                {{-- Dimensions L x W x H --}}
                <div>
                    <label style="display:block; font-size:0.82rem; font-weight:600; color:var(--color-text); margin-bottom:6px;">
                        Package Dimensions (cm)
                    </label>
                    <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:8px;">
                        <div>
                            <span style="font-size:0.72rem; color:var(--color-muted); display:block; margin-bottom:2px;">Length (L)</span>
                            <input type="number" step="0.01" min="0" id="modal-dim-length" class="form-control" style="width:100%; padding:7px 10px; font-size:0.85rem; border-radius:6px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text);" placeholder="L (cm)" oninput="updateModalCalculations()">
                        </div>
                        <div>
                            <span style="font-size:0.72rem; color:var(--color-muted); display:block; margin-bottom:2px;">Width (W)</span>
                            <input type="number" step="0.01" min="0" id="modal-dim-width" class="form-control" style="width:100%; padding:7px 10px; font-size:0.85rem; border-radius:6px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text);" placeholder="W (cm)" oninput="updateModalCalculations()">
                        </div>
                        <div>
                            <span style="font-size:0.72rem; color:var(--color-muted); display:block; margin-bottom:2px;">Height (H)</span>
                            <input type="number" step="0.01" min="0" id="modal-dim-height" class="form-control" style="width:100%; padding:7px 10px; font-size:0.85rem; border-radius:6px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text);" placeholder="H (cm)" oninput="updateModalCalculations()">
                        </div>
                    </div>
                </div>

                {{-- Dead Weight --}}
                <div>
                    <label style="display:block; font-size:0.82rem; font-weight:600; color:var(--color-text); margin-bottom:4px;">
                        Dead Weight (grams)
                    </label>
                    <input type="number" step="1" min="0" id="modal-dim-weight" class="form-control" style="width:100%; padding:7px 10px; font-size:0.85rem; border-radius:6px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text);" placeholder="e.g. 1000 for 1kg" oninput="updateModalCalculations()">
                    <div style="font-size:0.72rem; color:var(--color-muted); margin-top:3px;">
                        Enter weight in grams (e.g. 1000 = 1 kg, 500 = 0.5 kg)
                    </div>
                </div>

                {{-- Live Calculation Box --}}
                <div style="background:var(--color-surface-alt, rgba(0,0,0,0.02)); border:1px solid var(--color-border); border-radius:8px; padding:10px 14px;">
                    <div style="font-size:0.75rem; font-weight:700; text-transform:uppercase; letter-spacing:0.5px; color:var(--color-muted); margin-bottom:6px;">Calculated Weights</div>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px; font-size:0.80rem;">
                        <div>
                            <div style="color:var(--color-muted); font-size:0.72rem;">Dead Wt:</div>
                            <div style="font-weight:700; color:var(--color-text); font-family:'IBM Plex Mono',monospace;" id="modal-calc-dead">0kg</div>
                        </div>
                        <div>
                            <div style="color:var(--color-muted); font-size:0.72rem;">Volumetric Wt:</div>
                            <div style="font-weight:700; color:var(--color-text); font-family:'IBM Plex Mono',monospace;" id="modal-calc-vol">0kg</div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Actions --}}
            <div style="display:flex; justify-content:flex-end; gap:10px; border-top:1px solid var(--color-border); padding-top:14px;">
                <button type="button" class="btn" onclick="closeEditDimensionsModal()" style="padding:7px 16px; font-size:0.85rem;">Cancel</button>
                <button type="button" class="btn btn-primary" id="modal-dim-save-btn" onclick="submitDimensionsModal()" style="padding:7px 18px; font-size:0.85rem; display:inline-flex; align-items:center; gap:6px;">
                    <span id="modal-dim-save-text">Save Changes</span>
                </button>
            </div>
        </div>
    </div>

    {{-- ── Manual Booking Modal ───────────────────────── --}}
    <div id="manual-booking-modal" style="
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(15, 23, 42, 0.5);
        backdrop-filter: blur(5px);
        -webkit-backdrop-filter: blur(5px);
        z-index: 99999;
        align-items: center;
        justify-content: center;
        opacity: 0;
        transition: opacity 180ms ease;
    ">
        <div class="manual-booking-card" style="
            background: var(--color-surface);
            border: 1px solid var(--color-border);
            border-radius: 16px;
            box-shadow: 0 20px 50px rgba(15, 23, 42, 0.2);
            width: 100%;
            max-width: 580px;
            max-height: 90vh;
            overflow-y: auto;
            padding: 24px;
            transform: scale(0.95);
            transition: transform 180ms cubic-bezier(0.34, 1.56, 0.64, 1);
            position: relative;
        ">
            {{-- Header --}}
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; border-bottom:1px solid var(--color-border); padding-bottom:12px;">
                <div>
                    <h3 style="font-size:1.15rem; font-weight:700; color:var(--color-text); margin:0; display:flex; align-items:center; gap:8px;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:var(--color-brand);"><rect x="1" y="3" width="15" height="13" rx="1"/><path d="M16 8h4l3 3v5h-7V8Z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                        Manual Courier Booking
                    </h3>
                    <div style="font-size:0.78rem; color:var(--color-muted); margin-top:2px;">
                        Record external/offline booking details into the application
                    </div>
                </div>
                <button type="button" onclick="closeManualBookingModal()" style="background:none; border:none; color:var(--color-muted); cursor:pointer; padding:6px; border-radius:6px; display:inline-flex; align-items:center; justify-content:center; transition:background 120ms ease;" onmouseover="this.style.background='var(--color-surface-hover, rgba(0,0,0,0.05))'" onmouseout="this.style.background='none'">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>

            <input type="hidden" id="modal-mb-order-id" value="">

            {{-- Order Summary Pill --}}
            <div style="background:var(--color-surface-alt, rgba(0,0,0,0.02)); border:1px solid var(--color-border); border-radius:8px; padding:10px 14px; margin-bottom:16px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
                <div>
                    <span style="font-size:0.72rem; color:var(--color-muted); display:block;">Order Number</span>
                    <strong id="modal-mb-ordernum" style="font-family:'IBM Plex Mono',monospace; font-size:0.90rem; color:var(--color-text);">—</strong>
                </div>
                <div>
                    <span style="font-size:0.72rem; color:var(--color-muted); display:block;">Customer</span>
                    <strong id="modal-mb-customer" style="font-size:0.85rem; color:var(--color-text);">—</strong>
                </div>
                <div>
                    <span style="font-size:0.72rem; color:var(--color-muted); display:block;">Destination</span>
                    <strong id="modal-mb-destination" style="font-size:0.85rem; color:var(--color-text);">—</strong>
                </div>
            </div>

            {{-- Master Box Items & Quantities (Total Shipment Price) --}}
            <div id="modal-mb-pack-section" style="background:var(--color-surface-alt, rgba(0,0,0,0.02)); border:1px solid var(--color-border); border-radius:8px; padding:12px 14px; margin-bottom:16px;">
                <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; margin-bottom:10px;">
                    <div>
                        <span style="font-size:0.80rem; font-weight:700; color:var(--color-text); display:block;">Master Box Items (Pack Size)</span>
                        <span style="font-size:0.70rem; color:var(--color-muted);">Uncheck to remove or adjust quantity per item (<span id="modal-mb-total-qty">0</span> plants)</span>
                    </div>
                    <div style="text-align:right;">
                        <span style="font-size:0.70rem; color:var(--color-muted); display:block;">Total Shipment Value</span>
                        <strong id="modal-mb-total-amount" style="font-family:'IBM Plex Mono',monospace; font-size:0.95rem; font-weight:800; color:var(--color-brand);">₹0.00</strong>
                    </div>
                </div>
                <div id="modal-mb-items-list" style="display:flex; flex-direction:column; gap:6px; max-height:155px; overflow-y:auto;">
                    <div style="font-size:0.76rem; color:var(--color-muted);">Loading items...</div>
                </div>
            </div>

            {{-- Form Fields --}}
            <div style="display:flex; flex-direction:column; gap:14px; margin-bottom:18px;">
                {{-- Courier Partner & Custom Courier --}}
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                    <div>
                        <label style="display:block; font-size:0.82rem; font-weight:600; color:var(--color-text); margin-bottom:4px;">
                            Courier Partner <span style="color:#ef4444;">*</span>
                        </label>
                        <select id="modal-mb-courier-select" class="form-control" style="width:100%; padding:7px 10px; font-size:0.85rem; border-radius:6px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text);" onchange="onManualCourierChange()">
                            <option value="Blue Dart">Blue Dart</option>
                            <option value="Shree Maruti">Shree Maruti</option>
                            <option value="Delhivery Surface 5KG">Delhivery Surface 5KG</option>
                            <option value="Delhivery 2Kg">Delhivery 2Kg</option>
                            <option value="Delhivery Surface 10kg MPS">Delhivery Surface 10kg MPS</option>
                            <option value="Delhivery Heavy MPS">Delhivery Heavy MPS</option>
                            <option value="Delhivery 1Kg">Delhivery 1Kg</option>
                            <option value="Delhivery Surface 0.5Kg">Delhivery Surface 0.5Kg</option>
                            <option value="Other">Other / Custom</option>
                        </select>
                    </div>
                    <div id="modal-mb-custom-courier-wrap" style="display:none;">
                        <label style="display:block; font-size:0.82rem; font-weight:600; color:var(--color-text); margin-bottom:4px;">
                            Custom Courier Name <span style="color:#ef4444;">*</span>
                        </label>
                        <input type="text" id="modal-mb-custom-courier" class="form-control" style="width:100%; padding:7px 10px; font-size:0.85rem; border-radius:6px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text);" placeholder="e.g. Local Courier / Porter" oninput="updateManualTrackingUrl()">
                    </div>
                    <div id="modal-mb-booking-date-wrap">
                        <label style="display:block; font-size:0.82rem; font-weight:600; color:var(--color-text); margin-bottom:4px;">
                            Booking Date
                        </label>
                        <input type="date" id="modal-mb-booking-date" class="form-control" style="width:100%; padding:7px 10px; font-size:0.85rem; border-radius:6px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text);">
                    </div>
                </div>

                {{-- AWB / Tracking Number --}}
                <div>
                    <label style="display:block; font-size:0.82rem; font-weight:600; color:var(--color-text); margin-bottom:4px;">
                        AWB / Tracking Number <span style="color:#ef4444;">*</span>
                    </label>
                    <input type="text" id="modal-mb-awb" class="form-control" style="width:100%; padding:8px 10px; font-size:0.90rem; font-family:'IBM Plex Mono',monospace; font-weight:600; border-radius:6px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text);" placeholder="Enter AWB / Consignment Number" oninput="onManualAwbInput()">
                </div>

                {{-- Tracking URL --}}
                <div>
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:4px;">
                        <label style="font-size:0.82rem; font-weight:600; color:var(--color-text); margin:0;">
                            Tracking URL
                        </label>
                        <span style="font-size:0.72rem; color:var(--color-muted);">Auto-generated / Editable</span>
                    </div>
                    <input type="url" id="modal-mb-tracking-url" class="form-control" style="width:100%; padding:7px 10px; font-size:0.82rem; border-radius:6px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text);" placeholder="https://...">
                </div>

                {{-- Package Dimensions (cm) & Weight --}}
                <div>
                    <label style="display:block; font-size:0.82rem; font-weight:600; color:var(--color-text); margin-bottom:6px;">
                        Package Dimensions (cm) & Weight
                    </label>
                    <div style="display:grid; grid-template-columns:1fr 1fr 1fr 1fr; gap:8px;">
                        <div>
                            <span style="font-size:0.72rem; color:var(--color-muted); display:block; margin-bottom:2px;">Length (cm)</span>
                            <input type="number" step="0.01" min="0" id="modal-mb-length" class="form-control" style="width:100%; padding:7px 8px; font-size:0.85rem; border-radius:6px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text);" placeholder="L" oninput="updateManualModalCalculations()">
                        </div>
                        <div>
                            <span style="font-size:0.72rem; color:var(--color-muted); display:block; margin-bottom:2px;">Width (cm)</span>
                            <input type="number" step="0.01" min="0" id="modal-mb-width" class="form-control" style="width:100%; padding:7px 8px; font-size:0.85rem; border-radius:6px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text);" placeholder="W" oninput="updateManualModalCalculations()">
                        </div>
                        <div>
                            <span style="font-size:0.72rem; color:var(--color-muted); display:block; margin-bottom:2px;">Height (cm)</span>
                            <input type="number" step="0.01" min="0" id="modal-mb-height" class="form-control" style="width:100%; padding:7px 8px; font-size:0.85rem; border-radius:6px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text);" placeholder="H" oninput="updateManualModalCalculations()">
                        </div>
                        <div>
                            <span style="font-size:0.72rem; color:var(--color-muted); display:block; margin-bottom:2px;">Dead Wt (g)</span>
                            <input type="number" step="1" min="0" id="modal-mb-weight" class="form-control" style="width:100%; padding:7px 8px; font-size:0.85rem; border-radius:6px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text);" placeholder="grams" oninput="updateManualModalCalculations()">
                        </div>
                    </div>
                </div>

                {{-- Calculated Weights Pill & Shipping Cost --}}
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                    <div style="background:var(--color-surface-alt, rgba(0,0,0,0.02)); border:1px solid var(--color-border); border-radius:8px; padding:8px 12px; display:flex; justify-content:space-around; align-items:center;">
                        <div>
                            <div style="color:var(--color-muted); font-size:0.70rem;">Dead Wt:</div>
                            <div style="font-weight:700; color:var(--color-text); font-family:'IBM Plex Mono',monospace; font-size:0.82rem;" id="modal-mb-calc-dead">0kg</div>
                        </div>
                        <div style="height:24px; width:1px; background:var(--color-border);"></div>
                        <div>
                            <div style="color:var(--color-muted); font-size:0.70rem;">Volumetric Wt:</div>
                            <div style="font-weight:700; color:var(--color-text); font-family:'IBM Plex Mono',monospace; font-size:0.82rem;" id="modal-mb-calc-vol">0kg</div>
                        </div>
                    </div>
                    <div>
                        <label style="display:block; font-size:0.82rem; font-weight:600; color:var(--color-text); margin-bottom:4px;">
                            Shipping Cost (₹)
                        </label>
                        <input type="number" step="0.01" min="0" id="modal-mb-cost" class="form-control" style="width:100%; padding:7px 10px; font-size:0.85rem; border-radius:6px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text);" placeholder="0.00">
                    </div>
                </div>

                {{-- Remarks --}}
                <div>
                    <label style="display:block; font-size:0.82rem; font-weight:600; color:var(--color-text); margin-bottom:4px;">
                        Remarks / Booking Note
                    </label>
                    <input type="text" id="modal-mb-remarks" class="form-control" style="width:100%; padding:7px 10px; font-size:0.85rem; border-radius:6px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text);" placeholder="e.g. Dispatched via offline counter / special air cargo">
                </div>
            </div>

            {{-- Error banner --}}
            <div id="modal-mb-error" style="display:none; background:rgba(239,68,68,0.1); border:1px solid rgba(239,68,68,0.3); border-radius:6px; padding:8px 12px; margin-bottom:14px; font-size:0.80rem; color:#dc2626;"></div>

            {{-- Actions --}}
            <div style="display:flex; justify-content:flex-end; gap:10px; border-top:1px solid var(--color-border); padding-top:14px;">
                <button type="button" class="btn" onclick="closeManualBookingModal()" style="padding:7px 16px; font-size:0.85rem;">Cancel</button>
                <button type="button" class="btn btn-primary" id="modal-mb-save-btn" onclick="submitManualBooking()" style="padding:7px 18px; font-size:0.85rem; display:inline-flex; align-items:center; gap:6px;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                    <span id="modal-mb-save-text">Save Booking</span>
                </button>
            </div>
        </div>
    </div>

    {{-- ── Order Notes Modal ────────────────────────────── --}}
    <div id="modal-order-notes" style="
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(15, 23, 42, 0.55);
        backdrop-filter: blur(5px);
        -webkit-backdrop-filter: blur(5px);
        z-index: 99999;
        align-items: center;
        justify-content: center;
        opacity: 0;
        transition: opacity 180ms ease;
    ">
        <div class="order-notes-card" style="
            background: var(--color-surface);
            border: 1px solid var(--color-border);
            border-radius: 16px;
            box-shadow: 0 20px 50px rgba(15, 23, 42, 0.25);
            width: 100%;
            max-width: 480px;
            padding: 22px;
            transform: scale(0.95);
            transition: transform 180ms cubic-bezier(0.34, 1.56, 0.64, 1);
            position: relative;
            max-height: 88vh;
            display: flex;
            flex-direction: column;
            box-sizing: border-box;
        ">
            {{-- Header --}}
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; border-bottom:1px solid var(--color-border); padding-bottom:12px;">
                <div>
                    <h3 style="font-size:1.05rem; font-weight:700; color:var(--color-text); margin:0; display:flex; align-items:center; gap:8px;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:var(--color-brand);"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
                        Order Notes & Updates
                    </h3>
                    <div style="font-size:0.78rem; color:var(--color-muted); margin-top:2px;">
                        Order: <strong id="modal-notes-ordernum" style="font-family:'IBM Plex Mono',monospace; color:var(--color-text);">—</strong>
                    </div>
                </div>
                <button type="button" onclick="closeOrderNotesModal()" style="background:none; border:none; color:var(--color-muted); cursor:pointer; padding:6px; border-radius:6px; display:inline-flex; align-items:center; justify-content:center; transition:background 120ms ease;" onmouseover="this.style.background='var(--color-surface-hover, rgba(0,0,0,0.05))'" onmouseout="this.style.background='none'" title="Close">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>

            <input type="hidden" id="modal-notes-order-id" value="">

            {{-- Notes List Container --}}
            <div id="modal-notes-list" style="
                flex: 1;
                max-height: 280px;
                min-height: 120px;
                overflow-y: auto;
                padding-right: 4px;
                margin-bottom: 14px;
                display: flex;
                flex-direction: column;
                gap: 10px;
            ">
                {{-- Loaded via AJAX --}}
            </div>

            {{-- New Note Input Section --}}
            <div style="border-top:1px solid var(--color-border); padding-top:12px;">
                <div style="margin-bottom:6px;">
                    <label for="modal-notes-input" style="display:block; font-size:0.78rem; font-weight:600; color:var(--color-text); margin-bottom:4px;">
                        Add Note / Shipment Update
                    </label>
                    <div style="display:flex; gap:8px; align-items:center;">
                        <input type="text" id="modal-notes-input" class="form-control" style="flex:1; height:32px; padding:0 10px; font-size:0.82rem; border-radius:6px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text); box-sizing:border-box;" placeholder="Type shipment update, remarks, or notes..." onkeydown="if(event.key === 'Enter'){ event.preventDefault(); submitOrderNote(); }">
                        <button type="button" class="btn btn-primary" id="modal-notes-save-btn" onclick="submitOrderNote()" style="height:32px; padding:0 14px; font-size:0.80rem; display:inline-flex; align-items:center; gap:5px; white-space:nowrap; border-radius:6px;">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>
                            <span id="modal-notes-save-text">Save Note</span>
                        </button>
                    </div>
                </div>
                <div id="modal-notes-error" style="display:none; background:rgba(239,68,68,0.08); border:1px solid rgba(239,68,68,0.25); border-radius:6px; padding:5px 8px; margin-top:6px; font-size:0.75rem; color:#dc2626;"></div>
                <div style="font-size:0.70rem; color:var(--color-muted); margin-top:3px;">Press Enter or click Save Note to record update</div>
            </div>
        </div>
    </div>

    {{-- ── Order List ───────────────────────────────────── --}}
    <div class="section-head" style="align-items: center; gap: 12px; flex-wrap: wrap;">
        <div>
            <h2>Order List</h2>
            <p>{{ $orders->total() }} records found</p>
        </div>
        <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap; margin-left:auto;">
            <div id="delivered-plants-badge"
                 style="display:inline-flex; align-items:center; gap:7px; padding:5px 11px; border-radius:8px; background:var(--color-surface); border:1.5px solid var(--color-border); box-shadow:0 1px 2px rgba(15,23,42,0.04);">
                <span style="display:inline-flex; align-items:center; justify-content:center; width:20px; height:20px; border-radius:5px; background:rgba(16,185,129,0.12); color:#059669; flex-shrink:0;">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/></svg>
                </span>
                <span style="font-size:0.74rem; font-weight:700; color:var(--color-muted); text-transform:uppercase; letter-spacing:0.03em; white-space:nowrap;">Delivered Plants</span>
                <strong id="delivered-plants-count" style="font-family:'IBM Plex Mono',monospace; font-size:0.88rem; font-weight:700; color:#059669;">{{ number_format((int) ($deliveredPlantsCount ?? 0)) }}</strong>
            </div>
        </div>
    </div>

    {{-- Bulk action form wraps the table --}}
    <form method="POST" action="{{ route('orders.bulk-action') }}" id="bulk-form">
        @csrf
        <input type="hidden" name="bulk_action" id="bulk-action-input" value="">

        <div class="card table-wrap">
            <table id="orders-table">
                <colgroup>
                    <col style="width: 3%;">
                    <col style="width: 12%;">
                    <col style="width: 13%;">
                    <col style="width: 12%;">
                    <col style="width: 9%;">
                    <col style="width: 11%;">
                    <col style="width: 16%;">
                    <col style="width: 6%;">
                    <col style="width: 14%;">
                    <col style="width: 4%;">
                </colgroup>
                <thead>
                <tr>
                    <th style="text-align:center;">
                        <input type="checkbox" class="order-cb" id="select-all" title="Select all on this page">
                    </th>
                    <th>Order</th>
                    <th>Customer</th>
                    <th>Address</th>
                    <th style="position: relative;">
                        {{-- Integrated Dropdown Column Header for Zone --}}
                        <div style="position: relative; display: inline-block;">
                            <button type="button" id="zone-filter-btn" onclick="toggleZoneFilterDropdown(event)" style="background: transparent; border: none; padding: 0; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; color: {{ !empty($selectedZones) ? 'var(--color-brand)' : 'var(--color-muted)' }}; cursor: pointer; display: inline-flex; align-items: center; gap: 4px; font-family: inherit;">
                                <span>ZONE</span>
                                <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg>
                            </button>

                            <div id="zone-filter-menu" style="display: none; position: absolute; left: 0; top: 100%; margin-top: 6px; background: var(--color-surface); border: 1px solid var(--color-border); border-radius: 8px; box-shadow: 0 8px 20px rgba(0,0,0,0.15); padding: 10px; z-index: 1000; min-width: 170px; text-transform: none; font-weight: normal; text-align: left;">
                                <div style="font-size: 0.72rem; font-weight: 700; color: var(--color-muted); letter-spacing: 0.03em; text-transform: uppercase; margin-bottom: 6px; padding-bottom: 3px; border-bottom: 1px solid var(--color-border); display: flex; justify-content: space-between; align-items: center;">
                                    <span>FILTER ZONES</span>
                                    <span style="cursor: pointer; color: var(--color-brand); font-size: 0.70rem; font-weight: 600;" onclick="clearZoneFilter()">Reset</span>
                                </div>
                                <label style="display: flex; align-items: center; gap: 6px; font-size: 0.81rem; padding: 3px 0; cursor: pointer; color: var(--color-text);">
                                    <input type="checkbox" id="header-select-all-zones" onchange="toggleAllHeaderZones(this.checked)" {{ (count($availableZones ?? []) > 0 && count($selectedZones) === count($availableZones ?? [])) ? 'checked' : '' }} style="accent-color: var(--color-brand); width: 13px; height: 13px; cursor: pointer;">
                                    <strong>Select All</strong>
                                </label>
                                <div style="height: 1px; background: var(--color-border); margin: 4px 0;"></div>
                                <div style="max-height: 180px; overflow-y: auto; display: flex; flex-direction: column; gap: 2px;">
                                    @foreach(($availableZones ?? []) as $z)
                                        @php
                                            $isZChecked = in_array((string)$z, $selectedZones, true);
                                        @endphp
                                        <label style="display: flex; align-items: center; gap: 6px; font-size: 0.81rem; padding: 2px 0; cursor: pointer; color: var(--color-text);">
                                            <input type="checkbox" class="zone-filter-item" value="{{ $z }}" {{ $isZChecked ? 'checked' : '' }} onchange="onHeaderZoneFilterChange()" style="accent-color: var(--color-brand); width: 13px; height: 13px; cursor: pointer;">
                                            <span>{{ $z }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                <div style="margin-top: 8px; border-top: 1px solid var(--color-border); display: flex; justify-content: flex-end; gap: 6px; padding-top: 6px;">
                                    <button type="button" class="btn btn-primary" onclick="applyZoneFilter()" style="padding: 3px 10px; font-size: 0.75rem; border-radius: 4px;">Apply</button>
                                </div>
                            </div>
                        </div>
                    </th>
                    <th style="position: relative;">
                        {{-- Integrated Dropdown Column Header for Label Status --}}
                        <div style="position: relative; display: inline-block;">
                            <button type="button" id="label-filter-btn" onclick="toggleLabelFilterDropdown(event)" style="background: transparent; border: none; padding: 0; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; color: {{ !empty($selectedLabels) ? 'var(--color-brand)' : 'var(--color-muted)' }}; cursor: pointer; display: inline-flex; align-items: center; gap: 4px; font-family: inherit;">
                                <span>LABEL STATUS</span>
                                <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg>
                            </button>

                            <div id="label-filter-menu" style="display: none; position: absolute; left: 0; top: 100%; margin-top: 6px; background: var(--color-surface); border: 1px solid var(--color-border); border-radius: 8px; box-shadow: 0 8px 20px rgba(0,0,0,0.15); padding: 10px; z-index: 1000; min-width: 200px; text-transform: none; font-weight: normal; text-align: left;">
                                <div style="font-size: 0.72rem; font-weight: 700; color: var(--color-muted); letter-spacing: 0.03em; text-transform: uppercase; margin-bottom: 6px; padding-bottom: 3px; border-bottom: 1px solid var(--color-border); display: flex; justify-content: space-between; align-items: center;">
                                    <span>FILTER LABELS</span>
                                    <span style="cursor: pointer; color: var(--color-brand); font-size: 0.70rem; font-weight: 600;" onclick="clearLabelFilter()">Reset</span>
                                </div>
                                @php
                                    $availableLabels = [
                                        'not_printed' => 'Not Printed',
                                        'generated'   => 'Generated',
                                        'downloaded'  => 'Downloaded',
                                        'printed'     => 'Printed',
                                    ];
                                @endphp
                                <label style="display: flex; align-items: center; justify-content: space-between; gap: 8px; font-size: 0.81rem; padding: 3px 0; cursor: pointer; color: var(--color-text);">
                                    <span style="display: inline-flex; align-items: center; gap: 6px;">
                                        <input type="checkbox" id="header-select-all-labels" onchange="toggleAllHeaderLabels(this.checked)" {{ (count($selectedLabels) === count($availableLabels)) ? 'checked' : '' }} style="accent-color: var(--color-brand); width: 13px; height: 13px; cursor: pointer;">
                                        <strong>Select All</strong>
                                    </span>
                                    <span style="font-size: 0.70rem; font-weight: 700; color: var(--color-muted); background: var(--color-surface-alt, rgba(0,0,0,0.05)); padding: 1px 6px; border-radius: 9999px;">{{ $totalOrderCount ?? 0 }}</span>
                                </label>
                                <div style="height: 1px; background: var(--color-border); margin: 4px 0;"></div>
                                <div style="max-height: 180px; overflow-y: auto; display: flex; flex-direction: column; gap: 2px;">
                                    @foreach($availableLabels as $lblVal => $lblText)
                                        @php
                                            $isLChecked = in_array((string)$lblVal, $selectedLabels, true);
                                            $lblCount = $labelStatusCounts[$lblVal] ?? 0;
                                        @endphp
                                        <label style="display: flex; align-items: center; justify-content: space-between; gap: 8px; font-size: 0.81rem; padding: 2px 0; cursor: pointer; color: var(--color-text);">
                                            <span style="display: inline-flex; align-items: center; gap: 6px;">
                                                <input type="checkbox" class="label-filter-item" value="{{ $lblVal }}" {{ $isLChecked ? 'checked' : '' }} onchange="onHeaderLabelFilterChange()" style="accent-color: var(--color-brand); width: 13px; height: 13px; cursor: pointer;">
                                                <span>{{ $lblText }}</span>
                                            </span>
                                            <span style="font-size: 0.70rem; font-weight: 600; color: var(--color-muted); background: var(--color-surface-alt, rgba(0,0,0,0.05)); padding: 1px 6px; border-radius: 9999px;">{{ $lblCount }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                <div style="margin-top: 8px; border-top: 1px solid var(--color-border); display: flex; justify-content: flex-end; gap: 6px; padding-top: 6px;">
                                    <button type="button" class="btn btn-primary" onclick="applyLabelFilter()" style="padding: 3px 10px; font-size: 0.75rem; border-radius: 4px;">Apply</button>
                                </div>
                            </div>
                        </div>
                    </th>
                    <th style="position: relative;">
                        {{-- Integrated Dropdown Column Header for Shipping Status --}}
                        <div style="position: relative; display: inline-block;">
                            <button type="button" id="shipment-filter-btn" onclick="toggleShipmentFilterDropdown(event)" style="background: transparent; border: none; padding: 0; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; color: {{ !empty($selectedShipments) ? 'var(--color-brand)' : 'var(--color-muted)' }}; cursor: pointer; display: inline-flex; align-items: center; gap: 4px; font-family: inherit;">
                                <span>SHIPPING STATUS</span>
                                <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg>
                            </button>

                            <div id="shipment-filter-menu" style="display: none; position: absolute; left: 0; top: 100%; margin-top: 6px; background: var(--color-surface); border: 1px solid var(--color-border); border-radius: 8px; box-shadow: 0 8px 20px rgba(0,0,0,0.15); padding: 10px; z-index: 1000; min-width: 230px; text-transform: none; font-weight: normal; text-align: left;">
                                <div style="font-size: 0.72rem; font-weight: 700; color: var(--color-muted); letter-spacing: 0.03em; text-transform: uppercase; margin-bottom: 6px; padding-bottom: 3px; border-bottom: 1px solid var(--color-border); display: flex; justify-content: space-between; align-items: center;">
                                    <span>FILTER SHIPMENTS</span>
                                    <span style="cursor: pointer; color: var(--color-brand); font-size: 0.70rem; font-weight: 600;" onclick="clearShipmentFilter()">Reset</span>
                                </div>
                                @php
                                    $availableShipmentStatuses = [
                                        'not_booked'  => 'Pending',
                                        'booked'      => 'Booked',
                                        'manifested'  => 'Manifested',
                                        'in_transit'  => 'In Transit',
                                        'ofd'         => 'Out for Delivery',
                                        'delivered'   => 'Delivered',
                                        'ndr'         => 'NDR',
                                        'rto'         => 'RTO',
                                        'cancelled'   => 'Cancelled',
                                        'no_movement' => 'No Movement',
                                    ];
                                @endphp
                                <label style="display: flex; align-items: center; justify-content: space-between; gap: 8px; font-size: 0.81rem; padding: 3px 0; cursor: pointer; color: var(--color-text);">
                                    <span style="display: inline-flex; align-items: center; gap: 6px;">
                                        <input type="checkbox" id="header-select-all-shipments" onchange="toggleAllHeaderShipments(this.checked)" {{ (count($selectedShipments) === count($availableShipmentStatuses)) ? 'checked' : '' }} style="accent-color: var(--color-brand); width: 13px; height: 13px; cursor: pointer;">
                                        <strong>Select All</strong>
                                    </span>
                                    <span style="font-size: 0.70rem; font-weight: 700; color: var(--color-muted); background: var(--color-surface-alt, rgba(0,0,0,0.05)); padding: 1px 6px; border-radius: 9999px;">{{ $totalOrderCount ?? 0 }}</span>
                                </label>
                                <div style="height: 1px; background: var(--color-border); margin: 4px 0;"></div>
                                <div style="max-height: 220px; overflow-y: auto; display: flex; flex-direction: column; gap: 2px;">
                                    @foreach($availableShipmentStatuses as $stVal => $stText)
                                        @php
                                            $isSChecked = in_array((string)$stVal, $selectedShipments, true);
                                            $stCount = $shipmentStatusCounts[$stVal] ?? 0;
                                        @endphp
                                        <label style="display: flex; align-items: center; justify-content: space-between; gap: 8px; font-size: 0.81rem; padding: 2px 0; cursor: pointer; color: var(--color-text);">
                                            <span style="display: inline-flex; align-items: center; gap: 6px;">
                                                <input type="checkbox" class="shipment-filter-item" value="{{ $stVal }}" {{ $isSChecked ? 'checked' : '' }} onchange="onHeaderShipmentFilterChange()" style="accent-color: var(--color-brand); width: 13px; height: 13px; cursor: pointer;">
                                                <span>{{ $stText }}</span>
                                            </span>
                                            <span style="font-size: 0.70rem; font-weight: 600; color: var(--color-muted); background: var(--color-surface-alt, rgba(0,0,0,0.05)); padding: 1px 6px; border-radius: 9999px;">{{ $stCount }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                <div style="margin-top: 8px; border-top: 1px solid var(--color-border); display: flex; justify-content: flex-end; gap: 6px; padding-top: 6px;">
                                    <button type="button" class="btn btn-primary" onclick="applyShipmentFilter()" style="padding: 3px 10px; font-size: 0.75rem; border-radius: 4px;">Apply</button>
                                </div>
                            </div>
                        </div>
                    </th>
                    <th>Age</th>
                    <th>Dimensions & Weight</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                @forelse ($orders as $order)
                    @php
                        $normalizedStatus = strtolower((string)($order->shipment_status ?? ''));
                        $pkgCls = match($normalizedStatus) {
                            'packed', 'manifested', 'delivered' => 'badge-success',
                            'shipped', 'booked', 'in_transit', 'ofd' => 'badge-info',
                            'rto', 'cancelled', 'ndr'           => 'badge-danger',
                            default                             => 'badge-warning',
                        };
                    @endphp
                    <tr id="order-row-{{ $order->id }}" data-id="{{ $order->id }}">
                        <td style="text-align:center;">
                            <input type="checkbox" class="order-cb row-cb" name="ids[]" value="{{ $order->id }}" data-printing-status="{{ $order->printing_status }}" data-shipment-status="{{ $order->shipment_status }}" data-rto-decision="{{ $order->rto_decision }}">
                        </td>
                        <td>
                            <div style="max-width:100%; overflow:hidden;">
                                <a href="{{ route('orders.show', [$order, 'from' => 'orders']) }}" style="color:var(--color-text); text-decoration:none; display:block; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;" onmouseover="this.style.color='var(--color-brand)'" onmouseout="this.style.color='var(--color-text)'" title="{{ $order->order_number }}">
                                    <strong style="font-family:'IBM Plex Mono',monospace; font-size:.80rem; font-weight:700;">{{ $order->order_number }}</strong>
                                </a>
                                <div class="muted" style="font-size:.70rem; line-height:1.1; margin-top:1px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;" title="{{ optional($order->project)->name ?? '—' }}">{{ optional($order->project)->name ?? '—' }}</div>
                            </div>
                        </td>
                        <td>
                            <div style="font-size:0.80rem; font-weight:700; line-height:1.2; color:var(--color-text); white-space:nowrap; max-width:100%; overflow:hidden; text-overflow:ellipsis;" title="{{ $order->customer_name }}">{{ $order->customer_name }}</div>
                            <div class="muted" style="font-size:.70rem; line-height:1.1; margin-top:1px; white-space:nowrap; max-width:100%; overflow:hidden; text-overflow:ellipsis;">{{ $order->customer_phone ?: 'No phone' }}</div>
                            @if($order->alternate_phone)
                                <div class="muted" style="font-size:.67rem; line-height:1; margin-top:1px; white-space:nowrap; max-width:100%; overflow:hidden; text-overflow:ellipsis;">Alt: {{ $order->alternate_phone }}</div>
                            @endif
                        </td>
                        <td>
                            <div style="max-width:100%; overflow:hidden;" title="{{ $order->formatted_shipping_address ?: $order->shipping_address }}">
                                <div style="font-size:0.80rem; font-weight:700; line-height:1.2; color:var(--color-text); white-space:nowrap; max-width:100%; overflow:hidden; text-overflow:ellipsis;">{{ $order->extracted_city }}</div>
                                <div style="font-size:0.70rem; color:var(--color-text-muted); line-height:1.1; margin-top:1px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">{{ $order->extracted_pincode }}</div>
                            </div>
                        </td>
                        <td>
                            @php
                                $orderZone = $order->zone ?: ($order->extracted_zone ?: '—');
                                $orderState = $order->state ?: $order->extracted_state;
                                $displayState = ($orderState && $orderState !== 'Unknown') ? $orderState : '—';
                            @endphp
                            <div style="font-size:0.80rem; font-weight:600; color:var(--color-text); line-height:1.2; white-space:nowrap; max-width:100%; overflow:hidden; text-overflow:ellipsis;">
                                {{ $orderZone }}
                            </div>
                            <div class="muted" style="font-size:0.70rem; line-height:1.1; margin-top:1px; white-space:nowrap; max-width:100%; overflow:hidden; text-overflow:ellipsis;" title="{{ $displayState }}">
                                {{ $displayState }}
                            </div>
                        </td>
                        <td>
                            @if($order->printing_status === 'printed')
                                <span class="badge badge-success" style="font-size:0.80rem; font-weight:700; padding:2px 7px;">Printed</span>
                            @elseif($order->printing_status === 'downloaded')
                                <span class="badge" style="background:rgba(99,102,241,0.15); color:#6366f1; border:1px solid rgba(99,102,241,0.3); font-size:0.80rem; font-weight:700; padding:2px 7px;">Downloaded</span>
                            @elseif($order->printing_status === 'generated')
                                <span class="badge badge-info" style="font-size:0.80rem; font-weight:700; padding:2px 7px;">Generated</span>
                            @else
                                <span class="badge badge-warning" style="font-size:0.80rem; font-weight:700; padding:2px 7px;">Not Printed</span>
                            @endif
                        </td>
                        <td>
                            @if ($order->shipment_status === 'cancelled')
                                <div style="font-weight:700; text-transform:uppercase; font-size:0.80rem; color:#EF4444; margin-bottom:1px; letter-spacing:0.3px;">
                                    CANCELLED
                                </div>
                                <div class="shipment-suggestion" data-order-id="{{ $order->id }}" style="font-size:0.70rem; line-height:1.1; color:var(--color-muted);">
                                    —
                                </div>
                            @elseif (!in_array($order->shipment_status, ['not_booked', 'cancelled'], true) && ($order->awb_number || ($order->latest_shipment_log?->tracking_number && !in_array($order->latest_shipment_log?->shipment_status, ['cancelled', 'lost'], true))))
                                @php
                                    $normalizedStatus = strtolower((string)($order->shipment_status ?? ''));
                                    $statusColor = match($normalizedStatus) {
                                        'packed', 'manifested', 'delivered' => '#10B981',
                                        'shipped', 'booked', 'in_transit'   => '#3B82F6',
                                        'ofd'                               => '#8B5CF6',
                                        'ndr'                               => '#EC4899',
                                        'ready_for_packing', 'not_booked'   => '#F59E0B',
                                        'rto', 'rto_delivered', 'cancelled' => '#EF4444',
                                        default                             => '#6B7280'
                                    };
                                    $displayStatusText = match($normalizedStatus) {
                                        'ofd' => 'OUT FOR DELIVERY',
                                        'ndr' => 'NON-DELIVERY REPORT',
                                        'rto_delivered' => 'RTO DELIVERED',
                                        'rto' => ($order->isRtoDelivered() ? 'RTO DELIVERED' : 'RTO'),
                                        default => strtoupper(str_replace('_', ' ', (string)$order->shipment_status))
                                    };
                                    $awb = $order->awb_number ?: $order->latest_shipment_log?->tracking_number;
                                    $courierName = $order->courier_name ?: $order->latest_shipment_log?->courier_name;
                                @endphp
                                <div style="display:flex; align-items:center; gap:5px; flex-wrap:wrap;">
                                    <div style="font-weight:700; font-size:0.80rem; color:{{ $statusColor }}; margin-bottom:1px; letter-spacing:0.3px;">
                                        {{ $displayStatusText }}
                                    </div>
                                </div>
                                <div style="font-size:0.70rem; line-height:1.1; margin-top:1px;">
                                    @if($courierName)
                                        <span class="muted" style="font-weight:500;">{{ $courierName }}</span> · 
                                    @endif
                                    <a href="{{ $order->tracking_url }}" target="_blank" rel="noopener noreferrer" onclick="copyAwbToClipboard('{{ $awb }}')" style="font-family:'IBM Plex Mono',monospace; font-weight:600; text-decoration:underline; color:var(--color-brand);" title="Track Order & Copy AWB">
                                        {{ $awb }}
                                    </a>
                                    @if($awb)
                                        <button type="button"
                                                class="btn-copy-awb"
                                                data-awb="{{ $awb }}"
                                                onclick="copyAwbFromRow(this, event)"
                                                title="Copy AWB"
                                                aria-label="Copy AWB {{ $awb }}">
                                            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                                        </button>
                                    @endif
                                    @if($order->current_location)
                                        <div class="muted" style="font-size:0.65rem; line-height:1.15; margin-top:2px; white-space:nowrap; max-width:100%; overflow:hidden; text-overflow:ellipsis;" title="Current Location / Hub: {{ $order->current_location }}">
                                            📍 {{ $order->current_location }}
                                        </div>
                                    @endif
                                </div>
                            @else
                                @php
                                    $isLostShipment = $order->hasLostShipment() || strtolower((string)($order->shipment_status ?? '')) === 'lost';
                                @endphp
                                <div @if(!$isLostShipment && $order->rto_decision !== 'closed') class="shipment-suggestion" data-order-id="{{ $order->id }}" @endif style="font-size:0.70rem; line-height:1.2;">
                                    @if($isLostShipment)
                                        <div style="font-weight:700; font-size:0.80rem; color:#EF4444; margin-bottom:1px; line-height:1.2; letter-spacing:0.3px;">
                                            Lost shipment
                                        </div>
                                    @elseif($order->rto_decision === 'closed')
                                        <div style="font-size:0.75rem; color:var(--color-muted); line-height:1.1;">
                                            —
                                        </div>
                                    @else
                                        <button type="button" onclick="getSingleSuggestion({{ $order->id }}, this)" style="background:none; border:none; color:var(--color-brand); font-size:0.80rem; font-weight:700; text-decoration:underline; cursor:pointer; padding:0; line-height:1.2;">Get Suggestion</button>
                                    @endif
                                    @php
                                        $targetDate = $order->effective_target_date;
                                    @endphp
                                    @if($targetDate)
                                        @php
                                            $occ = $order->occasion_context;
                                            $dispatchStatus = $order->target_dispatch_status;
                                            $targetBadgeStyle = match($dispatchStatus) {
                                                'overdue'   => 'background:var(--color-danger-soft); color:var(--color-danger); border:1px solid rgba(179,38,30,0.25);',
                                                'due_today' => 'background:var(--color-warning-soft); color:var(--color-warning); border:1px solid rgba(138,91,0,0.25);',
                                                'upcoming'  => 'background:var(--color-brand-soft); color:var(--color-brand-strong); border:1px solid rgba(47,109,79,0.25);',
                                                default     => 'background:var(--color-brand-soft); color:var(--color-brand-strong); border:1px solid rgba(47,109,79,0.25);',
                                            };
                                            $statusPrefix = match($dispatchStatus) {
                                                'overdue'   => 'Overdue: ',
                                                'due_today' => '⚡ Ship Today: ',
                                                default     => '',
                                            };
                                        @endphp
                                        <div class="dob-alert-badge" style="margin-top:2px;">
                                            <span style="display:inline-flex; align-items:center; gap:3px; font-size:0.67rem; font-weight:700; padding:1px 5px; border-radius:3px; {{ $targetBadgeStyle }}" title="{{ $occ['label'] }}: {{ $targetDate->format('d M Y') }} | Target dispatch: {{ $order->ship_by_date?->format('d M Y') }} (6 days before)">
                                                {{ $occ['icon'] }} {{ $statusPrefix }}{{ $targetDate->format('d M') }} (Ship: {{ $order->ship_by_date?->format('d M') }})
                                            </span>
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </td>
                        <td>
                            @php
                                $age = $order->shipment_age_days;
                                $normStatus = strtolower((string)($order->shipment_status ?? ''));
                                $isStuck = $order->is_stuck && in_array($normStatus, ['in_transit', 'ofd', 'ndr', 'shipped']);
                                $stuckTooltip = '⚠️ Stuck Reason: ' . ($order->stuck_reason ?: 'Stuck / No Movement') . ($order->current_location ? ' | Location: ' . $order->current_location : '');
                            @endphp
                            <div style="display:inline-flex; align-items:center; gap:4px;">
                                
                                @if($age !== null)
                                    <div style="font-family:'IBM Plex Mono',monospace; font-size:0.80rem; font-weight:700; color:var(--color-text); line-height:1.2;">
                                        {{ $age === 0 ? 'Today' : $age . ' ' . Str::plural('Day', $age) }}
                                    </div>
                                @else
                                    <div style="font-family:'IBM Plex Mono',monospace; font-size:0.80rem; font-weight:700; color:var(--color-muted);">—</div>
                                @endif
                                @if($isStuck)
                                    <span style="cursor:help; font-size:0.80rem; line-height:1; display:inline-flex; align-items:center;" title="{{ $stuckTooltip }}">
                                        🚨
                                    </span>
                                @endif
                            </div>
                        </td>
                        <td>
                            @php
                                $isBooked = !empty($order->awb_number) && $order->shipment_status !== 'cancelled';
                                $l = floatval($order->length);
                                $w = floatval($order->width);
                                $h = floatval($order->height);
                                $rawWeight = floatval($order->weight);
                                
                                // Dead weight (kg)
                                $deadWtKg = $rawWeight > 0 ? ($rawWeight / 1000) : 0;
                                $deadWtFormatted = $deadWtKg > 0 ? (rtrim(rtrim(number_format($deadWtKg, 2), '0'), '.') . 'kg') : '0kg';
                                
                                // Volumetric weight (kg) = (L * W * H) / 5000
                                $volumetricKg = ($l > 0 && $w > 0 && $h > 0) ? (($l * $w * $h) / 5000) : 0;
                                $volFormatted = $volumetricKg > 0 ? (rtrim(rtrim(number_format($volumetricKg, 2), '0'), '.') . 'kg') : '0kg';
                            @endphp
                            <div class="dimensions-cell" id="dim-cell-{{ $order->id }}">
                                <div class="dim-values">
                                    <div class="dim-text-dims" style="font-weight:600; color:var(--color-text);">
                                        {{ $l }} x {{ $w }} x {{ $h }} (cm)
                                    </div>
                                    <div class="dim-text-dead" style="color:var(--color-text-muted, #64748b); font-size:0.73rem;">
                                        Weight: <span class="val" style="color:var(--color-text); font-weight:600;">{{ $deadWtFormatted }}</span>
                                    </div>
                                    <div class="dim-text-vol" style="color:var(--color-text-muted, #64748b); font-size:0.73rem;">
                                        Volumetric: <span class="val" style="color:var(--color-text); font-weight:600;">{{ $volFormatted }}</span>
                                    </div>
                                </div>
                                @if (!$isBooked)
                                    <div>
                                        <button type="button" 
                                                class="btn-edit-dimensions" 
                                                id="dim-btn-{{ $order->id }}"
                                                data-order-id="{{ $order->id }}"
                                                data-length="{{ $l }}"
                                                data-width="{{ $w }}"
                                                data-height="{{ $h }}"
                                                data-weight="{{ $rawWeight }}"
                                                data-ordernum="{{ $order->order_number }}"
                                                onclick="openEditDimensionsModal({{ $order->id }}, event)"
                                                title="Edit Dimensions">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M17 3a2.828 2.828 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z"></path>
                                            </svg>
                                        </button>
                                    </div>
                                @endif
                            </div>
                        </td>
                        <td style="text-align:right; vertical-align:middle;">
                            <div style="display:inline-flex; flex-direction:column; align-items:flex-end; gap:4px;">
                                @php
                                    $nCnt = (int) ($order->order_notes_count ?? 0);
                                @endphp
                                <button type="button"
                                        class="btn btn-icon btn-order-note"
                                        id="order-note-btn-{{ $order->id }}"
                                        data-order-id="{{ $order->id }}"
                                        data-order-number="{{ $order->order_number }}"
                                        onclick="openOrderNotesModal({{ $order->id }}, '{{ $order->order_number }}', event)"
                                        title="{{ $nCnt > 0 ? $nCnt . ' ' . Str::plural('note', $nCnt) : 'Add / View Notes' }}"
                                        style="position:relative; padding:2px 5px; border-radius:4px; cursor:pointer; background:{{ $nCnt > 0 ? 'rgba(34, 197, 94, 0.12)' : 'var(--color-surface)' }}; border:1px solid {{ $nCnt > 0 ? 'rgba(34, 197, 94, 0.4)' : 'var(--color-border)' }}; color:{{ $nCnt > 0 ? '#15803d' : 'var(--color-text-muted, #64748b)' }}; line-height:1; font-size:0.70rem; height:22px; display:inline-flex; align-items:center; justify-content:center; gap:3px; transition:all 150ms ease;">
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                        <polyline points="14 2 14 8 20 8"></polyline>
                                        <line x1="16" y1="13" x2="8" y2="13"></line>
                                        <line x1="16" y1="17" x2="8" y2="17"></line>
                                        <polyline points="10 9 9 9 8 9"></polyline>
                                    </svg>
                                    <span class="order-note-count" id="order-note-count-{{ $order->id }}" style="{{ $nCnt > 0 ? 'display:inline-block;' : 'display:none;' }} font-size:0.65rem; font-weight:700; line-height:1;">{{ $nCnt }}</span>
                                </button>
                                <div class="options-dropdown" style="position:relative; display:inline-block;">
                                    <button type="button" class="btn btn-icon options-trigger" style="padding:2px 6px; font-weight:bold; border-radius:4px; cursor:pointer; background:var(--color-surface); border:1px solid var(--color-border); color:var(--color-text); line-height:1; font-size:0.70rem; height:22px;" onclick="toggleOptionsDropdown(event, {{ $order->id }})">
                                        •••
                                    </button>
                                <div id="options-menu-{{ $order->id }}" class="dropdown-menu" style="display:none; position:absolute; right:0; top:100%; margin-top:2px; background:var(--color-surface); border:1px solid var(--color-border); border-radius:6px; box-shadow:0 8px 16px rgba(0,0,0,0.1); z-index:100; min-width:145px; overflow:hidden; text-align:left;">
                                    {{-- view order details (always available) --}}
                                    <a class="dropdown-item" href="{{ route('orders.show', [$order, 'from' => 'orders']) }}" style="display:flex; align-items:center; gap:6px; padding:6px 10px; font-size:0.76rem; color:var(--color-text); text-decoration:none; transition:background 120ms ease;">
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                        View Details
                                    </a>

                                    @if (($order->shipment_status === 'not_booked' || $order->shipment_status === 'ready_for_packing' || $order->shipment_status === 'cancelled') && $order->rto_decision !== 'closed')
                                        {{-- create shipment --}}
                                        <a href="{{ route('orders.shipment.form', $order) }}" class="dropdown-item" style="display:flex; align-items:center; gap:6px; width:100%; text-align:left; border:none; background:none; padding:6px 10px; font-size:0.76rem; color:var(--color-text); cursor:pointer; text-decoration:none; transition:background 120ms ease;">
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13" rx="1"/><path d="M16 8h4l3 3v5h-7V8Z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                                            Create Shipment
                                        </a>
                                        {{-- manual booking --}}
                                        <button type="button" class="dropdown-item btn-manual-booking-action"
                                            id="manual-booking-btn-{{ $order->id }}"
                                            data-order-id="{{ $order->id }}"
                                            data-ordernum="{{ $order->order_number }}"
                                            data-customer="{{ e($order->customer_name) }}"
                                            data-city="{{ e($order->extracted_city ?: $order->city) }}"
                                            data-pincode="{{ e($order->extracted_pincode ?: $order->pincode) }}"
                                            data-length="{{ $l }}"
                                            data-width="{{ $w }}"
                                            data-height="{{ $h }}"
                                            data-weight="{{ $rawWeight }}"
                                            data-courier="{{ e($order->courier_name ?? '') }}"
                                            data-cost="{{ $order->shipping_cost ?? '' }}"
                                            data-tracking-url="{{ e($order->tracking_url !== '#' ? $order->tracking_url : '') }}"
                                            data-awb="{{ e($order->awb_number ?? '') }}"
                                            onclick="openManualBookingModal({{ $order->id }}, event)"
                                            style="display:flex; align-items:center; gap:6px; width:100%; text-align:left; border:none; background:none; padding:6px 10px; font-size:0.76rem; color:var(--color-text); cursor:pointer; transition:background 120ms ease;">
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                            </svg>
                                            Manual Booking
                                        </button>
                                    @elseif (in_array($order->shipment_status, ['booked', 'manifest_pending']))
                                        {{-- download label --}}
                                        <button type="button" class="dropdown-item" style="display:flex; align-items:center; gap:6px; width:100%; text-align:left; border:none; background:none; padding:6px 10px; font-size:0.76rem; color:var(--color-text); cursor:pointer; transition:background 120ms ease;" onclick="confirmDownloadLabels([{{ $order->id }}])">
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                                            Download Label
                                        </button>
                                        {{-- print label (if downloaded or printed) --}}
                                        @if ($order->printing_status === 'downloaded' || $order->printing_status === 'printed')
                                            <button type="button" class="dropdown-item" style="display:flex; align-items:center; gap:6px; width:100%; text-align:left; border:none; background:none; padding:6px 10px; font-size:0.76rem; color:var(--color-text); cursor:pointer; transition:background 120ms ease;" onclick="directPrintLabels([{{ $order->id }}])">
                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 14h12v8H6z"/></svg>
                                                Print Label
                                            </button>
                                        @endif
                                        {{-- manifest --}}
                                        @if ($order->shipment_status === 'booked')
                                            <button type="button" class="dropdown-item" style="display:flex; align-items:center; gap:6px; width:100%; text-align:left; border:none; background:none; padding:6px 10px; font-size:0.76rem; color:var(--color-text); cursor:pointer; transition:background 120ms ease;" onclick="manifestOrder({{ $order->id }}, '{{ route('manifest.order.manifest', $order) }}')">
                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
                                                Manifest
                                            </button>
                                        @endif
                                    @endif

                                    {{-- cancel shipment (only for booked, manifested, manifest_pending) --}}
                                    @if (in_array(strtolower((string)$order->shipment_status), ['booked', 'manifested', 'manifest_pending']))
                                        <button type="button" class="dropdown-item" style="display:flex; align-items:center; gap:6px; width:100%; text-align:left; border:none; background:none; padding:6px 10px; font-size:0.76rem; color:var(--color-text); cursor:pointer; transition:background 120ms ease;" onclick="cancelBooking({{ $order->id }}, '{{ route('manifest.order.cancel-booking', $order) }}')">
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                                            Cancel Shipment
                                        </button>
                                    @endif

                                    {{-- manual mark RTO delivered (only for RTO in-transit orders) --}}
                                    @if (strtolower((string)$order->shipment_status) === 'rto' && !$order->isRtoDelivered() && $order->rto_decision !== 'closed')
                                        <button type="button" class="dropdown-item btn-mark-rto-delivered" style="display:flex; align-items:center; gap:6px; width:100%; text-align:left; border:none; background:none; padding:6px 10px; font-size:0.76rem; color:#047857; font-weight:600; cursor:pointer; transition:background 120ms ease;" onclick="markRtoDeliveredOrder({{ $order->id }}, @js($order->order_number))">
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                                            Mark RTO Delivered
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10"><div class="empty">No orders found. Try adjusting your filters.</div></td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </form>

    {{-- Hidden standalone delete form (outside bulk-form to avoid nesting) --}}
    <form method="POST" id="delete-single-form" style="display:none;">
        @csrf
        @method('DELETE')
    </form>

    {{-- Hidden standalone cancel booking form --}}
    <form method="POST" id="cancel-booking-single-form" style="display:none;">
        @csrf
        <input type="hidden" name="reason" id="cancel-booking-reason">
    </form>

    {{-- Hidden standalone manifest form --}}
    <form method="POST" id="manifest-single-form" style="display:none;">
        @csrf
    </form>

    {{-- Hidden standalone mark RTO delivered form --}}
    <form method="POST" id="mark-rto-delivered-single-form" style="display:none;">
        @csrf
    </form>

    {{-- Hidden label-sheet form (opens in new tab) --}}
    <form method="POST" action="{{ route('orders.bulk-label-sheet') }}" id="label-sheet-form"
          target="_blank" style="display:none;">
        @csrf
        <input type="hidden" name="mode" id="label-sheet-mode" value="">
        {{-- ids injected by JS --}}
    </form>

    {{-- Hidden form for inline status update --}}
    <form method="POST" id="status-update-form" style="display:none;">
        @csrf
        @method('PATCH')
        <input type="hidden" name="status" id="status-update-val">
    </form>

    {{-- Hidden form for inline shipment status update --}}
    <form method="POST" id="shipment-status-update-form" style="display:none;">
        @csrf
        @method('PATCH')
        <input type="hidden" name="status" id="shipment-status-update-val">
    </form>

    <div style="margin-top:16px;">{{ $orders->links() }}</div>

    {{-- ── Bulk action sticky bar ───────────────────────── --}}
    <div id="bulk-bar" role="toolbar" aria-label="Bulk actions">
        <span id="bulk-bar-count">0 orders selected</span>
        <div class="bulk-divider"></div>

        <button type="button" class="bulk-btn" id="bulk-create-shipment-btn" onclick="submitBulk('create_shipment')">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13" rx="1"/><path d="M16 8h4l3 3v5h-7V8Z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
            Create Shipment
        </button>

        <button type="button" class="bulk-btn" id="bulk-generate-btn" onclick="submitBulk('generate_labels')">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82Z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>
            Generate Labels
        </button>

        <button type="button" class="bulk-btn" id="bulk-download-btn" onclick="confirmDownloadLabels()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
            Download Labels
        </button>

        <button type="button" class="bulk-btn" id="bulk-print-btn" onclick="openLabelSheet('print_labels')">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 14h12v8H6z"/></svg>
            Print Labels
        </button>

        <button type="button" class="bulk-btn" id="bulk-export-btn" onclick="submitBulk('export_selected')">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
            Export Selected
        </button>

        @if(auth()->user()?->isAdmin())
            <div class="bulk-divider"></div>

            <button type="button" class="bulk-btn bulk-btn-danger" id="bulk-delete-btn" onclick="submitBulk('delete', true)">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg>
                Delete Orders
            </button>
        @endif

        <button type="button" id="bulk-bar-cancel" onclick="clearSelection()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
            Cancel
        </button>
    </div>

    {{-- ── Create Shipment Modal (Full Screen Page) ───────────────── --}}
    <div id="create-shipment-overlay" style="
        display: none; position: fixed; inset: 0; z-index: 1000;
        background: var(--color-surface); align-items: stretch; justify-content: stretch;
    ">
        <div style="
            background: var(--color-surface);
            width: 100%; height: 100vh;
            display: flex; flex-direction: column;
            overflow: hidden;
        ">
            {{-- Modal Header --}}
            <div style="display:flex; align-items:center; justify-content:space-between; padding:20px 28px 16px; border-bottom:1px solid var(--color-border); flex-shrink:0;">
                <div>
                    <div style="font-size:1.25rem; font-weight:800; color:var(--color-brand-strong);">Create Shipment</div>
                    <div id="cs-order-badge" class="muted" style="font-size:0.85rem; margin-top:2px;"></div>
                </div>
                <button type="button" onclick="closeCreateShipmentModal()" style="background:none; border:none; cursor:pointer; padding:6px 12px; font-size:0.88rem; font-weight:600; color:var(--color-muted); border-radius:6px; transition:background 120ms;" onmouseover="this.style.background='var(--color-surface-alt)'" onmouseout="this.style.background='none'">
                    Back to Orders ✕
                </button>
            </div>

            {{-- Modal Body --}}
            <div id="cs-modal-body" style="overflow-y:auto; padding:24px 28px; flex:1; display:flex; flex-direction:column; gap:28px; max-width: 900px; margin: 0 auto; width: 100%;">

                {{-- Loading --}}
                <div id="cs-loading" style="text-align:center; padding:48px 0;">
                    <div style="border:3px solid rgba(0,0,0,.08); border-top-color:var(--color-brand); border-radius:50%; width:36px; height:36px; animation:cs-spin 0.7s linear infinite; margin:0 auto 12px;"></div>
                    <span class="muted" style="font-size:0.88rem;">Loading order details...</span>
                </div>

                {{-- Section 1: Items --}}
                <div id="cs-section-items" style="display:none;">
                    <div id="cs-order-info" style="background:var(--color-surface-alt); border:1px solid var(--color-border); border-radius:10px; padding:14px 16px; margin-bottom:16px; display:flex; flex-wrap:wrap; justify-content:space-between; align-items:flex-start; gap:10px;">
                        <div>
                            <div id="cs-customer-name" style="font-weight:700; font-size:0.95rem;"></div>
                            <div id="cs-address" class="muted" style="font-size:0.8rem; margin-top:3px; line-height:1.5;"></div>
                        </div>
                        <div style="text-align:right;">
                            <div class="muted" style="font-size:0.75rem; text-transform:uppercase; letter-spacing:.04em;">Order Value</div>
                            <div id="cs-order-value" style="font-size:1rem; font-weight:700; color:var(--color-brand); font-family:'IBM Plex Mono',monospace;"></div>
                            <div id="cs-box-pack-size-pill" style="margin-top:4px; display:inline-block; font-size:0.72rem; padding:2px 8px; border-radius:12px; background:var(--color-brand-soft); color:var(--color-brand); font-weight:600;"></div>
                        </div>
                    </div>
                    <div style="display:flex; align-items:center; justify-content:space-between; gap:10px; margin-bottom:12px; flex-wrap:wrap;">
                        <div style="display:flex; align-items:center; gap:10px;">
                            <div style="width:26px; height:26px; border-radius:50%; background:var(--color-brand); color:#fff; display:flex; align-items:center; justify-content:center; font-size:0.78rem; font-weight:700; flex-shrink:0;">1</div>
                            <div style="font-weight:700; font-size:0.95rem;">Select Items (Plants) to Ship</div>
                        </div>
                        <div class="muted" style="font-size:0.78rem;">
                            Plant quantities are based on box pack size. Check/uncheck or edit quantities as needed.
                        </div>
                    </div>
                    <div style="border:1px solid var(--color-border); border-radius:8px; overflow:hidden;">
                        <table style="width:100%; border-collapse:collapse; font-size:0.84rem;">
                            <thead>
                                <tr style="background:var(--color-surface-alt);">
                                    <th style="padding:5px 8px; text-align:center; font-size:0.75rem; color:var(--color-muted); text-transform:uppercase; letter-spacing:.03em; width:36px;">
                                        <input type="checkbox" id="cs-select-all" checked title="Select / Deselect All Plants"
                                            style="width:14px; height:14px; cursor:pointer; accent-color:var(--color-brand);"
                                            onchange="csToggleSelectAll(this.checked)">
                                    </th>
                                    <th style="padding:5px 8px; text-align:left; font-size:0.75rem; color:var(--color-muted); text-transform:uppercase; letter-spacing:.03em;">PLANT / PRODUCT</th>
                                    <th style="padding:5px 8px; text-align:left; font-size:0.75rem; color:var(--color-muted); text-transform:uppercase; letter-spacing:.03em; width:160px; min-width:150px; white-space:nowrap;">SKU</th>
                                    <th style="padding:5px 8px; text-align:right; font-size:0.75rem; color:var(--color-muted); text-transform:uppercase; letter-spacing:.03em; width:90px; white-space:nowrap;">PACK QTY</th>
                                    <th style="padding:5px 8px; text-align:right; font-size:0.75rem; color:var(--color-muted); text-transform:uppercase; letter-spacing:.03em; width:90px; white-space:nowrap;">SHIP QTY</th>
                                </tr>
                            </thead>
                            <tbody id="cs-items-tbody"></tbody>
                            <tfoot>
                                <tr style="border-top:1px solid var(--color-border); background:var(--color-surface-alt);">
                                    <td colspan="4" style="padding:6px 8px; font-weight:600;">
                                        <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
                                            <span>Total Ship Quantity</span>
                                            <span id="cs-selected-count-badge" class="badge badge-success" style="font-size:0.72rem; padding:1.5px 5px; border-radius:4px;">0 plants selected</span>
                                            <span id="cs-box-size-info" class="muted" style="font-size:0.75rem;"></span>
                                        </div>
                                    </td>
                                    <td style="padding:6px 8px; text-align:right; font-weight:700; font-family:'IBM Plex Mono',monospace; font-size:0.92rem; color:var(--color-brand);" id="cs-total-ship-qty">0</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                {{-- Section 2: Package Details --}}
                <div id="cs-section-package" style="display:none;">
                    <div style="display:flex; align-items:center; gap:10px; margin-bottom:16px;">
                        <div style="width:26px; height:26px; border-radius:50%; background:var(--color-brand); color:#fff; display:flex; align-items:center; justify-content:center; font-size:0.78rem; font-weight:700; flex-shrink:0;">2</div>
                        <div style="font-weight:700; font-size:0.95rem;">Package Details</div>
                    </div>
                    <div style="margin-bottom:16px;">
                        <label style="display:block; font-size:0.82rem; font-weight:600; color:var(--color-muted); margin-bottom:6px;">Warehouse / Pickup Location</label>
                        <select id="cs-warehouse" style="width:100%; padding:10px 12px; border-radius:8px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text); font-size:0.9rem;">
                            <option value="">Select warehouse...</option>
                            @if(isset($warehouses) && count($warehouses) > 0)
                                @php
                                    $defaultWh = $warehouses->firstWhere('is_default', true);
                                    $defaultWhId = $defaultWh ? $defaultWh->warehouse_id : (auth()->user()->warehouse ?? '');
                                @endphp
                                @foreach($warehouses as $wh)
                                    <option value="{{ $wh->warehouse_id }}" data-pincode="{{ $wh->pin_code }}" {{ $defaultWhId === $wh->warehouse_id ? 'selected' : '' }}>
                                        {{ $wh->address_title }} — {{ $wh->address_line_one }} ({{ $wh->pin_code }}) [{{ $wh->warehouse_id }}]
                                    </option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                    <div style="display:grid; grid-template-columns:1fr 1fr 1fr 1fr; gap:12px;">
                        <div>
                            <label style="display:block; font-size:0.82rem; font-weight:600; color:var(--color-muted); margin-bottom:6px;">Weight (grams) <span style="color:var(--color-danger);">*</span></label>
                            <input type="number" id="cs-weight" min="1" step="1" placeholder="500" oninput="updateWeightInfo()" style="width:100%; padding:10px 12px; border-radius:8px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text); font-size:0.9rem; box-sizing:border-box;">
                        </div>
                        <div>
                            <label style="display:block; font-size:0.82rem; font-weight:600; color:var(--color-muted); margin-bottom:6px;">Length (cm) <span style="color:var(--color-danger);">*</span></label>
                            <input type="number" id="cs-length" min="1" step="0.1" placeholder="10" oninput="updateWeightInfo()" style="width:100%; padding:10px 12px; border-radius:8px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text); font-size:0.9rem; box-sizing:border-box;">
                        </div>
                        <div>
                            <label style="display:block; font-size:0.82rem; font-weight:600; color:var(--color-muted); margin-bottom:6px;">Breadth (cm) <span style="color:var(--color-danger);">*</span></label>
                            <input type="number" id="cs-width" min="1" step="0.1" placeholder="10" oninput="updateWeightInfo()" style="width:100%; padding:10px 12px; border-radius:8px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text); font-size:0.9rem; box-sizing:border-box;">
                        </div>
                        <div>
                            <label style="display:block; font-size:0.82rem; font-weight:600; color:var(--color-muted); margin-bottom:6px;">Height (cm) <span style="color:var(--color-danger);">*</span></label>
                            <input type="number" id="cs-height" min="1" step="0.1" placeholder="10" oninput="updateWeightInfo()" style="width:100%; padding:10px 12px; border-radius:8px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text); font-size:0.9rem; box-sizing:border-box;">
                        </div>
                    </div>
                    <div id="cs-weight-info" style="margin-top:8px; font-size:0.8rem; color:var(--color-muted);"></div>
                </div>

                {{-- Section 3: Rate Comparison --}}
                <div id="cs-section-rates" style="display:none;">
                    <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:16px;">
                        <div style="display:flex; align-items:center; gap:10px;">
                            <div style="width:26px; height:26px; border-radius:50%; background:var(--color-brand); color:#fff; display:flex; align-items:center; justify-content:center; font-size:0.78rem; font-weight:700; flex-shrink:0;">3</div>
                            <div style="font-weight:700; font-size:0.95rem;">Rate Comparison</div>
                        </div>
                        <button type="button" id="cs-check-rates-btn" onclick="checkRates()" style="background:var(--color-brand); color:#fff; border:none; padding:8px 18px; border-radius:8px; font-size:0.86rem; font-weight:600; cursor:pointer; display:flex; align-items:center; gap:7px; transition:opacity 150ms;">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/></svg>
                            Check Rates
                        </button>
                    </div>
                    <div id="cs-rates-list" style="display:flex; flex-direction:column; gap:8px;">
                        <div id="cs-rates-placeholder" style="text-align:center; padding:28px; border:1px dashed var(--color-border); border-radius:10px; color:var(--color-muted); font-size:0.86rem;">
                            Fill in package details above then click <strong>Check Rates</strong>
                        </div>
                    </div>
                </div>

            </div>

            {{-- Modal Footer --}}
            <div style="display:flex; align-items:center; justify-content:space-between; padding:16px 28px; border-top:1px solid var(--color-border); flex-shrink:0; background:var(--color-surface); max-width: 900px; margin: 0 auto; width: 100%;">
                <div id="cs-footer-info" class="muted" style="font-size:0.82rem;"></div>
                <div style="display:flex; gap:10px;">
                    <button type="button" onclick="closeCreateShipmentModal()" class="btn">Cancel</button>
                    <button type="button" id="cs-submit-btn" onclick="submitCreateShipment()" class="btn btn-primary" disabled style="opacity:0.5; cursor:not-allowed;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                        Create Shipment
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Single Shipment Success Details Modal -->
    <div id="shipment-success-modal" style="
        display: none; position: fixed; inset: 0;
        background: rgba(16, 24, 38, 0.65); backdrop-filter: blur(6px);
        z-index: 9999; align-items: center; justify-content: center;
        padding: 16px;
    ">
        <div style="
            background: var(--color-surface); border-radius: 18px;
            width: 100%; max-width: 540px;
            box-shadow: 0 24px 80px rgba(0,0,0,.28);
            overflow: hidden; padding: 28px;
            text-align: left;
        ">
            <div style="display: flex; align-items: center; gap: 14px; margin-bottom: 20px; border-bottom: 1px solid var(--color-border); padding-bottom: 16px;">
                <div style="width: 46px; height: 46px; border-radius: 50%; background: var(--color-brand-soft); color: var(--color-brand-strong); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                </div>
                <div>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <h3 style="font-size: 1.15rem; font-weight: 700; margin: 0;">Shipment Booked Successfully</h3>
                        <span id="success-order-number" style="font-size: 0.8rem; font-family: 'IBM Plex Mono', monospace; font-weight: 600; background: var(--color-surface-alt); padding: 2px 8px; border-radius: 6px; color: var(--color-text);">#—</span>
                    </div>
                    <p class="muted" style="font-size: 0.82rem; margin: 2px 0 0 0;">AWB number generated and tracking record created.</p>
                </div>
            </div>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 16px;">
                <div style="background: var(--color-surface-alt); border: 1px solid var(--color-border); border-radius: 10px; padding: 12px;">
                    <div class="muted" style="font-size: 0.75rem; font-weight: 600; text-transform: uppercase; margin-bottom: 4px;">AWB / Tracking Number</div>
                    <div style="display: flex; align-items: center; gap: 6px;">
                        <strong id="success-awb-number" style="font-size: 0.95rem; font-family: 'IBM Plex Mono', monospace; color: var(--color-brand); word-break: break-all;">—</strong>
                    </div>
                </div>
                <div style="background: var(--color-surface-alt); border: 1px solid var(--color-border); border-radius: 10px; padding: 12px;">
                    <div class="muted" style="font-size: 0.75rem; font-weight: 600; text-transform: uppercase; margin-bottom: 4px;">Courier Partner</div>
                    <strong id="success-courier-name" style="font-size: 0.92rem; color: var(--color-text);">—</strong>
                </div>
            </div>

            <div style="background: var(--color-surface-alt); border: 1px solid var(--color-border); border-radius: 12px; padding: 14px; margin-bottom: 16px;">
                <div class="muted" style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; margin-bottom: 10px; letter-spacing: 0.5px;">Recipient & Package Breakdown</div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; font-size: 0.84rem; margin-bottom: 8px;">
                    <div>
                        <span class="muted">Customer:</span> <strong id="success-customer-name" style="color: var(--color-text);">—</strong>
                    </div>
                    <div>
                        <span class="muted">Phone:</span> <strong id="success-customer-phone" style="color: var(--color-text);">—</strong>
                    </div>
                </div>
                <div style="font-size: 0.82rem; margin-bottom: 8px;">
                    <span class="muted">Delivery Address:</span> <span id="success-address" style="color: var(--color-text);">—</span>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 8px; font-size: 0.82rem; border-top: 1px dashed var(--color-border); margin-top: 8px; padding-top: 8px;">
                    <div>
                        <span class="muted">Weight:</span> <strong id="success-weight">—</strong>
                    </div>
                    <div>
                        <span class="muted">Dimensions:</span> <strong id="success-dimensions">—</strong>
                    </div>
                    <div>
                        <span class="muted">Shipping Charge:</span> <strong id="success-rate" style="color: var(--color-brand);">—</strong>
                    </div>
                </div>
            </div>

            <div id="success-extra-details-container" style="display: none; background: rgba(59, 130, 246, 0.04); border: 1px solid rgba(59, 130, 246, 0.2); border-radius: 10px; padding: 12px; margin-bottom: 20px; font-size: 0.8rem; line-height: 1.45;">
                <div style="font-weight: 700; color: var(--color-brand); margin-bottom: 4px; font-size: 0.78rem; text-transform: uppercase;">Confirmed API Shipment Details</div>
                <div id="success-extra-details" style="color: var(--color-text-muted);"></div>
            </div>

            <div style="display: flex; gap: 10px; justify-content: flex-end;">
                <a id="success-track-btn" href="#" target="_blank" class="btn" style="display: flex; align-items: center; gap: 6px; text-decoration: none; font-size: 0.86rem;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                    Track Shipment
                </a>
                <button type="button" id="success-download-btn" class="btn btn-primary" style="display: flex; align-items: center; gap: 6px; font-size: 0.86rem; background: #6366f1; border-color: #6366f1;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    Download Label
                </button>
                <button type="button" id="success-close-btn" class="btn" style="padding-left: 20px; padding-right: 20px; font-size: 0.86rem;">
                    Close
                </button>
            </div>
        </div>
    </div>

    <!-- Shipping Label Download Confirmation Modal -->
    <div id="label-download-confirm-modal" style="
        display: none; position: fixed; inset: 0;
        background: rgba(16, 24, 38, 0.65); backdrop-filter: blur(6px);
        z-index: 10000; align-items: center; justify-content: center;
        padding: 16px;
    ">
        <div style="
            background: var(--color-surface); border-radius: 14px;
            width: 100%; max-width: 420px;
            box-shadow: 0 24px 80px rgba(0,0,0,.28);
            border: 1px solid var(--color-border);
            overflow: hidden; padding: 22px;
            text-align: left;
        ">
            <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 14px;">
                <div style="width: 38px; height: 38px; border-radius: 50%; background: rgba(99, 102, 241, 0.12); color: #6366f1; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                </div>
                <div>
                    <h3 style="font-size: 1.05rem; font-weight: 700; margin: 0; color: var(--color-text);">Download Shipping Label</h3>
                </div>
            </div>

            <p id="label-download-confirm-text" style="font-size: 0.90rem; color: var(--color-text); line-height: 1.5; margin: 0 0 20px 0;">
                Are you sure you want to download the shipping label?
            </p>

            <div style="display: flex; gap: 10px; justify-content: flex-end;">
                <button type="button" onclick="closeDownloadConfirmModal()" class="btn" style="padding: 7px 16px; font-size: 0.85rem;">
                    Cancel
                </button>
                <button type="button" onclick="executePendingDownload()" class="btn btn-primary" style="display: flex; align-items: center; gap: 6px; padding: 7px 18px; font-size: 0.85rem; background: #6366f1; border-color: #6366f1;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    Download Label
                </button>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
<script>
(function () {
    const CSRF         = () => document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}';
    const selectAll    = document.getElementById('select-all');
    const bulkBar      = document.getElementById('bulk-bar');
    const bulkCount    = document.getElementById('bulk-bar-count');
    const bulkForm     = document.getElementById('bulk-form');
    const actionInput  = document.getElementById('bulk-action-input');
    const deleteForm   = document.getElementById('delete-single-form');
    const sheetForm    = document.getElementById('label-sheet-form');
    const sheetMode    = document.getElementById('label-sheet-mode');

    // ── Persistent Selection Across Pages ──
    const STORAGE_KEY = 'pg_orders_selected_map';

    function getSelectedOrdersMap() {
        try {
            const raw = sessionStorage.getItem(STORAGE_KEY);
            return raw ? JSON.parse(raw) : {};
        } catch (e) {
            return {};
        }
    }

    function saveSelectedOrdersMap(map) {
        try {
            sessionStorage.setItem(STORAGE_KEY, JSON.stringify(map));
        } catch (e) {}
    }

    function getSelectedOrdersList() {
        return Object.values(getSelectedOrdersMap());
    }

    function getSelectedOrderIds() {
        return Object.keys(getSelectedOrdersMap());
    }

    function getChecked() {
        return [...document.querySelectorAll('.row-cb:checked')];
    }

    function updateBar() {
        const list = getSelectedOrdersList();
        const n = list.length;

        if (n > 0) {
            bulkBar.classList.add('is-visible');
            bulkCount.textContent = n + ' order' + (n !== 1 ? 's' : '') + ' selected';
        } else {
            bulkBar.classList.remove('is-visible');
        }

        const bookedStatuses = ['booked', 'manifest_pending', 'manifested', 'in_transit', 'ofd', 'ndr', 'delivered'];
        const manifestedStatuses = ['manifested', 'in_transit', 'ofd', 'ndr', 'delivered', 'rto'];

        // 1. Create Shipment button: Hide after booked (if any selected order is already booked) or discarded
        const hasBooked = list.some(o => bookedStatuses.includes((o.shipment_status || '').toLowerCase()));
        const hasClosed = list.some(o => (o.rto_decision || '').toLowerCase() === 'closed');
        const hasManifested = list.some(o => manifestedStatuses.includes((o.shipment_status || '').toLowerCase()));

        const createShipmentBtn = document.getElementById('bulk-create-shipment-btn');
        if (createShipmentBtn) {
            createShipmentBtn.style.display = (n > 0 && !hasBooked && !hasClosed) ? 'inline-flex' : 'none';
        }

        // 2. Generate Labels button: Hide after label is generated (generated, downloaded, printed) or after manifested
        const hasGeneratedOrDownloadedOrPrinted = list.some(o => {
            const printStatus = (o.printing_status || '').toLowerCase();
            return printStatus === 'generated' || printStatus === 'downloaded' || printStatus === 'printed';
        });
        const hasUnbooked = list.some(o => !bookedStatuses.includes((o.shipment_status || '').toLowerCase()));
        const generateBtn = document.getElementById('bulk-generate-btn');
        if (generateBtn) {
            generateBtn.style.display = (n > 0 && hasBooked && !hasUnbooked && !hasManifested && !hasGeneratedOrDownloadedOrPrinted) ? 'inline-flex' : 'none';
        }

        // 3. Download Labels button: Show when selected orders are booked and NOT manifested
        const downloadBtn = document.getElementById('bulk-download-btn');
        if (downloadBtn) {
            downloadBtn.style.display = (n > 0 && hasBooked && !hasManifested) ? 'inline-flex' : 'none';
        }

        // 4. Print Labels button: Show if selected orders have been downloaded or printed and NOT manifested
        const hasDownloadedOrPrinted = list.some(o => {
            const printStatus = (o.printing_status || '').toLowerCase();
            return printStatus === 'downloaded' || printStatus === 'printed';
        });
        const printBtn = document.getElementById('bulk-print-btn');
        if (printBtn) {
            printBtn.style.display = (n > 0 && hasDownloadedOrPrinted && !hasManifested) ? 'inline-flex' : 'none';
        }

        document.querySelectorAll('.row-cb').forEach(cb => {
            cb.closest('tr').classList.toggle('is-selected', cb.checked);
        });

        const total = document.querySelectorAll('.row-cb').length;
        const visibleChecked = document.querySelectorAll('.row-cb:checked').length;
        selectAll.indeterminate = visibleChecked > 0 && visibleChecked < total;
        selectAll.checked = total > 0 && visibleChecked === total;
    }

    // Sync on page load
    function initSelectionFromStorage() {
        const map = getSelectedOrdersMap();
        document.querySelectorAll('.row-cb').forEach(cb => {
            const id = cb.value;
            if (map[id]) {
                cb.checked = true;
                cb.closest('tr').classList.add('is-selected');
                map[id].shipment_status = (cb.getAttribute('data-shipment-status') || '').toLowerCase();
                map[id].printing_status = (cb.getAttribute('data-printing-status') || '').toLowerCase();
                map[id].rto_decision = (cb.getAttribute('data-rto-decision') || '').toLowerCase();
            }
        });
        saveSelectedOrdersMap(map);
        updateBar();
    }

    // Select-all toggle
    selectAll.addEventListener('change', function () {
        const map = getSelectedOrdersMap();
        document.querySelectorAll('.row-cb').forEach(cb => {
            cb.checked = selectAll.checked;
            const id = cb.value;
            if (selectAll.checked) {
                map[id] = {
                    id: id,
                    shipment_status: (cb.getAttribute('data-shipment-status') || '').toLowerCase(),
                    printing_status: (cb.getAttribute('data-printing-status') || '').toLowerCase(),
                    rto_decision: (cb.getAttribute('data-rto-decision') || '').toLowerCase(),
                };
                cb.closest('tr').classList.add('is-selected');
            } else {
                delete map[id];
                cb.closest('tr').classList.remove('is-selected');
            }
        });
        saveSelectedOrdersMap(map);
        updateBar();
    });

    // Individual checkboxes
    document.querySelectorAll('.row-cb').forEach(cb => {
        cb.addEventListener('change', function () {
            const map = getSelectedOrdersMap();
            const id = this.value;
            if (this.checked) {
                map[id] = {
                    id: id,
                    shipment_status: (this.getAttribute('data-shipment-status') || '').toLowerCase(),
                    printing_status: (this.getAttribute('data-printing-status') || '').toLowerCase(),
                    rto_decision: (this.getAttribute('data-rto-decision') || '').toLowerCase(),
                };
                this.closest('tr').classList.add('is-selected');
            } else {
                delete map[id];
                this.closest('tr').classList.remove('is-selected');
            }
            saveSelectedOrdersMap(map);
            updateBar();
        });
    });

    // Run initial sync on load
    initSelectionFromStorage();

    // ── Single order delete (no nested form needed) ──────────────────
    window.deleteOrder = function(id, orderNum) {
        window.customConfirm({
            title: 'Delete Order',
            message: 'Delete order ' + orderNum + '? This cannot be undone.',
            isDanger: true
        }, function() {
            const url = '{{ url("/orders") }}/' + id;
            deleteForm.action = url;
            deleteForm.submit();
        });
    };

    // ── Inline Status/Packaging Change ────────────────────────────────
    window.confirmAndChangeStatus = function(selectEl, id, type, currentVal) {
        const newVal = selectEl.value;
        if (!newVal) return;

        window.customConfirm({
            title: 'Change Status',
            message: 'Are you sure you want to change ' + type + ' status to ' + newVal.replace(/_/g, ' ') + '?',
            isDanger: false
        }, function() {
            if (type === 'status') {
                const form = document.getElementById('status-update-form');
                form.action = '{{ url("/orders") }}/' + id + '/status';
                document.getElementById('status-update-val').value = newVal;
                form.submit();
            } else if (type === 'packaging' || type === 'shipment') {
                const form = document.getElementById('shipment-status-update-form');
                form.action = '{{ url("/orders") }}/' + id + '/shipment-status';
                document.getElementById('shipment-status-update-val').value = newVal;
                form.submit();
            }
        });

        // Reset select element so it returns to placeholder
        selectEl.value = '';
    };

    // ── Bulk action submit ───────────────────────────────────────────
    window.submitBulk = function (action, confirmNeeded = false) {
        const list = getSelectedOrdersList();
        if (list.length === 0) return;
        const ids = list.map(o => o.id);

        if (action === 'create_shipment' && list.length >= 1) {
            const hasBooked = list.some(o => {
                const status = (o.shipment_status || '').toLowerCase();
                return ['booked', 'manifest_pending', 'manifested', 'in_transit', 'ofd', 'ndr', 'delivered'].includes(status);
            });

            if (hasBooked) {
                const alertTitle = 'Booked Order Selected';
                const alertMsg = 'Selected orders contain booked order(s). Please remove / deselect booked orders before creating shipment.';
                
                if (typeof window.customAlert === 'function') {
                    window.customAlert({
                        title: alertTitle,
                        message: alertMsg,
                        isDanger: true
                    });
                } else if (typeof window.customConfirm === 'function') {
                    window.customConfirm({
                        title: alertTitle,
                        message: alertMsg,
                        alertOnly: true,
                        confirmText: 'OK',
                        isDanger: true
                    });
                } else {
                    alert(alertMsg);
                }
                return;
            }

            const idsQuery = ids.map(id => 'ids[]=' + id).join('&');
            window.location.href = '{{ url("/orders/bulk-shipment") }}?' + idsQuery + '&from=orders';
            return;
        }

        if (action === 'generate_labels') {
            const hasNotBooked = list.some(o => (o.shipment_status || '').toLowerCase() !== 'booked');
            if (hasNotBooked) {
                window.customConfirm({
                    title: 'Shipment Required',
                    message: 'You cannot generate labels before creating a shipment. Please book the shipment first to generate a label.',
                    isDanger: false,
                    confirmText: 'OK',
                    alertOnly: true
                }, function() {
                    // Do nothing
                });
                return;
            }
        }

        if (action === 'download_labels') {
            confirmDownloadLabels(ids);
            return;
        }

        if (action === 'export_selected') {
            bulkForm.querySelectorAll('input[name="ids[]"]').forEach(el => el.remove());
            ids.forEach(id => {
                const inp = document.createElement('input');
                inp.type  = 'hidden';
                inp.name  = 'ids[]';
                inp.value = id;
                bulkForm.appendChild(inp);
            });
            actionInput.value = action;
            bulkForm.submit();
            return;
        }

        const labels = {
            delete:          'permanently delete',
            generate_labels: 'generate labels for',
            download_labels: 'download labels for',
            print_labels:    'print labels for',
        };

        const verb = labels[action] || action;
        const msg  = `Are you sure you want to ${verb} ${ids.length} selected order(s)?`;

        const doSubmit = function() {
            bulkForm.querySelectorAll('input[name="ids[]"]').forEach(el => el.remove());
            ids.forEach(id => {
                const inp = document.createElement('input');
                inp.type  = 'hidden';
                inp.name  = 'ids[]';
                inp.value = id;
                bulkForm.appendChild(inp);
            });
            actionInput.value = action;
            bulkForm.submit();
        };

        if (confirmNeeded || action === 'delete') {
            const isDanger = action === 'delete';
            const title = isDanger ? 'Delete Orders' : 'Confirm Bulk Action';
            const confirmText = isDanger ? 'Delete' : 'Yes, Proceed';
            if (typeof window.customConfirm === 'function') {
                window.customConfirm({
                    title: title,
                    message: msg,
                    confirmText: confirmText,
                    cancelText: 'Cancel',
                    isDanger: isDanger,
                    onConfirm: doSubmit
                }, doSubmit);
            } else if (confirm(msg)) {
                doSubmit();
            }
        } else {
            doSubmit();
        }
    };

    let pendingDownloadIds = [];

    window.confirmDownloadLabels = function(orderIds = null) {
        let ids = orderIds;
        if (!ids || ids.length === 0) {
            ids = getSelectedOrderIds();
            if (ids.length === 0) {
                if (typeof window.showToast === 'function') {
                    window.showToast('Please select at least one order to download label.', 'warning');
                } else {
                    alert('Please select at least one order to download label.');
                }
                return;
            }
        }

        pendingDownloadIds = ids;
        const count = ids.length;
        const msgEl = document.getElementById('label-download-confirm-text');
        if (msgEl) {
            if (count === 1) {
                msgEl.textContent = 'Are you sure you want to download the shipping label?';
            } else {
                msgEl.textContent = `Are you sure you want to download shipping labels for ${count} selected orders?`;
            }
        }

        const modal = document.getElementById('label-download-confirm-modal');
        if (modal) {
            modal.style.display = 'flex';
        }
    };

    window.closeDownloadConfirmModal = function() {
        const modal = document.getElementById('label-download-confirm-modal');
        if (modal) {
            modal.style.display = 'none';
        }
        pendingDownloadIds = [];
    };

    window.executePendingDownload = function() {
        if (!pendingDownloadIds || pendingDownloadIds.length === 0) return;
        const ids = [...pendingDownloadIds];
        closeDownloadConfirmModal();

        const token = CSRF();

        if (typeof window.showToast === 'function') {
            window.showToast(`Downloading shipping label(s)...`, 'info');
        } else if (typeof showSuccessToast === 'function') {
            showSuccessToast('Downloading shipping label(s)...');
        }

        fetch('{{ route("orders.bulk-label-sheet") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'text/html, application/json, */*',
                'X-CSRF-TOKEN': token
            },
            body: JSON.stringify({
                ids: ids,
                mode: 'download_labels'
            })
        })
        .then(async response => {
            if (!response.ok) throw new Error('Download failed with status ' + response.status);

            let filename = ids.length === 1 ? `shipping_label_${ids[0]}.html` : `shipping_labels_${ids.length}_orders.html`;
            const disposition = response.headers.get('content-disposition') || response.headers.get('Content-Disposition');
            if (disposition && disposition.includes('filename=')) {
                const match = disposition.match(/filename[^;=\n]*=((['"]).*?\2|[^;\n]*)/);
                if (match && match[1]) {
                    filename = match[1].replace(/['"]/g, '').trim();
                }
            }

            const blob = await response.blob();
            const blobUrl = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.style.display = 'none';
            a.href = blobUrl;
            a.setAttribute('download', filename);
            document.body.appendChild(a);
            a.click();
            
            // Retain blob URL until download completes, then cleanup
            setTimeout(() => {
                window.URL.revokeObjectURL(blobUrl);
                a.remove();
            }, 60000);

            markOrdersAsPrinted(ids, 'downloaded');
        })
        .catch(err => {
            console.warn('Fetch download failed, falling back to native form download:', err);
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '{{ route("orders.bulk-label-sheet") }}';
            form.style.display = 'none';

            const csrfInp = document.createElement('input');
            csrfInp.type = 'hidden';
            csrfInp.name = '_token';
            csrfInp.value = token;
            form.appendChild(csrfInp);

            const modeInp = document.createElement('input');
            modeInp.type = 'hidden';
            modeInp.name = 'mode';
            modeInp.value = 'download_labels';
            form.appendChild(modeInp);

            ids.forEach(id => {
                const idInp = document.createElement('input');
                idInp.type = 'hidden';
                idInp.name = 'ids[]';
                idInp.value = id;
                form.appendChild(idInp);
            });

            document.body.appendChild(form);
            form.submit();
            setTimeout(() => form.remove(), 2000);

            markOrdersAsPrinted(ids, 'downloaded');
        });
    };

    /* ── Direct Browser Printing (Hidden Iframe) ────── */
    window.directPrintLabels = function(orderIds) {
        if (!orderIds || orderIds.length === 0) {
            if (typeof window.showToast === 'function') {
                window.showToast('Please select at least one order to print.', 'error');
            } else {
                alert('Please select at least one order to print.');
            }
            return;
        }

        // Check if all requested orders are downloaded or printed
        const unDownloaded = [];
        orderIds.forEach(id => {
            const cb = document.querySelector(`.row-cb[value="${id}"]`);
            if (cb) {
                const status = cb.getAttribute('data-printing-status');
                if (status !== 'downloaded' && status !== 'printed') {
                    unDownloaded.push(id);
                }
            }
        });

        if (unDownloaded.length > 0) {
            if (typeof window.customConfirm === 'function') {
                window.customConfirm({
                    title: 'Label Download Required',
                    message: 'Shipping label(s) must be downloaded to your system before printing. Please click "Download Label" first.',
                    confirmText: 'Download Now',
                    cancelText: 'Cancel',
                    onConfirm: function() {
                        confirmDownloadLabels(orderIds);
                    }
                });
            } else {
                alert('Shipping label(s) must be downloaded before printing. Please click Download Label first.');
                confirmDownloadLabels(orderIds);
            }
            return;
        }

        // Clean up any existing print iframe
        const oldIframe = document.getElementById('direct-print-iframe');
        if (oldIframe) oldIframe.remove();

        if (typeof window.showToast === 'function') {
            window.showToast(`Preparing ${orderIds.length} label(s) for printer...`, 'info', 2000);
        }

        // Create hidden iframe
        const iframe = document.createElement('iframe');
        iframe.id = 'direct-print-iframe';
        iframe.name = 'direct-print-iframe';
        iframe.style.position = 'fixed';
        iframe.style.right = '0';
        iframe.style.bottom = '0';
        iframe.style.width = '0';
        iframe.style.height = '0';
        iframe.style.border = '0';
        iframe.style.opacity = '0';
        iframe.style.pointerEvents = 'none';
        document.body.appendChild(iframe);

        // Create form targeting iframe
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '{{ route("orders.bulk-label-sheet") }}';
        form.target = 'direct-print-iframe';
        form.style.display = 'none';

        const csrf = document.createElement('input');
        csrf.type = 'hidden';
        csrf.name = '_token';
        csrf.value = CSRF();
        form.appendChild(csrf);

        const mode = document.createElement('input');
        mode.type = 'hidden';
        mode.name = 'mode';
        mode.value = 'print_labels';
        form.appendChild(mode);

        orderIds.forEach(id => {
            const inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = 'ids[]';
            inp.value = id;
            form.appendChild(inp);
        });

        document.body.appendChild(form);

        iframe.onload = function() {
            form.remove();
            try {
                const iframeWin = iframe.contentWindow;
                if (!iframeWin) return;

                setTimeout(function() {
                    let hasHandledFinish = false;

                    const triggerFinish = function() {
                        if (hasHandledFinish) return;
                        hasHandledFinish = true;

                        // Automatically mark as printed immediately when print job executes
                        markOrdersAsPrinted(orderIds, 'printed');

                        setTimeout(() => {
                            if (iframe && iframe.parentNode) iframe.remove();
                        }, 5000);
                    };

                    // 1. Attach afterprint listener before print()
                    try {
                        iframeWin.addEventListener('afterprint', function() {
                            setTimeout(triggerFinish, 100);
                        });
                        iframeWin.onafterprint = function() {
                            setTimeout(triggerFinish, 100);
                        };
                    } catch (e) {}

                    try {
                        window.addEventListener('afterprint', function() {
                            setTimeout(triggerFinish, 100);
                        }, { once: true });
                    } catch (e) {}

                    // 2. Focus and invoke print
                    iframeWin.focus();
                    iframeWin.print();

                    // 3. For browsers where window.print() is synchronous/blocking, trigger immediately after dialog closes
                    setTimeout(triggerFinish, 250);

                }, 400);
            } catch (err) {
                console.error('Direct print failed:', err);
                form.target = '_blank';
                document.body.appendChild(form);
                form.submit();
                form.remove();
                iframe.remove();
            }
        };

        form.submit();
    };

    window.markOrdersAsPrinted = function(orderIds, targetStatus = 'printed') {
        fetch('{{ route("orders.bulk-mark-printed") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': CSRF()
            },
            body: JSON.stringify({ ids: orderIds, status: targetStatus })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                orderIds.forEach(id => {
                    const cb = document.querySelector(`.row-cb[value="${id}"]`);
                    if (cb) {
                        cb.setAttribute('data-printing-status', targetStatus);
                        const tr = cb.closest('tr');
                        if (tr) {
                            const badges = tr.querySelectorAll('.badge');
                            badges.forEach(b => {
                                const text = b.textContent.trim();
                                if (['Printed', 'Downloaded', 'Generated', 'Not Printed'].includes(text)) {
                                    if (targetStatus === 'printed') {
                                        b.className = 'badge badge-success';
                                        b.style.background = '';
                                        b.style.color = '';
                                        b.style.border = '';
                                        b.textContent = 'Printed';
                                    } else if (targetStatus === 'downloaded') {
                                        b.className = 'badge';
                                        b.style.background = 'rgba(99,102,241,0.15)';
                                        b.style.color = '#6366f1';
                                        b.style.border = '1px solid rgba(99,102,241,0.3)';
                                        b.textContent = 'Downloaded';
                                    } else if (targetStatus === 'generated') {
                                        b.className = 'badge badge-info';
                                        b.style.background = '';
                                        b.style.color = '';
                                        b.style.border = '';
                                        b.textContent = 'Generated';
                                    } else {
                                        b.className = 'badge badge-warning';
                                        b.style.background = '';
                                        b.style.color = '';
                                        b.style.border = '';
                                        b.textContent = 'Not Printed';
                                    }
                                    b.style.fontSize = '0.80rem';
                                    b.style.fontWeight = '700';
                                    b.style.padding = '2px 7px';
                                }
                            });
                        }
                    }
                });
                if (typeof updateBar === 'function') updateBar();
                if (typeof window.showToast === 'function') {
                    if (targetStatus === 'printed') {
                        window.showToast(`✓ Marked ${orderIds.length} order(s) as Printed.`, 'success');
                    } else if (targetStatus === 'downloaded') {
                        window.showToast(`✓ Marked ${orderIds.length} order(s) as Downloaded.`, 'success');
                    } else {
                        window.showToast(`Reverted ${orderIds.length} order(s) to ${targetStatus.replace('_', ' ')}.`, 'info');
                    }
                }
            } else {
                if (typeof window.showToast === 'function') {
                    window.showToast('Error: ' + (data.message || 'Could not update status'), 'error');
                }
            }
        })
        .catch(err => {
            console.error('Error updating printing status:', err);
            if (typeof window.showToast === 'function') {
                window.showToast('Failed to update printing status on server.', 'error');
            }
        });
    };

    window.markRtoDeliveredOrder = function(orderId, orderNumber) {
        const form = document.getElementById('mark-rto-delivered-single-form');
        if (!form) return;
        const submitAction = () => {
            form.action = `/orders/${orderId}/rto/mark-delivered`;
            form.submit();
        };
        if (typeof window.customConfirm === 'function') {
            window.customConfirm({
                title: 'Mark RTO as Delivered',
                message: `Confirm that RTO shipment for order <strong>#${orderNumber}</strong> has been received back at your warehouse?`,
                confirmText: 'Mark RTO Delivered',
                cancelText: 'Cancel',
            }, submitAction);
        } else if (confirm(`Mark RTO order #${orderNumber} as RTO Delivered?`)) {
            submitAction();
        }
    };

    window.openLabelSheet = function(mode) {
        const ids = getSelectedOrderIds();
        if (ids.length === 0) { alert('Please select at least one order.'); return; }

        if (mode === 'print_labels') {
            directPrintLabels(ids);
            return;
        }

        if (mode === 'download_labels') {
            confirmDownloadLabels(ids);
            return;
        }

        // Remove previous id inputs
        sheetForm.querySelectorAll('input[name="ids[]"]').forEach(el => el.remove());

        // Inject selected IDs
        ids.forEach(id => {
            const inp = document.createElement('input');
            inp.type  = 'hidden';
            inp.name  = 'ids[]';
            inp.value = id;
            sheetForm.appendChild(inp);
        });

        sheetMode.value = mode;
        sheetForm.submit();    // target="_blank" → opens in new tab for download
    };

    window.addEventListener('message', function(e) {
        if (e.data && e.data.type === 'LABELS_PRINTED') {
            window.location.reload();
        }
    });

    // ── Bulk Import CSV Modal Visibility ──────────────────────────────
    window.openImportModal = function() {
        const modal = document.getElementById('import-orders-modal');
        if (!modal) return;
        const card = modal.querySelector('.import-card');
        modal.style.display = 'flex';
        requestAnimationFrame(() => {
            modal.style.opacity = '1';
            card.style.transform = 'scale(1)';
        });
    };

    window.closeImportModal = function() {
        const modal = document.getElementById('import-orders-modal');
        if (!modal) return;
        const card = modal.querySelector('.import-card');
        modal.style.opacity = '0';
        card.style.transform = 'scale(0.95)';
        setTimeout(() => {
            modal.style.display = 'none';
        }, 200);
    };

    // ── Validation Errors Alert Modal Visibility ────────────────────────
    window.openValidationImportModal = function() {
        const modal = document.getElementById('validation-import-modal');
        if (!modal) return;
        const card = modal.querySelector('.validation-card');
        modal.style.display = 'flex';
        requestAnimationFrame(() => {
            modal.style.opacity = '1';
            card.style.transform = 'scale(1)';
        });
    };

    window.closeValidationImportModal = function() {
        const modal = document.getElementById('validation-import-modal');
        if (!modal) return;
        const card = modal.querySelector('.validation-card');
        modal.style.opacity = '0';
        card.style.transform = 'scale(0.95)';
        setTimeout(() => {
            modal.style.display = 'none';
        }, 200);
    };

    @if (session('validation_import_error'))
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(openValidationImportModal, 150);
        });
    @endif

    // ── Duplicate Orders Alert Modal Visibility ────────────────────────
    window.openDuplicateImportModal = function() {
        const modal = document.getElementById('duplicate-import-modal');
        if (!modal) return;
        const card = modal.querySelector('.duplicate-card');
        modal.style.display = 'flex';
        requestAnimationFrame(() => {
            modal.style.opacity = '1';
            card.style.transform = 'scale(1)';
        });
    };

    window.closeDuplicateImportModal = function() {
        const modal = document.getElementById('duplicate-import-modal');
        if (!modal) return;
        const card = modal.querySelector('.duplicate-card');
        modal.style.opacity = '0';
        card.style.transform = 'scale(0.95)';
        setTimeout(() => {
            modal.style.display = 'none';
        }, 200);
    };

    @if (session('duplicate_import_error'))
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(openDuplicateImportModal, 150);
        });
    @endif

    // ── Toggle Options Dropdown ──────────────────────────────────────
    window.toggleOptionsDropdown = function(event, id) {
        event.stopPropagation();
        document.querySelectorAll('.dropdown-menu').forEach(menu => {
            if (menu.id !== 'options-menu-' + id) {
                menu.style.display = 'none';
            }
        });
        const menu = document.getElementById('options-menu-' + id);
        if (menu.style.display === 'none' || !menu.style.display) {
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
        } else {
            menu.style.display = 'none';
        }
    };

    document.addEventListener('click', function() {
        document.querySelectorAll('.dropdown-menu').forEach(menu => {
            menu.style.display = 'none';
        });
    });

    window.createShipmentAction = function(event, id, orderNum) {
        event.stopPropagation();
        alert("Create Shipment functionality will be configured after these changes.");
    };

    // ── Edit Dimensions Modal & Live Calculations ──────────────────────
    function formatWeightDisplay(weightVal) {
        const raw = parseFloat(weightVal) || 0;
        if (raw <= 0) return '0kg';
        const kg = raw / 1000;
        return parseFloat(kg.toFixed(2)) + 'kg';
    }

    function formatVolumetricDisplay(l, w, h) {
        const length = parseFloat(l) || 0;
        const width = parseFloat(w) || 0;
        const height = parseFloat(h) || 0;
        if (length <= 0 || width <= 0 || height <= 0) return '0kg';
        const volKg = (length * width * height) / 5000;
        return parseFloat(volKg.toFixed(2)) + 'kg';
    }

    window.openEditDimensionsModal = function(orderId, event) {
        if (event) {
            event.stopPropagation();
        }
        const btn = document.getElementById(`dim-btn-${orderId}`);
        if (!btn) return;

        const isBooked = btn.getAttribute('data-booked') === '1';
        const length = btn.getAttribute('data-length') || '0';
        const width = btn.getAttribute('data-width') || '0';
        const height = btn.getAttribute('data-height') || '0';
        const weight = btn.getAttribute('data-weight') || '0';
        const orderNum = btn.getAttribute('data-ordernum') || '';

        document.getElementById('modal-dim-order-id').value = orderId;
        document.getElementById('modal-dim-ordernum').textContent = orderNum ? `#${orderNum}` : `#${orderId}`;
        document.getElementById('modal-dim-length').value = parseFloat(length) || '';
        document.getElementById('modal-dim-width').value = parseFloat(width) || '';
        document.getElementById('modal-dim-height').value = parseFloat(height) || '';
        document.getElementById('modal-dim-weight').value = parseFloat(weight) || '';

        const lockedNotice = document.getElementById('modal-dim-locked-notice');
        const saveBtn = document.getElementById('modal-dim-save-btn');
        const inputs = [
            document.getElementById('modal-dim-length'),
            document.getElementById('modal-dim-width'),
            document.getElementById('modal-dim-height'),
            document.getElementById('modal-dim-weight')
        ];

        if (isBooked) {
            lockedNotice.style.display = 'flex';
            saveBtn.disabled = true;
            saveBtn.style.opacity = '0.5';
            inputs.forEach(inp => inp.disabled = true);
        } else {
            lockedNotice.style.display = 'none';
            saveBtn.disabled = false;
            saveBtn.style.opacity = '1';
            inputs.forEach(inp => inp.disabled = false);
        }

        updateModalCalculations();

        const modal = document.getElementById('edit-dimensions-modal');
        const card = modal.querySelector('.edit-dimensions-card');
        modal.style.display = 'flex';
        requestAnimationFrame(() => {
            modal.style.opacity = '1';
            if (card) card.style.transform = 'scale(1)';
            if (!isBooked) {
                setTimeout(() => {
                    const lInput = document.getElementById('modal-dim-length');
                    if (lInput) lInput.focus();
                }, 50);
            }
        });
    };

    window.closeEditDimensionsModal = function() {
        const modal = document.getElementById('edit-dimensions-modal');
        if (!modal) return;
        const card = modal.querySelector('.edit-dimensions-card');
        modal.style.opacity = '0';
        if (card) card.style.transform = 'scale(0.95)';
        setTimeout(() => {
            modal.style.display = 'none';
        }, 180);
    };

    window.updateModalCalculations = function() {
        const l = parseFloat(document.getElementById('modal-dim-length').value) || 0;
        const w = parseFloat(document.getElementById('modal-dim-width').value) || 0;
        const h = parseFloat(document.getElementById('modal-dim-height').value) || 0;
        const wt = parseFloat(document.getElementById('modal-dim-weight').value) || 0;

        document.getElementById('modal-calc-dead').textContent = formatWeightDisplay(wt);
        document.getElementById('modal-calc-vol').textContent = formatVolumetricDisplay(l, w, h);
    };

    window.submitDimensionsModal = function() {
        const orderId = document.getElementById('modal-dim-order-id').value;
        if (!orderId) return;

        const length = parseFloat(document.getElementById('modal-dim-length').value) || 0;
        const width = parseFloat(document.getElementById('modal-dim-width').value) || 0;
        const height = parseFloat(document.getElementById('modal-dim-height').value) || 0;
        const weight = parseFloat(document.getElementById('modal-dim-weight').value) || 0;

        const saveBtn = document.getElementById('modal-dim-save-btn');
        const saveText = document.getElementById('modal-dim-save-text');
        saveBtn.disabled = true;
        saveText.textContent = 'Saving...';

        fetch(`/orders/${orderId}/dimensions`, {
            method: 'PATCH',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Accept': 'application/json'
            },
            body: JSON.stringify({ length, width, height, weight })
        })
        .then(response => {
            if (!response.ok) {
                return response.json().then(err => { throw err; });
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                // Update cell DOM
                const cell = document.getElementById(`dim-cell-${orderId}`);
                const btn = document.getElementById(`dim-btn-${orderId}`);
                if (cell) {
                    const dimsEl = cell.querySelector('.dim-text-dims');
                    const deadEl = cell.querySelector('.dim-text-dead .val');
                    const volEl = cell.querySelector('.dim-text-vol .val');

                    if (dimsEl) dimsEl.textContent = `${length} x ${width} x ${height} (cm)`;
                    if (deadEl) deadEl.textContent = formatWeightDisplay(weight);
                    if (volEl) volEl.textContent = formatVolumetricDisplay(length, width, height);

                    // Flash cell feedback
                    cell.style.transition = 'background 250ms ease';
                    cell.style.background = 'rgba(16, 185, 129, 0.15)';
                    cell.style.borderRadius = '6px';
                    setTimeout(() => {
                        cell.style.background = 'transparent';
                    }, 1000);
                }

                if (btn) {
                    btn.setAttribute('data-length', length);
                    btn.setAttribute('data-width', width);
                    btn.setAttribute('data-height', height);
                    btn.setAttribute('data-weight', weight);
                }

                // Dynamically update shipment suggestion
                const suggestionEl = document.querySelector(`tr[data-id="${orderId}"] .shipment-suggestion`);
                if (suggestionEl && data.suggestion) {
                    suggestionEl.innerHTML = data.suggestion;
                }

                closeEditDimensionsModal();
            }
        })
        .catch(err => {
            console.error(err);
            let msg = 'Failed to save dimensions.';
            if (err.errors) {
                msg += '\n' + Object.values(err.errors).flat().join('\n');
            }
            alert(msg);
        })
        .finally(() => {
            saveBtn.disabled = false;
            saveText.textContent = 'Save Changes';
        });
    };

    /* ── Manual Booking Modal Logic ─────────────────── */
    window.openManualBookingModal = function(orderId, event) {
        if (event) {
            event.stopPropagation();
        }

        // Close any open dropdown menus
        document.querySelectorAll('.dropdown-menu').forEach(m => m.style.display = 'none');

        const btn = document.getElementById(`manual-booking-btn-${orderId}`) || document.getElementById(`dim-btn-${orderId}`);
        const tr = document.getElementById(`order-row-${orderId}`) || document.querySelector(`tr[data-id="${orderId}"]`);
        if (!tr) return;

        // Extract prefill data from data attributes or DOM
        const orderNum = btn ? (btn.getAttribute('data-ordernum') || '') : '';
        const customer = btn ? (btn.getAttribute('data-customer') || '') : '';
        const city = btn ? (btn.getAttribute('data-city') || '') : '';
        const pincode = btn ? (btn.getAttribute('data-pincode') || '') : '';
        const length = btn ? (btn.getAttribute('data-length') || '0') : '0';
        const width = btn ? (btn.getAttribute('data-width') || '0') : '0';
        const height = btn ? (btn.getAttribute('data-height') || '0') : '0';
        const weight = btn ? (btn.getAttribute('data-weight') || '0') : '0';
        const cost = btn ? (btn.getAttribute('data-cost') || '') : '';
        const courier = btn ? (btn.getAttribute('data-courier') || '') : '';
        const awb = btn ? (btn.getAttribute('data-awb') || '') : '';
        const trackingUrl = btn ? (btn.getAttribute('data-tracking-url') || '') : '';

        // Fill modal fields
        document.getElementById('modal-mb-order-id').value = orderId;
        document.getElementById('modal-mb-ordernum').textContent = orderNum ? `#${orderNum}` : `#${orderId}`;
        document.getElementById('modal-mb-customer').textContent = customer || '—';
        document.getElementById('modal-mb-destination').textContent = (city ? city + ' ' : '') + (pincode ? `(${pincode})` : '') || '—';

        // Set Courier Partner
        const courierSelect = document.getElementById('modal-mb-courier-select');
        const customCourierInput = document.getElementById('modal-mb-custom-courier');
        const customCourierWrap = document.getElementById('modal-mb-custom-courier-wrap');
        
        let matchedOption = false;
        if (courier) {
            for (let opt of courierSelect.options) {
                if (opt.value.toLowerCase() === courier.toLowerCase()) {
                    courierSelect.value = opt.value;
                    matchedOption = true;
                    break;
                }
            }
        }
        if (!matchedOption) {
            if (courier && courier !== 'auto') {
                courierSelect.value = 'Other';
                customCourierInput.value = courier;
                customCourierWrap.style.display = 'block';
            } else {
                courierSelect.value = 'Blue Dart';
                customCourierInput.value = '';
                customCourierWrap.style.display = 'none';
            }
        } else {
            customCourierInput.value = '';
            customCourierWrap.style.display = 'none';
        }

        // AWB & Tracking URL
        document.getElementById('modal-mb-awb').value = awb;
        document.getElementById('modal-mb-tracking-url').value = trackingUrl;

        // Dimensions & Weight
        document.getElementById('modal-mb-length').value = parseFloat(length) > 0 ? parseFloat(length) : '';
        document.getElementById('modal-mb-width').value = parseFloat(width) > 0 ? parseFloat(width) : '';
        document.getElementById('modal-mb-height').value = parseFloat(height) > 0 ? parseFloat(height) : '';
        document.getElementById('modal-mb-weight').value = parseFloat(weight) > 0 ? parseFloat(weight) : '';
        document.getElementById('modal-mb-cost').value = cost ? parseFloat(cost) : '';

        // Booking Date (default to today YYYY-MM-DD)
        const todayStr = new Date().toISOString().split('T')[0];
        document.getElementById('modal-mb-booking-date').value = todayStr;
        document.getElementById('modal-mb-remarks').value = '';

        // Reset Master Box Plant Items
        manualBookingOrderId = orderId;
        manualBookingItems = [];
        const itemsListEl = document.getElementById('modal-mb-items-list');
        if (itemsListEl) itemsListEl.innerHTML = '<div style="font-size:0.76rem; color:var(--color-muted);">Loading items...</div>';
        updateManualTotalsDisplay();

        fetch(`/api/orders/${orderId}/shipment-form`)
            .then(r => r.json())
            .then(data => {
                if (String(manualBookingOrderId) !== String(orderId)) return;
                manualBookingItems = Array.isArray(data.items) ? data.items.map(it => ({
                    product_name: it.product_name || 'Plant Item',
                    sku: it.sku || '',
                    quantity: Math.max(1, parseInt(it.quantity) || 1),
                    unit_price: parseFloat(it.unit_price) || 0,
                    line_total: parseFloat(it.line_total) || 0,
                    selected: true,
                })) : [];

                renderManualBookingItems();
            })
            .catch(() => {
                if (String(manualBookingOrderId) !== String(orderId)) return;
                if (itemsListEl) itemsListEl.innerHTML = '<div style="font-size:0.76rem; color:var(--color-muted);">Unable to load plant items.</div>';
            });

        // Reset errors & calculations
        document.getElementById('modal-mb-error').style.display = 'none';
        document.getElementById('modal-mb-error').textContent = '';
        updateManualModalCalculations();
        if (!trackingUrl && awb) {
            updateManualTrackingUrl();
        }

        // Show Modal
        const modal = document.getElementById('manual-booking-modal');
        const card = modal.querySelector('.manual-booking-card');
        modal.style.display = 'flex';
        requestAnimationFrame(() => {
            modal.style.opacity = '1';
            if (card) card.style.transform = 'scale(1)';
            setTimeout(() => {
                const awbInput = document.getElementById('modal-mb-awb');
                if (awbInput) awbInput.focus();
            }, 60);
        });
    };

    window.closeManualBookingModal = function() {
        const modal = document.getElementById('manual-booking-modal');
        if (!modal) return;
        const card = modal.querySelector('.manual-booking-card');
        modal.style.opacity = '0';
        if (card) card.style.transform = 'scale(0.95)';
        setTimeout(() => {
            modal.style.display = 'none';
        }, 180);
    };

    window.onManualCourierChange = function() {
        const select = document.getElementById('modal-mb-courier-select');
        const customWrap = document.getElementById('modal-mb-custom-courier-wrap');
        const customInput = document.getElementById('modal-mb-custom-courier');

        if (select.value === 'Other') {
            customWrap.style.display = 'block';
            customInput.focus();
        } else {
            customWrap.style.display = 'none';
        }
        updateManualTrackingUrl();
    };

    window.onManualAwbInput = function() {
        updateManualTrackingUrl();
    };

    window.updateManualTrackingUrl = function() {
        const select = document.getElementById('modal-mb-courier-select');
        const customInput = document.getElementById('modal-mb-custom-courier');
        const awb = document.getElementById('modal-mb-awb').value.trim();
        const trackingUrlInput = document.getElementById('modal-mb-tracking-url');

        let courier = select.value === 'Other' ? customInput.value.trim() : select.value;
        courier = courier.toLowerCase();

        if (!awb) {
            trackingUrlInput.placeholder = 'https://...';
            return;
        }

        let generatedUrl = '';
        if (courier.includes('maruti') || courier.includes('shree')) {
            generatedUrl = `https://www.shreemaruticourier.com/track-consignment/?consignment_no=${encodeURIComponent(awb)}`;
        } else if (courier.includes('bluedart') || courier.includes('blue')) {
            generatedUrl = `https://www.bluedart.com/tracking?handler=tracking&awb=${encodeURIComponent(awb)}`;
        } else if (courier.includes('mozo') || courier.includes('shipmozo')) {
            generatedUrl = `https://shipmozo.com/track?awb=${encodeURIComponent(awb)}`;
        } else if (courier.includes('delhivery')) {
            generatedUrl = `https://www.delhivery.com/track/package/${encodeURIComponent(awb)}`;
        } 

        trackingUrlInput.value = generatedUrl;
    };

    window.updateManualModalCalculations = function() {
        const l = parseFloat(document.getElementById('modal-mb-length').value) || 0;
        const w = parseFloat(document.getElementById('modal-mb-width').value) || 0;
        const h = parseFloat(document.getElementById('modal-mb-height').value) || 0;
        const wt = parseFloat(document.getElementById('modal-mb-weight').value) || 0;

        document.getElementById('modal-mb-calc-dead').textContent = formatWeightDisplay(wt);
        document.getElementById('modal-mb-calc-vol').textContent = formatVolumetricDisplay(l, w, h);
    };

    let manualBookingOrderId = null;
    let manualBookingItems = [];

    function updateManualTotalsDisplay() {
        let totalQty = 0;
        let totalAmt = 0;
        manualBookingItems.forEach(it => {
            if (it.selected === false) return;
            totalQty += Math.max(1, parseInt(it.quantity) || 1);
            totalAmt += parseFloat(it.line_total) || 0;
        });
        const qtyEl = document.getElementById('modal-mb-total-qty');
        const amtEl = document.getElementById('modal-mb-total-amount');
        if (qtyEl) qtyEl.textContent = totalQty;
        if (amtEl) amtEl.textContent = '₹' + totalAmt.toFixed(2);
    }

    function renderManualBookingItems() {
        const listEl = document.getElementById('modal-mb-items-list');
        if (!listEl) return;

        if (!manualBookingItems.length) {
            listEl.innerHTML = '<div style="font-size:0.76rem; color:var(--color-muted);">No plant items configured.</div>';
            updateManualTotalsDisplay();
            return;
        }

        const escMbHtml = str => String(str ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
        listEl.innerHTML = manualBookingItems.map((it, idx) => {
            const isChecked = it.selected !== false;
            return `
            <div id="modal-mb-item-row-${idx}" style="display:flex; align-items:center; justify-content:space-between; gap:8px; padding:6px 8px; background:var(--color-surface); border:1px solid var(--color-border); border-radius:6px; font-size:0.78rem; opacity:${isChecked ? '1' : '0.45'};">
                <input type="checkbox" ${isChecked ? 'checked' : ''} id="modal-mb-item-cb-${idx}" onchange="onManualItemToggle(${idx}, this.checked)" style="width:14px; height:14px; cursor:pointer; accent-color:var(--color-brand); flex-shrink:0;" title="Include or remove item from master box">
                <div style="min-width:0; flex:1;">
                    <div style="font-weight:600; color:var(--color-text); white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">${escMbHtml(it.product_name)}</div>
                    <div style="font-size:0.70rem; color:var(--color-muted);">${it.sku ? escMbHtml(it.sku) + ' · ' : ''}₹${parseFloat(it.unit_price).toFixed(2)} / unit</div>
                </div>
                <div style="display:flex; align-items:center; gap:6px;">
                    <input type="number" min="1" step="1" value="${it.quantity}" ${isChecked ? '' : 'disabled'} id="modal-mb-item-qty-${idx}" class="form-control" style="width:68px; padding:4px 6px; font-size:0.78rem; text-align:center; font-family:'IBM Plex Mono',monospace;" oninput="onManualItemQtyChange(${idx}, this.value)">
                    <strong id="modal-mb-item-total-${idx}" style="min-width:74px; text-align:right; font-family:'IBM Plex Mono',monospace; color:var(--color-text);">₹${isChecked ? parseFloat(it.line_total).toFixed(2) : '0.00'}</strong>
                </div>
            </div>
            `;
        }).join('');

        updateManualTotalsDisplay();
    }

    window.onManualItemToggle = function(idx, checked) {
        const it = manualBookingItems[idx];
        if (!it) return;
        it.selected = !!checked;
        const row = document.getElementById(`modal-mb-item-row-${idx}`);
        const qtyInput = document.getElementById(`modal-mb-item-qty-${idx}`);
        const lineEl = document.getElementById(`modal-mb-item-total-${idx}`);
        if (row) row.style.opacity = it.selected ? '1' : '0.45';
        if (qtyInput) qtyInput.disabled = !it.selected;
        if (lineEl) lineEl.textContent = it.selected ? ('₹' + parseFloat(it.line_total).toFixed(2)) : '₹0.00';
        updateManualTotalsDisplay();
    };

    window.onManualItemQtyChange = function(idx, rawVal) {
        const it = manualBookingItems[idx];
        if (!it) return;
        const qty = Math.max(1, parseInt(rawVal) || 1);
        it.quantity = qty;
        it.line_total = parseFloat((qty * it.unit_price).toFixed(2));

        const lineEl = document.getElementById(`modal-mb-item-total-${idx}`);
        if (lineEl && it.selected !== false) lineEl.textContent = '₹' + it.line_total.toFixed(2);
        updateManualTotalsDisplay();
    };

    window.submitManualBooking = function() {
        const orderId = document.getElementById('modal-mb-order-id').value;
        if (!orderId) return;

        const select = document.getElementById('modal-mb-courier-select');
        const customInput = document.getElementById('modal-mb-custom-courier');
        let courierName = select.value === 'Other' ? customInput.value.trim() : select.value.trim();
        const awbNumber = document.getElementById('modal-mb-awb').value.trim();
        const trackingUrl = document.getElementById('modal-mb-tracking-url').value.trim();
        const bookingDate = document.getElementById('modal-mb-booking-date').value;
        const length = parseFloat(document.getElementById('modal-mb-length').value) || null;
        const width = parseFloat(document.getElementById('modal-mb-width').value) || null;
        const height = parseFloat(document.getElementById('modal-mb-height').value) || null;
        const weight = parseFloat(document.getElementById('modal-mb-weight').value) || null;
        const shippingCost = document.getElementById('modal-mb-cost').value !== '' ? parseFloat(document.getElementById('modal-mb-cost').value) : null;
        const remarks = document.getElementById('modal-mb-remarks').value.trim();
        const selectedItems = manualBookingItems
            .filter(it => it.selected !== false)
            .map(it => ({
                product_name: it.product_name,
                sku: it.sku,
                quantity: Math.max(1, parseInt(it.quantity) || 1),
                unit_price: parseFloat(it.unit_price) || 0,
                line_total: parseFloat(it.line_total) || 0,
            }));

        const errBox = document.getElementById('modal-mb-error');
        errBox.style.display = 'none';
        errBox.textContent = '';

        if (manualBookingItems.length > 0 && selectedItems.length === 0) {
            errBox.textContent = 'Please select at least one item in the master box.';
            errBox.style.display = 'block';
            return;
        }

        if (!courierName) {
            errBox.textContent = 'Please specify a courier partner.';
            errBox.style.display = 'block';
            return;
        }

        if (!awbNumber) {
            errBox.textContent = 'Please enter an AWB / Tracking number.';
            errBox.style.display = 'block';
            return;
        }

        const saveBtn = document.getElementById('modal-mb-save-btn');
        const saveText = document.getElementById('modal-mb-save-text');
        saveBtn.disabled = true;
        saveText.textContent = 'Saving...';

        fetch(`/orders/${orderId}/manual-booking`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                courier_name: courierName,
                awb_number: awbNumber,
                tracking_url: trackingUrl,
                booking_date: bookingDate,
                length: length,
                width: width,
                height: height,
                weight: weight,
                shipping_cost: shippingCost,
                box_pack_size: selectedItems.length ? selectedItems[0].quantity : null,
                items: selectedItems.length ? selectedItems : null,
                remarks: remarks
            })
        })
        .then(response => {
            if (!response.ok) {
                return response.json().then(err => { throw err; });
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                updateOrderRowAfterManualBooking(orderId, data.order);
                closeManualBookingModal();
                if (typeof window.showToast === 'function') {
                    window.showToast(data.message || 'Order booked successfully!', 'success');
                } else if (typeof showSuccessToast === 'function') {
                    showSuccessToast(data.message || 'Order booked successfully!');
                }
            } else {
                errBox.textContent = data.message || 'Failed to save manual booking.';
                errBox.style.display = 'block';
            }
        })
        .catch(err => {
            console.error(err);
            let msg = err.message || 'Failed to save manual booking.';
            if (err.errors) {
                msg = Object.values(err.errors).flat().join('\n');
            }
            errBox.textContent = msg;
            errBox.style.display = 'block';
        })
        .finally(() => {
            saveBtn.disabled = false;
            saveText.textContent = 'Save Booking';
        });
    };

    window.copyAwbFromRow = function(btn, evt) {
        if (evt) {
            evt.preventDefault();
            evt.stopPropagation();
        }
        if (!btn) return;
        const awb = btn.getAttribute('data-awb') || '';
        if (!awb) return;
        if (typeof window.copyAwbToClipboard === 'function') {
            window.copyAwbToClipboard(awb);
        }
        if (!btn.dataset.origHtml) {
            btn.dataset.origHtml = btn.innerHTML;
        }
        btn.classList.add('is-copied');
        btn.title = 'Copied!';
        btn.innerHTML = '<svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>';
        clearTimeout(btn._copyResetTimer);
        btn._copyResetTimer = setTimeout(() => {
            btn.classList.remove('is-copied');
            btn.title = 'Copy AWB';
            if (btn.dataset.origHtml) {
                btn.innerHTML = btn.dataset.origHtml;
            }
        }, 1400);
    };

    window.updateOrderRowAfterManualBooking = function(orderId, orderData) {
        const tr = document.getElementById(`order-row-${orderId}`) || document.querySelector(`tr[data-id="${orderId}"]`);
        if (!tr) return;

        // 1. Update Shipping Status Cell (td index 6)
        const shippingStatusCell = tr.cells[6];
        if (shippingStatusCell) {
            const courier = orderData.courier_name || '';
            const awb = orderData.awb_number || '';
            const trackingUrl = orderData.tracking_url || '#';

            shippingStatusCell.innerHTML = `
                <div style="display:flex; align-items:center; gap:5px; flex-wrap:wrap;">
                    <div style="font-weight:700; font-size:0.80rem; color:#3B82F6; margin-bottom:1px; letter-spacing:0.3px;">
                        BOOKED
                    </div>
                </div>
                <div style="font-size:0.70rem; line-height:1.1; margin-top:1px;">
                    ${courier ? `<span class="muted" style="font-weight:500;">${courier}</span> · ` : ''}
                    <a href="${trackingUrl}" target="_blank" rel="noopener noreferrer" onclick="copyAwbToClipboard('${awb}')" style="font-family:'IBM Plex Mono',monospace; font-weight:600; text-decoration:underline; color:var(--color-brand);" title="Track Order & Copy AWB">
                        ${awb}
                    </a>
                    ${awb ? `<button type="button" class="btn-copy-awb" data-awb="${awb}" onclick="copyAwbFromRow(this, event)" title="Copy AWB" aria-label="Copy AWB ${awb}"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg></button>` : ''}
                </div>
            `;
        }

        // 2. Update Dimensions Cell (td index 7 or #dim-cell-${orderId})
        const dimCell = document.getElementById(`dim-cell-${orderId}`);
        const dimBtn = document.getElementById(`dim-btn-${orderId}`);
        if (dimCell) {
            const dimsEl = dimCell.querySelector('.dim-text-dims');
            const deadEl = dimCell.querySelector('.dim-text-dead .val');
            const volEl = dimCell.querySelector('.dim-text-vol .val');

            if (dimsEl) dimsEl.textContent = `${orderData.length} x ${orderData.width} x ${orderData.height} (cm)`;
            if (deadEl) deadEl.textContent = formatWeightDisplay(orderData.weight);
            if (volEl) volEl.textContent = formatVolumetricDisplay(orderData.length, orderData.width, orderData.height);
        }
        if (dimBtn) {
            dimBtn.setAttribute('data-booked', '1');
            dimBtn.setAttribute('data-length', orderData.length);
            dimBtn.setAttribute('data-width', orderData.width);
            dimBtn.setAttribute('data-height', orderData.height);
            dimBtn.setAttribute('data-weight', orderData.weight);
        }

        // 3. Update Action Menu Dropdown (#options-menu-${orderId})
        const menu = document.getElementById(`options-menu-${orderId}`);
        if (menu) {
            const manifestUrl = `/manifest/order/${orderId}/manifest`;
            const cancelUrl = `/manifest/order/${orderId}/cancel-booking`;
            menu.innerHTML = `
                <a class="dropdown-item" href="/orders/${orderId}" style="display:flex; align-items:center; gap:6px; padding:6px 10px; font-size:0.76rem; color:var(--color-text); text-decoration:none; transition:background 120ms ease;">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    View Details
                </a>
                <button type="button" class="dropdown-item" style="display:flex; align-items:center; gap:6px; width:100%; text-align:left; border:none; background:none; padding:6px 10px; font-size:0.76rem; color:var(--color-text); cursor:pointer; transition:background 120ms ease;" onclick="confirmDownloadLabels([${orderId}])">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    Download Label
                </button>
                <button type="button" class="dropdown-item" style="display:flex; align-items:center; gap:6px; width:100%; text-align:left; border:none; background:none; padding:6px 10px; font-size:0.76rem; color:var(--color-text); cursor:pointer; transition:background 120ms ease;" onclick="cancelBooking(${orderId}, '${cancelUrl}')">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                    Cancel Shipment
                </button>
                <button type="button" class="dropdown-item" style="display:flex; align-items:center; gap:6px; width:100%; text-align:left; border:none; background:none; padding:6px 10px; font-size:0.76rem; color:var(--color-text); cursor:pointer; transition:background 120ms ease;" onclick="manifestOrder(${orderId}, '${manifestUrl}')">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
                    Manifest
                </button>
            `;
        }

        // 4. Update row checkbox data
        const cb = tr.querySelector('.row-cb');
        if (cb) {
            cb.setAttribute('data-shipment-status', 'booked');
        }

        // 5. Flash row feedback
        tr.style.transition = 'background 300ms ease';
        const originalBg = tr.style.background || '';
        tr.style.background = 'rgba(59, 130, 246, 0.12)';
        setTimeout(() => {
            tr.style.background = originalBg;
        }, 1200);
    };

    /* ── Order Notes Modal Logic ─────────────────────── */
    function escapeNoteHtml(text) {
        if (!text) return '';
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return String(text).replace(/[&<>"']/g, function(m) { return map[m]; });
    }

    window.openOrderNotesModal = function(orderId, orderNumber, event) {
        if (event) {
            event.stopPropagation();
        }

        // Close any open dropdown menus
        document.querySelectorAll('.dropdown-menu').forEach(m => m.style.display = 'none');

        const modal = document.getElementById('modal-order-notes');
        const card = modal ? modal.querySelector('.order-notes-card') : null;
        if (!modal || !card) return;

        document.getElementById('modal-notes-order-id').value = orderId;
        document.getElementById('modal-notes-ordernum').textContent = orderNumber ? `#${orderNumber}` : `#${orderId}`;
        const inputEl = document.getElementById('modal-notes-input');
        if (inputEl) inputEl.value = '';
        
        const errBox = document.getElementById('modal-notes-error');
        if (errBox) {
            errBox.textContent = '';
            errBox.style.display = 'none';
        }

        const listEl = document.getElementById('modal-notes-list');
        listEl.innerHTML = `
            <div style="text-align:center; padding:35px 10px; color:var(--color-muted); font-size:0.82rem;">
                <div style="display:inline-block; width:20px; height:20px; border:2px solid var(--color-border); border-top-color:var(--color-brand); border-radius:50%; animation:spin 0.8s linear infinite; margin-bottom:8px;"></div>
                <div>Loading notes...</div>
            </div>
        `;

        modal.style.display = 'flex';
        requestAnimationFrame(() => {
            modal.style.opacity = '1';
            card.style.transform = 'scale(1)';
            if (inputEl) inputEl.focus();
        });

        fetch(`/orders/${orderId}/notes`, {
            headers: {
                'Accept': 'application/json'
            }
        })
        .then(res => {
            if (!res.ok) throw new Error('Failed to load notes');
            return res.json();
        })
        .then(data => {
            renderOrderNotes(data.notes || []);
        })
        .catch(err => {
            console.error(err);
            listEl.innerHTML = `
                <div style="text-align:center; padding:25px 15px; color:#dc2626; font-size:0.80rem;">
                    Failed to load notes. Please close and try again.
                </div>
            `;
        });
    };

    window.closeOrderNotesModal = function() {
        const modal = document.getElementById('modal-order-notes');
        const card = modal ? modal.querySelector('.order-notes-card') : null;
        if (!modal || !card) return;

        modal.style.opacity = '0';
        card.style.transform = 'scale(0.95)';
        setTimeout(() => {
            modal.style.display = 'none';
        }, 180);
    };

    function renderOrderNotes(notes) {
        const listEl = document.getElementById('modal-notes-list');
        if (!listEl) return;

        if (!notes || notes.length === 0) {
            listEl.innerHTML = `
                <div id="modal-notes-empty" style="text-align:center; padding:32px 16px; color:var(--color-muted); font-size:0.82rem; background:var(--color-surface-alt, rgba(0,0,0,0.02)); border:1px dashed var(--color-border); border-radius:10px;">
                    <div style="font-size:1.4rem; margin-bottom:6px;">📝</div>
                    <div style="font-weight:600; color:var(--color-text);">No notes added yet</div>
                    <div style="font-size:0.75rem; margin-top:2px;">Type a shipment update or remark below.</div>
                </div>
            `;
            return;
        }

        let html = '';
        notes.forEach(n => {
            html += `
                <div class="note-item" style="background:var(--color-surface-alt, rgba(0,0,0,0.02)); border:1px solid var(--color-border); border-radius:8px; padding:9px 12px;">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:4px;">
                        <span style="font-weight:700; font-size:0.78rem; color:var(--color-text);">${escapeNoteHtml(n.user_name)}</span>
                        <span style="font-size:0.71rem; color:var(--color-muted);" title="${escapeNoteHtml(n.created_at_formatted)}">${escapeNoteHtml(n.created_at_human || n.created_at_formatted)}</span>
                    </div>
                    <div style="font-size:0.82rem; color:var(--color-text); line-height:1.4; white-space:pre-wrap; word-break:break-word;">${escapeNoteHtml(n.note)}</div>
                </div>
            `;
        });

        listEl.innerHTML = html;
        listEl.scrollTop = listEl.scrollHeight;
    }

    window.submitOrderNote = function() {
        const orderId = document.getElementById('modal-notes-order-id').value;
        const inputEl = document.getElementById('modal-notes-input');
        const noteText = inputEl ? inputEl.value.trim() : '';
        const errBox = document.getElementById('modal-notes-error');
        const saveBtn = document.getElementById('modal-notes-save-btn');
        const saveText = document.getElementById('modal-notes-save-text');

        if (!orderId) return;

        if (!noteText) {
            if (errBox) {
                errBox.textContent = 'Please enter a note before saving.';
                errBox.style.display = 'block';
            }
            if (inputEl) inputEl.focus();
            return;
        }

        if (errBox) {
            errBox.textContent = '';
            errBox.style.display = 'none';
        }

        saveBtn.disabled = true;
        saveText.textContent = 'Saving...';

        const csrfToken = document.querySelector('meta[name="csrf-token"]') 
            ? document.querySelector('meta[name="csrf-token"]').getAttribute('content') 
            : '';

        fetch(`/orders/${orderId}/notes`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({ note: noteText })
        })
        .then(res => {
            if (!res.ok) {
                return res.json().then(e => { throw e; });
            }
            return res.json();
        })
        .then(data => {
            if (data.success && data.note) {
                inputEl.value = '';
                
                // Remove empty state if present
                const emptyEl = document.getElementById('modal-notes-empty');
                if (emptyEl) emptyEl.remove();

                // Append new note
                const listEl = document.getElementById('modal-notes-list');
                const newNoteDiv = document.createElement('div');
                newNoteDiv.className = 'note-item';
                newNoteDiv.style.cssText = 'background:var(--color-surface-alt, rgba(0,0,0,0.02)); border:1px solid var(--color-border); border-radius:8px; padding:9px 12px;';
                newNoteDiv.innerHTML = `
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:4px;">
                        <span style="font-weight:700; font-size:0.78rem; color:var(--color-text);">${escapeNoteHtml(data.note.user_name)}</span>
                        <span style="font-size:0.71rem; color:var(--color-muted);" title="${escapeNoteHtml(data.note.created_at_formatted)}">${escapeNoteHtml(data.note.created_at_human || data.note.created_at_formatted)}</span>
                    </div>
                    <div style="font-size:0.82rem; color:var(--color-text); line-height:1.4; white-space:pre-wrap; word-break:break-word;">${escapeNoteHtml(data.note.note)}</div>
                `;
                listEl.appendChild(newNoteDiv);
                listEl.scrollTop = listEl.scrollHeight;

                // Update row note badge & button
                const countBadge = document.getElementById(`order-note-count-${orderId}`);
                const noteBtn = document.getElementById(`order-note-btn-${orderId}`);
                const newCount = data.notes_count || 1;

                if (countBadge) {
                    countBadge.textContent = newCount;
                    countBadge.style.display = 'inline-block';
                }
                if (noteBtn) {
                    noteBtn.style.background = 'rgba(34, 197, 94, 0.12)';
                    noteBtn.style.borderColor = 'rgba(34, 197, 94, 0.4)';
                    noteBtn.style.color = '#15803d';
                    noteBtn.setAttribute('title', `${newCount} note${newCount > 1 ? 's' : ''}`);
                }

                if (typeof window.showToast === 'function') {
                    window.showToast('Note added successfully.', 'success');
                } else if (typeof showSuccessToast === 'function') {
                    showSuccessToast('Note added successfully.');
                }
            } else {
                throw new Error(data.message || 'Failed to add note');
            }
        })
        .catch(err => {
            console.error(err);
            let msg = err.message || 'Failed to save note.';
            if (err.errors && err.errors.note) {
                msg = Array.isArray(err.errors.note) ? err.errors.note.join(', ') : err.errors.note;
            }
            if (errBox) {
                errBox.textContent = msg;
                errBox.style.display = 'block';
            }
        })
        .finally(() => {
            saveBtn.disabled = false;
            saveText.textContent = 'Save Note';
        });
    };

    // Backdrop click & key listener
    document.addEventListener('DOMContentLoaded', function() {
        const notesModal = document.getElementById('modal-order-notes');
        if (notesModal) {
            notesModal.addEventListener('click', function(e) {
                if (e.target === notesModal) {
                    closeOrderNotesModal();
                }
            });
        }

        const notesInput = document.getElementById('modal-notes-input');
        if (notesInput) {
            notesInput.addEventListener('keydown', function(e) {
                if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
                    e.preventDefault();
                    submitOrderNote();
                }
            });
        }

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                const modal = document.getElementById('modal-order-notes');
                if (modal && modal.style.display === 'flex') {
                    closeOrderNotesModal();
                }
            }
        });

        const dimModal = document.getElementById('edit-dimensions-modal');
        if (dimModal) {
            dimModal.addEventListener('click', function(e) {
                if (e.target === dimModal) {
                    closeEditDimensionsModal();
                }
            });
        }

        const manualModal = document.getElementById('manual-booking-modal');
        if (manualModal) {
            manualModal.addEventListener('click', function(e) {
                if (e.target === manualModal) {
                    closeManualBookingModal();
                }
            });
        }

        // Enter key inside dimensions modal to submit
        ['modal-dim-length', 'modal-dim-width', 'modal-dim-height', 'modal-dim-weight'].forEach(id => {
            const el = document.getElementById(id);
            if (el) {
                el.addEventListener('keydown', function(e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        submitDimensionsModal();
                    }
                });
            }
        });

        // Enter key inside manual booking modal to submit
        ['modal-mb-awb', 'modal-mb-tracking-url', 'modal-mb-custom-courier', 'modal-mb-length', 'modal-mb-width', 'modal-mb-height', 'modal-mb-weight', 'modal-mb-cost', 'modal-mb-remarks'].forEach(id => {
            const el = document.getElementById(id);
            if (el) {
                el.addEventListener('keydown', function(e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        submitManualBooking();
                    }
                });
            }
        });
    });

    window.getSingleSuggestion = function(orderId, btnEl) {
        const container = btnEl ? btnEl.closest('.shipment-suggestion') : document.querySelector(`.shipment-suggestion[data-order-id="${orderId}"]`);
        if (container) {
            container.innerHTML = '<span class="muted" style="font-size:0.8rem;">Loading...</span>';
        }
        fetch(`/orders/${orderId}/suggestion`)
            .then(response => {
                if (!response.ok) throw new Error('Failed');
                return response.json();
            })
            .then(data => {
                if (data.success && data.suggestion && container) {
                    container.innerHTML = data.suggestion;
                } else if (container) {
                    container.innerHTML = '—';
                }
            })
            .catch(() => {
                if (container) {
                    container.innerHTML = '<span style="color: var(--color-danger); font-size: 0.8rem;">Error</span>';
                }
            });
    };

    window.getAllSuggestions = function() {
        const containers = document.querySelectorAll('.shipment-suggestion[data-order-id]');
        containers.forEach(el => {
            const orderId = el.getAttribute('data-order-id');
            el.innerHTML = '<span class="muted" style="font-size:0.8rem;">Loading...</span>';
            
            fetch(`/orders/${orderId}/suggestion`)
                .then(response => {
                    if (!response.ok) throw new Error('Failed');
                    return response.json();
                })
                .then(data => {
                    if (data.success && data.suggestion) {
                        el.innerHTML = data.suggestion;
                    } else {
                        el.innerHTML = '—';
                    }
                })
                .catch(() => {
                    el.innerHTML = '<span style="color: var(--color-danger); font-size: 0.8rem;">Error</span>';
                });
        });
    };

    window.refreshTrackingStatuses = function() {
        const btn = document.getElementById('btn-refresh-tracking');
        if (!btn) return;

        const originalContent = btn.innerHTML;
        btn.disabled = true;
        btn.style.opacity = '0.7';
        btn.style.cursor = 'not-allowed';
        btn.innerHTML = `
            <svg style="animation: spin 1s linear infinite;" xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="12" y1="2" x2="12" y2="6"></line>
                <line x1="12" y1="18" x2="12" y2="22"></line>
                <line x1="4.93" y1="4.93" x2="7.76" y2="7.76"></line>
                <line x1="16.24" y1="16.24" x2="19.07" y2="19.07"></line>
                <line x1="2" y1="12" x2="6" y2="12"></line>
                <line x1="18" y1="12" x2="22" y2="12"></line>
                <line x1="4.93" y1="19.07" x2="7.76" y2="16.24"></line>
                <line x1="16.24" y1="7.76" x2="19.07" y2="4.93"></line>
            </svg>
            <span>Refreshing...</span>
        `;

        const activeProjectId = '{{ session('active_project_id') ?: request('project_id', '') }}';

        fetch('{{ route("orders.refresh-tracking") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                project_id: activeProjectId || null
            })
        })
        .then(response => {
            if (!response.ok) {
                return response.json().then(err => { throw new Error(err.message || 'Server error occurred'); });
            }
            return response.json();
        })
        .then(data => {
            const msg = data.message || 'Tracking statuses refreshed successfully.';
            if (typeof window.customAlert === 'function') {
                window.customAlert({
                    title: 'Tracking Refresh',
                    message: msg,
                    isDanger: false
                }, function() {
                    window.location.reload();
                });
            } else {
                alert(msg);
                window.location.reload();
            }
        })
        .catch(err => {
            console.error('Refresh tracking error:', err);
            const errMsg = err.message || 'Failed to refresh tracking statuses.';
            if (typeof window.customAlert === 'function') {
                window.customAlert({
                    title: 'Refresh Failed',
                    message: errMsg,
                    isDanger: true
                });
            } else {
                alert(errMsg);
            }
        })
        .finally(() => {
            btn.disabled = false;
            btn.style.opacity = '1';
            btn.style.cursor = 'pointer';
            btn.innerHTML = originalContent;
        });
    };

    // ── Clear selection ──────────────────────────────────────────────
    window.clearSelection = function () {
        sessionStorage.removeItem(STORAGE_KEY);
        document.querySelectorAll('.row-cb').forEach(cb => {
            cb.checked = false;
            cb.closest('tr').classList.remove('is-selected');
        });
        selectAll.checked = false;
        selectAll.indeterminate = false;
        updateBar();
    };

    // Standalone Cancel Booking and Manifest triggers to avoid nesting
    window.cancelBooking = function(orderId, actionUrl) {
        window.customConfirm({
            title: 'Cancel Booking',
            message: 'Cancel this shipment booking? This will revert the order to not booked status.',
            isDanger: true,
            showInput: true,
            inputLabel: 'Cancellation Reason',
            inputPlaceholder: 'Enter reason for cancellation...'
        }, function(reason) {
            const form = document.getElementById('cancel-booking-single-form');
            form.action = actionUrl;
            const reasonInput = document.getElementById('cancel-booking-reason');
            if (reasonInput) {
                reasonInput.value = reason || '';
            }
            form.submit();
        });
    };

    window.manifestOrder = function(orderId, actionUrl) {
        window.customConfirm({
            title: 'Manifest Shipment',
            message: 'Are you sure you want to manifest this order?',
            isDanger: false
        }, function() {
            const form = document.getElementById('manifest-single-form');
            form.action = actionUrl;
            form.submit();
        });
    };

    // Intercept Enter key inside dimension inputs to blur and save instead of submitting form
    document.addEventListener('keydown', function(event) {
        if (event.target && event.target.classList.contains('dim-input') && event.key === 'Enter') {
            event.preventDefault();
            event.target.blur();
        }
    });

    // Add bottom padding when bulk bar visible so content isn't hidden
    const observer = new MutationObserver(() => {
        document.body.style.paddingBottom = bulkBar.classList.contains('is-visible') ? '80px' : '';
    });
    observer.observe(bulkBar, { attributes: true, attributeFilter: ['class'] });
})();

// ══════════════════════════════════════════════════════════════
//  Create Shipment Modal Logic
// ══════════════════════════════════════════════════════════════
(function () {
    'use strict';

    /* ── Inject keyframe animation ─────────────────── */
    const style = document.createElement('style');
    style.textContent = `
        @keyframes cs-spin { to { transform: rotate(360deg); } }
        .cs-courier-row {
            display: flex; align-items: center; gap: 14px;
            padding: 14px 16px; border: 1px solid var(--color-border);
            border-radius: 10px; cursor: pointer;
            transition: border-color 140ms, background 140ms;
            background: var(--color-surface);
        }
        .cs-courier-row:hover { background: var(--color-surface-alt); }
        .cs-courier-row.selected {
            border-color: var(--color-brand);
            background: var(--color-brand-soft);
        }
        .cs-courier-row.unavailable {
            opacity: 0.6; cursor: default;
            background: var(--color-surface-alt);
        }
        .cs-badge-serviceable {
            display: inline-flex; align-items: center; gap: 4px;
            padding: 2px 8px; border-radius: 999px; font-size: 0.72rem; font-weight: 700;
            background: #dcfce7; color: #16a34a;
        }
        .cs-badge-unavailable {
            display: inline-flex; align-items: center; gap: 4px;
            padding: 2px 8px; border-radius: 999px; font-size: 0.72rem; font-weight: 700;
            background: var(--color-danger-soft, #fee2e2); color: var(--color-danger, #dc2626);
        }
    `;
    document.head.appendChild(style);

    /* ── State ─────────────────────────────────────── */
    let csOrderId        = null;
    let csOrderData      = null;
    let csSelectedCourier = null;
    let csItemSelections = {};     // { itemId: selectedQty }
    const CSRF = () => document.querySelector('meta[name="csrf-token"]').content;

    /* ── DOM refs ──────────────────────────────────── */
    const overlay      = document.getElementById('create-shipment-overlay');
    const loading      = document.getElementById('cs-loading');
    const secItems     = document.getElementById('cs-section-items');
    const secPackage   = document.getElementById('cs-section-package');
    const secRates     = document.getElementById('cs-section-rates');
    const itemsTbody   = document.getElementById('cs-items-tbody');
    const ratesList    = document.getElementById('cs-rates-list');
    const submitBtn    = document.getElementById('cs-submit-btn');
    const footerInfo   = document.getElementById('cs-footer-info');

    /* ── Open modal ────────────────────────────────── */
    window.openCreateShipmentModal = function (orderId) {
        csOrderId         = orderId;
        csOrderData       = null;
        csSelectedCourier = null;
        csItemSelections  = {};

        // Reset UI
        loading.style.display    = 'block';
        secItems.style.display   = 'none';
        secPackage.style.display = 'none';
        secRates.style.display   = 'none';
        ratesList.innerHTML      = `<div id="cs-rates-placeholder" style="text-align:center; padding:28px; border:1px dashed var(--color-border); border-radius:10px; color:var(--color-muted); font-size:0.86rem;">Fill in package details above then click <strong>Check Rates</strong></div>`;
        submitBtn.disabled       = true;
        submitBtn.style.opacity  = '0.5';
        submitBtn.style.cursor   = 'not-allowed';
        footerInfo.textContent   = '';
        document.getElementById('cs-weight-info').textContent = '';
        ['cs-weight','cs-length','cs-width','cs-height'].forEach(id => document.getElementById(id).value = '');
        document.getElementById('cs-warehouse').value = "{{ isset($warehouses) ? ($warehouses->firstWhere('is_default', true)->warehouse_id ?? auth()->user()->warehouse ?? '') : (auth()->user()->warehouse ?? '') }}";
        document.getElementById('cs-order-badge').textContent = '#…';

        overlay.style.display = 'flex';
        document.body.style.overflow = 'hidden';

        // Fetch order data
        fetch(`/api/orders/${orderId}/shipment-form`, {
            headers: { 'X-CSRF-TOKEN': CSRF() }
        })
        .then(r => r.json())
        .then(data => {
            csOrderData = data;
            populateModal(data);
        })
        .catch(err => {
            loading.textContent = 'Failed to load order data.';
            console.error(err);
        });
    };

    /* ── Close modal ───────────────────────────────── */
    window.closeCreateShipmentModal = function () {
        overlay.style.display = 'none';
        document.body.style.overflow = '';
    };

    // Close on overlay click
    overlay.addEventListener('click', function (e) {
        if (e.target === overlay) closeCreateShipmentModal();
    });

    /* ── Populate modal with order data ────────────── */
    function populateModal(data) {
        loading.style.display = 'none';

        // Header badge
        document.getElementById('cs-order-badge').textContent = '#' + data.order_number;

        // Order info
        document.getElementById('cs-customer-name').textContent = data.customer_name || '—';
        let addrHtml = '';
        if (data.address_line1) {
            addrHtml = data.address_line1 + 
                (data.address_line2 ? '<br>' + data.address_line2 : '') +
                (data.landmark ? '<br><span style="font-size:0.75rem; color:var(--color-brand);"><strong>Landmark:</strong> ' + data.landmark + '</span>' : '');
        } else if (data.shipping_address) {
            addrHtml = data.shipping_address;
        }
        document.getElementById('cs-address').innerHTML = [
            data.city, data.pincode ? '— ' + data.pincode : ''
        ].filter(Boolean).join(' ') + (addrHtml ? '<br>' + addrHtml : '');
        document.getElementById('cs-order-value').textContent = '₹' + parseFloat(data.amount || 0).toFixed(2);

        const packSize = parseInt(data.box_pack_size || 1);
        const packPill = document.getElementById('cs-box-pack-size-pill');
        if (packPill) {
            packPill.textContent = `📦 Box Pack Size: ${packSize} ${packSize === 1 ? 'unit' : 'units'}`;
        }
        const boxSizeInfo = document.getElementById('cs-box-size-info');
        if (boxSizeInfo) {
            boxSizeInfo.textContent = `(Pack Size: ${packSize})`;
        }

        // Pre-fill dimensions & weight (from saved order data)
        if (data.weight > 0) document.getElementById('cs-weight').value = data.weight; // already grams from DB
        if (data.length > 0) document.getElementById('cs-length').value = data.length;
        if (data.width  > 0) document.getElementById('cs-width').value  = data.width;
        if (data.height > 0) document.getElementById('cs-height').value = data.height;
        updateWeightInfo();

        // Items table
        itemsTbody.innerHTML = '';
        csItemSelections = {};
        const selectAllCb = document.getElementById('cs-select-all');
        if (selectAllCb) selectAllCb.checked = true;

        if (!data.items || data.items.length === 0) {
            itemsTbody.innerHTML = '<tr><td colspan="5" style="padding:14px; text-align:center; color:var(--color-muted);">No items found for this order.</td></tr>';
        } else {
            data.items.forEach(item => {
                const itemQty = parseInt(item.quantity) || 1;
                const unitPrice = parseFloat(item.unit_price) || 0;
                const lineTotal = parseFloat(item.line_total) || (itemQty * unitPrice);

                csItemSelections[item.id] = {
                    id:           item.id,
                    product_name: item.product_name,
                    sku:          item.sku,
                    quantity:     itemQty,
                    max_qty:      item.max_qty || itemQty,
                    unit_price:   unitPrice,
                    line_total:   lineTotal,
                    selected:     true
                };

                const tr = document.createElement('tr');
                tr.id = `cs-item-row-${item.id}`;
                tr.style.borderTop = '1px solid var(--color-border)';
                tr.style.transition = 'background 0.15s ease, opacity 0.15s ease';
                tr.innerHTML = `
                    <td style="padding:4px 8px; text-align:center; vertical-align:middle;">
                        <input type="checkbox" checked data-item-id="${item.id}" id="cs-cb-${item.id}" class="cs-item-cb"
                            style="width:14px; height:14px; cursor:pointer; accent-color:var(--color-brand);"
                            onchange="csItemToggle(${item.id}, this.checked)">
                    </td>
                    <td style="padding:4px 8px; font-weight:600; vertical-align:middle; font-size:0.84rem;">
                        <div style="display:flex; align-items:center; gap:6px;">
                            <span style="font-size:0.95rem; line-height:1;">🌿</span>
                            <span style="color:var(--color-text);">${item.product_name || 'Plant Item'}</span>
                        </div>
                    </td>
                    <td style="padding:4px 8px; vertical-align:middle; white-space:nowrap;">
                        <span style="display:inline-block; white-space:nowrap; background:var(--color-surface-alt); border:1px solid var(--color-border); padding:2px 6px; border-radius:4px; font-family:'IBM Plex Mono',monospace; font-size:0.76rem; font-weight:600; color:var(--color-text); letter-spacing:0.02em;">${item.sku || '—'}</span>
                    </td>
                    <td id="cs-pack-qty-${item.id}" style="padding:4px 8px; text-align:right; font-weight:700; font-family:'IBM Plex Mono',monospace; font-size:0.84rem; color:var(--color-muted); vertical-align:middle; white-space:nowrap;">
                        ${itemQty}
                    </td>
                    <td style="padding:4px 8px; text-align:right; vertical-align:middle; white-space:nowrap;">
                        <input type="number" value="${itemQty}" min="1"
                            id="cs-ship-qty-${item.id}" data-item-id="${item.id}"
                            oninput="csQtyChange(${item.id}, this.value)"
                            style="width:65px; height:24px; padding:2px 6px; border-radius:4px; border:1px solid var(--color-border); text-align:right; font-size:0.84rem; font-weight:700; font-family:'IBM Plex Mono',monospace; background:var(--color-surface); color:var(--color-text); box-sizing:border-box;">
                    </td>
                `;
                itemsTbody.appendChild(tr);
            });
        }
        updateDeclaredValue();

        // Show all sections
        secItems.style.display   = 'block';
        secPackage.style.display = 'block';
        secRates.style.display   = 'block';
    }

    /* ── Item checkbox toggle ──────────────────────── */
    window.csItemToggle = function (itemId, checked) {
        if (!csItemSelections[itemId]) return;
        csItemSelections[itemId].selected = checked;

        const row = document.getElementById('cs-item-row-' + itemId);
        const qtyInput = document.getElementById('cs-ship-qty-' + itemId);
        if (qtyInput) qtyInput.disabled = !checked;
        if (row) {
            row.style.opacity = checked ? '1' : '0.45';
            row.style.background = checked ? '' : 'var(--color-surface-alt)';
        }

        // Update Select All checkbox state
        const allCbs = document.querySelectorAll('.cs-item-cb');
        const checkedCbs = document.querySelectorAll('.cs-item-cb:checked');
        const selectAllCb = document.getElementById('cs-select-all');
        if (selectAllCb) {
            selectAllCb.checked = allCbs.length > 0 && allCbs.length === checkedCbs.length;
            selectAllCb.indeterminate = checkedCbs.length > 0 && checkedCbs.length < allCbs.length;
        }

        updateDeclaredValue();
    };

    /* ── Select All toggle ─────────────────────────── */
    window.csToggleSelectAll = function (checked) {
        if (!csItemSelections) return;
        Object.keys(csItemSelections).forEach(id => {
            csItemSelections[id].selected = checked;
            const cb = document.getElementById('cs-cb-' + id);
            const qtyInput = document.getElementById('cs-ship-qty-' + id);
            const row = document.getElementById('cs-item-row-' + id);
            if (cb) cb.checked = checked;
            if (qtyInput) qtyInput.disabled = !checked;
            if (row) {
                row.style.opacity = checked ? '1' : '0.45';
                row.style.background = checked ? '' : 'var(--color-surface-alt)';
            }
        });
        updateDeclaredValue();
    };

    /* ── Qty change ────────────────────────────────── */
    window.csQtyChange = function (itemId, newQty) {
        if (!csItemSelections[itemId]) return;
        const val = Math.max(1, parseInt(newQty) || 1);
        csItemSelections[itemId].quantity = val;
        const lineTotal = val * csItemSelections[itemId].unit_price;
        csItemSelections[itemId].line_total = lineTotal;
        const valEl = document.getElementById('cs-item-val-' + itemId);
        if (valEl) valEl.textContent = '₹' + lineTotal.toFixed(2);
        updateDeclaredValue();
    };

    /* ── Declared value & quantities calc ──────────── */
    function updateDeclaredValue() {
        if (!csItemSelections) return;
        let totalVal = 0;
        let totalQty = 0;
        let selectedCount = 0;

        Object.values(csItemSelections).forEach(item => {
            const itemPackQtyEl = document.getElementById('cs-pack-qty-' + item.id);
            if (item.selected) {
                selectedCount++;
                totalQty += item.quantity;
                totalVal += item.quantity * item.unit_price;
                if (itemPackQtyEl) itemPackQtyEl.textContent = item.quantity;
            } else {
                if (itemPackQtyEl) itemPackQtyEl.textContent = '0';
            }
        });

        const badge = document.getElementById('cs-selected-count-badge');
        if (badge) {
            badge.textContent = `${selectedCount} ${selectedCount === 1 ? 'plant' : 'plants'} selected`;
            badge.className = selectedCount > 0 ? 'badge badge-success' : 'badge badge-danger';
        }

        const qtyEl = document.getElementById('cs-total-ship-qty');
        if (qtyEl) qtyEl.textContent = totalQty;

        const packPill = document.getElementById('cs-box-pack-size-pill');
        if (packPill) {
            packPill.textContent = `📦 Box Pack Size: ${totalQty} ${totalQty === 1 ? 'unit' : 'units'}`;
        }

        const boxSizeInfo = document.getElementById('cs-box-size-info');
        if (boxSizeInfo) {
            boxSizeInfo.textContent = `(Pack Size: ${totalQty})`;
        }

        const valEl = document.getElementById('cs-declared-value');
        if (valEl) valEl.textContent = '₹' + totalVal.toFixed(2);

        // Dynamically update Order Value header in modal
        const orderValEl = document.getElementById('cs-order-value');
        if (orderValEl) orderValEl.textContent = '₹' + totalVal.toFixed(2);

        // Update check rates sample amount if user checks rates
        if (csOrderData) {
            csOrderData.amount = totalVal;
        }
    }

    /* ── Volumetric weight info ────────────────────── */
    window.updateWeightInfo = function () {
        const w = parseFloat(document.getElementById('cs-weight').value) || 0;
        const l = parseFloat(document.getElementById('cs-length').value) || 0;
        const b = parseFloat(document.getElementById('cs-width').value)  || 0;
        const h = parseFloat(document.getElementById('cs-height').value) || 0;
        const infoEl = document.getElementById('cs-weight-info');
        if (!infoEl) return;

        if (w > 0 && l > 0 && b > 0 && h > 0) {
            const deadKg = w / 1000;
            const blueDartVolKg = (l * b * h * 7) / 27000; // Blue Dart formula
            const blueDartChargeKg = Math.max(deadKg, blueDartVolKg);
            const otherVolKg = (l * b * h) / 5000;
            const otherChargeKg = Math.max(deadKg, otherVolKg);

            infoEl.innerHTML = `
                <div style="display:flex; flex-wrap:wrap; gap:6px 16px; align-items:center; background:var(--color-surface-alt, rgba(0,0,0,0.02)); border:1px solid var(--color-border); border-radius:8px; padding:7px 10px;">
                    <div><strong style="color:var(--color-text);">Blue Dart:</strong> Volumetric <span style="font-family:'IBM Plex Mono',monospace; font-weight:600; color:var(--color-text);">${blueDartVolKg.toFixed(3)} kg</span> · Chargeable <span style="font-family:'IBM Plex Mono',monospace; font-weight:700; color:var(--color-brand);">${blueDartChargeKg.toFixed(3)} kg</span></div>
                    <div><strong style="color:var(--color-text);">Other Couriers:</strong> Volumetric <span style="font-family:'IBM Plex Mono',monospace; font-weight:600; color:var(--color-text);">${otherVolKg.toFixed(3)} kg</span> · Chargeable <span style="font-family:'IBM Plex Mono',monospace; font-weight:700; color:var(--color-brand);">${otherChargeKg.toFixed(3)} kg</span></div>
                </div>
            `;
        } else {
            infoEl.innerHTML = '';
        }
    };

    /* ── Check Rates ───────────────────────────────── */
    window.checkRates = function () {
        const warehouse = document.getElementById('cs-warehouse');
        const weight    = document.getElementById('cs-weight').value;
        const length    = document.getElementById('cs-length').value;
        const width     = document.getElementById('cs-width').value;
        const height    = document.getElementById('cs-height').value;
        const pincode   = csOrderData ? csOrderData.pincode : '';
        const selectedOpt = warehouse.options[warehouse.selectedIndex];
        const pickupPin   = selectedOpt && selectedOpt.dataset.pincode ? selectedOpt.dataset.pincode : '';

        // Validate
        if (!warehouse.value) {
            window.customConfirm({
                title: 'Warehouse Required',
                message: 'Please select a warehouse / pickup location.',
                confirmText: 'OK',
                alertOnly: true
            });
            return;
        }
        if (!weight || !length || !width || !height) {
            window.customConfirm({
                title: 'Invalid Dimensions',
                message: 'Please fill in all weight and dimension fields before checking rates.',
                confirmText: 'OK',
                alertOnly: true
            });
            return;
        }
        if (!pincode || !/^\d{6}$/.test(pincode)) {
            window.customConfirm({
                title: 'Invalid Delivery Address',
                message: 'Delivery pincode is missing or invalid. Please check the order address.',
                confirmText: 'OK',
                alertOnly: true
            });
            return;
        }

        const btn = document.getElementById('cs-check-rates-btn');
        btn.disabled = true;
        btn.innerHTML = `<svg width="14" height="14" viewBox="0 0 24 24" style="animation:cs-spin 0.7s linear infinite; flex-shrink:0;"><circle cx="12" cy="12" r="10" stroke="rgba(255,255,255,.4)" stroke-width="3" fill="none"/><path d="M22 12a10 10 0 0 0-10-10" stroke="#fff" stroke-width="3" fill="none"/></svg> Checking...`;

        ratesList.innerHTML = `<div style="text-align:center; padding:24px; color:var(--color-muted); font-size:0.86rem;">Checking serviceability and rates...</div>`;
        csSelectedCourier = null;
        submitBtn.disabled = true;
        submitBtn.style.opacity = '0.5';
        submitBtn.style.cursor = 'not-allowed';

        fetch('/api/shipments/check-rates-sample', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF() },
            body: JSON.stringify({ pincode, weight, length, width, height, warehouse: warehouse.value })
        })
        .then(r => r.json())
        .then(data => {
            btn.disabled = false;
            btn.innerHTML = `<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/></svg> Check Rates`;
            renderRates(data.couriers);
        })
        .catch(err => {
            btn.disabled = false;
            btn.innerHTML = `Check Rates`;
            ratesList.innerHTML = `<div style="text-align:center; padding:24px; color:var(--color-danger); font-size:0.86rem;">Failed to fetch rates. Please try again.</div>`;
            console.error(err);
        });
    };

    /* ── Render courier rate cards ─────────────────── */
    function renderRates(couriers) {
        ratesList.innerHTML = '';
        couriers.forEach((c, idx) => {
            const row = document.createElement('div');
            row.className = 'cs-courier-row' + (c.serviceable ? '' : ' unavailable');
            row.id = `cs-courier-row-${idx}`;
            row.innerHTML = `
                <div style="flex-shrink:0;">
                    ${c.serviceable
                        ? `<input type="radio" name="cs_courier" value="${idx}" style="width:16px; height:16px; cursor:pointer; accent-color:var(--color-brand);" onchange="csSelectCourier(${idx})">`
                        : `<input type="radio" name="cs_courier" disabled style="width:16px; height:16px; opacity:0.4;">`
                    }
                </div>
                <div style="flex:1;">
                    <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                        <span style="font-weight:700; font-size:0.9rem;">${c.courier}</span>
                        <span class="${c.serviceable ? 'cs-badge-serviceable' : 'cs-badge-unavailable'}">
                            ${c.serviceable ? '● Serviceable' : '● Unavailable'}
                        </span>
                    </div>
                    <div style="font-size:0.8rem; color:var(--color-muted); margin-top:3px;">${c.service}${c.eta ? ' | ' + c.eta : ''}${c.note ? ' — ' + c.note : ''}</div>
                </div>
                <div style="text-align:right; flex-shrink:0;">
                    ${c.serviceable
                        ? `<div style="font-weight:700; font-size:0.95rem; font-family:'IBM Plex Mono',monospace;">₹${parseFloat(c.rate).toFixed(2)}</div>
                           <div style="font-size:0.75rem; color:var(--color-muted);">Shipping cost</div>`
                        : `<div style="font-size:0.86rem; color:var(--color-muted);">Unavailable</div>`
                    }
                </div>
            `;
            if (c.serviceable) {
                row.dataset.courierData = JSON.stringify(c);
                row.addEventListener('click', function () { csSelectCourier(idx); });
            }
            ratesList.appendChild(row);
        });
    }

    /* ── Select courier ────────────────────────────── */
    window.csSelectCourier = function (idx) {
        // Deselect all
        document.querySelectorAll('.cs-courier-row').forEach(r => r.classList.remove('selected'));
        document.querySelectorAll('input[name="cs_courier"]').forEach(r => r.checked = false);

        const row = document.getElementById(`cs-courier-row-${idx}`);
        if (!row || row.classList.contains('unavailable')) return;
        row.classList.add('selected');
        const radio = row.querySelector('input[type="radio"]');
        if (radio) radio.checked = true;

        try {
            csSelectedCourier = JSON.parse(row.dataset.courierData);
        } catch(e) { return; }

        // Enable submit
        submitBtn.disabled = false;
        submitBtn.style.opacity = '1';
        submitBtn.style.cursor = 'pointer';
        footerInfo.textContent = `Selected: ${csSelectedCourier.courier} — ₹${parseFloat(csSelectedCourier.rate).toFixed(2)} | ${csSelectedCourier.eta}`;
    };

    /* ── Submit Create Shipment ────────────────────── */
    window.submitCreateShipment = function () {
        if (!csSelectedCourier || !csOrderId) return;

        const selectedItemsPayload = Object.values(csItemSelections)
            .filter(i => i.selected)
            .map(i => ({
                id:           i.id,
                product_name: i.product_name,
                sku:          i.sku,
                quantity:     i.quantity,
                unit_price:   i.unit_price,
                line_total:   i.quantity * i.unit_price
            }));

        if (selectedItemsPayload.length === 0) {
            window.customConfirm({
                title: 'No Plants Selected',
                message: 'Please select at least one plant to ship.',
                confirmText: 'OK',
                alertOnly: true
            });
            return;
        }

        const weight = parseFloat(document.getElementById('cs-weight').value);
        const length = parseFloat(document.getElementById('cs-length').value);
        const width  = parseFloat(document.getElementById('cs-width').value);
        const height = parseFloat(document.getElementById('cs-height').value);

        const orderNumberText = csOrderData ? (csOrderData.order_number ? `#${csOrderData.order_number}` : `#${csOrderId}`) : `#${csOrderId}`;
        const courierName = csSelectedCourier.courier || 'selected courier';
        const rateVal = parseFloat(csSelectedCourier.rate || 0);
        const rateText = rateVal > 0 ? ` at <strong>₹${rateVal.toFixed(2)}</strong>` : '';

        const executeShipmentCreate = function () {
            submitBtn.disabled = true;
            submitBtn.style.opacity = '0.7';
            submitBtn.innerHTML = `<span style="border:2px solid rgba(255,255,255,.4); border-top-color:#fff; border-radius:50%; width:14px; height:14px; animation:cs-spin 0.7s linear infinite; display:inline-block;"></span> Creating...`;

            const selectedCourierName = (csSelectedCourier.partner === 'Shipmozo' && csSelectedCourier.courier === 'Shipmozo' && csSelectedCourier.service)
                ? csSelectedCourier.service
                : csSelectedCourier.courier;

            fetch('/api/shipments/create', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF() },
                body: JSON.stringify({
                    order_ids:         [csOrderId],
                    courier_selection: selectedCourierName,
                    weight_override:   weight,  // grams (DB now stores grams)
                    length:            length,
                    width:             width,
                    height:            height,
                    items:             selectedItemsPayload,
                })
            })
            .then(r => r.json())
            .then(data => {
            if (data.success && data.results && data.results.length > 0) {
                const result = data.results[0];
                closeCreateShipmentModal();
                
                // Populate and show the Success Details Modal
                document.getElementById('success-order-number').textContent = '#' + (result.order_number || result.order_id);
                document.getElementById('success-courier-name').textContent = result.courier_name || '—';
                document.getElementById('success-awb-number').textContent = result.tracking_number || '—';
                document.getElementById('success-customer-name').textContent = result.customer_name || '—';
                document.getElementById('success-customer-phone').textContent = result.customer_phone || '—';
                document.getElementById('success-address').textContent = (result.shipping_address || '') + (result.city ? ', ' + result.city : '') + (result.pincode ? ' - ' + result.pincode : '');
                document.getElementById('success-weight').textContent = result.weight ? (result.weight >= 1000 ? (result.weight / 1000).toFixed(2) + ' kg' : result.weight + ' g') : '—';
                document.getElementById('success-dimensions').textContent = result.dimensions || '—';
                document.getElementById('success-rate').textContent = result.rate ? '₹' + parseFloat(result.rate).toFixed(2) : '—';

                // Configure Track button
                const trackBtn = document.getElementById('success-track-btn');
                if (result.tracking_url) {
                    trackBtn.href = result.tracking_url;
                    trackBtn.style.display = 'inline-flex';
                } else {
                    trackBtn.style.display = 'none';
                }

                // Handle Extended API Shipment Details (from Shree Maruti /getshipmentdetails or API)
                const extraContainer = document.getElementById('success-extra-details-container');
                const extraDiv = document.getElementById('success-extra-details');
                if (result.shipment_details && typeof result.shipment_details === 'object') {
                    const sd = result.shipment_details;
                    let infoHtml = [];
                    if (sd.WayBillNo || sd.TrackingNo) infoHtml.push(`<strong>Waybill/AWB:</strong> ${sd.WayBillNo || sd.TrackingNo}`);
                    if (sd.ServiceType) infoHtml.push(`<strong>Service:</strong> ${sd.ServiceType}`);
                    if (sd.ShippingMode || sd.TravelType) infoHtml.push(`<strong>Mode:</strong> ${sd.ShippingMode || sd.TravelType}`);
                    if (sd.DocumentNoRef) infoHtml.push(`<strong>Ref:</strong> ${sd.DocumentNoRef}`);
                    if (sd.Piece || sd.TotalPiece) infoHtml.push(`<strong>Pieces:</strong> ${sd.Piece || sd.TotalPiece}`);
                    if (sd.ActualWeight) infoHtml.push(`<strong>Actual Wt:</strong> ${sd.ActualWeight} g`);
                    if (sd.bookingdate || sd.BookingDate) infoHtml.push(`<strong>Booking Date:</strong> ${sd.bookingdate || sd.BookingDate}`);

                    if (infoHtml.length > 0) {
                        extraDiv.innerHTML = infoHtml.join(' &bull; ');
                        extraContainer.style.display = 'block';
                    } else {
                        extraContainer.style.display = 'none';
                    }
                } else {
                    extraContainer.style.display = 'none';
                }

                // Configure Download Label button
                const downloadBtn = document.getElementById('success-download-btn');
                if (downloadBtn) {
                    downloadBtn.onclick = function() {
                        confirmDownloadLabels([csOrderId]);
                    };
                }
                
                // Configure Close button
                document.getElementById('success-close-btn').onclick = function() {
                    document.getElementById('shipment-success-modal').style.display = 'none';
                    // Update the order row inline dynamically without reload
                    updateOrderRowAfterBooking(csOrderId, result);
                };
                
                document.getElementById('shipment-success-modal').style.display = 'flex';
            } else {
                const msg = data.errors ? Object.values(data.errors).flat().join('\n') : (data.message || 'Failed to create shipment.');
                const isShipmozoPartial = Boolean(data.order_created_on_shipmozo) || msg.toLowerCase().includes('created on shipmozo');
                if (isShipmozoPartial) {
                    const shipIdHtml = data.ship_id ? `<div style="margin-top:8px; font-size:0.84rem; color:var(--color-muted);">Shipmozo Order ID: <strong style="font-family:'IBM Plex Mono',monospace; color:var(--color-text);">${data.ship_id}</strong></div>` : '';
                    window.customConfirm({
                        title: 'Not Serviceable — Order Created on Shipmozo',
                        message: `<div style="line-height:1.45;">Selected courier is <strong>not serviceable</strong>, but your <strong>order is created on Shipmozo</strong>.${shipIdHtml}<div style="margin-top:8px; font-size:0.82rem; color:var(--color-muted);">Please select another serviceable courier or assign a courier directly from your Shipmozo panel.</div></div>`,
                        confirmText: 'OK',
                        alertOnly: true,
                        isWarning: true
                    });
                } else {
                    window.customConfirm({
                        title: 'Creation Failed',
                        message: msg,
                        confirmText: 'OK',
                        alertOnly: true
                    });
                }
                submitBtn.disabled = false;
                submitBtn.style.opacity = '1';
                submitBtn.innerHTML = `<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg> Create Shipment`;
            }
        })
        .catch(err => {
            console.error(err);
            window.customConfirm({
                title: 'Network Error',
                message: 'A network error occurred. Please try again.',
                confirmText: 'OK',
                alertOnly: true
            });
            submitBtn.disabled = false;
            submitBtn.style.opacity = '1';
            submitBtn.innerHTML = `<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg> Create Shipment`;
        });
        };

        if (typeof window.customConfirm === 'function') {
            window.customConfirm({
                title: 'Confirm Shipment Booking',
                message: `Are you sure you want to book shipment for Order <strong>${orderNumberText}</strong> via <strong>${courierName}</strong>${rateText}?<br><br><span style="font-size:0.84rem; color:var(--color-text-muted);">This will generate an AWB tracking number and book the shipment with ${courierName}.</span>`,
                confirmText: 'Book Shipment',
                cancelText: 'Cancel'
            }, executeShipmentCreate);
        } else if (confirm(`Are you sure you want to book shipment for Order ${orderNumberText} via ${courierName}?`)) {
            executeShipmentCreate();
        }
    };

    /* ── Print Single Label Helper ─────────────────── */
    window.printSingleLabel = function(orderId) {
        directPrintLabels([orderId]);
    };

    /* ── Inline row update ─────────────────────────── */
    function updateOrderRowAfterBooking(orderId, result) {
        const rows = document.querySelectorAll('#orders-table tbody tr');
        rows.forEach(tr => {
            // Find the row containing our order ID via options menu trigger or target elements
            const trigger = tr.querySelector(`.options-trigger[onclick*="(${orderId})"]`) || tr.querySelector(`button[onclick*="(${orderId})"]`);
            if (trigger) {
                // 1. Update the Printing Status cell (index 4)
                const printCell = tr.cells[4];
                if (printCell) {
                    printCell.innerHTML = `<span class="badge badge-info" style="font-size:0.80rem; font-weight:700; padding:2px 7px;">Generated</span>`;
                }
                const cb = tr.querySelector('.row-cb');
                if (cb) {
                    cb.setAttribute('data-printing-status', 'generated');
                    cb.setAttribute('data-shipment-status', 'booked');
                }

                // 2. Update the Shipping Status cell (index 5)
                const statusCell = tr.cells[5];
                if (statusCell) {
                    statusCell.innerHTML = `
                        <div style="font-weight: 700; text-transform: uppercase; font-size: 0.80rem; color: #3B82F6; margin-bottom: 1px; letter-spacing: 0.3px;">
                            BOOKED
                        </div>
                        <div style="font-size: 0.70rem; line-height: 1.1; margin-top: 1px;">
                            <span class="muted" style="font-weight: 500;">${result.courier_name}</span> · 
                            <a href="/orders/${orderId}/track" target="_blank" style="font-family:'IBM Plex Mono',monospace; font-weight:600; text-decoration:underline; color:var(--color-brand);" title="Track Order">
                                ${result.tracking_number}
                            </a>
                        </div>
                    `;
                }

                // 3. Age cell (index 6) remains unmanifested
                const ageCell = tr.cells[6];
                if (ageCell) {
                    ageCell.innerHTML = `
                        <div style="font-family:'IBM Plex Mono',monospace; font-size:0.80rem; font-weight:700; color:var(--color-muted);">—</div>
                    `;
                }

                // 4. Disable dimensions inputs in cell (index 7)
                const dimCell = tr.cells[7];
                if (dimCell) {
                    dimCell.querySelectorAll('input').forEach(inp => inp.disabled = true);
                }

                // 5. Update actions dropdown menu options (replace "Create Shipment" with "Download Label", "Cancel Shipment", and "Manifest")
                const menu = document.getElementById(`options-menu-${orderId}`);
                if (menu) {
                    const manifestUrl = `/manifest/order/${orderId}/manifest`;
                    const cancelUrl = `/manifest/order/${orderId}/cancel-booking`;
                    
                    // Rebuild inner dropdown HTML completely to represent a Booked/Manifestable order
                    menu.innerHTML = `
                        <a class="dropdown-item" href="/orders/${orderId}" style="display:flex; align-items:center; gap:6px; padding:6px 10px; font-size:0.76rem; color:var(--color-text); text-decoration:none; transition:background 120ms ease;">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            View Details
                        </a>
                        <button type="button" class="dropdown-item" style="display:flex; align-items:center; gap:6px; width:100%; text-align:left; border:none; background:none; padding:6px 10px; font-size:0.76rem; color:var(--color-text); cursor:pointer; transition:background 120ms ease;" onclick="confirmDownloadLabels([${orderId}])">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                            Download Label
                        </button>
                        <button type="button" class="dropdown-item" style="display:flex; align-items:center; gap:6px; width:100%; text-align:left; border:none; background:none; padding:6px 10px; font-size:0.76rem; color:var(--color-text); cursor:pointer; transition:background 120ms ease;" onclick="cancelBooking(${orderId}, '${cancelUrl}')">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                            Cancel Shipment
                        </button>
                        <button type="button" class="dropdown-item" style="display:flex; align-items:center; gap:6px; width:100%; text-align:left; border:none; background:none; padding:6px 10px; font-size:0.76rem; color:var(--color-text); cursor:pointer; transition:background 120ms ease;" onclick="manifestOrder(${orderId}, '${manifestUrl}')">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
                            Manifest
                        </button>
                    `;
                }
            }
        });
        if (typeof updateBar === 'function') updateBar();
    }

    /* ── Success toast ─────────────────────────────── */
    function showSuccessToast(msg) {
        const toast = document.createElement('div');
        toast.style.cssText = `
            position:fixed; bottom:24px; right:24px; z-index:2000;
            background:var(--color-brand); color:#fff; padding:14px 20px;
            border-radius:10px; font-size:0.86rem; font-weight:600;
            box-shadow:0 8px 24px rgba(0,0,0,.2);
            animation:cs-toastIn 250ms ease forwards;
            max-width:400px; line-height:1.4;
        `;
        toast.textContent = msg;
        const toastStyle = document.createElement('style');
        toastStyle.textContent = `@keyframes cs-toastIn { from { opacity:0; transform:translateY(12px); } to { opacity:1; transform:translateY(0); } }`;
        document.head.appendChild(toastStyle);
        document.body.appendChild(toast);
        setTimeout(() => { toast.style.opacity = '0'; toast.style.transition = 'opacity 300ms'; setTimeout(() => toast.remove(), 300); }, 4000);
    }

    /* ── Zone Header Dropdown Filter ─────────────────── */
    window.toggleZoneFilterDropdown = function(e) {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
        }
        const menu = document.getElementById('zone-filter-menu');
        if (!menu) return;
        const isHidden = menu.style.display === 'none' || menu.style.display === '';
        const lblMenu = document.getElementById('label-filter-menu');
        if (lblMenu) lblMenu.style.display = 'none';
        const shpMenu = document.getElementById('shipment-filter-menu');
        if (shpMenu) shpMenu.style.display = 'none';

        menu.style.display = isHidden ? 'block' : 'none';
    };

    window.toggleAllHeaderZones = function(checked) {
        document.querySelectorAll('.zone-filter-item').forEach(cb => cb.checked = checked);
    };

    window.onHeaderZoneFilterChange = function() {
        const total = document.querySelectorAll('.zone-filter-item').length;
        const checkedCount = document.querySelectorAll('.zone-filter-item:checked').length;
        const allCb = document.getElementById('header-select-all-zones');
        if (allCb) {
            allCb.checked = (total > 0 && checkedCount === total);
        }
    };

    window.clearZoneFilter = function() {
        document.querySelectorAll('.zone-filter-item').forEach(cb => cb.checked = false);
        const allCb = document.getElementById('header-select-all-zones');
        if (allCb) allCb.checked = false;
        applyZoneFilter();
    };

    window.applyZoneFilter = function() {
        const checkedZones = Array.from(document.querySelectorAll('.zone-filter-item:checked')).map(cb => cb.value);
        const filterForm = document.getElementById('filter-form');
        if (!filterForm) return;

        // Remove any existing hidden zone inputs
        filterForm.querySelectorAll('input[name="zones[]"]').forEach(el => el.remove());
        filterForm.querySelectorAll('input[name="zone"]').forEach(el => el.remove());

        // Append new hidden inputs
        checkedZones.forEach(zoneVal => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'zones[]';
            input.value = zoneVal;
            filterForm.appendChild(input);
        });

        filterForm.submit();
    };

    /* ── Label Status Header Dropdown Filter ───────────── */
    window.toggleLabelFilterDropdown = function(e) {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
        }
        const menu = document.getElementById('label-filter-menu');
        if (!menu) return;
        const isHidden = menu.style.display === 'none' || menu.style.display === '';
        const zMenu = document.getElementById('zone-filter-menu');
        if (zMenu) zMenu.style.display = 'none';
        const shpMenu = document.getElementById('shipment-filter-menu');
        if (shpMenu) shpMenu.style.display = 'none';

        menu.style.display = isHidden ? 'block' : 'none';
    };

    window.toggleAllHeaderLabels = function(checked) {
        document.querySelectorAll('.label-filter-item').forEach(cb => cb.checked = checked);
    };

    window.onHeaderLabelFilterChange = function() {
        const total = document.querySelectorAll('.label-filter-item').length;
        const checkedCount = document.querySelectorAll('.label-filter-item:checked').length;
        const allCb = document.getElementById('header-select-all-labels');
        if (allCb) {
            allCb.checked = (total > 0 && checkedCount === total);
        }
    };

    window.clearLabelFilter = function() {
        document.querySelectorAll('.label-filter-item').forEach(cb => cb.checked = false);
        const allCb = document.getElementById('header-select-all-labels');
        if (allCb) allCb.checked = false;
        applyLabelFilter();
    };

    window.applyLabelFilter = function() {
        const checkedLabels = Array.from(document.querySelectorAll('.label-filter-item:checked')).map(cb => cb.value);
        const filterForm = document.getElementById('filter-form');
        if (!filterForm) return;

        filterForm.querySelectorAll('input[name="printing_statuses[]"]').forEach(el => el.remove());
        filterForm.querySelectorAll('input[name="printing_status"]').forEach(el => el.remove());

        checkedLabels.forEach(val => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'printing_statuses[]';
            input.value = val;
            filterForm.appendChild(input);
        });

        filterForm.submit();
    };

    /* ── Shipping Status Header Dropdown Filter ─────────── */
    window.toggleShipmentFilterDropdown = function(e) {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
        }
        const menu = document.getElementById('shipment-filter-menu');
        if (!menu) return;
        const isHidden = menu.style.display === 'none' || menu.style.display === '';
        const zMenu = document.getElementById('zone-filter-menu');
        if (zMenu) zMenu.style.display = 'none';
        const lblMenu = document.getElementById('label-filter-menu');
        if (lblMenu) lblMenu.style.display = 'none';

        menu.style.display = isHidden ? 'block' : 'none';
    };

    window.toggleAllHeaderShipments = function(checked) {
        document.querySelectorAll('.shipment-filter-item').forEach(cb => cb.checked = checked);
    };

    window.onHeaderShipmentFilterChange = function() {
        const total = document.querySelectorAll('.shipment-filter-item').length;
        const checkedCount = document.querySelectorAll('.shipment-filter-item:checked').length;
        const allCb = document.getElementById('header-select-all-shipments');
        if (allCb) {
            allCb.checked = (total > 0 && checkedCount === total);
        }
    };

    window.clearShipmentFilter = function() {
        document.querySelectorAll('.shipment-filter-item').forEach(cb => cb.checked = false);
        const allCb = document.getElementById('header-select-all-shipments');
        if (allCb) allCb.checked = false;
        applyShipmentFilter();
    };

    window.applyShipmentFilter = function() {
        const checkedShipments = Array.from(document.querySelectorAll('.shipment-filter-item:checked')).map(cb => cb.value);
        const filterForm = document.getElementById('filter-form');
        if (!filterForm) return;

        filterForm.querySelectorAll('input[name="shipment_statuses[]"]').forEach(el => el.remove());
        filterForm.querySelectorAll('input[name="shipment_status"]').forEach(el => el.remove());

        checkedShipments.forEach(val => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'shipment_statuses[]';
            input.value = val;
            filterForm.appendChild(input);
        });

        filterForm.submit();
    };

    document.addEventListener('click', function(e) {
        ['zone', 'label', 'shipment', 'date', 'sort'].forEach(type => {
            const menu = document.getElementById(`${type}-filter-menu`);
            const btn = document.getElementById(`${type}-filter-btn`);
            if (menu && menu.style.display === 'block') {
                if (!menu.contains(e.target) && (!btn || !btn.contains(e.target))) {
                    menu.style.display = 'none';
                }
            }
        });
    });

    /* ── Date Filter Dropdown ────────────────────────────── */
    window.toggleDateFilterMenu = function(e) {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
        }
        const menu = document.getElementById('date-filter-menu');
        if (!menu) return;
        const isHidden = menu.style.display === 'none' || menu.style.display === '';
        ['zone', 'label', 'shipment', 'sort'].forEach(type => {
            const m = document.getElementById(`${type}-filter-menu`);
            if (m) m.style.display = 'none';
        });
        menu.style.display = isHidden ? 'block' : 'none';
    };

    window.closeDateFilterMenu = function() {
        const menu = document.getElementById('date-filter-menu');
        if (menu) menu.style.display = 'none';
    };

    /* ── Sort Dropdown ───────────────────────────────────── */
    window.toggleSortFilterMenu = function(e) {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
        }
        const menu = document.getElementById('sort-filter-menu');
        if (!menu) return;
        const isHidden = menu.style.display === 'none' || menu.style.display === '';
        ['zone', 'label', 'shipment', 'date'].forEach(type => {
            const m = document.getElementById(`${type}-filter-menu`);
            if (m) m.style.display = 'none';
        });
        menu.style.display = isHidden ? 'block' : 'none';
    };

    window.closeSortFilterMenu = function() {
        const menu = document.getElementById('sort-filter-menu');
        if (menu) menu.style.display = 'none';
    };

    window.selectSortOption = function(val) {
        const input = document.getElementById('order-sort-input');
        if (input) input.value = val;
        const form = document.getElementById('filter-form');
        if (form) form.submit();
    };

    window.openDateFilterModal = window.toggleDateFilterMenu;
    window.closeDateFilterModal = window.closeDateFilterMenu;

    window.applyDateFilter = function() {
        const fromVal = document.getElementById('modal-from-date')?.value || '';
        const toVal = document.getElementById('modal-to-date')?.value || '';
        const filterForm = document.getElementById('filter-form');
        if (!filterForm) return;

        let fromInput = document.getElementById('filter-from-date');
        if (!fromInput) {
            fromInput = document.createElement('input');
            fromInput.type = 'hidden';
            fromInput.name = 'from_date';
            fromInput.id = 'filter-from-date';
            filterForm.appendChild(fromInput);
        }
        fromInput.value = fromVal;

        let toInput = document.getElementById('filter-to-date');
        if (!toInput) {
            toInput = document.createElement('input');
            toInput.type = 'hidden';
            toInput.name = 'to_date';
            toInput.id = 'filter-to-date';
            filterForm.appendChild(toInput);
        }
        toInput.value = toVal;

        // Clear legacy single date inputs
        ['date', 'order_date'].forEach(name => {
            const el = filterForm.querySelector(`input[name="${name}"]`);
            if (el) el.remove();
        });

        filterForm.submit();
    };

    window.clearDateFilter = function() {
        const fromInput = document.getElementById('modal-from-date');
        const toInput = document.getElementById('modal-to-date');
        if (fromInput) fromInput.value = '';
        if (toInput) toInput.value = '';

        const filterForm = document.getElementById('filter-form');
        if (!filterForm) return;

        const fFrom = document.getElementById('filter-from-date');
        if (fFrom) fFrom.value = '';
        const fTo = document.getElementById('filter-to-date');
        if (fTo) fTo.value = '';

        ['date', 'order_date', 'from_date', 'to_date'].forEach(name => {
            const inp = filterForm.querySelector(`input[name="${name}"]`);
            if (inp) inp.value = '';
        });

        filterForm.submit();
    };

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeDateFilterMenu();
            closeSortFilterMenu();
        }
    });

})();

</script>
@endpush
