<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Redis Cache Configuration for Auto Viindu
    |--------------------------------------------------------------------------
    |
    | Optimized Redis configuration for shared hosting with 128MB memory limit
    |
    */

    'cache_prefixes' => [
        'brands' => 'av:brands:',
        'cars' => 'av:cars:',
        'blogs' => 'av:blogs:',
        'filters' => 'av:filters:',
        'home' => 'av:home:',
        'users' => 'av:users:',
        'sessions' => 'av:sessions:',
    ],

    'ttl_settings' => [
        // Static data (rarely changes)
        'brands' => 86400, // 24 hours
        'categories' => 86400, // 24 hours
        
        // Dynamic data (changes frequently)
        'cars' => 43200, // 12 hours
        'blogs' => 21600, // 6 hours
        'home_data' => 10800, // 3 hours
        
        // Filter data (moderate changes)
        'filters' => 86400, // 24 hours
        
        // User sessions
        'sessions' => 7200, // 2 hours
        
        // API responses
        'api_responses' => 1800, // 30 minutes
    ],

    'memory_optimization' => [
        // Use compression for large data
        'compress_large_values' => true,
        'compression_threshold' => 1024, // 1KB
        
        // Limit value sizes
        'max_value_size' => 1048576, // 1MB
        
        // Use efficient serialization
        'serializer' => 'php', // or 'igbinary' if available
    ],

    'cleanup_settings' => [
        // Auto cleanup old cache keys
        'enable_auto_cleanup' => true,
        'cleanup_interval' => 3600, // 1 hour
        'max_memory_usage' => 0.8, // 80% of available memory
    ],
];