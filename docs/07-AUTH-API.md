# Authentication APIs

## 🔐 Overview

The Siddhii Vehicles platform uses JWT (JSON Web Token) authentication with optional 2FA (Two-Factor Authentication) support.

**Base URL**: `/api/v1`

---

## 📋 Table of Contents

1. [User Registration](#user-registration)
2. [Email Verification](#email-verification)
3. [User Login](#user-login)
4. [Two-Factor Authentication](#two-factor-authentication)
5. [Get User Profile](#get-user-profile)
6. [Logout](#logout)
7. [Real-time Validation](#real-time-validation)

---

## User Registration

Register a new user account.

### Endpoint

```http
POST /api/v1/register
```

### Headers

```http
Content-Type: application/json
Accept: application/json
```

### Request Body

```json
{
  "name": "John Doe",
  "email": "john.doe@example.com",
  "username": "johndoe",
  "password": "SecurePass123!",
  "password_confirmation": "SecurePass123!"
}
```

### Request Parameters

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| name | string | Yes | Full name (min: 2, max: 255) |
| email | string | Yes | Valid email address (unique) |
| username | string | Yes | Username (min: 3, max: 50, unique, alphanumeric with underscore) |
| password | string | Yes | Password (min: 8 characters) |
| password_confirmation | string | Yes | Must match password |

### Success Response

**Code**: `201 Created`

```json
{
  "success": true,
  "message": "Registration successful. Please verify your email.",
  "data": {
    "user": {
      "id": 1,
      "name": "John Doe",
      "email": "john.doe@example.com",
      "username": "johndoe",
      "email_verified_at": null,
      "active": true,
      "is_admin": false,
      "created_at": "2025-01-15T10:30:00.000000Z"
    },
    "verification_required": true
  }
}
```

### Error Responses

**Code**: `422 Unprocessable Entity`

```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "email": ["The email has already been taken."],
    "username": ["The username has already been taken."],
    "password": ["The password must be at least 8 characters."]
  }
}
```

### Example Request

```bash
curl -X POST http://localhost:8000/api/v1/register \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "name": "John Doe",
    "email": "john.doe@example.com",
    "username": "johndoe",
    "password": "SecurePass123!",
    "password_confirmation": "SecurePass123!"
  }'
```

### Rate Limiting

- **Limit**: 5 requests per minute per IP
- **Throttle Key**: `register`

---

## Email Verification

Verify user email address with OTP code.

### Endpoint

```http
POST /api/v1/auth/verify-email
```

### Request Body

```json
{
  "email": "john.doe@example.com",
  "otp": "123456"
}
```

### Request Parameters

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| email | string | Yes | Email address to verify |
| otp | string | Yes | 6-digit OTP code |

### Success Response

**Code**: `200 OK`

```json
{
  "success": true,
  "message": "Email verified successfully",
  "data": {
    "user": {
      "id": 1,
      "email": "john.doe@example.com",
      "email_verified_at": "2025-01-15T10:35:00.000000Z"
    }
  }
}
```

### Resend Verification Email

```http
POST /api/v1/auth/resend-verification
```

**Request Body:**
```json
{
  "email": "john.doe@example.com"
}
```

**Rate Limiting**: 3 requests per 5 minutes

---

## User Login

Authenticate user and receive JWT token.

### Endpoint

```http
POST /api/v1/login
```

### Request Body

```json
{
  "email": "john.doe@example.com",
  "password": "SecurePass123!"
}
```

### Request Parameters

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| email | string | Yes | Email or username |
| password | string | Yes | User password |

### Success Response (Without 2FA)

**Code**: `200 OK`

```json
{
  "success": true,
  "message": "Login successful",
  "data": {
    "access_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
    "token_type": "bearer",
    "expires_in": 3600,
    "user": {
      "id": 1,
      "name": "John Doe",
      "email": "john.doe@example.com",
      "username": "johndoe",
      "is_admin": false,
      "roles": ["user"],
      "email_verified_at": "2025-01-15T10:35:00.000000Z"
    }
  }
}
```

### Success Response (With 2FA Enabled)

**Code**: `200 OK`

```json
{
  "success": true,
  "message": "2FA verification required",
  "data": {
    "requires_2fa": true,
    "temp_token": "temp_eyJ0eXAiOiJKV1QiLCJhbGc...",
    "user_id": 1
  }
}
```

### Error Responses

**Code**: `401 Unauthorized`

```json
{
  "success": false,
  "message": "Invalid credentials"
}
```

**Code**: `403 Forbidden` (Email not verified)

```json
{
  "success": false,
  "message": "Please verify your email address before logging in",
  "data": {
    "email_verified": false,
    "email": "john.doe@example.com"
  }
}
```

**Code**: `403 Forbidden` (Account inactive)

```json
{
  "success": false,
  "message": "Your account has been deactivated. Please contact support."
}
```

### Example Request

```bash
curl -X POST http://localhost:8000/api/v1/login \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "email": "john.doe@example.com",
    "password": "SecurePass123!"
  }'
```

### Rate Limiting

- **Limit**: 5 requests per minute per IP
- **Throttle Key**: `login`

---

## Two-Factor Authentication

Complete login with 2FA code.

### Endpoint

```http
POST /api/v1/login/2fa
```

### Request Body

```json
{
  "temp_token": "temp_eyJ0eXAiOiJKV1QiLCJhbGc...",
  "otp": "123456"
}
```

### Request Parameters

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| temp_token | string | Yes | Temporary token from login response |
| otp | string | Yes | 6-digit 2FA code from authenticator app |

### Success Response

**Code**: `200 OK`

```json
{
  "success": true,
  "message": "2FA verification successful",
  "data": {
    "access_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
    "token_type": "bearer",
    "expires_in": 3600,
    "user": {
      "id": 1,
      "name": "John Doe",
      "email": "john.doe@example.com",
      "username": "johndoe",
      "is_admin": false
    }
  }
}
```

### Error Response

**Code**: `401 Unauthorized`

```json
{
  "success": false,
  "message": "Invalid 2FA code"
}
```

### Rate Limiting

- **Limit**: 5 requests per minute
- **Throttle Key**: `login2fa`

---

## Get User Profile

Retrieve authenticated user's profile information.

### Endpoint

```http
GET /api/v1/user
```

### Headers

```http
Authorization: Bearer {access_token}
Accept: application/json
```

### Success Response

**Code**: `200 OK`

```json
{
  "success": true,
  "data": {
    "id": 1,
    "name": "John Doe",
    "email": "john.doe@example.com",
    "username": "johndoe",
    "is_admin": false,
    "active": true,
    "email_verified_at": "2025-01-15T10:35:00.000000Z",
    "created_at": "2025-01-15T10:30:00.000000Z",
    "updated_at": "2025-01-15T10:35:00.000000Z",
    "roles": [
      {
        "id": 1,
        "name": "user",
        "display_name": "User"
      }
    ],
    "profile": {
      "phone": "+1234567890",
      "address": "123 Main St",
      "city": "New York",
      "state": "NY",
      "zip_code": "10001"
    }
  }
}
```

### Error Response

**Code**: `401 Unauthorized`

```json
{
  "success": false,
  "message": "Unauthenticated"
}
```

### Example Request

```bash
curl -X GET http://localhost:8000/api/v1/user \
  -H "Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGc..." \
  -H "Accept: application/json"
```

---

## Logout

Invalidate current JWT token.

### Endpoint

```http
POST /api/v1/profile/logout
```

### Headers

```http
Authorization: Bearer {access_token}
Accept: application/json
```

### Success Response

**Code**: `200 OK`

```json
{
  "success": true,
  "message": "Successfully logged out"
}
```

### Example Request

```bash
curl -X POST http://localhost:8000/api/v1/profile/logout \
  -H "Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGc..." \
  -H "Accept: application/json"
```

---

## Real-time Validation

Check availability of email or username during registration.

### Check Email Availability

```http
POST /api/v1/auth/check-email
```

**Request Body:**
```json
{
  "email": "john.doe@example.com"
}
```

**Success Response:**
```json
{
  "success": true,
  "available": false,
  "message": "Email is already taken"
}
```

### Check Username Availability

```http
POST /api/v1/auth/check-username
```

**Request Body:**
```json
{
  "username": "johndoe"
}
```

**Success Response:**
```json
{
  "success": true,
  "available": true,
  "message": "Username is available"
}
```

---

## Authentication Flow Diagram

```
┌─────────────┐
│   Register  │
└──────┬──────┘
       │
       ▼
┌─────────────────┐
│ Verify Email    │
│ (OTP)           │
└──────┬──────────┘
       │
       ▼
┌─────────────┐
│   Login     │
└──────┬──────┘
       │
       ├─── 2FA Disabled ──────┐
       │                       │
       └─── 2FA Enabled ───┐   │
                           │   │
                           ▼   ▼
                    ┌──────────────┐
                    │ Enter 2FA    │
                    │ Code         │
                    └──────┬───────┘
                           │
                           ▼
                    ┌──────────────┐
                    │ JWT Token    │
                    │ Received     │
                    └──────────────┘
```

---

## Token Management

### Token Structure

```
eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.eyJpc3MiOiJodHRwOi8vbG9jYWxob3N0OjgwMDAvYXBpL3YxL2xvZ2luIiwiaWF0IjoxNzA1MzE4MjAwLCJleHAiOjE3MDUzMjE4MDAsIm5iZiI6MTcwNTMxODIwMCwianRpIjoiYWJjZGVmMTIzNDU2Iiwic3ViIjoiMSIsInBydiI6IjIzYmQ1Yzg5NDlmNjAwYWRiMzllNzAxYzQwMDg3MmRiN2E1OTc2ZjcifQ.signature
```

### Token Lifetime

- **Access Token**: 60 minutes (configurable via `JWT_TTL`)
- **Refresh Token**: 14 days (configurable via `JWT_REFRESH_TTL`)

### Token Refresh

```http
POST /api/v1/auth/refresh
```

**Headers:**
```http
Authorization: Bearer {expired_or_valid_token}
```

**Response:**
```json
{
  "success": true,
  "data": {
    "access_token": "new_token_here",
    "token_type": "bearer",
    "expires_in": 3600
  }
}
```

---

## Security Best Practices

### 1. Token Storage (Frontend)

```javascript
// ✅ Good: Store in memory or httpOnly cookie
const token = response.data.access_token;
localStorage.setItem('token', token); // ⚠️ Vulnerable to XSS

// Better: Use httpOnly cookies (backend sets)
// Best: Store in memory with refresh token in httpOnly cookie
```

### 2. Token Transmission

```javascript
// Always use HTTPS in production
axios.defaults.headers.common['Authorization'] = `Bearer ${token}`;
```

### 3. Token Validation

- Tokens are validated on every request
- Expired tokens return `401 Unauthorized`
- Invalid tokens return `401 Unauthorized`

### 4. Password Requirements

- Minimum 8 characters
- Recommended: Mix of uppercase, lowercase, numbers, symbols

---

## Error Codes Reference

| Code | Message | Description |
|------|---------|-------------|
| 200 | Success | Request successful |
| 201 | Created | Resource created successfully |
| 401 | Unauthorized | Invalid or missing token |
| 403 | Forbidden | Email not verified or account inactive |
| 422 | Unprocessable Entity | Validation failed |
| 429 | Too Many Requests | Rate limit exceeded |
| 500 | Internal Server Error | Server error |

---

## Testing Authentication

### Postman Collection

```json
{
  "info": {
    "name": "Siddhii Vehicles - Auth",
    "schema": "https://schema.getpostman.com/json/collection/v2.1.0/collection.json"
  },
  "item": [
    {
      "name": "Register",
      "request": {
        "method": "POST",
        "url": "{{base_url}}/api/v1/register",
        "body": {
          "mode": "raw",
          "raw": "{\n  \"name\": \"Test User\",\n  \"email\": \"test@example.com\",\n  \"username\": \"testuser\",\n  \"password\": \"password123\",\n  \"password_confirmation\": \"password123\"\n}"
        }
      }
    }
  ]
}
```

---

## Support

For authentication issues:
- **Email**: auth-support@siddhiivehicles.com
- **Documentation**: https://docs.siddhiivehicles.com

---

**Next**: [Vehicle Management APIs](./08-VEHICLE-API.md)
