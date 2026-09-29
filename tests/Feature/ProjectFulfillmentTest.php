<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectFulfillmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_fulfillment_dashboard_loads_correctly(): void
    {
        $user = User::query()->create([
            'name' => 'Fulfillment Admin',
            'email' => 'admin@plantsguru.com',
            'password' => bcrypt('password'),
        ]);

        $project = Project::query()->create([
            'name' => 'Corporate Gifting P1',
            'code' => 'PRJ-FULL-01',
            'client_name' => 'Acme Corp',
            'box_pack_size' => 2,
            'pot_type' => 'Plastic',
            'pot_size' => '4 inch',
            'box_type' => 'Brown',
        ]);

        Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-F1',
            'customer_name' => 'Jane Doe',
            'order_date' => now(),
            'status' => 'pending',
            'amount' => 100,
        ]);

        $response = $this->actingAs($user)->get(route('fulfillment.index'));

        $response->assertStatus(200);
        $response->assertSee('Corporate Gifting P1');
        $response->assertSee('Acme Corp');
    }

    public function test_fulfillment_detail_page_loads_and_auto_creates_fulfillment_record(): void
    {
        $user = User::query()->create([
            'name' => 'Fulfillment Admin',
            'email' => 'admin2@plantsguru.com',
            'password' => bcrypt('password'),
        ]);

        $project = Project::query()->create([
            'name' => 'Green Office Project',
            'code' => 'PRJ-FULL-02',
            'client_name' => 'Client B',
            'box_pack_size' => 3,
            'branding' => ['Custom Sleeve', 'Logo Sticker'],
        ]);

        Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-F2',
            'customer_name' => 'John Smith',
            'order_date' => now(),
            'status' => 'pending',
            'amount' => 250,
        ]);

        $response = $this->actingAs($user)->get(route('fulfillment.show', $project));

        $response->assertStatus(200);
        $response->assertSee('Green Office Project');
        $response->assertSee('Custom Sleeve');

        $this->assertDatabaseHas('project_fulfillments', [
            'project_id' => $project->id,
            'target_plants_count' => 3,
        ]);
    }

    public function test_user_can_update_project_fulfillment_details(): void
    {
        $user = User::query()->create([
            'name' => 'Fulfillment Admin',
            'email' => 'admin3@plantsguru.com',
            'password' => bcrypt('password'),
        ]);

        $project = Project::query()->create([
            'name' => 'Festival Hampers',
            'code' => 'PRJ-FULL-03',
            'client_name' => 'Client C',
        ]);

        $response = $this->actingAs($user)->put(route('fulfillment.update', $project), [
            'target_plants_count' => 500,
            'purchased_plants_count' => 300,
            'plants_notes' => 'Jade plants procured from nursery A',
            'pot_type' => 'Ceramic',
            'pot_size' => '5 inch',
            'pot_color' => 'White',
            'target_pots_count' => 250,
            'purchased_pots_count' => 200,
            'box_type' => 'Four Colour',
            'sub_box_type' => 'Gift Box',
            'target_boxes_count' => 250,
            'purchased_boxes_count' => 250,
            'packaging_notes' => 'Boxes custom printed with client logo',
            'branding_status' => ['Custom Ribbon' => 'ready'],
            'fulfillment_status' => 'in_procurement',
        ]);

        $response->assertRedirect(route('fulfillment.show', $project));

        $this->assertDatabaseHas('project_fulfillments', [
            'project_id' => $project->id,
            'target_plants_count' => 500,
            'purchased_plants_count' => 300,
            'pot_color' => 'White',
            'fulfillment_status' => 'in_procurement',
        ]);
    }

    public function test_user_can_log_procurement_batch_which_increments_counts(): void
    {
        $user = User::query()->create([
            'name' => 'Procurement Officer',
            'email' => 'officer@plantsguru.com',
            'password' => bcrypt('password'),
        ]);

        $project = Project::query()->create([
            'name' => 'Bulk Resort Planting',
            'code' => 'PRJ-FULL-04',
            'client_name' => 'Client D',
        ]);

        $response = $this->actingAs($user)->post(route('fulfillment.log-procurement', $project), [
            'category' => 'plants',
            'item_name' => 'Areca Palm 6 inch',
            'quantity_added' => 150,
            'amount_per_unit' => 12.50,
            'other_expenses' => 250.00,
            'total_amount' => 2125.00,
            'notes' => 'Batch 1 delivered to warehouse',
        ]);

        $response->assertRedirect(route('fulfillment.show', $project));

        $this->assertDatabaseHas('project_procurement_logs', [
            'project_id' => $project->id,
            'user_id' => $user->id,
            'category' => 'plants',
            'item_name' => 'Areca Palm 6 inch',
            'quantity_added' => 150,
            'amount_per_unit' => 12.50,
            'other_expenses' => 250.00,
            'total_amount' => 2125.00,
        ]);

        $this->assertDatabaseHas('project_fulfillments', [
            'project_id' => $project->id,
            'purchased_plants_count' => 150,
        ]);
    }

    public function test_fulfillment_show_displays_10_status_courier_breakdown(): void
    {
        $user = User::query()->create([
            'name' => 'Fulfillment Supervisor',
            'email' => 'supervisor@plantsguru.com',
            'password' => bcrypt('password'),
        ]);

        $project = Project::query()->create([
            'name' => 'Ten Status Test Project',
            'code' => 'PRJ-10STAT',
            'client_name' => 'Multi Status Corp',
        ]);

        $statuses = [
            'not_booked',
            'booked',
            'manifested',
            'in_transit',
            'ofd',
            'ndr',
            'delivered',
            'rto',
            'cancelled',
        ];

        foreach ($statuses as $idx => $st) {
            Order::query()->create([
                'project_id' => $project->id,
                'order_number' => 'ORD-10S-' . ($idx + 1),
                'customer_name' => 'Customer ' . ($idx + 1),
                'order_date' => now(),
                'status' => 'confirmed',
                'shipment_status' => $st,
                'amount' => 500,
            ]);
        }

        $response = $this->actingAs($user)->get(route('fulfillment.show', $project));

        $response->assertOk();
        $response->assertSee('Courier &amp; Dispatch Overview', false);
        $response->assertSee('Total Orders');
        $response->assertSee('Unbooked');
        $response->assertSee('Booked');
        $response->assertSee('Manifested');
        $response->assertSee('In Transit');
        $response->assertSee('OFD');
        $response->assertSee('NDR');
        $response->assertSee('Delivered');
        $response->assertSee('RTO');
        $response->assertSee('Cancelled');
    }

    public function test_user_can_update_procurement_log_and_counts_are_resynced(): void
    {
        $user = User::query()->create([
            'name' => 'Fulfillment Supervisor',
            'email' => 'supervisor2@plantsguru.com',
            'password' => bcrypt('password'),
        ]);

        $project = Project::query()->create([
            'name' => 'Resync Test Project',
            'code' => 'PRJ-RESYNC-01',
            'client_name' => 'Resync Corp',
            'plant_items' => [
                ['name' => 'Snake Plant 5 inch', 'quantity' => 100],
            ],
        ]);

        $fulfillment = $project->getOrCreateFulfillment();

        // 1. Log initial procurement batch of 50
        $this->actingAs($user)->post(route('fulfillment.log-procurement', $project), [
            'category' => 'plants',
            'item_name' => 'Snake Plant 5 inch',
            'quantity_added' => 50,
            'amount_per_unit' => 20.00,
            'other_expenses' => 100.00,
            'total_amount' => 1100.00,
            'notes' => 'First batch',
        ]);

        $fulfillment->refresh();
        $this->assertEquals(50, $fulfillment->purchased_plants_count);

        $log = $project->procurementLogs()->first();
        $this->assertNotNull($log);

        // 2. Update the procurement log to 80 units
        $response = $this->actingAs($user)->put(route('fulfillment.update-log', [$project, $log]), [
            'category' => 'plants',
            'item_name' => 'Snake Plant 5 inch',
            'quantity_added' => 80,
            'amount_per_unit' => 22.00,
            'other_expenses' => 150.00,
            'total_amount' => 1910.00,
            'notes' => 'Updated batch count to 80',
        ]);

        $response->assertRedirect(route('fulfillment.show', $project));

        $this->assertDatabaseHas('project_procurement_logs', [
            'id' => $log->id,
            'quantity_added' => 80,
            'total_amount' => 1910.00,
            'notes' => 'Updated batch count to 80',
        ]);

        $fulfillment->refresh();
        $this->assertEquals(80, $fulfillment->purchased_plants_count);
    }

    public function test_user_can_delete_procurement_log_and_counts_are_resynced(): void
    {
        $user = User::query()->create([
            'name' => 'Fulfillment Supervisor',
            'email' => 'supervisor3@plantsguru.com',
            'password' => bcrypt('password'),
        ]);

        $project = Project::query()->create([
            'name' => 'Delete Log Test Project',
            'code' => 'PRJ-DELLOG-01',
            'client_name' => 'Delete Corp',
            'plant_items' => [
                ['name' => 'Money Plant', 'quantity' => 100],
            ],
            'pot_type' => 'Terracotta',
        ]);

        $fulfillment = $project->getOrCreateFulfillment();

        // 1. Log two batches
        $this->actingAs($user)->post(route('fulfillment.log-procurement', $project), [
            'category' => 'plants',
            'item_name' => 'Money Plant',
            'quantity_added' => 40,
            'total_amount' => 400.00,
        ]);

        $this->actingAs($user)->post(route('fulfillment.log-procurement', $project), [
            'category' => 'plants',
            'item_name' => 'Money Plant',
            'quantity_added' => 30,
            'total_amount' => 300.00,
        ]);

        $fulfillment->refresh();
        $this->assertEquals(70, $fulfillment->purchased_plants_count);

        $logs = $project->procurementLogs()->orderBy('id')->get();
        $this->assertCount(2, $logs);

        // 2. Delete the first log (40 units)
        $response = $this->actingAs($user)->delete(route('fulfillment.delete-log', [$project, $logs[0]]));
        $response->assertRedirect(route('fulfillment.show', $project));

        $this->assertDatabaseMissing('project_procurement_logs', [
            'id' => $logs[0]->id,
        ]);

        $fulfillment->refresh();
        // Should only have remaining 30 units
        $this->assertEquals(30, $fulfillment->purchased_plants_count);
    }

    public function test_cannot_update_or_delete_procurement_log_from_another_project(): void
    {
        $user = User::query()->create([
            'name' => 'Fulfillment Supervisor',
            'email' => 'supervisor4@plantsguru.com',
            'password' => bcrypt('password'),
        ]);

        $projectA = Project::query()->create([
            'name' => 'Project Alpha',
            'code' => 'PRJ-ALP',
            'client_name' => 'Client Alpha',
        ]);

        $projectB = Project::query()->create([
            'name' => 'Project Beta',
            'code' => 'PRJ-BET',
            'client_name' => 'Client Beta',
        ]);

        $logA = $projectA->procurementLogs()->create([
            'user_id' => $user->id,
            'category' => 'plants',
            'item_name' => 'Palm',
            'quantity_added' => 10,
        ]);

        // Attempt to update logA under projectB
        $updateResp = $this->actingAs($user)->put(route('fulfillment.update-log', [$projectB, $logA]), [
            'category' => 'plants',
            'item_name' => 'Palm',
            'quantity_added' => 20,
        ]);
        $updateResp->assertStatus(404);

        // Attempt to delete logA under projectB
        $deleteResp = $this->actingAs($user)->delete(route('fulfillment.delete-log', [$projectB, $logA]));
        $deleteResp->assertStatus(404);
    }

    public function test_user_can_add_requirement_to_project(): void
    {
        $user = User::query()->create([
            'name' => 'Requirement Admin',
            'email' => 'reqadmin@plantsguru.com',
            'password' => bcrypt('password'),
        ]);

        $project = Project::query()->create([
            'name' => 'Project Req Add Test',
            'code' => 'PRJ-REQ-01',
            'client_name' => 'Req Client',
            'plant_items' => [
                ['name' => 'Snake Plant', 'quantity' => 50],
            ],
        ]);

        $response = $this->actingAs($user)->post(route('fulfillment.requirements.store', $project), [
            'category' => 'other',
            'name' => 'Greeting Card',
            'quantity' => 50,
        ]);

        $response->assertRedirect(route('fulfillment.show', $project));

        $project->refresh();
        $this->assertCount(2, $project->project_requirements);
        $this->assertEquals('Greeting Card', $project->project_requirements[1]['name']);
        $this->assertEquals(50, $project->project_requirements[1]['quantity']);
    }

    public function test_user_can_update_requirement_in_project_and_procurement_logs_are_cascaded(): void
    {
        $user = User::query()->create([
            'name' => 'Requirement Admin 2',
            'email' => 'reqadmin2@plantsguru.com',
            'password' => bcrypt('password'),
        ]);

        $project = Project::query()->create([
            'name' => 'Project Req Update Test',
            'code' => 'PRJ-REQ-02',
            'client_name' => 'Req Client 2',
            'project_requirements' => [
                ['category' => 'plants_name', 'name' => 'Spider Plant', 'quantity' => 100],
                ['category' => 'pot_type', 'name' => 'Plastic Pot', 'quantity' => 100],
            ],
        ]);

        // Log procurement for Spider Plant
        $project->procurementLogs()->create([
            'user_id' => $user->id,
            'category' => 'plants',
            'item_name' => 'Spider Plant',
            'quantity_added' => 30,
            'total_amount' => 300,
        ]);

        // Update requirement index 0 (Spider Plant -> Chlorophytum Spider Plant)
        $response = $this->actingAs($user)->put(route('fulfillment.requirements.update', [$project, 0]), [
            'category' => 'plants_name',
            'name' => 'Chlorophytum Spider Plant',
            'quantity' => 120,
        ]);

        $response->assertRedirect(route('fulfillment.show', $project));

        $project->refresh();
        $this->assertEquals('Chlorophytum Spider Plant', $project->project_requirements[0]['name']);
        $this->assertEquals(120, $project->project_requirements[0]['quantity']);

        // Check procurement log item_name was updated
        $this->assertDatabaseHas('project_procurement_logs', [
            'project_id' => $project->id,
            'item_name' => 'Chlorophytum Spider Plant',
        ]);

        $fulfillment = $project->getOrCreateFulfillment();
        $this->assertEquals(120, $fulfillment->target_plants_count);
    }

    public function test_user_can_delete_requirement_from_project_and_targets_resynced(): void
    {
        $user = User::query()->create([
            'name' => 'Requirement Admin 3',
            'email' => 'reqadmin3@plantsguru.com',
            'password' => bcrypt('password'),
        ]);

        $project = Project::query()->create([
            'name' => 'Project Req Delete Test',
            'code' => 'PRJ-REQ-03',
            'client_name' => 'Req Client 3',
            'project_requirements' => [
                ['category' => 'plants_name', 'name' => 'Jade Plant', 'quantity' => 100],
                ['category' => 'brandings', 'name' => 'Custom Sticker', 'quantity' => 100],
            ],
        ]);

        $response = $this->actingAs($user)->delete(route('fulfillment.requirements.destroy', [$project, 1]));

        $response->assertRedirect(route('fulfillment.show', $project));

        $project->refresh();
        $this->assertCount(1, $project->project_requirements);
        $this->assertEquals('Jade Plant', $project->project_requirements[0]['name']);
    }

    public function test_user_can_update_requirement_with_procured_quantity_and_rates(): void
    {
        $user = User::query()->create([
            'name' => 'Requirement Admin 4',
            'email' => 'reqadmin4@plantsguru.com',
            'password' => bcrypt('password'),
        ]);

        $project = Project::query()->create([
            'name' => 'Procured Quantity Test Project',
            'code' => 'PRJ-REQ-04',
            'client_name' => 'Procure Corp',
            'project_requirements' => [
                ['category' => 'plants_name', 'name' => 'Pantium Spider Plant (Small)', 'quantity' => 365],
            ],
        ]);

        // Update with target=365, procured_qty=100, amount_per_unit=15.00
        $response = $this->actingAs($user)->put(route('fulfillment.requirements.update', [$project, 0]), [
            'category' => 'plants_name',
            'name' => 'Pantium Spider Plant (Small)',
            'quantity' => 365,
            'purchased_qty' => 100,
            'amount_per_unit' => 15.00,
            // total_amount not supplied, should auto-compute as 100 * 15 = 1500.00
        ]);

        $response->assertRedirect(route('fulfillment.show', $project));

        $project->refresh();
        $this->assertEquals(365, $project->project_requirements[0]['quantity']);
        $this->assertEquals(100, $project->project_requirements[0]['purchased_qty']);
        $this->assertEquals(15.00, $project->project_requirements[0]['amount_per_unit']);
        $this->assertEquals(1500.00, $project->project_requirements[0]['total_amount']);

        $fulfillment = $project->getOrCreateFulfillment();
        $this->assertEquals(365, $fulfillment->target_plants_count);
        $this->assertEquals(100, $fulfillment->purchased_plants_count);
    }
}

