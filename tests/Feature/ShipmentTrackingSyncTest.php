<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Project;
use App\Models\Setting;
use App\Models\User;
use App\Services\BlueDartService;
use App\Services\ShipmozoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Mockery\MockInterface;
use Tests\TestCase;

final class ShipmentTrackingSyncTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Project $project;

    private Order $order;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::query()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => Hash::make('password123'),
        ]);

        $this->project = Project::query()->create([
            'name' => 'Plantsguru Project',
            'code' => 'PP-01',
            'client_name' => 'Plantsguru Client',
            'status' => 'active',
        ]);

        // Seed courier partner settings
        Setting::updateOrCreate(
            ['key' => 'courier_partners'],
            ['value' => json_encode([
                [
                    'id' => 1,
                    'name' => 'Blue Dart',
                    'is_active' => true,
                    'public_key' => 'mock_client_id',
                    'private_key' => 'mock_client_secret',
                    'origin_area' => 'PNQ',
                    'client_code' => '123456',
                    'licence_key' => 'mock_licence_key',
                    'login_id' => 'mock_login_id',
                    'active_environment' => 'test',
                ],
                [
                    'id' => 2,
                    'name' => 'Shipmozo',
                    'is_active' => true,
                    'public_key' => 'mock_public_key',
                    'private_key' => 'mock_private_key',
                    'active_environment' => 'test',
                ],
            ])]
        );
    }

    public function test_it_syncs_tracking_status_to_delivered_via_artisan_command(): void
    {
        // Setup order manifested with Blue Dart
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-1001',
            'customer_name' => 'John Doe',
            'order_date' => '2026-07-22',
            'status' => 'confirmed',
            'shipment_status' => 'manifested',
            'courier_name' => 'Blue Dart',
        ]);

        $order->shipmentLogs()->create([
            'shipment_status' => 'manifested',
            'tracking_number' => 'BLUE-8888999900',
            'courier_name' => 'Blue Dart',
            'remarks' => 'Shipment manifested.',
        ]);

        $this->mock(BlueDartService::class, function (MockInterface $mock) {
            $mock->shouldReceive('trackShipment')
                ->once()
                ->andReturn([
                    'success' => true,
                    'status' => 'Shipment Delivered successfully',
                    'raw_response' => ['status' => 'DELIVERED'],
                ]);
        });

        // Run sync command
        $this->artisan('shipment:sync-tracking')
            ->expectsOutput('Starting tracking status sync...')
            ->expectsOutput('Found 1 shipments to check.')
            ->expectsOutput('Syncing Order #ORD-1001 (AWB: BLUE-8888999900)...')
            ->expectsOutput("-> Status updated from 'manifested' to 'delivered'")
            ->expectsOutput('Sync complete. Updated 1 order shipment statuses.')
            ->assertExitCode(0);

        $order->refresh();
        $this->assertSame('delivered', $order->shipment_status);
        $this->assertDatabaseHas('shipment_status', [
            'order_id' => $order->id,
            'status' => 'delivered',
        ]);
    }

    public function test_it_syncs_tracking_status_via_controller_endpoint(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-1002',
            'customer_name' => 'Jane Doe',
            'order_date' => '2026-07-22',
            'status' => 'confirmed',
            'shipment_status' => 'manifested',
            'courier_name' => 'Blue Dart',
        ]);

        $order->shipmentLogs()->create([
            'shipment_status' => 'manifested',
            'tracking_number' => 'BLUE-9999000011',
            'courier_name' => 'Blue Dart',
            'remarks' => 'Shipment manifested.',
        ]);

        $this->mock(BlueDartService::class, function (MockInterface $mock) {
            $mock->shouldReceive('trackShipment')
                ->once()
                ->andReturn([
                    'success' => true,
                    'status' => 'Returned to Origin (RTO)',
                    'raw_response' => ['status' => 'RTO'],
                ]);
        });

        $response = $this->actingAs($this->user)
            ->postJson('/api/shipments/sync-tracking', [
                'order_id' => $order->id,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'results' => [
                    [
                        'order_id' => $order->id,
                        'order_number' => 'ORD-1002',
                        'status' => 'RTO',
                    ],
                ],
            ]);

        $order->refresh();
        $this->assertSame('RTO', $order->shipment_status);
    }

    public function test_it_syncs_shipmozo_tracking_status_via_controller_endpoint(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-1003',
            'customer_name' => 'Bob Smith',
            'order_date' => '2026-07-22',
            'status' => 'confirmed',
            'shipment_status' => 'manifested',
            'courier_name' => 'Shipmozo',
        ]);

        $order->shipmentLogs()->create([
            'shipment_status' => 'manifested',
            'tracking_number' => 'MOZO-9999000022',
            'courier_name' => 'Shipmozo',
            'remarks' => 'Shipment manifested.',
        ]);

        $this->mock(ShipmozoService::class, function (MockInterface $mock) {
            $mock->shouldReceive('trackShipment')
                ->once()
                ->andReturn([
                    'success' => true,
                    'status' => 'Shipment Delivered',
                    'raw_response' => ['status' => 'DELIVERED'],
                ]);
        });

        $response = $this->actingAs($this->user)
            ->postJson('/api/shipments/sync-tracking', [
                'order_id' => $order->id,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'results' => [
                    [
                        'order_id' => $order->id,
                        'order_number' => 'ORD-1003',
                        'status' => 'delivered',
                    ],
                ],
            ]);

        $order->refresh();
        $this->assertSame('delivered', $order->shipment_status);
    }

    public function test_it_refreshes_tracking_for_manifested_and_in_transit_orders_only_via_orders_refresh_tracking_endpoint(): void
    {
        // 1. Manifested order (should be refreshed)
        $manifestedOrder = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-MANIFESTED-1',
            'customer_name' => 'Manifested Customer',
            'order_date' => '2026-07-22',
            'status' => 'confirmed',
            'shipment_status' => 'manifested',
            'courier_name' => 'Blue Dart',
        ]);
        $manifestedOrder->shipmentLogs()->create([
            'shipment_status' => 'manifested',
            'tracking_number' => 'BLUE-MANIFESTED-1',
            'courier_name' => 'Blue Dart',
        ]);

        // 2. In-transit order (should be refreshed)
        $inTransitOrder = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-INTRANSIT-2',
            'customer_name' => 'InTransit Customer',
            'order_date' => '2026-07-22',
            'status' => 'confirmed',
            'shipment_status' => 'in_transit',
            'courier_name' => 'Shipmozo',
        ]);
        $inTransitOrder->shipmentLogs()->create([
            'shipment_status' => 'in_transit',
            'tracking_number' => 'MOZO-INTRANSIT-2',
            'courier_name' => 'Shipmozo',
        ]);

        // 3. Booked order (should NOT be refreshed)
        $bookedOrder = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-BOOKED-3',
            'customer_name' => 'Booked Customer',
            'order_date' => '2026-07-22',
            'status' => 'confirmed',
            'shipment_status' => 'booked',
            'courier_name' => 'Blue Dart',
        ]);
        $bookedOrder->shipmentLogs()->create([
            'shipment_status' => 'booked',
            'tracking_number' => 'BLUE-BOOKED-3',
            'courier_name' => 'Blue Dart',
        ]);

        // 4. Delivered order (should NOT be refreshed)
        $deliveredOrder = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-DELIVERED-4',
            'customer_name' => 'Delivered Customer',
            'order_date' => '2026-07-22',
            'status' => 'confirmed',
            'shipment_status' => 'delivered',
            'courier_name' => 'Blue Dart',
        ]);
        $deliveredOrder->shipmentLogs()->create([
            'shipment_status' => 'delivered',
            'tracking_number' => 'BLUE-DELIVERED-4',
            'courier_name' => 'Blue Dart',
        ]);

        // 5. Not booked order (should NOT be refreshed)
        $notBookedOrder = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-PENDING-5',
            'customer_name' => 'Pending Customer',
            'order_date' => '2026-07-22',
            'status' => 'pending',
            'shipment_status' => 'not_booked',
        ]);

        $this->mock(BlueDartService::class, function (MockInterface $mock) {
            $mock->shouldReceive('trackShipment')
                ->once()
                ->withArgs(function ($partner, $awb) {
                    return $awb === 'BLUE-MANIFESTED-1';
                })
                ->andReturn([
                    'success' => true,
                    'status' => 'In Transit to Destination',
                    'raw_response' => ['status' => 'IN_TRANSIT'],
                ]);
        });

        $this->mock(ShipmozoService::class, function (MockInterface $mock) {
            $mock->shouldReceive('trackShipment')
                ->once()
                ->withArgs(function ($partner, $awb) {
                    return $awb === 'MOZO-INTRANSIT-2';
                })
                ->andReturn([
                    'success' => true,
                    'status' => 'Shipment Delivered',
                    'raw_response' => ['status' => 'DELIVERED'],
                ]);
        });

        $response = $this->actingAs($this->user)
            ->postJson('/orders/refresh-tracking');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'total' => 2,
                'updated' => 2,
            ]);

        $manifestedOrder->refresh();
        $inTransitOrder->refresh();
        $bookedOrder->refresh();
        $deliveredOrder->refresh();
        $notBookedOrder->refresh();

        $this->assertSame('in_transit', $manifestedOrder->shipment_status);
        $this->assertSame('delivered', $inTransitOrder->shipment_status);
        $this->assertSame('booked', $bookedOrder->shipment_status);
        $this->assertSame('delivered', $deliveredOrder->shipment_status);
        $this->assertSame('not_booked', $notBookedOrder->shipment_status);
    }

    public function test_it_handles_no_manifested_or_in_transit_orders(): void
    {
        $response = $this->actingAs($this->user)
            ->postJson('/orders/refresh-tracking');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'total' => 0,
                'updated' => 0,
                'message' => 'No manifested or in-transit orders found to refresh.',
            ]);
    }

    public function test_it_handles_unchanged_status_when_refreshing_tracking(): void
    {
        $inTransitOrder = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-INTRANSIT-SAME',
            'customer_name' => 'Same Status Customer',
            'order_date' => '2026-07-22',
            'status' => 'confirmed',
            'shipment_status' => 'in_transit',
            'courier_name' => 'Blue Dart',
        ]);
        $inTransitOrder->shipmentLogs()->create([
            'shipment_status' => 'in_transit',
            'tracking_number' => 'BLUE-SAME-1',
            'courier_name' => 'Blue Dart',
        ]);

        $this->mock(BlueDartService::class, function (MockInterface $mock) {
            $mock->shouldReceive('trackShipment')
                ->once()
                ->andReturn([
                    'success' => true,
                    'status' => 'In Transit',
                    'raw_response' => ['status' => 'IN_TRANSIT'],
                ]);
        });

        $response = $this->actingAs($this->user)
            ->postJson('/orders/refresh-tracking');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'total' => 1,
                'updated' => 0,
            ]);

        $inTransitOrder->refresh();
        $this->assertSame('in_transit', $inTransitOrder->shipment_status);
    }
}
