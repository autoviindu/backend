# Vehicle Management APIs

## 🚗 Overview

Vehicle Management APIs allow users to add, view, and manage their vehicles in the system.

**Base URL**: `/api/v1`  
**Authentication**: Required (JWT Bearer Token)

---

## 📋 Table of Contents

1. [Add Vehicle](#add-vehicle)
2. [List User Vehicles](#list-user-vehicles)
3. [Get Vehicle Details](#get-vehicle-details)
4. [Update Vehicle](#update-vehicle)
5. [Delete Vehicle](#delete-vehicle)

---

## Add Vehicle

Add a new vehicle to the user's account.

### Endpoint

```http
POST /api/v1/vehicles
```

### Headers

```http
Authorization: Bearer {token}
Content-Type: application/json
Accept: application/json
```

### Request Body

```json
{
  "brand": "Toyota",
  "model": "Camry",
  "year": 2023,
  "registration_number": "ABC-1234",
  "fuel_type": "hybrid",
  "vin": "1HGBH41JXMN109186",
  "color": "Silver",
  "mileage": 15000,
  "purchase_date": "2023-01-15",
  "notes": "Company car"
}
```

### Request Parameters

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| brand | string | Yes | Vehicle brand/manufacturer (max: 100) |
| model | string | Yes | Vehicle model (max: 100) |
| year | integer | Yes | Manufacturing year (1900-current year) |
| registration_number | string | No | Vehicle registration/license plate |
| fuel_type | string | No | `petrol`, `diesel`, `electric`, `hybrid`, `cng`, `lpg` |
| vin | string | No | Vehicle Identification Number (17 characters) |
| color | string | No | Vehicle color |
| mileage | integer | No | Current mileage/odometer reading |
| purchase_date | date | No | Date of purchase (YYYY-MM-DD) |
| notes | string | No | Additional notes |

### Success Response

**Code**: `201 Created`

```json
{
  "success": true,
  "message": "Vehicle added successfully",
  "data": {
    "id": 1,
    "user_id": 1,
    "brand": "Toyota",
    "model": "Camry",
    "year": 2023,
    "registration_number": "ABC-1234",
    "fuel_type": "hybrid",
    "vin": "1HGBH41JXMN109186",
    "color": "Silver",
    "mileage": 15000,
    "purchase_date": "2023-01-15",
    "notes": "Company car",
    "created_at": "2025-01-15T10:30:00.000000Z",
    "updated_at": "2025-01-15T10:30:00.000000Z"
  }
}
```

### Error Response

**Code**: `422 Unprocessable Entity`

```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "brand": ["The brand field is required."],
    "year": ["The year must be between 1900 and 2025."],
    "vin": ["The vin must be 17 characters."]
  }
}
```

### Example Request

```bash
curl -X POST http://localhost:8000/api/v1/vehicles \
  -H "Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGc..." \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "brand": "Toyota",
    "model": "Camry",
    "year": 2023,
    "fuel_type": "hybrid"
  }'
```

---

## List User Vehicles

Retrieve all vehicles belonging to the authenticated user.

### Endpoint

```http
GET /api/v1/vehicles
```

### Headers

```http
Authorization: Bearer {token}
Accept: application/json
```

### Query Parameters

| Parameter | Type | Description |
|-----------|------|-------------|
| page | integer | Page number (default: 1) |
| per_page | integer | Items per page (default: 15, max: 100) |
| sort_by | string | Sort field: `created_at`, `brand`, `year` (default: `created_at`) |
| sort_order | string | Sort order: `asc`, `desc` (default: `desc`) |

### Success Response

**Code**: `200 OK`

```json
{
  "success": true,
  "data": {
    "current_page": 1,
    "data": [
      {
        "id": 1,
        "user_id": 1,
        "brand": "Toyota",
        "model": "Camry",
        "year": 2023,
        "registration_number": "ABC-1234",
        "fuel_type": "hybrid",
        "color": "Silver",
        "mileage": 15000,
        "created_at": "2025-01-15T10:30:00.000000Z"
      },
      {
        "id": 2,
        "user_id": 1,
        "brand": "Honda",
        "model": "Civic",
        "year": 2022,
        "registration_number": "XYZ-5678",
        "fuel_type": "petrol",
        "color": "Blue",
        "mileage": 25000,
        "created_at": "2025-01-10T14:20:00.000000Z"
      }
    ],
    "total": 2,
    "per_page": 15,
    "current_page": 1,
    "last_page": 1,
    "from": 1,
    "to": 2
  }
}
```

### Example Request

```bash
curl -X GET "http://localhost:8000/api/v1/vehicles?page=1&per_page=10" \
  -H "Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGc..." \
  -H "Accept: application/json"
```

---

## Get Vehicle Details

Retrieve detailed information about a specific vehicle.

### Endpoint

```http
GET /api/v1/vehicles/{id}
```

### Headers

```http
Authorization: Bearer {token}
Accept: application/json
```

### URL Parameters

| Parameter | Type | Description |
|-----------|------|-------------|
| id | integer | Vehicle ID |

### Success Response

**Code**: `200 OK`

```json
{
  "success": true,
  "data": {
    "id": 1,
    "user_id": 1,
    "brand": "Toyota",
    "model": "Camry",
    "year": 2023,
    "registration_number": "ABC-1234",
    "fuel_type": "hybrid",
    "vin": "1HGBH41JXMN109186",
    "color": "Silver",
    "mileage": 15000,
    "purchase_date": "2023-01-15",
    "notes": "Company car",
    "created_at": "2025-01-15T10:30:00.000000Z",
    "updated_at": "2025-01-15T10:30:00.000000Z",
    "service_requests": [
      {
        "id": 1,
        "type": "maintenance",
        "request_number": "MNT-2025-0001",
        "status": "pending",
        "created_at": "2025-01-16T09:00:00.000000Z"
      }
    ],
    "service_history_count": 5,
    "last_service_date": "2024-12-15"
  }
}
```

### Error Response

**Code**: `404 Not Found`

```json
{
  "success": false,
  "message": "Vehicle not found"
}
```

**Code**: `403 Forbidden`

```json
{
  "success": false,
  "message": "You do not have permission to access this vehicle"
}
```

### Example Request

```bash
curl -X GET http://localhost:8000/api/v1/vehicles/1 \
  -H "Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGc..." \
  -H "Accept: application/json"
```

---

## Update Vehicle

Update vehicle information.

### Endpoint

```http
PUT /api/v1/vehicles/{id}
```

### Headers

```http
Authorization: Bearer {token}
Content-Type: application/json
Accept: application/json
```

### Request Body

```json
{
  "mileage": 16500,
  "color": "Pearl White",
  "notes": "Updated company car - new paint"
}
```

### Request Parameters

All parameters from [Add Vehicle](#add-vehicle) are available. Only include fields you want to update.

### Success Response

**Code**: `200 OK`

```json
{
  "success": true,
  "message": "Vehicle updated successfully",
  "data": {
    "id": 1,
    "user_id": 1,
    "brand": "Toyota",
    "model": "Camry",
    "year": 2023,
    "registration_number": "ABC-1234",
    "fuel_type": "hybrid",
    "vin": "1HGBH41JXMN109186",
    "color": "Pearl White",
    "mileage": 16500,
    "purchase_date": "2023-01-15",
    "notes": "Updated company car - new paint",
    "created_at": "2025-01-15T10:30:00.000000Z",
    "updated_at": "2025-01-20T14:45:00.000000Z"
  }
}
```

### Example Request

```bash
curl -X PUT http://localhost:8000/api/v1/vehicles/1 \
  -H "Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGc..." \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "mileage": 16500,
    "color": "Pearl White"
  }'
```

---

## Delete Vehicle

Delete a vehicle from the user's account.

### Endpoint

```http
DELETE /api/v1/vehicles/{id}
```

### Headers

```http
Authorization: Bearer {token}
Accept: application/json
```

### Success Response

**Code**: `200 OK`

```json
{
  "success": true,
  "message": "Vehicle deleted successfully"
}
```

### Error Response

**Code**: `409 Conflict`

```json
{
  "success": false,
  "message": "Cannot delete vehicle with active service requests"
}
```

### Example Request

```bash
curl -X DELETE http://localhost:8000/api/v1/vehicles/1 \
  -H "Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGc..." \
  -H "Accept: application/json"
```

---

## Fuel Type Reference

| Value | Description |
|-------|-------------|
| petrol | Gasoline/Petrol engine |
| diesel | Diesel engine |
| electric | Battery Electric Vehicle (BEV) |
| hybrid | Hybrid Electric Vehicle (HEV) |
| cng | Compressed Natural Gas |
| lpg | Liquefied Petroleum Gas |

---

## Vehicle Validation Rules

### Brand & Model
- Required fields
- Maximum 100 characters
- Alphanumeric with spaces and hyphens

### Year
- Required
- Integer between 1900 and current year + 1
- Example: For 2025, valid range is 1900-2026

### Registration Number
- Optional
- Maximum 20 characters
- Alphanumeric with hyphens

### VIN (Vehicle Identification Number)
- Optional
- Exactly 17 characters
- Alphanumeric (excludes I, O, Q)
- Unique per vehicle

### Mileage
- Optional
- Integer, minimum 0
- Maximum 9,999,999

### Purchase Date
- Optional
- Valid date format (YYYY-MM-DD)
- Cannot be in the future

---

## Common Use Cases

### 1. Add Multiple Vehicles

```javascript
const vehicles = [
  { brand: 'Toyota', model: 'Camry', year: 2023, fuel_type: 'hybrid' },
  { brand: 'Honda', model: 'Civic', year: 2022, fuel_type: 'petrol' }
];

for (const vehicle of vehicles) {
  await axios.post('/api/v1/vehicles', vehicle, {
    headers: { 'Authorization': `Bearer ${token}` }
  });
}
```

### 2. Update Mileage After Service

```javascript
const updateMileage = async (vehicleId, newMileage) => {
  await axios.put(`/api/v1/vehicles/${vehicleId}`, {
    mileage: newMileage
  }, {
    headers: { 'Authorization': `Bearer ${token}` }
  });
};
```

### 3. Get Vehicle with Service History

```javascript
const getVehicleDetails = async (vehicleId) => {
  const response = await axios.get(`/api/v1/vehicles/${vehicleId}`, {
    headers: { 'Authorization': `Bearer ${token}` }
  });
  
  return {
    vehicle: response.data.data,
    serviceHistory: response.data.data.service_requests
  };
};
```

---

## Integration Example

### Complete Vehicle Management Flow

```javascript
class VehicleManager {
  constructor(apiToken) {
    this.token = apiToken;
    this.baseURL = 'http://localhost:8000/api/v1';
  }

  async addVehicle(vehicleData) {
    const response = await axios.post(
      `${this.baseURL}/vehicles`,
      vehicleData,
      { headers: { 'Authorization': `Bearer ${this.token}` } }
    );
    return response.data.data;
  }

  async getVehicles() {
    const response = await axios.get(
      `${this.baseURL}/vehicles`,
      { headers: { 'Authorization': `Bearer ${this.token}` } }
    );
    return response.data.data.data;
  }

  async updateVehicle(vehicleId, updates) {
    const response = await axios.put(
      `${this.baseURL}/vehicles/${vehicleId}`,
      updates,
      { headers: { 'Authorization': `Bearer ${this.token}` } }
    );
    return response.data.data;
  }

  async deleteVehicle(vehicleId) {
    await axios.delete(
      `${this.baseURL}/vehicles/${vehicleId}`,
      { headers: { 'Authorization': `Bearer ${this.token}` } }
    );
  }
}

// Usage
const manager = new VehicleManager('your-jwt-token');

// Add vehicle
const newVehicle = await manager.addVehicle({
  brand: 'Toyota',
  model: 'Camry',
  year: 2023,
  fuel_type: 'hybrid'
});

// Get all vehicles
const vehicles = await manager.getVehicles();

// Update vehicle
await manager.updateVehicle(newVehicle.id, { mileage: 15000 });

// Delete vehicle
await manager.deleteVehicle(newVehicle.id);
```

---

## Error Handling

### Common Errors

```javascript
try {
  await axios.post('/api/v1/vehicles', vehicleData, {
    headers: { 'Authorization': `Bearer ${token}` }
  });
} catch (error) {
  if (error.response) {
    switch (error.response.status) {
      case 401:
        console.error('Unauthorized - Invalid token');
        break;
      case 422:
        console.error('Validation errors:', error.response.data.errors);
        break;
      case 404:
        console.error('Vehicle not found');
        break;
      case 403:
        console.error('Access denied');
        break;
      default:
        console.error('Server error');
    }
  }
}
```

---

## Best Practices

### 1. Data Validation
- Always validate data on frontend before submission
- Handle validation errors gracefully
- Display user-friendly error messages

### 2. Mileage Tracking
- Update mileage after each service
- Validate mileage increases (cannot decrease)
- Track service intervals based on mileage

### 3. VIN Validation
- Validate VIN format before submission
- Check VIN uniqueness
- Use VIN for vehicle identification in services

### 4. Security
- Never expose JWT tokens in logs
- Implement token refresh mechanism
- Handle 401 errors by redirecting to login

---

## Testing

### Postman Collection

```json
{
  "info": {
    "name": "Vehicle Management",
    "schema": "https://schema.getpostman.com/json/collection/v2.1.0/collection.json"
  },
  "item": [
    {
      "name": "Add Vehicle",
      "request": {
        "method": "POST",
        "url": "{{base_url}}/api/v1/vehicles",
        "header": [
          {
            "key": "Authorization",
            "value": "Bearer {{token}}"
          }
        ],
        "body": {
          "mode": "raw",
          "raw": "{\n  \"brand\": \"Toyota\",\n  \"model\": \"Camry\",\n  \"year\": 2023,\n  \"fuel_type\": \"hybrid\"\n}"
        }
      }
    }
  ]
}
```

---

## Support

For vehicle management API issues:
- **Email**: api-support@siddhiivehicles.com
- **Documentation**: https://docs.siddhiivehicles.com

---

**Next**: [New Cars APIs](./09-NEW-CARS-API.md)
