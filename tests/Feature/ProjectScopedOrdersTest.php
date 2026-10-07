<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ProjectScopedOrdersTest extends TestCase
{
    use RefreshDatabase;

    public function test_orders_are_scoped_to_active_project(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $projectA = Project::factory()->create(['name' => 'Project Alpha']);
        $projectB = Project::factory()->create(['name' => 'Project Beta']);

        $orderA = Order::factory()->create([
            'project_id' => $projectA->id,
            'order_number' => 'ORD-AAA-001',
            'customer_name' => 'Alice in Alpha',
        ]);
        $orderB = Order::factory()->create([
            'project_id' => $projectB->id,
            'order_number' => 'ORD-BBB-002',
            'customer_name' => 'Bob in Beta',
        ]);

        $response = $this->actingAs($admin)
            ->withSession(['active_project_id' => $projectA->id])
            ->get(route('orders.index'));

        $response->assertOk();
        $response->assertSee('ORD-AAA-001');
        $response->assertDontSee('ORD-BBB-002');
    }

    public function test_all_orders_visible_when_no_active_project(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $projectA = Project::factory()->create();
        $projectB = Project::factory()->create();

        $orderA = Order::factory()->create(['project_id' => $projectA->id, 'order_number' => 'ORD-AAA-001']);
        $orderB = Order::factory()->create(['project_id' => $projectB->id, 'order_number' => 'ORD-BBB-002']);

        $response = $this->actingAs($admin)->get(route('orders.index'));

        $response->assertOk();
        $response->assertSee('ORD-AAA-001');
        $response->assertSee('ORD-BBB-002');
    }
}
