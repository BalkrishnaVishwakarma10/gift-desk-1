<?php

declare(strict_types=1);

namespace Tests\Feature\Projects;

use App\Models\Order;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ProjectSessionAndScopingTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = $this->createAdminUser();
    }

    public function test_user_can_select_project_and_it_is_stored_in_session(): void
    {
        $project = Project::factory()->create(['name' => 'Alpha Project', 'code' => 'PRJ-ALPHA']);

        $response = $this->actingAs($this->admin)
            ->get(route('projects.select', $project));

        $response->assertRedirect(route('orders.index'));
        $this->assertEquals($project->id, session('active_project_id'));
    }

    public function test_user_can_clear_active_project_from_session(): void
    {
        $project = Project::factory()->create();

        $response = $this->actingAs($this->admin)
            ->withSession(['active_project_id' => $project->id])
            ->get(route('projects.clear-active'));

        $response->assertRedirect(route('projects.index'));
        $this->assertFalse(session()->has('active_project_id'));
    }

    public function test_default_navigation_shows_only_dashboard_projects_and_activity(): void
    {
        $response = $this->actingAs($this->admin)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Dashboard');
        $response->assertSee('Projects');
        $response->assertSee('Activity Logs');
        $response->assertDontSee('id="active-project-pill"', false);
    }

    public function test_navigation_displays_active_project_pill_and_project_tabs_when_active(): void
    {
        $project = Project::factory()->create(['name' => 'Festive Diwali', 'code' => 'DIWALI-2026']);

        $response = $this->actingAs($this->admin)
            ->withSession(['active_project_id' => $project->id])
            ->get(route('orders.index'));

        $response->assertOk();
        $response->assertSee('id="active-project-pill"', false);
        $response->assertSee('Festive Diwali');
        $response->assertSee('Orders');
        $response->assertSee('Manifest');
        $response->assertSee('Fulfillment');
        $response->assertSee(route('projects.clear-active'));

        // Dashboard, Projects, and Activity nav links are hidden from navbar in active project mode
        $response->assertDontSee('href="' . route('projects.index') . '"', false);
        $response->assertDontSee('href="' . route('activity-logs.index') . '"', false);
        $response->assertDontSee('Projects</a>', false);
        $response->assertDontSee('Activity Logs');
        $response->assertDontSee('href="' . route('dashboard') . '" class="nav-link', false);
    }

    public function test_orders_page_does_not_contain_project_and_target_date_filters(): void
    {
        $project = Project::factory()->create(['name' => 'Festive Diwali', 'code' => 'DIWALI-2026']);

        $response = $this->actingAs($this->admin)
            ->withSession(['active_project_id' => $project->id])
            ->get(route('orders.index'));

        $response->assertOk();
        $response->assertDontSee('name="project_name"', false);
        $response->assertDontSee('name="target_date_filter"', false);
    }

    public function test_orders_are_scoped_to_active_project(): void
    {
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

        $response = $this->actingAs($this->admin)
            ->withSession(['active_project_id' => $projectA->id])
            ->get(route('orders.index'));

        $response->assertOk();
        $response->assertSee('ORD-AAA-001');
        $response->assertDontSee('ORD-BBB-002');
    }

    public function test_all_orders_visible_when_no_active_project(): void
    {
        $projectA = Project::factory()->create();
        $projectB = Project::factory()->create();

        $orderA = Order::factory()->create(['project_id' => $projectA->id, 'order_number' => 'ORD-AAA-001']);
        $orderB = Order::factory()->create(['project_id' => $projectB->id, 'order_number' => 'ORD-BBB-002']);

        $response = $this->actingAs($this->admin)->get(route('orders.index'));

        $response->assertOk();
        $response->assertSee('ORD-AAA-001');
        $response->assertSee('ORD-BBB-002');
    }

    public function test_complete_project_scoped_ui_workflow(): void
    {
        $project1 = Project::factory()->create(['name' => 'Corporate Gift Desk']);
        $project2 = Project::factory()->create(['name' => 'Retail Hampers']);

        Order::factory()->create(['project_id' => $project1->id, 'order_number' => 'ORD-CGD-101']);
        Order::factory()->create(['project_id' => $project2->id, 'order_number' => 'ORD-RET-202']);

        // 1. Visit dashboard without active project
        $dashRes = $this->actingAs($this->admin)->get(route('dashboard'));
        $dashRes->assertOk();
        $dashRes->assertDontSee('id="active-project-pill"', false);

        // 2. Select project 1
        $selectRes = $this->actingAs($this->admin)->get(route('projects.select', $project1));
        $selectRes->assertRedirect(route('orders.index'));

        // 3. Visit orders with active project 1
        $ordersRes = $this->actingAs($this->admin)
            ->withSession(['active_project_id' => $project1->id])
            ->get(route('orders.index'));
        $ordersRes->assertOk();
        $ordersRes->assertSee('ORD-CGD-101');
        $ordersRes->assertDontSee('ORD-RET-202');
        $ordersRes->assertSee('Corporate Gift Desk');

        // 4. Clear active project
        $clearRes = $this->actingAs($this->admin)
            ->withSession(['active_project_id' => $project1->id])
            ->get(route('projects.clear-active'));
        $clearRes->assertRedirect(route('projects.index'));

        // 5. Visit orders again without active project - both visible
        $ordersAllRes = $this->actingAs($this->admin)->get(route('orders.index'));
        $ordersAllRes->assertOk();
        $ordersAllRes->assertSee('ORD-CGD-101');
        $ordersAllRes->assertSee('ORD-RET-202');
    }
}
