<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Project;
use App\Models\User;
use App\Models\ActivityLog;
use App\Models\ShipmentLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class OrderTimelineTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_displays_order_details_and_activity_timeline(): void
    {
        $user = User::query()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => Hash::make('password123'),
        ]);

        $project = Project::query()->create([
            'name' => 'Project Alpha',
            'code' => 'PA-001',
            'client_name' => 'Client A',
            'status' => 'active',
        ]);

        $order = Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-TIME-99',
            'customer_name' => 'John Timeline',
            'customer_phone' => '1234567890',
            'shipping_address' => 'Mumbai, India',
            'pincode' => '400001',
            'order_date' => '2026-07-01',
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'length' => 10, 'width' => 10, 'height' => 10, 'weight' => 0.5
        ]);

        // Create ActivityLog entry
        ActivityLog::query()->create([
            'user_id' => $user->id,
            'module' => 'Orders',
            'action' => 'create',
            'new_value' => $order->toArray(),
            'status' => 'success'
        ]);

        // Create ShipmentLog entry
        ShipmentLog::query()->create([
            'order_id' => $order->id,
            'shipment_status' => 'booked',
            'tracking_number' => 'DELH-1234567890',
            'courier_name' => 'Delhivery',
            'remarks' => 'Shipment booked via interactive shipment flow.',
            'metadata' => [
                'pincode' => '400001',
                'booked_by' => $user->id,
            ],
        ]);

        $response = $this->actingAs($user)->get(route('orders.show', $order));

        $response->assertStatus(200);
        $response->assertViewIs('orders.show');
        $response->assertSee('Order Activity History');
        $response->assertSee('Order Created');
        $response->assertSee('Shipment Booked');
        $response->assertSee('DELH-1234567890');
        $response->assertSee('Admin User');
    }
}
