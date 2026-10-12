<?php

declare(strict_types=1);

namespace App\Services\Manifest;

use App\Models\Manifest;
use App\Models\ManifestItem;
use App\Models\Order;
use App\Models\ShipmentLog;
use App\Models\ShipmentStatus;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Contracts\ManifestServiceInterface;
use App\Services\Logging\ActivityLogger;
use App\Support\Module;
use Illuminate\Validation\ValidationException;

final class ManifestService implements ManifestServiceInterface
{
    public function __construct(private readonly ActivityLogger $activityLogger) {}

    /**
     * Create a new draft manifest for the given project.
     */
    public function createDraft(int $projectId): Manifest
    {
        $wh = Warehouse::where('is_default', true)->first() ?? Warehouse::first();
        $pickupLocation = $wh?->address_title ?: ($wh?->name ?: 'Plantsguru');

        return Manifest::query()->create([
            'project_id' => $projectId,
            'pickup_location' => $pickupLocation,
            'manager_name' => auth()->user()?->name ?? 'Manager',
            'created_by' => auth()->id() ?? User::query()->first()?->id ?? 1,
            'status' => 'pending',
        ]);
    }

    /**
     * Scan an AWB / order number and add it to the manifest.
     * Throws ValidationException on duplicate, not-found, or wrong-project.
     */
    public function scan(Manifest $manifest, string $awb): ManifestItem
    {
        // Locate the order by order_number or tracking number within the project
        $order = Order::query()
            ->where('project_id', $manifest->project_id)
            ->where(function ($q) use ($awb) {
                $q->where('order_number', $awb)
                    ->orWhere('awb_number', $awb)
                    ->orWhereHas('shipmentLogs', function ($sl) use ($awb) {
                        $sl->where('tracking_number', $awb);
                    });
            })
            ->first();

        if ($order === null) {
            throw ValidationException::withMessages([
                'awb' => "No order found with AWB/order number \"{$awb}\" in this project.",
            ]);
        }

        if (in_array($order->shipment_status, ['manifested', 'in_transit', 'delivered', 'rto', 'RTO'], true)) {
            throw ValidationException::withMessages([
                'awb' => "Order #{$order->order_number} is already manifested.",
            ]);
        }

        if (! in_array($order->shipment_status, ['booked', 'manifest_pending'], true)) {
            throw ValidationException::withMessages([
                'awb' => "Order #{$order->order_number} must be booked before manifesting.",
            ]);
        }

        // Prevent duplicate scan within the same manifest
        $alreadyScanned = ManifestItem::query()
            ->where('manifest_id', $manifest->id)
            ->where('order_id', $order->id)
            ->exists();

        if ($alreadyScanned) {
            throw ValidationException::withMessages([
                'awb' => "Order #{$awb} has already been scanned in this manifest.",
            ]);
        }

        // Enforce single courier per manifest
        $orderCourier = trim($order->courier_name ?: ($order->latestShipmentLog?->courier_name ?? ''));
        if (! empty($manifest->courier_name) && ! empty($orderCourier)) {
            if (! self::areCouriersMatching($manifest->courier_name, $orderCourier)) {
                $currentCourierDisplay = self::getCanonicalCourierDisplay($manifest->courier_name);
                throw ValidationException::withMessages([
                    'courier' => "Currently you are scanning for {$currentCourierDisplay}. If you want to scan any other courier, you need to open a new manifest scan.",
                ]);
            }
        } elseif (empty($manifest->courier_name) && ! empty($orderCourier)) {
            $manifest->forceFill([
                'courier_name' => self::getCanonicalCourierDisplay($orderCourier),
            ])->save();
        }

        $item = ManifestItem::query()->create([
            'manifest_id' => $manifest->id,
            'order_id' => $order->id,
            'awb_number' => $order->awb_number ?: $awb,
            'scanned_at' => now(),
        ]);

        return $item->load('order.project');
    }

    public static function getCanonicalCourierDisplay(?string $courier): string
    {
        $courier = trim($courier ?? '');
        $lower = strtolower($courier);

        if (str_contains($lower, 'blue') || str_contains($lower, 'dart')) {
            return 'Blue Dart';
        }

        if (str_contains($lower, 'maruti') || str_contains($lower, 'shree')) {
            return 'Shree Maruti';
        }

        if (str_contains($lower, 'delhivery')) {
            return 'Delhivery';
        }

        if (str_contains($lower, 'amazon')) {
            return 'Amazon Shipping';
        }

        return $courier ?: 'Unknown Courier';
    }

    public static function areCouriersMatching(?string $courierA, ?string $courierB): bool
    {
        $a = trim($courierA ?? '');
        $b = trim($courierB ?? '');

        if ($a === '' || $b === '') {
            return true;
        }

        if (strcasecmp($a, $b) === 0) {
            return true;
        }

        $canonicalA = self::getCanonicalCourierDisplay($a);
        $canonicalB = self::getCanonicalCourierDisplay($b);

        $knownCanonicals = [
            'Blue Dart',
            'Shree Maruti',
            'Delhivery',
            'Amazon Shipping',
        ];

        $isKnownA = in_array($canonicalA, $knownCanonicals, true);
        $isKnownB = in_array($canonicalB, $knownCanonicals, true);

        if ($isKnownA || $isKnownB) {
            return $canonicalA === $canonicalB;
        }

        // For other custom couriers, match after stripping non-alphanumeric characters
        $cleanA = preg_replace('/[^a-z0-9]/', '', strtolower($a));
        $cleanB = preg_replace('/[^a-z0-9]/', '', strtolower($b));

        return $cleanA === $cleanB;
    }

