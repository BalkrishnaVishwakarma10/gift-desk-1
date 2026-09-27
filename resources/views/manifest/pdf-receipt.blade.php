<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manifest Receipt — {{ $manifest->formatted_id }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm 12mm 10mm 12mm;
        }
        * {
            box-sizing: border-box;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
        }
        body {
            margin: 0;
            padding: 0;
            padding-bottom: 110px;
            font-size: 10.5px;
            color: #0f172a;
            line-height: 1.35;
            background: #ffffff;
        }

        /* ── Header ── */
        .header {
            border-bottom: 1.5px solid #0f172a;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
        }
        .brand-title {
            font-size: 22px;
            font-weight: 800;
            color: #047857;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            margin: 0;
            line-height: 1.1;
        }
        .doc-title {
            font-size: 12px;
            font-weight: 800;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            margin-top: 3px;
        }
        .meta-text {
            font-size: 9.5px;
            color: #64748b;
            margin-top: 2px;
        }
        .manifest-badge-box {
            border: 1px solid #cbd5e1;
            background: #ffffff;
            padding: 5px 12px;
            border-radius: 4px;
            text-align: right;
            display: inline-block;
        }
        .manifest-id {
            font-family: "Courier New", Courier, monospace;
            font-size: 14px;
            font-weight: 800;
            color: #0f172a;
        }
        .manifest-status {
            font-size: 9.5px;
            font-weight: 700;
            color: #047857;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            margin-top: 1px;
        }

        /* ── Info Cards Table ── */
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
        }
        .info-card {
            width: 50%;
            vertical-align: top;
            padding: 0;
        }
        .info-card.left {
            border-right: 1px solid #cbd5e1;
        }
        .card-header {
            background: #f8fafc;
            border-bottom: 1px solid #cbd5e1;
            padding: 5px 10px;
            font-size: 10.5px;
            font-weight: 800;
            text-transform: uppercase;
            color: #0f172a;
            letter-spacing: 0.03em;
        }
        .card-body {
            padding: 8px 10px;
        }
        .info-row {
            display: table;
            width: 100%;
            margin-bottom: 3.5px;
            font-size: 10px;
        }
        .info-label {
            display: table-cell;
            color: #475569;
            font-weight: 600;
            width: 105px;
            vertical-align: top;
        }
        .info-val {
            display: table-cell;
            font-weight: 700;
            color: #0f172a;
            vertical-align: top;
        }

        /* ── Section Title ── */
        .section-title {
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            color: #0f172a;
            letter-spacing: 0.04em;
            margin: 12px 0 6px 0;
        }

        /* ── Multi-Column Manifest Table ── */
        .manifest-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        .manifest-table th {
            background: #0f172a;
            color: #ffffff;
            font-size: 9px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            padding: 5px 4px;
            border: 1px solid #0f172a;
        }
        .manifest-table td {
            font-size: 9.5px;
            padding: 3.5px 4px;
            border: 1px solid #cbd5e1;
            vertical-align: middle;
        }
        .manifest-table tr:nth-child(even) td {
            background-color: #f8fafc;
        }
        .td-sr {
            text-align: center;
            font-weight: 700;
            color: #475569;
            width: 28px;
        }
        .td-awb {
            font-family: "Courier New", Courier, monospace;
            font-weight: 700;
            font-size: 10px;
            color: #0f172a;
            letter-spacing: 0.02em;
        }

        /* ── Bottom Section (Fixed to Bottom of Page) ── */
        .bottom-section {
            position: fixed;
            bottom: 0px;
            left: 0px;
            right: 0px;
            width: 100%;
        }
        .sig-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            background: #ffffff;
        }
        .sig-cell {
            width: 50%;
            vertical-align: top;
            padding: 7px 12px;
        }
        .sig-cell.left {
            border-right: 1px solid #cbd5e1;
        }
        .sig-header {
            font-size: 9.5px;
            font-weight: 800;
            text-transform: uppercase;
            color: #0f172a;
            letter-spacing: 0.03em;
            margin-bottom: 5px;
        }
        .sig-row {
            font-size: 9px;
            color: #334155;
            margin-bottom: 3px;
        }
        .sig-line {
            display: inline-block;
            border-bottom: 1px solid #64748b;
            min-width: 170px;
            height: 12px;
            vertical-align: bottom;
        }

        /* ── Footer ── */
        .footer-note {
            margin-top: 6px;
            font-size: 8px;
            color: #64748b;
            text-align: center;
            line-height: 1.3;
        }
    </style>
