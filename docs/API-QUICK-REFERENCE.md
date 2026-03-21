# API Quick Reference Guide

## 🚀 Complete API Endpoints Reference

**Base URL**: `/api/v1`

---

## 🔐 Authentication APIs

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| POST | `/register` | No | Register new user |
| POST | `/login` | No | User login |
| POST | `/login/2fa` | No | Complete 2FA login |
| GET | `/user` | Yes | Get current user profile |
| POST | `/auth/verify-email` | No | Verify email with OTP |
| POST | `/auth/resend-verification` | No | Resend verification email |
| POST | `/auth/check-email` | No | Check email availability |
| POST | `/auth/check-username` | No | Check username availability |

---

## 🚗 Vehicle Management APIs

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| POST | `/vehicles` | Yes | Add new vehicle |
| GET | `/vehicles` | Yes | List user vehicles |
| GET | `/vehicles/{id}` | Yes | Get vehicle details |
| PUT | `/vehicles/{id}` | Yes | Update vehicle |
| DELETE | `/vehicles/{id}` | Yes | Delete vehicle |

---

## 🔧 Service Request APIs

### Maintenance & Repairs

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| POST | `/maintenance-requests` | Yes | Submit maintenance request |
| GET | `/maintenance-requests` | Yes | List maintenance requests |
| GET | `/maintenance-requests/{id}` | Yes | Get request details |
| GET | `/maintenance-and-repairs/blogs` | No | Get related blogs |

### Parts & Accessories

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| POST | `/parts-requests` | Yes | Submit parts request |
| GET | `/parts-requests` | Yes | List parts requests |
| GET | `/parts-requests/{id}` | Yes | Get request details |

### Insurance & Financing

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| POST | `/insurance-requests` | Yes | Submit insurance request |
| GET | `/insurance-requests` | Yes | List insurance requests |
| GET | `/insurance-requests/{id}` | Yes | Get request details |

### Other Services

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| POST | `/other-service-requests` | Yes | Submit other service request |
| GET | `/other-service-requests` | Yes | List other requests |
| GET | `/other-service-requests/{id}` | Yes | Get request details |

### Vehicle Finance

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| POST | `/finance-requests` | Yes | Submit finance request |
| GET | `/finance-requests` | Yes | List finance requests |
| GET | `/finance-requests/{id}` | Yes | Get request details |

---

## 🚘 New Cars APIs

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | `/home-data` | No | Get homepage data |
| GET | `/getCarList` | No | Get car list |
| GET | `/cars` | No | Get filtered cars |
| GET | `/new-car/{brand}/{model}` | No | Get car details |
| GET | `/new-car/{brand}/{model}/blogs` | No | Get car blogs |
| POST | `/compare-cars` | No | Compare cars |
| GET | `/new-cars/filter-options` | No | Get filter options |

---

## 🚙 Used Cars APIs

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | `/used-cars` | No | Get filtered used cars |
| GET | `/used-cars/filtered` | No | Get filtered used cars (alias) |
| GET | `/used-cars/filter-options` | No | Get filter options |
| GET | `/used-cars/filters` | No | Get filters (alias) |
| GET | `/used-cars/featured` | No | Get featured cars |
| GET | `/used-cars/latest` | No | Get latest cars |
| GET | `/used-cars/stats` | No | Get statistics |
| GET | `/used-cars/search` | No | Search used cars |
| GET | `/used-cars/provinces` | No | Get provinces list |
| GET | `/used-cars/{slug}` | No | Get car details |
| GET | `/used-cars/{slug}/similar` | No | Get similar cars |
| POST | `/used-cars/{slug}/inquire` | No | Submit inquiry |

---

## 📝 Blog & Content APIs

### Blogs

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | `/blogs` | No | List public blogs |
| GET | `/blog/{slug}` | No | Get blog by slug |

### Categories

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | `/categories` | No | List public categories |

### Tags

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | `/tags` | No | List public tags |

### Hero Sections

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | `/hero-sections` | No | List hero sections |
| GET | `/hero-sections/{id}` | No | Get hero section |

---

## 🏢 DOTM Services APIs

### Public Endpoints

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | `/dotm/services/public` | No | Get public services |
| GET | `/dotm/services/categories` | No | Get service categories |
| GET | `/dotm/services/popular` | No | Get popular services |
| GET | `/dotm/services/search` | No | Search services |
| GET | `/dotm/services/category/{slug}` | No | Get services by category |
| GET | `/dotm/services/public/{slug}` | No | Get service details |

