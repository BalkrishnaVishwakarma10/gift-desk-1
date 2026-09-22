<?php

namespace Tests\Unit;

use App\Models\Manifest;
use App\Models\Order;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class OrderShipmentAgeTest extends TestCase
{
    use RefreshDatabase;

    public function test_booked_order_has_null_shipment_age(): void
    {
        $project = Project::factory()->create();
        $order = Order::factory()->create([
            'project_id' => $project->id,
            'shipment_status' => 'booked',
            'awb_number' => 'AWB123456',
            'shipped_at' => now()->subDays(2),
        ]);

        $this->assertNull($order->shipment_age_days);
        $this->assertNull($order->manifested_at_date);
    }

    public function test_manifest_pending_or_cancelled_order_has_null_shipment_age(): void
    {
        $project = Project::factory()->create();
        $order = Order::factory()->create([
            'project_id' => $project->id,
            'shipment_status' => 'manifest_pending',
        ]);

        $this->assertNull($order->shipment_age_days);

        $order->update(['shipment_status' => 'cancelled']);
        $this->assertNull($order->fresh()->shipment_age_days);
    }

    public function test_manifested_today_returns_zero_age(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-09-16 14:00:00'));

        $user = User::factory()->create();
        $project = Project::factory()->create();
        $manifest = Manifest::create([
            'project_id' => $project->id,
            'created_by' => $user->id,
            'status' => 'manifested',
            'manifested_at' => Carbon::parse('2026-09-16 10:00:00'),
        ]);

        $order = Order::factory()->create([
            'project_id' => $project->id,
            'shipment_status' => 'manifested',
            'manifest_id' => $manifest->id,
        ]);

        $this->assertSame(0, $order->shipment_age_days);

        Carbon::setTestNow();
    }

    public function test_manifested_past_days_returns_correct_age(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-09-16 14:00:00'));

        $user = User::factory()->create();
        $project = Project::factory()->create();
        $manifest = Manifest::create([
            'project_id' => $project->id,
            'created_by' => $user->id,
            'status' => 'manifested',
            'manifested_at' => Carbon::parse('2026-09-15 10:00:00'),
        ]);

        $order = Order::factory()->create([
            'project_id' => $project->id,
            'shipment_status' => 'manifested',
            'manifest_id' => $manifest->id,
        ]);

        $this->assertSame(1, $order->shipment_age_days);

        $manifest->update(['manifested_at' => Carbon::parse('2026-09-11 08:00:00')]);
        $this->assertSame(5, $order->fresh()->shipment_age_days);

        Carbon::setTestNow();
    }

    public function test_out_for_delivery_and_in_transit_orders_calculate_age_to_today(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-09-18 12:00:00'));

        $user = User::factory()->create();
        $project = Project::factory()->create();
        $manifest = Manifest::create([
            'project_id' => $project->id,
            'created_by' => $user->id,
            'status' => 'manifested',
            'manifested_at' => Carbon::parse('2026-09-15 10:00:00'),
        ]);

        $orderOfd = Order::factory()->create([
            'project_id' => $project->id,
            'shipment_status' => 'ofd',
            'manifest_id' => $manifest->id,
        ]);

        $this->assertSame(3, $orderOfd->shipment_age_days);

        Carbon::setTestNow();
    }

    public function test_delivered_order_calculates_age_to_delivery_date_and_stops_calculating(): void
    {
        // 1. Order manifested on 2026-09-10
        $user = User::factory()->create();
        $project = Project::factory()->create();
        $manifest = Manifest::create([
            'project_id' => $project->id,
            'created_by' => $user->id,
            'status' => 'manifested',
            'manifested_at' => Carbon::parse('2026-09-10 10:00:00'),
        ]);

        $order = Order::factory()->create([
            'project_id' => $project->id,
            'shipment_status' => 'delivered',
            'manifest_id' => $manifest->id,
            'updated_at' => Carbon::parse('2026-09-13 16:30:00'),
        ]);

        // Create delivered shipment log with delivery timestamp in 2026-09-13
        $order->shipmentLogs()->create([
            'shipment_status' => 'delivered',
            'tracking_number' => 'DELIV123',
            'created_at' => Carbon::parse('2026-09-13 16:30:00'),
            'remarks' => 'Order Delivered',
            'awb_response' => [
                'statuses' => [
                    [
                        'label' => 'DELIVERED',
                        'statusCode' => 'DELIVERED',
                        'timestamp' => '2026-09-13T16:30:00.000Z',
                    ],
                ],
            ],
        ]);

        // Current time is 2026-09-21 (8 days after delivery, 11 days after manifest)
        Carbon::setTestNow(Carbon::parse('2026-09-21 12:00:00'));

        // Age should be frozen at 3 days (10 Sep -> 13 Sep), NOT 11 days
        $this->assertSame(3, $order->shipment_age_days);

        Carbon::setTestNow();
    }
}
