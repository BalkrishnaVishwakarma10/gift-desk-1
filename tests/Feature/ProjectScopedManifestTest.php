<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Manifest;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ProjectScopedManifestTest extends TestCase
{
    use RefreshDatabase;

    public function test_manifests_are_scoped_to_active_project(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $projectA = Project::factory()->create(['name' => 'Project A']);
        $projectB = Project::factory()->create(['name' => 'Project B']);

        $manifestA = Manifest::create([
            'project_id' => $projectA->id,
            'pickup_location' => 'Main Warehouse',
            'courier_name' => 'Blue Dart',
            'manager_name' => 'John',
            'created_by' => $admin->id,
            'status' => 'draft',
        ]);

        $manifestB = Manifest::create([
            'project_id' => $projectB->id,
            'pickup_location' => 'Main Warehouse',
            'courier_name' => 'Shree Maruti',
            'manager_name' => 'Dave',
            'created_by' => $admin->id,
            'status' => 'draft',
        ]);

        $response = $this->actingAs($admin)
            ->withSession(['active_project_id' => $projectA->id])
            ->get(route('manifest.index'));

        $response->assertOk();
        $response->assertSee($manifestA->formatted_id);
        $response->assertDontSee($manifestB->formatted_id);
    }
}
