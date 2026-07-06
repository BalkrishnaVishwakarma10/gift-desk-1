@extends('layouts.app')

@section('page_title', 'Manifest')
@section('page_subtitle', 'Courier handover manifests — scan packed orders and mark them shipped')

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
        .manifest-cb {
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
            margin-top: 4px;
            background: var(--color-surface);
            border: 1px solid var(--color-border);
            border-radius: 8px;
            box-shadow: 0 8px 16px rgba(0,0,0,0.1);
            z-index: 100;
            min-width: 150px;
            overflow: hidden;
            text-align: left;
        }
        .dropdown-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 10px 14px;
            font-size: 0.85rem;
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
    {{-- Alerts --}}
    @if (session('status') === 'manifests-finalized')
        <div class="flash" style="background:var(--color-brand-soft);color:var(--color-brand-strong);border-color:#b3d9c5; margin-bottom:18px;">
            ✅ Scanned orders in {{ session('bulk_count') }} manifest(s) have been successfully finalized and marked as manifested.
        </div>
    @endif
    @if (session('status') === 'manifests-cancelled')
        <div class="flash" style="background:var(--color-danger-soft);color:var(--color-danger);border-color:#f5b8b5; margin-bottom:18px;">
            ⚠️ {{ session('bulk_count') }} manifest(s) have been cancelled and their orders reverted to booked status.
        </div>
    @endif
    @if (session('status') === 'manifest-finalized')
        <div class="flash" style="background:var(--color-brand-soft);color:var(--color-brand-strong);border-color:#b3d9c5; margin-bottom:18px;">
            ✅ Manifest has been successfully finalized.
        </div>
    @endif
    @if (session('status') === 'manifest-cancelled')
        <div class="flash" style="background:var(--color-danger-soft);color:var(--color-danger);border-color:#f5b8b5; margin-bottom:18px;">
            ⚠️ Manifest has been cancelled.
        </div>
    @endif

    {{-- Filters --}}
    <div class="card card-pad" style="margin-bottom: 18px;">
        <form method="GET" action="{{ route('manifest.index') }}" class="grid grid-4" style="align-items:end; gap:14px;">
            {{-- Search by order/AWB no. --}}
            <label>
                <span>Search Order No.</span>
                <div style="position:relative;">
                    <svg style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--color-muted);pointer-events:none;" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Order or AWB no.…" style="padding-left:36px;">
                </div>
            </label>

            {{-- Project --}}
            <label>
                <span>Project</span>
                <select name="project_id">
                    <option value="">All projects</option>
                    @foreach ($projects as $project)
                        <option value="{{ $project->id }}" {{ request('project_id') == $project->id ? 'selected' : '' }}>
                            {{ $project->name }}
                        </option>
                    @endforeach
                </select>
            </label>

            <div class="toolbar">
                <button class="btn btn-primary" type="submit">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
                    Filter
                </button>
                <a class="btn" href="{{ route('manifest.index') }}">Reset</a>
            </div>
        </form>
    </div>

    <div class="section-head">
        <div>
            <h2>All Handover Manifests</h2>
            <p>{{ $manifests->total() }} manifests found</p>
        </div>
    </div>

    {{-- Status separation tabs --}}
    @php
        $currentStatus = request('status');
    @endphp
    <div style="display:flex; gap:10px; align-items:center; margin-bottom:18px; flex-wrap:wrap; background: var(--color-surface); padding: 12px; border-radius: 14px; border: 1px solid var(--color-border);">
        <a href="{{ request()->fullUrlWithQuery(['status' => '']) }}" 
           class="badge" style="padding:8px 16px; border-radius:100px; font-weight:600; text-decoration:none; transition: all 120ms ease; {{ empty($currentStatus) ? 'background:var(--color-ink); color:#fff;' : 'background:var(--color-surface-alt); border:1px solid var(--color-border); color:var(--color-muted);' }}">
            All {{ $counts['all'] }}
        </a>
        <a href="{{ request()->fullUrlWithQuery(['status' => 'pending']) }}" 
           class="badge" style="padding:8px 16px; border-radius:100px; font-weight:600; text-decoration:none; transition: all 120ms ease; {{ $currentStatus === 'pending' ? 'background:var(--color-ink); color:#fff;' : 'background:var(--color-surface-alt); border:1px solid var(--color-border); color:var(--color-muted);' }}">
            Pending {{ $counts['pending'] }}
        </a>
        <a href="{{ request()->fullUrlWithQuery(['status' => 'manifested']) }}" 
           class="badge" style="padding:8px 16px; border-radius:100px; font-weight:600; text-decoration:none; transition: all 120ms ease; {{ $currentStatus === 'manifested' ? 'background:var(--color-ink); color:#fff;' : 'background:var(--color-surface-alt); border:1px solid var(--color-border); color:var(--color-muted);' }}">
            Manifested {{ $counts['manifested'] }}
        </a>
        <a href="{{ request()->fullUrlWithQuery(['status' => 'in_transit']) }}" 
           class="badge" style="padding:8px 16px; border-radius:100px; font-weight:600; text-decoration:none; transition: all 120ms ease; {{ $currentStatus === 'in_transit' ? 'background:var(--color-ink); color:#fff;' : 'background:var(--color-surface-alt); border:1px solid var(--color-border); color:var(--color-muted);' }}">
            In Transit {{ $counts['in_transit'] }}
        </a>
        <a href="{{ request()->fullUrlWithQuery(['status' => 'delivered']) }}" 
           class="badge" style="padding:8px 16px; border-radius:100px; font-weight:600; text-decoration:none; transition: all 120ms ease; {{ $currentStatus === 'delivered' ? 'background:var(--color-ink); color:#fff;' : 'background:var(--color-surface-alt); border:1px solid var(--color-border); color:var(--color-muted);' }}">
            Delivered {{ $counts['delivered'] }}
        </a>
        <a href="{{ request()->fullUrlWithQuery(['status' => 'RTO']) }}" 
           class="badge" style="padding:8px 16px; border-radius:100px; font-weight:600; text-decoration:none; transition: all 120ms ease; {{ $currentStatus === 'RTO' ? 'background:var(--color-ink); color:#fff;' : 'background:var(--color-surface-alt); border:1px solid var(--color-border); color:var(--color-muted);' }}">
            RTO {{ $counts['RTO'] }}
        </a>
        <a href="{{ request()->fullUrlWithQuery(['status' => 'cancelled']) }}" 
           class="badge" style="padding:8px 16px; border-radius:100px; font-weight:600; text-decoration:none; transition: all 120ms ease; {{ $currentStatus === 'cancelled' ? 'background:var(--color-ink); color:#fff;' : 'background:var(--color-surface-alt); border:1px solid var(--color-border); color:var(--color-muted);' }}">
            Cancelled {{ $counts['cancelled'] }}
        </a>
    </div>

    <form id="bulk-action-form" method="POST" action="{{ route('manifest.bulk-action') }}">
        @csrf
        <input type="hidden" name="bulk_action" id="bulk-action-input" value="">
        
        <div class="card table-wrap">
            <table>
                <thead>
                <tr>
                    <th style="width:44px;">
                        <input type="checkbox" class="manifest-cb" id="select-all" title="Select all on this page">
                    </th>
                    <th>Manifest</th>
                    <th>Project</th>
                    <th>Orders</th>
                    <th>Status</th>
                    <th>Created By</th>
                    <th>Manifested At</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                @forelse ($manifests as $manifest)
                    <tr data-id="{{ $manifest->id }}">
                        <td>
                            <input type="checkbox" class="manifest-cb row-cb" name="ids[]" value="{{ $manifest->id }}">
                        </td>
                        <td>
                            <strong>MFT-{{ str_pad($manifest->id, 4, '0', STR_PAD_LEFT) }}</strong>
                            <div class="muted" style="font-size:.82rem;">{{ $manifest->created_at->format('d M Y') }}</div>
                        </td>
                        <td>{{ optional($manifest->project)->name ?? '—' }}</td>
                        <td>
                            <span class="badge badge-info">{{ $manifest->items_count }} orders</span>
                        </td>
                        <td>
                            @php
                                $statusCls = match($manifest->status) {
                                    'manifested' => 'badge-success',
                                    'in_transit' => 'badge-info',
                                    'delivered'  => 'badge-success',
                                    'cancelled'  => 'badge-danger',
                                    default      => 'badge-warning',
                                };
                            @endphp
                            <span class="badge {{ $statusCls }}">{{ str_replace('_', ' ', ucfirst($manifest->status)) }}</span>
                        </td>
                        <td>{{ optional($manifest->creator)->name ?? '—' }}</td>
                        <td class="muted">{{ $manifest->manifested_at ? $manifest->manifested_at->format('d M Y, H:i') : '—' }}</td>
                        <td style="text-align:right;">
                            <div class="options-dropdown" style="position:relative; display:inline-block;">
                                <button type="button" class="btn btn-icon options-trigger" style="padding: 6px 12px; font-weight: bold; border-radius: 6px; cursor: pointer; background: var(--color-surface); border: 1px solid var(--color-border); color: var(--color-text); line-height: 1;" onclick="toggleOptionsDropdown(event, {{ $manifest->id }})">
                                    •••
                                </button>
                                <div id="options-menu-{{ $manifest->id }}" class="dropdown-menu">
                                    <a class="dropdown-item" href="{{ route('manifest.show', $manifest) }}">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                        View Details
                                    </a>
                                    @if(in_array($manifest->status, ['pending'], true))
                                        <button type="button" class="dropdown-item" onclick="confirmAction(event, 'finalize', {{ $manifest->id }}, 'MFT-{{ str_pad($manifest->id, 4, "0", STR_PAD_LEFT) }}')">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                                            Manifest
                                        </button>
                                        <button type="button" class="dropdown-item dropdown-item-danger" onclick="confirmAction(event, 'cancel', {{ $manifest->id }}, 'MFT-{{ str_pad($manifest->id, 4, "0", STR_PAD_LEFT) }}')">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                                            Cancel
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8"><div class="empty">No manifests yet. Click "New Manifest" to get started.</div></td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div style="margin-top: 16px;">
            {{ $manifests->links() }}
        </div>

        {{-- Bulk actions sticky bar --}}
        <div id="bulk-bar" role="toolbar" aria-label="Bulk actions">
            <span id="bulk-bar-count">0 manifests selected</span>
            <div class="bulk-divider"></div>
            <button type="button" class="bulk-btn" onclick="submitBulk('manifest')">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 8h14M5 8a2 2 0 1 0 0-4h14a2 2 0 1 0 0 4M5 8v10a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8"/></svg>
                Manifest Handover
            </button>
            <button type="button" class="bulk-btn bulk-btn-danger" onclick="submitBulk('cancel')">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                Cancel Manifests
            </button>
            <button type="button" id="bulk-bar-cancel" onclick="clearSelection()">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                Cancel
            </button>
        </div>
    </form>

    {{-- Individual Action Forms --}}
    <form id="action-finalize-form" method="POST" action="" style="display:none;">@csrf</form>
    <form id="action-cancel-form" method="POST" action="" style="display:none;">@csrf</form>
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
        const actionLabel = action === 'finalize' ? 'finalize/manifest' : 'cancel';
        const isDanger = action === 'cancel';
        window.customConfirm({
            title: action === 'finalize' ? 'Finalize Manifest' : 'Cancel Manifest',
            message: `Are you sure you want to ${actionLabel} manifest ${code}?`,
            isDanger: isDanger,
            confirmText: action === 'finalize' ? 'Confirm' : 'Cancel'
        }, function() {
            if (action === 'finalize') {
                const form = document.getElementById('action-finalize-form');
                form.action = `/manifest/${id}/finalize`;
                form.submit();
            } else {
                const form = document.getElementById('action-cancel-form');
                form.action = `/manifest/${id}/cancel`;
                form.submit();
            }
        });
    };

    // ── Checkboxes & Bulk Selection ──────────────────────────────────
    function updateBar() {
        const checked = document.querySelectorAll('.row-cb:checked');
        const total   = checked.length;
        
        bulkCount.textContent = `${total} manifest${total === 1 ? '' : 's'} selected`;
        bulkBar.classList.toggle('is-visible', total > 0);

        // Highlight selected rows
        rowCheckboxes.forEach(cb => {
            const tr = cb.closest('tr');
            if (tr) {
                tr.classList.toggle('is-selected', cb.checked);
            }
        });
    }

    selectAll.addEventListener('change', () => {
        rowCheckboxes.forEach(cb => cb.checked = selectAll.checked);
        updateBar();
    });

    rowCheckboxes.forEach(cb => {
        cb.addEventListener('change', () => {
            updateBar();
            // Check if all row checkboxes are ticked
            selectAll.checked = document.querySelectorAll('.row-cb:not(:checked)').length === 0;
        });
    });

    window.clearSelection = function () {
        rowCheckboxes.forEach(cb => cb.checked = false);
        selectAll.checked = false;
        updateBar();
    };

    window.submitBulk = function (action) {
        const checked = document.querySelectorAll('.row-cb:checked');
        if (checked.length === 0) return;
        
        const actionLabel = action === 'manifest' ? 'finalize/manifest' : 'cancel';
        const isDanger = action === 'cancel';
        window.customConfirm({
            title: action === 'manifest' ? 'Bulk Finalize Manifests' : 'Bulk Cancel Manifests',
            message: `Are you sure you want to bulk ${actionLabel} the ${checked.length} selected manifest(s)?`,
            isDanger: isDanger
        }, function() {
            bulkInput.value = action;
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
