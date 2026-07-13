<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class WarehouseCreationTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_displays_profile_page_with_warehouse_dropdown(): void
    {
        $user = User::query()->create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => Hash::make('password123'),
        ]);

        $warehouse = Warehouse::query()->create([
            'warehouse_id' => 'WH-MH-X1Y2Z3',
            'name' => 'Custom Hub',
            'organization_name' => 'Plantsguru Pvt Ltd',
            'user_name' => 'Hub Operator',
            'street' => 'Street 10',
            'city' => 'Pune',
            'pincode' => '411048',
            'state' => 'Maharashtra',
            'user_id' => $user->id
        ]);

        $user->warehouse = $warehouse->warehouse_id;
        $user->save();

        $response = $this->actingAs($user)->get(route('profile.edit'));

        $response->assertStatus(200);
        $response->assertSee('Warehouse / Default Pickup Location');
        $response->assertDontSee('Main Warehouse');
        $response->assertSee('Custom Hub');
        $response->assertSee('WH-MH-X1Y2Z3');
    }

    public function test_it_allows_creating_new_warehouse_and_generates_id(): void
    {
        $user = User::query()->create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->actingAs($user)->post(route('warehouses.store'), [
            'name' => 'Vashi Hub',
            'organization_name' => 'Plantsguru Logistics',
            'user_name' => 'Manager Vashi',
            'street' => 'Sector 17',
            'city' => 'Navi Mumbai',
            'pincode' => '400703',
            'state' => 'Maharashtra',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status', 'warehouse-created');
        $response->assertSessionHas('created_warehouse_id');

        $generatedId = session('created_warehouse_id');
        $this->assertStringStartsWith('WH-MA-', $generatedId); // Maharashtra state prefix is MA

        $this->assertDatabaseHas('warehouses', [
            'warehouse_id' => $generatedId,
            'name' => 'Vashi Hub',
            'city' => 'Navi Mumbai',
            'pincode' => '400703',
            'user_id' => $user->id,
        ]);
    }

    public function test_it_allows_updating_warehouse(): void
    {
        $user = User::query()->create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => Hash::make('password123'),
        ]);

        $warehouse = Warehouse::query()->create([
            'warehouse_id' => 'WH-MH-X1Y2Z3',
            'name' => 'Custom Hub',
            'organization_name' => 'Plantsguru Pvt Ltd',
            'user_name' => 'Hub Operator',
            'street' => 'Street 10',
            'city' => 'Pune',
            'pincode' => '411048',
            'state' => 'Maharashtra',
            'user_id' => $user->id
        ]);

        $response = $this->actingAs($user)->put(route('warehouses.update', 'WH-MH-X1Y2Z3'), [
            'name' => 'Custom Hub Updated',
            'organization_name' => 'Plantsguru Pvt Ltd Updated',
            'user_name' => 'Hub Operator 2',
            'street' => 'Street 11',
            'city' => 'Pune City',
            'pincode' => '411048',
            'state' => 'Maharashtra',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status', 'warehouse-updated');

        $this->assertDatabaseHas('warehouses', [
            'warehouse_id' => 'WH-MH-X1Y2Z3',
            'name' => 'Custom Hub Updated',
            'city' => 'Pune City',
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
            'name' => 'Custom Hub',
            'organization_name' => 'Plantsguru Pvt Ltd',
            'user_name' => 'Hub Operator',
            'street' => 'Street 10',
            'city' => 'Pune',
            'pincode' => '411048',
            'state' => 'Maharashtra',
            'user_id' => $user->id
        ]);

        $user->warehouse = 'WH-MH-X1Y2Z3';
        $user->save();

        $response = $this->actingAs($user)->delete(route('warehouses.destroy', 'WH-MH-X1Y2Z3'));

        $response->assertRedirect();
        $response->assertSessionHas('status', 'warehouse-deleted');

        $this->assertDatabaseMissing('warehouses', [
            'warehouse_id' => 'WH-MH-X1Y2Z3',
        ]);

        $user->refresh();
        $this->assertNull($user->warehouse);
    }
}
