<?php

declare(strict_types=1);

namespace App\Services\Shipment;

use App\DTOs\TrackingEventDTO;
use App\Enums\NormalizedShipmentStatus;
use App\Models\Order;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Support\Collection;

final class ShipmentMovementAnalyzer
{
    /**
     * Default threshold values.
     */
    public const DEFAULT_THRESHOLDS = [
        'same_location_hours' => 36,
        'no_tracking_hours' => 36,
        'repeated_scan_count' => 3,
        'movement_loop_cycles' => 2,
        'overdue_delivery_days' => 2,
        'in_progress_stagnant_hours' => 48,
    ];

    /**
     * Get active configurable thresholds from system settings.
     */
    public function getThresholds(): array
    {
        $json = Setting::getValue('tracking_thresholds', null);
        if ($json) {
            $decoded = is_array($json) ? $json : (json_decode((string) $json, true) ?: []);

            return array_merge(self::DEFAULT_THRESHOLDS, $decoded);
        }

        return self::DEFAULT_THRESHOLDS;
    }

    /**
     * Active in-transit shipment statuses where movement tracking / stuck detection applies.
     * Shipments before this (not_booked, booked, manifest_pending, manifested) or after this (delivered, rto, cancelled)
     * are NOT evaluated for no movement.
     */
    public const ACTIVE_TRANSIT_STATUSES = [
        'in_transit',
        'ofd',
        'ndr',
        'shipped',
    ];

    /**
     * Determine if a given shipment status is in active transit (after manifested).
     */
    public function isInActiveTransit(?string $status): bool
    {
        if ($status === null) {
            return false;
        }

        $normalized = strtolower(trim($status));

        return in_array($normalized, self::ACTIVE_TRANSIT_STATUSES, true);
    }

    /**
     * Analyze raw tracking response and apply calculated movement data to the order.
     */
    public function analyzeAndApply(Order $order, array $rawResponse, ?string $courier = null, ?string $effectiveStatus = null): array
    {
        $courierName = $courier ?: $order->courier_name ?: 'Unknown';
        $analysis = $this->analyze($order, $rawResponse, $courierName, $effectiveStatus);

        $order->forceFill([
            'is_stuck' => $analysis['is_stuck'],
            'stuck_reason' => $analysis['stuck_reason'],
            'stuck_detected_at' => $analysis['is_stuck'] ? ($order->stuck_detected_at ?: now()) : null,
            'current_location' => $analysis['current_location'],
            'last_movement_at' => $analysis['last_movement_at'],
            'last_tracking_at' => $analysis['last_tracking_at'],
            'expected_delivery_at' => $analysis['expected_delivery_at'],
            'normalized_shipment_status' => $analysis['normalized_status'],
            'movement_summary' => $analysis['summary'],
        ]);

        $order->save();

        return $analysis;
    }

