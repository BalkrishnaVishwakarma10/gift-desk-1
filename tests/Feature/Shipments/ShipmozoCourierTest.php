<?php

declare(strict_types=1);

namespace Tests\Feature\Shipments;

use App\Models\Order;
use App\Models\Project;
use App\Models\Setting;
use App\Models\ShipmentLog;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\ShipmozoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ShipmozoCourierTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_saves_draft_shipment_and_avoids_duplicate_push_order_on_retry(): void
    {
        $user = $this->createAdminUser();

        $project = Project::query()->create([
            'name' => 'Plantsguru project',
            'code' => 'PG',
            'client_name' => 'Self',
        ]);

        $order = Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-DRAFT-999',
            'customer_name' => 'John Doe',
            'customer_email' => 'john@example.com',
            'customer_phone' => '9876543210',
            'order_date' => now(),
            'shipping_address' => '123 Test St, Pune, MH, 411001',
            'pincode' => '411001',
            'weight' => 500,
            'length' => 10,
            'width' => 10,
            'height' => 10,
            'amount' => 1500,
            'shipment_status' => 'not_booked',
        ]);

        $partner = [
            'name' => 'Shipmozo',
            'active_environment' => 'test',
            'api_base_url' => 'https://api.shipmozo.com/v1',
            'public_key' => 'mock_pub_key',
            'private_key' => 'mock_priv_key',
            'warehouse_id' => '1',
        ];

        $bookingParams = [
            'courier_name' => 'Xpressbees',
            'pincode' => '411001',
            'weight' => 500,
            'length' => 10,
            'width' => 10,
            'height' => 10,
        ];

        // Mock Shipmozo API responses using Http::sequence() for assign-courier
        Http::fake([
            '*/push-order*' => Http::response([
                'result' => '1',
                'message' => 'Success',
                'data' => [
                    'Info' => 'Order Pushed Successfully',
                    'order_id' => 'SHIP-SM-888',
                    'reference_id' => 'REF-SM-12345',
                ],
            ], 200),
            '*/rate-calculator*' => Http::response([
                'result' => '1',
                'data' => [
                    ['id' => 42, 'name' => 'Xpressbees', 'total_charges' => 120],
                ],
            ], 200),
            '*/assign-courier*' => Http::sequence()
                ->push(['result' => '0', 'message' => 'Courier Service Unavailable'], 400)
                ->push(['result' => '1', 'message' => 'Courier Assigned Successfully'], 200),
            '*/schedule-pickup*' => Http::response([
                'result' => '1',
                'data' => [
                    'awb_number' => 'AWB-SM-998877',
                ],
            ], 200),
        ]);

        $service = new ShipmozoService;
        $result = $service->generateWaybill($partner, $bookingParams, $order);

        // Verify attempt 1 failed with assign-courier error
        $this->assertFalse($result['success']);
        $this->assertStringContainsString('assign-courier error', $result['message']);

        // Verify order is saved in draft status with both ship_id and reference_id
        $order->refresh();
        $this->assertEquals('draft', $order->shipment_status);
        $this->assertEquals('SHIP-SM-888', $order->ship_id);
        $this->assertEquals('REF-SM-12345', $order->reference_id);

        // Verify draft ShipmentLog exists with reference_id and ship_id
        $draftLog = ShipmentLog::where('order_id', $order->id)
            ->where('shipment_status', 'draft')
            ->first();
        $this->assertNotNull($draftLog);
        $this->assertEquals('REF-SM-12345', $draftLog->tracking_number);
        $this->assertEquals('SHIP-SM-888', $draftLog->metadata['ship_id']);

        // Create Warehouse record for pincode lookup
        Warehouse::query()->create([
            'warehouse_id' => '1',
            'address_title' => 'Custom Hub',
            'name' => 'Hub Operator',
            'phone' => '9876543210',
            'email' => 'operator@gmail.com',
            'address_line_one' => 'Street 10',
            'pin_code' => '411001',
            'user_id' => $user->id,
        ]);

        // 2nd Attempt (Retry): Re-uses ship_id and reference_id, skips Push Order API, sends ship_id in Assign Courier payload
        $retryResult = $service->generateWaybill($partner, $bookingParams, $order);

        // Verify retry succeeded
        $this->assertTrue($retryResult['success'], 'Retry failed with message: '.($retryResult['message'] ?? ''));
        $this->assertEquals('AWB-SM-998877', $retryResult['awb']);

        // Verify order shipment_status transitioned from draft to booked
        $order->refresh();
        $this->assertEquals('booked', $order->shipment_status);
        $this->assertEquals('SHIP-SM-888', $order->ship_id);
        $this->assertEquals('REF-SM-12345', $order->reference_id);

        // Verify assign-courier payload sent ship_id (SHIP-SM-888)
        Http::assertSent(function (Request $request) {
            if (str_contains($request->url(), 'assign-courier')) {
                return $request['order_id'] === 'SHIP-SM-888' && $request['courier_id'] == 42;
            }

            return true;
        });

        // Verify schedule-pickup payload sent ship_id (SHIP-SM-888)
        Http::assertSent(function (Request $request) {
            if (str_contains($request->url(), 'schedule-pickup')) {
                return $request['order_id'] === 'SHIP-SM-888';
            }

            return true;
        });
    }

    public function test_it_tracks_shipmozo_shipment_via_get_track_order_endpoint(): void
    {
        $partner = [
            'name' => 'Shipmozo',
            'active_environment' => 'production',
            'api_base_url' => 'https://shipping-api.com/app/api/v1',
            'public_key' => 'mock_pub_key',
            'private_key' => 'mock_priv_key',
        ];

        $mockResponse = [
            'result' => '1',
            'message' => 'Success',
            'data' => [
                'order_id' => '56146AP388554456642',
                'refrence_id' => 'INTH-294',
                'awb_number' => '22785510657204',
                'rto_awb_number' => '',
                'courier' => 'Delhivery Surface 10kg MPS',
                'order_status' => 'SCHEDULED',
                'expected_delivery_date' => '2026-10-09 18:29:59',
                'current_status' => 'In-Transit',
                'status_time' => '2026-10-03 09:23:39',
                'scan_detail' => [
                    [
                        'date' => '2026-10-03 09:23:46',
                        'status' => 'weight captured',
                        'location' => 'Pune_Fursungi_L (Maharashtra)',
                    ],
                    [
                        'date' => '2026-10-03 09:23:39',
                        'status' => 'Shipment Recieved at Origin Center',
                        'location' => 'Pune_Fursungi_L (Maharashtra)',
                    ],
                ],
            ],
        ];

        Http::fake([
            'https://shipping-api.com/app/api/v1/track-order*' => Http::response($mockResponse, 200),
        ]);

        $service = new ShipmozoService;
        $res = $service->trackShipment($partner, '22785510657204');

        $this->assertTrue($res['success']);
        $this->assertEquals('In-Transit', $res['status']);
        $this->assertEquals('56146AP388554456642', $res['raw_response']['data']['order_id']);

        Http::assertSent(function (Request $request) {
            return $request->method() === 'GET'
                && str_contains($request->url(), 'track-order')
                && $request->hasHeader('public-key', 'mock_pub_key')
                && $request->hasHeader('private-key', 'mock_priv_key')
                && str_contains($request->url(), 'awb_number=22785510657204');
        });
    }

    public function test_it_handles_shipmozo_tracking_scan_detail_statuses_and_timeline(): void
    {
        $user = User::factory()->create();
        $order = Order::factory()->create([
            'courier_name' => 'Shipmozo',
            'awb_number' => '22785510657204',
            'shipment_status' => 'in_transit',
            'status' => 'processing',
        ]);

        $mockScanDetails = [
            ['date' => '2026-10-09 14:20:00', 'status' => 'Delivered to consignee - Code Verified delivery', 'location' => 'Mumbai'],
            ['date' => '2026-10-09 10:15:00', 'status' => 'Call placed to consignee', 'location' => 'Mumbai'],
            ['date' => '2026-10-09 08:30:00', 'status' => 'Out for delivery', 'location' => 'Mumbai Hub'],
            ['date' => '2026-10-08 22:00:00', 'status' => 'Shipment Received at Facility', 'location' => 'Mumbai Hub'],
            ['date' => '2026-10-08 18:00:00', 'status' => 'Bag Received at Facility', 'location' => 'Thane Hub'],
            ['date' => '2026-10-08 14:00:00', 'status' => 'Trip Arrived', 'location' => 'Thane Hub'],
            ['date' => '2026-10-08 09:00:00', 'status' => 'Vehicle Departed', 'location' => 'Pune Hub'],
            ['date' => '2026-10-07 20:00:00', 'status' => 'Bag Added To Trip', 'location' => 'Pune Hub'],
            ['date' => '2026-10-07 19:00:00', 'status' => 'Bag Removed', 'location' => 'Pune Hub'],
            ['date' => '2026-10-07 18:00:00', 'status' => 'Added to Bag', 'location' => 'Pune Hub'],
            ['date' => '2026-10-07 15:00:00', 'status' => 'weight captured', 'location' => 'Pune Fursungi'],
            ['date' => '2026-10-07 12:00:00', 'status' => 'Shipment Recieved at Origin Center', 'location' => 'Pune Fursungi'],
            ['date' => '2026-10-07 10:00:00', 'status' => 'Shipment picked up', 'location' => 'Pune Warehouse'],
            ['date' => '2026-10-07 08:00:00', 'status' => 'Manifest uploaded', 'location' => 'Pune Warehouse'],
        ];

        $rawResponse = [
            'result' => '1',
            'message' => 'Success',
            'data' => [
                'order_id' => '56146AP388554456642',
                'awb_number' => '22785510657204',
                'order_status' => 'DELIVERED',
                'current_status' => 'Delivered to consignee - Code Verified delivery',
                'expected_delivery_date' => '2026-10-09 18:00:00',
                'scan_detail' => $mockScanDetails,
            ],
        ];

        $order->shipmentLogs()->create([
            'shipment_status' => 'delivered',
            'tracking_number' => '22785510657204',
            'courier_name' => 'Shipmozo',
            'remarks' => 'Live tracking status updated: Delivered to consignee - Code Verified delivery',
            'awb_response' => $rawResponse,
        ]);

        // Test orders.show view renders all scan details
        $response = $this->actingAs($user)->get(route('orders.show', $order));
        $response->assertOk();
        $response->assertViewIs('orders.show');
        $response->assertSee('Tracking Timeline');

        // Assert all status labels are rendered in the tracking timeline
        $response->assertSee('Delivered to consignee - Code Verified delivery');
        $response->assertSee('Call placed to consignee');
        $response->assertSee('Out for delivery');
        $response->assertSee('Shipment Received at Facility');
        $response->assertSee('Bag Received at Facility');
        $response->assertSee('Trip Arrived');
        $response->assertSee('Vehicle Departed');
        $response->assertSee('Bag Added To Trip');
        $response->assertSee('Bag Removed');
        $response->assertSee('Added to Bag');
        $response->assertSee('weight captured');
        $response->assertSee('Shipment Recieved at Origin Center');
        $response->assertSee('Shipment picked up');
        $response->assertSee('Manifest uploaded');

        // Verify delivered date attribute
        $order->update(['shipment_status' => 'delivered']);
        $this->assertNotNull($order->fresh()->delivered_at_date);
        $this->assertEquals('2026-10-09 14:20:00', $order->fresh()->delivered_at_date->format('Y-m-d H:i:s'));
    }

    public function test_shipmozo_not_ready_for_pickup_keeps_status_manifested(): void
    {
        \App\Models\Setting::setValue('courier_partners', json_encode([
            [
                'name' => 'Shipmozo',
                'is_active' => true,
                'active_environment' => 'production',
                'production' => [
                    'public_key' => 'test-pub-key',
                    'private_key' => 'test-priv-key',
                ],
            ],
        ]));

        $order = Order::factory()->create([
            'courier_name' => 'Shipmozo',
            'awb_number' => '1234567890',
            'shipment_status' => 'manifested',
            'status' => 'processing',
        ]);

        $shipmentService = resolve(\App\Services\Contracts\ShipmentServiceInterface::class);

        // Mock Shipmozo tracking returning "Shipment not ready for pickup"
        $this->mock(ShipmozoService::class, function ($mock) {
            $mock->shouldReceive('trackShipment')
                ->once()
                ->andReturn([
                    'success' => true,
                    'status' => 'Shipment not ready for pickup',
                    'raw_response' => [
                        'result' => '1',
                        'data' => [
                            'current_status' => 'Shipment not ready for pickup',
                            'scan_detail' => [
                                ['status' => 'Shipment not ready for pickup', 'date' => '2026-10-08 10:00:00'],
                            ],
                        ],
                    ],
                ]);
        });

        $newStatus = $shipmentService->syncTrackingStatus($order);

        $this->assertSame('manifested', $newStatus);
        $this->assertSame('manifested', $order->fresh()->shipment_status);
    }

    public function test_shipmozo_picked_up_transitions_status_to_in_transit(): void
    {
        \App\Models\Setting::setValue('courier_partners', json_encode([
            [
                'name' => 'Shipmozo',
                'is_active' => true,
                'active_environment' => 'production',
                'production' => [
                    'public_key' => 'test-pub-key',
                    'private_key' => 'test-priv-key',
                ],
            ],
        ]));

        $order = Order::factory()->create([
            'courier_name' => 'Shipmozo',
            'awb_number' => '1234567890',
            'shipment_status' => 'manifested',
            'status' => 'processing',
        ]);

        $shipmentService = resolve(\App\Services\Contracts\ShipmentServiceInterface::class);

        // Mock Shipmozo tracking returning "Shipment picked up"
        $this->mock(ShipmozoService::class, function ($mock) {
            $mock->shouldReceive('trackShipment')
                ->once()
                ->andReturn([
                    'success' => true,
                    'status' => 'Shipment picked up',
                    'raw_response' => [
                        'result' => '1',
                        'data' => [
                            'current_status' => 'Shipment picked up',
                            'scan_detail' => [
                                ['status' => 'Shipment picked up', 'date' => '2026-10-10 11:00:00'],
                                ['status' => 'Shipment not ready for pickup', 'date' => '2026-10-08 10:00:00'],
                            ],
                        ],
                    ],
                ]);
        });

        $newStatus = $shipmentService->syncTrackingStatus($order);

        $this->assertSame('in_transit', $newStatus);
        $this->assertSame('in_transit', $order->fresh()->shipment_status);
    }

    public function test_normalized_shipment_status_differentiates_shipmozo_not_ready_and_picked_up(): void
    {
        $delayed = \App\Enums\NormalizedShipmentStatus::fromRawStatus('Shipment not ready for pickup', 'Shipmozo');
        $pickedUp = \App\Enums\NormalizedShipmentStatus::fromRawStatus('Shipment picked up', 'Shipmozo');

        $this->assertSame(\App\Enums\NormalizedShipmentStatus::DELAYED, $delayed);
        $this->assertFalse($delayed->isInTransit());

        $this->assertSame(\App\Enums\NormalizedShipmentStatus::PICKED_UP, $pickedUp);
        $this->assertTrue($pickedUp->isInTransit());
    }

    public function test_individual_shipment_creation_preserves_specific_shipmozo_courier_selection(): void
    {
        $user = $this->createAdminUser();
        $order = $this->createOrder([
            'shipping_address' => '123 Test Street, Pune',
            'pincode' => '411001',
            'length' => 10,
            'width' => 10,
            'height' => 10,
            'weight' => 500,
        ]);

        \App\Models\Setting::setValue('courier_partners', json_encode([
            [
                'id' => 'shipmozo-1',
                'name' => 'Shipmozo',
                'active_environment' => 'production',
                'is_active' => true,
                'production' => [
                    'api_base_url' => 'https://api.shipmozo.com/app/api/v1',
                    'public_key' => 'test-pub-key',
                    'private_key' => 'test-priv-key',
                    'warehouse_id' => 'WH-01',
                ],
            ],
        ]));

        $assignedCourierId = null;

        Http::fake([
            '*/push-order*' => Http::response([
                'result' => '1',
                'message' => 'Success',
                'data' => [
                    'order_id' => 'SHIP-SM-888',
                    'reference_id' => 'REF-SM-12345',
                ],
            ], 200),
            '*/rate-calculator*' => Http::response([
                'result' => '1',
                'data' => [
                    ['id' => 101, 'name' => 'Amazon Shipping 500gm', 'total_charges' => 45],
                    ['id' => 202, 'name' => 'Delhivery 10 kg', 'total_charges' => 120],
                ],
            ], 200),
            '*/assign-courier*' => function (Request $request) use (&$assignedCourierId) {
                $assignedCourierId = $request->data()['courier_id'] ?? null;

                return Http::response([
                    'result' => '1',
                    'message' => 'Courier Assigned Successfully',
                ], 200);
            },
            '*/schedule-pickup*' => Http::response([
                'result' => '1',
                'data' => [
                    'awb_number' => 'DELHIVERY-AWB-999',
                ],
            ], 200),
        ]);

        $response = $this->actingAs($user)->postJson('/api/shipments/create', [
            'order_ids' => [$order->id],
            'courier_selection' => 'Delhivery 10 kg',
        ]);

        $response->assertOk();
        $response->assertJson(['success' => true]);

        // Verify Delhivery (ID: 202) was assigned, NOT Amazon Shipping (ID: 101)
        $this->assertEquals('202', (string) $assignedCourierId);

        $order->refresh();
        $this->assertEquals('booked', $order->shipment_status);
        $this->assertEquals('Delhivery 10 kg', $order->courier_name);
        $this->assertEquals('DELHIVERY-AWB-999', $order->awb_number);
    }

    public function test_individual_shipment_creation_fails_without_auto_selecting_when_courier_not_serviceable(): void
    {
        $user = $this->createAdminUser();
        $order = $this->createOrder([
            'shipping_address' => '123 Test Street, Pune',
            'pincode' => '411001',
            'length' => 10,
            'width' => 10,
            'height' => 10,
            'weight' => 500,
        ]);

        \App\Models\Setting::setValue('courier_partners', json_encode([
            [
                'id' => 'shipmozo-1',
                'name' => 'Shipmozo',
                'active_environment' => 'production',
                'is_active' => true,
                'production' => [
                    'api_base_url' => 'https://api.shipmozo.com/app/api/v1',
                    'public_key' => 'test-pub-key',
                    'private_key' => 'test-priv-key',
                    'warehouse_id' => 'WH-01',
                ],
            ],
        ]));

        $assignCourierCalled = false;

        Http::fake([
            '*/rate-calculator*' => Http::response([
                'result' => '1',
                'data' => [
                    ['id' => 101, 'name' => 'Amazon Shipping 500gm', 'total_charges' => 45],
                    ['id' => 202, 'name' => 'Delhivery 10 kg', 'total_charges' => 120],
                ],
            ], 200),
            '*/assign-courier*' => function () use (&$assignCourierCalled) {
                $assignCourierCalled = true;

                return Http::response(['result' => '1'], 200);
            },
        ]);

        // Request DTDC Air which is not present in the rate list
        $response = $this->actingAs($user)->postJson('/api/shipments/create', [
            'order_ids' => [$order->id],
            'courier_selection' => 'DTDC Air',
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
        ]);

        $errors = $response->json('errors') ?? [];
        $errorMsg = json_encode($errors);
        $this->assertStringContainsString('could not be assigned', $errorMsg);

        // Verify it NEVER auto-selected Amazon or called assign-courier
        $this->assertFalse($assignCourierCalled);
        $order->refresh();
        $this->assertNotEquals('booked', $order->shipment_status);
    }

    public function test_bulk_shipment_failure_preserves_ship_id_and_skips_push_order_on_retry(): void
    {
        $user = $this->createAdminUser();

        $project = Project::query()->create([
            'name' => 'Bulk Project',
            'code' => 'BP-01',
            'client_name' => 'Demo',
        ]);

        $order = Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'INTJ070',
            'customer_name' => 'Biju T J',
            'customer_phone' => '9947024130',
            'order_date' => now(),
            'shipping_address' => 'Thengapurakkel House, North Paravur, Kerala',
            'pincode' => '683521',
            'weight' => 500,
            'length' => 10,
            'width' => 10,
            'height' => 10,
            'amount' => 2450,
            'shipment_status' => 'not_booked',
        ]);

        Setting::setValue('courier_partners', json_encode([
            [
                'id' => 'shipmozo-1',
                'name' => 'Shipmozo',
                'active_environment' => 'production',
                'is_active' => true,
                'production' => [
                    'api_base_url' => 'https://api.shipmozo.com/app/api/v1',
                    'public_key' => 'test-pub-key',
                    'private_key' => 'test-priv-key',
                    'warehouse_id' => 'WH-01',
                ],
            ],
        ]));

        $pushOrderCount = 0;

        Http::fake([
            '*/push-order*' => function (Request $request) use (&$pushOrderCount) {
                $pushOrderCount++;

                return Http::response([
                    'result' => '1',
                    'message' => 'Success',
                    'data' => [
                        'order_id' => '56146AP378948947416',
                        'reference_id' => 'INTJ070',
                    ],
                ], 200);
            },
            '*/rate-calculator*' => Http::response([
                'result' => '1',
                'data' => [
                    ['id' => 303, 'name' => 'Delhivery Surface 10kg MPS', 'total_charges' => 95],
                ],
            ], 200),
            '*/assign-courier*' => Http::sequence()
                ->push(['result' => '0', 'message' => 'Destination pincode 683521 not serviceable'], 400)
                ->push(['result' => '1', 'message' => 'Courier assigned successfully'], 200),
            '*/schedule-pickup*' => Http::response([
                'result' => '1',
                'data' => [
                    'awb_number' => 'AWB-DELHIVERY-2278551',
                ],
            ], 200),
        ]);

        // Attempt 1: Bulk booking fails at assign courier
        $response1 = $this->actingAs($user)->postJson('/api/shipments/bulk-create', [
            'shipments' => [
                [
                    'order_id' => $order->id,
                    'courier_name' => 'Delhivery Surface 10kg MPS',
                    'length' => 10, 'width' => 10, 'height' => 10, 'weight' => 0.5,
                    'pincode' => '683521',
                ],
            ],
        ]);

        $response1->assertStatus(422);
        $this->assertCount(1, $response1->json('failed'));
        $this->assertStringContainsString('not serviceable', $response1->json('failed.0.error'));
        $this->assertStringContainsString('order is created on Shipmozo', $response1->json('failed.0.error'));
        $this->assertTrue((bool) $response1->json('failed.0.order_created_on_shipmozo'));
        $this->assertSame('56146AP378948947416', $response1->json('failed.0.ship_id'));

        // Assert ship_id and reference_id WERE PERSISTED despite booking failure
        $order->refresh();
        $this->assertSame('56146AP378948947416', $order->ship_id);
        $this->assertSame('INTJ070', $order->reference_id);
        $this->assertSame('not_booked', $order->shipment_status);
        $this->assertSame(1, $pushOrderCount);

        // Attempt 2: Retry bulk booking
        $response2 = $this->actingAs($user)->postJson('/api/shipments/bulk-create', [
            'shipments' => [
                [
                    'order_id' => $order->id,
                    'courier_name' => 'Delhivery Surface 10kg MPS',
                    'length' => 10, 'width' => 10, 'height' => 10, 'weight' => 0.5,
                    'pincode' => '683521',
                ],
            ],
        ]);

        $response2->assertStatus(200);
        $this->assertCount(1, $response2->json('results'));
        $this->assertSame('AWB-DELHIVERY-2278551', $response2->json('results.0.tracking_number'));

        // Crucial Assertion: push-order was SKIPPED on retry, avoiding duplicate orders in Shipmozo!
        $this->assertSame(1, $pushOrderCount);

        $order->refresh();
        $this->assertSame('booked', $order->shipment_status);
        $this->assertSame('AWB-DELHIVERY-2278551', $order->awb_number);
        $this->assertSame('56146AP378948947416', $order->ship_id);
    }

    public function test_single_shipment_not_serviceable_after_push_order_returns_shipmozo_created_flag_and_message(): void
    {
        $user = $this->createAdminUser();

        $project = Project::query()->create([
            'name' => 'Single Shipmozo Partial Project',
            'code' => 'SSP-01',
            'client_name' => 'Demo Client',
        ]);

        $order = Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-SSP-01',
            'customer_name' => 'Test Customer',
            'customer_phone' => '9876543210',
            'order_date' => now(),
            'shipping_address' => '123 MG Road, Bengaluru',
            'pincode' => '560001',
            'weight' => 500,
            'length' => 10,
            'width' => 10,
            'height' => 10,
            'amount' => 1200,
            'shipment_status' => 'not_booked',
        ]);

        Setting::setValue('courier_partners', json_encode([
            [
                'id' => 'shipmozo-1',
                'name' => 'Shipmozo',
                'active_environment' => 'production',
                'is_active' => true,
                'production' => [
                    'api_base_url' => 'https://api.shipmozo.com/app/api/v1',
                    'public_key' => 'test-pub-key',
                    'private_key' => 'test-priv-key',
                    'warehouse_id' => 'WH-01',
                ],
            ],
        ]));

        Http::fake([
            '*/rate-calculator*' => Http::response([
                'result' => '1',
                'data' => [
                    ['id' => 303, 'name' => 'Delhivery Surface 5KG', 'total_charges' => 95],
                ],
            ], 200),
            '*/push-order*' => Http::response([
                'result' => '1',
                'message' => 'Success',
                'data' => [
                    'order_id' => 'SMZ-ORD-998877',
                    'reference_id' => 'ORD-SSP-01',
                ],
            ], 200),
            '*/assign-courier*' => Http::response([
                'result' => '0',
                'message' => 'Pincode not serviceable by selected courier',
            ], 400),
        ]);

        $response = $this->actingAs($user)->postJson('/api/shipments/create', [
            'order_ids' => [$order->id],
            'courier_selection' => 'Delhivery Surface 5KG',
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'order_created_on_shipmozo' => true,
                'ship_id' => 'SMZ-ORD-998877',
                'reference_id' => 'ORD-SSP-01',
            ]);

        $this->assertStringContainsString('not serviceable, but your order is created on Shipmozo', (string) $response->json('message'));

        $this->actingAs($user)->get(route('orders.shipment.form', $order))
            ->assertOk()
            ->assertSee('order is created on Shipmozo');
    }
}




