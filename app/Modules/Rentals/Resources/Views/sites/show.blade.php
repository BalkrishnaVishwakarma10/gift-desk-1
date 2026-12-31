@extends('layouts.app')

@php
    use App\Modules\Rentals\Models\RentalSiteTransaction;
    use App\Modules\Rentals\Models\RentalVisit;
    $netPositive = $financial['net_profit'] >= 0;
@endphp

@section('page_title', $site->company_name)
@section('page_subtitle', $site->site_code.' · '.$site->site_name)

@section('page_actions')
    <a class="btn" href="{{ route('rentals.sites.index') }}">← All Sites</a>
    <button type="button" class="btn" onclick="openTxModal('expense')">+ Expense / Income</button>
    <button type="button" class="btn btn-primary" onclick="openAssignModal()">+ Assign Visit</button>

    <div class="site-actions-menu" id="site-actions-menu">
        <button type="button" class="btn" onclick="toggleSiteActions(event)" aria-haspopup="true" aria-expanded="false">
            Actions ▾
        </button>
        <div class="site-actions-dropdown" role="menu">
            <a href="{{ route('rentals.sites.edit', $site) }}" class="site-drop-item" role="menuitem">
                Edit Site
            </a>
            <button type="button" class="site-drop-item" role="menuitem" onclick="closeSiteActions(); openBreakdownModal();">
                Breakdown &amp; History
            </button>
            <button type="button" class="site-drop-item" role="menuitem" onclick="closeSiteActions(); openSeriesModal();">
                Auto-Generate Visits
            </button>
            @if (auth()->user()?->isAdmin())
                <div style="border-top:1px solid var(--color-border); margin:4px 0;"></div>
                <form method="POST" action="{{ route('rentals.sites.destroy', $site) }}" data-confirm="Delete site '{{ addslashes($site->company_name) }}' and hide its visits?" style="margin:0;">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="site-drop-item is-danger" role="menuitem">Delete Site</button>
                </form>
            @endif
        </div>
    </div>
@endsection

