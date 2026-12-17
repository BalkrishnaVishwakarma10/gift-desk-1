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
     * Determine if a raw status string indicates Return to Origin (RTO) or reverse delivery.
     */
    public static function isRtoStatus(?string $rawStatus): bool
    {
        if (empty($rawStatus)) {
            return false;
        }

        $status = strtoupper(trim($rawStatus));

        return str_contains($status, 'RTO') ||
            str_contains($status, 'RETURN') ||
            str_contains($status, 'RETURNED TO ORIGIN') ||
            str_contains($status, 'RETURN TO SHIPPER') ||
            str_contains($status, 'RETURN IN TRANSIT') ||
            str_contains($status, 'RETURN DELIVERED') ||
            str_contains($status, 'RETURN_DELIVERED') ||
            str_contains($status, 'RTO DELIVERED') ||
            str_contains($status, 'DELIVERED TO ORIGIN') ||
            str_contains($status, 'DELIVERED TO SHIPPER') ||
            str_contains($status, 'CODE VERIFIED CANCELLATION') ||
            str_contains($status, 'NO CLIENT INSTRUCTIONS TO REATTEMPT') ||
            str_contains($status, 'CUSTOMER REFUSED') ||
            str_contains($status, 'CONSIGNEE REFUSED') ||
            str_contains($status, 'REJECTED BY CONSIGNEE');
    }

    /**
     * Determine if a raw status explicitly represents a return delivery back to origin/shipper.
     */
    public static function isExplicitRtoReturnDelivery(?string $rawStatus): bool
    {
        if (empty($rawStatus)) {
            return false;
        }

        $status = strtoupper(trim($rawStatus));
        if (str_contains($status, 'UNDELIVERED') || str_contains($status, 'NOT DELIVERED') || str_contains($status, 'OUT FOR DELIVERY') || str_contains($status, 'OFD') || str_contains($status, 'ATTEMPT')) {
            return false;
        }

        return str_contains($status, 'RTO DELIVERED')
            || str_contains($status, 'RETURN DELIVERED')
            || str_contains($status, 'RETURN_DELIVERED')
            || str_contains($status, 'DELIVERED TO ORIGIN')
            || str_contains($status, 'DELIVERED TO SHIPPER')
            || (str_contains($status, 'DELIVERED') && (str_contains($status, 'RTO') || str_contains($status, 'RETURN')) && ! str_contains($status, 'CONSIGNEE'));
    }

    /**
     * Determine if a raw status explicitly represents delivery to the consignee/customer.
     */
    public static function isConsigneeDeliveryStatus(?string $rawStatus): bool
    {
        if (empty($rawStatus)) {
            return false;
        }

        $status = strtoupper(trim($rawStatus));
        if (
            str_contains($status, 'UNDELIVERED') ||
            str_contains($status, 'NOT DELIVERED') ||
            str_contains($status, 'OUT FOR DELIVERY') ||
            str_contains($status, 'OFD') ||
            str_contains($status, 'DELIVERED TO ORIGIN') ||
            str_contains($status, 'DELIVERED TO SHIPPER') ||
            str_contains($status, 'RTO') ||
            str_contains($status, 'RETURN')
        ) {
            return false;
        }

        return str_contains($status, 'DELIVERED TO CONSIGNEE')
            || str_contains($status, 'CODE VERIFIED DELIVERY');
    }

    /**
     * Determine if a scan represents an explicit reattempt or active forward delivery after an earlier refusal.
     */
    public static function isReattemptOrForwardDeliveryStatus(?string $rawStatus): bool
    {
        if (empty($rawStatus)) {
            return false;
        }

        $status = strtoupper(trim($rawStatus));
        if (self::isRtoStatus($status) || str_contains($status, 'RTO') || str_contains($status, 'RETURN')) {
            return false;
        }

        return str_contains($status, 'REATTEMPT')
            || str_contains($status, 'RE-ATTEMPT')
            || str_contains($status, 'OUT FOR DELIVERY')
            || str_contains($status, 'OFD')
            || str_contains($status, 'WITH COURIER FOR DELIVERY')
            || str_contains($status, 'CALL PLACED TO CONSIGNEE')
            || self::isConsigneeDeliveryStatus($status);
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

        // 0. Explicit error, not-found, or invalid statuses
        if (
            str_contains($status, 'NOT FOUND') ||
            str_contains($status, 'NO RECORD') ||
            str_contains($status, 'INVALID') ||
            str_contains($status, 'ERROR') ||
            str_contains($status, 'MISMATCH') ||
            str_contains($status, 'NO DATA') ||
            str_contains($status, 'UNAVAILABLE') ||
            str_contains($status, 'UNKNOWN') ||
            str_contains($status, 'FAILED')
        ) {
            return self::UNKNOWN;
        }

        // 1. Terminal Returned / RTO (Checked before Delivered so "RTO DELIVERED" / "RETURN DELIVERED" is not classified as customer delivery)
        if (self::isRtoStatus($status)) {
            return self::RETURNED;
        }

        // 2. Terminal Delivered (to customer)
        if (str_contains($status, 'DELIVERED') && ! str_contains($status, 'UNDELIVERED')) {
            return self::DELIVERED;
        }

        // 3. Terminal Cancelled
        if (str_contains($status, 'CANCEL')) {
            return self::CANCELLED;
        }

        // 4. Out For Delivery
        if (
            str_contains($status, 'OUT FOR DELIVERY') ||
            str_contains($status, 'OFD') ||
            str_contains($status, 'WITH COURIER FOR DELIVERY') ||
            str_contains($status, 'CALL PLACED TO CONSIGNEE')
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
            str_contains($status, 'ADDRESS ISSUE')
        ) {
            return self::DELIVERY_ATTEMPTED;
        }

        if (str_contains($status, 'UNDELIVERED') || str_contains($status, 'NOT DELIVERED')) {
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

        // Shipmozo-specific: "Shipment not ready for pickup" is NOT picked up
        if ($courier && stripos($courier, 'mozo') !== false) {
            if (
                str_contains($status, 'NOT READY') ||
                str_contains($status, 'PICKUP RESCHEDULED') ||
                str_contains($status, 'PICKUP CANCELLED') ||
                str_contains($status, 'PICKUP EXCEPTION')
            ) {
                return self::DELAYED;
            }
        }

        // 7. Picked Up / Manifested / Booked
        if (
            str_contains($status, 'PICKED UP') ||
            str_contains($status, 'PICKUP') ||
            str_contains($status, 'MANIFEST') ||
            str_contains($status, 'BOOKED') ||
            str_contains($status, 'ORDER CONFIRMED') ||
            str_contains($status, 'READY FOR DISPATCH')
        ) {
            return self::PICKED_UP;
        }

        // 8. Hub scans
        if (
            str_contains($status, 'AT HUB') ||
            str_contains($status, 'HUB') ||
            str_contains($status, 'INSCAN') ||
            str_contains($status, 'OUTSCAN') ||
            str_contains($status, 'REACHED') ||
            str_contains($status, 'ARRIVED') ||
            str_contains($status, 'DEPARTED') ||
            str_contains($status, 'FACILITY') ||
            str_contains($status, 'BRANCH') ||
            str_contains($status, 'SORTING') ||
            str_contains($status, 'CENTER') ||
            str_contains($status, 'RECIEVED') ||
            str_contains($status, 'RECEIVED')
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
