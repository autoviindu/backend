<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Repositories\CarRepository;
use App\Services\CarService;
use App\Models\NewCars;

class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Register repositories
        $this->app->bind(CarRepository::class, function ($app) {
            return new CarRepository(new NewCars());
        });

        // Register services
        $this->app->bind(CarService::class, function ($app) {
            return new CarService($app->make(CarRepository::class));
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