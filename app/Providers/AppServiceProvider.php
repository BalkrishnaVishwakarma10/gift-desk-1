<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\Repositories\ProjectRepositoryInterface;
use App\Contracts\Repositories\OrderRepositoryInterface;
use App\Repositories\Eloquent\ProjectRepository;
use App\Repositories\Eloquent\OrderRepository;
use App\Services\Contracts\ProjectServiceInterface;
use App\Services\Contracts\OrderServiceInterface;
use App\Services\Contracts\PackagingServiceInterface;
use App\Services\Contracts\DocumentServiceInterface;
use App\Services\Contracts\DashboardServiceInterface;
use App\Services\Contracts\ActivityLogServiceInterface;
use App\Services\Contracts\AuthServiceInterface;
use App\Services\Project\ProjectService;
use App\Services\Orders\OrderService;
use App\Services\Packaging\PackagingService;
use App\Services\Documents\DocumentService;
use App\Services\Dashboard\DashboardService;
use App\Services\ActivityLogs\ActivityLogService;
use App\Services\Auth\AuthService;
use App\Services\Contracts\ManifestServiceInterface;
use App\Services\Manifest\ManifestService;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ProjectRepositoryInterface::class, ProjectRepository::class);
        $this->app->bind(ProjectServiceInterface::class, ProjectService::class);
        $this->app->bind(OrderRepositoryInterface::class, OrderRepository::class);
        $this->app->bind(OrderServiceInterface::class, OrderService::class);
        $this->app->bind(PackagingServiceInterface::class, PackagingService::class);
        $this->app->bind(DocumentServiceInterface::class, DocumentService::class);
        $this->app->bind(DashboardServiceInterface::class, DashboardService::class);
        $this->app->bind(ActivityLogServiceInterface::class, ActivityLogService::class);
        $this->app->bind(AuthServiceInterface::class, AuthService::class);
        $this->app->bind(ManifestServiceInterface::class, ManifestService::class);
    }
}