    /**
     * Core movement analysis algorithm.
     */
    public function analyze(Order $order, array $rawResponse, string $courier, ?string $effectiveStatus = null): array
    {
        $thresholds = $this->getThresholds();
        $events = $this->extractStandardEvents($rawResponse, $courier, $order->id);
        $expectedDeliveryDate = $this->extractExpectedDeliveryDate($rawResponse);

        // Sort events chronologically (oldest to newest)
        $sortedEvents = collect($events)->sortBy(fn (TrackingEventDTO $e) => $e->eventDateTime?->timestamp ?? 0)->values();

        // 1. Determine latest event & normalized status
        $latestEvent = $sortedEvents->last();
        $topStatusRaw = $rawResponse['status'] ?? $rawResponse['raw_status'] ?? ($latestEvent?->rawStatus ?? '');
        $normalizedStatus = NormalizedShipmentStatus::fromRawStatus($topStatusRaw, $courier);

        if ($latestEvent && $latestEvent->normalizedStatus !== NormalizedShipmentStatus::UNKNOWN) {
            $normalizedStatus = $latestEvent->normalizedStatus;
        }

        if (
            NormalizedShipmentStatus::isConsigneeDeliveryStatus($topStatusRaw)
            || ($latestEvent && NormalizedShipmentStatus::isConsigneeDeliveryStatus($latestEvent->rawStatus))
        ) {
            $normalizedStatus = NormalizedShipmentStatus::DELIVERED;
        }

        // Walk chronologically so a later reattempt/consignee delivery overrides an earlier refusal/cancellation scan
        $rtoProgression = $this->resolveRtoProgression($sortedEvents);
        $hasRtoEvent = $rtoProgression['has_active_rto']
            || (in_array(strtolower((string) $order->shipment_status), ['rto', 'rto_delivered'], true) && ! $rtoProgression['reattempt_cleared_rto']);

        if ($hasRtoEvent && $normalizedStatus !== NormalizedShipmentStatus::DELIVERED) {
            $normalizedStatus = NormalizedShipmentStatus::RETURNED;
        }

        // Terminal statuses are NEVER stuck
        if ($normalizedStatus->isTerminal()) {
            return [
                'is_stuck' => false,
                'stuck_reason' => null,
                'normalized_status' => $normalizedStatus->value,
                'current_location' => $latestEvent?->location ?: $order->current_location,
                'last_movement_at' => $latestEvent?->eventDateTime ?: $order->last_movement_at,
                'last_tracking_at' => $latestEvent?->eventDateTime ?: ($order->last_tracking_at ?: now()),
                'expected_delivery_at' => $expectedDeliveryDate ?: $order->expected_delivery_at,
                'summary' => [
                    'total_scans' => $sortedEvents->count(),
                    'locations' => $sortedEvents->pluck('location')->filter()->values()->all(),
                    'normalized_status' => $normalizedStatus->value,
                ],
            ];
        }

        // Determine effective shipment status
        $currentStatus = $effectiveStatus !== null
            ? strtolower(trim($effectiveStatus))
            : strtolower(trim((string) $order->shipment_status));

        // No movements start capturing from in transit (i.e. after manifested).
        // Before manifested (not_booked, booked, manifest_pending) or at manifested (before entering in_transit),
        // we do NOT capture no movement.
        if (! $this->isInActiveTransit($currentStatus)) {
            return [
                'is_stuck' => false,
                'stuck_reason' => null,
                'all_reasons' => [],
                'normalized_status' => $normalizedStatus->value,
                'current_location' => $latestEvent?->location ?: $order->current_location,
                'last_movement_at' => $latestEvent?->eventDateTime ?: $order->last_movement_at,
                'last_tracking_at' => $latestEvent?->eventDateTime ?: ($order->last_tracking_at ?: now()),
                'expected_delivery_at' => $expectedDeliveryDate ?: $order->expected_delivery_at,
                'summary' => [
                    'total_scans' => $sortedEvents->count(),
                    'locations' => $sortedEvents->pluck('location')->filter()->values()->all(),
                    'normalized_status' => $normalizedStatus->value,
                    'reasons' => [],
                ],
            ];
        }

        // Extract locations and timestamps
        $locations = $sortedEvents->map(fn (TrackingEventDTO $e) => trim($e->location))->filter()->values();
        $currentLocation = $locations->last() ?: ($order->current_location ?: '');

        // Find last tracking timestamp
        $lastTrackingAt = $latestEvent?->eventDateTime ?: ($order->last_tracking_at ?: ($order->updated_at ?: now()));

        // Find last movement (when location changed or last scan was registered)
        $lastMovementAt = $this->determineLastMovementAt($sortedEvents, $currentLocation) ?: ($order->last_movement_at ?: $lastTrackingAt);

        $isStuck = false;
        $stuckReason = null;
        $detectionReasons = [];

        $now = now();

        // 1. Condition 6: Location movement loop (e.g. Pune -> Mumbai -> Pune -> Mumbai)
        $loop = $this->detectLocationLoop($locations->all(), (int) $thresholds['movement_loop_cycles']);
        if ($loop) {
            $detectionReasons[] = 'Movement loop detected: '.implode(' → ', $loop);
        }

        // 2. Condition 2: Repeated In/Out scans or identical repeating status at the same location
        $repeatedAnalysis = $this->analyzeRepeatedScansAtLocation($sortedEvents, $currentLocation, (int) $thresholds['repeated_scan_count'], $courier);
        if ($repeatedAnalysis['is_repeated']) {
            $detectionReasons[] = $repeatedAnalysis['reason'];
        }

        // 3. Condition 3: Courier reports an exception / delivery attempted / delayed status for too long
        if ($normalizedStatus->isException()) {
            $statusHours = (int) max(0, $lastTrackingAt->diffInHours($now));
            if ($statusHours >= (int) $thresholds['same_location_hours']) {
                $statusLabel = str_replace('_', ' ', $normalizedStatus->value);
                $detectionReasons[] = "Courier reported {$statusLabel} for {$statusHours} hrs";
            }
        }

        // 4. Condition 5: Delivery expected but not delivered (crossed ETA)
        $eta = $expectedDeliveryDate ?: $order->expected_delivery_at;
        if ($eta && $now->greaterThan($eta)) {
            $daysOverdue = (int) max(1, $eta->startOfDay()->diffInDays($now->startOfDay()));
            if ($daysOverdue >= (int) $thresholds['overdue_delivery_days']) {
                $detectionReasons[] = "Expected delivery exceeded by {$daysOverdue} ".($daysOverdue === 1 ? 'day' : 'days');
            }
        }

        // 5. Condition 1: Shipment stuck at the same location beyond threshold
        if ($currentLocation && $lastMovementAt) {
            $hoursAtLocation = (int) max(0, $lastMovementAt->diffInHours($now));
            if ($hoursAtLocation >= (int) $thresholds['same_location_hours']) {
                $detectionReasons[] = "No movement at {$currentLocation} for {$hoursAtLocation} hrs";
            }
        }

        // 6. Condition 4: No new tracking event for configured threshold
        if ($lastTrackingAt) {
            $hoursSinceLastTrack = (int) max(0, $lastTrackingAt->diffInHours($now));
            if ($hoursSinceLastTrack >= (int) $thresholds['no_tracking_hours']) {
                $detectionReasons[] = "No tracking update for {$hoursSinceLastTrack} hrs";
            }
        }

        // 7. Condition 3 (General In-Transit Stagnation beyond extended threshold)
        if (in_array($normalizedStatus, [NormalizedShipmentStatus::AT_HUB, NormalizedShipmentStatus::IN_TRANSIT], true)) {
            $statusHours = (int) max(0, $lastTrackingAt->diffInHours($now));
            if ($statusHours >= (int) $thresholds['in_progress_stagnant_hours']) {
                $statusLabel = str_replace('_', ' ', $normalizedStatus->value);
                $detectionReasons[] = "Shipment in {$statusLabel} for {$statusHours} hrs";
            }
        }

        if (! empty($detectionReasons)) {
            $isStuck = true;
            $stuckReason = $detectionReasons[0]; // Primary reason
        }

        return [
            'is_stuck' => $isStuck,
            'stuck_reason' => $stuckReason,
            'all_reasons' => $detectionReasons,
            'normalized_status' => $normalizedStatus->value,
            'current_location' => $currentLocation ?: null,
            'last_movement_at' => $lastMovementAt,
            'last_tracking_at' => $lastTrackingAt,
            'expected_delivery_at' => $eta,
            'summary' => [
                'total_scans' => $sortedEvents->count(),
                'locations' => $locations->all(),
                'normalized_status' => $normalizedStatus->value,
                'reasons' => $detectionReasons,
            ],
        ];
    }

