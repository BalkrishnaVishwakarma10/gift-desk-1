<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_fulfillments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->unique()->constrained()->cascadeOnDelete();
            
            // Plant Procurement
            $table->integer('target_plants_count')->default(0);
            $table->integer('purchased_plants_count')->default(0);
            $table->text('plants_notes')->nullable();
            
            // Pot Procurement
            $table->string('pot_type')->nullable();
            $table->string('pot_size')->nullable();
            $table->string('pot_color')->nullable();
            $table->integer('target_pots_count')->default(0);
            $table->integer('purchased_pots_count')->default(0);
            
            // Box Procurement
            $table->string('box_type')->nullable();
            $table->string('sub_box_type')->nullable();
            $table->integer('target_boxes_count')->default(0);
            $table->integer('purchased_boxes_count')->default(0);
            $table->text('packaging_notes')->nullable();
            
            // Branding & Overall Status
            $table->json('branding_status')->nullable();
            $table->string('fulfillment_status')->default('planning');
            
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_fulfillments');
    }
};
