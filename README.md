# Siddhii Vehicles - Vehicle Management Platform

<p align="center">
  <img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo">
</p>

<p align="center">
  <a href="#"><img src="https://img.shields.io/badge/Laravel-12.x-red.svg" alt="Laravel Version"></a>
  <a href="#"><img src="https://img.shields.io/badge/PHP-8.2+-blue.svg" alt="PHP Version"></a>
  <a href="#"><img src="https://img.shields.io/badge/License-Proprietary-yellow.svg" alt="License"></a>
  <a href="#"><img src="https://img.shields.io/badge/API-v1.2.0-green.svg" alt="API Version"></a>
</p>

---

## 📖 About Siddhii Vehicles

Siddhii Vehicles is a comprehensive vehicle management platform built with Laravel 12, providing APIs for:

- 🚗 **Vehicle Management** - Add, manage, and track user vehicles
- 🔧 **Service Requests** - Maintenance, parts, insurance, and other services
- 🚘 **New Cars** - Browse and compare new vehicles
- 🚙 **Used Cars** - Marketplace for pre-owned vehicles
- 📝 **Blog & Content** - Vehicle-related articles and guides
- 🏢 **DOTM Services** - Department of Transport Management integration
- 👥 **User Management** - JWT authentication with 2FA support
- 📊 **Admin Dashboard** - Complete administrative control

---

## 🚀 Quick Start

### Prerequisites

- PHP 8.2 or higher
- Composer 2.x
- MariaDB/MySQL 10.x+
- Node.js 18.x+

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

# Start server
php artisan serve
```

### First API Call

```bash
curl http://localhost:8000/api/v1/home-data
```

---

## 📚 Complete Documentation

### 🎯 Getting Started

- **[Getting Started Guide](./docs/GETTING-STARTED.md)** - Start here! Complete tutorial for new developers
- **[Installation Guide](./docs/01-INSTALLATION.md)** - Detailed setup instructions
- **[Environment Configuration](./docs/02-ENVIRONMENT.md)** - Configure your environment
- **[API Quick Reference](./docs/API-QUICK-REFERENCE.md)** - All endpoints at a glance

### 🔐 Authentication & Security

- **[Authentication APIs](./docs/07-AUTH-API.md)** - Register, login, JWT tokens, 2FA
- **[API Standards](./docs/06-API-STANDARDS.md)** - Conventions and best practices

### 🚗 Core Features

- **[Vehicle Management APIs](./docs/08-VEHICLE-API.md)** - Add and manage vehicles
- **[Service Request APIs](./docs/11-SERVICE-REQUEST-API.md)** - Maintenance, parts, insurance
- **[New Cars APIs](./docs/09-NEW-CARS-API.md)** - Browse new vehicles
- **[Used Cars APIs](./docs/10-USED-CARS-API.md)** - Used car marketplace
- **[Blog & Content APIs](./docs/13-BLOG-API.md)** - Content management
- **[DOTM Services APIs](./docs/12-DOTM-API.md)** - Transport management services

### 🛠️ Administration

- **[Admin APIs](./docs/14-ADMIN-API.md)** - Administrative endpoints
- **[User Management](./docs/14-ADMIN-API.md#user-management)** - Manage users and roles

### 📖 Additional Resources

- **[System Architecture](./docs/04-ARCHITECTURE.md)** - Technical architecture
- **[Database Setup](./docs/03-DATABASE.md)** - Database configuration
- **[Error Handling](./docs/15-ERROR-HANDLING.md)** - Error codes and handling
- **[Deployment Guide](./docs/19-DEPLOYMENT.md)** - Production deployment
- **[Troubleshooting](./docs/20-TROUBLESHOOTING.md)** - Common issues and solutions

---

## 🎯 Key Features

### Authentication & Authorization
- ✅ JWT-based authentication
- ✅ Two-Factor Authentication (2FA)
- ✅ Role-based access control (Admin, Staff, User)
- ✅ Email verification with OTP
- ✅ Password reset functionality

### Vehicle Management
- ✅ Add multiple vehicles per user
- ✅ Track vehicle details (brand, model, year, VIN)
- ✅ Service history tracking
- ✅ Mileage tracking

### Service Requests
- ✅ Maintenance & Repairs
- ✅ Parts & Accessories
- ✅ Insurance & Financing
- ✅ Other Services (towing, inspection, etc.)
- ✅ Request status tracking
- ✅ Admin management dashboard

### New & Used Cars
- ✅ Advanced filtering and search
- ✅ Car comparison tool
- ✅ Detailed specifications
- ✅ Image galleries
- ✅ Related blogs and content

### DOTM Services
- ✅ Document management
- ✅ Payment integration
- ✅ Messaging system
- ✅ Notification system
- ✅ Request tracking

### Admin Features
- ✅ Complete dashboard
- ✅ User management
- ✅ Service request management
- ✅ Content management (blogs, cars)
- ✅ Analytics and statistics
- ✅ Approval workflows

---

## 🏗️ Technology Stack

| Component | Technology |
|-----------|-----------|
| Framework | Laravel 12.x |
| Language | PHP 8.2+ |
| Database | MariaDB/MySQL |
| Authentication | JWT (tymon/jwt-auth) |
| Image Processing | Intervention Image |
| 2FA | Google2FA |
| Frontend Assets | Vite, React (admin panel) |
| API Version | v1 |

---

## 📡 API Overview

### Base URL
```
Development: http://localhost:8000/api/v1
Production: https://api.siddhiivehicles.com/api/v1
```

### Authentication
```http
Authorization: Bearer {your-jwt-token}
```

### Example Request
```bash
curl -X POST http://localhost:8000/api/v1/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "user@example.com",
    "password": "password"
  }'
