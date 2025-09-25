<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tymon\JWTAuth\Facades\JWTAuth;
use App\Mail\OtpEmail;
use Illuminate\Validation\Rules\Password;

class UserProfileController extends Controller
{

    public function getProfile()
    {
        try {
            $user = auth()->user();
            
            $userData = [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'username' => $user->username,
                'phone_number' => $user->phone_number ?? null,
                'created_at' => $user->created_at,
                'email_verified_at' => $user->email_verified_at,
                'role' => $user->primaryRole(),
                'abilities' => $user->allRoleAbilities(),
            ];

            $requestCount = DB::table('request_test_drive_details')
                ->where('user_id', $user->id)
                ->count();

            return response()->json([
                'success' => true,
                'user' => $userData,
                'request_count' => $requestCount
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch profile',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function getUserRequests(Request $request)
    {
        try {
            $user = auth()->user();
            $perPage = $request->get('per_page', 10);
            $status = $request->get('status');
            $requestType = $request->get('request_type');

            // Prepare collections for different request types
            $testDriveRequests = [];
            $dotmRequests = [];
            
            // Fetch test drive requests
            $testDriveQuery = DB::table('request_test_drive_details')
                ->leftJoin('new_cars', 'request_test_drive_details.car_id', '=', 'new_cars.id')
                ->leftJoin('brands', 'new_cars.brand_id', '=', 'brands.id')
                ->leftJoin('images', function($join) {
                    $join->on('images.car_id', '=', 'new_cars.id')
                         ->where('images.is_primary', '=', true);
                })
                ->select([
                    'request_test_drive_details.*',
                    'new_cars.model as model_name',
                    'new_cars.slug as variant_name',
                    'brands.name as brand_name',
                    DB::raw("CONCAT('/storage/', images.url) as primary_image_url"),
                    DB::raw("'test_drive' as request_type")
                ])
                ->where('request_test_drive_details.user_id', $user->id);

            // Debug: Log car IDs and check for primary images
            $carIds = DB::table('request_test_drive_details')
                ->where('user_id', $user->id)
                ->pluck('car_id')
                ->toArray();

            \Log::info('UserProfileController::getUserRequests - Car IDs for user ' . $user->id . ':', $carIds);

            if (!empty($carIds)) {
                $primaryImages = DB::table('images')
                    ->whereIn('car_id', $carIds)
                    ->where('is_primary', true)
                    ->get();

                \Log::info('UserProfileController::getUserRequests - Primary images found:', $primaryImages->toArray());
            }

            if ($status && $requestType === 'test_drive') {
                $testDriveQuery->where('request_test_drive_details.status', $status);
            }

            if (!$requestType || $requestType === 'test_drive') {
                $testDriveRequests = $testDriveQuery->get()->toArray();
            }

            // Fetch DOTM service requests
            $dotmQuery = DB::table('dotm_service_requests')
                ->leftJoin('dotm_services', 'dotm_service_requests.service_id', '=', 'dotm_services.id')
                ->select([
                    'dotm_service_requests.id',
                    'dotm_service_requests.request_number',
                    'dotm_service_requests.status',
                    'dotm_service_requests.priority',
                    'dotm_service_requests.estimated_cost',
                    'dotm_service_requests.estimated_completion_date',
                    'dotm_service_requests.created_at',
                    'dotm_service_requests.updated_at',
                    'dotm_services.name as service_name',
                    'dotm_services.description as service_description',
                    'dotm_services.slug as service_slug',
                    DB::raw("'dotm_service' as request_type")
                ])
                ->where('dotm_service_requests.user_id', $user->id);

            if ($status && $requestType === 'dotm_service') {
                $dotmQuery->where('dotm_service_requests.status', $status);
            }

            if (!$requestType || $requestType === 'dotm_service') {
                $dotmRequests = $dotmQuery->get()->toArray();
            }

            // Combine and sort all requests
            $allRequests = array_merge($testDriveRequests, $dotmRequests);
            
            // Sort by created_at desc
            usort($allRequests, function($a, $b) {
                return strtotime($b->created_at) - strtotime($a->created_at);
            });

            // Manual pagination
            $page = $request->get('page', 1);
            $offset = ($page - 1) * $perPage;
            $paginatedRequests = array_slice($allRequests, $offset, $perPage);
            
            $totalRequests = count($allRequests);
            $totalPages = ceil($totalRequests / $perPage);

            // Status counts for test drive requests
            $testDriveStatusCounts = DB::table('request_test_drive_details')
                ->where('user_id', $user->id)
                ->select('status', DB::raw('count(*) as count'))
                ->groupBy('status')
                ->pluck('count', 'status')
                ->toArray();

            // Status counts for DOTM requests
            $dotmStatusCounts = DB::table('dotm_service_requests')
                ->where('user_id', $user->id)
                ->select('status', DB::raw('count(*) as count'))
                ->groupBy('status')
                ->pluck('count', 'status')
                ->toArray();

            return response()->json([
                'success' => true,
                'requests' => [
                    'data' => $paginatedRequests,
                    'current_page' => $page,
                    'per_page' => $perPage,
                    'total' => $totalRequests,
                    'last_page' => $totalPages,
                    'from' => $offset + 1,
                    'to' => min($offset + $perPage, $totalRequests)
                ],
                'status_counts' => [
                    'test_drive' => $testDriveStatusCounts,
                    'dotm_service' => $dotmStatusCounts
                ],
                'request_types' => [
                    'test_drive' => count($testDriveRequests),
                    'dotm_service' => count($dotmRequests)
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch requests',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function updateProfile(Request $request)
    {
        try {
            $user = auth()->user();

            $request->validate([
                'name' => 'sometimes|required|string|max:255',
                'username' => 'sometimes|required|string|max:255|unique:users,username,' . $user->id,
                'phone_number' => 'sometimes|nullable|string|max:20',
            ]);

            $updateData = $request->only(['name', 'username', 'phone_number']);
            
            if (!empty($updateData)) {
                $user->update($updateData);
                
                // Create notification for profile update
                $changedFields = array_keys($updateData);
                $this->createNotification(
                    $user->id,
                    'profile_updated',
                    'Profile Updated Successfully',
                    'Your profile has been updated. Changed fields: ' . implode(', ', $changedFields),
                    ['changed_fields' => $changedFields]
                );
            }

            return response()->json([
                'success' => true,
                'message' => 'Profile updated successfully',
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'username' => $user->username,
                    'phone_number' => $user->phone_number,
                ]
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update profile',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function sendPasswordChangeOtp(Request $request)
    {
        try {
            $user = auth()->user();
            
            $request->validate([
                'current_password' => 'required|string'
            ]);

            if (!Hash::check($request->current_password, $user->password)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Current password is incorrect'
                ], 400);
            }

            $otp = str_pad(random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
            $cacheKey = "password_change_otp:{$user->id}";
            
            Cache::put($cacheKey, [
                'otp' => $otp,
                'user_id' => $user->id,
                'expires_at' => now()->addMinutes(10)->timestamp
            ], 600); // 10 minutes

            try {
                Mail::to($user->email)->send(new OtpEmail($user, $otp, 'password_change'));
                
                return response()->json([
                    'success' => true,
                    'message' => 'OTP sent to your email successfully',
                    'expires_in' => 600 // seconds
                ]);
            } catch (\Exception $e) {
                Cache::forget($cacheKey);
                \Log::error('Failed to send password change OTP: ' . $e->getMessage());
                
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to send OTP email. Please try again.'
                ], 500);
            }

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to process request',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function changePassword(Request $request)
    {
        try {
            $user = auth()->user();

            $request->validate([
                'otp' => 'required|string|size:6',
                'new_password' => ['required', 'string', Password::min(8)->letters()->mixedCase()->numbers()->symbols()],
                'new_password_confirmation' => 'required|string|same:new_password'
            ]);

            $cacheKey = "password_change_otp:{$user->id}";
            $otpData = Cache::get($cacheKey);

            if (!$otpData || $otpData['otp'] !== $request->otp) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid or expired OTP'
                ], 400);
            }

            if (now()->timestamp > $otpData['expires_at']) {
                Cache::forget($cacheKey);
                return response()->json([
                    'success' => false,
                    'message' => 'OTP has expired'
                ], 400);
            }

            $user->update([
                'password' => Hash::make($request->new_password)
            ]);

            // Create notification for password change
            $this->createNotification(
                $user->id,
                'password_changed',
                'Password Changed Successfully',
                'Your password has been changed successfully. If you did not make this change, please contact support immediately.',
                ['changed_at' => now()->toISOString()]
            );

            Cache::forget($cacheKey);

            JWTAuth::invalidate(JWTAuth::getToken());

            return response()->json([
                'success' => true,
                'message' => 'Password changed successfully. Please login again.',
                'requires_login' => true
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to change password',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function getRequestDetail($requestId)
    {
        try {
            $user = auth()->user();

            $request = DB::table('request_test_drive_details')
                ->leftJoin('new_cars', 'request_test_drive_details.car_id', '=', 'new_cars.id')
                ->leftJoin('brands', 'new_cars.brand_id', '=', 'brands.id')
                ->leftJoin('images', function($join) {
                    $join->on('images.car_id', '=', 'new_cars.id')
                         ->where('images.is_primary', '=', true);
                })
                ->select([
                    'request_test_drive_details.*',
                    'new_cars.model as model_name',
                    'new_cars.slug as variant_name',
                    'brands.name as brand_name',
                    DB::raw("CONCAT('/storage/', images.url) as primary_image_url"),
                    'new_cars.car_type as fuel_type'
                ])
                ->where('request_test_drive_details.id', $requestId)
                ->where('request_test_drive_details.user_id', $user->id)
                ->first();

            // Debug: Log primary image check for this specific request
            if ($request) {
                \Log::info('UserProfileController::getRequestDetail - Request ID: ' . $requestId . ', Car ID: ' . $request->car_id);
                $primaryImage = DB::table('images')
                    ->where('car_id', $request->car_id)
                    ->where('is_primary', true)
                    ->first();
                \Log::info('UserProfileController::getRequestDetail - Primary image for car ' . $request->car_id . ':', $primaryImage ? $primaryImage : ['none found']);
            }

            if (!$request) {
                return response()->json([
                    'success' => false,
                    'message' => 'Request not found'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'request' => $request
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch request details',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function cancelRequest($requestId)
    {
        try {
            $user = auth()->user();

            $request = DB::table('request_test_drive_details')
                ->where('id', $requestId)
                ->where('user_id', $user->id)
                ->first();

            if (!$request) {
                return response()->json([
                    'success' => false,
                    'message' => 'Request not found'
                ], 404);
            }

            if ($request->status === 'cancelled') {
                return response()->json([
                    'success' => false,
                    'message' => 'Request is already cancelled'
                ], 400);
            }

            if (!in_array($request->status, ['pending', 'approved'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot cancel request with current status: ' . $request->status
                ], 400);
            }

            DB::table('request_test_drive_details')
                ->where('id', $requestId)
                ->where('user_id', $user->id)
                ->update([
                    'status' => 'cancelled',
                    'updated_at' => now()
                ]);

            return response()->json([
                'success' => true,
                'message' => 'Request cancelled successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to cancel request',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function getDashboardStats()
    {
        try {
            $user = auth()->user();

            // Test drive stats
            $testDriveStats = [
                'total_requests' => DB::table('request_test_drive_details')
                    ->where('user_id', $user->id)
                    ->count(),
                'pending_requests' => DB::table('request_test_drive_details')
                    ->where('user_id', $user->id)
                    ->where('status', 'pending')
                    ->count(),
                'approved_requests' => DB::table('request_test_drive_details')
                    ->where('user_id', $user->id)
                    ->where('status', 'approved')
                    ->count(),
                'completed_requests' => DB::table('request_test_drive_details')
                    ->where('user_id', $user->id)
                    ->where('status', 'complete')
                    ->count(),
            ];

            // DOTM service stats
            $dotmStats = [
                'total_requests' => DB::table('dotm_service_requests')
                    ->where('user_id', $user->id)
                    ->count(),
                'pending_requests' => DB::table('dotm_service_requests')
                    ->where('user_id', $user->id)
                    ->whereIn('status', ['submitted', 'under_review', 'documents_required'])
                    ->count(),
                'in_progress_requests' => DB::table('dotm_service_requests')
                    ->where('user_id', $user->id)
                    ->where('status', 'in_progress')
                    ->count(),
                'completed_requests' => DB::table('dotm_service_requests')
                    ->where('user_id', $user->id)
                    ->where('status', 'completed')
                    ->count(),
            ];

            // Combined stats
            $stats = [
                'total_requests' => $testDriveStats['total_requests'] + $dotmStats['total_requests'],
                'pending_requests' => $testDriveStats['pending_requests'] + $dotmStats['pending_requests'],
                'approved_requests' => $testDriveStats['approved_requests'] + $dotmStats['in_progress_requests'],
                'completed_requests' => $testDriveStats['completed_requests'] + $dotmStats['completed_requests'],
                'test_drive_requests' => $testDriveStats['total_requests'],
                'dotm_service_requests' => $dotmStats['total_requests'],
            ];

            // Recent test drive requests
            $recentTestDriveRequests = DB::table('request_test_drive_details')
                ->leftJoin('new_cars', 'request_test_drive_details.car_id', '=', 'new_cars.id')
                ->leftJoin('brands', 'new_cars.brand_id', '=', 'brands.id')
                ->select([
                    'request_test_drive_details.id',
                    'request_test_drive_details.status',
                    'request_test_drive_details.preferred_date as date',
                    'request_test_drive_details.created_at',
                    'new_cars.model as model_name',
                    'brands.name as brand_name',
                    DB::raw("'test_drive' as request_type"),
                    DB::raw("CONCAT(brands.name, ' ', new_cars.model) as title")
                ])
                ->where('request_test_drive_details.user_id', $user->id)
                ->orderBy('request_test_drive_details.created_at', 'desc')
                ->limit(3)
                ->get();

            // Recent DOTM service requests
            $recentDotmRequests = DB::table('dotm_service_requests')
                ->leftJoin('dotm_services', 'dotm_service_requests.service_id', '=', 'dotm_services.id')
                ->select([
                    'dotm_service_requests.id',
                    'dotm_service_requests.status',
                    'dotm_service_requests.estimated_completion_date as date',
                    'dotm_service_requests.created_at',
                    'dotm_service_requests.request_number',
                    'dotm_services.name as service_name',
                    DB::raw("'dotm_service' as request_type"),
                    'dotm_services.name as title'
                ])
                ->where('dotm_service_requests.user_id', $user->id)
                ->orderBy('dotm_service_requests.created_at', 'desc')
                ->limit(3)
                ->get();

            // Combine and sort recent requests
            $recentRequests = $recentTestDriveRequests->concat($recentDotmRequests)
                ->sortByDesc('created_at')
                ->take(5)
                ->values();

            return response()->json([
                'success' => true,
                'stats' => $stats,
                'recent_requests' => $recentRequests,
                'breakdown' => [
                    'test_drive' => $testDriveStats,
                    'dotm_service' => $dotmStats
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch dashboard stats',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function logout()
    {
        try {
            JWTAuth::invalidate(JWTAuth::getToken());
            
            return response()->json([
                'success' => true,
                'message' => 'Successfully logged out'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to logout',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // User Notifications System
    public function getNotifications()
    {
        try {
            // Support both JWT and session auth
            $user = auth('api')->user() ?? auth()->user();
            
            // Determine if user is admin or regular user
            $isAdmin = $this->isAdminUser($user);
            
            $query = DB::table('user_notifications')
                ->where('user_id', $user->id)
                ->orderBy('created_at', 'desc')
                ->limit(50);
                
            // Filter notifications based on user type
            if ($isAdmin) {
                // Admins see admin notifications (new requests, etc.)
                $query->whereRaw("JSON_EXTRACT(data, '$.is_admin_notification') = true OR JSON_EXTRACT(data, '$.is_admin_notification') IS NULL");
            } else {
                // Regular users see user notifications (status updates, profile changes)
                $query->whereRaw("JSON_EXTRACT(data, '$.is_admin_notification') = false OR JSON_EXTRACT(data, '$.is_admin_notification') IS NULL")
                      ->whereNotIn('type', ['new_request']); // Exclude admin-specific notification types
            }
            
            $notifications = $query->get()
                ->map(function ($notification) {
                    return [
                        'id' => $notification->id,
                        'type' => $notification->type,
                        'title' => $notification->title,
                        'message' => $notification->message,
                        'data' => json_decode($notification->data, true),
                        'is_read' => (bool) $notification->is_read,
                        'created_at' => $notification->created_at,
                        'created_ago' => $this->timeAgo($notification->created_at)
                    ];
                });

            return response()->json([
                'success' => true,
                'notifications' => $notifications
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch notifications',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function getUnreadNotificationCount()
    {
        try {
            // Support both JWT and session auth
            $user = auth('api')->user() ?? auth()->user();
            $isAdmin = $this->isAdminUser($user);
            
            $query = DB::table('user_notifications')
                ->where('user_id', $user->id)
                ->where('is_read', false);
                
            // Filter count based on user type
            if ($isAdmin) {
                // Admins see admin notifications (new requests, etc.)
                $query->whereRaw("JSON_EXTRACT(data, '$.is_admin_notification') = true OR JSON_EXTRACT(data, '$.is_admin_notification') IS NULL");
            } else {
                // Regular users see user notifications (status updates, profile changes)
                $query->whereRaw("JSON_EXTRACT(data, '$.is_admin_notification') = false OR JSON_EXTRACT(data, '$.is_admin_notification') IS NULL")
                      ->whereNotIn('type', ['new_request']); // Exclude admin-specific notification types
            }
            
            $count = $query->count();

            return response()->json([
                'success' => true,
                'count' => $count
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get notification count',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function markNotificationAsRead($id)
    {
        try {
            // Support both JWT and session auth
            $user = auth('api')->user() ?? auth()->user();
            
            DB::table('user_notifications')
                ->where('id', $id)
                ->where('user_id', $user->id)
                ->update([
                    'is_read' => true,
                    'read_at' => now()
                ]);

            return response()->json([
                'success' => true,
                'message' => 'Notification marked as read'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to mark notification as read',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function markAllNotificationsAsRead()
    {
        try {
            // Support both JWT and session auth
            $user = auth('api')->user() ?? auth()->user();
            
            DB::table('user_notifications')
                ->where('user_id', $user->id)
                ->where('is_read', false)
                ->update([
                    'is_read' => true,
                    'read_at' => now()
                ]);

            return response()->json([
                'success' => true,
                'message' => 'All notifications marked as read'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to mark all notifications as read',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // Helper method to create notifications
    private function createNotification($userId, $type, $title, $message, $data = null)
    {
        try {
            DB::table('user_notifications')->insert([
                'user_id' => $userId,
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'data' => $data ? json_encode($data) : null,
                'is_read' => false,
                'created_at' => now(),
                'updated_at' => now()
            ]);
        } catch (\Exception $e) {
            \Log::error('Failed to create user notification: ' . $e->getMessage());
        }
    }

    // Helper method to calculate time ago
    private function timeAgo($datetime)
    {
        $time = time() - strtotime($datetime);

        if ($time < 60) return 'just now';
        if ($time < 3600) return floor($time/60) . ' min ago';
        if ($time < 86400) return floor($time/3600) . ' hours ago';
        if ($time < 2592000) return floor($time/86400) . ' days ago';
        if ($time < 31104000) return floor($time/2592000) . ' months ago';
        return floor($time/31104000) . ' years ago';
    }
    
    // Helper method to determine if user is admin
    private function isAdminUser($user)
    {
        if (!$user) return false;
        
        // Check by name or email patterns
        $name = strtolower($user->name ?? '');
        $email = strtolower($user->email ?? '');
        
        return str_contains($name, 'admin') || 
               str_contains($email, 'admin') ||
               $user->id <= 2; // First few users are admins
    }
}