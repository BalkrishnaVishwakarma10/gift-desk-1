<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('manifests', function (Blueprint $table): void {
            $table->foreignId('project_id')->nullable()->change();
            $table->string('pickup_location')->nullable()->after('project_id');
            $table->string('courier_name', 100)->nullable()->after('pickup_location');
            $table->string('manager_name', 150)->nullable()->after('courier_name');
            $table->string('pickup_person_name', 150)->nullable()->after('manager_name');
            $table->string('pickup_person_phone', 50)->nullable()->after('pickup_person_name');
            $table->timestamp('handover_at')->nullable()->after('manifested_at');
            $table->string('signed_receipt_path')->nullable()->after('status');
            $table->string('signed_receipt_name')->nullable()->after('signed_receipt_path');
            $table->timestamp('signed_receipt_uploaded_at')->nullable()->after('signed_receipt_name');
        });
    }

    public function down(): void
    {
        Schema::table('manifests', function (Blueprint $table): void {
            $table->dropColumn([
                'pickup_location',
                'courier_name',
                'manager_name',
                'pickup_person_name',
                'pickup_person_phone',
                'handover_at',
                'signed_receipt_path',
                'signed_receipt_name',
                'signed_receipt_uploaded_at',
            ]);
        });
    }
};