    /**
     * Evaluate chronologically sorted events to determine whether RTO/refusal remains active
     * or was overturned by a subsequent forward reattempt/consignee delivery.
     *
     * @param  iterable<TrackingEventDTO>  $sortedEvents
     * @return array{has_active_rto: bool, reattempt_cleared_rto: bool}
     */
    public function resolveRtoProgression(iterable $sortedEvents): array
    {
        $hasActiveRto = false;
        $reattemptClearedRto = false;

        foreach ($sortedEvents as $event) {
            if ($event->normalizedStatus === NormalizedShipmentStatus::RETURNED || NormalizedShipmentStatus::isRtoStatus($event->rawStatus)) {
                $hasActiveRto = true;
                $reattemptClearedRto = false;
            } elseif ($hasActiveRto && NormalizedShipmentStatus::isReattemptOrForwardDeliveryStatus($event->rawStatus)) {
                $hasActiveRto = false;
                $reattemptClearedRto = true;
            }
        }

        return [
            'has_active_rto' => $hasActiveRto,
            'reattempt_cleared_rto' => $reattemptClearedRto,
        ];
    }

    /**
     * Extract standard TrackingEventDTO list from multi-courier raw tracking responses.
     */
    public function extractStandardEvents(array $rawResponse, string $courier, ?int $shipmentId = null): array
    {
        $lowerCourier = strtolower($courier);

        // Check if rawResponse is from Shipmozo (which aggregates Delhivery, Smartr, DTDC, etc.)
        $isShipmozoResponse = isset($rawResponse['data']['scan_detail'])
            || isset($rawResponse['data']['scan_details'])
            || isset($rawResponse['data']['order_status'])
            || isset($rawResponse['data']['tracking_history']);

        if ($isShipmozoResponse) {
            $events = $this->extractShipmozoEvents($rawResponse, $shipmentId);
            if (! empty($events)) {
                return $events;
            }
        }

        if (str_contains($lowerCourier, 'blue') || str_contains($lowerCourier, 'dart')) {
            return $this->extractBlueDartEvents($rawResponse, $shipmentId);
        }

        if (str_contains($lowerCourier, 'maruti') || str_contains($lowerCourier, 'shree')) {
            return $this->extractShreeMarutiEvents($rawResponse, $shipmentId);
        }

        if (str_contains($lowerCourier, 'delhivery')) {
            return $this->extractDelhiveryEvents($rawResponse, $shipmentId);
        }

        // Try Shipmozo event extraction for all other couriers or Shipmozo responses
        $events = $this->extractShipmozoEvents($rawResponse, $shipmentId);
        if (! empty($events)) {
            return $events;
        }

        return $this->extractGenericEvents($rawResponse, $courier, $shipmentId);
    }

