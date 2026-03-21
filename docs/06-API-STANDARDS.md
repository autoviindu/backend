# API Standards & Conventions

## 📐 Overview

This document outlines the standards, conventions, and best practices used across all Siddhii Vehicles APIs.

---

## 🌐 Base URL Structure

### Development
```
http://localhost:8000/api/v1
```

### Staging
```
https://staging-api.siddhiivehicles.com/api/v1
```

### Production
```
https://api.siddhiivehicles.com/api/v1
```

---

## 🔑 Authentication

### JWT Bearer Token

All authenticated endpoints require a JWT token in the Authorization header:

```http
Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...
```

### Token Lifecycle

- **Access Token**: 60 minutes
- **Refresh Token**: 14 days
- **Token Type**: Bearer

---

## 📨 Request Format

### Headers

#### Required Headers

```http
Content-Type: application/json
Accept: application/json
```

#### Optional Headers

```http
Accept-Language: en
X-Request-ID: unique-request-id
User-Agent: YourApp/1.0
```

### HTTP Methods

| Method | Usage | Idempotent |
|--------|-------|------------|
| GET | Retrieve resources | Yes |
| POST | Create resources | No |
| PUT | Update entire resource | Yes |
| PATCH | Partial update | No |
| DELETE | Remove resource | Yes |

### Request Body

All request bodies must be valid JSON:

```json
{
  "field_name": "value",
  "nested_object": {
    "key": "value"
  },
  "array_field": [1, 2, 3]
}
```

---

## 📤 Response Format

### Success Response Structure

```json
{
  "success": true,
  "message": "Operation completed successfully",
  "data": {
    // Response data here
  }
}
```

### Error Response Structure

```json
{
  "success": false,
  "message": "Error description",
  "errors": {
    "field_name": [
      "Error message 1",
      "Error message 2"
    ]
  }
}
```

### Pagination Response

```json
{
  "success": true,
  "data": {
    "current_page": 1,
    "data": [...],
    "first_page_url": "http://api.example.com/api/v1/resource?page=1",
    "from": 1,
    "last_page": 10,
    "last_page_url": "http://api.example.com/api/v1/resource?page=10",
    "next_page_url": "http://api.example.com/api/v1/resource?page=2",
    "path": "http://api.example.com/api/v1/resource",
    "per_page": 15,
    "prev_page_url": null,
    "to": 15,
    "total": 150
  }
}
```

---

## 🔢 HTTP Status Codes

### Success Codes (2xx)

| Code | Name | Usage |
|------|------|-------|
| 200 | OK | Successful GET, PUT, PATCH, DELETE |
| 201 | Created | Successful POST (resource created) |
| 204 | No Content | Successful DELETE (no response body) |

### Client Error Codes (4xx)

| Code | Name | Usage |
|------|------|-------|
| 400 | Bad Request | Malformed request |
| 401 | Unauthorized | Missing or invalid authentication |
| 403 | Forbidden | Authenticated but not authorized |
| 404 | Not Found | Resource doesn't exist |
| 409 | Conflict | Resource conflict (duplicate) |
| 422 | Unprocessable Entity | Validation failed |
| 429 | Too Many Requests | Rate limit exceeded |

### Server Error Codes (5xx)

| Code | Name | Usage |
|------|------|-------|
| 500 | Internal Server Error | Unexpected server error |
| 502 | Bad Gateway | Upstream service error |
| 503 | Service Unavailable | Temporary unavailability |

---

## 🔍 Query Parameters

### Pagination

```http
GET /api/v1/resource?page=1&per_page=15
```

| Parameter | Type | Default | Description |
|-----------|------|---------|-------------|
| page | integer | 1 | Page number |
| per_page | integer | 15 | Items per page (max: 100) |

### Sorting

```http
GET /api/v1/resource?sort_by=created_at&sort_order=desc
```

| Parameter | Type | Values | Description |
|-----------|------|--------|-------------|
| sort_by | string | field name | Field to sort by |
| sort_order | string | asc, desc | Sort direction |

