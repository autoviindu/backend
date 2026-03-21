# Environment Configuration

## 📝 Overview

This document details all environment variables used in the Siddhii Vehicles application.

---

## 🔧 Core Application Settings

### Application Configuration

```env
# Application Identity
APP_NAME="Siddhii Vehicles"
APP_ENV=local                    # local, staging, production
APP_KEY=base64:...              # Generated via php artisan key:generate
APP_DEBUG=true                  # false in production
APP_URL=http://localhost:8000   # Your application URL

# Localization
APP_LOCALE=en
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=en_US

# Maintenance Mode
APP_MAINTENANCE_DRIVER=file
```

**Environment Values:**
- `local` - Development environment
- `staging` - Pre-production testing
- `production` - Live production environment

---

## 🗄️ Database Configuration

### MariaDB/MySQL

```env
DB_CONNECTION=mariadb
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=siddhii_vehicles
DB_USERNAME=root
DB_PASSWORD=your_secure_password
```

### Connection Pool Settings

```env
DB_POOL_MIN=2
DB_POOL_MAX=10
```

---

## 🔐 JWT Authentication

### JWT Configuration

```env
# JWT Secret (Generate with: php artisan jwt:secret)
JWT_SECRET=your_generated_secret_key

# Token Lifetime (minutes)
JWT_TTL=60                      # Access token: 1 hour
JWT_REFRESH_TTL=20160          # Refresh token: 14 days

# Algorithm
JWT_ALGO=HS256

# Blacklist Settings
JWT_BLACKLIST_ENABLED=true
JWT_BLACKLIST_GRACE_PERIOD=30
```

**Token Lifetimes:**
- `JWT_TTL`: Access token expiration (default: 60 minutes)
- `JWT_REFRESH_TTL`: Refresh token expiration (default: 14 days)

---

## 📧 Email Configuration

### SMTP Settings

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.mailtrap.io      # Development
MAIL_PORT=2525
MAIL_USERNAME=your_username
MAIL_PASSWORD=your_password
MAIL_ENCRYPTION=tls             # tls or ssl
MAIL_FROM_ADDRESS="noreply@siddhiivehicles.com"
MAIL_FROM_NAME="${APP_NAME}"
```

### Production Email Providers

**AWS SES:**
```env
MAIL_MAILER=ses
AWS_ACCESS_KEY_ID=your_key
AWS_SECRET_ACCESS_KEY=your_secret
AWS_DEFAULT_REGION=us-east-1
```

**SendGrid:**
```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.sendgrid.net
MAIL_PORT=587
MAIL_USERNAME=apikey
MAIL_PASSWORD=your_sendgrid_api_key
```

---

## 💾 Cache Configuration

### Cache Driver

```env
CACHE_STORE=redis              # file, database, redis, memcached
CACHE_PREFIX=siddhii_
```

### Redis Configuration

```env
REDIS_CLIENT=phpredis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
REDIS_DB=0                     # Database index
REDIS_CACHE_DB=1              # Separate DB for cache
```

---

## 📁 Session Configuration

```env
SESSION_DRIVER=database         # file, cookie, database, redis
SESSION_LIFETIME=120           # Minutes
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=null
SESSION_SECURE_COOKIE=false    # true in production with HTTPS
SESSION_SAME_SITE=lax         # lax, strict, none
```

---

## 📤 Queue Configuration

```env
QUEUE_CONNECTION=database       # sync, database, redis, sqs
```

### Redis Queue

```env
QUEUE_CONNECTION=redis
REDIS_QUEUE=default
```

### AWS SQS Queue

```env
QUEUE_CONNECTION=sqs
AWS_ACCESS_KEY_ID=your_key
AWS_SECRET_ACCESS_KEY=your_secret
AWS_DEFAULT_REGION=us-east-1
AWS_SQS_PREFIX=https://sqs.us-east-1.amazonaws.com/your-account-id
AWS_SQS_QUEUE=siddhii-queue
```

---

## 📂 File Storage Configuration

```env
FILESYSTEM_DISK=local          # local, public, s3

# AWS S3 Configuration
AWS_ACCESS_KEY_ID=your_key
AWS_SECRET_ACCESS_KEY=your_secret
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=siddhii-vehicles
AWS_USE_PATH_STYLE_ENDPOINT=false
```

### Storage Paths

```env
# Public storage URL
ASSET_URL=http://localhost:8000/storage
```

---

## 🔒 Security Configuration

### Password Hashing

```env
BCRYPT_ROUNDS=12               # Higher = more secure, slower
```

### 2FA Configuration

```env
# Google 2FA
GOOGLE2FA_ENABLED=true
```

---

## 📊 Logging Configuration

```env
LOG_CHANNEL=stack              # single, daily, slack, syslog, errorlog
LOG_STACK=single,daily
LOG_DEPRECATIONS_CHANNEL=null
LOG_LEVEL=debug                # debug, info, notice, warning, error, critical, alert, emergency
```

### Production Logging

```env
LOG_CHANNEL=daily
LOG_LEVEL=warning
LOG_DAILY_DAYS=14
```

---

## 🌐 CORS Configuration

```env
# Allowed origins (comma-separated)
CORS_ALLOWED_ORIGINS=http://localhost:3000,https://siddhiivehicles.com

