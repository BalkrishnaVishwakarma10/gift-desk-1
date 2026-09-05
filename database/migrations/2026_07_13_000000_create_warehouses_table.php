<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('warehouses', function (Blueprint $table): void {
            $table->id();
            $table->string('warehouse_id', 50)->unique();
            $table->string('address_title', 100);
            $table->string('name', 100);
            $table->string('phone', 10);
            $table->string('alternate_phone', 10)->nullable();
            $table->string('email', 100);
            $table->string('address_line_one', 255);
            $table->string('address_line_two', 255)->nullable();
            $table->string('pin_code', 6);
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('cascade');
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('warehouses');
    }
};
