<?php

namespace App\Http\Controllers\API\V1\DOTM;

use App\Http\Controllers\Controller;
use App\Models\DOTM\DotmServiceRequest;
use App\Models\DOTM\DotmDocument;
use App\Models\DOTM\DotmRequestStatusHistory;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class DotmAdminController extends Controller
{
    /**
     * Get admin dashboard statistics.
     */
    public function dashboard(): JsonResponse
    {
        try {
            $stats = [
                'total_requests' => DotmServiceRequest::count(),
                'pending_requests' => DotmServiceRequest::pending()->count(),
                'completed_requests' => DotmServiceRequest::completed()->count(),
                'requests_today' => DotmServiceRequest::whereDate('created_at', today())->count(),
                'pending_documents' => DotmDocument::unverified()->count(),
                'overdue_requests' => DotmServiceRequest::where('estimated_completion_date', '<', now())
                    ->whereNotIn('status', ['completed', 'cancelled'])->count(),
                'my_assigned_requests' => DotmServiceRequest::where('assigned_staff_id', auth()->id())
                    ->pending()->count(),
            ];

            // Recent activity
            $recentRequests = DotmServiceRequest::with(['service:id,name', 'user:id,name'])
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get()
                ->map(function ($request) {
                    return [
                        'id' => $request->id,
                        'request_number' => $request->request_number,
                        'service_name' => $request->service->name,
                        'customer_name' => $request->customer_name,
                        'status' => $request->status,
                        'status_display' => $request->status_display,
                        'created_at' => $request->created_at->format('M j, Y g:i A'),
                        'created_ago' => $request->created_at->diffForHumans(),
                    ];
                });

            // Status distribution
            $statusDistribution = DotmServiceRequest::select('status', DB::raw('count(*) as count'))
                ->groupBy('status')
                ->get()
                ->mapWithKeys(function ($item) {
                    return [$item->status => $item->count];
                });

            return response()->json([
                'success' => true,
                'data' => [
                    'stats' => $stats,
                    'recent_requests' => $recentRequests,
                    'status_distribution' => $statusDistribution,
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch dashboard data.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Get all service requests for admin management.
     */
    public function getAllRequests(Request $request): JsonResponse
    {
        try {
            $status = $request->get('status');
            $priority = $request->get('priority');
            $assignedStaff = $request->get('assigned_staff');
            $search = $request->get('search');
            $page = max(1, (int)$request->get('page', 1));
            $limit = min((int)$request->get('limit', 20), 50);

            $query = DotmServiceRequest::with([
                'service:id,name,category_id',
                'service.category:id,name',
                'user:id,name,email',
                'assignedStaff:id,name'
            ]);

            // Apply filters
            if ($status) {
                $query->byStatus($status);
            }

            if ($priority) {
                $query->byPriority($priority);
            }

            if ($assignedStaff) {
                $query->byAssignedStaff($assignedStaff);
            }

            if ($search) {
                $query->search($search);
            }

            $total = $query->count();
            $requests = $query->orderBy('created_at', 'desc')
                           ->skip(($page - 1) * $limit)
                           ->limit($limit)
                           ->get()
                           ->map(function ($request) {
                               return [
                                   'id' => $request->id,
                                   'request_number' => $request->request_number,
                                   'service' => [
                                       'id' => $request->service->id,
                                       'name' => $request->service->name,
                                       'category' => $request->service->category->name,
                                   ],
                                   'customer' => [
                                       'name' => $request->customer_name,
                                       'phone' => $request->customer_phone,
                                       'email' => $request->customer_email,
                                   ],
                                   'status' => $request->status,
                                   'status_display' => $request->status_display,
                                   'priority' => $request->priority,
                                   'priority_display' => $request->priority_display,
                                   'assigned_staff' => $request->assignedStaff ? [
                                       'id' => $request->assignedStaff->id,
                                       'name' => $request->assignedStaff->name,
                                   ] : null,
                                   'estimated_cost' => $request->estimated_cost,
                                   'payment_status' => $request->payment_status,
                                   'estimated_completion_date' => $request->estimated_completion_date?->format('M j, Y'),
                                   'created_at' => $request->created_at->format('M j, Y g:i A'),
                                   'submitted_at' => $request->submitted_at?->format('M j, Y g:i A'),
                                   'progress_percentage' => $request->progress_percentage,
                                   'is_overdue' => $request->isOverdue(),
                               ];
                           });

            return response()->json([
                'success' => true,
                'data' => [
                    'requests' => $requests,
                    'pagination' => [
                        'current_page' => $page,
                        'total_pages' => ceil($total / $limit),
                        'total_items' => $total,
                        'per_page' => $limit,
                        'has_next_page' => ($page * $limit) < $total,
                        'has_prev_page' => $page > 1,
                    ],
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch requests.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Update request status.
     */
    public function updateRequestStatus(Request $request, int $requestId): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required|in:submitted,under_review,documents_required,in_progress,completed,cancelled,on_hold',
            'reason' => 'required|string|max:500',
            'notes' => 'nullable|string|max:1000',
            'dotm_office_location' => 'nullable|string|max:100',
            'dotm_application_number' => 'nullable|string|max:50',
            'dotm_tracking_number' => 'nullable|string|max:50',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            DB::beginTransaction();

            $serviceRequest = DotmServiceRequest::findOrFail($requestId);
            $oldStatus = $serviceRequest->status;

            // Update request status and related fields
            $updateData = [
                'status' => $request->status,
                'dotm_office_location' => $request->dotm_office_location,
                'dotm_application_number' => $request->dotm_application_number,
                'dotm_tracking_number' => $request->dotm_tracking_number,
            ];

            if ($request->status === 'in_progress' && !$serviceRequest->started_processing_at) {
                $updateData['started_processing_at'] = now();
            }

            if ($request->status === 'completed') {
                $updateData['completed_at'] = now();
                $updateData['actual_completion_date'] = now()->toDateString();
            }

            $serviceRequest->update($updateData);

            // Create status history record
            DotmRequestStatusHistory::create([
                'request_id' => $serviceRequest->id,
                'from_status' => $oldStatus,
                'to_status' => $request->status,
                'changed_by' => auth()->id(),
                'reason' => $request->reason,
                'notes' => $request->notes,
            ]);

            // TODO: Send notification to customer
            // $this->sendStatusUpdateNotification($serviceRequest, $oldStatus, $request->status);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Request status updated successfully.',
                'data' => [
                    'request_id' => $serviceRequest->id,
                    'old_status' => $oldStatus,
                    'new_status' => $request->status,
                ],
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to update request status.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Assign request to staff member.
     */
    public function assignRequest(Request $request, int $requestId): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'staff_id' => 'required|exists:users,id',
            'reason' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $serviceRequest = DotmServiceRequest::findOrFail($requestId);
            $oldStaffId = $serviceRequest->assigned_staff_id;

            $serviceRequest->update([
                'assigned_staff_id' => $request->staff_id,
            ]);

            // Create status history record
            $staff = User::find($request->staff_id);
            DotmRequestStatusHistory::create([
                'request_id' => $serviceRequest->id,
                'from_status' => $serviceRequest->status,
                'to_status' => $serviceRequest->status,
                'changed_by' => auth()->id(),
                'reason' => $request->reason ?: "Assigned to {$staff->name}",
                'notes' => "Request assigned to staff member: {$staff->name}",
            ]);

            // TODO: Send notification to assigned staff
            // $this->sendAssignmentNotification($serviceRequest, $staff);

            return response()->json([
                'success' => true,
                'message' => 'Request assigned successfully.',
                'data' => [
                    'request_id' => $serviceRequest->id,
                    'assigned_to' => [
                        'id' => $staff->id,
                        'name' => $staff->name,
                        'email' => $staff->email,
                    ],
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to assign request.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Verify or reject a document.
     */
    public function verifyDocument(Request $request, int $documentId): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'action' => 'required|in:verify,reject',
            'notes' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $document = DotmDocument::with('request')->findOrFail($documentId);

            $document->update([
                'is_verified' => $request->action === 'verify',
                'verified_by' => auth()->id(),
                'verified_at' => now(),
                'verification_notes' => $request->notes,
            ]);

            // Check if all documents are verified and update request status if needed
            $allDocumentsVerified = $document->request->documents()
                ->where('is_verified', false)
                ->count() === 0;

            if ($allDocumentsVerified && $document->request->status === 'under_review') {
                $document->request->update(['status' => 'in_progress']);
                
                // Create status history
                DotmRequestStatusHistory::create([
                    'request_id' => $document->request->id,
                    'from_status' => 'under_review',
                    'to_status' => 'in_progress',
                    'changed_by' => auth()->id(),
                    'reason' => 'All documents verified',
                    'notes' => 'Request moved to in_progress as all documents are now verified',
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => $request->action === 'verify' ? 'Document verified successfully.' : 'Document rejected.',
                'data' => [
                    'document_id' => $document->id,
                    'action' => $request->action,
                    'is_verified' => $document->is_verified,
                    'verification_status' => $document->verification_status,
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to process document verification.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Get pending documents for verification.
     */
    public function getPendingDocuments(Request $request): JsonResponse
    {
        try {
            $page = max(1, (int)$request->get('page', 1));
            $limit = min((int)$request->get('limit', 20), 50);

            $query = DotmDocument::with([
                'request:id,request_number,customer_name',
                'request.service:id,name'
            ])->unverified();

            $total = $query->count();
            $documents = $query->orderBy('created_at', 'asc')
                             ->skip(($page - 1) * $limit)
                             ->limit($limit)
                             ->get()
                             ->map(function ($document) {
                                 return [
                                     'id' => $document->id,
                                     'document_type' => $document->document_type,
                                     'document_type_display' => $document->document_type_display,
                                     'original_filename' => $document->original_filename,
                                     'file_size' => $document->formatted_file_size,
                                     'mime_type' => $document->mime_type,
                                     'request' => [
                                         'id' => $document->request->id,
                                         'request_number' => $document->request->request_number,
                                         'customer_name' => $document->request->customer_name,
                                         'service_name' => $document->request->service->name,
                                     ],
                                     'uploaded_at' => $document->created_at->format('M j, Y g:i A'),
                                     'uploaded_ago' => $document->created_at->diffForHumans(),
                                 ];
                             });

            return response()->json([
                'success' => true,
                'data' => [
                    'documents' => $documents,
                    'pagination' => [
                        'current_page' => $page,
                        'total_pages' => ceil($total / $limit),
                        'total_items' => $total,
                        'per_page' => $limit,
                        'has_next_page' => ($page * $limit) < $total,
                        'has_prev_page' => $page > 1,
                    ],
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch pending documents.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Get available staff for assignment.
     */
    public function getAvailableStaff(): JsonResponse
    {
        try {
            // TODO: Implement proper staff role checking
            // For now, get users with admin abilities
            $staff = User::whereHas('abilities', function ($query) {
                $query->where('name', 'view'); // or specific DOTM ability
            })
            ->select('id', 'name', 'email')
            ->get()
            ->map(function ($user) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'active_requests' => DotmServiceRequest::where('assigned_staff_id', $user->id)
                        ->pending()
                        ->count(),
                ];
            });

            return response()->json([
                'success' => true,
                'data' => [
                    'staff' => $staff,
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch available staff.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }
}