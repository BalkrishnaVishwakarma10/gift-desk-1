<?php

declare(strict_types=1);

namespace Tests\Feature\Warehouses;

use App\Models\User;
use App\Models\Warehouse;
use App\Services\WarehouseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class WarehouseManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->createAdminUser(['email' => 'john@example.com']);
    }

    public function test_it_displays_courier_settings_page_with_warehouses(): void
    {
        $warehouse = Warehouse::query()->create([
            'warehouse_id' => 'WH-MH-X1Y2Z3',
            'address_title' => 'Custom Hub',
            'name' => 'Hub Operator',
            'phone' => '9876543210',
            'email' => 'operator@gmail.com',
            'address_line_one' => 'Street 10',
            'address_line_two' => 'Pune',
            'pin_code' => '411048',
            'user_id' => $this->user->id,
        ]);

        $this->user->warehouse = $warehouse->warehouse_id;
        $this->user->save();

        $response = $this->actingAs($this->user)->get(route('courier-settings.edit'));

        $response->assertStatus(200);
        $response->assertSee('Warehouse Locations');
        $response->assertSee('Custom Hub');
        $response->assertSee('WH-MH-X1Y2Z3');
    }

    public function test_it_allows_creating_new_warehouse_and_generates_id(): void
    {
        Http::fake([
            '*/create-warehouse*' => Http::response([
                'result' => '1',
                'message' => 'Created',
                'data' => ['warehouse_id' => 'WH-MA-123456'],
            ], 200),
        ]);

        $response = $this->actingAs($this->user)->post(route('warehouses.store'), [
            'address_title' => 'Vashi Hub',
            'name' => 'Manager Vashi',
            'phone' => '9876543210',
            'email' => 'vashi@gmail.com',
            'address_line_one' => 'Sector 17',
            'address_line_two' => 'Navi Mumbai',
            'pin_code' => '400703',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status', 'warehouse-created');
        $response->assertSessionHas('created_warehouse_id');

        $generatedId = session('created_warehouse_id');
        $this->assertStringStartsWith('WH-MA-', $generatedId);

        $this->assertDatabaseHas('warehouses', [
            'warehouse_id' => $generatedId,
            'address_title' => 'Vashi Hub',
            'pin_code' => '400703',
            'user_id' => $this->user->id,
        ]);
    }

    public function test_it_allows_updating_warehouse(): void
    {
        Http::fake([
            '*/order/update-warehouse*' => Http::response([
                'result' => '1',
                'message' => 'Updated',
                'data' => ['warehouse_id' => 'WH-MH-X1Y2Z3'],
            ], 200),
        ]);

        $warehouse = Warehouse::query()->create([
            'warehouse_id' => 'WH-MH-X1Y2Z3',
            'address_title' => 'Custom Hub',
            'name' => 'Hub Operator',
            'phone' => '9876543210',
            'email' => 'operator@gmail.com',
            'address_line_one' => 'Street 10',
            'address_line_two' => 'Pune',
            'pin_code' => '411048',
            'user_id' => $this->user->id,
        ]);

        $response = $this->actingAs($this->user)->put(route('warehouses.update', 'WH-MH-X1Y2Z3'), [
            'address_title' => 'Custom Hub Updated',
            'name' => 'Hub Operator 2',
            'phone' => '9876543210',
            'email' => 'operator@gmail.com',
            'address_line_one' => 'Street 11',
            'address_line_two' => 'Pune City',
            'pin_code' => '411048',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status', 'warehouse-updated');

        $this->assertDatabaseHas('warehouses', [
            'warehouse_id' => 'WH-MH-X1Y2Z3',
            'address_title' => 'Custom Hub Updated',
            'pin_code' => '411048',
            'user_id' => $this->user->id,
        ]);
    }

    public function test_it_allows_deleting_warehouse(): void
    {
        $warehouse = Warehouse::query()->create([
            'warehouse_id' => 'WH-MH-X1Y2Z3',
            'address_title' => 'Custom Hub',
            'name' => 'Hub Operator',
            'phone' => '9876543210',
            'email' => 'operator@gmail.com',
            'address_line_one' => 'Street 10',
            'pin_code' => '411048',
            'user_id' => $this->user->id,
        ]);

        $response = $this->actingAs($this->user)->delete(route('warehouses.destroy', $warehouse));

        $response->assertRedirect();
        $response->assertSessionHas('status', 'warehouse-deleted');

        $this->assertDatabaseMissing('warehouses', [
            'id' => $warehouse->id,
        ]);
    }

    public function test_it_unlinks_user_active_warehouse_on_delete(): void
    {
        $this->user->warehouse = 'WH-MH-ACT123';
        $this->user->save();

        $warehouse = Warehouse::query()->create([
            'warehouse_id' => 'WH-MH-ACT123',
            'name' => 'Active Hub',
            'address_title' => 'Active Hub',
            'phone' => '9876543210',
            'email' => 'active@example.com',
            'address_line_one' => '123 Active Street',
            'pin_code' => '400001',
            'user_id' => $this->user->id,
        ]);

        $response = $this->actingAs($this->user)->delete(route('warehouses.destroy', $warehouse));

        $response->assertRedirect();
        $response->assertSessionHas('status', 'warehouse-deleted');

        $this->user->refresh();
        $this->assertNull($this->user->warehouse);
    }

    public function test_it_allows_syncing_warehouses_from_api(): void
    {
        Http::fake([
            '*/get-warehouses*' => Http::response([
                'result' => '1',
                'message' => 'Success',
                'data' => [
                    [
                        'id' => 130216,
                        'default' => 'YES',
                        'address_title' => 'Plantsguru Theur',
                        'name' => 'Harendra',
                        'email' => 'harendraparmar42@gmail.com',
                        'phone' => '8237588280',
                        'alt_phone' => '8668383708',
                        'address_line_one' => 'GAT No. 589, Infront of Jijau Garden',
                        'address_line_two' => 'Pune - Solapur Rd, Theur, Kunjirwadi,',
                        'pincode' => '412201',
                        'city' => 'Pune',
                        'state' => 'Maharashtra',
                        'country' => 'India',
                        'status' => 'ACTIVE',
                    ],
                ],
            ], 200),
        ]);

        $response = $this->actingAs($this->user)->post(route('warehouses.import-api'));

        $response->assertRedirect();
        $response->assertSessionHas('status', 'warehouse-created');
        $response->assertSessionHas('message', 'Successfully imported 1 warehouse(s) from API.');

        $this->assertDatabaseHas('warehouses', [
            'warehouse_id' => '130216',
            'address_title' => 'Plantsguru Theur',
            'pin_code' => '412201',
        ]);
    }

    public function test_it_handles_no_new_warehouses_message(): void
    {
        Http::fake([
            '*/get-warehouses*' => Http::response([
                'result' => '1',
                'message' => 'Success',
                'data' => [
                    [
                        'id' => 130216,
                        'default' => 'YES',
                        'address_title' => 'Plantsguru Theur',
                        'name' => 'Harendra',
                        'email' => 'harendraparmar42@gmail.com',
                        'phone' => '8237588280',
                        'alt_phone' => '8668383708',
                        'address_line_one' => 'GAT No. 589, Infront of Jijau Garden',
                        'address_line_two' => 'Pune - Solapur Rd, Theur, Kunjirwadi,',
                        'pincode' => '412201',
                        'city' => 'Pune',
                        'state' => 'Maharashtra',
                        'country' => 'India',
                        'status' => 'ACTIVE',
                    ],
                ],
            ], 200),
        ]);

        // Pre-create the warehouse so it already exists
        Warehouse::query()->create([
            'warehouse_id' => '130216',
            'address_title' => 'Plantsguru Theur',
            'name' => 'Harendra',
            'phone' => '8237588280',
            'email' => 'harendraparmar42@gmail.com',
            'address_line_one' => 'GAT No. 589, Infront of Jijau Garden',
            'pin_code' => '412201',
            'user_id' => $this->user->id,
        ]);

        $response = $this->actingAs($this->user)->post(route('warehouses.import-api'));

        $response->assertRedirect();
        $response->assertSessionHas('warning', 'No any othe ware house');
    }

    public function test_it_allows_setting_default_warehouse(): void
    {
        $wh1 = Warehouse::query()->create([
            'warehouse_id' => 'WH-PUNE-01',
            'address_title' => 'Pune Hub',
            'name' => 'Hub Manager',
            'phone' => '9876543210',
            'email' => 'pune@example.com',
            'address_line_one' => 'Gat 123',
            'pin_code' => '411028',
            'user_id' => $this->user->id,
            'is_default' => true,
        ]);

        $wh2 = Warehouse::query()->create([
            'warehouse_id' => 'WH-MUMBAI-02',
            'address_title' => 'Mumbai Hub',
            'name' => 'Hub Manager',
            'phone' => '9876543211',
            'email' => 'mumbai@example.com',
            'address_line_one' => 'Andheri East',
            'pin_code' => '400069',
            'user_id' => $this->user->id,
            'is_default' => false,
        ]);

        $response = $this->actingAs($this->user)->post(route('warehouses.set-default', $wh2->warehouse_id));

        $response->assertRedirect();
        $response->assertSessionHas('status', 'warehouse-updated');

        $wh1->refresh();
        $wh2->refresh();
        $this->user->refresh();

        $this->assertFalse((bool) $wh1->is_default);
        $this->assertTrue((bool) $wh2->is_default);
        $this->assertEquals('WH-MUMBAI-02', $this->user->warehouse);
    }

    public function test_warehouse_service_interacts_with_shipmozo_apis(): void
    {
        Http::fake([
            '*/get-warehouses*' => Http::response([
                'result' => '1',
                'message' => 'Success',
                'data' => [
                    [
                        'id' => 'WH-SM-101',
                        'warehouse_id' => 'WH-SM-101',
                        'name' => 'Pune Hub',
                        'pincode' => '411001',
                    ],
                ],
            ], 200),
            '*/create-warehouse*' => Http::response([
                'result' => '1',
                'message' => 'Warehouse Created Successfully',
                'data' => [
                    'warehouse_id' => 'WH-NEW-999',
                ],
            ], 200),
            '*/order/update-warehouse*' => Http::response([
                'result' => '1',
                'message' => 'Warehouse Updated Successfully',
                'data' => [
                    'warehouse_id' => 'WH-NEW-999',
                ],
            ], 200),
        ]);

        $service = new WarehouseService;

        // 1. Test getWarehousesFromApi
        $getRes = $service->getWarehousesFromApi();
        $this->assertTrue($getRes['success']);
        $this->assertCount(1, $getRes['data']);
        $this->assertEquals('WH-SM-101', $getRes['data'][0]['warehouse_id']);

        // 2. Test createWarehouseApi
        $createRes = $service->createWarehouseApi([
            'address_title' => 'New Hub',
            'name' => 'Manager',
            'phone' => 9876543210,
            'alternate_phone' => 9876543210,
            'email' => 'test@gmail.com',
            'address_line_one' => 'Street 1',
            'address_line_two' => 'Pune',
            'pin_code' => 411001,
        ]);
        $this->assertTrue($createRes['success']);
        $this->assertEquals('WH-NEW-999', $createRes['warehouse_id']);

        // 3. Test updateWarehouseApi
        $updateRes = $service->updateWarehouseApi([
            'warehouse_id' => 'WH-NEW-999',
            'name' => 'Updated Hub',
            'city' => 'Pune',
            'pincode' => '411001',
        ]);
        $this->assertTrue($updateRes['success']);
    }

    public function test_warehouse_controller_handles_warehouse_endpoints(): void
    {
        Http::fake([
            '*/create-warehouse*' => Http::response([
                'result' => '1',
                'message' => 'Created',
                'data' => ['warehouse_id' => 'WH-API-777'],
            ], 200),
        ]);

        $warehouse = Warehouse::query()->create([
            'warehouse_id' => 'WH-API-777',
            'address_title' => 'Local Hub',
            'name' => 'User One',
            'phone' => '9876543210',
            'email' => 'userone@gmail.com',
            'address_line_one' => 'Street 5',
            'pin_code' => '411048',
            'user_id' => $this->user->id,
        ]);

        $response = $this->actingAs($this->user)->getJson(route('warehouses.details', ['warehouse_id' => $warehouse->warehouse_id]));
        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'warehouse_id' => 'WH-API-777',
            'pickup_pincode' => '411048',
        ]);
    }
}
