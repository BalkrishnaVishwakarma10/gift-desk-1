<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\MarutiAwb;
use App\Models\Setting;
use App\Models\Warehouse;
use App\Services\BlueDartService;
use App\Services\ShreeMarutiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

final class CourierSettingsController extends Controller
{
    use \App\Services\Concerns\MakesHttpRequests;

    public function __construct(private readonly BlueDartService $blueDart) {}

    private function getDefaultApis(): array
    {
        return [
            ['id' => '1', 'name' => 'Info API', 'method' => 'GET', 'endpoint' => '/info', 'description' => 'Check the operational status of the courier API server.'],
            ['id' => '2', 'name' => 'Push-Order API', 'method' => 'POST', 'endpoint' => '/push-order', 'description' => 'Push newly created order details to the shipment panel.'],
            ['id' => '3', 'name' => 'Push-Return-Order API', 'method' => 'POST', 'endpoint' => '/push-return-order', 'description' => 'Push details of return orders.'],
            ['id' => '4', 'name' => 'Assign-Courier API', 'method' => 'POST', 'endpoint' => '/assign-courier', 'description' => 'Assign a courier partner to a shipment.'],
            ['id' => '5', 'name' => 'Schedule-Pickup API', 'method' => 'POST', 'endpoint' => '/schedule-pickup', 'description' => 'Schedule a parcel pickup request.'],
            ['id' => '6', 'name' => 'Cancel-Order API', 'method' => 'POST', 'endpoint' => '/cancel-order', 'description' => 'Cancel an existing shipment by order ID.'],
            ['id' => '7', 'name' => 'Auto-Assign Order API', 'method' => 'POST', 'endpoint' => '/auto-assign-order', 'description' => 'Automatically assign the best matching courier.'],
            ['id' => '8', 'name' => 'Get-Order-Detail API', 'method' => 'GET', 'endpoint' => '/get-order-detail', 'description' => 'Fetch details of a specific order.'],
            ['id' => '9', 'name' => 'Rate-Calculator API', 'method' => 'POST', 'endpoint' => '/rate-calculator', 'description' => 'Calculate shipping costs based on weight and destination.'],
            ['id' => '10', 'name' => 'Pincode-Serviceability API', 'method' => 'GET', 'endpoint' => '/pincode-serviceability', 'description' => 'Check if a specific pincode is serviceable.'],
            ['id' => '11', 'name' => 'Get-Return-Reason API', 'method' => 'GET', 'endpoint' => '/get-return-reasons', 'description' => 'Retrieve a list of return reasons.'],
            ['id' => '12', 'name' => 'Get-Order-Label API', 'method' => 'GET', 'endpoint' => '/get-order-label/{awb_number}', 'description' => 'Fetch the shipping label (base64 image) by AWB number.'],
            ['id' => '13', 'name' => 'Track-Order API', 'method' => 'GET', 'endpoint' => '/track-order', 'description' => 'Retrieve live tracking status by AWB number.'],
            ['id' => '14', 'name' => 'Create-Warehouse API', 'method' => 'POST', 'endpoint' => '/create-warehouse', 'description' => 'Create a pickup warehouse location.'],
            ['id' => '15', 'name' => 'Update-Warehouse API', 'method' => 'POST', 'endpoint' => '/order/update-warehouse', 'description' => 'Update warehouse details for a specific order.'],
            ['id' => '16', 'name' => 'Get-Warehouses API', 'method' => 'GET', 'endpoint' => '/get-warehouses', 'description' => 'Retrieve a list of all active warehouses.'],
        ];
    }

    private function getShreeMarutiDefaultApis(): array
    {
        return [
            [
                'id' => '1',
                'name' => 'Login API',
                'method' => 'POST',
                'endpoint' => 'https://bookingapis.innofulfill.com/shipment/clientbooking_v6/login',
                'description' => 'Authenticate client using clientcode and secretkey headers to obtain AuthToken.',
            ],
            [
                'id' => '2',
                'name' => 'Rate Calculator API',
                'method' => 'POST',
                'endpoint' => 'https://bookingapis.innofulfill.com/shipment/clientbooking_v6/ratecalculator',
                'description' => 'Calculate shipping costs based on FromPincode, ToPincode, DocType, and Weight in grams.',
            ],
            [
                'id' => '3',
                'name' => 'Booking API',
                'method' => 'POST',
                'endpoint' => 'https://bookingapis.innofulfill.com/shipment/clientbooking_v6/insertbooking',
                'description' => 'Push single shipment booking using pre-assigned 14-digit docket number as DocumentNoRef (Own-AWB).',
            ],
            [
                'id' => '4',
                'name' => 'Get Shipment Details API',
                'method' => 'POST',
                'endpoint' => 'https://bookingapis.innofulfill.com/shipment/clientbooking_v6/getshipmentdetails',
                'description' => 'Fetch shipment details and AWB tracking numbers against document references by booking date.',
            ],
            [
                'id' => '5',
                'name' => 'Cancel Booking API',
                'method' => 'POST',
                'endpoint' => 'https://bookingapis.innofulfill.com/shipment/clientbooking_v6/cancelbooking',
                'description' => 'Cancel an existing shipment booking in Shree Maruti system by Document Reference.',
            ],
            [
                'id' => '6',
                'name' => 'Tracking API',
                'method' => 'POST',
                'endpoint' => 'https://bookingapis.innofulfill.com/shipment/clientbooking_v6/client_tracking_all',
                'description' => 'Retrieve comprehensive live tracking status, milestone events timeline, and POD details.',
            ],
            [
                'id' => '7',
                'name' => 'State Master API',
                'method' => 'POST',
                'endpoint' => 'https://bookingapis.innofulfill.com/shipment/clientbooking_v6/getstatedata',
                'description' => 'Fetch complete list of state names, state IDs, and zone routing masters.',
            ],
        ];
    }

