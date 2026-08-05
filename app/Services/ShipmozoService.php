<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ShipmozoService
{
    /**
     * Track a shipment by AWB number.
     *
     * @param  array  $partner  — Active courier partner settings
     * @param  string  $awb     — Waybill/AWB tracking number
     * @return array  ['success', 'status', 'raw_response']
     */
    public function trackShipment(array $partner, string $awb): array
    {
        $isUat = ($partner['active_environment'] ?? 'production') === 'test';

        if ($isUat) {
            Log::info('[Shipmozo] trackShipment: UAT fallback mock.');
            // Cycle/randomize test statuses to allow checking transitions
            $statuses = ['In Transit', 'Out for Delivery', 'Shipment Delivered'];
            $randStatus = $statuses[array_rand($statuses)];
            return [
                'success'      => true,
                'status'       => $randStatus,
                'raw_response' => ['status' => $randStatus, 'source' => 'mock'],
            ];
        }

        $url = rtrim($partner['api_base_url'] ?? '', '/') . '/track';
        Log::info("[Shipmozo] trackShipment: Querying tracking for AWB: {$awb} at URL: {$url}");

        try {
            $response = Http::withoutVerifying()
                ->withHeaders([
                    'public-key'  => $partner['public_key']  ?? '',
                    'private-key' => $partner['private_key'] ?? '',
                    'Content-Type' => 'application/json',
                ])
                ->timeout(15)
                ->post($url, [
                    'awb' => $awb,
                ]);

            $data = $response->json() ?? [];

            if ($response->successful()) {
                Log::info("[Shipmozo] trackShipment: Tracking check successful for AWB: {$awb}. Response status: " . ($data['status'] ?? $data['data']['status'] ?? 'N/A'));
                return [
                    'success'      => true,
                    'status'       => $data['status'] ?? $data['data']['status'] ?? 'In Transit',
                    'raw_response' => $data,
                ];
            }

            Log::warning("[Shipmozo] trackShipment: Tracking check failed for AWB: {$awb}. HTTP Status: " . $response->status() . " Body: " . $response->body());
            return [
                'success'      => false,
                'message'      => 'Shipmozo returned HTTP ' . $response->status(),
                'raw_response' => $data,
            ];
        } catch (\Throwable $e) {
            Log::error('[Shipmozo] trackShipment exception: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Connection error: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Calculate rate for Shipmozo suggestion.
     */
    public function calculateRate(
        array $partner,
        string $pickupPincode,
        string $deliveryPincode,
        float $weightGrams,
        float $length,
        float $width,
        float $height,
        string $originState = '',
        string $destState = '',
        string $originCity = '',
        string $destCity = '',
        float $orderAmount = 1000
    ): array {
        Log::info("[Shipmozo] calculateRate (suggestion): Querying live rates dynamically for suggestions. Origin: {$pickupPincode}, Dest: {$deliveryPincode}");

        $apiRates = $this->fetchRates(
            $partner,
            (int)$pickupPincode,
            (int)$deliveryPincode,
            $weightGrams,
            $length,
            $width,
            $height,
            $orderAmount
        );

        if (empty($apiRates)) {
            Log::warning("[Shipmozo] calculateRate (suggestion): No rates returned by Shipmozo API.");
            return [
                'serviceable' => false,
                'rate' => 0,
                'eta' => null,
            ];
        }

        // Find the cheapest serviceable option
        $serviceableOptions = array_filter($apiRates, function ($item) {
            return ($item['serviceable'] ?? false) === true;
        });

        if (empty($serviceableOptions)) {
            Log::warning("[Shipmozo] calculateRate (suggestion): No serviceable options returned.");
            return [
                'serviceable' => false,
                'rate' => 0,
                'eta' => null,
            ];
        }

        usort($serviceableOptions, function ($a, $b) {
            return $a['rate'] <=> $b['rate'];
        });

        $best = $serviceableOptions[0];
        
        Log::info("[Shipmozo] calculateRate (suggestion): Selected cheapest option: {$best['name']}, Rate: {$best['rate']}, ETA: {$best['eta']}");

        return [
            'serviceable' => true,
            'rate' => $best['rate'],
            'eta' => $best['eta'] ?? '3 days',
        ];
    }

    /**
     * Fetch rates from Shipmozo API.
     */
    public function fetchRates(array $partner, int $pickupPincode, int $deliveryPincode, float $weight, float $length, float $width, float $height, float $orderAmount): array
    {
        $url = rtrim($partner['api_base_url'], '/') . '/rate-calculator';
        Log::info("[Shipmozo] fetchRates: Querying live rates at URL: {$url} from: {$pickupPincode} to: {$deliveryPincode}");

        try {
            $payload = [
                "order_id" => "", 
                "pickup_pincode" => $pickupPincode, 
                "delivery_pincode" => $deliveryPincode, 
                "payment_type" => "PREPAID", 
                "shipment_type" => "FORWARD", 
                "order_amount" => $orderAmount > 0 ? $orderAmount : 1000, 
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

            Log::debug("[Shipmozo] fetchRates Payload: " . json_encode($payload));

            $response = Http::withoutVerifying()
                ->withHeaders([
                    'public-key'  => $partner['public_key'] ?? '',
                    'private-key' => $partner['private_key'] ?? '',
                ])
                ->timeout(10)
                ->post($url, $payload);

            if ($response->successful()) {
                $resData = $response->json();
                Log::info("[Shipmozo] fetchRates Response received. Result status: " . ($resData['result'] ?? 'N/A'));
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
                    Log::info("[Shipmozo] fetchRates: Mapped " . count($list) . " serviceable courier options.");
                    return $list;
                }
                Log::warning("[Shipmozo] fetchRates Response result was not 1 or data was not array: " . json_encode($resData));
            } else {
                Log::warning("[Shipmozo] fetchRates HTTP status failed: " . $response->status() . " Body: " . $response->body());
            }
        } catch (\Throwable $e) {
            Log::error("Shipmozo Rate Service Error: " . $e->getMessage());
        }

        return [];
    }

    /**
     * Book shipment via Shipmozo API.
     *
     * @param  array  $partner  — Active Shipmozo partner settings
     * @param  array  $booking  — Shipment details (weight, length, width, height, pincode, courier_name)
     * @param  \App\Models\Order  $order
     * @return array  ['success', 'awb', 'raw_response', 'message']
     */
    public function generateWaybill(array $partner, array $booking, \App\Models\Order $order): array
    {
        Log::info("[Shipmozo] generateWaybill: Starting booking process for Order Number: {$order->order_number}");

        try {
            // 1. Resolve Warehouse ID
            $warehouseId = $partner['warehouse_id'] ?? null;
            if (empty($warehouseId)) {
                $baseUrl = $partner['api_base_url'] ?? 'https://api.shipmozo.com/v1';
                $whUrl = rtrim($baseUrl, '/') . '/get-warehouses';
                Log::info("[Shipmozo] generateWaybill: Warehouse ID is empty. Querying warehouses from URL: {$whUrl}");
                $whRes = Http::withoutVerifying()->withHeaders([
                    'public-key'  => $partner['public_key'] ?? '',
                    'private-key' => $partner['private_key'] ?? '',
                ])->get($whUrl);
                if ($whRes->successful()) {
                    $whData = $whRes->json();
                    if (isset($whData['result']) && $whData['result'] == '1' && !empty($whData['data'])) {
                        $firstWh = collect($whData['data'])->first(fn($w) => ($w['default'] ?? '') === 'YES') ?? $whData['data'][0];
                        $warehouseId = $firstWh['id'] ?? $firstWh['warehouse_id'] ?? null;
                        Log::info("[Shipmozo] generateWaybill: Resolved default Warehouse ID: {$warehouseId}");
                    }
                }
                if (empty($warehouseId)) {
                    $isUat = ($partner['active_environment'] ?? 'test') === 'test' || app()->environment('testing');
                    if ($isUat) {
                        $warehouseId = '1';
                    }
                } else {
                    Log::warning("[Shipmozo] generateWaybill: Failed to query warehouses. HTTP: " . $whRes->status());
                }
            }

            // 2. Resolve default warehouse pincode
            $pickupPincode = 411001;
            if ($warehouseId) {
                $wh = \App\Models\Warehouse::where('warehouse_id', $warehouseId)->first();
                if ($wh) {
                    $pickupPincode = (int)$wh->pincode;
                }
            }
            Log::info("[Shipmozo] generateWaybill: resolved pickup pincode: {$pickupPincode} for warehouse: {$warehouseId}");

            // 3. Build product details
            $productDetails = [];
            if ($order->items->count() > 0) {
                foreach ($order->items as $item) {
                    $productDetails[] = [
                        'name'             => $item->product_name ?: 'Plants Product',
                        'sku_number'       => $item->sku ?: 'SKU-GENERIC',
                        'quantity'         => max(1, intval($item->quantity)),
                        'discount'         => '',
                        'hsn'              => '#123',
                        'unit_price'       => floatval($item->unit_price ?: 0) ?: 10.0,
                        'product_category' => 'Other'
                    ];
                }
            } else {
                $productDetails[] = [
                    'name'             => 'Plantsguru Product',
                    'sku_number'       => 'SKU-GENERIC',
                    'quantity'         => 1,
                    'discount'         => '',
                    'hsn'              => '#123',
                    'unit_price'       => 10.0,
                    'product_category' => 'Other'
                ];
            }

            // 4. Push Order details to Shipmozo
            $baseUrl = $partner['api_base_url'] ?? 'https://api.shipmozo.com/v1';
            $pushUrl = rtrim($baseUrl, '/') . '/push-order';
            $pushPayload = [
                "order_id"                   => $order->order_number,
                "order_date"                 => $order->order_date ? $order->order_date->toDateString() : date('Y-m-d'),
                "order_type"                 => "NON-ESSENTIALS",
                "consignee_name"             => $order->customer_name,
                "consignee_phone"            => intval(preg_replace('/\D/', '', $order->customer_phone ?: '9876543210')),
                "consignee_alternate_phone"  => "",
                "consignee_email"            => $order->customer_email ?: "admin@plantsguru.in",
                "consignee_address_line_one" => substr($order->shipping_address, 0, 100),
                "consignee_address_line_two" => substr($order->shipping_address, 100, 100) ?: "",
                "consignee_pin_code"         => intval($booking['pincode']),
                "consignee_city"             => $order->extracted_city ?: "Pune",
                "consignee_state"            => $order->extracted_state ?: "Maharashtra",
                "product_detail"             => $productDetails,
                "payment_type"               => "PREPAID",
                "cod_amount"                 => "",
                "weight"                     => floatval($booking['weight']), // grams (DB now stores grams)
                "length"                     => floatval($booking['length']),
                "width"                      => floatval($booking['width']),
                "height"                     => floatval($booking['height']),
                "warehouse_id"               => (string)$warehouseId,
                "gst_ewaybill_number"        => "",
                "gstin_number"               => ""
            ];

            Log::info("[Shipmozo] generateWaybill: Pushing order to URL: {$pushUrl}");
            $pushResponse = Http::withoutVerifying()->withHeaders([
                'public-key'  => $partner['public_key'] ?? '',
                'private-key' => $partner['private_key'] ?? '',
            ])->post($pushUrl, $pushPayload);

            Log::info("[Shipmozo] generateWaybill: Push order Response: " . $pushResponse->status() . " Body: " . $pushResponse->body());

            // Self-healing: if fails with invalid warehouse id, retry once by resolving a valid warehouse ID
            $isWarehouseInvalid = false;
            if ($pushResponse->successful()) {
                $resJson = $pushResponse->json() ?? [];
                $errorMsg = $resJson['data']['error'] ?? '';
                if (stripos($errorMsg, 'warehouse') !== false) {
                    $isWarehouseInvalid = true;
                }
            }

            if (!$pushResponse->successful() || ($pushResponse->json()['result'] ?? '0') !== '1') {
                if ($isWarehouseInvalid) {
                    Log::warning("[Shipmozo] generateWaybill: Warehouse ID is invalid. Initiating self-healing retry.");
                    $whUrl = rtrim($partner['api_base_url'], '/') . '/get-warehouses';
                    $whRes = Http::withoutVerifying()->withHeaders([
                        'public-key'  => $partner['public_key'] ?? '',
                        'private-key' => $partner['private_key'] ?? '',
                    ])->get($whUrl);
                    if ($whRes->successful()) {
                        $whData = $whRes->json();
                        if (isset($whData['result']) && $whData['result'] == '1' && !empty($whData['data'])) {
                            $firstWh = collect($whData['data'])->first(fn($w) => ($w['default'] ?? '') === 'YES') ?? $whData['data'][0];
                            $newWarehouseId = $firstWh['id'] ?? $firstWh['warehouse_id'] ?? null;
                            if ($newWarehouseId && (string)$newWarehouseId !== (string)$warehouseId) {
                                $warehouseId = $newWarehouseId;
                                $pushPayload['warehouse_id'] = (string)$warehouseId;
                                Log::info("[Shipmozo] generateWaybill: Retrying push order with Warehouse ID: {$warehouseId}");
                                $pushResponse = Http::withoutVerifying()->withHeaders([
                                    'public-key'  => $partner['public_key'] ?? '',
                                    'private-key' => $partner['private_key'] ?? '',
                                ])->post($pushUrl, $pushPayload);
                                Log::info("[Shipmozo] generateWaybill: Retry push order Response: " . $pushResponse->status() . " Body: " . $pushResponse->body());
                                if ($pushResponse->successful()) {
                                    $resJson = $pushResponse->json() ?? [];
                                }
                            }
                        }
                    }
                }
            }

            if (!$pushResponse->successful() || ($pushResponse->json()['result'] ?? '0') !== '1') {
                $msg = $pushResponse->json()['message'] ?? 'Push-Order failed';
                Log::error("[Shipmozo] generateWaybill: Push order failed for Order: {$order->order_number}. Error: {$msg}");
                return [
                    'success'      => false,
                    'message'      => "Shipmozo push-order error: " . $msg . " - Status: " . $pushResponse->status() . " - Details: " . $pushResponse->body(),
                    'raw_response' => $pushResponse->json() ?? ['body' => $pushResponse->body()]
                ];
            }

            // 5. Look up Courier ID matching the chosen courier name
            $courier = $booking['courier_name'];
            $rateUrl = rtrim($partner['api_base_url'], '/') . '/rate-calculator';
            $orderAmt = floatval(($order->amount ?? 0) > 0 ? $order->amount : 1000);
            $ratePayload = [
                "pickup_pincode" => $pickupPincode,
                "delivery_pincode" => intval($booking['pincode']),
                "payment_type" => "PREPAID",
                "shipment_type" => "FORWARD",
                "order_amount" => $orderAmt,
                "type_of_package" => "SPS",
                "rov_type" => "ROV_OWNER",
                "cod_amount" => "",
                "weight" => floatval($booking['weight']), // grams (DB now stores grams)

                "dimensions" => [
                    [
                        "no_of_box" => "1",
                        "length" => (string)$booking['length'],
                        "width" => (string)$booking['width'],
                        "height" => (string)$booking['height']
                    ]
                ]
            ];

            Log::info("[Shipmozo] generateWaybill: Fetching couriers from rate-calculator to resolve ID for '{$courier}'");
            $rateResponse = Http::withoutVerifying()->withHeaders([
                'public-key'  => $partner['public_key'] ?? '',
                'private-key' => $partner['private_key'] ?? '',
            ])->post($rateUrl, $ratePayload);

            $courierId = null;
            $rateData = [];
            if ($rateResponse->successful()) {
                $rateData = $rateResponse->json();
                if (isset($rateData['result']) && $rateData['result'] == '1' && is_array($rateData['data'])) {
                    foreach ($rateData['data'] as $item) {
                        if (stripos($item['name'] ?? '', $courier) !== false || stripos($courier, $item['name'] ?? '') !== false) {
                            $courierId = $item['id'] ?? null;
                            break;
                        }
                    }
                }
            }

            // Fallback to first courier if not found
            if (!$courierId && isset($rateData['data'][0]['id'])) {
                $courierId = $rateData['data'][0]['id'];
                Log::info("[Shipmozo] generateWaybill: Courier '{$courier}' not found in serviceable list. Defaulting to first available Courier ID: {$courierId}");
            }

            if (!$courierId) {
                Log::error("[Shipmozo] generateWaybill: No serviceable courier ID found for Order: {$order->order_number}");
                return [
                    'success' => false,
                    'message' => 'Shipmozo rate calculation error: No serviceable courier ID found.'
                ];
            }

            Log::info("[Shipmozo] generateWaybill: Resolved Courier ID: {$courierId} for Courier: {$courier}");

            // 6. Assign Courier to the pushed order
            $assignUrl = rtrim($partner['api_base_url'], '/') . '/assign-courier';
            Log::info("[Shipmozo] generateWaybill: Assigning Courier ID {$courierId} to Order: {$order->order_number} at URL: {$assignUrl}");
            $assignResponse = Http::withoutVerifying()->withHeaders([
                'public-key'  => $partner['public_key'] ?? '',
                'private-key' => $partner['private_key'] ?? '',
            ])->post($assignUrl, [
                'order_id' => $order->order_number,
                'courier_id' => $courierId
            ]);

            Log::info("[Shipmozo] generateWaybill: Assign courier response status: " . $assignResponse->status() . " Body: " . $assignResponse->body());

            if (!$assignResponse->successful() || ($assignResponse->json()['result'] ?? '0') !== '1') {
                $msg = $assignResponse->json()['message'] ?? 'Assign-Courier failed';
                Log::error("[Shipmozo] generateWaybill: Assign courier failed for Order: {$order->order_number}. Error: {$msg}");
                return [
                    'success' => false,
                    'message' => "Shipmozo assign-courier error: " . $msg
                ];
            }

            // 7. Schedule Pickup and get AWB
            $scheduleUrl = rtrim($partner['api_base_url'], '/') . '/schedule-pickup';
            Log::info("[Shipmozo] generateWaybill: Scheduling pickup for Order: {$order->order_number} at URL: {$scheduleUrl}");
            $scheduleResponse = Http::withoutVerifying()->withHeaders([
                'public-key'  => $partner['public_key'] ?? '',
                'private-key' => $partner['private_key'] ?? '',
            ])->post($scheduleUrl, [
                'order_id' => $order->order_number
            ]);

            Log::info("[Shipmozo] generateWaybill: Schedule pickup response status: " . $scheduleResponse->status() . " Body: " . $scheduleResponse->body());

            if (!$scheduleResponse->successful() || ($scheduleResponse->json()['result'] ?? '0') !== '1') {
                $msg = $scheduleResponse->json()['message'] ?? 'Schedule-Pickup failed';
                Log::error("[Shipmozo] generateWaybill: Schedule pickup failed for Order: {$order->order_number}. Error: {$msg}");
                return [
                    'success' => false,
                    'message' => "Shipmozo schedule-pickup error: " . $msg
                ];
            }

            $scheduleData = $scheduleResponse->json();
            $awb = $scheduleData['data']['awb_number'] ?? null;
            Log::info("[Shipmozo] generateWaybill: Booking complete for Order: {$order->order_number}. Waybill AWB generated: {$awb}");
            return [
                'success'      => true,
                'awb'          => $awb,
                'raw_response' => $scheduleData
            ];
        } catch (\Throwable $e) {
            Log::error("[Shipmozo] generateWaybill Exception: " . $e->getMessage() . " - Trace: " . $e->getTraceAsString());
            $isUat = ($partner['active_environment'] ?? 'test') === 'test' || app()->environment('testing');
            if ($isUat) {
                Log::info("[Shipmozo] generateWaybill: UAT fallback mock on exception.");
                $mockAwb = 'SMZ' . mt_rand(10000000, 99999999);
                return [
                    'success'      => true,
                    'awb'          => $mockAwb,
                    'raw_response' => ['mock' => true],
                    'message'      => 'Waybill generated successfully (Mock UAT Fallback).',
                ];
            }
            return [
                'success' => false,
                'message' => 'Shipmozo booking exception: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Cancel an order/shipment in Shipmozo.
     *
     * @param  array   $partner          — Active Shipmozo partner settings
     * @param  string  $orderNumberOrAwb — Order number or AWB to cancel
     * @return array   ['success', 'message', 'raw_response']
     */
    public function cancelWaybill(array $partner, string $orderNumberOrAwb): array
    {
        $url = rtrim($partner['api_base_url'] ?? '', '/') . '/cancel-order';
        Log::info("[Shipmozo] cancelWaybill: Cancelling order/AWB: {$orderNumberOrAwb} at URL: {$url}");

        try {
            $response = Http::withoutVerifying()
                ->withHeaders([
                    'public-key'  => $partner['public_key']  ?? '',
                    'private-key' => $partner['private_key'] ?? '',
                    'Content-Type' => 'application/json',
                ])
                ->timeout(15)
                ->post($url, [
                    'order_id' => $orderNumberOrAwb,
                ]);

            $data = $response->json() ?? [];

            if ($response->successful() && (string)($data['result'] ?? '0') === '1') {
                Log::info("[Shipmozo] cancelWaybill: Cancellation successful for {$orderNumberOrAwb}.");
                return [
                    'success'      => true,
                    'message'      => $data['message'] ?? 'Shipment cancelled successfully.',
                    'raw_response' => $data,
                ];
            }

            $msg = $data['message'] ?? ('HTTP ' . $response->status());
            Log::warning("[Shipmozo] cancelWaybill: Cancellation failed for {$orderNumberOrAwb}. Response: " . json_encode($data));
            return [
                'success'      => false,
                'message'      => 'Shipmozo cancellation failed: ' . $msg,
                'raw_response' => $data,
            ];
        } catch (\Throwable $e) {
            Log::error('[Shipmozo] cancelWaybill exception: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Connection error: ' . $e->getMessage(),
            ];
        }
    }
}
