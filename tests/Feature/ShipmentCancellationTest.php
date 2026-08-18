<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Models\Order;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class ShipmentCancellationTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_updates_statuses_to_cancelled_on_individual_shipment_cancellation(): void
    {
        $user = User::query()->create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => Hash::make('password123'),
        ]);

        $project = Project::query()->create([
            'name' => 'Plantsguru project',
            'code' => 'PG',
            'client_name' => 'Self',
        ]);

        $order = Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-12345',
            'customer_name' => 'John Client',
            'order_date' => now(),
            'shipment_status' => 'booked',
            'printing_status' => 'generated',
            'shipping_cost' => 10,
            'amount' => 115,
        ]);

        $response = $this->actingAs($user)->post('/api/shipments/cancel', [
            'order_id' => $order->id,
        ]);

        $response->assertJson([
            'success' => true,
            'message' => 'Shipment booking cancelled successfully.'
        ]);

        $order->refresh();
        $this->assertEquals('cancelled', $order->shipment_status);
        $this->assertEquals('cancelled', $order->printing_status);
    }

    public function test_it_updates_statuses_to_cancelled_on_manifest_controller_cancellation(): void
    {
        $user = User::query()->create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => Hash::make('password123'),
        ]);

        $project = Project::query()->create([
            'name' => 'Plantsguru project',
            'code' => 'PG',
            'client_name' => 'Self',
        ]);

        $order = Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-54321',
            'customer_name' => 'Jane Client',
            'order_date' => now(),
            'shipment_status' => 'booked',
            'printing_status' => 'printed',
            'shipping_cost' => 20,
            'amount' => 230,
        ]);

        $response = $this->actingAs($user)->post(route('manifest.order.cancel-booking', $order->warehouse_id ?? $order->id));

        $response->assertRedirect();
        $response->assertSessionHas('status', 'booking-cancelled');

        $order->refresh();
        $this->assertEquals('cancelled', $order->shipment_status);
        $this->assertEquals('cancelled', $order->printing_status);
    }

    public function test_it_updates_statuses_to_cancelled_on_manifest_controller_bulk_cancellation(): void
    {
        $user = User::query()->create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => Hash::make('password123'),
        ]);

        $project = Project::query()->create([
            'name' => 'Plantsguru project',
            'code' => 'PG',
            'client_name' => 'Self',
        ]);

        $order1 = Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-00001',
            'customer_name' => 'Jane Client 1',
            'order_date' => now(),
            'shipment_status' => 'booked',
            'printing_status' => 'printed',
            'shipping_cost' => 20,
            'amount' => 230,
        ]);

        $order2 = Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-00002',
            'customer_name' => 'Jane Client 2',
            'order_date' => now(),
            'shipment_status' => 'manifest_pending',
            'printing_status' => 'generated',
            'shipping_cost' => 30,
            'amount' => 345,
        ]);

        $response = $this->actingAs($user)->post(route('manifest.bulk-action'), [
            'ids' => [$order1->id, $order2->id],
            'bulk_action' => 'cancel_booking'
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status', 'booking-cancelled');
        $response->assertSessionHas('bulk_count', 2);

        $order1->refresh();
        $this->assertEquals('cancelled', $order1->shipment_status);
        $this->assertEquals('cancelled', $order1->printing_status);

        $order2->refresh();
        $this->assertEquals('cancelled', $order2->shipment_status);
        $this->assertEquals('cancelled', $order2->printing_status);
    }

    public function test_it_allows_loading_cancelled_orders_for_rebooking(): void
    {
        $user = User::query()->create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => Hash::make('password123'),
        ]);

        $project = Project::query()->create([
            'name' => 'Plantsguru project',
            'code' => 'PG',
            'client_name' => 'Self',
        ]);

        $order = Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-99999',
            'customer_name' => 'Cancelled Order Client',
            'order_date' => now(),
            'shipment_status' => 'cancelled',
            'shipping_cost' => 10,
            'amount' => 115,
        ]);

        $response = $this->actingAs($user)->get(route('orders.bulk-shipment', [
            'ids' => [$order->id],
        ]));

        $response->assertStatus(200);
    }

    public function test_it_cancels_shree_maruti_shipment_and_reverts_awb_inventory(): void
    {
        $user = User::query()->create([
            'name' => 'John Doe',
            'email' => 'maruti@example.com',
            'password' => Hash::make('password123'),
        ]);

        $project = Project::query()->create([
            'name' => 'Plantsguru project',
            'code' => 'PG',
            'client_name' => 'Self',
        ]);

        $awb = \App\Models\MarutiAwb::query()->create([
            'awb_number' => 'SMCS-CANCEL-123',
            'status'     => 'used',
            'assigned_at'=> now(),
        ]);

        $order = Order::query()->create([
            'project_id'     => $project->id,
            'order_number'   => 'ORD-MARUTI-123',
            'customer_name'  => 'Maruti Client',
            'order_date'     => now(),
            'shipment_status'=> 'booked',
            'courier_name'   => 'Shree Maruti',
            'awb_number'     => 'SMCS-CANCEL-123',
            'amount'         => 500,
        ]);

        $awb->update(['order_id' => $order->id]);

        \Illuminate\Support\Facades\Http::fake([
            '*/login' => \Illuminate\Support\Facades\Http::response([
                'success'   => '1',
                'AuthToken' => 'fake_token',
            ], 200),
            '*/cancelbooking' => \Illuminate\Support\Facades\Http::response([
                'success' => '1',
                'message' => 'Data successfully cancelled.',
            ], 200),
        ]);

        $response = $this->actingAs($user)->post('/api/shipments/cancel', [
            'order_id' => $order->id,
            'reason'   => 'Test cancellation',
        ]);

        $response->assertJson([
            'success' => true,
        ]);

        $order->refresh();
        $this->assertEquals('cancelled', $order->shipment_status);

        $awb->refresh();
        $this->assertEquals('available', $awb->status);
        $this->assertNull($awb->order_id);
    }

    public function test_it_cancels_shipmozo_shipment(): void
    {
        $user = User::query()->create([
            'name' => 'John Doe',
            'email' => 'shipmozo@example.com',
            'password' => Hash::make('password123'),
        ]);

        $project = Project::query()->create([
            'name' => 'Plantsguru project',
            'code' => 'PG',
            'client_name' => 'Self',
        ]);

        $order = Order::query()->create([
            'project_id'     => $project->id,
            'order_number'   => 'ORD-SHIPMOZO-999',
            'customer_name'  => 'Shipmozo Client',
            'order_date'     => now(),
            'shipment_status'=> 'booked',
            'courier_name'   => 'Shipmozo (Delhivery)',
            'awb_number'     => 'AWB-SHIPMOZO-999',
            'amount'         => 300,
        ]);

        \Illuminate\Support\Facades\Http::fake([
            '*/cancel-order' => \Illuminate\Support\Facades\Http::response([
                'result'  => '1',
                'message' => 'Order cancelled successfully',
            ], 200),
        ]);

        $response = $this->actingAs($user)->post('/api/shipments/cancel', [
            'order_id' => $order->id,
        ]);

        $response->assertJson([
            'success' => true,
        ]);

        $order->refresh();
        $this->assertEquals('cancelled', $order->shipment_status);
    }
}
