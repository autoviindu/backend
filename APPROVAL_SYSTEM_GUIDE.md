# Siddhii Vehicles Approval System

## Overview

The Approval System is a comprehensive content moderation solution that ensures all content created by moderators requires approval from administrators or super administrators before publication.

## Key Features

- **Role-Based Permissions**: Different roles (Super Admin, Admin, Moderator, User) with specific capabilities
- **Multi-Model Support**: Works with New Cars, Used Cars, and Blog Posts
- **Comprehensive Tracking**: Full audit trail of all approval actions
- **Real-time Notifications**: Instant notifications for status changes
- **Branded UI**: Consistent design matching Siddhii brand colors
- **Advanced Filtering**: Filter by status, priority, model type, and search
- **Comment System**: Discussion capability on approval requests

## Architecture

### Database Structure

#### Core Tables
- `approval_requests`: Main approval tracking
- `approval_history`: Complete audit trail
- `approval_comments`: Discussion system
- `approval_notifications`: Notification management
- `approval_workflow_rules`: Configurable approval rules

### Models

#### Primary Models
- `ApprovalRequest`: Core approval request management
- `ApprovalHistory`: Audit trail tracking
- `ApprovalComment`: Comment system
- `ApprovalNotification`: Notification handling

#### Trait Integration
All approvable models (NewCars, UsedCars, Blog) use the `Approvable` trait which provides:
- Automatic approval request creation
- Status management methods
- History tracking
- Notification sending

## User Roles & Permissions

### Super Admin (`super_admin`)
- **Permissions**: All permissions (*)
- **Capabilities**: 
  - Can approve/reject all content instantly
  - Manage users and system settings
  - Access all approval features

### Admin (`admin`)
- **Permissions**:
  - `view_approvals`
  - `approve_content`
  - `reject_content`
  - `request_revisions`
  - `manage_users`
  - `view_analytics`
  - `manage_cars`
  - `manage_blogs`
  - `manage_categories`
  - `manage_brands`

- **Capabilities**:
  - Review and approve/reject moderator submissions
  - Request revisions with specific requirements
  - Add comments to approval requests
  - View comprehensive approval statistics

### Moderator (`moderator`)
- **Permissions**:
  - `create_content`
  - `edit_own_content`
  - `view_own_requests`
  - `submit_for_approval`
  - `comment_on_approvals`

- **Capabilities**:
  - Create new cars, used cars, and blog posts (requires approval)
  - Edit own content (requires approval if significant changes)
  - View status of own approval requests
  - Comment on own approval requests

### User (`user`)
- **Permissions**:
  - `view_public_content`
  - `submit_test_drive_requests`
  - `view_own_profile`

- **Capabilities**:
  - Standard user functions
  - No approval system access

## Workflow Process

### 1. Content Creation/Update by Moderator

```
Moderator creates/edits content
    ↓
Approvable trait detects need for approval
    ↓
ApprovalRequest automatically created
    ↓
ApprovalHistory record added (action: 'submitted')
    ↓
Notifications sent to all admins
    ↓
Content status set to 'pending_approval'
```

### 2. Admin Review Process

```
Admin receives notification
    ↓
Admin reviews content in Approval Dashboard
    ↓
Admin can:
├── Approve → Content goes live
├── Reject → Content stays draft
└── Request Revision → Moderator needs to fix issues
```

### 3. Status Flow

```
pending → approved (content published)
pending → rejected (content remains draft)
pending → revision_requested → resubmitted → pending
```

## API Endpoints

### Core Approval Management
- `GET /api/v1/admin/approvals` - List all approval requests
- `GET /api/v1/admin/approvals/{id}` - Get single approval request
- `POST /api/v1/admin/approvals/{id}/approve` - Approve request
- `POST /api/v1/admin/approvals/{id}/reject` - Reject request
- `POST /api/v1/admin/approvals/{id}/request-revision` - Request revision
- `POST /api/v1/admin/approvals/{id}/comments` - Add comment
- `GET /api/v1/admin/approvals/stats` - Get approval statistics
- `GET /api/v1/admin/approvals/my-requests` - Get user's own requests (moderators)

