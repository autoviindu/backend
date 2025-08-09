<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalNotification extends Model
{
    use HasFactory;

    protected $fillable = [
        'approval_request_id',
        'user_id',
        'type',
        'title',
        'message',
        'data',
        'is_read',
        'read_at',
        'sent_at',
        'email_sent',
        'push_sent',
        'sms_sent',
    ];

    protected $casts = [
        'data' => 'array',
        'is_read' => 'boolean',
        'read_at' => 'datetime',
        'sent_at' => 'datetime',
        'email_sent' => 'boolean',
        'push_sent' => 'boolean',
        'sms_sent' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the approval request this notification belongs to
     */
    public function approvalRequest(): BelongsTo
    {
        return $this->belongsTo(ApprovalRequest::class);
    }

    /**
     * Get the user this notification is for
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope: Unread notifications
     */
    public function scopeUnread($query)
    {
        return $query->where('is_read', false);
    }

    /**
     * Scope: Read notifications
     */
    public function scopeRead($query)
    {
        return $query->where('is_read', true);
    }

    /**
     * Scope: By notification type
     */
    public function scopeOfType($query, $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope: Sent notifications
     */
    public function scopeSent($query)
    {
        return $query->whereNotNull('sent_at');
    }

    /**
     * Mark notification as read
     */
    public function markAsRead(): void
    {
        if (!$this->is_read) {
            $this->update([
                'is_read' => true,
                'read_at' => now(),
            ]);
        }
    }

    /**
     * Mark notification as unread
     */
    public function markAsUnread(): void
    {
        if ($this->is_read) {
            $this->update([
                'is_read' => false,
                'read_at' => null,
            ]);
        }
    }

    /**
     * Get the notification type display name
     */
    public function getTypeDisplayNameAttribute(): string
    {
        return match($this->type) {
            'submitted' => 'Submitted',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
            'revision_requested' => 'Revision Required',
            'escalated' => 'Escalated',
            'reminder' => 'Reminder',
            default => ucfirst(str_replace('_', ' ', $this->type))
        };
    }

    /**
     * Get the notification type color for UI display
     */
    public function getTypeColorAttribute(): string
    {
        return match($this->type) {
            'submitted' => '#3b82f6',         // blue-500
            'approved' => '#10b981',          // green-500
            'rejected' => '#ef4444',          // red-500
            'revision_requested' => '#f59e0b', // yellow-500
            'escalated' => '#f97316',         // orange-500
            'reminder' => '#8b5cf6',          // violet-500
            default => '#6b7280'              // gray-500
        };
    }

    /**
     * Get time ago formatted string
     */
    public function getTimeAgoAttribute(): string
    {
        return $this->created_at->diffForHumans();
    }

    /**
     * Check if any delivery method was successful
     */
    public function wasDelivered(): bool
    {
        return $this->email_sent || $this->push_sent || $this->sms_sent;
    }

    /**
     * Get delivery status array
     */
    public function getDeliveryStatusAttribute(): array
    {
        return [
            'email' => $this->email_sent,
            'push' => $this->push_sent,
            'sms' => $this->sms_sent,
        ];
    }
}