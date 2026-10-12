<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

final class UserAuthenticationAndManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Config::set('auth.admin_registration_secret', 'test-secret-key-12345');
        $this->admin = $this->createAdminUser([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
        ]);
    }

    public function test_it_returns_404_when_accessing_admin_register_without_secret(): void
    {
        $response = $this->get('/admin/register');
        $response->assertNotFound();
    }

    public function test_it_returns_404_when_accessing_admin_register_with_invalid_secret(): void
    {
        $response = $this->get('/admin/register/wrong-secret');
        $response->assertNotFound();

        $responseQuery = $this->get('/admin/register?token=invalid-key');
        $responseQuery->assertNotFound();
    }

    public function test_it_displays_admin_registration_page_with_valid_secret_in_path(): void
    {
        $response = $this->get('/admin/register/test-secret-key-12345');

        $response->assertOk();
        $response->assertSee('Register New Administrator');
        $response->assertSee('Secret Admin Portal');
        $response->assertSee('Admin (Full Access)');
    }

    public function test_it_displays_admin_registration_page_with_valid_secret_in_query(): void
    {
        $response = $this->get('/admin/register?token=test-secret-key-12345');

        $response->assertOk();
        $response->assertSee('Register New Administrator');
    }

    public function test_it_fails_registration_with_invalid_secret_key(): void
    {
        $response = $this->post('/admin/register/wrong-secret', [
            'name' => 'Admin User',
            'email' => 'newadmin@example.com',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
            'admin_secret' => 'wrong-secret',
        ]);

        $response->assertSessionHasErrors('admin_secret');
        $this->assertDatabaseMissing('users', [
            'email' => 'newadmin@example.com',
        ]);
    }

    public function test_it_registers_new_admin_user_successfully(): void
    {
        $response = $this->post('/admin/register/test-secret-key-12345', [
            'name' => 'Super Admin',
            'email' => 'superadmin@plantsguru.com',
            'phone' => '+91 99999 88888',
            'warehouse' => 'Main Warehouse',
            'password' => 'AdminPass123#',
            'password_confirmation' => 'AdminPass123#',
            'admin_secret' => 'test-secret-key-12345',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $user = User::query()->where('email', 'superadmin@plantsguru.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('Super Admin', $user->name);
        $this->assertSame('admin', $user->role);
        $this->assertSame('+91 99999 88888', $user->phone);
        $this->assertSame('Main Warehouse', $user->warehouse);
        $this->assertTrue(Hash::check('AdminPass123#', $user->password));
    }

    public function test_it_sends_a_password_reset_link(): void
    {
        Notification::fake();

        $user = $this->createUser([
            'email' => 'user@example.com',
        ]);

        $response = $this->post(route('password.email'), [
            'email' => $user->email,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_it_resets_the_password_with_a_valid_token(): void
    {
        $user = $this->createUser([
            'email' => 'user@example.com',
        ]);

        $token = Password::createToken($user);

        $response = $this->post(route('password.store'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ]);

        $response->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('newpassword123', $user->fresh()->password));
    }

    public function test_users_index_page_loads_successfully_even_with_null_created_at(): void
    {
        // Insert a user with null created_at via DB table directly to simulate legacy/imported row
        DB::table('users')->insert([
            'name' => 'Legacy User',
            'email' => 'legacy@example.com',
            'password' => $this->defaultPasswordHash(),
            'role' => 'staff',
            'created_at' => null,
            'updated_at' => null,
        ]);

        $response = $this->actingAs($this->admin)->get(route('users.index'));

        $response->assertOk();
        $response->assertSee('Admin User');
        $response->assertSee('Legacy User');
    }

    public function test_user_edit_page_loads_with_null_created_at(): void
    {
        $userId = DB::table('users')->insertGetId([
            'name' => 'Legacy Staff',
            'email' => 'staff@example.com',
            'password' => $this->defaultPasswordHash(),
            'role' => 'staff',
            'created_at' => null,
            'updated_at' => null,
        ]);

        $legacyUser = User::query()->findOrFail($userId);

        $response = $this->actingAs($this->admin)->get(route('users.edit', $legacyUser));

        $response->assertOk();
        $response->assertSee('Legacy Staff');
    }

    public function test_user_create_page_loads_successfully(): void
    {
        $response = $this->actingAs($this->admin)->get(route('users.create'));

        $response->assertOk();
        $response->assertSee('Account Details');
        $response->assertSee('Full Name');
        $response->assertSee('Email Address');
        $response->assertSee('Role / Permission');
        $response->assertDontSee('Role Permissions Guide');
    }

    public function test_user_can_be_created_successfully(): void
    {
        $response = $this->actingAs($this->admin)->post(route('users.store'), [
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
