<?php

use App\Providers\AppServiceProvider;
use Illuminate\Auth\AuthServiceProvider;
use Illuminate\Hashing\HashServiceProvider;

return [
    AppServiceProvider::class,
    HashServiceProvider::class,
    AuthServiceProvider::class,
];
