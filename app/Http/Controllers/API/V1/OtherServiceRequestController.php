<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\OtherServiceRequestRequest;
use App\Models\OtherServiceRequest;
use App\Models\ServiceRequest;
use App\Models\UserNotification;
use App\Models\UserProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class OtherServiceRequestController extends Controller
{
    public function store(OtherServiceRequestRequest $request): JsonResponse
    {
        try {
            DB::beginTransaction();

            UserProfile::create([
                'user_id' => auth('api')->id(),
                'full_name' => $request->full_name,
                'phone' => $request->phone,
                'email' => $request->email,
                'address' => $request->address . ($request->alternative_number ? ' | Alt: ' . $request->alternative_number : ''),
                'profile_label' => 'Other Service Request'
            ]);

            $serviceRequest = ServiceRequest::create([
                'user_id' => auth('api')->id(),
                'vehicle_id' => null,
                'service_type' => 'other',
                'status' => 'new',
                'preferred_contact' => $request->preferred_contact,
                'pickup_required' => $request->pickup_required ?? false,
                'notes' => $request->notes
            ]);

            OtherServiceRequest::create([
                'service_request_id' => $serviceRequest->id,
                'service_category' => $request->service_category,
                'custom_service_name' => $request->custom_service_name,
                'vehicle_type' => $request->vehicle_type,
                'vehicle_brand' => $request->vehicle_brand,
                'vehicle_model' => $request->vehicle_model,
                'manufacture_year' => $request->manufacture_year,
                'fuel_type' => $request->fuel_type,
                'registration_number' => $request->registration_number,
                'alternative_number' => $request->alternative_number,
                'province' => $request->province,
                'need_appointment' => $request->need_appointment ?? false,
                'pickup_required' => $request->pickup_required ?? false
            ]);

            // Create notification
            UserNotification::create([
                'user_id' => auth('api')->id(),
                'type' => 'service_request_submitted',
                'title' => 'Service Request Submitted',
                'message' => 'Your service request has been submitted successfully. We will contact you soon.',
                'data' => [
                    'service_type' => 'other',
                    'request_id' => $serviceRequest->id,
                    'service_category' => $request->service_category,
                ]
            ]);

            DB::commit();

            return response()->json([
                'message' => 'Service request submitted successfully',
                'data' => $serviceRequest->load('otherServiceRequest', 'vehicle')
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed to submit request', 'error' => $e->getMessage()], 500);
        }
    }

    public function index(): JsonResponse
    {
        $user = auth('api')->user();
        $query = ServiceRequest::with(['otherServiceRequest', 'vehicle', 'user'])
            ->where('service_type', 'other');

        if (!$user->is_admin) {
            $query->where('user_id', $user->id);
        }

        return response()->json(['data' => $query->latest()->get()]);
    }

    public function show($id): JsonResponse
    {
        $user = auth('api')->user();
        $serviceRequest = ServiceRequest::with(['otherServiceRequest', 'vehicle', 'user'])
            ->where('service_type', 'other')
            ->findOrFail($id);

        if (!$user->is_admin && $serviceRequest->user_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json(['data' => $serviceRequest]);
    }
}
