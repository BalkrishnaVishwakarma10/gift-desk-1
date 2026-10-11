<?php

declare(strict_types=1);

namespace Tests;

use App\Models\Order;
use App\Models\Project;
use App\Models\User;
use App\Services\Logging\ActivityLogger;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    protected static ?string $cachedPasswordHash = null;

    protected function setUp(): void
    {
        parent::setUp();
        ActivityLogger::reset();
    }

    public function createApplication(): Application
    {
        $app = require __DIR__.'/../bootstrap/app.php';

        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    /**
     * Get a cached password hash to avoid expensive repeated hashing across hundreds of tests.
     */
    protected function defaultPasswordHash(): string
    {
        return static::$cachedPasswordHash ??= Hash::make('password123');
    }

    /**
     * Create an admin user with default attributes.
     */
    protected function createAdminUser(array $attributes = []): User
    {
        return User::query()->create(array_merge([
            'name' => 'Admin User',
            'email' => 'admin_'.Str::random(8).'@example.com',
            'password' => $this->defaultPasswordHash(),
            'role' => User::ROLE_ADMIN,
        ], $attributes));
    }

    /**
     * Create a back-office user with default attributes.
     */
    protected function createBackOfficeUser(array $attributes = []): User
    {
        return User::query()->create(array_merge([
            'name' => 'Back Office User',
            'email' => 'backoffice_'.Str::random(8).'@example.com',
            'password' => $this->defaultPasswordHash(),
            'role' => User::ROLE_BACK_OFFICE,
        ], $attributes));
    }

    /**
     * Create a standard user with default attributes.
     */
    protected function createUser(array $attributes = []): User
    {
        return User::query()->create(array_merge([
            'name' => 'Test User',
            'email' => 'user_'.Str::random(8).'@example.com',
            'password' => $this->defaultPasswordHash(),
            'role' => User::ROLE_ADMIN,
        ], $attributes));
    }

    /**
     * Create a project with sensible defaults.
     */
    protected function createProject(array $attributes = []): Project
    {
        $code = 'PRJ-'.strtoupper(Str::random(6));

        return Project::query()->create(array_merge([
            'name' => 'Test Project '.Str::random(4),
            'code' => $code,
            'client_name' => 'Test Client',
            'status' => 'active',
            'amount' => 500.00,
        ], $attributes));
    }

    /**
     * Create an order with sensible defaults and items.
     */
    protected function createOrder(array $attributes = [], ?Project $project = null): Order
    {
        $projectId = $attributes['project_id'] ?? $project?->id;
        if (! $projectId) {
            $project = $this->createProject();
            $projectId = $project->id;
        }

        return Order::query()->create(array_merge([
            'project_id' => $projectId,
            'order_number' => 'ORD-'.strtoupper(Str::random(8)),
            'customer_name' => 'Customer '.Str::random(4),
            'customer_phone' => '9876543210',
            'order_date' => now()->toDateString(),
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'printing_status' => 'not_printed',
            'length' => 10.0,
            'width' => 10.0,
            'height' => 10.0,
            'weight' => 500.0,
            'amount' => 500.00,
        ], $attributes));
    }

    /**
     * Create an admin user and immediately sign them in.
     */
    protected function signInAdmin(array $attributes = []): User
    {
        $admin = $this->createAdminUser($attributes);
        $this->actingAs($admin);

        return $admin;
    }

    /**
     * Create a user and immediately sign them in.
     */
    protected function signInUser(array $attributes = []): User
    {
        $user = $this->createUser($attributes);
        $this->actingAs($user);

        return $user;
    }
}
