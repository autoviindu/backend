# Getting Started Guide

## 👋 Welcome to Siddhii Vehicles API

This guide will help you get started with the Siddhii Vehicles API in under 30 minutes.

---

## 📚 What You'll Learn

1. Setting up your development environment
2. Making your first API call
3. Authenticating users
4. Managing vehicles
5. Submitting service requests
6. Best practices

---

## 🎯 Prerequisites

Before you begin, ensure you have:

- ✅ Basic knowledge of REST APIs
- ✅ Familiarity with JSON
- ✅ A code editor (VS Code recommended)
- ✅ Postman or cURL installed
- ✅ PHP 8.2+ and Composer (for local setup)

---

## 🚀 Quick Start (5 Minutes)

### Step 1: Get Access

**Option A: Use Staging Environment**
```
Base URL: https://staging-api.siddhiivehicles.com/api/v1
```

**Option B: Local Setup**
```bash
# Clone and setup (see Installation Guide)
git clone <repository-url>
cd siddhii-vehicles
composer install
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
php artisan migrate
php artisan serve
```

### Step 2: Import Postman Collection

1. Download: `docs/Siddhii-Vehicles-API.postman_collection.json`
2. Open Postman
3. Click "Import" → Select the file
4. Set environment variable `base_url` to your API URL

### Step 3: Make Your First Request

```bash
curl http://localhost:8000/api/v1/home-data
```

**Expected Response:**
```json
{
  "success": true,
  "data": {
    "brands": [...],
    "featured_cars": [...]
  }
}
```

✅ **Success!** You've made your first API call.

---

## 🔐 Authentication Flow (10 Minutes)

### Step 1: Register a User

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

**Response:**
```json
{
  "success": true,
  "message": "Registration successful. Please verify your email.",
  "data": {
    "user": {
      "id": 1,
      "name": "John Doe",
      "email": "john@example.com"
    },
    "verification_required": true
  }
}
```

### Step 2: Verify Email (Development)

In development, check your logs for the OTP:

```bash
tail -f storage/logs/laravel.log | grep OTP
```

Then verify:

```bash
curl -X POST http://localhost:8000/api/v1/auth/verify-email \
  -H "Content-Type: application/json" \
  -d '{
    "email": "john@example.com",
    "otp": "123456"
  }'
```

### Step 3: Login

```bash
curl -X POST http://localhost:8000/api/v1/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "john@example.com",
    "password": "SecurePass123!"
  }'
```

**Response:**
```json
{
  "success": true,
  "data": {
    "access_token": "eyJ0eXAiOiJKV1QiLCJhbGc...",
    "token_type": "bearer",
    "expires_in": 3600,
    "user": {
      "id": 1,
      "name": "John Doe",
      "email": "john@example.com"
    }
  }
}
```

**💡 Save the `access_token` - you'll need it for authenticated requests!**

### Step 4: Test Authentication

```bash
curl -X GET http://localhost:8000/api/v1/user \
  -H "Authorization: Bearer YOUR_ACCESS_TOKEN"
```

---

## 🚗 Working with Vehicles (5 Minutes)

### Add a Vehicle

```bash
curl -X POST http://localhost:8000/api/v1/vehicles \
  -H "Authorization: Bearer YOUR_ACCESS_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "brand": "Toyota",
    "model": "Camry",
    "year": 2023,
    "fuel_type": "hybrid",
    "registration_number": "ABC-1234"
  }'
```

**Response:**
```json
{
  "success": true,
  "message": "Vehicle added successfully",
  "data": {
    "id": 1,
    "brand": "Toyota",
    "model": "Camry",
    "year": 2023,
    "fuel_type": "hybrid"
  }
}
```

### List Your Vehicles

```bash
curl -X GET http://localhost:8000/api/v1/vehicles \
  -H "Authorization: Bearer YOUR_ACCESS_TOKEN"
```

---

## 🔧 Submit a Service Request (5 Minutes)

### Maintenance Request

```bash
curl -X POST http://localhost:8000/api/v1/maintenance-requests \
  -H "Authorization: Bearer YOUR_ACCESS_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "vehicle_id": 1,
    "full_name": "John Doe",
    "phone": "+1234567890",
    "email": "john@example.com",
    "address": "123 Main Street, New York, NY",
    "workshop_type": "authorized",
    "service_category": "general",
    "preferred_contact": "phone",
    "agreement_signed": true
  }'
```

**Response:**
```json
{
  "success": true,
  "message": "Maintenance request submitted successfully",
  "data": {
    "id": 1,
    "request_number": "MNT-2025-0001",
    "status": "pending",
    "vehicle": {
      "brand": "Toyota",
      "model": "Camry"
    }
  }
}
```

### Check Request Status

```bash
curl -X GET http://localhost:8000/api/v1/maintenance-requests/1 \
  -H "Authorization: Bearer YOUR_ACCESS_TOKEN"
```

