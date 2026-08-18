<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Project;
use App\Models\User;
use App\Services\BlueDartService;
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
        \App\Models\Setting::updateOrCreate(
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
                    'active_environment' => 'test'
                ],
                [
                    'id' => 2,
                    'name' => 'Shipmozo',
                    'is_active' => true,
                    'public_key' => 'mock_public_key',
                    'private_key' => 'mock_private_key',
                    'active_environment' => 'test'
                ]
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
            ->expectsOutput("Syncing Order #ORD-1001 (AWB: BLUE-8888999900)...")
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
                    ]
                ]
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

        $this->mock(\App\Services\ShipmozoService::class, function (MockInterface $mock) {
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
                    ]
                ]
            ]);

        $order->refresh();
        $this->assertSame('delivered', $order->shipment_status);
    }
}
