<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\PartsAccessoriesRequestRequest;
use App\Models\PartsAccessoriesRequest;
use App\Models\ServiceRequest;
use App\Models\UserNotification;
use App\Models\UserProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class PartsAccessoriesRequestController extends Controller
{
    public function store(PartsAccessoriesRequestRequest $request): JsonResponse
    {
        try {
            DB::beginTransaction();

            UserProfile::create([
                'user_id' => auth('api')->id(),
                'full_name' => $request->full_name,
                'phone' => $request->phone,
                'email' => $request->email,
                'address' => $request->address,
                'profile_label' => 'Parts Request'
            ]);

            $serviceRequest = ServiceRequest::create([
                'user_id' => auth('api')->id(),
                'vehicle_id' => null,
                'service_type' => 'parts',
                'status' => 'new',
                'preferred_contact' => $request->preferred_contact ?? 'phone',
                'delivery_method' => $request->delivery_method,
                'notes' => $request->notes
            ]);

            $vehiclePhoto = null;
            if ($request->hasFile('vehicle_photo')) {
                $vehiclePhoto = $request->file('vehicle_photo')->store('parts_requests', 'public');
            }

            PartsAccessoriesRequest::create([
                'service_request_id' => $serviceRequest->id,
                'request_for' => $request->request_for,
                'item_type' => $request->item_type,
                'item_name' => $request->item_name,
                'part_code' => $request->part_code,
                'quantity' => $request->quantity,
                'installation_required' => filter_var($request->installation_required, FILTER_VALIDATE_BOOLEAN),
                'delivery_method' => $request->delivery_method,
                'vehicle_photo' => $vehiclePhoto
            ]);

            // Create notification
            UserNotification::create([
                'user_id' => auth('api')->id(),
                'type' => 'service_request_submitted',
                'title' => 'Parts Request Submitted',
                'message' => 'Your parts & accessories request has been submitted successfully. We will contact you soon.',
                'data' => [
                    'service_type' => 'parts',
                    'request_id' => $serviceRequest->id,
                    'item_type' => $request->item_type,
                ]
            ]);

            DB::commit();

            return response()->json([
                'message' => 'Parts request submitted successfully',
                'data' => $serviceRequest->load('partsAccessoriesRequest', 'vehicle')
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed to submit request', 'error' => $e->getMessage()], 500);
        }
    }

    public function index(): JsonResponse
    {
        $user = auth('api')->user();
        $query = ServiceRequest::with(['partsAccessoriesRequest', 'vehicle', 'user'])
            ->where('service_type', 'parts');

        if (!$user->is_admin) {
            $query->where('user_id', $user->id);
        }

        return response()->json(['data' => $query->latest()->get()]);
    }

    public function show($id): JsonResponse
    {
        $user = auth('api')->user();
        $serviceRequest = ServiceRequest::with(['partsAccessoriesRequest', 'vehicle', 'user'])
            ->where('service_type', 'parts')
            ->findOrFail($id);

        if (!$user->is_admin && $serviceRequest->user_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json(['data' => $serviceRequest]);
    }
}
