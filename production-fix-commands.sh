#!/bin/bash

# Production Server Fix Commands for Login Issue
# Run these commands on your production server

echo "=== Fixing Login Issues on Production Server ==="

# 1. Clear all caches
echo "1. Clearing all caches..."
php artisan optimize:clear

# 2. Generate JWT secret if not exists
echo "2. Generating JWT secret..."
php artisan jwt:secret --force

# 3. Clear config cache specifically
echo "3. Clearing config cache..."
php artisan config:clear
php artisan config:cache

# 4. Clear route cache
echo "4. Clearing route cache..."
php artisan route:clear
php artisan route:cache

# 5. Clear view cache
echo "5. Clearing view cache..."
php artisan view:clear

# 6. Restart queue workers if using queues
echo "6. Restarting queue workers..."
php artisan queue:restart

# 7. Check database connection
echo "7. Testing database connection..."
php artisan migrate:status

# 8. Test JWT configuration
echo "8. Testing JWT configuration..."
php artisan tinker --execute="
try {
    \$token = JWTAuth::attempt(['email' => 'test@test.com', 'password' => 'wrong']);
    echo 'JWT configuration is working' . PHP_EOL;
} catch (Exception \$e) {
    echo 'JWT Error: ' . \$e->getMessage() . PHP_EOL;
}
"

echo "=== Fix commands completed ==="
echo "Now test your login endpoint: https://devapi.autoviindu.com/api/v1/login"