    private function getPartners(): array
    {
        $json = Setting::getValue('courier_partners', '[]');
        $partners = json_decode($json, true) ?: [];
        $migrated = false;

        $allowedNames = ['Bluedart', 'Shree Maruti', 'Shipmozo'];
        $filtered = [];

        // Seed default partners if database settings are empty
        if (empty($partners)) {
            $partners = [
                [
                    'id' => 'shipmozo-uuid-123',
                    'name' => 'Shipmozo',
                    'is_active' => true,
                    'active_environment' => 'test',
                    'production' => [
                        'api_base_url' => 'https://shipping-api.com/app/api/v1',
                        'public_key' => '',
                        'private_key' => '',
                        'warehouse_id' => '',
                        'client_code' => '',
                        'username' => '',
                        'password' => '',
                    ],
                    'test' => [
                        'api_base_url' => 'https://sandbox.shipping-api.com/app/api/v1',
                        'public_key' => '',
                        'private_key' => '',
                        'warehouse_id' => '',
                        'client_code' => '',
                        'username' => '',
                        'password' => '',
                    ],
                    'apis' => $this->getDefaultApis(),
                ],
                [
                    'id' => 'maruti-uuid-123',
                    'name' => 'Shree Maruti',
                    'is_active' => false,
                    'active_environment' => 'test',
                    'production' => [
                        'api_base_url' => 'https://bookingapis.innofulfill.com/shipment/clientbooking_v6',
                        'token_key' => '',
                        'client_name' => '',
                        'client_code' => '',
                        'client_ref_id' => '',
                        'secret_key_prod' => '',
                        'secret_key_beta' => '',
                        'user_id' => '',
                        'username' => '',
                        'password' => '',
                        'shipment_type' => 'Non Dox',
                        'shipping_mode' => 'Surface',
                        'service_type' => 'Standard',
                        'is_dp' => '0',
                        'warehouse_id' => '',
                        'public_key' => '',
                        'private_key' => '',
                    ],
                    'test' => [
                        'api_base_url' => 'https://bookingapis.innofulfill.com/shipment/clientbookingbeta_v6',
                        'token_key' => '',
                        'client_name' => '',
                        'client_code' => '',
                        'client_ref_id' => '',
                        'secret_key_prod' => '',
                        'secret_key_beta' => '',
                        'user_id' => '',
                        'username' => '',
                        'password' => '',
                        'shipment_type' => 'Non Dox',
                        'shipping_mode' => 'Surface',
                        'service_type' => 'Standard',
                        'is_dp' => '0',
                        'warehouse_id' => '',
                        'public_key' => '',
                        'private_key' => '',
                    ],
                    'apis' => $this->getShreeMarutiDefaultApis(),
                ],

                [
                    'id' => 'bluedart-uuid-123',
                    'name' => 'Bluedart',
                    'is_active' => false,
                    'active_environment' => 'test',
                    'production' => [
                        'api_base_url' => 'https://apigateway.bluedart.com',
                        'public_key' => '', // Client ID
                        'private_key' => '', // Client Secret
                        'client_code' => '', // Customer Code
                        'login_id' => '',
                        'licence_key' => '',
                        'tracking_licence_key' => '',
                        'api_type' => 'S',
                        'warehouse_id' => '',
                        'username' => '',
                        'password' => '',
                        'origin_area' => '',
                        'product_code' => '',
                        'sub_product_code' => '',
                        'pack_type' => '',
                    ],
                    'test' => [
                        'api_base_url' => 'https://apigateway-uat.bluedart.com',
                        'public_key' => '', // Client ID
                        'private_key' => '', // Client Secret
                        'client_code' => '', // Customer Code
                        'login_id' => '',
                        'licence_key' => '',
                        'tracking_licence_key' => '',
                        'api_type' => 'S',
                        'warehouse_id' => '',
                        'username' => '',
                        'password' => '',
                        'origin_area' => '',
                        'product_code' => '',
                        'sub_product_code' => '',
                        'pack_type' => '',
                    ],
                    'apis' => $this->getDefaultApis(),
                ],
            ];
            $this->savePartners($partners);
        }

        foreach ($partners as &$p) {
            $name = $p['name'] ?? '';
            $isAllowed = false;
            foreach ($allowedNames as $allowed) {
                if (stripos($name, $allowed) !== false) {
                    $isAllowed = true;
                    break;
                }
            }
            if (! $isAllowed) {
                $migrated = true;

                continue;
            }

            // Standardize name
            if (stripos($name, 'blue') !== false) {
                $p['name'] = 'Bluedart';
            } elseif (stripos($name, 'maruti') !== false) {
                $p['name'] = 'Shree Maruti';
            } elseif (stripos($name, 'shipmozo') !== false) {
                $p['name'] = 'Shipmozo';
            }

            // Ensure apis list is set and partner-specific
            $isMaruti = (stripos($p['name'] ?? '', 'maruti') !== false || stripos($p['name'] ?? '', 'shree') !== false);
            if (! isset($p['apis'])) {
                $p['apis'] = $isMaruti ? $this->getShreeMarutiDefaultApis() : $this->getDefaultApis();
                $migrated = true;
            } elseif ($isMaruti) {
                // Check if Shree Maruti's API list needs updating to v6 Innofulfill APIs
                $hasV6Apis = false;
                foreach ($p['apis'] as $apiItem) {
                    if (str_contains($apiItem['endpoint'] ?? '', 'innofulfill.com') || str_contains($apiItem['endpoint'] ?? '', 'clientbooking_v6')) {
                        $hasV6Apis = true;
                        break;
                    }
                }
                if (! $hasV6Apis) {
                    $p['apis'] = $this->getShreeMarutiDefaultApis();
                    $migrated = true;
                }
            }

            // Migrate flat configuration to production/test environment storage
            if (! isset($p['production']) || ! isset($p['test'])) {
                $migrated = true;
                $activeEnv = $p['active_environment'] ?? 'production';
                $flatData = [
                    'api_base_url' => $p['api_base_url'] ?? '',
                    'public_key' => $p['public_key'] ?? '',
                    'private_key' => $p['private_key'] ?? '',
                    'client_name' => $p['client_name'] ?? '',
                    'client_code' => $p['client_code'] ?? '',
                    'client_ref_id' => $p['client_ref_id'] ?? '',
                    'secret_key_prod' => $p['secret_key_prod'] ?? '',
                    'secret_key_beta' => $p['secret_key_beta'] ?? '',
                    'user_id' => $p['user_id'] ?? '',
                    'username' => $p['username'] ?? '',
                    'password' => $p['password'] ?? '',
                    'shipment_type' => $p['shipment_type'] ?? 'Non Dox',
                    'shipping_mode' => $p['shipping_mode'] ?? 'Surface',
                    'service_type' => $p['service_type'] ?? 'Standard',
                    'is_dp' => $p['is_dp'] ?? '0',
                    'warehouse_id' => $p['warehouse_id'] ?? '',
                    'login_id' => $p['login_id'] ?? '',
                    'licence_key' => $p['licence_key'] ?? '',
                    'tracking_licence_key' => $p['tracking_licence_key'] ?? '',
                    'api_type' => $p['api_type'] ?? 'S',
                ];

                $prodUrl = $p['api_base_url'] ?? '';
                $testUrl = $p['api_base_url'] ?? '';
                if ($p['name'] === 'Bluedart') {
                    $prodUrl = 'https://apigateway.bluedart.com';
                    $testUrl = 'https://apigateway-uat.bluedart.com';
                } elseif ($p['name'] === 'Shree Maruti') {
                    $prodUrl = 'https://bookingapis.innofulfill.com/shipment/clientbooking_v6';
                    $testUrl = 'https://bookingapis.innofulfill.com/shipment/clientbookingbeta_v6';
                } elseif ($p['name'] === 'Shipmozo') {

                    $prodUrl = 'https://shipping-api.com/app/api/v1';
                    $testUrl = 'https://sandbox.shipping-api.com/app/api/v1';
                }

                $p['active_environment'] = $activeEnv;
                $p['production'] = array_merge($flatData, ['api_base_url' => $prodUrl]);
                $p['test'] = array_merge($flatData, ['api_base_url' => $testUrl]);
            }

            if (stripos($p['name'] ?? '', 'shipmozo') !== false) {
                if (isset($p['production']['api_base_url']) && str_contains($p['production']['api_base_url'], 'api.shipmozo.com')) {
                    $p['production']['api_base_url'] = 'https://shipping-api.com/app/api/v1';
                    $migrated = true;
                }
                if (isset($p['test']['api_base_url']) && str_contains($p['test']['api_base_url'], 'api.shipmozo.com')) {
                    $p['test']['api_base_url'] = 'https://sandbox.shipping-api.com/app/api/v1';
                    $migrated = true;
                }
            }

            if (stripos($p['name'] ?? '', 'maruti') !== false || stripos($p['name'] ?? '', 'shree') !== false) {
                if (! isset($p['production']['fuel_surcharge'])) {
                    $p['production']['fuel_surcharge'] = '0';
                    $migrated = true;
                }
                if (! isset($p['production']['gst_percentage'])) {
                    $p['production']['gst_percentage'] = '18';
                    $migrated = true;
                }
                if (! isset($p['test']['fuel_surcharge'])) {
                    $p['test']['fuel_surcharge'] = '0';
                    $migrated = true;
                }
                if (! isset($p['test']['gst_percentage'])) {
                    $p['test']['gst_percentage'] = '18';
                    $migrated = true;
                }
            }

            $p['logo_path'] = $p['logo_path'] ?? null;
            $filtered[] = $p;
        }

        // Check if any of the three couriers are missing
        $namesInFiltered = array_column($filtered, 'name');
        if (! in_array('Shipmozo', $namesInFiltered)) {
            $filtered[] = [
                'id' => 'shipmozo-uuid-123',
                'name' => 'Shipmozo',
                'is_active' => false,
                'active_environment' => 'test',
                'production' => ['api_base_url' => 'https://shipping-api.com/app/api/v1', 'public_key' => '', 'private_key' => '', 'warehouse_id' => '', 'client_code' => '', 'username' => '', 'password' => ''],
                'test' => ['api_base_url' => 'https://sandbox.shipping-api.com/app/api/v1', 'public_key' => '', 'private_key' => '', 'warehouse_id' => '', 'client_code' => '', 'username' => '', 'password' => ''],
                'apis' => $this->getDefaultApis(),
            ];
            $migrated = true;
        }

        if (! in_array('Shree Maruti', $namesInFiltered)) {
            $filtered[] = [
                'id' => 'maruti-uuid-123',
                'name' => 'Shree Maruti',
                'is_active' => false,
                'active_environment' => 'test',
                'production' => [
                    'api_base_url' => 'https://bookingapis.innofulfill.com/shipment/clientbooking_v6',
                    'token_key' => '',
                    'client_name' => '',
                    'client_code' => '',
                    'client_ref_id' => '',
                    'secret_key_prod' => '',
                    'secret_key_beta' => '',
                    'user_id' => '',
                    'username' => '',
                    'password' => '',
                    'shipment_type' => 'Non Dox',
                    'shipping_mode' => 'Surface',
                    'service_type' => 'Standard',
                    'is_dp' => '0',
                    'warehouse_id' => '',
                    'public_key' => '',
                    'private_key' => '',
                ],
                'test' => [
                    'api_base_url' => 'https://bookingapis.innofulfill.com/shipment/clientbookingbeta_v6',
                    'token_key' => '',
                    'client_name' => '',
                    'client_code' => '',
                    'client_ref_id' => '',
                    'secret_key_prod' => '',
                    'secret_key_beta' => '',
                    'user_id' => '',
                    'username' => '',
                    'password' => '',
                    'shipment_type' => 'Non Dox',
                    'shipping_mode' => 'Surface',
                    'service_type' => 'Standard',
                    'is_dp' => '0',
                    'warehouse_id' => '',
                    'public_key' => '',
                    'private_key' => '',
                ],
                'apis' => $this->getShreeMarutiDefaultApis(),
            ];
            $migrated = true;
        }
        if (! in_array('Bluedart', $namesInFiltered)) {
            $filtered[] = [
                'id' => 'bluedart-uuid-123',
                'name' => 'Bluedart',
                'is_active' => false,
                'active_environment' => 'test',
                'production' => ['api_base_url' => 'https://apigateway.bluedart.com', 'public_key' => '', 'private_key' => '', 'client_code' => '', 'login_id' => '', 'licence_key' => '', 'tracking_licence_key' => '', 'api_type' => 'S', 'warehouse_id' => '', 'username' => '', 'password' => ''],
                'test' => ['api_base_url' => 'https://apigateway-uat.bluedart.com', 'public_key' => '', 'private_key' => '', 'client_code' => '', 'login_id' => '', 'licence_key' => '', 'tracking_licence_key' => '', 'api_type' => 'S', 'warehouse_id' => '', 'username' => '', 'password' => ''],
                'apis' => $this->getDefaultApis(),
            ];
            $migrated = true;
        }

        if ($migrated) {
            $this->savePartners($filtered);
        }

        return $filtered;
    }

