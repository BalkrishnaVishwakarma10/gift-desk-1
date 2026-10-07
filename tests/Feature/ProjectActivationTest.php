<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ProjectActivationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_select_project_and_it_is_stored_in_session(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $project = Project::factory()->create(['name' => 'Alpha Project', 'code' => 'PRJ-ALPHA']);

        $response = $this->actingAs($user)
            ->get(route('projects.select', $project));

        $response->assertRedirect(route('orders.index'));
        $this->assertEquals($project->id, session('active_project_id'));
    }

    public function test_user_can_clear_active_project_from_session(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $project = Project::factory()->create();

        $response = $this->actingAs($user)
            ->withSession(['active_project_id' => $project->id])
            ->get(route('projects.clear-active'));

        $response->assertRedirect(route('projects.index'));
        $this->assertFalse(session()->has('active_project_id'));
    }
}
