<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Project;
use App\Models\ShipmentLog;
use App\Services\BlueDartService;
use App\Services\ShipmozoService;
use App\Services\Contracts\DocumentServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;
use Illuminate\Support\Facades\Log;

final class ShipmentController extends Controller
{
    public function __construct(
        private readonly DocumentServiceInterface $documents,
        private readonly BlueDartService          $blueDart,
        private readonly ShipmozoService          $shipmozo,
    ) {
    }

    public function index(): View
    {
        $projects = Project::query()->orderBy('name')->get();
        return view('shipments.index', compact('projects'));
    }

    // ── Create Shipment Modal: Order + Items data ─────────────────────
    public function getShipmentFormData(Order $order): JsonResponse
    {
        $order->load('items');

        return response()->json([
            'id'               => $order->id,
            'order_number'     => $order->order_number,
            'customer_name'    => $order->customer_name,
            'customer_phone'   => $order->customer_phone,
            'shipping_address' => $order->shipping_address,
            'city'             => $order->extracted_city,
            'pincode'          => $order->extracted_pincode ?? $order->pincode,
            'grand_total'      => floatval($order->grand_total ?? 0),
            'length'           => floatval($order->length ?? 0),
            'width'            => floatval($order->width ?? 0),
            'height'           => floatval($order->height ?? 0),
            'weight'           => floatval($order->weight ?? 0),
            'items'            => $order->items->map(fn($item) => [
                'id'           => $item->id,
                'product_name' => $item->product_name,
                'sku'          => $item->sku,
                'quantity'     => $item->quantity,
                'unit_price'   => floatval($item->unit_price),
                'line_total'   => floatval($item->line_total),
            ])->values(),
        ]);
    }

    // ── Create Shipment Modal: Live rate checker (all configured partners) ─
    public function checkRatesSample(Request $request): JsonResponse
    {
        $request->validate([
            'pincode'   => ['required', 'digits:6'],
            'weight'    => ['required', 'numeric', 'min:1'],
            'length'    => ['required', 'numeric', 'min:1'],
            'width'     => ['required', 'numeric', 'min:1'],
            'height'    => ['required', 'numeric', 'min:1'],
            'warehouse' => ['required', 'string'],
        ]);

        $pincode   = $request->input('pincode');
        $weight    = floatval($request->input('weight'));   // grams
        $length    = floatval($request->input('length'));
        $width     = floatval($request->input('width'));
        $height    = floatval($request->input('height'));
        $warehouseCode = $request->input('warehouse');

        $weightKg         = $weight / 1000;
        $volumetricWeight = ($length * $width * $height * 7) / 27000; // Blue Dart formula
        $chargeableWeight = max($weightKg, $volumetricWeight);

        // Resolve pickup pincode from warehouse
        $pickupPincode = 412201;
        $originState = '';
        if ($warehouseCode) {
            $wh = \App\Models\Warehouse::where('warehouse_id', $warehouseCode)->first();
            if ($wh) {
                $pickupPincode = (int) ($wh->pincode ?? $wh->address_pincode ?? 412201);
                $originState = $wh->state ?? '';
            }
        }
        Log::info('Pickup Pincode: ', ['pincode' => $pickupPincode,]);

        // Load all configured partners
        $json     = \App\Models\Setting::getValue('courier_partners', '[]');
        $partners = json_decode($json, true) ?: [];

        $couriers = [];

        foreach ($partners as $partner) {
            $name = $partner['name'] ?? '';

            // Resolve active environment credentials
            $env        = $partner['active_environment'] ?? 'production';
            $envConfig  = $partner[$env] ?? $partner['production'] ?? [];

            // Build a flat partner array with credentials for this environment
            $flat = array_merge($partner, $envConfig, [
                'id'   => $partner['id']   ?? '',
                'name' => $name,
            ]);

            // ── Shipmozo ────────────────────────────────────────────────
            if (stripos($name, 'shipmozo') !== false) {
                $baseUrl   = rtrim($envConfig['api_base_url'] ?? '', '/');
                $publicKey = $envConfig['public_key']  ?? '';
                $privateKey= $envConfig['private_key'] ?? '';

                if (empty($baseUrl) || empty($publicKey)) {
                    continue; // not configured
                }

                $cacheKey = 'rate_shipmozo_' . md5("{$pickupPincode}_{$pincode}_{$weight}_{$length}_{$width}_{$height}");

                $shipmozoRates = Cache::remember($cacheKey, 120, function () use ($flat, $pickupPincode, $pincode, $weight, $length, $width, $height) {
                    return $this->shipmozo->fetchRates($flat, $pickupPincode, (int)$pincode, $weight, $length, $width, $height);
                });

                foreach ($shipmozoRates as $item) {
                    $couriers[] = [
                        'courier'     => $name,
                        'service'     => $item['name'] ?? 'Shipmozo',
                        'serviceable' => $item['serviceable'] ?? true,
                        'eta'         => 'ETA ' . ($item['eta'] ?? '—'),
                        'rate'        => round(floatval($item['rate'] ?? 0), 2),
                        'note'        => null,
                        'source'      => 'api',
                        'partner'     => 'Shipmozo',
                    ];
                }
            }

            // ── Blue Dart ─────────────────────────────────────────────────
            elseif (stripos($name, 'blue') !== false || stripos($name, 'dart') !== false) {
                if (empty($envConfig['public_key'])) {
                    continue; // not configured
                }

                $cacheKey = 'rate_bluedart_' . md5("{$pickupPincode}_{$pincode}_{$weight}_{$length}_{$width}_{$height}");

                [$isServiceable, $transitInfo] = Cache::remember($cacheKey, 120, function () use ($flat, $pincode, $pickupPincode) {
                    $serviceable = $this->blueDart->checkServiceability($flat, $pincode, 'E', '', '');
                    Log::info('Serviceable: ', ['serviceable' => $serviceable,]);
                    $transit     = null;
                    if ($serviceable) {
                        $transit = $this->blueDart->getTransitTime(
                            $flat,
                            (string)$pickupPincode,
                            $pincode,
                            'E',   // Surface
                            ''    // Prepaid
                        );
                    }
                    Log::info('Transit: ', ['transit' => $transit,]);
                    return [$serviceable, $transit];
                });

                $destState = \App\Models\Order::getStateFromPincode($pincode);
                $rateDetails = $this->blueDart->calculateRate(
                    $flat,
                    (string)$pickupPincode,
                    $pincode,
                    $weight, // grams
                    $length,
                    $width,
                    $height,
                    false, // isCod
                    0.0, // orderAmount
                    false, // isRvp
                    $originState,
                    $destState
                );

                $etaStr = null;
                if ($isServiceable && $transitInfo) {
                    $rawDelivery = $transitInfo['expected_delivery'] ?? '3 Days';
                    $etaDays = 3;
                    if (preg_match('/^\d+$/', $rawDelivery)) {
                        $etaDays = (int)$rawDelivery;
                    } elseif (preg_match('/(\d+)\s*days?/i', $rawDelivery, $matches)) {
                        $etaDays = (int)$matches[1];
                    } else {
                        try {
                            $expectedDate = \Carbon\Carbon::parse($rawDelivery);
                            $today = \Carbon\Carbon::today();
                            $etaDays = (int)max(1, $today->diffInDays($expectedDate));
                        } catch (\Throwable $e) {
                            $etaDays = 3;
                        }
                    }
                    $etaStr = "ETA {$etaDays} Days";
                }

                $couriers[] = [
                    'courier'     => 'Blue Dart',
                    'service'     => 'Surface',
                    'serviceable' => $isServiceable,
                    'eta'         => $etaStr,
                    'rate'        => $isServiceable ? $rateDetails['rate'] : 0,
                    'note'        => $isServiceable ? null : 'Pincode not serviceable by Blue Dart.',
                    'source'      => 'api',
                    'partner'     => 'Blue Dart',
                    'transit'     => $transitInfo,
                ];
            }
        }

        // Sort: serviceable first → rate ascending
        usort($couriers, function ($a, $b) {
            if ($a['serviceable'] !== $b['serviceable']) {
                return $a['serviceable'] ? -1 : 1;
            }
            return $a['rate'] <=> $b['rate'];
        });

        return response()->json([
            'couriers'          => $couriers,
            'chargeable_weight' => round($chargeableWeight, 2),
            'volumetric_weight' => round($volumetricWeight, 2),
            'actual_weight_kg'  => round($weightKg, 2),
        ]);
    }

