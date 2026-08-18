<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Models\Warehouse;
use App\Services\WarehouseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WarehouseManagementServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_warehouse_service_interacts_with_shipmozo_apis(): void
    {
        Http::fake([
            'https://api.shipmozo.com/v1/get-warehouses' => Http::response([
                'result'  => '1',
                'message' => 'Success',
                'data'    => [
                    [
                        'id'           => 'WH-SM-101',
                        'warehouse_id' => 'WH-SM-101',
                        'name'         => 'Pune Hub',
                        'pincode'      => '411001',
                    ],
                ],
            ], 200),
            'https://api.shipmozo.com/v1/create-warehouse' => Http::response([
                'result'  => '1',
                'message' => 'Warehouse Created Successfully',
                'data'    => [
                    'warehouse_id' => 'WH-NEW-999',
                ],
            ], 200),
            'https://api.shipmozo.com/v1/order/update-warehouse' => Http::response([
                'result'  => '1',
                'message' => 'Warehouse Updated Successfully',
                'data'    => [
                    'warehouse_id' => 'WH-NEW-999',
                ],
            ], 200),
        ]);

        $service = new WarehouseService();

        // 1. Test getWarehousesFromApi
        $getRes = $service->getWarehousesFromApi();
        $this->assertTrue($getRes['success']);
        $this->assertCount(1, $getRes['data']);
        $this->assertEquals('WH-SM-101', $getRes['data'][0]['warehouse_id']);

        // 2. Test createWarehouseApi
        $createRes = $service->createWarehouseApi([
            'address_title'    => 'New Hub',
            'name'             => 'Manager',
            'phone'            => 9876543210,
            'alternate_phone'  => 9876543210,
            'email'            => 'test@gmail.com',
            'address_line_one' => 'Street 1',
            'address_line_two' => 'Pune',
            'pin_code'         => 411001,
        ]);
        $this->assertTrue($createRes['success']);
        $this->assertEquals('WH-NEW-999', $createRes['warehouse_id']);

        // 3. Test updateWarehouseApi
        $updateRes = $service->updateWarehouseApi([
            'warehouse_id' => 'WH-NEW-999',
            'name'         => 'Updated Hub',
            'city'         => 'Pune',
            'pincode'      => '411001',
        ]);
        $this->assertTrue($updateRes['success']);
    }

    public function test_warehouse_controller_handles_warehouse_endpoints(): void
    {
        Http::fake([
            'https://api.shipmozo.com/v1/create-warehouse' => Http::response([
                'result'  => '1',
                'message' => 'Created',
                'data'    => ['warehouse_id' => 'WH-API-777'],
            ], 200),
        ]);

        $user = User::query()->create([
            'name'     => 'John Doe',
            'email'    => 'john@example.com',
            'password' => Hash::make('password123'),
        ]);

        $warehouse = Warehouse::query()->create([
            'warehouse_id'      => 'WH-API-777',
            'address_title'     => 'Local Hub',
            'name'              => 'User One',
            'phone'             => '9876543210',
            'email'             => 'userone@gmail.com',
            'address_line_one'  => 'Street 5',
            'pin_code'          => '411048',
            'user_id'           => $user->id,
        ]);

        // Test details endpoint
        $response = $this->actingAs($user)->getJson(route('warehouses.details', ['warehouse_id' => $warehouse->warehouse_id]));
        $response->assertStatus(200);
        $response->assertJson([
            'success'        => true,
            'warehouse_id'   => 'WH-API-777',
            'pickup_pincode' => '411048',
        ]);
    }
}
