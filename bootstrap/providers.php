<?php

use App\Providers\AiServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\PolicyServiceProvider;
use App\Providers\RepositoryServiceProvider;
use App\Providers\UserRepositoryProvider;

return [
    AiServiceProvider::class,
    AppServiceProvider::class,
    PolicyServiceProvider::class,
    RepositoryServiceProvider::class,
    UserRepositoryProvider::class,
];