    public function getBookedOrders(Request $request): JsonResponse
    {
        $projectId = $request->input('project_id');
        $search = trim((string) $request->input('search'));

        if (!$projectId && $search === '') {
            return response()->json([]);
        }

        // Query orders that belong to the project (or all) and are booked or manifested
        $query = Order::query()
            ->whereIn('shipment_status', ['booked', 'manifested'])
            ->whereNull('deleted_at');

        if ($projectId && $projectId !== 'all') {
            $query->where('project_id', $projectId);
        }

        if ($search !== '') {
            $query->where('order_number', 'like', '%' . $search . '%');
        }

        $orders = $query->orderBy('updated_at', 'desc')
            ->get()
            ->map(function ($order) {
                // Get latest shipment log for tracking number
                $latestLog = $order->shipmentLogs()->latest()->first();
                return [
                    'id'               => $order->id,
                    'order_number'     => $order->order_number,
                    'customer_name'    => $order->customer_name,
                    'customer_phone'   => $order->customer_phone,
                    'shipping_address' => $order->shipping_address,
                    'city'             => $order->extracted_city,
                    'pincode'          => $order->extracted_pincode ?? $order->pincode,
                    'length'           => floatval($order->length ?? 0),
                    'width'            => floatval($order->width ?? 0),
                    'height'           => floatval($order->height ?? 0),
                    'weight'           => floatval($order->weight ?? 0),
                    'shipment_status' => $order->shipment_status,
                    'courier_name'     => $order->courier_name,
                    'awb_number'       => $latestLog?->tracking_number ?? $order->awb_number,
                    'tracking_url'     => $order->tracking_url,
                    'grand_total'      => floatval($order->grand_total ?? 0),
                    'order_date'       => $order->order_date?->format('d M Y'),
                ];
            });

        return response()->json($orders);
    }

    public function checkRates(Request $request): JsonResponse
    {
        $request->validate([
            'orders' => ['required', 'array'],
            'orders.*.id' => ['required', 'integer'],
            'orders.*.length' => ['required', 'numeric'],
            'orders.*.width' => ['required', 'numeric'],
            'orders.*.height' => ['required', 'numeric'],
            'orders.*.weight' => ['required', 'numeric'],
            'orders.*.pincode' => ['required', 'string'],
            'courier' => ['required', 'string'],
            'warehouse' => ['nullable', 'string'],
        ]);

        $orders = $request->input('orders');
        $selectedCourier = $request->input('courier');
        $warehouseCode = $request->input('warehouse');

        // Resolve pickup pincode
        $pickupPincode = 412201; // default fallback
        if ($warehouseCode) {
            $wh = \App\Models\Warehouse::where('warehouse_id', $warehouseCode)->first();
            if ($wh) {
                $pickupPincode = (int)$wh->pincode;
            }
        }

        $results = [];

        foreach ($orders as $o) {
            $orderId = (int)$o['id'];
            $length = floatval($o['length']);
            $width = floatval($o['width']);
            $height = floatval($o['height']);
            $weight = floatval($o['weight']);
            $pincode = trim($o['pincode']);

            // Temporary cache to avoid duplicate calls
            $cacheKey = 'shipment_rate_' . md5(json_encode([
                'id' => $orderId,
                'l' => $length,
                'wd' => $width,
                'h' => $height,
                'w' => $weight,
                'p' => $pincode,
                'c' => $selectedCourier,
                'w_pin' => $pickupPincode
            ]));

            $rateResult = Cache::remember($cacheKey, 60, function () use ($length, $width, $height, $weight, $pincode, $selectedCourier, $pickupPincode, $orderId) {
                return $this->calculateRateForOrder($length, $width, $height, $weight, $pincode, $selectedCourier, $pickupPincode, $orderId);
            });

            $results[$orderId] = $rateResult;
        }

        return response()->json($results);
    }