    /**
     * Extract Blue Dart tracking events.
     */
    private function extractBlueDartEvents(array $rawResponse, ?int $shipmentId): array
    {
        $events = [];
        $shipmentData = $rawResponse['ShipmentData'] ?? null;
        if (is_array($shipmentData) && isset($shipmentData['Shipment'])) {
            $shipmentData = is_array($shipmentData['Shipment']) && isset($shipmentData['Shipment'][0])
                ? $shipmentData['Shipment'][0]
                : $shipmentData['Shipment'];
        } elseif (is_array($shipmentData) && isset($shipmentData[0]) && is_array($shipmentData[0])) {
            $shipmentData = $shipmentData[0];
        }

        $scans = $rawResponse['scans']
            ?? ($shipmentData['Scans']['ScanDetail'] ?? ($shipmentData['Scans'] ?? ($rawResponse['ShipmentData']['Scans']['ScanDetail'] ?? ($rawResponse['ShipmentData']['Scans'] ?? []))));

        if (! is_array($scans)) {
            return $events;
        }

        // Support single scan vs list
        if (isset($scans['Scan']) || isset($scans['ScanDetail'])) {
            $scans = [$scans];
        }

        foreach ($scans as $item) {
            $s = is_array($item) && isset($item['ScanDetail']) && is_array($item['ScanDetail'])
                ? $item['ScanDetail']
                : $item;

            if (! is_array($s)) {
                continue;
            }

            $scanText = trim((string) ($s['Scan'] ?? ''));
            $scanDate = trim((string) ($s['ScanDate'] ?? ''));
            $scanTime = trim((string) ($s['ScanTime'] ?? ''));
            $location = trim((string) ($s['ScannedLocation'] ?? ''));

            if (! $scanText && ! $location) {
                continue;
            }

            $eventDateTime = null;
            if ($scanDate) {
                try {
                    $dateTimeStr = trim("{$scanDate} {$scanTime}");
                    $eventDateTime = Carbon::parse($dateTimeStr);
                } catch (\Throwable) {
                    $eventDateTime = null;
                }
            }

            $scanType = TrackingEventDTO::detectScanType($scanText);
            $normalizedStatus = NormalizedShipmentStatus::fromRawStatus($scanText, 'Blue Dart');

            $events[] = new TrackingEventDTO(
                shipmentId: $shipmentId,
                courier: 'Blue Dart',
                rawStatus: $scanText,
                normalizedStatus: $normalizedStatus,
                location: $location,
                eventDateTime: $eventDateTime,
                scanType: $scanType,
                description: $scanText,
            );
        }

        return $events;
    }