### User Endpoints

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| POST | `/dotm/requests` | Yes | Submit service request |
| GET | `/dotm/requests` | Yes | Get user requests |
| GET | `/dotm/requests/{requestNumber}` | Yes | Get request details |
| POST | `/dotm/documents/upload` | Yes | Upload documents |
| GET | `/dotm/documents/{id}/download` | Yes | Download document |
| DELETE | `/dotm/documents/{id}` | Yes | Delete document |
| GET | `/dotm/requests/{requestNumber}/messages` | Yes | Get messages |
| POST | `/dotm/requests/{requestNumber}/messages` | Yes | Send message |
| GET | `/dotm/notifications` | Yes | Get notifications |
| POST | `/dotm/notifications/{id}/read` | Yes | Mark as read |
| POST | `/dotm/payments/initiate` | Yes | Initiate payment |
| GET | `/dotm/payments/{id}/status` | Yes | Get payment status |

---

## 👤 User Profile APIs

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | `/profile` | Yes | Get user profile |
| PUT | `/profile` | Yes | Update profile |
| GET | `/profile/requests` | Yes | Get user requests |
| GET | `/profile/requests/{id}` | Yes | Get request detail |
| PUT | `/profile/requests/{id}/cancel` | Yes | Cancel request |
| GET | `/profile/dashboard/stats` | Yes | Get dashboard stats |
| POST | `/profile/password/send-otp` | Yes | Send password change OTP |
| POST | `/profile/password/change` | Yes | Change password |
| POST | `/profile/logout` | Yes | Logout user |
| GET | `/profile/notifications` | Yes | Get notifications |
| GET | `/profile/notifications/unread-count` | Yes | Get unread count |
| POST | `/profile/notifications/{id}/read` | Yes | Mark notification as read |
| POST | `/profile/notifications/mark-all-read` | Yes | Mark all as read |

---

## 🎯 Test Drive APIs

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| POST | `/test-drive-requests` | Yes | Submit test drive request |
| GET | `/test-drive-requests` | Yes | Get user test drives |
| GET | `/admin/test-drive-requests` | Admin | Get all test drives |
| PUT | `/test-drive-requests/{id}/status` | Admin | Update status |

---

## 🏷️ Brand & Filter APIs

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | `/brands` | No | List brands |
| GET | `/admin/brands` | No | List brands (admin view) |
| GET | `/admin/brands/with-car-counts` | No | Brands with counts |
| GET | `/admin/brands/{id}` | No | Get brand details |
| GET | `/admin/body-types` | No | Get body types |
| GET | `/admin/models` | No | Get models |
| GET | `/admin/fuel-types` | No | Get fuel types |
| GET | `/admin/years` | No | Get years |
| GET | `/admin/features` | No | Get features |

---

## 🛠️ Admin APIs

### Service Request Management

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | `/admin/service-requests` | Admin | Get all requests |
| GET | `/admin/service-requests/stats` | Admin | Get statistics |
| GET | `/admin/service-requests/{id}` | Admin | Get request details |
| PUT | `/admin/service-requests/{id}/status` | Admin | Update status |
| POST | `/admin/service-requests/bulk-status` | Admin | Bulk update status |
| DELETE | `/admin/service-requests/{id}` | Admin | Delete request |

### Car Management

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | `/admin/cars` | Admin | List cars |
| POST | `/admin/cars` | Admin | Create car |
| GET | `/admin/cars/{id}` | Admin | Get car details |
| PUT | `/admin/cars/{id}` | Admin | Update car |
| DELETE | `/admin/cars/{id}` | Admin | Delete car |
| POST | `/admin/cars/{id}/images` | Admin | Upload images |
| POST | `/admin/cars/{id}/content-images` | Admin | Upload content images |
| POST | `/admin/cars/{id}/documents` | Admin | Upload documents |
| POST | `/admin/cars/{id}/brochure` | Admin | Upload brochure |

### Blog Management

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | `/admin/blogs` | Admin | List blogs |
| POST | `/admin/blogs` | Admin | Create blog |
| GET | `/admin/blogs/{id}` | Admin | Get blog |
| PUT | `/admin/blogs/{id}` | Admin | Update blog |
| DELETE | `/admin/blogs/{id}` | Admin | Delete blog |
| POST | `/admin/blogs/upload-content-image` | Admin | Upload image |
| POST | `/admin/blogs/bulk-action` | Admin | Bulk actions |

### Category Management

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | `/admin/categories` | Admin | List categories |
| POST | `/admin/categories` | Admin | Create category |
| GET | `/admin/categories/{id}` | Admin | Get category |
| PUT | `/admin/categories/{id}` | Admin | Update category |
| DELETE | `/admin/categories/{id}` | Admin | Delete category |
| POST | `/admin/categories/bulk-action` | Admin | Bulk actions |
| POST | `/admin/categories/reorder` | Admin | Reorder categories |

### Used Car Management

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | `/admin/used-cars` | Admin | List used cars |
| POST | `/admin/used-cars` | Admin | Create used car |
| GET | `/admin/used-cars/{id}` | Admin | Get used car |
| PUT | `/admin/used-cars/{id}` | Admin | Update used car |
| DELETE | `/admin/used-cars/{id}` | Admin | Delete used car |
| GET | `/admin/used-cars/stats` | Admin | Get statistics |
| POST | `/admin/used-cars/{id}/media` | Admin | Upload media |
| DELETE | `/admin/used-cars/{carId}/media/{mediaId}` | Admin | Delete media |

