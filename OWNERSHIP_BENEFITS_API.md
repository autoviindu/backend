# Ownership Benefits API Documentation

## Overview
Ownership benefits system for managing car ownership perks (warranty, free service, roadside assistance, etc.)

## Endpoints

### 1. List All Ownership Benefits
```http
GET /api/v1/ownership-benefits
Authorization: Bearer {jwt_token}
```

**Response:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "name": "Warranty",
      "description": "Comprehensive warranty coverage",
      "default_duration": "3 years or 100,000 km",
      "sort_order": 0,
      "is_active": true
    },
    {
      "id": 2,
      "name": "Free Service",
      "description": "Complimentary service package",
      "default_duration": "2 years or 40,000 km",
      "sort_order": 1,
      "is_active": true
    },
    {
      "id": 3,
      "name": "Roadside Assistance",
      "description": "24/7 emergency support",
      "default_duration": "Yes",
      "sort_order": 2,
      "is_active": true
    }
  ]
}
```

### 2. Create Ownership Benefit
```http
POST /api/v1/ownership-benefits
Authorization: Bearer {jwt_token}
Content-Type: application/json
```

**Request:**
```json
{
  "name": "Warranty",
  "description": "Comprehensive warranty coverage for your vehicle",
  "default_duration": "3 years or 100,000 km",
  "sort_order": 0,
  "is_active": true
}
```

**Response:**
```json
{
  "success": true,
  "message": "Ownership benefit created successfully",
  "data": {
    "id": 1,
    "name": "Warranty",
    "default_duration": "3 years or 100,000 km",
    "sort_order": 0,
    "is_active": true
  }
}
```

### 3. Get Single Ownership Benefit
```http
GET /api/v1/ownership-benefits/{id}
Authorization: Bearer {jwt_token}
```

**Response:**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "name": "Warranty",
    "default_duration": "3 years or 100,000 km",
    "sort_order": 0,
    "is_active": true
  }
}
```

### 4. Update Ownership Benefit
```http
PUT /api/v1/ownership-benefits/{id}
Authorization: Bearer {jwt_token}
Content-Type: application/json
```

**Request:**
```json
{
  "name": "Extended Warranty",
  "default_duration": "5 years or 150,000 km",
  "is_active": true
}
```

**Response:**
```json
{
  "success": true,
  "message": "Ownership benefit updated successfully",
  "data": {
    "id": 1,
    "name": "Extended Warranty",
    "default_duration": "5 years or 150,000 km",
    "sort_order": 0,
    "is_active": true
  }
}
```

### 5. Delete Ownership Benefit
```http
DELETE /api/v1/ownership-benefits/{id}
Authorization: Bearer {jwt_token}
```

**Response:**
```json
{
  "success": true,
  "message": "Ownership benefit deleted successfully"
}
```

## Validation Rules

### Create/Update
- `name`: required (create), string, max 255 chars, unique
- `description`: optional, text
- `default_duration`: optional, string, max 100 chars (can be "Yes", "No", or duration like "3 years")
- `sort_order`: optional, integer
- `is_active`: optional, boolean

## Common Ownership Benefits Examples

```json
[
  {
    "name": "Warranty",
    "description": "Comprehensive warranty coverage for your vehicle",
    "default_duration": "3 years or 100,000 km"
  },
  {
    "name": "Free Service",
    "description": "Complimentary periodic maintenance service",
    "default_duration": "2 years or 40,000 km"
  },
  {
    "name": "Roadside Assistance",
    "description": "24/7 emergency roadside support",
    "default_duration": "Yes"
  },
  {
    "name": "Extended Warranty",
    "description": "Additional warranty coverage beyond standard",
    "default_duration": "5 years or 150,000 km"
  },
  {
    "name": "Battery Warranty",
    "description": "Electric vehicle battery warranty",
    "default_duration": "8 years or 160,000 km"
  },
  {
    "name": "Free Insurance",
    "description": "Complimentary first year insurance",
    "default_duration": "Yes"
  },
  {
    "name": "Exchange Offer",
    "description": "Trade-in your old vehicle",
    "default_duration": "Yes"
  }
]
```

## Linking Benefits to Cars

### 1. Get Car Benefits
```http
GET /api/v1/admin/cars/{carId}/ownership-benefits
Authorization: Bearer {jwt_token}
```

**Response:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "name": "Warranty",
      "description": "Comprehensive warranty coverage",
      "default_duration": "3 years or 100,000 km",
      "custom_duration": "5 years or 150,000 km",
      "notes": "Extended warranty package"
    }
  ]
}
```

### 2. Attach Benefits to Car
```http
POST /api/v1/admin/cars/{carId}/ownership-benefits
Authorization: Bearer {jwt_token}
Content-Type: application/json
```

**Request:**
```json
{
  "benefits": [
    {
      "ownership_benefit_id": 1,
      "custom_duration": "5 years or 150,000 km",
      "notes": "Extended warranty package"
    },
    {
      "ownership_benefit_id": 2,
      "custom_duration": null,
      "notes": null
    }
  ]
}
```

**Response:**
```json
{
  "success": true,
  "message": "Benefits attached to car successfully"
}
```

### 3. Update Car Benefit
```http
PUT /api/v1/admin/cars/{carId}/ownership-benefits/{benefitId}
Authorization: Bearer {jwt_token}
Content-Type: application/json
```

**Request:**
```json
{
  "custom_duration": "7 years or 200,000 km",
  "notes": "Premium extended warranty"
}
```

**Response:**
```json
{
  "success": true,
  "message": "Car benefit updated successfully"
}
```

### 4. Detach Benefit from Car
```http
DELETE /api/v1/admin/cars/{carId}/ownership-benefits/{benefitId}
Authorization: Bearer {jwt_token}
```

**Response:**
```json
{
  "success": true,
  "message": "Benefit detached from car successfully"
}
```

## Error Responses

### 404 Not Found
```json
{
  "success": false,
  "message": "Ownership benefit not found"
}
```

### 422 Validation Error
```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "name": ["The name field is required."]
  }
}
```

### 401 Unauthorized
```json
{
  "message": "Unauthenticated."
}
```
