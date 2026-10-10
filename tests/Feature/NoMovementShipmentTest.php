<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Project;
use App\Models\Setting;
use App\Models\User;
use App\Repositories\Eloquent\OrderRepository;
use App\Services\BlueDartService;
use App\Services\Shipment\ShipmentMovementAnalyzer;
use App\Services\Shipment\ShipmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Mockery\MockInterface;
use Tests\TestCase;

final class NoMovementShipmentTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Project $project;

    private ShipmentMovementAnalyzer $analyzer;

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

        $this->analyzer = resolve(ShipmentMovementAnalyzer::class);
    }

    public function test_condition_1_it_flags_shipment_stuck_at_same_location(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-STUCK-01',
            'customer_name' => 'Alice',
            'order_date' => '2026-07-20',
            'status' => 'confirmed',
            'shipment_status' => 'in_transit',
            'courier_name' => 'Blue Dart',
            'awb_number' => 'BD-1001',
        ]);

        $scans = [
            [
                'Scan' => 'Arrived at Mumbai Hub',
                'ScanDate' => now()->subHours(52)->format('d-M-Y'),
                'ScanTime' => now()->subHours(52)->format('H:i'),
                'ScannedLocation' => 'Mumbai Hub',
            ],
        ];

        $analysis = $this->analyzer->analyzeAndApply($order, [
            'status' => 'In Transit',
            'scans' => $scans,
            'ShipmentData' => ['Scans' => ['ScanDetail' => $scans]],
        ], 'Blue Dart');

        $this->assertTrue($analysis['is_stuck']);
        $this->assertStringContainsString('Mumbai Hub', $analysis['stuck_reason']);
        $this->assertStringContainsString('No movement', $analysis['stuck_reason']);
        $this->assertSame('Mumbai Hub', $order->fresh()->current_location);
        $this->assertTrue($order->fresh()->is_stuck);
    }

    public function test_condition_2_it_flags_repeated_in_out_scans_at_same_location(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-LOOP-SCAN',
            'customer_name' => 'Bob',
            'order_date' => '2026-07-20',
            'status' => 'confirmed',
            'shipment_status' => 'in_transit',
            'courier_name' => 'Blue Dart',
            'awb_number' => 'BD-2002',
        ]);

        $scans = [
            ['Scan' => 'Arrival Scan', 'ScannedLocation' => 'Pune Hub', 'ScanDate' => now()->subHours(10)->format('d-M-Y'), 'ScanTime' => now()->subHours(10)->format('H:i')],
            ['Scan' => 'Departed from Facility', 'ScannedLocation' => 'Pune Hub', 'ScanDate' => now()->subHours(8)->format('d-M-Y'), 'ScanTime' => now()->subHours(8)->format('H:i')],
            ['Scan' => 'Arrival Scan', 'ScannedLocation' => 'Pune Hub', 'ScanDate' => now()->subHours(4)->format('d-M-Y'), 'ScanTime' => now()->subHours(4)->format('H:i')],
            ['Scan' => 'Departed from Facility', 'ScannedLocation' => 'Pune Hub', 'ScanDate' => now()->subHours(1)->format('d-M-Y'), 'ScanTime' => now()->subHours(1)->format('H:i')],
        ];

        $analysis = $this->analyzer->analyzeAndApply($order, [
            'status' => 'In Transit',
            'scans' => $scans,
            'ShipmentData' => ['Scans' => ['ScanDetail' => $scans]],
        ], 'Blue Dart');

        $this->assertTrue($analysis['is_stuck']);
        $this->assertStringContainsString('Repeated IN/OUT scans at Pune Hub', $analysis['stuck_reason']);
    }

    public function test_shipmozo_does_not_flag_distinct_raw_scans_at_same_location_as_stuck(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-MOZO-GUWAHATI',
            'customer_name' => 'Assam Customer',
            'order_date' => '2026-10-08',
            'status' => 'confirmed',
            'shipment_status' => 'in_transit',
            'courier_name' => 'Shipmozo',
            'awb_number' => 'MOZO-987654',
        ]);

        // Real-world Shipmozo scan sequence from user at Guwahati hub:
        $events = [
            [
                'activity' => 'Trip Arrived',
                'location' => 'Guwahati_KaliPahar_GW (Assam)',
                'date' => now()->subHours(10)->toIso8601String(),
            ],
            [
                'activity' => 'Bag Received at Facility',
                'location' => 'Guwahati_KaliPahar_GW (Assam)',
                'date' => now()->subHours(9)->toIso8601String(),
            ],
            [
                'activity' => 'Shipment Received at Facility',
                'location' => 'Guwahati_KaliPahar_GW (Assam)',
                'date' => now()->subHours(8)->toIso8601String(),
            ],
            [
                'activity' => 'Out for delivery',
                'location' => 'Guwahati_KaliPahar_GW (Assam)',
                'date' => now()->subHours(4)->toIso8601String(),
            ],
            [
                'activity' => 'Call placed to consignee',
                'location' => 'Guwahati_KaliPahar_GW (Assam)',
                'date' => now()->subHours(2)->toIso8601String(),
            ],
        ];

        $analysis = $this->analyzer->analyzeAndApply($order, [
            'status' => 'Out for Delivery',
            'events' => $events,
        ], 'Shipmozo');

        $this->assertFalse($analysis['is_stuck']);
        $this->assertNull($analysis['stuck_reason']);
        $this->assertFalse($order->fresh()->is_stuck);
        $this->assertSame('Guwahati_KaliPahar_GW (Assam)', $order->fresh()->current_location);
    }

    public function test_shipmozo_flags_repeated_identical_raw_status_at_same_location_as_stuck(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-MOZO-REPEATED-RAW',
            'customer_name' => 'Assam Customer',
            'order_date' => '2026-10-08',
            'status' => 'confirmed',
            'shipment_status' => 'in_transit',
            'courier_name' => 'Shipmozo',
            'awb_number' => 'MOZO-112233',
        ]);

        $events = [
            [
                'activity' => 'Bag Received at Facility',
                'location' => 'Guwahati_KaliPahar_GW (Assam)',
                'date' => now()->subHours(8)->toIso8601String(),
            ],
            [
                'activity' => 'Bag Received at Facility',
                'location' => 'Guwahati_KaliPahar_GW (Assam)',
                'date' => now()->subHours(5)->toIso8601String(),
            ],
            [
                'activity' => 'Bag Received at Facility',
                'location' => 'Guwahati_KaliPahar_GW (Assam)',
                'date' => now()->subHours(2)->toIso8601String(),
            ],
        ];

        $analysis = $this->analyzer->analyzeAndApply($order, [
            'status' => 'In Transit',
            'events' => $events,
        ], 'Shipmozo');

        $this->assertTrue($analysis['is_stuck']);
        $this->assertStringContainsString('Repeated identical scans (Bag Received At Facility) at Guwahati_KaliPahar_GW (Assam) (3 times)', $analysis['stuck_reason']);
        $this->assertTrue($order->fresh()->is_stuck);
    }

    public function test_delhivery_same_location_progressing_statuses_not_flagged_as_stuck(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-DELHIVERY-PROGRESS',
            'customer_name' => 'John Doe',
            'order_date' => '2026-10-06',
            'status' => 'confirmed',
            'shipment_status' => 'in_transit',
            'courier_name' => 'Delhivery',
            'awb_number' => 'DELH-998877',
        ]);

        // Real Delhivery sequence from user image: Trip Arrived -> Bag Received -> Bag Added -> Vehicle Departed
        $scans = [
            [
                'Scan' => 'Trip Arrived',
                'ScannedLocation' => 'Pune_BhamboliMIDC_H (Maharashtra)',
                'ScanDateTime' => now()->subHours(8)->toIso8601String(),
            ],
            [
                'Scan' => 'Bag Received at Facility',
                'ScannedLocation' => 'Pune_BhamboliMIDC_H (Maharashtra)',
                'ScanDateTime' => now()->subHours(6)->toIso8601String(),
            ],
            [
                'Scan' => 'Bag Added To Trip',
                'ScannedLocation' => 'Pune_BhamboliMIDC_H (Maharashtra)',
                'ScanDateTime' => now()->subHours(4)->toIso8601String(),
            ],
            [
                'Scan' => 'Vehicle Departed',
                'ScannedLocation' => 'Pune_BhamboliMIDC_H (Maharashtra)',
                'ScanDateTime' => now()->subHours(1)->toIso8601String(),
            ],
        ];

        $analysis = $this->analyzer->analyzeAndApply($order, [
            'status' => 'In Transit',
            'scans' => $scans,
        ], 'Delhivery');

        $this->assertFalse($analysis['is_stuck']);
        $this->assertNull($analysis['stuck_reason']);
        $this->assertFalse($order->fresh()->is_stuck);
        $this->assertSame('Pune_BhamboliMIDC_H (Maharashtra)', $order->fresh()->current_location);
    }

    public function test_same_location_repeated_identical_statuses_are_flagged_as_stuck(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-REPEATED-STATUS',
            'customer_name' => 'Jane Doe',
            'order_date' => '2026-10-06',
            'status' => 'confirmed',
            'shipment_status' => 'in_transit',
            'courier_name' => 'Delhivery',
            'awb_number' => 'DELH-112233',
        ]);

        $scans = [
            [
                'Scan' => 'Bag Received at Facility',
                'ScannedLocation' => 'Pune_BhamboliMIDC_H',
                'ScanDateTime' => now()->subHours(10)->toIso8601String(),
            ],
            [
                'Scan' => 'Bag Received at Facility',
                'ScannedLocation' => 'Pune_BhamboliMIDC_H',
                'ScanDateTime' => now()->subHours(6)->toIso8601String(),
            ],
            [
                'Scan' => 'Bag Received at Facility',
                'ScannedLocation' => 'Pune_BhamboliMIDC_H',
                'ScanDateTime' => now()->subHours(2)->toIso8601String(),
            ],
        ];

        $analysis = $this->analyzer->analyzeAndApply($order, [
            'status' => 'In Transit',
            'scans' => $scans,
        ], 'Delhivery');

        $this->assertTrue($analysis['is_stuck']);
        $this->assertStringContainsString('Repeated identical scans', $analysis['stuck_reason']);
        $this->assertStringContainsString('Pune_BhamboliMIDC_H', $analysis['stuck_reason']);
        $this->assertTrue($order->fresh()->is_stuck);
    }

    public function test_condition_3_it_flags_non_delivery_exception_status_held_too_long(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-EXCEPTION-30',
            'customer_name' => 'Charlie',
            'order_date' => '2026-07-20',
            'status' => 'confirmed',
            'shipment_status' => 'in_transit',
            'courier_name' => 'Shree Maruti',
            'awb_number' => 'SM-3003',
        ]);

        $statuses = [
            [
                'statusCode' => 'UNDELIVERED',
                'description' => 'Delivery Attempted - Customer Address Incomplete',
                'location' => 'Delhi Branch',
                'timestamp' => now()->subHours(36)->toIso8601String(),
            ],
        ];

        $analysis = $this->analyzer->analyzeAndApply($order, [
            'status' => 'Undelivered',
            'statuses' => $statuses,
        ], 'Shree Maruti');

        $this->assertTrue($analysis['is_stuck']);
        $this->assertStringContainsString('DELIVERY ATTEMPTED', $analysis['stuck_reason']);
    }

    public function test_condition_4_it_flags_no_tracking_updates_beyond_threshold(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-SILENT-40',
            'customer_name' => 'David',
            'order_date' => '2026-07-20',
            'status' => 'confirmed',
            'shipment_status' => 'in_transit',
            'courier_name' => 'Blue Dart',
            'awb_number' => 'BD-4004',
            'last_tracking_at' => now()->subHours(48),
        ]);

        $scans = [
            [
                'Scan' => 'Item Dispatched from Sort Facility',
                'ScanDate' => now()->subHours(48)->format('d-M-Y'),
                'ScanTime' => now()->subHours(48)->format('H:i'),
                'ScannedLocation' => 'Nagpur Hub',
            ],
        ];

        $analysis = $this->analyzer->analyzeAndApply($order, [
            'status' => 'In Transit',
            'scans' => $scans,
        ], 'Blue Dart');

        $this->assertTrue($analysis['is_stuck']);
        $this->assertTrue(collect($analysis['all_reasons'])->contains(fn ($r) => str_contains($r, 'No tracking update')));

        // When no scans / location reported and last tracking was 48h ago
        $orderNoLoc = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-SILENT-NO-LOC',
            'customer_name' => 'David 2',
            'order_date' => '2026-07-20',
            'status' => 'confirmed',
            'shipment_status' => 'in_transit',
            'courier_name' => 'Blue Dart',
            'awb_number' => 'BD-4004B',
            'last_tracking_at' => now()->subHours(48),
        ]);

        $analysisNoLoc = $this->analyzer->analyzeAndApply($orderNoLoc, [
            'status' => 'In Transit',
            'scans' => [],
        ], 'Blue Dart');
        $this->assertTrue($analysisNoLoc['is_stuck']);
        $this->assertStringContainsString('No tracking update', $analysisNoLoc['stuck_reason']);
    }

    public function test_condition_5_it_flags_overdue_expected_delivery_date(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-OVERDUE-50',
            'customer_name' => 'Emma',
            'order_date' => '2026-07-20',
            'status' => 'confirmed',
            'shipment_status' => 'in_transit',
            'courier_name' => 'Blue Dart',
            'awb_number' => 'BD-5005',
            'expected_delivery_at' => now()->subDays(3),
        ]);

        $scans = [
            [
                'Scan' => 'In Transit to Destination',
                'ScanDate' => now()->subHours(12)->format('d-M-Y'),
                'ScanTime' => now()->subHours(12)->format('H:i'),
                'ScannedLocation' => 'Jaipur Hub',
            ],
        ];

        $analysis = $this->analyzer->analyzeAndApply($order, [
            'status' => 'In Transit',
            'expected_delivery' => now()->subDays(3)->toDateString(),
            'scans' => $scans,
        ], 'Blue Dart');

        $this->assertTrue($analysis['is_stuck']);
        $this->assertStringContainsString('Expected delivery exceeded', $analysis['stuck_reason']);
    }

    public function test_condition_6_it_detects_location_movement_loop(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-LOOP-60',
            'customer_name' => 'Frank',
            'order_date' => '2026-07-20',
            'status' => 'confirmed',
            'shipment_status' => 'in_transit',
            'courier_name' => 'Shipmozo',
            'awb_number' => 'MOZO-6006',
        ]);

        $activities = [
            ['activity' => 'Departed', 'location' => 'Pune', 'date' => now()->subHours(20)->toIso8601String()],
            ['activity' => 'Arrived', 'location' => 'Mumbai', 'date' => now()->subHours(16)->toIso8601String()],
            ['activity' => 'Departed', 'location' => 'Pune', 'date' => now()->subHours(10)->toIso8601String()],
            ['activity' => 'Arrived', 'location' => 'Mumbai', 'date' => now()->subHours(2)->toIso8601String()],
        ];

        $analysis = $this->analyzer->analyzeAndApply($order, [
            'status' => 'In Transit',
            'events' => $activities,
        ], 'Shipmozo');

        $this->assertTrue($analysis['is_stuck']);
        $this->assertStringContainsString('Movement loop detected', $analysis['stuck_reason']);
        $this->assertStringContainsString('Pune → Mumbai → Pune → Mumbai', $analysis['stuck_reason']);
    }

    public function test_it_excludes_terminal_delivered_and_cancelled_shipments_from_stuck_flag(): void
    {
        $deliveredOrder = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-DELIVERED',
            'customer_name' => 'Grace',
            'order_date' => '2026-07-20',
            'status' => 'confirmed',
            'shipment_status' => 'delivered',
            'courier_name' => 'Blue Dart',
            'awb_number' => 'BD-7777',
            'is_stuck' => false,
        ]);

        $scans = [
            [
                'Scan' => 'Shipment Delivered to Consignee',
                'ScanDate' => now()->subDays(5)->format('d-M-Y'),
                'ScanTime' => '11:00',
                'ScannedLocation' => 'Mumbai',
            ],
        ];

        $analysis = $this->analyzer->analyzeAndApply($deliveredOrder, [
            'status' => 'Delivered',
            'scans' => $scans,
        ], 'Blue Dart');

        $this->assertFalse($analysis['is_stuck']);
        $this->assertNull($analysis['stuck_reason']);
        $this->assertFalse($deliveredOrder->fresh()->is_stuck);
    }

    public function test_it_filters_no_movement_shipments_in_order_repository(): void
    {
        // 1. Stuck order (In Transit + is_stuck = true)
        $stuckOrder = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-STUCK-FILTER-1',
            'customer_name' => 'Stuck User',
            'order_date' => '2026-07-22',
            'status' => 'confirmed',
            'shipment_status' => 'in_transit',
            'is_stuck' => true,
            'stuck_reason' => 'No movement at Mumbai Hub for 52 hrs',
            'current_location' => 'Mumbai Hub',
        ]);

        // 2. Normal moving order (In Transit + is_stuck = false)
        $normalOrder = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-NORMAL-FILTER-2',
            'customer_name' => 'Normal User',
            'order_date' => '2026-07-22',
            'status' => 'confirmed',
            'shipment_status' => 'in_transit',
            'is_stuck' => false,
        ]);

        // 3. Delivered order (is_stuck = false, shipment_status = delivered)
        $deliveredOrder = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-DELIVERED-3',
            'customer_name' => 'Delivered User',
            'order_date' => '2026-07-22',
            'status' => 'confirmed',
            'shipment_status' => 'delivered',
            'is_stuck' => false,
        ]);

        $repo = resolve(OrderRepository::class);

        // Filter by movement_filter = 'no_movement'
        $results = $repo->search(['movement_filter' => 'no_movement']);
        $this->assertTrue($results->contains('id', $stuckOrder->id));
        $this->assertFalse($results->contains('id', $normalOrder->id));
        $this->assertFalse($results->contains('id', $deliveredOrder->id));

        // Filter by shipment_status = 'no_movement'
        $results2 = $repo->search(['shipment_status' => 'no_movement']);
        $this->assertTrue($results2->contains('id', $stuckOrder->id));
        $this->assertFalse($results2->contains('id', $normalOrder->id));
    }

    public function test_it_renders_stuck_shipment_filter_and_alert_badge_in_orders_view(): void
    {
        $stuckOrder = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-VIEW-STUCK-99',
            'customer_name' => 'Test UI Stuck',
            'order_date' => '2026-07-22',
            'status' => 'confirmed',
            'shipment_status' => 'in_transit',
            'courier_name' => 'Blue Dart',
            'awb_number' => 'BD-998877',
            'is_stuck' => true,
            'stuck_reason' => 'No movement for 52 hrs',
            'current_location' => 'Mumbai Hub',
        ]);

        $stuckOrder->shipmentLogs()->create([
            'shipment_status' => 'in_transit',
            'tracking_number' => 'BD-998877',
            'courier_name' => 'Blue Dart',
            'remarks' => 'Live tracking sync',
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('orders.index', ['shipment_status' => 'no_movement']));

        $response->assertStatus(200);
        $response->assertSee('ORD-VIEW-STUCK-99');
        $response->assertSee('No movement for 52 hrs');
        $response->assertSee('Mumbai Hub');
        $response->assertSee('No Movement');
    }

    public function test_it_respects_custom_configured_thresholds(): void
    {
        // Set custom threshold: same location hours = 10 (instead of default 24)
        Setting::setValue('tracking_thresholds', json_encode([
            'same_location_hours' => 10,
            'no_tracking_hours' => 12,
        ]));

        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-CUSTOM-THRESH',
            'customer_name' => 'Threshold User',
            'order_date' => '2026-07-22',
            'status' => 'confirmed',
            'shipment_status' => 'in_transit',
            'courier_name' => 'Blue Dart',
            'awb_number' => 'BD-THRESH-1',
        ]);

        $scans = [
            [
                'Scan' => 'Arrived at Pune Hub',
                'ScanDate' => now()->subHours(15)->format('d-M-Y'),
                'ScanTime' => now()->subHours(15)->format('H:i'),
                'ScannedLocation' => 'Pune Hub',
            ],
        ];

        $analysis = $this->analyzer->analyzeAndApply($order, [
            'status' => 'In Transit',
            'scans' => $scans,
        ], 'Blue Dart');

        $this->assertTrue($analysis['is_stuck']);
        $this->assertStringContainsString('Pune Hub', $analysis['stuck_reason']);
        $this->assertStringContainsString('15 hrs', $analysis['stuck_reason']);
    }

    public function test_it_displays_stuck_shipment_details_on_order_show_page(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-SHOW-STUCK-10',
            'customer_name' => 'Show Page User',
            'order_date' => '2026-07-22',
            'status' => 'confirmed',
            'shipment_status' => 'in_transit',
            'courier_name' => 'Blue Dart',
            'awb_number' => 'BD-SHOW-100',
            'is_stuck' => true,
            'stuck_reason' => 'No movement at Pune Hub for 30 hrs',
            'current_location' => 'Pune Hub',
            'last_movement_at' => now()->subHours(30),
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('orders.show', $order));

        $response->assertStatus(200);
        $response->assertSee('Stuck Shipment / No Movement Detected');
        $response->assertSee('No movement at Pune Hub for 30 hrs');
        $response->assertSee('Pune Hub');
    }

    public function test_it_triggers_movement_analysis_during_live_tracking_sync_flow(): void
    {
        // Seed courier partner settings
        Setting::setValue('courier_partners', json_encode([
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
        ]));

        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-SYNC-FLOW-1',
            'customer_name' => 'Sync Flow User',
            'order_date' => '2026-07-22',
            'status' => 'confirmed',
            'shipment_status' => 'manifested',
            'courier_name' => 'Blue Dart',
            'awb_number' => 'BD-SYNC-777',
        ]);

        $order->shipmentLogs()->create([
            'shipment_status' => 'manifested',
            'tracking_number' => 'BD-SYNC-777',
            'courier_name' => 'Blue Dart',
            'remarks' => 'Manifested',
        ]);

        $this->mock(BlueDartService::class, function (MockInterface $mock) {
            $scans = [
                [
                    'Scan' => 'Arrived at Mumbai Sorting Center',
                    'ScanDate' => now()->subHours(50)->format('d-M-Y'),
                    'ScanTime' => now()->subHours(50)->format('H:i'),
                    'ScannedLocation' => 'Mumbai Sorting Center',
                ],
            ];

            $mock->shouldReceive('trackShipment')
                ->once()
                ->andReturn([
                    'success' => true,
                    'status' => 'In Transit',
                    'raw_response' => [
                        'status' => 'In Transit',
                        'scans' => $scans,
                    ],
                ]);
        });

        $shipmentService = resolve(ShipmentService::class);
        $newStatus = $shipmentService->syncTrackingStatus($order);

        $this->assertSame('in_transit', $newStatus);
        $order->refresh();
        $this->assertTrue($order->is_stuck);
        $this->assertSame('Mumbai Sorting Center', $order->current_location);
        $this->assertStringContainsString('Mumbai Sorting Center', $order->stuck_reason);
    }

    public function test_delhivery_shipmozo_scan_detail_is_recognized_and_updates_movement(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-DEL-SM-1',
            'customer_name' => 'Karthika',
            'order_date' => now()->toDateString(),
            'shipping_address' => 'Ernakulam, Kerala',
            'courier_name' => 'Delhivery Surface 5KG',
            'awb_number' => '22785510668356',
            'status' => 'processing',
            'shipment_status' => 'in_transit',
            'is_stuck' => true,
            'stuck_reason' => 'No movement at Pune_Fursungi_L (Maharashtra) for 63 hrs',
            'current_location' => 'Pune_Fursungi_L (Maharashtra)',
            'last_movement_at' => now()->subHours(63),
        ]);

        $payload = [
            'success' => true,
            'status' => 'In Transit',
            'data' => [
                'scan_detail' => [
                    [
                        'date' => now()->subHours(2)->toDateTimeString(),
                        'status' => 'weight captured',
                        'location' => 'Pune_Fursungi_L (Maharashtra)',
                    ],
                    [
                        'date' => now()->subHours(63)->toDateTimeString(),
                        'status' => 'Shipment Recieved at Origin Center',
                        'location' => 'Pune_Fursungi_L (Maharashtra)',
                    ],
                ],
            ],
        ];

        $analysis = $this->analyzer->analyzeAndApply($order, $payload, $order->courier_name);

        $this->assertFalse($analysis['is_stuck']);
        $this->assertNull($analysis['stuck_reason']);
        $this->assertFalse($order->fresh()->is_stuck);
        $this->assertNull($order->fresh()->stuck_reason);
        $this->assertNotNull($order->fresh()->last_movement_at);
        $this->assertTrue($order->fresh()->last_movement_at->isAfter(now()->subHours(3)));
    }

    public function test_location_change_within_36_hours_is_not_stuck_and_matches_ist_time(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-SM-36H',
            'customer_name' => 'Karthika',
            'order_date' => now()->toDateString(),
            'shipping_address' => 'Bikaner, Rajasthan',
            'courier_name' => 'Shipmozo',
            'awb_number' => '22785510669999',
            'status' => 'processing',
            'shipment_status' => 'in_transit',
        ]);

        // Scan from 19 hours ago with UTC timestamp format
        $scanUtcTime = now()->subHours(19)->utc()->format('Y-m-d H:i:s');
        $expectedIstTime = now()->subHours(19)->setTimezone('Asia/Kolkata')->format('d M Y, h:i A');

        $payload = [
            'success' => true,
            'status' => 'In Transit',
            'data' => [
                'scan_detail' => [
                    [
                        'date' => $scanUtcTime,
                        'status' => 'Vehicle Departed',
                        'location' => 'Bhiwandi_Lonad_GW (Maharashtra)',
                    ],
                    [
                        'date' => now()->subHours(28)->utc()->format('Y-m-d H:i:s'),
                        'status' => 'Bag Added To Trip',
                        'location' => 'Bhiwandi_Lonad_GW (Maharashtra)',
                    ],
                    [
                        'date' => now()->subHours(40)->utc()->format('Y-m-d H:i:s'),
                        'status' => 'Inscan at Hub',
                        'location' => 'Pune Hub',
                    ],
                ],
            ],
        ];

        $analysis = $this->analyzer->analyzeAndApply($order, $payload, 'Shipmozo');

        // Within 36 hours of moving to Bhiwandi_Lonad_GW, it should NOT be flagged as stuck
        $this->assertFalse($analysis['is_stuck']);
        $this->assertNull($analysis['stuck_reason']);
        $this->assertSame('Bhiwandi_Lonad_GW (Maharashtra)', $order->fresh()->current_location);

        // Verify last_movement_at matches IST formatted time
        $this->assertSame($expectedIstTime, $order->fresh()->last_movement_at->format('d M Y, h:i A'));
    }

    public function test_manifested_shipment_is_not_captured_as_no_movement_even_after_threshold_hours(): void
    {
        // Order in manifested state (waiting for courier pickup from warehouse)
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-MAN-STUCK-TEST',
            'customer_name' => 'Manifest User',
            'order_date' => '2026-07-20',
            'status' => 'processing',
            'shipment_status' => 'manifested',
            'courier_name' => 'Shipmozo',
            'awb_number' => 'SM-MAN-999',
            'last_tracking_at' => now()->subHours(60),
            'last_movement_at' => now()->subHours(60),
            'current_location' => 'Plantsguru Warehouse Mumbai',
        ]);

        $payload = [
            'success' => true,
            'status' => 'Manifest Generated',
            'data' => [
                'scan_detail' => [
                    [
                        'date' => now()->subHours(60)->utc()->format('Y-m-d H:i:s'),
                        'status' => 'Manifest Generated',
                        'location' => 'Plantsguru Warehouse Mumbai',
                    ],
                ],
            ],
        ];

        $analysis = $this->analyzer->analyzeAndApply($order, $payload, 'Shipmozo');

        // Must NOT be captured as stuck / no movement before entering in-transit
        $this->assertFalse($analysis['is_stuck']);
        $this->assertNull($analysis['stuck_reason']);
        $this->assertFalse($order->fresh()->is_stuck);
        $this->assertNull($order->fresh()->stuck_reason);
    }

    public function test_booked_or_pre_manifested_shipment_is_not_captured_as_no_movement(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-BOOKED-STUCK-TEST',
            'customer_name' => 'Booked User',
            'order_date' => '2026-07-20',
            'status' => 'processing',
            'shipment_status' => 'booked',
            'courier_name' => 'Blue Dart',
            'awb_number' => 'BD-BOOK-999',
            'last_tracking_at' => now()->subHours(72),
        ]);

        $payload = [
            'status' => 'Order Booked',
            'scans' => [],
        ];

        $analysis = $this->analyzer->analyzeAndApply($order, $payload, 'Blue Dart');

        $this->assertFalse($analysis['is_stuck']);
        $this->assertNull($analysis['stuck_reason']);
        $this->assertFalse($order->fresh()->is_stuck);
    }

    public function test_no_movement_repository_filter_strictly_excludes_manifested_and_booked_orders(): void
    {
        // 1. Stuck in transit order
        $stuckInTransit = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-STUCK-TRANSIT',
            'customer_name' => 'In Transit Stuck',
            'order_date' => '2026-07-20',
            'status' => 'processing',
            'shipment_status' => 'in_transit',
            'is_stuck' => true,
            'stuck_reason' => 'Stuck at Hub for 48 hrs',
        ]);

        // 2. Manifested order with stale is_stuck flag
        $manifestedOrder = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-STUCK-MANIFEST',
            'customer_name' => 'Manifested Order',
            'order_date' => '2026-07-20',
            'status' => 'processing',
            'shipment_status' => 'manifested',
            'is_stuck' => true, // simulates stale flag
            'stuck_reason' => 'No tracking update for 48 hrs',
        ]);

        // 3. Booked order with stale is_stuck flag
        $bookedOrder = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-STUCK-BOOKED',
            'customer_name' => 'Booked Order',
            'order_date' => '2026-07-20',
            'status' => 'processing',
            'shipment_status' => 'booked',
            'is_stuck' => true, // simulates stale flag
        ]);

        $repo = resolve(OrderRepository::class);

        $results = $repo->search(['movement_filter' => 'no_movement']);
        $this->assertTrue($results->contains('id', $stuckInTransit->id));
        $this->assertFalse($results->contains('id', $manifestedOrder->id));
        $this->assertFalse($results->contains('id', $bookedOrder->id));

        $resultsShipmentStatus = $repo->search(['shipment_status' => 'no_movement']);
        $this->assertTrue($resultsShipmentStatus->contains('id', $stuckInTransit->id));
        $this->assertFalse($resultsShipmentStatus->contains('id', $manifestedOrder->id));
        $this->assertFalse($resultsShipmentStatus->contains('id', $bookedOrder->id));
    }
}
