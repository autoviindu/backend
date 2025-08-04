<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Register repositories
        $this->app->bind(
            \App\Contracts\RepositoryInterface::class,
            \App\Repositories\BaseRepository::class
        );

        // Bind specific repositories to their implementations
        $this->app->bind(\App\Repositories\CarRepository::class, function ($app) {
            return new \App\Repositories\CarRepository(new \App\Models\Car());
        });

        $this->app->bind(\App\Repositories\HeroSectionRepository::class, function ($app) {
            return new \App\Repositories\HeroSectionRepository(new \App\Models\HeroSection());
        });

        // Bind services
        $this->app->bind(\App\Services\CarService::class, function ($app) {
            return new \App\Services\CarService($app->make(\App\Repositories\CarRepository::class));
        });

        $this->app->bind(\App\Services\HeroSectionService::class, function ($app) {
            return new \App\Services\HeroSectionService($app->make(\App\Repositories\HeroSectionRepository::class));
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
