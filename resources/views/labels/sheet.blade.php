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
        .btn-print, .btn-back, .btn-mark-printed {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 8px 18px; border-radius: 8px; border: none;
            font-size: .85rem; font-weight: 600; cursor: pointer;
            text-decoration: none; transition: all 140ms;
        }
        .btn-print { background: #2f6d4f; color: #fff; }
        .btn-print:hover { background: #255a3f; }
        .btn-mark-printed { background: #1d4ed8; color: #fff; }
        .btn-mark-printed:hover { background: #1e40af; }
        .btn-mark-printed.is-printed { background: #15803d; cursor: default; }
        .btn-back { background: rgba(255,255,255,.1); color: #fff; }
        .btn-back:hover { background: rgba(255,255,255,.2); }

        .badge-status {
            display: inline-flex; align-items: center; gap: 4px;
            font-size: 0.72rem; font-weight: 700; text-transform: uppercase;
            padding: 4px 10px; border-radius: 6px; letter-spacing: 0.03em;
            background: rgba(255,255,255,0.12); color: #cbd5e1;
        }
        .badge-status.is-printed {
            background: rgba(34, 197, 94, 0.2); color: #4ade80; border: 1px solid rgba(34, 197, 94, 0.4);
        }
        .badge-status.is-downloaded {
            background: rgba(99, 102, 241, 0.2); color: #818cf8; border: 1px solid rgba(99, 102, 241, 0.4);
        }

        /* Floating confirmation banner */
        .print-confirm-banner {
            position: fixed;
            bottom: 24px;
            left: 50%;
            transform: translateX(-50%) translateY(20px);
            z-index: 200;
            background: #0f172a;
            color: #f8fafc;
            border: 1px solid #334155;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.4);
            padding: 14px 20px;
            display: flex;
            align-items: center;
            gap: 16px;
            opacity: 0;
            pointer-events: none;
            transition: all 240ms cubic-bezier(.4,0,.2,1);
        }
        .print-confirm-banner.is-visible {
            transform: translateX(-50%) translateY(0);
            opacity: 1;
            pointer-events: auto;
        }
        .confirm-content {
            display: flex;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
        }
        .confirm-text {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }
        .confirm-text strong {
            font-size: 0.90rem;
            color: #fff;
        }
        .confirm-text span {
            font-size: 0.75rem;
            color: #94a3b8;
        }
        .confirm-actions {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .btn-confirm-yes {
            display: inline-flex; align-items: center; gap: 5px;
            background: #16a34a; color: #fff;
            border: none; border-radius: 6px; padding: 7px 14px;
            font-size: 0.80rem; font-weight: 700; cursor: pointer;
            transition: background 140ms;
        }
        .btn-confirm-yes:hover { background: #15803d; }
        .btn-confirm-no {
            background: rgba(255,255,255,0.1); color: #cbd5e1;
            border: 1px solid rgba(255,255,255,0.15); border-radius: 6px; padding: 7px 12px;
            font-size: 0.80rem; font-weight: 600; cursor: pointer;
            transition: all 140ms;
        }
        .btn-confirm-no:hover { background: rgba(255,255,255,0.2); color: #fff; }

        /* Toast */
        .toast-notification {
            position: fixed;
            top: 60px;
            right: 24px;
            z-index: 300;
            background: #1e293b;
            color: #f8fafc;
            border: 1px solid #475569;
            border-radius: 8px;
            padding: 10px 16px;
            font-size: 0.82rem;
            font-weight: 600;
            box-shadow: 0 4px 16px rgba(0,0,0,0.3);
            transform: translateY(-10px);
            opacity: 0;
            pointer-events: none;
            transition: all 200ms ease;
        }
        .toast-notification.is-visible {
            transform: translateY(0);
            opacity: 1;
        }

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
            width: 45%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 6px 22px;
            text-align: center;
            line-height: 1.1;
            overflow: hidden;
        }
        .header-ship-to {
            width: 55%;
            padding: 6px 8px;
            font-size: 9px;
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
            width: 45%;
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
            width: 55%;
            padding: 5px 6px;
            font-size: 8.5px;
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
            font-size: 10px;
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
                ⬇ Download Shipping Labels
            @endif
        </h1>
        <span class="info">{{ count($orders) }} label(s)</span>
        @php
            $allAlreadyPrinted = $orders->isNotEmpty() && $orders->every(fn($o) => $o->printing_status === 'printed');
            $allAlreadyDownloaded = $orders->isNotEmpty() && $orders->every(fn($o) => in_array($o->printing_status, ['downloaded', 'printed']));
        @endphp
        <span id="header-status-badge" class="badge-status {{ $allAlreadyPrinted ? 'is-printed' : ($allAlreadyDownloaded ? 'is-downloaded' : '') }}">
            @if($allAlreadyPrinted)
                ✓ All Printed
            @elseif($allAlreadyDownloaded)
                ✓ Downloaded
            @else
                Generated
            @endif
        </span>
        <a class="btn-back" href="javascript:window.close()">✕ Close</a>
        <button type="button" class="btn-print" onclick="triggerPrint()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 14h12v8H6z"/></svg>
            Print All Labels
        </button>
        <button type="button" class="btn-mark-printed {{ $allAlreadyPrinted ? 'is-printed' : '' }}" id="btn-mark-printed" onclick="confirmPrintStatus(true)" {{ $allAlreadyPrinted ? 'disabled' : '' }}>
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
            {{ $allAlreadyPrinted ? 'Printed' : 'Mark as Printed' }}
        </button>
    </div>

    {{-- Toast Notification --}}
    <div id="toast-notification" class="toast-notification"></div>

    {{-- Label grid --}}
    @php
        $partnersRaw = \App\Models\Setting::getValue('courier_partners', '[]');
        $partnersList = json_decode($partnersRaw, true) ?: [];
        $courierLogos = [];

        foreach ($partnersList as $p) {
            $logoPath = $p['logo_path'] ?? null;
            if (! empty($logoPath)) {
                $absPath = storage_path('app/public/'.$logoPath);
                if (! file_exists($absPath)) {
                    $absPath = public_path('storage/'.$logoPath);
                }
                $logoData = null;
                if (file_exists($absPath) && is_readable($absPath)) {
                    $mime = mime_content_type($absPath) ?: 'image/png';
                    $logoData = 'data:'.$mime.';base64,'.base64_encode(file_get_contents($absPath));
                } else {
                    $logoData = asset('storage/'.$logoPath);
                }

                $pName = strtolower(str_replace([' ', '-', '_'], '', $p['name'] ?? ''));
                if ($pName) {
                    $courierLogos[$pName] = $logoData;
                }
                if (! empty($p['id'])) {
                    $courierLogos[$p['id']] = $logoData;
                }
            }
        }
    @endphp
    <div class="label-grid">
        @forelse($orders as $order)
            @php
                $label = $order->labels->first();
                $courier = $order->latest_shipment_log?->courier_name ?? $order->courier_name ?? 'Courier';
                $awb = $order->awb_number ?? 'NO AWB';

                // Resolve matching courier logo
                $currentLogo = null;
                if (! empty($courier) && strcasecmp($courier, 'Courier') !== 0) {
                    $cClean = strtolower(str_replace([' ', '-', '_'], '', $courier));
                    if (str_contains($cClean, 'blue')) {
                        $currentLogo = $courierLogos['bluedart'] ?? null;
                    } elseif (str_contains($cClean, 'maruti') || str_contains($cClean, 'shree')) {
                        $currentLogo = $courierLogos['shreemaruti'] ?? null;
                    } elseif (str_contains($cClean, 'shipmozo') || str_contains($cClean, 'mozo')) {
                        $currentLogo = $courierLogos['shipmozo'] ?? null;
                    } else {
                        // Aggregator sub-courier booking fallback
                        $currentLogo = $courierLogos['shipmozo'] ?? null;
                    }
                }
            @endphp
            <div class="label-card">
                <div class="label-inner">
                    {{-- Section 1: Logo & Ship To --}}
                    <div class="header-section border-b">
                        <div class="header-logo border-r">
                            @if(! empty($currentLogo))
                                <img src="{{ $currentLogo }}" alt="{{ $courier }}" style="max-width: 95%; max-height: 0.95in; object-fit: contain; display: block; margin: auto;">
                            @else
                                <div style="font-size: 15px; font-weight: 800; color: #000; line-height: 1.1;">Plantsguru</div>
                            @endif
                        </div>
                        <div class="header-ship-to">
                            <div class="ship-title">Ship to:</div>
                            <div class="ship-name">{{ $order->customer_name }}</div>
                            @if($order->address_line1)
                                <div>{{ $order->address_line1 }}</div>
                                @if($order->address_line2)
                                    <div>{{ $order->address_line2 }}</div>
                                @endif
                                @if($order->landmark)
                                    <div>Landmark: {{ $order->landmark }}</div>
                                @endif
                                @if($order->city || $order->pincode)
                                    <div>{{ $order->city ? $order->city : '' }}{{ ($order->city && $order->pincode) ? ' - ' : '' }}{{ $order->pincode ? $order->pincode : '' }}</div>
                                @endif
                            @elseif($order->shipping_address)
                                <div>{{ $order->shipping_address }}</div>
                            @endif
                            @if($order->customer_phone)
                                <div style="font-weight: 600; margin-top: 1px;">{{ \App\Models\Order::maskPhone($order->customer_phone) }}</div>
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
                                <span class="meta-value">{{ floatval($order->length) }}x{{ floatval($order->width) }}x{{ floatval($order->height) }} cm | {{ floatval($order->weight) }} grams</span>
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
                                @php
                                    $displayItems = $order->items->isNotEmpty() ? $order->items : $order->resolvePlantItems();
                                    $itemCount = count($displayItems);
                                @endphp
                                @foreach($displayItems as $item)
                                    @php
                                        $pName = is_array($item) ? ($item['product_name'] ?? 'Plant Item') : $item->product_name;
                                        $sku = is_array($item) ? ($item['sku'] ?? '') : $item->sku;
                                        $qty = is_array($item) ? ($item['quantity'] ?? 1) : $item->quantity;
                                        // Ensure amount matches total order amount directly (never multiplied extra)
                                        $itemAmount = $itemCount === 1 ? (float)$order->amount : (float)(is_array($item) ? ($item['line_total'] ?? $order->amount) : ($item->line_total ?: $order->amount));
                                        if ($itemCount > 1 && $displayItems->sum(fn($i) => is_array($i) ? ($i['line_total'] ?? 0) : ($i->line_total ?? 0)) > $order->amount) {
                                            $itemAmount = round(((float)$order->amount / $itemCount), 2);
                                        }
                                    @endphp
                                    <tr>
                                        <td style="text-align: center;">{{ $loop->iteration }}</td>
                                        <td>
                                            <div class="product-name-sku" title="{{ $pName }}">
                                                {{ $pName }}
                                            </div>
                                            <div class="product-sku">SKU: {{ $sku }}</div>
                                        </td>
                                        <td style="text-align: right;">0.00</td>
                                        <td style="text-align: center;">{{ $qty }}</td>
                                        <td style="text-align: center;">-</td>
                                        <td style="text-align: right;">{{ number_format((float)$itemAmount, 2) }}</td>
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
                            <div class="footer-bottom-row">
                                <span style="font-style: italic;">Shipped by Plantsguru</span>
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

    <script>
        const orderIds = @json($orders->pluck('id'));
        const markPrintedUrl = '{{ route('orders.bulk-mark-printed') }}';
        const csrfToken = '{{ csrf_token() }}';
        let isMarkedPrinted = {{ $allAlreadyPrinted ? 'true' : 'false' }};

        function showToast(message, duration = 3000) {
            const toast = document.getElementById('toast-notification');
            if (!toast) return;
            toast.textContent = message;
            toast.classList.add('is-visible');
            setTimeout(() => {
                toast.classList.remove('is-visible');
            }, duration);
        }

        function showConfirmationBanner() {
            if (isMarkedPrinted) return;
            const banner = document.getElementById('print-confirmation-banner');
            if (banner) {
                banner.classList.add('is-visible');
            }
        }

        function hideConfirmationBanner() {
            const banner = document.getElementById('print-confirmation-banner');
            if (banner) {
                banner.classList.remove('is-visible');
            }
        }

        function triggerPrint() {
            window.print();
            confirmPrintStatus(true);
        }

        if (window.self !== window.top) {
            const toolbar = document.querySelector('.toolbar');
            if (toolbar) toolbar.style.display = 'none';
        }

        window.addEventListener('afterprint', function() {
            if (window.self === window.top) {
                confirmPrintStatus(true);
            }
        });

        @if($mode === 'print_labels')
        window.addEventListener('load', function() {
            if (window.self === window.top) {
                setTimeout(function() {
                    window.print();
                    confirmPrintStatus(true);
                }, 600);
            }
        });
        @elseif($mode === 'download_labels')
        window.addEventListener('load', function() {
            // Auto mark status as downloaded on download load
            fetch(markPrintedUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({ ids: orderIds, status: 'downloaded' })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    const badge = document.getElementById('header-status-badge');
                    if (badge && !badge.classList.contains('is-printed')) {
                        badge.textContent = '✓ Downloaded';
                        badge.classList.add('is-downloaded');
                    }
                    if (window.opener && !window.opener.closed) {
                        try {
                            window.opener.postMessage({ type: 'LABELS_DOWNLOADED', ids: orderIds }, '*');
                        } catch (e) {
                            console.log('Could not post message to parent:', e);
                        }
                    }
                }
            })
            .catch(() => {});
        });
        @endif

        function confirmPrintStatus(confirmed) {
            if (!confirmed) return;

            if (isMarkedPrinted) {
                showToast('These order(s) are already marked as Printed.');
                return;
            }

            const btn = document.getElementById('btn-mark-printed');
            if (btn) {
                btn.disabled = true;
                btn.textContent = 'Updating...';
            }

            fetch(markPrintedUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({ ids: orderIds, status: 'printed' })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    isMarkedPrinted = true;
                    const badge = document.getElementById('header-status-badge');
                    if (badge) {
                        badge.textContent = '✓ All Printed';
                        badge.classList.remove('is-downloaded');
                        badge.classList.add('is-printed');
                    }
                    if (btn) {
                        btn.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg> Printed';
                        btn.classList.add('is-printed');
                        btn.disabled = true;
                    }
                    showToast('✓ Successfully marked ' + orderIds.length + ' order(s) as Printed!');

                    // Notify parent tab (Orders index / show page) to refresh in background
                    if (window.opener && !window.opener.closed) {
                        try {
                            window.opener.postMessage({ type: 'LABELS_PRINTED', ids: orderIds }, '*');
                        } catch (e) {
                            console.log('Could not post message to parent:', e);
                        }
                    }
                } else {
                    showToast('Error: ' + (data.message || 'Could not update status'));
                    if (btn) {
                        btn.disabled = false;
                        btn.textContent = 'Mark as Printed';
                    }
                }
            })
            .catch(err => {
                console.error(err);
                showToast('Failed to connect to server.');
                if (btn) {
                    btn.disabled = false;
                    btn.textContent = 'Mark as Printed';
                }
            });
        }
    </script>

</body>
</html>
