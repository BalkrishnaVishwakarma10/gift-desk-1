<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('warehouses') && ! Schema::hasColumn('warehouses', 'is_default')) {
            Schema::table('warehouses', function (Blueprint $table): void {
                $table->boolean('is_default')->default(false)->after('user_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('warehouses') && Schema::hasColumn('warehouses', 'is_default')) {
            Schema::table('warehouses', function (Blueprint $table): void {
                $table->dropColumn('is_default');
            });
        }
    }
};
