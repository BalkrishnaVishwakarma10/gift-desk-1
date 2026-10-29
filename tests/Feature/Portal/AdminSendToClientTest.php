<?php

declare(strict_types=1);

namespace Tests\Feature\Portal;

use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class AdminSendToClientTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_trigger_send_to_client_endpoint(): void
    {
        $user = $this->createBackOfficeUser();
        $this->actingAs($user);

        $project = Project::query()->create([
            'name' => 'Restricted Project',
            'code' => 'PRJ-RESTRICTED',
            'client_name' => 'Demo Client',
            'status' => 'in_progress',
        ]);

        $response = $this->post(route('projects.send-to-client', $project));
        $response->assertForbidden();
    }

    public function test_admin_can_generate_and_fetch_client_credentials_via_send_to_client(): void
    {
        $this->signInAdmin();

        $project = Project::query()->create([
            'name' => 'VIP Corporate Gifting',
            'code' => 'PRJ-VIP-GIFT',
            'client_name' => 'Google India',
            'client_email' => 'contact@google.com',
            'client_phone' => '9876543210',
            'status' => 'in_progress',
        ]);

        $response = $this->postJson(route('projects.send-to-client', $project));

        $response->assertOk();
        $response->assertJsonStructure([
            'status',
            'client_id',
            'portal_url',
            'login_url',
            'daily_access_limit',
            'today_views_count',
            'client_name',
            'client_email',
            'client_phone',
            'is_completed',
        ]);

        $json = $response->json();
        $this->assertEquals('success', $json['status']);
        $this->assertNotEmpty($json['client_id']);
        $this->assertStringContainsString('/portal/projects/', $json['portal_url']);
        $this->assertEquals(10, $json['daily_access_limit']);
        $this->assertFalse($json['is_completed']);

        // Check project in DB has credentials saved
        $fresh = $project->fresh();
        $this->assertEquals($json['client_id'], $fresh->client_access_id);
    }

    public function test_admin_can_regenerate_client_credentials(): void
    {
        $this->signInAdmin();

        $project = Project::query()->create([
            'name' => 'Regenerate Credentials Project',
            'code' => 'PRJ-REGEN',
            'client_name' => 'Amazon',
            'status' => 'in_progress',
        ]);

        $project->generateClientCredentials();
        $oldToken = $project->client_token;

        $response = $this->postJson(route('projects.send-to-client', $project), [
            'regenerate' => true,
        ]);

        $response->assertOk();
        $fresh = $project->fresh();
        $this->assertNotEquals($oldToken, $fresh->client_token);
    }

    public function test_send_to_client_button_rendered_for_admin_on_project_show_page(): void
    {
        $admin = $this->signInAdmin();

        $project = Project::query()->create([
            'name' => 'Show Page Project',
            'code' => 'PRJ-SHOW-01',
            'client_name' => 'Microsoft',
            'status' => 'in_progress',
        ]);

        $response = $this->get(route('projects.show', $project));
        $response->assertOk();
        $response->assertSee('Send to Client');
        $response->assertSee('openSendToClientModal');
    }

    public function test_send_to_client_button_not_rendered_for_regular_user_on_project_show_page(): void
    {
        $this->actingAs($this->createBackOfficeUser());

        $project = Project::query()->create([
            'name' => 'Show Page Project',
            'code' => 'PRJ-SHOW-02',
            'client_name' => 'Microsoft',
            'status' => 'in_progress',
        ]);

        $response = $this->get(route('projects.show', $project));
        $response->assertOk();
        $response->assertDontSee('Send to Client');
    }
}
