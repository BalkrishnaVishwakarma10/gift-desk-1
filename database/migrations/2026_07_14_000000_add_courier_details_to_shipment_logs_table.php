<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('shipment_logs', function (Blueprint $table): void {
            $table->json('awb_response')->nullable()->after('metadata');
            $table->string('cancel_reason', 255)->nullable()->after('awb_response');
            $table->date('pickup_date')->nullable()->after('cancel_reason');
        });
    }

    public function down(): void
    {
        Schema::table('shipment_logs', function (Blueprint $table): void {
            $table->dropColumn(['awb_response', 'cancel_reason', 'pickup_date']);
        });
    }
};
