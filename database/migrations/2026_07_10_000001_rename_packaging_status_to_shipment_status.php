<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Rename packaging_status column in orders table
        Schema::table('orders', function (Blueprint $table) {
            $table->renameColumn('packaging_status', 'shipment_status');
        });

        // 2. Rename packaging_status table to shipment_status
        Schema::rename('packaging_status', 'shipment_status');
    }

    public function down(): void
    {
        // 1. Revert table name rename
        Schema::rename('shipment_status', 'packaging_status');

        // 2. Revert column name rename
        Schema::table('orders', function (Blueprint $table) {
            $table->renameColumn('shipment_status', 'packaging_status');
        });
    }
};