    private function calculateRateForOrder(
        float $length,
        float $width,
        float $height,
        float $weight,
        string $pincode,
        string $courier,
        int $pickupPincode = 412201,
        ?int $orderId = null
    ): array {
        if ($length <= 0 || $width <= 0 || $height <= 0 || $weight <= 0 || !preg_match('/^\d{6}$/', $pincode)) {
            return [
                'serviceable' => false,
                'courier_name' => null,
                'rate' => 0,
                'eta' => null,
                'message' => 'Invalid dimensions or pincode'
            ];
        }

        $json = \App\Models\Setting::getValue('courier_partners', '[]');
        $partners = json_decode($json, true) ?: []; 

        $targetPartner = null;
        if ($courier !== 'auto') {
            $cleanCourier = strtolower(str_replace(' ', '', $courier));
            $targetPartner = collect($partners)->first(function ($p) use ($cleanCourier) {
                $cleanName = strtolower(str_replace(' ', '', $p['name'] ?? ''));
                return stripos($cleanName, $cleanCourier) !== false || stripos($cleanCourier, $cleanName) !== false;
            });
        }
        if (!$targetPartner) {
            $targetPartner = collect($partners)->firstWhere('is_active', true);
        }

        $activePartner = null;
        if ($targetPartner) {
            $env = $targetPartner['active_environment'] ?? 'production';
            $envConfig = $targetPartner[$env] ?? $targetPartner['production'] ?? [];
            $activePartner = array_merge($targetPartner, $envConfig, [
                'id'   => $targetPartner['id'] ?? '',
                'name' => $targetPartner['name'] ?? '',
            ]);
        }

        $couriers = [];

        if ($activePartner && (stripos($activePartner['name'], 'blue') !== false || stripos($activePartner['name'], 'dart') !== false)) {
            // Active partner is Blue Dart
            $isServiceable = $this->blueDart->checkServiceability($activePartner, $pincode);
            
            $originState = '';
            $destState = '';
            
            $wh = \App\Models\Warehouse::where('pincode', $pickupPincode)->first();
            if ($wh) {
                $originState = $wh->state ?? '';
            }
            
            if ($orderId) {
                $order = \App\Models\Order::find($orderId);
                if ($order) {
                    $destState = $order->extracted_state ?? '';
                }
            }
            
            $rateDetails = $this->blueDart->calculateRate(
                $activePartner,
                (string)$pickupPincode,
                $pincode,
                $weight * 1000,
                $length,
                $width,
                $height,
                false, // isCod
                0.0, // orderAmount
                false, // isRvp
                $originState,
                $destState
            );

            $transitInfo = null;
            if ($isServiceable) {
                $transitInfo = $this->blueDart->getTransitTime(
                    $activePartner,
                    (string)$pickupPincode,
                    $pincode,
                    'A', // Air Apex
                    'P'  // Prepaid
                );
            }

            $etaDays = 3;
            if ($isServiceable && $transitInfo && isset($transitInfo['expected_delivery'])) {
                $rawDelivery = $transitInfo['expected_delivery'];
                if (preg_match('/^\d+$/', $rawDelivery)) {
                    $etaDays = (int)$rawDelivery;
                } elseif (preg_match('/(\d+)\s*days?/i', $rawDelivery, $matches)) {
                    $etaDays = (int)$matches[1];
                } else {
                    try {
                        $expectedDate = \Carbon\Carbon::parse($rawDelivery);
                        $today = \Carbon\Carbon::today();
                        $etaDays = (int)max(1, $today->diffInDays($expectedDate));
                    } catch (\Throwable $e) {
                        $etaDays = 3;
                    }
                }
            }

            $couriers = [
                'Blue Dart' => [
                    'name' => 'Blue Dart',
                    'serviceable' => $isServiceable,
                    'rate' => $isServiceable ? $rateDetails['rate'] : 0,
                    'eta_days' => $etaDays,
                    'eta' => "{$etaDays} days"
                ]
            ];
        } else {
            // Query live Shipmozo API
            $apiCouriers = $activePartner ? $this->shipmozo->fetchRates($activePartner, $pickupPincode, (int)$pincode, $weight * 1000, $length, $width, $height) : [];
            $couriers = $apiCouriers;
        }

        // Filter by manual selection if applicable
        if ($courier !== 'auto') {
            $target = null;
            foreach ($couriers as $k => $info) {
                $checkName = is_array($info) && isset($info['name']) ? $info['name'] : $k;
                if (stripos($checkName, $courier) !== false) {
                    $target = $info;
                    break;
                }
            }

            if ($target) {
                $isServiceable = isset($target['serviceable']) ? $target['serviceable'] : true;
                if ($isServiceable) {
                    return [
                        'serviceable' => true,
                        'courier_name' => $target['name'],
                        'rate' => $target['rate'],
                        'eta' => $target['eta'],
                        'message' => 'Serviceable'
                    ];
                } else {
                    return [
                        'serviceable' => false,
                        'courier_name' => $target['name'],
                        'rate' => 0,
                        'eta' => null,
                        'message' => 'Not Serviceable'
                    ];
                }
            }
        }

        // Auto Select Logic
        $serviceableCouriers = array_filter($couriers, function($c) {
            return isset($c['serviceable']) ? $c['serviceable'] : true;
        });

        if (empty($serviceableCouriers)) {
            return [
                'serviceable' => false,
                'courier_name' => null,
                'rate' => 0,
                'eta' => null,
                'message' => 'Not Serviceable'
            ];
        }

        usort($serviceableCouriers, function($a, $b) {
            if ($a['rate'] == $b['rate']) {
                return $a['eta_days'] <=> $b['eta_days'];
            }
            return $a['rate'] <=> $b['rate'];
        });

        $best = reset($serviceableCouriers);

        return [
            'serviceable' => true,
            'courier_name' => $best['name'],
            'rate' => $best['rate'],
            'eta' => $best['eta'],
            'message' => 'Serviceable'
        ];
    }