### Filtering

```http
GET /api/v1/resource?status=active&type=maintenance
```

Filters are resource-specific. Common patterns:

- **Exact match**: `?status=active`
- **Range**: `?min_price=1000&max_price=5000`
- **Date range**: `?from_date=2025-01-01&to_date=2025-01-31`
- **Search**: `?search=keyword`

### Field Selection

```http
GET /api/v1/resource?fields=id,name,email
```

Request only specific fields to reduce payload size.

---

## 📝 Naming Conventions

### Endpoints

- Use **lowercase** with **hyphens**
- Use **plural nouns** for collections
- Use **nested resources** for relationships

```
✅ Good:
/api/v1/vehicles
/api/v1/maintenance-requests
/api/v1/vehicles/1/service-requests

❌ Bad:
/api/v1/Vehicle
/api/v1/maintenanceRequests
/api/v1/getVehicles
```

### JSON Fields

- Use **snake_case** for field names
- Use descriptive names
- Boolean fields should be prefixed with `is_`, `has_`, `can_`

```json
✅ Good:
{
  "user_id": 1,
  "full_name": "John Doe",
  "is_active": true,
  "created_at": "2025-01-15T10:30:00Z"
}

❌ Bad:
{
  "userId": 1,
  "FullName": "John Doe",
  "active": true,
  "CreatedAt": "2025-01-15T10:30:00Z"
}
```

---

## 📅 Date & Time Format

### ISO 8601 Format

All dates and times use ISO 8601 format with UTC timezone:

```json
{
  "created_at": "2025-01-15T10:30:00.000000Z",
  "updated_at": "2025-01-15T14:45:30.000000Z"
}
```

### Date Only

```json
{
  "birth_date": "1990-05-15",
  "expiry_date": "2025-12-31"
}
```

### Time Only

```json
{
  "preferred_time": "14:30"
}
```

---

## 🔐 Security Standards

### HTTPS Only

All production APIs must use HTTPS. HTTP requests are redirected to HTTPS.

### CORS

Allowed origins are configured per environment:

```
Development: http://localhost:3000
Staging: https://staging.siddhiivehicles.com
Production: https://siddhiivehicles.com
```

### Rate Limiting

| Endpoint Type | Limit | Window |
|---------------|-------|--------|
| Authentication | 5 requests | 1 minute |
| Public APIs | 60 requests | 1 minute |
| Authenticated APIs | 120 requests | 1 minute |
| Admin APIs | 300 requests | 1 minute |

### Input Validation

- All inputs are validated server-side
- SQL injection prevention via parameterized queries
- XSS prevention via output encoding
- CSRF protection for state-changing operations

---

## 📊 Validation Rules

### Common Patterns

```json
{
  "email": "Valid email format required",
  "phone": "E.164 format: +1234567890",
  "url": "Valid URL with protocol",
  "uuid": "Valid UUID v4",
  "date": "YYYY-MM-DD format",
  "datetime": "ISO 8601 format"
}
```

### String Validation

```json
{
  "min_length": 3,
  "max_length": 255,
  "pattern": "alphanumeric",
  "allowed_values": ["option1", "option2"]
}
```

### Numeric Validation

```json
{
  "min": 0,
  "max": 999999,
  "integer": true,
  "decimal_places": 2
}
```

---

## 🚨 Error Handling

### Validation Errors

```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "email": [
      "The email field is required.",
      "The email must be a valid email address."
    ],
    "password": [
      "The password must be at least 8 characters."
    ]
  }
}
```

### Authentication Errors

```json
{
  "success": false,
  "message": "Unauthenticated",
  "error_code": "AUTH_001"
}
```

### Authorization Errors

```json
{
  "success": false,
  "message": "You do not have permission to perform this action",
  "error_code": "AUTH_002"
}
```

### Not Found Errors

```json
{
  "success": false,
  "message": "Resource not found",
  "error_code": "NOT_FOUND"
}
```

### Rate Limit Errors

