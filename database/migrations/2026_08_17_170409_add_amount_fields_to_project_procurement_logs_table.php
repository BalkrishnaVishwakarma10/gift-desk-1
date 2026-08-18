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
        Schema::table('project_procurement_logs', function (Blueprint $table) {
            $table->decimal('amount_per_unit', 10, 2)->default(0.00)->nullable()->after('quantity_added');
            $table->decimal('other_expenses', 10, 2)->default(0.00)->nullable()->after('amount_per_unit');
            $table->decimal('total_amount', 12, 2)->default(0.00)->nullable()->after('other_expenses');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('project_procurement_logs', function (Blueprint $table) {
            $table->dropColumn(['amount_per_unit', 'other_expenses', 'total_amount']);
        });
    }
};