    /**
     * Extract Shipmozo tracking events.
     */
    private function extractShipmozoEvents(array $rawResponse, ?int $shipmentId): array
    {
        $events = [];
        $rawEvents = $rawResponse['events']
            ?? ($rawResponse['data']['events']
            ?? ($rawResponse['data']['scan_detail']
            ?? ($rawResponse['data']['scan_details']
            ?? ($rawResponse['data']['tracking_history']
            ?? ($rawResponse['tracking_history']
            ?? ($rawResponse['history']
            ?? ($rawResponse['activities'] ?? [])))))));

        if (is_array($rawEvents)) {
            foreach ($rawEvents as $ev) {
                if (! is_array($ev)) {
                    continue;
                }

                $activity = trim((string) ($ev['activity'] ?? ($ev['remark'] ?? ($ev['status'] ?? ($ev['event'] ?? '')))));
                $location = trim((string) ($ev['location'] ?? ($ev['city'] ?? ($ev['hub'] ?? ''))));
                $dateStr = trim((string) ($ev['date'] ?? ($ev['datetime'] ?? ($ev['created_at'] ?? ($ev['timestamp'] ?? '')))));

                $eventDateTime = null;
                if ($dateStr) {
                    try {
                        if (is_string($dateStr) && ! str_contains($dateStr, 'Z') && ! preg_match('/[+-]\d{2}:?\d{2}$/', $dateStr)) {
                            $eventDateTime = Carbon::parse($dateStr, 'UTC')->setTimezone(config('app.timezone', 'Asia/Kolkata'));
                        } elseif (is_string($dateStr) && (str_contains($dateStr, 'Z') || preg_match('/[+-]\d{2}:?\d{2}$/', $dateStr))) {
                            $eventDateTime = Carbon::parse($dateStr)->setTimezone(config('app.timezone', 'Asia/Kolkata'));
                        } else {
                            $eventDateTime = Carbon::parse($dateStr);
                        }
                    } catch (\Throwable) {
                        $eventDateTime = null;
                    }
                }

                $scanType = TrackingEventDTO::detectScanType($activity);
                $normalizedStatus = NormalizedShipmentStatus::fromRawStatus($activity, 'Shipmozo');

                $events[] = new TrackingEventDTO(
                    shipmentId: $shipmentId,
                    courier: 'Shipmozo',
                    rawStatus: $activity,
                    normalizedStatus: $normalizedStatus,
                    location: $location,
                    eventDateTime: $eventDateTime,
                    scanType: $scanType,
                    description: $activity,
                );
            }
        }

        return $events;
    }

    /**
     * Extract Shree Maruti tracking events (v6 statuses & legacy traveling/delivery info).
     */
    private function extractShreeMarutiEvents(array $rawResponse, ?int $shipmentId): array
    {
        $events = [];

        // v6 format: "statuses" or "events"
        $rawStatuses = $rawResponse['statuses'] ?? ($rawResponse['events'] ?? ($rawResponse['data']['statuses'] ?? []));
        if (is_array($rawStatuses) && ! empty($rawStatuses)) {
            foreach ($rawStatuses as $st) {
                if (! is_array($st)) {
                    continue;
                }

                $statusCode = trim((string) ($st['statusCode'] ?? ($st['status'] ?? '')));
                $location = trim((string) ($st['location'] ?? ''));
                $description = trim((string) ($st['description'] ?? ($st['status_remark'] ?? ($st['label'] ?? ''))));
                $tsStr = trim((string) ($st['timestamp'] ?? ($st['status_date'] ?? '')));

                $eventDateTime = null;
                if ($tsStr) {
                    try {
                        $eventDateTime = is_numeric($tsStr) ? Carbon::createFromTimestamp((int) $tsStr) : Carbon::parse($tsStr);
                    } catch (\Throwable) {
                        $eventDateTime = null;
                    }
                }

                $scanType = TrackingEventDTO::detectScanType($description.' '.$statusCode);
                $normalizedStatus = NormalizedShipmentStatus::fromRawStatus($statusCode.' '.$description, 'Shree Maruti');

                $events[] = new TrackingEventDTO(
                    shipmentId: $shipmentId,
                    courier: 'Shree Maruti',
                    rawStatus: $statusCode ?: $description,
                    normalizedStatus: $normalizedStatus,
                    location: $location,
                    eventDateTime: $eventDateTime,
                    scanType: $scanType,
                    description: $description ?: $statusCode,
                );
            }

            return $events;
        }

        // Legacy format: travelinginfo
        $traveling = $rawResponse['data']['travelinginfo'] ?? ($rawResponse['travelinginfo'] ?? []);
        if (is_array($traveling)) {
            foreach ($traveling as $group) {
                $groupList = is_array($group) && isset($group[0]) ? $group : [$group];
                foreach ($groupList as $ev) {
                    if (! is_array($ev)) {
                        continue;
                    }

                    $to = trim((string) ($ev['to'] ?? ''));
                    $transDateTime = trim((string) ($ev['transDateTime'] ?? ''));
                    $process = trim((string) ($ev['process'] ?? ''));

                    $eventDateTime = null;
                    if ($transDateTime) {
                        try {
                            $eventDateTime = Carbon::parse($transDateTime);
                        } catch (\Throwable) {
                            $eventDateTime = null;
                        }
                    }

                    $events[] = new TrackingEventDTO(
                        shipmentId: $shipmentId,
                        courier: 'Shree Maruti',
                        rawStatus: $process,
                        normalizedStatus: NormalizedShipmentStatus::fromRawStatus($process, 'Shree Maruti'),
                        location: $to,
                        eventDateTime: $eventDateTime,
                        scanType: TrackingEventDTO::detectScanType($process),
                        description: $process,
                    );
                }
            }
        }

        return $events;
    }

