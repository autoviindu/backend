#!/bin/bash

echo "=== Deploying Redis Cache Configuration ==="

# 1. Update environment variables
echo "1. Updating .env with Redis configuration..."
echo "CACHE_STORE=redis" >> .env
echo "CACHE_PREFIX=autoviindu_cache" >> .env
echo "REDIS_HOST=127.0.0.1" >> .env
echo "REDIS_PASSWORD=7bzriqFoS9GIj23V2no" >> .env
echo "REDIS_PORT=34571" >> .env
echo "REDIS_DB=0" >> .env
echo "SESSION_DRIVER=redis" >> .env
echo "QUEUE_CONNECTION=redis" >> .env

# 2. Clear all caches
echo "2. Clearing all caches..."
php artisan optimize:clear

# 3. Cache configuration
echo "3. Caching configuration..."
php artisan config:cache

# 4. Test Redis connection
echo "4. Testing Redis connection..."
php artisan tinker --execute="
try {
    \$redis = Redis::connection();
    \$redis->ping();
    echo 'Redis connection successful!' . PHP_EOL;
    echo 'Redis info: ' . \$redis->info('memory')['used_memory_human'] . PHP_EOL;
} catch (Exception \$e) {
    echo 'Redis connection failed: ' . \$e->getMessage() . PHP_EOL;
}
"

# 5. Warm up cache
echo "5. Warming up cache..."
php artisan cache:warmup

# 6. Show cache status
echo "6. Cache status:"
php artisan tinker --execute="
\$keys = Redis::keys('*');
echo 'Total cached keys: ' . count(\$keys) . PHP_EOL;
foreach(array_slice(\$keys, 0, 10) as \$key) {
    echo '- ' . \$key . PHP_EOL;
}
"

echo "=== Redis Cache Deployment Complete ==="