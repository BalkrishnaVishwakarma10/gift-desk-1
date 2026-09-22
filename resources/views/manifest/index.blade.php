@extends('layouts.app')

@section('page_title', 'Manifest')
@section('page_subtitle', 'Courier handover manifests — manage and transition booked shipments')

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
        .section-head { margin: 12px 0 8px !important; }
        .section-head h2 { font-size: 1.0rem !important; font-weight: 700 !important; }
        .section-head p { font-size: 0.82rem !important; }

        .table-wrap table {
            width: 100%;
            border-collapse: collapse;
        }
        .table-wrap table thead th {
            padding: 6px 8px !important;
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
            padding: 6px 8px !important;
            font-size: 0.82rem !important;
            vertical-align: middle !important;
            border-bottom: 1px solid var(--color-border) !important;
            line-height: 1.3 !important;
        }
        .table-wrap table tbody tr:hover {
            background-color: rgba(0, 0, 0, 0.015);
        }
        .table-wrap table .badge {
            font-size: 0.72rem !important;
            font-weight: 600 !important;
            padding: 1.5px 6px !important;
            border-radius: 4px !important;
            line-height: 1.2 !important;
            letter-spacing: 0.01em !important;
        }
        .table-wrap table .order-cb {
            width: 14px !important;
            height: 14px !important;
            vertical-align: middle;
            margin: 0 auto;
            display: block;
        }
    }
</style>
@endpush

@section('page_actions')
    <a class="btn btn-primary" href="{{ route('manifest.create') }}">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
        New Manifest
    </a>
@endsection

