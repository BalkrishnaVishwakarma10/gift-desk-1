<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ProjectNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_navigation_shows_only_dashboard_projects_and_activity(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Dashboard');
        $response->assertSee('Projects');
        $response->assertSee('Activity Logs');
        $response->assertDontSee('id="active-project-pill"', false);
    }

    public function test_navigation_displays_active_project_pill_and_project_tabs_when_active(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $project = Project::factory()->create(['name' => 'Festive Diwali', 'code' => 'DIWALI-2026']);

        $response = $this->actingAs($admin)
            ->withSession(['active_project_id' => $project->id])
            ->get(route('orders.index'));

        $response->assertOk();
        $response->assertSee('id="active-project-pill"', false);
        $response->assertSee('Festive Diwali');
        $response->assertSee('Orders');
        $response->assertSee('Manifest');
        $response->assertSee('Fulfillment');
        $response->assertSee(route('projects.clear-active'));

        // Dashboard, Projects, and Activity nav links are hidden from navbar
        $response->assertDontSee('href="' . route('projects.index') . '"', false);
        $response->assertDontSee('href="' . route('activity-logs.index') . '"', false);
        $response->assertDontSee('Projects</a>', false);
        $response->assertDontSee('Activity Logs');
        $response->assertDontSee('href="' . route('dashboard') . '" class="nav-link', false);
    }

    public function test_orders_page_does_not_contain_project_and_target_date_filters(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $project = Project::factory()->create(['name' => 'Festive Diwali', 'code' => 'DIWALI-2026']);

        $response = $this->actingAs($admin)
            ->withSession(['active_project_id' => $project->id])
            ->get(route('orders.index'));

        $response->assertOk();
        $response->assertDontSee('name="project_name"', false);
        $response->assertDontSee('name="target_date_filter"', false);
    }
}
