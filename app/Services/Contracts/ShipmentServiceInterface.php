<?php

declare(strict_types=1);

namespace App\Services\Contracts;

use App\Models\Order;

interface ShipmentServiceInterface
{
    public function updateStatus(Order $order, string $status, ?string $notes = null): Order;

    public function syncTrackingStatus(Order $order): ?string;
}