    /**
     * Extract Delhivery tracking events (supporting direct Delhivery API, timeline, scans, and aggregator payloads).
     */
    private function extractDelhiveryEvents(array $rawResponse, ?int $shipmentId): array
    {
        $events = [];

        $shipmentData = $rawResponse['ShipmentData'] ?? null;
        if (is_array($shipmentData) && isset($shipmentData['Shipment'])) {
            $shipmentData = is_array($shipmentData['Shipment']) && isset($shipmentData['Shipment'][0])
                ? $shipmentData['Shipment'][0]
                : $shipmentData['Shipment'];
        } elseif (is_array($shipmentData) && isset($shipmentData[0]) && is_array($shipmentData[0])) {
            $first = $shipmentData[0];
            $shipmentData = isset($first['Shipment']) ? $first['Shipment'] : $first;
        }

        $rawScans = $rawResponse['scans']
            ?? ($rawResponse['data']['scan_detail']
            ?? ($rawResponse['data']['scan_details']
            ?? ($rawResponse['events']
            ?? ($rawResponse['timeline']
            ?? ($rawResponse['activities']
            ?? ($rawResponse['data']['scans']
            ?? ($rawResponse['data']['tracking']
            ?? ($shipmentData['Scans']['ScanDetail'] ?? ($shipmentData['Scans'] ?? ($rawResponse['data']['scans'] ?? []))))))))));

        if (! is_array($rawScans)) {
            return $this->extractGenericEvents($rawResponse, 'Delhivery', $shipmentId);
        }

        if (isset($rawScans['Scan']) || isset($rawScans['ScanDetail'])) {
            $rawScans = [$rawScans];
        }

        foreach ($rawScans as $item) {
            $s = is_array($item) && isset($item['ScanDetail']) && is_array($item['ScanDetail'])
                ? $item['ScanDetail']
                : $item;

            if (! is_array($s)) {
                continue;
            }

            $scanText = trim((string) ($s['Scan'] ?? ($s['status'] ?? ($s['activity'] ?? ($s['note'] ?? ($s['title'] ?? ''))))));
            $location = trim((string) ($s['ScannedLocation'] ?? ($s['location'] ?? ($s['Location'] ?? ($s['city'] ?? '')))));
            $dateStr = trim((string) ($s['ScanDateTime'] ?? ($s['datetime'] ?? ($s['date'] ?? ($s['timestamp'] ?? ($s['time'] ?? ''))))));

            if (! $scanText && ! $location) {
                continue;
            }

            $eventDateTime = null;
            if ($dateStr) {
                try {
                    if (is_string($dateStr) && ! str_contains($dateStr, 'Z') && ! preg_match('/[+-]\d{2}:?\d{2}$/', $dateStr)) {
                        $eventDateTime = Carbon::parse($dateStr, 'UTC')->setTimezone(config('app.timezone', 'Asia/Kolkata'));
                    } elseif (is_string($dateStr) && (str_contains($dateStr, 'Z') || preg_match('/[+-]\d{2}:?\d{2}$/', $dateStr))) {
                        $eventDateTime = Carbon::parse($dateStr)->setTimezone(config('app.timezone', 'Asia/Kolkata'));
                    } else {
                        $eventDateTime = Carbon::parse($dateStr);
                    }
                } catch (\Throwable) {
                    $eventDateTime = null;
                }
            }

            $scanType = TrackingEventDTO::detectScanType($scanText);
            $normalizedStatus = NormalizedShipmentStatus::fromRawStatus($scanText, 'Delhivery');

            $events[] = new TrackingEventDTO(
                shipmentId: $shipmentId,
                courier: 'Delhivery',
                rawStatus: $scanText,
                normalizedStatus: $normalizedStatus,
                location: $location,
                eventDateTime: $eventDateTime,
                scanType: $scanType,
                description: $scanText,
            );
        }

        return ! empty($events) ? $events : $this->extractGenericEvents($rawResponse, 'Delhivery', $shipmentId);
    }

