# Siddhii Vehicles - Complete Documentation

## 📚 Documentation Index

Welcome to the Siddhii Vehicles API documentation. This comprehensive guide will help you set up, understand, and integrate with our vehicle management platform.

---

## 📖 Table of Contents

### Getting Started
1. [Installation & Setup Guide](./01-INSTALLATION.md)
2. [Environment Configuration](./02-ENVIRONMENT.md)
3. [Database Setup & Migrations](./03-DATABASE.md)

### Architecture & Design
4. [System Architecture](./04-ARCHITECTURE.md)
5. [Authentication & Authorization](./05-AUTHENTICATION.md)
6. [API Standards & Conventions](./06-API-STANDARDS.md)

### API Documentation
7. [Authentication APIs](./07-AUTH-API.md)
8. [Vehicle Management APIs](./08-VEHICLE-API.md)
9. [New Cars APIs](./09-NEW-CARS-API.md)
10. [Used Cars APIs](./10-USED-CARS-API.md)
11. [Service Request APIs](./11-SERVICE-REQUEST-API.md)
12. [DOTM Services APIs](./12-DOTM-API.md)
13. [Blog & Content APIs](./13-BLOG-API.md)
14. [Admin APIs](./14-ADMIN-API.md)

### Advanced Topics
15. [Error Handling](./15-ERROR-HANDLING.md)
16. [Rate Limiting & Throttling](./16-RATE-LIMITING.md)
17. [Caching Strategy](./17-CACHING.md)
18. [File Upload Guidelines](./18-FILE-UPLOADS.md)

### Deployment & Maintenance
19. [Deployment Guide](./19-DEPLOYMENT.md)
20. [Troubleshooting](./20-TROUBLESHOOTING.md)

---

## 🚀 Quick Start

### Prerequisites
- PHP 8.2 or higher
- Composer 2.x
- MariaDB/MySQL 10.x or higher
- Node.js 18.x or higher (for frontend assets)
- Redis (optional, for caching)

### Installation (5 Minutes)

```bash
# Clone repository
git clone <repository-url>
cd siddhii-vehicles

# Install dependencies
composer install
npm install

# Environment setup
cp .env.example .env
php artisan key:generate
php artisan jwt:secret

# Database setup
php artisan migrate
php artisan db:seed

# Storage link
php artisan storage:link

# Start development server
php artisan serve
```

### First API Call

```bash
# Register a new user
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

---

## 🏗️ System Overview

### Technology Stack
- **Framework**: Laravel 12.x
- **Authentication**: JWT (tymon/jwt-auth)
- **Database**: MariaDB/MySQL
- **Image Processing**: Intervention Image
- **2FA**: Google2FA
- **API Version**: v1

### Key Features
- ✅ JWT-based authentication with 2FA support
- ✅ Role-based access control (Admin, Staff, User)
- ✅ New & Used car management
- ✅ Service request system (Maintenance, Parts, Insurance)
- ✅ DOTM (Department of Transport Management) services
- ✅ Blog & content management
- ✅ File upload with chunking support
- ✅ Approval workflow system
- ✅ Real-time notifications
- ✅ Advanced filtering & search

---

## 📡 API Base URL

### Development
```
http://localhost:8000/api/v1
```

### Production
```
https://api.siddhiivehicles.com/api/v1
```

---

## 🔐 Authentication Overview

All protected endpoints require a JWT token in the Authorization header:

```http
Authorization: Bearer {your-jwt-token}
```

### Token Acquisition
1. Register: `POST /api/v1/register`
2. Login: `POST /api/v1/login`
3. Use returned token in subsequent requests

---

## 📞 Support & Contact

- **Technical Support**: tech@siddhiivehicles.com
- **API Issues**: api-support@siddhiivehicles.com
- **Documentation**: docs@siddhiivehicles.com

---

## 📄 License

This project is proprietary software. All rights reserved.

---

## 🔄 Version History

| Version | Date | Changes |
|---------|------|---------|
| 1.0.0 | 2025-01-15 | Initial release |
| 1.1.0 | 2025-02-01 | Added DOTM services |
| 1.2.0 | 2025-03-01 | Enhanced service requests |

---

**Last Updated**: January 2025  
**Documentation Version**: 1.2.0