    private function savePartners(array $partners): void
    {
        Setting::setValue('courier_partners', json_encode(array_values($partners)), 'courier');
    }

    public function edit(): View
    {
        $totalAwbs = MarutiAwb::count();
        $availableAwbs = MarutiAwb::where('status', 'available')->count();
        $usedAwbs = MarutiAwb::where('status', 'used')->count();
        $cancelledAwbs = MarutiAwb::where('status', 'cancelled')->count();

        return view('courier-settings.edit', [
            'partners' => $this->getPartners(),
            'warehouses' => Warehouse::query()->orderBy('name')->get(),
            'marutiAwbStats' => [
                'total' => $totalAwbs,
                'available' => $availableAwbs,
                'used' => $usedAwbs,
                'cancelled' => $cancelledAwbs,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'api_base_url' => ['required', 'url'],
            'public_key' => ['nullable', 'string'],
            'private_key' => ['nullable', 'string'],
            'client_code' => ['nullable', 'string'],
            'username' => ['nullable', 'string'],
            'password' => ['nullable', 'string'],
            'warehouse_id' => ['nullable', 'string'],
        ]);

        $partners = $this->getPartners();

        $newPartner = [
            'id' => Str::uuid()->toString(),
            'name' => $validated['name'],
            'api_base_url' => rtrim($validated['api_base_url'], '/'),
            'public_key' => $validated['public_key'] ?? '',
            'private_key' => $validated['private_key'] ?? '',
            'client_code' => $validated['client_code'] ?? '',
            'username' => $validated['username'] ?? '',
            'password' => $validated['password'] ?? '',
            'warehouse_id' => $validated['warehouse_id'] ?? '',
            'is_active' => isset($request->is_active),
            'apis' => (stripos($validated['name'], 'maruti') !== false || stripos($validated['name'], 'shree') !== false)
                ? $this->getShreeMarutiDefaultApis()
                : $this->getDefaultApis(),
        ];

        $partners[] = $newPartner;
        $this->savePartners($partners);

        return redirect()->route('courier-settings.edit')->with('status', 'partner-added');
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $validated = $request->validate([
            'logo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp,svg', 'max:2048'],
            'remove_logo' => ['nullable'],
            'active_environment' => ['required', 'string', 'in:production,test'],

            'production' => ['required', 'array'],
            'production.api_base_url' => ['required', 'url'],
            'production.token_key' => ['nullable', 'string'],
            'production.public_key' => ['nullable', 'string'],
            'production.private_key' => ['nullable', 'string'],
            'production.client_name' => ['nullable', 'string'],
            'production.client_code' => ['nullable', 'string'],
            'production.client_ref_id' => ['nullable', 'string'],
            'production.secret_key_prod' => ['nullable', 'string'],
            'production.secret_key_beta' => ['nullable', 'string'],
            'production.user_id' => ['nullable', 'string'],
            'production.username' => ['nullable', 'string'],
            'production.password' => ['nullable', 'string'],
            'production.shipment_type' => ['nullable', 'string'],
            'production.shipping_mode' => ['nullable', 'string'],
            'production.service_type' => ['nullable', 'string'],
            'production.is_dp' => ['nullable', 'string'],
            'production.warehouse_id' => ['nullable', 'string'],
            'production.login_id' => ['nullable', 'string'],
            'production.licence_key' => ['nullable', 'string'],
            'production.tracking_licence_key' => ['nullable', 'string'],
            'production.api_type' => ['nullable', 'string'],
            'production.origin_area' => ['nullable', 'string'],
            'production.product_code' => ['nullable', 'string'],
            'production.sub_product_code' => ['nullable', 'string'],
            'production.pack_type' => ['nullable', 'string'],
            'production.diesel_price' => ['nullable', 'numeric'],
            'production.docket_fee' => ['nullable', 'numeric'],
            'production.volumetric_divisor' => ['nullable', 'numeric'],
            'production.min_weight' => ['nullable', 'numeric'],
            'production.min_base_freight' => ['nullable', 'numeric'],
            'production.ras_rate' => ['nullable', 'numeric'],
            'production.rvp_fee' => ['nullable', 'numeric'],
            'production.zone1_rate' => ['nullable', 'numeric'],
            'production.zone2_rate' => ['nullable', 'numeric'],
            'production.zone3_rate' => ['nullable', 'numeric'],
            'production.zone4_rate' => ['nullable', 'numeric'],
            'production.zone5_rate' => ['nullable', 'numeric'],
            'production.fuel_surcharge' => ['nullable', 'numeric'],
            'production.gst_percentage' => ['nullable', 'numeric'],

            'test' => ['required', 'array'],
            'test.api_base_url' => ['required', 'url'],
            'test.token_key' => ['nullable', 'string'],
            'test.public_key' => ['nullable', 'string'],
            'test.private_key' => ['nullable', 'string'],
            'test.client_name' => ['nullable', 'string'],
            'test.client_code' => ['nullable', 'string'],
            'test.client_ref_id' => ['nullable', 'string'],
            'test.secret_key_prod' => ['nullable', 'string'],
            'test.secret_key_beta' => ['nullable', 'string'],
            'test.user_id' => ['nullable', 'string'],
            'test.username' => ['nullable', 'string'],
            'test.password' => ['nullable', 'string'],
            'test.shipment_type' => ['nullable', 'string'],
            'test.shipping_mode' => ['nullable', 'string'],
            'test.service_type' => ['nullable', 'string'],
            'test.is_dp' => ['nullable', 'string'],
            'test.warehouse_id' => ['nullable', 'string'],
            'test.login_id' => ['nullable', 'string'],
            'test.licence_key' => ['nullable', 'string'],
            'test.tracking_licence_key' => ['nullable', 'string'],
            'test.api_type' => ['nullable', 'string'],
            'test.origin_area' => ['nullable', 'string'],
            'test.product_code' => ['nullable', 'string'],
            'test.sub_product_code' => ['nullable', 'string'],
            'test.pack_type' => ['nullable', 'string'],
            'test.diesel_price' => ['nullable', 'numeric'],
            'test.docket_fee' => ['nullable', 'numeric'],
            'test.volumetric_divisor' => ['nullable', 'numeric'],
            'test.min_weight' => ['nullable', 'numeric'],
            'test.min_base_freight' => ['nullable', 'numeric'],
            'test.ras_rate' => ['nullable', 'numeric'],
            'test.rvp_fee' => ['nullable', 'numeric'],
            'test.zone1_rate' => ['nullable', 'numeric'],
            'test.zone2_rate' => ['nullable', 'numeric'],
            'test.zone3_rate' => ['nullable', 'numeric'],
            'test.zone4_rate' => ['nullable', 'numeric'],
            'test.zone5_rate' => ['nullable', 'numeric'],
            'test.fuel_surcharge' => ['nullable', 'numeric'],
            'test.gst_percentage' => ['nullable', 'numeric'],
        ]);

        $partners = $this->getPartners();
        $found = false;
        $isActive = $request->has('is_active');

        foreach ($partners as &$p) {
            if ($p['id'] === $id) {
                $p['is_active'] = $isActive;
                $p['active_environment'] = $validated['active_environment'];

                // Handle logo upload or removal
                if ($request->hasFile('logo')) {
                    $file = $request->file('logo');
                    $filename = 'logo_' . Str::slug($p['name']) . '_' . time() . '.' . $file->getClientOriginalExtension();

                    $storedRelPath = $file->storeAs('courier-logos', $filename, 'public');

                    $publicDestDir = public_path('storage/courier-logos');
                    if (! file_exists($publicDestDir)) {
                        @mkdir($publicDestDir, 0755, true);
                    }
                    @copy($file->getRealPath(), $publicDestDir . '/' . $filename);

                    if (! empty($p['logo_path'])) {
                        Storage::disk('public')->delete($p['logo_path']);
                        $oldPublic = public_path('storage/' . $p['logo_path']);
                        if (file_exists($oldPublic)) {
                            @unlink($oldPublic);
                        }
                    }

                    $p['logo_path'] = $storedRelPath;
                } elseif ($request->filled('remove_logo') && ($request->input('remove_logo') == '1' || $request->input('remove_logo') === 'true')) {
                    if (! empty($p['logo_path'])) {
                        Storage::disk('public')->delete($p['logo_path']);
                        $oldPublic = public_path('storage/' . $p['logo_path']);
                        if (file_exists($oldPublic)) {
                            @unlink($oldPublic);
                        }
                    }
                    $p['logo_path'] = null;
                }

                $p['production'] = $validated['production'];
                $p['production']['api_base_url'] = rtrim($validated['production']['api_base_url'], '/');

                $p['test'] = $validated['test'];
                $p['test']['api_base_url'] = rtrim($validated['test']['api_base_url'], '/');

                $found = true;
            }
        }

        /*
        if ($found && $isActive) {
            foreach ($partners as &$p) {
                if ($p['id'] !== $id) {
                    $p['is_active'] = false;
                }
            }
        }
        */

        $this->savePartners($partners);

        return redirect()->route('courier-settings.edit')->with('status', 'partner-updated');
    }