    public function createShipment(Request $request): JsonResponse
    {
        $request->validate([
            'order_ids' => ['required', 'array', 'min:1'],
            'order_ids.*' => ['integer', 'exists:orders,id'],
            'courier_selection' => ['required', 'string'],
        ]);

        $orderIds = $request->input('order_ids');
        $courierSelection = $request->input('courier_selection');
        $errors = [];
        $ordersToBook = [];

        // Validate each order
        foreach ($orderIds as $id) {
            $order = Order::find($id);
            if (!$order) {
                $errors[$id][] = 'Order not found';
                continue;
            }

            // Customer Name
            if (empty(trim($order->customer_name ?? ''))) {
                $errors[$id][] = 'Customer Name is required';
            }

            // Customer Phone
            $phone = trim($order->customer_phone ?? '');
            if (empty($phone)) {
                $errors[$id][] = 'Mobile number is required';
            }

            // Shipping Address
            if (empty(trim($order->shipping_address ?? ''))) {
                $errors[$id][] = 'Shipping Address is required';
            }

            // Pincode
            $pincode = trim($order->pincode ?? '');
            if (empty($pincode) || !preg_match('/^\d{6}$/', $pincode)) {
                $errors[$id][] = 'Valid 6-digit Pincode is required';
            }

            // Weight & Dimensions
            $length = floatval($order->length ?? 0);
            $width = floatval($order->width ?? 0);
            $height = floatval($order->height ?? 0);
            $weight = floatval($order->weight ?? 0);

            if ($length <= 0 || $width <= 0 || $height <= 0 || $weight <= 0) {
                $errors[$id][] = 'Weight and Dimensions must be greater than 0';
            }

            // Courier Serviceability
            if (empty($errors[$id])) {
                $rateResult = $this->calculateRateForOrder($length, $width, $height, $weight, $pincode, $courierSelection);
                if (!$rateResult['serviceable']) {
                    $errors[$id][] = 'Selected courier partner is not serviceable for this pincode';
                } else {
                    $ordersToBook[] = [
                        'order' => $order,
                        'courier_name' => $rateResult['courier_name'],
                        'rate' => $rateResult['rate'],
                        'pincode' => $pincode,
                        'length' => $length,
                        'width' => $width,
                        'height' => $height,
                        'weight' => $weight,
                    ];
                }
            }
        }

        if (!empty($errors)) {
            return response()->json([
                'success' => false,
                'errors' => $errors
            ], 422);
        }

        $results = [];

        // Save and Book Shipment
        $json = \App\Models\Setting::getValue('courier_partners', '[]');
        $partners = json_decode($json, true) ?: [];

        DB::transaction(function () use ($ordersToBook, $partners, &$results) {
            foreach ($ordersToBook as $booking) {
                $order = $booking['order'];
                $courier = $booking['courier_name'];
                $awb = null;
                $labelPdfContent = null;
                $awbResponse = null;

                Log::info("createShipment: Starting booking for Order ID: {$order->id}, Number: {$order->order_number}, Courier: {$courier}");

                // Resolve the partner config for this specific courier selection
                $targetPartner = null;
                if ($courier !== 'auto') {
                    $cleanCourier = strtolower(str_replace(' ', '', $courier));
                    $targetPartner = collect($partners)->first(function ($p) use ($cleanCourier) {
                        $cleanName = strtolower(str_replace(' ', '', $p['name'] ?? ''));
                        return stripos($cleanName, $cleanCourier) !== false || stripos($cleanCourier, $cleanName) !== false;
                    });
                }

                $activePartner = null;
                if ($targetPartner) {
                    $env = $targetPartner['active_environment'] ?? 'production';
                    $envConfig = $targetPartner[$env] ?? $targetPartner['production'] ?? [];
                    $activePartner = array_merge($targetPartner, $envConfig, [
                        'id'   => $targetPartner['id'] ?? '',
                        'name' => $targetPartner['name'] ?? '',
                    ]);
                }

                // ── Book via Blue Dart API ─────────────────────────────────
                if ($activePartner && (stripos($activePartner['name'], 'blue') !== false || stripos($activePartner['name'], 'dart') !== false)) {
                    Log::info("createShipment: Booking via Blue Dart API for Order ID: {$order->id}");
                    $warehouse    = \App\Models\Warehouse::where('warehouse_id', $activePartner['warehouse_id'] ?? null)->first();
                    $bookResult   = $this->blueDart->generateWaybill($activePartner, $booking, $order, $warehouse);
                    if (!$bookResult['success']) {
                        Log::error("createShipment: Blue Dart booking failed for Order ID {$order->id}: " . $bookResult['message']);
                        throw new \RuntimeException($bookResult['message']);
                    }
                    $awb             = $bookResult['awb'];
                    $labelPdfContent = $bookResult['label_pdf_content'] ?? null;
                    $awbResponse     = $bookResult['raw_response']      ?? [];
                    Log::info("createShipment: Blue Dart booked successfully for Order ID: {$order->id}, AWB: {$awb}");
                }

                // ── Book via Shipmozo API ──────────────────────────────────
                if (!$awb) {
                    $shipmozoPartner = collect($partners)->first(fn($p) => stripos($p['name'] ?? '', 'shipmozo') !== false);
                    if ($shipmozoPartner) {
                        Log::info("createShipment: Booking via Shipmozo API for Order ID: {$order->id}");
                        $env = $shipmozoPartner['active_environment'] ?? 'production';
                        $envConfig = $shipmozoPartner[$env] ?? $shipmozoPartner['production'] ?? [];
                        $activePartner = array_merge($shipmozoPartner, $envConfig, [
                            'id'   => $shipmozoPartner['id'] ?? '',
                            'name' => $shipmozoPartner['name'] ?? '',
                        ]);

                        $bookResult = $this->shipmozo->generateWaybill($activePartner, $booking, $order);
                        if (!$bookResult['success']) {
                            Log::error("createShipment: Shipmozo booking failed for Order ID {$order->id}: " . $bookResult['message']);
                            throw new \RuntimeException($bookResult['message']);
                        }
                        $awb         = $bookResult['awb'];
                        $awbResponse = $bookResult['raw_response'] ?? [];
                        Log::info("createShipment: Shipmozo booked successfully for Order ID: {$order->id}, AWB: {$awb}");
                    }
                }

                // For non-Blue Dart couriers — AWB is assigned later by courier or if booking API failed
                if (!$awb) {
                    $awb = 'PENDING-' . strtoupper(substr(preg_replace('/\s+/', '', $courier), 0, 4)) . '-' . mt_rand(100000, 999999);
                    Log::info("createShipment: Assigned pending/fallback tracking AWB: {$awb} for Order ID: {$order->id}");
                }

                // Update Order details
                $order->update([
                    'courier_name'    => $courier,
                    'shipment_status' => 'booked',
                    'length'          => $booking['length'],
                    'width'           => $booking['width'],
                    'height'          => $booking['height'],
                    'weight'          => $booking['weight'],
                    'pincode'         => $booking['pincode'],
                ]);

                // Create ShipmentLog — store full AWB response in DB
                ShipmentLog::create([
                    'order_id'        => $order->id,
                    'shipment_status' => 'booked',
                    'tracking_number' => $awb,
                    'courier_name'    => $courier,
                    'remarks'         => 'Shipment booked.',
                    'pickup_date'     => now()->toDateString(),
                    'awb_response'    => $awbResponse ?? null,
                    'metadata'        => [
                        'pincode'    => $booking['pincode'],
                        'rate'       => $booking['rate'],
                        'dimensions' => [
                            'length' => $booking['length'],
                            'width'  => $booking['width'],
                            'height' => $booking['height'],
                        ],
                        'weight'     => $booking['weight'],
                        'booked_by'  => auth()->id(),
                    ],
                ]);

                // Generate Shipping Label PDF
                $this->documents->generateLabel($order, $labelPdfContent);

                $results[] = [
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'tracking_number' => $awb,
                    'courier_name' => $courier,
                    'label_ready' => true,
                    'tracking_url' => $order->tracking_url,
                ];
            }
        });

        return response()->json([
            'success' => true,
            'results' => $results
        ]);
    }

