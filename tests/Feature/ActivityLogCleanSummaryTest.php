<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\Project;
use App\Models\ShipmentLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class ActivityLogCleanSummaryTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::query()->create([
            'name' => 'Admin Harendra',
            'email' => 'harendra@plantsguru.com',
            'password' => Hash::make('password123'),
        ]);

        $this->project = Project::query()->create([
            'name' => 'Gift Desk',
            'code' => 'GD-01',
            'client_name' => 'Plantsguru Gifting',
            'status' => 'active',
        ]);

        $this->actingAs($this->user);
    }

    public function test_it_generates_clean_activity_log_summary_when_tracking_payload_updates(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-TRACK-999',
            'customer_name' => 'Ravi Kumar',
            'shipping_address' => 'Mumbai, MH',
            'pincode' => '400001',
            'order_date' => now()->toDateString(),
            'status' => 'confirmed',
            'shipment_status' => 'in_transit',
            'courier_name' => 'Shree Maruti',
            'awb_number' => '26010200094367',
            'length' => 10,
            'width' => 10,
            'height' => 10,
            'weight' => 500,
        ]);

        $shipmentLog = ShipmentLog::query()->create([
            'order_id' => $order->id,
            'courier_name' => 'Shree Maruti',
            'tracking_number' => '26010200094367',
            'shipment_status' => 'in_transit',
        ]);

        // Simulate courier webhook/tracking sync with large JSON response
        $rawAwbResponse = [
            'success' => '1',
            'message' => 'success',
            'data' => [
                'documentNo' => '26010200094367',
                'statuses' => [
                    ['label' => 'OUT FOR DELIVERY', 'location' => 'MUMBAI-MALAD'],
                    ['label' => 'IN TRANSIT', 'location' => 'PUNE HUB'],
                ],
            ],
        ];

        $shipmentLog->update([
            'awb_response' => $rawAwbResponse,
            'shipment_status' => 'ofd',
        ]);

        $log = ActivityLog::query()
            ->where('module', 'shipments')
            ->latest('id')
            ->first();

        $this->assertNotNull($log);
        $summary = $log->summary;

        // Ensure summary does NOT contain raw JSON dump
        $this->assertStringNotContainsString('{"success":"1"', $summary);
        $this->assertStringNotContainsString('changed Awb Response', $summary);
        $this->assertStringContainsString('changed Shipment Status from \'In Transit\' to \'Ofd\'', $summary);

        // Check activity logs view page
        $response = $this->get(route('activity-logs.index'));
        $response->assertStatus(200);
        $response->assertDontSee('{"documentNo":"26010200094367"');
    }

    public function test_it_sanitizes_legacy_raw_json_in_stored_activity_log_summaries(): void
    {
        $rawJsonSummary = 'Updated Shipment \'46\': changed Awb Response from \'previous value\' to \'{"success":"1","message":"success","data":{"documentNo":"26010200094367"}}\'';

        $log = ActivityLog::query()->create([
            'user_id' => $this->user->id,
            'module' => 'shipments',
            'action' => 'update',
            'previous_value' => ['shipment_status' => 'in_transit'],
            'new_value' => ['shipment_status' => 'ofd', 'awb_response' => ['success' => 1]],
            'status' => 'success',
            'metadata' => [
                'record_id' => 46,
                'awb_number' => '26010200094367',
                'summary' => $rawJsonSummary,
            ],
        ]);

        $this->assertStringNotContainsString('changed Awb Response', $log->summary);
        $this->assertStringNotContainsString('{"success"', $log->summary);

        $response = $this->get(route('activity-logs.index'));
        $response->assertStatus(200);
        $response->assertDontSee('changed Awb Response from \'previous value\'');
    }
}
