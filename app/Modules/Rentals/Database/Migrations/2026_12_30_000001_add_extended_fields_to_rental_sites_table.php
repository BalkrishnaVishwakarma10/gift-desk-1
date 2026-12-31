<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rental_sites', static function (Blueprint $table): void {
            $table->string('site_mode', 40)->nullable()->after('status');
            $table->string('contact_alternate_phone', 30)->nullable()->after('contact_phone');
            $table->string('po_number', 100)->nullable()->after('contract_end_date');
            $table->date('po_date')->nullable()->after('po_number');
            $table->string('gst_number', 30)->nullable()->after('po_date');
            $table->string('contract_doc_path')->nullable()->after('gst_number');
            $table->string('contract_doc_name')->nullable()->after('contract_doc_path');
            $table->json('assigned_staff_ids')->nullable()->after('assigned_staff_id');
            $table->json('plant_items')->nullable()->after('total_pots');
            $table->json('pot_items')->nullable()->after('plant_items');
        });
    }

    public function down(): void
    {
        Schema::table('rental_sites', static function (Blueprint $table): void {
            $table->dropColumn([
                'site_mode',
                'contact_alternate_phone',
                'po_number',
                'po_date',
                'gst_number',
                'contract_doc_path',
                'contract_doc_name',
                'assigned_staff_ids',
                'plant_items',
                'pot_items',
            ]);
        });
    }
};
