<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApprovalRequest;
use App\Models\ApprovalComment;
use App\Models\ApprovalHistory;
use App\Models\ApprovalNotification;
use App\Models\NewCars;
use App\Models\UsedCars;
use App\Models\Blog;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;

class ApprovalController extends Controller
{
    /**
     * GET /admin/approvals
     * List all approval requests with comprehensive filtering
     */
    public function index(Request $request): JsonResponse
    {
        $user = Auth::user();
        
        if (!$user->canApprove()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: Only admins can view approvals'
            ], 403);
        }

        // Cache key based on request parameters and user role for security
        $cacheKey = 'approvals_index_' . $user->primaryRole() . '_' . md5(serialize($request->only([
            'status', 'type', 'priority', 'submitted_by', 'date_from', 'date_to', 
            'sort_by', 'sort_order', 'per_page', 'page', 'search'
        ])));
        
        return Cache::remember($cacheKey, 300, function () use ($request) {
            // Optimized query with selective fields
            $query = ApprovalRequest::select([
                'id', 'approvable_type', 'approvable_id', 'status', 'priority',
                'submitted_by', 'reviewed_by', 'submitted_at', 'reviewed_at',
                'rejection_reason', 'comments_count', 'created_at', 'updated_at'
            ])->with([
                'submittedBy:id,name,email',
                'reviewedBy:id,name,email',
                'approvable:id' // Minimal approvable data to avoid N+1
            ]);

            // Apply filters
            $this->applyFilters($query, $request);

            // Sorting
            $sortBy = $request->get('sort_by', 'submitted_at');
            $sortOrder = $request->get('sort_order', 'desc');
            
            $allowedSortFields = ['submitted_at', 'reviewed_at', 'status', 'priority', 'approvable_type'];
            if (!in_array($sortBy, $allowedSortFields)) {
                $sortBy = 'submitted_at';
            }

            $query->orderBy($sortBy, $sortOrder);

            // Optimized pagination
            $perPage = min($request->get('per_page', 20), 100);
            $approvals = $query->paginate($perPage);

            return response()->json([
                'success' => true,
                'data' => $approvals->items(),
                'pagination' => [
                    'current_page' => $approvals->currentPage(),
                    'last_page' => $approvals->lastPage(),
                    'per_page' => $approvals->perPage(),
                    'total' => $approvals->total(),
                ],
                'stats' => $this->getCachedApprovalStats()
            ]);
        });
    }

    /**
     * GET /admin/approvals/{id}
     * Get single approval request with full details
     */
    public function show($id): JsonResponse
    {
        $user = Auth::user();
        
        if (!$user->canApprove() && !$user->needsApproval()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 403);
        }

        $approval = ApprovalRequest::with([
            'submittedBy:id,name,email',
            'reviewedBy:id,name,email',
            'approvable',
            'history' => function($query) {
                $query->with('user:id,name,email')
                      ->orderBy('created_at', 'desc');
            },
            'comments' => function($query) use ($user) {
                $query->with('user:id,name,email')
                      ->when(!$user->canApprove(), function($q) {
                          $q->where('is_internal', false);
                      })
                      ->orderBy('created_at', 'asc');
            }
        ])->findOrFail($id);

        // Check authorization for viewing this specific request
        if (!$user->canApprove() && $approval->submitted_by !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: You can only view your own requests'
            ], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $approval
        ]);
    }

    /**
     * POST /admin/approvals/{id}/approve
     * Approve an approval request
     */
    public function approve(Request $request, $id): JsonResponse
    {
        $user = Auth::user();
        
        if (!$user->canApprove()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: Only admins can approve requests'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'notes' => 'nullable|string|max:1000',
            'metadata' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $approval = ApprovalRequest::findOrFail($id);

        if (!$approval->isPending()) {
            return response()->json([
                'success' => false,
                'message' => 'This request has already been processed'
            ], 400);
        }

        try {
            $approvableModel = $approval->approvable;
            $result = $approvableModel->approve($request->input('notes'), $request->input('metadata', []));

            if ($result) {
                return response()->json([
                    'success' => true,
                    'message' => 'Request approved successfully',
                    'data' => $approval->fresh(['submittedBy', 'reviewedBy', 'approvable'])
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to approve request'
                ], 500);
            }

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error approving request: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * POST /admin/approvals/{id}/reject
     * Reject an approval request
     */
    public function reject(Request $request, $id): JsonResponse
    {
        $user = Auth::user();
        
        if (!$user->canApprove()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: Only admins can reject requests'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'reason' => 'required|string|max:1000',
            'notes' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $approval = ApprovalRequest::findOrFail($id);

        if (!$approval->isPending()) {
            return response()->json([
                'success' => false,
                'message' => 'This request has already been processed'
            ], 400);
        }

        try {
            $approvableModel = $approval->approvable;
            $result = $approvableModel->reject(
                $request->input('reason'),
                $request->input('notes')
            );

            if ($result) {
                return response()->json([
                    'success' => true,
                    'message' => 'Request rejected successfully',
                    'data' => $approval->fresh(['submittedBy', 'reviewedBy', 'approvable'])
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to reject request'
                ], 500);
            }

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error rejecting request: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * POST /admin/approvals/{id}/request-revision
     * Request revision for an approval request
     */
    public function requestRevision(Request $request, $id): JsonResponse
    {
        $user = Auth::user();
        
        if (!$user->canApprove()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: Only admins can request revisions'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'requirements' => 'required|array',
            'requirements.*' => 'required|string',
            'notes' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $approval = ApprovalRequest::findOrFail($id);

        if (!$approval->isPending()) {
            return response()->json([
                'success' => false,
                'message' => 'This request has already been processed'
            ], 400);
        }

        try {
            $approvableModel = $approval->approvable;
            $result = $approvableModel->requestRevision(
                $request->input('requirements'),
                $request->input('notes')
            );

            if ($result) {
                return response()->json([
                    'success' => true,
                    'message' => 'Revision requested successfully',
                    'data' => $approval->fresh(['submittedBy', 'reviewedBy', 'approvable'])
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to request revision'
                ], 500);
            }

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error requesting revision: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * POST /admin/approvals/{id}/comments
     * Add comment to approval request
     */
    public function addComment(Request $request, $id): JsonResponse
    {
        $user = Auth::user();

        $validator = Validator::make($request->all(), [
            'comment' => 'required|string|max:2000',
            'is_internal' => 'boolean',
            'attachments' => 'nullable|array',
            'attachments.*' => 'nullable|string', // File paths or URLs
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $approval = ApprovalRequest::findOrFail($id);

        // Check authorization
        $canComment = $user->canApprove() || $approval->submitted_by === $user->id;
        if (!$canComment) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: You cannot comment on this request'
            ], 403);
        }

        // Only admins can make internal comments
        $isInternal = $request->boolean('is_internal', false);
        if ($isInternal && !$user->canApprove()) {
            $isInternal = false;
        }

        try {
            $comment = ApprovalComment::create([
                'approval_request_id' => $approval->id,
                'user_id' => $user->id,
                'comment' => $request->input('comment'),
                'attachments' => $request->input('attachments', []),
                'is_internal' => $isInternal,
                'ip_address' => $request->ip(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Comment added successfully',
                'data' => $comment->load('user:id,name,email')
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error adding comment: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * GET /admin/approvals/stats
     * Get comprehensive approval statistics
     */
    public function stats(): JsonResponse
    {
        $user = Auth::user();
        
        if (!$user->canApprove()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $this->getApprovalStats()
        ]);
    }

    /**
     * GET /admin/approvals/my-requests
     * Get approval requests submitted by the current user (for moderators)
     */
    public function myRequests(Request $request): JsonResponse
    {
        $user = Auth::user();
        
        if (!$user->needsApproval()) {
            return response()->json([
                'success' => false,
                'message' => 'This endpoint is only for moderators'
            ], 403);
        }

        $query = ApprovalRequest::with([
            'reviewedBy:id,name,email',
            'approvable'
        ])->where('submitted_by', $user->id);

        // Apply basic filters
        if ($request->has('status') && $request->status) {
            $query->where('status', $request->status);
        }

        if ($request->has('model_type') && $request->model_type) {
            $query->where('approvable_type', $request->model_type);
        }

        $query->orderBy('submitted_at', 'desc');

        $perPage = min($request->get('per_page', 20), 50);
        $requests = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $requests->items(),
            'pagination' => [
                'current_page' => $requests->currentPage(),
                'last_page' => $requests->lastPage(),
                'per_page' => $requests->perPage(),
                'total' => $requests->total(),
            ]
        ]);
    }

    // ===== PRIVATE HELPER METHODS =====

    private function applyFilters($query, Request $request): void
    {
        // Filter by status
        if ($request->has('status') && $request->status) {
            $query->where('status', $request->status);
        }

        // Filter by priority
        if ($request->has('priority') && $request->priority) {
            $query->where('priority', $request->priority);
        }

        // Filter by model type
        if ($request->has('model_type') && $request->model_type) {
            $query->where('approvable_type', $request->model_type);
        }

        // Filter by category
        if ($request->has('category') && $request->category) {
            $query->where('category', $request->category);
        }

        // Filter by submitted by
        if ($request->has('submitted_by') && $request->submitted_by) {
            $query->where('submitted_by', $request->submitted_by);
        }

        // Filter by date range
        if ($request->has('date_from')) {
            $query->where('submitted_at', '>=', $request->date_from);
        }

        if ($request->has('date_to')) {
            $query->where('submitted_at', '<=', $request->date_to . ' 23:59:59');
        }

        // Search functionality
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('submission_notes', 'LIKE', "%{$search}%")
                  ->orWhere('review_notes', 'LIKE', "%{$search}%")
                  ->orWhere('rejection_reason', 'LIKE', "%{$search}%")
                  ->orWhereHas('submittedBy', function ($subQ) use ($search) {
                      $subQ->where('name', 'LIKE', "%{$search}%")
                           ->orWhere('email', 'LIKE', "%{$search}%");
                  });
            });
        }
    }

    private function getApprovalStats(): array
    {
        $baseStats = [
            'total' => ApprovalRequest::count(),
            'pending' => ApprovalRequest::pending()->count(),
            'approved' => ApprovalRequest::approved()->count(),
            'rejected' => ApprovalRequest::rejected()->count(),
            'revision_requested' => ApprovalRequest::revisionRequested()->count(),
            'high_priority' => ApprovalRequest::highPriority()->count(),
        ];

        $modelStats = [
            'new_cars' => ApprovalRequest::forModel(NewCars::class)->count(),
            'used_cars' => ApprovalRequest::forModel(UsedCars::class)->count(),
            'blog_posts' => ApprovalRequest::forModel(Blog::class)->count(),
        ];

        $recentActivity = [
            'today' => ApprovalRequest::whereDate('submitted_at', today())->count(),
            'this_week' => ApprovalRequest::where('submitted_at', '>=', now()->startOfWeek())->count(),
            'this_month' => ApprovalRequest::whereMonth('submitted_at', now()->month)->count(),
        ];

        $averageProcessingTime = ApprovalRequest::whereNotNull('reviewed_at')
                                              ->selectRaw('AVG(TIMESTAMPDIFF(HOUR, submitted_at, reviewed_at)) as avg_hours')
                                              ->value('avg_hours');

        return array_merge($baseStats, [
            'by_model' => $modelStats,
            'recent_activity' => $recentActivity,
            'avg_processing_hours' => round($averageProcessingTime ?? 0, 1),
        ]);
    }

    /**
     * GET /admin/notifications
     * Get notifications for the current user
     */
    public function getNotifications(Request $request): JsonResponse
    {
        $user = Auth::user();
        
        $query = ApprovalNotification::with(['approvalRequest', 'user:id,name,email'])
                                    ->where('user_id', $user->id);

        // Filter by read status
        if ($request->has('unread_only') && $request->boolean('unread_only')) {
            $query->unread();
        }

        // Filter by type
        if ($request->has('type') && $request->type) {
            $query->ofType($request->type);
        }

        $query->orderBy('created_at', 'desc');
        
        $perPage = min($request->get('per_page', 20), 50);
        $notifications = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $notifications->items(),
            'pagination' => [
                'current_page' => $notifications->currentPage(),
                'last_page' => $notifications->lastPage(),
                'per_page' => $notifications->perPage(),
                'total' => $notifications->total(),
            ]
        ]);
    }

    /**
     * POST /admin/notifications/{id}/read
     * Mark a notification as read
     */
    public function markNotificationAsRead($id): JsonResponse
    {
        $user = Auth::user();
        
        $notification = ApprovalNotification::where('user_id', $user->id)
                                           ->findOrFail($id);
        
        $notification->markAsRead();
        
        return response()->json([
            'success' => true,
            'message' => 'Notification marked as read'
        ]);
    }

    /**
     * POST /admin/notifications/mark-all-read
     * Mark all notifications as read for current user
     */
    public function markAllNotificationsAsRead(): JsonResponse
    {
        $user = Auth::user();
        
        ApprovalNotification::where('user_id', $user->id)
                           ->unread()
                           ->update([
                               'is_read' => true,
                               'read_at' => now()
                           ]);
        
        return response()->json([
            'success' => true,
            'message' => 'All notifications marked as read'
        ]);
    }

    /**
     * GET /admin/notifications/unread-count
     * Get unread notification count for current user
     */
    public function getUnreadNotificationCount(): JsonResponse
    {
        $user = Auth::user();
        
        $count = ApprovalNotification::where('user_id', $user->id)
                                    ->unread()
                                    ->count();
        
        return response()->json([
            'success' => true,
            'data' => [
                'count' => $count
            ]
        ]);
    }

    /**
     * Debug endpoint to test authentication and permissions
     */
    public function debug(): JsonResponse
    {
        $user = Auth::user();
        
        return response()->json([
            'success' => true,
            'debug' => [
                'authenticated' => Auth::check(),
                'user_id' => $user?->id,
                'user_name' => $user?->name,
                'user_email' => $user?->email,
                'user_role' => $user?->role,
                'can_approve' => $user?->canApprove(),
                'needs_approval' => $user?->needsApproval(),
                'approval_requests_count' => ApprovalRequest::count(),
                'pending_count' => ApprovalRequest::pending()->count(),
            ]
        ]);
    }
}