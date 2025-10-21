# Logging Strategy for Siddhii Vehicles

## Principles
1. **Log only actionable information** - Don't log routine success operations
2. **Performance-critical paths** - Track slow queries (>100ms)
3. **Business-critical events** - User actions, payments, bookings
4. **Errors and warnings** - All failures and edge cases
5. **Security events** - Authentication, authorization failures

## What to LOG

### ✅ DO Log:
- **Errors & Exceptions** - All caught exceptions with context
- **Slow Queries** - Database queries >100ms
- **Authentication Events** - Login failures, 2FA attempts
- **Business Transactions** - Payments, bookings, DOTM requests
- **External API Calls** - Third-party service requests/failures
- **Security Events** - Unauthorized access attempts
- **Data Mutations** - Create/Update/Delete of critical records

### ❌ DON'T Log:
- Successful GET requests (unless performance issue)
- Routine validation failures (return to user instead)
- Every single database query
- Sensitive data (passwords, tokens, PII)
- Redundant information already in request/response

## Log Levels

```php
Log::emergency() // System unusable
Log::alert()     // Immediate action required
Log::critical()  // Critical conditions
Log::error()     // Runtime errors
Log::warning()   // Warning conditions
Log::notice()    // Normal but significant
Log::info()      // Informational (business events)
Log::debug()     // Debug information (dev only)
```

## Strategic Logging Points

### 1. Authentication & Authorization
```php
// Login failures
Log::warning('Login failed', ['email' => $email, 'ip' => $request->ip()]);

// Unauthorized access
Log::warning('Unauthorized access attempt', ['user_id' => auth()->id(), 'resource' => $resource]);
```

### 2. Business Transactions
```php
// DOTM request submission
Log::info('DOTM request created', ['request_id' => $request->id, 'user_id' => $userId, 'service_id' => $serviceId]);

// Payment processing
Log::info('Payment initiated', ['amount' => $amount, 'user_id' => $userId]);
Log::error('Payment failed', ['error' => $e->getMessage(), 'user_id' => $userId]);
```

### 3. Performance Monitoring
```php
// Slow queries only
if ($queryTime > 0.1) {
    Log::warning('Slow query detected', ['time' => $queryTime, 'endpoint' => $request->path()]);
}
```

### 4. External Services
```php
// API calls
Log::info('External API call', ['service' => 'payment_gateway', 'endpoint' => $url]);
Log::error('External API failed', ['service' => 'payment_gateway', 'error' => $e->getMessage()]);
```

### 5. Data Integrity
```php
// Critical updates
Log::info('Car status changed', ['car_id' => $id, 'from' => $oldStatus, 'to' => $newStatus]);
```

## Context to Include

Always include relevant context:
```php
Log::error('Error message', [
    'user_id' => auth()->id(),
    'ip' => request()->ip(),
    'url' => request()->fullUrl(),
    'error' => $exception->getMessage(),
    'trace' => $exception->getTraceAsString() // Only for errors
]);
```

## Performance Logging Pattern

```php
$startTime = microtime(true);
// ... operation ...
$duration = microtime(true) - $startTime;

if ($duration > 0.1) { // Only log if >100ms
    Log::warning('Slow operation', [
        'operation' => 'car_listing',
        'duration_ms' => round($duration * 1000, 2)
    ]);
}
```

## Files to Review and Clean

### High Priority (Remove Excessive Logs):
1. `BrandController.php` - 20 logs (likely too many)
2. `AdminCarController.php` - 17 logs (review for redundancy)
3. `UsedCarController.php` - 12 logs (keep performance logs only)

### Keep Logs:
- `AuthController.php` - Security-related logs
- `DotmServiceRequestController.php` - Business transaction logs
- `UserProfileController.php` - User action logs

## Implementation Checklist

- [ ] Remove routine success logs from GET endpoints
- [ ] Keep error and exception logs
- [ ] Add performance logs for slow queries (>100ms)
- [ ] Log all business transactions (DOTM, payments, bookings)
- [ ] Log authentication/authorization failures
- [ ] Remove sensitive data from logs
- [ ] Add context (user_id, ip) to all logs
