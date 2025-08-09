<?php

namespace App\Models\DOTM;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DotmRequestStatusHistory extends Model
{
    use HasFactory;

    protected $table = 'dotm_request_status_history';

    protected $fillable = [
        'request_id',
        'from_status',
        'to_status',
        'changed_by',
        'reason',
        'notes',
    ];

    /**
     * Get the service request that owns the status history.
     */
    public function request()
    {
        return $this->belongsTo(DotmServiceRequest::class, 'request_id');
    }

    /**
     * Get the user who changed the status.
     */
    public function changedBy()
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    /**
     * Get the from status display name.
     */
    public function getFromStatusDisplayAttribute()
    {
        return $this->from_status ? ucfirst(str_replace('_', ' ', $this->from_status)) : 'N/A';
    }

    /**
     * Get the to status display name.
     */
    public function getToStatusDisplayAttribute()
    {
        return ucfirst(str_replace('_', ' ', $this->to_status));
    }

    /**
     * Get the changed by name.
     */
    public function getChangedByNameAttribute()
    {
        return $this->changedBy ? $this->changedBy->name : 'System';
    }

    /**
     * Get the time ago format.
     */
    public function getCreatedAgoAttribute()
    {
        return $this->created_at->diffForHumans();
    }
}