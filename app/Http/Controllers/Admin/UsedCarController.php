<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\UsedCars;
use App\Models\Brand;
use App\Models\BodyType;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class UsedCarController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = UsedCars::with(['bodyType', 'brandRelation', 'primaryImage']);

        // Apply filters
        if ($request->has('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->has('brand_id') && $request->brand_id) {
            $query->where('brand_id', $request->brand_id);
        }

        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('brand', 'LIKE', "%{$search}%")
                  ->orWhere('model', 'LIKE', "%{$search}%")
                  ->orWhere('registration_number', 'LIKE', "%{$search}%");
            });
        }

        // Sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        // Pagination
        $perPage = min($request->get('per_page', 15), 100);
        $cars = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $cars->items(),
            'pagination' => [
                'current_page' => $cars->currentPage(),
                'last_page' => $cars->lastPage(),
                'per_page' => $cars->perPage(),
                'total' => $cars->total(),
            ]
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'brand_id' => 'required|exists:brands,id',
            'model' => 'required|string|max:255',
            'variant' => 'nullable|string|max:255',
            'manufacture_year' => 'required|integer|min:1990|max:' . (date('Y') + 1),
            'registration_year' => 'required|integer|min:1990|max:' . date('Y'),
            'registration_province' => 'required|string|max:255',
            'registration_number' => 'required|string|max:255|unique:used_cars,registration_number',
            'color' => 'required|string|max:255',
            'body_type_id' => 'required|exists:body_types,id',
            'powertrain' => 'nullable|in:FWD,RWD,AWD,4WD',
            'transmission' => 'nullable|in:Manual,Automatic,CVT,Semi-Automatic',
            'fuel_type' => 'nullable|in:Petrol,Diesel,Electric,Hybrid,CNG,LPG',
            'odometer_reading' => 'required|integer|min:0',
            'number_of_owners' => 'required|integer|min:1|max:10',
            'asking_price' => 'required|numeric|min:0',
            'seller_type' => 'required|in:Individual,Dealer,Showroom',
            'location_details' => 'required|string',
            'contact_person' => 'required|string|max:255',
            'contact_phone' => 'required|string|max:20',
            'contact_email' => 'nullable|email|max:255',
            'description' => 'nullable|string',
            'photos.*' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $data = $request->except(['photos']);
        
        // Get brand name for slug generation
        $brand = Brand::find($request->brand_id);
        $data['brand'] = $brand->name;

        // Generate unique slug
        $baseSlug = Str::slug($brand->name . ' ' . $request->model . ' ' . $request->variant);
        $slug = $baseSlug;
        $counter = 1;
        while (UsedCars::where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }
        $data['slug'] = $slug;

        // Process JSON fields
        $jsonFields = [
            'service_history', 'accident_history', 'finance_partners',
            'ac_features', 'infotainment_features', 'steering_features',
            'safety_features', 'comfort_convenience_features', 'documents'
        ];

        foreach ($jsonFields as $field) {
            if ($request->has($field)) {
                $fieldData = $request->input($field);
                if (is_string($fieldData)) {
                    $fieldData = json_decode($fieldData, true);
                }
                $data[$field] = $fieldData;
            }
        }

        // Handle photo uploads
        if ($request->hasFile('photos')) {
            $photos = [];
            foreach ($request->file('photos') as $photo) {
                $path = $photo->store('used-cars', 'public');
                $photos[] = $path;
            }
            $data['photos'] = $photos;
        }

        $car = UsedCars::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Used car created successfully',
            'data' => $car->load(['bodyType', 'brandRelation'])
        ], 201);
    }

    public function show($id): JsonResponse
    {
        $car = UsedCars::with(['bodyType', 'brandRelation', 'images'])
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $car
        ]);
    }

    public function update(Request $request, $id): JsonResponse
    {
        $car = UsedCars::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'brand_id' => 'required|exists:brands,id',
            'model' => 'required|string|max:255',
            'variant' => 'nullable|string|max:255',
            'manufacture_year' => 'required|integer|min:1990|max:' . (date('Y') + 1),
            'registration_year' => 'required|integer|min:1990|max:' . date('Y'),
            'registration_province' => 'required|string|max:255',
            'registration_number' => 'required|string|max:255|unique:used_cars,registration_number,' . $id,
            'color' => 'required|string|max:255',
            'body_type_id' => 'required|exists:body_types,id',
            'powertrain' => 'nullable|in:FWD,RWD,AWD,4WD',
            'transmission' => 'nullable|in:Manual,Automatic,CVT,Semi-Automatic',
            'fuel_type' => 'nullable|in:Petrol,Diesel,Electric,Hybrid,CNG,LPG',
            'odometer_reading' => 'required|integer|min:0',
            'number_of_owners' => 'required|integer|min:1|max:10',
            'asking_price' => 'required|numeric|min:0',
            'seller_type' => 'required|in:Individual,Dealer,Showroom',
            'location_details' => 'required|string',
            'contact_person' => 'required|string|max:255',
            'contact_phone' => 'required|string|max:20',
            'contact_email' => 'nullable|email|max:255',
            'description' => 'nullable|string',
            'status' => 'required|in:draft,published,sold,archived',
            'photos.*' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $data = $request->except(['photos']);

        // Update brand name if brand changed
        if ($request->brand_id != $car->brand_id) {
            $brand = Brand::find($request->brand_id);
            $data['brand'] = $brand->name;

            // Regenerate slug if brand/model changed
            if ($request->model != $car->model || $request->variant != $car->variant) {
                $baseSlug = Str::slug($brand->name . ' ' . $request->model . ' ' . $request->variant);
                $slug = $baseSlug;
                $counter = 1;
                while (UsedCars::where('slug', $slug)->where('id', '!=', $id)->exists()) {
                    $slug = $baseSlug . '-' . $counter;
                    $counter++;
                }
                $data['slug'] = $slug;
            }
        }

        // Process JSON fields
        $jsonFields = [
            'service_history', 'accident_history', 'finance_partners',
            'ac_features', 'infotainment_features', 'steering_features',
            'safety_features', 'comfort_convenience_features', 'documents'
        ];

        foreach ($jsonFields as $field) {
            if ($request->has($field)) {
                $fieldData = $request->input($field);
                if (is_string($fieldData)) {
                    $fieldData = json_decode($fieldData, true);
                }
                $data[$field] = $fieldData;
            }
        }

        // Handle photo uploads
        if ($request->hasFile('photos')) {
            // Delete old photos
            if ($car->photos) {
                foreach ($car->photos as $photo) {
                    Storage::disk('public')->delete($photo);
                }
            }

            $photos = [];
            foreach ($request->file('photos') as $photo) {
                $path = $photo->store('used-cars', 'public');
                $photos[] = $path;
            }
            $data['photos'] = $photos;
        }

        // Set published_at when publishing
        if ($request->status === 'published' && $car->status !== 'published') {
            $data['published_at'] = now();
        }

        $car->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Used car updated successfully',
            'data' => $car->load(['bodyType', 'brandRelation'])
        ]);
    }

    public function destroy($id): JsonResponse
    {
        $car = UsedCars::findOrFail($id);

        // Delete associated photos
        if ($car->photos) {
            foreach ($car->photos as $photo) {
                Storage::disk('public')->delete($photo);
            }
        }

        $car->delete();

        return response()->json([
            'success' => true,
            'message' => 'Used car deleted successfully'
        ]);
    }

    public function updateStatus(Request $request, $id): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required|in:draft,published,sold,archived'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $car = UsedCars::findOrFail($id);
        
        $updateData = ['status' => $request->status];
        
        // Set published_at when publishing
        if ($request->status === 'published' && $car->status !== 'published') {
            $updateData['published_at'] = now();
        }

        $car->update($updateData);

        return response()->json([
            'success' => true,
            'message' => 'Car status updated successfully',
            'data' => $car
        ]);
    }

    public function bulkAction(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'action' => 'required|in:delete,publish,archive,draft',
            'car_ids' => 'required|array|min:1',
            'car_ids.*' => 'exists:used_cars,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $carIds = $request->car_ids;
        $action = $request->action;

        switch ($action) {
            case 'delete':
                $cars = UsedCars::whereIn('id', $carIds)->get();
                foreach ($cars as $car) {
                    if ($car->photos) {
                        foreach ($car->photos as $photo) {
                            Storage::disk('public')->delete($photo);
                        }
                    }
                }
                UsedCars::whereIn('id', $carIds)->delete();
                $message = 'Cars deleted successfully';
                break;

            case 'publish':
                UsedCars::whereIn('id', $carIds)->update([
                    'status' => 'published',
                    'published_at' => now()
                ]);
                $message = 'Cars published successfully';
                break;

            case 'archive':
                UsedCars::whereIn('id', $carIds)->update(['status' => 'archived']);
                $message = 'Cars archived successfully';
                break;

            case 'draft':
                UsedCars::whereIn('id', $carIds)->update(['status' => 'draft']);
                $message = 'Cars moved to draft successfully';
                break;

            default:
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid action'
                ], 400);
        }

        return response()->json([
            'success' => true,
            'message' => $message
        ]);
    }

    public function stats(): JsonResponse
    {
        $stats = [
            'total' => UsedCars::count(),
            'published' => UsedCars::where('status', 'published')->count(),
            'draft' => UsedCars::where('status', 'draft')->count(),
            'sold' => UsedCars::where('status', 'sold')->count(),
            'archived' => UsedCars::where('status', 'archived')->count(),
            'featured' => UsedCars::where('is_featured', true)->count(),
            'this_month' => UsedCars::whereMonth('created_at', now()->month)->count(),
            'total_inquiries' => UsedCars::sum('inquiry_count'),
            'total_views' => UsedCars::sum('view_count'),
        ];

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }
}