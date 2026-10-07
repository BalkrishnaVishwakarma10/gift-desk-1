<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Manifest;
use App\Models\Order;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ManifestSingleCourierAndRemoveTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['role' => 'admin']);
        $this->project = Project::factory()->create(['name' => 'Corporate Gifts']);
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

        // Still ZERO manifests in DB (cancelling or closing here leaves 0 DB entries)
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

        // Create draft manifest explicitly for legacy test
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
}
