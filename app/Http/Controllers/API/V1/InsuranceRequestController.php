<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\InsuranceRequestRequest;
use App\Models\InsuranceRequest;
use App\Models\ServiceRequest;
use App\Models\UserNotification;
use App\Models\UserProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class InsuranceRequestController extends Controller
{
    public function store(InsuranceRequestRequest $request): JsonResponse
    {
        try {
            DB::beginTransaction();

            UserProfile::create([
                'user_id' => auth('api')->id(),
                'full_name' => $request->full_name,
                'phone' => $request->phone,
                'email' => $request->email,
                'address' => $request->address,
                'profile_label' => 'Insurance Request'
            ]);

            $serviceRequest = ServiceRequest::create([
                'user_id' => auth('api')->id(),
                'vehicle_id' => $request->vehicle_id,
                'service_type' => 'insurance',
                'status' => 'new',
                'preferred_contact' => $request->preferred_contact,
                'notes' => $request->notes
            ]);

            $documents = [];
            if ($request->hasFile('documents')) {
                foreach ($request->file('documents') as $doc) {
                    $documents[] = $doc->store('insurance_documents', 'public');
                }
            }

            InsuranceRequest::create([
                'service_request_id' => $serviceRequest->id,
                'insurance_type' => $request->insurance_type,
                'vehicle_type' => $request->vehicle_type,
                'vehicle_brand' => $request->vehicle_brand,
                'vehicle_model' => $request->vehicle_model,
                'model_year' => $request->model_year,
                'registration_number' => $request->registration_number,
                'vehicle_condition' => $request->vehicle_condition,
                'current_provider' => $request->current_provider,
                'policy_expiry' => $request->policy_expiry,
                'compare_quotes' => filter_var($request->compare_quotes, FILTER_VALIDATE_BOOLEAN),
                'preferred_start' => $request->preferred_start,
                'documents' => $documents
            ]);

            // Create notification
            UserNotification::create([
                'user_id' => auth('api')->id(),
                'type' => 'service_request_submitted',
                'title' => 'Insurance Request Submitted',
                'message' => 'Your insurance request has been submitted successfully. We will contact you soon with quotes.',
                'data' => [
                    'service_type' => 'insurance',
                    'request_id' => $serviceRequest->id,
                    'insurance_type' => $request->insurance_type,
                ]
            ]);

            DB::commit();

            return response()->json([
                'message' => 'Insurance request submitted successfully',
                'data' => $serviceRequest->load('insuranceRequest', 'vehicle')
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed to submit request', 'error' => $e->getMessage()], 500);
        }
    }

    public function index(): JsonResponse
    {
        $user = auth('api')->user();
        $query = ServiceRequest::with(['insuranceRequest', 'vehicle', 'user'])
            ->where('service_type', 'insurance');

        if (!$user->is_admin) {
            $query->where('user_id', $user->id);
        }

        return response()->json(['data' => $query->latest()->get()]);
    }

    public function show($id): JsonResponse
    {
        $user = auth('api')->user();
        $serviceRequest = ServiceRequest::with(['insuranceRequest', 'vehicle', 'user'])
            ->where('service_type', 'insurance')
            ->findOrFail($id);

        if (!$user->is_admin && $serviceRequest->user_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json(['data' => $serviceRequest]);
    }
}
