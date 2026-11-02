<?php

declare(strict_types=1);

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
        Schema::table('orders', function (Blueprint $table): void {
            $table->string('rto_decision', 32)->nullable()->after('is_stuck');
            $table->string('rto_disposition', 64)->nullable()->after('rto_decision');
            $table->text('rto_decision_notes')->nullable()->after('rto_disposition');
            $table->timestamp('rto_decided_at')->nullable()->after('rto_decision_notes');
            $table->foreignId('rto_decided_by')->nullable()->after('rto_decided_at')->constrained('users')->nullOnDelete();
            $table->unsignedInteger('reship_count')->default(0)->after('rto_decided_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('rto_decided_by');
            $table->dropColumn([
                'rto_decision',
                'rto_disposition',
                'rto_decision_notes',
                'rto_decided_at',
                'reship_count',
            ]);
        });
    }
};

