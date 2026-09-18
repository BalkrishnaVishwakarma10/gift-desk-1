<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            if (! Schema::hasColumn('orders', 'awb_number')) {
                $table->string('awb_number', 100)->nullable()->index()->after('courier_name');
            }
            if (! Schema::hasColumn('orders', 'tracking_url')) {
                $table->text('tracking_url')->nullable()->after('awb_number');
            }
            if (! Schema::hasColumn('orders', 'shipped_at')) {
                $table->timestamp('shipped_at')->nullable()->after('tracking_url');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropColumn(['awb_number', 'tracking_url', 'shipped_at']);
        });
    }
};
