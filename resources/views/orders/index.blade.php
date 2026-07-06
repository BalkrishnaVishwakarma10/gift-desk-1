@extends('layouts.app')

@section('page_title', 'Orders')
@section('page_subtitle', 'Search, import, and manage every order')

@section('page_actions')
    <button type="button" class="btn btn-secondary" onclick="openImportModal()" style="display:inline-flex; align-items:center; gap:6px; margin-right:8px;">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
        Import Orders
    </button>
    <a class="btn btn-primary" href="{{ route('orders.create') }}">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
        Create Order
    </a>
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
    }
</style>
@endpush

@section('content')

    {{-- ── Flash messages ──────────────────────────────── --}}
    @php
        $skipped  = session('bulk_skipped', 0);
        $flashMsg = match(session('status')) {
            'bulk-orders-deleted'    => ['🗑 ' . session('bulk_count', 0) . ' order(s) deleted.', 'warning'],
            'bulk-labels-generated'  => ['🏷 Labels generated for ' . session('bulk_count', 0) . ' order(s).' . ($skipped ? " ({$skipped} skipped — must be packed/shipped)" : ''), 'success'],
            'bulk-shipment-created'  => ['🚚 Shipment created for ' . session('bulk_count', 0) . ' order(s).' . ($skipped ? " ({$skipped} skipped — must be packed)" : ''), 'success'],
            'bulk-labels-downloaded' => ['⬇ Labels generated & ready for ' . session('bulk_count', 0) . ' order(s).', 'success'],
            'bulk-labels-printed'    => ['🖨 Labels sent to print queue for ' . session('bulk_count', 0) . ' order(s).', 'success'],
            'orders-deleted'         => ['🗑 Order deleted.', 'warning'],
            'order-created'          => ['✅ Order created.', 'success'],
            'order-updated'          => ['✅ Order updated.', 'success'],
            'orders-imported'        => ['✅ Orders imported successfully.', 'success'],
            'order-status-updated'   => ['✅ Order status updated successfully.', 'success'],
            'packaging-updated'      => ['✅ Packaging status updated successfully.', 'success'],
            default                  => null,
        };
    @endphp
    @if ($flashMsg)
        @php [$msg, $type] = $flashMsg; @endphp
        <div class="flash" style="
            margin-bottom:18px;
            {{ $type === 'success' ? 'background:var(--color-brand-soft);color:var(--color-brand-strong);border-color:#b3d9c5;' : '' }}
            {{ $type === 'warning' ? 'background:var(--color-warning-soft);color:var(--color-warning);border-color:#f0d08a;' : '' }}
        ">
            {{ $msg }}
            {{-- Per-order result detail --}}
            @if(session('bulk_results') && count(session('bulk_results')) > 0)
                <details style="margin-top:8px;cursor:pointer;">
                    <summary style="font-size:.82rem;opacity:.75;">View per-order details</summary>
                    <div style="margin-top:8px;display:flex;flex-direction:column;gap:4px;">
                        @foreach(session('bulk_results') as $r)
                            <div style="display:flex;align-items:center;gap:8px;font-size:.82rem;">
                                <span style="
                                    display:inline-block;width:8px;height:8px;border-radius:50%;flex-shrink:0;
                                    background: {{ $r['status'] === 'success' ? 'var(--color-success)' : ($r['status'] === 'skipped' ? 'var(--color-warning)' : 'var(--color-danger)') }};
                                "></span>
                                <strong>{{ $r['order_number'] }}</strong>
                                <span style="opacity:.7;">{{ $r['message'] }}</span>
                                @if(isset($r['tracking_number']))
                                    <code style="font-family:'IBM Plex Mono',monospace;font-size:.78rem;background:rgba(0,0,0,.06);padding:1px 6px;border-radius:4px;">{{ $r['tracking_number'] }}</code>
                                @endif
                                @if(isset($r['label_number']))
                                    <code style="font-family:'IBM Plex Mono',monospace;font-size:.78rem;background:rgba(0,0,0,.06);padding:1px 6px;border-radius:4px;">{{ $r['label_number'] }}</code>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </details>
            @endif
        </div>
    @endif


    {{-- ── Filter card ─────────────────────────────────── --}}
    <div class="card card-pad" style="margin-bottom:18px;">
        <form method="GET" action="{{ route('orders.index') }}" id="filter-form">
            <div class="grid grid-4" style="align-items:end; gap:14px;">
                {{-- Search --}}
                <label>
                    <span>Search</span>
                    <div style="position:relative;">
                        <svg style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--color-muted);pointer-events:none;" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Order #, customer name, email…" style="padding-left:36px;">
                    </div>
                </label>

                {{-- Project Name (replaces Project ID) --}}
                <label>
                    <span>Project</span>
                    <select name="project_name">
                        <option value="">All projects</option>
                        @foreach ($projects as $project)
                            <option value="{{ $project->name }}"
                                {{ request('project_name') === $project->name ? 'selected' : '' }}>
                                {{ $project->name }}
                            </option>
                        @endforeach
                    </select>
                </label>

                {{-- Printing Status --}}
                <label>
                    <span>Printing Status</span>
                    <select name="printing_status">
                        <option value="">All printing</option>
                        <option value="printed"     {{ request('printing_status') === 'printed'     ? 'selected' : '' }}>Printed</option>
                        <option value="not_printed" {{ request('printing_status') === 'not_printed' ? 'selected' : '' }}>Not Printed</option>
                    </select>
                </label>

                {{-- Shipment Status --}}
                <label>
                    <span>Shipment Status</span>
                    <select name="shipment_status">
                        <option value="">All shipments</option>
                        <option value="not_booked"       {{ request('shipment_status') === 'not_booked'       ? 'selected' : '' }}>Pending</option>
                        <option value="booked"           {{ request('shipment_status') === 'booked'           ? 'selected' : '' }}>Booked</option>
                        <option value="manifested"       {{ request('shipment_status') === 'manifested'       ? 'selected' : '' }}>Manifested</option>
                        <option value="in_transit"       {{ request('shipment_status') === 'in_transit'       ? 'selected' : '' }}>In Transit</option>
                        <option value="delivered"        {{ request('shipment_status') === 'delivered'        ? 'selected' : '' }}>Delivered</option>
                        <option value="RTO"              {{ request('shipment_status') === 'RTO'              ? 'selected' : '' }}>RTO</option>
                        <option value="cancelled"        {{ request('shipment_status') === 'cancelled'        ? 'selected' : '' }}>Cancelled</option>
                    </select>
                </label>
            </div>

            {{-- Active filter pills + actions --}}
            <div style="display:flex;align-items:center;justify-content:space-between;margin-top:12px;flex-wrap:wrap;gap:8px;">
                <div style="display:flex;flex-wrap:wrap;gap:6px;">
                    @if(request('search'))
                        <span class="filter-active-pill">Search: {{ request('search') }}</span>
                    @endif
                    @if(request('project_name'))
                        <span class="filter-active-pill">Project: {{ request('project_name') }}</span>
                    @endif
                    @if(request('printing_status'))
                        <span class="filter-active-pill">Printing: {{ str_replace('_',' ',request('printing_status')) }}</span>
                    @endif
                    @if(request('shipment_status'))
                        <span class="filter-active-pill">Shipment: {{ request('shipment_status') === 'not_booked' ? 'Pending' : str_replace('_',' ',request('shipment_status')) }}</span>
                    @endif
                </div>
                <div class="toolbar">
                    <button class="btn btn-primary" type="submit">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
                        Filter
                    </button>
                    <a class="btn" href="{{ route('orders.index') }}">Reset</a>
                </div>
            </div>
        </form>
    </div>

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
                Select a project and upload a CSV file with the required order columns (order_number, customer_name, length, width, height, weight).
            </p>
            <form method="POST" action="{{ route('orders.import') }}" enctype="multipart/form-data" class="form-grid">
                @csrf
                <label style="margin-bottom:16px;">
                    <span>Project <span style="color:var(--color-danger);">*</span></span>
                    <select name="project_id" required style="width:100%;">
                        <option value="">— select project —</option>
                        @foreach ($projects as $project)
                            <option value="{{ $project->id }}" {{ old('project_id') == $project->id ? 'selected' : '' }}>
                                {{ $project->name }}
                            </option>
                        @endforeach
                    </select>
                </label>
                <label style="margin-bottom:24px;">
                    <span>CSV File <span style="color:var(--color-danger);">*</span></span>
                    <input type="file" name="csv_file" accept=".csv,.txt" required style="width:100%;">
                </label>
                <div style="display:flex; gap:12px; justify-content:flex-end;">
                    <button type="button" class="btn" onclick="closeImportModal()">Cancel</button>
                    <button class="btn btn-primary" type="submit">Import Orders</button>
                </div>
            </form>
        </div>
    </div>

    {{-- ── Order List ───────────────────────────────────── --}}
    <div class="section-head">
        <div>
            <h2>Order List</h2>
            <p>{{ $orders->total() }} records found</p>
        </div>
        <div id="select-info" style="display:none; font-size:.88rem; color:var(--color-muted);">
            <span id="selected-count">0</span> selected
        </div>
    </div>

    {{-- Bulk action form wraps the table --}}
    <form method="POST" action="{{ route('orders.bulk-action') }}" id="bulk-form">
        @csrf
        <input type="hidden" name="bulk_action" id="bulk-action-input" value="">

        <div class="card table-wrap">
            <table id="orders-table">
                <thead>
                <tr>
                    <th style="width:44px;">
                        <input type="checkbox" class="order-cb" id="select-all" title="Select all on this page">
                    </th>
                    <th>Order</th>
                    <th>Customer</th>
                    <th>Address</th>
                    <th>Printing Status</th>
                    <th>Shipping Status</th>
                    <th>Dimensions & Weight</th>
                    <th>Total</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                @forelse ($orders as $order)
                    @php
                        $pkgCls = match($order->packaging_status) {
                            'packed'            => 'badge-success',
                            'shipped'           => 'badge-info',
                            'ready_for_packing' => 'badge-warning',
                            'not_booked'        => 'badge-warning',
                            'booked'            => 'badge-info',
                            'manifested'        => 'badge-success',
                            'in_transit'        => 'badge-info',
                            'delivered'         => 'badge-success',
                            'RTO'               => 'badge-danger',
                            'cancelled'         => 'badge-danger',
                            default             => 'badge-warning',
                        };
                    @endphp
                    <tr data-id="{{ $order->id }}">
                        <td>
                            <input type="checkbox" class="order-cb row-cb" name="ids[]" value="{{ $order->id }}">
                        </td>
                        <td>
                            <strong style="font-family:'IBM Plex Mono',monospace; font-size:.88rem;">{{ $order->order_number }}</strong>
                            <div class="muted" style="font-size:.8rem;">{{ optional($order->project)->name ?? '—' }}</div>
                        </td>
                        <td>
                            <div>{{ $order->customer_name }}</div>
                            <div class="muted" style="font-size:.82rem;">{{ $order->customer_phone ?: 'No phone' }}</div>
                        </td>
                        <td>
                            <div title="{{ $order->shipping_address }}">
                                {{ $order->city_and_pincode }}
                            </div>
                        </td>
                        <td>
                            @if($order->labels->isNotEmpty())
                                <span class="badge badge-success">Printed</span>
                            @else
                                <span class="badge badge-warning">Not Printed</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $pkgCls }}">{{ str_replace('_', ' ', $order->packaging_status) }}</span>
                            @if ($order->awb_number && $order->latest_shipment_log)
                                <div style="font-size: 0.8rem; margin-top: 5px; line-height: 1.3;">
                                    <span class="muted" style="font-weight: 500;">{{ $order->latest_shipment_log->courier_name }}</span>
                                    <br>
                                    <a href="{{ $order->tracking_url }}" target="_blank" style="font-family:'IBM Plex Mono',monospace; font-weight:600; text-decoration:underline; color:var(--color-brand);" title="Track Order">
                                        {{ $order->awb_number }}
                                    </a>
                                </div>
                            @endif
                        </td>
                        <td>
                            <div style="display:grid; grid-template-columns: repeat(2, 1fr); gap: 6px; max-width: 155px;" class="dimensions-editor" data-order-id="{{ $order->id }}">
                                <div style="display:flex; align-items:center; gap:2px;">
                                    <span style="font-size:0.75rem; color:var(--color-muted); min-width:8px;">L</span>
                                    <input type="number" step="0.01" value="{{ floatval($order->length) }}" class="dim-input dim-length" style="padding: 2px 4px; font-size: 0.8rem; border-radius: 4px; border: 1px solid var(--color-border); width: 50px; background: var(--color-surface); color: var(--color-text);" onchange="saveDimensions({{ $order->id }})" title="Length">
                                </div>
                                <div style="display:flex; align-items:center; gap:2px;">
                                    <span style="font-size:0.75rem; color:var(--color-muted); min-width:8px;">W</span>
                                    <input type="number" step="0.01" value="{{ floatval($order->width) }}" class="dim-input dim-width" style="padding: 2px 4px; font-size: 0.8rem; border-radius: 4px; border: 1px solid var(--color-border); width: 50px; background: var(--color-surface); color: var(--color-text);" onchange="saveDimensions({{ $order->id }})" title="Width">
                                </div>
                                <div style="display:flex; align-items:center; gap:2px;">
                                    <span style="font-size:0.75rem; color:var(--color-muted); min-width:8px;">H</span>
                                    <input type="number" step="0.01" value="{{ floatval($order->height) }}" class="dim-input dim-height" style="padding: 2px 4px; font-size: 0.8rem; border-radius: 4px; border: 1px solid var(--color-border); width: 50px; background: var(--color-surface); color: var(--color-text);" onchange="saveDimensions({{ $order->id }})" title="Height">
                                </div>
                                <div style="display:flex; align-items:center; gap:2px;">
                                    <span style="font-size:0.75rem; color:var(--color-muted); min-width:8px;">Wt</span>
                                    <input type="number" step="0.01" value="{{ floatval($order->weight) }}" class="dim-input dim-weight" style="padding: 2px 4px; font-size: 0.8rem; border-radius: 4px; border: 1px solid var(--color-border); width: 50px; background: var(--color-surface); color: var(--color-text);" onchange="saveDimensions({{ $order->id }})" title="Weight">
                                </div>
                            </div>
                        </td>
                        <td style="font-family:'IBM Plex Mono',monospace; font-size:.88rem;">
                            ₹{{ number_format((float) $order->grand_total, 2) }}
                        </td>
                        <td style="text-align:right;">
                            <div class="options-dropdown" style="position:relative; display:inline-block;">
                                <button type="button" class="btn btn-icon options-trigger" style="padding: 6px 12px; font-weight: bold; border-radius: 6px; cursor: pointer; background: var(--color-surface); border: 1px solid var(--color-border); color: var(--color-text); line-height: 1;" onclick="toggleOptionsDropdown(event, {{ $order->id }})">
                                    •••
                                </button>
                                <div id="options-menu-{{ $order->id }}" class="dropdown-menu" style="display:none; position:absolute; right:0; top:100%; margin-top:4px; background:var(--color-surface); border:1px solid var(--color-border); border-radius:8px; box-shadow:0 8px 16px rgba(0,0,0,0.1); z-index:100; min-width:160px; overflow:hidden; text-align:left;">
                                    <a class="dropdown-item" href="{{ route('orders.show', $order) }}" style="display:flex; align-items:center; gap:8px; padding:10px 14px; font-size:0.85rem; color:var(--color-text); text-decoration:none; transition:background 120ms ease;">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                        View Details
                                    </a>
                                    <a class="dropdown-item" href="{{ route('orders.edit', $order) }}" style="display:flex; align-items:center; gap:8px; padding:10px 14px; font-size:0.85rem; color:var(--color-text); text-decoration:none; transition:background 120ms ease;">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5Z"/></svg>
                                        Edit Order
                                    </a>
                                    <button type="button" class="dropdown-item dropdown-item-danger" onclick="deleteOrder({{ $order->id }}, '{{ addslashes($order->order_number) }}')" style="display:flex; align-items:center; gap:8px; width:100%; text-align:left; border:none; background:none; padding:10px 14px; font-size:0.85rem; color:var(--color-danger); cursor:pointer; transition:background 120ms ease;">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg>
                                        Delete Order
                                    </button>
                                    <a class="dropdown-item" href="{{ route('orders.shipment.form', $order) }}" style="display:flex; align-items:center; gap:8px; padding:10px 14px; font-size:0.85rem; color:var(--color-text); text-decoration:none; transition:background 120ms ease;">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13" rx="1"/><path d="M16 8h4l3 3v5h-7V8Z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                                        Create Shipment
                                    </a>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9"><div class="empty">No orders found. Try adjusting your filters.</div></td>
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

    {{-- Hidden form for inline packaging update --}}
    <form method="POST" id="packaging-update-form" style="display:none;">
        @csrf
        @method('PATCH')
        <input type="hidden" name="status" id="packaging-update-val">
    </form>

    <div style="margin-top:16px;">{{ $orders->links() }}</div>

    {{-- ── Bulk action sticky bar ───────────────────────── --}}
    <div id="bulk-bar" role="toolbar" aria-label="Bulk actions">
        <span id="bulk-bar-count">0 orders selected</span>
        <div class="bulk-divider"></div>

        <button type="button" class="bulk-btn" onclick="submitBulk('create_shipment')">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13" rx="1"/><path d="M16 8h4l3 3v5h-7V8Z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
            Create Shipment
        </button>

        <button type="button" class="bulk-btn" onclick="submitBulk('generate_labels')">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82Z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>
            Generate Labels
        </button>


        <button type="button" class="bulk-btn" onclick="openLabelSheet('print_labels')">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 14h12v8H6z"/></svg>
            Print Labels
        </button>

        <div class="bulk-divider"></div>

        <button type="button" class="bulk-btn bulk-btn-danger" onclick="submitBulk('delete', true)">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg>
            Delete Orders
        </button>

        <button type="button" id="bulk-bar-cancel" onclick="clearSelection()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
            Cancel
        </button>
    </div>

