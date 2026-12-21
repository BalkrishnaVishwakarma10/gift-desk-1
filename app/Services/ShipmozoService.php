<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Order;
use App\Models\ShipmentLog;
use App\Models\Warehouse;
use App\Services\Concerns\MakesHttpRequests;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ShipmozoService
{
    use MakesHttpRequests;
    // ─── Endpoint constants ──────────────────────────────────────────────────
    public const DEFAULT_PROD_URL = 'https://shipping-api.com/app/api/v1';

    public const DEFAULT_TEST_URL = 'https://sandbox.shipping-api.com/app/api/v1';

    public const DEFAULT_BASE_URL = self::DEFAULT_PROD_URL;

    private const PATH_TRACKING = '/track-order';

    private const PATH_RATE_CALCULATOR = '/rate-calculator';

    private const PATH_GET_WAREHOUSES = '/get-warehouses';

    private const PATH_PUSH_ORDER = '/push-order';

    private const PATH_ASSIGN_COURIER = '/assign-courier';

    private const PATH_SCHEDULE_PICKUP = '/schedule-pickup';

    private const PATH_CANCEL_ORDER = '/cancel-order';

    /**
     * Resolve configuration (base_url, public_key, private_key, warehouse_id) considering environment.
     */
    public function resolvePartnerConfig(array $partner): array
    {
        $env = $partner['active_environment'] ?? config('app.courier_default_env', 'production');
        $envConfig = is_array($partner[$env] ?? null) ? $partner[$env] : [];

        $rawUrl = $envConfig['api_base_url']
            ?? $partner['api_base_url']
            ?? ($env === 'test' ? self::DEFAULT_TEST_URL : self::DEFAULT_PROD_URL);

        $url = trim((string) $rawUrl);
        if (str_contains($url, 'api.shipmozo.com')) {
            $url = $env === 'test' ? self::DEFAULT_TEST_URL : self::DEFAULT_PROD_URL;
        }

        $publicKey = $envConfig['public_key']
            ?? $partner['public_key']
            ?? config('services.shipmozo.public_key', '');

        $privateKey = $envConfig['private_key']
            ?? $partner['private_key']
            ?? config('services.shipmozo.private_key', '');

        $warehouseId = $envConfig['warehouse_id']
            ?? $partner['warehouse_id']
            ?? '';

        return [
            'base_url' => rtrim($url ?: ($env === 'test' ? self::DEFAULT_TEST_URL : self::DEFAULT_PROD_URL), '/'),
            'public_key' => (string) $publicKey,
            'private_key' => (string) $privateKey,
            'warehouse_id' => (string) $warehouseId,
            'active_environment' => $env,
        ];
    }

    /**
     * Resolve API Base URL from partner settings or default fallback.
     */
    private function baseUrl(array $partner): string
    {
        $config = $this->resolvePartnerConfig($partner);

        return $config['base_url'];
    }

    /**
     * Build HTTP headers for Shipmozo API calls.
     */
    private function headers(array $partner): array
    {
        $config = $this->resolvePartnerConfig($partner);

        return [
            'public-key' => $config['public_key'],
            'private-key' => $config['private_key'],
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ];
    }

    /**
     * Track a shipment by AWB number.
     *
     * @param  array  $partner  — Active courier partner settings
     * @param  string  $awb  — Waybill/AWB tracking number
     * @return array ['success', 'status', 'raw_response']
     */
    public function trackShipment(array $partner, string $awb): array
    {
        $config = $this->resolvePartnerConfig($partner);
        $isUat = $config['active_environment'] === 'test';

        if ($isUat) {
            Log::info('[Shipmozo] trackShipment: UAT fallback mock.');
            // Cycle/randomize test statuses to allow checking transitions
            $statuses = ['In Transit', 'Out for Delivery', 'Shipment Delivered'];
            $randStatus = $statuses[array_rand($statuses)];

            return [
                'success' => true,
                'status' => $randStatus,
                'raw_response' => ['status' => $randStatus, 'source' => 'mock'],
            ];
        }

        $url = $this->baseUrl($partner).self::PATH_TRACKING;
        if (config('app.debug')) {
            Log::info("[Shipmozo] trackShipment: Querying tracking for AWB: {$awb} at URL: {$url}");
        }

        try {
            $response = $this->httpClient()
                ->withOptions([
                    'curl' => [
                        CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
                    ],
                ])
                ->withHeaders($this->headers($partner))
                ->timeout(15)
                ->get($url, [
                    'awb_number' => $awb,
                ]);

            $data = $response->json() ?? [];

            if ($response->successful()) {
                $latestScanStatus = null;
                $scans = $data['data']['scan_detail'] ?? ($data['data']['scan_details'] ?? []);
                if (is_array($scans) && ! empty($scans)) {
                    $latestScanStatus = $scans[0]['status'] ?? ($scans[0]['activity'] ?? null);
                }

                $status = $data['data']['current_status']
                    ?? $latestScanStatus
                    ?? $data['data']['order_status']
                    ?? $data['status']
                    ?? $data['data']['status']
                    ?? 'In Transit';

                if (config('app.debug')) {
                    Log::info("[Shipmozo] trackShipment: Tracking check successful for AWB: {$awb}. Response status: {$status}");
                }

                return [
                    'success' => true,
                    'status' => $status,
                    'raw_response' => $data,
                ];
            }

            Log::warning("[Shipmozo] trackShipment: Tracking check failed for AWB: {$awb}. HTTP Status: ".$response->status().' Body: '.$response->body());

            return [
                'success' => false,
                'message' => 'Shipmozo returned HTTP '.$response->status(),
                'raw_response' => $data,
            ];
        } catch (\Throwable $e) {
            Log::error('[Shipmozo] trackShipment exception: '.$e->getMessage());

            return [
                'success' => false,
                'message' => 'Connection error: '.$e->getMessage(),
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
        if (config('app.debug')) {
            Log::info("[Shipmozo] calculateRate (suggestion): Querying live rates dynamically for suggestions. Origin: {$pickupPincode}, Dest: {$deliveryPincode}");
        }

        $apiRates = $this->fetchRates(
            $partner,
            (int) $pickupPincode,
            (int) $deliveryPincode,
            $weightGrams,
            $length,
            $width,
            $height,
            $orderAmount
        );

        if (empty($apiRates)) {
            Log::warning('[Shipmozo] calculateRate (suggestion): No rates returned by Shipmozo API.');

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
            Log::warning('[Shipmozo] calculateRate (suggestion): No serviceable options returned.');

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

        if (config('app.debug')) {
            Log::info("[Shipmozo] calculateRate (suggestion): Selected cheapest option: {$best['name']}, Rate: {$best['rate']}, ETA: {$best['eta']}");
        }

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
        if ($pickupPincode <= 0) {
            $pickupPincode = 412201;
        }

        $url = $this->baseUrl($partner).self::PATH_RATE_CALCULATOR;
        if (config('app.debug')) {
            Log::info("[Shipmozo] fetchRates: Querying live rates at URL: {$url} from: {$pickupPincode} to: {$deliveryPincode}");
        }

        try {
            $payload = [
                'order_id' => '',
                'pickup_pincode' => $pickupPincode,
                'delivery_pincode' => $deliveryPincode,
                'payment_type' => 'PREPAID',
                'shipment_type' => 'FORWARD',
                'order_amount' => $orderAmount > 0 ? $orderAmount : 1000,
                'type_of_package' => 'SPS',
                'rov_type' => 'ROV_OWNER',
                'cod_amount' => '',
                'weight' => $weight,
                'dimensions' => [
                    [
                        'no_of_box' => '1',
                        'length' => (string) $length,
                        'width' => (string) $width,
                        'height' => (string) $height,
                    ],
                ],
            ];

            $response = $this->httpClient()
                ->withOptions([
                    'curl' => [
                        CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
                    ],
                ])
                ->withHeaders($this->headers($partner))
                ->timeout(15)
                ->post($url, $payload);

            if ($response->successful()) {
                $resData = $response->json();
                if (config('app.debug')) {
                    Log::info('[Shipmozo] fetchRates Response received. Result status: '.($resData['result'] ?? 'N/A'));
                }
                if (isset($resData['result']) && $resData['result'] == '1' && is_array($resData['data'])) {
                    $list = [];
                    foreach ($resData['data'] as $courierItem) {
                        $list[] = [
                            'name' => $courierItem['name'] ?? 'Shipmozo',
                            'serviceable' => true,
                            'rate' => floatval($courierItem['total_charges'] ?? 0),
                            'eta' => $courierItem['estimated_delivery'] ?? '—',
                            'eta_days' => (int) filter_var($courierItem['estimated_delivery'] ?? '3', FILTER_SANITIZE_NUMBER_INT) ?: 3,
                        ];
                    }
                    if (config('app.debug')) {
                        Log::info('[Shipmozo] fetchRates: Mapped '.count($list).' serviceable courier options.');
                    }

                    return $list;
                }
                Log::warning('[Shipmozo] fetchRates Response result was not 1 or data was not array: '.json_encode($resData));
            } else {
                Log::warning('[Shipmozo] fetchRates HTTP status failed: '.$response->status().' Body: '.$response->body());
            }
        } catch (\Throwable $e) {
            Log::error('Shipmozo Rate Service Error: '.$e->getMessage());
        }

        return [];
    }

    /**
     * Save/persist draft shipment state when push order succeeds but a subsequent booking step fails.
     */
    public function saveDraftShipment(
        Order $order,
        array $pushResponse,
        ?string $shipId = null,
        ?string $referenceId = null
    ): void {
        try {
            $pushData = $pushResponse['data'] ?? [];
            $shipId = $shipId
                ?: ($pushData['order_id'] ?? $order->ship_id ?? null);
            $refId = $referenceId
                ?: ($pushData['reference_id'] ?? $order->reference_id ?? $order->order_number);

            $order->ship_id = $shipId;
            $order->reference_id = $refId;
            $order->shipment_status = 'draft';
            $order->save();

            ShipmentLog::updateOrCreate(
                [
                    'order_id' => $order->id,
                    'shipment_status' => 'draft',
                ],
                [
                    'courier_name' => 'Shipmozo',
                    'tracking_number' => $refId,
                    'remarks' => 'Order pushed to Shipmozo as draft.',
                    'metadata' => [
                        'provider' => 'shipmozo',
                        'ship_id' => $shipId,
                        'reference_id' => $refId,
                        'shipmozo_order_id' => $shipId,
                        'booked_by' => auth()->id(),
                        'push_response' => $pushResponse,
                    ],
                    'awb_response' => $pushResponse,
                ]
            );

            Log::info("[Shipmozo] saveDraftShipment: Order #{$order->order_number} saved as draft with Ship ID: {$shipId}, Reference ID: {$refId}");
        } catch (\Throwable $e) {
            Log::error("[Shipmozo] saveDraftShipment failed for Order #{$order->order_number}: ".$e->getMessage());
        }
    }

    /**
     * Book shipment via Shipmozo API.
     *
     * @param  array  $partner  — Active Shipmozo partner settings
     * @param  array  $booking  — Shipment details (weight, length, width, height, pincode, courier_name)
     * @return array ['success', 'awb', 'raw_response', 'message']
     */
    public function generateWaybill(array $partner, array $booking, Order $order): array
    {
        Log::info("[Shipmozo] generateWaybill: Starting booking process for Order Number: {$order->order_number}");

        $pushResponseData = null;
        $shipId = $order->ship_id ?? null;
        $referenceId = $order->reference_id ?? null;

        try {
            // Check if both ship_id and reference_id are already present on order (or from draft log)
            if (empty($shipId) || empty($referenceId)) {
                $draftLog = ShipmentLog::where('order_id', $order->id)
                    ->where('shipment_status', 'draft')
                    ->latest()
                    ->first();

                if ($draftLog) {
                    $shipId = $draftLog->metadata['ship_id'] ?? $draftLog->metadata['shipmozo_order_id'] ?? $shipId;
                    $referenceId = $draftLog->metadata['reference_id'] ?? $draftLog->tracking_number ?? $referenceId;
                    $pushResponseData = $draftLog->awb_response ?? $draftLog->metadata['push_response'] ?? [];
                }
            }

            if (! empty($shipId) && ! empty($referenceId)) {
                Log::info("[Shipmozo] generateWaybill: Both ship_id ({$shipId}) and reference_id ({$referenceId}) are available. Skipping Push Order API and jumping to Assign Courier.");
            }

            // 1. Resolve Warehouse ID
            $warehouseId = $partner['warehouse_id'] ?? null;
            $apiWhPincode = null;
            if (empty($warehouseId)) {

                $whUrl = $this->baseUrl($partner).self::PATH_GET_WAREHOUSES;

                Log::info("[Shipmozo] generateWaybill: Warehouse ID is empty. Querying warehouses from URL: {$whUrl}");

                $whRes = $this->httpClient()
                    ->withOptions(['curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4]])
                    ->withHeaders($this->headers($partner))
                    ->timeout(15)
                    ->get($whUrl);

                if ($whRes->successful()) {

                    $whData = $whRes->json();

                    if (isset($whData['result']) && (string) $whData['result'] === '1' && ! empty($whData['data'])) {
                        $firstWh = collect($whData['data'])->first(fn ($w) => ($w['default'] ?? '') === 'YES') ?? $whData['data'][0];
                        $warehouseId = $firstWh['id'] ?? $firstWh['warehouse_id'] ?? null;
                        $apiWhPincode = $firstWh['pin_code'] ?? $firstWh['pincode'] ?? null;
                        Log::info("[Shipmozo] generateWaybill: Resolved default Warehouse ID: {$warehouseId}, Pincode: {$apiWhPincode}");
                    }
                } else {
                    Log::warning('[Shipmozo] generateWaybill: Failed to query warehouses. HTTP: '.$whRes->status());
                }

                if (empty($warehouseId)) {
                    $isUat = ($partner['active_environment'] ?? 'test') === 'test' || app()->environment('testing');
                    if ($isUat) {
                        $warehouseId = '1';
                    }
                }
            }

            // 2. Resolve default warehouse pincode
            $pickupPincode = 412201;
            if ($apiWhPincode && (int) $apiWhPincode > 0) {
                $pickupPincode = (int) $apiWhPincode;
            } elseif ($warehouseId) {
                $wh = Warehouse::where('warehouse_id', $warehouseId)->first()
                    ?? Warehouse::where('is_default', true)->first()
                    ?? Warehouse::query()->first();
                if ($wh && ! empty($wh->pin_code)) {
                    $pickupPincode = (int) $wh->pin_code;
                } elseif ($wh && ! empty($wh->pincode)) {
                    $pickupPincode = (int) $wh->pincode;
                }
            }
            Log::info("[Shipmozo] generateWaybill: resolved pickup pincode: {$pickupPincode} for warehouse: {$warehouseId}");

            // Push order to Shipmozo only if ship_id and reference_id are not both available
            if (empty($shipId) || empty($referenceId)) {
                // 3. Build product details (auto-sync items to match project pack size and amount)
                $order->ensureItemsSynced();
                $order->load('items');
                $productDetails = [];
                if ($order->items->count() > 0) {
                    foreach ($order->items as $item) {
                        $productDetails[] = [
                            'name' => $item->product_name ?: 'Plants Product',
                            'sku_number' => $item->sku ?: 'SKU-GENERIC',
                            'quantity' => max(1, intval($item->quantity)),
                            'discount' => '',
                            'hsn' => '#123',
                            'unit_price' => floatval($item->unit_price ?: 0) ?: 10.0,
                            'product_category' => 'Plants',
                        ];
                    }
                } else {
                    $productDetails[] = [
                        'name' => 'Plantsguru Product',
                        'sku_number' => 'SKU-GENERIC',
                        'quantity' => 1,
                        'discount' => '',
                        'hsn' => '#123',
                        'unit_price' => 10.0,
                        'product_category' => 'Other',
                    ];
                }

                // 4. Push Order details to Shipmozo
                $pushUrl = $this->baseUrl($partner).self::PATH_PUSH_ORDER;
                $deliveryPincodeClean = preg_replace('/\D/', '', (string) ($booking['pincode'] ?? $order->pincode ?? ''));
                $pushPayload = [
                    'order_id' => $order->order_number,
                    'order_date' => $order->order_date ? $order->order_date->toDateString() : date('Y-m-d'),
                    'order_type' => 'NON-ESSENTIALS',
                    'consignee_name' => $order->customer_name,
                    'consignee_phone' => $order->customer_phone,
                    'consignee_alternate_phone' => '',
                    'consignee_email' => $order->customer_email,
                    'consignee_address_line_one' => substr($order->address_line1 ?: ($order->shipping_address ?? ''), 0, 100),
                    'consignee_address_line_two' => substr(! empty($order->address_line1) ? trim(($order->address_line2 ? $order->address_line2 : '').($order->landmark ? ($order->address_line2 ? ', ' : '').'Landmark: '.$order->landmark : '')) : (substr($order->shipping_address ?? '', 100, 100) ?: ''), 0, 100),
                    'consignee_pin_code' => $deliveryPincodeClean ?: $booking['pincode'],
                    'consignee_city' => $order->extracted_city,
                    'consignee_state' => $order->extracted_state,
                    'product_detail' => $productDetails,
                    'payment_type' => 'PREPAID',
                    'cod_amount' => '',
                    'weight' => floatval($booking['weight']), // grams (DB now stores grams)
                    'length' => floatval($booking['length']),
                    'width' => floatval($booking['width']),
                    'height' => floatval($booking['height']),
                    'warehouse_id' => (string) $warehouseId,
                    'gst_ewaybill_number' => '',
                    'gstin_number' => '',
                ];

                Log::info("[Shipmozo] generateWaybill: Pushing order to URL: {$pushUrl}");
                $pushResponse = $this->httpClient()
                    ->withOptions(['curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4]])
                    ->withHeaders($this->headers($partner))
                    ->timeout(20)
                    ->post($pushUrl, $pushPayload);

                Log::info('[Shipmozo] generateWaybill: Push order Response: '.$pushResponse->status().' Body: '.$pushResponse->body());

                // Self-healing: if fails with invalid warehouse id, retry once by resolving a valid warehouse ID
                $isWarehouseInvalid = false;
                if ($pushResponse->successful()) {
                    $resJson = $pushResponse->json() ?? [];
                    $errorMsg = $resJson['data']['error'] ?? '';
                    if (stripos($errorMsg, 'warehouse') !== false) {
                        $isWarehouseInvalid = true;
                    }
                }

                if (! $pushResponse->successful() || (string) ($pushResponse->json()['result'] ?? '0') !== '1') {
                    if ($isWarehouseInvalid) {
                        Log::warning('[Shipmozo] generateWaybill: Warehouse ID is invalid. Initiating self-healing retry.');
                        $whUrl = $this->baseUrl($partner).self::PATH_GET_WAREHOUSES;
                        $whRes = $this->httpClient()
                            ->withOptions(['curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4]])
                            ->withHeaders($this->headers($partner))
                            ->timeout(15)
                            ->get($whUrl);
                        if ($whRes->successful()) {
                            $whData = $whRes->json();
                            if (isset($whData['result']) && (string) $whData['result'] === '1' && ! empty($whData['data'])) {
                                $firstWh = collect($whData['data'])->first(fn ($w) => ($w['default'] ?? '') === 'YES') ?? $whData['data'][0];
                                $newWarehouseId = $firstWh['id'] ?? $firstWh['warehouse_id'] ?? null;
                                if ($newWarehouseId && (string) $newWarehouseId !== (string) $warehouseId) {
                                    $warehouseId = $newWarehouseId;
                                    $pushPayload['warehouse_id'] = (string) $warehouseId;
                                    Log::info("[Shipmozo] generateWaybill: Retrying push order with Warehouse ID: {$warehouseId}");
                                    $pushResponse = $this->httpClient()
                                        ->withOptions(['curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4]])
                                        ->withHeaders($this->headers($partner))
                                        ->timeout(20)
                                        ->post($pushUrl, $pushPayload);
                                    Log::info('[Shipmozo] generateWaybill: Retry push order Response: '.$pushResponse->status().' Body: '.$pushResponse->body());
                                }
                            }
                        }
                    }
                }

                if (! $pushResponse->successful() || (string) ($pushResponse->json()['result'] ?? '0') !== '1') {
                    $msg = $pushResponse->json()['message'] ?? 'Push-Order failed';
                    Log::error("[Shipmozo] generateWaybill: Push order failed for Order: {$order->order_number}. Error: {$msg}");

                    return [
                        'success' => false,
                        'message' => 'Shipmozo push-order error: '.$msg.' - Status: '.$pushResponse->status().' - Details: '.$pushResponse->body(),
                        'raw_response' => $pushResponse->json() ?? ['body' => $pushResponse->body()],
                    ];
                }

                $pushResponseData = $pushResponse->json() ?? [];
                $pushData = $pushResponseData['data'] ?? [];
                if (is_array($pushData) && isset($pushData[0]) && is_array($pushData[0])) {
                    $pushItem = $pushData[0];
                } else {
                    $pushItem = is_array($pushData) ? $pushData : [];
                }

                $shipId = (string) ($pushItem['order_id'] ?? $pushItem['id'] ?? $pushItem['ship_id'] ?? $order->ship_id ?? '');
                $referenceId = (string) ($pushItem['reference_id'] ?? $order->reference_id ?? '');

                // Update ship_id and reference_id immediately on the Order model if available
                if ($shipId) {
                    $order->ship_id = $shipId;
                }
                if ($referenceId) {
                    $order->reference_id = $referenceId;
                }
                if ($shipId || $referenceId) {
                    $order->save();
                }

                Log::info("[Shipmozo] generateWaybill: Successfully updated ship_id ({$shipId}) and reference_id ({$referenceId}) on Order #{$order->order_number} immediately after push-order.");
            }

            // 5. Look up Courier ID matching the chosen courier name
            $courier = trim((string) ($booking['courier_name'] ?? ''));
            $rateUrl = $this->baseUrl($partner).self::PATH_RATE_CALCULATOR;
            $orderAmt = floatval(($order->amount ?? 0) > 0 ? $order->amount : 1000);
            $deliveryPincode = intval(preg_replace('/\D/', '', (string) ($booking['pincode'] ?? '')));
            if ($deliveryPincode <= 0) {
                $deliveryPincode = intval(preg_replace('/\D/', '', (string) ($order->pincode ?? '')));
            }

            $ratePayload = [
                'order_id' => '',
                'pickup_pincode' => $pickupPincode,
                'delivery_pincode' => $deliveryPincode,
                'payment_type' => 'PREPAID',
                'shipment_type' => 'FORWARD',
                'order_amount' => $orderAmt,
                'type_of_package' => 'SPS',
                'rov_type' => 'ROV_OWNER',
                'cod_amount' => '',
                'weight' => max(10, floatval($booking['weight'] ?? 500)), // grams (DB now stores grams)

                'dimensions' => [
                    [
                        'no_of_box' => '1',
                        'length' => (string) max(1, floatval($booking['length'] ?? 10)),
                        'width' => (string) max(1, floatval($booking['width'] ?? 10)),
                        'height' => (string) max(1, floatval($booking['height'] ?? 10)),
                    ],
                ],
            ];

            Log::info("[Shipmozo] generateWaybill: Fetching couriers from rate-calculator to resolve ID for '{$courier}'. Origin: {$pickupPincode}, Dest: {$deliveryPincode}");
            $rateResponse = $this->httpClient()
                ->withOptions(['curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4]])
                ->withHeaders($this->headers($partner))
                ->timeout(15)
                ->post($rateUrl, $ratePayload);

            Log::info('[Shipmozo] generateWaybill: rate-calculator Response: '.$rateResponse->status().' Body: '.$rateResponse->body());

            $courierId = null;
            $rateData = [];
            if ($rateResponse->successful()) {
                $rateData = $rateResponse->json();
                if (isset($rateData['result']) && (string) $rateData['result'] === '1' && is_array($rateData['data'] ?? null)) {
                    $courierList = $rateData['data'];

                    $matchedRate = 0.0;

                    // Match courier name with selected courier
                    if (! empty($courier)) {
                        foreach ($courierList as $item) {
                            $itemName = (string) ($item['name'] ?? '');
                            if (stripos($itemName, $courier) !== false || stripos($courier, $itemName) !== false) {
                                $courierId = $item['id'] ?? $item['courier_id'] ?? null;
                                $matchedRate = floatval($item['total_charges'] ?? $item['rate'] ?? 0);
                                break;
                            }
                        }

                        // Keyword match fallback for brand name
                        if (! $courierId) {
                            $courierKeywords = array_filter(explode(' ', strtolower(preg_replace('/[^a-zA-Z0-9\s]/', '', $courier))));
                            foreach ($courierList as $item) {
                                $itemName = strtolower((string) ($item['name'] ?? ''));
                                foreach ($courierKeywords as $kw) {
                                    if (strlen($kw) >= 3 && str_contains($itemName, $kw)) {
                                        $courierId = $item['id'] ?? $item['courier_id'] ?? null;
                                        $matchedRate = floatval($item['total_charges'] ?? $item['rate'] ?? 0);
                                        break 2;
                                    }
                                }
                            }
                        }
                    }
                }
            }

            if (! $courierId) {
                $rateErrMsg = $rateResponse->json()['message'] ?? $rateResponse->body();
                Log::error("[Shipmozo] generateWaybill: Courier '{$courier}' could not be assigned for Order: {$order->order_number}. Rate response: {$rateErrMsg}");
                $this->saveDraftShipment($order, $pushResponseData ?? [], $shipId, $referenceId);

                return [
                    'success' => false,
                    'message' => "Courier not assigned: Selected courier '{$courier}' could not be assigned or is not serviceable for this delivery pincode. Please try again or select another available courier.".($rateErrMsg ? ' ('.$rateErrMsg.')' : ''),
                ];
            }

            Log::info("[Shipmozo] generateWaybill: Resolved Courier ID: {$courierId} for Courier: {$courier}");

            // 6. Assign Courier to the pushed order using ship_id ($shipId)
            $assignUrl = $this->baseUrl($partner).self::PATH_ASSIGN_COURIER;
            Log::info("[Shipmozo] generateWaybill: Assigning Courier ID {$courierId} to Order: {$order->order_number} (ship_id: {$shipId}, Ref: {$referenceId}) at URL: {$assignUrl}");
            $assignResponse = $this->httpClient()
                ->withOptions(['curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4]])
                ->withHeaders($this->headers($partner))
                ->timeout(20)
                ->post($assignUrl, [
                    'order_id' => $shipId,
                    'courier_id' => $courierId,
                ]);

            Log::info('[Shipmozo] generateWaybill: Assign courier response status: '.$assignResponse->status().' Body: '.$assignResponse->body());

            if (! $assignResponse->successful() || (string) ($assignResponse->json()['result'] ?? '0') !== '1') {
                $msg = $assignResponse->json()['message'] ?? 'Assign-Courier failed';
                Log::error("[Shipmozo] generateWaybill: Assign courier failed for Order: {$order->order_number}. Error: {$msg}");
                $this->saveDraftShipment($order, $pushResponseData ?? [], $shipId, $referenceId);

                return [
                    'success' => false,
                    'message' => 'Shipmozo assign-courier error: '.$msg,
                ];
            }

            // 7. Schedule Pickup using ship_id ($shipId) and get AWB
            $scheduleUrl = $this->baseUrl($partner).self::PATH_SCHEDULE_PICKUP;
            Log::info("[Shipmozo] generateWaybill: Scheduling pickup for Order: {$order->order_number} (ship_id: {$shipId}) at URL: {$scheduleUrl}");
            $scheduleResponse = $this->httpClient()
                ->withOptions(['curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4]])
                ->withHeaders($this->headers($partner))
                ->timeout(20)
                ->post($scheduleUrl, [
                    'order_id' => $shipId,
                ]);

            Log::info('[Shipmozo] generateWaybill: Schedule pickup response status: '.$scheduleResponse->status().' Body: '.$scheduleResponse->body());

            if (! $scheduleResponse->successful() || (string) ($scheduleResponse->json()['result'] ?? '0') !== '1') {
                $msg = $scheduleResponse->json()['message'] ?? 'Schedule-Pickup failed';
                Log::error("[Shipmozo] generateWaybill: Schedule pickup failed for Order: {$order->order_number}. Error: {$msg}");
                $this->saveDraftShipment($order, $pushResponseData ?? [], $shipId, $referenceId);

                return [
                    'success' => false,
                    'message' => 'Shipmozo schedule-pickup error: '.$msg,
                ];
            }

            $scheduleData = $scheduleResponse->json();
            $awb = $scheduleData['data']['awb_number'] ?? null;

            // Update shipment status from 'draft' to 'booked' on successful completion
            $order->ship_id = $shipId;
            $order->reference_id = $referenceId;
            $order->shipment_status = 'booked';
            $order->save();

            ShipmentLog::where('order_id', $order->id)
                ->where('shipment_status', 'draft')
                ->update(['shipment_status' => 'booked']);

            Log::info("[Shipmozo] generateWaybill: Booking complete for Order: {$order->order_number} (ship_id: {$shipId}). Waybill AWB generated: {$awb}");

            return [
                'success' => true,
                'awb' => $awb,
                'rate' => round(floatval($matchedRate ?? 0), 2),
                'raw_response' => $scheduleData,
            ];
        } catch (\Throwable $e) {
            if (! empty($shipId) || ! empty($referenceId) || ! empty($pushResponseData)) {
                $this->saveDraftShipment($order, $pushResponseData ?? [], $shipId, $referenceId);
            }
            Log::error('[Shipmozo] generateWaybill Exception: '.$e->getMessage().' - Trace: '.$e->getTraceAsString());

            return [
                'success' => false,
                'message' => 'Shipmozo booking exception: '.$e->getMessage(),
            ];
        }
    }

    /**
     * Cancel an order/shipment in Shipmozo.
     *
     * @param  array  $partner  — Active Shipmozo partner settings
     * @param  string  $orderNumberOrAwb  — Order number or AWB to cancel
     * @return array ['success', 'message', 'raw_response']
     */
    public function cancelWaybill(array $partner, string $orderNumberOrAwb): array
    {
        $url = $this->baseUrl($partner).self::PATH_CANCEL_ORDER;
        Log::info("[Shipmozo] cancelWaybill: Cancelling order/AWB: {$orderNumberOrAwb} at URL: {$url}");

        try {
            $response = $this->httpClient()
                ->withOptions(['curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4]])
                ->withHeaders($this->headers($partner))
                ->timeout(15)
                ->post($url, [
                    'order_id' => $orderNumberOrAwb,
                ]);

            $data = $response->json() ?? [];

            if ($response->successful() && (string) ($data['result'] ?? '0') === '1') {
                Log::info("[Shipmozo] cancelWaybill: Cancellation successful for {$orderNumberOrAwb}.");

                return [
                    'success' => true,
                    'message' => $data['message'] ?? 'Shipment cancelled successfully.',
                    'raw_response' => $data,
                ];
            }

            $msg = $data['message'] ?? ('HTTP '.$response->status());
            Log::warning("[Shipmozo] cancelWaybill: Cancellation failed for {$orderNumberOrAwb}. Response: ".json_encode($data));

            return [
                'success' => false,
                'message' => 'Shipmozo cancellation failed: '.$msg,
                'raw_response' => $data,
            ];
        } catch (\Throwable $e) {
            Log::error('[Shipmozo] cancelWaybill exception: '.$e->getMessage());

            return [
                'success' => false,
                'message' => 'Connection error: '.$e->getMessage(),
            ];
        }
    }
}