### Request/Response Examples

#### List Approvals
```http
GET /api/v1/admin/approvals?status=pending&priority=high
Authorization: Bearer {token}

Response:
{
  "success": true,
  "data": [
    {
      "id": 1,
      "approvable_type": "App\\Models\\NewCars",
      "approvable_id": 5,
      "status": "pending",
      "priority": "high",
      "submitted_by": {
        "id": 3,
        "name": "Content Moderator",
        "email": "moderator@siddhii.com"
      },
      "approvable": {
        "id": 5,
        "model": "Model X",
        "brand_name": "Tesla"
      },
      "submitted_at": "2025-08-06T02:00:00.000000Z",
      "submitted_ago": "2 hours ago"
    }
  ],
  "pagination": {
    "current_page": 1,
    "last_page": 1,
    "per_page": 20,
    "total": 1
  },
  "stats": {
    "total": 15,
    "pending": 5,
    "approved": 8,
    "rejected": 2
  }
}
```

#### Approve Request
```http
POST /api/v1/admin/approvals/1/approve
Authorization: Bearer {token}
Content-Type: application/json

{
  "notes": "Content looks good, approved for publication",
  "metadata": {
    "approved_sections": ["all"]
  }
}

Response:
{
  "success": true,
  "message": "Request approved successfully",
  "data": {
    "id": 1,
    "status": "approved",
    "reviewed_by": {
      "id": 1,
      "name": "Administrator"
    },
    "reviewed_at": "2025-08-06T04:00:00.000000Z"
  }
}
```

## Frontend Integration

### React Component
The `ApprovalDashboard` component provides:
- Real-time approval request listing
- Advanced filtering and search
- Quick approve/reject actions
- Detailed view modal
- Statistics dashboard

