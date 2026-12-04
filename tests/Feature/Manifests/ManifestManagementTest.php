<?php

declare(strict_types=1);

namespace Tests\Feature\Manifests;

use App\Models\Manifest;
use App\Models\Order;
use App\Models\Project;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Contracts\ManifestServiceInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class ManifestManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Project $project;

    private Warehouse $warehouse;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->user = $this->createAdminUser([
            'name' => 'Dispatch Supervisor',
            'email' => 'supervisor@plantsguru.com',
        ]);

        $this->warehouse = Warehouse::query()->create([
            'warehouse_id' => 'WH-PUNE-01',
            'address_title' => 'Main Pune Facility',
            'name' => 'Pune Warehouse Hub',
            'phone' => '9876543210',
            'email' => 'pune@plantsguru.com',
            'address_line_one' => 'Gat No. 123, Hadapsar',
            'city' => 'Pune',
            'pin_code' => '411028',
            'is_default' => true,
        ]);

        $this->project = Project::query()->create([
            'name' => 'Corporate Corporate Plant Gifts',
            'code' => 'CPG-2026',
            'client_name' => 'Corporate Partner',
            'status' => 'active',
        ]);

        $this->actingAs($this->user);
    }

    public function test_manifest_creation_and_finalize_populates_handover_details(): void
    {
        $manifestService = resolve(ManifestServiceInterface::class);
        $manifest = $manifestService->createDraft($this->project->id);

        $order1 = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-ENH-001',
            'customer_name' => 'Aditi Rao',
            'customer_phone' => '9876543210',
            'shipping_address' => 'Mumbai',
            'city' => 'Mumbai',
            'pincode' => '400001',
            'order_date' => '2026-09-01',
            'status' => 'confirmed',
            'shipment_status' => 'booked',
            'courier_name' => 'Blue Dart',
            'awb_number' => 'BD77889911',
        ]);

        $order2 = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-ENH-002',
            'customer_name' => 'Karan Johar',
            'customer_phone' => '9876543211',
            'shipping_address' => 'Pune',
            'city' => 'Pune',
            'pincode' => '411001',
            'order_date' => '2026-09-01',
            'status' => 'confirmed',
            'shipment_status' => 'booked',
            'courier_name' => 'Blue Dart',
            'awb_number' => 'BD77889922',
        ]);

        $manifestService->scan($manifest, $order1->order_number);
        $manifestService->scan($manifest, $order2->order_number);
        $manifestService->finalize($manifest);

        $manifest->refresh();

        $this->assertSame('manifested', $manifest->status);
        $this->assertSame('Blue Dart', $manifest->courier_name);
        $this->assertNotNull($manifest->pickup_location);
        $this->assertNotNull($manifest->manifested_at);
        $this->assertNull($manifest->handover_at);
        $this->assertSame(2, $manifest->items()->count());
    }

    public function test_download_handover_receipt_generates_valid_a4_pdf(): void
    {
        $manifestService = resolve(ManifestServiceInterface::class);
        $manifest = $manifestService->createDraft($this->project->id);

        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-PDF-001',
            'customer_name' => 'Kavita Krishnamurthy',
            'customer_phone' => '9876543210',
            'shipping_address' => 'Bengaluru, Karnataka',
            'city' => 'Bengaluru',
            'pincode' => '560001',
            'order_date' => '2026-09-01',
            'status' => 'confirmed',
            'shipment_status' => 'booked',
            'courier_name' => 'Shree Maruti',
            'awb_number' => 'MRTI998877',
        ]);

        $manifestService->scan($manifest, $order->order_number);
        $manifestService->finalize($manifest);

        $response = $this->get(route('manifest.download-receipt', $manifest));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('attachment; filename="Manifest-'.$manifest->formatted_id.'-Handover-Receipt.pdf"', $response->headers->get('Content-Disposition') ?? '');
        $this->assertNotEmpty($response->getContent());
    }

    public function test_upload_receipt_stores_file_and_updates_manifest(): void
    {
        $manifestService = resolve(ManifestServiceInterface::class);
        $manifest = $manifestService->createDraft($this->project->id);

        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-UPL-001',
            'customer_name' => 'Pooja Hegde',
            'customer_phone' => '9876543210',
            'shipping_address' => 'Hyderabad, Telangana',
            'city' => 'Hyderabad',
            'pincode' => '500001',
            'order_date' => '2026-09-01',
            'status' => 'confirmed',
            'shipment_status' => 'booked',
            'courier_name' => 'Blue Dart',
            'awb_number' => 'BD55443322',
        ]);

        $manifestService->scan($manifest, $order->order_number);
        $manifestService->finalize($manifest);

        $file = UploadedFile::fake()->create('signed_manifest_receipt.pdf', 150, 'application/pdf');

        $response = $this->postJson(route('manifest.upload-receipt', $manifest), [
            'receipt' => $file,
            'pickup_person_name' => 'Ramesh Kumar (Driver)',
            'pickup_person_phone' => '9876500000',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'manifest_id' => $manifest->id,
        ]);

        $manifest->refresh();
        $this->assertTrue($manifest->hasSignedReceipt());
        $this->assertSame('Ramesh Kumar (Driver)', $manifest->pickup_person_name);
        $this->assertSame('9876500000', $manifest->pickup_person_phone);
        $this->assertNotNull($manifest->signed_receipt_path);
        $this->assertNotNull($manifest->signed_receipt_uploaded_at);
        $this->assertNotNull($manifest->handover_at);

        Storage::disk('local')->assertExists($manifest->signed_receipt_path);

        // Verify that visiting manifest index now shows Download Signed Receipt
        $indexResponse = $this->get(route('manifest.index'));
        $indexResponse->assertOk();
        $indexResponse->assertSee('Download Signed Receipt');
        $indexResponse->assertSee('Re-upload');

        // Test downloading the uploaded receipt
        $downloadResponse = $this->get(route('manifest.download-uploaded-receipt', $manifest));
        $downloadResponse->assertStatus(200);
    }

    public function test_download_awb_csv_generates_proper_csv_stream(): void
    {
        $manifestService = resolve(ManifestServiceInterface::class);
        $manifest = $manifestService->createDraft($this->project->id);

        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-CSV-001',
            'customer_name' => 'Deepak Chopra',
            'customer_phone' => '9876543210',
            'shipping_address' => 'Jaipur, Rajasthan',
            'city' => 'Jaipur',
            'pincode' => '302001',
            'order_date' => '2026-09-01',
            'status' => 'confirmed',
            'shipment_status' => 'booked',
            'courier_name' => 'Blue Dart',
            'awb_number' => 'BD11223344',
        ]);

        $manifestService->scan($manifest, $order->order_number);
        $manifestService->finalize($manifest);

        $response = $this->get(route('manifest.download-awb', $manifest));

        $response->assertStatus(200);
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type') ?? '');
        $this->assertStringContainsString('Manifest-'.$manifest->formatted_id.'-AWB-Report.csv', $response->headers->get('Content-Disposition') ?? '');

        // Capture streamed response content
        ob_start();
        $response->sendContent();
        $csvContent = ob_get_clean();

        $this->assertStringContainsString('Manifest ID', $csvContent);
        $this->assertStringContainsString('AWB Number', $csvContent);
        $this->assertStringContainsString('ORD-CSV-001', $csvContent);
        $this->assertStringContainsString('BD11223344', $csvContent);
        $this->assertStringContainsString('Blue Dart', $csvContent);
        $this->assertStringContainsString('Jaipur', $csvContent);
    }

    public function test_manifest_index_has_date_filter_after_courier(): void
    {
        $response = $this->get(route('manifest.index'));

        $response->assertOk();
        $response->assertSee('id="manifest-date-filter-btn"', false);
        $response->assertSee('id="manifest-date-filter-menu"', false);
        $response->assertDontSee('<span>Date</span>', false);
        $response->assertSee('Filter By Date', false);
        $response->assertSee('id="modal-from-date"', false);
        $response->assertSee('id="modal-to-date"', false);

        $content = $response->getContent();
        $courierPos = strpos($content, 'name="courier"');
        $datePos = strpos($content, 'id="manifest-date-filter-btn"');

        $this->assertNotFalse($courierPos);
        $this->assertNotFalse($datePos);
        $this->assertGreaterThan($courierPos, $datePos);
    }

    public function test_manifest_index_filters_by_date(): void
    {
        $manifestToday = Manifest::query()->create([
            'project_id' => $this->project->id,
            'pickup_location' => 'Main Pune Facility',
            'courier_name' => 'Blue Dart',
            'manager_name' => 'Dispatch Supervisor',
            'created_by' => $this->user->id,
            'status' => 'manifested',
            'manifested_at' => '2026-10-06 14:00:00',
        ]);

        $manifestOther = Manifest::query()->create([
            'project_id' => $this->project->id,
            'pickup_location' => 'Main Pune Facility',
            'courier_name' => 'Blue Dart',
            'manager_name' => 'Dispatch Supervisor',
            'created_by' => $this->user->id,
            'status' => 'manifested',
            'manifested_at' => '2026-09-20 14:00:00',
        ]);

        $response = $this->get(route('manifest.index', ['date' => '2026-10-06']));

        $response->assertOk();
        $response->assertSee($manifestToday->formatted_id);
        $response->assertDontSee($manifestOther->formatted_id);
    }

    public function test_manifest_index_filters_by_date_range(): void
    {
        $manifestInRange = Manifest::query()->create([
            'project_id' => $this->project->id,
            'pickup_location' => 'Main Pune Facility',
            'courier_name' => 'Blue Dart',
            'manager_name' => 'Dispatch Supervisor',
            'created_by' => $this->user->id,
            'status' => 'manifested',
            'manifested_at' => '2026-10-05 14:00:00',
        ]);

        $manifestOutOfRange = Manifest::query()->create([
            'project_id' => $this->project->id,
            'pickup_location' => 'Main Pune Facility',
            'courier_name' => 'Blue Dart',
            'manager_name' => 'Dispatch Supervisor',
            'created_by' => $this->user->id,
            'status' => 'manifested',
            'manifested_at' => '2026-09-15 14:00:00',
        ]);

        $response = $this->get(route('manifest.index', [
            'from_date' => '2026-10-01',
            'to_date' => '2026-10-08',
        ]));

        $response->assertOk();
        $response->assertSee($manifestInRange->formatted_id);
        $response->assertDontSee($manifestOutOfRange->formatted_id);
    }

    public function test_manifests_are_scoped_to_active_project(): void
    {
        $projectA = Project::factory()->create(['name' => 'Project A']);
        $projectB = Project::factory()->create(['name' => 'Project B']);

        $manifestA = Manifest::create([
            'project_id' => $projectA->id,
            'pickup_location' => 'Main Warehouse',
            'courier_name' => 'Blue Dart',
            'manager_name' => 'John',
            'created_by' => $this->user->id,
            'status' => 'draft',
        ]);

        $manifestB = Manifest::create([
            'project_id' => $projectB->id,
            'pickup_location' => 'Main Warehouse',
            'courier_name' => 'Shree Maruti',
            'manager_name' => 'Dave',
            'created_by' => $this->user->id,
            'status' => 'draft',
        ]);

        $response = $this->actingAs($this->user)
            ->withSession(['active_project_id' => $projectA->id])
            ->get(route('manifest.index'));

        $response->assertOk();
        $response->assertSee($manifestA->formatted_id);
        $response->assertDontSee($manifestB->formatted_id);
    }

    public function test_scan_does_not_create_manifest_and_enforces_single_courier_until_handover(): void
    {
        $order1 = Order::factory()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-BD-01',
            'awb_number' => 'AWB-BD-01',
            'courier_name' => 'Blue Dart',
            'shipment_status' => 'booked',
        ]);

        $order2 = Order::factory()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-BD-02',
            'awb_number' => 'AWB-BD-02',
            'courier_name' => 'Blue Dart Express',
            'shipment_status' => 'booked',
        ]);

        $orderMaruti = Order::factory()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-MR-03',
            'awb_number' => 'AWB-MR-03',
            'courier_name' => 'Shree Maruti',
            'shipment_status' => 'booked',
        ]);

        // 1. First scan -> returns Blue Dart, but NO Manifest in DB!
        $res1 = $this->actingAs($this->user)->postJson(route('manifest.scan'), [
            'awb' => 'AWB-BD-01',
        ]);

        $res1->assertOk();
        $res1->assertJsonPath('success', true);
        $res1->assertJsonPath('manifest_id', null);
        $this->assertSame('Blue Dart', $res1->json('courier_name'));
        $this->assertDatabaseCount('manifests', 0);
        $this->assertDatabaseCount('manifest_items', 0);

        // 2. Second scan with same courier -> succeeds, still NO Manifest in DB
        $res2 = $this->actingAs($this->user)->postJson(route('manifest.scan'), [
            'awb' => 'AWB-BD-02',
            'current_courier' => 'Blue Dart',
        ]);

        $res2->assertOk();
        $res2->assertJsonPath('success', true);
        $this->assertDatabaseCount('manifests', 0);

        // 3. Third scan with different courier (Shree Maruti) -> rejected with courier mismatch
        $res3 = $this->actingAs($this->user)->postJson(route('manifest.scan'), [
            'awb' => 'AWB-MR-03',
            'current_courier' => 'Blue Dart',
        ]);

        $res3->assertStatus(422);
        $res3->assertJsonPath('success', false);
        $res3->assertJsonPath('courier_mismatch', true);
        $res3->assertJsonPath('current_courier', 'Blue Dart');
        $res3->assertJsonPath(
            'message',
            'Currently you are scanning for Blue Dart. If you want to scan any other courier, you need to open a new manifest scan.'
        );

        // Still ZERO manifests in DB
        $this->assertDatabaseCount('manifests', 0);
        $this->assertDatabaseCount('manifest_items', 0);

        // 4. Clicking Handover Manifest (manifest.store) creates the manifest and marks orders as manifested
        $storeRes = $this->actingAs($this->user)->post(route('manifest.store'), [
            'order_ids' => [$order1->id, $order2->id],
        ]);

        $storeRes->assertRedirect();
        $this->assertDatabaseCount('manifests', 1);
        $this->assertDatabaseCount('manifest_items', 2);

        $manifest = Manifest::first();
        $this->assertSame('manifested', $manifest->status);
        $this->assertSame('Blue Dart', $manifest->courier_name);
        $this->assertSame('manifested', $order1->fresh()->shipment_status);
        $this->assertSame('manifested', $order2->fresh()->shipment_status);
        $this->assertSame('booked', $orderMaruti->fresh()->shipment_status);
    }

    public function test_can_remove_scanned_awb_from_draft_manifest(): void
    {
        $order1 = Order::factory()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-RM-01',
            'awb_number' => 'AWB-RM-01',
            'courier_name' => 'Shipmozo',
            'shipment_status' => 'booked',
        ]);

        $order2 = Order::factory()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-RM-02',
            'awb_number' => 'AWB-RM-02',
            'courier_name' => 'Shipmozo',
            'shipment_status' => 'booked',
        ]);

        // Create draft manifest explicitly
        $manifest = Manifest::create([
            'project_id' => $this->project->id,
            'pickup_location' => 'Plantsguru',
            'manager_name' => 'Admin',
            'created_by' => $this->user->id,
            'status' => 'pending',
        ]);
        $manifestId = $manifest->id;

        // Scan both into draft manifest
        $this->actingAs($this->user)->postJson(route('manifest.scan'), [
            'awb' => 'AWB-RM-01',
            'manifest_id' => $manifestId,
        ]);

        $this->actingAs($this->user)->postJson(route('manifest.scan'), [
            'awb' => 'AWB-RM-02',
            'manifest_id' => $manifestId,
        ]);

        $manifest->refresh();
        $this->assertSame(2, $manifest->items()->count());
        $this->assertSame('Shipmozo', $manifest->courier_name);

        // Remove order 1
        $removeRes = $this->actingAs($this->user)->postJson(route('manifest.remove-item'), [
            'manifest_id' => $manifestId,
            'order_id' => $order1->id,
        ]);

        $removeRes->assertOk();
        $removeRes->assertJsonPath('success', true);
        $removeRes->assertJsonPath('remaining_count', 1);

        $this->assertSame(1, $manifest->fresh()->items()->count());
        $this->assertDatabaseMissing('manifest_items', [
            'manifest_id' => $manifestId,
            'order_id' => $order1->id,
        ]);
        $this->assertDatabaseHas('manifest_items', [
            'manifest_id' => $manifestId,
            'order_id' => $order2->id,
        ]);

        // Remove order 2 (last order) -> resets manifest courier_name
        $removeRes2 = $this->actingAs($this->user)->postJson(route('manifest.remove-item'), [
            'manifest_id' => $manifestId,
            'order_id' => $order2->id,
        ]);

        $removeRes2->assertOk();
        $removeRes2->assertJsonPath('remaining_count', 0);
        $this->assertSame(0, $manifest->fresh()->items()->count());
        $this->assertNull($manifest->fresh()->courier_name);

        // Now scanning Blue Dart should succeed since courier lock was cleared
        $orderBD = Order::factory()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-NEW-BD',
            'awb_number' => 'AWB-NEW-BD',
            'courier_name' => 'Blue Dart',
            'shipment_status' => 'booked',
        ]);

        $resNew = $this->actingAs($this->user)->postJson(route('manifest.scan'), [
            'awb' => 'AWB-NEW-BD',
            'manifest_id' => $manifestId,
        ]);

        $resNew->assertOk();
        $resNew->assertJsonPath('success', true);
        $this->assertSame('Blue Dart', $manifest->fresh()->courier_name);
    }

    public function test_delhivery_services_variants_scan_into_single_manifest_and_reject_other_couriers(): void
    {
        $order1 = Order::factory()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-DEL-10KG',
            'awb_number' => 'AWB-DEL-10KG',
            'courier_name' => 'Delhivery 10 kg',
            'shipment_status' => 'booked',
        ]);

        $order2 = Order::factory()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-DEL-MPS',
            'awb_number' => 'AWB-DEL-MPS',
            'courier_name' => 'delhivery heavy mps',
            'shipment_status' => 'booked',
        ]);

        $order3 = Order::factory()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-DEL-5KG',
            'awb_number' => 'AWB-DEL-5KG',
            'courier_name' => 'Delhivery Surface 5KG',
            'shipment_status' => 'booked',
        ]);

        $orderBD = Order::factory()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-BD-DIFF',
            'awb_number' => 'AWB-BD-DIFF',
            'courier_name' => 'Blue Dart',
            'shipment_status' => 'booked',
        ]);

        // 1. Scan first Delhivery order (10 kg) -> resolves canonical name to 'Delhivery'
        $res1 = $this->actingAs($this->user)->postJson(route('manifest.scan'), [
            'awb' => 'AWB-DEL-10KG',
        ]);

        $res1->assertOk();
        $res1->assertJsonPath('success', true);
        $this->assertSame('Delhivery', $res1->json('courier_name'));
        $this->assertSame('Delhivery', $res1->json('item.courier_name'));

        // 2. Scan second Delhivery variant ('delhivery heavy mps') with current_courier = 'Delhivery'
        $res2 = $this->actingAs($this->user)->postJson(route('manifest.scan'), [
            'awb' => 'AWB-DEL-MPS',
            'current_courier' => 'Delhivery',
        ]);

        $res2->assertOk();
        $res2->assertJsonPath('success', true);
        $this->assertSame('Delhivery', $res2->json('courier_name'));

        // 3. Scan third Delhivery variant ('Delhivery Surface 5KG') with current_courier = 'Delhivery'
        $res3 = $this->actingAs($this->user)->postJson(route('manifest.scan'), [
            'awb' => 'AWB-DEL-5KG',
            'current_courier' => 'Delhivery',
        ]);

        $res3->assertOk();
        $res3->assertJsonPath('success', true);
        $this->assertSame('Delhivery', $res3->json('courier_name'));

        // 4. Scan Blue Dart while scanning for Delhivery -> rejected with mismatch
        $res4 = $this->actingAs($this->user)->postJson(route('manifest.scan'), [
            'awb' => 'AWB-BD-DIFF',
            'current_courier' => 'Delhivery',
        ]);

        $res4->assertStatus(422);
        $res4->assertJsonPath('success', false);
        $res4->assertJsonPath('courier_mismatch', true);
        $res4->assertJsonPath('current_courier', 'Delhivery');
        $res4->assertJsonPath(
            'message',
            'Currently you are scanning for Delhivery. If you want to scan any other courier, you need to open a new manifest scan.'
        );

        // 5. Finalize the manifest with all 3 Delhivery orders
        $storeRes = $this->actingAs($this->user)->post(route('manifest.store'), [
            'order_ids' => [$order1->id, $order2->id, $order3->id],
        ]);

        $storeRes->assertRedirect();
        $this->assertDatabaseCount('manifests', 1);
        $manifest = Manifest::first();
        $this->assertSame('Delhivery', $manifest->courier_name);
        $this->assertSame(3, $manifest->items()->count());
        $this->assertSame('manifested', $order1->fresh()->shipment_status);
        $this->assertSame('manifested', $order2->fresh()->shipment_status);
        $this->assertSame('manifested', $order3->fresh()->shipment_status);
        $this->assertSame('booked', $orderBD->fresh()->shipment_status);
    }

    public function test_manifest_index_hides_project_and_status_filters_and_keeps_three_courier_options(): void
    {
        $bdManifest = Manifest::create([
            'project_id' => $this->project->id,
            'pickup_location' => 'Main Warehouse',
            'courier_name' => 'Blue Dart',
            'manager_name' => 'John',
            'created_by' => $this->user->id,
            'status' => 'manifested',
        ]);

        $marutiManifest = Manifest::create([
            'project_id' => $this->project->id,
            'pickup_location' => 'Main Warehouse',
            'courier_name' => 'Shree Maruti',
            'manager_name' => 'John',
            'created_by' => $this->user->id,
            'status' => 'manifested',
        ]);

        $delhiveryManifest = Manifest::create([
            'project_id' => $this->project->id,
            'pickup_location' => 'Main Warehouse',
            'courier_name' => 'Delhivery Surface',
            'manager_name' => 'John',
            'created_by' => $this->user->id,
            'status' => 'manifested',
        ]);

        $response = $this->get(route('manifest.index'));
        $response->assertOk();
        $response->assertDontSee('<select name="project_id"', false);
        $response->assertDontSee('<select name="status"', false);
        $response->assertDontSee('<select name="courier"', false);
        $response->assertSee('id="manifest-courier-filter-group"', false);
        $response->assertSee('id="manifest-search-btn"', false);

        $html = $response->getContent();
        $courierGroupStart = strpos($html, 'id="manifest-courier-filter-group"');
        $courierGroupEnd = strpos($html, '</div>', (int) $courierGroupStart);
        $this->assertNotFalse($courierGroupStart);
        $this->assertNotFalse($courierGroupEnd);

        $courierGroupHtml = substr($html, $courierGroupStart, $courierGroupEnd - $courierGroupStart);
        $this->assertStringContainsString('data-courier-value=""', $courierGroupHtml);
        $this->assertStringContainsString('data-courier-value="Blue Dart"', $courierGroupHtml);
        $this->assertStringContainsString('data-courier-value="Shipmozo"', $courierGroupHtml);
        $this->assertStringContainsString('data-courier-value="Shree Maruti"', $courierGroupHtml);
        $this->assertStringNotContainsString('Delhivery', $courierGroupHtml);

        $searchPos = strpos($html, 'aria-label="Search Manifests"');
        $this->assertNotFalse($searchPos);
        $this->assertGreaterThan($searchPos, $courierGroupStart);

        $bdRes = $this->get(route('manifest.index', ['courier' => 'Blue Dart']));
        $bdRes->assertOk();
        $bdRes->assertSee($bdManifest->formatted_id);
        $bdRes->assertDontSee($marutiManifest->formatted_id);
        $bdRes->assertDontSee($delhiveryManifest->formatted_id);

        $marutiRes = $this->get(route('manifest.index', ['courier' => 'Shree Maruti']));
        $marutiRes->assertOk();
        $marutiRes->assertSee($marutiManifest->formatted_id);
        $marutiRes->assertDontSee($bdManifest->formatted_id);
        $marutiRes->assertDontSee($delhiveryManifest->formatted_id);

        $mozoRes = $this->get(route('manifest.index', ['courier' => 'Shipmozo']));
        $mozoRes->assertOk();
        $mozoRes->assertSee($delhiveryManifest->formatted_id);
        $mozoRes->assertDontSee($bdManifest->formatted_id);
        $mozoRes->assertDontSee($marutiManifest->formatted_id);
    }
}
