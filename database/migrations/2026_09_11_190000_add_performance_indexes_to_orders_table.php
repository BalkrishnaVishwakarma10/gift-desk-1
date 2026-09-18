<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->index('customer_phone');
            $table->index('alternate_phone');
            $table->index('created_at');
            $table->index(['shipment_status', 'order_date']);
        });

        Schema::table('shipment_logs', function (Blueprint $table): void {
            $table->index(['order_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropIndex(['customer_phone']);
            $table->dropIndex(['alternate_phone']);
            $table->dropIndex(['created_at']);
            $table->dropIndex(['shipment_status', 'order_date']);
        });

        Schema::table('shipment_logs', function (Blueprint $table): void {
            $table->dropIndex(['order_id', 'id']);
        });
    }
};
