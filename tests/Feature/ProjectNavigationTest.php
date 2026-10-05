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
            ->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('id="active-project-pill"', false);
        $response->assertSee('Festive Diwali');
        $response->assertSee('Orders');
        $response->assertSee('Manifest');
        $response->assertSee('Fulfillment');
        $response->assertSee(route('projects.clear-active'));
    }
}
