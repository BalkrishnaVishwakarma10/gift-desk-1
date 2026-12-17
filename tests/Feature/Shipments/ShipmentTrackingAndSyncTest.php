<?php

declare(strict_types=1);

namespace Tests\Feature\Shipments;

use App\Enums\NormalizedShipmentStatus;
use App\Models\Order;
use App\Models\Project;
use App\Models\Setting;
use App\Models\User;
use App\Services\BlueDartService;
use App\Services\Dashboard\DashboardService;
use App\Services\Orders\OrderService;
use App\Services\ShipmozoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Mockery\MockInterface;
use Tests\TestCase;

final class ShipmentTrackingAndSyncTest extends TestCase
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
            'awb_number' => 'BLUE-MANIFESTED-1',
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
            'awb_number' => 'MOZO-INTRANSIT-2',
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
            'awb_number' => 'BLUE-BOOKED-3',
        ]);
        $bookedOrder->shipmentLogs()->create([
            'shipment_status' => 'booked',
            'tracking_number' => 'BLUE-BOOKED-3',
            'courier_name' => 'Blue Dart',
        ]);

        // 4. Manifest pending order (should NOT be refreshed)
        $manifestPendingOrder = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-MFTPEND-4',
            'customer_name' => 'Pending Manifest Customer',
            'order_date' => '2026-07-22',
            'status' => 'confirmed',
            'shipment_status' => 'manifest_pending',
            'courier_name' => 'Blue Dart',
            'awb_number' => 'BLUE-MFTPEND-4',
        ]);

        // 5. Not booked / pending order (should NOT be refreshed)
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
        $manifestPendingOrder->refresh();
        $notBookedOrder->refresh();

        $this->assertSame('in_transit', $manifestedOrder->shipment_status);
        $this->assertSame('delivered', $inTransitOrder->shipment_status);
        $this->assertSame('booked', $bookedOrder->shipment_status);
        $this->assertSame('manifest_pending', $manifestPendingOrder->shipment_status);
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

    public function test_it_does_not_update_shipment_status_when_tracking_returns_error(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-ERR-TEST-1',
            'customer_name' => 'Error Test Customer',
            'order_date' => '2026-07-22',
            'status' => 'confirmed',
            'shipment_status' => 'manifested',
            'courier_name' => 'Blue Dart',
            'awb_number' => '53690873176',
        ]);
        $order->shipmentLogs()->create([
            'shipment_status' => 'manifested',
            'tracking_number' => '53690873176',
            'courier_name' => 'Blue Dart',
        ]);

        $this->mock(BlueDartService::class, function (MockInterface $mock) {
            $mock->shouldReceive('trackShipment')
                ->once()
                ->andReturn([
                    'success' => false,
                    'status' => 'Unknown',
                    'message' => 'Not able to track shipment: License Mismatch',
                    'raw_response' => ['ShipmentData' => ['Error' => 'License Mismatch']],
                ]);
        });

        $response = $this->actingAs($this->user)
            ->postJson('/api/shipments/track', [
                'order_id' => $order->id,
                'awb' => '53690873176',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => false,
                'message' => 'Not able to track shipment: License Mismatch',
                'status' => 'manifested',
            ]);

        $order->refresh();
        $this->assertSame('manifested', $order->shipment_status);
    }

    public function test_it_updates_shipment_status_when_tracking_returns_no_error(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-SUCCESS-TEST-1',
            'customer_name' => 'Success Test Customer',
            'order_date' => '2026-07-22',
            'status' => 'confirmed',
            'shipment_status' => 'manifested',
            'courier_name' => 'Blue Dart',
            'awb_number' => '53690873176',
        ]);
        $order->shipmentLogs()->create([
            'shipment_status' => 'manifested',
            'tracking_number' => '53690873176',
            'courier_name' => 'Blue Dart',
        ]);

        $this->mock(BlueDartService::class, function (MockInterface $mock) {
            $mock->shouldReceive('trackShipment')
                ->andReturn([
                    'success' => true,
                    'status' => 'In Transit',
                    'scans' => [
                        [
                            'Scan' => 'Shipment Connected to Hub',
                            'ScanDate' => '04-Oct-2026',
                            'ScanTime' => '14:30',
                            'ScannedLocation' => 'PUNE HUB',
                        ],
                    ],
                    'raw_response' => [
                        'ShipmentData' => [
                            'Shipment' => [
                                [
                                    'Status' => 'In Transit',
                                    'Scans' => [
                                        [
                                            'ScanDetail' => [
                                                'Scan' => 'Shipment Connected to Hub',
                                                'ScanDate' => '04-Oct-2026',
                                                'ScanTime' => '14:30',
                                                'ScannedLocation' => 'PUNE HUB',
                                            ],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ]);
        });

        $response = $this->actingAs($this->user)
            ->postJson('/api/shipments/track', [
                'order_id' => $order->id,
                'awb' => '53690873176',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'status' => 'in_transit',
            ]);

        $order->refresh();
        $this->assertSame('in_transit', $order->shipment_status);
    }

    public function test_it_parses_live_bluedart_tracking_response_payload(): void
    {
        $raw = json_decode('{"ShipmentData":{"Shipment":[{"PickUpDate":"03 October 2026","Origin":"PUNE, INDIA","Status":"In Transit. Await delivery information","Destination":"PATNA, INDIA","SenderName":"Harendra","StatusTime":"","RefNo":"INTH285","DestionationAreaCode":"PAT","CustomerCode":"065041","ProductType":"Non Documents","Service":"Surface Line","WaybillNo":"53690851395","Weight":"16.0","ExpectedDelivery":"09 October 2026","OriginAreaCode":"PNQ","StatusType":"IT","PickUpTime":"1100","ToAttention":"Abinav Kumar","Prodcode":"E","CustomerName":"MIXER LABS IT SERVICES PVT LTD","Scans":[{"ScanDetail":{"ScanType":"UD","ScannedLocation":"HINJEWADI WAREHOUSE, KONDHWA, MAHARASHTRA","ScanCode":"003","ScanDate":"05-Oct-2026","Scan":"SHIPMENT FURTHER CONNECTED ","ScanTime":"13:05","ScanGroupType":"S"}},{"ScanDetail":{"ScanType":"UD","ScannedLocation":"HINJEWADI WAREHOUSE, KONDHWA, MAHARASHTRA","ScanCode":"001","ScanDate":"04-Oct-2026","Scan":"SHIPMENT ARRIVED ","ScanTime":"23:54","ScanGroupType":"S"}},{"ScanDetail":{"ScanType":"UD","ScannedLocation":"HINJEWADI WAREHOUSE, KONDHWA, MAHARASHTRA","ScanCode":"014","ScanDate":"04-Oct-2026","Scan":"PAPER WORK INSCAN ","ScanTime":"23:14","ScanGroupType":"S"}},{"ScanDetail":{"ScanType":"UD","ScannedLocation":"URULIKANCHAN, URULIKANCHAN, MAHARASHTRA","ScanCode":"001","ScanDate":"03-Oct-2026","Scan":"SHIPMENT ARRIVED ","ScanTime":"16:16","ScanGroupType":"S"}},{"ScanDetail":{"ScanType":"PU","ScannedLocation":"MAGARPATTA CITY PUD, PUNE, MAHARASHTRA","ScanCode":"030","ScanDate":"03-Oct-2026","Scan":"Online shipment booked ","ScanTime":"12:48","ScanGroupType":"S"}}]}]}}', true);

        $blueDartService = resolve(BlueDartService::class);
        $result = $blueDartService->parseTrackingResponse($raw, '53690851395', true);

        $this->assertTrue($result['success']);
        $this->assertSame('In Transit', $result['status']);
        $this->assertCount(5, $result['scans']);
        $this->assertSame('SHIPMENT FURTHER CONNECTED', $result['scans'][0]['Scan']);
        $this->assertSame('HINJEWADI WAREHOUSE, KONDHWA, MAHARASHTRA', $result['scans'][0]['ScannedLocation']);
    }

    public function test_it_scopes_refresh_tracking_to_active_project_in_session(): void
    {
        $projectA = Project::query()->create([
            'name' => 'Project Alpha',
            'code' => 'PA-01',
            'client_name' => 'Client A',
            'status' => 'active',
        ]);

        $projectB = Project::query()->create([
            'name' => 'Project Beta',
            'code' => 'PB-01',
            'client_name' => 'Client B',
            'status' => 'active',
        ]);

        $orderA = Order::query()->create([
            'project_id' => $projectA->id,
            'order_number' => 'ORD-ALPHA-1',
            'customer_name' => 'Customer A',
            'order_date' => '2026-10-08',
            'status' => 'confirmed',
            'shipment_status' => 'in_transit',
            'courier_name' => 'Blue Dart',
            'awb_number' => 'AWB-ALPHA-1',
        ]);

        $orderB = Order::query()->create([
            'project_id' => $projectB->id,
            'order_number' => 'ORD-BETA-1',
            'customer_name' => 'Customer B',
            'order_date' => '2026-10-08',
            'status' => 'confirmed',
            'shipment_status' => 'in_transit',
            'courier_name' => 'Blue Dart',
            'awb_number' => 'AWB-BETA-1',
        ]);

        $this->mock(BlueDartService::class, function (MockInterface $mock) {
            $mock->shouldReceive('trackShipment')
                ->once()
                ->withArgs(fn ($partner, $awb) => $awb === 'AWB-ALPHA-1')
                ->andReturn([
                    'success' => true,
                    'status' => 'In Transit',
                    'raw_response' => ['status' => 'IN_TRANSIT'],
                ]);
        });

        $response = $this->actingAs($this->user)
            ->withSession(['active_project_id' => $projectA->id])
            ->postJson('/orders/refresh-tracking');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'total' => 1,
            ]);

        $this->assertStringContainsString('Project Alpha', (string) $response->json('message'));
    }

    public function test_it_scopes_refresh_tracking_to_requested_project_id(): void
    {
        $projectA = Project::query()->create([
            'name' => 'Project Alpha 2',
            'code' => 'PA-02',
            'client_name' => 'Client A',
            'status' => 'active',
        ]);

        $projectB = Project::query()->create([
            'name' => 'Project Beta 2',
            'code' => 'PB-02',
            'client_name' => 'Client B',
            'status' => 'active',
        ]);

        $orderA = Order::query()->create([
            'project_id' => $projectA->id,
            'order_number' => 'ORD-ALPHA-2',
            'customer_name' => 'Customer A',
            'order_date' => '2026-10-08',
            'status' => 'confirmed',
            'shipment_status' => 'in_transit',
            'courier_name' => 'Blue Dart',
            'awb_number' => 'AWB-ALPHA-2',
        ]);

        $orderB = Order::query()->create([
            'project_id' => $projectB->id,
            'order_number' => 'ORD-BETA-2',
            'customer_name' => 'Customer B',
            'order_date' => '2026-10-08',
            'status' => 'confirmed',
            'shipment_status' => 'in_transit',
            'courier_name' => 'Blue Dart',
            'awb_number' => 'AWB-BETA-2',
        ]);

        $this->mock(BlueDartService::class, function (MockInterface $mock) {
            $mock->shouldReceive('trackShipment')
                ->once()
                ->withArgs(fn ($partner, $awb) => $awb === 'AWB-BETA-2')
                ->andReturn([
                    'success' => true,
                    'status' => 'In Transit',
                    'raw_response' => ['status' => 'IN_TRANSIT'],
                ]);
        });

        $response = $this->actingAs($this->user)
            ->postJson('/orders/refresh-tracking', [
                'project_id' => $projectB->id,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'total' => 1,
            ]);

        $this->assertStringContainsString('Project Beta 2', (string) $response->json('message'));
    }

    public function test_ofd_and_ndr_are_in_shipment_sequence_and_normalized_enum(): void
    {
        $this->assertContains('ofd', OrderService::SHIPMENT_SEQUENCE);
        $this->assertContains('ndr', OrderService::SHIPMENT_SEQUENCE);

        $this->assertSame('ofd', NormalizedShipmentStatus::OUT_FOR_DELIVERY->toOrderShipmentStatus());
        $this->assertSame(NormalizedShipmentStatus::OUT_FOR_DELIVERY, NormalizedShipmentStatus::fromRawStatus('Call placed to consignee'));
        $this->assertSame('ndr', NormalizedShipmentStatus::DELIVERY_ATTEMPTED->toOrderShipmentStatus());
        $this->assertSame('ndr', NormalizedShipmentStatus::UNDELIVERED->toOrderShipmentStatus());
    }

    public function test_tracking_url_attribute_resolves_for_various_statuses_and_couriers(): void
    {
        // 1. Maruti order in transit
        $orderMaruti = new Order([
            'awb_number' => '123456789',
            'courier_name' => 'Shree Maruti',
            'shipment_status' => 'in_transit',
        ]);
        $this->assertSame('123456789', $orderMaruti->awb_number);
        $this->assertStringContainsString('shreemaruticourier.com', $orderMaruti->tracking_url);
        $this->assertStringContainsString('123456789', $orderMaruti->tracking_url);

        // 2. BlueDart order out for delivery
        $orderBlueDart = new Order([
            'awb_number' => '987654321',
            'courier_name' => 'Blue Dart',
            'shipment_status' => 'ofd',
        ]);
        $this->assertStringContainsString('bluedart.com', $orderBlueDart->tracking_url);
        $this->assertStringContainsString('987654321', $orderBlueDart->tracking_url);

        // 3. Shipmozo order with NDR
        $orderShipmozo = new Order([
            'awb_number' => 'SMZ001122',
            'courier_name' => 'Shipmozo',
            'shipment_status' => 'ndr',
        ]);
        $this->assertStringContainsString('shipmozo.com', $orderShipmozo->tracking_url);
        $this->assertStringContainsString('SMZ001122', $orderShipmozo->tracking_url);

        // 4. Order without awb returns '#'
        $orderEmpty = new Order([
            'shipment_status' => 'not_booked',
        ]);
        $this->assertSame('#', $orderEmpty->tracking_url);
    }

    public function test_export_headers_contain_label_status(): void
    {
        $user = $this->createAdminUser(['email' => 'admin_export@example.com']);

        $project = $this->createProject([
            'name' => 'Test Project',
            'code' => 'TP-01',
            'client_name' => 'Client',
            'status' => 'active',
        ]);

        Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-LBL-01',
            'customer_name' => 'Test Customer',
            'order_date' => '2026-07-01',
            'status' => 'pending',
            'printing_status' => 'generated',
            'shipment_status' => 'ofd',
            'awb_number' => 'AWB12345',
            'courier_name' => 'Shree Maruti',
            'length' => 10, 'width' => 10, 'height' => 10, 'weight' => 500,
        ]);

        $response = $this->actingAs($user)->post(route('orders.export-report'), [
            'project_id' => 'all',
            'shipment_status' => 'all',
        ]);

        $response->assertStatus(200);
        $content = $response->streamedContent();

        $this->assertStringContainsString('Label Status', $content);
        $this->assertStringNotContainsString('Printing Status', $content);
    }

    public function test_dashboard_service_returns_ofd_and_ndr_formatted_labels(): void
    {
        $project = $this->createProject([
            'name' => 'Project DB',
            'code' => 'PDB-01',
            'client_name' => 'Client',
            'status' => 'active',
        ]);

        Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-OFD-1',
            'customer_name' => 'Customer 1',
            'order_date' => '2026-07-01',
            'status' => 'pending',
            'shipment_status' => 'ofd',
            'length' => 10, 'width' => 10, 'height' => 10, 'weight' => 500,
        ]);

        Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-NDR-1',
            'customer_name' => 'Customer 2',
            'order_date' => '2026-07-01',
            'status' => 'pending',
            'shipment_status' => 'ndr',
            'length' => 10, 'width' => 10, 'height' => 10, 'weight' => 500,
        ]);

        $service = resolve(DashboardService::class);
        $statusBreakdown = collect($service->shipmentStatus())->pluck('label')->all();

        $this->assertContains('Out for Delivery', $statusBreakdown);
        $this->assertContains('NDR (Non-Delivery Report)', $statusBreakdown);
    }

    public function test_orders_index_view_renders_label_header_and_tracking_link(): void
    {
        $user = $this->createAdminUser(['email' => 'mgr@example.com']);

        $project = $this->createProject([
            'name' => 'Gift Project',
            'code' => 'GP-01',
            'client_name' => 'Client',
            'status' => 'active',
        ]);

        Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-TRK-99',
            'customer_name' => 'Rohan Sharma',
            'order_date' => '2026-07-01',
            'status' => 'pending',
            'printing_status' => 'printed',
            'shipment_status' => 'in_transit',
            'awb_number' => 'MARUTI7788',
            'courier_name' => 'Shree Maruti',
            'length' => 10, 'width' => 10, 'height' => 10, 'weight' => 500,
        ]);

        $response = $this->actingAs($user)->get(route('orders.index'));

        $response->assertStatus(200);
        $response->assertSee('id="label-filter-btn"', false);
        $response->assertDontSee('All Printing');
        $response->assertSee('MARUTI7788');
        $response->assertSee('https://www.shreemaruticourier.com/track-consignment/?consignment_no=MARUTI7788', false);
    }

    public function test_it_recognizes_rto_in_transit_even_when_latest_scan_is_intermediate_movement(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-RTO-DELHIVERY',
            'customer_name' => 'Akshaydev V',
            'order_date' => '2026-10-02',
            'status' => 'processing',
            'shipment_status' => 'in_transit',
            'awb_number' => '22785510668312',
            'courier_name' => 'Delhivery',
        ]);

        $order->shipmentLogs()->create([
            'shipment_status' => 'in_transit',
            'tracking_number' => '22785510668312',
            'courier_name' => 'Delhivery',
            'remarks' => 'Shipment in transit.',
        ]);

        $this->mock(ShipmozoService::class, function (MockInterface $mock) {
            $mock->shouldReceive('trackShipment')
                ->once()
                ->andReturn([
                    'success' => true,
                    'status' => 'In Transit',
                    'raw_response' => [
                        'data' => [
                            'scan_detail' => [
                                [
                                    'status' => 'Bag Removed',
                                    'location' => 'Pune_BhamboliMIDC_H (Maharashtra)',
                                    'datetime' => '2026-10-16 05:33:33',
                                ],
                                [
                                    'status' => 'Bag Added To Trip',
                                    'location' => 'Pune_BhamboliMIDC_H (Maharashtra)',
                                    'datetime' => '2026-10-16 05:33:32',
                                ],
                                [
                                    'status' => 'Vehicle delayed - Controllable',
                                    'location' => 'Mangalore_Katipalla_H (Karnataka)',
                                    'datetime' => '2026-10-14 12:55:12',
                                ],
                                [
                                    'status' => 'Code verified cancellation',
                                    'location' => 'Kozhikode_Central_H (Kerala)',
                                    'datetime' => '2026-10-12 12:33:28',
                                ],
                                [
                                    'status' => 'Out for delivery',
                                    'location' => 'Kozhikode_Central_H (Kerala)',
                                    'datetime' => '2026-10-12 11:08:19',
                                ],
                            ],
                        ],
                    ],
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
                        'order_number' => 'ORD-RTO-DELHIVERY',
                        'status' => 'RTO',
                    ],
                ],
            ]);

        $order->refresh();
        $this->assertSame('RTO', $order->shipment_status);
        $this->assertSame('RETURNED', $order->normalized_shipment_status);
        $this->assertFalse((bool) $order->is_stuck);
        $this->assertSame('Pune_BhamboliMIDC_H (Maharashtra)', $order->current_location);
    }

    public function test_rto_delivered_is_in_shipment_sequence_and_passes_update_status(): void
    {
        $this->assertContains('rto_delivered', \App\Services\Orders\OrderService::SHIPMENT_SEQUENCE);

        $order = Order::factory()->create([
            'project_id' => $this->project->id,
            'shipment_status' => 'RTO',
            'status' => 'pending',
        ]);

        $shipmentService = app(\App\Services\Shipment\ShipmentService::class);
        $updated = $shipmentService->updateStatus($order, 'rto_delivered', 'Delivered back to warehouse');

        $this->assertSame('rto_delivered', $updated->shipment_status);
        $this->assertSame('pending', $updated->status);
    }

    public function test_out_for_delivery_or_undelivered_on_rto_shipment_does_not_become_rto_delivered(): void
    {
        $shipmentService = app(\App\Services\Shipment\ShipmentService::class);
        $mapMethod = new \ReflectionMethod(\App\Services\Shipment\ShipmentService::class, 'mapTrackingStatus');
        $mapMethod->setAccessible(true);

        // 1. "Out for Delivery" or "OFD" must remain RTO, NOT rto_delivered
        $statusOfd = $mapMethod->invoke($shipmentService, 'Out for Delivery', 'RTO', false, []);
        $this->assertSame('RTO', $statusOfd);

        $statusRtoOfd = $mapMethod->invoke($shipmentService, 'RTO Out for Delivery', 'RTO', false, []);
        $this->assertSame('RTO', $statusRtoOfd);

        // 2. "Undelivered" or "RTO Undelivered" must remain RTO, NOT rto_delivered
        $statusUndelivered = $mapMethod->invoke($shipmentService, 'Undelivered', 'RTO', false, []);
        $this->assertSame('RTO', $statusUndelivered);

        $statusRtoUndelivered = $mapMethod->invoke($shipmentService, 'RTO Undelivered', 'RTO', false, []);
        $this->assertSame('RTO', $statusRtoUndelivered);

        // 3. Positive completed return statuses MUST become rto_delivered
        $statusRtoDelivered = $mapMethod->invoke($shipmentService, 'RTO Delivered', 'RTO', false, []);
        $this->assertSame('rto_delivered', $statusRtoDelivered);

        $statusReturnDelivered = $mapMethod->invoke($shipmentService, 'Return Delivered', 'RTO', false, []);
        $this->assertSame('rto_delivered', $statusReturnDelivered);

        $statusDeliveredToOrigin = $mapMethod->invoke($shipmentService, 'Delivered to Origin', 'RTO', false, []);
        $this->assertSame('rto_delivered', $statusDeliveredToOrigin);
    }

    public function test_courier_parsers_reject_undelivered_from_rto_delivered(): void
    {
        $maruti = app(\App\Services\ShreeMarutiService::class);
        $marutiMethod = new \ReflectionMethod(\App\Services\ShreeMarutiService::class, 'parseTrackingResponse');
        $marutiMethod->setAccessible(true);

        $v6MarutiUndelivered = [
            'data' => [
                'statuses' => [
                    ['label' => 'RTO Undelivered', 'statusCode' => 'RTO', 'timestamp' => '2026-10-27 10:00:00', 'status' => 'RTO Undelivered'],
                ],
                'latest' => ['statusCode' => 'RTO', 'status' => 'RTO Undelivered'],
            ],
        ];
        $parsedMaruti = $marutiMethod->invoke($maruti, $v6MarutiUndelivered, true);
        $this->assertSame('RTO', $parsedMaruti['status']);

        $blueDart = app(\App\Services\BlueDartService::class);
        $bdMethod = new \ReflectionMethod(\App\Services\BlueDartService::class, 'parseTrackingResponse');
        $bdMethod->setAccessible(true);

        $bdUndelivered = [
            'Shipment' => [
                'Status' => 'RTO Undelivered',
                'Scans' => ['ScanDetail' => [['Scan' => 'RTO Undelivered', 'ScanDate' => '27-Oct-2026', 'ScanTime' => '10:00', 'ScannedLocation' => 'BOM']]],
            ],
        ];
        $parsedBd = $bdMethod->invoke($blueDart, $bdUndelivered, true);
        $this->assertSame('RTO', $parsedBd['status']);

        $bdDelivered = [
            'Shipment' => [
                'Status' => 'RTO Delivered',
                'Scans' => ['ScanDetail' => [['Scan' => 'RTO Delivered', 'ScanDate' => '27-Oct-2026', 'ScanTime' => '10:00', 'ScannedLocation' => 'BOM']]],
            ],
        ];
        $parsedBdDelivered = $bdMethod->invoke($blueDart, $bdDelivered, true);
        $this->assertSame('RTO Delivered', $parsedBdDelivered['status']);
    }

    public function test_shipmozo_reattempt_and_consignee_delivery_after_refusal_updates_rto_order_to_delivered(): void
    {
        \App\Models\Setting::updateOrCreate(
            ['key' => 'courier_partners'],
            ['value' => json_encode([
                [
                    'name' => 'Shipmozo',
                    'environment' => 'production',
                    'api_key' => 'test-public',
                    'secret_key' => 'test-private',
                    'active' => true,
                ],
            ])]
        );

        // Simulate order already marked rto_delivered / RTO after initial consignee refusal
        $order = Order::factory()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-REATTEMPT-DELIVERED',
            'courier_name' => 'Shipmozo',
            'awb_number' => '22785599999999',
            'shipment_status' => 'rto_delivered',
            'status' => 'pending',
        ]);

        \Illuminate\Support\Facades\Http::fake([
            '*track-order*' => \Illuminate\Support\Facades\Http::response([
                'result' => '1',
                'message' => 'Success',
                'data' => [
                    'awb_number' => '22785599999999',
                    'order_status' => 'DELIVERED',
                    'current_status' => 'Delivered to consignee - Code Verified delivery',
                    'scan_detail' => [
                        [
                            'date' => '2026-12-16 08:10:00',
                            'status' => 'Delivered to consignee - Code Verified delivery',
                            'location' => 'Jaipur_Bhakrota_L (Rajasthan)',
                        ],
                        [
                            'date' => '2026-12-16 05:19:00',
                            'status' => 'Out for delivery',
                            'location' => 'Jaipur_Bhakrota_L (Rajasthan)',
                        ],
                        [
                            'date' => '2026-12-15 17:06:00',
                            'status' => "Reattempt as per Client's instruction",
                            'location' => 'Jaipur_Bhakrota_L (Rajasthan)',
                        ],
                        [
                            'date' => '2026-12-15 13:04:00',
                            'status' => 'Consignee refused to accept/order cancelled',
                            'location' => 'Jaipur_Bhakrota_L (Rajasthan)',
                        ],
                    ],
                ],
            ], 200),
        ]);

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
                        'order_number' => 'ORD-REATTEMPT-DELIVERED',
                        'status' => 'delivered',
                    ],
                ],
            ]);

        $order->refresh();
        $this->assertSame('delivered', $order->shipment_status);
        $this->assertSame('completed', $order->status);
        $this->assertSame('DELIVERED', $order->normalized_shipment_status);

        // Intermediate sync while Out for delivery after reattempt should resolve to ofd (not RTO)
        $shipmentService = app(\App\Services\Shipment\ShipmentService::class);
        $mapMethod = new \ReflectionMethod(\App\Services\Shipment\ShipmentService::class, 'mapTrackingStatus');
        $mapMethod->setAccessible(true);
        $ofdStatus = $mapMethod->invoke($shipmentService, 'Out for delivery', 'RTO', true, [
            'data' => [
                'scan_detail' => [
                    ['date' => '2026-12-16 05:19:00', 'status' => 'Out for delivery', 'location' => 'Jaipur_Bhakrota_L'],
                    ['date' => '2026-12-15 17:06:00', 'status' => "Reattempt as per Client's instruction", 'location' => 'Jaipur_Bhakrota_L'],
                    ['date' => '2026-12-15 13:04:00', 'status' => 'Consignee refused to accept/order cancelled', 'location' => 'Jaipur_Bhakrota_L'],
                ],
            ],
        ]);
        $this->assertSame('ofd', $ofdStatus);
    }
}