@endsection

@push('scripts')
<script>
(function () {
    const selectAll    = document.getElementById('select-all');
    const bulkBar      = document.getElementById('bulk-bar');
    const bulkCount    = document.getElementById('bulk-bar-count');
    const selectInfo   = document.getElementById('select-info');
    const selectedCnt  = document.getElementById('selected-count');
    const bulkForm     = document.getElementById('bulk-form');
    const actionInput  = document.getElementById('bulk-action-input');
    const deleteForm   = document.getElementById('delete-single-form');
    const sheetForm    = document.getElementById('label-sheet-form');
    const sheetMode    = document.getElementById('label-sheet-mode');

    function getChecked() {
        return [...document.querySelectorAll('.row-cb:checked')];
    }

    function updateBar() {
        const checked = getChecked();
        const n = checked.length;

        if (n > 0) {
            bulkBar.classList.add('is-visible');
            bulkCount.textContent = n + ' order' + (n !== 1 ? 's' : '') + ' selected';
        } else {
            bulkBar.classList.remove('is-visible');
        }

        selectInfo.style.display = n > 0 ? '' : 'none';
        selectedCnt.textContent = n;

        document.querySelectorAll('.row-cb').forEach(cb => {
            cb.closest('tr').classList.toggle('is-selected', cb.checked);
        });

        const total = document.querySelectorAll('.row-cb').length;
        selectAll.indeterminate = n > 0 && n < total;
        selectAll.checked = total > 0 && n === total;
    }

    // Select-all toggle
    selectAll.addEventListener('change', function () {
        document.querySelectorAll('.row-cb').forEach(cb => cb.checked = this.checked);
        updateBar();
    });

    // Individual checkboxes
    document.querySelectorAll('.row-cb').forEach(cb => {
        cb.addEventListener('change', updateBar);
    });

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
            } else if (type === 'packaging') {
                const form = document.getElementById('packaging-update-form');
                form.action = '{{ url("/orders") }}/' + id + '/packaging';
                document.getElementById('packaging-update-val').value = newVal;
                form.submit();
            }
        });

        // Reset select element so it returns to placeholder
        selectEl.value = '';
    };

    // ── Bulk action submit ───────────────────────────────────────────
    window.submitBulk = function (action, confirmNeeded = false) {
        const checked = getChecked();
        if (checked.length === 0) return;

        if (confirmNeeded) {
            window.customConfirm({
                title: 'Delete Orders',
                message: 'Delete ' + checked.length + ' order(s)? This cannot be undone.',
                isDanger: true
            }, function() {
                actionInput.value = action;
                bulkForm.submit();
            });
        } else {
            actionInput.value = action;
            bulkForm.submit();
        }
    };

    // ── Open label sheet in new tab ──────────────────────────────────
    window.openLabelSheet = function(mode) {
        const checked = getChecked();
        if (checked.length === 0) { alert('Please select at least one order.'); return; }

        // Remove previous id inputs
        sheetForm.querySelectorAll('input[name="ids[]"]').forEach(el => el.remove());

        // Inject selected IDs
        checked.forEach(cb => {
            const inp = document.createElement('input');
            inp.type  = 'hidden';
            inp.name  = 'ids[]';
            inp.value = cb.value;
            sheetForm.appendChild(inp);
        });

        sheetMode.value = mode;
        sheetForm.submit();    // target="_blank" → opens in new tab
    };

    // ── Bulk Import CSV Modal Visibility ──────────────────────────────
    window.openImportModal = function() {
        const modal = document.getElementById('import-orders-modal');
        const card = modal.querySelector('.import-card');
        modal.style.display = 'flex';
        requestAnimationFrame(() => {
            modal.style.opacity = '1';
            card.style.transform = 'scale(1)';
        });
    };

    window.closeImportModal = function() {
        const modal = document.getElementById('import-orders-modal');
        const card = modal.querySelector('.import-card');
        modal.style.opacity = '0';
        card.style.transform = 'scale(0.95)';
        setTimeout(() => {
            modal.style.display = 'none';
        }, 200);
    };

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

    window.createShipmentAction = function(event, id, orderNum) {
        event.stopPropagation();
        alert("Create Shipment functionality will be configured after these changes.");
    };

    window.saveDimensions = function(orderId) {
        const editor = document.querySelector(`.dimensions-editor[data-order-id="${orderId}"]`);
        if (!editor) return;

        const length = editor.querySelector('.dim-length').value;
        const width = editor.querySelector('.dim-width').value;
        const height = editor.querySelector('.dim-height').value;
        const weight = editor.querySelector('.dim-weight').value;

        // Perform the patch call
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
                // Flash success color briefly
                editor.querySelectorAll('.dim-input').forEach(inp => {
                    inp.style.borderColor = 'var(--color-success)';
                });
                setTimeout(() => {
                    editor.querySelectorAll('.dim-input').forEach(inp => {
                        inp.style.borderColor = '';
                    });
                }, 800);
            }
        })
        .catch(err => {
            console.error(err);
            let msg = 'Failed to save dimensions.';
            if (err.errors) {
                msg += '\n' + Object.values(err.errors).flat().join('\n');
            }
            alert(msg);
        });
    };

    // ── Clear selection ──────────────────────────────────────────────
    window.clearSelection = function () {
        document.querySelectorAll('.row-cb').forEach(cb => cb.checked = false);
        selectAll.checked = false;
        updateBar();
    };

    // Add bottom padding when bulk bar visible so content isn't hidden
    const observer = new MutationObserver(() => {
        document.body.style.paddingBottom = bulkBar.classList.contains('is-visible') ? '80px' : '';
    });
    observer.observe(bulkBar, { attributes: true, attributeFilter: ['class'] });
})();
</script>
@endpush
