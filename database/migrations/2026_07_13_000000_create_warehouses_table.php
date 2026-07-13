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
            $table->string('name', 100);
            $table->string('organization_name', 100);
            $table->string('user_name', 100);
            $table->string('street', 255);
            $table->string('optional_field', 255)->nullable();
            $table->string('city', 100);
            $table->string('pincode', 20);
            $table->string('state', 100);
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('cascade');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('warehouses');
    }
};
