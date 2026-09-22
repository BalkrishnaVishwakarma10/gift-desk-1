@extends('layouts.app')

@section('page_title', 'Manifest Report — MFT-' . str_pad($manifest->id, 4, '0', STR_PAD_LEFT))
@section('page_subtitle', 'Courier handover report · ' . optional($project)->name)

@push('head')
<style type="text/tailwindcss">
    @layer components {
        .report-meta {
            @apply grid gap-4;
            grid-template-columns: repeat(4, minmax(0, 1fr));
        }
        .report-meta-item {
            @apply rounded-xl border p-4;
            background: var(--color-surface-alt);
            border-color: var(--color-border);
        }
        .report-meta-item .rl { color: var(--color-muted); font-size:.78rem; font-weight:600; text-transform:uppercase; letter-spacing:.04em; margin-bottom:6px; }
        .report-meta-item .rv { font-size:1.3rem; font-weight:700; font-family:"IBM Plex Mono", monospace; }
        .pill {
            @apply inline-flex items-center px-2.5 py-1 rounded-full font-semibold;
            font-size:.8rem;
        }
        .pill-pending    { background: var(--color-warning-soft); color: var(--color-warning); }
        .pill-manifested { background: var(--color-brand-soft); color: var(--color-brand-strong); }
        .pill-in_transit { background: var(--color-brand-soft); color: var(--color-brand-strong); }
        .pill-delivered  { background: var(--color-success-soft); color: var(--color-success); }
        .pill-RTO        { background: var(--color-warning-soft); color: var(--color-warning); }
        .pill-cancelled  { background: var(--color-danger-soft); color: var(--color-danger); }
        .sig-block {
            @apply grid gap-10 mt-10;
            grid-template-columns: 1fr 1fr;
        }
        .sig-line {
            @apply pt-2.5 text-sm;
            border-top: 1px solid var(--color-border);
            color: var(--color-muted);
        }
    }
    @media print {
        header.topnav, .topbar .toolbar, #print-btn { display: none !important; }
        .content { padding: 0 !important; }
        .card { box-shadow: none !important; }
        body { background: white !important; }
        .report-meta { grid-template-columns: repeat(4,1fr) !important; }
    }
</style>
@endpush

@section('page_actions')
    <button class="btn" id="print-btn" onclick="window.print()">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 14h12v8H6z"/></svg>
        Print / Save PDF
    </button>
    <a class="btn" href="{{ route('manifest.index') }}">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 5l-7 7 7 7"/></svg>
        Back to Manifests
    </a>
@endsection

@section('content')

    {{-- Header card --}}
    <div class="card card-pad" style="margin-bottom:18px;">
        <div style="display:flex; align-items:center; justify-content:space-between; gap:16px; flex-wrap:wrap;">
            <div>
                <div style="font-size:1.25rem; font-weight:700; margin-bottom:4px; font-family:'IBM Plex Mono',monospace;">
                    MFT-{{ str_pad($manifest->id, 4, '0', STR_PAD_LEFT) }}
                    &nbsp;
                    <span class="pill pill-{{ $manifest->status }}">
                        {{ str_replace('_', ' ', ucfirst($manifest->status)) }}
                    </span>
                </div>
                <div class="muted" style="font-size:.88rem;">
                    Created by {{ optional($manifest->creator)->name ?? 'Unknown' }}
                    &nbsp;·&nbsp;
                    {{ $manifest->created_at ? $manifest->created_at->format('d M Y, H:i') : '—' }}
                </div>
            </div>
            @if ($manifest->manifested_at)
            <div style="text-align:right;">
                <div style="font-weight:600;">{{ $manifest->manifested_at->format('d M Y, H:i') }}</div>
                <div class="muted" style="font-size:.85rem;">Manifested At</div>
            </div>
            @endif
        </div>
    </div>

    {{-- Key metrics --}}
    <div class="report-meta" style="margin-bottom:18px;">
        <div class="report-meta-item">
            <div class="rl">Total Orders</div>
            <div class="rv">{{ $total_count }}</div>
        </div>
        <div class="report-meta-item">
            <div class="rl">Project</div>
            <div style="font-weight:600; font-size:.95rem; margin-top:4px;">{{ optional($project)->name ?? '—' }}</div>
        </div>
        <div class="report-meta-item">
            <div class="rl">Manifest Date</div>
            <div style="font-weight:600; font-size:.95rem; margin-top:4px;">
                {{ $manifest->manifested_at ? $manifest->manifested_at->format('d M Y') : '—' }}
            </div>
        </div>
        <div class="report-meta-item">
            <div class="rl">Status</div>
            <div style="margin-top:6px;">
                <span class="pill pill-{{ $manifest->status }}">
                    {{ str_replace('_', ' ', ucfirst($manifest->status)) }}
                </span>
            </div>
        </div>
    </div>

    {{-- Order table --}}
    <div class="section-head">
        <div>
            <h2>Manifested Orders</h2>
            <p>{{ $total_count }} order(s) handed over to courier</p>
        </div>
    </div>

    <div class="card table-wrap">
        <table>
            <thead>
            <tr>
                <th>#</th>
                <th>Order ID</th>
                <th>Customer Name</th>
                <th>AWB Number</th>
                <th>Courier Partner</th>
                <th>Shipment Status</th>
                <th>Scan Time</th>
            </tr>
            </thead>
            <tbody>
            @forelse ($items as $index => $item)
                @php $order = $item->order; $ps = optional($order)->shipment_status ?? ''; @endphp
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>
                        <strong style="font-family:'IBM Plex Mono',monospace; font-size:.92rem;">
                            {{ optional($order)->order_number ?? '—' }}
                        </strong>
                    </td>
                    <td>{{ optional($order)->customer_name ?? '—' }}</td>
                    <td>
                        <code style="font-family:'IBM Plex Mono',monospace;font-size:.85em;background:var(--color-surface-alt);padding:2px 8px;border-radius:6px;">
                            {{ $item->awb_number ?? '—' }}
                        </code>
                    </td>
                    <td>{{ optional($order)->courier_name ?? '—' }}</td>
                    <td>
                        @php
                            $normalizedStatus = strtolower((string)$ps);
                            $cls = match($normalizedStatus) {
                                'packed', 'manifested', 'delivered' => 'badge-success',
                                'shipped', 'booked', 'in_transit', 'ofd' => 'badge-info',
                                'rto', 'cancelled', 'ndr'           => 'badge-danger',
                                default                             => 'badge-warning',
                            };
                            $displayStatus = match($normalizedStatus) {
                                'booked', 'manifest_pending' => 'Pending',
                                'ofd' => 'Out for Delivery',
                                'ndr' => 'NDR (Non-Delivery Report)',
                                'rto' => 'RTO',
                                default => ucfirst(str_replace('_', ' ', (string)$ps ?: '—'))
                            };
                        @endphp
                        <span class="badge {{ $cls }}">{{ $displayStatus }}</span>
                    </td>
                    <td class="muted" style="font-size:.85rem;">
                        {{ $item->scanned_at ? $item->scanned_at->format('d M Y, H:i:s') : '—' }}
                    </td>
                </tr>
            @empty
                <tr><td colspan="7"><div class="empty">No items in this manifest.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    {{-- Signature block --}}
    <div class="sig-block">
        <div class="sig-line">Warehouse Operator Signature &amp; Name</div>
        <div class="sig-line">Courier Representative Signature &amp; Name</div>
    </div>

@endsection
