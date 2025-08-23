<?php

namespace App\Models\DOTM;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class DotmServiceRequest extends Model
{
    use HasFactory;

    protected $table = 'dotm_service_requests';

    protected $fillable = [
        'request_number',
        'user_id',
        'service_id',
        'status',
        'priority',
        'customer_name',
        'customer_phone',
        'customer_email',
        'customer_address',
        'customer_citizenship',
        'service_data',
        // New structured fields
        'service_category',
        'other_service_category',
        'vehicle_type',
        'vehicle_brand_model',
        'vehicle_manufacture_year',
        'vehicle_fuel_type',
        'vehicle_registration_number',
        'customer_alt_phone',
        'province_municipality',
        'needs_document_pickup_dropoff',
        'wants_appointment_assistance',
        'wants_sms_phone_updates',
        'info_confirmed',
        'terms_agreed',
        // End of new fields
        'submitted_documents',
        'additional_requirements',
        'customer_notes',
        'assigned_staff_id',
        'estimated_completion_date',
        'actual_completion_date',
        'dotm_office_location',
        'dotm_application_number',
        'dotm_tracking_number',
        'estimated_cost',
        'final_cost',
        'payment_status',
        'payment_method',
        'payment_reference',
        'submitted_at',
        'started_processing_at',
        'completed_at',
    ];

    protected $casts = [
        'service_data' => 'array',
        'submitted_documents' => 'array',
        'estimated_cost' => 'decimal:2',
        'final_cost' => 'decimal:2',
        'estimated_completion_date' => 'date',
        'actual_completion_date' => 'date',
        'submitted_at' => 'datetime',
        'started_processing_at' => 'datetime',
        'completed_at' => 'datetime',
        // New field casts
        'needs_document_pickup_dropoff' => 'boolean',
        'wants_appointment_assistance' => 'boolean',
        'wants_sms_phone_updates' => 'boolean',
        'info_confirmed' => 'boolean',
        'terms_agreed' => 'boolean',
    ];

    /**
     * The attributes that should be hidden for arrays.
     */
    protected $hidden = [
        'customer_citizenship',
    ];

    /**
     * Get the user that owns the service request.
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the service that this request is for.
     */
    public function service()
    {
        return $this->belongsTo(DotmService::class, 'service_id');
    }

    /**
     * Get the staff member assigned to this request.
     */
    public function assignedStaff()
    {
        return $this->belongsTo(User::class, 'assigned_staff_id');
    }

    /**
     * Get the documents for this request.
     */
    public function documents()
    {
        return $this->hasMany(DotmDocument::class, 'request_id');
    }

    /**
     * Get the messages for this request.
     */
    public function messages()
    {
        return $this->hasMany(DotmRequestMessage::class, 'request_id')
                   ->orderBy('created_at', 'asc');
    }

    /**
     * Get the payments for this request.
     */
    public function payments()
    {
        return $this->hasMany(DotmPayment::class, 'request_id');
    }

    /**
     * Get the status history for this request.
     */
    public function statusHistory()
    {
        return $this->hasMany(DotmRequestStatusHistory::class, 'request_id')
                   ->orderBy('created_at', 'desc');
    }

    /**
     * Get the feedback for this request.
     */
    public function feedback()
    {
        return $this->hasOne(DotmServiceFeedback::class, 'request_id');
    }

    /**
     * Get the notifications for this request.
     */
    public function notifications()
    {
        return $this->hasMany(DotmNotification::class, 'request_id');
    }

    /**
     * Scope to filter by status.
     */
    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope to filter by priority.
     */
    public function scopeByPriority($query, $priority)
    {
        return $query->where('priority', $priority);
    }

    /**
     * Scope to filter by assigned staff.
     */
    public function scopeByAssignedStaff($query, $staffId)
    {
        return $query->where('assigned_staff_id', $staffId);
    }

    /**
     * Scope to get pending requests.
     */
    public function scopePending($query)
    {
        return $query->whereIn('status', ['submitted', 'under_review', 'documents_required', 'in_progress']);
    }

    /**
     * Scope to get completed requests.
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    /**
     * Scope to search requests.
     */
    public function scopeSearch($query, $term)
    {
        return $query->where(function (Builder $query) use ($term) {
            $query->where('request_number', 'like', "%{$term}%")
                  ->orWhere('customer_name', 'like', "%{$term}%")
                  ->orWhere('customer_phone', 'like', "%{$term}%")
                  ->orWhere('customer_email', 'like', "%{$term}%");
        });
    }

    /**
     * Get the route key for the model.
     */
    public function getRouteKeyName()
    {
        return 'request_number';
    }

    /**
     * Get the progress percentage based on status.
     */
    public function getProgressPercentageAttribute()
    {
        $statusProgress = [
            'draft' => 0,
            'submitted' => 10,
            'under_review' => 25,
            'documents_required' => 15,
            'in_progress' => 60,
            'completed' => 100,
            'cancelled' => 0,
            'on_hold' => 30
        ];

        return $statusProgress[$this->status] ?? 0;
    }

    /**
     * Get the status display name.
     */
    public function getStatusDisplayAttribute()
    {
        return ucfirst(str_replace('_', ' ', $this->status));
    }

    /**
     * Get the priority display name.
     */
    public function getPriorityDisplayAttribute()
    {
        return ucfirst($this->priority);
    }

    /**
     * Check if request is overdue.
     */
    public function isOverdue()
    {
        return $this->estimated_completion_date && 
               $this->estimated_completion_date->isPast() && 
               $this->status !== 'completed';
    }

    /**
     * Check if request is completed.
     */
    public function isCompleted()
    {
        return $this->status === 'completed';
    }

    /**
     * Check if request can be cancelled.
     */
    public function canBeCancelled()
    {
        return !in_array($this->status, ['completed', 'cancelled']);
    }

    /**
     * Generate next request number.
     */
    public static function generateRequestNumber()
    {
        $year = date('Y');
        $lastRequest = self::whereYear('created_at', $year)
                          ->orderBy('id', 'desc')
                          ->first();
        
        $sequence = $lastRequest ? (int)substr($lastRequest->request_number, -6) + 1 : 1;
        
        return "DSR-{$year}-" . str_pad($sequence, 6, '0', STR_PAD_LEFT);
    }
}