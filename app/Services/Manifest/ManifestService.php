<?php

declare(strict_types=1);

namespace App\Services\Manifest;

use App\Models\Manifest;
use App\Models\ManifestItem;
use App\Models\Order;
use App\Models\PackagingStatus;
use App\Services\Contracts\ManifestServiceInterface;
use App\Services\Logging\ActivityLogger;
use App\Support\Module;
use Illuminate\Validation\ValidationException;

final class ManifestService implements ManifestServiceInterface
{
    public function __construct(private readonly ActivityLogger $activityLogger)
    {
    }

    /**
     * Create a new draft manifest for the given project.
     */
    public function createDraft(int $projectId): Manifest
    {
        return Manifest::query()->create([
            'project_id' => $projectId,
            'created_by' => auth()->id(),
            'status'     => 'draft',
        ]);
    }

    /**
     * Scan an AWB / order number and add it to the manifest.
     * Throws ValidationException on duplicate, not-found, or wrong-project.
     */
    public function scan(Manifest $manifest, string $awb): ManifestItem
    {
        // Locate the order by order_number (which serves as the AWB scan key)
        $order = Order::query()
            ->where('project_id', $manifest->project_id)
            ->where('order_number', $awb)
            ->first();

        if ($order === null) {
            throw ValidationException::withMessages([
                'awb' => "No order found with AWB/order number \"{$awb}\" in the selected project.",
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

        $item = ManifestItem::query()->create([
            'manifest_id' => $manifest->id,
            'order_id'    => $order->id,
            'awb_number'  => $awb,
            'scanned_at'  => now(),
        ]);

        return $item->load('order.project');
    }

    /**
     * Finalize the manifest: bulk-update all scanned orders to 'shipped'
     * and mark the manifest as finalized.
     */
    public function finalize(Manifest $manifest): Manifest
    {
        if ($manifest->status === 'finalized') {
            throw ValidationException::withMessages([
                'manifest' => 'This manifest has already been finalized.',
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

            // Directly set shipped — bypassing sequential guard for manifest bulk-ship
            $order->forceFill(['packaging_status' => 'shipped'])->save();

            PackagingStatus::query()->updateOrCreate(
                ['order_id' => $order->id],
                [
                    'status'     => 'shipped',
                    'updated_by' => auth()->id(),
                    'notes'      => "Manifested via Manifest #{$manifest->id}",
                ]
            );

            $this->activityLogger->record(
                module: Module::MANIFEST,
                action: 'ship_order',
                previousValue: $before,
                newValue: $order->fresh()->toArray(),
                status: 'success',
                metadata: ['manifest_id' => $manifest->id]
            );
        }

        $manifest->forceFill([
            'status'        => 'finalized',
            'manifested_at' => now(),
        ])->save();

        $this->activityLogger->record(
            module: Module::MANIFEST,
            action: 'finalize_manifest',
            newValue: $manifest->toArray(),
            status: 'success'
        );

        return $manifest->fresh()->load('items.order', 'project');
    }

    /**
     * Build a structured report array for the manifest.
     */
    public function getReport(Manifest $manifest): array
    {
        $manifest->load('items.order', 'project', 'creator');

        return [
            'manifest'    => $manifest,
            'project'     => $manifest->project,
            'creator'     => $manifest->creator,
            'items'       => $manifest->items,
            'total_count' => $manifest->items->count(),
        ];
    }
}
