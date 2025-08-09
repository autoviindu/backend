<?php

namespace App\Traits;

use App\Models\ApprovalRequest;
use App\Models\ApprovalHistory;
use App\Models\ApprovalComment;
use App\Models\ApprovalNotification;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

trait Approvable
{
    /**
     * Boot the trait
     */
    protected static function bootApprovable()
    {
        // When a model is created by a moderator, automatically create an approval request
        static::created(function ($model) {
            if ($model->needsApproval()) {
                $model->submitForApproval('New item created');
            }
        });

        // When a model is updated by a moderator, create approval request for changes
        static::updated(function ($model) {
            if ($model->needsApproval() && $model->wasChanged() && !$model->isApprovalInProgress()) {
                $model->submitForApproval('Item updated', $model->getOriginal());
            }
        });
    }

    /**
     * Get all approval requests for this model
     */
    public function approvalRequests(): MorphMany
    {
        return $this->morphMany(ApprovalRequest::class, 'approvable');
    }

    /**
     * Get the latest approval request
     */
    public function latestApprovalRequest(): MorphOne
    {
        return $this->morphOne(ApprovalRequest::class, 'approvable')->latestOfMany();
    }

    /**
     * Get the active approval request (pending or revision_requested)
     */
    public function activeApprovalRequest(): MorphOne
    {
        return $this->morphOne(ApprovalRequest::class, 'approvable')
                    ->whereIn('status', ['pending', 'revision_requested'])
                    ->latestOfMany();
    }