    public function cancelShipment(Request $request): JsonResponse
    {
        $request->validate([
            'order_id' => ['required', 'integer', 'exists:orders,id'],
            'reason'   => ['nullable', 'string', 'max:255'],
        ]);

        $orderId = $request->input('order_id');
        $reason  = $request->input('reason', 'Cancelled by merchant');
        $order   = Order::find($orderId);

        if ($order->shipment_status !== 'booked') {
            return response()->json([
                'success' => false,
                'message' => 'Only booked orders can be cancelled.'
            ], 422);
        }

        // ── Blue Dart: call Cancel Waybill API ────────────────────────────
        $apiCancelResult = null;
        $latestLog       = $order->latest_shipment_log;
        $awbToCancel     = $latestLog?->tracking_number;

        if ($awbToCancel && $latestLog?->courier_name && stripos($latestLog->courier_name, 'blue') !== false) {
            $json          = \App\Models\Setting::getValue('courier_partners', '[]');
            $partners      = json_decode($json, true) ?: [];
            $activePartner = collect($partners)->firstWhere('is_active', true);

            if ($activePartner) {
                $apiCancelResult = $this->blueDart->cancelWaybill($activePartner, $awbToCancel, $reason);
            }
        }

        DB::transaction(function () use ($order, $reason, $apiCancelResult, $awbToCancel) {
            $order->update([
                'shipment_status' => 'cancelled',
                'printing_status' => 'cancelled',
            ]);

            ShipmentLog::create([
                'order_id'        => $order->id,
                'shipment_status' => 'cancelled',
                'tracking_number' => $awbToCancel ?? '',
                'courier_name'    => $order->courier_name,
                'cancel_reason'   => $reason,
                'remarks'         => 'Shipment cancelled. ' . ($apiCancelResult ? 'Blue Dart API: ' . ($apiCancelResult['message'] ?? '') : ''),
                'awb_response'    => $apiCancelResult['raw_response'] ?? null,
                'metadata'        => ['cancelled_by' => auth()->id()],
            ]);
        });

        $message = 'Shipment booking cancelled successfully.';
        if ($apiCancelResult && !$apiCancelResult['success']) {
            $message .= ' Note: Blue Dart API cancellation returned: ' . $apiCancelResult['message'];
        }

        return response()->json([
            'success' => true,
            'message' => $message,
        ]);
    }

    public function trackShipment(Request $request): JsonResponse
    {
        $request->validate([
            'awb'      => ['required', 'string'],
            'order_id' => ['nullable', 'integer', 'exists:orders,id'],
        ]);

        $awb   = trim($request->input('awb'));
        $order = $request->input('order_id') ? Order::find($request->input('order_id')) : null;

        // Resolve the active Blue Dart partner
        $json          = \App\Models\Setting::getValue('courier_partners', '[]');
        $partners      = json_decode($json, true) ?: [];
        $activePartner = collect($partners)->firstWhere('is_active', true);

        if (!$activePartner || stripos($activePartner['name'] ?? '', 'blue') === false) {
            return response()->json([
                'success' => false,
                'message' => 'Blue Dart is not the active courier partner. Tracking only available for Blue Dart.',
            ], 422);
        }

        $result = $this->blueDart->trackShipment($activePartner, $awb);

        return response()->json($result);
    }

