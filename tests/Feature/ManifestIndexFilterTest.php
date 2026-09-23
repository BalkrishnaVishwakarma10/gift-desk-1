<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Manifest;
use App\Models\Order;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class ManifestIndexFilterTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::query()->create([
            'name' => 'Logistics Lead',
            'email' => 'logistics@plantsguru.com',
            'password' => Hash::make('password123'),
        ]);

        $this->project = Project::query()->create([
            'name' => 'Plantsguru Retail',
            'code' => 'PGR-01',
            'client_name' => 'Plantsguru',
            'status' => 'active',
        ]);

        $this->actingAs($this->user);
    }

    public function test_it_displays_manifest_metric_status_pills_and_orders(): void
    {
        // 1. Booked order (pending handover)
        Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-B1',
            'customer_name' => 'Alice Customer',
            'customer_phone' => '9876543210',
            'shipping_address' => 'Mumbai, MH',
            'pincode' => '400001',
            'order_date' => '2026-09-01',
            'status' => 'confirmed',
            'shipment_status' => 'booked',
            'courier_name' => 'Shree Maruti',
            'awb_number' => 'MARUTI-001',
            'length' => 10,
            'width' => 10,
            'height' => 10,
            'weight' => 500,
        ]);

        // 2. Manifested order
        $manifest = Manifest::query()->create([
            'project_id' => $this->project->id,
            'courier_name' => 'Blue Dart',
            'status' => 'manifested',
            'total_orders' => 1,
            'created_by' => $this->user->id,
            'manifest_date' => now(),
        ]);

        Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-M1',
            'customer_name' => 'Bob Manifested',
            'customer_phone' => '9876543211',
            'shipping_address' => 'Delhi, DL',
            'pincode' => '110001',
            'order_date' => '2026-09-02',
            'status' => 'manifested',
            'shipment_status' => 'manifested',
            'manifest_id' => $manifest->id,
            'courier_name' => 'Blue Dart',
            'awb_number' => 'BD-002',
            'length' => 10,
            'width' => 10,
            'height' => 10,
            'weight' => 600,
        ]);

        // 3. In Transit order
        Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-T1',
            'customer_name' => 'Charlie Transit',
            'customer_phone' => '9876543212',
            'shipping_address' => 'Bangalore, KA',
            'pincode' => '560001',
            'order_date' => '2026-09-03',
            'status' => 'in_transit',
            'shipment_status' => 'in_transit',
            'manifest_id' => $manifest->id,
            'courier_name' => 'Blue Dart',
            'awb_number' => 'BD-003',
            'length' => 10,
            'width' => 10,
            'height' => 10,
            'weight' => 700,
        ]);

        $response = $this->get(route('manifest.index'));

        $response->assertStatus(200);
        $response->assertViewIs('manifest.index');

        // Check metric pills are present
        $response->assertSee('Total');
        $response->assertSee('Booked');
        $response->assertSee('Manifested');
        $response->assertSee('In Transit');
        $response->assertSee('OFD');
        $response->assertSee('Delivered');
        $response->assertSee('NDR');
        $response->assertSee('RTO');
        $response->assertSee('Cancelled');
        $response->assertSee('No Movement');

        // Check Age column rendered
        $response->assertSee('Age');

        // Check orders rendered
        $response->assertSee('ORD-B1');
        $response->assertSee('ORD-M1');
        $response->assertSee('ORD-T1');
        $response->assertSee('MFT-'.str_pad((string) $manifest->id, 4, '0', STR_PAD_LEFT));
    }

    public function test_it_filters_orders_by_status_pill(): void
    {
        Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-BOOKED-ONLY',
            'customer_name' => 'Dave Booked',
            'customer_phone' => '9876543213',
            'shipping_address' => 'Hyderabad, TS',
            'pincode' => '500001',
            'order_date' => '2026-09-04',
            'status' => 'confirmed',
            'shipment_status' => 'booked',
            'courier_name' => 'Shree Maruti',
            'awb_number' => 'MARUTI-999',
            'length' => 10,
            'width' => 10,
            'height' => 10,
            'weight' => 500,
        ]);

        Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-DELIVERED-ONLY',
            'customer_name' => 'Emma Delivered',
            'customer_phone' => '9876543214',
            'shipping_address' => 'Chennai, TN',
            'pincode' => '600001',
            'order_date' => '2026-09-05',
            'status' => 'delivered',
            'shipment_status' => 'delivered',
            'courier_name' => 'Shree Maruti',
            'awb_number' => 'MARUTI-888',
            'length' => 10,
            'width' => 10,
            'height' => 10,
            'weight' => 500,
        ]);

        $response = $this->get(route('manifest.index', ['status' => 'delivered']));

        $response->assertStatus(200);
        $response->assertSee('ORD-DELIVERED-ONLY');
        $response->assertDontSee('ORD-BOOKED-ONLY');
    }

    public function test_it_filters_orders_by_no_movement_stuck_shipments(): void
    {
        // Stuck In-Transit order (no movement for days)
        Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-STUCK-TRANSIT',
            'customer_name' => 'Frank Stuck',
            'customer_phone' => '9876543215',
            'shipping_address' => 'Jaipur, RJ',
            'pincode' => '302001',
            'order_date' => '2026-09-01',
            'status' => 'in_transit',
            'shipment_status' => 'in_transit',
            'is_stuck' => true,
            'courier_name' => 'Blue Dart',
            'awb_number' => 'BD-STUCK-01',
            'length' => 10,
            'width' => 10,
            'height' => 10,
            'weight' => 500,
        ]);

        // Non-stuck In-Transit order
        Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-ACTIVE-TRANSIT',
            'customer_name' => 'Grace Moving',
            'customer_phone' => '9876543216',
            'shipping_address' => 'Kolkata, WB',
            'pincode' => '700001',
            'order_date' => '2026-09-01',
            'status' => 'in_transit',
            'shipment_status' => 'in_transit',
            'is_stuck' => false,
            'courier_name' => 'Blue Dart',
            'awb_number' => 'BD-ACTIVE-02',
            'length' => 10,
            'width' => 10,
            'height' => 10,
            'weight' => 500,
        ]);

        $response = $this->get(route('manifest.index', ['status' => 'no_movement']));

        $response->assertStatus(200);
        $response->assertSee('ORD-STUCK-TRANSIT');
        $response->assertDontSee('ORD-ACTIVE-TRANSIT');
    }
}

