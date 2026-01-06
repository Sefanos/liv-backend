<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Services\Query\FilterManager;
use App\Services\Query\QueryBuilder as CustomQueryBuilder;

class CrudServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->singleton(FilterManager::class, function ($app) {
            return new FilterManager();
        });

        $this->app->singleton(CustomQueryBuilder::class, function ($app) {
            return new CustomQueryBuilder($app->make(FilterManager::class));
        });
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Intentionally left blank for now. Hook singletons can be registered here.
    }
}
