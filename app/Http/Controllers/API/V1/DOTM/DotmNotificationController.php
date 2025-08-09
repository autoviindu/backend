<?php

namespace App\Http\Controllers\API\V1\DOTM;

use App\Http\Controllers\Controller;
use App\Models\DOTM\DotmNotification;
use App\Models\DOTM\DotmServiceRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Mail;

class DotmNotificationController extends Controller
{
    /**
     * Get user notifications.
     */
    public function getUserNotifications(Request $request): JsonResponse
    {
        try {
            $page = max(1, (int)$request->get('page', 1));
            $limit = min((int)$request->get('limit', 20), 50);
            $type = $request->get('type');
            $unreadOnly = $request->get('unread_only', false);

            $query = DotmNotification::where('user_id', auth()->id())
                ->with('request:id,request_number');

            if ($type) {
                $query->where('type', $type);
            }

            if ($unreadOnly) {
                $query->where('is_read', false);
            }

            $total = $query->count();
            $notifications = $query->orderBy('created_at', 'desc')
                                 ->skip(($page - 1) * $limit)
                                 ->limit($limit)
                                 ->get()
                                 ->map(function ($notification) {
                                     return [
                                         'id' => $notification->id,
                                         'type' => $notification->type,
                                         'type_display' => ucfirst(str_replace('_', ' ', $notification->type)),
                                         'title' => $notification->title,
                                         'message' => $notification->message,
                                         'is_read' => $notification->is_read,
                                         'request' => $notification->request ? [
                                             'id' => $notification->request->id,
                                             'request_number' => $notification->request->request_number,
                                         ] : null,
                                         'sent_via_email' => $notification->sent_via_email,
                                         'sent_via_sms' => $notification->sent_via_sms,
                                         'created_at' => $notification->created_at->format('M j, Y g:i A'),
                                         'created_ago' => $notification->created_at->diffForHumans(),
                                     ];
                                 });

            $unreadCount = DotmNotification::where('user_id', auth()->id())
                ->where('is_read', false)
                ->count();

            return response()->json([
                'success' => true,
                'data' => [
                    'notifications' => $notifications,
                    'unread_count' => $unreadCount,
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
                'message' => 'Failed to fetch notifications.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Mark notification as read.
     */
    public function markAsRead(int $notificationId): JsonResponse
    {
        try {
            $notification = DotmNotification::where('user_id', auth()->id())
                ->findOrFail($notificationId);

            $notification->update(['is_read' => true]);

            return response()->json([
                'success' => true,
                'message' => 'Notification marked as read.',
                'data' => [
                    'notification_id' => $notification->id,
                    'is_read' => $notification->is_read,
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to mark notification as read.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Mark all notifications as read.
     */
    public function markAllAsRead(): JsonResponse
    {
        try {
            $updated = DotmNotification::where('user_id', auth()->id())
                ->where('is_read', false)
                ->update(['is_read' => true]);

            return response()->json([
                'success' => true,
                'message' => 'All notifications marked as read.',
                'data' => [
                    'updated_count' => $updated,
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to mark all notifications as read.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Get unread notification count.
     */
    public function getUnreadCount(): JsonResponse
    {
        try {
            $count = DotmNotification::where('user_id', auth()->id())
                ->where('is_read', false)
                ->count();

            return response()->json([
                'success' => true,
                'data' => [
                    'unread_count' => $count,
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get unread count.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Send status update notification.
     */
    public static function sendStatusUpdateNotification(DotmServiceRequest $request, string $oldStatus, string $newStatus): void
    {
        try {
            $title = "Request Status Updated";
            $message = "Your DOTM service request #{$request->request_number} for {$request->service->name} has been updated from " . 
                      ucfirst(str_replace('_', ' ', $oldStatus)) . " to " . 
                      ucfirst(str_replace('_', ' ', $newStatus)) . ".";

            $notification = DotmNotification::create([
                'user_id' => $request->user_id,
                'request_id' => $request->id,
                'type' => 'status_update',
                'title' => $title,
                'message' => $message,
            ]);

            // Send email notification
            self::sendEmailNotification($request->user, $notification);

            // TODO: Send SMS notification if enabled
            // self::sendSmsNotification($request->customer_phone, $message);

        } catch (\Exception $e) {
            \Log::error('Failed to send status update notification: ' . $e->getMessage());
        }
    }

    /**
     * Send document required notification.
     */
    public static function sendDocumentRequiredNotification(DotmServiceRequest $request, string $documentDetails): void
    {
        try {
            $title = "Additional Documents Required";
            $message = "Additional documents are required for your DOTM service request #{$request->request_number}. {$documentDetails}";

            $notification = DotmNotification::create([
                'user_id' => $request->user_id,
                'request_id' => $request->id,
                'type' => 'document_required',
                'title' => $title,
                'message' => $message,
            ]);

            // Send email notification
            self::sendEmailNotification($request->user, $notification);

        } catch (\Exception $e) {
            \Log::error('Failed to send document required notification: ' . $e->getMessage());
        }
    }

    /**
     * Send completion notification.
     */
    public static function sendCompletionNotification(DotmServiceRequest $request): void
    {
        try {
            $title = "Service Request Completed";
            $message = "Great news! Your DOTM service request #{$request->request_number} for {$request->service->name} has been completed successfully.";

            $notification = DotmNotification::create([
                'user_id' => $request->user_id,
                'request_id' => $request->id,
                'type' => 'completed',
                'title' => $title,
                'message' => $message,
            ]);

            // Send email notification
            self::sendEmailNotification($request->user, $notification);

        } catch (\Exception $e) {
            \Log::error('Failed to send completion notification: ' . $e->getMessage());
        }
    }

    /**
     * Send reminder notification.
     */
    public static function sendReminderNotification(DotmServiceRequest $request, string $reminderMessage): void
    {
        try {
            $title = "DOTM Service Reminder";
            $message = "Reminder for your DOTM service request #{$request->request_number}: {$reminderMessage}";

            $notification = DotmNotification::create([
                'user_id' => $request->user_id,
                'request_id' => $request->id,
                'type' => 'reminder',
                'title' => $title,
                'message' => $message,
            ]);

            // Send email notification
            self::sendEmailNotification($request->user, $notification);

        } catch (\Exception $e) {
            \Log::error('Failed to send reminder notification: ' . $e->getMessage());
        }
    }

    /**
     * Send assignment notification to staff.
     */
    public static function sendAssignmentNotification(DotmServiceRequest $request, User $staff): void
    {
        try {
            $title = "New DOTM Request Assigned";
            $message = "You have been assigned a new DOTM service request #{$request->request_number} for {$request->service->name} from {$request->customer_name}.";

            $notification = DotmNotification::create([
                'user_id' => $staff->id,
                'request_id' => $request->id,
                'type' => 'status_update',
                'title' => $title,
                'message' => $message,
            ]);

            // Send email notification to staff
            self::sendEmailNotification($staff, $notification);

        } catch (\Exception $e) {
            \Log::error('Failed to send assignment notification: ' . $e->getMessage());
        }
    }

    /**
     * Send email notification.
     */
    private static function sendEmailNotification(User $user, DotmNotification $notification): void
    {
        try {
            // TODO: Create a proper email template
            Mail::raw($notification->message, function ($message) use ($user, $notification) {
                $message->to($user->email, $user->name)
                        ->subject($notification->title)
                        ->from(config('mail.from.address'), config('mail.from.name'));
            });

            $notification->update([
                'sent_via_email' => true,
                'email_sent_at' => now(),
            ]);

        } catch (\Exception $e) {
            \Log::error('Failed to send email notification: ' . $e->getMessage());
        }
    }

    /**
     * Send SMS notification (placeholder for future implementation).
     */
    private static function sendSmsNotification(string $phoneNumber, string $message): void
    {
        // TODO: Implement SMS service integration
        // This could be integrated with services like Twilio, local SMS providers, etc.
        \Log::info("SMS notification would be sent to {$phoneNumber}: {$message}");
    }
}