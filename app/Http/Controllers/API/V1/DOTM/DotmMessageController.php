<?php

namespace App\Http\Controllers\API\V1\DOTM;

use App\Http\Controllers\Controller;
use App\Models\DOTM\DotmServiceRequest;
use App\Models\DOTM\DotmRequestMessage;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

class DotmMessageController extends Controller
{
    /**
     * Get messages for a specific request.
     */
    public function getMessages(string $requestNumber): JsonResponse
    {
        try {
            // Verify user can access this request
            $serviceRequest = DotmServiceRequest::where('request_number', $requestNumber)
                ->where(function ($query) {
                    // Regular users: only their own requests or assigned requests
                    if (!in_array('view', auth()->user()->allRoleAbilities() ?? []) && !in_array('*', auth()->user()->allRoleAbilities() ?? [])) {
                        $query->where('user_id', auth()->id())
                              ->orWhere('assigned_staff_id', auth()->id());
                    }
                    // Admin users: can access all requests
                })
                ->firstOrFail();

            $messages = DotmRequestMessage::where('request_id', $serviceRequest->id)
                ->where(function ($query) {
                    // Show all messages to staff/admin, only customer-visible to customers
                    if (in_array('view', auth()->user()->allRoleAbilities() ?? []) || in_array('*', auth()->user()->allRoleAbilities() ?? [])) {
                        return; // Staff/admin can see all messages
                    }
                    $query->where('is_visible_to_customer', true);
                })
                ->with('sender:id,name')
                ->orderBy('created_at', 'asc')
                ->get()
                ->map(function ($message) {
                    return [
                        'id' => $message->id,
                        'sender_type' => $message->sender_type,
                        'sender_name' => $message->sender_name,
                        'message' => $message->message,
                        'message_type' => $message->message_type,
                        'message_type_display' => $message->message_type_display,
                        'is_visible_to_customer' => $message->is_visible_to_customer,
                        'attachments' => $message->attachments,
                        'has_attachments' => $message->hasAttachments(),
                        'attachment_count' => $message->attachment_count,
                        'created_at' => $message->created_at->format('M j, Y g:i A'),
                        'created_ago' => $message->created_at->diffForHumans(),
                    ];
                });

            return response()->json([
                'success' => true,
                'data' => [
                    'request_id' => $serviceRequest->id,
                    'request_number' => $serviceRequest->request_number,
                    'messages' => $messages,
                    'total_messages' => $messages->count(),
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch messages.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Send a message for a specific request.
     */
    public function sendMessage(Request $request, string $requestNumber): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'message' => 'required|string|max:2000',
            'message_type' => 'in:note,status_update,document_request,query,response',
            'is_visible_to_customer' => 'boolean',
            'attachments' => 'nullable|array|max:5',
            'attachments.*' => 'file|max:10240|mimes:pdf,jpg,jpeg,png,doc,docx',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            // Verify user can access this request
            $serviceRequest = DotmServiceRequest::where('request_number', $requestNumber)
                ->where(function ($query) {
                    // Regular users: only their own requests or assigned requests
                    if (!in_array('view', auth()->user()->allRoleAbilities() ?? []) && !in_array('*', auth()->user()->allRoleAbilities() ?? [])) {
                        $query->where('user_id', auth()->id())
                              ->orWhere('assigned_staff_id', auth()->id());
                    }
                    // Admin users: can access all requests
                })
                ->firstOrFail();

            // Determine sender type
            $senderType = 'customer';
            $isVisibleToCustomer = true;

            if (in_array('view', auth()->user()->allRoleAbilities() ?? []) || in_array('*', auth()->user()->allRoleAbilities() ?? [])) {
                $senderType = 'staff';
                $isVisibleToCustomer = $request->get('is_visible_to_customer', true);
            } elseif ($serviceRequest->assigned_staff_id === auth()->id()) {
                $senderType = 'staff';
                $isVisibleToCustomer = $request->get('is_visible_to_customer', true);
            }

            // Handle file attachments
            $attachments = [];
            if ($request->hasFile('attachments')) {
                foreach ($request->file('attachments') as $file) {
                    $originalName = $file->getClientOriginalName();
                    $storedPath = $file->store('dotm/messages/' . $serviceRequest->id, 'local');
                    
                    $attachments[] = [
                        'original_name' => $originalName,
                        'stored_path' => $storedPath,
                        'file_size' => $file->getSize(),
                        'mime_type' => $file->getMimeType(),
                    ];
                }
            }

            // Create message
            $message = DotmRequestMessage::create([
                'request_id' => $serviceRequest->id,
                'sender_type' => $senderType,
                'sender_id' => auth()->id(),
                'message' => $request->message,
                'message_type' => $request->get('message_type', 'note'),
                'is_visible_to_customer' => $isVisibleToCustomer,
                'attachments' => empty($attachments) ? null : $attachments,
            ]);

            // TODO: Send notification to relevant parties
            // $this->sendMessageNotification($serviceRequest, $message, $senderType);

            return response()->json([
                'success' => true,
                'message' => 'Message sent successfully.',
                'data' => [
                    'message_id' => $message->id,
                    'sender_type' => $message->sender_type,
                    'sender_name' => $message->sender_name,
                    'message' => $message->message,
                    'message_type' => $message->message_type,
                    'message_type_display' => $message->message_type_display,
                    'is_visible_to_customer' => $message->is_visible_to_customer,
                    'has_attachments' => $message->hasAttachments(),
                    'attachment_count' => $message->attachment_count,
                    'created_at' => $message->created_at->format('M j, Y g:i A'),
                ],
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to send message.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Get message conversations for admin dashboard.
     */
    public function getConversations(Request $request): JsonResponse
    {
        try {
            $page = max(1, (int)$request->get('page', 1));
            $limit = min((int)$request->get('limit', 20), 50);
            $status = $request->get('status');

            $query = DotmServiceRequest::with([
                'service:id,name',
                'messages' => function ($query) {
                    $query->latest()->limit(1);
                },
                'user:id,name,email'
            ])->whereHas('messages');

            if ($status) {
                $query->byStatus($status);
            }

            $total = $query->count();
            $conversations = $query->orderBy('updated_at', 'desc')
                                 ->skip(($page - 1) * $limit)
                                 ->limit($limit)
                                 ->get()
                                 ->map(function ($request) {
                                     $lastMessage = $request->messages->first();
                                     return [
                                         'request_id' => $request->id,
                                         'request_number' => $request->request_number,
                                         'service_name' => $request->service->name,
                                         'customer_name' => $request->customer_name,
                                         'status' => $request->status,
                                         'status_display' => $request->status_display,
                                         'last_message' => $lastMessage ? [
                                             'sender_name' => $lastMessage->sender_name,
                                             'sender_type' => $lastMessage->sender_type,
                                             'message' => \Illuminate\Support\Str::limit($lastMessage->message, 100),
                                             'created_at' => $lastMessage->created_at->format('M j, Y g:i A'),
                                             'created_ago' => $lastMessage->created_at->diffForHumans(),
                                         ] : null,
                                         'message_count' => $request->messages->count(),
                                         'has_unread_messages' => false, // TODO: Implement read status
                                     ];
                                 });

            return response()->json([
                'success' => true,
                'data' => [
                    'conversations' => $conversations,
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
                'message' => 'Failed to fetch conversations.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Get messages for a specific request by ID (Admin endpoint).
     */
    public function getMessagesByRequestId(int $requestId): JsonResponse
    {
        try {
            // Verify request exists and admin can access it
            $serviceRequest = DotmServiceRequest::findOrFail($requestId);

            $messages = DotmRequestMessage::where('request_id', $serviceRequest->id)
                ->with('sender:id,name')
                ->orderBy('created_at', 'asc')
                ->get()
                ->map(function ($message) {
                    return [
                        'id' => $message->id,
                        'sender_type' => $message->sender_type,
                        'sender_name' => $message->sender_name,
                        'message' => $message->message,
                        'message_type' => $message->message_type,
                        'message_type_display' => $message->message_type_display,
                        'is_visible_to_customer' => $message->is_visible_to_customer,
                        'attachments' => $message->attachments,
                        'has_attachments' => $message->hasAttachments(),
                        'attachment_count' => $message->attachment_count,
                        'created_at' => $message->created_at->format('M j, Y g:i A'),
                        'created_ago' => $message->created_at->diffForHumans(),
                    ];
                });

            return response()->json([
                'success' => true,
                'data' => [
                    'request_id' => $serviceRequest->id,
                    'request_number' => $serviceRequest->request_number,
                    'messages' => $messages,
                    'total_messages' => $messages->count(),
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch messages.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Send a message for a specific request by ID (Admin endpoint).
     */
    public function sendMessageByRequestId(Request $request, int $requestId): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'message' => 'required|string|max:2000',
            'message_type' => 'in:note,status_update,document_request,query,response',
            'is_visible_to_customer' => 'boolean',
            'attachments' => 'nullable|array|max:5',
            'attachments.*' => 'file|max:10240|mimes:pdf,jpg,jpeg,png,doc,docx',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            // Get service request by ID
            $serviceRequest = DotmServiceRequest::findOrFail($requestId);

            // Admin can send messages
            $senderType = 'staff';
            $isVisibleToCustomer = $request->get('is_visible_to_customer', true);

            // Handle file attachments
            $attachments = [];
            if ($request->hasFile('attachments')) {
                foreach ($request->file('attachments') as $file) {
                    $originalName = $file->getClientOriginalName();
                    $storedPath = $file->store('dotm/messages/' . $serviceRequest->id, 'local');
                    
                    $attachments[] = [
                        'original_name' => $originalName,
                        'stored_path' => $storedPath,
                        'file_size' => $file->getSize(),
                        'mime_type' => $file->getMimeType(),
                    ];
                }
            }

            // Create message
            $message = DotmRequestMessage::create([
                'request_id' => $serviceRequest->id,
                'sender_type' => $senderType,
                'sender_id' => auth()->id(),
                'message' => $request->message,
                'message_type' => $request->get('message_type', 'note'),
                'is_visible_to_customer' => $isVisibleToCustomer,
                'attachments' => empty($attachments) ? null : $attachments,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Message sent successfully.',
                'data' => [
                    'message_id' => $message->id,
                    'sender_type' => $message->sender_type,
                    'sender_name' => $message->sender_name,
                    'message' => $message->message,
                    'message_type' => $message->message_type,
                    'message_type_display' => $message->message_type_display,
                    'is_visible_to_customer' => $message->is_visible_to_customer,
                    'has_attachments' => $message->hasAttachments(),
                    'attachment_count' => $message->attachment_count,
                    'created_at' => $message->created_at->format('M j, Y g:i A'),
                ],
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to send message.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Download message attachment.
     */
    public function downloadAttachment(int $messageId, int $attachmentIndex): mixed
    {
        try {
            $message = DotmRequestMessage::whereHas('request', function ($query) {
                $query->where(function ($q) {
                    // Regular users: only their own requests or assigned requests
                    if (!in_array('view', auth()->user()->allRoleAbilities() ?? []) && !in_array('*', auth()->user()->allRoleAbilities() ?? [])) {
                        $q->where('user_id', auth()->id())
                          ->orWhere('assigned_staff_id', auth()->id());
                    }
                    // Admin users: can access all requests (no additional filtering)
                });
            })->findOrFail($messageId);

            $attachments = $message->attachments ?? [];
            
            if (!isset($attachments[$attachmentIndex])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Attachment not found.',
                ], 404);
            }

            $attachment = $attachments[$attachmentIndex];
            
            if (!\Illuminate\Support\Facades\Storage::disk('local')->exists($attachment['stored_path'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Attachment file not found.',
                ], 404);
            }

            return \Illuminate\Support\Facades\Storage::disk('local')->download(
                $attachment['stored_path'],
                $attachment['original_name']
            );

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to download attachment.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }
}