<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('manifest_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('manifest_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('awb_number', 100)->nullable()->index();
            $table->timestamp('scanned_at');
            $table->timestamps();

            // Prevent duplicate scans within the same manifest
            $table->unique(['manifest_id', 'order_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('manifest_items');
    }
};
