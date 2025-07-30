<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\RequestTestDriveDetails;
use Illuminate\Support\Facades\Auth;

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

        $testDrive->status = $request->status;

        if ($request->filled('preferred_date')) {
            $testDrive->preferred_date = $request->preferred_date;
        }

        $testDrive->save();

        return response()->json([
            'message' => 'Test drive details updated successfully.',
            'data' => $testDrive
        ]);
    }
}

