<?php

namespace App\Models\DOTM;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DotmNotification extends Model
{
    use HasFactory;

    protected $table = 'dotm_notifications';

    protected $fillable = [
        'user_id',
        'request_id',
        'type',
        'title',
        'message',
        'is_read',
        'sent_via_email',
        'sent_via_sms',
        'email_sent_at',
        'sms_sent_at',
    ];

    protected $casts = [
        'is_read' => 'boolean',
        'sent_via_email' => 'boolean',
        'sent_via_sms' => 'boolean',
        'email_sent_at' => 'datetime',
        'sms_sent_at' => 'datetime',
    ];

    /**
     * Get the user that owns the notification.
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the service request that the notification is about.
     */
    public function request()
    {
        return $this->belongsTo(DotmServiceRequest::class, 'request_id');
    }

    /**
     * Scope to get only unread notifications.
     */
    public function scopeUnread($query)
    {
        return $query->where('is_read', false);
    }

    /**
     * Scope to get only read notifications.
     */
    public function scopeRead($query)
    {
        return $query->where('is_read', true);
    }

    /**
     * Scope to filter by type.
     */
    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope to get recent notifications.
     */
    public function scopeRecent($query, $days = 30)
    {
        return $query->where('created_at', '>=', now()->subDays($days));
    }

    /**
     * Get the type display name.
     */
    public function getTypeDisplayAttribute()
    {
        return match($this->type) {
            'status_update' => 'Status Update',
            'document_required' => 'Document Required',
            'payment_due' => 'Payment Due',
            'completed' => 'Completed',
            'reminder' => 'Reminder',
            default => ucfirst(str_replace('_', ' ', $this->type))
        };
    }

    /**
     * Mark notification as read.
     */
    public function markAsRead()
    {
        $this->update(['is_read' => true]);
    }

    /**
     * Mark notification as unread.
     */
    public function markAsUnread()
    {
        $this->update(['is_read' => false]);
    }

    /**
     * Get the time ago format.
     */
    public function getCreatedAgoAttribute()
    {
        return $this->created_at->diffForHumans();
    }

    /**
     * Check if notification was sent via email.
     */
    public function wasSentViaEmail()
    {
        return $this->sent_via_email;
    }

    /**
     * Check if notification was sent via SMS.
     */
    public function wasSentViaSms()
    {
        return $this->sent_via_sms;
    }
}