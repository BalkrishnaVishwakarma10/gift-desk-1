<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Project;
use App\Models\ShipmentLog;
use App\Services\BlueDartService;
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
        $volumetricWeight = ($length * $width * $height) / 5000;
        $chargeableWeight = max($weightKg, $volumetricWeight);

        // Resolve pickup pincode from warehouse
        $pickupPincode = 412201;
        if ($warehouseCode) {
            $wh = \App\Models\Warehouse::where('warehouse_id', $warehouseCode)->first();
            if ($wh && !empty($wh->address_pincode)) {
                $pickupPincode = (int) $wh->address_pincode;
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

                $shipmozoRates = Cache::remember($cacheKey, 120, function () use ($baseUrl, $publicKey, $privateKey, $pickupPincode, $pincode, $weight, $length, $width, $height) {
                    try {
                        $response = Http::withoutVerifying()
                            ->withHeaders([
                                'public-key'  => $publicKey,
                                'private-key' => $privateKey,
                            ])
                            ->timeout(10)
                            ->post($baseUrl . '/rate-calculator', [
                                'order_id'         => '',
                                'pickup_pincode'   => $pickupPincode,
                                'delivery_pincode' => (int)$pincode,
                                'payment_type'     => 'PREPAID',
                                'shipment_type'    => 'FORWARD',
                                'order_amount'     => 1000,
                                'type_of_package'  => 'SPS',
                                'rov_type'         => 'ROV_OWNER',
                                'cod_amount'       => '',
                                'weight'           => $weight,
                                'dimensions'       => [
                                    [
                                        'no_of_box' => '1',
                                        'length'    => (string)$length,
                                        'width'     => (string)$width,
                                        'height'    => (string)$height,
                                    ],
                                ],
                            ]);

                        if ($response->successful()) {
                            $data = $response->json();
                            Log::info('Shipmozo response: ', ['data' => $data,]);
                            if (isset($data['result']) && $data['result'] == '1' && is_array($data['data'])) {
                                return $data['data'];
                            }
                        }
                    } catch (\Throwable $e) {
                        \Illuminate\Support\Facades\Log::warning('[checkRatesSample] Shipmozo rate error: ' . $e->getMessage());
                    }
                    return [];
                });

                foreach ($shipmozoRates as $item) {
                    $etaDays = (int) filter_var($item['estimated_delivery'] ?? '3', FILTER_SANITIZE_NUMBER_INT) ?: 3;
                    $couriers[] = [
                        'courier'     => $name,
                        'service'     => $item['name'] ?? 'Shipmozo',
                        'serviceable' => true,
                        'eta'         => 'ETA ' . ($item['estimated_delivery'] ?? '—'),
                        'rate'        => round(floatval($item['total_charges'] ?? 0), 2),
                        'note'        => null,
                        'source'      => 'api',
                        'partner'     => 'Shipmozo',
                    ];
                }
            }

            /*
            // ── Shree Maruti ─────────────────────────────────────────────
            elseif (stripos($name, 'maruti') !== false) {
                $baseUrl    = rtrim($envConfig['api_base_url'] ?? '', '/');
                $clientCode = $envConfig['client_code'] ?? $envConfig['public_key'] ?? '';
                $secretKey  = $envConfig['private_key'] ?? '';
                $username   = $envConfig['username']    ?? '';
                $password   = $envConfig['password']    ?? '';

                if (empty($baseUrl) || empty($clientCode)) {
                    continue; // not configured
                }

                $cacheKey = 'rate_maruti_' . md5("{$pickupPincode}_{$pincode}_{$weight}");

                $marutiRates = Cache::remember($cacheKey, 120, function () use ($baseUrl, $clientCode, $secretKey, $username, $password, $pickupPincode, $pincode, $weightKg) {
                    try {
                        // Step 1: Login to get token
                        $loginResp = Http::withoutVerifying()
                            ->withHeaders([
                                'clientcode' => $clientCode,
                                'secretkey'  => $secretKey,
                                'Content-Type' => 'application/json',
                            ])
                            ->timeout(10)
                            ->post($baseUrl . '/login', [
                                'login_username' => $username,
                                'login_password' => $password,
                            ]);

                        if (!$loginResp->successful()) {
                            return [];
                        }

                        $loginData = $loginResp->json();
                        $token     = $loginData['data']['token'] ?? $loginData['token'] ?? '';

                        if (empty($token)) {
                            return [];
                        }

                        // Step 2: Fetch rates
                        $rateResp = Http::withoutVerifying()
                            ->withHeaders([
                                'clientcode'    => $clientCode,
                                'secretkey'     => $secretKey,
                                'Authorization' => 'Bearer ' . $token,
                                'Content-Type'  => 'application/json',
                            ])
                            ->timeout(10)
                            ->post($baseUrl . '/rate-calculator', [
                                'from_pincode' => (string)$pickupPincode,
                                'to_pincode'   => (string)$pincode,
                                'weight'       => $weightKg,
                                'payment_type' => 'prepaid',
                            ]);

                        if ($rateResp->successful()) {
                            $rd = $rateResp->json();
                            if (!empty($rd['data']) && is_array($rd['data'])) {
                                return $rd['data'];
                            }
                        }
                    } catch (\Throwable $e) {
                        \Illuminate\Support\Facades\Log::warning('[checkRatesSample] Shree Maruti rate error: ' . $e->getMessage());
                    }
                    return [];
                });

                foreach ($marutiRates as $item) {
                    $couriers[] = [
                        'courier'     => 'Shree Maruti',
                        'service'     => $item['service_name'] ?? $item['name'] ?? 'Standard',
                        'serviceable' => true,
                        'eta'         => 'ETA ' . ($item['estimated_days'] ?? $item['eta'] ?? '—') . ' Days',
                        'rate'        => round(floatval($item['total_amount'] ?? $item['rate'] ?? 0), 2),
                        'note'        => null,
                        'source'      => 'api',
                        'partner'     => 'Shree Maruti',
                    ];
                }

                // If Shree Maruti returned nothing, show as non-serviceable
                if (empty($marutiRates)) {
                    $couriers[] = [
                        'courier'     => 'Shree Maruti',
                        'service'     => 'Standard',
                        'serviceable' => false,
                        'eta'         => null,
                        'rate'        => 0,
                        'note'        => 'Not serviceable or credentials not configured.',
                        'source'      => 'api',
                        'partner'     => 'Shree Maruti',
                    ];
                }
            }
            */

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

                // Rate: Blue Dart doesn't expose a public rate API — use standard slab
                $calcRate = function (float $base, float $add) use ($chargeableWeight): float {
                    if ($chargeableWeight <= 0.5) return $base;
                    $extra = ceil(($chargeableWeight - 0.5) / 0.5);
                    return round($base + ($extra * $add), 2);
                };

                $etaStr = $isServiceable && $transitInfo
                    ? 'ETA ' . ($transitInfo['expected_delivery'] ?? '3 Days')
                    : null;

                $couriers[] = [
                    'courier'     => 'Blue Dart',
                    'service'     => 'Surface',
                    'serviceable' => $isServiceable,
                    'eta'         => $etaStr,
                    'rate'        => $isServiceable ? $calcRate(20.00, 12.00) : 0,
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
        $pickupPincode = 411001; // default fallback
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

            $rateResult = Cache::remember($cacheKey, 60, function () use ($length, $width, $height, $weight, $pincode, $selectedCourier, $pickupPincode) {
                return $this->calculateRateForOrder($length, $width, $height, $weight, $pincode, $selectedCourier, $pickupPincode);
            });

            $results[$orderId] = $rateResult;
        }

        return response()->json($results);
    }

    private function fetchRatesFromShipmozo(array $activePartner, int $pickupPincode, int $deliveryPincode, float $weight, float $length, float $width, float $height): array
    {
        $url = rtrim($activePartner['api_base_url'], '/') . '/rate-calculator';

        try {
            $payload = [
                "order_id" => "", 
                "pickup_pincode" => $pickupPincode, 
                "delivery_pincode" => $deliveryPincode, 
                "payment_type" => "PREPAID", 
                "shipment_type" => "FORWARD", 
                "order_amount" => 1000, 
                "type_of_package" => "SPS", 
                "rov_type" => "ROV_OWNER", 
                "cod_amount" => "", 
                "weight" => $weight, 
                "dimensions" => [ 
                    [ 
                        "no_of_box" => "1", 
                        "length" => (string)$length, 
                        "width" => (string)$width, 
                        "height" => (string)$height 
                    ] 
                ] 
            ];

            $response = Http::withoutVerifying()
                ->withHeaders([
                    'public-key'  => $activePartner['public_key'],
                    'private-key' => $activePartner['private_key'],
                ])
                ->timeout(10)
                ->post($url, $payload);

            if ($response->successful()) {
                $resData = $response->json();
                if (isset($resData['result']) && $resData['result'] == '1' && is_array($resData['data'])) {
                    $list = [];
                    foreach ($resData['data'] as $courierItem) {
                        $list[] = [
                            'name'        => $courierItem['name'] ?? 'Unknown Courier',
                            'serviceable' => true,
                            'rate'        => floatval($courierItem['total_charges'] ?? 0),
                            'eta'         => $courierItem['estimated_delivery'] ?? '—',
                            'eta_days'    => (int)filter_var($courierItem['estimated_delivery'] ?? '3', FILTER_SANITIZE_NUMBER_INT) ?: 3
                        ];
                    }
                    return $list;
                }
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error("Shipmozo Rate Error: " . $e->getMessage());
        }

        return [];
    }

    private function calculateRateForOrder(float $length, float $width, float $height, float $weight, string $pincode, string $courier, int $pickupPincode = 411001): array
    {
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
            
            $weightKg = $weight / 1000;
            $volumetricWeight = ($length * $width * $height) / 5000;
            $chargeableWeight = max($weightKg, $volumetricWeight);
            
            $calcRate = function($baseCost, $additionalCost) use ($chargeableWeight) {
                if ($chargeableWeight <= 0.5) {
                    return $baseCost;
                }
                $extraHalfKgs = ceil(($chargeableWeight - 0.5) / 0.5);
                return $baseCost + ($extraHalfKgs * $additionalCost);
            };

            $couriers = [
                'Blue Dart' => [
                    'name' => 'Blue Dart',
                    'serviceable' => $isServiceable,
                    'rate' => $calcRate(50.00, 20.00),
                    'eta_days' => 3,
                    'eta' => '3 days'
                ]
            ];
        } else {
            // Query live Shipmozo API
            $apiCouriers = $activePartner ? $this->fetchRatesFromShipmozo($activePartner, $pickupPincode, (int)$pincode, $weight, $length, $width, $height) : [];
            $couriers = $apiCouriers;
        }

        // if (empty($couriers)) {
        //     // Local calculation fallback
        //     $firstDigit = $pincode[0];
        //     $isOdd = ((int)$firstDigit % 2 !== 0);
        //     $weightKg = $weight / 1000;
        //     $volumetricWeight = ($length * $width * $height) / 5000;
        //     $chargeableWeight = max($weightKg, $volumetricWeight);

        //     $calcRate = function($baseCost, $additionalCost) use ($chargeableWeight) {
        //         if ($chargeableWeight <= 0.5) {
        //             return $baseCost;
        //         }
        //         $extraHalfKgs = ceil(($chargeableWeight - 0.5) / 0.5);
        //         return $baseCost + ($extraHalfKgs * $additionalCost);
        //     };

        //     $couriers = [
        //         // 'Shree Maruti' => [
        //         //     'name' => 'Shree Maruti',
        //         //     'serviceable' => $isOdd,
        //         //     'rate' => $calcRate(35.00, 10.00),
        //         //     'eta_days' => 7,
        //         //     'eta' => '7 days'
        //         // ],
        //         'Bluedart' => [
        //             'name' => 'Blue Dart',
        //             'serviceable' => !$isOdd,
        //             'rate' => $calcRate(50.00, 20.00),
        //             'eta_days' => 3,
        //             'eta' => '3 days'
        //         ],
        //         'Shipmozo' => [
        //             'name' => 'Shipmozo',
        //             'serviceable' => in_array($firstDigit, ['3', '4', '5'], true),
        //             'rate' => $calcRate(43.66, 12.00),
        //             'eta_days' => 3,
        //             'eta' => '3 days'
        //         ]
        //     ];
        // }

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
                    $warehouse    = \App\Models\Warehouse::where('warehouse_id', $activePartner['warehouse_id'] ?? null)->first();
                    $bookResult   = $this->blueDart->generateWaybill($activePartner, $booking, $order, $warehouse);
                    if (!$bookResult['success']) {
                        throw new \RuntimeException($bookResult['message']);
                    }
                    $awb             = $bookResult['awb'];
                    $labelPdfContent = $bookResult['label_pdf_content'] ?? null;
                    $awbResponse     = $bookResult['raw_response']      ?? [];
                }

                // For non-Blue Dart couriers (Shipmozo, Shree Maruti) — AWB is assigned later by courier
                if (!$awb) {
                    $awb = 'PENDING-' . strtoupper(substr(preg_replace('/\s+/', '', $courier), 0, 4)) . '-' . mt_rand(100000, 999999);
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
        $pickupPincode = 411001; // default fallback
        if ($warehouseCode) {
            $wh = \App\Models\Warehouse::where('warehouse_id', $warehouseCode)->first();
            if ($wh) {
                $pickupPincode = (int)$wh->pincode;
            }
        }

        // Resolve Shipmozo partner configuration once
        $json = \App\Models\Setting::getValue('courier_partners', '[]');
        $partners = json_decode($json, true) ?: [];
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

        foreach ($orders as $o) {
            $orderId = (int)$o['id'];
            $length = floatval($o['length']);
            $width = floatval($o['width']);
            $height = floatval($o['height']);
            $weight = floatval($o['weight']);
            $pincode = trim($o['pincode']);

            if ($length <= 0 || $width <= 0 || $height <= 0 || $weight <= 0 || !preg_match('/^\d{6}$/', $pincode)) {
                $results[$orderId] = [];
                continue;
            }

            // Query live Shipmozo API
            $apiCouriers = $shipmozoPartner ? $this->fetchRatesFromShipmozo($shipmozoPartner, $pickupPincode, (int)$pincode, $weight, $length, $width, $height) : [];

            if (!empty($apiCouriers)) {
                $results[$orderId] = $apiCouriers;
            } else {
                // Fallback to local calculation
                $firstDigit = $pincode[0];
                $isOdd = ((int)$firstDigit % 2 !== 0);
                $weightKg = $weight / 1000;
                $volumetricWeight = ($length * $width * $height) / 5000;
                $chargeableWeight = max($weightKg, $volumetricWeight);

                $calcRate = function($baseCost, $additionalCost) use ($chargeableWeight) {
                    if ($chargeableWeight <= 0.5) {
                        return $baseCost;
                    }
                    $extraHalfKgs = ceil(($chargeableWeight - 0.5) / 0.5);
                    return $baseCost + ($extraHalfKgs * $additionalCost);
                };

                $results[$orderId] = [
                    /*
                    [
                        'name' => 'Shree Maruti',
                        'serviceable' => $isOdd,
                        'rate' => $calcRate(35.00, 10.00),
                        'eta' => '7 days',
                        'eta_days' => 7
                    ],
                    */
                    [
                        'name' => 'Blue Dart',
                        'serviceable' => !$isOdd,
                        'rate' => $calcRate(50.00, 20.00),
                        'eta' => '3 days',
                        'eta_days' => 3
                    ],
                    [
                        'name' => 'Shipmozo',
                        'serviceable' => in_array($firstDigit, ['3', '4', '5'], true),
                        'rate' => $calcRate(43.66, 12.00),
                        'eta' => '3 days',
                        'eta_days' => 3
                    ]
                ];
            }
        }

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

                // ── Book via Blue Dart API ─────────────────────────────────
                if ($activePartner && (stripos($activePartner['name'], 'blue') !== false || stripos($activePartner['name'], 'dart') !== false)) {
                    $warehouse    = \App\Models\Warehouse::where('warehouse_id', $activePartner['warehouse_id'] ?? null)->first();
                    $bookResult   = $this->blueDart->generateWaybill($activePartner, $booking, $order, $warehouse);
                    if (!$bookResult['success']) {
                        throw new \RuntimeException($bookResult['message']);
                    }
                    $awb             = $bookResult['awb'];
                    $labelPdfContent = $bookResult['label_pdf_content'] ?? null;
                    $awbResponse     = $bookResult['raw_response']      ?? [];
                }

                // For non-Blue Dart couriers — AWB assigned later by courier
                if (!$awb) {
                    $awb = 'PENDING-' . strtoupper(substr(preg_replace('/\s+/', '', $courier), 0, 4)) . '-' . mt_rand(100000, 999999);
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
