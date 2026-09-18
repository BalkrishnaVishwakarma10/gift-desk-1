<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->string('address_line1', 255)->nullable()->after('shipping_address');
            $table->string('address_line2', 255)->nullable()->after('address_line1');
            $table->string('landmark', 255)->nullable()->after('address_line2');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropColumn(['address_line1', 'address_line2', 'landmark']);
        });
    }
};
