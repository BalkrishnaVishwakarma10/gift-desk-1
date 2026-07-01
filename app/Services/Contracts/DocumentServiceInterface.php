<?php

declare(strict_types=1);

namespace App\Services\Contracts;

use App\Models\Order;

interface DocumentServiceInterface
{
    public function generateLabel(Order $order): string;

    public function generateInvoice(Order $order): string;
}

