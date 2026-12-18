<?php

declare(strict_types=1);

use App\Models\Order;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('orders', 'state')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->string('state', 100)->nullable()->after('city');
            });
        }

        Order::withTrashed()
            ->where(function ($query): void {
                $query->whereNull('state')->orWhere('state', '');
            })
            ->chunkById(200, function ($orders): void {
                foreach ($orders as $order) {
                    $resolved = trim((string) $order->extracted_state);
                    if ($resolved !== '' && $resolved !== 'Unknown') {
                        $order->updateQuietly(['state' => $resolved]);
                    }
                }
            });
    }

    public function down(): void
    {
        if (Schema::hasColumn('orders', 'state')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->dropColumn('state');
            });
        }
    }
};
