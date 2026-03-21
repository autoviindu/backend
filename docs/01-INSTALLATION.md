# Installation & Setup Guide

## 📋 Prerequisites

### System Requirements

| Component | Minimum Version | Recommended |
|-----------|----------------|-------------|
| PHP | 8.2 | 8.3+ |
| Composer | 2.0 | Latest |
| MariaDB/MySQL | 10.3 | 10.11+ |
| Node.js | 18.x | 20.x LTS |
| NPM | 9.x | Latest |
| Memory | 512MB | 2GB+ |
| Disk Space | 1GB | 5GB+ |

### Required PHP Extensions

```bash
php -m | grep -E 'pdo|mbstring|openssl|tokenizer|xml|ctype|json|bcmath|fileinfo|gd'
```

Required extensions:
- PDO
- mbstring
- OpenSSL
- Tokenizer
- XML
- ctype
- JSON
- BCMath
- Fileinfo
- GD or Imagick

---

## 🚀 Installation Steps

### Step 1: Clone Repository

```bash
# Clone the repository
git clone <repository-url> siddhii-vehicles
cd siddhii-vehicles

# Verify directory structure
ls -la
```

### Step 2: Install PHP Dependencies

```bash
# Install Composer dependencies
composer install --optimize-autoloader

# For production
composer install --no-dev --optimize-autoloader
```

**Expected Output:**
```
Generating optimized autoload files
> Illuminate\Foundation\ComposerScripts::postAutoloadDump
> @php artisan package:discover --ansi
Discovered Package: intervention/image-laravel
...
```

### Step 3: Install Node Dependencies

```bash
# Install NPM packages
npm install

# For production
npm ci --production
```

### Step 4: Environment Configuration

```bash
# Copy environment file
cp .env.example .env

# Generate application key
php artisan key:generate

# Generate JWT secret
php artisan jwt:secret
```

**Edit `.env` file with your configuration:**

```env
APP_NAME="Siddhii Vehicles"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_CONNECTION=mariadb
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=siddhii_vehicles
DB_USERNAME=root
DB_PASSWORD=your_password

JWT_SECRET=your_generated_secret
JWT_TTL=60
JWT_REFRESH_TTL=20160

MAIL_MAILER=smtp
MAIL_HOST=smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=your_username
MAIL_PASSWORD=your_password
MAIL_FROM_ADDRESS="noreply@siddhiivehicles.com"
MAIL_FROM_NAME="${APP_NAME}"
```

### Step 5: Database Setup

```bash
# Create database
mysql -u root -p
```

```sql
CREATE DATABASE siddhii_vehicles CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
EXIT;
```

```bash
# Run migrations
php artisan migrate

# Seed database with initial data
php artisan db:seed
```

**Migration Output:**
```
Migration table created successfully.
Migrating: 0001_01_01_000000_create_users_table
Migrated:  0001_01_01_000000_create_users_table (45.23ms)
...
```

### Step 6: Storage Configuration

```bash
# Create symbolic link for storage
php artisan storage:link

# Set proper permissions
chmod -R 775 storage bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
```

### Step 7: Build Frontend Assets

```bash
# Development
npm run dev

# Production
npm run build
```

### Step 8: Start Development Server

```bash
# Start Laravel development server
php artisan serve

# Server started on http://127.0.0.1:8000
```

**Alternative (with queue worker):**
```bash
# Terminal 1: Application server
php artisan serve

# Terminal 2: Queue worker
php artisan queue:work

# Terminal 3: Frontend assets (hot reload)
npm run dev
```

---

## ✅ Verification

### Test Installation

```bash
# Check application status
php artisan about

# Test database connection
php artisan db:show

# Clear and cache configuration
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### Test API Endpoint

```bash
curl http://localhost:8000/api/v1/home-data
```

**Expected Response:**
```json
{
  "success": true,
  "data": {
    "brands": [...],
    "featured_cars": [...]
  }
}
```

---

## 🔧 Post-Installation Configuration

### Create Admin User

```bash
php artisan tinker
```

```php
$user = \App\Models\User::create([
    'name' => 'Admin User',
    'email' => 'admin@siddhiivehicles.com',
    'username' => 'admin',
    'password' => bcrypt('SecurePassword123!'),
    'is_admin' => true,
    'email_verified_at' => now(),
    'active' => true
]);

// Assign admin role
$adminRole = \App\Models\Role::where('name', 'admin')->first();
$user->roles()->attach($adminRole);
```

### Configure File Upload Limits

Edit `php.ini`:
```ini
upload_max_filesize = 100M
post_max_size = 100M
max_execution_time = 300
memory_limit = 512M
```

Restart PHP-FPM:
```bash
sudo systemctl restart php8.2-fpm
```

### Setup Queue Worker (Production)

```bash
# Install supervisor
sudo apt-get install supervisor

# Create supervisor config
sudo nano /etc/supervisor/conf.d/siddhii-worker.conf
```

```ini
[program:siddhii-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/siddhii-vehicles/artisan queue:work --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/siddhii-vehicles/storage/logs/worker.log
stopwaitsecs=3600
```

```bash
# Start supervisor
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start siddhii-worker:*
```

### Setup Scheduled Tasks

```bash
# Edit crontab
crontab -e

# Add Laravel scheduler
* * * * * cd /var/www/siddhii-vehicles && php artisan schedule:run >> /dev/null 2>&1
```

---

## 🐳 Docker Installation (Alternative)

### Using Laravel Sail

```bash
# Install Sail
composer require laravel/sail --dev

# Publish Sail configuration
php artisan sail:install

# Start containers
./vendor/bin/sail up -d

# Run migrations
./vendor/bin/sail artisan migrate

# Access application
http://localhost
```

---

## 🔍 Troubleshooting Installation

### Issue: "Class not found" errors

```bash
composer dump-autoload
php artisan clear-compiled
php artisan cache:clear
```

### Issue: Permission denied on storage

```bash
sudo chown -R $USER:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache
```

### Issue: JWT secret not set

```bash
php artisan jwt:secret --force
```

### Issue: Database connection failed

```bash
# Test connection
php artisan db:show

# Check credentials in .env
DB_CONNECTION=mariadb
DB_HOST=127.0.0.1
DB_PORT=3306
```

### Issue: NPM build fails

```bash
# Clear cache
npm cache clean --force
rm -rf node_modules package-lock.json
npm install
```

---

## 📊 Installation Checklist

- [ ] PHP 8.2+ installed with required extensions
- [ ] Composer installed
- [ ] Node.js and NPM installed
- [ ] Database created
- [ ] Repository cloned
- [ ] Dependencies installed (composer & npm)
- [ ] .env file configured
- [ ] Application key generated
- [ ] JWT secret generated
- [ ] Migrations run successfully
- [ ] Database seeded
- [ ] Storage linked
- [ ] Permissions set correctly
- [ ] Admin user created
- [ ] API test successful
- [ ] Queue worker configured (production)
- [ ] Cron job configured (production)

---

## 🎯 Next Steps

After successful installation:

1. Review [Environment Configuration](./02-ENVIRONMENT.md)
2. Understand [System Architecture](./04-ARCHITECTURE.md)
3. Explore [Authentication APIs](./07-AUTH-API.md)
4. Start building with [API Documentation](./README.md)

---

**Installation Support**: tech@siddhiivehicles.com
