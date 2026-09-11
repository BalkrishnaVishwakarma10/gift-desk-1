<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'alternate_phone')) {
                $table->string('alternate_phone', 20)->nullable()->after('customer_phone');
            }
        });

        Schema::table('projects', function (Blueprint $table) {
            if (! Schema::hasColumn('projects', 'client_alternate_phone')) {
                $table->string('client_alternate_phone', 20)->nullable()->after('client_phone');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'alternate_phone')) {
                $table->dropColumn('alternate_phone');
            }
        });

        Schema::table('projects', function (Blueprint $table) {
            if (Schema::hasColumn('projects', 'client_alternate_phone')) {
                $table->dropColumn('client_alternate_phone');
            }
        });
    }
};