---

## 💻 Code Examples

### JavaScript (Axios)

```javascript
// Install: npm install axios

const axios = require('axios');

const API_BASE_URL = 'http://localhost:8000/api/v1';
let authToken = '';

// 1. Register
async function register() {
  const response = await axios.post(`${API_BASE_URL}/register`, {
    name: 'John Doe',
    email: 'john@example.com',
    username: 'johndoe',
    password: 'SecurePass123!',
    password_confirmation: 'SecurePass123!'
  });
  console.log('Registered:', response.data);
}

// 2. Login
async function login() {
  const response = await axios.post(`${API_BASE_URL}/login`, {
    email: 'john@example.com',
    password: 'SecurePass123!'
  });
  authToken = response.data.data.access_token;
  console.log('Logged in, token:', authToken);
  return authToken;
}

// 3. Add Vehicle
async function addVehicle() {
  const response = await axios.post(
    `${API_BASE_URL}/vehicles`,
    {
      brand: 'Toyota',
      model: 'Camry',
      year: 2023,
      fuel_type: 'hybrid'
    },
    {
      headers: {
        'Authorization': `Bearer ${authToken}`
      }
    }
  );
  console.log('Vehicle added:', response.data);
  return response.data.data.id;
}

// 4. Submit Maintenance Request
async function submitMaintenanceRequest(vehicleId) {
  const response = await axios.post(
    `${API_BASE_URL}/maintenance-requests`,
    {
      vehicle_id: vehicleId,
      full_name: 'John Doe',
      phone: '+1234567890',
      email: 'john@example.com',
      address: '123 Main Street',
      workshop_type: 'authorized',
      service_category: 'general',
      preferred_contact: 'phone',
      agreement_signed: true
    },
    {
      headers: {
        'Authorization': `Bearer ${authToken}`
      }
    }
  );
  console.log('Request submitted:', response.data);
}

// Run the flow
async function main() {
  try {
    await register();
    await login();
    const vehicleId = await addVehicle();
    await submitMaintenanceRequest(vehicleId);
  } catch (error) {
    console.error('Error:', error.response?.data || error.message);
  }
}

main();
```

### Python (Requests)

```python
# Install: pip install requests

import requests

API_BASE_URL = 'http://localhost:8000/api/v1'
auth_token = ''

# 1. Register
def register():
    response = requests.post(f'{API_BASE_URL}/register', json={
        'name': 'John Doe',
        'email': 'john@example.com',
        'username': 'johndoe',
        'password': 'SecurePass123!',
        'password_confirmation': 'SecurePass123!'
    })
    print('Registered:', response.json())

# 2. Login
def login():
    global auth_token
    response = requests.post(f'{API_BASE_URL}/login', json={
        'email': 'john@example.com',
        'password': 'SecurePass123!'
    })
    auth_token = response.json()['data']['access_token']
    print('Logged in, token:', auth_token)
    return auth_token

# 3. Add Vehicle
def add_vehicle():
    headers = {'Authorization': f'Bearer {auth_token}'}
    response = requests.post(
        f'{API_BASE_URL}/vehicles',
        json={
            'brand': 'Toyota',
            'model': 'Camry',
            'year': 2023,
            'fuel_type': 'hybrid'
        },
        headers=headers
    )
    print('Vehicle added:', response.json())
    return response.json()['data']['id']

# 4. Submit Maintenance Request
def submit_maintenance_request(vehicle_id):
    headers = {'Authorization': f'Bearer {auth_token}'}
    response = requests.post(
        f'{API_BASE_URL}/maintenance-requests',
        json={
            'vehicle_id': vehicle_id,
            'full_name': 'John Doe',
            'phone': '+1234567890',
            'email': 'john@example.com',
            'address': '123 Main Street',
            'workshop_type': 'authorized',
            'service_category': 'general',
            'preferred_contact': 'phone',
            'agreement_signed': True
        },
        headers=headers
    )
    print('Request submitted:', response.json())

# Run the flow
if __name__ == '__main__':
    try:
        register()
        login()
        vehicle_id = add_vehicle()
        submit_maintenance_request(vehicle_id)
    except Exception as e:
        print('Error:', str(e))
```

### PHP (Guzzle)

