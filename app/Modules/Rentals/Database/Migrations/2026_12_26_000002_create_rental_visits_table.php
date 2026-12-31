<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rental_visits', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('rental_site_id')->constrained('rental_sites')->cascadeOnDelete();
            $table->foreignId('assigned_staff_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('visit_type')->default('maintenance')->index();
            $table->string('status')->default('scheduled')->index();
            $table->date('scheduled_date')->index();
            $table->string('scheduled_time_slot')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('checklist')->nullable();
            $table->unsignedInteger('plants_checked')->nullable();
            $table->unsignedInteger('plants_healthy')->nullable();
            $table->unsignedInteger('plants_replaced')->default(0);
            $table->unsignedInteger('plants_added')->default(0);
            $table->unsignedInteger('plants_removed')->default(0);
            $table->text('replacement_notes')->nullable();
            $table->text('visit_notes')->nullable();
            $table->json('survey_details')->nullable();
            $table->string('client_feedback')->nullable();
            $table->date('next_visit_date')->nullable();
            $table->foreignId('next_visit_id')->nullable()->constrained('rental_visits')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rental_visits');
    }
};
