<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\Contracts\ShipmentServiceInterface;
use Illuminate\Console\Command;

final class SyncShipmentStatuses extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'shipment:sync-tracking';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync manifested or in-transit shipment statuses with live courier tracking APIs';

    /**
     * Execute the console command.
     */
    public function handle(ShipmentServiceInterface $packaging): int
    {
        $this->info('Starting tracking status sync...');

        // Fetch orders that are manifested, in-transit, OFD, or NDR
        $orders = Order::query()
            ->whereIn('shipment_status', ['manifested', 'in_transit', 'ofd', 'ndr', 'OFD', 'NDR'])
            ->get();

        $totalCount = $orders->count();
        $this->info("Found {$totalCount} shipments to check.");

        if ($totalCount === 0) {
            $this->info('No shipments to check.');

            return self::SUCCESS;
        }

        $updated = 0;
        foreach ($orders as $order) {
            $this->info("Syncing Order #{$order->order_number} (AWB: {$order->awb_number})...");

            try {
                $oldStatus = $order->shipment_status;
                $newStatus = $packaging->syncTrackingStatus($order);

                if ($newStatus && $newStatus !== $oldStatus) {
                    $this->info("-> Status updated from '{$oldStatus}' to '{$newStatus}'");
                    $updated++;
                } else {
                    $this->info("-> No status change (current: {$oldStatus})");
                }

                $fresh = $order->fresh();
                if ($fresh && $fresh->is_stuck) {
                    $this->warn("-> [Alert] No Movement / Stuck detected: {$fresh->stuck_reason}");
                }
            } catch (\Throwable $e) {
                $this->error("-> Error checking order #{$order->order_number}: ".$e->getMessage());
            }
        }

        $this->info("Sync complete. Updated {$updated} order shipment statuses.");

        return self::SUCCESS;
    }
}
