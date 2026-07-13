<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class ShreeMarutiCourierSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_allows_storing_courier_partner_with_maruti_fields(): void
    {
        $user = User::query()->create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->actingAs($user)->post(route('courier-settings.store'), [
            'name' => 'Shree Maruti',
            'api_base_url' => 'https://customerapi.sevasetu.in/index.php/clientbooking_v5',
            'client_code' => 'SMC12345',
            'username' => 'maruti_user',
            'password' => 'maruti_pass',
            'warehouse_id' => '1001',
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('courier-settings.edit'));
        $response->assertSessionHas('status', 'partner-added');

        $json = Setting::getValue('courier_partners', '[]');
        $partners = json_decode($json, true);

        $this->assertCount(1, $partners);
        $partner = $partners[0];

        $this->assertEquals('Shree Maruti', $partner['name']);
        $this->assertEquals('https://customerapi.sevasetu.in/index.php/clientbooking_v5', $partner['api_base_url']);
        $this->assertEquals('SMC12345', $partner['client_code']);
        $this->assertEquals('maruti_user', $partner['username']);
        $this->assertEquals('maruti_pass', $partner['password']);
        $this->assertEquals('1001', $partner['warehouse_id']);
        $this->assertTrue($partner['is_active']);
    }

    public function test_it_allows_updating_courier_partner_with_maruti_fields(): void
    {
        $user = User::query()->create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => Hash::make('password123'),
        ]);

        $initialPartner = [
            'id' => 'c32225b9-2490-465d-ac05-f3951b813edb',
            'name' => 'Old Partner',
            'api_base_url' => 'https://api.old.com',
            'public_key' => 'pub1',
            'private_key' => 'priv1',
            'client_code' => '',
            'username' => '',
            'password' => '',
            'warehouse_id' => '',
            'is_active' => true,
        ];
        Setting::setValue('courier_partners', json_encode([$initialPartner]), 'courier');

        $response = $this->actingAs($user)->put(route('courier-settings.update', 'c32225b9-2490-465d-ac05-f3951b813edb'), [
            'name' => 'Shree Maruti Updated',
            'api_base_url' => 'https://customerapi.sevasetu.in/index.php/clientbooking_v5',
            'client_code' => 'SMC54321',
            'username' => 'new_username',
            'password' => 'new_password',
            'warehouse_id' => '2002',
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('courier-settings.edit'));
        $response->assertSessionHas('status', 'partner-updated');

        $json = Setting::getValue('courier_partners', '[]');
        $partners = json_decode($json, true);

        $this->assertCount(1, $partners);
        $partner = $partners[0];

        $this->assertEquals('Shree Maruti Updated', $partner['name']);
        $this->assertEquals('https://customerapi.sevasetu.in/index.php/clientbooking_v5', $partner['api_base_url']);
        $this->assertEquals('SMC54321', $partner['client_code']);
        $this->assertEquals('new_username', $partner['username']);
        $this->assertEquals('new_password', $partner['password']);
        $this->assertEquals('2002', $partner['warehouse_id']);
    }
}
