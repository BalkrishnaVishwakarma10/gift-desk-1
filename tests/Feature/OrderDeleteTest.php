<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Project;
use App\Models\ShipmentLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class OrderDeleteTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::query()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => Hash::make('password123'),
        ]);

        $this->project = Project::query()->create([
            'name' => 'Project Plants',
            'code' => 'PP-001',
            'client_name' => 'Client Plants',
            'status' => 'active',
        ]);
    }

    public function test_single_order_is_permanently_deleted_from_database(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-DEL-001',
            'customer_name' => 'John Doe',
            'order_date' => '2026-09-01',
            'status' => 'pending',
            'shipment_status' => 'not_booked',
        ]);

        $item = OrderItem::query()->create([
            'order_id' => $order->id,
            'product_name' => 'Jade Plant',
            'quantity' => 2,
            'unit_price' => 150,
            'line_total' => 300,
        ]);

        $response = $this->actingAs($this->user)
            ->delete(route('orders.destroy', $order));

        $response->assertRedirect(route('orders.index'));
        $response->assertSessionHas('status', 'order-deleted');

        // Verify permanent removal from MySQL database table
        $this->assertDatabaseMissing('orders', ['id' => $order->id]);
        $this->assertDatabaseMissing('order_items', ['id' => $item->id]);
        $this->assertSame(0, DB::table('orders')->where('id', $order->id)->count());
    }

    public function test_bulk_delete_via_bulk_action_permanently_deletes_all_selected_orders(): void
    {
        $order1 = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-BULK-001',
            'customer_name' => 'Alice',
            'order_date' => '2026-09-01',
            'status' => 'pending',
            'shipment_status' => 'not_booked',
        ]);

        $order2 = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-BULK-002',
            'customer_name' => 'Bob',
            'order_date' => '2026-09-01',
            'status' => 'pending',
            'shipment_status' => 'not_booked',
        ]);

        $response = $this->actingAs($this->user)
            ->post(route('orders.bulk-action'), [
                'ids' => [$order1->id, $order2->id],
                'bulk_action' => 'delete',
            ]);

        $response->assertSessionHas('status', 'bulk-orders-deleted');
        $response->assertSessionHas('bulk_count', 2);

        // Verify permanent removal from DB
        $this->assertDatabaseMissing('orders', ['id' => $order1->id]);
        $this->assertDatabaseMissing('orders', ['id' => $order2->id]);
        $this->assertSame(0, DB::table('orders')->whereIn('id', [$order1->id, $order2->id])->count());
    }

    public function test_bulk_destroy_permanently_deletes_orders(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-BULK-003',
            'customer_name' => 'Charlie',
            'order_date' => '2026-09-01',
            'status' => 'pending',
            'shipment_status' => 'not_booked',
        ]);

        $response = $this->actingAs($this->user)
            ->post(route('orders.bulk-delete'), [
                'ids' => [$order->id],
            ]);

        $response->assertSessionHas('status', 'orders-deleted');
        $this->assertDatabaseMissing('orders', ['id' => $order->id]);
        $this->assertSame(0, DB::table('orders')->where('id', $order->id)->count());
    }
}
