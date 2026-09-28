<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Update existing user roles from 'user', 'staff', 'manager' to 'back_office'
        DB::table('users')
            ->whereIn('role', ['user', 'staff', 'manager'])
            ->update(['role' => 'back_office']);

        Schema::table('users', function (Blueprint $table): void {
            $table->string('role')->default('admin')->change();
        });
    }

    public function down(): void
    {
        DB::table('users')
            ->where('role', 'back_office')
            ->update(['role' => 'user']);

        Schema::table('users', function (Blueprint $table): void {
            $table->string('role')->default('user')->change();
        });
    }
};
