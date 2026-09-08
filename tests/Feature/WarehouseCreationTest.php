<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class WarehouseCreationTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_displays_courier_settings_page_with_warehouses(): void
    {
        $user = User::query()->create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => Hash::make('password123'),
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
            'user_id' => $user->id
        ]);

        $user->warehouse = $warehouse->warehouse_id;
        $user->save();

        $response = $this->actingAs($user)->get(route('courier-settings.edit'));

        $response->assertStatus(200);
        $response->assertSee('Warehouse Locations');
        $response->assertSee('Custom Hub');
        $response->assertSee('WH-MH-X1Y2Z3');
    }

    public function test_it_allows_creating_new_warehouse_and_generates_id(): void
    {
        Http::fake([
            '*/create-warehouse*' => Http::response([
                'result'  => '1',
                'message' => 'Created',
                'data'    => ['warehouse_id' => 'WH-MA-123456'],
            ], 200),
        ]);

        $user = User::query()->create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->actingAs($user)->post(route('warehouses.store'), [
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
        $this->assertStringStartsWith('WH-MA-', $generatedId); // Maharashtra state prefix is MA

        $this->assertDatabaseHas('warehouses', [
            'warehouse_id' => $generatedId,
            'address_title' => 'Vashi Hub',
            'pin_code' => '400703',
            'user_id' => $user->id,
        ]);
    }

    public function test_it_allows_updating_warehouse(): void
    {
        Http::fake([
            '*/order/update-warehouse*' => Http::response([
                'result'  => '1',
                'message' => 'Updated',
                'data'    => ['warehouse_id' => 'WH-MH-X1Y2Z3'],
            ], 200),
        ]);

        $user = User::query()->create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => Hash::make('password123'),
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
            'user_id' => $user->id
        ]);

        $response = $this->actingAs($user)->put(route('warehouses.update', 'WH-MH-X1Y2Z3'), [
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
            'user_id' => $user->id,
        ]);
    }

    public function test_it_allows_deleting_warehouse(): void
    {
        $user = User::query()->create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => Hash::make('password123'),
        ]);

        $warehouse = Warehouse::query()->create([
            'warehouse_id' => 'WH-MH-X1Y2Z3',
            'address_title' => 'Custom Hub',
            'name' => 'Hub Operator',
            'phone' => '9876543210',
            'email' => 'operator@gmail.com',
            'address_line_one' => 'Street 10',
            'pin_code' => '411048',
            'user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)->delete(route('warehouses.destroy', $warehouse));

        $response->assertRedirect();
        $response->assertSessionHas('status', 'warehouse-deleted');

        $this->assertDatabaseMissing('warehouses', [
            'id' => $warehouse->id,
        ]);
    }

    public function test_it_unlinks_user_active_warehouse_on_delete(): void
    {
        $user = User::query()->create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'warehouse' => 'WH-MH-ACT123',
        ]);

        $warehouse = Warehouse::query()->create([
            'warehouse_id' => 'WH-MH-ACT123',
            'name' => 'Active Hub',
            'address_title' => 'Active Hub',
            'phone' => '9876543210',
            'email' => 'active@example.com',
            'address_line_one' => '123 Active Street',
            'pin_code' => '400001',
            'user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)->delete(route('warehouses.destroy', $warehouse));

        $response->assertRedirect();
        $response->assertSessionHas('status', 'warehouse-deleted');

        $user->refresh();
        $this->assertNull($user->warehouse);
    }

    public function test_it_allows_syncing_warehouses_from_api(): void
    {
        Http::fake([
            '*/get-warehouses*' => Http::response([
                'result'  => '1',
                'message' => 'Success',
                'data'    => [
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
                    ]
                ],
            ], 200),
        ]);

        $user = User::query()->create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->actingAs($user)->post(route('warehouses.import-api'));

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
                'result'  => '1',
                'message' => 'Success',
                'data'    => [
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
                    ]
                ],
            ], 200),
        ]);

        $user = User::query()->create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => Hash::make('password123'),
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
            'user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)->post(route('warehouses.import-api'));

        $response->assertRedirect();
        $response->assertSessionHas('warning', 'No any othe ware house');
    }

    public function test_it_allows_setting_default_warehouse(): void
    {
        $user = User::query()->create([
            'name'     => 'John Doe',
            'email'    => 'john@example.com',
            'password' => Hash::make('password123'),
        ]);

        $wh1 = Warehouse::query()->create([
            'warehouse_id'     => 'WH-PUNE-01',
            'address_title'    => 'Pune Hub',
            'name'             => 'Hub Manager',
            'phone'            => '9876543210',
            'email'            => 'pune@example.com',
            'address_line_one' => 'Gat 123',
            'pin_code'         => '411028',
            'user_id'          => $user->id,
            'is_default'       => true,
        ]);

        $wh2 = Warehouse::query()->create([
            'warehouse_id'     => 'WH-MUMBAI-02',
            'address_title'    => 'Mumbai Hub',
            'name'             => 'Hub Manager',
            'phone'            => '9876543211',
            'email'            => 'mumbai@example.com',
            'address_line_one' => 'Andheri East',
            'pin_code'         => '400069',
            'user_id'          => $user->id,
            'is_default'       => false,
        ]);

        $response = $this->actingAs($user)->post(route('warehouses.set-default', $wh2->warehouse_id));

        $response->assertRedirect();
        $response->assertSessionHas('status', 'warehouse-updated');

        $wh1->refresh();
        $wh2->refresh();
        $user->refresh();

        $this->assertFalse((bool)$wh1->is_default);
        $this->assertTrue((bool)$wh2->is_default);
        $this->assertEquals('WH-MUMBAI-02', $user->warehouse);
    }
}
