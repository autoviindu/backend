<?php

namespace App\Http\Controllers\API\V1\DOTM;

use App\Http\Controllers\Controller;
use App\Models\DOTM\DotmService;
use App\Models\DOTM\DotmServiceRequest;
use App\Models\DOTM\DotmRequestStatusHistory;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class DotmServiceRequestController extends Controller
{
    /**
     * Submit a new DOTM service request.
     */
    public function submitRequest(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'service_id' => 'required|exists:dotm_services,id',
            'customer_name' => 'required|string|max:100',
            'customer_phone' => 'required|string|max:20|regex:/^9[0-9]{9}$/',
            'customer_email' => 'required|email|max:100',
            'customer_address' => 'required|string|max:500',
            'customer_citizenship' => 'required|string|max:20',
            'service_data' => 'nullable|array',
            
            // New structured fields
            'service_category' => 'required|string|max:100',
            'other_service_category' => 'nullable|string|max:200',
            'vehicle_type' => 'nullable|in:private,commercial,government,rental',
            'vehicle_brand_model' => 'nullable|string|max:200',
            'vehicle_manufacture_year' => 'nullable|integer|min:1900|max:' . (date('Y') + 1),
            'vehicle_fuel_type' => 'nullable|in:petrol,diesel,ev,hybrid',
            'vehicle_registration_number' => 'nullable|string|max:50',
            'customer_alt_phone' => 'nullable|string|max:20',
            'province_municipality' => 'nullable|string|max:200',
            'needs_document_pickup_dropoff' => 'boolean',
            'wants_appointment_assistance' => 'boolean',
            'wants_sms_phone_updates' => 'boolean',
            'info_confirmed' => 'required|boolean|accepted',
            'terms_agreed' => 'required|boolean|accepted',
            
            'additional_requirements' => 'nullable|string|max:1000',
            'customer_notes' => 'nullable|string|max:1000',
            'documents.*' => 'file|max:10240|mimes:pdf,jpg,jpeg,png,doc,docx',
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

            // Generate unique request number
            $requestNumber = DotmServiceRequest::generateRequestNumber();

            // Get service details for cost calculation
            $service = DotmService::findOrFail($request->service_id);

            // Create service request
            $serviceRequest = DotmServiceRequest::create([
                'request_number' => $requestNumber,
                'user_id' => auth()->id(),
                'service_id' => $request->service_id,
                'status' => 'submitted',
                'customer_name' => $request->customer_name,
                'customer_phone' => $request->customer_phone,
                'customer_email' => $request->customer_email,
                'customer_address' => $request->customer_address,
                'customer_citizenship' => $request->customer_citizenship,
                'service_data' => $request->service_data ?: [],
                
                // New structured fields
                'service_category' => $request->service_category,
                'other_service_category' => $request->other_service_category,
                'vehicle_type' => $request->vehicle_type,
                'vehicle_brand_model' => $request->vehicle_brand_model,
                'vehicle_manufacture_year' => $request->vehicle_manufacture_year,
                'vehicle_fuel_type' => $request->vehicle_fuel_type,
                'vehicle_registration_number' => $request->vehicle_registration_number,
                'customer_alt_phone' => $request->customer_alt_phone,
                'province_municipality' => $request->province_municipality,
                'needs_document_pickup_dropoff' => $request->boolean('needs_document_pickup_dropoff'),
                'wants_appointment_assistance' => $request->boolean('wants_appointment_assistance'),
                'wants_sms_phone_updates' => $request->boolean('wants_sms_phone_updates'),
                'info_confirmed' => $request->boolean('info_confirmed'),
                'terms_agreed' => $request->boolean('terms_agreed'),
                
                'additional_requirements' => $request->additional_requirements,
                'customer_notes' => $request->customer_notes,
                'estimated_cost' => $service->total_estimated_cost,
                'estimated_completion_date' => now()->addDays($service->processing_time_days),
                'submitted_at' => now(),
            ]);

            // Handle document uploads
            if ($request->hasFile('documents')) {
                $this->handleDocumentUploads($serviceRequest, $request->file('documents'));
            }

            // Create initial status history
            DotmRequestStatusHistory::create([
                'request_id' => $serviceRequest->id,
                'from_status' => null,
                'to_status' => 'submitted',
                'changed_by' => auth()->id(),
                'reason' => 'Initial request submission',
            ]);

            // TODO: Auto-assign to available staff
            // TODO: Send notifications

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Service request submitted successfully.',
                'data' => [
                    'request_number' => $requestNumber,
                    'request_id' => $serviceRequest->id,
                    'estimated_cost' => $serviceRequest->estimated_cost,
                    'estimated_completion_date' => $serviceRequest->estimated_completion_date->format('M j, Y'),
                ],
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Service request submission failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to submit service request. Please try again.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Get user's service requests.
     */
    public function getUserRequests(Request $request): JsonResponse
    {
        try {
            $status = $request->get('status');
            $page = max(1, (int)$request->get('page', 1));
            $limit = min((int)$request->get('limit', 20), 50);

            $query = DotmServiceRequest::where(function ($q) {
                    // Regular users: only their own requests
                    if (!in_array('view', auth()->user()->allRoleAbilities() ?? []) && !in_array('*', auth()->user()->allRoleAbilities() ?? [])) {
                        $q->where('user_id', auth()->id());
                    }
                    // Admin users: can access all requests
                })
                ->with(['service:id,name,category_id', 'service.category:id,name'])
                ->when($status, function ($q) use ($status) {
                    $q->byStatus($status);
                });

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
                                   'status' => $serviceRequest->status,
                                   'status_display' => $serviceRequest->status_display,
                                   'priority' => $serviceRequest->priority,
                                   'priority_display' => $serviceRequest->priority_display,
                                   'estimated_completion_date' => $serviceRequest->estimated_completion_date?->format('M j, Y'),
                                   'estimated_cost' => $serviceRequest->estimated_cost,
                                   'payment_status' => $serviceRequest->payment_status,
                                   'created_at' => $serviceRequest->created_at->format('M j, Y g:i A'),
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
            Log::error('Failed to fetch user requests: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch requests.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Get detailed information about a specific request.
     */
    public function getRequestDetails(string $requestNumber): JsonResponse
    {
        try {
            $serviceRequest = DotmServiceRequest::where('request_number', $requestNumber)
                ->where(function ($query) {
                    // Regular users: only their own requests
                    if (!in_array('view', auth()->user()->allRoleAbilities() ?? []) && !in_array('*', auth()->user()->allRoleAbilities() ?? [])) {
                        $query->where('user_id', auth()->id());
                    }
                    // Admin users: can access all requests
                })
                ->with([
                    'service:id,name,description',
                    'documents:id,request_id,document_type,original_filename,is_verified,verified_at,verification_notes',
                    'messages' => function ($query) {
                        // Admin users can see all messages, regular users only customer-visible ones
                        if (!in_array('view', auth()->user()->allRoleAbilities() ?? []) && !in_array('*', auth()->user()->allRoleAbilities() ?? [])) {
                            $query->visibleToCustomer();
                        }
                        $query->with('sender:id,name')
                              ->orderBy('created_at', 'asc');
                    },
                    'statusHistory' => function ($query) {
                        $query->with('changedBy:id,name')
                              ->orderBy('created_at', 'desc');
                    },
                    'assignedStaff:id,name,email',
                    'payments',
                ])
                ->first();

            if (!$serviceRequest) {
                return response()->json([
                    'success' => false,
                    'message' => 'Request not found.',
                ], 404);
            }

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
                ],
                'customer_info' => [
                    'name' => $serviceRequest->customer_name,
                    'phone' => $serviceRequest->customer_phone,
                    'email' => $serviceRequest->customer_email,
                    'address' => $serviceRequest->customer_address,
                ],
                'processing_info' => [
                    'assigned_staff' => $serviceRequest->assignedStaff ? [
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
                'created_at' => $serviceRequest->created_at->format('M j, Y g:i A'),
                'submitted_at' => $serviceRequest->submitted_at?->format('M j, Y g:i A'),
                'is_overdue' => $serviceRequest->isOverdue(),
            ];

            return response()->json([
                'success' => true,
                'data' => [
                    'request' => $requestData,
                    'progress_percentage' => $serviceRequest->progress_percentage,
                    'next_steps' => $this->getNextSteps($serviceRequest),
                    'timeline' => $this->getRequestTimeline($serviceRequest),
                ],
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to fetch request details: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch request details.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Handle document uploads for a service request.
     */
    private function handleDocumentUploads($serviceRequest, $documents)
    {
        $uploadedDocuments = [];
        
        foreach ($documents as $file) {
            // Generate unique filename
            $originalName = $file->getClientOriginalName();
            $extension = $file->getClientOriginalExtension();
            $storedFilename = \Illuminate\Support\Str::uuid() . '.' . $extension;
            
            // Store file in dotm documents directory
            $filePath = $file->storeAs(
                'dotm/documents/' . $serviceRequest->id,
                $storedFilename,
                'local'
            );

            // Determine document type from filename or use default
            $documentType = $this->guessDocumentType($originalName);

            // Create database record
            $document = \App\Models\DOTM\DotmDocument::create([
                'request_id' => $serviceRequest->id,
                'document_type' => $documentType,
                'original_filename' => $originalName,
                'stored_filename' => $storedFilename,
                'file_path' => $filePath,
                'file_size' => $file->getSize(),
                'mime_type' => $file->getMimeType(),
            ]);

            $uploadedDocuments[] = $documentType;
        }

        // Update service request with uploaded documents info
        if (!empty($uploadedDocuments)) {
            $serviceRequest->update([
                'submitted_documents' => array_unique($uploadedDocuments)
            ]);
        }

        return $uploadedDocuments;
    }

    /**
     * Guess document type from filename.
     */
    private function guessDocumentType($filename): string
    {
        $filename = strtolower($filename);
        
        if (strpos($filename, 'citizenship') !== false) return 'citizenship';
        if (strpos($filename, 'bluebook') !== false) return 'bluebook';
        if (strpos($filename, 'license') !== false) return 'license';
        if (strpos($filename, 'invoice') !== false) return 'purchase_invoice';
        if (strpos($filename, 'insurance') !== false) return 'insurance_policy';
        if (strpos($filename, 'customs') !== false) return 'customs_clearance';
        if (strpos($filename, 'pollution') !== false) return 'pollution_certificate';
        
        return 'other';
    }

    /**
     * Get next steps for customer based on current status.
     */
    private function getNextSteps($request)
    {
        return match($request->status) {
            'submitted' => [
                'Your request is being reviewed by our team.',
                'You will be contacted within 24 hours.',
            ],
            'under_review' => [
                'Our team is reviewing your documents.',
                'Please keep your phone available for any queries.',
            ],
            'documents_required' => [
                'Additional documents are required.',
                'Please check your messages for details.',
            ],
            'in_progress' => [
                'Your request is being processed with DOTM office.',
                'We will update you on any progress.',
            ],
            'completed' => [
                'Your service has been completed!',
                'Please check your email for completion details.',
            ],
            default => [
                'Please contact our support team for more information.',
            ],
        };
    }

    /**
     * Get request timeline from status history.
     */
    private function getRequestTimeline($request)
    {
        return $request->statusHistory->map(function ($history) {
            return [
                'status' => $history->to_status,
                'status_display' => $history->to_status_display,
                'timestamp' => $history->created_at->format('M j, Y g:i A'),
                'changed_by' => $history->changed_by_name,
                'reason' => $history->reason,
                'notes' => $history->notes,
                'created_ago' => $history->created_ago,
            ];
        });
    }
}