@section('content')

    {{-- Filters --}}
    <div class="card" style="padding: 6px 12px; margin-bottom: 8px; border: 1.5px solid var(--color-border); background: var(--color-surface); border-radius: 8px;">
        <form method="GET" action="{{ route('manifest.index') }}" style="display: flex; gap: 8px; align-items: flex-end; flex-wrap: wrap; margin: 0;">
            {{-- Search by order/AWB no. --}}
            <label style="flex: 1; min-width: 180px; max-width: 240px; display: flex; flex-direction: column; gap: 2px; font-size: 0.70rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; color: var(--color-muted);">
                <span>Search</span>
                <div style="position:relative;">
                    <svg style="position:absolute;left:8px;top:50%;transform:translateY(-50%);color:var(--color-muted);pointer-events:none;" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Order or AWB no.…" style="width: 100%; height: 30px; padding: 0 8px 0 28px; border-radius: 5px; border: 1px solid var(--color-border); background: var(--color-surface); color: var(--color-text); box-sizing: border-box; font-size: 0.80rem;">
                </div>
            </label>

            {{-- Project --}}
            <label style="flex: 1; min-width: 140px; max-width: 200px; display: flex; flex-direction: column; gap: 2px; font-size: 0.70rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; color: var(--color-muted);">
                <span>Project</span>
                <select name="project_id" style="width: 100%; height: 30px; padding: 0 20px 0 8px; border-radius: 5px; border: 1px solid var(--color-border); background: var(--color-surface); color: var(--color-text); box-sizing: border-box; font-size: 0.80rem; appearance: none; -webkit-appearance: none; background-image: url('data:image/svg+xml;charset=utf-8,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 24 24\' fill=\'none\' stroke=\'%2364748B\' stroke-width=\'2\' stroke-linecap=\'round\' stroke-linejoin=\'round\'%3E%3Cpolyline points=\'6 9 12 15 18 9\'/%3E%3C/svg%3E'); background-repeat: no-repeat; background-position: right 6px center; background-size: 11px;">
                    <option value="">All projects</option>
                    @foreach ($projects as $project)
                        <option value="{{ $project->id }}" {{ request('project_id') == $project->id ? 'selected' : '' }}>
                            {{ $project->name }}
                        </option>
                    @endforeach
                </select>
            </label>

            {{-- Status --}}
            <label style="flex: 1; min-width: 140px; max-width: 180px; display: flex; flex-direction: column; gap: 2px; font-size: 0.70rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; color: var(--color-muted);">
                <span>Status</span>
                <select name="status" style="width: 100%; height: 30px; padding: 0 20px 0 8px; border-radius: 5px; border: 1px solid var(--color-border); background: var(--color-surface); color: var(--color-text); box-sizing: border-box; font-size: 0.80rem; appearance: none; -webkit-appearance: none; background-image: url('data:image/svg+xml;charset=utf-8,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 24 24\' fill=\'none\' stroke=\'%2364748B\' stroke-width=\'2\' stroke-linecap=\'round\' stroke-linejoin=\'round\'%3E%3Cpolyline points=\'6 9 12 15 18 9\'/%3E%3C/svg%3E'); background-repeat: no-repeat; background-position: right 6px center; background-size: 11px;">
                    <option value="">All Statuses ({{ $counts['all'] }})</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending ({{ $counts['pending'] }})</option>
                    <option value="manifested" {{ request('status') === 'manifested' ? 'selected' : '' }}>Manifested ({{ $counts['manifested'] }})</option>
                </select>
            </label>

            <div style="display: flex; gap: 5px; align-items: center;">
                <button class="btn btn-primary" type="submit" style="height: 30px; padding: 0 12px; font-size: 0.80rem; font-weight: 600; border-radius: 5px; display: inline-flex; align-items: center; gap: 5px;">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
                    Filter
                </button>
                <a class="btn" href="{{ route('manifest.index') }}" style="height: 30px; padding: 0 10px; font-size: 0.80rem; border-radius: 5px; border: 1px solid var(--color-border); color: var(--color-text); background: var(--color-surface);">Reset</a>
            </div>
        </form>
    </div>

    <div class="section-head">
        <div>
            <h2>Booked & Manifested Shipments</h2>
            <p>{{ $orders->total() }} orders found</p>
        </div>
    </div>

    <form id="bulk-action-form" method="POST" action="{{ route('manifest.bulk-action') }}">
        @csrf
        <input type="hidden" name="bulk_action" id="bulk-action-input" value="">
        
        <div class="card table-wrap">
            <table>
                <thead>
                <tr>
                    <th style="width:34px; text-align:center;">
                        <input type="checkbox" class="order-cb" id="select-all" title="Select all on this page">
                    </th>
                    <th>Order No.</th>
                    <th>Customer</th>
                    <th>Destination</th>
                    <th>Courier / AWB</th>
                    <th>Manifest ID</th>
                    <th>Status</th>
                    <th>Booked At</th>
                    <th style="width:36px;"></th>
                </tr>
                </thead>
                <tbody>
                @forelse ($orders as $order)
                    @php
                        $manifestObj = $order->manifest ?: $order->manifestItem?->manifest;
                        $manifestId = $manifestObj?->id ?? $order->manifest_id;
                        $awb = $order->awb_number ?: ($order->manifestItem?->awb_number ?: $order->latestShipmentLog?->tracking_number);
                        $courierName = $order->courier_name ?: ($order->latestShipmentLog?->courier_name ?: '—');
                        $rawDate = $order->shipped_at ?? ($order->latestShipmentLog?->created_at ?? $order->updated_at);
                        $bookedDate = $rawDate ? ($rawDate instanceof \Carbon\CarbonInterface ? $rawDate : \Carbon\Carbon::parse($rawDate)) : null;

                        $normalizedStatus = strtolower((string)($order->shipment_status ?? ''));
                        $statusCls = match($normalizedStatus) {
                            'packed', 'manifested', 'delivered' => 'badge-success',
                            'shipped', 'booked', 'in_transit', 'ofd' => 'badge-info',
                            'rto', 'cancelled', 'ndr'           => 'badge-danger',
                            default                             => 'badge-warning',
                        };
                        $statusText = match($normalizedStatus) {
                            'booked', 'manifest_pending' => 'Pending',
                            'ofd' => 'Out for Delivery',
                            'ndr' => 'NDR (Non-Delivery Report)',
                            'rto' => 'RTO',
                            default => ucfirst(str_replace('_', ' ', (string)$order->shipment_status))
                        };
                    @endphp
                    <tr data-id="{{ $order->id }}">
                        <td style="text-align:center;">
                            <input type="checkbox" class="order-cb row-cb" name="ids[]" value="{{ $order->id }}">
                        </td>
                        <td>
                            <a href="{{ route('orders.show', [$order, 'from' => 'manifest']) }}" style="color:var(--color-text); text-decoration:none;" onmouseover="this.style.color='var(--color-brand)'" onmouseout="this.style.color='var(--color-text)'">
                                <strong style="font-family:'IBM Plex Mono',monospace; font-size:.80rem; font-weight:700;">{{ $order->order_number }}</strong>
                            </a>
                            <div class="muted" style="font-size:.70rem; line-height:1.1; margin-top:1px;">{{ optional($order->project)->name ?? '—' }}</div>
                        </td>
                        <td>
                            <div style="font-size:0.80rem; font-weight:700; line-height:1.2; color:var(--color-text); white-space:nowrap; max-width:140px; overflow:hidden; text-overflow:ellipsis;" title="{{ $order->customer_name }}">{{ $order->customer_name }}</div>
                            <div class="muted" style="font-size:.70rem; line-height:1.1; margin-top:1px;">{{ $order->customer_phone ?: 'No phone' }}</div>
                        </td>
                        <td>
                            <div title="{{ $order->formatted_shipping_address ?: $order->shipping_address }}">
                                <div style="font-size:0.80rem; font-weight:700; line-height:1.2; color:var(--color-text); white-space:nowrap; max-width:130px; overflow:hidden; text-overflow:ellipsis;">{{ $order->extracted_city ?: ($order->city ?: '—') }}</div>
                                <div style="font-size:0.70rem; color:var(--color-text-muted); line-height:1.1; margin-top:1px;">{{ $order->extracted_pincode ?: ($order->pincode ?: '—') }}</div>
                            </div>
                        </td>
                        <td>
                            @if ($awb)
                                <div style="font-size:0.75rem; line-height:1.2;">
                                    <div class="muted" style="font-weight:600; font-size:0.70rem; margin-bottom:1px;">{{ $courierName }}</div>
                                    <a href="{{ $order->tracking_url }}" target="_blank" rel="noopener noreferrer" onclick="copyAwbToClipboard('{{ $awb }}')" style="font-family:'IBM Plex Mono',monospace; font-weight:600; text-decoration:underline; color:var(--color-brand);" title="Track Order & Copy AWB">
                                        {{ $awb }}
                                    </a>
                                    @if($order->current_location)
                                        <div class="muted" style="font-size:0.65rem; line-height:1; margin-top:2px;" title="Current Location / Hub">
                                            📍 {{ $order->current_location }}
                                        </div>
                                    @endif
                                </div>
                            @else
                                <span class="muted">—</span>
                            @endif
                        </td>
                        <td>
                            @if ($manifestObj)
                                <a href="{{ route('manifest.show', $manifestObj) }}" style="font-family:'IBM Plex Mono',monospace; font-weight:700; font-size:0.80rem; color:var(--color-brand); text-decoration:none;">
                                    MFT-{{ str_pad((string)$manifestObj->id, 4, '0', STR_PAD_LEFT) }}
                                </a>
                            @elseif ($manifestId)
                                <span style="font-family:'IBM Plex Mono',monospace; font-weight:700; font-size:0.80rem;">
                                    MFT-{{ str_pad((string)$manifestId, 4, '0', STR_PAD_LEFT) }}
                                </span>
                            @else
                                <span class="muted">—</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $statusCls }}">{{ $statusText }}</span>
                        </td>
                        <td>
                            <div style="font-size:0.75rem; color:var(--color-muted); white-space:nowrap;">
                                {{ $bookedDate ? $bookedDate->format('d M Y, H:i') : '—' }}
                            </div>
                        </td>
                        <td style="text-align:right;">
                            <div class="options-dropdown" style="position:relative; display:inline-block;">
                                <button type="button" class="btn btn-icon options-trigger" style="padding:2px 6px; font-weight:bold; border-radius:4px; cursor:pointer; background:var(--color-surface); border:1px solid var(--color-border); color:var(--color-text); line-height:1; font-size:0.70rem; height:22px;" onclick="toggleOptionsDropdown(event, {{ $order->id }})">
                                    •••
                                </button>
                                <div id="options-menu-{{ $order->id }}" class="dropdown-menu">
                                    <a class="dropdown-item" href="{{ route('orders.show', [$order, 'from' => 'manifest']) }}">
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                        View Order
                                    </a>
                                    @if(in_array($order->shipment_status, ['booked', 'manifest_pending']))
                                        <button type="button" class="dropdown-item" onclick="confirmAction(event, 'manifest', {{ $order->id }}, '{{ $order->order_number }}')">
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                                            Manifest Handover
                                        </button>
                                        <button type="button" class="dropdown-item dropdown-item-danger" onclick="confirmAction(event, 'cancel_booking', {{ $order->id }}, '{{ $order->order_number }}')">
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                                            Cancel Booking
                                        </button>
                                    @endif
                                    @if($manifestObj)
                                        <a class="dropdown-item" href="{{ route('manifest.show', $manifestObj) }}">
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v8H6z"/></svg>
                                            Print Handover
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9"><div class="empty">No booked shipments found. Click "New Manifest" scanner or adjust filters.</div></td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div style="margin-top: 16px;">
            {{ $orders->links() }}
        </div>

        {{-- Bulk actions sticky bar --}}
        <div id="bulk-bar" role="toolbar" aria-label="Bulk actions">
            <span id="bulk-bar-count">0 orders selected</span>
            <div class="bulk-divider"></div>
            <button type="button" class="bulk-btn" onclick="submitBulk('manifest')">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 8h14M5 8a2 2 0 1 0 0-4h14a2 2 0 1 0 0 4M5 8v10a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8"/></svg>
                Manifest Handover
            </button>
            <button type="button" class="bulk-btn bulk-btn-danger" onclick="submitBulk('cancel_booking')">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                Cancel Bookings
            </button>
            <button type="button" id="bulk-bar-cancel" onclick="clearSelection()">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                Cancel
            </button>
        </div>
    </form>

    {{-- Individual Action Forms --}}
    <form id="action-manifest-form" method="POST" action="" style="display:none;">@csrf</form>
    <form id="action-cancel-booking-form" method="POST" action="" style="display:none;">
        @csrf
        <input type="hidden" name="reason" id="action-cancel-reason">
    </form>
