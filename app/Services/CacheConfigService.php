<?php

namespace App\Services;

class CacheConfigService
{
    /**
     * Cache durations in seconds
     */
    const CACHE_DURATIONS = [
        // Car data - frequently updated by admin
        'cars_list' => 120,        // 2 minutes
        'cars_details' => 300,     // 5 minutes
        'cars_popularity' => 120,  // 2 minutes
        'cars_latest' => 120,      // 2 minutes
        'cars_featured' => 300,    // 5 minutes
        
        // Used cars - less frequently updated
        'used_cars_list' => 300,   // 5 minutes
        'used_cars_details' => 600, // 10 minutes
        'used_cars_featured' => 600, // 10 minutes
        
        // Reference data - rarely updated
        'brands' => 3600,          // 1 hour
        'body_types' => 3600,      // 1 hour
        'fuel_types' => 3600,      // 1 hour
        'years' => 3600,           // 1 hour
        
        // Filter options - moderate update frequency
        'filter_options' => 600,   // 10 minutes
        'car_models' => 1800,      // 30 minutes
        
        // Blog content - moderate update frequency
        'blogs_list' => 900,       // 15 minutes
        'blog_details' => 1800,    // 30 minutes
        'blog_categories' => 3600, // 1 hour
        
        // Hero sections - rarely updated
        'hero_sections' => 3600,   // 1 hour
        
        // User-specific data - short cache
        'user_profile' => 300,     // 5 minutes
        'user_favorites' => 600,   // 10 minutes
        
        // Statistics - moderate frequency
        'stats_dashboard' => 900,  // 15 minutes
        'stats_public' => 1800,    // 30 minutes
    ];

    /**
     * Get cache duration for a specific key type
     */
    public static function getDuration(string $key): int
    {
        return self::CACHE_DURATIONS[$key] ?? 300; // Default 5 minutes
    }

    /**
     * Get cache key with version for busting
     */
    public static function getVersionedKey(string $baseKey, int $version = 1): string
    {
        return "{$baseKey}_v{$version}";
    }

    /**
     * Generate cache headers for HTTP responses
     */
    public static function getResponseHeaders(string $cacheType): array
    {
        $duration = self::getDuration($cacheType);
        $isDev = config('app.env') === 'local';
        
        if ($isDev && !request()->has('test_cache')) {
            return [
                'Cache-Control' => 'no-cache, no-store, must-revalidate',
                'Pragma' => 'no-cache',
                'Expires' => '0',
            ];
        }

        // Different cache strategies based on data type
        switch ($cacheType) {
            case 'cars_list':
            case 'cars_details':
            case 'used_cars_list':
                // Car data - short cache with stale-while-revalidate
                return [
                    'Cache-Control' => "public, max-age={$duration}, s-maxage={$duration}, stale-while-revalidate=" . ($duration * 2),
                    'Expires' => gmdate('D, d M Y H:i:s T', time() + $duration),
                ];
                
            case 'brands':
            case 'body_types':
            case 'hero_sections':
                // Reference data - long cache
                return [
                    'Cache-Control' => "public, max-age={$duration}, s-maxage={$duration}, immutable",
                    'Expires' => gmdate('D, d M Y H:i:s T', time() + $duration),
                ];
                
            case 'user_profile':
            case 'user_favorites':
                // User data - private cache only
                return [
                    'Cache-Control' => "private, max-age={$duration}",
                    'Expires' => gmdate('D, d M Y H:i:s T', time() + $duration),
                ];
                
            default:
                // Default caching strategy
                return [
                    'Cache-Control' => "public, max-age={$duration}, s-maxage={$duration}",
                    'Expires' => gmdate('D, d M Y H:i:s T', time() + $duration),
                ];
        }
    }

    /**
     * Check if cache should be bypassed (for admin users or development)
     */
    public static function shouldBypassCache(): bool
    {
        // Bypass cache in development (unless explicitly testing cache headers)
        if (config('app.env') === 'local' && !request()->has('test_cache')) {
            return true;
        }

        // Bypass cache for admin users (if authenticated)
        if (auth()->check() && auth()->user()->hasRole(['admin', 'super-admin'])) {
            return true;
        }

        // Bypass cache if cache busting parameter is present
        if (request()->has('_nocache') || request()->has('_t')) {
            return true;
        }

        return false;
    }

    /**
     * Get cache key with request parameters for API endpoints
     */
    public static function getApiCacheKey(string $endpoint, array $params = []): string
    {
        // Remove cache busting parameters
        $cleanParams = array_filter($params, function($key) {
            return !in_array($key, ['_t', '_nocache', 'timestamp']);
        }, ARRAY_FILTER_USE_KEY);

        ksort($cleanParams);
        $paramString = http_build_query($cleanParams);
        
        return $endpoint . ($paramString ? '_' . md5($paramString) : '');
    }
}