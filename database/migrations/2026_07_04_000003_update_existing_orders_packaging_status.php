<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('orders')
            ->whereIn('packaging_status', ['pending', 'ready_for_packing', 'packed', 'shipped'])
            ->update(['packaging_status' => 'not_booked']);
    }

    public function down(): void
    {
        // No down migration logic needed for status conversion
    }
};
