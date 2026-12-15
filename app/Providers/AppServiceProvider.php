<?php

namespace App\Providers;

use App\Modules\Identity\Models\User;
use App\Support\Authorizer;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Authorizer::class, function ($app) {
            return new Authorizer;
        });
    }

    public function boot(): void
    {
        Gate::before(function (User $user, string $ability) {
            return app(Authorizer::class)->can($user, $ability);
        });
    }
}
