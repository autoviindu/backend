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
                ->map(function ($serviceRequest) {
                    return [
                        'id' => $serviceRequest->id,
                        'request_number' => $serviceRequest->request_number,
                        'service_name' => $serviceRequest->service->name,
                        'customer_name' => $serviceRequest->customer_name,
                        'status' => $serviceRequest->status,
                        'status_display' => $serviceRequest->status_display,
                        'created_at' => $serviceRequest->created_at->format('M j, Y g:i A'),
                        'created_ago' => $serviceRequest->created_at->diffForHumans(),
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
                           ->map(function ($serviceRequest) {
                               return [
                                   'id' => $serviceRequest->id,
                                   'request_number' => $serviceRequest->request_number,
                                   'service' => [
                                       'id' => $serviceRequest->service->id,
                                       'name' => $serviceRequest->service->name,
                                       'category' => $serviceRequest->service->category->name,
                                   ],
                                   'customer' => [
                                       'name' => $serviceRequest->customer_name,
                                       'phone' => $serviceRequest->customer_phone,
                                       'email' => $serviceRequest->customer_email,
                                   ],
                                   'status' => $serviceRequest->status,
                                   'status_display' => $serviceRequest->status_display,
                                   'priority' => $serviceRequest->priority,
                                   'priority_display' => $serviceRequest->priority_display,
                                   'assigned_staff' => $serviceRequest->assignedStaff ? [
                                       'id' => $serviceRequest->assignedStaff->id,
                                       'name' => $serviceRequest->assignedStaff->name,
                                   ] : null,
                                   'estimated_cost' => $serviceRequest->estimated_cost,
                                   'payment_status' => $serviceRequest->payment_status,
                                   'estimated_completion_date' => $serviceRequest->estimated_completion_date?->format('M j, Y'),
                                   'created_at' => $serviceRequest->created_at->format('M j, Y g:i A'),
                                   'submitted_at' => $serviceRequest->submitted_at?->format('M j, Y g:i A'),
                                   'progress_percentage' => $serviceRequest->progress_percentage,
                                   'is_overdue' => $serviceRequest->isOverdue(),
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
     * Get all documents (with optional status filter).
     */
    public function getDocuments(Request $request): JsonResponse
    {
        try {
            $page = max(1, (int)$request->get('page', 1));
            $limit = min((int)$request->get('limit', 20), 50);
            $status = $request->get('status'); // pending, verified, rejected
            $userId = $request->get('user_id'); // filter by specific user
            $search = $request->get('search'); // search by customer name or request number

            $query = DotmDocument::with([
                'request:id,request_number,customer_name,user_id',
                'request.service:id,name',
                'request.user:id,name,email'
            ]);

            if ($status === 'pending') {
                $query->unverified();
            } elseif ($status === 'verified') {
                $query->where('is_verified', true);
            } elseif ($status === 'rejected') {
                $query->where('verification_status', 'rejected');
            }

            // Filter by user if specified
            if ($userId) {
                $query->whereHas('request', function ($q) use ($userId) {
                    $q->where('user_id', $userId);
                });
            }

            // Search functionality
            if ($search) {
                $query->whereHas('request', function ($q) use ($search) {
                    $q->where('customer_name', 'like', "%{$search}%")
                      ->orWhere('request_number', 'like', "%{$search}%");
                });
            }

            $total = $query->count();
            $documents = $query->orderBy('created_at', 'desc')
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
                                     'is_verified' => $document->is_verified,
                                     'verification_status' => $document->verification_status,
                                     'verified_at' => $document->verified_at?->format('M j, Y g:i A'),
                                     'verification_notes' => $document->verification_notes,
                                     'request' => [
                                         'id' => $document->request?->id,
                                         'request_number' => $document->request?->request_number,
                                         'customer_name' => $document->request?->customer_name,
                                         'service_name' => $document->request?->service?->name ?? 'Unknown Service',
                                         'user' => [
                                             'id' => $document->request?->user?->id,
                                             'name' => $document->request?->user?->name ?? $document->request?->customer_name,
                                             'email' => $document->request?->user?->email,
                                         ],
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
                'message' => 'Failed to fetch documents.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Get users who have submitted documents.
     */
    public function getDocumentUsers(Request $request): JsonResponse
    {
        try {
            $users = DotmServiceRequest::select('user_id', 'customer_name')
                ->with('user:id,name,email')
                ->whereHas('documents')
                ->groupBy('user_id', 'customer_name')
                ->get()
                ->map(function ($request) {
                    return [
                        'id' => $request->user_id,
                        'name' => $request->user?->name ?? $request->customer_name,
                        'email' => $request->user?->email,
                        'customer_name' => $request->customer_name,
                        'document_count' => DotmDocument::whereHas('request', function ($q) use ($request) {
                            $q->where('user_id', $request->user_id);
                        })->count(),
                    ];
                })
                ->sortBy('name')
                ->values();

            return response()->json([
                'success' => true,
                'data' => $users,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch document users.',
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
                'request:id,request_number,customer_name,user_id',
                'request.service:id,name',
                'request.user:id,name,email'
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
                                         'id' => $document->request?->id,
                                         'request_number' => $document->request?->request_number,
                                         'customer_name' => $document->request?->customer_name,
                                         'service_name' => $document->request?->service?->name ?? 'Unknown Service',
                                         'user' => [
                                             'id' => $document->request?->user?->id,
                                             'name' => $document->request?->user?->name ?? $document->request?->customer_name,
                                             'email' => $document->request?->user?->email,
                                         ],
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
            // Get users with staff, admin, or superadmin roles
            $staff = User::whereHas('roles', function ($query) {
                $query->whereIn('role', ['staff', 'admin', 'superadmin']);
            })
            ->select('id', 'name', 'email')
            ->with('roles')
            ->get()
            ->map(function ($user) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'roles' => $user->roles->pluck('role')->toArray(),
                    'active_requests' => DotmServiceRequest::where('assigned_staff_id', $user->id)
                        ->whereIn('status', ['submitted', 'under_review', 'in_progress', 'documents_required'])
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

    /**
     * Get detailed information about a specific request (Admin endpoint).
     */
    public function getRequestDetails(int $requestId): JsonResponse
    {
        try {
            $serviceRequest = DotmServiceRequest::with([
                'service:id,name,description,category_id',
                'service.category:id,name',
                'documents:id,request_id,document_type,original_filename,is_verified,verified_at,verification_notes',
                'messages' => function ($query) {
                    $query->with('sender:id,name')->orderBy('created_at', 'asc');
                },
                'statusHistory' => function ($query) {
                    $query->with('changedBy:id,name')->orderBy('created_at', 'desc');
                },
                'assignedStaff:id,name,email',
                'payments',
                'user:id,name,email'
            ])->findOrFail($requestId);

            $requestData = [
                'id' => $serviceRequest->id,
                'request_number' => $serviceRequest->request_number,
                'status' => $serviceRequest->status,
                'status_display' => $serviceRequest->status_display,
                'priority' => $serviceRequest->priority,
                'priority_display' => $serviceRequest->priority_display,
                'service' => [
                    'id' => $serviceRequest->service->id,
                    'name' => $serviceRequest->service->name,
                    'description' => $serviceRequest->service->description,
                    'category' => $serviceRequest->service->category->name,
                ],
                'customer_info' => [
                    'name' => $serviceRequest->customer_name,
                    'phone' => $serviceRequest->customer_phone,
                    'email' => $serviceRequest->customer_email,
                    'address' => $serviceRequest->customer_address,
                    'citizenship' => $serviceRequest->customer_citizenship,
                ],
                'user_info' => $serviceRequest->user ? [
                    'id' => $serviceRequest->user->id,
                    'name' => $serviceRequest->user->name,
                    'email' => $serviceRequest->user->email,
                ] : null,
                'processing_info' => [
                    'assigned_staff' => $serviceRequest->assignedStaff ? [
                        'id' => $serviceRequest->assignedStaff->id,
                        'name' => $serviceRequest->assignedStaff->name,
                        'email' => $serviceRequest->assignedStaff->email,
                    ] : null,
                    'estimated_completion_date' => $serviceRequest->estimated_completion_date?->format('M j, Y'),
                    'actual_completion_date' => $serviceRequest->actual_completion_date?->format('M j, Y'),
                    'dotm_office_location' => $serviceRequest->dotm_office_location,
                    'dotm_application_number' => $serviceRequest->dotm_application_number,
                    'dotm_tracking_number' => $serviceRequest->dotm_tracking_number,
                ],
                'financial_info' => [
                    'estimated_cost' => $serviceRequest->estimated_cost,
                    'final_cost' => $serviceRequest->final_cost,
                    'payment_status' => $serviceRequest->payment_status,
                    'payment_method' => $serviceRequest->payment_method,
                ],
                'service_data' => $serviceRequest->service_data,
                'additional_requirements' => $serviceRequest->additional_requirements,
                'customer_notes' => $serviceRequest->customer_notes,
                'documents' => $serviceRequest->documents->map(function ($doc) {
                    return [
                        'id' => $doc->id,
                        'document_type' => $doc->document_type,
                        'document_type_display' => $doc->document_type_display,
                        'original_filename' => $doc->original_filename,
                        'is_verified' => $doc->is_verified,
                        'verification_status' => $doc->verification_status,
                        'verified_at' => $doc->verified_at?->format('M j, Y g:i A'),
                        'verification_notes' => $doc->verification_notes,
                        'formatted_file_size' => $doc->formatted_file_size,
                    ];
                }),
                'messages' => $serviceRequest->messages->map(function ($message) {
                    return [
                        'id' => $message->id,
                        'sender_type' => $message->sender_type,
                        'sender_name' => $message->sender_name,
                        'message' => $message->message,
                        'message_type' => $message->message_type,
                        'message_type_display' => $message->message_type_display,
                        'is_visible_to_customer' => $message->is_visible_to_customer,
                        'created_at' => $message->created_at->format('M j, Y g:i A'),
                        'has_attachments' => $message->hasAttachments(),
                        'attachment_count' => $message->attachment_count,
                    ];
                }),
                'payments' => $serviceRequest->payments->map(function ($payment) {
                    return [
                        'id' => $payment->id,
                        'payment_type' => $payment->payment_type_display,
                        'amount' => $payment->amount,
                        'formatted_amount' => $payment->formatted_amount,
                        'payment_method' => $payment->payment_method_display,
                        'status' => $payment->status_display,
                        'paid_at' => $payment->paid_at?->format('M j, Y g:i A'),
                    ];
                }),
                'timeline' => $serviceRequest->statusHistory->map(function ($history) {
                    return [
                        'status' => $history->to_status,
                        'status_display' => $history->to_status_display,
                        'timestamp' => $history->created_at->format('M j, Y g:i A'),
                        'changed_by' => $history->changed_by_name,
                        'reason' => $history->reason,
                        'notes' => $history->notes,
                        'created_ago' => $history->created_ago,
                    ];
                }),
                'created_at' => $serviceRequest->created_at->format('M j, Y g:i A'),
                'submitted_at' => $serviceRequest->submitted_at?->format('M j, Y g:i A'),
                'is_overdue' => $serviceRequest->isOverdue(),
                'progress_percentage' => $serviceRequest->progress_percentage,
            ];

            return response()->json([
                'success' => true,
                'data' => [
                    'request' => $requestData,
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch request details.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Update a specific request (Admin endpoint).
     */
    public function updateRequest(Request $request, int $requestId): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'status' => 'sometimes|in:submitted,under_review,documents_required,in_progress,completed,cancelled',
            'priority' => 'sometimes|in:low,normal,high,urgent',
            'assigned_staff_id' => 'sometimes|exists:users,id',
            'dotm_office_location' => 'sometimes|string|max:200',
            'dotm_application_number' => 'sometimes|string|max:100',
            'dotm_tracking_number' => 'sometimes|string|max:100',
            'final_cost' => 'sometimes|numeric|min:0',
            'admin_notes' => 'sometimes|string|max:1000',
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

            // Update request with provided data
            $updateData = array_filter($request->only([
                'priority', 'assigned_staff_id', 'dotm_office_location', 
                'dotm_application_number', 'dotm_tracking_number', 'final_cost', 'admin_notes'
            ]));

            if ($request->has('status')) {
                $updateData['status'] = $request->status;
                
                if ($request->status === 'completed' && !$serviceRequest->actual_completion_date) {
                    $updateData['actual_completion_date'] = now();
                }
            }

            $serviceRequest->update($updateData);

            // Create status history if status changed
            if ($request->has('status') && $request->status !== $oldStatus) {
                DotmRequestStatusHistory::create([
                    'request_id' => $serviceRequest->id,
                    'from_status' => $oldStatus,
                    'to_status' => $request->status,
                    'changed_by' => auth()->id(),
                    'reason' => 'Status updated by admin',
                    'notes' => $request->admin_notes,
                ]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Request updated successfully.',
                'data' => [
                    'id' => $serviceRequest->id,
                    'request_number' => $serviceRequest->request_number,
                    'status' => $serviceRequest->status,
                    'status_display' => $serviceRequest->status_display,
                ],
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to update request.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Get requests assigned to the current staff member.
     */
    public function getStaffAssignedRequests(): JsonResponse
    {
        try {
            $user = auth()->user();
            
            // Check if user has staff role or admin abilities
            $userAbilities = $user->allRoleAbilities() ?? [];
            $isStaffOrAdmin = in_array('dotm:manage', $userAbilities) || 
                             in_array('*', $userAbilities) ||
                             in_array('staff', $user->roles->pluck('role')->toArray());
            
            if (!$isStaffOrAdmin) {
                return response()->json([
                    'success' => false,
                    'message' => 'You do not have permission to view assigned requests.',
                ], 403);
            }

            $query = DotmServiceRequest::with([
                'service:id,name,description',
                'user:id,name,email,phone',
                'assignedStaff:id,name,email',
                'messages' => function ($query) {
                    $query->where('is_read', false)->where('sender_type', '!=', 'staff');
                }
            ])
            ->where('assigned_staff_id', $user->id)
            ->orderBy('created_at', 'desc');

            $requests = $query->get()->map(function ($request) {
                return [
                    'id' => $request->id,
                    'request_number' => $request->request_number,
                    'service' => [
                        'name' => $request->service->name,
                        'description' => $request->service->description,
                    ],
                    'customer_info' => [
                        'name' => $request->user->name,
                        'email' => $request->user->email,
                        'phone' => $request->user->phone,
                    ],
                    'status' => $request->status,
                    'status_display' => $request->status_display,
                    'priority' => $request->priority,
                    'priority_display' => $request->priority_display,
                    'submitted_at' => $request->created_at->format('Y-m-d H:i:s'),
                    'estimated_completion_date' => $request->estimated_completion_date?->format('Y-m-d'),
                    'progress_percentage' => $request->progress_percentage,
                    'unread_messages' => $request->messages->count(),
                    'pending_documents' => $request->documents()->where('is_verified', false)->count(),
                ];
            });

            return response()->json([
                'success' => true,
                'data' => [
                    'requests' => $requests,
                    'total' => $requests->count(),
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch assigned requests.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Get users available for staff assignment.
     */
    public function getUsersForStaffAssignment(): JsonResponse
    {
        try {
            $users = User::with('roles')
                ->select(['id', 'name', 'email'])
                ->get()
                ->map(function ($user) {
                    return [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                        'roles' => $user->roles->pluck('role')->toArray(),
                        'is_staff' => $user->roles->pluck('role')->contains('staff'),
                    ];
                });

            return response()->json([
                'success' => true,
                'data' => [
                    'users' => $users,
                    'total' => $users->count(),
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch users for staff assignment.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }
}