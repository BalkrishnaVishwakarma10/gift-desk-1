<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'dob') && ! Schema::hasColumn('orders', 'target_date')) {
                $table->renameColumn('dob', 'target_date');
            } elseif (! Schema::hasColumn('orders', 'target_date')) {
                $table->date('target_date')->nullable()->after('order_date')->index();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'target_date') && ! Schema::hasColumn('orders', 'dob')) {
                $table->renameColumn('target_date', 'dob');
            }
        });
    }
};
