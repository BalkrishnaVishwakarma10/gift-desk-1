<?php

declare(strict_types=1);

namespace Tests\Feature\Manifests;

use App\Models\Manifest;
use App\Models\Order;
use App\Models\Project;
use App\Models\User;
use App\Services\Contracts\ManifestServiceInterface;
use App\Services\Contracts\ShipmentServiceInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class ManifestActivityTrackingTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::query()->create([
            'name' => 'Warehouse Manager',
            'email' => 'manager@plantsguru.com',
            'password' => Hash::make('password123'),
        ]);

        $this->project = Project::query()->create([
            'name' => 'Plantsguru Nursery',
            'code' => 'PG-01',
            'client_name' => 'Plantsguru Retail',
            'status' => 'active',
        ]);

        $this->actingAs($this->user);
    }

    public function test_manifest_finalize_records_activity_and_shipment_logs(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-MNF-001',
            'customer_name' => 'Sunita Sharma',
            'customer_phone' => '9876543210',
            'shipping_address' => 'Pune, Maharashtra',
            'pincode' => '411001',
            'order_date' => '2026-09-01',
            'status' => 'confirmed',
            'shipment_status' => 'manifest_pending',
            'courier_name' => 'Blue Dart',
            'length' => 10,
            'width' => 10,
            'height' => 10,
            'weight' => 1.0,
        ]);

        $manifestService = resolve(ManifestServiceInterface::class);
        $manifest = $manifestService->createDraft($this->project->id);
        $manifestService->scan($manifest, $order->order_number);

        // Before handover/finalize, manifest_id should not be set on order
        $order->refresh();
        $this->assertNull($order->manifest_id);

        // Finalize manifest as logged-in user
        $this->actingAs($this->user);
        $manifestService->finalize($manifest);

        $order->refresh();
        $this->assertSame('manifested', $order->shipment_status);
        $this->assertSame($manifest->id, $order->manifest_id);

        // Check ShipmentLog
        $this->assertDatabaseHas('shipment_logs', [
            'order_id' => $order->id,
            'shipment_status' => 'manifested',
        ]);

        // Check ActivityLog
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'manifest_order',
        ]);

        // Verify it appears on the Order Activity Timeline
        $response = $this->get(route('orders.show', $order));
        $response->assertStatus(200);
        $response->assertSee('Shipment Manifested');
        $response->assertSee('Manifest #'.$manifest->id);
    }

    public function test_manifest_cancellation_records_activity_and_shipment_logs(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-MNF-002',
            'customer_name' => 'Rahul Verma',
            'customer_phone' => '9876543211',
            'shipping_address' => 'Mumbai, Maharashtra',
            'pincode' => '400001',
            'order_date' => '2026-09-01',
            'status' => 'confirmed',
            'shipment_status' => 'manifest_pending',
            'courier_name' => 'Shree Maruti',
            'length' => 10,
            'width' => 10,
            'height' => 10,
            'weight' => 1.0,
        ]);

        $manifestService = resolve(ManifestServiceInterface::class);
        $manifest = $manifestService->createDraft($this->project->id);
        $manifestService->scan($manifest, $order->order_number);

        $this->actingAs($this->user);
        $manifestService->cancel($manifest);

        $order->refresh();
        $this->assertSame('booked', $order->shipment_status);
        $this->assertNull($order->manifest_id);

        $this->assertDatabaseHas('shipment_logs', [
            'order_id' => $order->id,
            'shipment_status' => 'booked',
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'cancel_manifest',
        ]);

        $response = $this->get(route('orders.show', $order));
        $response->assertStatus(200);
        $response->assertSee('Manifest #'.$manifest->id.' cancelled');
    }

    public function test_marking_individual_order_as_manifest_pending_records_activity(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-MNF-003',
            'customer_name' => 'Priya Patel',
            'customer_phone' => '9876543212',
            'shipping_address' => 'Ahmedabad, Gujarat',
            'pincode' => '380001',
            'order_date' => '2026-09-01',
            'status' => 'confirmed',
            'shipment_status' => 'booked',
            'courier_name' => 'Shipmozo',
            'length' => 10,
            'width' => 10,
            'height' => 10,
            'weight' => 1.0,
        ]);

        $response = $this->actingAs($this->user)
            ->post(route('manifest.order.manifest', $order));

        $response->assertRedirect();
        $order->refresh();
        $this->assertSame('manifest_pending', $order->shipment_status);

        $this->assertDatabaseHas('shipment_logs', [
            'order_id' => $order->id,
            'shipment_status' => 'manifest_pending',
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'manifest_pending',
        ]);

        $viewResponse = $this->get(route('orders.show', $order));
        $viewResponse->assertStatus(200);
        $viewResponse->assertSee('Shipment Manifest Pending');
    }

    public function test_sequential_shipment_status_update_records_activity(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-MNF-004',
            'customer_name' => 'Amit Kumar',
            'customer_phone' => '9876543213',
            'shipping_address' => 'Delhi',
            'pincode' => '110001',
            'order_date' => '2026-09-01',
            'status' => 'confirmed',
            'shipment_status' => 'manifested',
            'courier_name' => 'Blue Dart',
            'length' => 10,
            'width' => 10,
            'height' => 10,
            'weight' => 1.0,
        ]);

        $shipmentService = resolve(ShipmentServiceInterface::class);
        $this->actingAs($this->user);
        $shipmentService->updateStatus($order, 'in_transit', 'Dispatched from sorting facility');

        $order->refresh();
        $this->assertSame('in_transit', $order->shipment_status);

        $this->assertDatabaseHas('shipment_logs', [
            'order_id' => $order->id,
            'shipment_status' => 'in_transit',
        ]);

        $this->assertDatabaseMissing('activity_logs', [
            'action' => 'update_status',
        ]);

        $response = $this->get(route('orders.show', $order));
        $response->assertStatus(200);
        $response->assertSee('Shipment In Transit');
        $response->assertSee('Dispatched from sorting facility');
    }

    public function test_can_scan_booked_order_for_manifest(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-SCAN-001',
            'customer_name' => 'Ramesh Gupta',
            'customer_phone' => '9876543210',
            'shipping_address' => 'Pune',
            'pincode' => '411001',
            'order_date' => '2026-09-01',
            'status' => 'confirmed',
            'shipment_status' => 'booked',
            'courier_name' => 'Shree Maruti',
            'awb_number' => 'MRTI123456',
        ]);

        $response = $this->actingAs($this->user)->postJson(route('manifest.scan'), [
            'awb' => 'MRTI123456',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'item' => [
                'order_number' => 'ORD-SCAN-001',
                'awb_number' => 'MRTI123456',
                'shipment_status' => 'booked',
            ],
        ]);
    }

    public function test_scan_unbooked_order_returns_error(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-SCAN-002',
            'customer_name' => 'Vikas Sharma',
            'customer_phone' => '9876543210',
            'shipping_address' => 'Pune',
            'pincode' => '411001',
            'order_date' => '2026-09-01',
            'status' => 'confirmed',
            'shipment_status' => 'not_booked',
        ]);

        $response = $this->actingAs($this->user)->postJson(route('manifest.scan'), [
            'awb' => 'ORD-SCAN-002',
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
            'not_booked' => true,
        ]);
    }

    public function test_scan_already_manifested_order_returns_already_manifested_flag(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-SCAN-003',
            'customer_name' => 'Deepak Singh',
            'customer_phone' => '9876543210',
            'shipping_address' => 'Pune',
            'pincode' => '411001',
            'order_date' => '2026-09-01',
            'status' => 'confirmed',
            'shipment_status' => 'manifested',
            'courier_name' => 'Blue Dart',
            'awb_number' => 'BD987654321',
        ]);

        $response = $this->actingAs($this->user)->postJson(route('manifest.scan'), [
            'awb' => 'BD987654321',
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
            'already_manifested' => true,
        ]);
    }

    public function test_manifest_index_renders_with_manifests_and_relationships(): void
    {
        $manifestService = resolve(ManifestServiceInterface::class);
        $manifest = $manifestService->createDraft($this->project->id);

        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-MNF-INDEX-001',
            'customer_name' => 'Vikram Patel',
            'customer_phone' => '9876543210',
            'shipping_address' => 'Mumbai, Maharashtra',
            'city' => 'Mumbai',
            'pincode' => '400001',
            'order_date' => '2026-09-01',
            'status' => 'confirmed',
            'shipment_status' => 'booked',
            'courier_name' => 'Blue Dart',
            'awb_number' => 'BD123456789',
        ]);

        $manifestService->scan($manifest, $order->order_number);
        $manifestService->finalize($manifest);

        $response = $this->actingAs($this->user)->get(route('manifest.index'));

        $response->assertOk();
        $response->assertSee($manifest->formatted_id);
        $response->assertSee('Blue Dart');
        $response->assertSee('1 Shipment');
        $response->assertSee('Download Handover Receipt');
        $response->assertSee('Upload Receipt');
        $response->assertSee('Download AWB');
    }
}