```

### Response Format
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {
    // Response data
  }
}
```

---

## 📦 Postman Collection

Import our complete Postman collection for easy API testing:

**Location**: `docs/Siddhii-Vehicles-API.postman_collection.json`

**Import Steps**:
1. Open Postman
2. Click "Import"
3. Select the collection file
4. Set `base_url` variable to your API URL

---

## 🧪 Testing

```bash
# Run tests
php artisan test

# Run specific test
php artisan test --filter=AuthenticationTest

# With coverage
php artisan test --coverage
```

---

## 🚀 Deployment

### Production Checklist

- [ ] Set `APP_ENV=production`
- [ ] Set `APP_DEBUG=false`
- [ ] Configure production database
- [ ] Set up Redis for caching
- [ ] Configure queue workers
- [ ] Set up cron jobs
- [ ] Configure SSL/HTTPS
- [ ] Set up backups
- [ ] Configure monitoring

See [Deployment Guide](./docs/19-DEPLOYMENT.md) for detailed instructions.

---

## 📊 Project Structure

```
siddhii-vehicles/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── API/V1/          # API Controllers
│   │   │   └── Admin/           # Admin Controllers
│   │   ├── Middleware/          # Custom Middleware
│   │   └── Requests/            # Form Requests
│   ├── Models/                  # Eloquent Models
│   ├── Services/                # Business Logic
│   └── Repositories/            # Data Access Layer
├── database/
│   ├── migrations/              # Database Migrations
│   └── seeders/                 # Database Seeders
├── docs/                        # 📚 Complete Documentation
│   ├── README.md               # Documentation Index
│   ├── GETTING-STARTED.md      # Quick Start Guide
│   ├── 01-INSTALLATION.md      # Installation Guide
│   ├── 07-AUTH-API.md          # Authentication APIs
│   ├── 08-VEHICLE-API.md       # Vehicle APIs
│   ├── 11-SERVICE-REQUEST-API.md # Service Request APIs
│   └── ...                      # More documentation
├── routes/
│   ├── api.php                  # API Routes
│   └── web.php                  # Web Routes
├── storage/
│   ├── app/                     # Application Storage
│   └── logs/                    # Application Logs
└── tests/                       # Test Suite
```

---

## 🤝 Contributing

### Development Workflow

1. Create a feature branch
2. Make your changes
3. Write/update tests
4. Update documentation
5. Submit pull request

### Code Standards

- Follow PSR-12 coding standards
- Write meaningful commit messages
- Add PHPDoc comments
- Update API documentation

---

## 📞 Support & Contact

### Documentation
- **Main Documentation**: [docs/README.md](./docs/README.md)
- **Getting Started**: [docs/GETTING-STARTED.md](./docs/GETTING-STARTED.md)
- **API Reference**: [docs/API-QUICK-REFERENCE.md](./docs/API-QUICK-REFERENCE.md)

### Support Channels
- **Technical Support**: tech@siddhiivehicles.com
- **API Support**: api-support@siddhiivehicles.com
- **Documentation**: docs@siddhiivehicles.com

### Resources
- **API Documentation**: https://docs.siddhiivehicles.com
- **Status Page**: https://status.siddhiivehicles.com
- **Developer Portal**: https://developers.siddhiivehicles.com

---

## 📄 License

This project is proprietary software. All rights reserved.

**Copyright © 2025 Siddhii Vehicles. All rights reserved.**

---

## 🔄 Version History

| Version | Date | Changes |
|---------|------|---------|
| 1.2.0 | 2025-01-15 | Added comprehensive documentation |
| 1.1.0 | 2025-02-01 | Added DOTM services |
| 1.0.0 | 2025-01-01 | Initial release |

---

## 🎯 Quick Links

- 📖 [Complete Documentation](./docs/README.md)
- 🚀 [Getting Started Guide](./docs/GETTING-STARTED.md)
- 📡 [API Quick Reference](./docs/API-QUICK-REFERENCE.md)
- 🔐 [Authentication Guide](./docs/07-AUTH-API.md)
- 🚗 [Vehicle APIs](./docs/08-VEHICLE-API.md)
- 🔧 [Service Request APIs](./docs/11-SERVICE-REQUEST-API.md)
- 🛠️ [Admin APIs](./docs/14-ADMIN-API.md)

---

## 🌟 Features at a Glance

```
┌─────────────────────────────────────────────────────────────┐
│                    Siddhii Vehicles Platform                 │
├─────────────────────────────────────────────────────────────┤
│                                                              │
│  🔐 Authentication    │  🚗 Vehicle Management              │
│  • JWT Tokens         │  • Add/Edit Vehicles                │
│  • 2FA Support        │  • Service History                  │
│  • Email Verification │  • Mileage Tracking                 │
│                       │                                      │
│  🔧 Service Requests  │  🚘 Car Marketplace                 │
│  • Maintenance        │  • New Cars                         │
│  • Parts & Accessories│  • Used Cars                        │
│  • Insurance          │  • Comparisons                      │
│  • Finance            │  • Advanced Filters                 │
│                       │                                      │
│  📝 Content           │  👥 Admin Panel                     │
│  • Blogs              │  • User Management                  │
│  • Categories         │  • Request Management               │
│  • Tags               │  • Analytics                        │
│  • Hero Sections      │  • Content Management               │
│                       │                                      │
└─────────────────────────────────────────────────────────────┘
```

---

**Built with ❤️ using Laravel**

**Last Updated**: January 2025  
**Documentation Version**: 1.2.0
