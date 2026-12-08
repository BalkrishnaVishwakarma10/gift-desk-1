<?php

declare(strict_types=1);

namespace Tests\Feature\Shipments;

use App\Models\MarutiAwb;
use App\Models\Order;
use App\Models\Project;
use App\Models\Setting;
use App\Models\User;
use App\Services\BlueDartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Mockery\MockInterface;
use Tests\TestCase;

final class ShipmentOperationsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->createAdminUser(['email' => 'admin@example.com']);
        $this->project = $this->createProject(['name' => 'Plantsguru project', 'code' => 'PG', 'client_name' => 'Self']);
    }

    public function test_it_displays_bulk_shipment_form(): void
    {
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

        $response = $this->actingAs($this->user)->get(route('orders.bulk-shipment', [
            'ids' => [$order1->id, $order2->id],
            'from' => 'orders',
        ]));

        $response->assertStatus(200);
        $response->assertSee('ORD-B1');
        $response->assertSee('Check Rates');
        $response->assertSee('Auto-Select Cheapest Courier');
        $response->assertSee('Rates not checked yet');
        $response->assertSee('Click "Check Rates" to fetch courier options', false);
    }

    public function test_it_checks_all_rates_for_multiple_orders(): void
    {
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

        $response = $this->actingAs($this->user)->post('/api/shipments/check-all-rates', [
            'orders' => [
                [
                    'id' => 1,
                    'length' => 10,
                    'width' => 10,
                    'height' => 10,
                    'weight' => 500,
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

        $response = $this->actingAs($this->user)->post('/api/shipments/bulk-create', [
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
            $body = $request->data();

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

        $response = $this->actingAs($this->user)->postJson('/api/shipments/bulk-create', [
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

        $this->assertDatabaseHas('orders', [
            'id' => $order2->id,
            'shipment_status' => 'not_booked',
        ]);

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

        $response = $this->actingAs($this->user)->postJson('/api/shipments/bulk-create', [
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

        $this->assertDatabaseHas('orders', [
            'id' => $order1->id,
            'shipment_status' => 'not_booked',
        ]);
        $this->assertDatabaseHas('orders', [
            'id' => $order2->id,
            'shipment_status' => 'not_booked',
        ]);
    }

    public function test_it_updates_statuses_to_cancelled_on_individual_shipment_cancellation(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-12345',
            'customer_name' => 'John Client',
            'order_date' => now(),
            'shipment_status' => 'booked',
            'printing_status' => 'generated',
            'shipping_cost' => 10,
            'amount' => 115,
        ]);

        $response = $this->actingAs($this->user)->post('/api/shipments/cancel', [
            'order_id' => $order->id,
        ]);

        $response->assertJson([
            'success' => true,
            'message' => 'Shipment booking cancelled successfully.',
        ]);

        $order->refresh();
        $this->assertEquals('cancelled', $order->shipment_status);
        $this->assertEquals('cancelled', $order->printing_status);
        $this->assertEquals(0.00, (float) $order->shipping_cost);
    }

    public function test_it_updates_statuses_to_cancelled_on_manifest_controller_cancellation(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-54321',
            'customer_name' => 'Jane Client',
            'order_date' => now(),
            'shipment_status' => 'booked',
            'printing_status' => 'printed',
            'shipping_cost' => 20,
            'amount' => 230,
        ]);

        $response = $this->actingAs($this->user)->post(route('manifest.order.cancel-booking', $order->warehouse_id ?? $order->id));

        $response->assertRedirect();
        $response->assertSessionHas('status', 'booking-cancelled');

        $order->refresh();
        $this->assertEquals('cancelled', $order->shipment_status);
        $this->assertEquals('cancelled', $order->printing_status);
        $this->assertEquals(0.00, (float) $order->shipping_cost);
    }

    public function test_it_updates_statuses_to_cancelled_on_manifest_controller_bulk_cancellation(): void
    {
        $order1 = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-00001',
            'customer_name' => 'Jane Client 1',
            'order_date' => now(),
            'shipment_status' => 'booked',
            'printing_status' => 'printed',
            'shipping_cost' => 20,
            'amount' => 230,
        ]);

        $order2 = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-00002',
            'customer_name' => 'Jane Client 2',
            'order_date' => now(),
            'shipment_status' => 'manifest_pending',
            'printing_status' => 'generated',
            'shipping_cost' => 30,
            'amount' => 345,
        ]);

        $response = $this->actingAs($this->user)->post(route('manifest.bulk-action'), [
            'ids' => [$order1->id, $order2->id],
            'bulk_action' => 'cancel_booking',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status', 'booking-cancelled');
        $response->assertSessionHas('bulk_count', 2);

        $order1->refresh();
        $this->assertEquals('cancelled', $order1->shipment_status);
        $this->assertEquals('cancelled', $order1->printing_status);
        $this->assertEquals(0.00, (float) $order1->shipping_cost);

        $order2->refresh();
        $this->assertEquals('cancelled', $order2->shipment_status);
        $this->assertEquals('cancelled', $order2->printing_status);
        $this->assertEquals(0.00, (float) $order2->shipping_cost);
    }

    public function test_it_allows_loading_cancelled_orders_for_rebooking(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-99999',
            'customer_name' => 'Cancelled Order Client',
            'order_date' => now(),
            'shipment_status' => 'cancelled',
            'shipping_cost' => 10,
            'amount' => 115,
        ]);

        $response = $this->actingAs($this->user)->get(route('orders.bulk-shipment', [
            'ids' => [$order->id],
        ]));

        $response->assertStatus(200);
    }

    public function test_it_cancels_shree_maruti_shipment_and_marks_awb_cancelled(): void
    {
        $awb = MarutiAwb::query()->create([
            'awb_number' => 'SMCS-CANCEL-123',
            'status' => 'used',
            'assigned_at' => now(),
        ]);

        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-MARUTI-123',
            'customer_name' => 'Maruti Client',
            'order_date' => now(),
            'shipment_status' => 'booked',
            'courier_name' => 'Shree Maruti',
            'awb_number' => 'SMCS-CANCEL-123',
            'amount' => 500,
        ]);

        $awb->update(['order_id' => $order->id]);

        Setting::setValue('courier_partners', json_encode([
            [
                'id' => 'shree-maruti-uuid-789',
                'name' => 'Shree Maruti',
                'is_active' => true,
                'active_environment' => 'test',
                'test' => [
                    'api_base_url' => 'https://bookingapis.innofulfill.com/shipment/clientbookingbeta_v6',
                    'token_key' => 'TEST_TOKEN_KEY',
                    'client_code' => 'TEST_CLIENT',
                ],
            ],
        ]));

        Http::fake([
            'https://growdesk.plantsguru.com/shipments/api/integrations/maruti/token/*' => Http::response([
                'token' => 'fake_token',
                'expires_at' => date('Y-m-d H:i:s', time() + 86400),
                'courier' => 'shree_maruti_v6',
            ], 200),
            '*/cancelbooking' => Http::response([
                'success' => '1',
                'message' => 'Data successfully cancelled.',
            ], 200),
        ]);

        $response = $this->actingAs($this->user)->post('/api/shipments/cancel', [
            'order_id' => $order->id,
            'reason' => 'Test cancellation',
        ]);

        $response->assertJson([
            'success' => true,
        ]);

        $order->refresh();
        $this->assertEquals('cancelled', $order->shipment_status);

        $awb->refresh();
        $this->assertEquals('cancelled', $awb->status);
        $this->assertEquals($order->id, $awb->order_id);
    }

    public function test_it_cancels_shipmozo_shipment(): void
    {
        Setting::setValue('courier_partners', json_encode([
            [
                'id' => 'shipmozo-1',
                'name' => 'Shipmozo',
                'is_active' => true,
                'active_environment' => 'test',
            ],
        ]));

        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-SHIPMOZO-999',
            'ship_id' => 'SHIPMOZO-INT-888',
            'reference_id' => 'REF-SHIPMOZO-888',
            'customer_name' => 'Shipmozo Client',
            'order_date' => now(),
            'shipment_status' => 'booked',
            'courier_name' => 'Shipmozo (Delhivery)',
            'awb_number' => 'AWB-SHIPMOZO-999',
            'amount' => 300,
        ]);

        Http::fake([
            '*/cancel-order' => Http::response([
                'result' => '1',
                'message' => 'Order cancelled successfully',
            ], 200),
        ]);

        $response = $this->actingAs($this->user)->post('/api/shipments/cancel', [
            'order_id' => $order->id,
        ]);

        $response->assertJson([
            'success' => true,
        ]);

        $order->refresh();
        $this->assertEquals('cancelled', $order->shipment_status);
        $this->assertNull($order->ship_id);
        $this->assertNull($order->reference_id);

        Http::assertSent(function (Request $request) {
            if (str_contains($request->url(), 'cancel-order')) {
                return $request['order_id'] === 'SHIPMOZO-INT-888';
            }

            return true;
        });
    }

    public function test_resolve_plant_items_calculates_quantities_matching_box_pack_size(): void
    {
        $project1 = Project::query()->create([
            'name' => 'Green Corporate Pack',
            'code' => 'GCP-01',
            'client_name' => 'Tech Corp',
            'status' => 'active',
            'product_name' => 'Jade Plant',
            'box_pack_size' => 10,
            'amount' => 1500.00,
        ]);

        $order1 = Order::query()->create([
            'project_id' => $project1->id,
            'order_number' => 'ORD-PACK-01',
            'order_date' => now()->toDateString(),
            'customer_name' => 'Alice Johnson',
            'customer_phone' => '9876543210',
            'shipping_address' => 'Plot 45, Hadapsar, Pune',
            'pincode' => '411028',
            'amount' => 1500.00,
            'length' => 20,
            'width' => 20,
            'height' => 20,
            'weight' => 1000,
        ]);

        $items1 = $order1->resolvePlantItems();
        $this->assertCount(1, $items1);
        $this->assertEquals('Jade Plant', $items1[0]['product_name']);
        $this->assertEquals(10, $items1[0]['quantity']);
        $this->assertEquals(150.00, $items1[0]['unit_price']);
        $this->assertEquals(1500.00, $items1[0]['line_total']);

        $project2 = Project::query()->create([
            'name' => 'Twin Plant Box',
            'code' => 'TPB-02',
            'client_name' => 'Design Studio',
            'status' => 'active',
            'plant_items' => [
                ['name' => 'Snake Plant', 'quantity' => 100],
                ['name' => 'Money Plant', 'quantity' => 100],
            ],
            'box_pack_size' => 10,
            'amount' => 2000.00,
        ]);

        $order2 = Order::query()->create([
            'project_id' => $project2->id,
            'order_number' => 'ORD-PACK-02',
            'order_date' => now()->toDateString(),
            'customer_name' => 'Bob Smith',
            'customer_phone' => '9876543211',
            'shipping_address' => 'Andheri West, Mumbai',
            'pincode' => '400053',
            'amount' => 2000.00,
            'length' => 25,
            'width' => 25,
            'height' => 25,
            'weight' => 1500,
        ]);

        $items2 = $order2->resolvePlantItems();
        $this->assertCount(2, $items2);
        $this->assertEquals('Snake Plant', $items2[0]['product_name']);
        $this->assertEquals(10, $items2[0]['quantity']);
        $this->assertEquals('Money Plant', $items2[1]['product_name']);
        $this->assertEquals(10, $items2[1]['quantity']);
        $totalVal = $items2[0]['line_total'] + $items2[1]['line_total'];
        $this->assertEquals(2000.00, $totalVal);
    }

    public function test_get_shipment_form_data_returns_all_plants_and_pack_size(): void
    {
        $project = Project::query()->create([
            'name' => 'Corporate Mega Box',
            'code' => 'CMB-01',
            'client_name' => 'Infosys',
            'status' => 'active',
            'plant_items' => [
                ['name' => 'Bonsai Ficus'],
                ['name' => 'Peace Lily'],
                ['name' => 'Haworthia'],
            ],
            'box_pack_size' => 6,
            'amount' => 1800.00,
        ]);

        $order = Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-MEGA-01',
            'order_date' => now()->toDateString(),
            'customer_name' => 'Rahul Verma',
            'customer_phone' => '9876543212',
            'shipping_address' => 'Electronic City, Bengaluru',
            'pincode' => '560100',
            'amount' => 1800.00,
            'length' => 30,
            'width' => 30,
            'height' => 30,
            'weight' => 2000,
        ]);

        $response = $this->actingAs($this->user)->getJson("/api/orders/{$order->id}/shipment-form");

        $response->assertOk();
        $response->assertJson([
            'order_number' => 'ORD-MEGA-01',
            'box_pack_size' => 6,
            'amount' => 1800.00,
        ]);

        $data = $response->json();
        $this->assertCount(3, $data['items']);
        $this->assertEquals('Bonsai Ficus', $data['items'][0]['product_name']);
        $this->assertEquals(6, $data['items'][0]['quantity']);
        $this->assertEquals('Peace Lily', $data['items'][1]['product_name']);
        $this->assertEquals(6, $data['items'][1]['quantity']);
        $this->assertEquals('Haworthia', $data['items'][2]['product_name']);
        $this->assertEquals(6, $data['items'][2]['quantity']);
    }

    public function test_create_shipment_saves_custom_selected_items_and_quantities(): void
    {
        $project = Project::query()->create([
            'name' => 'Diwali Gift Project',
            'code' => 'DGP-01',
            'client_name' => 'Reliance',
            'status' => 'active',
            'plant_items' => [
                ['name' => 'Aglaonema'],
                ['name' => 'Lucky Bamboo'],
            ],
            'box_pack_size' => 4,
            'amount' => 1600.00,
        ]);

        $order = Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-DIWALI-01',
            'order_date' => now()->toDateString(),
            'customer_name' => 'Pooja Sharma',
            'customer_phone' => '9876543213',
            'shipping_address' => '123 Marine Drive, Mumbai',
            'pincode' => '400001',
            'amount' => 1600.00,
            'length' => 20,
            'width' => 20,
            'height' => 20,
            'weight' => 1200,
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
                'active_environment' => 'test',
                'test' => [
                    'public_key' => 'test-id',
                    'private_key' => 'test-secret',
                    'client_code' => 'BOM00001',
                    'password' => 'test-jwt-token-123',
                ],
            ],
        ]));

        $this->mock(BlueDartService::class, function (MockInterface $mock) {
            $mock->shouldReceive('checkServiceability')
                ->andReturn(true);
            $mock->shouldReceive('getTransitTime')
                ->andReturn(['expected_delivery' => '3 Days']);
            $mock->shouldReceive('calculateRate')
                ->andReturn(['rate' => 120.00]);
            $mock->shouldReceive('generateWaybill')
                ->andReturn([
                    'success' => true,
                    'awb' => '77700011122',
                    'label_pdf_content' => null,
                    'raw_response' => ['AWBNo' => '77700011122'],
                ]);
        });

        $customSelectedItems = [
            [
                'product_name' => 'Aglaonema',
                'sku' => 'DGP-01-PLT-01',
                'quantity' => 3,
                'unit_price' => 400.00,
                'line_total' => 1200.00,
            ],
        ];

        $response = $this->actingAs($this->user)->postJson('/api/shipments/create', [
            'order_ids' => [$order->id],
            'courier_selection' => 'Blue Dart',
            'items' => $customSelectedItems,
        ]);

        $response->assertOk();
        $response->assertJson(['success' => true]);

        $order->refresh();
        $this->assertEquals('booked', $order->shipment_status);
        $this->assertCount(1, $order->items);
        $this->assertEquals('Aglaonema', $order->items->first()->product_name);
        $this->assertEquals(3, $order->items->first()->quantity);

        $log = $order->latest_shipment_log;
        $this->assertNotNull($log);
        $this->assertArrayHasKey('items', $log->metadata);
        $this->assertEquals('Aglaonema', $log->metadata['items'][0]['product_name']);
        $this->assertEquals(3, $log->metadata['items'][0]['quantity']);
    }

    public function test_bulk_shipment_automatically_syncs_stale_order_items_to_box_pack_size_and_total_amount(): void
    {
        $project = Project::query()->create([
            'name' => 'Bulk Sync Test Project',
            'code' => 'PRJ-BST',
            'client_name' => 'Acme Corp',
            'amount' => 245.00,
            'box_pack_size' => 10,
            'product_name' => 'Jade Plant (Small)',
        ]);

        $order = Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-SYNC-BULK-01',
            'customer_name' => 'Bulk Sync Customer',
            'customer_phone' => '9876543210',
            'order_date' => now(),
            'shipping_address' => '123 Bulk St, Pune',
            'pincode' => '411001',
            'city' => 'Pune',
            'amount' => 2450.00,
            'length' => 10,
            'width' => 10,
            'height' => 10,
            'weight' => 500,
        ]);

        // Manually introduce a stale item with quantity = 1 and line_total = 245 (mimicking old pre-fix data)
        $order->items()->delete();
        $order->items()->create([
            'product_name' => 'Jade Plant (Small)',
            'sku' => 'PRJ-BST-01',
            'quantity' => 1,
            'unit_price' => 245.00,
            'line_total' => 245.00,
        ]);

        $this->assertEquals(1, $order->items()->sum('quantity'));
        $this->assertEquals(245.00, (float) $order->items()->sum('line_total'));

        // Mock Blue Dart API responses
        Http::fake([
            'https://apigateway-uat.bluedart.com/in/transportation/token/v1/login*' => Http::response(['JWTToken' => 'fake-jwt-token-123'], 200),
            'https://apigateway-uat.bluedart.com/in/transportation/waybill/v1/GenerateWayBill*' => Http::response([
                'GenerateWayBillResult' => [
                    'IsError' => false,
                    'AWBNo' => '76662235999',
                    'DestinationArea' => 'PNQ',
                    'DestinationLocation' => 'PNQ',
                ],
            ], 200),
            'https://apigateway-uat.bluedart.com/in/transportation/waybill/v1/ImportData*' => Http::response([
                'ImportDataResult' => [
                    'IsError' => false,
                    'AWBNo' => '76662235999',
                ],
            ], 200),
            'https://apigateway-uat.bluedart.com/in/transportation/finder/v1/GetServicesforPincodeAndProduct*' => Http::response(['IsError' => false], 200),
            'https://apigateway-uat.bluedart.com/in/transportation/transit/v1/GetDomesticTransitTimeForPinCodeandProduct*' => Http::response([
                'GetDomesticTransitTimeForPinCodeandProductResult' => [
                    'ErrorMessage' => 'Valid',
                    'ExpectedDateDelivery' => '2026-10-20',
                    'ExpectedDatePOD' => '2026-10-20',
                    'ServiceCenter' => 'PNQ',
                    'IsError' => 'false',
                ],
            ], 200),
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
        ]), 'courier');

        // Submit via bulk shipment booking endpoint
        $response = $this->actingAs($this->user)->postJson('/api/shipments/bulk-create', [
            'shipments' => [
                [
                    'order_id' => $order->id,
                    'courier_name' => 'Blue Dart',
                    'length' => 10,
                    'width' => 10,
                    'height' => 10,
                    'weight' => 500,
                ],
            ],
        ]);

        $response->assertOk();
        $this->assertTrue($response->json('success'));

        // Verify order items were auto-synced to pack size 10 and full amount 2450!
        $order->refresh();
        $this->assertEquals('booked', $order->shipment_status);
        $this->assertEquals(10, $order->items->sum('quantity'));
        $this->assertEquals(2450.00, (float) $order->items->sum('line_total'));
        $this->assertEquals(2450.00, (float) $order->amount);
    }

    public function test_bulk_shipment_with_edited_box_pack_size_updates_quantities_and_total_price(): void
    {
        $project = Project::query()->create([
            'name' => 'Bulk Box Pack Resize Project',
            'code' => 'PRJ-BBPR',
            'client_name' => 'Acme Corp',
            'amount' => 800.00,
            'box_pack_size' => 4,
            'plant_items' => [
                ['name' => 'Snake Plant'],
                ['name' => 'Money Plant'],
            ],
        ]);

        $order1 = Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-BULK-PACK-01',
            'customer_name' => 'Customer One',
            'customer_phone' => '9876543210',
            'order_date' => now(),
            'shipping_address' => '123 Bulk St, Pune',
            'pincode' => '411001',
            'city' => 'Pune',
            'amount' => 800.00,
            'length' => 20,
            'width' => 15,
            'height' => 15,
            'weight' => 1000,
        ]);

        // Bulk shipment screen renders editable box pack size input and initial value
        $this->actingAs($this->user)->get(route('orders.bulk-shipment', ['ids' => [$order1->id]]))
            ->assertOk()
            ->assertSee("bulk-pack-size-{$order1->id}")
            ->assertSee("bulk-order-amount-{$order1->id}")
            ->assertDontSee('edit-bulk-pack-modal')
            ->assertDontSee('openBulkPackModal');

        Http::fake([
            'https://apigateway-uat.bluedart.com/in/transportation/token/v1/login*' => Http::response(['JWTToken' => 'fake-jwt-token-123'], 200),
            'https://apigateway-uat.bluedart.com/in/transportation/waybill/v1/GenerateWayBill*' => Http::response([
                'GenerateWayBillResult' => [
                    'IsError' => false,
                    'AWBNo' => '76662236001',
                    'DestinationArea' => 'PNQ',
                    'DestinationLocation' => 'PNQ',
                ],
            ], 200),
            'https://apigateway-uat.bluedart.com/in/transportation/waybill/v1/ImportData*' => Http::response([
                'ImportDataResult' => [
                    'IsError' => false,
                    'AWBNo' => '76662236001',
                ],
            ], 200),
            'https://apigateway-uat.bluedart.com/in/transportation/finder/v1/GetServicesforPincodeAndProduct*' => Http::response(['IsError' => false], 200),
            'https://apigateway-uat.bluedart.com/in/transportation/transit/v1/GetDomesticTransitTimeForPinCodeandProduct*' => Http::response([
                'GetDomesticTransitTimeForPinCodeandProductResult' => [
                    'ErrorMessage' => 'Valid',
                    'ExpectedDateDelivery' => '2026-10-20',
                    'ExpectedDatePOD' => '2026-10-20',
                    'ServiceCenter' => 'PNQ',
                    'IsError' => 'false',
                ],
            ], 200),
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
        ]), 'courier');

        // Increase box pack size from 4 to 6 during bulk booking (6 each * ₹100 = ₹1200)
        $response = $this->actingAs($this->user)->postJson('/api/shipments/bulk-create', [
            'shipments' => [
                [
                    'order_id' => $order1->id,
                    'courier_name' => 'Blue Dart',
                    'length' => 20,
                    'width' => 15,
                    'height' => 15,
                    'weight' => 1200,
                    'box_pack_size' => 6,
                ],
            ],
        ]);

        $response->assertOk();
        $this->assertTrue($response->json('success'));

        $order1->refresh();
        $this->assertEquals('booked', $order1->shipment_status);
        $this->assertCount(2, $order1->items);
        $this->assertEquals(12, (int) $order1->items->sum('quantity'));
        $this->assertEquals(1200.00, (float) $order1->items->sum('line_total'));
        $this->assertEquals(1200.00, (float) $order1->amount);

        // Project's default box_pack_size should stay 4
        $project->refresh();
        $this->assertEquals(4, (int) $project->box_pack_size);

        $log = $order1->latest_shipment_log;
        $this->assertNotNull($log);
        $this->assertEquals(6, $log->metadata['box_pack_size'] ?? null);
    }

    public function test_single_manual_and_bulk_booking_update_only_order_items_and_never_mutate_project(): void
    {
        $project = Project::query()->create([
            'name' => 'Isolation Master Box Project',
            'code' => 'ISO-01',
            'client_name' => 'Test Client',
            'amount' => 800.00,
            'box_pack_size' => 4,
            'plant_items' => [
                ['name' => 'Snake Plant'],
                ['name' => 'Money Plant'],
            ],
        ]);

        $singleOrder = Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-ISO-SINGLE',
            'customer_name' => 'Single User',
            'customer_phone' => '9876543210',
            'order_date' => now(),
            'shipping_address' => '123 St, Pune',
            'pincode' => '411001',
            'city' => 'Pune',
            'amount' => 800.00,
            'length' => 20,
            'width' => 15,
            'height' => 15,
            'weight' => 1000,
        ]);

        $manualOrder = Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-ISO-MANUAL',
            'customer_name' => 'Manual User',
            'customer_phone' => '9876543211',
            'order_date' => now(),
            'shipping_address' => '456 St, Pune',
            'pincode' => '411001',
            'city' => 'Pune',
            'amount' => 800.00,
            'length' => 20,
            'width' => 15,
            'height' => 15,
            'weight' => 1000,
        ]);

        $bulkOrder = Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-ISO-BULK',
            'customer_name' => 'Bulk User',
            'customer_phone' => '9876543212',
            'order_date' => now(),
            'shipping_address' => '789 St, Pune',
            'pincode' => '411001',
            'city' => 'Pune',
            'amount' => 800.00,
            'length' => 20,
            'width' => 15,
            'height' => 15,
            'weight' => 1000,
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
        ]), 'courier');

        Http::fake([
            'https://apigateway-uat.bluedart.com/in/transportation/token/v1/login*' => Http::response(['JWTToken' => 'fake-jwt-token-123'], 200),
            'https://apigateway-uat.bluedart.com/in/transportation/waybill/v1/GenerateWayBill*' => Http::response([
                'GenerateWayBillResult' => [
                    'IsError' => false,
                    'AWBNo' => '76669990001',
                    'DestinationArea' => 'PNQ',
                    'DestinationLocation' => 'PNQ',
                ],
            ], 200),
            'https://apigateway-uat.bluedart.com/in/transportation/waybill/v1/ImportData*' => Http::response([
                'ImportDataResult' => ['IsError' => false, 'AWBNo' => '76669990001'],
            ], 200),
            'https://apigateway-uat.bluedart.com/in/transportation/finder/v1/GetServicesforPincodeAndProduct*' => Http::response(['IsError' => false], 200),
            'https://apigateway-uat.bluedart.com/in/transportation/transit/v1/GetDomesticTransitTimeForPinCodeandProduct*' => Http::response([
                'GetDomesticTransitTimeForPinCodeandProductResult' => [
                    'ErrorMessage' => 'Valid',
                    'ExpectedDateDelivery' => '2026-10-20',
                    'ExpectedDatePOD' => '2026-10-20',
                    'ServiceCenter' => 'PNQ',
                    'IsError' => 'false',
                ],
            ], 200),
        ]);

        // 1. Single Booking: remove Money Plant, bump Snake Plant from 4 -> 6 (₹600)
        $this->actingAs($this->user)->postJson('/api/shipments/create', [
            'order_ids' => [$singleOrder->id],
            'courier_selection' => 'Blue Dart',
            'items' => [
                ['product_name' => 'Snake Plant', 'sku' => 'ISO-01-01', 'quantity' => 6, 'unit_price' => 100.00, 'line_total' => 600.00],
            ],
        ])->assertOk();

        // Single shipment page resolves the updated order items (not stale project defaults)
        $this->actingAs($this->user)->get(route('orders.shipment.form', $singleOrder))
            ->assertOk()
            ->assertSee('600.00');

        // 2. Manual Booking: customize both plants differently (7 + 4 = 11 -> ₹1,100)
        $this->actingAs($this->user)->postJson(route('orders.manual-booking', $manualOrder), [
            'courier_name' => 'Blue Dart',
            'awb_number' => 'MAN-ISO-002',
            'items' => [
                ['product_name' => 'Snake Plant', 'sku' => 'ISO-01-01', 'quantity' => 7, 'unit_price' => 100.00, 'line_total' => 700.00],
                ['product_name' => 'Money Plant', 'sku' => 'ISO-01-02', 'quantity' => 4, 'unit_price' => 100.00, 'line_total' => 400.00],
            ],
        ])->assertOk();

        // 3. Bulk Booking: remove Snake Plant, set Money Plant to 9 (₹900)
        $this->actingAs($this->user)->postJson('/api/shipments/bulk-create', [
            'shipments' => [
                [
                    'order_id' => $bulkOrder->id,
                    'courier_name' => 'Blue Dart',
                    'length' => 20,
                    'width' => 15,
                    'height' => 15,
                    'weight' => 1000,
                    'items' => [
                        ['product_name' => 'Money Plant', 'sku' => 'ISO-01-02', 'quantity' => 9, 'unit_price' => 100.00, 'line_total' => 900.00],
                    ],
                ],
            ],
        ])->assertOk();

        $singleOrder->refresh();
        $manualOrder->refresh();
        $bulkOrder->refresh();
        $project->refresh();

        $this->assertCount(1, $singleOrder->items);
        $this->assertEquals(6, (int) $singleOrder->items->sum('quantity'));
        $this->assertEquals(600.00, (float) $singleOrder->amount);

        $this->assertCount(2, $manualOrder->items);
        $this->assertEquals(11, (int) $manualOrder->items->sum('quantity'));
        $this->assertEquals(1100.00, (float) $manualOrder->amount);

        $this->assertCount(1, $bulkOrder->items);
        $this->assertEquals(9, (int) $bulkOrder->items->sum('quantity'));
        $this->assertEquals(900.00, (float) $bulkOrder->amount);

        // Project must remain untouched
        $this->assertEquals(4, (int) $project->box_pack_size);
        $this->assertEquals(800.00, (float) $project->amount);
        $this->assertCount(2, $project->plant_items);
    }
}

