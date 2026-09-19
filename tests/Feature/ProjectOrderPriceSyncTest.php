<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class ProjectOrderPriceSyncTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::query()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => Hash::make('password123'),
        ]);
    }

    public function test_updating_project_amount_synchronizes_to_all_project_orders_and_items(): void
    {
        $project = Project::query()->create([
            'name' => 'Corporate Gift Project',
            'code' => 'CGP-001',
            'client_name' => 'Acme Corp',
            'amount' => 500.00,
            'box_pack_size' => 1,
            'status' => 'active',
        ]);

        $order1 = Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-SYNC-001',
            'customer_name' => 'Alice Johnson',
            'order_date' => '2026-09-01',
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'amount' => 500.00,
        ]);

        $item1 = OrderItem::query()->create([
            'order_id' => $order1->id,
            'product_name' => 'Jade Plant',
            'quantity' => 2,
            'unit_price' => 500.00,
            'line_total' => 1000.00,
        ]);

        $order2 = Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-SYNC-002',
            'customer_name' => 'Bob Smith',
            'order_date' => '2026-09-01',
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'amount' => 500.00,
        ]);

        $item2 = OrderItem::query()->create([
            'order_id' => $order2->id,
            'product_name' => 'Money Plant',
            'quantity' => 1,
            'unit_price' => 500.00,
            'line_total' => 500.00,
        ]);

        // Update the project price to 750.00
        $response = $this->actingAs($this->user)->put(route('projects.update', $project), [
            'name' => 'Corporate Gift Project',
            'code' => 'CGP-001',
            'client_name' => 'Acme Corp',
            'amount' => 750.00,
            'box_pack_size' => 1,
            'status' => 'active',
        ]);

        $response->assertRedirect(route('projects.index'));
        $response->assertSessionHas('status', 'project-updated');

        // Check project amount in database
        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'amount' => 750.00,
        ]);

        // Check both orders have updated amount in database
        $this->assertDatabaseHas('orders', [
            'id' => $order1->id,
            'amount' => 750.00,
        ]);
        $this->assertDatabaseHas('orders', [
            'id' => $order2->id,
            'amount' => 750.00,
        ]);

        // Check order items have updated unit_price and line_total
        $this->assertDatabaseHas('order_items', [
            'id' => $item1->id,
            'unit_price' => 750.00,
            'line_total' => 1500.00, // 2 * 750
        ]);
        $this->assertDatabaseHas('order_items', [
            'id' => $item2->id,
            'unit_price' => 750.00,
            'line_total' => 750.00, // 1 * 750
        ]);

        // Verify that order details page renders the updated price
        $viewOrderResponse = $this->actingAs($this->user)->get(route('orders.show', $order1));
        $viewOrderResponse->assertOk();
        $viewOrderResponse->assertSee('₹750.00');
    }

    public function test_order_with_zero_amount_falls_back_to_project_amount(): void
    {
        $project = Project::query()->create([
            'name' => 'Fall Back Project',
            'code' => 'FBP-001',
            'client_name' => 'Beta Corp',
            'amount' => 350.00,
            'box_pack_size' => 1,
            'status' => 'active',
        ]);

        $order = new Order([
            'project_id' => $project->id,
            'order_number' => 'ORD-FALLBACK-001',
            'customer_name' => 'Charlie',
            'order_date' => '2026-09-01',
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'amount' => 0.00,
        ]);
        $order->save();

        $this->assertEquals(350.00, $order->amount);
    }
}
