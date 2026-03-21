# Service Request APIs

## 🔧 Overview

Service Request APIs allow users to submit and manage various vehicle service requests including maintenance, parts, insurance, and other services.

**Base URL**: `/api/v1`  
**Authentication**: Required (JWT Bearer Token)

---

## 📋 Table of Contents

1. [Maintenance & Repairs](#maintenance--repairs)
2. [Parts & Accessories](#parts--accessories)
3. [Insurance & Financing](#insurance--financing)
4. [Other Services](#other-services)
5. [Vehicle Finance Requests](#vehicle-finance-requests)
6. [Admin Service Management](#admin-service-management)

---

## Maintenance & Repairs

Submit and manage vehicle maintenance and repair service requests.

### Submit Maintenance Request

```http
POST /api/v1/maintenance-requests
```

#### Headers

```http
Authorization: Bearer {token}
Content-Type: application/json
```

#### Request Body

```json
{
  "vehicle_id": 1,
  "full_name": "John Doe",
  "phone": "+1234567890",
  "email": "john@example.com",
  "address": "123 Main Street, New York, NY 10001",
  "workshop_type": "authorized",
  "service_category": "general",
  "service_description": "Regular maintenance and oil change",
  "preferred_date": "2025-02-15",
  "preferred_time": "10:00",
  "preferred_contact": "phone",
  "additional_notes": "Please call before arriving",
  "agreement_signed": true
}
```

#### Request Parameters

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| vehicle_id | integer | Yes | ID of the vehicle |
| full_name | string | Yes | Customer full name |
| phone | string | Yes | Contact phone number |
| email | string | Yes | Contact email |
| address | string | Yes | Service location address |
| workshop_type | string | Yes | `authorized`, `local`, `mobile` |
| service_category | string | Yes | `general`, `engine`, `transmission`, `brakes`, `electrical`, `body`, `other` |
| service_description | string | No | Detailed description |
| preferred_date | date | No | Preferred service date (YYYY-MM-DD) |
| preferred_time | string | No | Preferred time (HH:MM) |
| preferred_contact | string | Yes | `phone`, `email`, `both` |
| additional_notes | string | No | Additional information |
| agreement_signed | boolean | Yes | Terms agreement (must be true) |

#### Success Response

**Code**: `201 Created`

```json
{
  "success": true,
  "message": "Maintenance request submitted successfully",
  "data": {
    "id": 1,
    "request_number": "MNT-2025-0001",
    "vehicle_id": 1,
    "full_name": "John Doe",
    "phone": "+1234567890",
    "email": "john@example.com",
    "workshop_type": "authorized",
    "service_category": "general",
    "status": "pending",
    "preferred_date": "2025-02-15",
    "preferred_time": "10:00",
    "created_at": "2025-01-15T10:30:00.000000Z",
    "vehicle": {
      "id": 1,
      "brand": "Toyota",
      "model": "Camry",
      "year": 2023,
      "registration_number": "ABC-1234"
    }
  }
}
```

#### Error Response

**Code**: `422 Unprocessable Entity`

```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "vehicle_id": ["The selected vehicle is invalid"],
    "agreement_signed": ["You must agree to the terms and conditions"]
  }
}
```

### List Maintenance Requests

```http
GET /api/v1/maintenance-requests
```

#### Query Parameters

| Parameter | Type | Description |
|-----------|------|-------------|
| status | string | Filter by status: `pending`, `in_progress`, `completed`, `cancelled` |
| page | integer | Page number (default: 1) |
| per_page | integer | Items per page (default: 15) |

#### Success Response

```json
{
  "success": true,
  "data": {
    "current_page": 1,
    "data": [
      {
        "id": 1,
        "request_number": "MNT-2025-0001",
        "vehicle_id": 1,
        "full_name": "John Doe",
        "status": "pending",
        "service_category": "general",
        "created_at": "2025-01-15T10:30:00.000000Z",
        "vehicle": {
          "brand": "Toyota",
          "model": "Camry",
          "year": 2023
        }
      }
    ],
    "total": 10,
    "per_page": 15,
    "last_page": 1
  }
}
```

### Get Maintenance Request Details

```http
GET /api/v1/maintenance-requests/{id}
```

#### Success Response

```json
{
  "success": true,
  "data": {
    "id": 1,
    "request_number": "MNT-2025-0001",
    "vehicle_id": 1,
    "full_name": "John Doe",
    "phone": "+1234567890",
    "email": "john@example.com",
    "address": "123 Main Street, New York, NY 10001",
    "workshop_type": "authorized",
    "service_category": "general",
    "service_description": "Regular maintenance and oil change",
    "status": "pending",
    "preferred_date": "2025-02-15",
    "preferred_time": "10:00",
    "preferred_contact": "phone",
    "additional_notes": "Please call before arriving",
    "created_at": "2025-01-15T10:30:00.000000Z",
    "updated_at": "2025-01-15T10:30:00.000000Z",
    "vehicle": {
      "id": 1,
      "brand": "Toyota",
      "model": "Camry",
      "year": 2023,
      "registration_number": "ABC-1234",
      "fuel_type": "hybrid"
    }
  }
}
```

### Get Related Blogs

```http
GET /api/v1/maintenance-and-repairs/blogs
```

Returns maintenance-related blog articles.

---

## Parts & Accessories

Submit and manage parts and accessories requests.

### Submit Parts Request

```http
POST /api/v1/parts-requests
```

#### Request Body

```json
{
  "vehicle_id": 1,
  "full_name": "John Doe",
  "phone": "+1234567890",
  "email": "john@example.com",
  "address": "123 Main Street, New York, NY 10001",
  "part_type": "genuine",
  "part_category": "engine",
  "part_name": "Oil Filter",
  "part_number": "90915-YZZF2",
  "quantity": 2,
  "delivery_method": "pickup",
  "preferred_contact": "phone",
  "additional_notes": "Need urgently",
  "agreement_signed": true
}
```

#### Request Parameters

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| vehicle_id | integer | Yes | ID of the vehicle |
| full_name | string | Yes | Customer full name |
| phone | string | Yes | Contact phone number |
| email | string | Yes | Contact email |
| address | string | Yes | Delivery/pickup address |
| part_type | string | Yes | `genuine`, `aftermarket`, `oem` |
| part_category | string | Yes | `engine`, `transmission`, `brakes`, `electrical`, `body`, `interior`, `accessories`, `other` |
| part_name | string | Yes | Name of the part |
| part_number | string | No | Manufacturer part number |
| quantity | integer | Yes | Quantity needed (min: 1) |
| delivery_method | string | Yes | `pickup`, `delivery` |
| preferred_contact | string | Yes | `phone`, `email`, `both` |
| additional_notes | string | No | Additional information |
| agreement_signed | boolean | Yes | Terms agreement |

#### Success Response

**Code**: `201 Created`

```json
{
  "success": true,
  "message": "Parts request submitted successfully",
  "data": {
    "id": 1,
    "request_number": "PRT-2025-0001",
    "vehicle_id": 1,
    "full_name": "John Doe",
    "part_type": "genuine",
    "part_category": "engine",
    "part_name": "Oil Filter",
    "quantity": 2,
    "status": "pending",
    "created_at": "2025-01-15T10:30:00.000000Z"
  }
}
```

### List Parts Requests

```http
GET /api/v1/parts-requests
```

### Get Parts Request Details

```http
GET /api/v1/parts-requests/{id}
```

---

## Insurance & Financing

Submit and manage insurance and financing requests.

### Submit Insurance Request

```http
POST /api/v1/insurance-requests
```

#### Request Body

```json
{
  "vehicle_id": 1,
  "full_name": "John Doe",
  "phone": "+1234567890",
  "email": "john@example.com",
  "address": "123 Main Street, New York, NY 10001",
  "insurance_type": "comprehensive",
  "coverage_amount": 50000.00,
  "current_insurance": "State Farm",
  "policy_expiry": "2025-12-31",
  "preferred_contact": "email",
  "additional_notes": "Looking for best rates",
  "agreement_signed": true,
  "vehicle_brand": "Toyota",
  "vehicle_model": "Camry",
  "vehicle_year": 2023,
  "vehicle_registration": "ABC-1234"
}
```

#### Request Parameters

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| vehicle_id | integer | No | ID of existing vehicle |
| full_name | string | Yes | Customer full name |
| phone | string | Yes | Contact phone number |
| email | string | Yes | Contact email |
| address | string | Yes | Address |
| insurance_type | string | Yes | `comprehensive`, `third_party`, `collision`, `liability` |
| coverage_amount | decimal | No | Desired coverage amount |
| current_insurance | string | No | Current insurance provider |
| policy_expiry | date | No | Current policy expiry date |
| preferred_contact | string | Yes | `phone`, `email`, `both` |
| additional_notes | string | No | Additional information |
| agreement_signed | boolean | Yes | Terms agreement |
| vehicle_brand | string | Conditional | Required if vehicle_id not provided |
| vehicle_model | string | Conditional | Required if vehicle_id not provided |
| vehicle_year | integer | Conditional | Required if vehicle_id not provided |
| vehicle_registration | string | No | Vehicle registration number |

#### Success Response

**Code**: `201 Created`

```json
{
  "success": true,
  "message": "Insurance request submitted successfully",
  "data": {
    "id": 1,
    "request_number": "INS-2025-0001",
    "vehicle_id": 1,
    "full_name": "John Doe",
    "insurance_type": "comprehensive",
    "coverage_amount": 50000.00,
    "status": "pending",
    "created_at": "2025-01-15T10:30:00.000000Z"
  }
}
```

### List Insurance Requests

```http
GET /api/v1/insurance-requests
```

### Get Insurance Request Details

```http
GET /api/v1/insurance-requests/{id}
```

---

## Other Services

Submit requests for other vehicle-related services.

### Submit Other Service Request

```http
POST /api/v1/other-service-requests
```

#### Request Body

```json
{
  "vehicle_id": 1,
  "full_name": "John Doe",
  "phone": "+1234567890",
  "email": "john@example.com",
  "address": "123 Main Street, New York, NY 10001",
  "service_type": "towing",
  "service_description": "Need towing service from downtown to garage",
  "preferred_date": "2025-02-15",
  "preferred_time": "14:00",
  "preferred_contact": "phone",
  "additional_notes": "Vehicle won't start",
  "agreement_signed": true,
  "vehicle_brand": "Toyota",
  "vehicle_model": "Camry",
  "vehicle_year": 2023
}
```

#### Request Parameters

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| vehicle_id | integer | No | ID of existing vehicle |
| full_name | string | Yes | Customer full name |
| phone | string | Yes | Contact phone number |
| email | string | Yes | Contact email |
| address | string | Yes | Service location |
| service_type | string | Yes | `towing`, `roadside_assistance`, `inspection`, `registration`, `customization`, `detailing`, `other` |
| service_description | string | Yes | Detailed description |
| preferred_date | date | No | Preferred date |
| preferred_time | string | No | Preferred time |
| preferred_contact | string | Yes | `phone`, `email`, `both` |
| additional_notes | string | No | Additional information |
| agreement_signed | boolean | Yes | Terms agreement |
| vehicle_brand | string | Conditional | Required if vehicle_id not provided |
| vehicle_model | string | Conditional | Required if vehicle_id not provided |
| vehicle_year | integer | Conditional | Required if vehicle_id not provided |

#### Success Response

**Code**: `201 Created`

```json
{
  "success": true,
  "message": "Service request submitted successfully",
  "data": {
    "id": 1,
    "request_number": "SRV-2025-0001",
    "vehicle_id": 1,
    "full_name": "John Doe",
    "service_type": "towing",
    "status": "pending",
    "created_at": "2025-01-15T10:30:00.000000Z"
  }
}
```

### List Other Service Requests

```http
GET /api/v1/other-service-requests
```

### Get Other Service Request Details

```http
GET /api/v1/other-service-requests/{id}
```

---

## Vehicle Finance Requests

Submit and manage vehicle financing requests.

### Submit Finance Request

```http
POST /api/v1/finance-requests
```

#### Request Body

```json
{
  "vehicle_id": 1,
  "full_name": "John Doe",
  "phone": "+1234567890",
  "email": "john@example.com",
  "address": "123 Main Street, New York, NY 10001",
  "employment_status": "employed",
  "monthly_income": 5000.00,
  "down_payment": 10000.00,
  "loan_term": 60,
  "preferred_contact": "email",
  "additional_notes": "First time buyer",
  "agreement_signed": true
}
```

#### Request Parameters

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| vehicle_id | integer | Yes | ID of the vehicle |
| full_name | string | Yes | Customer full name |
| phone | string | Yes | Contact phone number |
| email | string | Yes | Contact email |
| address | string | Yes | Residential address |
| employment_status | string | Yes | `employed`, `self_employed`, `retired`, `student` |
| monthly_income | decimal | Yes | Monthly income amount |
| down_payment | decimal | No | Down payment amount |
| loan_term | integer | Yes | Loan term in months (12, 24, 36, 48, 60, 72) |
| preferred_contact | string | Yes | `phone`, `email`, `both` |
| additional_notes | string | No | Additional information |
| agreement_signed | boolean | Yes | Terms agreement |

#### Success Response

**Code**: `201 Created`

```json
{
  "success": true,
  "message": "Finance request submitted successfully",
  "data": {
    "id": 1,
    "request_number": "FIN-2025-0001",
    "vehicle_id": 1,
    "full_name": "John Doe",
    "employment_status": "employed",
    "monthly_income": 5000.00,
    "loan_term": 60,
    "status": "pending",
    "created_at": "2025-01-15T10:30:00.000000Z"
  }
}
```

### List Finance Requests

```http
GET /api/v1/finance-requests
```

### Get Finance Request Details

```http
GET /api/v1/finance-requests/{id}
```

---

## Admin Service Management

Admin endpoints for managing all service requests.

### Get All Service Requests

```http
GET /api/v1/admin/service-requests
```

**Authentication**: Admin/SuperAdmin required

#### Query Parameters

| Parameter | Type | Description |
|-----------|------|-------------|
| type | string | Filter by type: `maintenance`, `parts`, `insurance`, `other`, `finance` |
| status | string | Filter by status |
| search | string | Search by name, email, phone, request number |
| from_date | date | Filter from date |
| to_date | date | Filter to date |
| page | integer | Page number |
| per_page | integer | Items per page |

#### Success Response

```json
{
  "success": true,
  "data": {
    "current_page": 1,
    "data": [
      {
        "id": 1,
        "request_number": "MNT-2025-0001",
        "type": "maintenance",
        "full_name": "John Doe",
        "email": "john@example.com",
        "phone": "+1234567890",
        "status": "pending",
        "created_at": "2025-01-15T10:30:00.000000Z",
        "user": {
          "id": 1,
          "name": "John Doe",
          "email": "john@example.com"
        }
      }
    ],
    "total": 50,
    "per_page": 15,
    "last_page": 4
  }
}
```

### Get Service Request Statistics

```http
GET /api/v1/admin/service-requests/stats
```

#### Success Response

```json
{
  "success": true,
  "data": {
    "total_requests": 150,
    "pending": 45,
    "in_progress": 30,
    "completed": 70,
    "cancelled": 5,
    "by_type": {
      "maintenance": 60,
      "parts": 40,
      "insurance": 30,
      "other": 15,
      "finance": 5
    },
    "recent_requests": [...]
  }
}
```

### Update Service Request Status

```http
PUT /api/v1/admin/service-requests/{id}/status
```

#### Request Body

```json
{
  "status": "in_progress",
  "admin_notes": "Assigned to technician John"
}
```

#### Success Response

```json
{
  "success": true,
  "message": "Status updated successfully",
  "data": {
    "id": 1,
    "status": "in_progress",
    "admin_notes": "Assigned to technician John",
    "updated_at": "2025-01-15T11:00:00.000000Z"
  }
}
```

### Bulk Update Status

```http
POST /api/v1/admin/service-requests/bulk-status
```

#### Request Body

```json
{
  "request_ids": [1, 2, 3],
  "status": "completed"
}
```

### Delete Service Request

```http
DELETE /api/v1/admin/service-requests/{id}
```

---

## Status Values

| Status | Description |
|--------|-------------|
| pending | Request submitted, awaiting review |
| in_progress | Request being processed |
| completed | Request fulfilled |
| cancelled | Request cancelled by user or admin |

---

## Example Workflow

```javascript
// 1. Submit maintenance request
const response = await axios.post('/api/v1/maintenance-requests', {
  vehicle_id: 1,
  full_name: 'John Doe',
  phone: '+1234567890',
  email: 'john@example.com',
  address: '123 Main St',
  workshop_type: 'authorized',
  service_category: 'general',
  preferred_contact: 'phone',
  agreement_signed: true
}, {
  headers: {
    'Authorization': `Bearer ${token}`
  }
});

// 2. Check request status
const status = await axios.get(`/api/v1/maintenance-requests/${response.data.data.id}`, {
  headers: {
    'Authorization': `Bearer ${token}`
  }
});

// 3. List all my requests
const myRequests = await axios.get('/api/v1/maintenance-requests', {
  headers: {
    'Authorization': `Bearer ${token}`
  }
});
```

---

## Support

For service request API issues:
- **Email**: api-support@siddhiivehicles.com

---

**Next**: [DOTM Services APIs](./12-DOTM-API.md)
