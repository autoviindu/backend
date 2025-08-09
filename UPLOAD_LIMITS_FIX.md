# Upload Limits Configuration Fix

This document explains the fixes applied to resolve the "413 Content Too Large" error when uploading car data with multiple images.

## Changes Made

### 1. Server Configuration (.htaccess)
Added to `/public/.htaccess`:
```apache
# Increase upload limits for car images and files
php_value upload_max_filesize 100M
php_value post_max_size 100M
php_value max_execution_time 300
php_value max_input_time 300
php_value memory_limit 256M
```

### 2. Alternative Configuration (.user.ini)
Created `/public/.user.ini` for shared hosting environments:
```ini
upload_max_filesize = 100M
post_max_size = 100M
max_execution_time = 300
max_input_time = 300
memory_limit = 256M
max_file_uploads = 50
```

### 3. Nginx Configuration (if applicable)
Created `nginx-upload-config.conf` with:
```nginx
client_max_body_size 100M;
client_body_timeout 300s;
# ... other timeout and buffer settings
```

### 4. Frontend Optimizations
- **Image Compression**: Made gallery images more aggressive (0.7 quality, 0.8MB max)
- **Upload Limits**: Limited to 10 images maximum per car
- **Size Validation**: Added client-side payload size checking (80MB limit)
- **Visual Feedback**: Added upload size indicator with warnings
- **Error Handling**: Better error messages for oversized uploads

## How to Apply

### For Apache Servers:
1. The `.htaccess` file is automatically applied
2. Restart Apache if needed: `sudo systemctl restart apache2`

### For Nginx Servers:
1. Include the nginx config in your server block
2. Reload Nginx: `sudo nginx -s reload`

### For Shared Hosting:
1. The `.user.ini` file should work automatically
2. Contact hosting provider if limits are still enforced

## Testing
1. Try uploading a car with 5-8 compressed images
2. Check the upload size indicator in the UI
3. Monitor server logs for any remaining issues

## Troubleshooting
- **Still getting 413**: Check if your hosting provider has server-level limits
- **Images too large**: Use the compression settings in the admin panel
- **Timeout errors**: May need to increase timeout values further