<?php

declare(strict_types=1);

namespace App\Services\Shipment;

use App\Enums\NormalizedShipmentStatus;
use App\Models\Order;
use App\Models\Setting;
use App\Models\ShipmentStatus;
use App\Services\BlueDartService;
use App\Services\Contracts\ShipmentServiceInterface;
use App\Services\Orders\OrderService;
use App\Services\ShipmozoService;
use App\Services\ShreeMarutiService;
use App\Support\Module;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

final class ShipmentService implements ShipmentServiceInterface
{
    public function __construct(
        private readonly ShipmentMovementAnalyzer $movementAnalyzer,
    ) {}

    public function updateStatus(Order $order, string $status, ?string $notes = null): Order
    {
        $sequence = OrderService::SHIPMENT_SEQUENCE;
        $normalizedSequence = array_map('strtolower', $sequence);
        $currentStatusLower = strtolower((string) $order->shipment_status);
        $targetStatusLower = strtolower($status);

        $currentIndex = array_search($currentStatusLower, $normalizedSequence, true);
        $nextIndex = array_search($targetStatusLower, $normalizedSequence, true);

        if ($nextIndex === false) {
            throw ValidationException::withMessages([
                'status' => 'Invalid shipment status.',
            ]);
        }

        if ($currentIndex === false) {
            $currentIndex = 0;
        }

        $isValidTransition = ($nextIndex === $currentIndex + 1)
            || ($currentIndex === 0 && $nextIndex === 0)
            || ($currentStatusLower === 'ofd' && $targetStatusLower === 'delivered')
            || (in_array($targetStatusLower, ['rto', 'rto_delivered'], true) && in_array($currentStatusLower, ['manifested', 'in_transit', 'ofd', 'ndr', 'rto', 'rto_delivered'], true))
            || ($targetStatusLower === 'cancelled');

        if (! $isValidTransition) {
            throw ValidationException::withMessages([
                'status' => 'Shipment status must move sequentially.',
            ]);
        }

        $status = $sequence[$nextIndex];

        $orderStatus = $order->status;
        if ($status === 'delivered') {
            $orderStatus = 'completed';
        } elseif (in_array(strtolower($status), ['booked', 'manifest_pending', 'manifested', 'in_transit', 'ofd'], true) && $order->status === 'pending') {
            $orderStatus = 'processing';
        } elseif (in_array(strtolower($status), ['cancelled', 'rto', 'rto_delivered'], true) && $order->status !== 'cancelled') {
            $orderStatus = 'pending';
        }

        $before = $order->toArray();
        $order->forceFill([
            'shipment_status' => $status,
            'status' => $orderStatus,
        ])->save();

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

        $isBlueDart = str_contains($courier, 'bluedart') || str_contains($courier, 'blue') || str_contains($courier, 'dart');
        $isMaruti = str_contains($courier, 'maruti') || str_contains($courier, 'shree');
        $isShipmozo = ! $isBlueDart && ! $isMaruti;

        $json = Setting::getValue('courier_partners', '[]');
        $partners = json_decode($json, true) ?: [];

        if ($isBlueDart) {
            // Resolve Blue Dart partner settings
            $partner = collect($partners)->first(function ($p) {
                return stripos($p['name'] ?? '', 'blue') !== false || stripos($p['name'] ?? '', 'dart') !== false;
            });

            if (! $partner) {
                Log::warning("[ShipmentService] No Blue Dart settings config found to sync AWB {$awb}");

                return null;
            }

            $env = $partner['active_environment'] ?? 'production';
            $envConfig = is_array($partner[$env] ?? null) ? $partner[$env] : ($partner['production'] ?? ($partner['test'] ?? []));
            $flatPartner = array_merge($partner, $envConfig);

            // Call Blue Dart tracking
            $blueDart = resolve(BlueDartService::class);
            $result = $blueDart->trackShipment($flatPartner, $awb);
        } elseif ($isMaruti) {
            // Resolve Shree Maruti partner settings
            $partner = collect($partners)->first(function ($p) {
                return stripos($p['name'] ?? '', 'maruti') !== false || stripos($p['name'] ?? '', 'shree') !== false;
            });

            if (! $partner) {
                Log::warning("[ShipmentService] No Shree Maruti settings config found to sync AWB {$awb}");

                return null;
            }

            $env = $partner['active_environment'] ?? 'production';
            $envConfig = is_array($partner[$env] ?? null) ? $partner[$env] : ($partner['production'] ?? ($partner['test'] ?? []));
            $flatPartner = array_merge($partner, $envConfig);

            // Call Shree Maruti tracking
            $shreeMaruti = resolve(ShreeMarutiService::class);
            $authRes = $shreeMaruti->authenticate($flatPartner);
            if ($authRes['success'] && ! empty($authRes['token'])) {
                $trackRes = $shreeMaruti->trackShipmentAll($flatPartner, $authRes['token'], $awb);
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
        } else {
            // Default all other couriers (Delhivery, Smartr, DTDC, Ecom Express, etc.) to Shipmozo
            $partner = collect($partners)->first(function ($p) {
                return stripos($p['name'] ?? '', 'mozo') !== false;
            }) ?? collect($partners)->firstWhere('is_active', true);

            if (! $partner) {
                Log::warning("[ShipmentService] No Shipmozo settings config found to sync AWB {$awb}");

                return null;
            }

            $env = $partner['active_environment'] ?? 'production';
            $envConfig = is_array($partner[$env] ?? null) ? $partner[$env] : ($partner['production'] ?? ($partner['test'] ?? []));
            $flatPartner = array_merge($partner, $envConfig);

            // Call Shipmozo tracking
            $shipmozo = resolve(ShipmozoService::class);
            $result = $shipmozo->trackShipment($flatPartner, $awb);
        }

        // Only update shipment status if tracking response is successful, has NO error, and returned a valid status
        if ($result && ! empty($result['success']) && ! empty($result['status']) && ! in_array(strtolower($result['status']), ['unknown', 'error', 'failed', 'null'], true)) {
            $liveStatus = $result['status'];
            $rawResponse = $result['raw_response'] ?? $result;

            $newStatus = $this->mapTrackingStatus($liveStatus, $order->shipment_status, $isShipmozo, $rawResponse);

            $targetOrderStatus = $order->status;
            if ($newStatus === 'delivered') {
                $targetOrderStatus = 'completed';
            } elseif (in_array(strtolower($newStatus), ['booked', 'manifest_pending', 'manifested', 'in_transit', 'ofd'], true) && $order->status === 'pending') {
                $targetOrderStatus = 'processing';
            } elseif (in_array(strtolower($newStatus), ['cancelled', 'rto', 'rto_delivered'], true) && $order->status !== 'cancelled') {
                $targetOrderStatus = 'pending';
            }

            if ($newStatus !== $order->shipment_status || ($newStatus === 'delivered' && $order->status !== 'completed')) {
                $before = $order->toArray();
                $order->forceFill([
                    'shipment_status' => $newStatus,
                    'status' => $targetOrderStatus,
                ])->save();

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
            } elseif ($order->latest_shipment_log && $rawResponse) {
                $order->latest_shipment_log->update([
                    'awb_response' => $rawResponse,
                ]);
            }

            // Perform movement and stuck shipment analysis with effective new status
            $this->movementAnalyzer->analyzeAndApply($order, $rawResponse, $order->courier_name, $newStatus);

            return $newStatus;
        }

        return $order->shipment_status;
    }

    private function mapTrackingStatus(string $liveStatus, string $currentStatus, bool $isShipmozo = false, array $rawResponse = []): string
    {
        $normalizedLive = NormalizedShipmentStatus::fromRawStatus($liveStatus, $isShipmozo ? 'Shipmozo' : null);
        $upperLive = strtoupper(trim($liveStatus));

        // 1. Inspect scan history chronologically so reattempts/consignee deliveries override prior refusal scans
        $sortedEvents = [];
        $latestRawStatus = '';
        if (! empty($rawResponse)) {
            $events = $this->movementAnalyzer->extractStandardEvents($rawResponse, $isShipmozo ? 'Shipmozo' : 'generic');
            $sortedEvents = collect($events)->sortBy(fn ($e) => $e->eventDateTime?->timestamp ?? 0)->values()->all();
            if (! empty($sortedEvents)) {
                $latestRawStatus = (string) end($sortedEvents)->rawStatus;
            }
        }

        if (NormalizedShipmentStatus::isExplicitRtoReturnDelivery($liveStatus)) {
            return 'rto_delivered';
        }

        if (
            NormalizedShipmentStatus::isConsigneeDeliveryStatus($liveStatus)
            || ($normalizedLive === NormalizedShipmentStatus::DELIVERED && $latestRawStatus !== '' && NormalizedShipmentStatus::isConsigneeDeliveryStatus($latestRawStatus))
        ) {
            return 'delivered';
        }

        $rtoProgression = $this->movementAnalyzer->resolveRtoProgression($sortedEvents);
        $isAlreadyRto = in_array(strtoupper((string) $currentStatus), ['RTO', 'RTO_DELIVERED'], true)
            && ! $rtoProgression['reattempt_cleared_rto'];
        $hasRtoEvent = $rtoProgression['has_active_rto'];

        // If it's an RTO shipment:
        if ($isAlreadyRto || $hasRtoEvent || NormalizedShipmentStatus::isRtoStatus($liveStatus)) {
            // Check for completed return delivery, strictly excluding active delivery attempts, undelivered/NDR, or OFD
            $isNotDelivered = str_contains($upperLive, 'UNDELIVERED')
                || str_contains($upperLive, 'NOT DELIVERED')
                || str_contains($upperLive, 'OUT FOR DELIVERY')
                || str_contains($upperLive, 'OFD')
                || str_contains($upperLive, 'ATTEMPT');

            $isCompletedDelivery = ! $isNotDelivered && (
                $normalizedLive === NormalizedShipmentStatus::DELIVERED
                || NormalizedShipmentStatus::isExplicitRtoReturnDelivery($liveStatus)
            );

            if ($isCompletedDelivery) {
                return 'rto_delivered';
            }

            return 'RTO';
        }

        if ($normalizedLive === NormalizedShipmentStatus::DELIVERED) {
            return 'delivered';
        }
        if ($normalizedLive === NormalizedShipmentStatus::RETURNED) {
            return 'RTO';
        }
        if ($normalizedLive === NormalizedShipmentStatus::CANCELLED) {
            return 'cancelled';
        }
        if ($normalizedLive === NormalizedShipmentStatus::OUT_FOR_DELIVERY) {
            return 'ofd';
        }
        if ($normalizedLive === NormalizedShipmentStatus::DELIVERY_ATTEMPTED || $normalizedLive === NormalizedShipmentStatus::UNDELIVERED) {
            return 'ndr';
        }

        // SHIPMOZO-SPECIFIC LOGIC ONLY:
        // Do not alter tracking functionality for other couriers (e.g. Blue Dart, Shree Maruti)
        if ($isShipmozo) {
            $latestScanText = '';
            $scans = $rawResponse['data']['scan_detail']
                ?? ($rawResponse['data']['scan_details']
                ?? ($rawResponse['events']
                ?? ($rawResponse['data']['events'] ?? [])));
            if (is_array($scans) && ! empty($scans)) {
                $firstScan = reset($scans);
                if (is_array($firstScan)) {
                    $latestScanText = (string) ($firstScan['status'] ?? ($firstScan['activity'] ?? ($firstScan['remark'] ?? '')));
                }
            }

            $checkStrings = [strtoupper(trim($liveStatus))];
            if ($latestScanText !== '') {
                $checkStrings[] = strtoupper(trim($latestScanText));
            }

            // 1. If shipment is not ready for pickup / pickup pending / rescheduled / cancelled
            $isNotReady = false;
            foreach ($checkStrings as $str) {
                if (
                    str_contains($str, 'NOT READY') ||
                    str_contains($str, 'NOT READY FOR PICKUP') ||
                    str_contains($str, 'PICKUP PENDING') ||
                    str_contains($str, 'PICKUP RESCHEDULED') ||
                    str_contains($str, 'PICKUP CANCELLED') ||
                    str_contains($str, 'PICKUP EXCEPTION') ||
                    str_contains($str, 'SHIPMENT NOT READY')
                ) {
                    $isNotReady = true;
                    break;
                }
            }

            if ($isNotReady) {
                // Parcel has NOT been picked up from warehouse; must remain manifested
                return 'manifested';
            }

            // 2. If shipment was physically picked up or already moving in transit
            $isPickedUpOrInTransit = false;
            foreach ($checkStrings as $str) {
                if (
                    str_contains($str, 'PICKED UP') ||
                    str_contains($str, 'PICKUP DONE') ||
                    str_contains($str, 'PICKUP COMPLETED') ||
                    str_contains($str, 'IN TRANSIT') ||
                    str_contains($str, 'TRANSIT') ||
                    str_contains($str, 'AT HUB') ||
                    str_contains($str, 'INSCAN') ||
                    str_contains($str, 'OUTSCAN') ||
                    str_contains($str, 'REACHED') ||
                    str_contains($str, 'ARRIVED') ||
                    str_contains($str, 'DEPARTED') ||
                    str_contains($str, 'FACILITY') ||
                    str_contains($str, 'BRANCH') ||
                    str_contains($str, 'SORTING') ||
                    str_contains($str, 'DISPATCHED')
                ) {
                    $isPickedUpOrInTransit = true;
                    break;
                }
            }

            if ($isPickedUpOrInTransit) {
                return 'in_transit';
            }

            // 3. If currently manifested/booked and no pickup has occurred yet, keep manifested
            if (in_array(strtolower($currentStatus), ['manifested', 'booked', 'manifest_pending'], true)) {
                return 'manifested';
            }
        }

        // For all other couriers, preserve original behavior exactly
        if (in_array(strtolower($currentStatus), ['manifested', 'in_transit', 'ofd', 'ndr'], true)) {
            return 'in_transit';
        }

        return $currentStatus;
    }
}
