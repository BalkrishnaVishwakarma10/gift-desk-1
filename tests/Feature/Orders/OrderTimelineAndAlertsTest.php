<?php

declare(strict_types=1);

namespace Tests\Feature\Orders;

use App\Models\ActivityLog;
use App\Models\Manifest;
use App\Models\Order;
use App\Models\Project;
use App\Models\ShipmentLog;
use App\Models\User;
use App\Services\Contracts\DashboardServiceInterface;
use App\Services\Orders\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Tests\TestCase;

final class OrderTimelineAndAlertsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = $this->createAdminUser(['email' => 'admin@example.com']);

        $this->project = $this->createProject([
            'name' => 'Project Alpha',
            'code' => 'PA-001',
            'client_name' => 'Client A',
            'occasion' => 'Birthday Gifting',
            'amount' => 500.00,
        ]);
    }

    public function test_it_displays_order_created_in_tracking_timeline(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-TIME-99',
            'customer_name' => 'John Timeline',
            'customer_phone' => '1234567890',
            'shipping_address' => 'Mumbai, India',
            'pincode' => '400001',
            'order_date' => '2026-07-01',
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'length' => 10,
            'width' => 10,
            'height' => 10,
            'weight' => 0.5,
        ]);

        $response = $this->actingAs($this->user)->get(route('orders.show', $order));

        $response->assertStatus(200);
        $response->assertViewIs('orders.show');
        $response->assertSee('Tracking Timeline');
        $response->assertSee('Order Created');
        $response->assertSee('1 recorded event(s)');
    }

    public function test_it_displays_order_created_shipment_booked_and_manifested_in_tracking_timeline(): void
    {
        $manifest = Manifest::query()->create([
            'courier_name' => 'Blue Dart',
            'status' => 'closed',
            'total_orders' => 1,
            'created_by' => $this->user->id,
            'manifest_date' => now(),
        ]);

        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-TIME-100',
            'customer_name' => 'Jane Timeline',
            'customer_phone' => '1234567891',
            'shipping_address' => 'Delhi, India',
            'pincode' => '110001',
            'order_date' => '2026-07-01',
            'status' => 'manifested',
            'shipment_status' => 'manifested',
            'manifest_id' => $manifest->id,
            'courier_name' => 'Blue Dart',
            'awb_number' => 'BLUE-1234567890',
            'length' => 10,
            'width' => 10,
            'height' => 10,
            'weight' => 0.5,
        ]);

        ShipmentLog::query()->create([
            'order_id' => $order->id,
            'shipment_status' => 'booked',
            'tracking_number' => 'BLUE-1234567890',
            'courier_name' => 'Blue Dart',
            'remarks' => 'Shipment booked.',
            'metadata' => [
                'pincode' => '110001',
                'booked_by' => $this->user->id,
            ],
        ]);

        ActivityLog::query()->create([
            'user_id' => $this->user->id,
            'module' => 'Orders',
            'action' => 'update',
            'previous_value' => ['customer_name' => 'Old Name'],
            'new_value' => ['customer_name' => 'Jane Timeline'],
            'status' => 'success',
        ]);

        $response = $this->actingAs($this->user)->get(route('orders.show', $order));

        $response->assertStatus(200);
        $response->assertViewIs('orders.show');
        $response->assertSee('Tracking Timeline');
        $response->assertSee('Order Created');
        $response->assertSee('Shipment Booked');
        $response->assertSee('Shipment Manifested');
        $response->assertSee('BLUE-1234567890');
        $response->assertDontSee('Order Details Updated');
    }

    public function test_it_displays_courier_tracking_events_with_label_timestamp_location_and_description(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-TRACK-200',
            'customer_name' => 'Navaneeth K',
            'customer_phone' => '9590060101',
            'shipping_address' => 'Shimoga, Karnataka',
            'pincode' => '577202',
            'order_date' => '2026-07-28',
            'status' => 'delivered',
            'shipment_status' => 'delivered',
            'courier_name' => 'Shree Maruti',
            'awb_number' => '26010200094361',
            'length' => 26,
            'width' => 30,
            'height' => 35,
            'weight' => 4000,
            'amount' => 1000,
        ]);

        ShipmentLog::query()->create([
            'order_id' => $order->id,
            'shipment_status' => 'delivered',
            'tracking_number' => '26010200094361',
            'courier_name' => 'Shree Maruti',
            'remarks' => 'Live tracking status updated: Delivered',
            'awb_response' => [
                'success' => '1',
                'message' => 'success',
                'data' => [
                    'documentNo' => '26010200094361',
                    'latest' => [
                        'status' => 'DELIVERED',
                        'location' => 'DESTINATION BRANCH',
                        'updatedAt' => '2026-07-30T10:21:12.000Z',
                    ],
                    'statuses' => [
                        [
                            'label' => 'DELIVERED',
                            'category' => 'DELIVERED',
                            'statusCode' => 'DELIVERED',
                            'timestamp' => '2026-07-30T10:21:12.000Z',
                            'location' => 'DESTINATION BRANCH',
                            'description' => 'Order has been delivered (DESTINATION BRANCH)',
                        ],
                        [
                            'label' => 'OUT FOR DELIVERY',
                            'category' => 'OUT FOR DELIVERY',
                            'statusCode' => 'OUT_FOR_DELIVERY',
                            'timestamp' => '2026-07-30T07:43:14.000Z',
                            'location' => 'DESTINATION BRANCH',
                            'description' => 'Shipment is out for delivery (DESTINATION BRANCH)',
                        ],
                        [
                            'label' => 'INSCAN AT HUB',
                            'category' => 'IN TRANSIT',
                            'statusCode' => 'INSCAN_AT_HUB',
                            'timestamp' => '2026-07-29T16:39:20.000Z',
                            'location' => 'ORIGIN HUB',
                            'description' => 'Shipment being processed at the hub (ORIGIN HUB)',
                        ],
                        [
                            'label' => 'ORDER CONFIRMED',
                            'category' => 'ORDER CONFIRMED',
                            'statusCode' => 'ORDER_CONFIRMED',
                            'timestamp' => '2026-07-29T14:50:37.000Z',
                            'location' => 'ORIGIN BRANCH',
                            'description' => 'Order has been confirmed (ORIGIN BRANCH)',
                        ],
                    ],
                ],
            ],
        ]);

        $response = $this->actingAs($this->user)->get(route('orders.show', $order));

        $response->assertStatus(200);
        $response->assertViewIs('orders.show');
        $response->assertSee('Tracking Timeline');
        $response->assertSee('Order Created');
        $response->assertSee('Shipment Booked');
        $response->assertSee('Shipment Manifested');

        $response->assertSee('DELIVERED');
        $response->assertSee('OUT FOR DELIVERY');
        $response->assertSee('INSCAN AT HUB');
        $response->assertSee('ORDER CONFIRMED');

        $response->assertSee('DESTINATION BRANCH');
        $response->assertSee('ORIGIN HUB');
        $response->assertSee('ORIGIN BRANCH');
    }

    public function test_it_displays_bluedart_tracking_events_in_tracking_timeline(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-BD-300',
            'customer_name' => 'Ramesh Kumar',
            'customer_phone' => '9876543210',
            'shipping_address' => 'Mumbai, Maharashtra',
            'pincode' => '400001',
            'order_date' => '2026-08-01',
            'status' => 'processing',
            'shipment_status' => 'in_transit',
            'courier_name' => 'Blue Dart',
            'awb_number' => '53690851395',
        ]);

        ShipmentLog::query()->create([
            'order_id' => $order->id,
            'shipment_status' => 'in_transit',
            'tracking_number' => '53690851395',
            'courier_name' => 'Blue Dart',
            'remarks' => 'Live tracking status updated: In Transit',
            'awb_response' => [
                'success' => true,
                'status' => 'In Transit',
                'raw_status' => 'IN TRANSIT',
                'scans' => [
                    [
                        'Scan' => 'SHIPMENT IN TRANSIT',
                        'ScanDate' => '02-Oct-2026',
                        'ScanTime' => '14:30',
                        'ScannedLocation' => 'PUNE HUB',
                    ],
                    [
                        'Scan' => 'SHIPMENT PICKED UP',
                        'ScanDate' => '01-Oct-2026',
                        'ScanTime' => '18:00',
                        'ScannedLocation' => 'THEUR PUNE',
                    ],
                ],
            ],
        ]);

        $response = $this->actingAs($this->user)->get(route('orders.show', $order));

        $response->assertStatus(200);
        $response->assertViewIs('orders.show');
        $response->assertSee('Tracking Timeline');
        $response->assertSee('SHIPMENT IN TRANSIT');
        $response->assertSee('SHIPMENT PICKED UP');
        $response->assertSee('PUNE HUB');
        $response->assertSee('THEUR PUNE');
    }

    public function test_it_displays_warehouse_location_for_manifest_and_booking_events_instead_of_courier_name(): void
    {
        $manifest = Manifest::query()->create([
            'pickup_location' => 'Main Facility Warehouse',
            'courier_name' => 'Delhivery Surface 10kg MPS',
            'status' => 'manifested',
            'total_orders' => 1,
            'created_by' => $this->user->id,
            'manifest_date' => now(),
        ]);

        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-DEL-500',
            'customer_name' => 'Delhivery Customer',
            'customer_phone' => '9123456780',
            'shipping_address' => 'Pune, Maharashtra',
            'pincode' => '411001',
            'order_date' => '2026-10-01',
            'status' => 'manifested',
            'shipment_status' => 'manifested',
            'manifest_id' => $manifest->id,
            'courier_name' => 'Delhivery Surface 10kg MPS',
            'awb_number' => 'DEL123456789',
        ]);

        ShipmentLog::query()->create([
            'order_id' => $order->id,
            'shipment_status' => 'manifested',
            'tracking_number' => 'DEL123456789',
            'courier_name' => 'Delhivery Surface 10kg MPS',
            'remarks' => 'Order manifested and handed over via Manifest #8',
        ]);

        $response = $this->actingAs($this->user)->get(route('orders.show', $order));

        $response->assertStatus(200);
        $response->assertSee('Tracking Timeline');
        $response->assertSee('Shipment Manifested');
        $response->assertSee('Location: Main Facility Warehouse');
        $response->assertDontSee('Location: Delhivery Surface 10kg MPS');
    }

    public function test_it_displays_single_manifest_event_without_duplicates_and_orders_system_events_before_courier_events(): void
    {
        $manifestDate = now()->subHours(5);
        $manifest = Manifest::query()->create([
            'pickup_location' => 'Main Warehouse',
            'courier_name' => 'Delhivery Surface 10kg MPS',
            'status' => 'manifested',
            'total_orders' => 1,
            'created_by' => $this->user->id,
            'manifested_at' => $manifestDate,
        ]);

        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'INTH-294',
            'customer_name' => 'Paras',
            'customer_phone' => '9876543210',
            'shipping_address' => 'Mohali, Punjab',
            'pincode' => '160055',
            'order_date' => now()->subHours(6)->toDateString(),
            'created_at' => now()->subHours(6),
            'status' => 'manifested',
            'shipment_status' => 'manifested',
            'manifest_id' => $manifest->id,
            'courier_name' => 'Delhivery Surface 10kg MPS',
            'awb_number' => '22785510657204',
        ]);
        $order->forceFill(['created_at' => now()->subHours(6)])->save();

        ShipmentLog::query()->create([
            'order_id' => $order->id,
            'shipment_status' => 'booked',
            'tracking_number' => '22785510657204',
            'courier_name' => 'Delhivery Surface 10kg MPS',
            'remarks' => 'Shipment booked via Delhivery Surface 10kg MPS',
            'created_at' => now()->subHours(5)->subMinutes(30),
        ]);

        ShipmentLog::query()->create([
            'order_id' => $order->id,
            'shipment_status' => 'manifested',
            'tracking_number' => '22785510657204',
            'courier_name' => 'Delhivery Surface 10kg MPS',
            'remarks' => 'Order manifested and handed over via Manifest #8',
            'created_at' => $manifestDate,
        ]);

        ShipmentLog::query()->create([
            'order_id' => $order->id,
            'shipment_status' => 'in_transit',
            'tracking_number' => '22785510657204',
            'courier_name' => 'Shipmozo',
            'created_at' => now()->subHours(2),
            'awb_response' => [
                'success' => true,
                'status' => 'In Transit',
                'data' => [
                    'scan_detail' => [
                        [
                            'date' => '2026-10-07 07:47:55',
                            'status' => 'Delivered to consignee',
                            'location' => 'Mohali_Balongi_L',
                        ],
                        [
                            'date' => '2026-10-03 06:55:21',
                            'status' => 'Manifest uploaded',
                            'location' => 'Pune_Fursungi_L',
                        ],
                    ],
                ],
            ],
        ]);

        $response = $this->actingAs($this->user)->get(route('orders.show', $order));

        $response->assertStatus(200);

        $timeline = $response->viewData('timeline');
        $this->assertNotEmpty($timeline);

        $manifestEvents = collect($timeline)->filter(fn ($e) => ($e['label'] ?? '') === 'Shipment Manifested');
        $this->assertCount(1, $manifestEvents);

        $labels = collect($timeline)->pluck('label')->all();
        $this->assertSame('Delivered to consignee', $labels[0]);
        $this->assertSame('Manifest uploaded', $labels[1]);
        $this->assertSame('Shipment Manifested', $labels[2]);
        $this->assertSame('Shipment Booked', $labels[3]);
        $this->assertSame('Order Created', $labels[4]);
    }

    public function test_it_creates_an_order_with_target_date(): void
    {
        $targetDate = now()->addDays(10)->toDateString();

        $response = $this->actingAs($this->user)->post(route('orders.store'), [
            'project_id' => $this->project->id,
            'order_number' => 'ORD-TARGET-001',
            'customer_name' => 'Alice Birthday',
            'customer_phone' => '9876543210',
            'order_date' => now()->toDateString(),
            'target_date' => $targetDate,
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'length' => 10.0,
            'width' => 10.0,
            'height' => 10.0,
            'weight' => 250.0,
            'amount' => 500.0,
            'items' => [
                [
                    'product_name' => 'Birthday Plant',
                    'quantity' => 1,
                    'unit_price' => 500.0,
                    'line_total' => 500.0,
                ],
            ],
        ]);

        $response->assertRedirect(route('orders.index'));

        $order = Order::where('order_number', 'ORD-TARGET-001')->firstOrFail();
        $this->assertEquals($targetDate, $order->target_date?->format('Y-m-d'));
        $this->assertEquals($targetDate, $order->dob?->format('Y-m-d'));
        $this->assertNotNull($order->ship_by_date);
        $this->assertEquals(
            Carbon::parse($targetDate)->subDays(6)->toDateString(),
            $order->ship_by_date->toDateString()
        );
    }

    public function test_it_creates_an_order_with_dob_for_backward_compatibility(): void
    {
        $dobDate = now()->addDays(10)->toDateString();

        $response = $this->actingAs($this->user)->post(route('orders.store'), [
            'project_id' => $this->project->id,
            'order_number' => 'ORD-DOB-001',
            'customer_name' => 'Alice Birthday',
            'customer_phone' => '9876543210',
            'order_date' => now()->toDateString(),
            'dob' => $dobDate,
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'length' => 10.0,
            'width' => 10.0,
            'height' => 10.0,
            'weight' => 250.0,
            'amount' => 500.0,
            'items' => [
                [
                    'product_name' => 'Birthday Plant',
                    'quantity' => 1,
                    'unit_price' => 500.0,
                    'line_total' => 500.0,
                ],
            ],
        ]);

        $response->assertRedirect(route('orders.index'));

        $order = Order::where('order_number', 'ORD-DOB-001')->firstOrFail();
        $this->assertEquals($dobDate, $order->target_date?->format('Y-m-d'));
        $this->assertEquals($dobDate, $order->dob?->format('Y-m-d'));
        $this->assertNotNull($order->ship_by_date);
        $this->assertEquals(
            Carbon::parse($dobDate)->subDays(6)->toDateString(),
            $order->ship_by_date->toDateString()
        );
    }

    public function test_it_updates_an_order_target_date(): void
    {
        $order = Order::factory()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-TARGET-002',
            'target_date' => null,
            'weight' => 200.0,
        ]);

        $newDate = now()->addDays(5)->toDateString();

        $response = $this->actingAs($this->user)->put(route('orders.update', $order), [
            'project_id' => $this->project->id,
            'order_number' => 'ORD-TARGET-002',
            'customer_name' => $order->customer_name,
            'customer_phone' => '9876543210',
            'order_date' => $order->order_date->toDateString(),
            'target_date' => $newDate,
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'length' => 10.0,
            'width' => 10.0,
            'height' => 10.0,
            'weight' => 250.0,
            'amount' => 500.0,
            'items' => [
                [
                    'product_name' => 'Plant',
                    'quantity' => 1,
                    'unit_price' => 500.0,
                    'line_total' => 500.0,
                ],
            ],
        ]);

        $response->assertRedirect(route('orders.index'));

        $order->refresh();
        $this->assertEquals($newDate, $order->target_date?->format('Y-m-d'));
        $this->assertEquals($newDate, $order->dob?->format('Y-m-d'));
    }

    public function test_it_imports_csv_with_target_date_and_dob_columns(): void
    {
        $targetFuture = now()->addDays(8)->format('Y-m-d');
        $csvContent = implode("\n", [
            'order_number,customer_name,customer_phone,shipping_address,city,pincode,order_date,target_date,weight',
            "ORD-CSV-TGT-1,Target User 1,9876543210,123 Street,Mumbai,400001,2026-09-12,{$targetFuture},250",
            'ORD-CSV-TGT-2,Target User 2,9876543211,456 Avenue,Pune,411001,2026-09-12,,300',
        ]);

        $file = UploadedFile::fake()->createWithContent('orders_target_date.csv', $csvContent);

        $response = $this->actingAs($this->user)->post(route('orders.import'), [
            'project_id' => $this->project->id,
            'csv_file' => $file,
        ]);

        $response->assertRedirect();

        $order1 = Order::where('order_number', 'ORD-CSV-TGT-1')->firstOrFail();
        $this->assertEquals($targetFuture, $order1->target_date?->format('Y-m-d'));

        $order2 = Order::where('order_number', 'ORD-CSV-TGT-2')->firstOrFail();
        $this->assertNull($order2->target_date);
    }

    public function test_occasion_context_detection(): void
    {
        $bdayProject = Project::factory()->create(['occasion' => 'Birthday Gifting']);
        $bdayOrder = Order::factory()->create(['project_id' => $bdayProject->id, 'target_date' => now()->addDays(3)->toDateString(), 'weight' => 200]);
        $this->assertEquals('birthday', $bdayOrder->occasion_context['type']);
        $this->assertEquals('🎂', $bdayOrder->occasion_context['icon']);

        $annivProject = Project::factory()->create(['occasion' => 'Work Anniversary Celebration']);
        $annivOrder = Order::factory()->create(['project_id' => $annivProject->id, 'target_date' => now()->addDays(3)->toDateString(), 'weight' => 200]);
        $this->assertEquals('anniversary', $annivOrder->occasion_context['type']);
        $this->assertEquals('🎉', $annivOrder->occasion_context['icon']);

        $diwaliProject = Project::factory()->create(['occasion' => 'Diwali Gifting']);
        $diwaliOrder = Order::factory()->create(['project_id' => $diwaliProject->id, 'target_date' => now()->addDays(3)->toDateString(), 'weight' => 200]);
        $this->assertEquals('festival', $diwaliOrder->occasion_context['type']);
        $this->assertEquals('🪔', $diwaliOrder->occasion_context['icon']);

        $customProject = Project::factory()->create(['occasion' => 'Annual Gala']);
        $customOrder = Order::factory()->create(['project_id' => $customProject->id, 'target_date' => now()->addDays(3)->toDateString(), 'weight' => 200]);
        $this->assertEquals('custom', $customOrder->occasion_context['type']);
        $this->assertEquals('🎁', $customOrder->occasion_context['icon']);
    }

    public function test_dashboard_service_computes_target_date_dispatch_alerts_correctly(): void
    {
        Order::factory()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-ALERT-OVERDUE',
            'target_date' => now()->subDay()->toDateString(),
            'shipment_status' => 'not_booked',
            'weight' => 200,
        ]);

        Order::factory()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-ALERT-DUE-TODAY',
            'target_date' => now()->addDays(6)->toDateString(),
            'shipment_status' => 'not_booked',
            'weight' => 200,
        ]);

        Order::factory()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-ALERT-UPCOMING',
            'target_date' => now()->addDays(10)->toDateString(),
            'shipment_status' => 'not_booked',
            'weight' => 200,
        ]);

        Order::factory()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-ALERT-DELIVERED',
            'target_date' => now()->addDays(3)->toDateString(),
            'shipment_status' => 'delivered',
            'weight' => 200,
        ]);

        $dashboardService = resolve(DashboardServiceInterface::class);
        $alerts = $dashboardService->birthdayAlerts(6);

        $this->assertEquals(1, $alerts['overdue_count']);
        $this->assertEquals(1, $alerts['due_today_count']);
        $this->assertEquals(2, $alerts['total_due_count']);
        $this->assertEquals(1, $alerts['upcoming_count']);
        $this->assertEquals(3, $alerts['total_actionable']);
    }

    public function test_dashboard_page_renders_target_date_dispatch_alert_strip(): void
    {
        Order::factory()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-URGENT-BDAY',
            'customer_name' => 'Charlie Cake',
            'city' => 'Bengaluru',
            'target_date' => now()->addDays(6)->toDateString(),
            'shipment_status' => 'not_booked',
            'weight' => 250,
        ]);

        $response = $this->actingAs($this->user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Target Delivery & Event Dispatch Alerts', false);
        $response->assertSee('ORD-URGENT-BDAY');
        $response->assertSee('Charlie Cake');
        $response->assertSee('Bengaluru');
        $response->assertSee('Due Today');
        $response->assertSee('Create Shipment');
    }

    public function test_target_date_normalizer_handles_all_sample_doj_formats(): void
    {
        $currentYear = (int) now()->year;

        $samples = [
            '29-09-2025' => sprintf('%04d-09-29', $currentYear),
            '4-9-06' => sprintf('%04d-09-04', $currentYear),
            '4-9-14' => sprintf('%04d-09-04', $currentYear),
            '29-09-2017' => sprintf('%04d-09-29', $currentYear),
            '29-09-2016' => sprintf('%04d-09-29', $currentYear),
            '14-09-2006' => sprintf('%04d-09-14', $currentYear),
            '16-09-2013' => sprintf('%04d-09-16', $currentYear),
            '19-09-2013' => sprintf('%04d-09-19', $currentYear),
            '8-9-14' => sprintf('%04d-09-08', $currentYear),
            '17-09-2018' => sprintf('%04d-09-17', $currentYear),
        ];

        foreach ($samples as $input => $expected) {
            $normalized = OrderService::normalizeTargetDate($input);
            $this->assertEquals($expected, $normalized, "Failed asserting that '{$input}' normalizes to '{$expected}'.");
        }
    }

    public function test_it_imports_csv_with_doj_column_and_normalizes_to_current_year(): void
    {
        $currentYear = (int) now()->year;

        $csvContent = implode("\n", [
            'order_number,customer_name,customer_phone,shipping_address,city,pincode,order_date,doj,weight',
            'ORD-CSV-DOJ-1,User Joining 1,9876543210,123 Street,Mumbai,400001,2026-09-12,14-09-2006,250',
            'ORD-CSV-DOJ-2,User Joining 2,9876543211,456 Avenue,Pune,411001,2026-09-12,4-9-06,300',
            'ORD-CSV-DOJ-3,User Joining 3,9876543212,789 Road,Delhi,110001,2026-09-12,8-9-14,350',
            'ORD-CSV-DOJ-4,User Joining 4,9876543213,101 Blvd,Bangalore,560001,2026-09-12,29-09-2025,400',
        ]);

        $file = UploadedFile::fake()->createWithContent('orders_doj.csv', $csvContent);

        $response = $this->actingAs($this->user)->post(route('orders.import'), [
            'project_id' => $this->project->id,
            'csv_file' => $file,
        ]);

        $response->assertRedirect();

        $order1 = Order::where('order_number', 'ORD-CSV-DOJ-1')->firstOrFail();
        $this->assertEquals(sprintf('%04d-09-14', $currentYear), $order1->target_date?->format('Y-m-d'));

        $order2 = Order::where('order_number', 'ORD-CSV-DOJ-2')->firstOrFail();
        $this->assertEquals(sprintf('%04d-09-04', $currentYear), $order2->target_date?->format('Y-m-d'));

        $order3 = Order::where('order_number', 'ORD-CSV-DOJ-3')->firstOrFail();
        $this->assertEquals(sprintf('%04d-09-08', $currentYear), $order3->target_date?->format('Y-m-d'));

        $order4 = Order::where('order_number', 'ORD-CSV-DOJ-4')->firstOrFail();
        $this->assertEquals(sprintf('%04d-09-29', $currentYear), $order4->target_date?->format('Y-m-d'));
    }

    public function test_orders_index_filters_by_due_target_date_orders(): void
    {
        $dueOrder = Order::factory()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-DUE-FILTER-1',
            'target_date' => now()->addDays(4)->toDateString(),
            'shipment_status' => 'not_booked',
            'weight' => 200,
        ]);

        Order::factory()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-FAR-FILTER-2',
            'target_date' => now()->addDays(20)->toDateString(),
            'shipment_status' => 'not_booked',
            'weight' => 200,
        ]);

        $response = $this->actingAs($this->user)->get(route('orders.index', ['target_date_filter' => 'due_soon']));

        $response->assertOk();
        $response->assertSee('ORD-DUE-FILTER-1');
        $response->assertDontSee('ORD-FAR-FILTER-2');
    }

    public function test_it_validates_required_fields_for_manual_booking(): void
    {
        $order = Order::factory()->create([
            'project_id' => $this->project->id,
            'shipment_status' => 'not_booked',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->user)
            ->postJson(route('orders.manual-booking', $order), []);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['courier_name', 'awb_number']);
    }

    public function test_it_manually_books_order_with_prefilled_or_custom_details(): void
    {
        $order = Order::factory()->create([
            'project_id' => $this->project->id,
            'shipment_status' => 'not_booked',
            'status' => 'pending',
            'length' => 15.0,
            'width' => 10.0,
            'height' => 5.0,
            'weight' => 500,
        ]);

        $payload = [
            'courier_name' => 'Delhivery',
            'awb_number' => 'DEL1234567890',
            'shipping_cost' => 85.50,
            'booking_date' => '2026-10-02',
            'length' => 20.0,
            'width' => 15.0,
            'height' => 10.0,
            'weight' => 800,
            'remarks' => 'Booked directly via Delhivery business account',
        ];

        $response = $this->actingAs($this->user)
            ->postJson(route('orders.manual-booking', $order), $payload);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'order' => [
                'id' => $order->id,
                'shipment_status' => 'booked',
                'status' => 'processing',
                'courier_name' => 'Delhivery',
                'awb_number' => 'DEL1234567890',
                'shipping_cost' => 85.50,
                'length' => 20.0,
                'width' => 15.0,
                'height' => 10.0,
                'weight' => 800.0,
            ],
        ]);

        $order->refresh();
        $this->assertEquals('booked', $order->shipment_status);
        $this->assertEquals('processing', $order->status);
        $this->assertEquals('Delhivery', $order->courier_name);
        $this->assertEquals('DEL1234567890', $order->awb_number);
        $this->assertEquals(85.50, (float) $order->shipping_cost);
        $this->assertStringContainsString('delhivery.com/track/package/DEL1234567890', $order->tracking_url);

        $this->assertDatabaseHas('shipment_logs', [
            'order_id' => $order->id,
            'shipment_status' => 'booked',
            'tracking_number' => 'DEL1234567890',
            'courier_name' => 'Delhivery',
            'remarks' => 'Booked directly via Delhivery business account',
        ]);

        $log = ShipmentLog::where('order_id', $order->id)->latest()->first();
        $this->assertNotNull($log);
        $this->assertTrue($log->metadata['manual'] ?? false);
        $this->assertEquals($this->user->id, $log->metadata['booked_by'] ?? null);

        $this->assertDatabaseHas('activity_logs', [
            'module' => 'orders',
            'action' => 'manual_booking',
            'status' => 'success',
        ]);
    }

    public function test_it_respects_custom_tracking_url(): void
    {
        $order = Order::factory()->create([
            'project_id' => $this->project->id,
            'shipment_status' => 'not_booked',
        ]);

        $customUrl = 'https://custom-tracking.example.com/item/XYZ999';

        $payload = [
            'courier_name' => 'Local Delivery Partner',
            'awb_number' => 'XYZ999',
            'tracking_url' => $customUrl,
        ];

        $response = $this->actingAs($this->user)
            ->postJson(route('orders.manual-booking', $order), $payload);

        $response->assertOk();

        $order->refresh();
        $this->assertEquals($customUrl, $order->tracking_url);
    }

    public function test_manual_booking_updates_box_pack_size_quantities_and_recalculates_order_amount(): void
    {
        $packProject = Project::query()->create([
            'name' => 'Manual Pack Size Project',
            'code' => 'MPSP-01',
            'client_name' => 'Green Corp',
            'status' => 'active',
            'product_name' => 'Jade Plant',
            'plant_items' => [
                ['name' => 'Jade Plant'],
            ],
            'box_pack_size' => 5,
            'amount' => 100.00,
        ]);

        $order = Order::factory()->create([
            'project_id' => $packProject->id,
            'shipment_status' => 'not_booked',
            'amount' => 500.00,
        ]);

        // Verify both orders.index and orders.show render only the single items container (no duplicate header pack input)
        $this->actingAs($this->user)->get(route('orders.index'))
            ->assertOk()
            ->assertSee('modal-mb-items-list')
            ->assertDontSee('id="modal-mb-pack-size"', false);

        $this->actingAs($this->user)->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('show-modal-mb-items-list')
            ->assertDontSee('id="show-modal-mb-pack-size"', false);

        // Increase box pack size during manual booking from 5 to 8
        $response = $this->actingAs($this->user)->postJson(route('orders.manual-booking', $order), [
            'courier_name' => 'Blue Dart',
            'awb_number' => 'MBPACK123456',
            'length' => 20,
            'width' => 15,
            'height' => 12,
            'weight' => 900,
            'box_pack_size' => 8,
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'order' => [
                'id' => $order->id,
                'amount' => 800.00,
                'box_pack_size' => 8,
            ],
        ]);

        $order->refresh();
        $this->assertEquals('booked', $order->shipment_status);
        $this->assertEquals(800.00, (float) $order->amount);
        $this->assertEquals(8, (int) $order->items()->sum('quantity'));
        $this->assertEquals(800.00, (float) $order->items()->sum('line_total'));

        // Project master config must remain unchanged
        $packProject->refresh();
        $this->assertEquals(5, (int) $packProject->box_pack_size);

        $log = ShipmentLog::where('order_id', $order->id)->latest()->first();
        $this->assertNotNull($log);
        $this->assertEquals(8, $log->metadata['box_pack_size'] ?? null);
        $this->assertEquals(800.00, (float) ($log->metadata['order_amount'] ?? 0));
    }

    public function test_orders_index_filters_by_shipment_status(): void
    {
        $notBookedOrder = Order::factory()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-FILTER-NOTBOOKED',
            'shipment_status' => 'not_booked',
        ]);

        $inTransitOrder = Order::factory()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-FILTER-INTRANSIT',
            'shipment_status' => 'in_transit',
        ]);

        // Test with snake_case "not_booked"
        $res1 = $this->actingAs($this->user)->get(route('orders.index', ['shipment_status' => 'not_booked']));
        $res1->assertOk();
        $res1->assertSee('ORD-FILTER-NOTBOOKED');
        $res1->assertDontSee('ORD-FILTER-INTRANSIT');

        // Test with snake_case "in_transit"
        $res2 = $this->actingAs($this->user)->get(route('orders.index', ['shipment_status' => 'in_transit']));
        $res2->assertOk();
        $res2->assertSee('ORD-FILTER-INTRANSIT');
        $res2->assertDontSee('ORD-FILTER-NOTBOOKED');
    }

    public function test_order_show_renders_create_shipment_in_actions_dropdown_for_unbooked_orders(): void
    {
        $order = Order::factory()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-CS-TEST-1',
            'shipment_status' => 'not_booked',
            'rto_decision' => null,
        ]);

        $response = $this->actingAs($this->user)->get(route('orders.show', $order));

        $response->assertOk();
        $response->assertSee('Create Shipment');
        $response->assertSee(route('orders.shipment.form', $order));
        $response->assertSee('Manual Booking');
    }

    public function test_order_show_hides_create_shipment_when_order_is_discarded(): void
    {
        $order = Order::factory()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-CS-DISCARDED',
            'shipment_status' => 'rto_delivered',
            'rto_decision' => 'closed',
            'rto_disposition' => 'damaged',
        ]);

        $response = $this->actingAs($this->user)->get(route('orders.show', $order));

        $response->assertOk();
        $response->assertDontSee(route('orders.shipment.form', $order));
        $response->assertDontSee('openShowManualBookingModal()', false);
    }

    public function test_dashboard_return_table_has_multiselection_and_bulk_button(): void
    {
        $rtoOrder = Order::factory()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-RTO-DELIVERED-1',
            'shipment_status' => 'rto_delivered',
            'rto_decision' => null,
            'weight' => 200,
        ]);

        $lostOrder = Order::factory()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-LOST-ALERT-1',
            'shipment_status' => 'lost',
            'rto_decision' => null,
            'weight' => 200,
        ]);

        $response = $this->actingAs($this->user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('incident-bulk-shipment-form', false);
        $response->assertSee('btn-incident-create-shipment', false);
        $response->assertSee('incident-select-all', false);
        $response->assertSee('incident-order-cb', false);
        $response->assertSee((string) $rtoOrder->id, false);
        $response->assertSee((string) $lostOrder->id, false);
    }

    public function test_dashboard_tables_link_single_shipment_to_individual_form_and_selection_to_bulk(): void
    {
        $targetOrder = Order::factory()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-TARGET-SINGLE-1',
            'target_date' => now()->addDays(2)->toDateString(),
            'shipment_status' => 'not_booked',
            'weight' => 200,
        ]);

        $lostOrder = Order::factory()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-LOST-SINGLE-1',
            'shipment_status' => 'lost',
            'rto_decision' => null,
            'weight' => 200,
        ]);

        $response = $this->actingAs($this->user)->get(route('dashboard'));

        $response->assertOk();
        // Individual buttons link to individual shipment page
        $response->assertSee(route('orders.shipment.form', ['order' => $targetOrder->id, 'from' => 'dashboard']));
        $response->assertSee(route('orders.shipment.form', ['order' => $lostOrder->id, 'from' => 'dashboard']));

        // Bulk forms target bulk-shipment route
        $response->assertSee(route('orders.bulk-shipment'));
    }

    public function test_shipment_and_bulk_pages_back_button_respects_previous_dashboard_page(): void
    {
        $order = Order::factory()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-BACK-TEST-1',
            'shipment_status' => 'not_booked',
            'weight' => 200,
        ]);

        // Individual shipment page with from=dashboard
        $shipmentResponse = $this->actingAs($this->user)->get(route('orders.shipment.form', ['order' => $order->id, 'from' => 'dashboard']));
        $shipmentResponse->assertOk();
        $shipmentResponse->assertSee('Back to Dashboard ✕');
        $shipmentResponse->assertSee(route('dashboard'));

        // Bulk shipment page with from=dashboard
        $bulkResponse = $this->actingAs($this->user)->get(route('orders.bulk-shipment', ['ids' => [$order->id], 'from' => 'dashboard']));
        $bulkResponse->assertOk();
        $bulkResponse->assertSee('Back to Dashboard');
        $bulkResponse->assertSee(route('dashboard'));
    }
}
