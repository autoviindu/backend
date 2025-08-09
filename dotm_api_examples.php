<?php

// ============================================
// DOTM SERVICE REQUEST API IMPLEMENTATION
// ============================================

namespace App\Http\Controllers\API\V1;

use Illuminate\Http\Request;
use App\Models\DotmServiceRequest;
use App\Models\DotmService;
use App\Services\DocumentUploadService;
use App\Services\NotificationService;

class DotmServiceRequestController extends Controller
{
    /**
     * Submit a new DOTM service request
     */
    public function submitRequest(Request $request)
    {
        $validated = $request->validate([
            'service_id' => 'required|exists:dotm_services,id',
            'customer_name' => 'required|string|max:100',
            'customer_phone' => 'required|string|max:20',
            'customer_email' => 'required|email|max:100',
            'customer_address' => 'required|string',
            'customer_citizenship' => 'required|string|max:20',
            'service_data' => 'required|array',
            'documents' => 'required|array',
            'documents.*' => 'file|max:10240|mimes:pdf,jpg,jpeg,png,doc,docx',
            'additional_requirements' => 'nullable|string',
            'customer_notes' => 'nullable|string'
        ]);

        try {
            DB::beginTransaction();

            // Generate unique request number
            $requestNumber = $this->generateRequestNumber();

            // Create service request
            $serviceRequest = DotmServiceRequest::create([
                'request_number' => $requestNumber,
                'user_id' => auth()->id(),
                'service_id' => $validated['service_id'],
                'status' => 'submitted',
                'customer_name' => $validated['customer_name'],
                'customer_phone' => $validated['customer_phone'],
                'customer_email' => $validated['customer_email'],
                'customer_address' => $validated['customer_address'],
                'customer_citizenship' => $validated['customer_citizenship'],
                'service_data' => $validated['service_data'],
                'additional_requirements' => $validated['additional_requirements'] ?? null,
                'customer_notes' => $validated['customer_notes'] ?? null,
                'submitted_at' => now()
            ]);

            // Upload documents
            if (isset($validated['documents'])) {
                $documentService = new DocumentUploadService();
                $documentService->uploadRequestDocuments($serviceRequest, $validated['documents']);
            }

            // Calculate estimated cost
            $service = DotmService::find($validated['service_id']);
            $serviceRequest->update([
                'estimated_cost' => $service->total_estimated_cost
            ]);

            // Auto-assign to available staff
            $this->autoAssignRequest($serviceRequest);

            // Send notifications
            $notificationService = new NotificationService();
            $notificationService->sendRequestSubmissionNotification($serviceRequest);

            // Create status history
            $serviceRequest->statusHistory()->create([
                'from_status' => null,
                'to_status' => 'submitted',
                'changed_by' => auth()->id(),
                'reason' => 'Initial request submission'
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Service request submitted successfully.',
                'data' => [
                    'request_number' => $requestNumber,
                    'request_id' => $serviceRequest->id,
                    'estimated_cost' => $serviceRequest->estimated_cost,
                    'estimated_completion_date' => $serviceRequest->estimated_completion_date
                ]
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Service request submission failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to submit service request. Please try again.',
                'error' => app()->environment('production') ? null : $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get service request details
     */
    public function getRequestDetails($requestNumber)
    {
        $request = DotmServiceRequest::with([
            'service:id,name,description',
            'documents:id,request_id,document_type,original_filename,is_verified',
            'messages.sender:id,name',
            'statusHistory.changedBy:id,name',
            'assignedStaff:id,name,email,phone'
        ])->where('request_number', $requestNumber)
          ->where('user_id', auth()->id())
          ->firstOrFail();

        return response()->json([
            'success' => true,
            'data' => [
                'request_details' => $request,
                'progress_percentage' => $this->calculateProgressPercentage($request),
                'next_steps' => $this->getNextSteps($request),
                'timeline' => $this->getRequestTimeline($request)
            ]
        ]);
    }

    /**
     * Update request status (Staff only)
     */
    public function updateStatus(Request $request, $requestId)
    {
        $this->authorize('updateRequestStatus');

        $validated = $request->validate([
            'status' => 'required|in:under_review,documents_required,in_progress,completed,cancelled,on_hold',
            'reason' => 'required|string|max:500',
            'notes' => 'nullable|string',
            'estimated_completion_date' => 'nullable|date|after:today'
        ]);

        $serviceRequest = DotmServiceRequest::findOrFail($requestId);
        $oldStatus = $serviceRequest->status;

        try {
            DB::beginTransaction();

            // Update request status
            $serviceRequest->update([
                'status' => $validated['status'],
                'estimated_completion_date' => $validated['estimated_completion_date'] ?? null,
                'started_processing_at' => $validated['status'] === 'in_progress' ? now() : $serviceRequest->started_processing_at,
                'completed_at' => $validated['status'] === 'completed' ? now() : null
            ]);

            // Create status history entry
            $serviceRequest->statusHistory()->create([
                'from_status' => $oldStatus,
                'to_status' => $validated['status'],
                'changed_by' => auth()->id(),
                'reason' => $validated['reason'],
                'notes' => $validated['notes']
            ]);

            // Add system message
            $serviceRequest->messages()->create([
                'sender_type' => 'staff',
                'sender_id' => auth()->id(),
                'message' => "Status updated to " . ucfirst(str_replace('_', ' ', $validated['status'])) . ". Reason: " . $validated['reason'],
                'message_type' => 'status_update',
                'is_visible_to_customer' => true
            ]);

            // Send notifications to customer
            $notificationService = new NotificationService();
            $notificationService->sendStatusUpdateNotification($serviceRequest, $oldStatus, $validated['status']);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Request status updated successfully.',
                'data' => [
                    'new_status' => $validated['status'],
                    'updated_at' => $serviceRequest->updated_at
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Status update failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to update request status.',
                'error' => app()->environment('production') ? null : $e->getMessage()
            ], 500);
        }
    }

    /**
     * Generate unique request number
     */
    private function generateRequestNumber()
    {
        $year = date('Y');
        $lastRequest = DotmServiceRequest::whereYear('created_at', $year)
                                        ->orderBy('id', 'desc')
                                        ->first();
        
        $sequence = $lastRequest ? (int)substr($lastRequest->request_number, -6) + 1 : 1;
        
        return "DSR-{$year}-" . str_pad($sequence, 6, '0', STR_PAD_LEFT);
    }

    /**
     * Auto-assign request to available staff
     */
    private function autoAssignRequest($serviceRequest)
    {
        // Find staff with lowest current workload for this service category
        $availableStaff = User::whereHas('staffAssignments', function($query) use ($serviceRequest) {
            $query->where('is_active', true)
                  ->whereHas('role', function($roleQuery) use ($serviceRequest) {
                      $roleQuery->whereJsonContains('service_category_access', $serviceRequest->service->category_id);
                  });
        })->withCount(['assignedRequests' => function($query) {
            $query->whereNotIn('status', ['completed', 'cancelled']);
        }])->orderBy('assigned_requests_count')->first();

        if ($availableStaff) {
            $serviceRequest->update([
                'assigned_staff_id' => $availableStaff->id,
                'estimated_completion_date' => now()->addDays($serviceRequest->service->processing_time_days ?? 7)
            ]);
        }
    }

    /**
     * Calculate progress percentage
     */
    private function calculateProgressPercentage($request)
    {
        $statusProgress = [
            'submitted' => 10,
            'under_review' => 25,
            'documents_required' => 15,
            'in_progress' => 60,
            'completed' => 100,
            'cancelled' => 0,
            'on_hold' => 30
        ];

        return $statusProgress[$request->status] ?? 0;
    }

    /**
     * Get next steps for customer
     */
    private function getNextSteps($request)
    {
        switch ($request->status) {
            case 'submitted':
                return ['Your request is being reviewed by our team.', 'You will be contacted within 24 hours.'];
            case 'under_review':
                return ['Our team is reviewing your documents.', 'Please keep your phone available for any queries.'];
            case 'documents_required':
                return ['Additional documents are required.', 'Please check your messages for details.'];
            case 'in_progress':
                return ['Your request is being processed with DOTM office.', 'We will update you on any progress.'];
            case 'completed':
                return ['Your service has been completed!', 'Please check your email for completion details.'];
            default:
                return ['Please contact our support team for more information.'];
        }
    }

    /**
     * Get request timeline
     */
    private function getRequestTimeline($request)
    {
        return $request->statusHistory()->with('changedBy:id,name')->get()->map(function($history) {
            return [
                'status' => $history->to_status,
                'timestamp' => $history->created_at,
                'changed_by' => $history->changedBy->name ?? 'System',
                'reason' => $history->reason,
                'notes' => $history->notes
            ];
        });
    }
}

// ============================================
// DOCUMENT UPLOAD SERVICE
// ============================================

namespace App\Services;

use App\Models\DotmDocument;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class DocumentUploadService
{
    /**
     * Upload documents for a service request
     */
    public function uploadRequestDocuments($serviceRequest, $files)
    {
        foreach ($files as $documentType => $file) {
            if ($file instanceof UploadedFile) {
                $this->uploadDocument($serviceRequest, $documentType, $file);
            } elseif (is_array($file)) {
                // Multiple files for same document type
                foreach ($file as $singleFile) {
                    $this->uploadDocument($serviceRequest, $documentType, $singleFile);
                }
            }
        }
    }

    /**
     * Upload single document
     */
    private function uploadDocument($serviceRequest, $documentType, UploadedFile $file)
    {
        // Generate unique filename
        $filename = time() . '_' . $serviceRequest->id . '_' . $documentType . '.' . $file->getClientOriginalExtension();
        
        // Store file
        $path = $file->storeAs('dotm-documents/' . date('Y/m'), $filename, 'secure');
        
        // Create document record
        DotmDocument::create([
            'request_id' => $serviceRequest->id,
            'document_type' => $documentType,
            'original_filename' => $file->getClientOriginalName(),
            'stored_filename' => $filename,
            'file_path' => $path,
            'file_size' => $file->getSize(),
            'mime_type' => $file->getClientMimeType(),
            'is_verified' => false
        ]);
    }

    /**
     * Verify document
     */
    public function verifyDocument($documentId, $isVerified, $notes = null)
    {
        $document = DotmDocument::findOrFail($documentId);
        
        $document->update([
            'is_verified' => $isVerified,
            'verified_by' => auth()->id(),
            'verified_at' => now(),
            'verification_notes' => $notes
        ]);

        // Add message to request
        $document->request->messages()->create([
            'sender_type' => 'staff',
            'sender_id' => auth()->id(),
            'message' => $isVerified 
                ? "Document '{$document->original_filename}' has been verified." 
                : "Document '{$document->original_filename}' requires attention: {$notes}",
            'message_type' => 'document_request',
            'is_visible_to_customer' => true
        ]);
    }
}

// ============================================
// NOTIFICATION SERVICE
// ============================================

namespace App\Services;

use App\Models\DotmNotification;
use App\Mail\ServiceRequestStatusUpdate;
use Illuminate\Support\Facades\Mail;

class NotificationService
{
    /**
     * Send request submission notification
     */
    public function sendRequestSubmissionNotification($serviceRequest)
    {
        // Create database notification
        DotmNotification::create([
            'user_id' => $serviceRequest->user_id,
            'request_id' => $serviceRequest->id,
            'type' => 'status_update',
            'title' => 'Service Request Submitted',
            'message' => "Your service request #{$serviceRequest->request_number} has been submitted successfully.",
        ]);

        // Send email
        if ($serviceRequest->customer_email) {
            Mail::to($serviceRequest->customer_email)
                ->send(new ServiceRequestStatusUpdate($serviceRequest));
        }

        // Send SMS if enabled
        if (config('dotm.enable_sms_notifications')) {
            $this->sendSMS($serviceRequest->customer_phone, 
                "Your DOTM service request #{$serviceRequest->request_number} has been submitted. Track at: " . url('/track/' . $serviceRequest->request_number));
        }
    }

    /**
     * Send status update notification
     */
    public function sendStatusUpdateNotification($serviceRequest, $oldStatus, $newStatus)
    {
        $statusMessages = [
            'under_review' => 'Your request is being reviewed by our team.',
            'documents_required' => 'Additional documents are required for your request.',
            'in_progress' => 'Your request is being processed with DOTM office.',
            'completed' => 'Your service has been completed successfully!',
            'on_hold' => 'Your request has been temporarily put on hold.',
            'cancelled' => 'Your request has been cancelled.'
        ];

        $message = $statusMessages[$newStatus] ?? 'Your request status has been updated.';

        // Create database notification
        DotmNotification::create([
            'user_id' => $serviceRequest->user_id,
            'request_id' => $serviceRequest->id,
            'type' => 'status_update',
            'title' => 'Request Status Updated',
            'message' => $message,
        ]);

        // Send email and SMS
        // Implementation similar to above...
    }

    /**
     * Send SMS notification
     */
    private function sendSMS($phoneNumber, $message)
    {
        // Integration with SMS service provider
        // Implementation depends on chosen SMS service
    }
}