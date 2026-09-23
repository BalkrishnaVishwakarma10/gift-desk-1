<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\MarutiAwb;
use App\Models\Order;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

final class ShreeMarutiService
{
    /**
     * Helper to get active configuration array for given environment.
     * Defaults to official NBA / Innofulfill Client Booking API (v6 / v6.2).
     */
    private function getEnvConfig(array $partner): array
    {
        $env = $partner['active_environment'] ?? 'test';
        $envConfig = is_array($partner[$env] ?? null) ? $partner[$env] : [];

        // Merge top-level partner settings with active environment settings
        $config = array_merge($partner, $envConfig);

        // Official v6 Base URLs
        $defaultProdUrl = 'https://bookingapis.innofulfill.com/shipment/clientbooking_v6';
        $defaultBetaUrl = 'https://bookingapis.innofulfill.com/shipment/clientbookingbeta_v6';

        $configuredUrl = $config['api_base_url'] ?? '';
        // If legacy sevasetu URL was configured, upgrade to v6 innofulfill endpoint
        if (empty($configuredUrl) || str_contains($configuredUrl, 'sevasetu.in')) {
            $configuredUrl = ($env === 'production') ? $defaultProdUrl : $defaultBetaUrl;
        }

        $clientCode = (string) ($config['client_code'] ?? ($partner['client_code'] ?? ''));
        $clientRefId = (string) ($config['client_ref_id'] ?? ($partner['client_ref_id'] ?? $clientCode));
        $userId = (string) ($config['user_id'] ?? ($partner['user_id'] ?? ($clientRefId ?: $clientCode)));

        $config['api_base_url'] = rtrim($configuredUrl, '/');
        $config['client_code'] = $clientCode;
        $config['client_ref_id'] = $clientRefId;
        $config['user_id'] = $userId;
        $config['username'] = (string) ($config['username'] ?? ($partner['username'] ?? ''));
        $config['password'] = (string) ($config['password'] ?? ($partner['password'] ?? ''));
        $config['type_id'] = (string) ($config['type_id'] ?? ($partner['type_id'] ?? '2'));
        $config['service_type_id'] = (string) ($config['service_type_id'] ?? ($partner['service_type_id'] ?? '1'));
        $config['travel_by'] = (string) ($config['travel_by'] ?? ($partner['travel_by'] ?? '1'));
        $config['shipment_type'] = (string) ($config['shipment_type'] ?? ($partner['shipment_type'] ?? 'Non Dox'));
        $config['shipping_mode'] = (string) ($config['shipping_mode'] ?? ($partner['shipping_mode'] ?? 'Surface'));
        $config['service_type'] = (string) ($config['service_type'] ?? ($partner['service_type'] ?? 'Standard'));
        $config['is_dp'] = (int) ($config['is_dp'] ?? ($partner['is_dp'] ?? 0));
        $config['warehouse_id'] = (string) ($config['warehouse_id'] ?? ($partner['warehouse_id'] ?? ''));

        $config['secret_key'] = $env === 'production'
            ? ($config['secret_key_prod'] ?? ($config['private_key'] ?? ''))
            : ($config['secret_key_beta'] ?? ($config['private_key'] ?? ''));

        $config['fuel_surcharge'] = floatval($config['fuel_surcharge'] ?? 0);
        $config['gst_percentage'] = floatval($config['gst_percentage'] ?? 0);

        return $config;
    }

