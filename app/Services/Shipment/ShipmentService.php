<?php

declare(strict_types=1);

namespace App\Services\Shipment;

use App\Enums\NormalizedShipmentStatus;
use App\Models\Order;
use App\Models\Setting;
use App\Models\ShipmentStatus;
use App\Services\BlueDartService;
use App\Services\Contracts\ShipmentServiceInterface;
use App\Services\Logging\ActivityLogger;
use App\Services\Orders\OrderService;
use App\Services\ShipmozoService;
use App\Services\ShreeMarutiService;
use App\Support\Module;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

final class ShipmentService implements ShipmentServiceInterface
{
    public function __construct(
        private readonly ActivityLogger $activityLogger,
        private readonly ShipmentMovementAnalyzer $movementAnalyzer,
    ) {}

    public function updateStatus(Order $order, string $status, ?string $notes = null): Order
    {
        $sequence = OrderService::SHIPMENT_SEQUENCE;
        $currentIndex = array_search($order->shipment_status, $sequence, true);
        $nextIndex = array_search($status, $sequence, true);

        if ($nextIndex === false) {
            throw ValidationException::withMessages([
                'status' => 'Invalid shipment status.',
            ]);
        }

        if ($currentIndex === false) {
            $currentIndex = 0;
        }

        if ($nextIndex !== $currentIndex + 1 && ! ($currentIndex === 0 && $nextIndex === 0)) {
            throw ValidationException::withMessages([
                'status' => 'Shipment status must move sequentially.',
            ]);
        }

        $before = $order->toArray();
        $order->forceFill(['shipment_status' => $status])->save();

        ShipmentStatus::query()->updateOrCreate(
            ['order_id' => $order->id],
            [
                'status' => $status,
                'updated_by' => auth()->id(),
                'notes' => $notes,
            ]
        );

        $order->shipmentLogs()->create([
            'shipment_status' => $status,
            'tracking_number' => $order->awb_number,
            'courier_name' => $order->courier_name,
            'remarks' => $notes ?: 'Shipment status updated to '.ucfirst(str_replace('_', ' ', $status)),
            'metadata' => [
                'user_id' => auth()->id(),
            ],
        ]);

        $this->activityLogger->record(
            module: Module::SHIPMENTS,
            action: 'update_status',
            previousValue: $before,
            newValue: $order->fresh()->toArray(),
            status: 'success',
            metadata: [
                'order_id' => $order->id,
                'notes' => $notes,
                'remarks' => $notes ?: "Shipment status updated to {$status}",
            ]
        );

        return $order->fresh();
    }

