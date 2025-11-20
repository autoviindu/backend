# Service Modules Setup Guide

## ✅ All Files Created Successfully

### Models (7)
- Vehicle
- UserProfile
- ServiceRequest
- MaintenanceRequest
- PartsAccessoriesRequest
- InsuranceRequest
- OtherServiceRequest

### Controllers (5)
- VehicleController
- MaintenanceRequestController
- PartsAccessoriesRequestController
- InsuranceRequestController
- OtherServiceRequestController

### Request Validators (4)
- MaintenanceRequestRequest
- PartsAccessoriesRequestRequest
- InsuranceRequestRequest
- OtherServiceRequestRequest

### Routes
- Added to existing `routes/api.php` without affecting current features

---

## 🚀 Quick Setup (3 Steps)

### Step 1: Add is_admin to User Model
Edit `app/Models/User.php`:

```php
protected $fillable = [
    // ... existing fields
    'is_admin',
];

protected $casts = [
    // ... existing casts
    'is_admin' => 'boolean',
];

// Add relationships
public function vehicles()
{
    return $this->hasMany(\App\Models\Vehicle::class);
}

public function serviceRequests()
{
    return $this->hasMany(\App\Models\ServiceRequest::class);
}
```

### Step 2: Create Migration for is_admin
```bash
php artisan make:migration add_is_admin_to_users_table
```

Add to migration:
```php
public function up()
{
    Schema::table('users', function (Blueprint $table) {
        $table->boolean('is_admin')->default(false)->after('email');
    });
}
```

### Step 3: Run Migrations
```bash
php artisan migrate
php artisan storage:link
```

---

## 🧪 Test the API

### 1. Get JWT Token
```bash
POST /api/v1/login
{
  "email": "user@example.com",
  "password": "password"
}
```

### 2. Add Vehicle
```bash
POST /api/v1/vehicles
Authorization: Bearer {token}

{
  "brand": "Toyota",
  "model": "Camry",
  "year": 2023,
  "fuel_type": "hybrid"
}
```

### 3. Submit Maintenance Request
```bash
POST /api/v1/maintenance-requests
Authorization: Bearer {token}

{
  "vehicle_id": 1,
  "full_name": "John Doe",
  "phone": "+1234567890",
  "email": "john@example.com",
  "address": "123 Main St",
  "workshop_type": "authorized",
  "service_category": "general",
  "preferred_contact": "phone",
  "agreement_signed": true
}
```

---

## 📡 All Endpoints

### Vehicles
- `GET /api/v1/vehicles` - List user vehicles
- `POST /api/v1/vehicles` - Add vehicle
- `GET /api/v1/vehicles/{id}` - Get vehicle

### Maintenance
- `POST /api/v1/maintenance-requests` - Submit
- `GET /api/v1/maintenance-requests` - List
- `GET /api/v1/maintenance-requests/{id}` - View

### Parts
- `POST /api/v1/parts-requests` - Submit
- `GET /api/v1/parts-requests` - List
- `GET /api/v1/parts-requests/{id}` - View

### Insurance
- `POST /api/v1/insurance-requests` - Submit
- `GET /api/v1/insurance-requests` - List
- `GET /api/v1/insurance-requests/{id}` - View

### Other Services
- `POST /api/v1/other-service-requests` - Submit
- `GET /api/v1/other-service-requests` - List
- `GET /api/v1/other-service-requests/{id}` - View

---

## 🔐 Authorization

- **Regular Users**: See only their own requests
- **Admin Users** (`is_admin = true`): See all requests

---

## ✅ No Impact on Existing Features

All new routes are added under `jwt.auth` middleware without modifying any existing routes or functionality.
