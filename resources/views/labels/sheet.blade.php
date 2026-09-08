<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $mode === 'print_labels' ? 'Print Labels' : 'Download Labels' }} — {{ count($orders) }} Orders</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link href="https://fonts.googleapis.com/css2?family=Libre+Barcode+39&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: #f0f2f5;
            color: #000;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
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
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 24px;
            padding: 24px;
            margin: 0 auto;
        }

        /* ── Single 4x6 label card ───────────────────── */
        .label-card {
            background: #fff;
            width: 4in;
            height: 6in;
            position: relative;
            display: flex;
            flex-direction: column;
            box-sizing: border-box;
            page-break-inside: avoid;
            break-inside: avoid;
            margin-bottom: 12px;
            padding: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,.08);
        }

        .label-inner {
            border: 1px solid #000;
            width: 100%;
            height: 100%;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            box-sizing: border-box;
            background: #fff;
        }

        /* Border Helper Classes */
        .border-b { border-bottom: 1px solid #000; }
        .border-r { border-right: 1px solid #000; }

        /* Section 1: Logo & Ship To */
        .header-section {
            display: flex;
            height: 1.15in;
        }
        .header-logo {
            width: 32%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 6px 4px;
            text-align: center;
            line-height: 1.1;
        }
        .header-ship-to {
            width: 68%;
            padding: 6px 8px;
            font-size: 8.5px;
            line-height: 1.3;
        }
        .ship-title {
            font-weight: 700;
            color: #000;
            margin-bottom: 2px;
            font-size: 9px;
        }
        .ship-name {
            font-weight: 700;
            font-size: 9px;
            margin-bottom: 1px;
        }

        /* Section 2: AWB & Barcode */
        .barcode-section {
            padding: 8px 16px 10px 16px;
            text-align: center;
            height: 1.25in;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            background: #fff;
        }
        .barcode-title {
            font-size: 8.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #222;
            margin-bottom: 2px;
        }
        .barcode-number {
            font-size: 20px;
            font-weight: 800;
            letter-spacing: 0.8px;
            color: #000;
            font-family: 'Inter', -apple-system, sans-serif;
            line-height: 1.1;
            margin-bottom: 6px;
        }
        .barcode-svg-wrap {
            display: flex;
            justify-content: center;
            align-items: center;
            width: 100%;
            max-width: 72%;
            height: 48px;
            margin: 0 auto;
        }
        .barcode-svg-wrap svg {
            width: 100%;
            height: 100%;
            max-height: 48px;
            shape-rendering: crispEdges;
        }

        /* Section 3: Mid Grid */
        .mid-section {
            display: flex;
            height: 0.9in;
        }
        .mid-left {
            width: 53%;
            padding: 6px 8px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            text-align: center;
        }
        .amount-label {
            font-size: 7.5px;
            font-weight: 600;
            color: #555;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 2px;
        }
        .payment-status {
            font-size: 12px;
            font-weight: 800;
            color: #000;
            margin-bottom: 2px;
        }
        .amount-value {
            font-size: 13px;
            font-weight: 800;
            color: #000;
            margin-bottom: 3px;
        }
        .amount-words {
            font-size: 7px;
            line-height: 1.1;
            font-weight: 500;
            color: #333;
            text-transform: capitalize;
        }
        .mid-right {
            width: 47%;
            padding: 5px 6px;
            font-size: 7.2px;
            line-height: 1.25;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .meta-row {
            margin-bottom: 1.5px;
        }
        .meta-row:last-child {
            margin-bottom: 0;
        }
        .meta-label {
            font-weight: 500;
            color: #444;
        }
        .meta-value {
            font-weight: 700;
            color: #000;
        }

        /* Section 4: Order ID Banner */
        .banner-section {
            background: #fff;
            padding: 4px;
            text-align: center;
            font-size: 9.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            height: 0.22in;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* Section 5: Product Table */
        .table-section {
            flex-grow: 1;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }
        .product-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 7.5px;
        }
        .product-table th {
            font-weight: 700;
            background: #fff;
            border-bottom: 1px solid #000;
            padding: 3px 4px;
            text-align: left;
            font-size: 7.5px;
        }
        .product-table td {
            padding: 3px 4px;
            border-bottom: 0.5px solid #ccc;
            line-height: 1.2;
            vertical-align: top;
        }
        .product-table tr:last-child td {
            border-bottom: none;
        }
        .product-name-sku {
            font-weight: 600;
            max-width: 170px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .product-sku {
            font-weight: 400;
            color: #555;
            font-size: 6.5px;
        }

        /* Section 6: Footer */
        .footer-section {
            padding: 4px 6px;
            font-size: 7.5px;
            line-height: 1.25;
            background: #fff;
            border-top: 1px solid #000;
            height: 1.1in;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .footer-total-row {
            display: flex;
            justify-content: space-between;
            font-weight: 700;
            font-size: 8.5px;
            border-bottom: 0.5px solid #000;
            padding-bottom: 2px;
            margin-bottom: 2px;
        }
        .footer-return-address {
            font-size: 6.8px;
            color: #222;
            line-height: 1.2;
        }
        .footer-bottom-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 2px;
            font-size: 7.5px;
        }

        .no-label-warning {
            background: #fff3cd;
            padding: 6px;
            font-size: 8px;
            color: #856404;
            text-align: center;
            font-weight: 600;
            border-top: 1px solid #ffeeba;
        }

        /* ── Print styles ────────────────────────────── */
        @media print {
            body { background: #fff; }
            .toolbar { display: none !important; }
            .label-grid {
                padding: 0 !important;
                gap: 0 !important;
                display: block !important;
            }
            .label-card {
                box-shadow: none !important;
                page-break-after: always;
                margin: 0 !important;
                padding: 0.1in !important;
                width: 4in !important;
                height: 6in !important;
            }
            .label-inner {
                border: 1px solid #000 !important;
                width: 100% !important;
                height: 100% !important;
            }
            @page {
                size: 4in 6in;
                margin: 0;
            }
        }
    </style>
</head>
<body>

    @php
    if (!function_exists('numberToWords')) {
        function numberToWords($num) {
            $num = (float)$num;
            $deci = round($num - floor($num), 2) * 100;
            $num = (int)$num;
            
            $ones = array(
                0 => "Zero", 1 => "One", 2 => "Two", 3 => "Three", 4 => "Four", 
                5 => "Five", 6 => "Six", 7 => "Seven", 8 => "Eight", 9 => "Nine", 
                10 => "Ten", 11 => "Eleven", 12 => "Twelve", 13 => "Thirteen", 
                14 => "Fourteen", 15 => "Fifteen", 16 => "Sixteen", 17 => "Seventeen", 
                18 => "Eighteen", 19 => "Nineteen"
            );
            $tens = array(
                0 => "", 1 => "", 2 => "Twenty", 3 => "Thirty", 4 => "Forty", 
                5 => "Fifty", 6 => "Sixty", 7 => "Seventy", 8 => "Eighty", 9 => "Ninety"
            );
            
            $helper = function($n) use ($ones, $tens) {
                $res = "";
                if ($n >= 100) {
                    $res .= $ones[(int)($n / 100)] . " Hundred ";
                    $n %= 100;
                }
                if ($n > 0) {
                    if ($n < 20) {
                        $res .= $ones[$n] . " ";
                    } else {
                        $res .= $tens[(int)($n / 10)] . " ";
                        if ($n % 10 > 0) {
                            $res .= $ones[$n % 10] . " ";
                        }
                    }
                }
                return trim($res);
            };
            
            if ($num == 0) {
                $words = "Zero";
            } else {
                $parts = [];
                // Crores
                if ($num >= 10000000) {
                    $crore = (int)($num / 10000000);
                    $parts[] = $helper($crore) . " Crore";
                    $num %= 10000000;
                }
                // Lakhs
                if ($num >= 100000) {
                    $lakh = (int)($num / 100000);
                    $parts[] = $helper($lakh) . " Lakh";
                    $num %= 100000;
                }
                // Thousands
                if ($num >= 1000) {
                    $thousand = (int)($num / 1000);
                    $parts[] = $helper($thousand) . " Thousand";
                    $num %= 1000;
                }
                // Hundreds & Tens & Ones
                if ($num > 0) {
                    $parts[] = $helper($num);
                }
                $words = implode(" ", $parts);
            }
            
            $paiseWords = "";
            if ($deci > 0) {
                $deci = (int)$deci;
                if ($deci < 20) {
                    $paiseWords = " And " . $ones[$deci] . " Paise";
                } else {
                    $paiseWords = " And " . $tens[(int)($deci / 10)] . " " . ($deci % 10 > 0 ? $ones[$deci % 10] : "") . " Paise";
                }
            }
            
            return trim($words) . $paiseWords . " Only";
        }
    }

    if (!function_exists('generateCode128Svg')) {
        function generateCode128Svg($text, $height = 48) {
            $text = trim((string)$text);
            if ($text === '') {
                return '';
            }

            $patterns = [
                '212222', '222122', '222221', '121223', '121322', '131222', '122213', '122312', '132212', '221213',
                '221312', '231212', '112232', '122132', '122231', '113222', '123122', '123221', '223211', '221132',
                '221231', '213212', '223112', '312131', '311222', '321122', '321221', '312212', '322112', '322211',
                '212123', '212321', '232121', '111323', '131123', '131321', '112313', '132113', '132311', '211313',
                '231113', '231311', '112133', '112331', '132131', '113123', '113321', '133121', '313121', '211331',
                '231131', '213113', '213311', '213131', '311123', '311321', '331121', '312113', '312311', '332111',
                '314111', '221411', '431111', '111224', '111422', '121124', '121421', '141122', '141221', '112214',
                '112412', '122114', '122411', '142112', '142211', '241211', '221114', '413111', '241112', '134111',
                '111242', '121142', '121241', '114212', '124112', '124211', '411212', '421112', '421211', '212141',
                '214121', '412121', '111143', '111341', '131141', '114113', '114311', '411113', '411311', '113141',
                '114131', '311141', '411131', '211412', '211214', '211232', '233111'
            ];

            // Code 128B start index = 104
            $symbols = [104];
            $checksum = 104;
            $len = strlen($text);

            for ($i = 0; $i < $len; $i++) {
                $char = $text[$i];
                $val = ord($char) - 32;
                if ($val < 0 || $val > 95) {
                    $val = 0;
                }
                $symbols[] = $val;
                $checksum += $val * ($i + 1);
            }

            $symbols[] = $checksum % 103;
            $symbols[] = 106; // Stop symbol

            $patternString = '';
            foreach ($symbols as $sym) {
                if ($sym === 106) {
                    $patternString .= $patterns[106] . '2';
                } else {
                    $patternString .= $patterns[$sym];
                }
            }

            $rects = '';
            $currentX = 0;
            $isBar = true;
            for ($p = 0; $p < strlen($patternString); $p++) {
                $w = (int)$patternString[$p];
                if ($isBar) {
                    $rects .= '<rect x="' . $currentX . '" y="0" width="' . $w . '" height="' . $height . '" fill="#000" />';
                }
                $currentX += $w;
                $isBar = !$isBar;
            }
            $totalUnits = $currentX;

            return '<svg viewBox="0 0 ' . $totalUnits . ' ' . $height . '" width="100%" height="' . $height . '" preserveAspectRatio="none" style="display:block; shape-rendering: crispEdges;">' . $rects . '</svg>';
        }
    }
    @endphp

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
                $label = $order->labels->first();
                $courier = $order->latest_shipment_log?->courier_name ?? $order->courier_name ?? 'Courier';
                $awb = $order->awb_number ?? 'NO AWB';
            @endphp
            <div class="label-card">
                <div class="label-inner">
                    {{-- Section 1: Logo & Ship To --}}
                    <div class="header-section border-b">
                        <div class="header-logo border-r">
                            <div style="font-size: 15px; font-weight: 800; color: #000; line-height: 1.1;">Plantsguru</div>
                        </div>
                        <div class="header-ship-to">
                            <div class="ship-title">Ship to:</div>
                            <div class="ship-name">{{ $order->customer_name }}</div>
                            @if($order->shipping_address)
                                <div>{{ $order->shipping_address }}</div>
                            @endif
                            @if($order->customer_phone)
                                <div style="font-weight: 600; margin-top: 1px;">{{ $order->customer_phone }}</div>
                            @endif
                        </div>
                    </div>

                    {{-- Section 2: AWB & Barcode --}}
                    <div class="barcode-section border-b">
                        <div class="barcode-title">{{ strtoupper($courier) }} &bull; AWB / TRACKING</div>
                        <div class="barcode-number">{{ $order->awb_number ?: $awb }}</div>
                        @if($order->awb_number)
                            <div class="barcode-svg-wrap">
                                {!! generateCode128Svg($order->awb_number, 48) !!}
                            </div>
                        @else
                            <div style="font-size: 8px; color: #777; margin-top: 6px;">[Barcode Placeholder]</div>
                        @endif
                    </div>

                    {{-- Section 3: Mid Grid --}}
                    <div class="mid-section border-b">
                        <div class="mid-left border-r">
                            <div class="amount-label">Order Amount</div>
                            <div class="payment-status">PREPAID</div>
                            <div class="amount-value">Rs {{ number_format((float)$order->amount, 2) }}</div>
                            <div class="amount-words">({{ numberToWords($order->amount) }})</div>
                        </div>
                        <div class="mid-right">
                            <div class="meta-row">
                                <span class="meta-label">Order Date:</span>
                                <span class="meta-value">{{ $order->order_date ? $order->order_date->format('M d, Y, H:i') : $order->created_at->format('M d, Y, H:i') }}</span>
                            </div>
                            <div class="meta-row">
                                <span class="meta-label">Invoice No:</span>
                                <span class="meta-value">{{ $order->order_number }}</span>
                            </div>
                            <div class="meta-row">
                                <span class="meta-label">Invoice Date:</span>
                                <span class="meta-value">{{ $label ? $label->generated_at->format('M d, Y, H:i') : now()->format('M d, Y, H:i') }}</span>
                            </div>
                            <div class="meta-row">
                                <span class="meta-label">Pieces:</span>
                                <span class="meta-value">{{ $order->items->sum('quantity') }}</span>
                            </div>
                            <div class="meta-row">
                                <span class="meta-label">Dim | Wt:</span>
                                <span class="meta-value">{{ floatval($order->length) }}x{{ floatval($order->width) }}x{{ floatval($order->height) }} cm | {{ floatval($order->weight) }} Kg</span>
                            </div>
                        </div>
                    </div>

                    {{-- Section 4: Order ID Banner --}}
                    <div class="banner-section border-b">
                        Order Id: {{ $order->order_number }}
                    </div>

                    {{-- Section 5: Product Table --}}
                    <div class="table-section">
                        <table class="product-table">
                            <thead>
                                <tr>
                                    <th style="width: 5%; text-align: center;">#</th>
                                    <th style="width: 60%;">Product Name & SKU</th>
                                    <th style="width: 13%; text-align: right;">Price</th>
                                    <th style="width: 7%; text-align: center;">Qty</th>
                                    <th style="width: 5%; text-align: center;">IGST</th>
                                    <th style="width: 10%; text-align: right;">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($order->items as $item)
                                    <tr>
                                        <td style="text-align: center;">{{ $loop->iteration }}</td>
                                        <td>
                                            <div class="product-name-sku" title="{{ $item->product_name }}">
                                                {{ $item->product_name }}
                                            </div>
                                            <div class="product-sku">SKU: {{ $item->sku }}</div>
                                        </td>
                                        <td style="text-align: right;">{{ number_format((float)$item->price, 2) }}</td>
                                        <td style="text-align: center;">{{ $item->quantity }}</td>
                                        <td style="text-align: center;">-</td>
                                        <td style="text-align: right;">{{ number_format((float)$item->line_total, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- Section 6: Footer --}}
                    <div class="footer-section">
                        <div>
                            <div class="footer-total-row">
                                <span>Order Total</span>
                                <span>Rs {{ number_format((float)$order->amount, 2) }}</span>
                            </div>
                            <div class="footer-return-address">
                                <strong>Return:</strong> Plantsguru Theur, GAT No. 589, Infront of Jijau Garden, Solapur - Pune Hwy, Pune, Maharashtra - 412201
                            </div>
                        </div>
                        <div>
                            <div style="font-weight: 700; font-size: 8px; margin-top: 1px;">
                                GSTIN No.: 27AAICM2618R1ZV
                            </div>
                            <div class="footer-bottom-row">
                                <span style="font-style: italic;">Shipped by Plantsguru</span>
                                <span>1 of 1</span>
                            </div>
                        </div>
                    </div>
                </div>

                @if(!$label)
                    <div class="no-label-warning">⚠ No label record found.</div>
                @endif
            </div>
        @empty
            <div style="text-align:center; padding:60px; color:#6b7a96; width:100%;">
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
