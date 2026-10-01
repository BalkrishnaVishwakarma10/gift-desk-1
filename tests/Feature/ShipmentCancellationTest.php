<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\MarutiAwb;
use App\Models\Order;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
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
            'message' => 'Shipment booking cancelled successfully.',
        ]);

        $order->refresh();
        $this->assertEquals('cancelled', $order->shipment_status);
        $this->assertEquals('cancelled', $order->printing_status);
        $this->assertEquals(0.00, (float) $order->shipping_cost);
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
        $this->assertEquals(0.00, (float) $order->shipping_cost);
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

    public function test_it_cancels_shree_maruti_shipment_and_marks_awb_cancelled(): void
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

        $awb = MarutiAwb::query()->create([
            'awb_number' => 'SMCS-CANCEL-123',
            'status' => 'used',
            'assigned_at' => now(),
        ]);

        $order = Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-MARUTI-123',
            'customer_name' => 'Maruti Client',
            'order_date' => now(),
            'shipment_status' => 'booked',
            'courier_name' => 'Shree Maruti',
            'awb_number' => 'SMCS-CANCEL-123',
            'amount' => 500,
        ]);

        $awb->update(['order_id' => $order->id]);

        \App\Models\Setting::setValue('courier_partners', json_encode([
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

        $response = $this->actingAs($user)->post('/api/shipments/cancel', [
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

        \App\Models\Setting::setValue('courier_partners', json_encode([
            [
                'id' => 'shipmozo-1',
                'name' => 'Shipmozo',
                'is_active' => true,
                'active_environment' => 'test',
            ],
        ]));

        $order = Order::query()->create([
            'project_id' => $project->id,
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

        $response = $this->actingAs($user)->post('/api/shipments/cancel', [
            'order_id' => $order->id,
        ]);

        $response->assertJson([
            'success' => true,
        ]);

        $order->refresh();
        $this->assertEquals('cancelled', $order->shipment_status);
        $this->assertNull($order->ship_id);
        $this->assertNull($order->reference_id);

        Http::assertSent(function (\Illuminate\Http\Client\Request $request) {
            if (str_contains($request->url(), 'cancel-order')) {
                return $request['order_id'] === 'SHIPMOZO-INT-888';
            }

            return true;
        });
    }
}