@section('content')
    {{-- Site Details + Plants, Pots & Schedule --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(290px, 1fr)); gap: 14px; margin-bottom: 18px;">
        <div class="card card-pad">
            <h3 style="margin:0 0 12px; font-size:0.95rem;">Client &amp; Site Details</h3>
            <dl style="display:grid; grid-template-columns: 135px 1fr; gap:8px; margin:0; font-size:0.86rem;">
                <dt class="muted">Status</dt>
                <dd style="margin:0;"><strong>{{ $site->status_label }}</strong></dd>
                @if ($site->site_mode_label)
                    <dt class="muted">Site Mode</dt>
                    <dd style="margin:0;">{{ $site->site_mode_label }}</dd>
                @endif
                <dt class="muted">Monthly Rental Value</dt>
                <dd style="margin:0;">
                    <strong style="color:var(--color-brand-strong, #1f4d36);">
                        {{ $site->monthly_rent !== null ? '₹'.number_format((float) $site->monthly_rent, 2) : '—' }}
                    </strong>
                </dd>
                @if ($site->po_number || $site->po_date)
                    <dt class="muted">PO Details</dt>
                    <dd style="margin:0;">{{ $site->po_number ?: '—' }} {{ $site->po_date ? '· '.$site->po_date->format('d M Y') : '' }}</dd>
                @endif
                @if ($site->gst_number)
                    <dt class="muted">GST No.</dt>
                    <dd style="margin:0;">{{ $site->gst_number }}</dd>
                @endif
                @if ($site->contract_doc_path)
                    <dt class="muted">Contract Doc</dt>
                    <dd style="margin:0;"><a href="{{ route('rentals.sites.contract', $site) }}" target="_blank" rel="noopener" style="color:var(--color-brand); font-weight:600;">{{ $site->contract_doc_name ?: 'View Document' }} ↗</a></dd>
                @endif
                <dt class="muted">Contact</dt>
                <dd style="margin:0;">{{ $site->contact_name ?: '—' }}</dd>
                <dt class="muted">Phone</dt>
                <dd style="margin:0;">
                    @if ($site->contact_phone)
                        <a href="tel:{{ $site->contact_phone }}">{{ $site->contact_phone }}</a>
                    @else — @endif
                    @if ($site->contact_alternate_phone)
                        <span class="muted"> · Alt:</span> <a href="tel:{{ $site->contact_alternate_phone }}">{{ $site->contact_alternate_phone }}</a>
                    @endif
                </dd>
                <dt class="muted">Email</dt>
                <dd style="margin:0;">{{ $site->contact_email ?: '—' }}</dd>
                <dt class="muted">Address</dt>
                <dd style="margin:0;">
                    {{ $site->full_address ?: '—' }}
                    @if ($site->map_link)
                        <div><a href="{{ $site->map_link }}" target="_blank" rel="noopener" style="color:var(--color-brand); font-weight:600;">Open in Google Maps ↗</a></div>
                    @endif
                </dd>
                @if ($site->project)
                    <dt class="muted">Project</dt>
                    <dd style="margin:0;"><a href="{{ route('projects.show', $site->project) }}">{{ $site->project->name }}</a></dd>
                @endif
            </dl>
        </div>

        <div class="card card-pad">
            <h3 style="margin:0 0 12px; font-size:0.95rem;">Plants, Pots &amp; Schedule</h3>
            <dl style="display:grid; grid-template-columns: 125px 1fr; gap:8px; margin:0; font-size:0.86rem;">
                <dt class="muted">Total Plants</dt>
                <dd style="margin:0;"><strong>{{ $site->total_plants }}</strong></dd>
                <dt class="muted">Total Pots</dt>
                <dd style="margin:0;"><strong>{{ $site->total_pots }}</strong></dd>
                @if ($site->plant_details)
                    <dt class="muted">Plant Details</dt>
                    <dd style="margin:0;">{{ $site->plant_details }}</dd>
                @endif
                @if ($site->pot_details)
                    <dt class="muted">Pot Details</dt>
                    <dd style="margin:0;">{{ $site->pot_details }}</dd>
                @endif
                <dt class="muted">Contract</dt>
                <dd style="margin:0;">
                    {{ $site->contract_start_date?->format('d M Y') ?? '—' }} to {{ $site->contract_end_date?->format('d M Y') ?? '—' }}
                </dd>
                <dt class="muted">Visit Schedule</dt>
                <dd style="margin:0;">{{ $site->frequency_label }} · Next: <strong>{{ $site->next_visit_date?->format('d M Y') ?? 'Not scheduled' }}</strong></dd>
                <dt class="muted">Default Staff</dt>
                <dd style="margin:0;">
                    @php $staffNames = $site->assigned_staff_names; @endphp
                    {{ !empty($staffNames) ? implode(', ', $staffNames) : 'Unassigned' }}
                </dd>
            </dl>
            @if ($site->notes)
                <div style="margin-top:10px; padding-top:10px; border-top:1px solid var(--color-border); font-size:0.83rem;">
                    <span class="muted" style="font-weight:600;">Notes:</span> {{ $site->notes }}
                </div>
            @endif
        </div>
    </div>

    {{-- Visit History --}}
    <div class="section-head" style="margin-bottom:8px;">
        <div>
            <h2>Visit History</h2>
            <p>{{ $visits->total() }} total visits recorded</p>
        </div>
    </div>

    <div class="card table-wrap" style="margin-bottom:16px; overflow:visible;">
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Type</th>
                    <th>Status</th>
                    <th>Staff</th>
                    <th>Plant Changes</th>
                    <th>Time Spent</th>
                    <th>Done By</th>
                    <th style="text-align:right;">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($visits as $visit)
                    <tr>
                        <td>
                            <div style="font-weight:600;">{{ $visit->scheduled_date?->format('d M Y') }}</div>
                            @if ($visit->scheduled_time_slot)
                                <div class="muted" style="font-size:0.74rem;">{{ $visit->scheduled_time_slot }}</div>
                            @endif
                        </td>
                        <td>{{ $visit->type_label }}</td>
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
                        <td>
                            <div>{{ $visit->assignedStaff?->name ?? 'Unassigned' }}</div>
                            @if ($visit->replacementStaff)
                                <div class="muted" style="font-size:0.71rem; color:#b45309; font-weight:600;">Covered by: {{ $visit->replacementStaff->name }}</div>
                            @endif
                        </td>
                        <td style="font-size:0.82rem;">
                            @if ($visit->status === 'completed')
                                Replaced: {{ $visit->plants_replaced }} · Added: {{ $visit->plants_added }} · Removed: {{ $visit->plants_removed }}
                            @else — @endif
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
                                <button type="button" class="btn" onclick="toggleRowMenu(event, this)" style="height:28px; padding:0 10px; font-size:0.76rem;">
                                    Action ▾
                                </button>
                                <div class="row-actions-dropdown" role="menu">
                                    <a href="{{ route('rentals.visits.show', $visit) }}" class="site-drop-item" role="menuitem">View</a>
                                    @if ($visit->canBeCompleted())
                                        <button type="button" class="site-drop-item" role="menuitem"
                                                onclick="closeAllRowMenus(); openAssignAnotherModal('{{ route('rentals.visits.assign-another', $visit) }}', '{{ addslashes($visit->scheduled_date?->format('d M Y') ?? '') }}', '{{ addslashes($visit->assignedStaff?->name ?? 'Unassigned') }}', '{{ $visit->replacement_staff_id ?? '' }}', '{{ addslashes($visit->replacement_staff_note ?? '') }}');">
                                            Assign Another
                                        </button>
                                        <form method="POST" action="{{ route('rentals.visits.mark-done', $visit) }}" style="margin:0;">
                                            @csrf
                                            <button type="submit" class="site-drop-item" role="menuitem">Mark Done</button>
                                        </form>
                                    @endif
                                    @if (auth()->user()?->isAdmin())
                                        <div style="border-top:1px solid var(--color-border); margin:4px 0;"></div>
                                        <form method="POST" action="{{ route('rentals.visits.destroy', $visit) }}" data-confirm="Delete this visit?" style="margin:0;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="site-drop-item is-danger" role="menuitem">Delete</button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align:center; padding:24px;" class="muted">No visits scheduled yet for this site.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $visits->links() }}</div>

    {{-- 1. Add Expense / Income Popup Modal --}}
    <div id="tx-modal" class="tx-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="tx-modal-title" onclick="if (event.target === this) closeTxModal();">
        <div class="tx-modal-dialog" style="max-width:520px;">
            <div class="tx-modal-head">
                <div>
                    <h3 id="tx-modal-title" style="margin:0; font-size:1rem; font-weight:700;">Add Expense / Income</h3>
                    <div class="muted" style="font-size:0.76rem;">{{ $site->site_code }} · {{ $site->company_name }}</div>
                </div>
                <button type="button" onclick="closeTxModal()" class="tx-modal-close" aria-label="Close">✕</button>
            </div>

            <div style="padding:14px 18px 18px;">
                <div style="display:inline-flex; padding:3px; border-radius:999px; background:#edf1ee; gap:3px; margin-bottom:14px;">
                    <button type="button" id="tx-btn-expense" onclick="setTxType('expense')" class="tx-toggle-btn is-expense">Expense</button>
                    <button type="button" id="tx-btn-income" onclick="setTxType('income')" class="tx-toggle-btn">Income</button>
                </div>

                @if ($errors->any())
                    <div style="background:#fbeae8; color:#b3261e; border:1px solid #f4c7c3; border-radius:8px; padding:8px 11px; font-size:0.80rem; margin-bottom:12px;">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('rentals.sites.transactions.store', $site) }}" id="tx-form">
                    @csrf
                    <input type="hidden" name="type" id="tx-type-input" value="{{ old('type', 'expense') }}">

                    <div style="display:grid; grid-template-columns: 1fr 1fr; gap:11px;">
                        <label class="tx-field">
                            <span>Category <span style="color:var(--color-danger);">*</span></span>
                            <select name="category" id="tx-category-select" required></select>
                        </label>

                        <label class="tx-field">
                            <span>Date <span style="color:var(--color-danger);">*</span></span>
                            <input type="date" name="transaction_date" required value="{{ old('transaction_date', today()->toDateString()) }}">
                        </label>

                        <label class="tx-field" style="grid-column: 1 / -1;">
                            <span>Description / Item <span style="color:var(--color-danger);">*</span></span>
                            <input type="text" name="title" id="tx-title-input" required value="{{ old('title') }}" placeholder="e.g. 12 Areca Palms, Tempo Transport, 2 Workers Labour">
                        </label>

                        <label class="tx-field tx-expense-only" id="tx-qty-wrap">
                            <span>Qty (optional)</span>
                            <input type="number" step="0.01" min="0" name="quantity" id="tx-qty" value="{{ old('quantity') }}" placeholder="e.g. 10" oninput="calcTxAmount()">
                        </label>

                        <label class="tx-field tx-expense-only" id="tx-rate-wrap">
                            <span>Rate / Unit ₹ (optional)</span>
                            <input type="number" step="0.01" min="0" name="unit_rate" id="tx-rate" value="{{ old('unit_rate') }}" placeholder="e.g. 250" oninput="calcTxAmount()">
                        </label>

                        <label class="tx-field" style="grid-column: 1 / -1;">
                            <span>Total Amount ₹ <span style="color:var(--color-danger);">*</span></span>
                            <input type="number" step="0.01" min="0.01" name="amount" id="tx-amount" value="{{ old('amount') }}" placeholder="Auto-calculated or enter manually">
                        </label>

                        <label class="tx-field">
                            <span id="tx-party-label">Vendor / Paid To</span>
                            <input type="text" name="party_name" id="tx-party-input" value="{{ old('party_name') }}" placeholder="e.g. Pune Nursery / UPI">
                        </label>

                        <label class="tx-field">
                            <span>Bill / Ref #</span>
                            <input type="text" name="reference" value="{{ old('reference') }}" placeholder="Invoice or UPI ref">
                        </label>

                        <label class="tx-field" style="grid-column: 1 / -1;">
                            <span>Notes (optional)</span>
                            <input type="text" name="notes" value="{{ old('notes') }}" placeholder="Any extra remarks">
                        </label>
                    </div>

                    <div style="margin-top:16px; padding-top:12px; border-top:1px solid var(--color-border); display:flex; justify-content:flex-end; gap:8px;">
                        <button type="button" onclick="closeTxModal()" class="btn">Cancel</button>
                        <button type="submit" id="tx-submit-btn" class="btn btn-primary">Save Expense</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- 2. Breakdown & History Popup Modal --}}
    <div id="breakdown-modal" class="tx-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="bd-modal-title" onclick="if (event.target === this) closeBreakdownModal();">
        <div class="tx-modal-dialog" style="max-width:860px;">
            <div class="tx-modal-head">
                <div>
                    <h3 id="bd-modal-title" style="margin:0; font-size:1rem; font-weight:700;">Breakdown &amp; History</h3>
                    <div class="muted" style="font-size:0.76rem;">{{ $site->site_code }} · {{ $site->company_name }}</div>
                </div>
                <div style="display:flex; gap:8px; align-items:center;">
                    <button type="button" class="btn btn-primary" style="height:30px; padding:0 10px; font-size:0.76rem;" onclick="closeBreakdownModal(); openTxModal('expense');">+ Expense / Income</button>
                    <button type="button" onclick="closeBreakdownModal()" class="tx-modal-close" aria-label="Close">✕</button>
                </div>
            </div>

            <div style="padding:16px 18px 18px;">
                {{-- Totals Row --}}
                <div style="display:grid; grid-template-columns: repeat(3, 1fr); gap:10px; margin-bottom:14px;">
                    <div style="border:1px solid var(--color-border); border-left:3px solid #1f7a4c; border-radius:8px; padding:10px 12px; background:#f9fbf9;">
                        <div class="muted" style="font-size:0.70rem; font-weight:700; text-transform:uppercase;">Total Income</div>
                        <div style="font-size:1.15rem; font-weight:700; color:#1f7a4c;">₹{{ number_format($financial['total_income'], 2) }}</div>
                    </div>
                    <div style="border:1px solid var(--color-border); border-left:3px solid #b3261e; border-radius:8px; padding:10px 12px; background:#fefaf9;">
                        <div class="muted" style="font-size:0.70rem; font-weight:700; text-transform:uppercase;">Total Spending</div>
                        <div style="font-size:1.15rem; font-weight:700; color:#b3261e;">₹{{ number_format($financial['total_expense'], 2) }}</div>
                    </div>
                    <div style="border:1px solid var(--color-border); border-left:3px solid {{ $netPositive ? '#2f6d4f' : '#b45309' }}; border-radius:8px; padding:10px 12px; background:#f7f8fa;">
                        <div class="muted" style="font-size:0.70rem; font-weight:700; text-transform:uppercase;">Net Balance</div>
                        <div style="font-size:1.15rem; font-weight:700; color:{{ $netPositive ? '#1f4d36' : '#b45309' }};">
                            {{ $netPositive ? '' : '−' }}₹{{ number_format(abs($financial['net_profit']), 2) }}
                        </div>
                    </div>
                </div>

                {{-- Category Breakdowns --}}
                <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap:12px; margin-bottom:16px;">
                    <div style="border:1px solid var(--color-border); border-radius:10px; padding:12px;">
                        <div style="font-size:0.84rem; font-weight:700; margin-bottom:8px;">Spending Breakdown</div>
                        <div style="display:flex; flex-direction:column; gap:7px;">
                            @foreach ($financial['expense_breakdown'] as $row)
                                <button type="button" onclick="filterTxRows('expense', '{{ $row['key'] }}')" style="display:block; width:100%; border:none; background:transparent; padding:0; text-align:left; cursor:pointer; font-family:inherit;">
                                    <div style="display:flex; justify-content:space-between; font-size:0.78rem; margin-bottom:2px;">
                                        <span style="font-weight:600;">
                                            <span style="display:inline-block; width:7px; height:7px; border-radius:999px; background:{{ $row['color'] }}; margin-right:4px;"></span>
                                            {{ $row['label'] }}
                                            @if ($row['count'] > 0)<span class="muted">({{ $row['count'] }})</span>@endif
                                        </span>
                                        <span><strong>₹{{ number_format($row['amount'], 2) }}</strong> <span class="muted">{{ $row['percent'] }}%</span></span>
                                    </div>
                                    <div style="width:100%; height:6px; background:#edf1ee; border-radius:999px; overflow:hidden;">
                                        <div style="height:100%; width:{{ min(100, $row['percent']) }}%; background:{{ $row['color'] }};"></div>
                                    </div>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div style="border:1px solid var(--color-border); border-radius:10px; padding:12px;">
                        <div style="font-size:0.84rem; font-weight:700; margin-bottom:8px;">Income Breakdown</div>
                        <div style="display:flex; flex-direction:column; gap:7px;">
                            @foreach ($financial['income_breakdown'] as $row)
                                <button type="button" onclick="filterTxRows('income', '{{ $row['key'] }}')" style="display:block; width:100%; border:none; background:transparent; padding:0; text-align:left; cursor:pointer; font-family:inherit;">
                                    <div style="display:flex; justify-content:space-between; font-size:0.78rem; margin-bottom:2px;">
                                        <span style="font-weight:600;">
                                            {{ $row['label'] }}
                                            @if ($row['count'] > 0)<span class="muted">({{ $row['count'] }})</span>@endif
                                        </span>
                                        <span><strong>₹{{ number_format($row['amount'], 2) }}</strong> <span class="muted">{{ $row['percent'] }}%</span></span>
                                    </div>
                                    <div style="width:100%; height:6px; background:#edf1ee; border-radius:999px; overflow:hidden;">
                                        <div style="height:100%; width:{{ min(100, $row['percent']) }}%; background:#1f7a4c;"></div>
                                    </div>
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Filter Bar inside History Modal --}}
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:8px;">
                    <div style="font-size:0.86rem; font-weight:700;">Transaction History (<span id="bd-visible-count">{{ $transactions->count() }}</span>)</div>
                    <div style="display:flex; gap:6px; flex-wrap:wrap;">
                        <button type="button" class="btn btn-primary" data-bd-filter="all" onclick="filterTxRows('all', '')" style="height:28px; padding:0 10px; font-size:0.76rem;">All</button>
                        <button type="button" class="btn" data-bd-filter="expense" onclick="filterTxRows('expense', '')" style="height:28px; padding:0 10px; font-size:0.76rem;">Expenses</button>
                        <button type="button" class="btn" data-bd-filter="income" onclick="filterTxRows('income', '')" style="height:28px; padding:0 10px; font-size:0.76rem;">Income</button>
                        <span id="bd-cat-chip" style="display:none; align-items:center; gap:4px; padding:0 8px; height:28px; border-radius:7px; background:#e6f0ea; color:#1f4d36; font-size:0.75rem; font-weight:600;">
                            <span id="bd-cat-label"></span>
                            <button type="button" onclick="filterTxRows('all', '')" style="border:none; background:transparent; cursor:pointer; font-weight:700; color:#1f4d36;">✕</button>
                        </span>
                    </div>
                </div>

                <div class="table-wrap" style="border:1px solid var(--color-border); border-radius:10px; max-height:300px; overflow-y:auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Type</th>
                                <th>Category</th>
                                <th>Description</th>
                                <th>Done By</th>
                                <th style="text-align:right;">Amount</th>
                                @if (auth()->user()?->isAdmin())
                                    <th style="text-align:right;">Action</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody id="bd-history-tbody">
                            @forelse ($transactions as $tx)
                                <tr data-tx-row data-tx-type="{{ $tx->type }}" data-tx-category="{{ $tx->category }}">
                                    <td style="white-space:nowrap; font-size:0.79rem;">{{ $tx->transaction_date?->format('d M Y') }}</td>
                                    <td>
                                        <span class="badge {{ $tx->type === 'income' ? 'badge-success' : 'badge-danger' }}">
                                            {{ $tx->type === 'income' ? 'Income' : 'Expense' }}
                                        </span>
                                    </td>
                                    <td style="white-space:nowrap; font-size:0.79rem; font-weight:600;">{{ $tx->category_label }}</td>
                                    <td>
                                        <div style="font-weight:600; font-size:0.82rem;">{{ $tx->title }}</div>
                                        <div class="muted" style="font-size:0.72rem;">
                                            @if ($tx->quantity && $tx->unit_rate)
                                                {{ rtrim(rtrim(number_format((float) $tx->quantity, 2), '0'), '.') }} × ₹{{ number_format((float) $tx->unit_rate, 2) }}
                                            @endif
                                            @if ($tx->party_name) {{ $tx->quantity && $tx->unit_rate ? '· ' : '' }}{{ $tx->party_name }}@endif
                                            @if ($tx->reference) · Ref: {{ $tx->reference }}@endif
                                        </div>
                                    </td>
                                    <td style="white-space:nowrap; font-size:0.79rem;">{{ $tx->creator?->name ?? 'System' }}</td>
                                    <td style="text-align:right; font-weight:700; white-space:nowrap; color:{{ $tx->type === 'income' ? '#1f7a4c' : '#b3261e' }};">
                                        {{ $tx->type === 'income' ? '+' : '−' }}₹{{ number_format((float) $tx->amount, 2) }}
                                    </td>
                                    @if (auth()->user()?->isAdmin())
                                        <td style="text-align:right;">
                                            <form method="POST" action="{{ route('rentals.sites.transactions.destroy', [$site, $tx]) }}" data-confirm="Delete this {{ $tx->type }} entry?" style="margin:0;">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger" style="height:24px; padding:0 7px; font-size:0.72rem;">✕</button>
                                            </form>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr id="bd-empty-row">
                                    <td colspan="{{ auth()->user()?->isAdmin() ? 7 : 6 }}" style="text-align:center; padding:20px;" class="muted">
                                        No expenses or income recorded for this site yet.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- 3. Assign Single Visit Popup Modal (Locked to Current Site) --}}
    <div id="assign-modal" class="tx-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="assign-modal-title" onclick="if (event.target === this) closeAssignModal();">
        <div class="tx-modal-dialog" style="max-width:480px;">
            <div class="tx-modal-head">
                <div>
                    <h3 id="assign-modal-title" style="margin:0; font-size:1rem; font-weight:700;">Assign Visit</h3>
                    <div class="muted" style="font-size:0.76rem;">{{ $site->site_code }} · {{ $site->company_name }}</div>
                </div>
                <button type="button" onclick="closeAssignModal()" class="tx-modal-close" aria-label="Close">✕</button>
            </div>

            <form method="POST" action="{{ route('rentals.visits.store') }}" style="padding:16px 18px 18px;">
                @csrf
                <input type="hidden" name="rental_site_id" value="{{ $site->id }}">
                <input type="hidden" name="redirect_to_site" value="1">

                <div style="display:grid; grid-template-columns: 1fr 1fr; gap:11px;">
                    <div class="tx-field" style="grid-column: 1 / -1;">
                        <span>Site</span>
                        <input type="text" value="{{ $site->company_name }} — {{ $site->site_name }} ({{ $site->site_code }})" readonly style="background:var(--color-surface-alt); color:var(--color-muted); cursor:not-allowed;">
                    </div>

                    <label class="tx-field">
                        <span>Visit Type <span style="color:var(--color-danger);">*</span></span>
                        <select name="visit_type" required>
                            @foreach (RentalVisit::TYPES as $val => $label)
                                <option value="{{ $val }}" {{ $val === 'maintenance' ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="tx-field">
                        <span>Assign Field Staff</span>
                        <select name="assigned_staff_id">
                            <option value="">— Site default ({{ $site->assignedStaff?->name ?? 'Unassigned' }}) —</option>
                            @foreach ($staffMembers as $staff)
                                <option value="{{ $staff->id }}" {{ (int) $site->assigned_staff_id === (int) $staff->id ? 'selected' : '' }}>
                                    {{ $staff->name }}
                                </option>
                            @endforeach
                        </select>
                    </label>

                    <label class="tx-field">
                        <span>Date <span style="color:var(--color-danger);">*</span></span>
                        <input type="date" name="scheduled_date" required value="{{ today()->toDateString() }}">
                    </label>

                    <label class="tx-field">
                        <span>Time Slot</span>
                        <input type="text" name="scheduled_time_slot" value="10:00 AM - 12:00 PM" placeholder="e.g. 10:00 AM - 12:00 PM">
                    </label>

                    <label class="tx-field" style="grid-column: 1 / -1;">
                        <span>Instructions / Notes</span>
                        <input type="text" name="visit_notes" placeholder="e.g. Bring 2 Areca palms for replacement">
                    </label>
                </div>

                <div style="margin-top:16px; padding-top:12px; border-top:1px solid var(--color-border); display:flex; justify-content:flex-end; gap:8px;">
                    <button type="button" onclick="closeAssignModal()" class="btn">Cancel</button>
                    <button type="submit" class="btn btn-primary">Assign Visit</button>
                </div>
            </form>
        </div>
    </div>

    {{-- 4. Auto-Generate Visit Series Popup Modal --}}
    <div id="series-modal" class="tx-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="series-modal-title" onclick="if (event.target === this) closeSeriesModal();">
        <div class="tx-modal-dialog" style="max-width:500px;">
            <div class="tx-modal-head">
                <div>
                    <h3 id="series-modal-title" style="margin:0; font-size:1rem; font-weight:700;">Auto-Generate Visit Series</h3>
                    <div class="muted" style="font-size:0.76rem;">{{ $site->site_code }} · {{ $site->company_name }}</div>
                </div>
                <button type="button" onclick="closeSeriesModal()" class="tx-modal-close" aria-label="Close">✕</button>
            </div>

            <form method="POST" action="{{ route('rentals.sites.visits.generate-series', $site) }}" style="padding:16px 18px 18px;">
                @csrf

                <div style="display:grid; grid-template-columns: 1fr 1fr; gap:11px;">
                    <div class="tx-field" style="grid-column: 1 / -1;">
                        <span>Repeat Interval <span style="color:var(--color-danger);">*</span></span>
                        <div style="display:flex; gap:6px; flex-wrap:wrap;">
                            @foreach ([3 => 'Every 3 Days', 7 => 'Weekly (7d)', 14 => 'Bi-weekly (14d)', 30 => 'Monthly (30d)'] as $days => $label)
                                <button type="button" class="btn series-preset-btn {{ $days === 7 ? 'btn-primary' : '' }}" data-days="{{ $days }}" onclick="setSeriesInterval({{ $days }})" style="height:30px; padding:0 10px; font-size:0.76rem;">{{ $label }}</button>
                            @endforeach
                        </div>
                    </div>

                    <label class="tx-field">
                        <span>Custom Days <span style="color:var(--color-danger);">*</span></span>
                        <input type="number" id="series-interval" name="interval_days" min="1" max="365" required value="{{ old('interval_days', 7) }}" oninput="updateSeriesPreview()">
                    </label>

                    <label class="tx-field">
                        <span>Visit Type <span style="color:var(--color-danger);">*</span></span>
                        <select name="visit_type" required>
                            @foreach (RentalVisit::TYPES as $val => $label)
                                <option value="{{ $val }}" {{ $val === 'maintenance' ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="tx-field">
                        <span>Start Date <span style="color:var(--color-danger);">*</span></span>
                        <input type="date" id="series-start" name="start_date" required value="{{ old('start_date', today()->toDateString()) }}" onchange="updateSeriesPreview()">
                    </label>

                    <label class="tx-field">
                        <span>Till Date <span style="color:var(--color-danger);">*</span></span>
                        <input type="date" id="series-end" name="end_date" required value="{{ old('end_date', today()->addMonth()->toDateString()) }}" onchange="updateSeriesPreview()">
                    </label>

                    <label class="tx-field">
                        <span>Assign Field Staff</span>
                        <select name="assigned_staff_id">
                            <option value="">— Site default ({{ $site->assignedStaff?->name ?? 'Unassigned' }}) —</option>
                            @foreach ($staffMembers as $staff)
                                <option value="{{ $staff->id }}" {{ (int) $site->assigned_staff_id === (int) $staff->id ? 'selected' : '' }}>
                                    {{ $staff->name }}
                                </option>
                            @endforeach
                        </select>
                    </label>

                    <label class="tx-field">
                        <span>Time Slot</span>
                        <input type="text" name="scheduled_time_slot" value="10:00 AM - 12:00 PM" placeholder="e.g. 10:00 AM - 12:00 PM">
                    </label>
                </div>

                <div id="series-preview" style="margin-top:12px; padding:9px 12px; border-radius:8px; background:#e6f0ea; color:#1f4d36; font-size:0.80rem; font-weight:600;"></div>

                <div style="margin-top:16px; padding-top:12px; border-top:1px solid var(--color-border); display:flex; justify-content:flex-end; gap:8px;">
                    <button type="button" onclick="closeSeriesModal()" class="btn">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Visit Series</button>
                </div>
            </form>
        </div>
    </div>

    {{-- 5. Assign Another (Replacement) Staff Popup Modal --}}
    <div id="assign-another-modal" class="tx-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="aa-modal-title" onclick="if (event.target === this) closeAssignAnotherModal();">
        <div class="tx-modal-dialog" style="max-width:440px;">
            <div class="tx-modal-head">
                <div>
                    <h3 id="aa-modal-title" style="margin:0; font-size:1rem; font-weight:700;">Assign Another Staff</h3>
                    <div id="aa-modal-sub" class="muted" style="font-size:0.76rem;">Original staff stays unchanged</div>
                </div>
                <button type="button" onclick="closeAssignAnotherModal()" class="tx-modal-close" aria-label="Close">✕</button>
            </div>

            <form method="POST" id="aa-form" action="" style="padding:16px 18px 18px;">
                @csrf
                @method('PATCH')

                <div style="display:flex; flex-direction:column; gap:12px;">
                    <div class="tx-field">
                        <span>Original Assigned Staff (kept)</span>
                        <input type="text" id="aa-original-staff" readonly style="background:var(--color-surface-alt); color:var(--color-muted); cursor:not-allowed;">
                    </div>

                    <label class="tx-field">
                        <span>Replacement Staff</span>
                        <select name="replacement_staff_id" id="aa-staff-select">
                            <option value="">— Remove replacement staff —</option>
                            @foreach ($staffMembers as $staff)
                                <option value="{{ $staff->id }}">{{ $staff->name }} ({{ ucfirst(str_replace('_', ' ', $staff->role)) }})</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="tx-field">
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
        .site-actions-menu { position: relative; display: inline-block; }
        .site-actions-dropdown {
            display: none;
            position: absolute;
            right: 0;
            top: calc(100% + 6px);
            min-width: 205px;
            background: var(--color-surface);
            border: 1px solid var(--color-border);
            border-radius: 10px;
            box-shadow: 0 12px 32px rgba(16, 24, 38, 0.16);
            padding: 5px;
            z-index: 60;
        }
        .site-actions-menu.is-open .site-actions-dropdown { display: block; }
        .site-drop-item {
            display: flex;
            align-items: center;
            width: 100%;
            text-align: left;
            padding: 8px 11px;
            border: none;
            border-radius: 7px;
            background: transparent;
            color: var(--color-text);
            font-size: 0.84rem;
            font-weight: 500;
            cursor: pointer;
            font-family: inherit;
            text-decoration: none;
            box-sizing: border-box;
        }
        .site-drop-item:hover { background: var(--color-surface-alt); }
        .site-drop-item.is-danger { color: var(--color-danger); }
        .site-drop-item.is-danger:hover { background: #fbeae8; }

        .row-actions-menu { position: relative; display: inline-block; }
        .row-actions-dropdown {
            display: none;
            position: absolute;
            right: 0;
            top: calc(100% + 4px);
            min-width: 140px;
            background: var(--color-surface);
            border: 1px solid var(--color-border);
            border-radius: 10px;
            box-shadow: 0 10px 28px rgba(16, 24, 38, 0.16);
            padding: 4px;
            z-index: 70;
            text-align: left;
        }
        .row-actions-menu.is-open .row-actions-dropdown { display: block; }

        .tx-modal-backdrop {
            position: fixed;
            inset: 0;
            z-index: 1000;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 16px;
            background: rgba(16, 24, 38, 0.52);
            backdrop-filter: blur(2px);
        }
        .tx-modal-backdrop.is-open { display: flex; }
        .tx-modal-dialog {
            width: 100%;
            max-height: 92vh;
            overflow-y: auto;
            background: var(--color-surface);
            border: 1px solid var(--color-border);
            border-radius: 14px;
            box-shadow: 0 24px 60px rgba(16, 24, 38, 0.28);
        }
        .tx-modal-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 14px 18px;
            border-bottom: 1px solid var(--color-border);
            background: var(--color-surface-alt);
        }
        .tx-modal-close {
            width: 30px; height: 30px;
            border-radius: 8px;
            border: 1px solid var(--color-border);
            background: var(--color-surface);
            color: var(--color-muted);
            font-size: 0.9rem;
            cursor: pointer;
        }
        .tx-modal-close:hover { color: var(--color-text); background: #eef1ee; }
        .tx-field { display:flex; flex-direction:column; gap:4px; }
        .tx-field span { font-size:0.76rem; font-weight:600; color:var(--color-text); }
        .tx-field input, .tx-field select {
            width:100%; height:36px; padding:0 10px; border-radius:7px;
            border:1px solid var(--color-border); background:var(--color-surface);
            color:var(--color-text); font-size:0.84rem; font-family:inherit; box-sizing:border-box;
        }
        .tx-toggle-btn {
            border:none; background:transparent; padding:6px 14px; border-radius:999px;
            font-size:0.80rem; font-weight:700; color:#475569; cursor:pointer; font-family:inherit;
        }
        .tx-toggle-btn.is-expense { background:#b3261e; color:#fff; }
        .tx-toggle-btn.is-income { background:#1f7a4c; color:#fff; }
    </style>

    <script>
        const txCategories = {
            expense: @json(RentalSiteTransaction::EXPENSE_CATEGORIES),
            income: @json(RentalSiteTransaction::INCOME_CATEGORIES),
        };
        const oldCategory = @json(old('category', ''));

        function setTxType(type) {
            document.getElementById('tx-type-input').value = type;
            const expBtn = document.getElementById('tx-btn-expense');
            const incBtn = document.getElementById('tx-btn-income');
            const title = document.getElementById('tx-modal-title');
            const submit = document.getElementById('tx-submit-btn');
            const partyLabel = document.getElementById('tx-party-label');
            const partyInput = document.getElementById('tx-party-input');
            const titleInput = document.getElementById('tx-title-input');
            const amountInput = document.getElementById('tx-amount');
            const qtyInput = document.getElementById('tx-qty');
            const rateInput = document.getElementById('tx-rate');
            const select = document.getElementById('tx-category-select');
            const isIncome = type === 'income';

            expBtn.classList.toggle('is-expense', !isIncome);
            incBtn.classList.toggle('is-income', isIncome);
            title.textContent = isIncome ? 'Add Income' : 'Add Expense';
            submit.textContent = isIncome ? 'Save Income' : 'Save Expense';
            partyLabel.textContent = isIncome ? 'Received From / Mode' : 'Vendor / Paid To';
            if (partyInput) partyInput.placeholder = isIncome ? 'e.g. Bank Transfer / UPI / Cash' : 'e.g. Pune Nursery / UPI';
            if (titleInput) titleInput.placeholder = isIncome ? 'e.g. December Monthly Rent, Security Deposit' : 'e.g. 12 Areca Palms, Tempo Transport, 2 Workers Labour';
            if (amountInput) amountInput.placeholder = isIncome ? 'Enter amount received' : 'Auto-calculated or enter manually';

            document.querySelectorAll('.tx-expense-only').forEach(el => {
                el.style.display = isIncome ? 'none' : 'flex';
            });
            if (isIncome) {
                if (qtyInput) qtyInput.value = '';
                if (rateInput) rateInput.value = '';
            }

            select.innerHTML = '';
            Object.entries(txCategories[type]).forEach(([val, label]) => {
                const opt = document.createElement('option');
                opt.value = val;
                opt.textContent = label;
                if (oldCategory === val) opt.selected = true;
                select.appendChild(opt);
            });
        }

        function openTxModal(type) {
            setTxType(type || 'expense');
            document.getElementById('tx-modal').classList.add('is-open');
            document.body.style.overflow = 'hidden';
            setTimeout(() => document.getElementById('tx-title-input')?.focus(), 50);
        }

        function closeTxModal() {
            document.getElementById('tx-modal').classList.remove('is-open');
            document.body.style.overflow = '';
        }

        function openBreakdownModal() {
            document.getElementById('breakdown-modal').classList.add('is-open');
            document.body.style.overflow = 'hidden';
        }

        function closeBreakdownModal() {
            document.getElementById('breakdown-modal').classList.remove('is-open');
            document.body.style.overflow = '';
        }

        function openAssignModal() {
            document.getElementById('assign-modal').classList.add('is-open');
            document.body.style.overflow = 'hidden';
        }

        function closeAssignModal() {
            document.getElementById('assign-modal').classList.remove('is-open');
            document.body.style.overflow = '';
        }

        function openSeriesModal() {
            updateSeriesPreview();
            document.getElementById('series-modal').classList.add('is-open');
            document.body.style.overflow = 'hidden';
        }

        function closeSeriesModal() {
            document.getElementById('series-modal').classList.remove('is-open');
            document.body.style.overflow = '';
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

        function closeAllRowMenus() {
            document.querySelectorAll('.row-actions-menu.is-open').forEach(m => m.classList.remove('is-open'));
        }

        function toggleSiteActions(e) {
            e.stopPropagation();
            const menu = document.getElementById('site-actions-menu');
            menu.classList.toggle('is-open');
        }

        function closeSiteActions() {
            document.getElementById('site-actions-menu')?.classList.remove('is-open');
        }

        function toggleRowMenu(e, btn) {
            e.stopPropagation();
            const menu = btn.closest('.row-actions-menu');
            const isOpen = menu.classList.contains('is-open');
            document.querySelectorAll('.row-actions-menu.is-open').forEach(m => m.classList.remove('is-open'));
            if (!isOpen) menu.classList.add('is-open');
        }

        document.addEventListener('click', function (e) {
            if (!e.target.closest('#site-actions-menu')) closeSiteActions();
            if (!e.target.closest('.row-actions-menu')) {
                document.querySelectorAll('.row-actions-menu.is-open').forEach(m => m.classList.remove('is-open'));
            }
        });

        function setSeriesInterval(days) {
            document.getElementById('series-interval').value = days;
            document.querySelectorAll('.series-preset-btn').forEach(btn => {
                btn.classList.toggle('btn-primary', parseInt(btn.dataset.days, 10) === days);
            });
            updateSeriesPreview();
        }

        function updateSeriesPreview() {
            const startVal = document.getElementById('series-start').value;
            const endVal = document.getElementById('series-end').value;
            const step = parseInt(document.getElementById('series-interval').value || '0', 10);
            const box = document.getElementById('series-preview');

            if (!startVal || !endVal || step < 1) {
                box.textContent = 'Select a valid start date, till date, and interval.';
                return;
            }

            const start = new Date(startVal + 'T00:00:00');
            const end = new Date(endVal + 'T00:00:00');
            if (end < start) {
                box.textContent = 'Till Date must be on or after Start Date.';
                return;
            }

            const dates = [];
            const cur = new Date(start);
            while (cur <= end && dates.length < 366) {
                dates.push(cur.toLocaleDateString('en-GB', { day: '2-digit', month: 'short' }));
                cur.setDate(cur.getDate() + step);
            }

            const sample = dates.slice(0, 5).join(', ') + (dates.length > 5 ? ', …' : '');
            box.textContent = `Will create up to ${dates.length} visit(s): ${sample}`;
        }

        function filterTxRows(type, category) {
            const rows = document.querySelectorAll('#bd-history-tbody tr[data-tx-row]');
            let visible = 0;

            rows.forEach(row => {
                const matchType = type === 'all' || row.dataset.txType === type;
                const matchCat = !category || row.dataset.txCategory === category;
                const show = matchType && matchCat;
                row.style.display = show ? '' : 'none';
                if (show) visible++;
            });

            document.getElementById('bd-visible-count').textContent = visible;

            document.querySelectorAll('[data-bd-filter]').forEach(btn => {
                btn.classList.toggle('btn-primary', !category && btn.dataset.bdFilter === type);
            });

            const chip = document.getElementById('bd-cat-chip');
            if (category) {
                const label = (txCategories[type] && txCategories[type][category]) || category;
                document.getElementById('bd-cat-label').textContent = label;
                chip.style.display = 'inline-flex';
            } else {
                chip.style.display = 'none';
            }
        }

        function calcTxAmount() {
            const qty = parseFloat(document.getElementById('tx-qty').value);
            const rate = parseFloat(document.getElementById('tx-rate').value);
            if (!isNaN(qty) && !isNaN(rate) && qty > 0 && rate > 0) {
                document.getElementById('tx-amount').value = (qty * rate).toFixed(2);
            }
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeTxModal();
                closeBreakdownModal();
                closeAssignModal();
                closeSeriesModal();
                closeAssignAnotherModal();
                closeSiteActions();
                closeAllRowMenus();
            }
        });

        setTxType(@json(old('type', 'expense')));
        @if ($errors->any())
            openTxModal(@json(old('type', 'expense')));
        @elseif ($txTypeFilter !== '' || $txCategoryFilter !== '')
            openBreakdownModal();
            filterTxRows(@json($txTypeFilter ?: 'all'), @json($txCategoryFilter));
        @endif
    </script>
@endsection
