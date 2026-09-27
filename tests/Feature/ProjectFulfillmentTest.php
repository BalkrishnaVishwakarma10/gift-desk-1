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
}

