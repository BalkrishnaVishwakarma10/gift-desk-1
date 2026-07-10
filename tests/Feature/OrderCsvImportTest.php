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

final class OrderCsvImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_imports_orders_from_a_csv_file(): void
    {
        $user = User::query()->create([
            'name' => 'Test User',
            'email' => 'user@example.com',
            'password' => Hash::make('password123'),
        ]);

        $project = Project::query()->create([
            'name' => 'Spring Collection',
            'code' => 'SP-001',
            'client_name' => 'Acme Stores',
            'status' => 'active',
        ]);

        $csv = implode("\n", [
            'order_number,customer_name,customer_email,order_date,status,packaging_status,subtotal,shipping_cost,tax_amount,grand_total,length,width,height,weight',
            'ORD-1001,Jane Doe,jane@example.com,2026-07-01,confirmed,ready_for_packing,100.50,10.00,5.00,115.50,10,10,10,0.5',
        ]);

        $response = $this->actingAs($user)->post(route('orders.import'), [
            'project_id' => $project->id,
            'csv_file' => UploadedFile::fake()->createWithContent('orders.csv', $csv),
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('orders', [
            'project_id' => $project->id,
            'order_number' => 'ORD-1001',
            'customer_name' => 'Jane Doe',
            'customer_email' => 'jane@example.com',
            'status' => 'confirmed',
            'shipment_status' => 'ready_for_packing',
        ]);
    }

    public function test_it_rejects_csv_files_missing_required_headers(): void
    {
        $user = User::query()->create([
            'name' => 'Test User',
            'email' => 'user@example.com',
            'password' => Hash::make('password123'),
        ]);

        $project = Project::query()->create([
            'name' => 'Spring Collection',
            'code' => 'SP-001',
            'client_name' => 'Acme Stores',
            'status' => 'active',
        ]);

        $csv = "customer_name,customer_email\nJane Doe,jane@example.com";

        $response = $this->actingAs($user)->post(route('orders.import'), [
            'project_id' => $project->id,
            'csv_file' => UploadedFile::fake()->createWithContent('bad-orders.csv', $csv),
        ]);

        $response->assertSessionHasErrors('csv_file');
        $this->assertDatabaseCount('orders', 0);
    }
}
