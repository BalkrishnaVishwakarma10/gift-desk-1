<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('project_fulfillments', function (Blueprint $table) {
            $table->json('requirements_progress')->nullable()->after('branding_status');
        });
    }

    public function down(): void
    {
        Schema::table('project_fulfillments', function (Blueprint $table) {
            $table->dropColumn('requirements_progress');
        });
    }
};
