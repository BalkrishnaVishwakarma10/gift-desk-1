<?php

namespace Tests\Unit;

use App\Models\Manifest;
use App\Models\ManifestItem;
use App\Models\Order;
use App\Models\Project;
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
            'project_id'      => $project->id,
            'shipment_status' => 'booked',
            'awb_number'      => 'AWB123456',
            'shipped_at'      => now()->subDays(2),
        ]);

        $this->assertNull($order->shipment_age_days);
        $this->assertNull($order->manifested_at_date);
    }

    public function test_manifest_pending_or_cancelled_order_has_null_shipment_age(): void
    {
        $project = Project::factory()->create();
        $order = Order::factory()->create([
            'project_id'      => $project->id,
            'shipment_status' => 'manifest_pending',
        ]);

        $this->assertNull($order->shipment_age_days);

        $order->update(['shipment_status' => 'cancelled']);
        $this->assertNull($order->fresh()->shipment_age_days);
    }

    public function test_manifested_today_returns_zero_age(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-09-16 14:00:00'));

        $user = \App\Models\User::factory()->create();
        $project = Project::factory()->create();
        $manifest = Manifest::create([
            'project_id'    => $project->id,
            'created_by'    => $user->id,
            'status'        => 'manifested',
            'manifested_at' => Carbon::parse('2026-09-16 10:00:00'),
        ]);

        $order = Order::factory()->create([
            'project_id'      => $project->id,
            'shipment_status' => 'manifested',
            'manifest_id'     => $manifest->id,
        ]);

        $this->assertSame(0, $order->shipment_age_days);

        Carbon::setTestNow();
    }

    public function test_manifested_past_days_returns_correct_age(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-09-16 14:00:00'));

        $user = \App\Models\User::factory()->create();
        $project = Project::factory()->create();
        $manifest = Manifest::create([
            'project_id'    => $project->id,
            'created_by'    => $user->id,
            'status'        => 'manifested',
            'manifested_at' => Carbon::parse('2026-09-15 10:00:00'),
        ]);

        $order = Order::factory()->create([
            'project_id'      => $project->id,
            'shipment_status' => 'manifested',
            'manifest_id'     => $manifest->id,
        ]);

        $this->assertSame(1, $order->shipment_age_days);

        $manifest->update(['manifested_at' => Carbon::parse('2026-09-11 08:00:00')]);
        $this->assertSame(5, $order->fresh()->shipment_age_days);

        Carbon::setTestNow();
    }
}
