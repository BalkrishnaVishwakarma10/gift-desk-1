<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class OrderDuplicateTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::query()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => Hash::make('password123'),
        ]);

        $this->project = Project::query()->create([
            'name' => 'Project Plants',
            'code' => 'PP-001',
            'client_name' => 'Client Plants',
            'status' => 'active',
            'amount' => 250.00,
        ]);
    }

    public function test_check_duplicate_api_detects_existing_order_number(): void
    {
        Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-EXISTING-101',
            'customer_name' => 'Alice Green',
            'order_date' => '2026-09-01',
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'length' => 10, 'width' => 10, 'height' => 10, 'weight' => 500,
            'amount' => 250,
        ]);

        $response = $this->actingAs($this->user)
            ->getJson(route('orders.check-duplicate', ['order_number' => 'ORD-EXISTING-101']));

        $response->assertOk();
        $response->assertJson([
            'exists' => true,
            'order' => [
                'order_number' => 'ORD-EXISTING-101',
                'customer_name' => 'Alice Green',
            ],
        ]);

        // Test non-existing order number
        $nonExisting = $this->actingAs($this->user)
            ->getJson(route('orders.check-duplicate', ['order_number' => 'ORD-UNIQUE-999']));

        $nonExisting->assertOk();
        $nonExisting->assertJson(['exists' => false]);
    }

    public function test_single_order_creation_fails_when_order_number_is_duplicate(): void
    {
        Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-DUP-001',
            'customer_name' => 'Existing Customer',
            'order_date' => '2026-09-01',
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'length' => 10, 'width' => 10, 'height' => 10, 'weight' => 500,
            'amount' => 250,
        ]);

        $response = $this->actingAs($this->user)
            ->post(route('orders.store'), [
                'project_id' => $this->project->id,
                'order_number' => 'ORD-DUP-001',
                'customer_name' => 'New Customer',
                'order_date' => '2026-09-07',
                'status' => 'pending',
                'shipment_status' => 'not_booked',
                'amount' => 250,
                'length' => 10,
                'width' => 10,
                'height' => 10,
                'weight' => 500,
                'items' => [
                    [
                        'product_name' => 'Snake Plant',
                        'sku' => 'SP-01',
                        'quantity' => 1,
                        'unit_price' => 250,
                        'line_total' => 250,
                    ],
                ],
            ]);

        $response->assertSessionHasErrors('order_number');
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_csv_import_fails_and_alerts_when_csv_contains_in_file_duplicate_order_numbers(): void
    {
        $csv = implode("\n", [
            'order_number,customer_name,customer_phone,shipping_address,city,pincode,order_date,length,width,height,weight',
            'ORD-CSV-DUP,Customer One,9876543210,123 Main St,Mumbai,400001,2026-09-01,10,10,10,500',
            'ORD-CSV-DUP,Customer Two,9876543211,124 Main St,Mumbai,400001,2026-09-01,10,10,10,500',
        ]);

        $response = $this->actingAs($this->user)->post(route('orders.import'), [
            'project_id' => $this->project->id,
            'csv_file' => UploadedFile::fake()->createWithContent('dup_orders.csv', $csv),
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('duplicate_import_error');
        $response->assertSessionHas('error');

        $dupData = session('duplicate_import_error');
        $this->assertContains('ORD-CSV-DUP', $dupData['file_duplicates']);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_csv_import_fails_and_alerts_when_orders_already_exist_in_database(): void
    {
        Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-ALREADY-IN-DB',
            'customer_name' => 'Existing User',
            'customer_phone' => '9876543210',
            'shipping_address' => '123 Main St',
            'city' => 'Mumbai',
            'pincode' => '400001',
            'order_date' => '2026-09-01',
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'length' => 10, 'width' => 10, 'height' => 10, 'weight' => 500,
            'amount' => 250,
        ]);

        $csv = implode("\n", [
            'order_number,customer_name,customer_phone,shipping_address,city,pincode,order_date,length,width,height,weight',
            'ORD-ALREADY-IN-DB,New User,9876543210,123 Main St,Mumbai,400001,2026-09-01,10,10,10,500',
            'ORD-NEW-UNIQUE,Another User,9876543212,125 Main St,Mumbai,400001,2026-09-01,10,10,10,500',
        ]);

        $response = $this->actingAs($this->user)->post(route('orders.import'), [
            'project_id' => $this->project->id,
            'csv_file' => UploadedFile::fake()->createWithContent('import_with_db_dup.csv', $csv),
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('duplicate_import_error');

        $dupData = session('duplicate_import_error');
        $this->assertContains('ORD-ALREADY-IN-DB', $dupData['db_duplicates']);
        // Verify no extra order was imported
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseMissing('orders', ['order_number' => 'ORD-NEW-UNIQUE']);
    }

    public function test_single_order_creation_fails_when_weight_is_less_than_or_equal_to_100(): void
    {
        $response = $this->actingAs($this->user)
            ->post(route('orders.store'), [
                'project_id' => $this->project->id,
                'order_number' => 'ORD-LOW-WT-001',
                'customer_name' => 'Low Weight Test',
                'order_date' => '2026-09-07',
                'status' => 'pending',
                'shipment_status' => 'not_booked',
                'amount' => 250,
                'length' => 10,
                'width' => 10,
                'height' => 10,
                'weight' => 100, // Not > 100
                'items' => [
                    [
                        'product_name' => 'Rose Plant',
                        'quantity' => 1,
                        'unit_price' => 250,
                        'line_total' => 250,
                    ],
                ],
            ]);

        $response->assertSessionHasErrors(['weight']);
        $this->assertDatabaseMissing('orders', ['order_number' => 'ORD-LOW-WT-001']);
    }

    public function test_single_order_creation_succeeds_when_weight_is_greater_than_100(): void
    {
        $response = $this->actingAs($this->user)
            ->post(route('orders.store'), [
                'project_id' => $this->project->id,
                'order_number' => 'ORD-GOOD-WT-001',
                'customer_name' => 'Good Weight Test',
                'order_date' => '2026-09-07',
                'status' => 'pending',
                'shipment_status' => 'not_booked',
                'amount' => 250,
                'length' => 10,
                'width' => 10,
                'height' => 10,
                'weight' => 250, // > 100
                'items' => [
                    [
                        'product_name' => 'Rose Plant',
                        'quantity' => 1,
                        'unit_price' => 250,
                        'line_total' => 250,
                    ],
                ],
            ]);

        $response->assertRedirect(route('orders.index'));
        $this->assertDatabaseHas('orders', ['order_number' => 'ORD-GOOD-WT-001', 'weight' => 250]);
    }
}
