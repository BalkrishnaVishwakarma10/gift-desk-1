<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table): void {
            $table->string('project_mode', 50)->nullable()->after('code');
            $table->string('client_gst', 50)->nullable()->after('client_phone');
            $table->string('po_number', 100)->nullable()->after('client_gst');
            $table->date('po_date')->nullable()->after('po_number');
            $table->decimal('project_value', 12, 2)->nullable()->after('po_date');
            $table->string('pot_type', 50)->nullable()->after('box_pack_size');
            $table->string('pot_size', 50)->nullable()->after('pot_type');
            $table->string('box_type', 50)->nullable()->after('pot_size');
            $table->string('sub_box_type', 50)->nullable()->after('box_type');
            $table->json('branding')->nullable()->after('sub_box_type');
            $table->string('delivery_location', 100)->nullable()->after('branding');
            $table->string('delivery_mode', 50)->nullable()->after('delivery_location');
            $table->string('occasion', 100)->nullable()->after('delivery_mode');
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table): void {
            $table->dropColumn([
                'project_mode',
                'client_gst',
                'po_number',
                'po_date',
                'project_value',
                'pot_type',
                'pot_size',
                'box_type',
                'sub_box_type',
                'branding',
                'delivery_location',
                'delivery_mode',
                'occasion',
            ]);
        });
    }
};
