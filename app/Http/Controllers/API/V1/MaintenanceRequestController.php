<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\MaintenanceRequestRequest;
use App\Models\MaintenanceRequest;
use App\Models\ServiceRequest;
use App\Models\UserNotification;
use App\Models\UserProfile;
use App\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class MaintenanceRequestController extends Controller
{
    public function store(MaintenanceRequestRequest $request): JsonResponse
    {
        try {
            DB::beginTransaction();

            UserProfile::create([
                'user_id' => auth('api')->id(),
                'full_name' => $request->full_name,
                'phone' => $request->phone,
                'email' => $request->email,
                'address' => $request->address . ($request->alternative_number ? ' | Alt: ' . $request->alternative_number : ''),
                'profile_label' => 'Maintenance Request'
            ]);

            // Create or use existing vehicle
            $vehicleData = [
                'user_id' => auth('api')->id(),
                'brand' => $request->brand,
                'model' => $request->model,
                'year' => $request->year,
                'fuel_type' => $request->fuel_type,
                'is_major_accident' => $request->is_major_accident ?? false
            ];

            if ($request->hasFile('accident_doc')) {
                $vehicleData['accident_doc'] = $request->file('accident_doc')->store('accident_docs', 'public');
            }

            $vehicle = Vehicle::create($vehicleData);

            $serviceRequest = ServiceRequest::create([
                'user_id' => auth('api')->id(),
                'vehicle_id' => $vehicle->id,
                'service_type' => 'maintenance',
                'status' => 'new',
                'preferred_contact' => $request->preferred_contact,
                'pickup_required' => $request->need_pickup_drop ?? false,
                'notes' => $request->notes
            ]);

            MaintenanceRequest::create([
                'service_request_id' => $serviceRequest->id,
                'workshop_type' => $request->workshop_type,
                'service_category' => $request->service_category,
                'address' => $request->address,
                'need_pickup_drop' => $request->need_pickup_drop ?? false,
                'agreement_signed' => $request->agreement_signed
            ]);

            // Create notification
            UserNotification::create([
                'user_id' => auth('api')->id(),
                'type' => 'service_request_submitted',
                'title' => 'Maintenance Request Submitted',
                'message' => 'Your maintenance request has been submitted successfully. We will contact you soon.',
                'data' => [
                    'service_type' => 'maintenance',
                    'request_id' => $serviceRequest->id,
                    'workshop_type' => $request->workshop_type,
                ]
            ]);

            DB::commit();

            return response()->json([
                'message' => 'Maintenance request submitted successfully',
                'data' => $serviceRequest->load('maintenanceRequest', 'vehicle')
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed to submit request', 'error' => $e->getMessage()], 500);
        }
    }

    public function index(): JsonResponse
    {
        $user = auth('api')->user();
        $query = ServiceRequest::with(['maintenanceRequest', 'vehicle', 'user'])
            ->where('service_type', 'maintenance');

        if (!$user->is_admin) {
            $query->where('user_id', $user->id);
        }

        return response()->json(['data' => $query->latest()->get()]);
    }

    public function show($id): JsonResponse
    {
        $user = auth('api')->user();
        $serviceRequest = ServiceRequest::with(['maintenanceRequest', 'vehicle', 'user'])
            ->where('service_type', 'maintenance')
            ->findOrFail($id);

        if (!$user->is_admin && $serviceRequest->user_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json(['data' => $serviceRequest]);
    }

    public function getRelatedBlogs(): JsonResponse
    {
        $blogs = \App\Models\Blog::with(['categories:id,name,slug,color', 'user:id,name'])
            ->where('status', 'published')
            ->whereHas('categories', function ($q) {
                $q->where('slug', 'maintenance-and-repairs');
            })
            ->orderBy('created_at', 'desc')
            ->limit(4)
            ->get()
            ->map(function ($blog) {
                return [
                    'id' => $blog->id,
                    'title' => $blog->title,
                    'slug' => $blog->slug,
                    'excerpt' => $blog->excerpt,
                    'cover_image' => $blog->cover_image ? asset('storage/' . $blog->cover_image) : null,
                    'reading_time' => $blog->reading_time ?? 1,
                    'author_name' => $blog->author_name ?? $blog->user?->name,
                    'created_at' => $blog->created_at->toDateTimeString(),
                    'categories' => $blog->categories->map(fn($cat) => [
                        'id' => $cat->id,
                        'name' => $cat->name,
                        'slug' => $cat->slug,
                        'color' => $cat->color
                    ])
                ];
            });

        return response()->json(['data' => $blogs]);
    }
}
