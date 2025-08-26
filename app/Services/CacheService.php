<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use App\Models\Brand;
use App\Models\NewCars;
use App\Models\Blog;
use App\Models\Category;
use App\Models\UsedCars;
use Illuminate\Support\Facades\DB;

class CacheService
{
    // Cache durations in minutes
    const BRANDS_CACHE_TTL = 1440; // 24 hours
    const CARS_CACHE_TTL = 720; // 12 hours
    const BLOGS_CACHE_TTL = 360; // 6 hours
    const FILTERS_CACHE_TTL = 1440; // 24 hours
    const HOME_DATA_CACHE_TTL = 180; // 3 hours

    public function getBrands()
    {
        return Cache::remember('brands:all', self::BRANDS_CACHE_TTL, function () {
            return Brand::where('status', 'active')->orderBy('name')->get();
        });
    }

    public function getBrandsWithCarCounts()
    {
        return Cache::remember('brands:with_car_counts', self::BRANDS_CACHE_TTL, function () {
            return Brand::withCount('cars')->where('status', 'active')->orderBy('name')->get();
        });
    }

    public function getHomePageData()
    {
        return Cache::remember('home:page_data', self::HOME_DATA_CACHE_TTL, function () {
            return [
                'featured_cars' => NewCars::where('is_featured', true)->limit(8)->get(),
                'latest_cars' => NewCars::latest()->limit(6)->get(),
                'popular_brands' => Brand::withCount('cars')->orderBy('cars_count', 'desc')->limit(10)->get(),
                'latest_blogs' => Blog::where('status', 'published')->latest()->limit(4)->get(),
            ];
        });
    }

    public function getFilterOptions()
    {
        return Cache::remember('filters:options', self::FILTERS_CACHE_TTL, function () {
            return [
                'brands' => Brand::where('is_active', true)->pluck('name', 'id'),
                'car_types' => NewCars::distinct()->pluck('car_type')->filter(),
                'years' => NewCars::distinct()->pluck('manufacture_year')->sort()->values(),
                'price_ranges' => [
                    ['min' => 0, 'max' => 1000000, 'label' => 'Under 10 Lakh'],
                    ['min' => 1000000, 'max' => 2000000, 'label' => '10-20 Lakh'],
                    ['min' => 2000000, 'max' => 5000000, 'label' => '20-50 Lakh'],
                    ['min' => 5000000, 'max' => null, 'label' => 'Above 50 Lakh'],
                ]
            ];
        });
    }

    public function getUsedCarFilters()
    {
        return Cache::remember('used_cars:filters', self::FILTERS_CACHE_TTL, function () {
            return [
                'brands' => UsedCars::join('brands', 'used_cars.brand_id', '=', 'brands.id')
                    ->distinct()->pluck('brands.name', 'brands.id'),
                'years' => UsedCars::distinct()->pluck('manufacture_year')->sort()->values(),
                'fuel_types' => UsedCars::distinct()->pluck('fuel_type')->filter(),
                'transmissions' => UsedCars::distinct()->pluck('transmission')->filter(),
                'seller_types' => UsedCars::distinct()->pluck('seller_type')->filter(),
            ];
        });
    }

    public function getPopularBlogs()
    {
        return Cache::remember('blogs:popular', self::BLOGS_CACHE_TTL, function () {
            return Blog::where('status', 'published')
                ->orderBy('views_count', 'desc')
                ->limit(5)
                ->get();
        });
    }

    public function getCategories()
    {
        return Cache::remember('categories:all', self::FILTERS_CACHE_TTL, function () {
            return Category::where('status', 'active')->orderBy('order')->get();
        });
    }

    // Clear specific cache keys
    public function clearBrandsCache()
    {
        Cache::forget('brands:all');
        Cache::forget('brands:with_car_counts');
    }

    public function clearCarsCache()
    {
        Cache::forget('home:page_data');
        Cache::forget('filters:options');
    }

    public function clearBlogsCache()
    {
        Cache::forget('blogs:popular');
        Cache::forget('home:page_data');
    }

    public function clearUsedCarsCache()
    {
        Cache::forget('used_cars:filters');
    }

    // Clear all application cache
    public function clearAllCache()
    {
        Cache::flush();
    }
}