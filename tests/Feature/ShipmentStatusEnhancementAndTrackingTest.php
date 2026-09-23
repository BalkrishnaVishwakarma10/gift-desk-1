<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\NormalizedShipmentStatus;
use App\Models\Order;
use App\Models\Project;
use App\Models\User;
use App\Services\Dashboard\DashboardService;
use App\Services\Orders\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class ShipmentStatusEnhancementAndTrackingTest extends TestCase
{
    use RefreshDatabase;

    public function test_ofd_and_ndr_are_in_shipment_sequence_and_normalized_enum(): void
    {
        $this->assertContains('ofd', OrderService::SHIPMENT_SEQUENCE);
        $this->assertContains('ndr', OrderService::SHIPMENT_SEQUENCE);

        $this->assertSame('ofd', NormalizedShipmentStatus::OUT_FOR_DELIVERY->toOrderShipmentStatus());
        $this->assertSame('ndr', NormalizedShipmentStatus::DELIVERY_ATTEMPTED->toOrderShipmentStatus());
        $this->assertSame('ndr', NormalizedShipmentStatus::UNDELIVERED->toOrderShipmentStatus());
    }

    public function test_tracking_url_attribute_resolves_for_various_statuses_and_couriers(): void
    {
        // 1. Maruti order in transit
        $orderMaruti = new Order([
            'awb_number' => '123456789',
            'courier_name' => 'Shree Maruti',
            'shipment_status' => 'in_transit',
        ]);
        $this->assertSame('123456789', $orderMaruti->awb_number);
        $this->assertStringContainsString('shreemaruticourier.com', $orderMaruti->tracking_url);
        $this->assertStringContainsString('123456789', $orderMaruti->tracking_url);

        // 2. BlueDart order out for delivery
        $orderBlueDart = new Order([
            'awb_number' => '987654321',
            'courier_name' => 'Blue Dart',
            'shipment_status' => 'ofd',
        ]);
        $this->assertStringContainsString('bluedart.com', $orderBlueDart->tracking_url);
        $this->assertStringContainsString('987654321', $orderBlueDart->tracking_url);

        // 3. Shipmozo order with NDR
        $orderShipmozo = new Order([
            'awb_number' => 'SMZ001122',
            'courier_name' => 'Shipmozo',
            'shipment_status' => 'ndr',
        ]);
        $this->assertStringContainsString('shipmozo.com', $orderShipmozo->tracking_url);
        $this->assertStringContainsString('SMZ001122', $orderShipmozo->tracking_url);

        // 4. Order without awb returns '#'
        $orderEmpty = new Order([
            'shipment_status' => 'not_booked',
        ]);
        $this->assertSame('#', $orderEmpty->tracking_url);
    }

    public function test_export_headers_contain_label_status(): void
    {
        $user = User::query()->create([
            'name' => 'Test Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('password123'),
        ]);

        $project = Project::query()->create([
            'name' => 'Test Project',
            'code' => 'TP-01',
            'client_name' => 'Client',
            'status' => 'active',
        ]);

        Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-LBL-01',
            'customer_name' => 'Test Customer',
            'order_date' => '2026-07-01',
            'status' => 'pending',
            'printing_status' => 'generated',
            'shipment_status' => 'ofd',
            'awb_number' => 'AWB12345',
            'courier_name' => 'Shree Maruti',
            'length' => 10, 'width' => 10, 'height' => 10, 'weight' => 500,
        ]);

        $response = $this->actingAs($user)->post(route('orders.export-report'), [
            'project_id' => 'all',
            'shipment_status' => 'all',
        ]);

        $response->assertStatus(200);
        $content = $response->streamedContent();

        $this->assertStringContainsString('Label Status', $content);
        $this->assertStringNotContainsString('Printing Status', $content);
    }

    public function test_dashboard_service_returns_ofd_and_ndr_formatted_labels(): void
    {
        $project = Project::query()->create([
            'name' => 'Project DB',
            'code' => 'PDB-01',
            'client_name' => 'Client',
            'status' => 'active',
        ]);

        Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-OFD-1',
            'customer_name' => 'Customer 1',
            'order_date' => '2026-07-01',
            'status' => 'pending',
            'shipment_status' => 'ofd',
            'length' => 10, 'width' => 10, 'height' => 10, 'weight' => 500,
        ]);

        Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-NDR-1',
            'customer_name' => 'Customer 2',
            'order_date' => '2026-07-01',
            'status' => 'pending',
            'shipment_status' => 'ndr',
            'length' => 10, 'width' => 10, 'height' => 10, 'weight' => 500,
        ]);

        $service = resolve(DashboardService::class);
        $statusBreakdown = collect($service->shipmentStatus())->pluck('label')->all();

        $this->assertContains('Out for Delivery', $statusBreakdown);
        $this->assertContains('NDR (Non-Delivery Report)', $statusBreakdown);
    }

    public function test_orders_index_view_renders_label_header_and_tracking_link(): void
    {
        $user = User::query()->create([
            'name' => 'Manager User',
            'email' => 'mgr@example.com',
            'password' => Hash::make('password123'),
        ]);

        $project = Project::query()->create([
            'name' => 'Gift Project',
            'code' => 'GP-01',
            'client_name' => 'Client',
            'status' => 'active',
        ]);

        Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-TRK-99',
            'customer_name' => 'Rohan Sharma',
            'order_date' => '2026-07-01',
            'status' => 'pending',
            'printing_status' => 'printed',
            'shipment_status' => 'in_transit',
            'awb_number' => 'MARUTI7788',
            'courier_name' => 'Shree Maruti',
            'length' => 10, 'width' => 10, 'height' => 10, 'weight' => 500,
        ]);

        $response = $this->actingAs($user)->get(route('orders.index', ['search' => 'ORD-TRK-99']));

        $response->assertStatus(200);
        $response->assertSee('Label Status');
        $response->assertSee('All Labels');
        $response->assertDontSee('All Printing');
        $response->assertSee('MARUTI7788');
        $response->assertSee('https://www.shreemaruticourier.com/track-consignment/?consignment_no=MARUTI7788', false);
    }

    public function test_all_courier_rto_statuses_are_properly_normalized_and_captured(): void
    {
        // Shree Maruti RTO statuses
        $marutiStatuses = [
            'Rto Delivered',
            'Rto Out For Delivery',
            'Rto Undelivered',
            'Rto In Transit',
            'RTO_DELIVERED',
            'RTO_OUT_FOR_DELIVERY',
            'RTO_UNDELIVERED',
            'RTO_IN_TRANSIT',
            'RTO',
            'RTO INITIATED',
        ];

        foreach ($marutiStatuses as $raw) {
            $normalized = NormalizedShipmentStatus::fromRawStatus($raw, 'Shree Maruti');
            $this->assertSame(
                NormalizedShipmentStatus::RETURNED,
                $normalized,
                "Failed asserting that Maruti status '{$raw}' normalizes to RETURNED"
            );
            $this->assertSame('RTO', $normalized->toOrderShipmentStatus());
        }

        // Shipmozo RTO statuses
        $shipmozoStatuses = [
            'RETURN Accepted',
            'Dispatched for RTO',
            'RETURN_ACCEPTED',
            'DISPATCHED_FOR_RTO',
            'RTO',
            'Return to Origin',
            'Returned to Shipper',
        ];

        foreach ($shipmozoStatuses as $raw) {
            $normalized = NormalizedShipmentStatus::fromRawStatus($raw, 'Shipmozo');
            $this->assertSame(
                NormalizedShipmentStatus::RETURNED,
                $normalized,
                "Failed asserting that Shipmozo status '{$raw}' normalizes to RETURNED"
            );
            $this->assertSame('RTO', $normalized->toOrderShipmentStatus());
        }

        // Blue Dart RTO statuses
        $blueDartStatuses = [
            'RETURNED TO SHIPPER',
            'RTO DELIVERED',
            'RTO IN TRANSIT',
            'RTO',
            'RETURN TO ORIGIN',
        ];

        foreach ($blueDartStatuses as $raw) {
            $normalized = NormalizedShipmentStatus::fromRawStatus($raw, 'Blue Dart');
            $this->assertSame(
                NormalizedShipmentStatus::RETURNED,
                $normalized,
                "Failed asserting that Blue Dart status '{$raw}' normalizes to RETURNED"
            );
            $this->assertSame('RTO', $normalized->toOrderShipmentStatus());
        }
    }
}
