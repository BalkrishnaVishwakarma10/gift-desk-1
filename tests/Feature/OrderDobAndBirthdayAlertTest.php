<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Project;
use App\Models\User;
use App\Services\Contracts\DashboardServiceInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Tests\TestCase;

final class OrderDobAndBirthdayAlertTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->project = Project::factory()->create([
            'name' => 'Gift Desk Birthday Project',
            'amount' => 500.00,
        ]);
    }

    public function test_it_creates_an_order_with_dob(): void
    {
        $dobDate = now()->addDays(10)->toDateString();

        $response = $this->actingAs($this->user)->post(route('orders.store'), [
            'project_id' => $this->project->id,
            'order_number' => 'ORD-DOB-001',
            'customer_name' => 'Alice Birthday',
            'customer_phone' => '9876543210',
            'order_date' => now()->toDateString(),
            'dob' => $dobDate,
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'length' => 10.0,
            'width' => 10.0,
            'height' => 10.0,
            'weight' => 250.0,
            'amount' => 500.0,
            'items' => [
                [
                    'product_name' => 'Birthday Plant',
                    'quantity' => 1,
                    'unit_price' => 500.0,
                    'line_total' => 500.0,
                ],
            ],
        ]);

        $response->assertRedirect(route('orders.index'));

        $order = Order::where('order_number', 'ORD-DOB-001')->firstOrFail();
        $this->assertEquals($dobDate, $order->dob?->format('Y-m-d'));
        $this->assertNotNull($order->ship_by_date);
        $this->assertEquals(
            Carbon::parse($dobDate)->subDays(6)->toDateString(),
            $order->ship_by_date->toDateString()
        );
    }

    public function test_it_updates_an_order_dob(): void
    {
        $order = Order::factory()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-DOB-002',
            'dob' => null,
            'weight' => 200.0,
        ]);

        $newDob = now()->addDays(5)->toDateString();

        $response = $this->actingAs($this->user)->put(route('orders.update', $order), [
            'project_id' => $this->project->id,
            'order_number' => 'ORD-DOB-002',
            'customer_name' => $order->customer_name,
            'customer_phone' => '9876543210',
            'order_date' => $order->order_date->toDateString(),
            'dob' => $newDob,
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'length' => 10.0,
            'width' => 10.0,
            'height' => 10.0,
            'weight' => 250.0,
            'amount' => 500.0,
            'items' => [
                [
                    'product_name' => 'Plant',
                    'quantity' => 1,
                    'unit_price' => 500.0,
                    'line_total' => 500.0,
                ],
            ],
        ]);

        $response->assertRedirect(route('orders.index'));

        $order->refresh();
        $this->assertEquals($newDob, $order->dob?->format('Y-m-d'));
    }

    public function test_it_imports_csv_with_dob_column(): void
    {
        $dobFuture = now()->addDays(8)->format('Y-m-d');
        $csvContent = implode("\n", [
            'order_number,customer_name,customer_phone,shipping_address,city,pincode,order_date,dob,weight',
            "ORD-CSV-DOB-1,Birthday User 1,9876543210,123 Street,Mumbai,400001,2026-09-12,{$dobFuture},250",
            'ORD-CSV-DOB-2,Birthday User 2,9876543211,456 Avenue,Pune,411001,2026-09-12,,300',
        ]);

        $file = UploadedFile::fake()->createWithContent('orders_dob.csv', $csvContent);

        $response = $this->actingAs($this->user)->post(route('orders.import'), [
            'project_id' => $this->project->id,
            'csv_file' => $file,
        ]);

        $response->assertRedirect();

        $order1 = Order::where('order_number', 'ORD-CSV-DOB-1')->firstOrFail();
        $this->assertEquals($dobFuture, $order1->dob?->format('Y-m-d'));

        $order2 = Order::where('order_number', 'ORD-CSV-DOB-2')->firstOrFail();
        $this->assertNull($order2->dob);
    }

    public function test_dashboard_service_computes_birthday_dispatch_alerts_correctly(): void
    {
        // 1. Overdue order (DOB was yesterday)
        Order::factory()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-ALERT-OVERDUE',
            'dob' => now()->subDay()->toDateString(),
            'shipment_status' => 'not_booked',
            'weight' => 200,
        ]);

        // 2. Due today order (DOB is 6 days from today, so ship-by is today!)
        Order::factory()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-ALERT-DUE-TODAY',
            'dob' => now()->addDays(6)->toDateString(),
            'shipment_status' => 'ready_for_packing',
            'weight' => 200,
        ]);

        // 3. Upcoming order (DOB is 10 days away, so ship-by is in 4 days)
        Order::factory()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-ALERT-UPCOMING',
            'dob' => now()->addDays(10)->toDateString(),
            'shipment_status' => 'not_booked',
            'weight' => 200,
        ]);

        // 4. Already delivered order (should not be in alert counts)
        Order::factory()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-ALERT-DELIVERED',
            'dob' => now()->addDays(3)->toDateString(),
            'shipment_status' => 'delivered',
            'weight' => 200,
        ]);

        $dashboardService = resolve(DashboardServiceInterface::class);
        $alerts = $dashboardService->birthdayAlerts(6);

        $this->assertEquals(1, $alerts['overdue_count']);
        $this->assertEquals(1, $alerts['due_today_count']);
        $this->assertEquals(2, $alerts['total_due_count']); // Overdue + Due Today
        $this->assertEquals(1, $alerts['upcoming_count']);
        $this->assertEquals(3, $alerts['total_actionable']);
    }

    public function test_dashboard_page_renders_birthday_dispatch_alert_strip(): void
    {
        // Create an urgent birthday order
        Order::factory()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-URGENT-BDAY',
            'customer_name' => 'Charlie Cake',
            'dob' => now()->addDays(6)->toDateString(),
            'shipment_status' => 'not_booked',
            'weight' => 250,
        ]);

        $response = $this->actingAs($this->user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Birthday / Customer DOB Dispatch Alerts');
        $response->assertSee('ORD-URGENT-BDAY');
        $response->assertSee('Charlie Cake');
        $response->assertSee('Due Today');
        $response->assertSee('Create Shipment');
    }

    public function test_orders_index_filters_by_due_dob_orders(): void
    {
        $dueOrder = Order::factory()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-DUE-FILTER-1',
            'dob' => now()->addDays(4)->toDateString(), // <= 6 days, due
            'shipment_status' => 'not_booked',
            'weight' => 200,
        ]);

        $farOrder = Order::factory()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-FAR-FILTER-2',
            'dob' => now()->addDays(20)->toDateString(), // > 6 days
            'shipment_status' => 'not_booked',
            'weight' => 200,
        ]);

        $response = $this->actingAs($this->user)->get(route('orders.index', ['dob_filter' => 'due_soon']));

        $response->assertOk();
        $response->assertSee('ORD-DUE-FILTER-1');
        $response->assertDontSee('ORD-FAR-FILTER-2');
    }
}