### User Management

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | `/users` | Admin | List users |
| POST | `/users` | SuperAdmin | Create user |
| PUT | `/users/{id}` | SuperAdmin | Update user |
| DELETE | `/users/{id}` | SuperAdmin | Delete user |

### Brand Management

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| POST | `/admin/brands` | Admin | Create brand |
| PUT | `/admin/brands/{id}` | Admin | Update brand |
| DELETE | `/admin/brands/{id}` | Admin | Delete brand |
| PUT | `/admin/brands/{id}/toggle-status` | Admin | Toggle status |

### Accessory Management

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | `/admin/accessory-categories` | Admin | List categories |
| POST | `/admin/accessory-categories` | Admin | Create category |
| GET | `/admin/accessories` | Admin | List accessories |
| POST | `/admin/accessories` | Admin | Create accessory |
| GET | `/admin/cars/{carId}/accessories` | Admin | Get car accessories |
| POST | `/admin/cars/{carId}/accessories` | Admin | Link accessory to car |

### DOTM Admin

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | `/dotm/admin/dashboard` | DOTM | Get dashboard |
| GET | `/dotm/admin/requests` | DOTM | Get all requests |
| GET | `/dotm/admin/requests/{id}` | DOTM | Get request details |
| PUT | `/dotm/admin/requests/{id}` | Admin | Update request |
| PUT | `/dotm/admin/requests/{id}/status` | Admin | Update status |
| PUT | `/dotm/admin/requests/{id}/assign` | Admin | Assign request |
| GET | `/dotm/admin/documents` | DOTM | Get documents |
| PUT | `/dotm/admin/documents/{id}/verify` | Admin | Verify document |

### Cache Management

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| DELETE | `/dotm/admin/system/cache/clear` | SuperAdmin | Clear all cache |
| DELETE | `/dotm/admin/system/cache/clear/{type}` | SuperAdmin | Clear by type |
| DELETE | `/dotm/admin/system/cache/page/{page}` | SuperAdmin | Clear page cache |
| POST | `/dotm/admin/system/cache/optimize` | SuperAdmin | Optimize cache |
| DELETE | `/dotm/admin/system/cache/flush` | SuperAdmin | Flush cache |
| GET | `/dotm/admin/system/cache/stats` | SuperAdmin | Get cache stats |

---

## 📊 Common Query Parameters

### Pagination

```
?page=1&per_page=15
```

### Sorting

```
?sort_by=created_at&sort_order=desc
```

### Filtering

```
?status=pending&type=maintenance
```

### Search

```
?search=keyword
```

### Date Range

```
?from_date=2025-01-01&to_date=2025-01-31
```

---

## 🔑 Authentication Header

```http
Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGc...
```

---

## 📝 Common Request Examples

### Register User

```bash
curl -X POST http://localhost:8000/api/v1/register \
  -H "Content-Type: application/json" \
  -d '{
    "name": "John Doe",
    "email": "john@example.com",
    "username": "johndoe",
    "password": "SecurePass123!",
    "password_confirmation": "SecurePass123!"
  }'
```

### Login

```bash
curl -X POST http://localhost:8000/api/v1/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "john@example.com",
    "password": "SecurePass123!"
  }'
```

### Add Vehicle

```bash
curl -X POST http://localhost:8000/api/v1/vehicles \
  -H "Authorization: Bearer {token}" \
  -H "Content-Type: application/json" \
  -d '{
    "brand": "Toyota",
    "model": "Camry",
    "year": 2023,
    "fuel_type": "hybrid"
  }'
```

### Submit Maintenance Request

```bash
curl -X POST http://localhost:8000/api/v1/maintenance-requests \
  -H "Authorization: Bearer {token}" \
  -H "Content-Type: application/json" \
  -d '{
    "vehicle_id": 1,
    "full_name": "John Doe",
    "phone": "+1234567890",
    "email": "john@example.com",
    "address": "123 Main St",
    "workshop_type": "authorized",
    "service_category": "general",
    "preferred_contact": "phone",
    "agreement_signed": true
  }'
```

---

## 🎯 Rate Limits

| Endpoint Type | Limit | Window |
|---------------|-------|--------|
| Authentication | 5 requests | 1 minute |
| Public APIs | 60 requests | 1 minute |
| Authenticated APIs | 120 requests | 1 minute |
| Admin APIs | 300 requests | 1 minute |

---

## 📞 Support

- **API Documentation**: https://docs.siddhiivehicles.com
- **Technical Support**: api-support@siddhiivehicles.com
- **Emergency**: +1-800-SIDDHII

---

**Last Updated**: January 2025  
**API Version**: v1.2.0