    /**
     * Generic extractor for any custom or future courier partner.
     */
    private function extractGenericEvents(array $rawResponse, string $courier, ?int $shipmentId): array
    {
        $events = [];
        $list = $rawResponse['events']
            ?? ($rawResponse['scans']
            ?? ($rawResponse['data']['scan_detail']
            ?? ($rawResponse['data']['scan_details']
            ?? ($rawResponse['data']['scans']
            ?? ($rawResponse['tracking_history'] ?? [])))));

        if (is_array($list)) {
            foreach ($list as $item) {
                if (! is_array($item)) {
                    continue;
                }

                $desc = trim((string) ($item['description'] ?? ($item['status'] ?? ($item['activity'] ?? ($item['Scan'] ?? '')))));
                $location = trim((string) ($item['location'] ?? ($item['city'] ?? ($item['ScannedLocation'] ?? ''))));
                $ts = trim((string) ($item['timestamp'] ?? ($item['date'] ?? ($item['datetime'] ?? ($item['ScanDateTime'] ?? '')))));

                $eventDateTime = null;
                if ($ts) {
                    try {
                        $eventDateTime = is_numeric($ts) ? Carbon::createFromTimestamp((int) $ts) : Carbon::parse($ts);
                    } catch (\Throwable) {
                        $eventDateTime = null;
                    }
                }

                $events[] = new TrackingEventDTO(
                    shipmentId: $shipmentId,
                    courier: $courier,
                    rawStatus: $desc,
                    normalizedStatus: NormalizedShipmentStatus::fromRawStatus($desc, $courier),
                    location: $location,
                    eventDateTime: $eventDateTime,
                    scanType: TrackingEventDTO::detectScanType($desc),
                    description: $desc,
                );
            }
        }

        return $events;
    }

    /**
     * Extract Expected Delivery Date (ETA) from tracking response.
     */
    private function extractExpectedDeliveryDate(array $rawResponse): ?Carbon
    {
        $eddStr = $rawResponse['expected_delivery']
            ?? ($rawResponse['ExpectedDeliveryDate']
            ?? ($rawResponse['ExpectedDateDelivery']
            ?? ($rawResponse['edd']
            ?? ($rawResponse['expected_delivery_date']
            ?? ($rawResponse['data']['expected_delivery_date'] ?? null)))));

        if ($eddStr && is_string($eddStr)) {
            try {
                return Carbon::parse($eddStr);
            } catch (\Throwable) {
                return null;
            }
        }

        return null;
    }

    /**
     * Analyze repeated scans at the current location.
     * Differentiates between normal operational task progression (e.g. Trip Arrived -> Bag Received -> Bag Added -> Vehicle Departed)
     * and genuinely stuck packages (identical repeating status or IN/OUT oscillation loops).
     *
     * @return array{is_repeated: bool, reason: ?string}
     */
    public function analyzeRepeatedScansAtLocation(Collection $sortedEvents, string $currentLocation, int $minRepeats = 3, ?string $courier = null): array
    {
        if (! $currentLocation || $sortedEvents->isEmpty()) {
            return ['is_repeated' => false, 'reason' => null];
        }

        // Gather consecutive scans at current location working backwards from the latest scan
        $locationEvents = [];
        foreach ($sortedEvents->reverse() as $event) {
            if (strcasecmp(trim((string) $event->location), trim($currentLocation)) === 0) {
                $locationEvents[] = $event;
            } else {
                break;
            }
        }

        $locationEvents = array_reverse($locationEvents);
        $totalAtLocation = count($locationEvents);

        if ($totalAtLocation < 2) {
            return ['is_repeated' => false, 'reason' => null];
        }

        $isShipmozo = ($courier && stripos($courier, 'mozo') !== false)
            || (! empty($locationEvents) && stripos((string) ($locationEvents[0]->courier ?? ''), 'mozo') !== false);

        // 1. Detect IN/OUT oscillation loop (For non-Shipmozo couriers only; Shipmozo relies on raw status checks)
        if (! $isShipmozo) {
            $inCount = 0;
            $outCount = 0;
            $hasInAfterOut = false;
            $seenOut = false;

            foreach ($locationEvents as $event) {
                if ($event->isInScan()) {
                    $inCount++;
                    if ($seenOut) {
                        $hasInAfterOut = true;
                    }
                } elseif ($event->isOutScan()) {
                    $outCount++;
                    $seenOut = true;
                }
            }

            if (($inCount >= 2 && $outCount >= 2) || ($hasInAfterOut && ($inCount + $outCount) >= 3)) {
                return [
                    'is_repeated' => true,
                    'reason' => "Repeated IN/OUT scans at {$currentLocation} ({$totalAtLocation} scans)",
                ];
            }
        }

        // 2. Detect identical repeating status at the same location (e.g. same status repeated >= $minRepeats times)
        $statusCounts = [];
        foreach ($locationEvents as $event) {
            $key = strtolower(trim((string) ($event->rawStatus ?: $event->description)));
            if ($key !== '') {
                $statusCounts[$key] = ($statusCounts[$key] ?? 0) + 1;
            }
        }

        foreach ($statusCounts as $statusName => $count) {
            if ($count >= $minRepeats) {
                $displayName = ucwords($statusName);
                return [
                    'is_repeated' => true,
                    'reason' => "Repeated identical scans ({$displayName}) at {$currentLocation} ({$count} times)",
                ];
            }
        }

        // If the scans at this location represent distinct operational milestones/tasks,
        // it is normal progress and NOT considered stuck.
        return [
            'is_repeated' => false,
            'reason' => null,
        ];
    }

