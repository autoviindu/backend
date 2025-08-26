<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\CacheService;

class WarmupCache extends Command
{
    protected $signature = 'cache:warmup';
    protected $description = 'Warm up Redis cache with frequently accessed data';

    protected $cacheService;

    public function __construct(CacheService $cacheService)
    {
        parent::__construct();
        $this->cacheService = $cacheService;
    }

    public function handle()
    {
        $this->info('Starting cache warmup...');
        
        $this->info('Warming up brands cache...');
        $this->cacheService->getBrands();
        $this->cacheService->getBrandsWithCarCounts();
        
        $this->info('Warming up home page data...');
        $this->cacheService->getHomePageData();
        
        $this->info('Warming up filter options...');
        $this->cacheService->getFilterOptions();
        $this->cacheService->getUsedCarFilters();
        
        $this->info('Warming up blog data...');
        $this->cacheService->getPopularBlogs();
        $this->cacheService->getCategories();
        
        $this->info('Cache warmup completed successfully!');
        
        return 0;
    }
}
