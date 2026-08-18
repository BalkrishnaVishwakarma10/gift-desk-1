<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

final class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->create([
            'name' => 'Krishna',
            'email' => 'krishna@plantsguru.com',
            'password' => Hash::make('Krishna@123'),
            'role' => 'admin',
        ]);
    }
}

