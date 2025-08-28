#!/bin/bash

echo "🚀 Deploying Email Verification System..."

# Run migrations
php artisan migrate --force

# Clear and cache configs
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Restart queue workers if using queues
# php artisan queue:restart

echo "✅ Email verification system deployed successfully!"
echo "📧 Rate limits: 2 minutes between emails, 3 attempts per hour per IP"