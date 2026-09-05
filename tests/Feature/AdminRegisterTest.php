<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class AdminRegisterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Config::set('auth.admin_registration_secret', 'test-secret-key-12345');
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
            'email' => 'admin@example.com',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
            'admin_secret' => 'wrong-secret',
        ]);

        $response->assertSessionHasErrors('admin_secret');
        $this->assertDatabaseMissing('users', [
            'email' => 'admin@example.com',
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
}
