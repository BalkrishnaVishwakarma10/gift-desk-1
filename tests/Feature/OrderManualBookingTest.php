<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\Project;
use App\Models\ShipmentLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class OrderManualBookingTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['role' => 'admin']);
        $this->project = Project::factory()->create();
    }

    public function test_it_validates_required_fields_for_manual_booking(): void
    {
        $order = Order::factory()->create([
            'project_id' => $this->project->id,
            'shipment_status' => 'not_booked',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->user)
            ->postJson(route('orders.manual-booking', $order), []);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['courier_name', 'awb_number']);
    }

    public function test_it_manually_books_order_with_prefilled_or_custom_details(): void
    {
        $order = Order::factory()->create([
            'project_id' => $this->project->id,
            'shipment_status' => 'not_booked',
            'status' => 'pending',
            'length' => 15.0,
            'width' => 10.0,
            'height' => 5.0,
            'weight' => 500,
        ]);

        $payload = [
            'courier_name' => 'Delhivery',
            'awb_number' => 'DEL1234567890',
            'shipping_cost' => 85.50,
            'booking_date' => '2026-10-02',
            'length' => 20.0,
            'width' => 15.0,
            'height' => 10.0,
            'weight' => 800,
            'remarks' => 'Booked directly via Delhivery business account',
        ];

        $response = $this->actingAs($this->user)
            ->postJson(route('orders.manual-booking', $order), $payload);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'order' => [
                'id' => $order->id,
                'shipment_status' => 'booked',
                'status' => 'processing',
                'courier_name' => 'Delhivery',
                'awb_number' => 'DEL1234567890',
                'shipping_cost' => 85.50,
                'length' => 20.0,
                'width' => 15.0,
                'height' => 10.0,
                'weight' => 800.0,
            ],
        ]);

        $order->refresh();
        $this->assertEquals('booked', $order->shipment_status);
        $this->assertEquals('processing', $order->status);
        $this->assertEquals('Delhivery', $order->courier_name);
        $this->assertEquals('DEL1234567890', $order->awb_number);
        $this->assertEquals(85.50, (float) $order->shipping_cost);
        $this->assertStringContainsString('delhivery.com/track/package/DEL1234567890', $order->tracking_url);

        // Verify ShipmentLog
        $this->assertDatabaseHas('shipment_logs', [
            'order_id' => $order->id,
            'shipment_status' => 'booked',
            'tracking_number' => 'DEL1234567890',
            'courier_name' => 'Delhivery',
            'remarks' => 'Booked directly via Delhivery business account',
        ]);

        $log = ShipmentLog::where('order_id', $order->id)->latest()->first();
        $this->assertNotNull($log);
        $this->assertTrue($log->metadata['manual'] ?? false);
        $this->assertEquals($this->user->id, $log->metadata['booked_by'] ?? null);

        // Verify ActivityLog
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'orders',
            'action' => 'manual_booking',
            'status' => 'success',
        ]);
    }

    public function test_it_respects_custom_tracking_url(): void
    {
        $order = Order::factory()->create([
            'project_id' => $this->project->id,
            'shipment_status' => 'not_booked',
        ]);

        $customUrl = 'https://custom-tracking.example.com/item/XYZ999';

        $payload = [
            'courier_name' => 'Local Delivery Partner',
            'awb_number' => 'XYZ999',
            'tracking_url' => $customUrl,
        ];

        $response = $this->actingAs($this->user)
            ->postJson(route('orders.manual-booking', $order), $payload);

        $response->assertOk();

        $order->refresh();
        $this->assertEquals($customUrl, $order->tracking_url);
    }
}
