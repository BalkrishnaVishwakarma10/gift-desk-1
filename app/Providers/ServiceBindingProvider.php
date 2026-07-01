<?php

declare(strict_types=1);

namespace App\Providers;

use App\Services\Contracts\DocumentServiceInterface;
use App\Services\Contracts\PackagingServiceInterface;
use App\Services\Documents\DocumentService;
use App\Services\Packaging\PackagingService;
use Illuminate\Support\ServiceProvider;

final class ServiceBindingProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PackagingServiceInterface::class, PackagingService::class);
        $this->app->bind(DocumentServiceInterface::class, DocumentService::class);
    }
}

