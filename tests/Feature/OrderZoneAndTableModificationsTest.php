<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class OrderZoneAndTableModificationsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->actingAs($this->user);

        $this->project = Project::factory()->create(['name' => 'Corporate Diwal']);
    }

    public function test_it_creates_order_with_zone(): void
    {
        $payload = [
            'project_id' => $this->project->id,
            'order_number' => 'ORD-ZONE-001',
            'customer_name' => 'Alice Smith',
            'customer_phone' => '9876543210',
            'order_date' => now()->toDateString(),
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'address_line1' => '123 Marine Drive',
            'city' => 'Mumbai',
            'pincode' => '400001',
            'zone' => 'West',
            'length' => 10,
            'width' => 10,
            'height' => 10,
            'weight' => 500,
            'amount' => 250.00,
            'items' => [
                [
                    'product_name' => 'Jade Plant',
                    'quantity' => 1,
                    'unit_price' => 250.00,
                    'line_total' => 250.00,
                ],
            ],
        ];

        $response = $this->post(route('orders.store'), $payload);
        $response->assertRedirect();

        $this->assertDatabaseHas('orders', [
            'order_number' => 'ORD-ZONE-001',
            'zone' => 'West',
        ]);
    }

    public function test_it_updates_order_zone(): void
    {
        $order = Order::factory()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-ZONE-002',
            'zone' => 'West',
        ]);

        $payload = [
            'project_id' => $this->project->id,
            'order_number' => 'ORD-ZONE-002',
            'customer_name' => 'Alice Updated',
            'customer_phone' => '9876543210',
            'order_date' => now()->toDateString(),
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'address_line1' => '123 Marine Drive',
            'city' => 'Mumbai',
            'pincode' => '400001',
            'zone' => 'North',
            'length' => 10,
            'width' => 10,
            'height' => 10,
            'weight' => 500,
            'amount' => 250.00,
            'items' => [
                [
                    'product_name' => 'Jade Plant',
                    'quantity' => 1,
                    'unit_price' => 250.00,
                    'line_total' => 250.00,
                ],
            ],
        ];

        $response = $this->put(route('orders.update', $order), $payload);
        $response->assertRedirect();

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'zone' => 'North',
        ]);
    }

    public function test_orders_index_renders_zone_column_and_does_not_render_total_header(): void
    {
        Order::factory()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-ZONE-003',
            'zone' => 'South',
            'amount' => 999.00,
        ]);

        $response = $this->get(route('orders.index'));
        $response->assertStatus(200);

        // Assert Zone column header and row cell are present
        $response->assertSee('ZONE');
        $response->assertSee('South');
        $response->assertSee('FILTER ZONES');

        // Assert Total Amount column header is removed from table header
        $response->assertDontSee('<th>Total</th>', false);
    }

    public function test_orders_index_filters_by_zone(): void
    {
        $order1 = Order::factory()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-ZONE-A',
            'zone' => 'West',
        ]);

        $order2 = Order::factory()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-ZONE-B',
            'zone' => 'East',
        ]);

        $response = $this->get(route('orders.index', ['zones' => ['West']]));
        $response->assertStatus(200);
        $response->assertSee('ORD-ZONE-A');
        $response->assertDontSee('ORD-ZONE-B');
        $response->assertSee('Zone: West');
    }

    public function test_orders_index_filters_by_zone_with_unassigned_pincode_orders(): void
    {
        // Order with NULL zone in DB but Mumbai (West) pincode
        $orderWest = Order::factory()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-PIN-WEST',
            'city' => 'Mumbai',
            'pincode' => '400001',
            'zone' => null,
        ]);

        // Order with NULL zone in DB but Delhi (North) pincode
        $orderNorth = Order::factory()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-PIN-NORTH',
            'city' => 'New Delhi',
            'pincode' => '110001',
            'zone' => null,
        ]);

        $response = $this->get(route('orders.index', ['zones' => ['West']]));
        $response->assertStatus(200);
        $response->assertSee('ORD-PIN-WEST');
        $response->assertDontSee('ORD-PIN-NORTH');
    }

    public function test_sample_csv_download_includes_zone(): void
    {
        $response = $this->get(route('orders.download-sample'));
        $response->assertStatus(200);

        $content = $response->streamedContent();
        $this->assertStringContainsString('zone', $content);
        $this->assertStringContainsString('West', $content);
    }

    public function test_it_imports_csv_with_zone_column(): void
    {
        $csvContent = "order_number,customer_name,customer_phone,address_line1,city,pincode,zone,order_date,amount\n".
            "ORD-CSV-ZONE,Bob Builder,9876543210,123 Street,Mumbai,400001,West,2026-10-01,500.00\n";

        $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('orders.csv', $csvContent);

        $response = $this->post(route('orders.import'), [
            'project_id' => $this->project->id,
            'csv_file' => $file,
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('orders', [
            'order_number' => 'ORD-CSV-ZONE',
            'zone' => 'West',
        ]);
    }

    public function test_bulk_export_includes_zone(): void
    {
        $order = Order::factory()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-EXP-001',
            'zone' => 'East',
        ]);

        $response = $this->post(route('orders.bulk-action'), [
            'ids' => [$order->id],
            'bulk_action' => 'export_selected',
        ]);

        $response->assertStatus(200);
        $content = $response->streamedContent();
        $this->assertStringContainsString('Zone', $content);
        $this->assertStringContainsString('East', $content);
    }

    public function test_order_show_displays_zone(): void
    {
        $order = Order::factory()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-SHOW-001',
            'zone' => 'North Zone',
            'city' => 'Delhi',
            'pincode' => '110001',
        ]);

        $response = $this->get(route('orders.show', $order));
        $response->assertStatus(200);
        $response->assertSee('Zone:');
        $response->assertSee('North Zone');
    }
}
