<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\RequestTestDriveDetails;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class UserTestDriveRequest extends Controller
{
    public function store(Request $request)
    {
        $userId = Auth::id();
        \Log::info($request->all());

        $request->validate([
            'car_id' => 'required|exists:new_cars,id',
            'full_name' => 'required|string|max:191',
            'email' => 'required|email',
            'phone' => 'required|string|max:30',
            'preferred_date' => 'nullable|date',
            'address' => 'nullable|string|max:500',
            'requestType' => 'required|string|in:test-drive,request-car-info|max:50',
            'message' => 'nullable|string|max:1000',
        ]);

        $requestType = $request->requestType;

        // --- Test Drive Request Logic ---
        if ($requestType === 'test-drive') {
            $alreadyActive = RequestTestDriveDetails::where('user_id', $userId)
                ->where('car_id', $request->car_id)
                ->where('requestType', 'test-drive')
                ->whereIn('status', RequestTestDriveDetails::$activeStatuses)
                ->exists();

            if ($alreadyActive) {
                return response()->json([
                    'message' => 'You already have an active test drive request for this car.'
                ], 422);
            }
        }

        // --- Request Car Info Logic ---
        if ($requestType === 'request-car-info') {
            $activeInfoRequests = RequestTestDriveDetails::where('user_id', $userId)
                ->where('requestType', 'request-car-info')
                ->whereIn('status', RequestTestDriveDetails::$activeStatuses)
                ->count();

            if ($activeInfoRequests >= 3) {
                return response()->json([
                    'message' => 'You cannot have more than 3 active info requests at a time.'
                ], 422);
            }
        }

        // --- Create the Request ---
        $testDrive = RequestTestDriveDetails::create([
            'user_id' => $userId,
            'car_id' => $request->car_id,
            'full_name' => $request->full_name,
            'email' => $request->email,
            'phone' => $request->phone,
            'preferred_date' => $request->preferred_date,
            'address' => $request->address,
            'message' => $request->message,
            'requestType' => $request->requestType,
            'status' => RequestTestDriveDetails::STATUS_PENDING,
        ]);

        // Get car details for notification
        $car = DB::table('new_cars')
            ->leftJoin('brands', 'new_cars.brand_id', '=', 'brands.id')
            ->select('new_cars.model', 'brands.name as brand_name')
            ->where('new_cars.id', $request->car_id)
            ->first();

        $carName = $car ? "{$car->brand_name} {$car->model}" : "Unknown Car";
        
        // Create admin notifications
        $this->createAdminNotifications(
            'new_request',
            'New ' . ucfirst(str_replace('-', ' ', $requestType)) . ' Request',
            "New {$requestType} request from {$request->full_name} for {$carName}",
            [
                'request_id' => $testDrive->id,
                'request_type' => $requestType,
                'car_name' => $carName,
                'user_name' => $request->full_name
            ]
        );

        return response()->json([
            'message' => 'Request submitted successfully!',
            'data' => $testDrive
        ], 201);
    }

    // For user: list own requests
    public function index()
    {
        $requests = RequestTestDriveDetails::with('car')
            ->where('user_id', Auth::id())
            ->latest()
            ->get();

        return response()->json(['data' => $requests]);
    }

    // For admin: list all requests
    public function adminIndex(Request $request)
    {
        $query = RequestTestDriveDetails::with(['user', 'car']);

        // Filter by requestType if provided
        if ($request->has('requestType')) {
            $query->where('requestType', $request->requestType);
        }

        // Optional: per_page query param for page size (default 10)
        $perPage = $request->input('per_page', 10);

        $requests = $query->latest()->paginate($perPage);

        return response()->json($requests);
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:pending,approved,rejected,complete,cancelled',
            'preferred_date' => 'sometimes|date',
        ]);

        $testDrive = RequestTestDriveDetails::findOrFail($id);
        $oldStatus = $testDrive->status;

        $testDrive->status = $request->status;

        if ($request->filled('preferred_date')) {
            $testDrive->preferred_date = $request->preferred_date;
        }

        $testDrive->save();

        // Get car details for notification
        $car = DB::table('new_cars')
            ->leftJoin('brands', 'new_cars.brand_id', '=', 'brands.id')
            ->select('new_cars.model', 'brands.name as brand_name')
            ->where('new_cars.id', $testDrive->car_id)
            ->first();

        $carName = $car ? "{$car->brand_name} {$car->model}" : "Unknown Car";
        
        // Create user notification if status changed
        if ($oldStatus !== $request->status) {
            $this->createUserNotification(
                $testDrive->user_id,
                'request_' . $request->status,
                'Request Status Updated',
                "Your {$testDrive->requestType} request for {$carName} has been {$request->status}.",
                [
                    'request_id' => $testDrive->id,
                    'old_status' => $oldStatus,
                    'new_status' => $request->status,
                    'car_name' => $carName
                ]
            );
        }

        return response()->json([
            'message' => 'Test drive details updated successfully.',
            'data' => $testDrive
        ]);
    }

    // Helper method to create admin notifications
    private function createAdminNotifications($type, $title, $message, $data = null)
    {
        try {
            // Get admin users by finding users with 'admin' in their name or email
            $adminUsers = User::where(function($query) {
                $query->whereRaw("LOWER(name) LIKE '%admin%'")
                      ->orWhereRaw("LOWER(email) LIKE '%admin%'")
                      ->orWhere('id', '<=', 2); // Include first few users as admins
            })->get();

            foreach ($adminUsers as $admin) {
                // Mark data as admin notification
                $adminData = $data ? $data : [];
                $adminData['is_admin_notification'] = true;
                $adminData['notification_target'] = 'admin';
                
                DB::table('user_notifications')->insert([
                    'user_id' => $admin->id,
                    'type' => $type,
                    'title' => $title,
                    'message' => $message,
                    'data' => json_encode($adminData),
                    'is_read' => false,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            }
            
            \Log::info('Created admin notifications for ' . $adminUsers->count() . ' admin users');
        } catch (\Exception $e) {
            \Log::error('Failed to create admin notification: ' . $e->getMessage());
        }
    }

    // Helper method to create user notifications
    private function createUserNotification($userId, $type, $title, $message, $data = null)
    {
        try {
            // Mark data as user notification
            $userData = $data ? $data : [];
            $userData['is_admin_notification'] = false;
            $userData['notification_target'] = 'user';
            
            DB::table('user_notifications')->insert([
                'user_id' => $userId,
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'data' => json_encode($userData),
                'is_read' => false,
                'created_at' => now(),
                'updated_at' => now()
            ]);
        } catch (\Exception $e) {
            \Log::error('Failed to create user notification: ' . $e->getMessage());
        }
    }
}