```json
{
  "success": false,
  "message": "Too many requests. Please try again later.",
  "retry_after": 60
}
```

---

## 🔄 Versioning

### URL Versioning

API version is included in the URL:

```
/api/v1/resource
/api/v2/resource
```

### Version Lifecycle

- **v1**: Current stable version
- **v2**: Next version (when available)
- **Deprecation**: 6 months notice before removal
- **Sunset**: Version removed after deprecation period

### Deprecation Headers

```http
Deprecation: true
Sunset: Sat, 31 Dec 2025 23:59:59 GMT
Link: <https://docs.siddhiivehicles.com/migration>; rel="deprecation"
```

---

## 📦 File Uploads

### Multipart Form Data

```http
POST /api/v1/resource
Content-Type: multipart/form-data

--boundary
Content-Disposition: form-data; name="file"; filename="image.jpg"
Content-Type: image/jpeg

[binary data]
--boundary--
```

### File Size Limits

| File Type | Max Size |
|-----------|----------|
| Images | 10 MB |
| Documents | 20 MB |
| Videos | 100 MB |

### Allowed File Types

```json
{
  "images": ["jpg", "jpeg", "png", "gif", "webp"],
  "documents": ["pdf", "doc", "docx", "xls", "xlsx"],
  "videos": ["mp4", "mov", "avi"]
}
```

---

## 🔍 Search & Filtering

### Full-Text Search

```http
GET /api/v1/resource?search=keyword
```

Searches across multiple fields (name, description, etc.)

### Advanced Filtering

```http
GET /api/v1/vehicles?brand=Toyota&year_min=2020&year_max=2023&fuel_type=hybrid
```

### Filter Operators

| Operator | Usage | Example |
|----------|-------|---------|
| Exact | `field=value` | `status=active` |
| Range | `field_min=x&field_max=y` | `price_min=1000&price_max=5000` |
| In | `field=val1,val2` | `status=pending,in_progress` |
| Like | `field_like=pattern` | `name_like=John` |

---

## 📈 Performance Best Practices

### Caching

- **Cache-Control** headers for cacheable responses
- **ETag** for conditional requests
- **Last-Modified** for resource versioning

```http
Cache-Control: public, max-age=3600
ETag: "33a64df551425fcc55e4d42a148795d9f25f89d4"
Last-Modified: Wed, 15 Jan 2025 10:30:00 GMT
```

### Compression

All responses support gzip compression:

```http
Accept-Encoding: gzip, deflate
```

### Pagination

Always paginate large collections:

```http
GET /api/v1/resource?page=1&per_page=50
```

---

## 🧪 Testing

### Test Environments

| Environment | URL | Purpose |
|-------------|-----|---------|
| Local | http://localhost:8000 | Development |
| Staging | https://staging-api.siddhiivehicles.com | Testing |
| Production | https://api.siddhiivehicles.com | Live |

### Test Data

- Use test accounts with prefix `test_`
- Test credit cards: Use Stripe test cards
- Test emails: Use `@example.com` domain

---

## 📚 Documentation Standards

### Endpoint Documentation

Each endpoint must include:

1. **Description**: What the endpoint does
2. **Authentication**: Required or optional
3. **Parameters**: All request parameters
4. **Request Example**: Sample request
5. **Response Example**: Sample response
6. **Error Codes**: Possible errors

### Code Examples

Provide examples in multiple languages:

- cURL
- JavaScript (Axios)
- Python (Requests)
- PHP (Guzzle)

---

## 🔗 HATEOAS (Optional)

Hypermedia links in responses:

```json
{
  "success": true,
  "data": {
    "id": 1,
    "name": "Vehicle",
    "links": {
      "self": "/api/v1/vehicles/1",
      "service_requests": "/api/v1/vehicles/1/service-requests",
      "user": "/api/v1/users/1"
    }
  }
}
```

---

## 📞 Support

For API standards questions:
- **Email**: api-standards@siddhiivehicles.com
- **Slack**: #api-standards

---

**Next**: [Authentication APIs](./07-AUTH-API.md)
