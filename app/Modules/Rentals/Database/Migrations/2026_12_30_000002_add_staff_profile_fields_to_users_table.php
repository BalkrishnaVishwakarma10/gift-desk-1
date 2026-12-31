<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', static function (Blueprint $table): void {
            $table->string('employee_id', 40)->nullable()->unique()->after('id');
            $table->text('address')->nullable()->after('phone');
            $table->date('date_of_birth')->nullable()->after('address');
            $table->date('joining_date')->nullable()->after('date_of_birth');
            $table->string('emergency_contact', 100)->nullable()->after('joining_date');
            $table->boolean('is_active')->default(true)->after('emergency_contact');
        });
    }

    public function down(): void
    {
        Schema::table('users', static function (Blueprint $table): void {
            $table->dropColumn([
                'employee_id',
                'address',
                'date_of_birth',
                'joining_date',
                'emergency_contact',
                'is_active',
            ]);
        });
    }
};
