<?php

namespace App\Http\Controllers\API\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\ServiceRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ServiceRequestAdminController extends Controller
{
    public function getAllRequests(Request $request): JsonResponse
    {
        $query = ServiceRequest::with([
            'user:id,name,email',
            'vehicle',
            'maintenanceRequest',
            'partsAccessoriesRequest',
            'insuranceRequest',
            'otherServiceRequest',
            'vehicleFinanceRequest',
            'userProfiles'
        ]);

        if ($request->has('service_type') && $request->service_type !== 'all') {
            $query->where('service_type', $request->service_type);
        }

        if ($request->has('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->has('search') && !empty($request->search)) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('user', function ($uq) use ($search) {
                    $uq->where('name', 'like', "%{$search}%")
                       ->orWhere('email', 'like', "%{$search}%");
                })
                ->orWhereHas('vehicle', function ($vq) use ($search) {
                    $vq->where('brand', 'like', "%{$search}%")
                       ->orWhere('model', 'like', "%{$search}%");
                })
                ->orWhere('notes', 'like', "%{$search}%");
            });
        }

        if ($request->has('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->has('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $perPage = min($request->get('per_page', 15), 100);
        $requests = $query->latest()->paginate($perPage);

        $data = $requests->getCollection()->map(function ($req) {
            return $this->formatServiceRequest($req);
        });

        return response()->json([
            'data' => $data,
            'pagination' => [
                'current_page' => $requests->currentPage(),
                'last_page' => $requests->lastPage(),
                'per_page' => $requests->perPage(),
                'total' => $requests->total(),
                'from' => $requests->firstItem(),
                'to' => $requests->lastItem()
            ]
        ]);
    }

    public function getStats(): JsonResponse
    {
        $stats = [
            'total' => ServiceRequest::count(),
            'by_status' => ServiceRequest::select('status', DB::raw('count(*) as count'))
                ->groupBy('status')
                ->pluck('count', 'status'),
            'by_service_type' => ServiceRequest::select('service_type', DB::raw('count(*) as count'))
                ->groupBy('service_type')
                ->pluck('count', 'service_type'),
            'today' => ServiceRequest::whereDate('created_at', today())->count(),
            'this_week' => ServiceRequest::whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])->count(),
            'this_month' => ServiceRequest::whereMonth('created_at', now()->month)->count(),
            'pending' => ServiceRequest::whereIn('status', ['new', 'in_review'])->count()
        ];

        return response()->json(['data' => $stats]);
    }

    public function show($id): JsonResponse
    {
        $request = ServiceRequest::with([
            'user:id,name,email',
            'vehicle',
            'maintenanceRequest',
            'partsAccessoriesRequest',
            'insuranceRequest',
            'otherServiceRequest',
            'vehicleFinanceRequest',
            'userProfiles'
        ])->findOrFail($id);

        return response()->json(['data' => $this->formatServiceRequest($request)]);
    }

    public function updateStatus(Request $request, $id): JsonResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:new,in_review,approved,completed,rejected',
            'admin_notes' => 'nullable|string'
        ]);

        $serviceRequest = ServiceRequest::findOrFail($id);
        $serviceRequest->update($validated);

        return response()->json([
            'message' => 'Status updated successfully',
            'data' => $this->formatServiceRequest($serviceRequest->load([
                'user', 'vehicle', 'maintenanceRequest', 'partsAccessoriesRequest',
                'insuranceRequest', 'otherServiceRequest', 'vehicleFinanceRequest'
            ]))
        ]);
    }

    public function bulkUpdateStatus(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'request_ids' => 'required|array|min:1',
            'request_ids.*' => 'exists:service_requests,id',
            'status' => 'required|in:new,in_review,approved,completed,rejected'
        ]);

        $updated = ServiceRequest::whereIn('id', $validated['request_ids'])
            ->update(['status' => $validated['status']]);

        return response()->json([
            'message' => 'Bulk status update completed',
            'updated_count' => $updated
        ]);
    }

    public function delete($id): JsonResponse
    {
        $serviceRequest = ServiceRequest::findOrFail($id);
        $serviceRequest->delete();

        return response()->json(['message' => 'Service request deleted successfully']);
    }

    private function formatServiceRequest($request): array
    {
        $data = [
            'id' => $request->id,
            'service_type' => $request->service_type,
            'status' => $request->status,
            'preferred_contact' => $request->preferred_contact,
            'pickup_required' => $request->pickup_required,
            'delivery_method' => $request->delivery_method,
            'notes' => $request->notes,
            'created_at' => $request->created_at->toDateTimeString(),
            'updated_at' => $request->updated_at->toDateTimeString(),
            'user' => $request->user ? [
                'id' => $request->user->id,
                'name' => $request->user->name,
                'email' => $request->user->email
            ] : null,
            'contact_details' => $request->userProfiles->last() ? [
                'full_name' => $request->userProfiles->last()->full_name,
                'phone' => $request->userProfiles->last()->phone,
                'email' => $request->userProfiles->last()->email,
                'address' => $request->userProfiles->last()->address
            ] : null,
            'vehicle' => $request->vehicle ? [
                'id' => $request->vehicle->id,
                'brand' => $request->vehicle->brand,
                'model' => $request->vehicle->model,
                'variant' => $request->vehicle->variant,
                'year' => $request->vehicle->year,
                'fuel_type' => $request->vehicle->fuel_type,
                'plate_number' => $request->vehicle->plate_number,
                'is_major_accident' => $request->vehicle->is_major_accident,
                'accident_doc' => $request->vehicle->accident_doc ? asset('storage/' . $request->vehicle->accident_doc) : null
            ] : null
        ];

        switch ($request->service_type) {
            case 'maintenance':
                $data['maintenance_details'] = $request->maintenanceRequest ? [
                    'workshop_type' => $request->maintenanceRequest->workshop_type,
                    'service_category' => $request->maintenanceRequest->service_category,
                    'address' => $request->maintenanceRequest->address,
                    'need_pickup_drop' => $request->maintenanceRequest->need_pickup_drop,
                    'agreement_signed' => $request->maintenanceRequest->agreement_signed
                ] : null;
                break;

            case 'parts':
                $data['parts_details'] = $request->partsAccessoriesRequest ? [
                    'request_for' => $request->partsAccessoriesRequest->request_for,
                    'item_type' => $request->partsAccessoriesRequest->item_type,
                    'item_name' => $request->partsAccessoriesRequest->item_name,
                    'part_code' => $request->partsAccessoriesRequest->part_code,
                    'quantity' => $request->partsAccessoriesRequest->quantity,
                    'installation_required' => $request->partsAccessoriesRequest->installation_required,
                    'delivery_method' => $request->partsAccessoriesRequest->delivery_method,
                    'vehicle_photo' => $request->partsAccessoriesRequest->vehicle_photo ? 
                        asset('storage/' . $request->partsAccessoriesRequest->vehicle_photo) : null,
                    'vehicle_brand' => $request->partsAccessoriesRequest->vehicle_brand,
                    'vehicle_model' => $request->partsAccessoriesRequest->vehicle_model,
                    'vehicle_variant' => $request->partsAccessoriesRequest->vehicle_variant,
                    'manufacture_year' => $request->partsAccessoriesRequest->manufacture_year,
                    'fuel_type' => $request->partsAccessoriesRequest->fuel_type
                ] : null;
                break;

            case 'insurance':
                $data['insurance_details'] = $request->insuranceRequest ? [
                    'insurance_type' => $request->insuranceRequest->insurance_type,
                    'vehicle_type' => $request->insuranceRequest->vehicle_type,
                    'vehicle_brand' => $request->insuranceRequest->vehicle_brand,
                    'vehicle_model' => $request->insuranceRequest->vehicle_model,
                    'model_year' => $request->insuranceRequest->model_year,
                    'registration_number' => $request->insuranceRequest->registration_number,
                    'vehicle_condition' => $request->insuranceRequest->vehicle_condition,
                    'current_provider' => $request->insuranceRequest->current_provider,
                    'policy_expiry' => $request->insuranceRequest->policy_expiry?->format('Y-m-d'),
                    'compare_quotes' => $request->insuranceRequest->compare_quotes,
                    'preferred_start' => $request->insuranceRequest->preferred_start?->format('Y-m-d'),
                    'documents' => $request->insuranceRequest->documents ? 
                        array_map(fn($doc) => asset('storage/' . $doc), $request->insuranceRequest->documents) : []
                ] : null;
                break;

            case 'other':
                $data['other_service_details'] = $request->otherServiceRequest ? [
                    'service_category' => $request->otherServiceRequest->service_category,
                    'custom_service_name' => $request->otherServiceRequest->custom_service_name,
                    'vehicle_type' => $request->otherServiceRequest->vehicle_type,
                    'vehicle_brand' => $request->otherServiceRequest->vehicle_brand,
                    'vehicle_model' => $request->otherServiceRequest->vehicle_model,
                    'manufacture_year' => $request->otherServiceRequest->manufacture_year,
                    'fuel_type' => $request->otherServiceRequest->fuel_type,
                    'registration_number' => $request->otherServiceRequest->registration_number,
                    'alternative_number' => $request->otherServiceRequest->alternative_number,
                    'province' => $request->otherServiceRequest->province,
                    'need_appointment' => $request->otherServiceRequest->need_appointment,
                    'pickup_required' => $request->otherServiceRequest->pickup_required
                ] : null;
                break;

            case 'finance':
                $data['finance_details'] = $request->vehicleFinanceRequest ? [
                    'finance_type' => $request->vehicleFinanceRequest->finance_type,
                    'employment_type' => $request->vehicleFinanceRequest->employment_type,
                    'monthly_income' => $request->vehicleFinanceRequest->monthly_income,
                    'vehicle_type' => $request->vehicleFinanceRequest->vehicle_type,
                    'vehicle_brand' => $request->vehicleFinanceRequest->vehicle_brand,
                    'vehicle_model' => $request->vehicleFinanceRequest->vehicle_model,
                    'model_year' => $request->vehicleFinanceRequest->model_year,
                    'on_road_price' => $request->vehicleFinanceRequest->on_road_price,
                    'down_payment' => $request->vehicleFinanceRequest->down_payment,
                    'loan_provider' => $request->vehicleFinanceRequest->loan_provider,
                    'desired_loan_amount' => $request->vehicleFinanceRequest->desired_loan_amount,
                    'preferred_tenure' => $request->vehicleFinanceRequest->preferred_tenure,
                    'interest_type' => $request->vehicleFinanceRequest->interest_type,
                    'need_insurance_bundle' => $request->vehicleFinanceRequest->need_insurance_bundle,
                    'documents' => $request->vehicleFinanceRequest->documents ? 
                        array_map(fn($doc) => asset('storage/' . $doc), $request->vehicleFinanceRequest->documents) : []
                ] : null;
                break;
        }

        return $data;
    }
}
