<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rental_sites', static function (Blueprint $table): void {
            $table->unsignedInteger('total_pots')->default(0)->after('total_plants');
            $table->text('plant_details')->nullable()->after('total_pots');
            $table->text('pot_details')->nullable()->after('plant_details');
        });

        Schema::create('rental_site_transactions', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('rental_site_id')->constrained('rental_sites')->cascadeOnDelete();
            $table->string('type', 20)->index(); // 'expense' or 'income'
            $table->string('category', 40)->index(); // plants, pots, transport, soil, fertilizer, labour, other | monthly_rent, setup_fee, security_deposit, replacement_charge, other
            $table->string('title');
            $table->decimal('quantity', 10, 2)->nullable();
            $table->decimal('unit_rate', 10, 2)->nullable();
            $table->decimal('amount', 12, 2);
            $table->date('transaction_date')->index();
            $table->string('party_name')->nullable(); // vendor or payer / payment mode
            $table->string('reference')->nullable(); // bill / invoice / UPI ref
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rental_site_transactions');

        Schema::table('rental_sites', static function (Blueprint $table): void {
            $table->dropColumn(['total_pots', 'plant_details', 'pot_details']);
        });
    }
};
