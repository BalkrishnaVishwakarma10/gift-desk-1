<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Manifest;
use App\Models\Order;
use App\Models\Project;
use App\Models\ShipmentLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class OrderTimelineTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_displays_order_created_in_tracking_timeline(): void
    {
        $user = User::query()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => Hash::make('password123'),
        ]);

        $project = Project::query()->create([
            'name' => 'Project Alpha',
            'code' => 'PA-001',
            'client_name' => 'Client A',
            'status' => 'active',
        ]);

        $order = Order::query()->create([
            'project_id' => $project->id,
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

        $response = $this->actingAs($user)->get(route('orders.show', $order));

        $response->assertStatus(200);
        $response->assertViewIs('orders.show');
        $response->assertSee('Tracking Timeline');
        $response->assertSee('Order Created');
        $response->assertSee('1 recorded event(s)');
    }

    public function test_it_displays_order_created_shipment_booked_and_manifested_in_tracking_timeline(): void
    {
        $user = User::query()->create([
            'name' => 'Admin User',
            'email' => 'admin2@example.com',
            'password' => Hash::make('password123'),
        ]);

        $project = Project::query()->create([
            'name' => 'Project Beta',
            'code' => 'PB-001',
            'client_name' => 'Client B',
            'status' => 'active',
        ]);

        $manifest = Manifest::query()->create([
            'courier_name' => 'Blue Dart',
            'status' => 'closed',
            'total_orders' => 1,
            'created_by' => $user->id,
            'manifest_date' => now(),
        ]);

        $order = Order::query()->create([
            'project_id' => $project->id,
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

        // Create ShipmentLog entry for booking
        ShipmentLog::query()->create([
            'order_id' => $order->id,
            'shipment_status' => 'booked',
            'tracking_number' => 'BLUE-1234567890',
            'courier_name' => 'Blue Dart',
            'remarks' => 'Shipment booked.',
            'metadata' => [
                'pincode' => '110001',
                'booked_by' => $user->id,
            ],
        ]);

        // Create ActivityLog for an update (which should NOT appear in tracking timeline)
        ActivityLog::query()->create([
            'user_id' => $user->id,
            'module' => 'Orders',
            'action' => 'update',
            'previous_value' => ['customer_name' => 'Old Name'],
            'new_value' => ['customer_name' => 'Jane Timeline'],
            'status' => 'success',
        ]);

        $response = $this->actingAs($user)->get(route('orders.show', $order));

        $response->assertStatus(200);
        $response->assertViewIs('orders.show');
        $response->assertSee('Tracking Timeline');
        $response->assertSee('Order Created');
        $response->assertSee('Shipment Booked');
        $response->assertSee('Shipment Manifested');
        $response->assertSee('BLUE-1234567890');
        // Unrelated activity logs must NOT be in tracking timeline
        $response->assertDontSee('Order Details Updated');
    }

    public function test_it_displays_courier_tracking_events_with_label_timestamp_location_and_description(): void
    {
        $user = User::query()->create([
            'name' => 'Support Agent',
            'email' => 'agent@example.com',
            'password' => Hash::make('password123'),
        ]);

        $project = Project::query()->create([
            'name' => 'Project Gamma',
            'code' => 'PG-001',
            'client_name' => 'Client G',
            'status' => 'active',
        ]);

        $order = Order::query()->create([
            'project_id' => $project->id,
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

        // Create ShipmentLog with Shree Maruti tracking response containing statuses array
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

        $response = $this->actingAs($user)->get(route('orders.show', $order));

        $response->assertStatus(200);
        $response->assertViewIs('orders.show');
        $response->assertSee('Tracking Timeline');
        // Order Created + Shipment Booked + Shipment Manifested + 4 courier scans = 7 events
        $response->assertSee('Order Created');
        $response->assertSee('Shipment Booked');
        $response->assertSee('Shipment Manifested');

        // Assert all 4 event labels are rendered
        $response->assertSee('DELIVERED');
        $response->assertSee('OUT FOR DELIVERY');
        $response->assertSee('INSCAN AT HUB');
        $response->assertSee('ORDER CONFIRMED');

        // Assert locations are rendered
        $response->assertSee('DESTINATION BRANCH');
        $response->assertSee('ORIGIN HUB');
        $response->assertSee('ORIGIN BRANCH');

        // Assert descriptions are rendered
        $response->assertSee('Order has been delivered (DESTINATION BRANCH)');
        $response->assertSee('Shipment is out for delivery (DESTINATION BRANCH)');
        $response->assertSee('Shipment being processed at the hub (ORIGIN HUB)');
        $response->assertSee('Order has been confirmed (ORIGIN BRANCH)');
    }

    public function test_it_displays_bluedart_tracking_events_in_tracking_timeline(): void
    {
        $user = User::query()->create([
            'name' => 'Support Agent',
            'email' => 'agent_bd@example.com',
            'password' => Hash::make('password123'),
        ]);

        $project = Project::query()->create([
            'name' => 'Project Blue',
            'code' => 'PBD-001',
            'client_name' => 'Client BD',
            'status' => 'active',
        ]);

        $order = Order::query()->create([
            'project_id' => $project->id,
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

        // Create ShipmentLog with Blue Dart tracking scans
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

        $response = $this->actingAs($user)->get(route('orders.show', $order));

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
        $user = User::query()->create([
            'name' => 'Manager User',
            'email' => 'manager@example.com',
            'password' => Hash::make('password123'),
        ]);

        $project = Project::query()->create([
            'name' => 'Project Delta',
            'code' => 'PD-001',
            'client_name' => 'Client D',
            'status' => 'active',
        ]);

        $manifest = Manifest::query()->create([
            'pickup_location' => 'Main Facility Warehouse',
            'courier_name' => 'Delhivery Surface 10kg MPS',
            'status' => 'manifested',
            'total_orders' => 1,
            'created_by' => $user->id,
            'manifest_date' => now(),
        ]);

        $order = Order::query()->create([
            'project_id' => $project->id,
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

        // Manifest shipment log
        ShipmentLog::query()->create([
            'order_id' => $order->id,
            'shipment_status' => 'manifested',
            'tracking_number' => 'DEL123456789',
            'courier_name' => 'Delhivery Surface 10kg MPS',
            'remarks' => 'Order manifested and handed over via Manifest #8',
        ]);

        $response = $this->actingAs($user)->get(route('orders.show', $order));

        $response->assertStatus(200);
        $response->assertSee('Tracking Timeline');
        $response->assertSee('Shipment Manifested');
        // Location should be warehouse pickup location, NOT the courier partner name
        $response->assertSee('Location: Main Facility Warehouse');
        $response->assertDontSee('Location: Delhivery Surface 10kg MPS');
    }

    public function test_it_displays_single_manifest_event_without_duplicates_and_orders_system_events_before_courier_events(): void
    {
        $user = User::query()->create([
            'name' => 'QA User',
            'email' => 'qa@example.com',
            'password' => Hash::make('password123'),
        ]);

        $project = Project::query()->create([
            'name' => 'Project Orderly',
            'code' => 'PO-001',
            'client_name' => 'Client O',
            'status' => 'active',
        ]);

        $manifestDate = now()->subHours(5);
        $manifest = Manifest::query()->create([
            'pickup_location' => 'Main Warehouse',
            'courier_name' => 'Delhivery Surface 10kg MPS',
            'status' => 'manifested',
            'total_orders' => 1,
            'created_by' => $user->id,
            'manifested_at' => $manifestDate,
        ]);

        $order = Order::query()->create([
            'project_id' => $project->id,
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

        // Booking log
        ShipmentLog::query()->create([
            'order_id' => $order->id,
            'shipment_status' => 'booked',
            'tracking_number' => '22785510657204',
            'courier_name' => 'Delhivery Surface 10kg MPS',
            'remarks' => 'Shipment booked via Delhivery Surface 10kg MPS',
            'created_at' => now()->subHours(5)->subMinutes(30),
        ]);

        // Manifest log
        ShipmentLog::query()->create([
            'order_id' => $order->id,
            'shipment_status' => 'manifested',
            'tracking_number' => '22785510657204',
            'courier_name' => 'Delhivery Surface 10kg MPS',
            'remarks' => 'Order manifested and handed over via Manifest #8',
            'created_at' => $manifestDate,
        ]);

        // Courier tracking response log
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

        $response = $this->actingAs($user)->get(route('orders.show', $order));

        $response->assertStatus(200);

        // Verify timeline passed to view
        $timeline = $response->viewData('timeline');
        $this->assertNotEmpty($timeline);

        // 1. Verify single manifest event (NO duplicates)
        $manifestEvents = collect($timeline)->filter(fn ($e) => ($e['label'] ?? '') === 'Shipment Manifested');
        $this->assertCount(1, $manifestEvents);

        // 2. Verify sequence: Top has latest courier events, bottom has system events (Manifested, Booked, and Order Created at the very bottom)
        $labels = collect($timeline)->pluck('label')->all();
        $this->assertSame('Delivered to consignee', $labels[0]);
        $this->assertSame('Manifest uploaded', $labels[1]);
        $this->assertSame('Shipment Manifested', $labels[2]);
        $this->assertSame('Shipment Booked', $labels[3]);
        $this->assertSame('Order Created', $labels[4]);
    }
}
