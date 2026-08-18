<?php

declare(strict_types=1);

namespace App\Providers;

use App\Services\Contracts\DocumentServiceInterface;
use App\Services\Contracts\ShipmentServiceInterface;
use App\Services\Documents\DocumentService;
use App\Services\Shipment\ShipmentService;
use Illuminate\Support\ServiceProvider;

final class ServiceBindingProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ShipmentServiceInterface::class, ShipmentService::class);
        $this->app->bind(DocumentServiceInterface::class, DocumentService::class);
    }
}

