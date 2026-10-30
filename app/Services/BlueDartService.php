<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Order;
use App\Models\Warehouse;
use App\Services\Concerns\MakesHttpRequests;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Blue Dart APIGEE v1 API Service
 *
 * Handles all communication with Blue Dart's APIGEE platform.
 * Endpoint base:
 *   Production : https://apigateway.bluedart.com
 *   UAT        : https://apigateway-uat.bluedart.com
 */
class BlueDartService
{
    use MakesHttpRequests;
    // ─── Endpoint paths ──────────────────────────────────────────────────────
    private const PATH_TOKEN = '/in/transportation/token/v1/login';

    private const PATH_SERVICEABILITY = '/in/transportation/finder/v1/GetServicesforPincodeAndProduct';

    private const PATH_TRANSIT_TIME = '/in/transportation/transit/v1/GetDomesticTransitTimeForPinCodeandProduct';

    private const PATH_GENERATE_WAYBILL = '/in/transportation/waybill/v1/GenerateWayBill';

    private const PATH_IMPORT_DATA = '/in/transportation/waybill/v1/ImportData';

    private const PATH_CANCEL_WAYBILL = '/in/transportation/waybill/v1/CancelWaybill';

    private const PATH_UPDATE_EWAYBILL = '/in/transportation/waybill/v1/UpdateEWayBill';

    private const PATH_TRACKING = '/in/transportation/tracking/v1';

    // ─── Base URLs ────────────────────────────────────────────────────────────
    private const BASE_PRODUCTION = 'https://apigateway.bluedart.com';

    private const BASE_UAT = 'https://apigateway-uat.bluedart.com';

    // ─── Helpers ──────────────────────────────────────────────────────────────

    /**
     * Resolve the APIGEE base URL from partner settings.
     */
    private function baseUrl(array $partner): string
    {
        $stored = rtrim($partner['api_base_url'] ?? '', '/');
        if (! empty($stored)) {
            return $stored;
        }
        $env = $partner['active_environment'] ?? config('app.courier_default_env', 'production');

        return $env === 'production' ? self::BASE_PRODUCTION : self::BASE_UAT;
    }

    /**
     * Build the standard Profile object required by every Blue Dart API call.
     */
    private function profile(array $partner, string $apiType = 'S'): array
    {
        return [
            'Api_type' => $apiType,
            'LicenceKey' => $partner['licence_key'] ?? '',
            'LoginID' => $partner['login_id'] ?? '',
        ];
    }

    /**
     * Helper to verify if a JWT is expired.
     */
    private function isTokenExpired(?string $token): bool
    {
        if (empty($token)) {
            return true;
        }

        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return true;
        }

        $payload = json_decode(base64_decode($parts[1]), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return true;
        }

        $exp = $payload['exp'] ?? 0;

