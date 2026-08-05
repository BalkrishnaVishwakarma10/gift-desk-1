<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Copy grand_total / subtotal into amount if amount is 0 or null
        DB::statement('UPDATE orders SET amount = grand_total WHERE (amount IS NULL OR amount = 0) AND grand_total > 0');
        DB::statement('UPDATE orders SET amount = subtotal WHERE (amount IS NULL OR amount = 0) AND subtotal > 0');

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['subtotal', 'tax_amount', 'grand_total']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('subtotal', 12, 2)->default(0)->after('notes');
            $table->decimal('tax_amount', 12, 2)->default(0)->after('shipping_cost');
            $table->decimal('grand_total', 12, 2)->default(0)->after('tax_amount');
        });

        DB::statement('UPDATE orders SET grand_total = amount, subtotal = amount WHERE amount > 0');
    }
};
