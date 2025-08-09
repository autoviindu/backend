<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ApprovalRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'approvable_type',
        'approvable_id',
        'submitted_by',
        'submitted_at',
        'submission_notes',
        'submission_data',
        'status',
        'reviewed_by',
        'reviewed_at',
        'review_notes',
        'rejection_reason',
        'revision_requirements',
        'priority',
        'category',
        'changes_summary',
        'ip_address',
        'user_agent',
        'metadata',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'submission_data' => 'array',
        'revision_requirements' => 'array',
        'changes_summary' => 'array',
        'metadata' => 'array',
    ];

    /**
     * Get the approvable model (NewCars, UsedCars, Blog)
     */
    public function approvable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Get the user who submitted the request
     */
    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    /**
     * Get the user who reviewed the request
     */
    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * Get all history records for this approval request
     */
    public function history(): HasMany
    {
        return $this->hasMany(ApprovalHistory::class)->orderBy('created_at', 'desc');
    }

    /**
     * Get all comments for this approval request
     */
    public function comments(): HasMany
    {
        return $this->hasMany(ApprovalComment::class)->orderBy('created_at', 'asc');
    }

    /**
     * Get all notifications for this approval request
     */
    public function notifications(): HasMany
    {
        return $this->hasMany(ApprovalNotification::class)->orderBy('created_at', 'desc');
    }

    /**
     * Scope: Pending approval requests
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope: Approved requests
     */
    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    /**
     * Scope: Rejected requests
     */
    public function scopeRejected($query)
    {
        return $query->where('status', 'rejected');
    }

    /**
     * Scope: Revision requested
     */
    public function scopeRevisionRequested($query)
    {
        return $query->where('status', 'revision_requested');
    }

    /**
     * Scope: High priority requests
     */
    public function scopeHighPriority($query)
    {
        return $query->whereIn('priority', ['high', 'urgent']);
    }

    /**
     * Scope: By model type
     */
    public function scopeForModel($query, $modelType)
    {
        return $query->where('approvable_type', $modelType);
    }

    /**
     * Scope: Submitted by user
     */
    public function scopeSubmittedBy($query, $userId)
    {
        return $query->where('submitted_by', $userId);
    }

    /**
     * Check if the request is pending
     */
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * Check if the request is approved
     */
    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    /**
     * Check if the request is rejected
     */
    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    /**
     * Check if revision is requested
     */
    public function needsRevision(): bool
    {
        return $this->status === 'revision_requested';
    }

    /**
     * Get the display name of the approvable model
     */
    public function getApprovableDisplayNameAttribute(): string
    {
        $modelClass = class_basename($this->approvable_type);
        
        switch ($modelClass) {
            case 'NewCars':
                return 'New Car';
            case 'UsedCars':
                return 'Used Car';
            case 'Blog':
                return 'Blog Post';
            default:
                return $modelClass;
        }
    }

    /**
     * Get the priority color for UI display
     */
    public function getPriorityColorAttribute(): string
    {
        return match($this->priority) {
            'urgent' => '#dc2626',    // red-600
            'high' => '#ea580c',      // orange-600
            'normal' => '#116338',    // brand green
            'low' => '#6b7280',       // gray-500
            default => '#116338'
        };
    }

    /**
     * Get the status color for UI display
     */
    public function getStatusColorAttribute(): string
    {
        return match($this->status) {
            'pending' => '#f59e0b',        // yellow-500
            'approved' => '#10b981',       // green-500
            'rejected' => '#ef4444',       // red-500
            'revision_requested' => '#f59e0b', // yellow-500
            default => '#6b7280'           // gray-500
        };
    }

    /**
     * Get time ago formatted string
     */
    public function getSubmittedAgoAttribute(): string
    {
        return $this->submitted_at->diffForHumans();
    }

    /**
     * Get reviewed time ago formatted string
     */
    public function getReviewedAgoAttribute(): ?string
    {
        return $this->reviewed_at?->diffForHumans();
    }
}