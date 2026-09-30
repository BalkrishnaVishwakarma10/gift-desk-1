<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\Project;
use App\Models\User;
use App\Services\Contracts\ShipmentServiceInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class OrderStatusManagementAndSyncTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::query()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);

        $this->project = Project::query()->create([
            'name' => 'Corporate Gifts 2026',
            'client_name' => 'Acme Corp',
            'code' => 'CG26',
            'product_name' => 'Jade Plant, Money Plant',
            'amount' => 500.00,
            'box_pack_size' => 2,
        ]);
    }

    public function test_order_creation_with_custom_status(): void
    {
        $response = $this->actingAs($this->admin)->post(route('orders.store'), [
            'project_id' => $this->project->id,
            'order_number' => 'ORD-TEST-001',
            'customer_name' => 'Alice Johnson',
            'customer_phone' => '9876543210',
            'order_date' => now()->toDateString(),
            'target_date' => now()->addDays(5)->toDateString(),
            'status' => 'processing',
            'shipment_status' => 'not_booked',
            'address_line1' => 'Flat 101, Palm Grove',
            'city' => 'Pune',
            'pincode' => '411001',
            'length' => 10,
            'width' => 10,
            'height' => 10,
            'weight' => 500,
            'amount' => 500,
            'items' => [
                [
                    'product_name' => 'Jade Plant',
                    'quantity' => 2,
                    'unit_price' => 250,
                    'line_total' => 500,
                ],
            ],
        ]);

        $response->assertRedirect(route('orders.index'));

        $this->assertDatabaseHas('orders', [
            'order_number' => 'ORD-TEST-001',
            'status' => 'processing',
        ]);
    }

    public function test_order_show_view_renders_editable_status_selector(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-TEST-002',
            'customer_name' => 'Bob Smith',
            'customer_phone' => '9876543211',
            'order_date' => now()->toDateString(),
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'printing_status' => 'not_printed',
            'address_line1' => 'Flat 202, Oak Ridge',
            'city' => 'Mumbai',
            'pincode' => '400001',
            'length' => 10,
            'width' => 10,
            'height' => 10,
            'weight' => 500,
            'amount' => 500,
        ]);

        $response = $this->actingAs($this->admin)->get(route('orders.show', $order));

        $response->assertOk();
        $response->assertSee('id="order-status-quick-form"', false);
        $response->assertSee('id="order_status_select"', false);
        $response->assertSee('value="pending"', false);
        $response->assertSee('value="processing"', false);
        $response->assertSee('value="completed"', false);
        $response->assertSee('value="cancelled"', false);
    }

    public function test_manual_status_update_via_patch_request(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-TEST-003',
            'customer_name' => 'Charlie Brown',
            'customer_phone' => '9876543212',
            'order_date' => now()->toDateString(),
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'printing_status' => 'not_printed',
            'address_line1' => 'Flat 303, Maple View',
            'city' => 'Bangalore',
            'pincode' => '560001',
            'length' => 10,
            'width' => 10,
            'height' => 10,
            'weight' => 500,
            'amount' => 500,
        ]);

        // JSON / AJAX request
        $jsonResponse = $this->actingAs($this->admin)->patchJson(route('orders.status.update', $order), [
            'status' => 'processing',
        ]);

        $jsonResponse->assertOk();
        $jsonResponse->assertJson([
            'success' => true,
            'status' => 'processing',
        ]);

        $this->assertEquals('processing', $order->fresh()->status);

        // Standard HTTP redirect request
        $redirectResponse = $this->actingAs($this->admin)->patch(route('orders.status.update', $order), [
            'status' => 'completed',
        ]);

        $redirectResponse->assertRedirect();
        $this->assertEquals('completed', $order->fresh()->status);
    }

    public function test_shipment_status_progression_auto_updates_order_status(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-TEST-004',
            'customer_name' => 'Diana Prince',
            'customer_phone' => '9876543213',
            'order_date' => now()->toDateString(),
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'printing_status' => 'not_printed',
            'address_line1' => 'Flat 404, Themyscira Bay',
            'city' => 'Delhi',
            'pincode' => '110001',
            'length' => 10,
            'width' => 10,
            'height' => 10,
            'weight' => 500,
            'amount' => 500,
        ]);

        $shipmentService = app(ShipmentServiceInterface::class);

        // 1. When shipment moves to 'booked' -> order status automatically becomes 'processing'
        $shipmentService->updateStatus($order, 'booked', 'Booked courier');
        $this->assertEquals('processing', $order->fresh()->status);
        $this->assertEquals('booked', $order->fresh()->shipment_status);

        // 2. When shipment moves to 'manifested' -> order status remains 'processing'
        $shipmentService->updateStatus($order->fresh(), 'manifested', 'Manifested handover');
        $this->assertEquals('processing', $order->fresh()->status);
        $this->assertEquals('manifested', $order->fresh()->shipment_status);

        // 3. When shipment moves to 'in_transit' -> order status remains 'processing'
        $shipmentService->updateStatus($order->fresh(), 'in_transit', 'In transit');
        $this->assertEquals('processing', $order->fresh()->status);

        // 4. When shipment moves to 'ofd' -> order status remains 'processing'
        $shipmentService->updateStatus($order->fresh(), 'ofd', 'Out for delivery');
        $this->assertEquals('processing', $order->fresh()->status);

        // 5. When shipment moves to 'delivered' -> order status automatically becomes 'completed'
        $shipmentService->updateStatus($order->fresh(), 'delivered', 'Parcel delivered');
        $this->assertEquals('completed', $order->fresh()->status);
        $this->assertEquals('delivered', $order->fresh()->shipment_status);
    }

    public function test_cancelling_shipment_booking_reverts_order_status_to_pending(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-TEST-005',
            'customer_name' => 'Edward Nigma',
            'customer_phone' => '9876543214',
            'order_date' => now()->toDateString(),
            'status' => 'processing',
            'shipment_status' => 'booked',
            'courier_name' => 'Blue Dart',
            'awb_number' => '12345678901',
            'printing_status' => 'generated',
            'address_line1' => 'Flat 505, Gotham Plaza',
            'city' => 'Pune',
            'pincode' => '411001',
            'length' => 10,
            'width' => 10,
            'height' => 10,
            'weight' => 500,
            'amount' => 500,
        ]);

        // Cancel shipment booking via ShipmentController endpoint
        $response = $this->actingAs($this->admin)->postJson('/api/shipments/cancel', [
            'order_id' => $order->id,
            'reason' => 'Need to change courier service',
        ]);

        $response->assertOk();
        $response->assertJson(['success' => true]);

        $fresh = $order->fresh();
        $this->assertEquals('cancelled', $fresh->shipment_status);
        // Order itself must NOT be cancelled; it reverts to pending for rebooking
        $this->assertEquals('pending', $fresh->status);
    }

    public function test_order_status_update_validates_and_persists_properly(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-TEST-006',
            'customer_name' => 'Frank Castle',
            'customer_phone' => '9876543215',
            'order_date' => now()->toDateString(),
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'printing_status' => 'not_printed',
            'address_line1' => 'Flat 606, Safe House',
            'city' => 'Mumbai',
            'pincode' => '400001',
            'length' => 10,
            'width' => 10,
            'height' => 10,
            'weight' => 500,
            'amount' => 500,
        ]);

        $invalidResponse = $this->actingAs($this->admin)->patchJson(route('orders.status.update', $order), [
            'status' => 'invalid_status_value',
        ]);
        $invalidResponse->assertUnprocessable();

        $validResponse = $this->actingAs($this->admin)->patchJson(route('orders.status.update', $order), [
            'status' => 'completed',
        ]);
        $validResponse->assertOk();
        $validResponse->assertJson([
            'success' => true,
            'status' => 'completed',
        ]);

        $this->assertEquals('completed', $order->fresh()->status);
    }
}
