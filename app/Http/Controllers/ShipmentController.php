<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Project;
use App\Models\ShipmentLog;
use App\Services\Contracts\DocumentServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;

final class ShipmentController extends Controller
{
    public function __construct(private readonly DocumentServiceInterface $documents)
    {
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

    // ── Create Shipment Modal: Sample rate checker ────────────────────
    public function checkRatesSample(Request $request): JsonResponse
    {
        $request->validate([
            'pincode'    => ['required', 'digits:6'],
            'weight'     => ['required', 'numeric', 'min:1'],
            'length'     => ['required', 'numeric', 'min:1'],
            'width'      => ['required', 'numeric', 'min:1'],
            'height'     => ['required', 'numeric', 'min:1'],
            'warehouse'  => ['required', 'string'],
        ]);

        $pincode  = $request->input('pincode');
        $weight   = floatval($request->input('weight'));  // grams
        $length   = floatval($request->input('length'));
        $width    = floatval($request->input('width'));
        $height   = floatval($request->input('height'));

        $weightKg         = $weight / 1000;
        $volumetricWeight = ($length * $width * $height) / 5000;
        $chargeableWeight = max($weightKg, $volumetricWeight);
        $firstDigit       = $pincode[0];
        $isOdd            = ((int)$firstDigit % 2 !== 0);

        $calcRate = function(float $base, float $add) use ($chargeableWeight): float {
            if ($chargeableWeight <= 0.5) return $base;
            $extra = ceil(($chargeableWeight - 0.5) / 0.5);
            return round($base + ($extra * $add), 2);
        };

        // Sample courier definitions (replace with real API calls later)
        $couriers = [
            [
                'courier'     => 'Delhivery',
                'service'     => 'Surface ' . ($chargeableWeight <= 0.5 ? '0.5' : '1') . ' Kg',
                'serviceable' => true,
                'eta'         => 'ETA 4 Days',
                'rate'        => $calcRate(60.18, 15.00),
                'note'        => null,
            ],
            [
                'courier'     => 'Delhivery Air',
                'service'     => 'Air Express',
                'serviceable' => true,
                'eta'         => 'ETA 3 Days',
                'rate'        => $calcRate(68.44, 18.00),
                'note'        => null,
            ],
            [
                'courier'     => 'Shree Maruti',
                'service'     => 'Standard',
                'serviceable' => $isOdd,
                'eta'         => $isOdd ? 'ETA 7 Days' : null,
                'rate'        => $isOdd ? $calcRate(35.00, 10.00) : 0,
                'note'        => $isOdd ? null : 'To Pincode is invalid.',
            ],
            [
                'courier'     => 'Blue Dart',
                'service'     => 'ExpressPrepaid',
                'serviceable' => !$isOdd,
                'eta'         => !$isOdd ? 'ETA 3 Days' : null,
                'rate'        => !$isOdd ? $calcRate(89.00, 22.00) : 0,
                'note'        => !$isOdd ? null : 'To Pincode is invalid.',
            ],
            [
                'courier'     => 'Shipmozo',
                'service'     => 'Standard',
                'serviceable' => in_array($firstDigit, ['3', '4', '5'], true),
                'eta'         => in_array($firstDigit, ['3', '4', '5'], true) ? 'ETA 3 Days' : null,
                'rate'        => in_array($firstDigit, ['3', '4', '5'], true) ? $calcRate(43.66, 12.00) : 0,
                'note'        => in_array($firstDigit, ['3', '4', '5'], true) ? null : 'To Pincode is invalid.',
            ],
        ];

        // Sort: serviceable first, then by rate ascending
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
        if ($warehouseCode === 'main-pune') {
            $pickupPincode = 411001;
        } elseif ($warehouseCode === 'secondary-delhi') {
            $pickupPincode = 110001;
        } elseif ($warehouseCode === 'fulfillment-mumbai') {
            $pickupPincode = 400001;
        } elseif ($warehouseCode) {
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

    private function fetchRatesFromShipmozo(int $pickupPincode, int $deliveryPincode, float $weight, float $length, float $width, float $height): array
    {
        $json = \App\Models\Setting::getValue('courier_partners', '[]');
        $partners = json_decode($json, true) ?: [];
        $activePartner = collect($partners)->firstWhere('is_active', true);

        if (!$activePartner) {
            return [];
        }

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

        // Query live Shipmozo API
        $apiCouriers = $this->fetchRatesFromShipmozo($pickupPincode, (int)$pincode, $weight, $length, $width, $height);

        $couriers = $apiCouriers;

        if (empty($couriers)) {
            // Local calculation fallback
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

            $couriers = [
                'Delhivery' => [
                    'name' => 'Delhivery',
                    'serviceable' => true,
                    'rate' => $calcRate(60.18, 15.00),
                    'eta_days' => 5,
                    'eta' => '5 days'
                ],
                'Shree Maruti' => [
                    'name' => 'Shree Maruti',
                    'serviceable' => $isOdd,
                    'rate' => $calcRate(35.00, 10.00),
                    'eta_days' => 7,
                    'eta' => '7 days'
                ],
                'Bluedart' => [
                    'name' => 'Blue Dart',
                    'serviceable' => !$isOdd,
                    'rate' => $calcRate(50.00, 20.00),
                    'eta_days' => 3,
                    'eta' => '3 days'
                ],
                'Shipmozo' => [
                    'name' => 'Shipmozo',
                    'serviceable' => in_array($firstDigit, ['3', '4', '5'], true),
                    'rate' => $calcRate(43.66, 12.00),
                    'eta_days' => 3,
                    'eta' => '3 days'
                ]
            ];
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
        DB::transaction(function () use ($ordersToBook, &$results) {
            foreach ($ordersToBook as $booking) {
                $order = $booking['order'];
                $courier = $booking['courier_name'];

                // Generate AWB tracking number
                $randomNum = (string)mt_rand(1000000000, 9999999999);
                $prefix = strtoupper(substr($courier, 0, 4));
                if ($courier === 'Delhivery') $prefix = 'DELH';
                if ($courier === 'Shree Maruti') $prefix = 'MARU';
                if ($courier === 'Blue Dart') $prefix = 'BLUE';
                if ($courier === 'Shipmozo') $prefix = 'MOZO';
                $awb = "{$prefix}-{$randomNum}";

                // Update Order details
                $order->update([
                    'courier_name' => $courier,
                    'shipment_status' => 'booked',
                    'length' => $booking['length'],
                    'width' => $booking['width'],
                    'height' => $booking['height'],
                    'weight' => $booking['weight'],
                    'pincode' => $booking['pincode'],
                ]);

                // Create ShipmentLog
                ShipmentLog::create([
                    'order_id' => $order->id,
                    'shipment_status' => 'booked',
                    'tracking_number' => $awb,
                    'courier_name' => $courier,
                    'remarks' => 'Shipment booked via Redesigned Shipment Module.',
                    'metadata' => [
                        'pincode' => $booking['pincode'],
                        'rate' => $booking['rate'],
                        'dimensions' => [
                            'length' => $booking['length'],
                            'width' => $booking['width'],
                            'height' => $booking['height'],
                        ],
                        'weight' => $booking['weight'],
                        'booked_by' => auth()->id()
                    ],
                ]);

                // Generate Shipping Label PDF
                $this->documents->generateLabel($order);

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
            'order_id' => ['required', 'integer', 'exists:orders,id']
        ]);

        $orderId = $request->input('order_id');
        $order = Order::find($orderId);

        if ($order->shipment_status !== 'booked') {
            return response()->json([
                'success' => false,
                'message' => 'Only booked orders can be cancelled.'
            ], 422);
        }

        DB::transaction(function () use ($order) {
            // Revert packaging status
            $order->update([
                'shipment_status' => 'not_booked',
            ]);

            // Add cancellation log
            ShipmentLog::create([
                'order_id' => $order->id,
                'shipment_status' => 'cancelled',
                'tracking_number' => '',
                'courier_name' => $order->courier_name,
                'remarks' => 'Shipment cancelled via Redesigned Shipment Module.',
                'metadata' => ['cancelled_by' => auth()->id()],
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Shipment booking cancelled successfully.'
        ]);
    }

    public function bulkShipmentForm(Request $request): \Illuminate\View\View
    {
        $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:orders,id'],
        ]);

        $ids = $request->input('ids');
        $orders = Order::query()->with(['project'])->whereIn('id', $ids)->where('shipment_status', 'not_booked')->get();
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
        if ($warehouseCode === 'main-pune') {
            $pickupPincode = 411001;
        } elseif ($warehouseCode === 'secondary-delhi') {
            $pickupPincode = 110001;
        } elseif ($warehouseCode === 'fulfillment-mumbai') {
            $pickupPincode = 400001;
        } elseif ($warehouseCode) {
            $wh = \App\Models\Warehouse::where('warehouse_id', $warehouseCode)->first();
            if ($wh) {
                $pickupPincode = (int)$wh->pincode;
            }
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
            $apiCouriers = $this->fetchRatesFromShipmozo($pickupPincode, (int)$pincode, $weight, $length, $width, $height);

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
                    [
                        'name' => 'Delhivery',
                        'serviceable' => true,
                        'rate' => $calcRate(60.18, 15.00),
                        'eta' => '5 days',
                        'eta_days' => 5
                    ],
                    [
                        'name' => 'Shree Maruti',
                        'serviceable' => $isOdd,
                        'rate' => $calcRate(35.00, 10.00),
                        'eta' => '7 days',
                        'eta_days' => 7
                    ],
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

        DB::transaction(function () use ($ordersToBook, &$results) {
            foreach ($ordersToBook as $booking) {
                $order = $booking['order'];
                $courier = $booking['courier_name'];

                // Generate AWB tracking number
                $randomNum = (string)mt_rand(1000000000, 9999999999);
                $prefix = strtoupper(substr($courier, 0, 4));
                if ($courier === 'Delhivery') $prefix = 'DELH';
                if ($courier === 'Shree Maruti') $prefix = 'MARU';
                if ($courier === 'Blue Dart') $prefix = 'BLUE';
                if ($courier === 'Shipmozo') $prefix = 'MOZO';
                $awb = "{$prefix}-{$randomNum}";

                // Update Order details
                $order->update([
                    'courier_name' => $courier,
                    'shipment_status' => 'booked',
                    'length' => $booking['length'],
                    'width' => $booking['width'],
                    'height' => $booking['height'],
                    'weight' => $booking['weight'],
                    'pincode' => $booking['pincode'],
                ]);

                // Create ShipmentLog
                \App\Models\ShipmentLog::create([
                    'order_id' => $order->id,
                    'shipment_status' => 'booked',
                    'tracking_number' => $awb,
                    'courier_name' => $courier,
                    'remarks' => 'Shipment booked via Bulk Shipment Creation flow.',
                    'metadata' => [
                        'pincode' => $booking['pincode'],
                        'dimensions' => [
                            'length' => $booking['length'],
                            'width' => $booking['width'],
                            'height' => $booking['height'],
                        ],
                        'weight' => $booking['weight'],
                        'booked_by' => auth()->id()
                    ],
                ]);

                // Generate Shipping Label PDF
                $this->documents->generateLabel($order);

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
}
