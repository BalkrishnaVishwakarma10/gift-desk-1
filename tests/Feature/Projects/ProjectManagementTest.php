<?php

declare(strict_types=1);

namespace Tests\Feature\Projects;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ProjectManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->createAdminUser();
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

    public function test_updating_project_amount_synchronizes_to_all_project_orders_and_items(): void
    {
        $project = Project::query()->create([
            'name' => 'Corporate Gift Project',
            'code' => 'CGP-001',
            'client_name' => 'Acme Corp',
            'amount' => 500.00,
            'box_pack_size' => 1,
            'status' => 'active',
        ]);

        $order1 = Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-SYNC-001',
            'customer_name' => 'Alice Johnson',
            'order_date' => '2026-09-01',
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'amount' => 500.00,
        ]);

        $item1 = OrderItem::query()->create([
            'order_id' => $order1->id,
            'product_name' => 'Jade Plant',
            'quantity' => 2,
            'unit_price' => 500.00,
            'line_total' => 1000.00,
        ]);

        $order2 = Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-SYNC-002',
            'customer_name' => 'Bob Smith',
            'order_date' => '2026-09-01',
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'amount' => 500.00,
        ]);

        $item2 = OrderItem::query()->create([
            'order_id' => $order2->id,
            'product_name' => 'Money Plant',
            'quantity' => 1,
            'unit_price' => 500.00,
            'line_total' => 500.00,
        ]);

        // Update the project price to 750.00
        $response = $this->actingAs($this->user)->put(route('projects.update', $project), [
            'name' => 'Corporate Gift Project',
            'code' => 'CGP-001',
            'client_name' => 'Acme Corp',
            'amount' => 750.00,
            'box_pack_size' => 1,
            'status' => 'active',
        ]);

        $response->assertRedirect(route('projects.index'));
        $response->assertSessionHas('status', 'project-updated');

        // Check project amount in database
        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'amount' => 750.00,
        ]);

        // Check both orders have updated amount in database
        $this->assertDatabaseHas('orders', [
            'id' => $order1->id,
            'amount' => 750.00,
        ]);
        $this->assertDatabaseHas('orders', [
            'id' => $order2->id,
            'amount' => 750.00,
        ]);

        // Check order items have updated unit_price and line_total
        $this->assertDatabaseHas('order_items', [
            'id' => $item1->id,
            'unit_price' => 750.00,
            'line_total' => 1500.00,
        ]);
        $this->assertDatabaseHas('order_items', [
            'id' => $item2->id,
            'unit_price' => 750.00,
            'line_total' => 750.00,
        ]);

        // Verify that order details page renders the updated price
        $viewOrderResponse = $this->actingAs($this->user)->get(route('orders.show', $order1));
        $viewOrderResponse->assertOk();
        $viewOrderResponse->assertSee('₹750.00');
    }

    public function test_order_with_zero_amount_falls_back_to_project_amount(): void
    {
        $project = Project::query()->create([
            'name' => 'Fall Back Project',
            'code' => 'FBP-001',
            'client_name' => 'Beta Corp',
            'amount' => 350.00,
            'box_pack_size' => 1,
            'status' => 'active',
        ]);

        $order = new Order([
            'project_id' => $project->id,
            'order_number' => 'ORD-FALLBACK-001',
            'customer_name' => 'Charlie',
            'order_date' => '2026-09-01',
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'amount' => 0.00,
        ]);
        $order->save();

        $this->assertEquals(350.00, $order->amount);
    }

    public function test_purchase_order_displays_amount_per_item_and_calculates_order_value_by_box_pack_size(): void
    {
        $project = Project::query()->create([
            'name' => 'Plant Gift Corporate',
            'code' => 'PGC-001',
            'client_name' => 'Enterprise Client',
            'po_number' => 'PO-140627084',
            'amount' => 245.00,
            'box_pack_size' => 2,
            'order_quantity' => 100,
            'project_value' => 49000.00,
            'status' => 'active',
        ]);

        // 1. Check project show view renders Amount Per Item and calculated Amount Per Order
        $showRes = $this->actingAs($this->user)->get(route('projects.show', $project));
        $showRes->assertOk();
        $showRes->assertSee('Amount Per Item');
        $showRes->assertSee('₹245.00');
        $showRes->assertSee('Amount Per Order (Pack of 2)');
        $showRes->assertSee('₹490.00');

        // 2. Check creating an order defaults amount to 245 * 2 = 490.00
        $order = new Order([
            'project_id' => $project->id,
            'order_number' => 'ORD-PGC-001',
            'customer_name' => 'David Miller',
            'order_date' => '2026-09-01',
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'amount' => 0.00,
        ]);
        $order->save();

        $this->assertEquals(490.00, $order->fresh()->amount);

        // 3. Check shipment form data reflects calculated amount and box pack size
        $formDataRes = $this->actingAs($this->user)->getJson("/api/orders/{$order->id}/shipment-form");
        $formDataRes->assertOk();
        $formDataRes->assertJson([
            'box_pack_size' => 2,
            'amount' => 490.00,
        ]);
    }

    public function test_projects_index_renders_clickable_status_filter_buttons_and_filters_results(): void
    {
        Project::factory()->create(['name' => 'Active Green Project', 'status' => 'active']);
        Project::factory()->create(['name' => 'Completed Gold Project', 'status' => 'completed']);

        $allResp = $this->actingAs($this->user)->get(route('projects.index'));
        $allResp->assertOk();
        $allResp->assertDontSee('<select name="status"', false);
        $allResp->assertSee('class="status-pill-group"', false);
        $allResp->assertSee('Active Green Project');
        $allResp->assertSee('Completed Gold Project');

        $filteredResp = $this->actingAs($this->user)->get(route('projects.index', ['status' => 'completed']));
        $filteredResp->assertOk();
        $filteredResp->assertSee("value = 'completed'", false);

        $html = $filteredResp->getContent();
        $tableStart = strpos($html, '<form method="POST" id="bulk-action-form"');
        $tableEnd = strpos($html, '</table>', (int) $tableStart);
        $this->assertNotFalse($tableStart);
        $this->assertNotFalse($tableEnd);
        $tableHtml = substr($html, $tableStart, $tableEnd - $tableStart);

        $this->assertStringContainsString('Completed Gold Project', $tableHtml);
        $this->assertStringNotContainsString('Active Green Project', $tableHtml);
    }
}
