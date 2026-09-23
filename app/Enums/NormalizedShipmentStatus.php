<?php

declare(strict_types=1);

namespace App\Enums;

enum NormalizedShipmentStatus: string
{
    case PICKED_UP = 'PICKED_UP';
    case IN_TRANSIT = 'IN_TRANSIT';
    case AT_HUB = 'AT_HUB';
    case OUT_FOR_DELIVERY = 'OUT_FOR_DELIVERY';
    case DELIVERY_ATTEMPTED = 'DELIVERY_ATTEMPTED';
    case DELAYED = 'DELAYED';
    case EXCEPTION = 'EXCEPTION';
    case UNDELIVERED = 'UNDELIVERED';
    case DELIVERED = 'DELIVERED';
    case CANCELLED = 'CANCELLED';
    case RETURNED = 'RETURNED';
    case UNKNOWN = 'UNKNOWN';

    /**
     * Determine if this normalized status is terminal.
     */
    public function isTerminal(): bool
    {
        return in_array($this, [self::DELIVERED, self::CANCELLED, self::RETURNED], true);
    }

    /**
     * Determine if this normalized status indicates an active in-transit state.
     */
    public function isInTransit(): bool
    {
        return in_array($this, [self::PICKED_UP, self::IN_TRANSIT, self::AT_HUB, self::OUT_FOR_DELIVERY], true);
    }

    /**
     * Determine if this status indicates a non-delivery delay, hold, or exception.
     */
    public function isException(): bool
    {
        return in_array($this, [self::DELAYED, self::EXCEPTION, self::UNDELIVERED, self::DELIVERY_ATTEMPTED], true);
    }

    /**
     * Normalize any courier-specific status string to a canonical NormalizedShipmentStatus.
     */
    public static function fromRawStatus(?string $rawStatus, ?string $courier = null): self
    {
        if (empty($rawStatus)) {
            return self::UNKNOWN;
        }

        $status = strtoupper(trim($rawStatus));

        // 1. Terminal Returned / RTO (Check first so "Rto Delivered", "Rto Out For Delivery", "RETURN Accepted", "Dispatched for RTO" are never miscategorized as regular Delivered or OFD)
        if (
            str_contains($status, 'RTO') ||
            str_contains($status, 'RETURN') ||
            str_contains($status, 'RETURNED') ||
            str_contains($status, 'RETURN_ACCEPTED') ||
            str_contains($status, 'DISPATCHED_FOR_RTO') ||
            str_contains($status, 'DISPATCHED FOR RTO') ||
            str_contains($status, 'RETURN TO ORIGIN') ||
            str_contains($status, 'RETURNED TO ORIGIN') ||
            str_contains($status, 'RETURNED TO SHIPPER')
        ) {
            return self::RETURNED;
        }

        // 2. Terminal Cancelled
        if (str_contains($status, 'CANCEL')) {
            return self::CANCELLED;
        }

        // 3. Terminal Delivered (to Customer)
        if (str_contains($status, 'DELIVERED') && ! str_contains($status, 'UNDELIVERED')) {
            return self::DELIVERED;
        }

        // 4. Out For Delivery
        if (
            str_contains($status, 'OUT FOR DELIVERY') ||
            str_contains($status, 'OFD') ||
            str_contains($status, 'WITH COURIER FOR DELIVERY')
        ) {
            return self::OUT_FOR_DELIVERY;
        }

        // 5. Delivery Attempted / Undelivered / Failed delivery
        if (
            str_contains($status, 'DELIVERY ATTEMPTED') ||
            str_contains($status, 'ATTEMPTED') ||
            str_contains($status, 'CONSIGNEE NOT AVAILABLE') ||
            str_contains($status, 'DOOR CLOSED') ||
            str_contains($status, 'ADDRESS INCOMPLETE') ||
            str_contains($status, 'ADDRESS ISSUE') ||
            str_contains($status, 'CUSTOMER NOT AVAILABLE')
        ) {
            return self::DELIVERY_ATTEMPTED;
        }

        if (str_contains($status, 'UNDELIVERED') || str_contains($status, 'NOT DELIVERED') || str_contains($status, 'NDR')) {
            return self::UNDELIVERED;
        }

        // 6. Exceptions / Held / Delayed / Weather / Operational Issue
        if (
            str_contains($status, 'DELAYED') ||
            str_contains($status, 'HELD') ||
            str_contains($status, 'HOLD') ||
            str_contains($status, 'EXCEPTION') ||
            str_contains($status, 'SECURITY CHECK') ||
            str_contains($status, 'MISROUTE') ||
            str_contains($status, 'RESTRICTED') ||
            str_contains($status, 'DAMAGE') ||
            str_contains($status, 'LOST') ||
            str_contains($status, 'DISPUTE')
        ) {
            return str_contains($status, 'DELAY') ? self::DELAYED : self::EXCEPTION;
        }

        // 7. Picked Up / Manifested / Booked
        if (
            str_contains($status, 'PICKED UP') ||
            str_contains($status, 'PICKUP') ||
            str_contains($status, 'MANIFESTED') ||
            str_contains($status, 'BOOKED') ||
            str_contains($status, 'ORDER CONFIRMED') ||
            str_contains($status, 'READY FOR DISPATCH')
        ) {
            return self::PICKED_UP;
        }

        // 8. Hub scans
        if (
            str_contains($status, 'AT HUB') ||
            str_contains($status, 'INSCAN') ||
            str_contains($status, 'OUTSCAN') ||
            str_contains($status, 'REACHED AT') ||
            str_contains($status, 'ARRIVED AT') ||
            str_contains($status, 'DEPARTED FROM') ||
            str_contains($status, 'FACILITY') ||
            str_contains($status, 'BRANCH') ||
            str_contains($status, 'SORTING')
        ) {
            return self::AT_HUB;
        }

        // 9. General In Transit
        if (
            str_contains($status, 'IN TRANSIT') ||
            str_contains($status, 'TRANSIT') ||
            str_contains($status, 'DISPATCHED') ||
            str_contains($status, 'ON THE WAY') ||
            str_contains($status, 'SHIPPED')
        ) {
            return self::IN_TRANSIT;
        }

        return self::IN_TRANSIT;
    }

    /**
     * Map normalized status to legacy system order shipment status string.
     */
    public function toOrderShipmentStatus(): string
    {
        return match ($this) {
            self::DELIVERED => 'delivered',
            self::RETURNED => 'RTO',
            self::CANCELLED => 'cancelled',
            self::PICKED_UP => 'manifested',
            self::OUT_FOR_DELIVERY => 'ofd',
            self::DELIVERY_ATTEMPTED,
            self::UNDELIVERED => 'ndr',
            self::IN_TRANSIT,
            self::AT_HUB,
            self::DELAYED,
            self::EXCEPTION => 'in_transit',
            self::UNKNOWN => 'in_transit',
        };
    }
}
