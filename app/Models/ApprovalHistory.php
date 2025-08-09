<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalHistory extends Model
{
    use HasFactory;

    protected $fillable = [
        'approval_request_id',
        'user_id',
        'action',
        'notes',
        'data_before',
        'data_after',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'data_before' => 'array',
        'data_after' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the approval request this history belongs to
     */
    public function approvalRequest(): BelongsTo
    {
        return $this->belongsTo(ApprovalRequest::class);
    }

    /**
     * Get the user who performed this action
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the action display name
     */
    public function getActionDisplayNameAttribute(): string
    {
        return match($this->action) {
            'submitted' => 'Submitted for Approval',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
            'revision_requested' => 'Revision Requested',
            'resubmitted' => 'Resubmitted',
            'escalated' => 'Escalated',
            'auto_approved' => 'Auto-Approved',
            default => ucfirst(str_replace('_', ' ', $this->action))
        };
    }

    /**
     * Get the action color for UI display
     */
    public function getActionColorAttribute(): string
    {
        return match($this->action) {
            'submitted' => '#3b82f6',        // blue-500
            'approved' => '#10b981',         // green-500
            'rejected' => '#ef4444',         // red-500
            'revision_requested' => '#f59e0b', // yellow-500
            'resubmitted' => '#8b5cf6',      // purple-500
            'escalated' => '#f97316',        // orange-500
            'auto_approved' => '#10b981',    // green-500
            default => '#6b7280'             // gray-500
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
     * Check if this action changed data
     */
    public function hasDataChanges(): bool
    {
        return !empty($this->data_before) || !empty($this->data_after);
    }

    /**
     * Get the differences between before and after data
     */
    public function getDataDifferences(): array
    {
        if (!$this->hasDataChanges()) {
            return [];
        }

        $before = $this->data_before ?? [];
        $after = $this->data_after ?? [];
        
        $differences = [];
        
        // Find added or changed keys
        foreach ($after as $key => $value) {
            if (!isset($before[$key]) || $before[$key] !== $value) {
                $differences[$key] = [
                    'before' => $before[$key] ?? null,
                    'after' => $value,
                    'type' => !isset($before[$key]) ? 'added' : 'changed'
                ];
            }
        }
        
        // Find removed keys
        foreach ($before as $key => $value) {
            if (!isset($after[$key])) {
                $differences[$key] = [
                    'before' => $value,
                    'after' => null,
                    'type' => 'removed'
                ];
            }
        }
        
        return $differences;
    }
}