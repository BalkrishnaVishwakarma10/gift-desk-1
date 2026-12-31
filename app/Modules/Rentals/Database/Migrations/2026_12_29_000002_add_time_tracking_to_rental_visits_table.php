<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rental_visits', static function (Blueprint $table): void {
            $table->timestamp('check_in_at')->nullable()->after('scheduled_time_slot');
            $table->timestamp('check_out_at')->nullable()->after('check_in_at');
            $table->unsignedInteger('duration_minutes')->nullable()->after('check_out_at');
        });
    }

    public function down(): void
    {
        Schema::table('rental_visits', static function (Blueprint $table): void {
            $table->dropColumn(['check_in_at', 'check_out_at', 'duration_minutes']);
        });
    }
};
