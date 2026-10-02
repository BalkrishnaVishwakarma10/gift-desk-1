<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\MarutiAwb;
use App\Models\Order;
use App\Models\Project;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class BulkShipmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_displays_bulk_shipment_form(): void
    {
        $user = User::query()->create([
            'name' => 'Test User',
            'email' => 'user@example.com',
            'password' => Hash::make('password123'),
        ]);

        $project = Project::query()->create([
            'name' => 'Project Gamma',
            'code' => 'PG-001',
            'client_name' => 'Client G',
            'status' => 'active',
        ]);

        $order1 = Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-B1',
            'customer_name' => 'Alice',
            'order_date' => '2026-07-01',
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'length' => 10, 'width' => 10, 'height' => 10, 'weight' => 0.5,
        ]);

        $order2 = Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-B2',
            'customer_name' => 'Bob',
            'order_date' => '2026-07-01',
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'length' => 10, 'width' => 10, 'height' => 10, 'weight' => 0.5,
        ]);

        $response = $this->actingAs($user)->get(route('orders.bulk-shipment', [
            'ids' => [$order1->id, $order2->id],
            'from' => 'orders',
        ]));

        $response->assertStatus(200);
        $response->assertSee('ORD-B1');
    }

    public function test_it_checks_all_rates_for_multiple_orders(): void
    {
        $user = User::query()->create([
            'name' => 'Test User',
            'email' => 'user@example.com',
            'password' => Hash::make('password123'),
        ]);

        Setting::setValue('courier_partners', json_encode([
            [
                'id' => 'bd-1',
                'name' => 'Blue Dart',
                'api_base_url' => 'https://apigateway-uat.bluedart.com',
                'is_active' => true,
                'production' => [
                    'zone1_rate' => '10',
                    'fuel_surcharge' => '20',
                    'gst_percentage' => '18',
                    'docket_fee' => '50',
                    'min_weight' => '10',
                    'min_base_freight' => '150',
                ],
            ],
            [
                'id' => 'sm-1',
                'name' => 'Shipmozo',
                'api_base_url' => 'https://api.shipmozo.com/v1',
                'public_key' => 'test-pk',
                'private_key' => 'test-sk',
                'is_active' => true,
            ],
            [
                'id' => 'sm-2',
                'name' => 'Shree Maruti',
                'api_base_url' => 'https://api.shreemaruti.com',
                'is_active' => true,
            ],
        ]), 'courier');

        Http::fake([
            '*shipmozo*' => Http::response([
                'result' => 1,
                'data' => [
                    ['id' => 1, 'name' => 'Shipmozo', 'rate' => 60, 'expected_delivery' => '2 Days'],
                ],
            ], 200),
            '*shipping-api.com*' => Http::response([
                'result' => 1,
                'data' => [
                    ['id' => 1, 'name' => 'Shipmozo', 'rate' => 60, 'expected_delivery' => '2 Days'],
                ],
            ], 200),
            '*shreemaruti*' => Http::response([
                'status' => true,
                'token' => 'mock-token',
                'data' => [
                    ['FreightCharge' => 35, 'ServiceType' => 'Standard'],
                ],
            ], 200),
        ]);

        $response = $this->actingAs($user)->post('/api/shipments/check-all-rates', [
            'orders' => [
                [
                    'id' => 1,
                    'length' => 10,
                    'width' => 10,
                    'height' => 10,
                    'weight' => 500, // 500 grams
                    'pincode' => '400001',
                ],
            ],
        ]);

        $response->assertStatus(200);
        $data = $response->json();
        $this->assertArrayHasKey('1', $data);

        $courierNames = collect($data['1'])->pluck('name')->toArray();
        $this->assertContains('Blue Dart', $courierNames);

        $blueDartItem = collect($data['1'])->firstWhere('name', 'Blue Dart');
        $this->assertTrue($blueDartItem['serviceable']);
        $this->assertGreaterThan(0, $blueDartItem['rate']);
    }

    public function test_it_books_bulk_shipments_with_different_couriers(): void
    {
        Storage::fake('local');

        $user = User::query()->create([
            'name' => 'Test User',
            'email' => 'user@example.com',
            'password' => Hash::make('password123'),
        ]);

        $project = Project::query()->create([
            'name' => 'Project Gamma',
            'code' => 'PG-001',
            'client_name' => 'Client G',
            'status' => 'active',
        ]);

        $order1 = Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-BOOK-1',
            'customer_name' => 'Alice',
            'customer_phone' => '9999999999',
            'shipping_address' => '123 Street Road, Mumbai',
            'pincode' => '400001',
            'order_date' => '2026-07-01',
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'length' => 10, 'width' => 10, 'height' => 10, 'weight' => 0.5,
        ]);

        $order2 = Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-BOOK-2',
            'customer_name' => 'Bob',
            'customer_phone' => '8888888888',
            'shipping_address' => '456 Lane Avenue, Delhi',
            'pincode' => '110001',
            'order_date' => '2026-07-01',
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'length' => 10, 'width' => 10, 'height' => 10, 'weight' => 0.5,
        ]);

        $order3 = Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-BOOK-3',
            'customer_name' => 'Charlie',
            'customer_phone' => '7777777777',
            'shipping_address' => '789 Park Road, Ahmedabad',
            'pincode' => '380001',
            'order_date' => '2026-07-01',
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'length' => 10, 'width' => 10, 'height' => 10, 'weight' => 0.5,
        ]);

        Setting::setValue('courier_partners', json_encode([
            [
                'id' => 'bd-1',
                'name' => 'Blue Dart',
                'api_base_url' => 'https://apigateway-uat.bluedart.com',
                'public_key' => 'test-id',
                'private_key' => 'test-secret',
                'client_code' => 'BOM00001',
                'password' => 'test-jwt-token-123',
                'is_active' => true,
            ],
            [
                'id' => 'sm-1',
                'name' => 'Shipmozo',
                'api_base_url' => 'https://api.shipmozo.com/v1',
                'public_key' => 'test-pk',
                'private_key' => 'test-sk',
                'is_active' => true,
            ],
            [
                'id' => 'sm-2',
                'name' => 'Shree Maruti',
                'api_base_url' => 'https://api.shreemaruti.com',
                'is_active' => true,
            ],
        ]), 'courier');

        Http::fake([
            'https://apigateway-uat.bluedart.com/*' => Http::response([
                'GenerateWayBillResult' => [
                    'IsError' => false,
                    'AWBNo' => '77700011122',
                ],
                'JWTToken' => 'test-jwt-token-123',
            ], 200),
            '*shipmozo*' => Http::response([
                'result' => 1,
                'data' => [
                    ['id' => 1, 'name' => 'Shipmozo', 'awb_number' => 'SMZ123456'],
                ],
            ], 200),
            '*shipping-api.com*' => Http::response([
                'result' => 1,
                'data' => [
                    ['id' => 1, 'name' => 'Shipmozo', 'awb_number' => 'SMZ123456'],
                ],
            ], 200),
            '*shreemaruti*' => Http::response([
                'status' => true,
                'token' => 'mock-token',
                'data' => [
                    ['awb_number' => 'MR1001', 'reference_number' => 'ORD-BOOK-3'],
                ],
            ], 200),
        ]);

        MarutiAwb::query()->create([
            'awb_number' => 'MR1001',
            'status' => 'available',
        ]);

        $response = $this->actingAs($user)->post('/api/shipments/bulk-create', [
            'shipments' => [
                [
                    'order_id' => $order1->id,
                    'courier_name' => 'Shipmozo',
                    'length' => 10, 'width' => 10, 'height' => 10, 'weight' => 0.5,
                ],
                [
                    'order_id' => $order2->id,
                    'courier_name' => 'Blue Dart',
                    'length' => 12, 'width' => 12, 'height' => 12, 'weight' => 0.8,
                ],
                [
                    'order_id' => $order3->id,
                    'courier_name' => 'Shree Maruti',
                    'length' => 10, 'width' => 10, 'height' => 10, 'weight' => 0.5,
                ],
            ],
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);

        // Verify database updates
        $this->assertDatabaseHas('orders', [
            'id' => $order1->id,
            'shipment_status' => 'booked',
            'courier_name' => 'Shipmozo',
        ]);

        $this->assertDatabaseHas('orders', [
            'id' => $order2->id,
            'shipment_status' => 'booked',
            'courier_name' => 'Blue Dart',
        ]);
        $order2->refresh();
        $this->assertGreaterThan(0, (float) $order2->shipping_cost);

        $this->assertDatabaseHas('orders', [
            'id' => $order3->id,
            'shipment_status' => 'booked',
            'courier_name' => 'Shree Maruti',
        ]);

        // Verify ShipmentLogs
        $this->assertDatabaseHas('shipment_logs', [
            'order_id' => $order1->id,
            'shipment_status' => 'booked',
            'courier_name' => 'Shipmozo',
        ]);

        $this->assertDatabaseHas('shipment_logs', [
            'order_id' => $order2->id,
            'shipment_status' => 'booked',
            'courier_name' => 'Blue Dart',
        ]);

        $this->assertDatabaseHas('shipment_logs', [
            'order_id' => $order3->id,
            'shipment_status' => 'booked',
            'courier_name' => 'Shree Maruti',
        ]);
    }

    public function test_shipmozo_bulk_booking_partial_failure_persists_successful_orders_and_continues_loop(): void
    {
        Storage::fake('local');

        $user = User::query()->create([
            'name' => 'Test User',
            'email' => 'user_partial@example.com',
            'password' => Hash::make('password123'),
        ]);

        $project = Project::query()->create([
            'name' => 'Project Gamma',
            'code' => 'PG-PARTIAL-001',
            'client_name' => 'Client G',
            'status' => 'active',
        ]);

        $order1 = Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-SM-OK-1',
            'customer_name' => 'Alice',
            'customer_phone' => '9999999991',
            'shipping_address' => '123 Street Road, Mumbai',
            'pincode' => '400001',
            'order_date' => '2026-07-01',
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'length' => 10, 'width' => 10, 'height' => 10, 'weight' => 0.5,
        ]);

        $order2 = Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-SM-FAIL-2',
            'customer_name' => 'Bob',
            'customer_phone' => '9999999992',
            'shipping_address' => '456 Remote Area, Unserviceable',
            'pincode' => '999999',
            'order_date' => '2026-07-01',
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'length' => 10, 'width' => 10, 'height' => 10, 'weight' => 0.5,
        ]);

        $order3 = Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-SM-OK-3',
            'customer_name' => 'Charlie',
            'customer_phone' => '9999999993',
            'shipping_address' => '789 Park Road, Pune',
            'pincode' => '411001',
            'order_date' => '2026-07-01',
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'length' => 10, 'width' => 10, 'height' => 10, 'weight' => 0.5,
        ]);

        Setting::setValue('courier_partners', json_encode([
            [
                'id' => 'sm-1',
                'name' => 'Shipmozo',
                'api_base_url' => 'https://api.shipmozo.com/v1',
                'public_key' => 'test-pk',
                'private_key' => 'test-sk',
                'is_active' => true,
            ],
        ]), 'courier');

        Http::fake(function ($request) {
            $url = $request->url();
            $body = $request->data();

            // Fail specifically for order 2
            if (isset($body['order_id']) && $body['order_id'] === 'ORD-SM-FAIL-2') {
                return Http::response([
                    'result' => 0,
                    'message' => 'Pincode 999999 is unserviceable on Shipmozo.',
                ], 400);
            }

            return Http::response([
                'result' => 1,
                'data' => [
                    ['id' => 1, 'name' => 'Shipmozo', 'awb_number' => 'SMZ-AWB-'.mt_rand(1000, 9999), 'rate' => 75.50],
                ],
            ], 200);
        });

        $response = $this->actingAs($user)->postJson('/api/shipments/bulk-create', [
            'shipments' => [
                [
                    'order_id' => $order1->id,
                    'courier_name' => 'Shipmozo',
                    'length' => 10, 'width' => 10, 'height' => 10, 'weight' => 0.5,
                ],
                [
                    'order_id' => $order2->id,
                    'courier_name' => 'Shipmozo',
                    'length' => 10, 'width' => 10, 'height' => 10, 'weight' => 0.5,
                ],
                [
                    'order_id' => $order3->id,
                    'courier_name' => 'Shipmozo',
                    'length' => 10, 'width' => 10, 'height' => 10, 'weight' => 0.5,
                ],
            ],
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $this->assertCount(2, $response->json('results'));
        $this->assertCount(1, $response->json('failed'));
        $this->assertEquals($order2->id, $response->json('failed.0.order_id'));
        $this->assertStringContainsString('unserviceable', $response->json('failed.0.error'));

        // Order 1 and Order 3 should be successfully booked in DB
        $this->assertDatabaseHas('orders', [
            'id' => $order1->id,
            'shipment_status' => 'booked',
            'courier_name' => 'Shipmozo',
        ]);
        $this->assertDatabaseHas('orders', [
            'id' => $order3->id,
            'shipment_status' => 'booked',
            'courier_name' => 'Shipmozo',
        ]);

        // Order 2 should remain not_booked
        $this->assertDatabaseHas('orders', [
            'id' => $order2->id,
            'shipment_status' => 'not_booked',
        ]);

        // Shipment logs exist for order 1 and 3
        $this->assertDatabaseHas('shipment_logs', [
            'order_id' => $order1->id,
            'shipment_status' => 'booked',
        ]);
        $this->assertDatabaseHas('shipment_logs', [
            'order_id' => $order3->id,
            'shipment_status' => 'booked',
        ]);
    }

    public function test_shipmozo_bulk_booking_all_failed_returns_422(): void
    {
        Storage::fake('local');

        $user = User::query()->create([
            'name' => 'Test User',
            'email' => 'user_allfail@example.com',
            'password' => Hash::make('password123'),
        ]);

        $project = Project::query()->create([
            'name' => 'Project Gamma',
            'code' => 'PG-ALLFAIL-001',
            'client_name' => 'Client G',
            'status' => 'active',
        ]);

        $order1 = Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-ALLFAIL-1',
            'customer_name' => 'Alice',
            'customer_phone' => '9999999991',
            'shipping_address' => '123 Street Road, Mumbai',
            'pincode' => '400001',
            'order_date' => '2026-07-01',
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'length' => 10, 'width' => 10, 'height' => 10, 'weight' => 0.5,
        ]);

        $order2 = Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-ALLFAIL-2',
            'customer_name' => 'Bob',
            'customer_phone' => '9999999992',
            'shipping_address' => '456 Street Road, Delhi',
            'pincode' => '110001',
            'order_date' => '2026-07-01',
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'length' => 10, 'width' => 10, 'height' => 10, 'weight' => 0.5,
        ]);

        Setting::setValue('courier_partners', json_encode([
            [
                'id' => 'sm-1',
                'name' => 'Shipmozo',
                'api_base_url' => 'https://api.shipmozo.com/v1',
                'public_key' => 'test-pk',
                'private_key' => 'test-sk',
                'is_active' => true,
            ],
        ]), 'courier');

        Http::fake([
            '*' => Http::response([
                'result' => 0,
                'message' => 'Shipmozo service down.',
            ], 500),
        ]);

        $response = $this->actingAs($user)->postJson('/api/shipments/bulk-create', [
            'shipments' => [
                [
                    'order_id' => $order1->id,
                    'courier_name' => 'Shipmozo',
                    'length' => 10, 'width' => 10, 'height' => 10, 'weight' => 0.5,
                ],
                [
                    'order_id' => $order2->id,
                    'courier_name' => 'Shipmozo',
                    'length' => 10, 'width' => 10, 'height' => 10, 'weight' => 0.5,
                ],
            ],
        ]);

        $response->assertStatus(422);
        $response->assertJsonPath('success', false);
        $this->assertCount(2, $response->json('failed'));

        // Neither order should be booked
        $this->assertDatabaseHas('orders', [
            'id' => $order1->id,
            'shipment_status' => 'not_booked',
        ]);
        $this->assertDatabaseHas('orders', [
            'id' => $order2->id,
            'shipment_status' => 'not_booked',
        ]);
    }
}
