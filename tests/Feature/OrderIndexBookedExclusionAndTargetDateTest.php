<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class OrderIndexBookedExclusionAndTargetDateTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::query()->create([
            'name' => 'Operations Manager',
            'email' => 'ops@plantsguru.com',
            'password' => Hash::make('password123'),
        ]);

        $this->project = Project::query()->create([
            'name' => 'Corporate Gifting',
            'code' => 'CG-01',
            'client_name' => 'Plantsguru Gifting',
            'status' => 'active',
        ]);

        $this->actingAs($this->user);
    }

    public function test_manifest_page_has_refresh_tracking_button_and_orders_page_does_not(): void
    {
        // 1. Manifest page should have Refresh Tracking button
        $manifestResponse = $this->get(route('manifest.index'));
        $manifestResponse->assertStatus(200);
        $manifestResponse->assertSee('id="btn-refresh-tracking"', false);
        $manifestResponse->assertSee('Refresh Tracking');

        // 2. Orders page should NOT have Refresh Tracking button
        $ordersResponse = $this->get(route('orders.index'));
        $ordersResponse->assertStatus(200);
        $ordersResponse->assertDontSee('id="btn-refresh-tracking"', false);
    }

    public function test_orders_table_replaces_age_column_with_target_date_column(): void
    {
        $targetDate = now()->addDays(10)->format('Y-m-d');

        Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-TARGET-001',
            'customer_name' => 'Pooja Sharma',
            'customer_phone' => '9876543210',
            'shipping_address' => 'Mumbai, MH',
            'pincode' => '400001',
            'order_date' => now()->toDateString(),
            'target_date' => $targetDate,
            'status' => 'confirmed',
            'shipment_status' => 'not_booked',
            'length' => 10,
            'width' => 10,
            'height' => 10,
            'weight' => 500,
        ]);

        $response = $this->get(route('orders.index'));
        $response->assertStatus(200);
        $response->assertSee('Target Date');
        $response->assertSee(now()->addDays(10)->format('d M Y'));
        $response->assertSee('Target delivery before:');
    }

    public function test_booked_orders_are_hidden_by_default_in_orders_table(): void
    {
        // Unbooked order (should appear by default)
        Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-UNBOOKED-100',
            'customer_name' => 'Unbooked Customer',
            'customer_phone' => '9876543211',
            'shipping_address' => 'Pune, MH',
            'pincode' => '411001',
            'order_date' => now()->toDateString(),
            'status' => 'confirmed',
            'shipment_status' => 'not_booked',
            'length' => 10,
            'width' => 10,
            'height' => 10,
            'weight' => 500,
        ]);

        // Booked order (should NOT appear by default)
        Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-BOOKED-200',
            'customer_name' => 'Booked Customer',
            'customer_phone' => '9876543212',
            'shipping_address' => 'Delhi, DL',
            'pincode' => '110001',
            'order_date' => now()->toDateString(),
            'status' => 'confirmed',
            'shipment_status' => 'booked',
            'courier_name' => 'Blue Dart',
            'awb_number' => 'BD-BOOKED-99',
            'length' => 10,
            'width' => 10,
            'height' => 10,
            'weight' => 500,
        ]);

        // Default view: unbooked is visible, booked is hidden
        $defaultResponse = $this->get(route('orders.index'));
        $defaultResponse->assertStatus(200);
        $defaultResponse->assertSee('ORD-UNBOOKED-100');
        $defaultResponse->assertDontSee('ORD-BOOKED-200');
    }

    public function test_booked_orders_become_visible_when_searching_or_filtering(): void
    {
        $bookedOrder = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-SEARCH-BOOKED',
            'customer_name' => 'Suresh Searchable',
            'customer_phone' => '9988776655',
            'shipping_address' => 'Bangalore, KA',
            'pincode' => '560001',
            'order_date' => now()->toDateString(),
            'status' => 'confirmed',
            'shipment_status' => 'booked',
            'courier_name' => 'Shree Maruti',
            'awb_number' => 'MRTI-SEARCH-123',
            'length' => 10,
            'width' => 10,
            'height' => 10,
            'weight' => 500,
        ]);

        // 1. Search by order number
        $searchResponse = $this->get(route('orders.index', ['search' => 'ORD-SEARCH-BOOKED']));
        $searchResponse->assertStatus(200);
        $searchResponse->assertSee('ORD-SEARCH-BOOKED');

        // 2. Search by customer name
        $nameResponse = $this->get(route('orders.index', ['search' => 'Suresh']));
        $nameResponse->assertStatus(200);
        $nameResponse->assertSee('ORD-SEARCH-BOOKED');

        // 3. Search by ID
        $idResponse = $this->get(route('orders.index', ['search' => (string) $bookedOrder->id]));
        $idResponse->assertStatus(200);
        $idResponse->assertSee('ORD-SEARCH-BOOKED');

        // 4. Filter by status 'booked'
        $statusResponse = $this->get(route('orders.index', ['shipment_status' => 'booked']));
        $statusResponse->assertStatus(200);
        $statusResponse->assertSee('ORD-SEARCH-BOOKED');

        // 5. Filter project vise
        $projectResponse = $this->get(route('orders.index', ['project_name' => 'Corporate Gifting']));
        $projectResponse->assertStatus(200);
        $projectResponse->assertSee('ORD-SEARCH-BOOKED');
    }
}
