<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ProjectWorkflowIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_complete_project_scoped_ui_workflow(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $project1 = Project::factory()->create(['name' => 'Corporate Gift Desk']);
        $project2 = Project::factory()->create(['name' => 'Retail Hampers']);

        Order::factory()->create(['project_id' => $project1->id, 'order_number' => 'ORD-CGD-101']);
        Order::factory()->create(['project_id' => $project2->id, 'order_number' => 'ORD-RET-202']);

        // 1. Visit dashboard without active project
        $dashRes = $this->actingAs($admin)->get(route('dashboard'));
        $dashRes->assertOk();
        $dashRes->assertDontSee('id="active-project-pill"', false);

        // 2. Select project 1
        $selectRes = $this->actingAs($admin)->get(route('projects.select', $project1));
        $selectRes->assertRedirect(route('orders.index'));

        // 3. Visit orders with active project 1
        $ordersRes = $this->actingAs($admin)
            ->withSession(['active_project_id' => $project1->id])
            ->get(route('orders.index'));
        $ordersRes->assertOk();
        $ordersRes->assertSee('ORD-CGD-101');
        $ordersRes->assertDontSee('ORD-RET-202');
        $ordersRes->assertSee('Corporate Gift Desk');

        // 4. Clear active project
        $clearRes = $this->actingAs($admin)
            ->withSession(['active_project_id' => $project1->id])
            ->get(route('projects.clear-active'));
        $clearRes->assertRedirect(route('projects.index'));

        // 5. Visit orders again without active project - both visible
        $ordersAllRes = $this->actingAs($admin)->get(route('orders.index'));
        $ordersAllRes->assertOk();
        $ordersAllRes->assertSee('ORD-CGD-101');
        $ordersAllRes->assertSee('ORD-RET-202');
    }
}