        // Consider expired if it expires within the next 60 seconds
        return $exp <= (time() + 60);
    }

    /**
     * Get a valid JWT token for the partner.
     * Uses cache (23 hrs) and falls back to stored token in settings.
     */
    public function getToken(array $partner): ?string
    {
        $env = $partner['active_environment'] ?? config('app.courier_default_env', 'production');
        $cacheKey = 'bluedart_token_'.($partner['id'] ?? 'default').'_'.$env;

        $cached = Cache::get($cacheKey);
        if ($cached && ! $this->isTokenExpired($cached)) {
            return $cached;
        }

        $clientId = $partner['public_key'] ?? '';
        $clientSecret = $partner['private_key'] ?? '';
        $storedJwt = $partner['password'] ?? '';

        // If the stored JWT is still valid, seed cache and use it
        if (! empty($storedJwt) && ! $this->isTokenExpired($storedJwt)) {
            Cache::put($cacheKey, $storedJwt, now()->addHours(23));

            return $storedJwt;
        }

        // Cannot refresh without credentials
        if (empty($clientId) || empty($clientSecret)) {
            return ! empty($storedJwt) ? $storedJwt : null;
        }

        $url = $this->baseUrl($partner).self::PATH_TOKEN;
        Log::info('[BlueDart] Token generation URL: '.$url);

        try {
            $request = $this->httpClient()
                ->withHeaders([
                    'client_id' => $clientId,
                    'client_secret' => $clientSecret,
                    'Content-Type' => 'application/json',
                ])
                ->timeout(15);

            $response = $request->get($url);

            if ($response->successful()) {
                $data = $response->json();
                if (! empty($data['JWTToken'])) {
                    $token = $data['JWTToken'];
                    Cache::put($cacheKey, $token, now()->addHours(23));
                    Log::info('[BlueDart] Token generated successfully: '.$token);

                    return $token;
                } else {
                    Log::warning('[BlueDart] Token response successful but missing JWTToken field.', [
                        'status' => $response->status(),
                        'body' => $response->body(),
                    ]);
                }
            } else {
                Log::warning('[BlueDart] Token request failed.', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
            }
        } catch (\Throwable $e) {
            Log::error('[BlueDart] Token error: '.$e->getMessage());
        }

        return ! empty($storedJwt) ? $storedJwt : null;
    }

    // ─── 2. Serviceability Check ──────────────────────────────────────────────

    /**
     * Check if Blue Dart services a given pincode for a product.
     *
     * Endpoint: GET /in/transportation/finder/v1/GetServicesforPincodeAndProduct
     */
    public function checkServiceability(
        array $partner,
        string $pincode,
        string $productCode = 'E',
        string $subProductCode = '',
        string $packType = ''
    ): bool {
        $token = $this->getToken($partner);
        $isUat = ($partner['active_environment'] ?? 'production') === 'test';
        if (! $token) {
            Log::warning('[BlueDart] checkServiceability: no token available for partner '.($partner['id'] ?? 'unknown'));

            return false;
        }

        $url = $this->baseUrl($partner).self::PATH_SERVICEABILITY;

        if (config('app.debug')) {
            Log::info('[BlueDart] Base URL', ['url' => $url]);
            Log::info('Product Code: ', ['pCode' => $pCode]);
            Log::info('Sub Product Code: ', ['subPCode' => $subPCode]);
            Log::info('Pack Type: ', ['pType' => $pType]);
        }

        try {
            $response = $this->httpClient()
                ->withHeaders([
                    'JWTToken' => $token,
                    'Content-Type' => 'application/json',
                ])
                ->timeout(15)
                ->post($url, [
                    'pinCode' => $pincode,
                    'ProductCode' => $pCode,
                    'SubProductCode' => $subPCode,
                    'PackType' => $pType,
                    'Feature' => '',
                    'profile' => $this->profile($partner, 'S'),
                ]);

            if (config('app.debug')) {
                Log::info('[BlueDart] Serviceability response', [
                    'pincode' => $pincode,
                    'http' => $response->status(),
                    'body' => substr($response->body(), 0, 500),
                ]);
            }

            $body = $response->body();
            if (! $response->successful() || str_contains($body, 'UserDoesNotExists')) {
                if (config('app.debug')) {
                    Log::info('[BlueDart] checkServiceability: User does not exist.');
                }

                return false;
            }

            $data = $response->json();

            // ── Strategy 1: IsError field (may be bool, string, or int) ──────
            if (array_key_exists('IsError', $data)) {
                $isError = $data['IsError'];
                // Treat false / "false" / 0 / "0" / null / "" as non-error (serviceable)
                $isErrorBool = filter_var($isError, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                if ($isErrorBool === false || ($isErrorBool === null && in_array($isError, [0, '0', '', null], true))) {
                    if (config('app.debug')) {
                        Log::info('[BlueDart] Serviceability: IsError=false → serviceable', ['pincode' => $pincode]);
                    }

                    return true;
                }
                // IsError is truthy — check ErrorMessage for details
                Log::warning('[BlueDart] Serviceability: IsError='.var_export($isError, true), [
                    'pincode' => $pincode,
                    'message' => $data['ErrorMessage'] ?? 'n/a',
                ]);
            }

            // ── Strategy 2: Nested result wrapper with ServiceCenterCode ─────
            $resultKey = 'GetServicesforPincodeAndProductResult';
            $ref = $data[$resultKey] ?? [];

            if (! empty($ref)) {
                $isError = isset($ref['IsError']) ? filter_var($ref['IsError'], FILTER_VALIDATE_BOOLEAN) : false;
                $deliveryService = trim((string) ($ref['DeliveryService'] ?? ''));
                $pickupService = trim((string) ($ref['PickupService'] ?? ''));

                if ($isError === true || (strtolower($deliveryService) === 'no' && strtolower($pickupService) === 'no')) {
                    if (config('app.debug')) {
                        Log::info('[BlueDart] Serviceability: IsError is true or both services are No → not serviceable', [
                            'pincode' => $pincode,
                            'IsError' => $isError,
                            'DeliveryService' => $deliveryService,
                            'PickupService' => $pickupService,
                        ]);
                    }

                    return false;
                }

                if ($isError === false && strtolower($deliveryService) === 'yes' && (strtolower($pickupService) === 'yes' || strtolower($pickupService) === 'no')) {
                    if (config('app.debug')) {
                        Log::info('[BlueDart] Serviceability: IsError is false, DeliveryService is Yes, PickupService is valid → serviceable', [
                            'pincode' => $pincode,
                            'IsError' => $isError,
                            'DeliveryService' => $deliveryService,
                            'PickupService' => $pickupService,
                        ]);
                    }

                    return true;
                }

                // Has a pincode service center code → serviceable
                if (! empty($ref['PincodeServiceCenterCode'])) {
                    if (config('app.debug')) {
                        Log::info('[BlueDart] Serviceability: PincodeServiceCenterCode present → serviceable', [
                            'pincode' => $pincode,
                            'code' => $ref['PincodeServiceCenterCode'],
                        ]);
                    }

                    return true;
                }
            }

            // ── Strategy 3: Error message empty = serviceable ────────────────
            if (array_key_exists('ErrorMessage', $data) && empty($data['ErrorMessage'])) {
                if (config('app.debug')) {
                    Log::info('[BlueDart] Serviceability: empty ErrorMessage → serviceable', ['pincode' => $pincode]);
                }

                return true;
            }
        } catch (\Throwable $e) {
            Log::error('[BlueDart] Serviceability error: '.$e->getMessage());
        }

        return false;
    }

    // ─── 3. Transit Time ─────────────────────────────────────────────────────

    /**
     * Get estimated transit time between two pincodes.
     *
     * Endpoint: POST /in/transportation/transit/v1/GetDomesticTransitTimeForPinCodeandProduct
     *
     * @return array|null ['expected_delivery' => '...', 'area' => '...', 'service_center' => '...']
     */
    public function getTransitTime(
        array $partner,
        string $fromPincode,
        string $toPincode,
        string $productCode = 'E',
        string $subProductCode = ''
    ): ?array {
        $token = $this->getToken($partner);
        $isUat = ($partner['active_environment'] ?? 'production') === 'test';
        if (! $token) {
            Log::warning('[BlueDart] Transit Time: JWT token not found.');

            return null;
        }

        $url = $this->baseUrl($partner).self::PATH_TRANSIT_TIME;

        $pCode = (! empty($partner['product_code'])) ? $partner['product_code'] : $productCode;
        $subPCode = (! empty($partner['sub_product_code'])) ? $partner['sub_product_code'] : $subProductCode;

        try {
            $milliseconds = time() * 1000;
            $wcfDate = '/Date('.$milliseconds.')/';

            $response = $this->httpClient()
                ->withHeaders([
                    'JWTToken' => $token,
                    'Content-Type' => 'application/json',
                ])
                ->timeout(15)
                ->post($url, [
                    'pPinCodeFrom' => $fromPincode,
                    'pPinCodeTo' => $toPincode,
                    'pProductCode' => $pCode,
                    'pSubProductCode' => $subPCode,
                    'pPudate' => $wcfDate,
                    'pPickupTime' => now()->format('H').':00',
                    'profile' => $this->profile($partner, 'S'),
                ]);

            if (config('app.debug')) {
                Log::info('[BlueDart] Transit Time Response', [
                    'http_status' => $response->status(),
                    'body' => $response->body(),
                ]);
            }

            $body = $response->body();
            if (! $response->successful() || str_contains($body, 'UserDoesNotExists')) {
                if (config('app.debug')) {
                    Log::info('[BlueDart] Transit Time: User does not exist.');
                }

                return null;
            }

            if ($response->successful()) {
                $data = $response->json();
                if (config('app.debug')) {
                    Log::info('[BlueDart] Transit Time Parsed JSON', $data);
                }
                $ref = $data['GetDomesticTransitTimeForPinCodeandProductResult'] ?? [];

                if (! empty($ref)) {
                    $isError = isset($ref['IsError']) ? filter_var($ref['IsError'], FILTER_VALIDATE_BOOLEAN) : false;
                    $errorMessage = trim((string) ($ref['ErrorMessage'] ?? ''));
                    $expectedDelivery = $ref['ExpectedDateDelivery'] ?? null;
                    $expectedPOD = $ref['ExpectedDatePOD'] ?? null;
                    $serviceCenter = $ref['ServiceCenter'] ?? null;

                    if (
                        $isError === true ||
                        strcasecmp($errorMessage, 'valid') !== 0 ||
                        $expectedDelivery === null ||
                        $expectedPOD === null ||
                        $serviceCenter === null
                    ) {
                        if (config('app.debug')) {
                            Log::info('[BlueDart] Transit Time: Not serviceable based on criteria', [
                                'IsError' => $isError,
                                'ErrorMessage' => $errorMessage,
                                'ExpectedDateDelivery' => $expectedDelivery,
                                'ExpectedDatePOD' => $expectedPOD,
                                'ServiceCenter' => $serviceCenter,
                            ]);
                        }

                        return null;
                    }

                    return [
                        'expected_delivery' => $expectedDelivery,
                        'expected_pod' => $expectedPOD,
                        'area' => $ref['Area'] ?? null,
                        'service_center' => $serviceCenter,
                    ];
                }
            }
        } catch (\Throwable $e) {
            Log::error('[BlueDart] Transit time error: '.$e->getMessage());
        }

        return null;
    }

    // ─── 4. Generate Waybill ──────────────────────────────────────────────────

    /**
     * Generate a waybill (AWB) for a shipment.
     *
     * Endpoint: POST /in/transportation/waybill/v1/GenerateWayBill
     *
     * @param  array  $partner  — Active courier partner settings
     * @param  array  $booking  — ['weight', 'length', 'width', 'height', 'pincode', 'product_code']
     * @return array ['success', 'awb', 'raw_response', 'message']
     */
    public function generateWaybill(
        array $partner,
        array $booking,
        Order $order,
        ?Warehouse $warehouse = null
    ): array {
        $token = $this->getToken($partner);
        $isUat = ($partner['active_environment'] ?? 'production') === 'test';
        if (! $token) {
            return [
                'success' => false,
                'message' => 'Failed to generate Blue Dart JWT token. Please refresh token in Courier Settings.',
            ];
        }

        if ($isUat) {
            Log::info('[BlueDart] generateWaybill: UAT fallback mock (no token).');
            $mockAwb = '777'.mt_rand(10000000, 99999999);

            return [
                'success' => true,
                'awb' => $mockAwb,
                'destination_area' => 'PNQ',
                'destination_loc' => 'PNQ',
                'raw_response' => [],
                'message' => 'Waybill generated successfully (Mock UAT Fallback).',
            ];
        }

        $url = $this->baseUrl($partner).self::PATH_GENERATE_WAYBILL;

        $waybillRequest = $this->prepareWaybillData($partner, $booking, $order, $warehouse);

        $payload = [
            'Profile' => $this->profile($partner, 'S'),
            'Request' => $waybillRequest,
        ];

        try {
            $response = $this->httpClient()
                ->withHeaders([
                    'JWTToken' => $token,
                    'Content-Type' => 'application/json',
                ])
                ->timeout(20)
                ->post($url, $payload);

            $raw = $response->json() ?? [];
            $body = $response->body();

            if ($response->successful()) {
                // Unwrap nested result if present
                $data = $raw['GenerateWayBillResult'] ?? $raw;

                if (! empty($data['IsError']) && $data['IsError'] === true) {
                    $info = $data['Status'][0]['StatusInformation']
                        ?? $data['StatusInformation']
                        ?? json_encode($data);

                    return [
                        'success' => false,
                        'message' => 'Blue Dart Error: '.$info,
                        'raw_response' => $raw,
                    ];
                }

                if (! empty($data['AWBNo'])) {
                    return [
                        'success' => true,
                        'awb' => $data['AWBNo'],
                        'destination_area' => $data['DestinationArea'] ?? '',
                        'destination_loc' => $data['DestinationLocation'] ?? '',
                        'raw_response' => $raw,
                        'message' => 'Waybill generated successfully.',
                    ];
                }
            }

            $errorMessage = 'Blue Dart gateway returned HTTP '.$response->status().': '.$response->body();
            if (! empty($raw['error-response'][0]['Status']) && is_array($raw['error-response'][0]['Status'])) {
                $statusInfos = array_filter(array_column($raw['error-response'][0]['Status'], 'StatusInformation'));
                if (! empty($statusInfos)) {
                    $errorMessage = 'Blue Dart Error: '.implode('; ', $statusInfos);
                }
            }

            return [
                'success' => false,
                'message' => $errorMessage,
                'raw_response' => $raw,
            ];
        } catch (\Throwable $e) {
            Log::error('[BlueDart] GenerateWayBill exception: '.$e->getMessage());

            return [
                'success' => false,
                'message' => 'Connection error: '.$e->getMessage(),
            ];
        }
    }

    /**
     * Prepare a single WayBillGenerationRequest object array for an order (used for single & bulk waybill generation).
     *
     * @param  array  $booking  ['pincode', 'length', 'width', 'height', 'weight', 'product_code', 'sub_product_code', 'pieces']
     */
    public function prepareWaybillData(
        array $partner,
        array $booking,
        Order $order,
        ?Warehouse $warehouse = null
    ): array {
        if ($warehouse === null) {
            $warehouse = Warehouse::where('warehouse_id', $partner['warehouse_id'] ?? null)->first()
                ?? Warehouse::where('is_default', true)->first()
                ?? Warehouse::first();
        }

        // ── Shipper & Return (warehouse details) ─────────────────────────────
        $originArea = $partner['origin_area'] ?? 'PNQ';
        $customerCode = $partner['client_code'] ?? '065041';
        $shipperName = substr($warehouse?->address_title ?? $warehouse?->name ?? 'Plantsguru Theur', 0, 35);
        $sender = substr($warehouse?->name ?? 'Harendra', 0, 35);

        if ($warehouse) {
            $line1 = trim($warehouse->address_line_one ?? '');
            $line2 = trim($warehouse->address_line_two ?? '');

            $shipperAddr1 = substr($line1, 0, 35);
            $remLine1 = strlen($line1) > 35 ? trim(substr($line1, 35)) : '';

            if (! empty($remLine1)) {
                $combinedRem = trim($remLine1.' '.$line2);
                $shipperAddr2 = substr($combinedRem, 0, 35);
                $shipperAddr3 = substr($combinedRem, 35, 35);
            } else {
                $shipperAddr2 = substr($line2, 0, 35);
                $shipperAddr3 = strlen($line2) > 35 ? substr($line2, 35, 35) : '';
            }
        } else {
            $shipperAddr1 = 'GAT No. 589, Infront of Jijau';
            $shipperAddr2 = 'Garden, Solapur - Pune Hwy';
            $shipperAddr3 = 'Theur, Kunjirwadi';
        }

        $shipperPincode = (string) ($warehouse?->pin_code ?? $partner['pincode'] ?? '412201');
        $shipperPhone = preg_replace('/\D/', '', (string) ($warehouse?->alternate_phone ?? $warehouse?->phone ?? '8668383708'));
        $shipperMobile = preg_replace('/\D/', '', (string) ($warehouse?->phone ?? $warehouse?->alternate_phone ?? '8668383708'));
        $shipperEmail = (string) ($warehouse?->email ?? '');

        // ── Consignee (customer details) ────────────────────────────────────
        $pincode = $booking['pincode'] ?? $order->extracted_pincode ?? $order->pincode ?? '';
        $custName = substr($order->customer_name ?? '', 0, 35);
        $custAddr1 = '';
        $custAddr2 = '';
        $custAddr3 = '';
        if (! empty($order->address_line1)) {
            $custAddr1 = substr($order->address_line1, 0, 35);
            $custAddr2 = substr($order->address_line2 ?? '', 0, 35);
            $custAddr3 = substr($order->landmark ?? '', 0, 35);
        } else {
            $fullAddress = $order->shipping_address ?? '';
            $custAddr1 = substr($fullAddress, 0, 35);
        }
        $custPhone = preg_replace('/\D/', '', (string) ($order->customer_phone ?? ''));
        $custPhone2 = preg_replace('/\D/', '', (string) ($order->alternate_phone ?? ''));

        // ── Dimensions & Weight ─────────────────────────────────────────────
        $length = floatval($booking['length'] ?? 10);
        $width = floatval($booking['width'] ?? 10);
        $height = floatval($booking['height'] ?? 10);
        $weightKg = floatval($booking['weight'] ?? 500) > 20 ? floatval($booking['weight']) / 1000 : floatval($booking['weight'] ?? 0.5);

        // ── Product / Sub-product / PackType ────────────────────────────────
        $productCode = $partner['product_code'] ?? 'E';
        $subProductCode = $partner['sub_product_code'] ?? '';
        $packType = $partner['pack_type'] ?? '';

        // ── Pickup schedule ─────────────────────────────────────────────────
        $milliseconds = time() * 1000;
        $pickupDate = '/Date('.$milliseconds.')/';
        $pickupTime = now()->format('H').'00';

        // ── Order Items & Commodities ───────────────────────────────────────
        $orderItems = $order->relationLoaded('items') ? $order->items : $order->items()->get();

        if (! $orderItems || $orderItems->isEmpty()) {
            throw new \RuntimeException("Item cannot be empty for Order #{$order->order_number}.");
        }

        $invoiceNo = preg_replace('/[^a-zA-Z0-9]/', '', (string) ($order->order_number ?? $order->id));
        if (empty($invoiceNo)) {
            $invoiceNo = (string) $order->id;
        }
        
        $invoiceNo = substr($invoiceNo, 0, 20);
        $itemDetails = [];
        foreach ($orderItems as $item) {
            $sku = (string) ($item->sku ?? 'PLANT-'.($item->id ?? 1));
            $name = (string) ($item->product_name ?? 'Plant Product');
            $qty = max(1, intval($item->quantity ?? 1));
            $unitPrice = floatval($item->unit_price ?? ($item->line_total ? ($item->line_total / $qty) : 0));
            $totalValue = floatval($item->line_total ?? ($unitPrice * $qty));

            $desc1 = substr($name, 0, 30);
            $desc2 = strlen($name) > 30 ? substr($name, 30, 30) : '';

            $itemDetails[] = [
                'InvoiceNumber' => $invoiceNo,
                'ItemID' => substr($sku, 0, 30),
                'ItemName' => substr($name, 0, 50),
                'ProductDesc1' => $desc1,
                'ProductDesc2' => $desc2,
                'Itemquantity' => $qty,
                'ItemValue' => round($unitPrice, 2),
                'TotalValue' => round($totalValue, 2),
                'SKUNumber' => substr($sku, 0, 50),
            ];
        }

        $comm1 = substr($orderItems->get(0)?->sku ?? $orderItems->get(0)?->product_name ?? 'Plants & Garden Products', 0, 50);

        return [
            'Shipper' => [
                'OriginArea' => $originArea,
                'CustomerCode' => $customerCode,
                'CustomerName' => $shipperName,
                'CustomerAddress1' => $shipperAddr1,
                'CustomerAddress2' => $shipperAddr2,
                'CustomerAddress3' => $shipperAddr3,
                'CustomerPincode' => $shipperPincode,
                'CustomerTelephone' => $shipperPhone,
                'CustomerMobile' => $shipperMobile,
                'CustomerEmailID' => $shipperEmail,
                'IsToPayCustomer' => false,
                'Sender' => $sender,
                'VendorCode' => '',
            ],
            'Consignee' => [
                'ConsigneeName' => $custName,
                'ConsigneeAddress1' => $custAddr1,
                'ConsigneeAddress2' => $custAddr2,
                'ConsigneeAddress3' => $custAddr3,
                'ConsigneeAddressType' => 'R',
                'ConsigneeAttention' => '',
                'ConsigneePincode' => (string) $pincode,
                'ConsigneeMobile' => $custPhone,
                'ConsigneeTelephone' => $custPhone2,
                'ConsigneeEmailID' => $order->customer_email ?? '',
                'ConsigneeGSTNumber' => '',
                'ConsigneeLatitude' => '',
                'ConsigneeLongitude' => '',
                'ConsigneeMaskedContactNumber' => '',
            ],
            'Services' => [
                'AWBNo' => '',
                'ProductCode' => $productCode,
                'SubProductCode' => $subProductCode,
                'ProductType' => 1,
                'PieceCount' => (string) max(1, intval($booking['pieces'] ?? 1)),
                'ActualWeight' => number_format($weightKg, 2, '.', ''),
                'DeclaredValue' => round(floatval($order->grand_total ?? $order->amount ?? 0), 2),
                'PackType' => $packType,
                'InvoiceNo' => $invoiceNo,
                'CreditReferenceNo' => $invoiceNo,
                'PickupDate' => $pickupDate,
                'PickupTime' => $pickupTime,
                'Dimensions' => [
                    [
                        'Length' => round($length, 2),
                        'Breadth' => round($width, 2),
                        'Height' => round($height, 2),
                        'Count' => 1,
                    ],
                ],
                'Commodity' => [
                    'CommodityDetail1' => $comm1,
                ],
                'ECCN' => '',
                'PDFOutputNotRequired' => false,
                'RegisterPickup' => false,
                'SpecialInstruction' => '',
                'ItemCount' => count($itemDetails),
                'itemdtl' => $itemDetails,
                'noOfDCGiven' => 0,
                'CollectableAmount' => 0,
            ],
            'Returnadds' => [
                'ManifestNumber' => '',
                'ReturnAddress1' => $shipperAddr1,
                'ReturnAddress2' => $shipperAddr2,
                'ReturnAddress3' => $shipperAddr3,
                'ReturnPincode' => (string) $shipperPincode,
                'ReturnTelephone' => '',
                'ReturnMobile' => $shipperMobile,
                'ReturnContact' => $sender,
                'ReturnEmailID' => $shipperEmail,
                'ReturnLatitude' => '',
                'ReturnLongitude' => '',
                'ReturnMaskedContactNumber' => '',
            ],
        ];
    }

    /**
     * Generate bulk waybills using BlueDart ImportData API.
     * Endpoint: POST /in/transportation/waybill/v1/ImportData
     *
     * @param  array  $partner  — Active courier partner settings
     * @param  array  $items  — Array of items, each having ['order' => Order, 'booking' => array, 'warehouse' => ?Warehouse] or pre-built request arrays
     * @return array ['success', 'results', 'raw_response', 'message']
     */
    public function generateBulkWaybills(
        array $partner,
        array $items
    ): array {
        $token = $this->getToken($partner);
        $isUat = ($partner['active_environment'] ?? 'test') === 'test' || app()->environment('testing');

        if (! $token) {
            return [
                'success' => false,
                'message' => 'Failed to generate Blue Dart JWT token. Please refresh token in Courier Settings.',
            ];
        }

        $url = $this->baseUrl($partner).self::PATH_IMPORT_DATA;

        $requestObjects = [];
        foreach ($items as $item) {
            if (isset($item['order'])) {
                $order = $item['order'];
                $booking = $item['booking'] ?? [];
                $warehouse = $item['warehouse'] ?? null;
                $requestObjects[] = $this->prepareWaybillData($partner, $booking, $order, $warehouse);
            } else {
                $requestObjects[] = $item;
            }
        }

        $payload = [
            'Request' => $requestObjects,
            'Profile' => $this->profile($partner, 'S'),
        ];

        Log::info('[BlueDart] generateBulkWaybills: Sending bulk waybill request to URL: '.$url, [
            'count' => count($requestObjects),
        ]);

        try {
            $response = $this->httpClient()
                ->withHeaders([
                    'JWTToken' => $token,
                    'Content-Type' => 'application/json',
                ])
                ->timeout(30)
                ->post($url, $payload);

            $raw = $response->json() ?? [];
            $body = $response->body();

            Log::info('[BlueDart] generateBulkWaybills: Response received.', [
                'status' => $response->status(),
                'body' => $body,
            ]);

            if ($response->successful()) {
                $data = $raw['ImportDataResult'] ?? $raw['ImportData'] ?? $raw;

                return [
                    'success' => true,
                    'results' => $data,
                    'raw_response' => $raw,
                    'message' => 'Bulk waybills processed successfully.',
                ];
            }

            return [
                'success' => false,
                'message' => 'Blue Dart bulk import error HTTP '.$response->status(),
                'raw_response' => $raw,
            ];
        } catch (\Throwable $e) {
            Log::error('[BlueDart] generateBulkWaybills exception: '.$e->getMessage());

            return [
                'success' => false,
                'message' => 'Blue Dart bulk import exception: '.$e->getMessage(),
            ];
        }
    }

    // ─── 5. Cancel Waybill ────────────────────────────────────────────────────

    /**
     * Cancel a previously generated waybill.
     *
     * Endpoint: POST /in/transportation/waybill/v1/CancelWaybill
     *
     * @return array ['success', 'message', 'raw_response']
     */
    public function cancelWaybill(
        array $partner,
        string $awb,
        string $reason = 'Cancelled by merchant'
    ): array {
        $token = $this->getToken($partner);
        if (! $token) {
            return [
                'success' => false,
                'message' => 'Failed to authenticate with Blue Dart. Please refresh token.',
            ];
        }

        $url = $this->baseUrl($partner).self::PATH_CANCEL_WAYBILL;

        try {
            $response = $this->httpClient()
                ->withHeaders([
                    'JWTToken' => $token,
                    'Content-Type' => 'application/json',
                ])
                ->timeout(15)
                ->post($url, [
                    'Profile' => $this->profile($partner, 'S'),
                    'Request' => [
                        'AWBNo' => $awb,
                    ],
                ]);

            $raw = $response->json() ?? [];
            $data = $raw['CancelWaybillResult'] ?? $raw;

            if ($response->successful()) {
                $isError = $data['IsError'] ?? false;
                $status = $data['Status'] ?? $data['StatusDescription'] ?? 'Unknown';

                if (! $isError) {
                    return [
                        'success' => true,
                        'message' => 'Waybill '.$awb.' cancelled successfully.',
                        'raw_response' => $raw,
                    ];
                }

                return [
                    'success' => false,
                    'message' => 'Blue Dart cancellation failed: '.$status,
                    'raw_response' => $raw,
                ];
            }

            return [
                'success' => false,
                'message' => 'Blue Dart gateway error HTTP '.$response->status(),
                'raw_response' => $raw,
            ];
        } catch (\Throwable $e) {
            Log::error('[BlueDart] CancelWaybill exception: '.$e->getMessage());

            return [
                'success' => false,
                'message' => 'Connection error: '.$e->getMessage(),
            ];
        }
    }

    // ─── 5. Update E-Waybill / Waybill ────────────────────────────────────────

    /**
     * Update E-Waybill details on an existing Blue Dart Waybill.
     *
     * Endpoint: POST /in/transportation/waybill/v1/UpdateEWayBill
     *
     * @param  array  $partner  Partner configuration and environment settings
     * @param  array  $data  EwayBillRequest fields:
     *                       - waybill_number / Waybillnumber (string, 12 digits)
     *                       - seller_gst_no / SellerGSTNo (string, 15 chars)
     *                       - ewaybill_number / eWaybillNumber (int/string, 12 digits)
     *                       - ewaybill_date / eWaybillDate (string/Date)
     *                       - invoice_number / InvoiceNumber (string, max 20 chars)
     *                       - invoice_date / InvoiceDate (string/Date)
     * @return array ['success' => bool, 'message' => string, 'raw_response' => array]
     */
    public function updateWaybill(array $partner, array $data): array
    {
        $token = $this->getToken($partner);
        if (! $token) {
            return [
                'success' => false,
                'message' => 'Failed to generate Blue Dart JWT token. Please refresh token in Courier Settings.',
            ];
        }

        $waybillNumber = (string) ($data['waybill_number'] ?? $data['Waybillnumber'] ?? $data['waybill_no'] ?? '');
        $sellerGstNo = (string) ($data['seller_gst_no'] ?? $data['SellerGSTNo'] ?? '');
        $ewaybillNumber = (string) ($data['ewaybill_number'] ?? $data['eWaybillNumber'] ?? $data['ewaybill_no'] ?? '');
        $ewaybillDate = $this->formatBlueDartDate($data['ewaybill_date'] ?? $data['eWaybillDate'] ?? null);
        $invoiceNumber = (string) ($data['invoice_number'] ?? $data['InvoiceNumber'] ?? $data['invoice_no'] ?? '');
        $invoiceDate = $this->formatBlueDartDate($data['invoice_date'] ?? $data['InvoiceDate'] ?? null);

        $url = $this->baseUrl($partner).self::PATH_UPDATE_EWAYBILL;

        $payload = [
            'Request' => [
                'Waybillnumber' => $waybillNumber,
                'SellerGSTNo' => $sellerGstNo,
                'eWaybillNumber' => $ewaybillNumber,
                'eWaybillDate' => $ewaybillDate,
                'InvoiceNumber' => $invoiceNumber,
                'InvoiceDate' => $invoiceDate,
            ],
            'Profile' => $this->profile($partner, 'S'),
        ];

        Log::info("[BlueDart] UpdateEWayBill Request: URL: {$url}, Payload: ".json_encode($payload));

        try {
            $response = $this->httpClient()
                ->withHeaders([
                    'JWTToken' => $token,
                    'Content-Type' => 'application/json',
                ])
                ->timeout(15)
                ->post($url, $payload);

            $raw = $response->json() ?? [];
            $dataResponse = $raw['UpdateEWayBillResult'] ?? $raw['UpdateWaybillResult'] ?? $raw;

            if ($response->successful() && ! empty($raw)) {
                $isError = $dataResponse['IsError'] ?? false;
                $statusList = $dataResponse['Status'] ?? [];

                if (! $isError) {
                    return [
                        'success' => true,
                        'message' => 'E-Waybill updated successfully for Waybill #'.$waybillNumber,
                        'raw_response' => $raw,
                    ];
                }

                $errorMsg = 'Blue Dart update waybill failed.';
                if (! empty($statusList)) {
                    if (is_array($statusList)) {
                        $statuses = array_map(fn ($s) => is_array($s) ? ($s['StatusInformation'] ?? json_encode($s)) : (string) $s, $statusList);
                        $errorMsg .= ' '.implode(', ', $statuses);
                    } else {
                        $errorMsg .= ' '.(string) $statusList;
                    }
                }

                return [
                    'success' => false,
                    'message' => $errorMsg,
                    'raw_response' => $raw,
                ];
            }

            return [
                'success' => false,
                'message' => 'Blue Dart gateway error HTTP '.$response->status(),
                'raw_response' => $raw,
            ];
        } catch (\Throwable $e) {
            Log::error('[BlueDart] UpdateEWayBill exception: '.$e->getMessage());

            return [
                'success' => false,
                'message' => 'Connection error: '.$e->getMessage(),
            ];
        }
    }

    /**
     * Alias method for updateWaybill.
     */
    public function updateEwayBill(array $partner, array $data): array
    {
        return $this->updateWaybill($partner, $data);
    }

    /**
     * Helper to format date into Blue Dart JSON WCF format: /Date(MS)/
     */
    private function formatBlueDartDate(mixed $date): string
    {
        if (empty($date)) {
            return '/Date('.(time() * 1000).')/';
        }
        if (is_string($date) && str_contains($date, '/Date(')) {
            return $date;
        }
        if ($date instanceof \DateTimeInterface) {
            return '/Date('.($date->getTimestamp() * 1000).')/';
        }
        $timestamp = is_numeric($date) ? (int) $date : strtotime((string) $date);
        if (! $timestamp) {
            $timestamp = time();
        }

        return '/Date('.($timestamp * 1000).')/';
    }

    // ─── 6. Track Shipment ────────────────────────────────────────────────────

    /**
     * Track a shipment by AWB number.
     *
     * Endpoint: GET /in/transportation/tracking/v1
     *
     * @return array ['success', 'status', 'location', 'expected_delivery', 'scans', 'raw_response']
     */
    public function trackShipment(array $partner, string $awb): array
    {
        Log::info('[BlueDart] trackShipment: Initiating tracking request.', ['awb' => $awb]);

        $token = $this->getToken($partner);
        if (! $token) {
            Log::warning('[BlueDart] trackShipment: Authentication failed (no token).', ['awb' => $awb]);

            return [
                'success' => false,
                'message' => 'Not able to track shipment: Failed to authenticate with Blue Dart.',
            ];
        }

        $loginId = $partner['login_id'] ?? '';
        $licenceKey = $partner['tracking_licence_key'] ?? ($partner['licence_key'] ?? '');

        if (empty($loginId) || empty($licenceKey)) {
            Log::warning('[BlueDart] trackShipment: Login ID or Tracking Licence Key missing.', ['awb' => $awb]);

            return [
                'success' => false,
                'message' => 'Not able to track shipment: Tracking Login ID or Licence Key not configured.',
            ];
        }

        $url = $this->baseUrl($partner).self::PATH_TRACKING;

        $queryParams = [
            'handler' => 'tnt',
            'action' => 'custawbquery',
            'loginid' => $loginId,
            'awb' => 'awb',
            'numbers' => $awb,
            'format' => 'json',
            'lickey' => $licenceKey,
            'verno' => '1',
            'scan' => '1',
        ];

        Log::info('[BlueDart] trackShipment: Sending GET request.', [
            'url' => $url,
            'awb' => $awb,
            'params' => $queryParams,
        ]);

        try {
            $response = $this->httpClient()
                ->withHeaders([
                    'JWTToken' => $token,
                    'Content-Type' => 'application/json',
                ])
                ->timeout(15)
                ->get($url, $queryParams);

            Log::info('[BlueDart] trackShipment: Response received.', [
                'status_code' => $response->status(),
                'body' => $response->body(),
            ]);

            $raw = $response->json() ?? [];

            if ($response->successful() && ! empty($raw)) {
                return $this->parseTrackingResponse($raw, $awb, true);
            }

            return [
                'success' => false,
                'message' => 'Not able to track shipment (HTTP '.$response->status().')',
                'raw_response' => $raw,
            ];
        } catch (\Throwable $e) {
            Log::error('[BlueDart] trackShipment: Exception occurred.', ['error' => $e->getMessage(), 'awb' => $awb]);

            return [
                'success' => false,
                'message' => 'Not able to track shipment: '.$e->getMessage(),
            ];
        }
    }

    /**
     * Parses Blue Dart tracking response.
     * Extracts top-level Status, Scans (ScanDetail list with Scan, ScanDate, ScanTime, ScannedLocation),
     * applies deduplication, and normalises tracking status.
     */
    public function parseTrackingResponse(array $raw, string $awb, bool $httpSuccessful = true): array
    {
        $shipmentData = $raw['ShipmentData'] ?? $raw;

        if (is_array($shipmentData) && isset($shipmentData['Shipment'])) {
            $shipmentData = is_array($shipmentData['Shipment']) && isset($shipmentData['Shipment'][0])
                ? $shipmentData['Shipment'][0]
                : $shipmentData['Shipment'];
        } elseif (is_array($shipmentData) && isset($shipmentData[0]) && is_array($shipmentData[0])) {
            $shipmentData = $shipmentData[0];
        }

        // Check if Blue Dart returned an error in the response body
        if (! empty($shipmentData['Error']) || ! empty($raw['Error'])) {
            $errorMsg = (string) ($shipmentData['Error'] ?? $raw['Error']);
            Log::warning("[BlueDart] Tracking error for AWB {$awb}: {$errorMsg}");

            return [
                'success' => false,
                'awb' => $awb,
                'status' => 'Unknown',
                'raw_status' => $errorMsg,
                'message' => 'Not able to track shipment: '.$errorMsg,
                'origin' => '',
                'destination' => '',
                'pickup_date' => '',
                'expected_delivery' => '',
                'receiver' => '',
                'scans' => [],
                'events' => [],
                'data' => $raw,
                'raw_response' => $raw,
            ];
        }

        $topStatus = trim((string) ($shipmentData['Status'] ?? ''));
        $upperTop = strtoupper($topStatus);
        $scans = [];
        $seenScanKeys = [];

        $statusStr = $topStatus ? 'In Transit' : 'Unknown';
        $rawStatus = $topStatus;

        // 1. First check if top-level <Status> is DELIVERED or RTO DELIVERED before processing scans
        $isTopUndelivered = str_contains($upperTop, 'UNDELIVERED') || str_contains($upperTop, 'NOT DELIVERED');
        $isRtoDelivered = $topStatus && (str_contains($upperTop, 'RTO') || str_contains($upperTop, 'RETURN')) && str_contains($upperTop, 'DELIVERED') && ! $isTopUndelivered;
        $isDelivered = $topStatus && ! $isRtoDelivered && str_contains($upperTop, 'DELIVERED') && ! $isTopUndelivered;
        if ($isRtoDelivered) {
            $statusStr = 'RTO Delivered';
            $rawStatus = $topStatus;
        } elseif ($isDelivered) {
            $statusStr = 'Delivered';
            $rawStatus = $topStatus;
        }

        // 2. Extract scans for timeline history
        $rawScans = $shipmentData['Scans']['ScanDetail']
            ?? ($shipmentData['Scans'] ?? ($shipmentData['ScanDetail'] ?? []));

        if (is_array($rawScans)) {
            // Normalise single item vs array
            if (isset($rawScans['Scan']) || isset($rawScans['ScanDetail'])) {
                $rawScans = [$rawScans];
            }
            foreach ($rawScans as $item) {
                $scan = is_array($item) && isset($item['ScanDetail']) && is_array($item['ScanDetail'])
                    ? $item['ScanDetail']
                    : $item;

                if (! is_array($scan)) {
                    continue;
                }

                $scanText = trim((string) ($scan['Scan'] ?? ''));
                $scanDate = trim((string) ($scan['ScanDate'] ?? ''));
                $scanTime = trim((string) ($scan['ScanTime'] ?? ''));
                $location = trim((string) ($scan['ScannedLocation'] ?? ''));

                if (! $scanText && ! $scanDate && ! $location) {
                    continue;
                }

                // Deduplication key: ignore duplicate scan data
                $dedupKey = md5(strtolower("{$scanText}|{$scanDate}|{$scanTime}|{$location}"));
                if (isset($seenScanKeys[$dedupKey])) {
                    continue;
                }
                $seenScanKeys[$dedupKey] = true;

                $scans[] = [
                    'Scan' => $scanText,
                    'ScanDate' => $scanDate,
                    'ScanTime' => $scanTime,
                    'ScannedLocation' => $location,
                ];
            }
        }

        // 3. If top-level <Status> is NOT delivered or RTO delivered, determine status from scans
        if (! $isDelivered && ! $isRtoDelivered) {
            if (! empty($scans)) {
                $latestScanText = trim((string) ($scans[0]['Scan'] ?? ''));
                if ($latestScanText) {
                    $rawStatus = $latestScanText;
                    $upperScan = strtoupper($latestScanText);

                    $isScanUndelivered = str_contains($upperScan, 'UNDELIVERED') || str_contains($upperScan, 'NOT DELIVERED');
                    $isScanOfd = str_contains($upperScan, 'OUT FOR DELIVERY') || str_contains($upperScan, 'OFD');
                    $isScanDelivered = str_contains($upperScan, 'DELIVERED') && ! $isScanUndelivered && ! $isScanOfd;

                    if (str_contains($upperScan, 'RTO') || str_contains($upperScan, 'RETURN')) {
                        $statusStr = $isScanDelivered ? 'RTO Delivered' : 'RTO';
                    } elseif ($isScanDelivered) {
                        $statusStr = 'Delivered';
                    } elseif ($isScanOfd) {
                        $statusStr = 'Out for Delivery';
                    } elseif ($isScanUndelivered) {
                        $statusStr = 'Undelivered';
                    } elseif (str_contains($upperScan, 'CANCEL')) {
                        $statusStr = 'Cancelled';
                    } else {
                        $statusStr = 'In Transit';
                    }
                }
            } elseif ($topStatus) {
                $upperTop = strtoupper($topStatus);
                $isTopUndelivered = str_contains($upperTop, 'UNDELIVERED') || str_contains($upperTop, 'NOT DELIVERED');
                $isTopOfd = str_contains($upperTop, 'OUT FOR DELIVERY') || str_contains($upperTop, 'OFD');
                $isTopDelivered = str_contains($upperTop, 'DELIVERED') && ! $isTopUndelivered && ! $isTopOfd;

                if (str_contains($upperTop, 'RTO') || str_contains($upperTop, 'RETURN')) {
                    $statusStr = $isTopDelivered ? 'RTO Delivered' : 'RTO';
                } elseif ($isTopDelivered) {
                    $statusStr = 'Delivered';
                } elseif ($isTopOfd) {
                    $statusStr = 'Out for Delivery';
                } elseif ($isTopUndelivered) {
                    $statusStr = 'Undelivered';
                } elseif (str_contains($upperTop, 'CANCEL')) {
                    $statusStr = 'Cancelled';
                } else {
                    $statusStr = 'In Transit';
                }
            }
        }

        $isSuccess = $httpSuccessful && (! empty($topStatus) || ! empty($scans));

        if (! $isSuccess) {
            return [
                'success' => false,
                'awb' => $awb,
                'status' => 'Unknown',
                'raw_status' => $rawStatus ?: 'No tracking information found',
                'message' => 'Not able to track shipment: No tracking information found',
                'origin' => '',
                'destination' => '',
                'pickup_date' => '',
                'expected_delivery' => '',
                'receiver' => '',
                'scans' => [],
                'events' => [],
                'data' => $raw,
                'raw_response' => $raw,
            ];
        }

        return [
            'success' => true,
            'awb' => $awb,
            'status' => $statusStr,
            'raw_status' => $rawStatus,
            'origin' => $shipmentData['Origin'] ?? '',
            'destination' => $shipmentData['Destination'] ?? '',
            'pickup_date' => $shipmentData['PickUpDate'] ?? '',
            'expected_delivery' => $shipmentData['ExpectedDeliveryDate'] ?? ($shipmentData['ExpectedDateDelivery'] ?? ''),
            'receiver' => $shipmentData['ReceivedBy'] ?? '',
            'scans' => $scans,
            'events' => $scans,
            'data' => $raw,
            'raw_response' => $raw,
        ];
    }

    public function getRegionFromState(string $stateName): string
    {
        $state = strtolower(str_replace([' ', '-', '&'], '', $stateName));

        $regions = [
            'NORTH' => ['delhi', 'haryana', 'punjab', 'chandigarh', 'himachalpradesh', 'uttarpradesh', 'uttarakhand', 'rajasthan'],
            'EAST' => ['bihar', 'odisha', 'orissa', 'westbengal', 'jharkhand'],
            'WEST' => ['maharashtra', 'goa', 'madhyapradesh', 'chhattisgarh', 'gujarat', 'diudaman', 'dadranagarhaveli'],
            'SOUTH' => ['karnataka', 'tamilnadu', 'kerala', 'andhrapradesh', 'telangana', 'pondicherry', 'puducherry'],
            'NE' => ['nagaland', 'mizoram', 'manipur', 'meghalaya', 'arunachalpradesh', 'tripura', 'sikkim', 'assam', 'northeaststates'],
            'J&K' => ['jammuandkashmir', 'jammukashmir', 'jammu', 'kashmir', 'ladakh'],
        ];

        foreach ($regions as $region => $states) {
            if (in_array($state, $states, true)) {
                return $region;
            }
        }

        return 'WEST';  // default fallback
    }

    public function calculateRate(
        array $partner,
        string $pickupPincode,
        string $deliveryPincode,
        float $weightGrams,
        float $length,
        float $width,
        float $height,
        bool $isCod = false,
        float $orderAmount = 0.0,
        bool $isRvp = false,
        string $originState = '',
        string $destState = ''
    ): array {
        // 1. Resolve States & Regions
        if (empty($originState)) {
            $originState = Order::getStateFromPincode($pickupPincode);
        }
        if (empty($destState)) {
            $destState = Order::getStateFromPincode($deliveryPincode);
        }

        $originRegion = $this->getRegionFromState($originState);
        $destRegion = $this->getRegionFromState($destState);

        // 2. Resolve Zone using 6x6 matrix
        $zoningMatrix = [
            'NORTH' => ['NORTH' => 1, 'EAST' => 3, 'WEST' => 2, 'SOUTH' => 3, 'NE' => 5, 'J&K' => 2],
            'EAST' => ['NORTH' => 3, 'EAST' => 1, 'WEST' => 3, 'SOUTH' => 4, 'NE' => 2, 'J&K' => 5],
            'WEST' => ['NORTH' => 2, 'EAST' => 3, 'WEST' => 1, 'SOUTH' => 2, 'NE' => 5, 'J&K' => 5],
            'SOUTH' => ['NORTH' => 3, 'EAST' => 4, 'WEST' => 2, 'SOUTH' => 1, 'NE' => 5, 'J&K' => 5],
            'NE' => ['NORTH' => 5, 'EAST' => 2, 'WEST' => 5, 'SOUTH' => 5, 'NE' => 1, 'J&K' => 5],
            'J&K' => ['NORTH' => 2, 'EAST' => 5, 'WEST' => 5, 'SOUTH' => 5, 'NE' => 5, 'J&K' => 1],
        ];

        $zone = $zoningMatrix[$originRegion][$destRegion] ?? 1;

        // 3. Retrieve settings or default values
        $env = $partner['active_environment'] ?? config('app.courier_default_env', 'production');
        $fields = $partner[$env] ?? $partner['production'] ?? [];

        $fuelSurchargePercent = floatval($fields['fuel_surcharge'] ?? 20);
        $gstPercent = floatval($fields['gst_percentage'] ?? 18);
        $docketFee = floatval($fields['docket_fee'] ?? 75);
        $minWeight = floatval($fields['min_weight'] ?? 10);
        $minBaseFreight = floatval($fields['min_base_freight'] ?? 150);
        $volumetricDivisor = floatval($fields['volumetric_divisor'] ?? 5000);
        $rasRate = floatval($fields['ras_rate'] ?? 4);

        // Fetch Zone Rate per Kg
        $zoneRates = [
            1 => floatval($fields['zone1_rate'] ?? 8.6),
            2 => floatval($fields['zone2_rate'] ?? 11.0),
            3 => floatval($fields['zone3_rate'] ?? 12.0),
            4 => floatval($fields['zone4_rate'] ?? 14.0),
            5 => floatval($fields['zone5_rate'] ?? 20.0),
        ];
        $ratePerKg = $zoneRates[$zone] ?? 8.0;

        // 4. Weight Calculations
        $weightKg = $weightGrams / 1000;
        // Blue Dart volumetric weight formula: (L × W × H × 7) / 27000
        $volumetricWeight = ($length * $width * $height * 7) / 27000;
        $chargeableWeight = max($weightKg, $volumetricWeight);

        // 5. Freight Base Calculation
        $roundedWeight = max($chargeableWeight, $minWeight);
        $baseFreight = $roundedWeight * $ratePerKg;
        $baseFreight = max($baseFreight, $minBaseFreight);

        // 6. RAS Calculation
        $ras = 0;
        $rasStates = ['bihar', 'jharkhand', 'kerala', 'jammuandkashmir', 'jammukashmir', 'jammu', 'kashmir', 'ladakh'];
        $cleanDestState = strtolower(str_replace([' ', '-', '&'], '', $destState));
        if (in_array($cleanDestState, $rasStates, true)) {
            $ras = $rasRate * $chargeableWeight;
        }

        // 7. Fuel Surcharge Calculation
        $subTotal = $baseFreight + $ras + $docketFee;
        $fuelSurcharge = $subTotal * ($fuelSurchargePercent / 100);

        // 8. Subtotal after fuel surcharge
        $subTotalWithFuel = $subTotal + $fuelSurcharge;

        // 9. GST Calculation
        $gstAmount = $subTotalWithFuel * ($gstPercent / 100);

        // 10. Total Calculation
        $totalCost = $subTotalWithFuel + $gstAmount;

        return [
            'serviceable' => true,
            'rate' => round($totalCost, 2),
            'base_freight' => round($baseFreight, 2),
            'fuel_surcharge' => round($fuelSurcharge, 2),
            'docket_fee' => round($docketFee, 2),
            'ras' => round($ras, 2),
            'cod_charges' => 0.0,
            'rvp_charges' => 0.0,
            'gst' => round($gstAmount, 2),
            'chargeable_weight' => round($chargeableWeight, 2),
            'volumetric_weight' => round($volumetricWeight, 2),
            'zone' => $zone,
            'origin_region' => $originRegion,
            'dest_region' => $destRegion,
            'origin_state' => $originState,
            'dest_state' => $destState,
        ];
    }
}
