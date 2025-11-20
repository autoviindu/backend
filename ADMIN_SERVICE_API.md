# Admin Service Requests API Documentation

## Overview
Comprehensive admin API for managing all service requests (Maintenance, Parts, Insurance, Other Services) with filtering, search, stats, and status updates.

**Base URL:** `/api/v1/admin/service-requests`

**Authentication:** JWT token with admin privileges (`ability:view`)

---

## Endpoints

### 1. Get All Service Requests
**GET** `/api/v1/admin/service-requests`

Returns all service requests with complete details in one response.

**Query Parameters:**
- `service_type` (optional): `all`, `maintenance`, `parts`, `insurance`, `other`
- `status` (optional): `all`, `new`, `in_review`, `approved`, `completed`, `rejected`
- `search` (optional): Search by user name, email, vehicle brand/model, notes
- `date_from` (optional): Filter from date (YYYY-MM-DD)
- `date_to` (optional): Filter to date (YYYY-MM-DD)
- `per_page` (optional): Items per page (default: 15, max: 100)
- `page` (optional): Page number

**Response:**
```json
{
  "data": [
    {
      "id": 1,
      "service_type": "maintenance",
      "status": "new",
      "preferred_contact": "phone",
      "pickup_required": true,
      "delivery_method": null,
      "notes": "Urgent service needed",
      "created_at": "2025-11-04 10:00:00",
      "updated_at": "2025-11-04 10:00:00",
      "user": {
        "id": 1,
        "name": "John Doe",
        "email": "john@example.com"
      },
      "vehicle": {
        "id": 1,
        "brand": "Toyota",
        "model": "Camry",
        "variant": "Hybrid",
        "year": 2023,
        "fuel_type": "hybrid",
        "plate_number": "ABC123",
        "is_major_accident": true,
        "accident_doc": "https://domain.com/storage/accident_docs/file.pdf"
      },
      "maintenance_details": {
        "workshop_type": "authorized",
        "service_category": "general",
        "address": "123 Main St",
        "need_pickup_drop": true,
        "agreement_signed": true
      }
    }
  ],
  "pagination": {
    "current_page": 1,
    "last_page": 5,
    "per_page": 15,
    "total": 75,
    "from": 1,
    "to": 15
  }
}
```

---

### 2. Get Statistics
**GET** `/api/v1/admin/service-requests/stats`

Returns comprehensive statistics dashboard data.

**Response:**
```json
{
  "data": {
    "total": 150,
    "by_status": {
      "new": 45,
      "in_review": 30,
      "approved": 25,
      "completed": 40,
      "rejected": 10
    },
    "by_service_type": {
      "maintenance": 60,
      "parts": 40,
      "insurance": 30,
      "other": 20
    },
    "today": 5,
    "this_week": 25,
    "this_month": 80,
    "pending": 75
  }
}
```

---

### 3. Get Single Request
**GET** `/api/v1/admin/service-requests/{id}`

Returns complete details of a specific service request.

**Response:** Same format as individual item in "Get All" endpoint.

---

### 4. Update Status
**PUT** `/api/v1/admin/service-requests/{id}/status`

Update the status of a service request.

**Request Body:**
```json
{
  "status": "approved",
  "admin_notes": "Approved for processing"
}
```

**Validation:**
- `status`: required, one of: `new`, `in_review`, `approved`, `completed`, `rejected`
- `admin_notes`: optional, string

**Response:**
```json
{
  "message": "Status updated successfully",
  "data": {
    // Complete service request object
  }
}
```

---

### 5. Bulk Update Status
**POST** `/api/v1/admin/service-requests/bulk-status`

Update status for multiple requests at once.

**Request Body:**
```json
{
  "request_ids": [1, 2, 3, 4],
  "status": "in_review"
}
```

**Response:**
```json
{
  "message": "Bulk status update completed",
  "updated_count": 4
}
```

---

### 6. Delete Request
**DELETE** `/api/v1/admin/service-requests/{id}`

Delete a service request.

**Response:**
```json
{
  "message": "Service request deleted successfully"
}
```

---

## Service Type Details

Each service request includes type-specific details:

### Maintenance Request
```json
"maintenance_details": {
  "workshop_type": "authorized",
  "service_category": "general",
  "address": "123 Main St",
  "need_pickup_drop": true,
  "agreement_signed": true
}
```

### Parts Request
```json
"parts_details": {
  "request_for": "parts",
  "item_type": "oem",
  "item_name": "Brake Pads",
  "part_code": "BP-12345",
  "quantity": 2,
  "installation_required": true,
  "delivery_method": "home",
  "vehicle_photo": "https://domain.com/storage/parts_requests/photo.jpg"
}
```

### Insurance Request
```json
"insurance_details": {
  "insurance_type": "comprehensive",
  "vehicle_type": "ice",
  "vehicle_condition": "new",
  "current_provider": "ABC Insurance",
  "policy_expiry": "2025-12-31",
  "compare_quotes": true,
  "preferred_start": "2025-11-15",
  "documents": [
    "https://domain.com/storage/insurance_documents/doc1.pdf",
    "https://domain.com/storage/insurance_documents/doc2.pdf"
  ]
}
```

### Other Service Request
```json
"other_service_details": {
  "service_category": "cosmetic",
  "custom_service_name": "Paint Protection",
  "need_appointment": true,
  "pickup_required": false
}
```

---

## Usage Examples

### Filter by Service Type
```bash
GET /api/v1/admin/service-requests?service_type=maintenance&status=new
```

### Search Requests
```bash
GET /api/v1/admin/service-requests?search=john&per_page=20
```

### Date Range Filter
```bash
GET /api/v1/admin/service-requests?date_from=2025-11-01&date_to=2025-11-30
```

### Update Single Status
```bash
PUT /api/v1/admin/service-requests/1/status
{
  "status": "approved"
}
```

### Bulk Status Update
```bash
POST /api/v1/admin/service-requests/bulk-status
{
  "request_ids": [1, 2, 3],
  "status": "in_review"
}
```

---

## Frontend Integration

```javascript
// Get all requests with filters
const getServiceRequests = async (filters) => {
  const params = new URLSearchParams(filters);
  const response = await fetch(`/api/v1/admin/service-requests?${params}`, {
    headers: {
      'Authorization': `Bearer ${token}`,
      'Accept': 'application/json'
    }
  });
  return await response.json();
};

// Get statistics
const getStats = async () => {
  const response = await fetch('/api/v1/admin/service-requests/stats', {
    headers: {
      'Authorization': `Bearer ${token}`,
      'Accept': 'application/json'
    }
  });
  return await response.json();
};

// Update status
const updateStatus = async (id, status, notes) => {
  const response = await fetch(`/api/v1/admin/service-requests/${id}/status`, {
    method: 'PUT',
    headers: {
      'Authorization': `Bearer ${token}`,
      'Content-Type': 'application/json',
      'Accept': 'application/json'
    },
    body: JSON.stringify({ status, admin_notes: notes })
  });
  return await response.json();
};
```

---

## Key Features

✅ **Single Request** - Get all data in one API call
✅ **Complete Details** - User, vehicle, and service-specific info included
✅ **Advanced Filtering** - By type, status, date range, search
✅ **Statistics Dashboard** - Real-time stats for admin panel
✅ **Status Management** - Single and bulk status updates
✅ **Pagination** - Efficient data loading
✅ **File URLs** - All documents/photos with full URLs
✅ **Admin Only** - Protected with JWT + ability:view middleware