    /**
     * Finalize the manifest: bulk-update all scanned orders to 'shipped'
     * and mark the manifest as finalized.
     */
    public function finalize(Manifest $manifest): Manifest
    {
        if (in_array($manifest->status, ['manifested', 'cancelled', 'in_transit', 'delivered', 'RTO'], true)) {
            throw ValidationException::withMessages([
                'manifest' => 'This manifest has already been finalized, cancelled, or dispatched.',
            ]);
        }

        $items = $manifest->items()->with('order')->get();

        if ($items->isEmpty()) {
            throw ValidationException::withMessages([
                'manifest' => 'Cannot finalize an empty manifest. Scan at least one order first.',
            ]);
        }

        foreach ($items as $item) {
            $order = $item->order;

            if ($order === null) {
                continue;
            }

            $before = $order->toArray();

            // Set shipment status to manifested and record manifest_id
            $orderStatus = $order->status === 'pending' ? 'processing' : $order->status;
            $order->forceFill([
                'shipment_status' => 'manifested',
                'status' => $orderStatus,
                'manifest_id' => $manifest->id,
            ])->save();

            ShipmentStatus::query()->updateOrCreate(
                ['order_id' => $order->id],
                [
                    'status' => 'manifested',
                    'updated_by' => auth()->id(),
                    'notes' => "Manifested via Manifest #{$manifest->id}",
                ]
            );

            // Record ShipmentLog for order history
            ShipmentLog::create([
                'order_id' => $order->id,
                'shipment_status' => 'manifested',
                'tracking_number' => $order->awb_number,
                'courier_name' => $order->courier_name,
                'remarks' => "Order manifested and handed over via Manifest #{$manifest->id}",
                'metadata' => [
                    'manifest_id' => $manifest->id,
                    'user_id' => auth()->id(),
                ],
            ]);

            // Record ActivityLog
            $this->activityLogger->record(
                module: Module::SHIPMENTS,
                action: 'manifest_order',
                previousValue: $before,
                newValue: $order->fresh()->toArray(),
                status: 'success',
                metadata: [
                    'order_id' => $order->id,
                    'manifest_id' => $manifest->id,
                    'remarks' => "Order manifested via Manifest #{$manifest->id}",
                ]
            );
        }

        $couriers = $items->map(function ($item) {
            return $item->order?->courier_name ?: ($item->order?->latest_shipment_log?->courier_name ?: null);
        })->filter()->unique();

        $courierName = ! empty($manifest->courier_name)
            ? $manifest->courier_name
            : ($couriers->isNotEmpty() ? self::getCanonicalCourierDisplay($couriers->first()) : null);

        $wh = Warehouse::where('is_default', true)->first() ?? Warehouse::first();
        $pickupLocation = (! empty($manifest->pickup_location) && $manifest->pickup_location !== 'Main Warehouse')
            ? $manifest->pickup_location
            : ($wh?->address_title ?: ($wh?->name ?: 'Plantsguru'));

        $manifest->forceFill([
            'status' => 'manifested',
            'courier_name' => $courierName,
            'pickup_location' => $pickupLocation,
            'manager_name' => $manifest->manager_name ?: (auth()->user()?->name ?? 'Manager'),
            'manifested_at' => now(),
            'handover_at' => $manifest->handover_at,
        ])->save();

        return $manifest->fresh()->load('items.order', 'project');
    }

    /**
     * Cancel the manifest and revert all scanned orders back to booked status.
     */
    public function cancel(Manifest $manifest): Manifest
    {
        if (in_array($manifest->status, ['manifested', 'cancelled', 'in_transit', 'delivered', 'RTO'], true)) {
            throw ValidationException::withMessages([
                'manifest' => 'This manifest has already been finalized, cancelled, or dispatched.',
            ]);
        }

        $items = $manifest->items()->with('order')->get();

        foreach ($items as $item) {
            $order = $item->order;
            if ($order) {
                $before = $order->toArray();

                // Revert shipment status back to booked and clear manifest_id
                $order->forceFill([
                    'shipment_status' => 'booked',
                    'manifest_id' => null,
                ])->save();

                ShipmentStatus::query()->updateOrCreate(
                    ['order_id' => $order->id],
                    [
                        'status' => 'booked',
                        'updated_by' => auth()->id(),
                        'notes' => "Reverted to booked via cancelled Manifest #{$manifest->id}",
                    ]
                );

                ShipmentLog::create([
                    'order_id' => $order->id,
                    'shipment_status' => 'booked',
                    'tracking_number' => $order->awb_number,
                    'courier_name' => $order->courier_name,
                    'remarks' => "Manifest #{$manifest->id} cancelled — reverted to booked",
                    'metadata' => [
                        'manifest_id' => $manifest->id,
                        'user_id' => auth()->id(),
                    ],
                ]);

                $this->activityLogger->record(
                    module: Module::SHIPMENTS,
                    action: 'cancel_manifest',
                    previousValue: $before,
                    newValue: $order->fresh()->toArray(),
                    status: 'success',
                    metadata: [
                        'order_id' => $order->id,
                        'manifest_id' => $manifest->id,
                        'remarks' => "Manifest #{$manifest->id} cancelled — reverted to booked",
                    ]
                );
            }
        }

        $manifest->forceFill([
            'status' => 'cancelled',
        ])->save();

        return $manifest->fresh()->load('items.order', 'project');
    }

    /**
     * Build a structured report array for the manifest.
     */
    public function getReport(Manifest $manifest): array
    {
        $manifest->load('items.order', 'project', 'creator');

        return [
            'manifest' => $manifest,
            'project' => $manifest->project,
            'creator' => $manifest->creator,
            'items' => $manifest->items,
            'total_count' => $manifest->items->count(),
        ];
    }
}
