<?php

declare(strict_types=1);

namespace App\Services\Contracts;

use App\Models\Order;
use Illuminate\Support\Collection;

interface DocumentServiceInterface
{
    public function generateLabel(Order $order, ?string $pdfContent = null): string;

    public function generateInvoice(Order $order): string;

    /**
     * Generate shipping labels for multiple orders.
     * Returns array of ['order_id', 'order_number', 'label_number', 'status', 'message']
     */
    public function bulkGenerateLabels(array $orderIds): array;

    /**
     * Create a shipment record for multiple orders (sets shipment_status → shipped).
     * Returns array of ['order_id', 'order_number', 'status', 'message']
     */
    public function bulkCreateShipment(array $orderIds): array;
}

