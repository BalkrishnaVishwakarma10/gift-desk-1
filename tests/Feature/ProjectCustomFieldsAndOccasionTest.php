<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class ProjectCustomFieldsAndOccasionTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::query()->create([
            'name' => 'Project Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('password123'),
        ]);
    }

    public function test_it_creates_a_project_with_birthday_gifting_occasion(): void
    {
        $response = $this->actingAs($this->user)->post(route('projects.store'), [
            'name' => 'Birthday Plants Gifting 2026',
            'client_name' => 'Tech Solutions Ltd',
            'client_phone' => '9876543210',
            'amount' => 750.00,
            'status' => 'active',
            'project_mode' => 'Corporate Gifting',
            'occasion' => 'Birthday Gifting',
        ]);

        $response->assertRedirect();

        $project = Project::query()->where('name', 'Birthday Plants Gifting 2026')->first();
        $this->assertNotNull($project);
        $this->assertEquals('Birthday Gifting', $project->occasion);
        $this->assertEquals('Corporate Gifting', $project->project_mode);
    }

    public function test_it_creates_a_project_with_custom_mode_and_custom_occasion(): void
    {
        $response = $this->actingAs($this->user)->post(route('projects.store'), [
            'name' => 'VIP Annual Gala Project',
            'client_name' => 'Apex Holdings',
            'client_phone' => '9876543211',
            'amount' => 1200.00,
            'status' => 'active',
            'project_mode' => 'Custom Executive Dispatch Plan',
            'occasion' => 'Annual Company Anniversary Gala',
        ]);

        $response->assertRedirect();

        $project = Project::query()->where('name', 'VIP Annual Gala Project')->first();
        $this->assertNotNull($project);
        $this->assertEquals('Custom Executive Dispatch Plan', $project->project_mode);
        $this->assertEquals('Annual Company Anniversary Gala', $project->occasion);
    }

    public function test_it_updates_a_project_with_custom_occasion_and_custom_mode(): void
    {
        $project = Project::query()->create([
            'name' => 'Summer Festive Project',
            'code' => 'PRJ-TEST-001',
            'client_name' => 'Global Retailers',
            'amount' => 450.00,
            'status' => 'active',
            'project_mode' => 'Corporate Gifting',
            'occasion' => 'Diwali Gifting',
        ]);

        $response = $this->actingAs($this->user)->put(route('projects.update', $project), [
            'name' => 'Summer Festive Project Updated',
            'code' => $project->code,
            'client_name' => 'Global Retailers',
            'amount' => 450.00,
            'status' => 'active',
            'project_mode' => 'Special On-Demand Mode',
            'occasion' => 'Employee Welcome Week',
        ]);

        $response->assertRedirect();

        $project->refresh();
        $this->assertEquals('Special On-Demand Mode', $project->project_mode);
        $this->assertEquals('Employee Welcome Week', $project->occasion);
    }

    public function test_it_renders_birthday_gifting_option_on_create_page(): void
    {
        $response = $this->actingAs($this->user)->get(route('projects.create'));

        $response->assertOk();
        $response->assertSee('Birthday Gifting');
        $response->assertSee('Custom (Type your own...)');
        $response->assertSee('toggle_custom_occasion', false);
        $response->assertSee('toggle_custom_project_mode', false);
    }

    public function test_it_renders_project_show_page_with_custom_occasion_and_mode(): void
    {
        $project = Project::query()->create([
            'name' => 'Unique Custom Project',
            'code' => 'PRJ-TEST-002',
            'client_name' => 'Zenith Media',
            'amount' => 899.00,
            'status' => 'active',
            'project_mode' => 'Bespoke Logistics Mode',
            'occasion' => 'Founders Day Celebrations',
        ]);

        $response = $this->actingAs($this->user)->get(route('projects.show', $project));

        $response->assertOk();
        $response->assertSee('Bespoke Logistics Mode');
        $response->assertSee('Founders Day Celebrations');
    }
}
