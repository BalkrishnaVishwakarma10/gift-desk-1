<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class OrderExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_exports_orders_to_csv_with_filters(): void
    {
        $user = User::query()->create([
            'name' => 'Test User',
            'email' => 'user@example.com',
            'password' => Hash::make('password123'),
        ]);

        $project1 = Project::query()->create([
            'name' => 'Project Alpha',
            'code' => 'PA-001',
            'client_name' => 'Client A',
            'status' => 'active',
        ]);

        $project2 = Project::query()->create([
            'name' => 'Project Beta',
            'code' => 'PB-001',
            'client_name' => 'Client B',
            'status' => 'active',
        ]);

        // Order 1: Project 1, booked, date 2026-07-01
        $order1 = Order::query()->create([
            'project_id' => $project1->id,
            'order_number' => 'ORD-EXPORT-1',
            'customer_name' => 'John Doe',
            'order_date' => '2026-07-01',
            'status' => 'pending',
            'shipment_status' => 'booked',
            'length' => 10, 'width' => 10, 'height' => 10, 'weight' => 0.5
        ]);

        // Order 2: Project 2, not_booked, date 2026-07-05
        $order2 = Order::query()->create([
            'project_id' => $project2->id,
            'order_number' => 'ORD-EXPORT-2',
            'customer_name' => 'Jane Smith',
            'order_date' => '2026-07-05',
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'length' => 10, 'width' => 10, 'height' => 10, 'weight' => 0.5
        ]);

        // Test 1: Export all
        $response = $this->actingAs($user)->post(route('orders.export-report'), [
            'project_id' => 'all',
            'shipment_status' => 'all',
        ]);

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        
        $content = $response->streamedContent();
        $this->assertStringContainsString('ORD-EXPORT-1', $content);
        $this->assertStringContainsString('ORD-EXPORT-2', $content);
        $this->assertStringContainsString('John Doe', $content);
        $this->assertStringContainsString('Jane Smith', $content);

        // Test 2: Filter by project
        $responseProject = $this->actingAs($user)->post(route('orders.export-report'), [
            'project_id' => $project1->id,
            'shipment_status' => 'all',
        ]);
        $contentProject = $responseProject->streamedContent();
        $this->assertStringContainsString('ORD-EXPORT-1', $contentProject);
        $this->assertStringNotContainsString('ORD-EXPORT-2', $contentProject);

        // Test 3: Filter by status
        $responseStatus = $this->actingAs($user)->post(route('orders.export-report'), [
            'project_id' => 'all',
            'shipment_status' => 'not_booked',
        ]);
        $contentStatus = $responseStatus->streamedContent();
        $this->assertStringNotContainsString('ORD-EXPORT-1', $contentStatus);
        $this->assertStringContainsString('ORD-EXPORT-2', $contentStatus);

        // Test 4: Filter by date range
        $responseDate = $this->actingAs($user)->post(route('orders.export-report'), [
            'project_id' => 'all',
            'shipment_status' => 'all',
            'start_date' => '2026-07-03',
            'end_date' => '2026-07-10',
        ]);
        $contentDate = $responseDate->streamedContent();
        $this->assertStringNotContainsString('ORD-EXPORT-1', $contentDate);
        $this->assertStringContainsString('ORD-EXPORT-2', $contentDate);
    }
}
