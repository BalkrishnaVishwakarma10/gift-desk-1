<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Convert orders.weight from kilograms to grams.
     * Guard: only rows where weight < 1000 are converted to avoid double-running.
     */
    public function up(): void
    {
        // Widen column to accommodate large gram values (e.g. 50000g = 50kg)
        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('weight', 10, 2)->nullable()->change();
        });

        // Multiply existing kg values by 1000 (guard: skip rows already in grams)
        DB::statement('UPDATE orders SET weight = ROUND(weight * 1000, 2) WHERE weight IS NOT NULL AND weight > 0 AND weight < 1000');
    }

    /**
     * Reverse: convert grams back to kg.
     */
    public function down(): void
    {
        DB::statement('UPDATE orders SET weight = ROUND(weight / 1000, 4) WHERE weight IS NOT NULL AND weight >= 1000');

        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('weight', 8, 2)->nullable()->change();
        });
    }
};
