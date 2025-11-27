<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\VehicleFinanceRequestRequest;
use App\Models\VehicleFinanceRequest;
use App\Models\ServiceRequest;
use App\Models\UserNotification;
use App\Models\UserProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class VehicleFinanceRequestController extends Controller
{
    public function store(VehicleFinanceRequestRequest $request): JsonResponse
    {
        try {
            DB::beginTransaction();

            UserProfile::create([
                'user_id' => auth('api')->id(),
                'full_name' => $request->full_name,
                'phone' => $request->phone,
                'email' => $request->email,
                'address' => $request->address,
                'profile_label' => 'Finance Request'
            ]);

            $serviceRequest = ServiceRequest::create([
                'user_id' => auth('api')->id(),
                'vehicle_id' => null,
                'service_type' => 'finance',
                'status' => 'new',
                'preferred_contact' => $request->preferred_contact ?? 'phone',
                'notes' => $request->notes
            ]);

            $documents = [];
            if ($request->hasFile('documents')) {
                foreach ($request->file('documents') as $doc) {
                    $documents[] = $doc->store('finance_documents', 'public');
                }
            }

            VehicleFinanceRequest::create([
                'service_request_id' => $serviceRequest->id,
                'finance_type' => $request->finance_type,
                'employment_type' => $request->employment_type,
                'monthly_income' => $request->monthly_income,
                'vehicle_type' => $request->vehicle_type,
                'vehicle_brand' => $request->vehicle_brand,
                'vehicle_model' => $request->vehicle_model,
                'model_year' => $request->model_year,
                'on_road_price' => $request->on_road_price,
                'down_payment' => $request->down_payment,
                'loan_provider' => $request->loan_provider,
                'desired_loan_amount' => $request->desired_loan_amount,
                'preferred_tenure' => $request->preferred_tenure,
                'interest_type' => $request->interest_type,
                'need_insurance_bundle' => filter_var($request->need_insurance_bundle, FILTER_VALIDATE_BOOLEAN),
                'documents' => $documents
            ]);

            // Create notification
            UserNotification::create([
                'user_id' => auth('api')->id(),
                'type' => 'service_request_submitted',
                'title' => 'Finance Request Submitted',
                'message' => 'Your vehicle finance request has been submitted successfully. Our team will review and contact you soon.',
                'data' => [
                    'service_type' => 'finance',
                    'request_id' => $serviceRequest->id,
                    'finance_type' => $request->finance_type,
                    'loan_amount' => $request->desired_loan_amount,
                ]
            ]);

            DB::commit();

            return response()->json([
                'message' => 'Finance request submitted successfully',
                'data' => $serviceRequest->load('vehicleFinanceRequest')
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed to submit request', 'error' => $e->getMessage()], 500);
        }
    }

    public function index(): JsonResponse
    {
        $user = auth('api')->user();
        $query = ServiceRequest::with(['vehicleFinanceRequest', 'user'])
            ->where('service_type', 'finance');

        if (!$user->is_admin) {
            $query->where('user_id', $user->id);
        }

        return response()->json(['data' => $query->latest()->get()]);
    }

    public function show($id): JsonResponse
    {
        $user = auth('api')->user();
        $serviceRequest = ServiceRequest::with(['vehicleFinanceRequest', 'user'])
            ->where('service_type', 'finance')
            ->findOrFail($id);

        if (!$user->is_admin && $serviceRequest->user_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json(['data' => $serviceRequest]);
    }
}
