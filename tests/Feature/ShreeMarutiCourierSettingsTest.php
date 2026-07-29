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

    public function test_maruti_is_temporarily_disabled(): void
    {
        $this->markTestSkipped('Shree Maruti courier is currently commented out/disabled.');
    }

    /*
    public function test_it_initializes_the_three_couriers(): void
    {
        $user = User::query()->create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->actingAs($user)->get(route('courier-settings.edit'));
        $response->assertStatus(200);

        $json = Setting::getValue('courier_partners', '[]');
        $partners = json_decode($json, true);

        // We must have exactly 3 partners: Shipmozo, Shree Maruti, Bluedart
        $this->assertCount(3, $partners);
        $names = array_column($partners, 'name');
        $this->assertContains('Shipmozo', $names);
        $this->assertContains('Shree Maruti', $names);
        $this->assertContains('Bluedart', $names);
    }

    public function test_it_allows_updating_courier_partner_with_environment_fields(): void
    {
        $user = User::query()->create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => Hash::make('password123'),
        ]);

        // Seed the default partners first
        $this->actingAs($user)->get(route('courier-settings.edit'));

        $json = Setting::getValue('courier_partners', '[]');
        $partners = json_decode($json, true);
        $maruti = collect($partners)->firstWhere('name', 'Shree Maruti');

        $response = $this->actingAs($user)->put(route('courier-settings.update', $maruti['id']), [
            'active_environment' => 'production',
            'is_active' => '1',
            'production' => [
                'api_base_url' => 'https://customerapi.sevasetu.in/index.php/clientbooking_v5',
                'client_code' => 'SMC54321',
                'username' => 'new_username',
                'password' => 'new_password',
                'warehouse_id' => '2002',
                'public_key' => '',
                'private_key' => ''
            ],
            'test' => [
                'api_base_url' => 'https://uat.sevasetu.in',
                'client_code' => 'SMC54321_TEST',
                'username' => 'test_username',
                'password' => 'test_password',
                'warehouse_id' => '2002',
                'public_key' => '',
                'private_key' => ''
            ]
        ]);

        $response->assertRedirect(route('courier-settings.edit'));
        $response->assertSessionHas('status', 'partner-updated');

        // Reload from DB and verify
        $json = Setting::getValue('courier_partners', '[]');
        $partners = json_decode($json, true);
        $updatedMaruti = collect($partners)->firstWhere('name', 'Shree Maruti');

        $this->assertEquals('production', $updatedMaruti['active_environment']);
        $this->assertTrue($updatedMaruti['is_active']);
        $this->assertEquals('https://customerapi.sevasetu.in/index.php/clientbooking_v5', $updatedMaruti['production']['api_base_url']);
        $this->assertEquals('SMC54321', $updatedMaruti['production']['client_code']);
        $this->assertEquals('new_username', $updatedMaruti['production']['username']);
        $this->assertEquals('new_password', $updatedMaruti['production']['password']);
    }
    */
}