    public function syncTrackingStatus(Order $order): ?string
    {
        $awb = $order->awb_number ?: ($order->latest_shipment_log?->tracking_number ?? null);
        if (empty($awb)) {
            return null;
        }

        $courier = strtolower(trim($order->courier_name ?: ($order->latest_shipment_log?->courier_name ?? '')));
        $partner = null;
        $result = null;

        if (str_contains($courier, 'bluedart') || str_contains($courier, 'blue')) {
            // Resolve Blue Dart partner settings
            $json = Setting::getValue('courier_partners', '[]');
            $partners = json_decode($json, true) ?: [];
            $partner = collect($partners)->first(function ($p) {
                return stripos($p['name'] ?? '', 'blue') !== false;
            });

            if (! $partner) {
                Log::warning("[ShipmentService] No Blue Dart settings config found to sync AWB {$awb}");

                return null;
            }

            // Call Blue Dart tracking
            $blueDart = resolve(BlueDartService::class);
            $result = $blueDart->trackShipment($partner, $awb);
        } elseif (str_contains($courier, 'shipmozo') || str_contains($courier, 'mozo')) {
            // Resolve Shipmozo partner settings
            $json = Setting::getValue('courier_partners', '[]');
            $partners = json_decode($json, true) ?: [];
            $partner = collect($partners)->first(function ($p) {
                return stripos($p['name'] ?? '', 'mozo') !== false;
            });

            if (! $partner) {
                Log::warning("[ShipmentService] No Shipmozo settings config found to sync AWB {$awb}");

                return null;
            }

            // Call Shipmozo tracking
            $shipmozo = resolve(ShipmozoService::class);
            $result = $shipmozo->trackShipment($partner, $awb);
        } elseif (str_contains($courier, 'maruti')) {
            // Resolve Shree Maruti partner settings
            $json = Setting::getValue('courier_partners', '[]');
            $partners = json_decode($json, true) ?: [];
            $partner = collect($partners)->first(function ($p) {
                return stripos($p['name'] ?? '', 'maruti') !== false;
            });

            if (! $partner) {
                Log::warning("[ShipmentService] No Shree Maruti settings config found to sync AWB {$awb}");

                return null;
            }

            // Call Shree Maruti tracking
            $shreeMaruti = resolve(ShreeMarutiService::class);
            $authRes = $shreeMaruti->authenticate($partner);
            if ($authRes['success'] && ! empty($authRes['token'])) {
                $trackRes = $shreeMaruti->trackShipmentAll($partner, $authRes['token'], $awb);
                if ($trackRes['success']) {
                    $d = $trackRes['data'] ?? [];
                    $deliveryStatus = $trackRes['status']
                        ?? ($d['data']['latest']['status'] ?? null)
                        ?? ($d['data']['bookinginfo']['DeliveryStatus'] ?? null)
                        ?? ($d['data']['deliveryinfo'][0]['StatusName'] ?? null)
                        ?? 'in_transit';

                    $result = [
                        'success' => true,
                        'status' => $deliveryStatus,
                        'raw_response' => $d ?: $trackRes,
                    ];
                }
            }
        }

        if ($result && ! empty($result['success']) && ! empty($result['status'])) {
            $liveStatus = $result['status'];
            $rawResponse = $result['raw_response'] ?? $result;

            // Perform movement and stuck shipment analysis
            $this->movementAnalyzer->analyzeAndApply($order, $rawResponse, $order->courier_name);

            $newStatus = $this->mapTrackingStatus($liveStatus, $order->shipment_status);

            if ($newStatus !== $order->shipment_status) {
                $before = $order->toArray();
                $order->forceFill(['shipment_status' => $newStatus])->save();

                ShipmentStatus::query()->updateOrCreate(
                    ['order_id' => $order->id],
                    [
                        'status' => $newStatus,
                        'updated_by' => auth()->id(),
                        'notes' => 'Status synced from live tracking. Status: '.$liveStatus,
                    ]
                );

                $order->shipmentLogs()->create([
                    'shipment_status' => $newStatus,
                    'tracking_number' => $awb,
                    'courier_name' => $order->courier_name,
                    'remarks' => 'Live tracking status updated: '.$liveStatus,
                    'pickup_date' => $order->latest_shipment_log?->pickup_date ?? now(),
                    'awb_response' => $result['raw_response'] ?? null,
                ]);

                $this->activityLogger->record(
                    module: Module::SHIPMENTS,
                    action: 'sync_tracking_status',
                    previousValue: $before,
                    newValue: $order->fresh()->toArray(),
                    status: 'success',
                    metadata: [
                        'order_id' => $order->id,
                        'live_status' => $liveStatus,
                        'remarks' => 'Live tracking status updated: '.$liveStatus,
                    ]
                );

                return $newStatus;
            } elseif ($order->latest_shipment_log && $rawResponse) {
                $order->latest_shipment_log->update([
                    'awb_response' => $rawResponse,
                ]);
            }
        }

        return $order->shipment_status;
    }

    private function mapTrackingStatus(string $liveStatus, string $currentStatus): string
    {
        $normalized = NormalizedShipmentStatus::fromRawStatus($liveStatus);
        if ($normalized === NormalizedShipmentStatus::DELIVERED) {
            return 'delivered';
        }
        if ($normalized === NormalizedShipmentStatus::RETURNED) {
            return 'RTO';
        }
        if ($normalized === NormalizedShipmentStatus::CANCELLED) {
            return 'cancelled';
        }
        if ($normalized === NormalizedShipmentStatus::OUT_FOR_DELIVERY) {
            return 'ofd';
        }
        if ($normalized === NormalizedShipmentStatus::DELIVERY_ATTEMPTED || $normalized === NormalizedShipmentStatus::UNDELIVERED) {
            return 'ndr';
        }

        // If it's already manifested or in transit and we see some other scan event, it is in_transit
        if (in_array(strtolower($currentStatus), ['manifested', 'in_transit', 'ofd', 'ndr'], true)) {
            return 'in_transit';
        }

        return $currentStatus;
    }
}