    /**
     * Detect location loops in chronological location sequence (e.g. Pune -> Mumbai -> Pune -> Mumbai).
     */
    public function detectLocationLoop(array $locations, int $minCycles = 2): ?array
    {
        // Filter out immediate identical duplicates to see meaningful path transitions
        $dedupedPath = [];
        foreach ($locations as $loc) {
            $trimmed = trim((string) $loc);
            if (! $trimmed) {
                continue;
            }
            if (empty($dedupedPath) || strcasecmp(end($dedupedPath), $trimmed) !== 0) {
                $dedupedPath[] = $trimmed;
            }
        }

        $n = count($dedupedPath);
        if ($n < 4) {
            return null;
        }

        // Check for 2-element or 3-element repeat patterns at the tail of the path
        // e.g. [A, B, A, B] => pattern length 2, repeated 2 times
        for ($patternLen = 2; $patternLen <= 4; $patternLen++) {
            $requiredLen = $patternLen * $minCycles;
            if ($n < $requiredLen) {
                continue;
            }

            $tail = array_slice($dedupedPath, -$requiredLen);
            $basePattern = array_slice($tail, 0, $patternLen);

            $isMatch = true;
            for ($i = 0; $i < $minCycles; $i++) {
                $segment = array_slice($tail, $i * $patternLen, $patternLen);
                if ($segment !== $basePattern) {
                    $isMatch = false;
                    break;
                }
            }

            if ($isMatch) {
                return $tail;
            }
        }

        return null;
    }

    /**
     * Determine timestamp of the last location movement or operational progress.
     */
    public function determineLastMovementAt(Collection $sortedEvents, string $currentLocation): ?Carbon
    {
        if ($sortedEvents->isEmpty()) {
            return null;
        }

        // Gather consecutive scans at current location working backwards from the latest scan
        $locationEvents = [];
        foreach ($sortedEvents->reverse() as $event) {
            if (strcasecmp(trim((string) $event->location), trim($currentLocation)) === 0) {
                $locationEvents[] = $event;
            } else {
                break;
            }
        }

        $locationEvents = array_reverse($locationEvents);

        if (empty($locationEvents)) {
            return $sortedEvents->last()?->eventDateTime;
        }

        // If only 1 event at this location, idle time starts from when it arrived
        if (count($locationEvents) === 1) {
            return $locationEvents[0]->eventDateTime;
        }

        // Check if there are distinct progressing operational statuses at this location
        $statuses = array_map(function (TrackingEventDTO $e) {
            return strtolower(trim((string) ($e->rawStatus ?: $e->description)));
        }, $locationEvents);

        $uniqueStatuses = array_unique(array_filter($statuses));

        // If statuses have progressed through different operational tasks (more than 1 distinct status),
        // the last movement/activity is the timestamp of the latest progressing scan.
        if (count($uniqueStatuses) > 1) {
            for ($i = count($locationEvents) - 1; $i >= 0; $i--) {
                if ($locationEvents[$i]->eventDateTime) {
                    return $locationEvents[$i]->eventDateTime;
                }
            }
        }

        // If all scans at this location have identical status without progression,
        // idle time starts from the first scan of that repeated status.
        return $locationEvents[0]->eventDateTime ?: $sortedEvents->last()?->eventDateTime;
    }
}