    public function bulkShipmentForm(Request $request): \Illuminate\View\View
    {
        $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:orders,id'],
        ]);

        $ids = $request->input('ids');
        $orders = Order::query()->with(['project'])->whereIn('id', $ids)->whereIn('shipment_status', ['not_booked', 'cancelled'])->get();
        $from = $request->input('from', 'orders');

        return view('shipments.bulk_create', [
            'orders' => $orders,
            'from' => $from,
        ]);
    }

    public function checkAllRates(Request $request): JsonResponse
    {
        $request->validate([
            'orders' => ['required', 'array'],
            'orders.*.id' => ['required', 'integer'],
            'orders.*.length' => ['required', 'numeric'],
            'orders.*.width' => ['required', 'numeric'],
            'orders.*.height' => ['required', 'numeric'],
            'orders.*.weight' => ['required', 'numeric'],
            'orders.*.pincode' => ['required', 'string'],
        ]);

        $orders = $request->input('orders');
        $results = [];

        // Resolve default warehouse pickup pincode for the user
        $warehouseCode = auth()->user()->warehouse ?? null;
        $pickupPincode = 412201; // default fallback
        if ($warehouseCode) {
            $wh = \App\Models\Warehouse::where('warehouse_id', $warehouseCode)->first();
            if ($wh) {
                $pickupPincode = (int)$wh->pincode;
            }
        }

        // Resolve partner configurations once
        $json = \App\Models\Setting::getValue('courier_partners', '[]');
        $partners = json_decode($json, true) ?: [];

        // 1. Shipmozo Configuration
        $rawShipmozoPartner = collect($partners)->first(function ($p) {
            return stripos($p['name'] ?? '', 'shipmozo') !== false;
        });
        $shipmozoPartner = null;
        if ($rawShipmozoPartner) {
            $env = $rawShipmozoPartner['active_environment'] ?? 'production';
            $envConfig = $rawShipmozoPartner[$env] ?? $rawShipmozoPartner['production'] ?? [];
            $shipmozoPartner = array_merge($rawShipmozoPartner, $envConfig, [
                'id'   => $rawShipmozoPartner['id'] ?? '',
                'name' => $rawShipmozoPartner['name'] ?? '',
            ]);
        }

        // 2. Blue Dart Configuration
        $rawBlueDartPartner = collect($partners)->first(function ($p) {
            return stripos($p['name'] ?? '', 'blue') !== false || stripos($p['name'] ?? '', 'dart') !== false;
        });
        $blueDartPartner = null;
        if ($rawBlueDartPartner) {
            $env = $rawBlueDartPartner['active_environment'] ?? 'production';
            $envConfig = $rawBlueDartPartner[$env] ?? $rawBlueDartPartner['production'] ?? [];
            $blueDartPartner = array_merge($rawBlueDartPartner, $envConfig, [
                'id'   => $rawBlueDartPartner['id'] ?? '',
                'name' => $rawBlueDartPartner['name'] ?? '',
            ]);
        }

        Log::info("checkAllRates: Starting rates check for " . count($orders) . " orders. Pickup Pincode: " . $pickupPincode);

        foreach ($orders as $o) {
            $orderId = (int)$o['id'];
            $length = floatval($o['length']);
            $width = floatval($o['width']);
            $height = floatval($o['height']);
            $weight = floatval($o['weight']);
            $pincode = trim($o['pincode']);

            Log::info("checkAllRates: Processing Order ID: {$orderId}, Pincode: {$pincode}, Weight: {$weight}g, Dimensions: {$length}x{$width}x{$height}");

            if ($length <= 0 || $width <= 0 || $height <= 0 || $weight <= 0 || !preg_match('/^\d{6}$/', $pincode)) {
                Log::warning("checkAllRates: Skipping invalid inputs for Order ID {$orderId}");
                $results[$orderId] = [];
                continue;
            }

            $orderCouriers = [];

            // Query live Blue Dart if configured
            if ($blueDartPartner && !empty($blueDartPartner['public_key'])) {
                try {
                    $weightGrams = $weight * 1000;
                    $cacheKey = 'rate_bluedart_' . md5("{$pickupPincode}_{$pincode}_{$weightGrams}_{$length}_{$width}_{$height}");

                    [$isServiceable, $transitInfo] = Cache::remember($cacheKey, 120, function () use ($blueDartPartner, $pincode, $pickupPincode) {
                        $serviceable = $this->blueDart->checkServiceability($blueDartPartner, $pincode, 'E', '', '');
                        Log::info('checkAllRates Blue Dart Serviceable: ', ['serviceable' => $serviceable]);
                        $transit = null;
                        if ($serviceable) {
                            $transit = $this->blueDart->getTransitTime(
                                $blueDartPartner,
                                (string)$pickupPincode,
                                $pincode,
                                'E',   // Surface
                                ''    // Prepaid
                            );
                        }
                        Log::info('checkAllRates Blue Dart Transit: ', ['transit' => $transit]);
                        return [$serviceable, $transit];
                    });

                    $originState = '';
                    $wh = \App\Models\Warehouse::where('pincode', $pickupPincode)->first();
                    if ($wh) {
                        $originState = $wh->state ?? '';
                    }

                    $destState = \App\Models\Order::getStateFromPincode($pincode);

                    $rateDetails = $this->blueDart->calculateRate(
                        $blueDartPartner,
                        (string)$pickupPincode,
                        $pincode,
                        $weightGrams,
                        $length,
                        $width,
                        $height,
                        false, // isCod
                        0.0, // orderAmount
                        false, // isRvp
                        $originState,
                        $destState
                    );

                    $etaStr = null;
                    $etaDays = 3;
                    if ($isServiceable && $transitInfo) {
                        $rawDelivery = $transitInfo['expected_delivery'] ?? '3 Days';
                        if (preg_match('/^\d+$/', $rawDelivery)) {
                            $etaDays = (int)$rawDelivery;
                        } elseif (preg_match('/(\d+)\s*days?/i', $rawDelivery, $matches)) {
                            $etaDays = (int)$matches[1];
                        } else {
                            try {
                                $expectedDate = \Carbon\Carbon::parse($rawDelivery);
                                $today = \Carbon\Carbon::today();
                                $etaDays = (int)max(1, $today->diffInDays($expectedDate));
                            } catch (\Throwable $e) {
                                $etaDays = 3;
                            }
                        }
                        $etaStr = "ETA {$etaDays} Days";
                    }

                    $orderCouriers[] = [
                        'name' => 'Blue Dart',
                        'partner' => 'Blue Dart',
                        'serviceable' => $isServiceable,
                        'rate' => $isServiceable ? round(floatval($rateDetails['rate'] ?? 0), 2) : 0,
                        'eta' => $isServiceable ? $etaStr : null,
                        'eta_days' => $etaDays,
                    ];
                } catch (\Throwable $e) {
                    Log::error("checkAllRates: Blue Dart rate error for Order ID {$orderId}: " . $e->getMessage());
                }
            }

            // Query live Shipmozo if configured
            if ($shipmozoPartner && !empty($shipmozoPartner['public_key'])) {
                try {
                    $weightGrams = $weight * 1000;
                    Log::info("checkAllRates: Querying live rates from Shipmozo for Order ID {$orderId}");
                    $apiCouriers = $this->shipmozo->fetchRates($shipmozoPartner, $pickupPincode, (int)$pincode, $weightGrams, $length, $width, $height);
                    if (!empty($apiCouriers)) {
                        Log::info("checkAllRates: Successfully retrieved " . count($apiCouriers) . " couriers from Shipmozo API for Order ID {$orderId}");
                        foreach ($apiCouriers as $apiCourier) {
                            $orderCouriers[] = [
                                'name' => $apiCourier['name'] ?? 'Unknown Courier',
                                'partner' => 'Shipmozo',
                                'serviceable' => $apiCourier['serviceable'] ?? true,
                                'rate' => round(floatval($apiCourier['rate'] ?? 0), 2),
                                'eta' => $apiCourier['eta'] ?? '—',
                                'eta_days' => $apiCourier['eta_days'] ?? 3,
                            ];
                        }
                    }
                } catch (\Throwable $e) {
                    Log::error("checkAllRates: Shipmozo rate error for Order ID {$orderId}: " . $e->getMessage());
                }
            }

            // Fallback if no live rates were resolved
            if (empty($orderCouriers)) {
                Log::info("checkAllRates: No serviceable options from API for Order ID {$orderId}. Using local fallback calculations.");
                $firstDigit = $pincode[0];
                $isOdd = ((int)$firstDigit % 2 !== 0);
                $weightKg = $weight / 1000;
                $volumetricWeight = ($length * $width * $height * 7) / 27000; // Blue Dart formula
                $chargeableWeight = max($weightKg, $volumetricWeight);

                $calcRate = function($baseCost, $additionalCost) use ($chargeableWeight) {
                    if ($chargeableWeight <= 0.5) {
                        return $baseCost;
                    }
                    $extraHalfKgs = ceil(($chargeableWeight - 0.5) / 0.5);
                    return $baseCost + ($extraHalfKgs * $additionalCost);
                };

                $orderCouriers = [
                    [
                        'name' => 'Blue Dart',
                        'partner' => 'Blue Dart',
                        'serviceable' => !$isOdd,
                        'rate' => $calcRate(20.00, 12.00),
                        'eta' => '3 days',
                        'eta_days' => 3
                    ],
                    [
                        'name' => 'Shipmozo',
                        'partner' => 'Shipmozo',
                        'serviceable' => in_array($firstDigit, ['3', '4', '5'], true),
                        'rate' => $calcRate(23.66, 12.00),
                        'eta' => '3 days',
                        'eta_days' => 3
                    ]
                ];
            }

            $results[$orderId] = $orderCouriers;
        }

        Log::info("checkAllRates: Completed rates check for " . count($orders) . " orders.");
        return response()->json($results);
    }

    public function bulkCreateShipments(Request $request): JsonResponse
    {
        $request->validate([
            'shipments' => ['required', 'array', 'min:1'],
            'shipments.*.order_id' => ['required', 'integer', 'exists:orders,id'],
            'shipments.*.courier_name' => ['required', 'string'],
            'shipments.*.length' => ['required', 'numeric', 'min:0.01'],
            'shipments.*.width' => ['required', 'numeric', 'min:0.01'],
            'shipments.*.height' => ['required', 'numeric', 'min:0.01'],
            'shipments.*.weight' => ['required', 'numeric', 'min:0.01'],
        ]);

        $shipmentsData = $request->input('shipments');
        $errors = [];
        $ordersToBook = [];

        foreach ($shipmentsData as $idx => $data) {
            $id = $data['order_id'];
            $order = Order::find($id);

            if (!$order) {
                $errors[$id][] = 'Order not found';
                continue;
            }

            if ($order->shipment_status === 'booked') {
                $errors[$id][] = 'Order is already booked';
                continue;
            }

            // Customer Name
            if (empty(trim($order->customer_name ?? ''))) {
                $errors[$id][] = 'Customer Name is required';
            }

            // Customer Phone
            if (empty(trim($order->customer_phone ?? ''))) {
                $errors[$id][] = 'Mobile number is required';
            }

            // Shipping Address
            if (empty(trim($order->shipping_address ?? ''))) {
                $errors[$id][] = 'Shipping Address is required';
            }

            // Pincode
            $pincode = trim($order->pincode ?? '');
            if (empty($pincode) || !preg_match('/^\d{6}$/', $pincode)) {
                $errors[$id][] = 'Valid 6-digit Pincode is required';
            }

            if (empty($errors[$id])) {
                $ordersToBook[] = [
                    'order' => $order,
                    'courier_name' => $data['courier_name'],
                    'length' => floatval($data['length']),
                    'width' => floatval($data['width']),
                    'height' => floatval($data['height']),
                    'weight' => floatval($data['weight']),
                    'pincode' => $pincode,
                ];
            }
        }

        if (!empty($errors)) {
            return response()->json([
                'success' => false,
                'errors' => $errors
            ], 422);
        }

        $results = [];

        $json = \App\Models\Setting::getValue('courier_partners', '[]');
        $partners = json_decode($json, true) ?: [];

        DB::transaction(function () use ($ordersToBook, $partners, &$results) {
            foreach ($ordersToBook as $booking) {
                $order = $booking['order'];
                $courier = $booking['courier_name'];
                $awb = null;
                $labelPdfContent = null;

                // Resolve the partner config for this specific courier selection
                $targetPartner = null;
                if ($courier !== 'auto') {
                    $cleanCourier = strtolower(str_replace(' ', '', $courier));
                    $targetPartner = collect($partners)->first(function ($p) use ($cleanCourier) {
                        $cleanName = strtolower(str_replace(' ', '', $p['name'] ?? ''));
                        return stripos($cleanName, $cleanCourier) !== false || stripos($cleanCourier, $cleanName) !== false;
                    });
                }

                $activePartner = null;
                if ($targetPartner) {
                    $env = $targetPartner['active_environment'] ?? 'production';
                    $envConfig = $targetPartner[$env] ?? $targetPartner['production'] ?? [];
                    $activePartner = array_merge($targetPartner, $envConfig, [
                        'id'   => $targetPartner['id'] ?? '',
                        'name' => $targetPartner['name'] ?? '',
                    ]);
                }

                Log::info("bulkCreateShipments: Starting booking for Order ID: {$order->id}, Courier: {$courier}");

                // ── Book via Blue Dart API ─────────────────────────────────
                if ($activePartner && (stripos($activePartner['name'], 'blue') !== false || stripos($activePartner['name'], 'dart') !== false)) {
                    Log::info("bulkCreateShipments: Booking via Blue Dart API for Order ID: {$order->id}");
                    $warehouse    = \App\Models\Warehouse::where('warehouse_id', $activePartner['warehouse_id'] ?? null)->first();
                    $bookResult   = $this->blueDart->generateWaybill($activePartner, $booking, $order, $warehouse);
                    if (!$bookResult['success']) {
                        Log::error("bulkCreateShipments: Blue Dart booking failed for Order ID {$order->id}: " . $bookResult['message']);
                        throw new \RuntimeException($bookResult['message']);
                    }
                    $awb             = $bookResult['awb'];
                    $labelPdfContent = $bookResult['label_pdf_content'] ?? null;
                    $awbResponse     = $bookResult['raw_response']      ?? [];
                    Log::info("bulkCreateShipments: Blue Dart booked successfully for Order ID: {$order->id}, AWB: {$awb}");
                }

                // ── Book via Shipmozo API ──────────────────────────────────
                if (!$awb) {
                    $shipmozoPartner = collect($partners)->first(fn($p) => stripos($p['name'] ?? '', 'shipmozo') !== false);
                    if ($shipmozoPartner) {
                        Log::info("bulkCreateShipments: Booking via Shipmozo API for Order ID: {$order->id}");
                        $env = $shipmozoPartner['active_environment'] ?? 'production';
                        $envConfig = $shipmozoPartner[$env] ?? $shipmozoPartner['production'] ?? [];
                        $activePartner = array_merge($shipmozoPartner, $envConfig, [
                            'id'   => $shipmozoPartner['id'] ?? '',
                            'name' => $shipmozoPartner['name'] ?? '',
                        ]);

                        $bookResult = $this->shipmozo->generateWaybill($activePartner, $booking, $order);
                        if (!$bookResult['success']) {
                            Log::error("bulkCreateShipments: Shipmozo booking failed for Order ID {$order->id}: " . $bookResult['message']);
                            throw new \RuntimeException($bookResult['message']);
                        }
                        $awb         = $bookResult['awb'];
                        $awbResponse = $bookResult['raw_response'] ?? [];
                        Log::info("bulkCreateShipments: Shipmozo booked successfully for Order ID: {$order->id}, AWB: {$awb}");
                    }
                }

                // Fallback for non-integrated couriers — AWB assigned later by courier
                if (!$awb) {
                    $awb = 'PENDING-' . strtoupper(substr(preg_replace('/\s+/', '', $courier), 0, 4)) . '-' . mt_rand(100000, 999999);
                    Log::info("bulkCreateShipments: Assigned pending/fallback tracking AWB: {$awb} for Order ID: {$order->id}");
                }

                // Update Order details
                $order->update([
                    'courier_name'    => $courier,
                    'shipment_status' => 'booked',
                    'length'          => $booking['length'],
                    'width'           => $booking['width'],
                    'height'          => $booking['height'],
                    'weight'          => $booking['weight'],
                    'pincode'         => $booking['pincode'],
                ]);

                // Create ShipmentLog — store full AWB response in DB
                \App\Models\ShipmentLog::create([
                    'order_id'        => $order->id,
                    'shipment_status' => 'booked',
                    'tracking_number' => $awb,
                    'courier_name'    => $courier,
                    'pickup_date'     => now()->toDateString(),
                    'awb_response'    => $awbResponse ?? null,
                    'remarks'         => 'Shipment booked via Bulk Shipment.',
                    'metadata'        => [
                        'pincode'    => $booking['pincode'],
                        'dimensions' => [
                            'length' => $booking['length'],
                            'width'  => $booking['width'],
                            'height' => $booking['height'],
                        ],
                        'weight'    => $booking['weight'],
                        'booked_by' => auth()->id(),
                    ],
                ]);

                // Generate Shipping Label PDF
                $this->documents->generateLabel($order, $labelPdfContent);

                $results[] = [
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'tracking_number' => $awb,
                    'courier_name' => $courier,
                    'label_ready' => true,
                    'tracking_url' => $order->tracking_url,
                ];
            }
        });

        return response()->json([
            'success' => true,
            'results' => $results
        ]);
    }

    public function syncTrackingStatus(
        Request $request,
        \App\Services\Contracts\ShipmentServiceInterface $packaging
    ): JsonResponse {
        $request->validate([
            'order_id'    => ['nullable', 'integer', 'exists:orders,id'],
            'order_ids'   => ['nullable', 'array'],
            'order_ids.*' => ['integer', 'exists:orders,id'],
        ]);

        $orderId = $request->input('order_id');
        $orderIds = $request->input('order_ids');

        if ($orderId) {
            $order = Order::findOrFail($orderId);
            $newStatus = $packaging->syncTrackingStatus($order);
            return response()->json([
                'success' => true,
                'results' => [
                    [
                        'order_id'     => $order->id,
                        'order_number' => $order->order_number,
                        'status'       => $newStatus,
                    ]
                ]
            ]);
        }

        if ($orderIds) {
            $results = [];
            $orders = Order::whereIn('id', $orderIds)->get();
            foreach ($orders as $order) {
                $newStatus = $packaging->syncTrackingStatus($order);
                $results[] = [
                    'order_id'     => $order->id,
                    'order_number' => $order->order_number,
                    'status'       => $newStatus,
                ];
            }
            return response()->json([
                'success' => true,
                'results' => $results,
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Please provide either order_id or order_ids.',
        ], 422);
    }
}