    /**
     * Submit this model for approval
     */
    public function submitForApproval(string $notes = null, array $originalData = null): ApprovalRequest
    {
        DB::beginTransaction();
        
        try {
            // Create the approval request
            $approvalRequest = $this->approvalRequests()->create([
                'submitted_by' => Auth::id(),
                'submitted_at' => now(),
                'submission_notes' => $notes,
                'submission_data' => $this->getApprovableData(),
                'status' => 'pending',
                'priority' => $this->getApprovalPriority(),
                'category' => $this->getApprovalCategory(),
                'changes_summary' => $this->getChangesSummary($originalData),
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'metadata' => $this->getApprovalMetadata(),
            ]);

            // Create history record
            ApprovalHistory::create([
                'approval_request_id' => $approvalRequest->id,
                'user_id' => Auth::id(),
                'action' => 'submitted',
                'notes' => $notes,
                'data_after' => $this->getApprovableData(),
                'data_before' => $originalData,
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);

            // Set model status to pending approval if it has such field
            if ($this->hasPendingApprovalStatus()) {
                $this->update(['status' => 'pending_approval']);
            }

            // Send notifications to approvers
            $this->sendApprovalNotifications($approvalRequest, 'submitted');

            DB::commit();
            
            return $approvalRequest;
            
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Approve this model
     */
    public function approve(string $notes = null, array $metadata = []): bool
    {
        $activeRequest = $this->activeApprovalRequest;
        
        if (!$activeRequest) {
            return false;
        }

        DB::beginTransaction();
        
        try {
            // Update the approval request
            $activeRequest->update([
                'status' => 'approved',
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
                'review_notes' => $notes,
            ]);

            // Create history record
            ApprovalHistory::create([
                'approval_request_id' => $activeRequest->id,
                'user_id' => Auth::id(),
                'action' => 'approved',
                'notes' => $notes,
                'data_after' => array_merge($this->getApprovableData(), $metadata),
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);

            // Set model status to active/published
            if ($this->hasPendingApprovalStatus()) {
                $this->update(['status' => 'active']);
            }

            // Send notifications
            $this->sendApprovalNotifications($activeRequest, 'approved');

            DB::commit();
            
            return true;
            
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Reject this model
     */
    public function reject(string $reason, string $notes = null): bool
    {
        $activeRequest = $this->activeApprovalRequest;
        
        if (!$activeRequest) {
            return false;
        }

        DB::beginTransaction();
        
        try {
            // Update the approval request
            $activeRequest->update([
                'status' => 'rejected',
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
                'rejection_reason' => $reason,
                'review_notes' => $notes,
            ]);

            // Create history record
            ApprovalHistory::create([
                'approval_request_id' => $activeRequest->id,
                'user_id' => Auth::id(),
                'action' => 'rejected',
                'notes' => $notes,
                'data_after' => ['rejection_reason' => $reason],
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);

            // Set model status to draft/inactive
            if ($this->hasPendingApprovalStatus()) {
                $this->update(['status' => 'draft']);
            }

            // Send notifications
            $this->sendApprovalNotifications($activeRequest, 'rejected');

            DB::commit();
            
            return true;
            
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Request revision for this model
     */
    public function requestRevision(array $requirements, string $notes = null): bool
    {
        $activeRequest = $this->activeApprovalRequest;
        
        if (!$activeRequest) {
            return false;
        }

        DB::beginTransaction();
        
        try {
            // Update the approval request
            $activeRequest->update([
                'status' => 'revision_requested',
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
                'revision_requirements' => $requirements,
                'review_notes' => $notes,
            ]);

            // Create history record
            ApprovalHistory::create([
                'approval_request_id' => $activeRequest->id,
                'user_id' => Auth::id(),
                'action' => 'revision_requested',
                'notes' => $notes,
                'data_after' => ['revision_requirements' => $requirements],
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);

            // Send notifications
            $this->sendApprovalNotifications($activeRequest, 'revision_requested');

            DB::commit();
            
            return true;
            
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Add comment to approval request
     */
    public function addApprovalComment(string $comment, bool $isInternal = false, array $attachments = []): ApprovalComment
    {
        $activeRequest = $this->activeApprovalRequest;
        
        if (!$activeRequest) {
            throw new \Exception('No active approval request found');
        }

        return ApprovalComment::create([
            'approval_request_id' => $activeRequest->id,
            'user_id' => Auth::id(),
            'comment' => $comment,
            'attachments' => $attachments,
            'is_internal' => $isInternal,
            'ip_address' => request()->ip(),
        ]);
    }

    /**
     * Check if model needs approval based on user role
     */
    public function needsApproval(): bool
    {
        $user = Auth::user();
        
        if (!$user) {
            return false;
        }

        // Only moderators need approval - admin and super admin can publish directly
        return $user->hasRole('moderator');
    }

    /**
     * Check if model has an active approval request
     */
    public function isApprovalInProgress(): bool
    {
        return $this->activeApprovalRequest !== null;
    }

    /**
     * Check if model is approved
     */
    public function isApproved(): bool
    {
        $latestRequest = $this->latestApprovalRequest;
        return $latestRequest && $latestRequest->status === 'approved';
    }

    /**
     * Check if model is rejected
     */
    public function isRejected(): bool
    {
        $latestRequest = $this->latestApprovalRequest;
        return $latestRequest && $latestRequest->status === 'rejected';
    }

    /**
     * Check if revision is requested
     */
    public function needsRevision(): bool
    {
        $activeRequest = $this->activeApprovalRequest;
        return $activeRequest && $activeRequest->status === 'revision_requested';
    }

    /**
     * Get approval status for display
     */
    public function getApprovalStatus(): ?string
    {
        $activeRequest = $this->activeApprovalRequest;
        
        if ($activeRequest) {
            return $activeRequest->status;
        }

        $latestRequest = $this->latestApprovalRequest;
        return $latestRequest ? $latestRequest->status : null;
    }

    /**
     * Scope: Only approved items
     */
    public function scopeApproved($query)
    {
        return $query->whereHas('latestApprovalRequest', function($q) {
            $q->where('status', 'approved');
        })->orWhereDoesntHave('approvalRequests');
    }

    /**
     * Scope: Items pending approval
     */
    public function scopePendingApproval($query)
    {
        return $query->whereHas('activeApprovalRequest', function($q) {
            $q->where('status', 'pending');
        });
    }

    /**
     * Scope: Items needing revision
     */
    public function scopeNeedingRevision($query)
    {
        return $query->whereHas('activeApprovalRequest', function($q) {
            $q->where('status', 'revision_requested');
        });
    }

    // ===== ABSTRACT METHODS - Must be implemented by each model =====

    /**
     * Get the data that should be stored with the approval request
     */
    abstract protected function getApprovableData(): array;

    /**
     * Get the approval priority for this model
     */
    abstract protected function getApprovalPriority(): string;

    /**
     * Get the approval category for this model
     */
    abstract protected function getApprovalCategory(): string;

    /**
     * Get changes summary comparing with original data
     */
    abstract protected function getChangesSummary(?array $originalData): array;

    /**
     * Get additional metadata for the approval request
     */
    abstract protected function getApprovalMetadata(): array;

    /**
     * Check if this model has a status field that supports pending_approval
     */
    abstract protected function hasPendingApprovalStatus(): bool;

    // ===== PRIVATE HELPER METHODS =====

    /**
     * Send notifications to relevant users
     */
    private function sendApprovalNotifications(ApprovalRequest $request, string $type): void
    {
        // This would integrate with a notification service
        // For now, we'll create the notification records
        
        $users = $this->getNotificationRecipients($type);
        
        foreach ($users as $user) {
            ApprovalNotification::create([
                'approval_request_id' => $request->id,
                'user_id' => $user->id,
                'type' => $type,
                'title' => $this->getNotificationTitle($type),
                'message' => $this->getNotificationMessage($type),
                'data' => [
                    'model_type' => class_basename(get_class($this)),
                    'model_id' => $this->id,
                    'submitted_by' => $request->submittedBy->name ?? 'Unknown',
                ],
                'sent_at' => now(),
            ]);
        }
    }

    /**
     * Get users who should receive notifications
     */
    private function getNotificationRecipients(string $type): array
    {
        // Get admins and super admins who can approve
        return \App\Models\User::whereHas('roles', function($q) {
            $q->whereIn('name', ['admin', 'superadmin']);
        })->get()->toArray();
    }

    /**
     * Get notification title based on type
     */
    private function getNotificationTitle(string $type): string
    {
        $modelName = class_basename(get_class($this));
        
        return match($type) {
            'submitted' => "New {$modelName} Submitted for Approval",
            'approved' => "{$modelName} Approved",
            'rejected' => "{$modelName} Rejected",
            'revision_requested' => "{$modelName} Needs Revision",
            default => "Approval Notification"
        };
    }

    /**
     * Get notification message based on type
     */
    private function getNotificationMessage(string $type): string
    {
        $modelName = class_basename(get_class($this));
        $userName = Auth::user()->name ?? 'Unknown User';
        
        return match($type) {
            'submitted' => "A new {$modelName} has been submitted by {$userName} and requires approval.",
            'approved' => "Your {$modelName} has been approved and is now live.",
            'rejected' => "Your {$modelName} has been rejected. Please check the feedback and resubmit.",
            'revision_requested' => "Your {$modelName} needs revision. Please check the requirements and update.",
            default => "Approval status updated."
        };
    }
}