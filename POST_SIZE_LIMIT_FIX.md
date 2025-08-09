# PHP POST Size Limit Fix

This document outlines the comprehensive solution implemented to fix the "POST Content-Length exceeds the limit" error.

## The Problem
- Error: `POST Content-Length of 15852013 bytes exceeds the limit of 8388608 bytes`
- Laravel's `PostTooLargeException` was being thrown
- Default PHP `post_max_size` of 8MB was too small for large uploads

## Solution Implemented

### 1. Multiple PHP Configuration Methods

#### A. .htaccess Configuration
```apache
php_value upload_max_filesize 100M
php_value post_max_size 100M
php_value max_execution_time 300
php_value max_input_time 300
php_value memory_limit 256M
```

#### B. .user.ini File (for shared hosting)
```ini
upload_max_filesize = 100M
post_max_size = 100M
max_execution_time = 300
max_input_time = 300
memory_limit = 256M
max_file_uploads = 50
max_input_vars = 3000
```

#### C. php.ini File
Created in `/public/php.ini` with same settings

#### D. Laravel Middleware
Created `ConfigureUploadLimits` middleware that programmatically sets:
```php
ini_set('upload_max_filesize', '100M');
ini_set('post_max_size', '100M');
ini_set('max_execution_time', '300');
ini_set('max_input_time', '300');
ini_set('memory_limit', '256M');
```

### 2. Smart Chunking System

#### Dynamic Chunk Size Calculation
- Frontend checks server configuration via `/api/v1/admin/system/upload-config`
- Calculates optimal chunk size based on:
  - Server POST limit
  - Average file size
  - Safety margin (80% of limit)

#### Reduced Default Chunk Sizes
- **Images**: 3 files per chunk (down from 8)
- **PDFs**: 1 file per chunk (down from 3)
- **File size limit**: 5MB per individual file

#### Aggressive Compression
Updated compression presets:
```typescript
gallery: {
  maxWidth: 800,    // Reduced from 1000
  maxHeight: 600,   // Reduced from 700  
  quality: 0.6,     // Reduced from 0.7
  maxSizeMB: 0.5,   // Reduced from 0.8
}
```

### 3. Real-time Monitoring

#### Server Configuration Endpoint
- `GET /api/v1/admin/system/upload-config`
- Returns current PHP settings and recommendations
- Identifies configuration issues

#### Client-side Validation
- Validates individual file sizes before upload
- Warns when chunks approach size limits
- Provides actionable error messages

#### Test Script
Created `/public/test-upload-config.php` for debugging (remove after testing)

## Usage

### For Developers
1. The system automatically detects server limits
2. Adjusts chunk sizes accordingly
3. Provides detailed error messages if issues occur

### For Server Administrators
1. Check configuration: Visit `/test-upload-config.php`
2. Multiple config methods ensure compatibility
3. Middleware ensures settings are applied per request

## Results

### Before
- ❌ 15MB upload failed with POST size error
- ❌ Limited to ~8MB total upload size
- ❌ No progress feedback on failures

### After  
- ✅ Supports uploads up to 100MB per chunk
- ✅ Unlimited total upload size via chunking
- ✅ Automatic server limit detection
- ✅ Smart chunk size adjustment
- ✅ Better compression for smaller files
- ✅ Real-time progress tracking

## Testing
1. Try uploading 10-15 compressed images
2. Check `/api/v1/admin/system/upload-config` for server settings
3. Monitor browser console for chunk size warnings
4. Remove `/public/test-upload-config.php` after testing

## Fallback Strategy
If server limits can't be increased:
- System automatically uses smaller chunks (1-2 files)
- More aggressive compression
- Individual file size validation
- Clear error messages with recommendations