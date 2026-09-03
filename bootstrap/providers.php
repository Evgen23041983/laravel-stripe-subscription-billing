<?php

use App\Providers\AppServiceProvider;
use App\Providers\RepositoryServiceProvider;
use App\Providers\RouteServiceProvider;
use App\Providers\ServiceServiceProvider;

return [
    AppServiceProvider::class,
    RepositoryServiceProvider::class,
    ServiceServiceProvider::class,
    RouteServiceProvider::class,
];
