<?php

declare(strict_types=1);

namespace App\Modules\Rentals;

use App\Modules\Rentals\Http\Middleware\EnsureOfficeAccess;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;

final class RentalsServiceProvider extends ServiceProvider
{
    public function boot(Router $router): void
    {
        $router->aliasMiddleware('office', EnsureOfficeAccess::class);

        $this->loadMigrationsFrom(__DIR__.'/Database/Migrations');
        $this->loadViewsFrom(__DIR__.'/Resources/Views', 'rentals');

        if (file_exists(__DIR__.'/Routes/web.php')) {
            $this->loadRoutesFrom(__DIR__.'/Routes/web.php');
        }
    }
}
