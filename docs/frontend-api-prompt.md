# Used Car API Endpoints

This document provides details on the endpoints available in the `UsedCarControllerV2.php` controller, including the data structure and usage examples.

## 1. Get Paginated List of Used Cars with Filters

**Endpoint:** `GET /api/v1/used-cars`

**Query Parameters:**
- `brands`: Array of brand IDs.
- `body_types`: Array of body type IDs.
- `fuel_types`: Array of fuel type IDs.
- `transmissions`: Array of transmission IDs.
- `year_from`: Minimum year.
- `year_to`: Maximum year.
- `price_from`: Minimum price.
- `price_to`: Maximum price.
- `mileage_from`: Minimum mileage.
- `mileage_to`: Maximum mileage.
- `max_owners`: Maximum number of owners.
- `provinces`: Array of province names.
- `test_drive_available`: Boolean indicating if test drive is available.
- `loan_available`: Boolean indicating if loan is available.
- `exchange_offer`: Boolean indicating if exchange offer is available.
- `negotiable`: Boolean indicating if the car is negotiable.
- `verified_seller`: Boolean indicating if the seller is verified.
- `seller_types`: Array of seller type IDs.
- `colors`: Array of color IDs.
- `sort_by`: Field to sort by (e.g., `price`, `year`).
- `sort_order`: Sort order (`asc` or `desc`).
- `per_page`: Number of results per page (default: 12, max: 50).

**Response:**
```json
{
    "success": true,
    "data": {
        "cars": [...],
        "pagination": {
            "total": 100,
            "per_page": 12,
            "current_page": 1,
            "last_page": 9,
            "from": 1,
            "to": 12
        }
    },
    "meta": {
        "applied_filters": {...},
        "results_count": 12
    }
}
```

## 2. Get Single Used Car by Slug

**Endpoint:** `GET /api/v1/used-cars/{slug}`

**Response:**
```json
{
    "success": true,
    "data": {
        "id": 1,
        "slug": "toyota-corolla-2020",
        "name": "Toyota Corolla 2020",
        "description": "A reliable and efficient car...",
        "price": 15000,
        "mileage": 50000,
        "year": 2020,
        "brand": {...},
        "body_type": {...},
        "fuel_type": {...},
        "transmission": {...},
        "images": [...],
        "features": [...],
        "seller": {...}
    }
}
```

## 3. Get Similar Cars for a Specific Car

**Endpoint:** `GET /api/v1/used-cars/{slug}/similar`

**Response:**
```json
{
    "success": true,
    "data": [...]
}
```

## 4. Get Filter Options for Frontend

**Endpoint:** `GET /api/v1/used-cars/filters`

**Response:**
```json
{
    "success": true,
    "data": {
        "brands": [...],
        "body_types": [...],
        "fuel_types": [...],
        "transmissions": [...],
        "years": [...],
        "prices": [...],
        "mileages": [...],
        "max_owners": [...],
        "provinces": [...],
        "colors": [...]
    }
}
```

## 5. Get Featured Used Cars

**Endpoint:** `GET /api/v1/used-cars/featured`

**Query Parameters:**
- `limit`: Number of featured cars to return (default: 8, max: 20).

**Response:**
```json
{
    "success": true,
    "data": [...]
}
```

## 6. Get Latest Used Cars

**Endpoint:** `GET /api/v1/used-cars/latest`

**Query Parameters:**
- `limit`: Number of latest cars to return (default: 8, max: 20).

**Response:**
```json
{
    "success": true,
    "data": [...]
}
```

## 7. Search Used Cars by Keyword

**Endpoint:** `GET /api/v1/used-cars/search`

**Query Parameters:**
- `q`: Search keyword (required).
- `brands`: Array of brand IDs.
- `body_types`: Array of body type IDs.
- `fuel_types`: Array of fuel type IDs.
- `transmissions`: Array of transmission IDs.
- `year_from`: Minimum year.
- `year_to`: Maximum year.
- `price_from`: Minimum price.
- `price_to`: Maximum price.
- `mileage_from`: Minimum mileage.
- `mileage_to`: Maximum mileage.
- `max_owners`: Maximum number of owners.
- `provinces`: Array of province names.
- `per_page`: Number of results per page (default: 12, max: 50).

**Response:**
```json
{
    "success": true,
    "data": {
        "cars": [...],
        "pagination": {
            "total": 100,
            "per_page": 12,
            "current_page": 1,
            "last_page": 9,
            "from": 1,
            "to": 12
        }
    },
    "meta": {
        "keyword": "toyota",
        "results_count": 12
    }
}
```

## 8. Get Used Car Statistics (for Admin/Dashboard)

**Endpoint:** `GET /api/v1/used-cars/stats`

**Response:**
```json
{
    "success": true,
    "data": {
        "total_cars": 1000,
        "featured_cars": 50,
        "latest_cars": 20,
        "total_inquiries": 150,
        "total_sellers": 100
    }
}
```

## 9. Handle Car Inquiries

**Endpoint:** `POST /api/v1/used-cars/{slug}/inquire`

**Request Body:**
```json
{
    "inquiry_type": "general",
    "name": "John Doe",
    "phone": "1234567890",
    "email": "john.doe@example.com",
    "message": "I am interested in this car."
}
```

**Response:**
```json
{
    "success": true,
    "message": "Your inquiry has been submitted successfully. We will contact you soon."
}
```

## 10. Get Provinces List for Filters

**Endpoint:** `GET /api/v1/used-cars/provinces`

**Response:**
```json
{
    "success": true,
    "data": ["Province 1", "Province 2", "Province 3"]
}