    /**
     * 1. API Login Endpoint (/login) - v6 Credential-Only Authentication
     * Authenticates with clientcode & secretkey headers (no username/password needed).
     */
    public function authenticate(array $partner): array
    {
        $cfg = $this->getEnvConfig($partner);
        $url = $cfg['api_base_url'].'/login';

        $payload = [
            'data' => (object) [],
        ];

        Log::info('[ShreeMaruti v6] authenticate: Requesting auth token.', [
            'url' => $url,
            'clientcode' => $cfg['client_code'],
        ]);

        try {
            $response = Http::withoutVerifying()->withHeaders([
                'clientcode' => $cfg['client_code'],
                'secretkey' => $cfg['secret_key'],
                'Content-Type' => 'application/json',
            ])->timeout(15)->post($url, $payload);

            Log::info('[ShreeMaruti v6] authenticate: Response received.', [
                'status_code' => $response->status(),
                'body' => $response->body(),
            ]);

            if ($response->successful()) {
                $data = $response->json();
                if (isset($data['AuthToken']) && ! empty($data['AuthToken'])) {
                    return [
                        'success' => true,
                        'token' => $data['AuthToken'],
                        'expires_on' => $data['TokenExpiredOn'] ?? null,
                        'data' => $data['data'] ?? [],
                        'message' => $data['message'] ?? 'Authenticated successfully.',
                    ];
                }
                $errMsg = $data['msg'] ?? ($data['message'] ?? 'Authentication failed.');

                return [
                    'success' => false,
                    'message' => $errMsg,
                    'raw' => $data,
                ];
            }

            return [
                'success' => false,
                'message' => "HTTP error {$response->status()}: ".$response->body(),
            ];
        } catch (\Throwable $e) {
            Log::error('[ShreeMaruti v6] authenticate: Exception encountered.', [
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => 'Connection Exception: '.$e->getMessage(),
            ];
        }
    }

    /**
     * 2. API Get State Master (/getstatedata)
     * Fetches StateID and StateName map. Optional in v6 (ReceiverState accepts plain text or StateID).
     */
    public function getStateMaster(array $partner, string $authToken, ?string $date = null): array
    {
        $cfg = $this->getEnvConfig($partner);
        $url = $cfg['api_base_url'].'/getstatedata';

        $payload = [
            'data' => (object) [],
        ];

        Log::info('[ShreeMaruti v6] getStateMaster: Requesting state data.', ['url' => $url]);

        try {
            $response = Http::withoutVerifying()->withHeaders([
                'token' => $authToken,
                'clientcode' => $cfg['client_code'],
                'Content-Type' => 'application/json',
            ])->timeout(15)->post($url, $payload);

            Log::info('[ShreeMaruti v6] getStateMaster: Response received.', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            $json = $response->json() ?? [];
            $stateList = $json['state_data'] ?? ($json['data']['state_data'] ?? []);

            $stateMap = [];
            if (is_array($stateList)) {
                foreach ($stateList as $item) {
                    $stateId = $item['StateID'] ?? $item['state_id'] ?? null;
                    if ($stateId !== null) {
                        $stateMap[$stateId] = [
                            'StateName' => $item['StateName'] ?? $item['state_name'] ?? '',
                            'ZoneName' => $item['ZoneName'] ?? $item['zone_name'] ?? '',
                        ];
                    }
                }
            }

            return $stateMap;
        } catch (\Throwable $e) {
            Log::error('[ShreeMaruti v6] getStateMaster: Exception.', ['error' => $e->getMessage()]);

            return [];
        }
    }

    /**
     * 3. API Rate Calculator (/ratecalculator)
     * Calculates shipping rates based on Pincodes, DocType (1=Dox, 2=Non-Dox), and Weight in grams.
     */
    public function calculateRate(
        array $partner,
        string|array $authTokenOrParams = '',
        array|int|string $paramsOrFrom = [],
        int|string $toPincode = 0,
        int|string $weightGrams = 500,
        int|string $docType = 2
    ): array {
        $cfg = $this->getEnvConfig($partner);
        $url = $cfg['api_base_url'].'/ratecalculator';

        $authToken = '';
        $params = [];

        if (is_array($authTokenOrParams)) {
            $params = $authTokenOrParams;
        } elseif (is_array($paramsOrFrom)) {
            $authToken = (string) $authTokenOrParams;
            $params = $paramsOrFrom;
        } elseif (is_numeric($authTokenOrParams) && is_numeric($paramsOrFrom)) {
            $params = [
                'from_pincode' => (int) $authTokenOrParams,
                'to_pincode' => (int) $paramsOrFrom,
                'weight_grams' => (int) $toPincode ?: 500,
                'doc_type' => (int) $weightGrams ?: 2,
            ];
        } else {
            $authToken = (string) $authTokenOrParams;
        }

        if (empty($authToken)) {
            $authRes = $this->authenticate($partner);
            if (! $authRes['success'] || empty($authRes['token'])) {
                return ['success' => false, 'rate' => 0.0, 'total' => 0.0, 'base_freight' => 0.0, 'message' => 'Auth error'];
            }
            $authToken = $authRes['token'];
        }

        $fromPincode = (int) ($params['from_pincode'] ?? 412201);
        $to = (int) ($params['to_pincode'] ?? ($toPincode ?: 0));
        $doc = (int) ($params['doc_type'] ?? ($cfg['shipment_type'] === 'Dox' ? 1 : 2));
        $wt = (int) ($params['weight_grams'] ?? 500);

        $payload = [
            'data' => [
                'ClientRefID' => (string) ($cfg['client_ref_id'] ?: $cfg['client_code']),
                'IsDP' => (int) ($cfg['is_dp'] ?? 0),
                'FromPincode' => $fromPincode,
                'ToPincode' => $to,
                'DocType' => $doc,
                'Weight' => $wt,
            ],
        ];

        Log::info('[ShreeMaruti v6] calculateRate: Requesting rate quote.', ['url' => $url, 'payload' => $payload]);

        try {
            $response = Http::withoutVerifying()->withHeaders([
                'token' => $authToken,
                'clientcode' => $cfg['client_code'],
                'Content-Type' => 'application/json',
            ])->timeout(15)->post($url, $payload);

            Log::info('[ShreeMaruti v6] calculateRate: Response received.', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            $resJson = $response->json() ?? [];
            $isSuccess = $response->successful() && (($resJson['success'] ?? '0') === '1' || strtolower((string) ($resJson['message'] ?? '')) === 'success');

            $cleanData = [];
            $finalRate = 0.0;
            $baseFreight = 0.0;
            $fuelSurchargePercent = floatval($cfg['fuel_surcharge']);
            $gstPercent = floatval($cfg['gst_percentage']);

            if ($isSuccess && isset($resJson['data'])) {
                $rawList = $resJson['data'];

                // Handle single object rate response (e.g. Total, Amount, Freight)
                if (is_array($rawList) && ! isset($rawList[0])) {
                    $finalRate = floatval($rawList['Total'] ?? ($rawList['Amount'] ?? ($rawList['rate'] ?? 0)));
                    $baseFreight = floatval($rawList['Freight'] ?? ($rawList['base_freight'] ?? $finalRate));
                } elseif (is_array($rawList)) {
                    $reqMode = strtolower($cfg['shipping_mode'] ?? 'surface');
                    $reqServ = strtolower($cfg['service_type'] ?? 'standard');

                    $firstCharge = null;
                    $modeMatchedCharge = null;
                    $exactMatchedCharge = null;

                    foreach ($rawList as $item) {
                        if (! is_array($item)) {
                            continue;
                        }

                        $travelType = strtolower($item['TravelType'] ?? '');
                        $serviceType = strtolower($item['ServiceType'] ?? '');
                        $charge = floatval($item['FreightCharge'] ?? ($item['Freight'] ?? 0));

                        if (str_contains($travelType, 'serface') || str_contains($travelType, 'surface')) {
                            $cleanData[] = $item;
                        }

                        if ($firstCharge === null && $charge > 0) {
                            $firstCharge = $charge;
                        }

                        $modeMatches = ($reqMode === 'air' && str_contains($travelType, 'air')) ||
                                      ($reqMode !== 'air' && (str_contains($travelType, 'serface') || str_contains($travelType, 'surface')));

                        $serviceMatches = (str_contains($reqServ, 'fast') && str_contains($serviceType, 'fast')) ||
                                          (! str_contains($reqServ, 'fast') && str_contains($serviceType, 'standard'));

                        if ($modeMatches && $serviceMatches) {
                            $exactMatchedCharge = $charge;
                        } elseif ($modeMatches && $modeMatchedCharge === null) {
                            $modeMatchedCharge = $charge;
                        }
                    }

                    $baseFreight = $exactMatchedCharge ?? $modeMatchedCharge ?? $firstCharge ?? 0.0;

                    $fuelSurchargeAmount = round($baseFreight * ($fuelSurchargePercent / 100), 2);
                    $subtotal = round($baseFreight + $fuelSurchargeAmount, 2);
                    $gstAmount = round($subtotal * ($gstPercent / 100), 2);
                    $finalRate = round($subtotal + $gstAmount, 2);
                }
            }

            return [
                'success' => $isSuccess,
                'rate' => $finalRate,
                'total' => $finalRate,
                'base_freight' => $baseFreight,
                'data' => ! empty($cleanData) ? $cleanData : ($resJson['data'] ?? []),
                'raw_response' => $resJson,
                'message' => $resJson['message'] ?? ($isSuccess ? 'Success' : 'Rate calculation failed'),
            ];
        } catch (\Throwable $e) {
            Log::error('[ShreeMaruti v6] calculateRate: Exception.', ['error' => $e->getMessage()]);

            return ['success' => false, 'rate' => 0.0, 'total' => 0.0, 'base_freight' => 0.0, 'message' => $e->getMessage()];
        }
    }

    /**
     * 4. API Push Booking - Single Shipment (/insertbooking)
     * Creates a shipment using an allotted docket as DocumentNoRef (Own-AWB).
     */
    public function insertBooking(array $partner, string $authToken, array $bookingData): array
    {
        $cfg = $this->getEnvConfig($partner);
        $url = $cfg['api_base_url'].'/insertbooking';

        $payload = [
            'Data' => [
                [
                    'data' => array_merge([
                        'ClientRefID' => (string) ($cfg['client_ref_id'] ?: $cfg['client_code']),
                        'UserID' => (string) ($cfg['user_id'] ?: ($cfg['client_ref_id'] ?: $cfg['client_code'])),
                        'TypeID' => (string) ($cfg['type_id'] ?? '2'),
                        'ServiceTypeID' => (string) ($cfg['service_type_id'] ?? '1'),
                        'TravelBy' => (string) ($cfg['travel_by'] ?? '1'),
                    ], $bookingData),
                ],
            ],
        ];

        Log::info('[ShreeMaruti v6] insertBooking: Sending booking payload.', [
            'url' => $url,
            'payload' => $payload,
        ]);

        try {
            $response = Http::withoutVerifying()->withHeaders([
                'token' => $authToken,
                'clientcode' => $cfg['client_code'],
                'Content-Type' => 'application/json',
            ])->timeout(20)->post($url, $payload);

            Log::info('[ShreeMaruti v6] insertBooking: Response received.', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            $jsonData = $response->json() ?: [];
            $rootSuccess = (string) ($jsonData['success'] ?? ($jsonData['status'] ?? ''));
            $rootMsg = trim((string) ($jsonData['message'] ?? ''));
            $dataItems = $jsonData['data'] ?? [];

            $isSuccess = false;
            $msg = $rootMsg;

            if (is_array($dataItems) && ! empty($dataItems) && is_array($dataItems[0])) {
                $item = $dataItems[0];
                $itemSuccess = (string) ($item['success'] ?? '');
                $itemMsg = trim((string) ($item['message'] ?? ''));
                $isItemFailed = ($itemSuccess === '0' || $itemSuccess === 'false');
                $isSuccess = $response->successful() && ! $isItemFailed;
                if ($itemMsg) {
                    $msg = $itemMsg;
                }
            } else {
                $isExplicitFailure = ($rootSuccess === '0' || $rootSuccess === 'false');
                $isSuccess = $response->successful() && ! $isExplicitFailure;
            }

            return [
                'success' => $isSuccess,
                'message' => $msg ?: ($isSuccess ? 'Data successfully added.' : 'Shree Maruti booking failed.'),
                'data' => $jsonData,
            ];
        } catch (\Throwable $e) {
            Log::error('[ShreeMaruti v6] insertBooking: Exception.', ['error' => $e->getMessage()]);

            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * 5. API Push Bulk Booking - Multiple Shipments (/insertbulk_booking)
     */
    public function insertBulkBooking(array $partner, string $authToken, array $bookings): array
    {
        $cfg = $this->getEnvConfig($partner);
        $url = $cfg['api_base_url'].'/insertbulk_booking';

        $formattedItems = [];
        foreach ($bookings as $b) {
            $formattedItems[] = array_merge([
                'ClientRefID' => (string) ($cfg['client_ref_id'] ?: $cfg['client_code']),
                'UserID' => (string) ($cfg['user_id'] ?: ($cfg['client_ref_id'] ?: $cfg['client_code'])),
                'TypeID' => (string) ($cfg['type_id'] ?? '2'),
                'ServiceTypeID' => (string) ($cfg['service_type_id'] ?? '1'),
                'TravelBy' => (string) ($cfg['travel_by'] ?? '1'),
            ], $b);
        }

        $payload = [
            'Data' => [
                [
                    'data' => $formattedItems,
                ],
            ],
        ];

        Log::info('[ShreeMaruti v6] insertBulkBooking: Sending bulk booking request.', [
            'url' => $url,
            'count' => count($bookings),
        ]);

        try {
            $response = Http::withoutVerifying()->withHeaders([
                'token' => $authToken,
                'clientcode' => $cfg['client_code'],
                'Content-Type' => 'application/json',
            ])->timeout(30)->post($url, $payload);

            Log::info('[ShreeMaruti v6] insertBulkBooking: Response received.', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            $jsonData = $response->json() ?: [];
            $rootSuccess = (string) ($jsonData['success'] ?? ($jsonData['status'] ?? ''));
            $rootMsg = trim((string) ($jsonData['message'] ?? ''));
            $dataItems = $jsonData['data'] ?? [];

            $resultsByDoc = [];
            $failedCount = 0;
            $successCount = 0;
            $firstErrorMsg = '';

            if (is_array($dataItems) && ! empty($dataItems)) {
                foreach ($dataItems as $item) {
                    if (! is_array($item)) {
                        continue;
                    }
                    $docNo = trim((string) ($item['documentno'] ?? ($item['DocumentNoRef'] ?? '')));
                    $itemSuccess = (string) ($item['success'] ?? '');
                    $itemMsg = trim((string) ($item['message'] ?? ''));

                    $isItemFailed = ($itemSuccess === '0' || $itemSuccess === 'false');
                    $isItemOk = $response->successful() && ! $isItemFailed;

                    if ($isItemOk) {
                        $successCount++;
                    } else {
                        $failedCount++;
                        if (! $firstErrorMsg && $itemMsg) {
                            $firstErrorMsg = $itemMsg;
                        }
                    }

                    if ($docNo) {
                        $resultsByDoc[$docNo] = [
                            'success' => $isItemOk,
                            'message' => $itemMsg ?: ($isItemOk ? 'Data successfully added.' : 'Booking failed.'),
                            'raw' => $item,
                        ];
                    }
                }
            }

            $isRootOk = ($rootSuccess === '1' || $rootSuccess === 'true' || ($jsonData['status'] ?? false));
            $isOverallSuccess = $response->successful() && $isRootOk && ($failedCount === 0 || $successCount > 0);

            $summaryMsg = $rootMsg ?: ($isOverallSuccess ? 'Data successfully added.' : ($firstErrorMsg ?: 'Shree Maruti bulk booking failed.'));

            return [
                'success' => $isOverallSuccess,
                'message' => $summaryMsg,
                'results_by_doc' => $resultsByDoc,
                'success_count' => $successCount,
                'failed_count' => $failedCount,
                'data' => $jsonData,
            ];
        } catch (\Throwable $e) {
            Log::error('[ShreeMaruti v6] insertBulkBooking: Exception.', ['error' => $e->getMessage()]);

            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * 6. API Generate Label (/generate_label)
     * Retrieves a print-ready 4x6 / A6 base64 PDF shipping label for a booking.
     */
    public function generateLabel(array $partner, string $documentNoRef, string $size = '4x6', ?string $authToken = null): array
    {
        if (empty($authToken)) {
            $authRes = $this->authenticate($partner);
            if (! $authRes['success'] || empty($authRes['token'])) {
                return [
                    'success' => false,
                    'message' => 'Shree Maruti Auth Error: '.($authRes['message'] ?? 'Failed to authenticate.'),
                ];
            }
            $authToken = $authRes['token'];
        }

        $cfg = $this->getEnvConfig($partner);
        $url = $cfg['api_base_url'].'/generate_label';

        $payload = [
            'data' => [
                'DocumentNoRef' => (string) $documentNoRef,
                'size' => in_array($size, ['4x6', 'A6'], true) ? $size : '4x6',
            ],
        ];

        Log::info('[ShreeMaruti v6] generateLabel: Requesting label.', [
            'url' => $url,
            'docRef' => $documentNoRef,
            'size' => $size,
        ]);

        try {
            $response = Http::withoutVerifying()->withHeaders([
                'token' => $authToken,
                'clientcode' => $cfg['client_code'],
                'Content-Type' => 'application/json',
            ])->timeout(20)->post($url, $payload);

            Log::info('[ShreeMaruti v6] generateLabel: Response received.', [
                'status' => $response->status(),
            ]);

            $json = $response->json() ?? [];
            $data = $json['data'] ?? [];
            $labelBase64 = is_array($data) ? ($data['label'] ?? ($data['base64'] ?? '')) : (string) ($json['label'] ?? ($data ?: ''));
            if (empty($labelBase64) && isset($json['label'])) {
                $labelBase64 = (string) $json['label'];
            }
            $isSuccess = $response->successful() && ((string) ($json['success'] ?? '0') === '1' || ! empty($labelBase64));

            if ($isSuccess && ! empty($labelBase64)) {
                $pdfContent = base64_decode($labelBase64);
                $filename = (string) (is_array($data) ? ($data['filename'] ?? '') : ($json['filename'] ?? ($documentNoRef.'.pdf')));
                if (empty($filename)) {
                    $filename = $documentNoRef.'.pdf';
                }

                return [
                    'success' => true,
                    'message' => $json['message'] ?? 'Label generated.',
                    'label_base64' => $labelBase64,
                    'pdf_base64' => $labelBase64,
                    'pdf_content' => $pdfContent,
                    'filename' => $filename,
                    'data' => $json,
                ];
            }

            return [
                'success' => false,
                'message' => $json['message'] ?? 'Failed to generate label.',
                'data' => $json,
            ];
        } catch (\Throwable $e) {
            Log::error('[ShreeMaruti v6] generateLabel: Exception.', ['error' => $e->getMessage()]);

            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * 7. API Register Webhook (/register_webhook)
     */
    public function registerWebhook(array $partner, string $webhookUrl, string $webhookSecret, ?string $authToken = null): array
    {
        if (empty($authToken)) {
            $authRes = $this->authenticate($partner);
            if (! $authRes['success'] || empty($authRes['token'])) {
                return ['success' => false, 'message' => 'Authentication failed.'];
            }
            $authToken = $authRes['token'];
        }

        $cfg = $this->getEnvConfig($partner);
        $url = $cfg['api_base_url'].'/register_webhook';

        $payload = [
            'data' => [
                'webhook_url' => $webhookUrl,
                'webhook_secret' => $webhookSecret,
            ],
        ];

        try {
            $response = Http::withoutVerifying()->withHeaders([
                'token' => $authToken,
                'clientcode' => $cfg['client_code'],
                'Content-Type' => 'application/json',
            ])->timeout(15)->post($url, $payload);

            $json = $response->json() ?? [];

            return [
                'success' => $response->successful() && ((string) ($json['success'] ?? '0') === '1'),
                'message' => $json['message'] ?? 'Webhook registered.',
                'data' => $json,
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * 8. API Update Booking (/updatebooking)
     */
    public function updateBooking(array $partner, string $authToken, array $updateData): array
    {
        $cfg = $this->getEnvConfig($partner);
        $url = $cfg['api_base_url'].'/updatebooking';

        $payload = [
            'Data' => [
                [
                    'data' => array_merge([
                        'ClientRefID' => $cfg['client_ref_id'] ?: $cfg['client_code'],
                        'UserID' => (string) ($cfg['user_id'] ?: ($cfg['client_ref_id'] ?: $cfg['client_code'])),
                    ], $updateData),
                ],
            ],
        ];

        Log::info('[ShreeMaruti v6] updateBooking: Sending update payload.', ['url' => $url, 'payload' => $payload]);

        try {
            $response = Http::withoutVerifying()->withHeaders([
                'token' => $authToken,
                'clientcode' => $cfg['client_code'],
                'Content-Type' => 'application/json',
            ])->timeout(15)->post($url, $payload);

            return [
                'success' => $response->successful(),
                'data' => $response->json(),
            ];
        } catch (\Throwable $e) {
            Log::error('[ShreeMaruti v6] updateBooking: Exception.', ['error' => $e->getMessage()]);

            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * 9. API Cancel Booking (/cancelbooking)
     */
    public function cancelBooking(array $partner, string $authToken, string $documentNoRef): array
    {
        $cfg = $this->getEnvConfig($partner);
        $url = $cfg['api_base_url'].'/cancelbooking';

        $payload = [
            'Data' => [
                [
                    'data' => [
                        'ClientRefID' => $cfg['client_ref_id'] ?: $cfg['client_code'],
                        'DocumentNoRef' => $documentNoRef,
                        'UserID' => (string) ($cfg['user_id'] ?: ($cfg['client_ref_id'] ?: $cfg['client_code'])),
                    ],
                ],
            ],
        ];

        Log::info('[ShreeMaruti v6] cancelBooking: Cancelling booking.', ['url' => $url, 'docRef' => $documentNoRef]);

        try {
            $response = Http::withoutVerifying()->withHeaders([
                'token' => $authToken,
                'clientcode' => $cfg['client_code'],
                'Content-Type' => 'application/json',
            ])->timeout(15)->post($url, $payload);

            $jsonData = $response->json();
            $apiStatus = (string) ($jsonData['success'] ?? '0');
            $msg = $jsonData['message'] ?? '';
            $isSuccess = $response->successful() && ($apiStatus === '1' || strtolower($msg) === 'data successfully cancelled.');

            return [
                'success' => $isSuccess,
                'message' => $msg ?: ($isSuccess ? 'Booking cancelled successfully.' : 'Cancellation failed.'),
                'data' => $jsonData,
            ];
        } catch (\Throwable $e) {
            Log::error('[ShreeMaruti v6] cancelBooking: Exception.', ['error' => $e->getMessage()]);

            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Cancel a booking in Shree Maruti by DocumentNoRef / AWB.
     */
    public function cancelWaybill(array $partner, string $documentNoRef): array
    {
        $authRes = $this->authenticate($partner);
        if (! $authRes['success'] || empty($authRes['token'])) {
            return [
                'success' => false,
                'message' => 'Shree Maruti Auth Error: '.($authRes['message'] ?? 'Failed to authenticate.'),
            ];
        }

        $res = $this->cancelBooking($partner, $authRes['token'], $documentNoRef);
        $data = $res['data'] ?? [];
        $isSuccess = (bool) ($res['success'] ?? false);
        $msg = $res['message'] ?? ($data['message'] ?? 'Cancellation failed.');

        return [
            'success' => $isSuccess,
            'message' => $msg,
            'raw_response' => $data ?: $res,
        ];
    }

    /**
     * 10. API Bulk Cancel Booking (/cancel_bulkbooking)
     */
    public function cancelBulkBooking(array $partner, string $authToken, array $documentNoRefs): array
    {
        $cfg = $this->getEnvConfig($partner);
        $url = $cfg['api_base_url'].'/cancel_bulkbooking';

        $list = [];
        foreach ($documentNoRefs as $docRef) {
            $list[] = [
                'data' => [
                    'ClientRefID' => $cfg['client_ref_id'] ?: $cfg['client_code'],
                    'DocumentNoRef' => $docRef,
                    'UserID' => (string) ($cfg['user_id'] ?: ($cfg['client_ref_id'] ?: $cfg['client_code'])),
                ],
            ];
        }

        $payload = ['Data' => $list];

        Log::info('[ShreeMaruti v6] cancelBulkBooking: Cancelling bulk bookings.', ['url' => $url, 'count' => count($documentNoRefs)]);

        try {
            $response = Http::withoutVerifying()->withHeaders([
                'token' => $authToken,
                'clientcode' => $cfg['client_code'],
                'Content-Type' => 'application/json',
            ])->timeout(20)->post($url, $payload);

            return [
                'success' => $response->successful(),
                'data' => $response->json(),
            ];
        } catch (\Throwable $e) {
            Log::error('[ShreeMaruti v6] cancelBulkBooking: Exception.', ['error' => $e->getMessage()]);

            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * 11. API Get AWB Number Against Document Reference (/getshipmentdetails)
     */
    public function getShipmentDetails(array $partner, string $authToken, ?string $bookingDate = null): array
    {
        $cfg = $this->getEnvConfig($partner);
        $url = $cfg['api_base_url'].'/getshipmentdetails';
        $bookingDate = $bookingDate ?? date('Y-m-d');

        $payload = [
            'data' => [
                'IsDP' => (int) ($cfg['is_dp'] ?? 0),
                'ClientRefID' => (string) ($cfg['client_ref_id'] ?: $cfg['client_code']),
                'bookingdate' => $bookingDate,
            ],
        ];

        Log::info('[ShreeMaruti v6] getShipmentDetails: Requesting details.', ['url' => $url, 'date' => $bookingDate]);

        try {
            $response = Http::withoutVerifying()->withHeaders([
                'token' => $authToken,
                'clientcode' => $cfg['client_code'],
                'Content-Type' => 'application/json',
            ])->timeout(15)->post($url, $payload);

            return [
                'success' => $response->successful(),
                'data' => $response->json(),
            ];
        } catch (\Throwable $e) {
            Log::error('[ShreeMaruti v6] getShipmentDetails: Exception.', ['error' => $e->getMessage()]);

            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Helper to parse Shree Maruti v6 tracking response with fallback for legacy responses.
     */
    public function parseTrackingResponse(array $responseJson, bool $httpSuccessful = true): array
    {
        $rootSuccess = (string) ($responseJson['success'] ?? '0');
        $rootData = $responseJson['data'] ?? [];

        $normalizedEvents = [];
        $statusStr = 'In Transit';
        $podUrls = $rootData['pod'] ?? [];

        // 1. Check if response is in v6 format (contains "statuses" array or "latest" object)
        if (isset($rootData['statuses']) && is_array($rootData['statuses'])) {
            $latestObj = $rootData['latest'] ?? [];
            $latestStatusCode = strtoupper(trim((string) ($latestObj['statusCode'] ?? ($latestObj['status'] ?? ''))));
            $latestStatusText = (string) ($latestObj['status'] ?? '');

            foreach ($rootData['statuses'] as $st) {
                if (! is_array($st)) {
                    continue;
                }
                $normalizedEvents[] = [
                    'label' => $st['label'] ?? '',
                    'category' => $st['category'] ?? '',
                    'statusCode' => $st['statusCode'] ?? '',
                    'timestamp' => $st['timestamp'] ?? ($st['status_date'] ?? ''),
                    'location' => $st['location'] ?? '',
                    'description' => $st['description'] ?? ($st['status_remark'] ?? ($st['status'] ?? '')),
                ];
            }

            // Map v6 statusCode to system friendly status string
            if ($latestStatusCode) {
                if (str_contains($latestStatusCode, 'RTO') || str_contains($latestStatusCode, 'RETURN')) {
                    $statusStr = 'RTO';
                } else {
                    $statusStr = match ($latestStatusCode) {
                        'DELIVERED' => 'Delivered',
                        'OUT_FOR_DELIVERY' => 'Out for Delivery',
                        'UNDELIVERED' => 'Undelivered',
                        'ORDER_CONFIRMED' => 'Order Confirmed',
                        'READY_FOR_DISPATCH' => 'Ready for Dispatch',
                        'INSCAN_AT_HUB',
                        'OUTSCAN_AT_HUB',
                        'OUTSCAN_TO_CP',
                        'INSCANNED_AT_CP' => 'In Transit',
                        default => ucwords(strtolower(str_replace('_', ' ', $latestStatusCode))),
                    };
                }
            } elseif (! empty($normalizedEvents)) {
                $firstEv = $normalizedEvents[0];
                $sc = strtoupper((string) ($firstEv['statusCode'] ?? ''));
                if (str_contains($sc, 'RTO') || str_contains($sc, 'RETURN')) {
                    $statusStr = 'RTO';
                } else {
                    $statusStr = match ($sc) {
                        'DELIVERED' => 'Delivered',
                        'OUT_FOR_DELIVERY' => 'Out for Delivery',
                        'UNDELIVERED' => 'Undelivered',
                        default => 'In Transit',
                    };
                }
            }

            $isSuccess = $httpSuccessful && ($rootSuccess === '1' || ! empty($normalizedEvents));

            return [
                'success' => $isSuccess,
                'status' => $statusStr,
                'statusCode' => $latestStatusCode ?: ($normalizedEvents[0]['statusCode'] ?? ''),
                'raw_status' => $latestStatusText ?: $latestStatusCode,
                'latest' => $latestObj,
                'statuses' => $normalizedEvents,
                'events' => $normalizedEvents,
                'pod' => $podUrls,
                'data' => $responseJson,
                'raw_response' => $responseJson,
                'parsed' => [
                    'status' => $statusStr,
                    'statusCode' => $latestStatusCode ?: ($normalizedEvents[0]['statusCode'] ?? ''),
                    'events' => $normalizedEvents,
                    'latest' => $latestObj,
                    'pod' => $podUrls,
                ],
            ];
        }

        // 2. Legacy fallback for old travelinginfo / deliveryinfo schema
        $rawTraveling = $rootData['travelinginfo'] ?? [];
        $rawDelivery = $rootData['deliveryinfo'] ?? [];

        $travelingEvents = [];
        $seenEventKeys = [];

        if (is_array($rawTraveling)) {
            foreach ($rawTraveling as $group) {
                $eventsList = is_array($group) && isset($group[0]) ? $group : [$group];
                foreach ($eventsList as $ev) {
                    if (! is_array($ev)) {
                        continue;
                    }
                    $to = trim((string) ($ev['to'] ?? ''));
                    $transDateTime = trim((string) ($ev['transDateTime'] ?? ''));
                    $timpstamp = (int) ($ev['timpstamp'] ?? ($ev['timestamp'] ?? 0));
                    $process = trim((string) ($ev['process'] ?? ''));

                    $dedupKey = md5(strtolower("{$to}|{$transDateTime}|{$timpstamp}|{$process}"));
                    if (isset($seenEventKeys[$dedupKey])) {
                        continue;
                    }
                    $seenEventKeys[$dedupKey] = true;

                    $travelingEvents[] = [
                        'to' => $to,
                        'transDateTime' => $transDateTime,
                        'timpstamp' => $timpstamp,
                        'process' => $process,
                    ];
                }
            }
        }

        $deliveryEvents = [];
        $latestStatusName = '';

        if (is_array($rawDelivery) && ! empty($rawDelivery)) {
            foreach ($rawDelivery as $del) {
                if (! is_array($del)) {
                    continue;
                }
                $statusName = trim((string) ($del['StatusName'] ?? ''));
                $statusDateTime = trim((string) ($del['StatusDateTime'] ?? ($del['EntryDateTime'] ?? '')));
                $toCenter = trim((string) ($del['ToCenterName'] ?? ($del['FromCenterName'] ?? '')));
                $ts = (int) ($del['TimeStamp'] ?? 0);
                $reason = trim((string) ($del['Reason'] ?? ''));
                $receiver = trim((string) ($del['Receiver'] ?? ''));

                if ($statusName && ! $latestStatusName) {
                    $latestStatusName = $statusName;
                }

                $dedupKey = md5(strtolower("del|{$statusName}|{$toCenter}|{$statusDateTime}|{$ts}"));
                if (! isset($seenEventKeys[$dedupKey])) {
                    $seenEventKeys[$dedupKey] = true;
                    $deliveryEvents[] = [
                        'StatusName' => $statusName,
                        'StatusDateTime' => $statusDateTime,
                        'ToCenterName' => $toCenter,
                        'TimeStamp' => $ts,
                        'Reason' => $reason,
                        'Receiver' => $receiver,
                    ];
                }
            }
        }

        if ($latestStatusName) {
            $upperStatus = strtoupper($latestStatusName);
            if (str_contains($upperStatus, 'RTO') || str_contains($upperStatus, 'RETURN')) {
                $statusStr = 'RTO';
            } elseif (str_contains($upperStatus, 'DELIVERED') && ! str_contains($upperStatus, 'UNDELIVERED')) {
                $statusStr = 'Delivered';
            } elseif (str_contains($upperStatus, 'OUT FOR DELIVERY')) {
                $statusStr = 'Out for Delivery';
            } elseif (str_contains($upperStatus, 'CANCEL')) {
                $statusStr = 'Cancelled';
            } else {
                $statusStr = ucfirst(strtolower($latestStatusName));
            }
        } elseif (! empty($travelingEvents)) {
            $lastEv = end($travelingEvents);
            $proc = trim($lastEv['process'] ?? '');
            if ($proc) {
                $statusStr = $proc;
            }
        }

        $isSuccess = $httpSuccessful && ($rootSuccess === '1' || ! empty($travelingEvents) || ! empty($deliveryEvents) || ! empty($rootData));

        return [
            'success' => $isSuccess,
            'status' => $statusStr,
            'travelinginfo' => $travelingEvents,
            'deliveryinfo' => $deliveryEvents,
            'data' => $responseJson,
            'raw_response' => $responseJson,
        ];
    }

    /**
     * 12. API Track Shipment Complete (/client_tracking_all)
     */
    public function trackShipmentAll(array $partner, string $authToken, string $referenceNo): array
    {
        $cfg = $this->getEnvConfig($partner);
        $url = $cfg['api_base_url'].'/client_tracking_all';

        $payload = [
            'data' => [
                'DocumentNoRef' => $referenceNo,
            ],
        ];

        Log::info('[ShreeMaruti v6] trackShipmentAll: Tracking shipment.', ['url' => $url, 'ref' => $referenceNo]);

        try {
            $response = Http::withoutVerifying()->withHeaders([
                'token' => $authToken,
                'clientcode' => $cfg['client_code'],
                'Content-Type' => 'application/json',
            ])->timeout(15)->post($url, $payload);

            Log::info('[ShreeMaruti v6] trackShipmentAll: Response received.', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return $this->parseTrackingResponse($response->json() ?? [], $response->successful());
        } catch (\Throwable $e) {
            Log::error('[ShreeMaruti v6] trackShipmentAll: Exception.', ['error' => $e->getMessage()]);

            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * 13. API Track Shipment Wrapper
     */
    public function trackShipment(array $partner, string $awb, ?string $authToken = null, string $type = 'booking'): array
    {
        if (empty($authToken)) {
            $authRes = $this->authenticate($partner);
            if (! $authRes['success'] || empty($authRes['token'])) {
                return [
                    'success' => false,
                    'message' => 'Shree Maruti Auth Error: '.($authRes['message'] ?? 'Failed to authenticate.'),
                ];
            }
            $authToken = $authRes['token'];
        }

        return $this->trackShipmentAll($partner, $authToken, $awb);
    }

    /**
     * Master Order Dispatch & Waybill Generation Entrypoint (v6 Own-AWB)
     * Handles full flow: Authentication -> Single Booking Push (using AWB Inventory Docket) -> Label & Order Allocation.
     */
    public function generateWaybill(Order $order, array $partner, array $bookingParams = []): array
    {
        Log::info("[ShreeMaruti v6] generateWaybill initiated for Order #{$order->id} ({$order->order_number}).");

        // 1. Authenticate & obtain Token
        $authRes = $this->authenticate($partner);
        if (! $authRes['success'] || empty($authRes['token'])) {
            Log::error("[ShreeMaruti v6] generateWaybill: Auth failed for Order #{$order->id}.", ['error' => $authRes['message'] ?? '']);

            return [
                'success' => false,
                'message' => 'Shree Maruti Auth Error: '.($authRes['message'] ?? 'Failed to authenticate.'),
            ];
        }

        $token = $authRes['token'];

        // 2. Assign AWB Docket from Inventory & Insert Booking (with auto-skip for already registered/used AWBs)
        $maxAttempts = 15;
        $attempt = 0;
        $bookingSuccess = false;
        $awbRecord = null;
        $docRefNo = null;
        $res = null;

        while ($attempt < $maxAttempts) {
            $attempt++;

            $awbRecord = MarutiAwb::query()->where('status', 'available')->orderBy('id', 'asc')->first();
            if (! $awbRecord) {
                Log::warning("[ShreeMaruti v6] generateWaybill: No available AWB in inventory for Order #{$order->id}.");

                return [
                    'success' => false,
                    'message' => 'No available AWB in Shree Maruti inventory. Please upload AWBs in AWB Inventory first.',
                ];
            }

            $docRefNo = $awbRecord->awb_number;
            Log::info("[ShreeMaruti v6] generateWaybill: Assigned AWB Docket #{$docRefNo} for Order #{$order->id} (Attempt {$attempt}).");

            $bookingData = $this->prepareBookingData($order, $docRefNo, $bookingParams, $partner, $token);

            // 3. Execute Insert Booking
            $res = $this->insertBooking($partner, $token, $bookingData);

            if ($res['success']) {
                $bookingSuccess = true;
                break;
            }

            $errorMsg = $res['message'] ?? 'Failed to insert booking.';

            // Check if error is due to duplicate/already registered docket/reference number
            $isDuplicateAwb = (
                stripos($errorMsg, 'already exist') !== false ||
                stripos($errorMsg, 'already exists') !== false ||
                stripos($errorMsg, 'already booked') !== false ||
                stripos($errorMsg, 'duplicate') !== false ||
                (stripos($errorMsg, 'reference number') !== false && stripos($errorMsg, 'exist') !== false)
            );

            if ($isDuplicateAwb) {
                Log::warning("[ShreeMaruti v6] generateWaybill: AWB Docket #{$docRefNo} already exists on Shree Maruti server. Marking as cancelled and fetching next available AWB.", [
                    'awb' => $docRefNo,
                    'order_id' => $order->id,
                    'error' => $errorMsg,
                ]);

                // Mark this specific AWB as cancelled so it won't be picked again
                $awbRecord->update([
                    'status' => 'cancelled',
                    'order_id' => $order->id,
                    'assigned_at' => now(),
                ]);

                // Loop to pick next available AWB
                continue;
            }

            // For other API errors (validation, pincode error, etc.), revert AWB and return failure
            Log::error("[ShreeMaruti v6] generateWaybill: Push booking API request failed for Order #{$order->id}.", ['response' => $res]);

            $awbRecord->update(['status' => 'available', 'order_id' => null, 'assigned_at' => null]);

            return [
                'success' => false,
                'message' => 'Shree Maruti Booking Error: '.$errorMsg,
            ];
        }

        if (! $bookingSuccess || ! $awbRecord) {
            return [
                'success' => false,
                'message' => 'Shree Maruti Booking Error: '.($res['message'] ?? 'Failed to book shipment after multiple attempts.'),
            ];
        }

        // Mark AWB as used
        $awbRecord->update([
            'status' => 'used',
            'order_id' => $order->id,
            'assigned_at' => now(),
        ]);

        $resData = $res['data'] ?? [];

        // With v6 Own-AWB: The docket sent is the AWB tracking number
        $awbNumber = $docRefNo;
        $trackingUrl = 'https://tracking.shreemaruti.com/';

        // 4. Update Order Model & Create Shipment Log
        $order->forceFill([
            'awb_number' => $awbNumber,
            'courier_name' => 'Shree Maruti',
            'shipment_status' => 'booked',
            'tracking_url' => $trackingUrl,
            'shipped_at' => now(),
        ])->save();

        $order->shipmentLogs()->create([
            'shipment_status' => 'booked',
            'tracking_number' => $awbNumber,
            'courier_name' => 'Shree Maruti',
            'remarks' => 'Shree Maruti shipment booked via v6 API',
            'pickup_date' => now(),
            'awb_response' => [
                'booking_response' => $resData,
                'awb_number' => $awbNumber,
            ],
        ]);

        Log::info("[ShreeMaruti v6] generateWaybill: Waybill successfully generated for Order #{$order->id}.", [
            'awb_number' => $awbNumber,
            'tracking_url' => $trackingUrl,
        ]);

        return [
            'success' => true,
            'message' => 'Shree Maruti shipment booked successfully.',
            'awb_number' => $awbNumber,
            'tracking_url' => $trackingUrl,
            'courier_name' => 'Shree Maruti',
            'shipment_details' => $resData['data'][0] ?? $resData,
            'raw_response' => $resData,
        ];
    }

    /**
     * Helper to prepare booking payload data for an Order (single & bulk bookings).
     */
    public function prepareBookingData(
        Order $order,
        string $docRefNo,
        array $bookingParams = [],
        ?array $partner = null,
        ?string $authToken = null
    ): array {
        $orderAmt = floatval(($order->amount ?? 0) > 0 ? $order->amount : 1000);
        $isCod = (strtoupper($order->payment_method ?? '') === 'COD') ? 1 : 0;

        $weightGrams = intval(($bookingParams['weight'] ?? ($order->weight_grams ?? 500)));
        if ($weightGrams < 50) {
            $weightGrams = 500;
        }

        $receiverState = (string) ($order->shipping_state ?? $order->state ?? '1');

        if (! empty($partner) && ! empty($authToken)) {
            $stateMap = $this->getStateMaster($partner, $authToken);
            if (! empty($stateMap)) {
                $cleanOrderState = strtoupper(trim($receiverState));
                foreach ($stateMap as $stateId => $info) {
                    $stateName = strtoupper(trim($info['StateName'] ?? ''));
                    if ($cleanOrderState === $stateName || stripos($cleanOrderState, $stateName) !== false || stripos($stateName, $cleanOrderState) !== false) {
                        $receiverState = (string) $stateId;
                        break;
                    }
                }
            }
        }

        return [
            'DocumentNoRef' => (string) $docRefNo,
            // 'OrderNo' => (string) $order->id,
            'PickupPincode' => (string) ($bookingParams['pickup_pincode'] ?? '412201'),
            'ToPincode' => (string) ($order->pincode ?? $bookingParams['pincode'] ?? ''),
            'CodBooking' => (string) $isCod,
            'Weight' => (string) $weightGrams,
            'Length' => (string) floatval($bookingParams['length'] ?? $order->length ?? 10),
            'Width' => (string) floatval($bookingParams['width'] ?? $order->width ?? 10),
            'Height' => (string) floatval($bookingParams['height'] ?? $order->height ?? 10),
            'ValueRs' => (string) $orderAmt,
            'ReceiverName' => (string) ($order->customer_name ?: 'Valued Customer'),
            'ReceiverAddress' => (string) ($order->formatted_shipping_address ?: $order->shipping_address ?: 'Address line'),
            'ReceiverCity' => (string) ($order->city ?: ''),
            'ReceiverState' => $receiverState,
            'Area' => (string) ($order->city ?: ''),
            'ReceiverMobile' => (string) ($order->customer_phone ?: ''),
            'ReceiverEmail' => (string) ($order->customer_email ?: ''),
            'Content' => 'Pots',
            'Remarks' => 'Booked by GiftDesk - ' . ($order->order_number ?: (string) $order->id),
        ];
    }
}
