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
     */
    private function getEnvConfig(array $partner): array
    {
        $env = $partner['active_environment'] ?? 'test';
        $envConfig = is_array($partner[$env] ?? null) ? $partner[$env] : [];

        // Merge top-level partner settings with active environment settings
        $config = array_merge($partner, $envConfig);

        // Fallbacks
        $config['api_base_url'] = rtrim($config['api_base_url'] ?? ($env === 'production' ? 'https://customerapi.sevasetu.in/index.php/clientbooking_v5' : 'https://customerapi.sevasetu.in/index.php/clientbookingbeta_v5'), '/');
        $config['client_code'] = $config['client_code'] ?? ($partner['client_code'] ?? '');
        $config['client_ref_id'] = $config['client_ref_id'] ?? ($config['client_code'] ?? '');
        $config['secret_key'] = $env === 'production' 
            ? ($config['secret_key_prod'] ?? ($config['private_key'] ?? ''))
            : ($config['secret_key_beta'] ?? ($config['private_key'] ?? ''));

        $config['fuel_surcharge'] = floatval($config['fuel_surcharge'] ?? 15);
        $config['gst_percentage'] = floatval($config['gst_percentage'] ?? 18);

        return $config;
    }

    /**
     * 1. API Login Endpoint (/login)
     * Authenticates with Shree Maruti server and retrieves AuthToken.
     */
    public function authenticate(array $partner): array
    {
        $cfg = $this->getEnvConfig($partner);
        $url = $cfg['api_base_url'] . '/login';

        $payload = [
            'data' => [
                'login_username' => $cfg['username'] ?? '',
                'login_password' => $cfg['password'] ?? '',
            ],
        ];

        Log::info('[ShreeMaruti] authenticate: Requesting auth token.', [
            'url' => $url,
            'clientcode' => $cfg['client_code'],
            'username' => $cfg['username'] ?? '',
        ]);

        try {
            $response = Http::withoutVerifying()->withHeaders([
                'clientcode' => $cfg['client_code'],
                'secretkey'  => $cfg['secret_key'],
                'Content-Type' => 'application/json',
            ])->timeout(15)->post($url, $payload);

            Log::info('[ShreeMaruti] authenticate: Response received.', [
                'status_code' => $response->status(),
                'body'        => $response->body(),
            ]);

            if ($response->successful()) {
                $data = $response->json();
                if (isset($data['AuthToken']) && !empty($data['AuthToken'])) {
                    return [
                        'success'    => true,
                        'token'      => $data['AuthToken'],
                        'expires_on' => $data['TokenExpiredOn'] ?? null,
                        'data'       => $data['data'] ?? [],
                        'message'    => $data['message'] ?? 'Authenticated successfully.',
                    ];
                }
                $errMsg = $data['msg'] ?? ($data['message'] ?? 'Authentication failed.');
                return [
                    'success' => false,
                    'message' => $errMsg,
                    'raw'     => $data,
                ];
            }

            return [
                'success' => false,
                'message' => "HTTP error {$response->status()}: " . $response->body(),
            ];
        } catch (\Throwable $e) {
            Log::error('[ShreeMaruti] authenticate: Exception encountered.', [
                'error' => $e->getMessage(),
            ]);
            return [
                'success' => false,
                'message' => 'Connection Exception: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * 2. API Get State Master (/getstatedata)
     */
    public function getStateMaster(array $partner, string $authToken, ?string $date = null): array
    {
        $cfg = $this->getEnvConfig($partner);
        $url = $cfg['api_base_url'] . '/getstatedata';
        $date = $date ?? date('Y-m-d');

        $payload = [
            'data' => [
                'date' => $date,
            ],
        ];

        Log::info('[ShreeMaruti] getStateMaster: Requesting state data.', ['url' => $url, 'date' => $date]);

        try {
            $response = Http::withoutVerifying()->withHeaders([
                'token'      => $authToken,
                'clientcode' => $cfg['client_code'],
                'Content-Type' => 'application/json',
            ])->timeout(15)->post($url, $payload);

            Log::info('[ShreeMaruti] getStateMaster: Response received.', [
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);

            $json = $response->json() ?? [];
            $stateList = $json['data']['state_data'] ?? $json['state_data'] ?? [];

            $stateMap = [];
            if (is_array($stateList)) {
                foreach ($stateList as $item) {
                    $stateId = $item['StateID'] ?? $item['state_id'] ?? null;
                    if ($stateId !== null) {
                        $stateMap[$stateId] = [
                            'StateName' => $item['StateName'] ?? $item['state_name'] ?? '',
                            'ZoneName'  => $item['ZoneName'] ?? $item['zone_name'] ?? '',
                        ];
                    }
                }
            }

            return $stateMap;
        } catch (\Throwable $e) {
            Log::error('[ShreeMaruti] getStateMaster: Exception.', ['error' => $e->getMessage()]);
            return [];
        }
    }

    /**
     * 3. API Rate Calculator (/ratecalculator)
     */
    public function calculateRate(array $partner, string $authToken, array $params): array
    {
        $cfg = $this->getEnvConfig($partner);
        $url = $cfg['api_base_url'] . '/ratecalculator';

        $payload = [
            'Data' => [
                [
                    'data' => [
                        'ClientRefID' => $cfg['client_ref_id'] ?: $cfg['client_code'],
                        'IsDP'        => (string)($cfg['is_dp'] ?? '0'),
                        'FromPincode' => (string)($params['from_pincode'] ?? '412201'),
                        'ToPincode'   => (string)($params['to_pincode'] ?? ''),
                        'DocType'     => (string)($params['doc_type'] ?? ($cfg['shipment_type'] === 'Dox' ? '1' : '2')),
                        'Weight'      => (int)($params['weight_grams'] ?? 500),
                    ],
                ],
            ],
        ];

        Log::info('[ShreeMaruti] calculateRate: Requesting rate quote.', ['url' => $url, 'payload' => $payload]);

        try {
            $response = Http::withoutVerifying()->withHeaders([
                'token'      => $authToken,
                'clientcode' => $cfg['client_code'],
                'Content-Type' => 'application/json',
            ])->timeout(15)->post($url, $payload);

            Log::info('[ShreeMaruti] calculateRate: Response received.', [
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);

            $resJson = $response->json();
            $isSuccess = $response->successful() && (($resJson['success'] ?? '0') === '1' || strtolower((string)($resJson['message'] ?? '')) === 'success');

            $cleanData = [];
            $finalRate = 0.0;
            $baseFreight = 0.0;
            $fuelSurchargePercent = 0.0;
            $fuelSurchargeAmount = 0.0;
            $subtotal = 0.0;
            $gstPercent = 0.0;
            $gstAmount = 0.0;

            if ($isSuccess && isset($resJson['data']) && is_array($resJson['data'])) {
                $rawList = $resJson['data'];
                $reqMode = strtolower($cfg['shipping_mode'] ?? 'surface');
                $reqServ = strtolower($cfg['service_type'] ?? 'standard');

                $firstCharge = null;
                $modeMatchedCharge = null;
                $exactMatchedCharge = null;

                foreach ($rawList as $item) {
                    if (!is_array($item)) {
                        continue;
                    }

                    $travelType  = strtolower($item['TravelType'] ?? '');
                    $serviceType = strtolower($item['ServiceType'] ?? '');
                    $charge      = floatval($item['FreightCharge'] ?? 0);

                    // Filter & keep rows matching "TravelType": "Serface" (or surface variants)
                    if (str_contains($travelType, 'serface') || str_contains($travelType, 'surface')) {
                        $cleanData[] = $item;
                    }

                    if ($firstCharge === null && $charge > 0) {
                        $firstCharge = $charge;
                    }

                    $modeMatches = ($reqMode === 'air' && str_contains($travelType, 'air')) ||
                                  ($reqMode !== 'air' && (str_contains($travelType, 'serface') || str_contains($travelType, 'surface')));

                    $serviceMatches = (str_contains($reqServ, 'fast') && str_contains($serviceType, 'fast')) ||
                                      (!str_contains($reqServ, 'fast') && str_contains($serviceType, 'standard'));

                    if ($modeMatches && $serviceMatches) {
                        $exactMatchedCharge = $charge;
                    } elseif ($modeMatches && $modeMatchedCharge === null) {
                        $modeMatchedCharge = $charge;
                    }
                }

                $baseFreight = $exactMatchedCharge ?? $modeMatchedCharge ?? $firstCharge ?? 0.0;

                // Percent fields configured in courier settings
                $fuelSurchargePercent = floatval($cfg['fuel_surcharge']);
                $gstPercent           = floatval($cfg['gst_percentage']);

                // Calculation: Base Freight -> Add Fuel Surcharge % -> Add GST % on total amount
                $fuelSurchargeAmount = round($baseFreight * ($fuelSurchargePercent / 100), 2);
                $subtotal            = round($baseFreight + $fuelSurchargeAmount, 2);
                $gstAmount           = round($subtotal * ($gstPercent / 100), 2);
                $finalRate           = round($subtotal + $gstAmount, 2);

                Log::info('[ShreeMaruti] calculateRate: Rate calculated.', ['finalRate' => $finalRate,'subtotal' => $subtotal,'gstAmount' => $gstAmount,'fuelSurchargeAmount' => $fuelSurchargeAmount,'fuelSurchargePercent' => $fuelSurchargePercent,'gstPercent' => $gstPercent,'baseFreight' => $baseFreight]);
            }

            return [
                'success'       => $isSuccess,
                'rate'          => $finalRate,
                'data'          => !empty($cleanData) ? $cleanData : ($resJson['data'] ?? []),
                'raw_response'  => $resJson,
                'message'       => $resJson['message'] ?? ($isSuccess ? 'Success' : 'Rate calculation failed'),
            ];
        } catch (\Throwable $e) {
            Log::error('[ShreeMaruti] calculateRate: Exception.', ['error' => $e->getMessage()]);
            return ['success' => false, 'rate' => 0.0, 'FreightCharge' => 0.0, 'message' => $e->getMessage()];
        }
    }

    /**
     * 4. API Push Booking - Single Shipment (/insertbooking)
     */
    public function insertBooking(array $partner, string $authToken, array $bookingData): array
    {
        $cfg = $this->getEnvConfig($partner);
        $url = $cfg['api_base_url'] . '/insertbooking';

        $payload = [
            'Data' => [
                [
                    'data' => array_merge([
                        'ClientRefID'   => (string)($cfg['client_ref_id'] ?: $cfg['client_code']),
                        'IsDP'          => (string)($cfg['is_dp'] ?? '0'),
                        'TypeID'        => (string)($cfg['type_id'] ?? '2'),
                        'ServiceTypeID' => (string)($cfg['service_type_id'] ?? '1'),
                        'TravelBy'      => (string)($cfg['travel_by'] ?? '1'),
                        'UserID'        => (string)($cfg['user_id'] ?? ''),
                    ], $bookingData),
                ],
            ],
        ];

        Log::info('[ShreeMaruti] insertBooking: Sending single booking payload.', [
            'url'     => $url,
            'payload' => $payload,
        ]);

        try {
            $response = Http::withoutVerifying()->withHeaders([
                'token'        => $authToken,
                'clientcode'   => $cfg['client_code'],
                'Content-Type' => 'application/json',
            ])->timeout(20)->post($url, $payload);

            Log::info('[ShreeMaruti] insertBooking: Response received.', [
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);

            $jsonData    = $response->json() ?: [];
            $rootSuccess = (string)($jsonData['success'] ?? ($jsonData['status'] ?? ''));
            $rootMsg     = trim((string)($jsonData['message'] ?? ''));
            $dataItems   = $jsonData['data'] ?? [];

            $isSuccess = false;
            $msg       = $rootMsg;

            if (is_array($dataItems) && !empty($dataItems) && is_array($dataItems[0])) {
                $item         = $dataItems[0];
                $itemSuccess  = (string)($item['success'] ?? '');
                $itemMsg      = trim((string)($item['message'] ?? ''));
                $isItemFailed = ($itemSuccess === '0' || $itemSuccess === 'false');
                $isSuccess    = $response->successful() && !$isItemFailed;
                if ($itemMsg) {
                    $msg = $itemMsg;
                }
            } else {
                $isExplicitFailure = ($rootSuccess === '0' || $rootSuccess === 'false');
                $isSuccess         = $response->successful() && !$isExplicitFailure;
            }

            return [
                'success' => $isSuccess,
                'message' => $msg ?: ($isSuccess ? 'Data successfully added.' : 'Shree Maruti booking failed.'),
                'data'    => $jsonData,
            ];
        } catch (\Throwable $e) {
            Log::error('[ShreeMaruti] insertBooking: Exception.', ['error' => $e->getMessage()]);
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * 5. API Push Bulk Booking - Multiple Shipments (/insertbulk_booking)
     */
    public function insertBulkBooking(array $partner, string $authToken, array $bookings): array
    {
        $cfg = $this->getEnvConfig($partner);
        $url = $cfg['api_base_url'] . '/insertbulk_booking';

        $formattedBookings = [];
        foreach ($bookings as $b) {
            $formattedBookings[] = [
                'data' => array_merge([
                    'ClientRefID'   => (string)($cfg['client_ref_id'] ?: $cfg['client_code']),
                    'IsDP'          => (string)($cfg['is_dp'] ?? '0'),
                    'TypeID'        => (string)($cfg['type_id'] ?? '1'),
                    'ServiceTypeID' => (string)($cfg['service_type_id'] ?? '1'),
                    'TravelBy'      => (string)($cfg['travel_by'] ?? '1'),
                    'UserID'        => (string)($cfg['user_id'] ?? ''),
                ], $b),
            ];
        }

        $payload = ['Data' => $formattedBookings];

        Log::info('[ShreeMaruti] insertBulkBooking: Sending bulk booking request.', [
            'url'   => $url,
            'count' => count($bookings),
        ]);

        try {
            $response = Http::withoutVerifying()->withHeaders([
                'token'        => $authToken,
                'clientcode'   => $cfg['client_code'],
                'Content-Type' => 'application/json',
            ])->timeout(30)->post($url, $payload);

            Log::info('[ShreeMaruti] insertBulkBooking: Response received.', [
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);

            $jsonData    = $response->json() ?: [];
            $rootSuccess = (string)($jsonData['success'] ?? ($jsonData['status'] ?? ''));
            $rootMsg     = trim((string)($jsonData['message'] ?? ''));
            $dataItems   = $jsonData['data'] ?? [];

            $resultsByDoc  = [];
            $failedCount   = 0;
            $successCount  = 0;
            $firstErrorMsg = '';

            if (is_array($dataItems) && !empty($dataItems)) {
                foreach ($dataItems as $idx => $item) {
                    if (!is_array($item)) continue;
                    $docNo        = trim((string)($item['documentno'] ?? ''));
                    $itemSuccess  = (string)($item['success'] ?? '');
                    $itemMsg      = trim((string)($item['message'] ?? ''));

                    $isItemFailed = ($itemSuccess === '0' || $itemSuccess === 'false');
                    $isItemOk     = $response->successful() && !$isItemFailed;

                    if ($isItemOk) {
                        $successCount++;
                    } else {
                        $failedCount++;
                        if (!$firstErrorMsg && $itemMsg) {
                            $firstErrorMsg = $itemMsg;
                        }
                    }

                    if ($docNo) {
                        $resultsByDoc[$docNo] = [
                            'success' => $isItemOk,
                            'message' => $itemMsg ?: ($isItemOk ? 'Data successfully added.' : 'Booking failed.'),
                            'raw'     => $item,
                        ];
                    }
                }
            }

            $isRootOk = ($rootSuccess === '1' || $rootSuccess === 'true' || ($jsonData['status'] ?? false));
            $isOverallSuccess = $response->successful() && $isRootOk && ($failedCount === 0 || $successCount > 0);

            $summaryMsg = $rootMsg ?: ($isOverallSuccess ? 'Data successfully added.' : ($firstErrorMsg ?: 'Shree Maruti bulk booking failed.'));

            return [
                'success'        => $isOverallSuccess,
                'message'        => $summaryMsg,
                'results_by_doc' => $resultsByDoc,
                'success_count'  => $successCount,
                'failed_count'   => $failedCount,
                'data'           => $jsonData,
            ];
        } catch (\Throwable $e) {
            Log::error('[ShreeMaruti] insertBulkBooking: Exception.', ['error' => $e->getMessage()]);
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * 6. API Update Booking (/updatebooking)
     */
    public function updateBooking(array $partner, string $authToken, array $updateData): array
    {
        $cfg = $this->getEnvConfig($partner);
        $url = $cfg['api_base_url'] . '/updatebooking';

        $payload = [
            'Data' => [
                [
                    'data' => array_merge([
                        'ClientRefID' => $cfg['client_ref_id'] ?: $cfg['client_code'],
                        'IsDP'        => (string)($cfg['is_dp'] ?? '0'),
                        'UserID'      => (string)($cfg['user_id'] ?? ''),
                    ], $updateData),
                ],
            ],
        ];

        Log::info('[ShreeMaruti] updateBooking: Sending update payload.', ['url' => $url, 'payload' => $payload]);

        try {
            $response = Http::withoutVerifying()->withHeaders([
                'token'        => $authToken,
                'clientcode'   => $cfg['client_code'],
                'Content-Type' => 'application/json',
            ])->timeout(15)->post($url, $payload);

            Log::info('[ShreeMaruti] updateBooking: Response received.', [
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);

            return [
                'success' => $response->successful(),
                'data'    => $response->json(),
            ];
        } catch (\Throwable $e) {
            Log::error('[ShreeMaruti] updateBooking: Exception.', ['error' => $e->getMessage()]);
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * 7. API Cancel Booking (/cancelbooking)
     */
    public function cancelBooking(array $partner, string $authToken, string $documentNoRef): array
    {
        $cfg = $this->getEnvConfig($partner);
        $url = $cfg['api_base_url'] . '/cancelbooking';

        $payload = [
            'Data' => [
                [
                    'data' => [
                        'ClientRefID'   => $cfg['client_ref_id'] ?: $cfg['client_code'],
                        'DocumentNoRef' => $documentNoRef,
                        'UserID'        => (string)($cfg['user_id'] ?? ''),
                    ],
                ],
            ],
        ];

        Log::info('[ShreeMaruti] cancelBooking: Cancelling booking.', ['url' => $url, 'docRef' => $documentNoRef]);

        try {
            $response = Http::withoutVerifying()->withHeaders([
                'token'        => $authToken,
                'clientcode'   => $cfg['client_code'],
                'Content-Type' => 'application/json',
            ])->timeout(15)->post($url, $payload);

            Log::info('[ShreeMaruti] cancelBooking: Response received.', [
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);

            $jsonData  = $response->json();
            $apiStatus = (string)($jsonData['success'] ?? '0');
            $msg       = $jsonData['message'] ?? '';
            $isSuccess = $response->successful() && ($apiStatus === '1' || strtolower($msg) === 'data successfully cancelled.');

            return [
                'success' => $isSuccess,
                'message' => $msg ?: ($isSuccess ? 'Booking cancelled successfully.' : 'Cancellation failed.'),
                'data'    => $jsonData,
            ];
        } catch (\Throwable $e) {
            Log::error('[ShreeMaruti] cancelBooking: Exception.', ['error' => $e->getMessage()]);
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Cancel a booking in Shree Maruti by DocumentNoRef / AWB.
     */
    public function cancelWaybill(array $partner, string $documentNoRef): array
    {
        $authRes = $this->authenticate($partner);
        if (!$authRes['success'] || empty($authRes['token'])) {
            return [
                'success' => false,
                'message' => 'Shree Maruti Auth Error: ' . ($authRes['message'] ?? 'Failed to authenticate.'),
            ];
        }

        $res       = $this->cancelBooking($partner, $authRes['token'], $documentNoRef);
        $data      = $res['data'] ?? [];
        $isSuccess = (bool)($res['success'] ?? false);
        $msg       = $res['message'] ?? ($data['message'] ?? 'Cancellation failed.');

        return [
            'success'      => $isSuccess,
            'message'      => $msg,
            'raw_response' => $data ?: $res,
        ];
    }

    /**
     * 8. API Bulk Cancel Booking (/cancel_bulkbooking)
     */
    public function cancelBulkBooking(array $partner, string $authToken, array $documentNoRefs): array
    {
        $cfg = $this->getEnvConfig($partner);
        $url = $cfg['api_base_url'] . '/cancel_bulkbooking';

        $list = [];
        foreach ($documentNoRefs as $docRef) {
            $list[] = [
                'data' => [
                    'ClientRefID'   => $cfg['client_ref_id'] ?: $cfg['client_code'],
                    'DocumentNoRef' => $docRef,
                    'UserID'        => (string)($cfg['user_id'] ?? ''),
                ],
            ];
        }

        $payload = ['Data' => $list];

        Log::info('[ShreeMaruti] cancelBulkBooking: Cancelling bulk bookings.', ['url' => $url, 'count' => count($documentNoRefs)]);

        try {
            $response = Http::withoutVerifying()->withHeaders([
                'token'        => $authToken,
                'clientcode'   => $cfg['client_code'],
                'Content-Type' => 'application/json',
            ])->timeout(20)->post($url, $payload);

            Log::info('[ShreeMaruti] cancelBulkBooking: Response received.', [
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);

            return [
                'success' => $response->successful(),
                'data'    => $response->json(),
            ];
        } catch (\Throwable $e) {
            Log::error('[ShreeMaruti] cancelBulkBooking: Exception.', ['error' => $e->getMessage()]);
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * 9. API Get AWB Number Against Document Reference (/getshipmentdetails)
     */
    public function getShipmentDetails(array $partner, string $authToken, ?string $bookingDate = null): array
    {
        $cfg = $this->getEnvConfig($partner);
        $url = $cfg['api_base_url'] . '/getshipmentdetails';
        $bookingDate = $bookingDate ?? date('Y-m-d');

        $payload = [
            'data' => [
                'IsDP'        => (string)($cfg['is_dp'] ?? '0'),
                'ClientRefID' => $cfg['client_ref_id'] ?: $cfg['client_code'],
                'bookingdate' => $bookingDate,
            ],
        ];

        Log::info('[ShreeMaruti] getShipmentDetails: Requesting details.', ['url' => $url, 'date' => $bookingDate]);

        try {
            $response = Http::withoutVerifying()->withHeaders([
                'token'        => $authToken,
                'clientcode'   => $cfg['client_code'],
                'Content-Type' => 'application/json',
            ])->timeout(15)->post($url, $payload);

            Log::info('[ShreeMaruti] getShipmentDetails: Response received.', [
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);

            return [
                'success' => $response->successful(),
                'data'    => $response->json(),
            ];
        } catch (\Throwable $e) {
            Log::error('[ShreeMaruti] getShipmentDetails: Exception.', ['error' => $e->getMessage()]);
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Helper to parse Shree Maruti tracking response containing travelinginfo and deliveryinfo.
     */
    public function parseTrackingResponse(array $responseJson, bool $httpSuccessful = true): array
    {
        $rootSuccess = (string)($responseJson['success'] ?? '0');
        $rootData    = $responseJson['data'] ?? [];

        $rawTraveling = $rootData['travelinginfo'] ?? [];
        $rawDelivery  = $rootData['deliveryinfo']  ?? [];

        $travelingEvents = [];
        $seenEventKeys   = [];

        // 1. Extract travelinginfo events: only (to, transDateTime, timpstamp, process)
        if (is_array($rawTraveling)) {
            foreach ($rawTraveling as $dateKey => $group) {
                $eventsList = is_array($group) && isset($group[0]) ? $group : [$group];
                foreach ($eventsList as $ev) {
                    if (!is_array($ev)) continue;

                    $to            = trim((string)($ev['to'] ?? ''));
                    $transDateTime = trim((string)($ev['transDateTime'] ?? ''));
                    $timpstamp     = (int)($ev['timpstamp'] ?? ($ev['timestamp'] ?? 0));
                    $process       = trim((string)($ev['process'] ?? ''));

                    $dedupKey = md5(strtolower("{$to}|{$transDateTime}|{$timpstamp}|{$process}"));
                    if (isset($seenEventKeys[$dedupKey])) {
                        continue; // Ignore duplicate event data
                    }
                    $seenEventKeys[$dedupKey] = true;

                    $travelingEvents[] = [
                        'to'            => $to,
                        'transDateTime' => $transDateTime,
                        'timpstamp'     => $timpstamp,
                        'process'       => $process,
                    ];
                }
            }
        }

        // 2. Extract deliveryinfo: check StatusName ("PENDING", "DELIVERED", etc.)
        $deliveryEvents     = [];
        $latestStatusName   = '';

        if (is_array($rawDelivery) && !empty($rawDelivery)) {
            foreach ($rawDelivery as $del) {
                if (!is_array($del)) continue;

                $statusName     = trim((string)($del['StatusName'] ?? ''));
                $statusDateTime = trim((string)($del['StatusDateTime'] ?? ($del['EntryDateTime'] ?? '')));
                $toCenter       = trim((string)($del['ToCenterName'] ?? ($del['FromCenterName'] ?? '')));
                $ts             = (int)($del['TimeStamp'] ?? 0);
                $reason         = trim((string)($del['Reason'] ?? ''));
                $receiver       = trim((string)($del['Receiver'] ?? ''));

                if ($statusName && !$latestStatusName) {
                    $latestStatusName = $statusName;
                }

                $dedupKey = md5(strtolower("del|{$statusName}|{$toCenter}|{$statusDateTime}|{$ts}"));
                if (!isset($seenEventKeys[$dedupKey])) {
                    $seenEventKeys[$dedupKey] = true;
                    $deliveryEvents[] = [
                        'StatusName'     => $statusName,
                        'StatusDateTime' => $statusDateTime,
                        'ToCenterName'   => $toCenter,
                        'TimeStamp'      => $ts,
                        'Reason'         => $reason,
                        'Receiver'       => $receiver,
                    ];
                }
            }
        }

        // 3. Determine Overall Status based on deliveryinfo StatusName and travelinginfo process
        $statusStr = 'In Transit';
        if ($latestStatusName) {
            $upperStatus = strtoupper($latestStatusName);
            if (str_contains($upperStatus, 'DELIVERED')) {
                $statusStr = 'Delivered';
            } elseif (str_contains($upperStatus, 'OUT FOR DELIVERY')) {
                $statusStr = 'Out for Delivery';
            } elseif (str_contains($upperStatus, 'CANCEL')) {
                $statusStr = 'Cancelled';
            } elseif (str_contains($upperStatus, 'RTO') || str_contains($upperStatus, 'RETURN')) {
                $statusStr = 'RTO';
            } elseif ($upperStatus === 'PENDING') {
                if (!empty($travelingEvents)) {
                    $lastEv = end($travelingEvents);
                    $proc = trim($lastEv['process'] ?? '');
                    $statusStr = $proc ?: 'In Transit';
                } else {
                    $statusStr = 'In Transit';
                }
            } else {
                $statusStr = ucfirst(strtolower($latestStatusName));
            }
        } elseif (!empty($travelingEvents)) {
            $lastEv = end($travelingEvents);
            $proc = trim($lastEv['process'] ?? '');
            if ($proc) {
                $statusStr = $proc;
            }
        }

        $isSuccess = $httpSuccessful && ($rootSuccess === '1' || !empty($travelingEvents) || !empty($deliveryEvents) || !empty($rootData));

        return [
            'success'       => $isSuccess,
            'status'        => $statusStr,
            'travelinginfo' => $travelingEvents,
            'deliveryinfo'  => $deliveryEvents,
            'data'          => $responseJson,
            'raw_response'  => $responseJson,
        ];
    }

    /**
     * 10. API Track Shipment Complete (/client_tracking_all)
     */
    public function trackShipmentAll(array $partner, string $authToken, string $referenceNo): array
    {
        $cfg = $this->getEnvConfig($partner);
        $url = $cfg['api_base_url'] . '/client_tracking_all';

        $payload = [
            'data' => [
                'reference_no' => $referenceNo,
            ],
        ];

        Log::info('[ShreeMaruti] trackShipmentAll: Tracking shipment.', ['url' => $url, 'ref' => $referenceNo]);

        try {
            $response = Http::withoutVerifying()->withHeaders([
                'token'        => $authToken,
                'clientcode'   => $cfg['client_code'],
                'Content-Type' => 'application/json',
            ])->timeout(15)->post($url, $payload);

            Log::info('[ShreeMaruti] trackShipmentAll: Response received.', [
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);

            return $this->parseTrackingResponse($response->json() ?? [], $response->successful());
        } catch (\Throwable $e) {
            Log::error('[ShreeMaruti] trackShipmentAll: Exception.', ['error' => $e->getMessage()]);
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * 11. API Track Shipment (/client_tracking_all)
     */
    public function trackShipment(array $partner, string $awb, ?string $authToken = null, string $type = 'booking'): array
    {
        if (empty($authToken)) {
            $authRes = $this->authenticate($partner);
            if (!$authRes['success'] || empty($authRes['token'])) {
                return [
                    'success' => false,
                    'message' => 'Shree Maruti Auth Error: ' . ($authRes['message'] ?? 'Failed to authenticate.'),
                ];
            }
            $authToken = $authRes['token'];
        }

        return $this->trackShipmentAll($partner, $authToken, $awb);
    }

    /**
     * Master Order Dispatch & Waybill Generation Entrypoint
     * Handles full flow: Authentication -> Single Booking Push -> AWB Extraction & Order Allocation.
     */
    public function generateWaybill(Order $order, array $partner, array $bookingParams = []): array
    {
        Log::info("[ShreeMaruti] generateWaybill initiated for Order #{$order->id} ({$order->order_number}).");

        // 1. Authenticate & obtain Token
        $authRes = $this->authenticate($partner);
        if (!$authRes['success'] || empty($authRes['token'])) {
            Log::error("[ShreeMaruti] generateWaybill: Auth failed for Order #{$order->id}.", ['error' => $authRes['message'] ?? '']);
            return [
                'success' => false,
                'message' => 'Shree Maruti Auth Error: ' . ($authRes['message'] ?? 'Failed to authenticate.'),
            ];
        }

        $token = $authRes['token'];
        $cfg = $this->getEnvConfig($partner);

        // 2. Prepare Booking Payload from Order model & user booking inputs
        $orderAmt = floatval(($order->amount ?? 0) > 0 ? $order->amount : 1000);
        $isCod = (strtoupper($order->payment_method ?? '') === 'COD') ? 1 : 0;
        $codAmt = $isCod ? $orderAmt : 0;

        $weightGrams = intval(($bookingParams['weight'] ?? ($order->weight_grams ?? 500)));
        if ($weightGrams < 50) {
            $weightGrams = 500;
        }

        $awbRecord = MarutiAwb::query()->where('status', 'available')->orderBy('id', 'asc')->first();
        if (!$awbRecord) {
            Log::warning("[ShreeMaruti] generateWaybill: No available AWB in inventory for Order #{$order->id}. Shipment creation aborted.");
            return [
                'success' => false,
                'message' => 'No available AWB in Shree Maruti inventory. Please upload AWBs in AWB Inventory first.',
            ];
        }

        $docRefNo = $awbRecord->awb_number;
        Log::info("[ShreeMaruti] generateWaybill: Assigned AWB #{$docRefNo} from AWB Inventory for Order #{$order->id}.");

        $bookingData = $this->prepareBookingData($order, $docRefNo, $bookingParams, $partner, $token);

        // 3. Execute Insert Booking
        $res = $this->insertBooking($partner, $token, $bookingData);

        if (!$res['success']) {
            Log::error("[ShreeMaruti] generateWaybill: Push booking API request failed for Order #{$order->id}.", ['response' => $res]);

            // Revert assigned AWB inventory record back to available
            if ($awbRecord) {
                $awbRecord->update(['status' => 'available', 'order_id' => null, 'assigned_at' => null]);
            }

            return [
                'success' => false,
                'message' => 'Shree Maruti Booking Error: ' . ($res['message'] ?? 'Failed to insert booking.'),
            ];
        }

        if ($awbRecord) {
            $awbRecord->update([
                'status'      => 'used',
                'order_id'    => $order->id,
                'assigned_at' => now(),
            ]);
            Log::info("[ShreeMaruti] generateWaybill: Marked AWB #{$awbRecord->awb_number} as USED for Order #{$order->id}.");
        }

        $resData = $res['data'] ?? [];
        Log::info("[ShreeMaruti] generateWaybill: Booking response JSON evaluated.", ['resData' => $resData]);

        // 4. Fetch Shipment Details via /getshipmentdetails API to retrieve official AWB and full booking record
        $shipmentDetails = $this->getShipmentDetails($partner, $token, date('Y-m-d'));
        $matchedDetails = null;

        if (($shipmentDetails['success'] ?? false) && isset($shipmentDetails['data']) && is_array($shipmentDetails['data'])) {
            $list = $shipmentDetails['data'];
            if (isset($list['data']) && is_array($list['data'])) {
                $list = $list['data'];
            }
            foreach ($list as $item) {
                if (!is_array($item)) continue;
                $refNo = (string)($item['DocumentNoRef'] ?? ($item['OrderNo'] ?? ($item['ReferenceNo'] ?? '')));
                if ($refNo === $docRefNo || $refNo === (string)$order->id) {
                    $matchedDetails = $item;
                    break;
                }
            }
        }

        // 5. Extract AWB / Document Reference (DocumentNoRef is the AWB number)
        $awbNumber = $matchedDetails['TrackingNo'] ?? ($matchedDetails['DocumentNoRef'] ?? $docRefNo);

        Log::info("[ShreeMaruti] generateWaybill: AWB number extracted.", ['awb_number'=> $awbNumber,]);

        $trackingUrl = "https://www.shreemaruticourier.com/track-consignment/?consignment_no={$awbNumber}";

        // 6. Update Order Model & Create Shipment Log
        $order->forceFill([
            'awb_number'      => $awbNumber,
            'courier_name'    => 'Shree Maruti',
            'shipment_status' => 'booked',
            'tracking_url'    => $trackingUrl,
            'shipped_at'      => now(),
        ])->save();

        $order->shipmentLogs()->create([
            'shipment_status' => 'booked',
            'tracking_number' => $awbNumber,
            'courier_name'    => 'Shree Maruti',
            'remarks'         => 'Shree Maruti shipment booked via API',
            'pickup_date'     => now(),
            'awb_response'    => [
                'booking_response' => $resData,
                'shipment_details' => $matchedDetails,
            ],
        ]);

        Log::info("[ShreeMaruti] generateWaybill: Waybill successfully generated for Order #{$order->id}.", [
            'awb_number'       => $awbNumber,
            'tracking_url'     => $trackingUrl,
            'shipment_details' => $matchedDetails,
        ]);

        return [
            'success'          => true,
            'message'          => 'Shree Maruti shipment booked successfully.',
            'awb_number'       => $awbNumber,
            'tracking_url'     => $trackingUrl,
            'courier_name'     => 'Shree Maruti',
            'shipment_details' => $matchedDetails ?? ($resData['data'][0] ?? $resData),
            'raw_response'     => $resData,
        ];
    }

    /**
     * Helper to prepare booking payload data for an Order (suitable for single & bulk bookings).
     *
     * @param  \App\Models\Order  $order
     * @param  string             $docRefNo        AWB Number assigned from inventory
     * @param  array              $bookingParams   Optional weight/dimension/pincode inputs
     * @param  array|null         $partner         Optional partner settings
     * @param  string|null        $authToken       Optional auth token
     * @return array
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

        // Fetch state map via getStateMaster to resolve StateID for ReceiverState
        $receiverState = 1;

        if (!empty($partner) && !empty($authToken)) {
            $stateMap = $this->getStateMaster($partner, $authToken);
            if (!empty($receiverState) && !empty($stateMap)) {
                $cleanOrderState = strtoupper(trim($receiverState));
                foreach ($stateMap as $stateId => $info) {
                    $stateName = strtoupper(trim($info['StateName'] ?? ''));
                    if ($cleanOrderState === $stateName || stripos($cleanOrderState, $stateName) !== false || stripos($stateName, $cleanOrderState) !== false) {
                        $receiverState = (string)$stateId;
                        break;
                    }
                }
            }
        } else {
            return [
                'success' => false,
                'message' => 'Partner or Auth Token is missing.'.'Failed to fetch state map.',
            ];
        }

        return [
            'DocumentNoRef'   => (string)$docRefNo,
            'OrderNo'         => (string)$order->id,
            'PickupPincode'   => (string)($bookingParams['pickup_pincode'] ?? '412201'),
            'ToPincode'       => (string)($order->pincode ?? $bookingParams['pincode'] ?? ''),
            'CodBooking'      => (string)$isCod,
            'Weight'          => (string)$weightGrams,
            'Length'          => (string)floatval($bookingParams['length'] ?? $order->length ?? 10),
            'Width'           => (string)floatval($bookingParams['width'] ?? $order->width ?? 10),
            'Height'          => (string)floatval($bookingParams['height'] ?? $order->height ?? 10),
            'ValueRs'         => (string)$orderAmt,
            'ReceiverName'    => (string)($order->customer_name),
            'ReceiverAddress' => (string)($order->shipping_address),
            'ReceiverCity'    => (string)($order->city),
            'ReceiverState'   => $receiverState,
            'Area'            => (string)($order->city),
            'ReceiverMobile'  => (string)($order->customer_phone),
            'ReceiverEmail'   => (string)($order->customer_email),
            'Remarks'         => 'Order fulfillment dispatch',
        ];
    }
}