@endsection

@push('scripts')
<script>
(function () {
    const selectAll    = document.getElementById('select-all');
    const rowCheckboxes = document.querySelectorAll('.row-cb');
    const bulkBar      = document.getElementById('bulk-bar');
    const bulkCount    = document.getElementById('bulk-bar-count');
    const bulkForm     = document.getElementById('bulk-action-form');
    const bulkInput    = document.getElementById('bulk-action-input');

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
        } else {
            menu.style.display = 'none';
        }
    };

    document.addEventListener('click', function() {
        document.querySelectorAll('.dropdown-menu').forEach(menu => {
            menu.style.display = 'none';
        });
    });

    // ── Individual Actions Confirmation ──────────────────────────────
    window.confirmAction = function(event, action, id, code) {
        event.stopPropagation();
        const actionLabel = action === 'manifest' ? 'manifest and handover' : 'cancel booking for';
        const isDanger = action === 'cancel_booking';
        window.customConfirm({
            title: action === 'manifest' ? 'Manifest Order' : 'Cancel Booking',
            message: `Are you sure you want to ${actionLabel} order ${code}?`,
            isDanger: isDanger,
            confirmText: 'Confirm',
            showInput: isDanger,
            inputLabel: 'Cancellation Reason',
            inputPlaceholder: 'Enter reason for cancellation...'
        }, function(reason) {
            if (action === 'manifest') {
                const form = document.getElementById('action-manifest-form');
                form.action = `/manifest/order/${id}/manifest`;
                form.submit();
            } else {
                const form = document.getElementById('action-cancel-booking-form');
                form.action = `/manifest/order/${id}/cancel-booking`;
                const reasonInput = document.getElementById('action-cancel-reason');
                if (reasonInput) {
                    reasonInput.value = reason || '';
                }
                form.submit();
            }
        });
    };

    // ── Checkboxes & Bulk Selection ──────────────────────────────────
    function updateBar() {
        const checked = document.querySelectorAll('.row-cb:checked');
        const total   = checked.length;
        
        bulkCount.textContent = `${total} order${total === 1 ? '' : 's'} selected`;
        bulkBar.classList.toggle('is-visible', total > 0);

        selectAll.indeterminate = total > 0 && total < rowCheckboxes.length;
        selectAll.checked = rowCheckboxes.length > 0 && total === rowCheckboxes.length;

        // Highlight selected rows
        rowCheckboxes.forEach(cb => {
            const tr = cb.closest('tr');
            if (tr) {
                tr.classList.toggle('is-selected', cb.checked);
            }
        });
    }

    selectAll.addEventListener('change', function () {
        rowCheckboxes.forEach(cb => cb.checked = this.checked);
        updateBar();
    });

    rowCheckboxes.forEach(cb => {
        cb.addEventListener('change', updateBar);
    });

    window.clearSelection = function () {
        rowCheckboxes.forEach(cb => cb.checked = false);
        selectAll.checked = false;
        updateBar();
    };

    window.submitBulk = function (action) {
        const checked = document.querySelectorAll('.row-cb:checked');
        if (checked.length === 0) return;
        
        const actionLabel = action === 'manifest' ? 'manifest handover for' : 'cancel booking for';
        const isDanger = action === 'cancel_booking';
        window.customConfirm({
            title: action === 'manifest' ? 'Bulk Manifest' : 'Bulk Cancel Bookings',
            message: `Are you sure you want to bulk ${actionLabel} the ${checked.length} selected order(s)?`,
            isDanger: isDanger,
            showInput: isDanger,
            inputLabel: 'Cancellation Reason',
            inputPlaceholder: 'Enter reason for cancellation...'
        }, function(reason) {
            bulkInput.value = action;
            if (isDanger) {
                let reasonInput = bulkForm.querySelector('input[name="reason"]');
                if (!reasonInput) {
                    reasonInput = document.createElement('input');
                    reasonInput.type = 'hidden';
                    reasonInput.name = 'reason';
                    bulkForm.appendChild(reasonInput);
                }
                reasonInput.value = reason || '';
            }
            bulkForm.submit();
        });
    };

    // Add bottom padding when bulk bar visible so content isn't hidden
    const observer = new MutationObserver(() => {
        document.body.style.paddingBottom = bulkBar.classList.contains('is-visible') ? '80px' : '';
    });
    observer.observe(bulkBar, { attributes: true, attributeFilter: ['class'] });
})();
</script>
@endpush
