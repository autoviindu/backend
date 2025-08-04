# Car Sections & Brands Migration Guide

This guide outlines the step-by-step process to migrate your car sections to use a separate brands table.

## Migration Overview

### What's Being Done:
1. ✅ **Brands table created** - Separate table for brand information
2. ✅ **Brand model created** - With proper relationships
3. ✅ **Missing columns added** - `brand` and `price` columns to new_cars
4. ✅ **Brand relationships** - Foreign key relationship between cars and brands
5. ✅ **Data migration** - Existing brand data moved to brands table
6. ✅ **API endpoints** - Full CRUD operations for brands
7. ✅ **Cleanup migration** - Remove old brand column after migration

## Migration Steps

### Step 1: Run the Migrations
```bash
# Navigate to your project directory
cd /Users/suren/Siddhii-Vehicles/siddhii-vehicles

# Run all migrations
php artisan migrate

# If you need to refresh and start fresh (WARNING: This will delete all data)
# php artisan migrate:fresh --seed
```

### Step 2: Seed Sample Brand Data
```bash
# Run the brand seeder to populate sample brands
php artisan db:seed --class=BrandSeeder
```

### Step 3: Verify Data Migration
```bash
# Check if brands were created properly
php artisan tinker
```

In Tinker:
```php
// Check brands
\App\Models\Brand::count();
\App\Models\Brand::all(['id', 'name', 'country_of_origin']);

// Check new_cars table has brand_id populated
\App\Models\NewCars::whereNotNull('brand_id')->count();

// Check relationships work
$car = \App\Models\NewCars::with('brand')->first();
echo $car->brand->name ?? 'No brand';
```

### Step 4: Test API Endpoints

#### Public Brand Endpoints:
- `GET /api/v1/admin/brands` - Get all brands (public for filtering)

#### Admin Brand Endpoints (requires authentication):
- `GET /api/v1/admin/brands/` - List brands with pagination
- `POST /api/v1/admin/brands/` - Create new brand
- `GET /api/v1/admin/brands/{id}` - Get specific brand
- `PUT /api/v1/admin/brands/{id}` - Update brand
- `DELETE /api/v1/admin/brands/{id}` - Delete brand
- `PUT /api/v1/admin/brands/{id}/toggle-status` - Toggle active status
- `GET /api/v1/admin/brands/with-car-counts` - Get brands with car counts

### Step 5: Update Frontend Code

#### Example API Calls:
```javascript
// Get all active brands for filtering
fetch('/api/v1/admin/brands?active=1')
  .then(response => response.json())
  .then(data => console.log(data));

// Create new brand (admin only)
fetch('/api/v1/admin/brands', {
  method: 'POST',
  headers: {
    'Content-Type': 'application/json',
    'Authorization': 'Bearer ' + token
  },
  body: JSON.stringify({
    name: 'Tesla',
    description: 'Electric vehicle manufacturer',
    country_of_origin: 'United States',
    is_active: true
  })
});
```

### Step 6: Optional - Clean Up Old Brand Column
⚠️ **Only run this after ensuring all data is properly migrated**

```bash
php artisan migrate
```

This will run the cleanup migration that removes the old `brand` column from `new_cars` table.

## Database Schema Changes

### Brands Table Structure:
```sql
CREATE TABLE brands (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) UNIQUE NOT NULL,
    description TEXT NULL,
    logo_path VARCHAR(255) NULL,
    country_of_origin VARCHAR(255) NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL
);
```

### New Cars Table Changes:
```sql
ALTER TABLE new_cars 
ADD COLUMN brand_id BIGINT UNSIGNED NULL AFTER id,
ADD COLUMN brand VARCHAR(255) NULL AFTER brand_id, -- Temporary during migration
ADD COLUMN price DECIMAL(12,2) NULL AFTER model,
ADD FOREIGN KEY (brand_id) REFERENCES brands(id) ON DELETE CASCADE;
```

## File Structure Created:

### Models:
- ✅ `app/Models/Brand.php` - Brand model with relationships

### Controllers:
- ✅ `app/Http/Controllers/API/V1/BrandController.php` - Full CRUD API

### Requests:
- ✅ `app/Http/Requests/StoreBrandRequest.php` - Validation rules

### Resources:
- ✅ `app/Http/Resources/BrandResource.php` - API response formatting

### Migrations:
- ✅ `2025_07_30_170000_create_brands_table.php` - Create brands table
- ✅ `2025_07_30_170001_update_new_cars_table_add_brand_id.php` - Add brand_id to cars
- ✅ `2025_08_02_053237_populate_brands_table_from_existing_cars.php` - Migrate data
- ✅ `2025_08_03_080000_add_missing_columns_to_new_cars_table.php` - Add missing columns
- ✅ `2025_08_03_090000_remove_old_brand_column_from_new_cars.php` - Cleanup old column

### Seeders:
- ✅ `database/seeders/BrandSeeder.php` - Sample brand data

### Routes:
- ✅ Brand API routes added to `routes/api.php`

## Benefits of This Migration:

1. **Normalized Data** - No more duplicate brand names
2. **Brand Management** - Full CRUD operations for brands
3. **Logo Support** - Each brand can have its own logo
4. **Country Information** - Track brand origins
5. **Active Status** - Enable/disable brands
6. **Better Relationships** - Proper foreign key relationships
7. **API Ready** - Full REST API for brand management
8. **Frontend Ready** - Structured data for filters and dropdowns

## Troubleshooting:

### If Migration Fails:
```bash
# Check migration status
php artisan migrate:status

# Rollback specific migration
php artisan migrate:rollback --step=1

# Fresh start (WARNING: Deletes all data)
php artisan migrate:fresh --seed
```

### If Data is Missing:
```bash
# Re-run the population migration
php artisan migrate:rollback --step=1
php artisan migrate
```

### If API Endpoints Don't Work:
```bash
# Clear route cache
php artisan route:clear
php artisan route:cache

# Check routes
php artisan route:list | grep brand
```

## Next Steps:

1. ✅ Run migrations
2. ✅ Test API endpoints
3. ✅ Update frontend to use new brand endpoints
4. ✅ Add brand logos via admin panel
5. ✅ Test car filtering with new brand structure
6. ✅ Remove old brand column (optional)

Your car sections migration is now complete! 🎉