# Allowed methods
CORS_ALLOWED_METHODS=GET,POST,PUT,DELETE,OPTIONS

# Allowed headers
CORS_ALLOWED_HEADERS=Content-Type,Authorization,X-Requested-With
```

---

## 🚀 Performance Configuration

### PHP Settings

```env
PHP_CLI_SERVER_WORKERS=4
```

### Optimization

```env
# Enable in production
OPTIMIZE_AUTOLOADER=true
CACHE_CONFIG=true
CACHE_ROUTES=true
CACHE_VIEWS=true
```

---

## 🔔 Broadcasting Configuration

```env
BROADCAST_CONNECTION=log       # pusher, redis, log, null
```

### Pusher Configuration

```env
BROADCAST_CONNECTION=pusher
PUSHER_APP_ID=your_app_id
PUSHER_APP_KEY=your_app_key
PUSHER_APP_SECRET=your_app_secret
PUSHER_APP_CLUSTER=mt1
```

---

## 🧪 Testing Configuration

### Test Environment

Create `.env.testing`:

```env
APP_ENV=testing
APP_DEBUG=true
DB_CONNECTION=sqlite
DB_DATABASE=:memory:
CACHE_DRIVER=array
SESSION_DRIVER=array
QUEUE_CONNECTION=sync
MAIL_MAILER=array
```

---

## 🌍 Environment-Specific Configurations

### Development (.env.local)

```env
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_CONNECTION=mariadb
DB_HOST=127.0.0.1

CACHE_STORE=file
QUEUE_CONNECTION=sync
MAIL_MAILER=log

LOG_LEVEL=debug
```

### Staging (.env.staging)

```env
APP_ENV=staging
APP_DEBUG=true
APP_URL=https://staging.siddhiivehicles.com

DB_CONNECTION=mariadb
DB_HOST=staging-db.internal

CACHE_STORE=redis
QUEUE_CONNECTION=redis
MAIL_MAILER=smtp

LOG_LEVEL=info
```

### Production (.env.production)

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://api.siddhiivehicles.com

DB_CONNECTION=mariadb
DB_HOST=production-db.internal

CACHE_STORE=redis
QUEUE_CONNECTION=redis
MAIL_MAILER=ses

LOG_LEVEL=warning
SESSION_SECURE_COOKIE=true

# Performance
OPTIMIZE_AUTOLOADER=true
```

---

## 🔐 Security Best Practices

### 1. Never Commit .env Files

```bash
# .gitignore should include:
.env
.env.local
.env.staging
.env.production
```

### 2. Use Strong Secrets

```bash
# Generate strong keys
php artisan key:generate
php artisan jwt:secret
openssl rand -base64 32
```

### 3. Rotate Secrets Regularly

- Change JWT_SECRET every 90 days
- Rotate database passwords quarterly
- Update API keys when team members leave

### 4. Environment Variable Validation

Create `app/Providers/EnvironmentServiceProvider.php`:

```php
public function boot()
{
    $required = [
        'APP_KEY',
        'JWT_SECRET',
        'DB_DATABASE',
        'DB_USERNAME',
        'DB_PASSWORD',
    ];

    foreach ($required as $var) {
        if (empty(env($var))) {
            throw new \Exception("Required environment variable {$var} is not set");
        }
    }
}
```

---

## 📋 Configuration Checklist

### Development Setup
- [ ] APP_KEY generated
- [ ] JWT_SECRET generated
- [ ] Database credentials configured
- [ ] Mail settings configured (Mailtrap)
- [ ] APP_DEBUG=true
- [ ] LOG_LEVEL=debug

### Production Setup
- [ ] APP_ENV=production
- [ ] APP_DEBUG=false
- [ ] Strong APP_KEY and JWT_SECRET
- [ ] Production database credentials
- [ ] Production mail service (SES/SendGrid)
- [ ] Redis configured for cache and queue
- [ ] SESSION_SECURE_COOKIE=true
- [ ] CORS origins configured
- [ ] LOG_LEVEL=warning
- [ ] File permissions secured
- [ ] Backup strategy implemented

---

## 🔄 Configuration Management

### Load Configuration

```bash
# Cache configuration (production)
php artisan config:cache

# Clear configuration cache
php artisan config:clear

# View current configuration
php artisan config:show database
```

### Access Configuration in Code

```php
// Get configuration value
$appName = config('app.name');
$jwtTtl = config('jwt.ttl');

// Get with default
$cacheDriver = config('cache.default', 'file');

// Set runtime configuration
config(['app.timezone' => 'UTC']);
```

---

## 🆘 Troubleshooting

### Issue: Configuration not updating

```bash
php artisan config:clear
php artisan cache:clear
php artisan config:cache
```

### Issue: Environment variables not loading

```bash
# Check .env file exists
ls -la .env

# Verify syntax (no spaces around =)
cat .env | grep "="

# Restart server
php artisan serve
```

### Issue: JWT secret not working

```bash
php artisan jwt:secret --force
php artisan config:clear
```

---

## 📞 Support

For environment configuration issues:
- **Email**: devops@siddhiivehicles.com
- **Slack**: #infrastructure

---

**Next**: [Database Setup & Migrations](./03-DATABASE.md)