    public function destroy(string $id): RedirectResponse
    {
        $partners = $this->getPartners();
        $partners = array_filter($partners, fn ($p) => $p['id'] !== $id);
        $this->savePartners($partners);

        return redirect()->route('courier-settings.edit')->with('status', 'partner-deleted');
    }

    public function toggleActive(string $id): RedirectResponse
    {
        $partners = $this->getPartners();
        foreach ($partners as &$p) {
            if ($p['id'] === $id) {
                $p['is_active'] = ! $p['is_active'];
            }
        }
        $this->savePartners($partners);

        return redirect()->route('courier-settings.edit')->with('status', 'partner-status-toggled');
    }

    public function addApi(Request $request, string $partnerId): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'method' => ['required', 'string', 'in:GET,POST,PUT,DELETE,PATCH'],
            'endpoint' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        $partners = $this->getPartners();
        foreach ($partners as &$p) {
            if ($p['id'] === $partnerId) {
                $p['apis'][] = [
                    'id' => Str::uuid()->toString(),
                    'name' => $validated['name'],
                    'method' => $validated['method'],
                    'endpoint' => $validated['endpoint'],
                    'description' => $validated['description'] ?? '',
                ];
            }
        }
        $this->savePartners($partners);

        return redirect()->route('courier-settings.edit')
            ->with('status', 'api-added')
            ->with('open_api_modal_partner_id', $partnerId);
    }

    public function deleteApi(string $partnerId, string $apiId): RedirectResponse
    {
        $partners = $this->getPartners();
        foreach ($partners as &$p) {
            if ($p['id'] === $partnerId) {
                $p['apis'] = array_filter($p['apis'], fn ($api) => $api['id'] !== $apiId);
            }
        }
        $this->savePartners($partners);

        return redirect()->route('courier-settings.edit')
            ->with('status', 'api-deleted')
            ->with('open_api_modal_partner_id', $partnerId);
    }

    public function testConnection(Request $request): JsonResponse
    {
        $partnerName = strtolower(trim($request->input('name', '')));
        $isBlueDart = ($partnerName === 'bluedart' || str_contains($partnerName, 'blue'));

        $validated = $request->validate([
            'api_base_url' => [$isBlueDart ? 'nullable' : 'required', 'nullable', 'url'],
            'public_key' => ['nullable', 'string'],
            'private_key' => ['nullable', 'string'],
            'client_code' => ['nullable', 'string'],
            'username' => ['nullable', 'string'],
            'password' => ['nullable', 'string'],
            'secret_key_prod' => ['nullable', 'string'],
            'secret_key_beta' => ['nullable', 'string'],
            'active_environment' => ['nullable', 'string'],
        ]);

        // Auto-resolve Blue Dart base URL if not provided (hidden field may be missing)
        if ($isBlueDart && empty($validated['api_base_url'])) {
            $validated['api_base_url'] = 'https://apigateway-uat.bluedart.com';
        }

        $baseUrl = $validated['api_base_url'] ?? '';

        // Check if this is Shree Maruti
        if (stripos($baseUrl, 'innofulfill.com') !== false || stripos($baseUrl, 'sevasetu.in') !== false || stripos($request->input('name', ''), 'maruti') !== false) {
            $activeEnv = $request->input('active_environment', 'test');

            $clientCode = $request->input('client_code')
                ?: ($request->input("{$activeEnv}.client_code")
                ?: ($request->input('test.client_code')
                ?: ($request->input('production.client_code')
                ?: $request->input('public_key'))));

            $secretKey = $request->input('secret_key_beta')
                ?: ($request->input('secret_key_prod')
                ?: ($request->input("{$activeEnv}.secret_key_beta")
                ?: ($request->input("{$activeEnv}.secret_key_prod")
                ?: ($request->input('test.secret_key_beta')
                ?: ($request->input('production.secret_key_prod')
                ?: $request->input('private_key'))))));

            $username = $request->input('username')
                ?: ($request->input("{$activeEnv}.username")
                ?: ($request->input('test.username')
                ?: ($request->input('production.username') ?: '')));

            $password = $request->input('password')
                ?: ($request->input("{$activeEnv}.password")
                ?: ($request->input('test.password')
                ?: ($request->input('production.password') ?: '')));

            $tokenKey = $request->input('token_key')
                ?: ($request->input("{$activeEnv}.token_key")
                ?: ($request->input('test.token_key')
                ?: ($request->input('production.token_key')
                ?: ($request->input('growdesk_token_key')
                ?: $request->input("{$activeEnv}.growdesk_token_key")))));

            $partnerConfig = [
                'active_environment' => $activeEnv,
                'token_key' => $tokenKey,
                $activeEnv => [
                    'api_base_url' => $baseUrl,
                    'client_code' => $clientCode,
                    'token_key' => $tokenKey,
                    'secret_key_beta' => $secretKey,
                    'secret_key_prod' => $secretKey,
                    'username' => $username,
                    'password' => $password,
                ],
            ];

            $marutiService = resolve(ShreeMarutiService::class);
            $authRes = $marutiService->authenticate($partnerConfig, forceRefresh: true);

            if ($authRes['success']) {
                return response()->json([
                    'success' => true,
                    'message' => 'Shree Maruti Login Connection successful! '.($authRes['message'] ?? 'Token generated successfully.'),
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Shree Maruti Authentication Failed: '.($authRes['message'] ?? 'Invalid parameters or credentials.'),
            ]);
        }

        // Check if this is Blue Dart (by name or by base URL domain)
        if ($isBlueDart || stripos($baseUrl, 'bluedart.com') !== false) {
            $clientId = $validated['public_key'] ?? '';
            $clientSecret = $validated['private_key'] ?? '';

            if (empty($clientId)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Blue Dart: API Key (Client ID) is required to generate token.',
                ]);
            }
            if (empty($clientSecret)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Blue Dart: API Secret (Client Secret) is required to generate token.',
                ]);
            }

            // Build a minimal partner array and delegate to BlueDartService
            $partnerForTest = array_merge($validated, [
                'id' => $validated['id'] ?? 'test',
                'active_environment' => $validated['active_environment'] ?? $request->input('active_environment') ?? 'test',
            ]);

            $token = $this->blueDart->getToken($partnerForTest);
            Log::info('Blue Dart connection test: token generation finished.', [
                'token' => $token,
            ]);

            if ($token) {
                return response()->json([
                    'success' => true,
                    'token' => $token,
                    'message' => 'Blue Dart JWT Token generated successfully! Token is valid for 24 hours.',
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Blue Dart: Could not connect to either UAT or Production endpoint. Please verify Client ID and Client Secret.',
            ]);
        }

        // Default Info API check (Shipmozo / generic)
        if (str_contains($baseUrl, 'api.shipmozo.com')) {
            $baseUrl = 'https://shipping-api.com/app/api/v1';
        }
        $url = rtrim($baseUrl, '/').'/info';

        try {
            $response = $this->httpClient()
                ->withOptions(['curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4]])
                ->withHeaders([
                    'public-key' => $validated['public_key'] ?? '',
                    'private-key' => $validated['private_key'] ?? '',
                ])->timeout(15)->get($url);

            if ($response->successful()) {
                $data = $response->json();
                if (isset($data['result']) && $data['result'] == '1') {
                    return response()->json([
                        'success' => true,
                        'message' => 'Connection successful! '.($data['message'] ?? '').' Info: '.($data['data']['Info'] ?? ''),
                    ]);
                }

                return response()->json([
                    'success' => false,
                    'message' => 'API returned failure: '.($data['message'] ?? 'Unknown error'),
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'API server returned status code '.$response->status(),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Connection failed: '.$e->getMessage(),
            ]);
        }
    }

    public function uploadMarutiAwbs(Request $request): RedirectResponse
    {
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:10240'],
        ]);

        $file = $request->file('csv_file');
        $path = $file->getRealPath();

        $handle = fopen($path, 'r');
        if (! $handle) {
            return back()->with('error', 'Failed to open uploaded CSV file.');
        }

        $header = fgetcsv($handle);
        $awbIndex = 0;

        if ($header) {
            foreach ($header as $idx => $colName) {
                $cleanName = strtolower(trim($colName));
                if (in_array($cleanName, ['awb', 'awb number', 'awb_number', 'awbno', 'tracking', 'tracking_number', 'trackingno', 'consignment', 'waybillno', 'waybill_number'], true)) {
                    $awbIndex = $idx;
                    break;
                }
            }
        }

        $awbsToInsert = [];
        $now = now();

        while (($row = fgetcsv($handle)) !== false) {
            if (! isset($row[$awbIndex])) {
                continue;
            }
            $val = trim($row[$awbIndex]);
            if (empty($val) || in_array(strtolower($val), ['awb', 'awb number', 'tracking', 'tracking_number'], true)) {
                continue;
            }
            $awbsToInsert[] = $val;
        }

        fclose($handle);

        $awbsToInsert = array_unique($awbsToInsert);

        if (empty($awbsToInsert)) {
            return back()->with('error', 'No valid AWB numbers found in the uploaded file.');
        }

        // Per requirement: "Uploading a new sheet replaces all existing Maruti AWBs."
        MarutiAwb::where('status', 'available')->delete();

        $rows = [];
        foreach ($awbsToInsert as $awbNum) {
            $rows[] = [
                'awb_number' => $awbNum,
                'status' => 'available',
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            MarutiAwb::insertOrIgnore($chunk);
        }

        $insertedCount = count($rows);

        return back()->with('status', "Successfully uploaded {$insertedCount} Maruti AWB numbers into inventory.")->with('tab', 'awb-inventory');
    }

    public function downloadSampleMarutiAwbCsv()
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="maruti_awb_sample.csv"',
        ];

        $callback = function () {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['AWB Number']);
            fputcsv($file, ['SMAWB100001']);
            fputcsv($file, ['SMAWB100002']);
            fputcsv($file, ['SMAWB100003']);
            fputcsv($file, ['SMAWB100004']);
            fputcsv($file, ['SMAWB100005']);
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportMarutiAwbs()
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="maruti_awb_inventory.csv"',
        ];

        $callback = function () {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['AWB Number', 'Status', 'Order Number', 'Assigned At', 'Created At']);

            MarutiAwb::with('order')->chunk(1000, function ($items) use ($file) {
                foreach ($items as $item) {
                    fputcsv($file, [
                        $item->awb_number,
                        $item->status,
                        $item->order ? $item->order->order_number : '',
                        $item->assigned_at ? $item->assigned_at->toDateTimeString() : '',
                        $item->created_at ? $item->created_at->toDateTimeString() : '',
                    ]);
                }
            });

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
