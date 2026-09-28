<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_index_page_loads_successfully_even_with_null_created_at(): void
    {
        $admin = User::query()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);

        // Insert a user with null created_at via DB table directly to simulate legacy/imported row
        DB::table('users')->insert([
            'name' => 'Legacy User',
            'email' => 'legacy@example.com',
            'password' => Hash::make('password123'),
            'role' => 'staff',
            'created_at' => null,
            'updated_at' => null,
        ]);

        $response = $this->actingAs($admin)->get(route('users.index'));

        $response->assertOk();
        $response->assertSee('Admin User');
        $response->assertSee('Legacy User');
    }

    public function test_user_edit_page_loads_with_null_created_at(): void
    {
        $admin = User::query()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);

        $userId = DB::table('users')->insertGetId([
            'name' => 'Legacy Staff',
            'email' => 'staff@example.com',
            'password' => Hash::make('password123'),
            'role' => 'staff',
            'created_at' => null,
            'updated_at' => null,
        ]);

        $legacyUser = User::query()->findOrFail($userId);

        $response = $this->actingAs($admin)->get(route('users.edit', $legacyUser));

        $response->assertOk();
        $response->assertSee('Legacy Staff');
    }

    public function test_user_create_page_loads_successfully(): void
    {
        $admin = User::query()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);

        $response = $this->actingAs($admin)->get(route('users.create'));

        $response->assertOk();
        $response->assertSee('Account Details');
        $response->assertSee('Full Name');
        $response->assertSee('Email Address');
        $response->assertSee('Role / Permission');
        $response->assertDontSee('Role Permissions Guide');
    }

    public function test_user_can_be_created_successfully(): void
    {
        $admin = User::query()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);

        $response = $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'New Staff User',
            'email' => 'newstaff@example.com',
            'phone' => '+91 98765 43210',
            'role' => 'back_office',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('users.index'));
        $this->assertDatabaseHas('users', [
            'name' => 'New Staff User',
            'email' => 'newstaff@example.com',
            'phone' => '+91 98765 43210',
            'role' => 'back_office',
        ]);
    }
}
