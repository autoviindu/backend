# Troubleshooting Guide

## 🔍 Common Issues & Solutions

This guide helps you resolve common issues when working with the Siddhii Vehicles API.

---

## 📋 Table of Contents

1. [Installation Issues](#installation-issues)
2. [Authentication Problems](#authentication-problems)
3. [API Request Errors](#api-request-errors)
4. [Database Issues](#database-issues)
5. [File Upload Problems](#file-upload-problems)
6. [Performance Issues](#performance-issues)
7. [Environment Issues](#environment-issues)

---

## Installation Issues

### Issue: Composer Install Fails

**Symptoms:**
```
Your requirements could not be resolved to an installable set of packages.
```

**Solutions:**

```bash
# Update Composer
composer self-update

# Clear Composer cache
composer clear-cache

# Install with verbose output
composer install -vvv

# Try with different PHP version
composer install --ignore-platform-reqs
```

### Issue: NPM Install Fails

**Symptoms:**
```
npm ERR! code ERESOLVE
npm ERR! ERESOLVE unable to resolve dependency tree
```

**Solutions:**

```bash
# Clear NPM cache
npm cache clean --force

# Delete node_modules and package-lock.json
rm -rf node_modules package-lock.json

# Install with legacy peer deps
npm install --legacy-peer-deps

# Or use force
npm install --force
```

### Issue: Permission Denied on Storage

**Symptoms:**
```
The stream or file "storage/logs/laravel.log" could not be opened
```

**Solutions:**

```bash
# Fix permissions (Linux/Mac)
sudo chmod -R 775 storage bootstrap/cache
sudo chown -R $USER:www-data storage bootstrap/cache

# Windows
icacls storage /grant Users:F /T
icacls bootstrap/cache /grant Users:F /T
```

### Issue: Key Not Set

**Symptoms:**
```
No application encryption key has been specified.
```

**Solutions:**

```bash
# Generate application key
php artisan key:generate

# Generate JWT secret
php artisan jwt:secret

# Clear config cache
php artisan config:clear
```

---

## Authentication Problems

### Issue: Token Not Working

**Symptoms:**
```json
{
  "success": false,
  "message": "Unauthenticated"
}
```

**Solutions:**

1. **Check Token Format:**
```bash
# Correct format
Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGc...

# Wrong formats
Authorization: eyJ0eXAiOiJKV1QiLCJhbGc...  # Missing "Bearer"
Authorization: Bearer: eyJ0eXAiOiJKV1QiLCJhbGc...  # Extra colon
```

2. **Verify Token Expiry:**
```bash
# Check JWT_TTL in .env
JWT_TTL=60  # Token expires in 60 minutes

# Login again to get fresh token
curl -X POST http://localhost:8000/api/v1/login \
  -H "Content-Type: application/json" \
  -d '{"email":"user@example.com","password":"password"}'
```

3. **Clear JWT Blacklist:**
```bash
php artisan jwt:blacklist:clear
```

### Issue: 2FA Code Invalid

**Symptoms:**
```json
{
  "success": false,
  "message": "Invalid 2FA code"
}
```

**Solutions:**

1. **Check Time Sync:**
```bash
# Ensure server time is synchronized
sudo ntpdate -s time.nist.gov

# Check current time
date
```

2. **Regenerate 2FA Secret:**
```bash
php artisan tinker
```
```php
$user = User::find(1);
$user->google2fa_secret = null;
$user->save();
// Generate new secret via API
```

### Issue: Email Verification Not Working

**Symptoms:**
- OTP not received
- Verification fails

**Solutions:**

1. **Check Mail Configuration:**
```bash
# Test email sending
php artisan tinker
```
```php
Mail::raw('Test email', function($message) {
    $message->to('test@example.com')->subject('Test');
});
```

2. **Check Logs:**
```bash
tail -f storage/logs/laravel.log | grep -i mail
```

3. **Development Mode:**
```env
# Use log driver for testing
MAIL_MAILER=log

# Check logs for OTP
tail -f storage/logs/laravel.log | grep OTP
```

---

## API Request Errors

### Issue: 422 Validation Error

**Symptoms:**
```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "email": ["The email field is required."]
  }
}
```

**Solutions:**

1. **Check Request Body:**
```bash
# Ensure Content-Type header is set
Content-Type: application/json

# Verify JSON is valid
echo '{"email":"test"}' | jq .
```

2. **Review Validation Rules:**
```bash
# Check API documentation for required fields
# Ensure all required fields are included
```

3. **Common Validation Issues:**
```json
{
  "email": "Must be valid email format",
  "phone": "Must be in E.164 format: +1234567890",
  "year": "Must be between 1900 and current year",
  "agreement_signed": "Must be true"
}
```

### Issue: 404 Not Found

**Symptoms:**
```json
{
  "success": false,
  "message": "Resource not found"
}
```

**Solutions:**

1. **Check URL:**
```bash
# Correct
GET /api/v1/vehicles/1

# Wrong
GET /api/v1/vehicle/1  # Missing 's'
GET /api/vehicles/1    # Missing version
```

2. **Verify Resource Exists:**
```bash
# List all resources first
GET /api/v1/vehicles

# Then access specific resource
GET /api/v1/vehicles/{existing_id}
```

3. **Clear Route Cache:**
```bash
php artisan route:clear
php artisan route:cache
```

### Issue: 429 Too Many Requests

**Symptoms:**
```json
{
  "success": false,
  "message": "Too many requests. Please try again later.",
  "retry_after": 60
}
```

**Solutions:**

1. **Wait and Retry:**
```javascript
// Implement exponential backoff
async function retryRequest(url, retries = 3) {
  for (let i = 0; i < retries; i++) {
    try {
      return await axios.get(url);
    } catch (error) {
      if (error.response?.status === 429) {
        const delay = Math.pow(2, i) * 1000;
        await new Promise(resolve => setTimeout(resolve, delay));
      } else {
        throw error;
      }
    }
  }
}
```

2. **Adjust Rate Limits (Development):**
```php
// config/throttle.php
'api' => [
    'limit' => 120,  // Increase limit
    'decay' => 1,
],
```

### Issue: 500 Internal Server Error

**Symptoms:**
```json
{
  "success": false,
  "message": "Internal server error"
}
```

**Solutions:**

1. **Check Logs:**
```bash
# View latest errors
tail -n 100 storage/logs/laravel.log

# Watch logs in real-time
tail -f storage/logs/laravel.log
```

2. **Enable Debug Mode (Development Only):**
```env
APP_DEBUG=true
APP_ENV=local
```

3. **Common Causes:**
- Database connection issues
- Missing environment variables
- File permission problems
- Memory limit exceeded

---

## Database Issues

### Issue: Connection Refused

**Symptoms:**
```
SQLSTATE[HY000] [2002] Connection refused
```

**Solutions:**

1. **Check Database Service:**
```bash
# MySQL/MariaDB
sudo systemctl status mysql
sudo systemctl start mysql

# Check if database is listening
netstat -an | grep 3306
```

2. **Verify Credentials:**
```bash
# Test connection
mysql -u root -p -h 127.0.0.1

# Check .env settings
DB_CONNECTION=mariadb
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=siddhii_vehicles
DB_USERNAME=root
DB_PASSWORD=your_password
```

3. **Create Database:**
```sql
CREATE DATABASE siddhii_vehicles CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### Issue: Migration Failed

**Symptoms:**
```
SQLSTATE[42S01]: Base table or view already exists
```

**Solutions:**

1. **Fresh Migration:**
```bash
# Drop all tables and re-migrate
php artisan migrate:fresh

# With seeding
php artisan migrate:fresh --seed
```

2. **Rollback and Retry:**
```bash
# Rollback last batch
php artisan migrate:rollback

# Rollback all
php artisan migrate:reset

# Re-run migrations
php artisan migrate
```

3. **Check Migration Status:**
```bash
php artisan migrate:status
```

### Issue: Seeder Failed

**Symptoms:**
```
Class "DatabaseSeeder" not found
```

**Solutions:**

```bash
# Dump autoload
composer dump-autoload

# Run specific seeder
php artisan db:seed --class=UserSeeder

# Force seeding
php artisan db:seed --force
```

---

## File Upload Problems

### Issue: File Too Large

**Symptoms:**
```json
{
  "success": false,
  "message": "The file may not be greater than 10240 kilobytes."
}
```

**Solutions:**

1. **Increase PHP Limits:**
```ini
# php.ini
upload_max_filesize = 100M
post_max_size = 100M
max_execution_time = 300
memory_limit = 512M
```

2. **Restart PHP-FPM:**
```bash
sudo systemctl restart php8.2-fpm
```

3. **Check Laravel Config:**
```php
// config/filesystems.php
'max_file_size' => 102400, // 100MB in KB
```

### Issue: Storage Link Missing

**Symptoms:**
```
File not found: storage/app/public/...
```

**Solutions:**

```bash
# Create symbolic link
php artisan storage:link

# Verify link exists
ls -la public/storage

# Manual link (if command fails)
ln -s ../storage/app/public public/storage
```

### Issue: File Upload Fails

**Symptoms:**
- Upload returns 500 error
- File not saved

**Solutions:**

1. **Check Permissions:**
```bash
chmod -R 775 storage/app/public
chown -R www-data:www-data storage/app/public
```

2. **Verify Disk Configuration:**
```php
// config/filesystems.php
'disks' => [
    'public' => [
        'driver' => 'local',
        'root' => storage_path('app/public'),
        'url' => env('APP_URL').'/storage',
        'visibility' => 'public',
    ],
],
```

---

## Performance Issues

### Issue: Slow API Response

**Symptoms:**
- Requests taking > 2 seconds
- Timeout errors

**Solutions:**

1. **Enable Query Logging:**
```php
// In controller
DB::enableQueryLog();
// ... your code ...
dd(DB::getQueryLog());
```

2. **Add Database Indexes:**
```bash
php artisan make:migration add_indexes_to_tables
```

3. **Enable Caching:**
```bash
# Cache configuration
php artisan config:cache

# Cache routes
php artisan route:cache

# Cache views
php artisan view:cache
```

4. **Use Redis:**
```env
CACHE_DRIVER=redis
SESSION_DRIVER=redis
QUEUE_CONNECTION=redis
```

### Issue: Memory Limit Exceeded

**Symptoms:**
```
Allowed memory size of X bytes exhausted
```

**Solutions:**

1. **Increase Memory Limit:**
```ini
# php.ini
memory_limit = 512M
```

2. **Optimize Queries:**
```php
// Use chunking for large datasets
User::chunk(100, function ($users) {
    foreach ($users as $user) {
        // Process user
    }
});
```

3. **Use Lazy Collections:**
```php
// Instead of
$users = User::all();

// Use
$users = User::cursor();
```

---

## Environment Issues

### Issue: Config Not Updating

**Symptoms:**
- Changes to .env not reflecting
- Old values still being used

**Solutions:**

```bash
# Clear all caches
php artisan config:clear
php artisan cache:clear
php artisan route:clear
php artisan view:clear

# Restart server
php artisan serve
```

### Issue: Queue Not Processing

**Symptoms:**
- Jobs stuck in queue
- No workers running

**Solutions:**

1. **Start Queue Worker:**
```bash
# Development
php artisan queue:work

# Production (with supervisor)
sudo supervisorctl start siddhii-worker:*
```

2. **Check Failed Jobs:**
```bash
# List failed jobs
php artisan queue:failed

# Retry failed jobs
php artisan queue:retry all
```

3. **Clear Queue:**
```bash
php artisan queue:flush
```

---

## Debugging Tools

### Enable Debug Mode

```env
APP_DEBUG=true
LOG_LEVEL=debug
```

### Useful Artisan Commands

```bash
# Check application status
php artisan about

# Test database connection
php artisan db:show

# List all routes
php artisan route:list

# Clear everything
php artisan optimize:clear

# View logs
tail -f storage/logs/laravel.log

# Interactive shell
php artisan tinker
```

### Testing API with cURL

```bash
# Verbose output
curl -v http://localhost:8000/api/v1/user \
  -H "Authorization: Bearer token"

# Save response to file
curl http://localhost:8000/api/v1/user \
  -H "Authorization: Bearer token" \
  -o response.json

# Show only HTTP status
curl -s -o /dev/null -w "%{http_code}" \
  http://localhost:8000/api/v1/user
```

---

## Getting Help

### Before Asking for Help

1. ✅ Check this troubleshooting guide
2. ✅ Review error logs
3. ✅ Search existing documentation
4. ✅ Try basic debugging steps
5. ✅ Prepare error details

### Information to Provide

When reporting issues, include:

- **Error Message**: Full error text
- **Steps to Reproduce**: What you did
- **Expected Behavior**: What should happen
- **Actual Behavior**: What actually happened
- **Environment**: OS, PHP version, Laravel version
- **Logs**: Relevant log entries
- **Code**: Relevant code snippets

### Support Channels

- **Email**: tech-support@siddhiivehicles.com
- **Slack**: #technical-support
- **Documentation**: https://docs.siddhiivehicles.com

---

## Emergency Procedures

### Application Down

```bash
# 1. Check if server is running
curl http://localhost:8000

# 2. Check logs
tail -n 100 storage/logs/laravel.log

# 3. Restart services
sudo systemctl restart php8.2-fpm
sudo systemctl restart nginx

# 4. Clear caches
php artisan optimize:clear

# 5. Check database
php artisan db:show
```

### Database Corruption

```bash
# 1. Backup current database
mysqldump -u root -p siddhii_vehicles > backup.sql

# 2. Check tables
mysqlcheck -u root -p siddhii_vehicles

# 3. Repair tables
mysqlcheck -u root -p --auto-repair siddhii_vehicles

# 4. Restore from backup if needed
mysql -u root -p siddhii_vehicles < backup.sql
```

---

## Preventive Measures

### Regular Maintenance

```bash
# Daily
- Monitor logs
- Check disk space
- Review error rates

# Weekly
- Update dependencies
- Review performance metrics
- Check backup integrity

# Monthly
- Security updates
- Database optimization
- Code review
```

### Monitoring

```bash
# Set up monitoring
- Application logs
- Database performance
- API response times
- Error rates
- Disk usage
```

---

**Last Updated**: January 2025  
**Need More Help?** Contact tech-support@siddhiivehicles.com
