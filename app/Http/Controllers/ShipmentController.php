<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\MarutiAwb;
use App\Models\Order;
use App\Models\Project;
use App\Models\Setting;
use App\Models\ShipmentLog;
use App\Models\Warehouse;
use App\Services\BlueDartService;
use App\Services\Contracts\DocumentServiceInterface;
use App\Services\Contracts\ShipmentServiceInterface;
use App\Services\ShipmozoService;
use App\Services\ShreeMarutiService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final class ShipmentController extends Controller
{
    public function __construct(
        private readonly DocumentServiceInterface $documents,
        private readonly BlueDartService $blueDart,
        private readonly ShipmozoService $shipmozo,
        private readonly ShreeMarutiService $shreeMaruti,
    ) {}

    public function index(): RedirectResponse
    {
        return redirect()->route('orders.index');
    }

    // ── Create Shipment Modal: Order + Items data ─────────────────────
    public function getShipmentFormData(Order $order): JsonResponse
    {
        if ($order->rto_decision === 'closed') {
            return response()->json(['error' => 'Order shipment has been discarded / closed.'], 422);
        }

        $order->load(['items', 'project']);
        $resolvedBooking = $order->resolveBookingItemsAndPackSize();

        return response()->json([
            'id' => $order->id,
            'order_number' => $order->order_number,
            'customer_name' => $order->customer_name,
            'customer_phone' => $order->customer_phone,
            'shipping_address' => $order->formatted_shipping_address ?: $order->shipping_address,
            'address_line1' => $order->address_line1,
            'address_line2' => $order->address_line2,
            'landmark' => $order->landmark,
            'city' => $order->extracted_city,
            'pincode' => $order->extracted_pincode ?? $order->pincode,
            'amount' => floatval($resolvedBooking['amount']),
            'box_pack_size' => $resolvedBooking['box_pack_size'],
            'length' => floatval($order->length ?? 0),
            'width' => floatval($order->width ?? 0),
            'height' => floatval($order->height ?? 0),
            'weight' => floatval($order->weight ?? 0),
            'items' => $resolvedBooking['items'],
        ]);
    }

    // ── Create Shipment Modal: Live rate checker (all configured partners) ─
    public function checkRatesSample(Request $request): JsonResponse
    {
        $request->validate([
            'pincode' => ['required', 'digits:6'],
            'weight' => ['required', 'numeric', 'min:1'],
            'length' => ['required', 'numeric', 'min:1'],
            'width' => ['required', 'numeric', 'min:1'],
            'height' => ['required', 'numeric', 'min:1'],
            'warehouse' => ['required', 'string'],
        ]);

        $pincode = $request->input('pincode');
        $weight = floatval($request->input('weight'));   // grams
        $length = floatval($request->input('length'));
        $width = floatval($request->input('width'));
        $height = floatval($request->input('height'));
        $warehouseCode = $request->input('warehouse');
        $orderAmount = floatval($request->input('amount') ?? $request->input('order_amount') ?? 1000);

        $weightKg = $weight / 1000;
        $volumetricWeight = ($length * $width * $height * 7) / 27000; // Blue Dart formula
        $chargeableWeight = max($weightKg, $volumetricWeight);
        $standardVolumetricWeight = ($length * $width * $height) / 5000;
        $standardChargeableWeight = max($weightKg, $standardVolumetricWeight);

        // Resolve pickup pincode from warehouse
        $pickupPincode = 412201;
        $originState = '';
        if ($warehouseCode) {
            $wh = Warehouse::where('warehouse_id', $warehouseCode)->first();
            if ($wh) {
                $pickupPincode = (int) ($wh->pincode ?? $wh->address_pincode ?? 412201);
                $originState = $wh->state ?? '';
            }
        }
        if (config('app.debug')) {
            Log::info('Pickup Pincode: ', ['pincode' => $pickupPincode]);
        }

        // Load all configured partners
        $json = Setting::getValue('courier_partners', '[]');
        $partners = json_decode($json, true) ?: [];

        $couriers = [];

        foreach ($partners as $partner) {
            $name = $partner['name'] ?? '';

            // Resolve active environment credentials
            $env = $partner['active_environment'] ?? config('app.courier_default_env', 'production');
            $envConfig = $partner[$env] ?? $partner['production'] ?? [];

            // Build a flat partner array with credentials for this environment
            $flat = array_merge($partner, $envConfig, [
                'id' => $partner['id'] ?? '',
                'name' => $name,
            ]);

            // ── Shipmozo ────────────────────────────────────────────────
            if (stripos($name, 'shipmozo') !== false) {
                $baseUrl = rtrim($envConfig['api_base_url'] ?? '', '/');
                $publicKey = $envConfig['public_key'] ?? '';
                $privateKey = $envConfig['private_key'] ?? '';

                if (empty($baseUrl) || empty($publicKey)) {
                    continue; // not configured
                }

                $cacheKey = 'rate_shipmozo_'.md5("{$pickupPincode}_{$pincode}_{$weight}_{$length}_{$width}_{$height}");

                $shipmozoRates = Cache::remember($cacheKey, 120, function () use ($flat, $pickupPincode, $pincode, $weight, $length, $width, $height, $orderAmount) {
                    return $this->shipmozo->fetchRates($flat, $pickupPincode, (int) $pincode, $weight, $length, $width, $height, $orderAmount);
                });

                foreach ($shipmozoRates as $item) {
                    $couriers[] = [
                        'courier' => $item['name'] ?? $name,
                        'service' => 'Shipmozo',
                        'serviceable' => $item['serviceable'] ?? true,
                        'eta' => 'ETA '.($item['eta'] ?? '—'),
                        'rate' => round(floatval($item['rate'] ?? 0), 2),
                        'note' => null,
                        'source' => 'api',
                        'partner' => 'Shipmozo',
                    ];
                }
            }

            // ── Blue Dart ─────────────────────────────────────────────────
            elseif (stripos($name, 'blue') !== false || stripos($name, 'dart') !== false) {
                if (! ($flat['is_active'] ?? true)) {
                    continue;
                }

                $cacheKey = 'rate_bluedart_'.md5("{$pickupPincode}_{$pincode}_{$weight}_{$length}_{$width}_{$height}");

                [$isServiceable, $transitInfo, $rateDetails, $etaStr] = Cache::remember($cacheKey, 120, function () use ($flat, $pincode, $pickupPincode, $weight, $length, $width, $height, $originState) {
                    $destState = Order::getStateFromPincode((string) $pincode);
                    $resolvedOriginState = $originState ?: Order::getStateFromPincode((string) $pickupPincode);

                    $rateDetails = $this->blueDart->calculateRate(
                        $flat,
                        (string) $pickupPincode,
                        (string) $pincode,
                        $weight, // grams
                        $length,
                        $width,
                        $height,
                        false, // isCod
                        0.0,   // orderAmount
                        false, // isRvp
                        $resolvedOriginState,
                        $destState
                    );

                    $serviceable = $rateDetails['serviceable'] ?? true;
                    $bdZone = $rateDetails['zone'] ?? 1;
                    $etaDays = match ($bdZone) {
                        1 => 2,
                        2 => 3,
                        3 => 4,
                        4 => 5,
                        5 => 7,
                        default => 3
                    };
                    $etaStr = "ETA {$etaDays} Days";
                    $transit = null;

                    try {
                        if (! empty($flat['public_key']) || ! empty($flat['password'])) {
                            $liveServiceable = $this->blueDart->checkServiceability($flat, $pincode, 'E', '', '');
                            if ($liveServiceable) {
                                $transit = $this->blueDart->getTransitTime(
                                    $flat,
                                    (string) $pickupPincode,
                                    $pincode,
                                    'E',   // Surface
                                    ''    // Prepaid
                                );
                                if ($transit && ! empty($transit['expected_delivery'])) {
                                    $rawDelivery = $transit['expected_delivery'];
                                    if (preg_match('/^\d+$/', $rawDelivery)) {
                                        $etaDays = (int) $rawDelivery;
                                    } elseif (preg_match('/(\d+)\s*days?/i', $rawDelivery, $matches)) {
                                        $etaDays = (int) $matches[1];
                                    } else {
                                        try {
                                            $expectedDate = Carbon::parse($rawDelivery);
                                            $today = Carbon::today();
                                            $etaDays = (int) max(1, $today->diffInDays($expectedDate));
                                        } catch (\Throwable $e) {
                                            // keep zone etaDays
                                        }
                                    }
                                    $etaStr = "ETA {$etaDays} Days";
                                }
                            }
                        }
                    } catch (\Throwable $e) {
                        Log::info('getRateSuggestions Blue Dart live transit query fallback: '.$e->getMessage());
                    }

                    return [$serviceable, $transit, $rateDetails, $etaStr];
                });

                $couriers[] = [
                    'courier' => 'Blue Dart',
                    'service' => 'Surface',
                    'serviceable' => $isServiceable,
                    'eta' => $etaStr,
                    'rate' => $isServiceable ? floatval($rateDetails['rate'] ?? 0) : 0,
                    'note' => $isServiceable ? null : 'Pincode not serviceable by Blue Dart.',
                    'source' => 'api',
                    'partner' => 'Blue Dart',
                    'transit' => $transitInfo,
                ];
            }

            // ── Shree Maruti ───────────────────────────────────────────────
            elseif (stripos($name, 'maruti') !== false || stripos($name, 'shree') !== false) {
                $cacheKey = 'rate_shreemaruti_'.md5("{$pickupPincode}_{$pincode}_{$weight}_{$length}_{$width}_{$height}");

                $marutiRate = Cache::remember($cacheKey, 120, function () use ($flat, $pickupPincode, $pincode, $weight, $length, $width, $height) {
                    $authRes = $this->shreeMaruti->authenticate($flat);
                    if (! $authRes['success'] || empty($authRes['token'])) {
                        return ['serviceable' => false, 'rate' => 0];
                    }
                    $rateRes = $this->shreeMaruti->calculateRate($flat, $authRes['token'], [
                        'from_pincode' => $pickupPincode,
                        'to_pincode' => $pincode,
                        'weight_grams' => $weight,
                        'length' => $length,
                        'width' => $width,
                        'height' => $height,
                    ]);
                    $isServ = $rateRes['success'];
                    $rateVal = floatval($rateRes['rate'] ?? 0);

                    return ['serviceable' => $isServ, 'rate' => $isServ ? $rateVal : 0];
                });

                $couriers[] = [
                    'courier' => 'Shree Maruti',
                    'service' => 'Standard',
                    'serviceable' => $marutiRate['serviceable'],
                    'eta' => 'Not Available',
                    'rate' => round(floatval($marutiRate['rate']), 2),
                    'note' => $marutiRate['serviceable'] ? null : 'Not serviceable by Shree Maruti',
                    'source' => 'api',
                    'partner' => 'Shree Maruti',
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
            'couriers' => $couriers,
            'chargeable_weight' => round($chargeableWeight, 2),
            'volumetric_weight' => round($volumetricWeight, 2),
            'standard_chargeable_weight' => round($standardChargeableWeight, 2),
            'standard_volumetric_weight' => round($standardVolumetricWeight, 2),
            'actual_weight_kg' => round($weightKg, 2),
        ]);
    }

    public function getBookedOrders(Request $request): JsonResponse
    {
        $projectId = $request->input('project_id');
        $search = trim((string) $request->input('search'));

        if (! $projectId && $search === '') {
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
            $query->where('order_number', 'like', '%'.$search.'%');
        }

        $orders = $query->orderBy('updated_at', 'desc')
            ->get()
            ->map(function ($order) {
                // Get latest shipment log for tracking number
                $latestLog = $order->shipmentLogs()->latest()->first();

                return [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'customer_name' => $order->customer_name,
                    'customer_phone' => $order->customer_phone,
                    'shipping_address' => $order->formatted_shipping_address ?: $order->shipping_address,
                    'address_line1' => $order->address_line1,
                    'address_line2' => $order->address_line2,
                    'landmark' => $order->landmark,
                    'city' => $order->extracted_city,
                    'pincode' => $order->extracted_pincode ?? $order->pincode,
                    'length' => floatval($order->length ?? 0),
                    'width' => floatval($order->width ?? 0),
                    'height' => floatval($order->height ?? 0),
                    'weight' => floatval($order->weight ?? 0),
                    'shipment_status' => $order->shipment_status,
                    'courier_name' => $order->courier_name,
                    'awb_number' => $latestLog?->tracking_number ?? $order->awb_number,
                    'tracking_url' => $order->tracking_url,
                    'amount' => floatval($order->amount ?? 0),
                    'order_date' => $order->order_date?->format('d M Y'),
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
            $wh = Warehouse::where('warehouse_id', $warehouseCode)->first();
            if ($wh) {
                $pickupPincode = (int) $wh->pincode;
            }
        }

        $results = [];

        foreach ($orders as $o) {
            $orderId = (int) $o['id'];
            $length = floatval($o['length']);
            $width = floatval($o['width']);
            $height = floatval($o['height']);
            $weight = floatval($o['weight']);
            $pincode = trim($o['pincode']);

            // Temporary cache to avoid duplicate calls
            $cacheKey = 'shipment_rate_'.md5(json_encode([
                'id' => $orderId,
                'l' => $length,
                'wd' => $width,
                'h' => $height,
                'w' => $weight,
                'p' => $pincode,
                'c' => $selectedCourier,
                'w_pin' => $pickupPincode,
            ]));

            $rateResult = Cache::remember($cacheKey, 60, function () use ($length, $width, $height, $weight, $pincode, $selectedCourier, $pickupPincode, $orderId) {
                return $this->calculateRateForOrder($length, $width, $height, $weight, $pincode, $selectedCourier, $pickupPincode, $orderId);
            });

            $results[$orderId] = $rateResult;
        }

        return response()->json($results);
    }

    public function calculateRateForOrder(
        float $length,
        float $width,
        float $height,
        float $weight,
        string $pincode,
        string $courier,
        int $pickupPincode = 412201,
        ?int $orderId = null
    ): array {
        if ($length <= 0 || $width <= 0 || $height <= 0 || $weight <= 0 || ! preg_match('/^\d{6}$/', $pincode)) {
            return [
                'serviceable' => false,
                'courier_name' => null,
                'rate' => 0,
                'eta' => null,
                'message' => 'Invalid dimensions or pincode',
            ];
        }

        $activePartner = null;
        if ($courier !== 'auto') {
            if (stripos($courier, 'blue') !== false || stripos($courier, 'dart') !== false) {
                $activePartner = Setting::getCourierPartner('bluedart');
            } elseif (stripos($courier, 'maruti') !== false || stripos($courier, 'shree') !== false) {
                $activePartner = Setting::getCourierPartner('maruti');
            } else {
                $activePartner = Setting::getCourierPartner('shipmozo') ?? Setting::getCourierPartner($courier);
            }
        }
        if (! $activePartner) {
            $activePartner = Setting::getActiveCourierPartner();
        }

        $couriers = [];

        if ($activePartner && (stripos($activePartner['name'], 'blue') !== false || stripos($activePartner['name'], 'dart') !== false)) {
            // Active partner is Blue Dart
            $originState = Order::getStateFromPincode((string) $pickupPincode);
            $destState = '';

            if ($orderId) {
                $order = Order::find($orderId);
                if ($order) {
                    $destState = $order->extracted_state ?? '';
                }
            }
            if (empty($destState)) {
                $destState = Order::getStateFromPincode((string) $pincode);
            }

            $rateDetails = $this->blueDart->calculateRate(
                $activePartner,
                (string) $pickupPincode,
                (string) $pincode,
                $weight,
                $length,
                $width,
                $height,
                false, // isCod
                0.0,   // orderAmount
                false, // isRvp
                $originState,
                $destState
            );

            $isServiceable = $rateDetails['serviceable'] ?? true;
            $bdZone = $rateDetails['zone'] ?? 1;
            $etaDays = match ($bdZone) {
                1 => 2,
                2 => 3,
                3 => 4,
                4 => 5,
                5 => 7,
                default => 3
            };

            try {
                if (! empty($activePartner['public_key']) || ! empty($activePartner['password'])) {
                    $liveServiceable = $this->blueDart->checkServiceability($activePartner, $pincode, 'E', '', '');
                    if ($liveServiceable) {
                        $transitInfo = $this->blueDart->getTransitTime(
                            $activePartner,
                            (string) $pickupPincode,
                            $pincode,
                            'E',
                            ''
                        );
                        if ($transitInfo && isset($transitInfo['expected_delivery'])) {
                            $rawDelivery = $transitInfo['expected_delivery'];
                            if (preg_match('/^\d+$/', $rawDelivery)) {
                                $etaDays = (int) $rawDelivery;
                            } elseif (preg_match('/(\d+)\s*days?/i', $rawDelivery, $matches)) {
                                $etaDays = (int) $matches[1];
                            } else {
                                try {
                                    $expectedDate = Carbon::parse($rawDelivery);
                                    $today = Carbon::today();
                                    $etaDays = (int) max(1, $today->diffInDays($expectedDate));
                                } catch (\Throwable $e) {
                                    // keep zone etaDays
                                }
                            }
                        }
                    }
                }
            } catch (\Throwable $e) {
                Log::info('calculateRateForOrder Blue Dart live transit query fallback: '.$e->getMessage());
            }

            $couriers = [
                'Blue Dart' => [
                    'name' => 'Blue Dart',
                    'serviceable' => $isServiceable,
                    'rate' => $isServiceable ? round(floatval($rateDetails['rate'] ?? 0), 2) : 0,
                    'eta_days' => $etaDays,
                    'eta' => "{$etaDays} days",
                ],
            ];
        } elseif ($activePartner && (stripos($activePartner['name'], 'maruti') !== false || stripos($activePartner['name'], 'shree') !== false)) {
            $authRes = $this->shreeMaruti->authenticate($activePartner);
            $isServiceable = false;
            $rate = 0.0;
            if ($authRes['success'] && ! empty($authRes['token'])) {
                $rateRes = $this->shreeMaruti->calculateRate($activePartner, $authRes['token'], [
                    'from_pincode' => $pickupPincode,
                    'to_pincode' => $pincode,
                    'weight_grams' => $weight,
                    'length' => $length,
                    'width' => $width,
                    'height' => $height,
                ]);
                $isServiceable = $rateRes['success'];
                $rate = floatval($rateRes['rate'] ?? 0);
            }
            $couriers = [
                'Shree Maruti' => [
                    'name' => 'Shree Maruti',
                    'serviceable' => $isServiceable,
                    'rate' => $isServiceable ? $rate : 0,
                    'eta_days' => 3,
                    'eta' => '3 days',
                ],
            ];
        } else {
            // Query live Shipmozo API
            $calcOrderAmount = 1000.0;
            if ($orderId) {
                $calcOrder = Order::find($orderId);
                if ($calcOrder) {
                    $calcOrderAmount = floatval(($calcOrder->grand_total ?? 0) > 0 ? $calcOrder->grand_total : (($calcOrder->amount ?? 0) > 0 ? $calcOrder->amount : 1000));
                }
            }
            $apiCouriers = $activePartner ? $this->shipmozo->fetchRates($activePartner, $pickupPincode, (int) $pincode, $weight, $length, $width, $height, $calcOrderAmount) : [];
            $couriers = $apiCouriers;
        }

        // Filter by manual selection if applicable
        if ($courier !== 'auto' && strcasecmp($courier, 'shipmozo') !== 0) {
            $target = null;
            foreach ($couriers as $k => $info) {
                $checkName = is_array($info) && isset($info['name']) ? $info['name'] : $k;
                if (stripos($checkName, $courier) !== false || stripos($courier, $checkName) !== false) {
                    $target = $info;
                    break;
                }
            }

            if (! $target) {
                $courierKeywords = array_filter(explode(' ', strtolower(preg_replace('/[^a-zA-Z0-9\s]/', '', $courier))));
                foreach ($couriers as $k => $info) {
                    $checkName = strtolower(is_array($info) && isset($info['name']) ? $info['name'] : (string) $k);
                    foreach ($courierKeywords as $kw) {
                        if (strlen($kw) >= 3 && str_contains($checkName, $kw)) {
                            $target = $info;
                            break 2;
                        }
                    }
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
                        'message' => 'Serviceable',
                    ];
                } else {
                    return [
                        'serviceable' => false,
                        'courier_name' => $target['name'],
                        'rate' => 0,
                        'eta' => null,
                        'message' => "Selected courier '{$target['name']}' is not serviceable for this delivery pincode.",
                    ];
                }
            }

            // Target courier was not matched in available courier list - do NOT auto-select another courier
            return [
                'serviceable' => false,
                'courier_name' => $courier,
                'rate' => 0,
                'eta' => null,
                'message' => "Courier not assigned: Selected courier '{$courier}' could not be assigned or is not serviceable for this delivery pincode. Please try again.",
            ];
        }

        if (strcasecmp($courier, 'shipmozo') === 0) {
            return [
                'serviceable' => false,
                'courier_name' => $courier,
                'rate' => 0,
                'eta' => null,
                'message' => 'Courier not assigned: Please select a specific courier partner (e.g. Delhivery, Amazon) from the rate list and try again.',
            ];
        }

        // Auto Select Logic
        $serviceableCouriers = array_filter($couriers, function ($c) {
            return isset($c['serviceable']) ? $c['serviceable'] : true;
        });

        if (empty($serviceableCouriers)) {
            return [
                'serviceable' => false,
                'courier_name' => null,
                'rate' => 0,
                'eta' => null,
                'message' => 'Not Serviceable',
            ];
        }

        usort($serviceableCouriers, function ($a, $b) {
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
            'message' => 'Serviceable',
        ];
    }

    public function createShipment(Request $request): JsonResponse
    {
        $request->validate([
            'order_ids' => ['required', 'array', 'min:1'],
            'order_ids.*' => ['integer', 'exists:orders,id'],
            'courier_selection' => ['required', 'string'],
            'items' => ['nullable', 'array'],
            'items.*.product_name' => ['nullable', 'string'],
            'items.*.sku' => ['nullable', 'string'],
            'items.*.quantity' => ['nullable', 'numeric', 'min:1'],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.line_total' => ['nullable', 'numeric', 'min:0'],
        ]);

        $orderIds = $request->input('order_ids');
        $courierSelection = $request->input('courier_selection');
        $customItems = $request->input('items', []);
        $errors = [];
        $ordersToBook = [];

        // Pre-load all orders in one query to avoid N+1
        $ordersById = Order::whereIn('id', $orderIds)->get()->keyBy('id');

        // Validate each order
        foreach ($orderIds as $id) {
            $order = $ordersById->get($id);
            if (! $order) {
                $errors[$id][] = 'Order not found';

                continue;
            }

            $validationErrors = $this->validateOrderForShipment($order);
            if (! empty($validationErrors)) {
                $errors[$id] = array_merge($errors[$id] ?? [], $validationErrors);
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
            $pincode = trim($order->pincode ?? '');
            if (empty($errors[$id])) {
                $rateResult = $this->calculateRateForOrder($length, $width, $height, $weight, $pincode, $courierSelection, 412201, $id);
                if (! $rateResult['serviceable']) {
                    $rawErr = $rateResult['message'] ?? 'Selected courier partner is not serviceable for this pincode';
                    $formatted = $this->formatShipmozoFailure($order, $rawErr);
                    $errors[$id][] = $formatted['message'];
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

        if (! empty($errors)) {
            $firstOrder = ! empty($orderIds[0]) ? $ordersById->get($orderIds[0]) : null;
            $firstErrMsg = collect($errors)->flatten()->first() ?? 'Validation error';
            $shipmozoInfo = $this->formatShipmozoFailure($firstOrder, (string) $firstErrMsg);

            return response()->json([
                'success' => false,
                'message' => $shipmozoInfo['order_created_on_shipmozo'] ? $shipmozoInfo['message'] : $firstErrMsg,
                'order_created_on_shipmozo' => $shipmozoInfo['order_created_on_shipmozo'],
                'ship_id' => $shipmozoInfo['ship_id'],
                'reference_id' => $shipmozoInfo['reference_id'],
                'errors' => $errors,
            ], 422);
        }

        $results = [];

        // Save and Book Shipment
        $json = Setting::getValue('courier_partners', '[]');
        $partners = json_decode($json, true) ?: [];

        $customPackSize = $request->input('box_pack_size') ? (int) $request->input('box_pack_size') : null;

        try {
            DB::transaction(function () use ($ordersToBook, $partners, $customItems, $customPackSize, &$results) {
                foreach ($ordersToBook as $booking) {
                    $order = $booking['order'];
                    $courier = $booking['courier_name'];
                    $awb = null;
                    // $labelPdfContent = null;
                    $awbResponse = null;

                    // Sync items for this order if provided, box pack size overridden, or empty
                    $orderItemsToLog = $order->syncBookingItems(
                        $customPackSize,
                        is_array($customItems) ? $customItems : null
                    );

                    Log::info("createShipment: Starting booking for Order ID: {$order->id}, Number: {$order->order_number}, Courier: {$courier}");

                    // Resolve the partner config for this specific courier selection
                    $activePartner = null;
                    if ($courier !== 'auto') {
                        if (stripos($courier, 'blue') !== false || stripos($courier, 'dart') !== false) {
                            $activePartner = Setting::getCourierPartner('bluedart');
                        } elseif (stripos($courier, 'maruti') !== false || stripos($courier, 'shree') !== false) {
                            $activePartner = Setting::getCourierPartner('maruti');
                        } else {
                            $activePartner = Setting::getCourierPartner('shipmozo') ?? Setting::getCourierPartner($courier);
                        }
                    }
                    if (! $activePartner) {
                        $activePartner = Setting::getActiveCourierPartner();
                    }

                    // ── Book via Blue Dart API ─────────────────────────────────
                    if ($activePartner && (stripos($activePartner['name'], 'blue') !== false || stripos($activePartner['name'], 'dart') !== false)) {
                        Log::info("createShipment: Booking via Blue Dart API for Order ID: {$order->id}");
                        $warehouse = Warehouse::where('warehouse_id', $activePartner['warehouse_id'] ?? null)->first();
                        $bookResult = $this->blueDart->generateWaybill($activePartner, $booking, $order, $warehouse);
                        if (! $bookResult['success']) {
                            Log::error("createShipment: Blue Dart booking failed for Order ID {$order->id}: ".$bookResult['message']);
                            throw new \RuntimeException($bookResult['message']);
                        }
                        $awb = $bookResult['awb'];
                        // $labelPdfContent = $bookResult['label_pdf_content'] ?? null;
                        $awbResponse = $bookResult['raw_response'] ?? [];
                        Log::info("createShipment: Blue Dart booked successfully for Order ID: {$order->id}, AWB: {$awb}");
                    }

                    // ── Book via Shree Maruti API ──────────────────────────────
                    if (! $awb && $activePartner && (stripos($activePartner['name'], 'maruti') !== false || stripos($activePartner['name'], 'shree') !== false || stripos($courier, 'maruti') !== false)) {
                        Log::info("createShipment: Booking via Shree Maruti API for Order ID: {$order->id}");
                        $bookResult = $this->shreeMaruti->generateWaybill($order, $activePartner, $booking);
                        if (! $bookResult['success']) {
                            Log::error("createShipment: Shree Maruti booking failed for Order ID {$order->id}: ".$bookResult['message']);
                            throw new \RuntimeException($bookResult['message']);
                        }
                        $awb = $bookResult['awb_number'];
                        $awbResponse = $bookResult['raw_response'] ?? [];
                        Log::info("createShipment: Shree Maruti booked successfully for Order ID: {$order->id}, AWB: {$awb}");
                    }

                    // ── Book via Shipmozo API ──────────────────────────────────
                    if (! $awb) {
                        $activeShipmozo = ($activePartner && stripos($activePartner['name'] ?? '', 'shipmozo') !== false)
                            ? $activePartner
                            : (Setting::getCourierPartner('shipmozo') ?? Setting::getActiveCourierPartner());
                        if ($activeShipmozo) {
                            Log::info("createShipment: Booking via Shipmozo API for Order ID: {$order->id}");
                            $bookResult = $this->shipmozo->generateWaybill($activeShipmozo, $booking, $order);
                            if (! $bookResult['success']) {
                                Log::error("createShipment: Shipmozo booking failed for Order ID {$order->id}: ".$bookResult['message']);
                                throw new \RuntimeException($bookResult['message']);
                            }
                            $awb = $bookResult['awb'];
                            $awbResponse = $bookResult['raw_response'] ?? [];
                            Log::info("createShipment: Shipmozo booked successfully for Order ID: {$order->id}, AWB: {$awb}");
                        }
                    }

                    // For non-Blue Dart couriers — AWB is assigned later by courier or if booking API failed
                    if (! $awb) {
                        $awb = 'PENDING-'.strtoupper(substr(preg_replace('/\s+/', '', $courier), 0, 4)).'-'.mt_rand(100000, 999999);
                        Log::info("createShipment: Assigned pending/fallback tracking AWB: {$awb} for Order ID: {$order->id}");
                    }

                    // Create ShipmentLog — store full AWB response in DB
                    $log = ShipmentLog::create([
                        'order_id' => $order->id,
                        'shipment_status' => 'booked',
                        'tracking_number' => $awb,
                        'courier_name' => $courier,
                        'remarks' => 'Shipment booked.',
                        'pickup_date' => now()->toDateString(),
                        'awb_response' => $awbResponse ?? null,
                        'metadata' => [
                            'pincode' => $booking['pincode'],
                            'rate' => $booking['rate'],
                            'dimensions' => [
                                'length' => $booking['length'],
                                'width' => $booking['width'],
                                'height' => $booking['height'],
                            ],
                            'weight' => $booking['weight'],
                            'items' => $orderItemsToLog,
                            'booked_by' => auth()->id(),
                        ],
                    ]);

                    // Update Order details with courier info, shipping cost, and shipment_id
                    $orderStatus = $order->status === 'pending' ? 'processing' : $order->status;
                    $order->update([
                        'status' => $orderStatus,
                        'courier_name' => $courier,
                        'shipment_status' => 'booked',
                        'awb_number' => $awb,
                        'shipment_id' => $log->id,
                        'shipping_cost' => $order->calculateNewShippingCost(floatval($booking['rate'] ?? 0)),
                        'length' => $booking['length'],
                        'width' => $booking['width'],
                        'height' => $booking['height'],
                        'weight' => $booking['weight'],
                        'pincode' => $booking['pincode'],
                    ]);

                    // Generate Shipping Label PDF
                    $this->documents->generateLabel($order, null);

                    $results[] = [
                        'order_id' => $order->id,
                        'order_number' => $order->order_number,
                        'customer_name' => $order->customer_name,
                        'customer_phone' => $order->customer_phone,
                        'shipping_address' => $order->formatted_shipping_address ?: $order->shipping_address,
                        'address_line1' => $order->address_line1,
                        'address_line2' => $order->address_line2,
                        'landmark' => $order->landmark,
                        'city' => $order->extracted_city,
                        'pincode' => $booking['pincode'],
                        'weight' => $booking['weight'],
                        'dimensions' => "{$booking['length']} x {$booking['width']} x {$booking['height']} cm",
                        'rate' => $booking['rate'],
                        'tracking_number' => $awb,
                        'courier_name' => $courier,
                        'label_ready' => true,
                        'tracking_url' => $order->tracking_url,
                        'shipment_details' => $bookResult['shipment_details'] ?? null,
                    ];
                }
            });
        } catch (\Throwable $e) {
            Log::error('createShipment: Booking failed - '.$e->getMessage());

            $shipmozoOrder = null;
            if (! empty($ordersToBook)) {
                foreach ($ordersToBook as $booking) {
                    $order = $booking['order'] ?? null;
                    if ($order && (! empty($order->ship_id) || ! empty($order->reference_id))) {
                        $order->forceFill([
                            'ship_id' => $order->ship_id,
                            'reference_id' => $order->reference_id,
                            'shipment_status' => $order->shipment_status ?: 'not_booked',
                        ])->saveQuietly();
                        $shipmozoOrder ??= $order;
                    }
                }
            }

            $shipmozoInfo = $this->formatShipmozoFailure($shipmozoOrder, $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => $shipmozoInfo['message'],
                'order_created_on_shipmozo' => $shipmozoInfo['order_created_on_shipmozo'],
                'ship_id' => $shipmozoInfo['ship_id'],
                'reference_id' => $shipmozoInfo['reference_id'],
                'errors' => [$orderIds[0] ?? 0 => [$shipmozoInfo['message']]],
            ], 422);
        }

        return response()->json([
            'success' => true,
            'results' => $results,
        ]);
    }

    public function cancelShipment(Request $request): JsonResponse
    {
        $request->validate([
            'order_id' => ['required', 'integer', 'exists:orders,id'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $orderId = $request->input('order_id');
        $reason = $request->input('reason');
        $order = Order::find($orderId);

        if (! in_array($order->shipment_status, ['booked', 'manifest_pending', 'manifested'])) {
            return response()->json([
                'success' => false,
                'message' => 'Only booked, manifest pending, or manifested orders can be cancelled.',
            ], 422);
        }

        // ── Courier Cancellation API (BlueDart, Shree Maruti, Shipmozo) ─────────
        $latestLog = $order->latest_shipment_log;
        $courierName = $order->courier_name ?: ($latestLog?->courier_name ?? '');
        $awbToCancel = $order->awb_number ?: ($latestLog?->tracking_number ?? '');

        $apiCancelResult = null;

        if (stripos($courierName, 'blue') !== false) {
            // Blue Dart Cancellation
            $partner = Setting::getCourierPartner('bluedart') ?? Setting::getActiveCourierPartner();

            if ($partner && $awbToCancel) {
                $apiCancelResult = $this->blueDart->cancelWaybill($partner, $awbToCancel, $reason);
            }
        } elseif (stripos($courierName, 'maruti') !== false) {
            // Shree Maruti Cancellation
            $partner = Setting::getCourierPartner('maruti')
                    ?? Setting::getActiveCourierPartner()
                    ?? ['active_environment' => config('app.courier_default_env', 'production')];

            if ($awbToCancel) {
                $apiCancelResult = $this->shreeMaruti->cancelWaybill($partner, $awbToCancel);
            }

            // Mark assigned Maruti AWB inventory record as cancelled (cannot be reused on Maruti v6 API)
            MarutiAwb::where('order_id', $order->id)
                ->orWhere('awb_number', $awbToCancel)
                ->update([
                    'status' => 'cancelled',
                    'order_id' => $order->id,
                    'assigned_at' => now(),
                ]);
        } elseif (! empty($courierName)) {
            // Shipmozo Cancellation
            $partner = Setting::getCourierPartner('shipmozo') ?? Setting::getActiveCourierPartner();

            if ($partner) {
                $shipId = $order->ship_id;
                if (empty($shipId)) {
                    $shipmentLog = ShipmentLog::where('order_id', $order->id)
                        ->whereNotNull('metadata')
                        ->latest()
                        ->first();
                    $shipId = $shipmentLog?->metadata['ship_id'] ?? $shipmentLog?->metadata['shipmozo_order_id'] ?? null;
                }
                if ($shipId) {
                    $apiCancelResult = $this->shipmozo->cancelWaybill($partner, (string) $shipId);
                }
            }
        }

        if ($apiCancelResult && ! $apiCancelResult['success']) {
            $msg = $apiCancelResult['message'] ?? 'No booking found.';

            return response()->json([
                'success' => false,
                'message' => 'Cannot cancel shipment: '.($courierName ? "{$courierName} API returned - " : '').$msg,
            ], 422);
        }

        DB::transaction(function () use ($order, $reason, $apiCancelResult, $awbToCancel, $courierName) {
            $orderStatus = $order->status !== 'cancelled' ? 'pending' : 'cancelled';
            $order->update([
                'status' => $orderStatus,
                'shipment_status' => 'cancelled',
                'printing_status' => 'cancelled',
                'shipping_cost' => 0.00,
                'shipment_id' => null,
                'manifest_id' => null,
                'ship_id' => null,
                'reference_id' => null,
            ]);

            ShipmentLog::create([
                'order_id' => $order->id,
                'shipment_status' => 'cancelled',
                'tracking_number' => $awbToCancel ?? '',
                'courier_name' => $order->courier_name ?: $courierName,
                'cancel_reason' => $reason,
                'remarks' => 'Shipment cancelled. '.($apiCancelResult ? ($courierName ?: 'API').': '.($apiCancelResult['message'] ?? '') : ''),
                'awb_response' => $apiCancelResult['raw_response'] ?? null,
                'metadata' => ['cancelled_by' => auth()->id()],
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Shipment booking cancelled successfully.',
        ]);
    }

    public function trackShipment(
        Request $request,
        ?ShipmentServiceInterface $shipping = null
    ): JsonResponse {
        $request->validate([
            'awb' => ['nullable', 'string'],
            'order_id' => ['nullable', 'integer', 'exists:orders,id'],
        ]);

        $orderId = $request->input('order_id');
        $order = $orderId ? Order::find($orderId) : null;
        $awb = trim($request->input('awb') ?? ($order?->awb_number ?? ''));

        if (empty($awb) && $order) {
            $latestLog = $order->latest_shipment_log;
            $awb = $latestLog?->tracking_number ?? '';
        }

        if (empty($awb)) {
            return response()->json([
                'success' => false,
                'message' => 'No tracking AWB number found for this order.',
            ], 422);
        }

        $courierName = $order?->courier_name ?? '';
        $latestLog = $order?->latest_shipment_log;
        if (empty($courierName) && $latestLog) {
            $courierName = $latestLog->courier_name ?? '';
        }

        if (stripos($courierName, 'blue') !== false || stripos($courierName, 'dart') !== false) {
            $flatPartner = Setting::getCourierPartner('bluedart')
                    ?? Setting::getActiveCourierPartner()
                    ?? ['active_environment' => config('app.courier_default_env', 'production')];
            $result = $this->blueDart->trackShipment($flatPartner, $awb);
        } elseif (stripos($courierName, 'maruti') !== false || stripos($courierName, 'shree') !== false) {
            $flatPartner = Setting::getCourierPartner('maruti')
                    ?? Setting::getActiveCourierPartner()
                    ?? ['active_environment' => config('app.courier_default_env', 'production')];
            $result = $this->shreeMaruti->trackShipment($flatPartner, $awb);
        } else {
            // Default all other couriers to Shipmozo
            $flatPartner = Setting::getCourierPartner('shipmozo')
                    ?? Setting::getActiveCourierPartner()
                    ?? ['active_environment' => config('app.courier_default_env', 'production')];
            $result = $this->shipmozo->trackShipment($flatPartner, $awb);
        }

        // If tracking response had an error or issue, return not able to track and keep last update only
        if (empty($result['success'])) {
            return response()->json([
                'success' => false,
                'message' => $result['message'] ?? 'Not able to track shipment.',
                'order_id' => $order?->id,
                'status' => $order?->shipment_status,
                'raw_response' => $result['raw_response'] ?? ($result['data'] ?? $result),
            ]);
        }

        // If order exists and tracking response was successful with no errors, sync status & movement analysis to DB
        if ($order) {
            $shippingService = $shipping ?: resolve(ShipmentServiceInterface::class);
            $newStatus = $shippingService->syncTrackingStatus($order);
            if ($newStatus) {
                $result['status'] = $newStatus;
            }
            $freshOrder = $order->fresh();
            $result['is_stuck'] = $freshOrder->is_stuck;
            $result['stuck_reason'] = $freshOrder->stuck_reason;
            $result['last_movement_at'] = $freshOrder->last_movement_at?->format('d M Y, h:i A');
        }

        return response()->json($result);
    }

    public function bulkShipmentForm(Request $request)
    {
        $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:orders,id'],
        ]);

        $ids = $request->input('ids');
        $orders = Order::query()
            ->with(['project', 'items'])
            ->whereIn('id', $ids)
            ->where(function ($q) {
                $q->whereNull('shipment_status')
                    ->orWhereNotIn('shipment_status', ['booked', 'manifested', 'in_transit', 'delivered']);
            })
            ->where(function ($q) {
                $q->whereNull('rto_decision')
                    ->orWhere('rto_decision', '!=', 'closed');
            })
            ->get();

        if ($orders->isEmpty()) {
            return redirect()->route('orders.index')->with('error', 'Bulk shipment creation is only allowed for unbooked orders. Selected order(s) are already booked.');
        }

        $warehouses = Warehouse::all();
        $from = $request->input('from', 'orders');

        return view('orders.bulk_shipment', compact('orders', 'warehouses', 'from'));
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
        $defaultWh = Warehouse::where('is_default', true)->first();
        $warehouseCode = (auth()->user()->warehouse ?? null) ?: ($defaultWh ? $defaultWh->warehouse_id : null);
        $pickupPincode = 412201; // default fallback
        if ($warehouseCode) {
            $wh = Warehouse::where('warehouse_id', $warehouseCode)->first();
            if ($wh) {
                $pickupPincode = (int) ($wh->pin_code ?? $wh->pincode ?? 412201);
            }
        }

        // Resolve partner configurations once
        $shipmozoPartner = Setting::getCourierPartner('shipmozo');
        $blueDartPartner = Setting::getCourierPartner('bluedart');
        if ($blueDartPartner && ! ($blueDartPartner['is_active'] ?? true)) {
            $blueDartPartner = null;
        }

        if (config('app.debug')) {
            Log::info('checkAllRates: Starting rates check for '.count($orders).' orders. Pickup Pincode: '.$pickupPincode);
        }

        foreach ($orders as $o) {
            $orderId = (int) $o['id'];
            $length = floatval($o['length']);
            $width = floatval($o['width']);
            $height = floatval($o['height']);
            $weight = floatval($o['weight']);
            $pincode = trim($o['pincode']);

            if (config('app.debug')) {
                Log::info("checkAllRates: Processing Order ID: {$orderId}, Pincode: {$pincode}, Weight: {$weight}g, Dimensions: {$length}x{$width}x{$height}");
            }

            if ($length <= 0 || $width <= 0 || $height <= 0 || $weight <= 0 || ! preg_match('/^\d{6}$/', $pincode)) {
                Log::warning("checkAllRates: Skipping invalid inputs for Order ID {$orderId}");
                $results[$orderId] = [];

                continue;
            }

            // Pre-compute inner cached value outside outer closure to avoid nested Cache::remember
            $bdResult = null;
            if ($blueDartPartner) {
                try {
                    $weightGrams = $weight; // DB stores grams
                    $subCacheKey = 'rate_bluedart_v2_'.md5("{$pickupPincode}_{$pincode}_{$weightGrams}_{$length}_{$width}_{$height}");

                    $bdResult = Cache::remember($subCacheKey, 120, function () use ($blueDartPartner, $pincode, $pickupPincode, $weightGrams, $length, $width, $height) {
                        $originState = Order::getStateFromPincode((string) $pickupPincode);
                        $destState = Order::getStateFromPincode((string) $pincode);

                        // Calculate rate via Blue Dart matrix
                        $rateDetails = $this->blueDart->calculateRate(
                            $blueDartPartner,
                            (string) $pickupPincode,
                            (string) $pincode,
                            $weightGrams,
                            $length,
                            $width,
                            $height,
                            false, // isCod
                            0.0,   // orderAmount
                            false, // isRvp
                            $originState,
                            $destState
                        );

                        $isServiceable = $rateDetails['serviceable'] ?? true;
                        $bdZone = $rateDetails['zone'] ?? 1;
                        $etaDays = match ($bdZone) {
                            1 => 2,
                            2 => 3,
                            3 => 4,
                            4 => 5,
                            5 => 7,
                            default => 3
                        };
                        $etaStr = "ETA {$etaDays} Days";

                        // Optionally query live APIGEE transit time if credentials exist
                        try {
                            if (! empty($blueDartPartner['public_key']) || ! empty($blueDartPartner['password'])) {
                                $liveServiceable = $this->blueDart->checkServiceability($blueDartPartner, $pincode, 'E', '', '');
                                if ($liveServiceable) {
                                    $transit = $this->blueDart->getTransitTime(
                                        $blueDartPartner,
                                        (string) $pickupPincode,
                                        $pincode,
                                        'E',
                                        ''
                                    );
                                    if ($transit && ! empty($transit['expected_delivery'])) {
                                        $rawDelivery = $transit['expected_delivery'];
                                        if (preg_match('/^\d+$/', $rawDelivery)) {
                                            $etaDays = (int) $rawDelivery;
                                        } elseif (preg_match('/(\d+)\s*days?/i', $rawDelivery, $matches)) {
                                            $etaDays = (int) $matches[1];
                                        } else {
                                            try {
                                                $expectedDate = Carbon::parse($rawDelivery);
                                                $today = Carbon::today();
                                                $etaDays = (int) max(1, $today->diffInDays($expectedDate));
                                            } catch (\Throwable $e) {
                                                // keep zone etaDays
                                            }
                                        }
                                        $etaStr = "ETA {$etaDays} Days";
                                    }
                                }
                            }
                        } catch (\Throwable $e) {
                            Log::info('checkAllRates Blue Dart live transit query fallback: '.$e->getMessage());
                        }

                        return [
                            'serviceable' => $isServiceable,
                            'rate' => round(floatval($rateDetails['rate'] ?? 0), 2),
                            'eta' => $etaStr,
                            'eta_days' => $etaDays,
                        ];
                    });
                } catch (\Throwable $e) {
                    Log::error("checkAllRates: Blue Dart rate error for Order ID {$orderId}: ".$e->getMessage());
                }
            }

            $cacheKey = 'suggested_rates_order_v2_'.md5(json_encode([
                'id' => $orderId,
                'l' => $length,
                'wd' => $width,
                'h' => $height,
                'w' => $weight,
                'p' => $pincode,
                'w_pin' => $pickupPincode,
            ]));

            $orderCouriers = Cache::remember($cacheKey, 120, function () use ($o, $orderId, $length, $width, $height, $weight, $pincode, $pickupPincode, $bdResult, $shipmozoPartner) {
                $orderCouriers = [];

                // Use pre-computed Blue Dart result
                if ($bdResult) {
                    $orderCouriers[] = [
                        'name' => 'Blue Dart',
                        'partner' => 'Blue Dart',
                        'serviceable' => $bdResult['serviceable'] ?? true,
                        'rate' => $bdResult['rate'] ?? 0,
                        'eta' => $bdResult['eta'] ?? 'ETA 3 Days',
                        'eta_days' => $bdResult['eta_days'] ?? 3,
                    ];
                }

                // Query live Shipmozo if configured
                if ($shipmozoPartner && ! empty($shipmozoPartner['public_key'])) {
                    try {
                        $weightGrams = $weight; // DB now stores grams
                        $orderAmt = floatval(($o['grand_total'] ?? 0) > 0 ? $o['grand_total'] : (($o['amount'] ?? 0) > 0 ? $o['amount'] : 1000));
                        if (config('app.debug')) {
                            Log::info("checkAllRates: Querying live rates from Shipmozo for Order ID {$orderId}");
                        }
                        $apiCouriers = $this->shipmozo->fetchRates($shipmozoPartner, $pickupPincode, (int) $pincode, $weightGrams, $length, $width, $height, $orderAmt);
                        if (! empty($apiCouriers)) {
                            if (config('app.debug')) {
                                Log::info('checkAllRates: Successfully retrieved '.count($apiCouriers)." couriers from Shipmozo API for Order ID {$orderId}");
                            }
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
                        Log::error("checkAllRates: Shipmozo rate error for Order ID {$orderId}: ".$e->getMessage());
                    }
                }

                // Query live Shree Maruti if configured
                $activeMaruti = Setting::getCourierPartner('maruti');
                if ($activeMaruti && ($activeMaruti['is_active'] ?? false)) {
                    try {
                        $authRes = $this->shreeMaruti->authenticate($activeMaruti);
                        if ($authRes['success'] && ! empty($authRes['token'])) {
                            $rateRes = $this->shreeMaruti->calculateRate($activeMaruti, $authRes['token'], [
                                'from_pincode' => $pickupPincode,
                                'to_pincode' => $pincode,
                                'weight_grams' => $weight,
                                'length' => $length,
                                'width' => $width,
                                'height' => $height,
                            ]);
                            $isServ = $rateRes['success'];
                            $rateVal = floatval($rateRes['rate'] ?? 0);
                            $orderCouriers[] = [
                                'name' => 'Shree Maruti',
                                'partner' => 'Shree Maruti',
                                'serviceable' => $isServ,
                                'rate' => $isServ ? round($rateVal, 2) : 0,
                                'eta' => $isServ ? 'ETA 3 Days' : null,
                                'eta_days' => 3,
                            ];
                        }
                    } catch (\Throwable $e) {
                        Log::error("checkAllRates: Shree Maruti rate error for Order ID {$orderId}: ".$e->getMessage());
                    }
                }

                // Fallback if no live rates were resolved
                if (empty($orderCouriers)) {
                    Log::info("checkAllRates: No serviceable options from API for Order ID {$orderId}. Using local fallback calculations.");
                    $firstDigit = $pincode[0];
                    $isOdd = ((int) $firstDigit % 2 !== 0);
                    $weightKg = $weight / 1000;
                    $volumetricWeight = ($length * $width * $height * 7) / 27000; // Blue Dart formula
                    $chargeableWeight = max($weightKg, $volumetricWeight);

                    $calcRate = function ($baseCost, $additionalCost) use ($chargeableWeight) {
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
                            'serviceable' => ! $isOdd,
                            'rate' => $calcRate(20.00, 12.00),
                            'eta' => '3 days',
                            'eta_days' => 3,
                        ],
                        [
                            'name' => 'Shipmozo',
                            'partner' => 'Shipmozo',
                            'serviceable' => in_array($firstDigit, ['3', '4', '5'], true),
                            'rate' => $calcRate(23.66, 12.00),
                            'eta' => '3 days',
                            'eta_days' => 3,
                        ],
                    ];
                }

                return $orderCouriers;
            });

            $results[$orderId] = $orderCouriers;
        }

        Log::info('checkAllRates: Completed rates check for '.count($orders).' orders.');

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
            'shipments.*.box_pack_size' => ['nullable', 'integer', 'min:1'],
            'shipments.*.items' => ['nullable', 'array'],
            'shipments.*.items.*.product_name' => ['required_with:shipments.*.items', 'string', 'max:255'],
            'shipments.*.items.*.sku' => ['nullable', 'string', 'max:100'],
            'shipments.*.items.*.quantity' => ['required_with:shipments.*.items', 'integer', 'min:1'],
            'shipments.*.items.*.unit_price' => ['required_with:shipments.*.items', 'numeric', 'min:0'],
            'shipments.*.items.*.line_total' => ['nullable', 'numeric', 'min:0'],
        ]);

        $shipmentsData = $request->input('shipments');
        $errors = [];
        $ordersToBook = [];

        // Pre-load all orders in one query to avoid N+1
        $orderIds = collect($shipmentsData)->pluck('order_id')->filter()->unique()->values()->all();
        $ordersById = Order::whereIn('id', $orderIds)->get()->keyBy('id');

        foreach ($shipmentsData as $idx => $data) {
            $id = $data['order_id'];
            $order = $ordersById->get($id);

            if (! $order) {
                $errors[$id][] = 'Order not found';

                continue;
            }

            if ($order->shipment_status === 'booked') {
                $errors[$id][] = 'Order is already booked';

                continue;
            }

            $validationErrors = $this->validateOrderForShipment($order);
            if (! empty($validationErrors)) {
                $errors[$id] = array_merge($errors[$id] ?? [], $validationErrors);
            }

            $pincode = trim($order->pincode ?? '');

            if (empty($errors[$id])) {
                $ordersToBook[] = [
                    'order' => $order,
                    'courier_name' => $data['courier_name'],
                    'length' => floatval($data['length']),
                    'width' => floatval($data['width']),
                    'height' => floatval($data['height']),
                    'weight' => floatval($data['weight']),
                    'pincode' => $pincode,
                    'box_pack_size' => ! empty($data['box_pack_size']) ? (int) $data['box_pack_size'] : null,
                    'items' => $data['items'] ?? null,
                ];
            }
        }

        if (! empty($errors)) {
            $firstOrder = ! empty($orderIds[0]) ? $ordersById->get($orderIds[0]) : null;
            $firstErrMsg = collect($errors)->flatten()->first() ?? 'Validation error';
            $shipmozoInfo = $this->formatShipmozoFailure($firstOrder, (string) $firstErrMsg);

            return response()->json([
                'success' => false,
                'message' => $shipmozoInfo['order_created_on_shipmozo'] ? $shipmozoInfo['message'] : $firstErrMsg,
                'order_created_on_shipmozo' => $shipmozoInfo['order_created_on_shipmozo'],
                'ship_id' => $shipmozoInfo['ship_id'],
                'reference_id' => $shipmozoInfo['reference_id'],
                'errors' => $errors,
            ], 422);
        }

        $results = [];
        $failed = [];

        $json = Setting::getValue('courier_partners', '[]');
        $partners = json_decode($json, true) ?: [];

        // Group valid bookings by courier partner
        $bluedartList = [];
        $marutiList = [];
        $shipmozoList = [];

        foreach ($ordersToBook as $booking) {
            $courier = $booking['courier_name'];
            $cleanCourier = strtolower(str_replace(' ', '', $courier));

            $targetPartner = null;
            if ($courier !== 'auto') {
                $targetPartner = collect($partners)->first(function ($p) use ($cleanCourier) {
                    $cleanName = strtolower(str_replace(' ', '', $p['name'] ?? ''));

                    return stripos($cleanName, $cleanCourier) !== false || stripos($cleanCourier, $cleanName) !== false;
                });
            }

            $partnerName = strtolower($targetPartner['name'] ?? $courier);

            if (stripos($partnerName, 'blue') !== false || stripos($partnerName, 'dart') !== false) {
                $bluedartList[] = array_merge($booking, ['partner' => $targetPartner]);
            } elseif (stripos($partnerName, 'maruti') !== false || stripos($partnerName, 'shree') !== false) {
                $marutiList[] = array_merge($booking, ['partner' => $targetPartner]);
            } else {
                $shipmozoList[] = array_merge($booking, ['partner' => $targetPartner]);
            }
        }

        // ── 1. Process Blue Dart Bulk API ─────────────────────────────────
        if (! empty($bluedartList)) {
            try {
                DB::transaction(function () use ($bluedartList, $partners, &$results) {
                    $firstPartner = $bluedartList[0]['partner'] ?? null;
                    $activePartner = $this->resolveActivePartnerConfig($firstPartner, $partners, 'blue');
                    $warehouse = Warehouse::where('warehouse_id', $activePartner['warehouse_id'] ?? null)->first();

                    $items = [];
                    foreach ($bluedartList as $b) {
                        $bOrder = $b['order'];
                        $bSyncedItems = $bOrder->syncBookingItems($b['box_pack_size'] ?? null, $b['items'] ?? null);
                        $b['synced_items'] = $bSyncedItems;
                        $items[] = [
                            'order' => $bOrder,
                            'booking' => $b,
                            'warehouse' => $warehouse,
                        ];
                    }

                    Log::info('bulkCreateShipments: Processing '.count($items).' orders via Blue Dart Bulk API.');
                    $bulkRes = $this->blueDart->generateBulkWaybills($activePartner, $items);
                    if (! $bulkRes['success']) {
                        Log::error('bulkCreateShipments: Blue Dart bulk booking failed: '.($bulkRes['message'] ?? ''));
                        throw new \RuntimeException($bulkRes['message'] ?? 'Blue Dart bulk booking failed.');
                    }

                    $rawResults = $bulkRes['results'] ?? [];
                    foreach ($bluedartList as $idx => $b) {
                        $order = $b['order'];
                        $courier = $b['courier_name'];
                        $resItem = $rawResults[$idx] ?? [];
                        $awb = $resItem['AWBNo'] ?? $resItem['awb'] ?? null;
                        $pickupPincode = (string) ($warehouse?->pincode ?? $activePartner['pincode'] ?? 412201);
                        $originState = Order::getStateFromPincode($pickupPincode);
                        $destState = $order->extracted_state ?: Order::getStateFromPincode((string) $b['pincode']);

                        $rateDetails = $this->blueDart->calculateRate(
                            $activePartner,
                            $pickupPincode,
                            (string) $b['pincode'],
                            $b['weight'],
                            $b['length'],
                            $b['width'],
                            $b['height'],
                            false, // isCod
                            0.0,   // orderAmount
                            false, // isRvp
                            $originState,
                            $destState
                        );
                        $shippingCost = round(floatval($rateDetails['rate'] ?? 0), 2);

                        $log = ShipmentLog::create([
                            'order_id' => $order->id,
                            'shipment_status' => 'booked',
                            'tracking_number' => $awb,
                            'courier_name' => $courier,
                            'pickup_date' => now()->toDateString(),
                            'awb_response' => $resItem,
                            'remarks' => 'Shipment booked via Blue Dart Bulk API.',
                            'metadata' => [
                                'pincode' => $b['pincode'],
                                'rate' => $shippingCost,
                                'dimensions' => ['length' => $b['length'], 'width' => $b['width'], 'height' => $b['height']],
                                'weight' => $b['weight'],
                                'box_pack_size' => $b['box_pack_size'] ?? max(1, (int) ($order->items()->value('quantity') ?? 1)),
                                'items' => $order->items()->get()->toArray(),
                                'booked_by' => auth()->id(),
                            ],
                        ]);

                        $orderStatus = $order->status === 'pending' ? 'processing' : $order->status;
                        $order->update([
                            'status' => $orderStatus,
                            'courier_name' => $courier,
                            'shipment_status' => 'booked',
                            'awb_number' => $awb,
                            'shipment_id' => $log->id,
                            'shipping_cost' => $order->calculateNewShippingCost($shippingCost),
                            'length' => $b['length'],
                            'width' => $b['width'],
                            'height' => $b['height'],
                            'weight' => $b['weight'],
                            'pincode' => $b['pincode'],
                        ]);

                        $this->documents->generateLabel($order, null);

                        $results[] = [
                            'order_id' => $order->id,
                            'order_number' => $order->order_number,
                            'tracking_number' => $awb,
                            'courier_name' => $courier,
                            'rate' => $shippingCost,
                            'label_ready' => true,
                            'tracking_url' => $order->tracking_url,
                        ];
                    }
                });
            } catch (\Throwable $e) {
                Log::error("bulkCreateShipments: Blue Dart batch failed: {$e->getMessage()}");
                foreach ($bluedartList as $b) {
                    $failed[] = [
                        'order_id' => $b['order']->id,
                        'order_number' => $b['order']->order_number,
                        'courier_name' => $b['courier_name'],
                        'error' => $e->getMessage(),
                    ];
                }
            }
        }

        // ── 2. Process Shree Maruti Bulk API ──────────────────────────────
        if (! empty($marutiList)) {
            try {
                DB::transaction(function () use ($marutiList, $partners, &$results, &$failed) {
                    $firstPartner = $marutiList[0]['partner'] ?? null;
                    $activePartner = $this->resolveActivePartnerConfig($firstPartner, $partners, 'maruti');

                    $authRes = $this->shreeMaruti->authenticate($activePartner);
                    if (! $authRes['success'] || empty($authRes['token'])) {
                        $env = $activePartner['active_environment'] ?? 'test';
                        if ($env === 'test' || app()->environment('testing')) {
                            $token = 'mock-maruti-token-123';
                        } else {
                            Log::error('bulkCreateShipments: Shree Maruti auth failed.');
                            throw new \RuntimeException('Shree Maruti Auth Error: '.($authRes['message'] ?? 'Failed to authenticate.'));
                        }
                    } else {
                        $token = $authRes['token'];
                    }

                    $bookingsData = [];
                    $assignedAwbs = [];
                    $assignedIds = [];

                    foreach ($marutiList as $b) {
                        $order = $b['order'];
                        $b['synced_items'] = $order->syncBookingItems($b['box_pack_size'] ?? null, $b['items'] ?? null);
                        $awbRecord = MarutiAwb::query()
                            ->where('status', 'available')
                            ->whereNotIn('id', $assignedIds)
                            ->orderBy('id', 'asc')
                            ->first();
                        if (! $awbRecord) {
                            Log::error("bulkCreateShipments: No available AWB in inventory for Order #{$order->id}.");
                            throw new \RuntimeException("No available AWB in Shree Maruti inventory for Order #{$order->id}.");
                        }

                        $assignedIds[] = $awbRecord->id;
                        $docRefNo = $awbRecord->awb_number;
                        $bookingData = $this->shreeMaruti->prepareBookingData($order, $docRefNo, $b);
                        $bookingsData[] = $bookingData;

                        $assignedAwbs[$order->id] = [
                            'record' => $awbRecord,
                            'docRefNo' => $docRefNo,
                            'booking' => $b,
                        ];
                    }

                    Log::info('bulkCreateShipments: Processing '.count($bookingsData).' orders via Shree Maruti Bulk API.');
                    $bulkRes = $this->shreeMaruti->insertBulkBooking($activePartner, $token, $bookingsData);
                    $resultsByDoc = $bulkRes['results_by_doc'] ?? [];

                    if (! $bulkRes['success'] && empty($resultsByDoc)) {
                        Log::error('bulkCreateShipments: Shree Maruti bulk booking failed.');
                        throw new \RuntimeException('Shree Maruti Bulk Booking Error: '.($bulkRes['message'] ?? 'Failed to insert bulk booking.'));
                    }

                    $anyMarutiSuccess = false;
                    $marutiErrors = [];

                    foreach ($marutiList as $b) {
                        $order = $b['order'];
                        $courier = $b['courier_name'];
                        $awbInfo = $assignedAwbs[$order->id];
                        $awbRecord = $awbInfo['record'];
                        $awb = $awbInfo['docRefNo'];

                        $itemResult = $resultsByDoc[$awb] ?? null;
                        $itemSuccess = $itemResult ? ($itemResult['success'] ?? false) : ($bulkRes['success'] ?? false);
                        $itemMsg = $itemResult ? ($itemResult['message'] ?? 'Booking failed.') : ($bulkRes['message'] ?? 'Booking failed.');

                        if (! $itemSuccess) {
                            Log::error("bulkCreateShipments: Shree Maruti booking failed for Order #{$order->id} (AWB #{$awb}): {$itemMsg}");
                            $isDuplicateAwb = (
                                stripos($itemMsg, 'already exist') !== false ||
                                stripos($itemMsg, 'already exists') !== false ||
                                stripos($itemMsg, 'already booked') !== false ||
                                stripos($itemMsg, 'duplicate') !== false ||
                                (stripos($itemMsg, 'reference number') !== false && stripos($itemMsg, 'exist') !== false)
                            );
                            if ($isDuplicateAwb) {
                                $awbRecord->update(['status' => 'cancelled', 'order_id' => $order->id, 'assigned_at' => now()]);
                            } else {
                                $awbRecord->update(['status' => 'available', 'order_id' => null, 'assigned_at' => null]);
                            }
                            $marutiErrors[] = "Order #{$order->order_number}: ".trim($itemMsg);
                            $failed[] = [
                                'order_id' => $order->id,
                                'order_number' => $order->order_number,
                                'courier_name' => $courier,
                                'error' => trim($itemMsg),
                            ];

                            continue;
                        }

                        $anyMarutiSuccess = true;

                        $awbRecord->update([
                            'status' => 'used',
                            'order_id' => $order->id,
                            'assigned_at' => now(),
                        ]);

                        $pickupPin = intval($activePartner['pincode'] ?? 412201);
                        $rateRes = $this->shreeMaruti->calculateRate($activePartner, $token, [
                            'from_pincode' => $pickupPin,
                            'to_pincode' => $b['pincode'],
                            'weight_grams' => $b['weight'],
                            'length' => $b['length'] ?? 10,
                            'width' => $b['width'] ?? 10,
                            'height' => $b['height'] ?? 10,
                        ]);
                        $shippingCost = ($rateRes['success'] ?? false) ? round(floatval($rateRes['rate'] ?? 0), 2) : 0.00;

                        $log = ShipmentLog::create([
                            'order_id' => $order->id,
                            'shipment_status' => 'booked',
                            'tracking_number' => $awb,
                            'courier_name' => $courier,
                            'pickup_date' => now()->toDateString(),
                            'awb_response' => $itemResult['raw'] ?? ($bulkRes['data'] ?? []),
                            'remarks' => 'Shipment booked via Shree Maruti Bulk API.',
                            'metadata' => [
                                'pincode' => $b['pincode'],
                                'rate' => $shippingCost,
                                'dimensions' => ['length' => $b['length'], 'width' => $b['width'], 'height' => $b['height']],
                                'weight' => $b['weight'],
                                'box_pack_size' => $b['box_pack_size'] ?? max(1, (int) ($order->items()->value('quantity') ?? 1)),
                                'items' => $order->items()->get()->toArray(),
                                'booked_by' => auth()->id(),
                            ],
                        ]);

                        $orderStatus = $order->status === 'pending' ? 'processing' : $order->status;
                        $order->update([
                            'status' => $orderStatus,
                            'courier_name' => $courier,
                            'shipment_status' => 'booked',
                            'awb_number' => $awb,
                            'shipment_id' => $log->id,
                            'shipping_cost' => $order->calculateNewShippingCost($shippingCost),
                            'length' => $b['length'],
                            'width' => $b['width'],
                            'height' => $b['height'],
                            'weight' => $b['weight'],
                            'pincode' => $b['pincode'],
                        ]);

                        $this->documents->generateLabel($order, null);

                        $results[] = [
                            'order_id' => $order->id,
                            'order_number' => $order->order_number,
                            'tracking_number' => $awb,
                            'courier_name' => $courier,
                            'rate' => $shippingCost,
                            'label_ready' => true,
                            'tracking_url' => $order->tracking_url,
                        ];
                    }

                    if (! $anyMarutiSuccess && ! empty($marutiErrors)) {
                        throw new \RuntimeException('Shree Maruti Bulk Booking Error: '.implode(' | ', $marutiErrors));
                    }
                });
            } catch (\Throwable $e) {
                Log::error("bulkCreateShipments: Shree Maruti batch failed: {$e->getMessage()}");
                foreach ($marutiList as $b) {
                    $alreadyFailed = collect($failed)->contains('order_id', $b['order']->id);
                    if (! $alreadyFailed) {
                        $failed[] = [
                            'order_id' => $b['order']->id,
                            'order_number' => $b['order']->order_number,
                            'courier_name' => $b['courier_name'],
                            'error' => $e->getMessage(),
                        ];
                    }
                }
            }
        }

        // ── 3. Process Shipmozo & Individual Couriers Sequentially ─────────
        if (! empty($shipmozoList)) {
            foreach ($shipmozoList as $booking) {
                $order = $booking['order'];
                $courier = $booking['courier_name'];

                try {
                    $syncedItems = $order->syncBookingItems($booking['box_pack_size'] ?? null, $booking['items'] ?? null);
                    $booking['synced_items'] = $syncedItems;
                    $activePartner = $this->resolveActivePartnerConfig($booking['partner'] ?? null, $partners, 'shipmozo');

                    Log::info("bulkCreateShipments: Booking via Shipmozo API for Order ID: {$order->id}");
                    $bookResult = $this->shipmozo->generateWaybill($activePartner, $booking, $order);
                    if (! ($bookResult['success'] ?? false)) {
                        // Persist ship_id and reference_id so subsequent attempts skip push-order and avoid duplicates
                        if (! empty($order->ship_id) || ! empty($order->reference_id)) {
                            $order->forceFill([
                                'ship_id' => $order->ship_id,
                                'reference_id' => $order->reference_id,
                                'shipment_status' => 'not_booked',
                            ])->saveQuietly();
                        }

                        Log::error("bulkCreateShipments: Shipmozo booking failed for Order ID {$order->id}: ".($bookResult['message'] ?? 'Unknown error'));
                        throw new \RuntimeException($bookResult['message'] ?? 'Shipmozo booking failed.');
                    }

                    DB::transaction(function () use ($booking, $order, $courier, $bookResult, $syncedItems, &$results) {
                        $awb = $bookResult['awb'] ?? null;
                        $awbResponse = $bookResult['raw_response'] ?? [];

                        // Fallback for non-integrated couriers
                        if (! $awb) {
                            $awb = 'PENDING-'.strtoupper(substr(preg_replace('/\s+/', '', $courier), 0, 4)).'-'.mt_rand(100000, 999999);
                        }

                        $shippingCost = floatval($bookResult['rate'] ?? 0);
                        if ($shippingCost <= 0) {
                            $rateCalc = $this->calculateRateForOrder($booking['length'], $booking['width'], $booking['height'], $booking['weight'], $booking['pincode'], $courier, 412201, $order->id);
                            $shippingCost = round(floatval($rateCalc['rate'] ?? 0), 2);
                        } else {
                            $shippingCost = round($shippingCost, 2);
                        }

                        $log = ShipmentLog::create([
                            'order_id' => $order->id,
                            'shipment_status' => 'booked',
                            'tracking_number' => $awb,
                            'courier_name' => $courier,
                            'pickup_date' => now()->toDateString(),
                            'awb_response' => $awbResponse ?? null,
                            'remarks' => 'Shipment booked via Bulk Shipment.',
                            'metadata' => [
                                'pincode' => $booking['pincode'],
                                'rate' => $shippingCost,
                                'dimensions' => [
                                    'length' => $booking['length'],
                                    'width' => $booking['width'],
                                    'height' => $booking['height'],
                                ],
                                'weight' => $booking['weight'],
                                'box_pack_size' => $booking['box_pack_size'] ?? max(1, (int) ($syncedItems[0]['quantity'] ?? 1)),
                                'items' => $syncedItems,
                                'booked_by' => auth()->id(),
                            ],
                        ]);

                        $orderStatus = $order->status === 'pending' ? 'processing' : $order->status;
                        $order->update([
                            'status' => $orderStatus,
                            'courier_name' => $courier,
                            'shipment_status' => 'booked',
                            'awb_number' => $awb,
                            'shipment_id' => $log->id,
                            'shipping_cost' => $order->calculateNewShippingCost($shippingCost),
                            'length' => $booking['length'],
                            'width' => $booking['width'],
                            'height' => $booking['height'],
                            'weight' => $booking['weight'],
                            'pincode' => $booking['pincode'],
                        ]);

                        $this->documents->generateLabel($order, null);

                        $results[] = [
                            'order_id' => $order->id,
                            'order_number' => $order->order_number,
                            'tracking_number' => $awb,
                            'courier_name' => $courier,
                            'rate' => $shippingCost,
                            'label_ready' => true,
                            'tracking_url' => $order->tracking_url,
                        ];
                    });
                } catch (\Throwable $e) {
                    // Safety: Ensure ship_id and reference_id are persisted if the order was pushed to Shipmozo
                    if (! empty($order->ship_id) || ! empty($order->reference_id)) {
                        $order->forceFill([
                            'ship_id' => $order->ship_id,
                            'reference_id' => $order->reference_id,
                            'shipment_status' => 'not_booked',
                        ])->saveQuietly();
                    }

                    Log::error("bulkCreateShipments: Exception while booking Shipmozo order #{$order->id}: {$e->getMessage()}");
                    $shipmozoInfo = $this->formatShipmozoFailure($order, $e->getMessage());
                    $failed[] = [
                        'order_id' => $order->id,
                        'order_number' => $order->order_number,
                        'courier_name' => $courier,
                        'order_created_on_shipmozo' => $shipmozoInfo['order_created_on_shipmozo'],
                        'ship_id' => $shipmozoInfo['ship_id'],
                        'reference_id' => $shipmozoInfo['reference_id'],
                        'error' => $shipmozoInfo['message'],
                    ];
                }
            }
        }

        $bookedCount = count($results);
        $failedCount = count($failed);

        Log::info("bulkCreateShipments: Completed bulk booking. Success: {$bookedCount}, Failed: {$failedCount}.");

        if ($bookedCount === 0 && $failedCount > 0) {
            return response()->json([
                'success' => false,
                'message' => 'All shipment bookings failed.',
                'results' => [],
                'failed' => $failed,
            ], 422);
        }

        $message = "{$bookedCount} shipment(s) booked successfully.";
        if ($failedCount > 0) {
            $message .= " {$failedCount} shipment(s) failed.";
        }

        return response()->json([
            'success' => true,
            'message' => $message,
            'results' => $results,
            'failed' => $failed,
        ]);
    }

    /**
     * Format courier booking failure message when Shipmozo already created the order (ship_id/reference_id).
     *
     * @return array{order_created_on_shipmozo: bool, ship_id: ?string, reference_id: ?string, message: string}
     */
    private function formatShipmozoFailure(?Order $order, string $rawMessage): array
    {
        $orderCreatedOnShipmozo = $order !== null && (! empty($order->ship_id) || ! empty($order->reference_id));
        $message = $rawMessage;

        if ($orderCreatedOnShipmozo) {
            $isServiceabilityOrAssign = stripos($rawMessage, 'serviceable') !== false
                || stripos($rawMessage, 'could not be assigned') !== false
                || stripos($rawMessage, 'assign-courier') !== false;

            $message = $isServiceabilityOrAssign
                ? 'Selected courier is not serviceable, but your order is created on Shipmozo.'
                : 'Shipment could not be assigned, but your order is created on Shipmozo.';

            if (! empty($order->ship_id)) {
                $message .= " (Shipmozo Order ID: {$order->ship_id})";
            }
            if ($rawMessage !== '') {
                $message .= " [{$rawMessage}]";
            }
        }

        return [
            'order_created_on_shipmozo' => $orderCreatedOnShipmozo,
            'ship_id' => $order?->ship_id ? (string) $order->ship_id : null,
            'reference_id' => $order?->reference_id ? (string) $order->reference_id : null,
            'message' => $message,
        ];
    }

    /**
     * Helper to resolve active partner environment configuration.
     */
    private function resolveActivePartnerConfig(?array $targetPartner, array $partners, string $keyword): array
    {
        if (! $targetPartner) {
            $targetPartner = Setting::getCourierPartner($keyword)
                ?? collect($partners)->first(fn ($p) => stripos($p['name'] ?? '', $keyword) !== false)
                ?? [];
        }
        $env = $targetPartner['active_environment'] ?? config('app.courier_default_env', 'production');
        $envConfig = $targetPartner[$env] ?? $targetPartner['production'] ?? [];

        return array_merge($targetPartner, $envConfig, [
            'id' => $targetPartner['id'] ?? '',
            'name' => $targetPartner['name'] ?? '',
        ]);
    }

    /**
     * Validates a single order's required fields before shipment booking.
     * Returns an array of error strings, empty if valid.
     */
    private function validateOrderForShipment(Order $order): array
    {
        $errors = [];

        if ($order->rto_decision === 'closed') {
            $errors[] = 'Order shipment has been discarded / closed';
        }

        if (empty(trim($order->customer_name ?? ''))) {
            $errors[] = 'Customer Name is required';
        }

        $phone = trim($order->customer_phone ?? '');
        if (empty($phone)) {
            $errors[] = 'Mobile number is required';
        }

        if (empty(trim($order->shipping_address ?? ''))) {
            $errors[] = 'Shipping Address is required';
        }

        $pincode = trim($order->pincode ?? '');
        if (empty($pincode) || ! preg_match('/^\d{6}$/', $pincode)) {
            $errors[] = 'Valid 6-digit Pincode is required';
        }

        return $errors;
    }

    public function syncTrackingStatus(
        Request $request,
        ShipmentServiceInterface $shipping
    ): JsonResponse {
        $request->validate([
            'order_id' => ['nullable', 'integer', 'exists:orders,id'],
            'order_ids' => ['nullable', 'array'],
            'order_ids.*' => ['integer', 'exists:orders,id'],
        ]);

        $orderId = $request->input('order_id');
        $orderIds = $request->input('order_ids');

        if ($orderId) {
            $order = Order::findOrFail($orderId);
            $newStatus = $shipping->syncTrackingStatus($order);

            return response()->json([
                'success' => true,
                'results' => [
                    [
                        'order_id' => $order->id,
                        'order_number' => $order->order_number,
                        'status' => $newStatus,
                    ],
                ],
            ]);
        }

        if ($orderIds) {
            $results = [];
            $orders = Order::whereIn('id', $orderIds)->get();
            foreach ($orders as $order) {
                $newStatus = $shipping->syncTrackingStatus($order);
                $results[] = [
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'status' => $newStatus,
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
