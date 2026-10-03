<?php

declare(strict_types=1);

namespace App\DTOs;

use App\Enums\NormalizedShipmentStatus;
use Carbon\Carbon;
use Illuminate\Contracts\Support\Arrayable;

final class TrackingEventDTO implements Arrayable
{
    public function __construct(
        public readonly ?int $shipmentId,
        public readonly string $courier,
        public readonly string $rawStatus,
        public readonly NormalizedShipmentStatus $normalizedStatus,
        public readonly string $location,
        public readonly ?Carbon $eventDateTime,
        public readonly string $scanType,
        public readonly string $description,
    ) {}

    /**
     * Determine if this scan is an IN / Arrival scan.
     */
    public function isInScan(): bool
    {
        return in_array($this->scanType, ['IN', 'ARRIVAL', 'INSCAN'], true);
    }

    /**
     * Determine if this scan is an OUT / Departure scan.
     */
    public function isOutScan(): bool
    {
        return in_array($this->scanType, ['OUT', 'DEPARTURE', 'OUTSCAN'], true);
    }

    /**
     * Helper to classify raw scan description or code into standard scanType.
     */
    public static function detectScanType(string $text, string $rawStatus = ''): string
    {
        $haystack = strtoupper($text.' '.$rawStatus);

        if (
            str_contains($haystack, 'OUTSCAN') ||
            str_contains($haystack, 'DEPARTED') ||
            str_contains($haystack, 'DEPARTURE') ||
            str_contains($haystack, 'OUT FOR') ||
            str_contains($haystack, 'FORWARDED TO') ||
            str_contains($haystack, 'LEFT') ||
            str_contains($haystack, 'CALL PLACED TO CONSIGNEE') ||
            preg_match('/\bOUT\b/', $haystack)
        ) {
            return 'OUT';
        }

        if (
            str_contains($haystack, 'INSCAN') ||
            str_contains($haystack, 'ARRIVED') ||
            str_contains($haystack, 'ARRIVAL') ||
            str_contains($haystack, 'RECEIVED') ||
            str_contains($haystack, 'RECIEVED') ||
            str_contains($haystack, 'REACHED AT') ||
            str_contains($haystack, 'ENTRY') ||
            preg_match('/\bIN\b/', $haystack)
        ) {
            return 'IN';
        }

        if (
            str_contains($haystack, 'ATTEMPT') ||
            str_contains($haystack, 'NOT DELIVERED') ||
            str_contains($haystack, 'DOOR CLOSED') ||
            str_contains($haystack, 'UNAVAILABLE')
        ) {
            return 'ATTEMPT';
        }

        if (
            str_contains($haystack, 'HOLD') ||
            str_contains($haystack, 'HELD') ||
            str_contains($haystack, 'EXCEPTION') ||
            str_contains($haystack, 'DELAY')
        ) {
            return 'HOLD';
        }

        return 'INFO';
    }

    public function toArray(): array
    {
        return [
            'shipment_id' => $this->shipmentId,
            'courier' => $this->courier,
            'raw_status' => $this->rawStatus,
            'normalized_status' => $this->normalizedStatus->value,
            'location' => $this->location,
            'event_datetime' => $this->eventDateTime?->toIso8601String(),
            'scan_type' => $this->scanType,
            'description' => $this->description,
        ];
    }
}