</head>
<body>

    {{-- Header --}}
    <div class="header">
        <table class="header-table">
            <tr>
                <td style="width:65%;">
                    <div class="brand-title">PLANTSGURU</div>
                    <div class="doc-title">COURIER HANDOVER MANIFEST RECEIPT</div>
                    <div class="meta-text">Generated on {{ now()->format('d M Y, h:i A') }}</div>
                </td>
                <td style="width:35%; text-align:right;">
                    <div class="manifest-badge-box">
                        <div class="manifest-id">{{ $manifest->formatted_id }}</div>
                        <div class="manifest-status">STATUS: {{ strtoupper($manifest->status ?? 'MANIFESTED') }}</div>
                    </div>
                </td>
            </tr>
        </table>
    </div>

    {{-- Top Info Grid (Warehouse & Courier Details) --}}
    <table class="info-table">
        <tr>
            {{-- Left: Warehouse & Dispatch Details --}}
            <td class="info-card left">
                <div class="card-header">WAREHOUSE &amp; DISPATCH DETAILS</div>
                <div class="card-body">
                    <div class="info-row">
                        <span class="info-label">Pickup Location:</span>
                        <span class="info-val">{{ $manifest->pickup_location ?: ($warehouse ? ($warehouse->address_title ?: $warehouse->name) : 'Plantsguru Theur') }}</span>
                    </div>
                    @if($warehouse)
                        <div class="info-row">
                            <span class="info-label">Address:</span>
                            <span class="info-val">{{ $warehouse->address_line_one }}{{ $warehouse->address_line_two ? ', '.$warehouse->address_line_two : '' }}</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">City / Pincode:</span>
                            <span class="info-val">{{ $warehouse->city ? $warehouse->city.' - ' : '' }}{{ $warehouse->pin_code }}</span>
                        </div>
                    @else
                        <div class="info-row">
                            <span class="info-label">Address:</span>
                            <span class="info-val">Gat No. 589 Plantaguru, Infront Of Jijau Garden</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">City / Pincode:</span>
                            <span class="info-val">412201</span>
                        </div>
                    @endif
                    <div class="info-row">
                        <span class="info-label">Dispatch Manager:</span>
                        <span class="info-val">{{ $manifest->manager_name ?: ($manifest->creator->name ?? 'Krishna') }}</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Scan Time:</span>
                        <span class="info-val">{{ ($manifest->manifested_at ?? ($manifest->items->first()?->scanned_at ?? $manifest->created_at))->format('d M Y, h:i A') }}</span>
                    </div>
                </div>
            </td>

            {{-- Right: Courier & Handover Details --}}
            <td class="info-card">
                <div class="card-header">COURIER &amp; HANDOVER DETAILS</div>
                <div class="card-body">
                    <div class="info-row">
                        <span class="info-label">Courier Name:</span>
                        <span class="info-val">{{ $manifest->courier_name }}</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Handover Date:</span>
                        <span class="info-val">{{ ($manifest->handover_at ?? $manifest->manifested_at ?? $manifest->created_at)->format('d M Y, h:i A') }}</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Pickup Person:</span>
                        <span class="info-val">{{ $manifest->pickup_person_name ?: '____________________________________' }}</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Contact:</span>
                        <span class="info-val">{{ $manifest->pickup_person_phone ?: '____________________________________' }}</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Total Shipments:</span>
                        <span class="info-val" style="color:#047857;">{{ $items->count() }} Packages</span>
                    </div>
                </div>
            </td>
        </tr>
    </table>

    {{-- Manifested Shipments Section --}}
    <div class="section-title">MANIFESTED SHIPMENTS</div>

    @php
        $awbItems = $items->values();
        $totalItems = $awbItems->count();

        // 3 Column Sets across the page
        $numCols = 3;
        // Calculate rows per column: fill down to ~14-18 rows before wrapping
        $rowsPerCol = max(14, (int) ceil($totalItems / $numCols));
    @endphp

    <table class="manifest-table">
        <thead>
            <tr>
                <th style="width: 5%;">SR.</th>
                <th style="width: 25.33%;">AWB NUMBER</th>
                <th style="width: 5%;">SR.</th>
                <th style="width: 25.33%;">AWB NUMBER</th>
                <th style="width: 5%;">SR.</th>
                <th style="width: 25.33%;">AWB NUMBER</th>
            </tr>
        </thead>
        <tbody>
            @for ($r = 0; $r < $rowsPerCol; $r++)
                <tr>
                    @for ($c = 0; $c < $numCols; $c++)
                        @php
                            $itemIndex = ($c * $rowsPerCol) + $r;
                            $hasItem = $itemIndex < $totalItems;
                            $item = $hasItem ? $awbItems[$itemIndex] : null;
                            $awb = $item ? ($item->awb_number ?: ($item->order?->awb_number ?: '')) : '';
                        @endphp

                        @if ($hasItem)
                            <td class="td-sr">{{ $itemIndex + 1 }}</td>
                            <td class="td-awb">{{ $awb }}</td>
                        @else
                            <td class="td-sr" style="color:transparent;">&nbsp;</td>
                            <td class="td-awb">&nbsp;</td>
                        @endif
                    @endfor
                </tr>
            @endfor
        </tbody>
    </table>

    {{-- Bottom Fixed Section (Dual Signature Box & Footer Note) --}}
    <div class="bottom-section">
        <table class="sig-table">
            <tr>
                {{-- Manager Signature --}}
                <td class="sig-cell left">
                    <div class="sig-header">WAREHOUSE DISPATCH AUTHORITY</div>
                    <div class="sig-row">
                        <strong>Manager Name:</strong> {{ $manifest->manager_name ?: ($manifest->creator->name ?? 'Krishna') }}
                    </div>
                    <div class="sig-row" style="margin-top: 6px;">
                        Signature: <span class="sig-line"></span>
                    </div>
                </td>

                {{-- Courier Pickup Signature --}}
                <td class="sig-cell">
                    <div class="sig-header">COURIER PICKUP EXECUTIVE / DRIVER</div>
                    <div class="sig-row">
                        <strong>Picked By Name:</strong> {{ $manifest->pickup_person_name ?: '________________________________' }}
                    </div>
                    <div class="sig-row" style="margin-top: 6px;">
                        Signature / Stamp: <span class="sig-line"></span>
                    </div>
                </td>
            </tr>
        </table>

        {{-- Footer Disclaimer --}}
        <div class="footer-note">
            This document serves as proof of handover for {{ $totalItems }} shipment(s) from Plantsguru to {{ $manifest->courier_name }}. The package verification and discrepancy fields should be completed at the time of physical handover.
        </div>
    </div>

</body>
</html>
