#!/bin/bash

echo "=== Deploying Redis Cache Configuration ==="

# 0. Check Redis PHP extension
echo "0. Checking Redis PHP extension..."
php -m | grep -i redis
if [ $? -ne 0 ]; then
    echo "Redis PHP extension not found. Please install it first:"
    echo "For Ubuntu/Debian: sudo apt-get install php-redis"
    echo "For CentOS/RHEL: sudo yum install php-redis"
    echo "For shared hosting: Contact your hosting provider"
    echo "Falling back to database cache..."
    export CACHE_STORE=database
else
    echo "Redis PHP extension found!"
    export CACHE_STORE=redis
fi

# 1. Update environment variables
echo "1. Updating .env with cache configuration..."
echo "CACHE_STORE=$CACHE_STORE" >> .env
echo "CACHE_PREFIX=autoviindu_cache" >> .env

if [ "$CACHE_STORE" = "redis" ]; then
    echo "REDIS_HOST=127.0.0.1" >> .env
    echo "REDIS_PASSWORD=7bzriqFoS9GIj23V2no" >> .env
    echo "REDIS_PORT=34571" >> .env
    echo "REDIS_DB=0" >> .env
    echo "SESSION_DRIVER=redis" >> .env
    echo "QUEUE_CONNECTION=redis" >> .env
else
    echo "SESSION_DRIVER=database" >> .env
    echo "QUEUE_CONNECTION=database" >> .env
fi

# 2. Clear all caches
echo "2. Clearing all caches..."
php artisan optimize:clear

# 3. Cache configuration
echo "3. Caching configuration..."
php artisan config:cache

# 4. Test cache connection
echo "4. Testing cache connection..."
if [ "$CACHE_STORE" = "redis" ]; then
    php artisan tinker --execute="
    try {
        \$redis = Redis::connection();
        \$redis->ping();
        echo 'Redis connection successful!' . PHP_EOL;
    } catch (Exception \$e) {
        echo 'Redis connection failed: ' . \$e->getMessage() . PHP_EOL;
    }
    "
else
    echo "Using database cache - no Redis connection needed"
fi

# 5. Warm up cache
echo "5. Warming up cache..."
php artisan cache:warmup

# 6. Show cache status
echo "6. Cache status:"
if [ "$CACHE_STORE" = "redis" ]; then
    php artisan tinker --execute="
    try {
        \$keys = Redis::keys('*');
        echo 'Total cached keys: ' . count(\$keys) . PHP_EOL;
        foreach(array_slice(\$keys, 0, 10) as \$key) {
            echo '- ' . \$key . PHP_EOL;
        }
    } catch (Exception \$e) {
        echo 'Could not get Redis keys: ' . \$e->getMessage() . PHP_EOL;
    }
    "
else
    echo "Database cache is active - cache keys stored in database"
fi

echo "=== Redis Cache Deployment Complete ==="