<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Services\UsedCar\UsedCarService;
use App\Services\UsedCar\Filters\UsedCarFilterService;
use App\Services\UsedCar\UsedCarTransformerService;
use App\Services\UsedCar\Pricing\PricingAnalysisService;
use App\Repositories\UsedCarRepository;

class UsedCarServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Register Repository
        $this->app->singleton(UsedCarRepository::class, function ($app) {
            return new UsedCarRepository($app->make(\App\Models\UsedCars::class));
        });

        // Register Filter Service
        $this->app->singleton(UsedCarFilterService::class, function ($app) {
            return new UsedCarFilterService();
        });

        // Register Transformer Service
        $this->app->singleton(UsedCarTransformerService::class, function ($app) {
            return new UsedCarTransformerService();
        });

        // Register Pricing Analysis Service
        $this->app->singleton(PricingAnalysisService::class, function ($app) {
            return new PricingAnalysisService($app->make(UsedCarRepository::class));
        });

        // Register Main Used Car Service
        $this->app->singleton(UsedCarService::class, function ($app) {
            return new UsedCarService(
                $app->make(UsedCarRepository::class),
                $app->make(UsedCarFilterService::class),
                $app->make(PricingAnalysisService::class),
                $app->make(UsedCarTransformerService::class)
            );
        });
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}