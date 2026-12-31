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
            $table->foreignId('replacement_staff_id')
                ->nullable()
                ->after('assigned_staff_id')
                ->constrained('users')
                ->nullOnDelete();
            $table->string('replacement_staff_note')->nullable()->after('replacement_staff_id');
        });
    }

    public function down(): void
    {
        Schema::table('rental_visits', static function (Blueprint $table): void {
            $table->dropConstrainedForeignId('replacement_staff_id');
            $table->dropColumn('replacement_staff_note');
        });
    }
};
