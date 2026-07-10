<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->string('printing_status', 30)->default('not_printed')->after('status')->index();
        });

        // Set existing orders with labels to 'printed'
        DB::table('orders')
            ->whereExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('labels')
                    ->whereColumn('labels.order_id', 'orders.id');
            })
            ->update(['printing_status' => 'printed']);
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropColumn('printing_status');
        });
    }
};
