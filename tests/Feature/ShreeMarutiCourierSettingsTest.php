<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\MarutiAwb;
use App\Models\Order;
use App\Models\Project;
use App\Models\Setting;
use App\Models\User;
use App\Services\ShreeMarutiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class ShreeMarutiCourierSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_initializes_the_three_couriers_including_shree_maruti(): void
    {
        $user = User::query()->create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->actingAs($user)->get(route('courier-settings.edit'));
        $response->assertStatus(200);

        $json = Setting::getValue('courier_partners', '[]');
        $partners = json_decode($json, true);

        // We must have 3 partners: Shipmozo, Shree Maruti, Bluedart
        $this->assertCount(3, $partners);
        $names = array_column($partners, 'name');
        $this->assertContains('Shipmozo', $names);
        $this->assertContains('Shree Maruti', $names);
        $this->assertContains('Bluedart', $names);
    }

    public function test_it_allows_updating_shree_maruti_courier_partner_fields(): void
    {
        $user = User::query()->create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => Hash::make('password123'),
        ]);

        $this->actingAs($user)->get(route('courier-settings.edit'));

        $json = Setting::getValue('courier_partners', '[]');
        $partners = json_decode($json, true);
        $maruti = collect($partners)->firstWhere('name', 'Shree Maruti');

        $response = $this->actingAs($user)->put(route('courier-settings.update', $maruti['id']), [
            'active_environment' => 'production',
            'is_active' => '1',
            'production' => [
                'api_base_url' => 'https://bookingapis.innofulfill.com/shipment/clientbooking_v6',
                'client_name' => 'Plantsguru',
                'client_code' => 'SMC54321',
                'client_ref_id' => 'SMC54321',
                'secret_key_prod' => 'prod_secret_key_123',
                'secret_key_beta' => '',
                'user_id' => '12345',
                'username' => 'new_username',
                'password' => 'new_password',
                'shipment_type' => 'Non Dox',
                'shipping_mode' => 'Surface',
                'service_type' => 'Standard',
                'is_dp' => '1',
                'warehouse_id' => '2002',
            ],
            'test' => [
                'api_base_url' => 'https://bookingapis.innofulfill.com/shipment/clientbookingbeta_v6',
                'client_name' => 'Plantsguru Test',
                'client_code' => 'SMC54321_TEST',
                'client_ref_id' => 'SMC54321_TEST',
                'secret_key_prod' => '',
                'secret_key_beta' => 'beta_secret_key_123',
                'user_id' => '12345',
                'username' => 'test_username',
                'password' => 'test_password',
                'shipment_type' => 'Non Dox',
                'shipping_mode' => 'Surface',
                'service_type' => 'Standard',
                'is_dp' => '1',
                'warehouse_id' => '2002',
            ],
        ]);

        $response->assertRedirect(route('courier-settings.edit'));
        $response->assertSessionHas('status', 'partner-updated');

        $json = Setting::getValue('courier_partners', '[]');
        $partners = json_decode($json, true);
        $updatedMaruti = collect($partners)->firstWhere('name', 'Shree Maruti');

        $this->assertEquals('production', $updatedMaruti['active_environment']);
        $this->assertTrue($updatedMaruti['is_active']);
        $this->assertEquals('SMC54321', $updatedMaruti['production']['client_code']);
        $this->assertEquals('prod_secret_key_123', $updatedMaruti['production']['secret_key_prod']);
    }

    public function test_shree_maruti_service_authentication_and_booking_v6(): void
    {
        Http::fake([
            'https://growdesk.plantsguru.com/shipments/api/integrations/maruti/token/*' => Http::response([
                'token' => 'fake_auth_token_999',
                'expires_at' => date('Y-m-d H:i:s', time() + 86400),
                'courier' => 'shree_maruti_v6',
            ], 200),
            '*/insertbooking' => Http::response([
                'success' => '1',
                'message' => 'Booking inserted successfully.',
                'data' => [
                    [
                        'TrackingNo' => 'SMCS99887766',
                        'DocumentNoRef' => 'SMCS99887766',
                    ],
                ],
            ], 200),
        ]);

        $service = new ShreeMarutiService;
        $partner = [
            'active_environment' => 'test',
            'test' => [
                'api_base_url' => 'https://bookingapis.innofulfill.com/shipment/clientbookingbeta_v6',
                'client_code' => 'TEST_CLIENT',
                'token_key' => 'TEST_TOKEN_KEY',
                'secret_key_beta' => 'TEST_SECRET',
                'is_dp' => '1',
            ],
        ];

        // Test Authentication via Growdesk
        $auth = $service->authenticate($partner);
        $this->assertTrue($auth['success']);
        $this->assertEquals('fake_auth_token_999', $auth['token']);

        // Create Maruti AWB in Inventory
        MarutiAwb::query()->create([
            'awb_number' => 'SMCS99887766',
            'status' => 'available',
        ]);

        // Create Project for Order
        $project = Project::query()->create([
            'name' => 'Test Plant Project',
            'client_name' => 'Test Client',
            'code' => 'PRJ-999',
            'po_number' => 'PO-999',
            'po_date' => now(),
            'project_amount' => 15000,
            'status' => 'active',
        ]);

        // Test Waybill Generation
        $order = Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-999',
            'order_date' => now(),
            'customer_name' => 'Jane Customer',
            'customer_phone' => '9876543210',
            'customer_email' => 'jane@example.com',
            'shipping_full_name' => 'Jane Customer',
            'shipping_address_line1' => '123 Green Street',
            'shipping_city' => 'Mumbai',
            'shipping_state' => 'Maharashtra',
            'shipping_pincode' => '400001',
            'amount' => 1500,
            'payment_method' => 'Prepaid',
            'status' => 'processing',
        ]);

        $res = $service->generateWaybill($order, $partner);
        $this->assertTrue($res['success']);
        $this->assertEquals('SMCS99887766', $res['awb_number']);
        $this->assertEquals('https://tracking.shreemaruti.com/', $res['tracking_url']);

        $order->refresh();
        $this->assertEquals('SMCS99887766', $order->awb_number);
        $this->assertEquals('Shree Maruti', $order->courier_name);
        $this->assertEquals('booked', $order->shipment_status);
    }

    public function test_shree_maruti_calculate_rate_v6(): void
    {
        Http::fake([
            'https://growdesk.plantsguru.com/shipments/api/integrations/maruti/token/*' => Http::response([
                'token' => 'fake_auth_token_999',
                'expires_at' => date('Y-m-d H:i:s', time() + 86400),
                'courier' => 'shree_maruti_v6',
            ], 200),
            '*/ratecalculator' => Http::response([
                'success' => '1',
                'message' => 'Rate calculated successfully',
                'data' => [
                    'Amount' => 120.50,
                    'Freight' => 100.00,
                    'Fuel' => 10.00,
                    'Docket' => 10.50,
                    'Total' => 120.50,
                ],
            ], 200),
        ]);

        $service = new ShreeMarutiService;
        $partner = [
            'active_environment' => 'test',
            'test' => [
                'api_base_url' => 'https://bookingapis.innofulfill.com/shipment/clientbookingbeta_v6',
                'client_code' => 'TEST_CLIENT',
                'token_key' => 'TEST_TOKEN_KEY',
                'client_ref_id' => 'TEST_CLIENT',
                'secret_key_beta' => 'TEST_SECRET',
                'is_dp' => '1',
            ],
        ];

        $rateRes = $service->calculateRate($partner, '400001', '110001', 500, 2);
        $this->assertTrue($rateRes['success']);
        $this->assertEquals(120.50, $rateRes['total']);
        $this->assertEquals(120.50, $rateRes['rate']);
    }

    public function test_shree_maruti_generate_label_v6(): void
    {
        Http::fake([
            'https://growdesk.plantsguru.com/shipments/api/integrations/maruti/token/*' => Http::response([
                'token' => 'fake_auth_token_999',
                'expires_at' => date('Y-m-d H:i:s', time() + 86400),
                'courier' => 'shree_maruti_v6',
            ], 200),
            '*/generate_label' => Http::response([
                'success' => '1',
                'message' => 'Label generated',
                'data' => [
                    'label' => 'JVBERi0xLjQKJcTl8uXr...', // mock base64 PDF
                ],
            ], 200),
        ]);

        $service = new ShreeMarutiService;
        $partner = [
            'active_environment' => 'test',
            'test' => [
                'api_base_url' => 'https://bookingapis.innofulfill.com/shipment/clientbookingbeta_v6',
                'client_code' => 'TEST_CLIENT',
                'token_key' => 'TEST_TOKEN_KEY',
                'secret_key_beta' => 'TEST_SECRET',
            ],
        ];

        $labelRes = $service->generateLabel($partner, 'SMCS99887766', '4x6');
        $this->assertTrue($labelRes['success']);
        $this->assertEquals('JVBERi0xLjQKJcTl8uXr...', $labelRes['pdf_base64']);
    }

    public function test_shree_maruti_track_shipment_all_v6(): void
    {
        Http::fake([
            '*/client_tracking_all' => Http::response([
                'success' => '1',
                'message' => 'Tracking data fetched',
                'data' => [
                    'latest' => [
                        'status' => 'Delivered',
                        'statusCode' => 'DELIVERED',
                        'status_date' => '2026-09-04 12:00:00',
                        'location' => 'Mumbai Hub',
                        'status_remark' => 'Delivered to recipient',
                    ],
                    'statuses' => [
                        [
                            'status' => 'Order Confirmed',
                            'statusCode' => 'ORDER_CONFIRMED',
                            'status_date' => '2026-09-01 10:00:00',
                            'location' => 'Warehouse',
                        ],
                        [
                            'status' => 'Delivered',
                            'statusCode' => 'DELIVERED',
                            'status_date' => '2026-09-04 12:00:00',
                            'location' => 'Mumbai Hub',
                        ],
                    ],
                    'pod' => [
                        [
                            'receiver_name' => 'Jane Doe',
                            'relation' => 'Self',
                        ],
                    ],
                ],
            ], 200),
        ]);

        $service = new ShreeMarutiService;
        $partner = [
            'active_environment' => 'test',
            'test' => [
                'api_base_url' => 'https://bookingapis.innofulfill.com/shipment/clientbookingbeta_v6',
                'client_code' => 'TEST_CLIENT',
            ],
        ];

        $trackRes = $service->trackShipmentAll($partner, 'fake_token', 'SMCS99887766');
        $this->assertTrue($trackRes['success']);
        $this->assertEquals('Delivered', $trackRes['status']);
        $this->assertEquals('DELIVERED', $trackRes['statusCode']);
        $this->assertCount(2, $trackRes['parsed']['events']);
    }

    public function test_it_assigns_awb_from_inventory_if_available(): void
    {
        MarutiAwb::query()->create([
            'awb_number' => 'AWB-INV-12345',
            'status' => 'available',
        ]);

        Http::fake([
            'https://growdesk.plantsguru.com/shipments/api/integrations/maruti/token/*' => Http::response([
                'token' => 'fake_auth_token_999',
                'expires_at' => date('Y-m-d H:i:s', time() + 86400),
                'courier' => 'shree_maruti_v6',
            ], 200),
            '*/insertbooking' => Http::response([
                'success' => '1',
                'message' => 'Data successfully added.',
                'data' => [['TrackingNo' => 'AWB-INV-12345', 'DocumentNoRef' => 'AWB-INV-12345']],
            ], 200),
        ]);

        $service = new ShreeMarutiService;
        $partner = [
            'active_environment' => 'test',
            'client_code' => 'CLIENT123',
            'test' => [
                'api_base_url' => 'https://bookingapis.innofulfill.com/shipment/clientbookingbeta_v6',
                'token_key' => 'TEST_TOKEN_KEY',
                'secret_key_beta' => 'secret_123',
            ],
        ];

        $project = Project::query()->create([
            'name' => 'Test Plant Project',
            'client_name' => 'Test Client',
            'code' => 'PRJ-888',
            'po_number' => 'PO-888',
            'po_date' => now(),
            'project_amount' => 10000,
            'status' => 'active',
        ]);

        $order = Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-888',
            'order_date' => now(),
            'customer_name' => 'John Doe',
            'customer_phone' => '9876543210',
            'customer_email' => 'john@example.com',
            'shipping_full_name' => 'John Doe',
            'shipping_address_line1' => '123 Green Street',
            'shipping_city' => 'Mumbai',
            'shipping_state' => 'Maharashtra',
            'shipping_pincode' => '400001',
            'amount' => 1500,
            'payment_method' => 'Prepaid',
            'status' => 'processing',
        ]);

        $res = $service->generateWaybill($order, $partner);

        $this->assertTrue($res['success']);
        $this->assertEquals('AWB-INV-12345', $res['awb_number']);

        $awbInDb = MarutiAwb::where('awb_number', 'AWB-INV-12345')->first();
        $this->assertEquals('used', $awbInDb->status);
        $this->assertEquals($order->id, $awbInDb->order_id);
        $this->assertNotNull($awbInDb->assigned_at);
    }

    public function test_it_gets_and_maps_state_master_response(): void
    {
        Http::fake([
            '*/getstatedata' => Http::response([
                'success' => '1',
                'message' => 'Detail successfully fetched.',
                'data' => [
                    'state_data' => [
                        [
                            'StateID' => 35,
                            'StateName' => 'ANDAMAN AND NICOBAR',
                            'ZoneName' => 'SOUTH2',
                        ],
                        [
                            'StateID' => 27,
                            'StateName' => 'MAHARASHTRA',
                            'ZoneName' => 'WEST1',
                        ],
                    ],
                ],
            ], 200),
        ]);

        $service = new ShreeMarutiService;
        $partner = [
            'active_environment' => 'production',
            'production' => [
                'api_base_url' => 'https://bookingapis.innofulfill.com/shipment/clientbooking_v6',
                'client_code' => 'TESTCODE',
            ],
        ];

        $map = $service->getStateMaster($partner, 'fake_token');

        $this->assertIsArray($map);
        $this->assertArrayHasKey(35, $map);
        $this->assertArrayHasKey(27, $map);
        $this->assertEquals([
            'StateName' => 'ANDAMAN AND NICOBAR',
            'ZoneName' => 'SOUTH2',
        ], $map[35]);
        $this->assertEquals([
            'StateName' => 'MAHARASHTRA',
            'ZoneName' => 'WEST1',
        ], $map[27]);
    }

    public function test_shree_maruti_has_dedicated_v6_api_list(): void
    {
        $user = User::query()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => Hash::make('password123'),
        ]);

        $this->actingAs($user)->get(route('courier-settings.edit'));

        $json = Setting::getValue('courier_partners', '[]');
        $partners = json_decode($json, true);
        $maruti = collect($partners)->firstWhere('name', 'Shree Maruti');

        $this->assertNotNull($maruti);
        $this->assertArrayHasKey('apis', $maruti);
        $apis = $maruti['apis'];
        $this->assertCount(7, $apis);

        $endpoints = array_column($apis, 'endpoint');
        $this->assertContains('https://bookingapis.innofulfill.com/shipment/clientbooking_v6/login', $endpoints);
        $this->assertContains('https://bookingapis.innofulfill.com/shipment/clientbooking_v6/ratecalculator', $endpoints);
        $this->assertContains('https://bookingapis.innofulfill.com/shipment/clientbooking_v6/insertbooking', $endpoints);
        $this->assertContains('https://bookingapis.innofulfill.com/shipment/clientbooking_v6/getshipmentdetails', $endpoints);
        $this->assertContains('https://bookingapis.innofulfill.com/shipment/clientbooking_v6/cancelbooking', $endpoints);
        $this->assertContains('https://bookingapis.innofulfill.com/shipment/clientbooking_v6/client_tracking_all', $endpoints);
        $this->assertContains('https://bookingapis.innofulfill.com/shipment/clientbooking_v6/getstatedata', $endpoints);
    }

    public function test_shree_maruti_auto_skips_already_existing_awb_and_uses_next_available(): void
    {
        // 1. Create two AWBs in inventory: first one is already known to Maruti API, second is fresh
        $awb1 = MarutiAwb::query()->create([
            'awb_number' => 'DUPLICATE-AWB-111',
            'status' => 'available',
        ]);
        $awb2 = MarutiAwb::query()->create([
            'awb_number' => 'FRESH-AWB-222',
            'status' => 'available',
        ]);

        $callCount = 0;
        Http::fake([
            'https://growdesk.plantsguru.com/shipments/api/integrations/maruti/token/*' => Http::response([
                'token' => 'fake_token_123',
                'expires_at' => date('Y-m-d H:i:s', time() + 86400),
                'courier' => 'shree_maruti_v6',
            ], 200),
            '*/insertbooking' => function ($request) use (&$callCount) {
                $callCount++;
                $data = $request->data();
                $docRef = $data['Data'][0]['data']['DocumentNoRef'] ?? '';

                if ($docRef === 'DUPLICATE-AWB-111') {
                    // Simulate Shree Maruti error when AWB reference already exists
                    return Http::response([
                        'success' => '0',
                        'message' => 'Booking with reference number DUPLICATE-AWB-111 already exist.',
                        'data' => [
                            [
                                'success' => '0',
                                'message' => 'Booking with reference number DUPLICATE-AWB-111 already exist.',
                            ],
                        ],
                    ], 200);
                }

                // Second AWB succeeds
                return Http::response([
                    'success' => '1',
                    'message' => 'Data successfully added.',
                    'data' => [
                        [
                            'success' => '1',
                            'message' => 'Data successfully added.',
                            'BookingNo' => 'BK-99999',
                        ],
                    ],
                ], 200);
            },
        ]);

        $project = Project::query()->create([
            'name' => 'Test Project',
            'code' => 'TP1',
            'client_name' => 'Self',
        ]);

        $order = Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-SKIP-TEST',
            'order_date' => now(),
            'customer_name' => 'Test User',
            'customer_phone' => '9876543210',
            'shipping_full_name' => 'Test User',
            'shipping_address_line1' => 'Street 1',
            'shipping_city' => 'Mumbai',
            'shipping_state' => 'Maharashtra',
            'shipping_pincode' => '400001',
            'amount' => 500,
            'payment_method' => 'Prepaid',
            'status' => 'processing',
        ]);

        $service = new ShreeMarutiService;
        $partner = [
            'active_environment' => 'test',
            'test' => [
                'api_base_url' => 'https://bookingapis.innofulfill.com/shipment/clientbookingbeta_v6',
                'client_code' => 'TEST_CLIENT',
                'token_key' => 'TEST_TOKEN_KEY',
                'secret_key_beta' => 'TEST_SECRET',
            ],
        ];

        $res = $service->generateWaybill($order, $partner);

        $this->assertTrue($res['success']);
        $this->assertEquals('FRESH-AWB-222', $res['awb_number']);
        $this->assertEquals(2, $callCount);

        // AWB1 should have been marked cancelled so it is never picked again
        $awb1->refresh();
        $this->assertEquals('cancelled', $awb1->status);

        // AWB2 should be marked used
        $awb2->refresh();
        $this->assertEquals('used', $awb2->status);
        $this->assertEquals($order->id, $awb2->order_id);

        $order->refresh();
        $this->assertEquals('FRESH-AWB-222', $order->awb_number);
        $this->assertEquals('booked', $order->shipment_status);
    }

    public function test_shree_maruti_rebooking_after_cancellation_assigns_new_awb(): void
    {
        $awb1 = MarutiAwb::query()->create([
            'awb_number' => 'MARUTI-INITIAL-111',
            'status' => 'available',
        ]);
        $awb2 = MarutiAwb::query()->create([
            'awb_number' => 'MARUTI-REBOOK-222',
            'status' => 'available',
        ]);

        $project = Project::query()->create([
            'name' => 'Test Plant Project',
            'code' => 'TP2',
            'client_name' => 'Self',
        ]);

        $order = Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-REBOOK-123',
            'order_date' => now(),
            'customer_name' => 'Client One',
            'customer_phone' => '9876543210',
            'shipping_full_name' => 'Client One',
            'shipping_address_line1' => 'Street 2',
            'shipping_city' => 'Mumbai',
            'shipping_state' => 'Maharashtra',
            'shipping_pincode' => '400001',
            'amount' => 600,
            'payment_method' => 'Prepaid',
            'status' => 'processing',
        ]);

        $service = new ShreeMarutiService;
        $partner = [
            'active_environment' => 'test',
            'test' => [
                'api_base_url' => 'https://bookingapis.innofulfill.com/shipment/clientbookingbeta_v6',
                'client_code' => 'TEST_CLIENT',
                'token_key' => 'TEST_TOKEN_KEY',
                'secret_key_beta' => 'TEST_SECRET',
            ],
        ];

        Http::fake([
            'https://growdesk.plantsguru.com/shipments/api/integrations/maruti/token/*' => Http::response([
                'token' => 'fake_token_123',
                'expires_at' => date('Y-m-d H:i:s', time() + 86400),
                'courier' => 'shree_maruti_v6',
            ], 200),
            '*/insertbooking' => Http::response([
                'success' => '1',
                'message' => 'Data successfully added.',
                'data' => [
                    [
                        'success' => '1',
                        'message' => 'Data successfully added.',
                        'BookingNo' => 'BK-100',
                    ],
                ],
            ], 200),
            '*/cancelbooking' => Http::response([
                'success' => '1',
                'message' => 'Data successfully cancelled.',
            ], 200),
        ]);

        // 1. First Booking
        $res1 = $service->generateWaybill($order, $partner);
        $this->assertTrue($res1['success']);
        $this->assertEquals('MARUTI-INITIAL-111', $res1['awb_number']);
        $awb1->refresh();
        $this->assertEquals('used', $awb1->status);

        // 2. Cancellation
        \App\Models\Setting::setValue('courier_partners', json_encode([
            array_merge(['id' => 'shree-maruti-uuid-789', 'name' => 'Shree Maruti', 'is_active' => true], $partner),
        ]));

        $user = User::query()->create([
            'name' => 'Admin Test',
            'email' => 'admin_test@example.com',
            'password' => Hash::make('password123'),
        ]);
        $cancelRes = $this->actingAs($user)->post('/api/shipments/cancel', [
            'order_id' => $order->id,
            'reason' => 'Customer cancelled',
        ]);
        $cancelRes->assertJson(['success' => true]);

        $awb1->refresh();
        $this->assertEquals('cancelled', $awb1->status);

        $order->refresh();
        $this->assertEquals('cancelled', $order->shipment_status);

        // 3. Re-create Booking
        $res2 = $service->generateWaybill($order, $partner);
        $this->assertTrue($res2['success']);
        $this->assertEquals('MARUTI-REBOOK-222', $res2['awb_number']);

        $awb2->refresh();
        $this->assertEquals('used', $awb2->status);
        $this->assertEquals($order->id, $awb2->order_id);

        $order->refresh();
        $this->assertEquals('MARUTI-REBOOK-222', $order->awb_number);
        $this->assertEquals('booked', $order->shipment_status);
    }

    public function test_growdesk_maruti_token_fetching_and_caching(): void
    {
        $growdeskCalled = 0;
        $futureExpiresAt = date('Y-m-d H:i:s', time() + 86400);
        Http::fake([
            'https://growdesk.plantsguru.com/shipments/api/integrations/maruti/token/*' => function () use (&$growdeskCalled, $futureExpiresAt) {
                $growdeskCalled++;

                return Http::response([
                    'token' => 'a4cea42d6f17bfd875449724d6a541e2572fecef652861edddad4c0015649589',
                    'expires_at' => $futureExpiresAt,
                    'courier' => 'shree_maruti_v6',
                ], 200);
            },
        ]);

        $service = new ShreeMarutiService;
        $partner = [
            'active_environment' => 'test',
            'test' => [
                'api_base_url' => 'https://bookingapis.innofulfill.com/shipment/clientbookingbeta_v6',
                'client_code' => 'TEST_CLIENT_GD',
                'token_key' => 'sample_token_key_secret_123',
            ],
        ];

        // 1. Clear any prior cache
        $service->clearCachedToken($partner);

        // 2. First authenticate call should fetch from Growdesk
        $auth1 = $service->authenticate($partner);
        $this->assertTrue($auth1['success']);
        $this->assertEquals('a4cea42d6f17bfd875449724d6a541e2572fecef652861edddad4c0015649589', $auth1['token']);
        $this->assertEquals($futureExpiresAt, $auth1['expires_at']);
        $this->assertEquals('shree_maruti_v6', $auth1['courier']);
        $this->assertFalse($auth1['cached'] ?? true);
        $this->assertEquals(1, $growdeskCalled);

        // 3. Second authenticate call should use cached token without hitting Growdesk again
        $auth2 = $service->authenticate($partner);
        $this->assertTrue($auth2['success']);
        $this->assertEquals('a4cea42d6f17bfd875449724d6a541e2572fecef652861edddad4c0015649589', $auth2['token']);
        $this->assertTrue($auth2['cached'] ?? false);
        $this->assertEquals(1, $growdeskCalled, 'Growdesk should not be called again when valid cached token exists.');
    }

    public function test_growdesk_maruti_token_expiration_triggers_new_token_fetch(): void
    {
        $growdeskTokens = [
            'fresh_token_after_expiry_9999',
        ];

        Http::fake([
            'https://growdesk.plantsguru.com/shipments/api/integrations/maruti/token/*' => Http::response([
                'token' => 'fresh_token_after_expiry_9999',
                'expires_at' => date('Y-m-d H:i:s', time() + 3600),
                'courier' => 'shree_maruti_v6',
            ], 200),
        ]);

        $service = new ShreeMarutiService;
        $partner = [
            'active_environment' => 'test',
            'test' => [
                'api_base_url' => 'https://bookingapis.innofulfill.com/shipment/clientbookingbeta_v6',
                'client_code' => 'TEST_CLIENT_EXPIRY',
                'token_key' => 'sample_token_key_expiry',
            ],
        ];

        // Seed an expired token in cache
        $cacheKey = $service->getCacheKey($partner);
        Cache::put($cacheKey, [
            'token' => 'expired_token_1111',
            'expires_at' => date('Y-m-d H:i:s', time() - 100),
            'expires_timestamp' => time() - 100,
            'courier' => 'shree_maruti_v6',
            'cached_at' => time() - 3600,
        ], 60);

        // Authenticate should detect expired token, discard it, and fetch fresh token from Growdesk
        $auth = $service->authenticate($partner);
        $this->assertTrue($auth['success']);
        $this->assertEquals('fresh_token_after_expiry_9999', $auth['token']);
        $this->assertFalse($auth['cached'] ?? true);
    }

    public function test_shree_maruti_api_recovers_from_401_by_fetching_new_growdesk_token_and_retrying(): void
    {
        $bookingCallCount = 0;

        Http::fake([
            'https://growdesk.plantsguru.com/shipments/api/integrations/maruti/token/*' => Http::response([
                'token' => 'new_refreshed_token_from_growdesk_777',
                'expires_at' => date('Y-m-d H:i:s', time() + 3600),
                'courier' => 'shree_maruti_v6',
            ], 200),
            '*/insertbooking' => function ($request) use (&$bookingCallCount) {
                $bookingCallCount++;
                $tokenSent = $request->header('token')[0] ?? '';

                // First call with old token returns 401 Unauthorized
                if ($tokenSent === 'old_expired_token_000') {
                    return Http::response([
                        'success' => '0',
                        'msg' => 'Token expired / Unauthorized',
                    ], 401);
                }

                // Second call with refreshed token succeeds
                if ($tokenSent === 'new_refreshed_token_from_growdesk_777') {
                    return Http::response([
                        'success' => '1',
                        'message' => 'Data successfully added.',
                        'data' => [
                            [
                                'success' => '1',
                                'message' => 'Data successfully added.',
                                'TrackingNo' => 'SMCS-RETRY-OK',
                                'DocumentNoRef' => 'SMCS-RETRY-OK',
                            ],
                        ],
                    ], 200);
                }

                return Http::response(['msg' => 'Unknown token'], 400);
            },
        ]);

        $service = new ShreeMarutiService;
        $partner = [
            'active_environment' => 'test',
            'test' => [
                'api_base_url' => 'https://bookingapis.innofulfill.com/shipment/clientbookingbeta_v6',
                'client_code' => 'TEST_CLIENT_401',
                'token_key' => 'sample_token_key_401',
            ],
        ];

        // Seed initial token in cache
        $service->storeToken($partner, 'old_expired_token_000', date('Y-m-d H:i:s', time() + 3600));

        // Call insertBooking without explicit token (should use cache, hit 401, refresh from Growdesk, and retry successfully)
        $res = $service->insertBooking($partner, null, [
            'DocumentNoRef' => 'SMCS-RETRY-OK',
        ]);

        $this->assertTrue($res['success']);
        $this->assertEquals('Data successfully added.', $res['message']);
        $this->assertEquals(2, $bookingCallCount, 'API request should have been attempted twice: once with old token (401) and once after token refresh.');
    }

    public function test_shree_maruti_uses_volumetric_weight_for_rate_and_booking(): void
    {
        $capturedRatePayload = null;
        Http::fake([
            'https://growdesk.plantsguru.com/shipments/api/integrations/maruti/token/*' => Http::response([
                'token' => 'fake_auth_token_vol',
                'expires_at' => date('Y-m-d H:i:s', time() + 86400),
                'courier' => 'shree_maruti_v6',
            ], 200),
            '*/ratecalculator' => function ($request) use (&$capturedRatePayload) {
                $capturedRatePayload = $request->data();

                return Http::response([
                    'success' => '1',
                    'message' => 'success',
                    'data' => [
                        'Total' => 150.00,
                        'Freight' => 120.00,
                    ],
                ], 200);
            },
        ]);

        $service = new ShreeMarutiService;
        $partner = [
            'active_environment' => 'test',
            'test' => [
                'api_base_url' => 'https://bookingapis.innofulfill.com/shipment/clientbookingbeta_v6',
                'client_code' => 'TEST_CLIENT',
                'token_key' => 'TEST_TOKEN_KEY',
                'client_ref_id' => 'TEST_CLIENT',
                'secret_key_beta' => 'TEST_SECRET',
                'is_dp' => '1',
            ],
        ];

        // 1. Calculate rate with dimensions: 20cm x 20cm x 20cm = 8000 / 5000 = 1.6kg = 1600 grams
        $rateRes = $service->calculateRate($partner, 'fake_auth_token_vol', [
            'from_pincode' => 412201,
            'to_pincode' => 400001,
            'weight_grams' => 500, // dead weight is 500g
            'length' => 20,
            'width' => 20,
            'height' => 20,
        ]);

        $this->assertTrue($rateRes['success']);
        $this->assertNotNull($capturedRatePayload);
        // Volumetric weight (1600g) should be sent instead of dead weight (500g)
        $this->assertEquals(1600, $capturedRatePayload['data']['Weight']);

        // 2. Prepare booking data with dimensions: 30cm x 20cm x 15cm = 9000 / 5 = 1800 grams
        $order = new \App\Models\Order([
            'order_number' => 'ORD-VOL-1',
            'pincode' => '400001',
            'weight' => 400, // dead weight
            'length' => 30,
            'width' => 20,
            'height' => 15,
        ]);
        $order->id = 9999;

        $bookingData = $service->prepareBookingData($order, 'SMCS-DOC-VOL', [
            'length' => 30,
            'width' => 20,
            'height' => 15,
            'weight' => 400,
        ]);

        $this->assertEquals('1800', $bookingData['Weight']);
        $this->assertEquals('30', $bookingData['Length']);
        $this->assertEquals('20', $bookingData['Width']);
        $this->assertEquals('15', $bookingData['Height']);
    }
}
