<?php

declare(strict_types=1);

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
        Schema::table('orders', function (Blueprint $table): void {
            $table->boolean('is_stuck')->default(false)->after('shipment_status')->index();
            $table->string('stuck_reason')->nullable()->after('is_stuck');
            $table->timestamp('stuck_detected_at')->nullable()->after('stuck_reason');
            $table->string('current_location', 150)->nullable()->after('stuck_detected_at');
            $table->timestamp('last_movement_at')->nullable()->after('current_location');
            $table->timestamp('last_tracking_at')->nullable()->after('last_movement_at');
            $table->timestamp('expected_delivery_at')->nullable()->after('last_tracking_at');
            $table->string('normalized_shipment_status', 50)->nullable()->after('expected_delivery_at')->index();
            $table->json('movement_summary')->nullable()->after('normalized_shipment_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropIndex(['is_stuck']);
            $table->dropIndex(['normalized_shipment_status']);
            $table->dropColumn([
                'is_stuck',
                'stuck_reason',
                'stuck_detected_at',
                'current_location',
                'last_movement_at',
                'last_tracking_at',
                'expected_delivery_at',
                'normalized_shipment_status',
                'movement_summary',
            ]);
        });
    }
};
