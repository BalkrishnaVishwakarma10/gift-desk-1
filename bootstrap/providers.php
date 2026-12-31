<?php

use App\Modules\Rentals\RentalsServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\RepositoryServiceProvider;

return [
    AppServiceProvider::class,
    RepositoryServiceProvider::class,
    RentalsServiceProvider::class,
];
