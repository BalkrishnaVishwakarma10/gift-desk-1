<?php

declare(strict_types=1);

namespace Tests\Feature\Projects;

use App\Models\Order;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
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
        $response->assertSee('id="nav-export-report-btn"', false);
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
        $response->assertSee('id="nav-export-report-btn"', false);
        $response->assertSee(route('projects.clear-active'));

        // Export Report appears in navbar after Fulfillment (and not in page_actions)
        $html = $response->getContent();
        $fulfillmentPos = strpos($html, route('fulfillment.show', $project));
        $exportNavPos = strpos($html, 'id="nav-export-report-btn"');
        $this->assertNotFalse($fulfillmentPos);
        $this->assertNotFalse($exportNavPos);
        $this->assertGreaterThan($fulfillmentPos, $exportNavPos);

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

    public function test_create_order_page_auto_selects_and_locks_active_project(): void
    {
        $projectA = Project::factory()->create(['name' => 'Alpha Flora']);
        $projectB = Project::factory()->create(['name' => 'Beta Greens']);

        $response = $this->actingAs($this->admin)
            ->withSession(['active_project_id' => $projectA->id])
            ->get(route('orders.create'));

        $response->assertOk();
        $response->assertSee('<input type="hidden" name="project_id" value="'.$projectA->id.'">', false);
        $response->assertSee('id="project_select"', false);
        $response->assertSee('disabled', false);

        $html = $response->getContent();
        $selectStart = strpos($html, 'id="project_select"');
        $selectEnd = strpos($html, '</select>', (int) $selectStart);
        $this->assertNotFalse($selectStart);
        $this->assertNotFalse($selectEnd);

        $projectSelectHtml = substr($html, $selectStart, $selectEnd - $selectStart);
        $this->assertStringContainsString('Alpha Flora', $projectSelectHtml);
        $this->assertStringNotContainsString('Beta Greens', $projectSelectHtml);
    }

    public function test_import_modal_auto_selects_and_locks_active_project(): void
    {
        $projectA = Project::factory()->create(['name' => 'Alpha Flora']);
        $projectB = Project::factory()->create(['name' => 'Beta Greens']);

        $response = $this->actingAs($this->admin)
            ->withSession(['active_project_id' => $projectA->id])
            ->get(route('orders.index'));

        $response->assertOk();

        $html = $response->getContent();
        $modalStart = strpos($html, 'id="import-orders-modal"');
        $modalEnd = strpos($html, 'id="validation-import-modal"');
        $this->assertNotFalse($modalStart);
        $this->assertNotFalse($modalEnd);

        $importModalHtml = substr($html, $modalStart, $modalEnd - $modalStart);

        $this->assertStringContainsString('<input type="hidden" name="project_id" value="'.$projectA->id.'">', $importModalHtml);
        $this->assertStringContainsString('id="import_project_id" disabled', $importModalHtml);
        $this->assertStringContainsString('Alpha Flora', $importModalHtml);
        $this->assertStringNotContainsString('Beta Greens', $importModalHtml);
    }

    public function test_cannot_create_order_for_different_project_when_active_project_is_set(): void
    {
        $projectA = Project::factory()->create(['name' => 'Alpha Flora']);
        $projectB = Project::factory()->create(['name' => 'Beta Greens']);

        $payload = [
            'project_id' => $projectB->id,
            'order_number' => 'ORD-CROSS-001',
            'customer_name' => 'Jane Doe',
            'customer_phone' => '9876543210',
            'order_date' => now()->toDateString(),
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'length' => 10,
            'width' => 10,
            'height' => 10,
            'weight' => 500,
            'amount' => 450,
            'items' => [
                [
                    'product_name' => 'Ficus',
                    'quantity' => 1,
                    'unit_price' => 450,
                    'line_total' => 450,
                ],
            ],
        ];

        $blockedResponse = $this->actingAs($this->admin)
            ->withSession(['active_project_id' => $projectA->id])
            ->post(route('orders.store'), $payload);

        $blockedResponse->assertSessionHasErrors('project_id');
        $this->assertDatabaseMissing('orders', ['order_number' => 'ORD-CROSS-001']);

        $payload['project_id'] = $projectA->id;

        $allowedResponse = $this->actingAs($this->admin)
            ->withSession(['active_project_id' => $projectA->id])
            ->post(route('orders.store'), $payload);

        $allowedResponse->assertRedirect(route('orders.index'));
        $this->assertDatabaseHas('orders', [
            'order_number' => 'ORD-CROSS-001',
            'project_id' => $projectA->id,
        ]);
    }

    public function test_cannot_import_orders_for_different_project_when_active_project_is_set(): void
    {
        $projectA = Project::factory()->create(['name' => 'Alpha Flora']);
        $projectB = Project::factory()->create(['name' => 'Beta Greens']);

        $csv = implode("\n", [
            'order_number,customer_name,customer_phone,shipping_address,city,pincode,order_date',
            'ORD-IMP-CROSS-001,Jane Doe,9876543210,123 Green St,Mumbai,400001,2026-07-01',
        ]);

        $blockedResponse = $this->actingAs($this->admin)
            ->withSession(['active_project_id' => $projectA->id])
            ->post(route('orders.import'), [
                'project_id' => $projectB->id,
                'csv_file' => UploadedFile::fake()->createWithContent('orders.csv', $csv),
            ]);

        $blockedResponse->assertSessionHasErrors('project_id');
        $this->assertDatabaseMissing('orders', ['order_number' => 'ORD-IMP-CROSS-001']);

        $allowedResponse = $this->actingAs($this->admin)
            ->withSession(['active_project_id' => $projectA->id])
            ->post(route('orders.import'), [
                'project_id' => $projectA->id,
                'csv_file' => UploadedFile::fake()->createWithContent('orders.csv', $csv),
            ]);

        $allowedResponse->assertRedirect();
        $allowedResponse->assertSessionHas('status', 'orders-imported');
        $this->assertDatabaseHas('orders', [
            'order_number' => 'ORD-IMP-CROSS-001',
            'project_id' => $projectA->id,
        ]);
    }
}
