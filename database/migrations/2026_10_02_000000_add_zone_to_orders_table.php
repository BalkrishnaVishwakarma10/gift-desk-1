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
        if (! Schema::hasColumn('orders', 'zone')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->string('zone', 100)->nullable()->after('pincode');
            });
        }

        foreach (Order::whereNull('zone')->orWhere('zone', '')->get() as $order) {
            $state = Order::getStateFromPincode((string) $order->pincode);
            $zone = Order::getZoneFromState($state);
            if ($zone) {
                $order->updateQuietly(['zone' => $zone]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('orders', 'zone')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('zone');
            });
        }
    }
};
