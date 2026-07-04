<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $mode === 'print_labels' ? 'Print Labels' : 'Download Labels' }} — {{ count($orders) }} Orders</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: #f0f2f5;
            color: #1a1f2e;
        }

        /* ── Toolbar (hidden on print) ────────────────── */
        .toolbar {
            position: sticky;
            top: 0;
            z-index: 100;
            background: #1a1f2e;
            color: #fff;
            padding: 12px 24px;
            display: flex;
            align-items: center;
            gap: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,.2);
        }
        .toolbar h1 { font-size: 1rem; font-weight: 600; flex: 1; }
        .toolbar .info { font-size: .85rem; opacity: .65; }
        .btn-print, .btn-back {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 8px 18px; border-radius: 8px; border: none;
            font-size: .85rem; font-weight: 600; cursor: pointer;
            text-decoration: none; transition: background 140ms;
        }
        .btn-print { background: #2f6d4f; color: #fff; }
        .btn-print:hover { background: #255a3f; }
        .btn-back { background: rgba(255,255,255,.1); color: #fff; }
        .btn-back:hover { background: rgba(255,255,255,.2); }

        /* ── Label grid ──────────────────────────────── */
        .label-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 16px;
            padding: 24px;
            max-width: 1400px;
            margin: 0 auto;
        }

        /* ── Single label card ───────────────────────── */
        .label-card {
            background: #fff;
            border-radius: 12px;
            border: 1.5px solid #dde3ee;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(16,24,38,.07);
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .label-header {
            background: #1a1f2e;
            color: #fff;
            padding: 10px 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .label-header .company {
            font-weight: 700;
            font-size: .82rem;
            letter-spacing: .04em;
            text-transform: uppercase;
        }
        .label-header .label-num {
            font-size: .72rem;
            opacity: .6;
            font-family: 'Courier New', monospace;
        }

        .label-body { padding: 14px; }

        .label-section {
            border: 1px solid #e8ecf2;
            border-radius: 8px;
            padding: 10px 12px;
            margin-bottom: 8px;
        }
        .label-section:last-child { margin-bottom: 0; }
        .label-section-title {
            font-size: .68rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .06em;
            color: #6b7a96;
            margin-bottom: 4px;
        }
        .label-section-value {
            font-size: .88rem;
            font-weight: 600;
            color: #1a1f2e;
            line-height: 1.4;
        }
        .label-section-sub {
            font-size: .76rem;
            color: #6b7a96;
            margin-top: 2px;
        }

        .label-meta {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            margin-bottom: 8px;
        }

        .label-footer {
            background: #f8fafb;
            border-top: 1px dashed #dde3ee;
            padding: 10px 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .label-order-num {
            font-family: 'Courier New', monospace;
            font-size: 1rem;
            font-weight: 700;
            letter-spacing: .08em;
            color: #1a1f2e;
        }

        /* Barcode-style display (CSS barcode representation) */
        .barcode {
            display: flex;
            gap: 1px;
            align-items: flex-end;
            height: 32px;
        }
        .barcode span {
            display: inline-block;
            background: #1a1f2e;
            width: 2px;
        }

        .status-badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 20px;
            font-size: .72rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: .04em;
        }
        .status-packed   { background: #d1f2e4; color: #1a5c38; }
        .status-shipped  { background: #dbeafe; color: #1e40af; }
        .status-pending  { background: #fef3c7; color: #92400e; }
        .status-ready    { background: #ffe8cc; color: #7c3d00; }

        .no-label-warning {
            background: #fff3cd;
            border: 1px solid #ffe08a;
            border-radius: 6px;
            padding: 6px 10px;
            font-size: .78rem;
            color: #7c5800;
            margin-top: 6px;
        }

        /* ── Print styles ────────────────────────────── */
        @media print {
            body { background: #fff; }
            .toolbar { display: none !important; }
            .label-grid {
                padding: 0;
                gap: 12px;
                grid-template-columns: repeat(2, 1fr);
            }
            .label-card { box-shadow: none; border: 1px solid #ccc; }
            @page { margin: 12mm; size: A4; }
        }
    </style>
</head>
<body>

    {{-- Toolbar --}}
    <div class="toolbar">
        <h1>
            @if($mode === 'print_labels')
                🖨 Print Shipping Labels
            @else
                ⬇ Download / Print Shipping Labels
            @endif
        </h1>
        <span class="info">{{ count($orders) }} label(s)</span>
        <a class="btn-back" href="javascript:window.close()">✕ Close</a>
        <button class="btn-print" onclick="window.print()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 14h12v8H6z"/></svg>
            Print All Labels
        </button>
    </div>

    {{-- Label grid --}}
    <div class="label-grid">
        @forelse($orders as $order)
            @php
                $label  = $order->labels->first();
                $status = $order->packaging_status;
                $statusClass = match($status) {
                    'packed'            => 'status-packed',
                    'shipped'           => 'status-shipped',
                    'ready_for_packing' => 'status-ready',
                    default             => 'status-pending',
                };
            @endphp
            <div class="label-card">
                {{-- Header --}}
                <div class="label-header">
                    <span class="company">PlantsGuru</span>
                    <span class="label-num">{{ $label?->label_number ?? 'NO LABEL' }}</span>
                </div>

                {{-- Body --}}
                <div class="label-body">

                    {{-- Ship To --}}
                    <div class="label-section">
                        <div class="label-section-title">Ship To</div>
                        <div class="label-section-value">{{ $order->customer_name }}</div>
                        @if($order->shipping_address)
                            <div class="label-section-sub">{{ $order->shipping_address }}</div>
                        @endif
                        @if($order->customer_phone)
                            <div class="label-section-sub">📞 {{ $order->customer_phone }}</div>
                        @endif
                        @if($order->customer_email)
                            <div class="label-section-sub">✉ {{ $order->customer_email }}</div>
                        @endif
                    </div>

                    {{-- Meta row --}}
                    <div class="label-meta">
                        <div class="label-section" style="margin-bottom:0;">
                            <div class="label-section-title">Project</div>
                            <div class="label-section-value" style="font-size:.82rem;">
                                {{ optional($order->project)->name ?? '—' }}
                            </div>
                        </div>
                        <div class="label-section" style="margin-bottom:0;">
                            <div class="label-section-title">Courier</div>
                            <div class="label-section-value" style="font-size:.82rem;">
                                {{ $order->courier_name ?? '—' }}
                            </div>
                        </div>
                    </div>

                    {{-- Order date + total --}}
                    <div class="label-meta">
                        <div class="label-section" style="margin-bottom:0;">
                            <div class="label-section-title">Order Date</div>
                            <div class="label-section-value" style="font-size:.82rem;">
                                {{ optional($order->order_date)->format('d M Y') ?? '—' }}
                            </div>
                        </div>
                        <div class="label-section" style="margin-bottom:0;">
                            <div class="label-section-title">Amount</div>
                            <div class="label-section-value" style="font-size:.82rem;">
                                ₹{{ number_format((float)$order->grand_total, 2) }}
                            </div>
                        </div>
                    </div>

                    @if(!$label)
                        <div class="no-label-warning">⚠ No label record found. Order must be packed or shipped to generate labels.</div>
                    @endif
                </div>

                {{-- Footer --}}
                <div class="label-footer">
                    <span class="label-order-num">{{ $order->order_number }}</span>
                    <span class="status-badge {{ $statusClass }}">{{ str_replace('_',' ', $status) }}</span>
                </div>
            </div>
        @empty
            <div style="grid-column:1/-1; text-align:center; padding:60px; color:#6b7a96;">
                No orders found.
            </div>
        @endforelse
    </div>

    @if($mode === 'print_labels')
    <script>
        // Auto-trigger print dialog after a short delay so labels render first
        window.addEventListener('load', function() {
            setTimeout(function() { window.print(); }, 600);
        });
    </script>
    @endif

</body>
</html>
