<?php

namespace App\Models\DOTM;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DotmRequestMessage extends Model
{
    use HasFactory;

    protected $table = 'dotm_request_messages';

    protected $fillable = [
        'request_id',
        'sender_type',
        'sender_id',
        'message',
        'message_type',
        'is_visible_to_customer',
        'attachments',
    ];

    protected $casts = [
        'attachments' => 'array',
        'is_visible_to_customer' => 'boolean',
    ];

    /**
     * Get the service request that owns the message.
     */
    public function request()
    {
        return $this->belongsTo(DotmServiceRequest::class, 'request_id');
    }

    /**
     * Get the user who sent the message.
     */
    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    /**
     * Scope to get only customer visible messages.
     */
    public function scopeVisibleToCustomer($query)
    {
        return $query->where('is_visible_to_customer', true);
    }

    /**
     * Scope to filter by message type.
     */
    public function scopeByType($query, $type)
    {
        return $query->where('message_type', $type);
    }

    /**
     * Scope to filter by sender type.
     */
    public function scopeBySenderType($query, $senderType)
    {
        return $query->where('sender_type', $senderType);
    }

    /**
     * Get the message type display name.
     */
    public function getMessageTypeDisplayAttribute()
    {
        return ucfirst(str_replace('_', ' ', $this->message_type));
    }

    /**
     * Get the sender type display name.
     */
    public function getSenderTypeDisplayAttribute()
    {
        return ucfirst($this->sender_type);
    }

    /**
     * Get the sender name.
     */
    public function getSenderNameAttribute()
    {
        if ($this->sender_type === 'system') {
            return 'System';
        } elseif ($this->sender) {
            return $this->sender->name;
        } else {
            return 'Unknown';
        }
    }

    /**
     * Check if message has attachments.
     */
    public function hasAttachments()
    {
        return !empty($this->attachments);
    }

    /**
     * Get the attachment count.
     */
    public function getAttachmentCountAttribute()
    {
        return $this->attachments ? count($this->attachments) : 0;
    }
}