### Key Features:
- **Branded Design**: Uses Siddhii color scheme (#116338, #FAFCFA, #172b16)
- **Responsive Layout**: Works on all screen sizes
- **Real-time Updates**: Automatic refresh after actions
- **Error Handling**: Comprehensive error messaging with toast notifications
- **Loading States**: Visual feedback during actions

### Usage Example:
```tsx
import ApprovalDashboard from './admin/components/ApprovalDashboard';

// In your admin app
<Route path="/admin/approvals" component={ApprovalDashboard} />
```

## Model Integration

### Adding Approval to New Models

To make a new model approvable:

1. **Add the Approvable trait**:
```php
use App\Traits\Approvable;

class YourModel extends Model
{
    use Approvable;
    
    // ... other model code
}
```

2. **Implement required methods**:
```php
protected function getApprovableData(): array
{
    return [
        'field1' => $this->field1,
        'field2' => $this->field2,
        // ... relevant fields for approval
    ];
}

protected function getApprovalPriority(): string
{
    // Return 'low', 'normal', 'high', or 'urgent'
    return 'normal';
}

protected function getApprovalCategory(): string
{
    // Return category like 'new_listing', 'content_update', etc.
    return 'new_listing';
}

protected function getChangesSummary(?array $originalData): array
{
    // Return summary of what changed
    return ['action' => 'created'];
}

protected function getApprovalMetadata(): array
{
    // Return additional metadata for approval
    return ['model_type' => 'your_model'];
}

protected function hasPendingApprovalStatus(): bool
{
    // Return true if model has status field supporting approval workflow
    return true;
}
```

## Configuration

### Environment Variables
No additional environment variables required - uses existing database connection.

### Database Setup
```bash
# Run the approval system migration
php artisan migrate

# Seed the roles and sample users
php artisan db:seed --class=ApprovalSystemSeeder
```

### Sample Users Created
- **Super Admin**: `superadmin@siddhii.com` / `super123`
- **Admin**: `admin@siddhii.com` / `admin123` (may skip if exists)
- **Moderator**: `moderator@siddhii.com` / `mod123`

## Security Considerations

### Authorization
- All approval endpoints require JWT authentication
- Role-based access control enforced at controller level
- Users can only view/comment on relevant requests

### Data Protection
- IP addresses logged for audit trail
- User agent tracking for security
- Complete history preservation (never deleted)

### Input Validation
- All inputs validated and sanitized
- File upload restrictions (if applicable)
- XSS protection through proper escaping

## Monitoring & Analytics

### Built-in Statistics
- Total requests by status
- Processing time averages
- Activity by time period (today, week, month)
- Breakdown by content type (New Cars, Used Cars, Blogs)
- Priority distribution

### Available Metrics:
```php
[
    'total' => 150,
    'pending' => 12,
    'approved' => 120,
    'rejected' => 18,
    'revision_requested' => 5,
    'high_priority' => 8,
    'by_model' => [
        'new_cars' => 80,
        'used_cars' => 50,
        'blog_posts' => 20
    ],
    'recent_activity' => [
        'today' => 5,
        'this_week' => 15,
        'this_month' => 45
    ],
    'avg_processing_hours' => 4.2
]
```

## Troubleshooting

### Common Issues

#### 1. Approval Requests Not Created
- **Cause**: Approvable trait not added or user doesn't have moderator role
- **Solution**: Ensure model uses `Approvable` trait and user has `moderator` role

#### 2. Permissions Denied
- **Cause**: User role not properly assigned
- **Solution**: Check user's roles in database: `SELECT * FROM role_user WHERE user_id = X`

#### 3. Notifications Not Working
- **Cause**: No admin users found or notification creation failed
- **Solution**: Ensure admin users exist with proper roles

#### 4. Frontend Errors
- **Cause**: Missing JWT token or API endpoint changes
- **Solution**: Check browser console for specific errors and verify token is present

### Debug Commands

```bash
# Check approval system setup
php artisan tinker
>>> App\Models\ApprovalRequest::count()
>>> App\Models\Role::pluck('role')
>>> App\Models\User::with('roles')->get(['id', 'email'])

# Test moderator user
>>> $moderator = App\Models\User::where('email', 'moderator@siddhii.com')->first()
>>> $moderator->hasRole('moderator')
>>> $moderator->needsApproval()
```

## Performance Considerations

### Database Optimization
- Indexes on frequently queried fields (`status`, `submitted_at`, `approvable_type`)
- Efficient pagination with `perPage` limits
- Eager loading to prevent N+1 queries

### Caching Strategy
- Consider caching approval statistics for high-traffic scenarios
- Cache user roles to reduce database queries

### Cleanup
- Consider archiving old approval records (>1 year)
- Implement soft deletes for important audit trail preservation

## Future Enhancements

### Planned Features
1. **Email Notifications**: Real-time email alerts for status changes
2. **Slack Integration**: Approval notifications in Slack channels
3. **Bulk Actions**: Approve/reject multiple requests at once
4. **Advanced Workflows**: Multi-step approval processes
5. **Template Comments**: Pre-defined rejection/revision reasons
6. **SLA Tracking**: Time-based escalation rules
7. **API Webhooks**: External system notifications

### Extensibility
The approval system is designed to be:
- **Modular**: Easy to add new approvable models
- **Configurable**: Workflow rules can be customized per model type
- **Scalable**: Supports high volumes with proper indexing
- **Integrable**: REST API allows external tool integration

## Support

For technical issues or feature requests:
1. Check this documentation first
2. Review error logs in `storage/logs/laravel.log`
3. Use debug commands provided in troubleshooting section
4. Contact the development team with specific error details

---

**Last Updated**: August 6, 2025  
**Version**: 1.0.0  
**Compatibility**: Laravel 10+, React 18+