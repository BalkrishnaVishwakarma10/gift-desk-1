<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->string('client_access_id', 32)->nullable()->unique()->after('status');
            $table->string('client_token', 64)->nullable()->unique()->after('client_access_id');
            $table->string('client_passcode', 16)->nullable()->after('client_token');
            $table->timestamp('client_token_created_at')->nullable()->after('client_passcode');
            $table->timestamp('client_token_expires_at')->nullable()->after('client_token_created_at');
            $table->unsignedInteger('daily_access_limit')->default(10)->after('client_token_expires_at');
            $table->unsignedInteger('today_views_count')->default(0)->after('daily_access_limit');
            $table->date('last_viewed_date')->nullable()->after('today_views_count');
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn([
                'client_access_id',
                'client_token',
                'client_passcode',
                'client_token_created_at',
                'client_token_expires_at',
                'daily_access_limit',
                'today_views_count',
                'last_viewed_date',
            ]);
        });
    }
};