```php
<?php
// Install: composer require guzzlehttp/guzzle

require 'vendor/autoload.php';

use GuzzleHttp\Client;

$client = new Client(['base_uri' => 'http://localhost:8000/api/v1/']);
$authToken = '';

// 1. Register
function register($client) {
    $response = $client->post('register', [
        'json' => [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'username' => 'johndoe',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!'
        ]
    ]);
    echo "Registered: " . $response->getBody() . "\n";
}

// 2. Login
function login($client) {
    global $authToken;
    $response = $client->post('login', [
        'json' => [
            'email' => 'john@example.com',
            'password' => 'SecurePass123!'
        ]
    ]);
    $data = json_decode($response->getBody(), true);
    $authToken = $data['data']['access_token'];
    echo "Logged in, token: $authToken\n";
    return $authToken;
}

// 3. Add Vehicle
function addVehicle($client, $token) {
    $response = $client->post('vehicles', [
        'headers' => ['Authorization' => "Bearer $token"],
        'json' => [
            'brand' => 'Toyota',
            'model' => 'Camry',
            'year' => 2023,
            'fuel_type' => 'hybrid'
        ]
    ]);
    $data = json_decode($response->getBody(), true);
    echo "Vehicle added: " . $response->getBody() . "\n";
    return $data['data']['id'];
}

// Run the flow
try {
    register($client);
    login($client);
    $vehicleId = addVehicle($client, $authToken);
    echo "Success! Vehicle ID: $vehicleId\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
```

---

## 🎯 Common Use Cases

### Use Case 1: User Registration & Vehicle Management

```javascript
// Complete user onboarding flow
async function onboardUser(userData, vehicleData) {
  // 1. Register
  await axios.post('/api/v1/register', userData);
  
  // 2. Verify email (in production, user receives OTP via email)
  await axios.post('/api/v1/auth/verify-email', {
    email: userData.email,
    otp: '123456' // From email
  });
  
  // 3. Login
  const loginResponse = await axios.post('/api/v1/login', {
    email: userData.email,
    password: userData.password
  });
  const token = loginResponse.data.data.access_token;
  
  // 4. Add vehicle
  await axios.post('/api/v1/vehicles', vehicleData, {
    headers: { 'Authorization': `Bearer ${token}` }
  });
  
  return token;
}
```

### Use Case 2: Service Request Workflow

```javascript
// Complete service request flow
async function requestService(token, vehicleId) {
  // 1. Submit request
  const response = await axios.post(
    '/api/v1/maintenance-requests',
    {
      vehicle_id: vehicleId,
      full_name: 'John Doe',
      phone: '+1234567890',
      email: 'john@example.com',
      address: '123 Main St',
      workshop_type: 'authorized',
      service_category: 'general',
      preferred_contact: 'phone',
      agreement_signed: true
    },
    { headers: { 'Authorization': `Bearer ${token}` } }
  );
  
  const requestId = response.data.data.id;
  
  // 2. Check status periodically
  const checkStatus = async () => {
    const status = await axios.get(
      `/api/v1/maintenance-requests/${requestId}`,
      { headers: { 'Authorization': `Bearer ${token}` } }
    );
    return status.data.data.status;
  };
  
  return { requestId, checkStatus };
}
```

---

## 🛠️ Development Tools

### Recommended VS Code Extensions

- REST Client
- Thunder Client
- JSON Viewer
- Laravel Extension Pack

### Debugging Tips

```bash
# Enable debug mode
APP_DEBUG=true

# Watch logs in real-time
tail -f storage/logs/laravel.log

# Clear cache
php artisan cache:clear
php artisan config:clear
php artisan route:clear
```

---

## ✅ Checklist for New Developers

- [ ] Environment setup complete
- [ ] Can make public API calls
- [ ] Can register and login users
- [ ] Can add and list vehicles
- [ ] Can submit service requests
- [ ] Understand authentication flow
- [ ] Know how to handle errors
- [ ] Postman collection imported
- [ ] Read API Standards document
- [ ] Joined team Slack channel

---

## 📖 Next Steps

1. **Explore More APIs**: Check [API Quick Reference](./API-QUICK-REFERENCE.md)
2. **Learn Best Practices**: Read [API Standards](./06-API-STANDARDS.md)
3. **Understand Architecture**: Review [System Architecture](./04-ARCHITECTURE.md)
4. **Admin Features**: Explore [Admin APIs](./14-ADMIN-API.md)
5. **DOTM Services**: Learn about [DOTM APIs](./12-DOTM-API.md)

---

## 🆘 Getting Help

### Documentation
- **Main Docs**: `docs/README.md`
- **API Reference**: `docs/API-QUICK-REFERENCE.md`
- **Troubleshooting**: `docs/20-TROUBLESHOOTING.md`

### Support Channels
- **Email**: dev-support@siddhiivehicles.com
- **Slack**: #api-help
- **GitHub Issues**: For bug reports

### Common Issues

**Issue: Token expired**
```
Solution: Login again to get a new token
```

**Issue: 422 Validation Error**
```
Solution: Check request body matches API documentation
```

**Issue: 401 Unauthorized**
```
Solution: Ensure Authorization header is set correctly
```

---

## 🎉 Congratulations!

You've completed the getting started guide. You now know how to:

✅ Set up your development environment  
✅ Authenticate users  
✅ Manage vehicles  
✅ Submit service requests  
✅ Handle API responses  

**Happy coding! 🚀**

---

**Need Help?** Contact dev-support@siddhiivehicles.com
