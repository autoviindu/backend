<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\UsedCars;
use App\Models\UsedCarFeature;
use App\Models\UsedCarInspection;
use App\Models\UsedCarMedia;
use App\Models\UsedCarSeller;
use App\Models\UsedCarWarranty;
use App\Models\Brand;
use App\Models\BodyType;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class UsedCarController extends Controller
{
    /**
     * GET /admin/used-cars
     * List all used cars with comprehensive data
     */
    public function index(Request $request): JsonResponse
    {
        // Cache key based on request parameters
        $cacheKey = 'admin_used_cars_' . md5(serialize($request->only([
            'search', 'brand_id', 'body_type_id', 'price_min', 'price_max', 'year_min', 'year_max',
            'mileage_min', 'mileage_max', 'condition', 'status', 'seller_type', 'sort_by', 'sort_order',
            'per_page', 'page'
        ])));
        
        return Cache::remember($cacheKey, 600, function () use ($request) {
            // Optimized query with correct fields
            $query = UsedCars::select([
                'id', 'model', 'variant', 'manufacture_year', 'asking_price', 'odometer_reading',
                'status', 'brand_id', 'body_type_id', 'created_at', 'updated_at', 'slug',
                'registration_number', 'fuel_type', 'transmission_type', 'exterior_color',
                'number_of_owners', 'accident_free'
            ])->with([
                'brand:id,name,logo_path',
                'bodyType:id,type', 
                'primaryPhoto:id,used_car_id,file_path,media_type'
            ]);

            // Apply filters
            $this->applyFilters($query, $request);

            // Optimized sorting
            $sortBy = $request->get('sort_by', 'created_at');
            $sortOrder = $request->get('sort_order', 'desc');
            
            $allowedSortFields = ['created_at', 'updated_at', 'asking_price', 'manufacture_year', 'odometer_reading', 'model'];
            if (in_array($sortBy, $allowedSortFields)) {
                $query->orderBy($sortBy, $sortOrder);
            } else {
                $query->orderBy('created_at', 'desc');
            }

            // Optimized pagination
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
        });
    }

    /**
     * POST /admin/used-cars
     * Create a comprehensive used car listing
     */
    public function store(Request $request): JsonResponse
    {
        $validator = $this->validateUsedCarData($request);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        DB::beginTransaction();

        try {
            // Create main car record
            $carData = $this->prepareCarData($request);

            // Log the accident history data for debugging
            \Log::info('Creating car with accident history', [
                'accident_history_input' => $request->input('accident_history'),
                'accident_free' => $request->boolean('accident_free'),
                'prepared_accident_history' => $carData['accident_history'] ?? null
            ]);

            // Log engine displacement value for debugging the numeric range issue
            \Log::info('Creating used car with engine specs', [
                'engine_displacement_input' => $request->input('engine_displacement'),
                'engine_displacement_prepared' => $carData['engine_displacement'] ?? null,
                'engine_power_hp' => $carData['engine_power_hp'] ?? null,
                'engine_torque_nm' => $carData['engine_torque_nm'] ?? null,
                'data_types' => [
                    'engine_displacement_type' => gettype($carData['engine_displacement'] ?? null),
                    'engine_power_hp_type' => gettype($carData['engine_power_hp'] ?? null),
                    'engine_torque_nm_type' => gettype($carData['engine_torque_nm'] ?? null),
                ]
            ]);

            $car = UsedCars::create($carData);

            // Create related records with error handling
            try {
                $this->createFeatures($car, $request);
                $this->createSeller($car, $request);
                $this->createInspection($car, $request);
                $this->createWarranty($car, $request);
                $this->handleMediaUploads($car, $request);
            } catch (\Exception $e) {
                \Log::error('Error creating related records for used car: ' . $e->getMessage());
                // Continue without failing the main car creation
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Used car created successfully',
                'data' => $car->load([
                    'brand', 'bodyType', 'features', 'seller', 
                    'latestInspection', 'warranties', 'photos'
                ])
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'success' => false,
                'message' => 'Error creating used car: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * GET /admin/used-cars/{id}
     * Get single used car with all related data
     */
    public function show($id): JsonResponse
    {
        $car = UsedCars::with([
            'brandRelation',
            'bodyType',
            'features',
            'inspections' => function($query) {
                $query->orderBy('inspection_date', 'desc');
            },
            'media' => function($query) {
                $query->orderBy('sort_order');
            },
            'photos' => function($query) {
                $query->orderBy('sort_order');
            },
            'seller',
            'warranties'
        ])->findOrFail($id);

        // Format car data for admin panel with ALL fields
        $formattedCar = [
            // Basic Vehicle Identity
            'id' => $car->id,
            'vin' => $car->vin,
            'stock_number' => $car->stock_number,
            'brand_id' => $car->brand_id,
            'model' => $car->model,
            'variant' => $car->variant,
            'trim_level' => $car->trim_level,
            'slug' => $car->slug,
            
            // Year & Registration
            'manufacture_year' => $car->manufacture_year,
            'registration_year' => $car->registration_year,
            'registration_province' => $car->registration_province,
            'registration_number' => $car->registration_number,
            
            // Physical Characteristics
            'exterior_color' => $car->exterior_color,
            'interior_color' => $car->interior_color,
            'body_type_id' => $car->body_type_id,
            'drivetrain' => $car->drivetrain,
            'transmission_type' => $car->transmission_type,
            'transmission_details' => $car->transmission_details,
            'fuel_type' => $car->fuel_type,
            
            // Engine Specifications
            'engine_displacement' => $car->engine_displacement,
            'engine_power_hp' => $car->engine_power_hp,
            'engine_torque_nm' => $car->engine_torque_nm,
            'engine_code' => $car->engine_code,
            
            // Condition & Usage
            'odometer_reading' => $car->odometer_reading,
            'odometer_unit' => $car->odometer_unit,
            'odometer_verified' => $car->odometer_verified,
            'number_of_owners' => $car->number_of_owners,
            'ownership_type' => $car->ownership_type,
            
            // Vehicle History & Reports
            'service_history' => $car->service_history,
            'accident_history' => $car->accident_history,
            'accident_free' => $car->accident_free,
            'flood_damaged' => $car->flood_damaged,
            'fire_damaged' => $car->fire_damaged,
            'vehicle_history_report' => $car->vehicle_history_report,
            'history_report_url' => $car->history_report_url,
            'last_service_date' => $car->last_service_date,
            'service_intervals_followed' => $car->service_intervals_followed,
            
            // Legal Documentation
            'insurance_validity' => $car->insurance_validity,
            'insurance_company' => $car->insurance_company,
            'insurance_type' => $car->insurance_type,
            'road_tax_validity' => $car->road_tax_validity,
            'fitness_certificate_validity' => $car->fitness_certificate_validity,
            'pollution_certificate_validity' => $car->pollution_certificate_validity,
            'billbook_available' => $car->billbook_available,
            'noc_available' => $car->noc_available,
            'original_key_available' => $car->original_key_available,
            'keys_count' => $car->keys_count,
            
            // Pricing & Market Analysis
            'asking_price' => $car->asking_price,
            'market_value' => $car->market_value,
            'trade_in_value' => $car->trade_in_value,
            'retail_value' => $car->retail_value,
            'price_rating' => $car->price_rating,
            'depreciation_rate' => $car->depreciation_rate,
            'negotiable' => $car->negotiable,
            'minimum_acceptable_price' => $car->minimum_acceptable_price,
            'booking_amount' => $car->booking_amount,
            
            // Financing & Payment
            'payment_mode' => $car->payment_mode,
            'loan_available' => $car->loan_available,
            'finance_partners' => $car->finance_partners,
            'loan_amount' => $car->loan_amount,
            'emi_starts_from' => $car->emi_starts_from,
            'loan_tenure_max' => $car->loan_tenure_max,
            'interest_rate_from' => $car->interest_rate_from,
            'exchange_offer' => $car->exchange_offer,
            'exchange_details' => $car->exchange_details,
            'exchange_bonus' => $car->exchange_bonus,
            
            // Status & Timestamps
            'status' => $car->status,
            'created_at' => $car->created_at,
            'updated_at' => $car->updated_at,
            
            // Computed fields
            'deal_quality' => $car->deal_quality ?? 'Fair Deal',
            'age_in_years' => now()->year - $car->manufacture_year,
            'formatted_price' => 'NPR ' . number_format($car->asking_price),
            'primary_image_url' => $car->primary_image_url,
        ];
        
        // Brand relationship
        $formattedCar['brand'] = $car->brandRelation ? [
            'id' => $car->brandRelation->id,
            'name' => $car->brandRelation->name,
            'logo_path' => $car->brandRelation->logo_path,
        ] : null;
        
        // Body Type relationship
        $formattedCar['body_type'] = $car->bodyType ? [
            'id' => $car->bodyType->id,
            'type' => $car->bodyType->type,
        ] : null;
        
        // Features relationship (with all fields)
        $formattedCar['features'] = $car->features ? [
            'id' => $car->features->id,
            // Safety Features
            'airbags' => $car->features->airbags,
            'active_safety' => $car->features->active_safety,
            'passive_safety' => $car->features->passive_safety,
            'adas_features' => $car->features->adas_features,
            'safety_rating' => $car->features->safety_rating,
            // Comfort & Convenience
            'ac_features' => $car->features->ac_features,
            'seating_features' => $car->features->seating_features,
            'interior_features' => $car->features->interior_features,
            'exterior_features' => $car->features->exterior_features,
            // Technology & Infotainment
            'infotainment_system' => $car->features->infotainment_system,
            'connectivity' => $car->features->connectivity,
            'audio_system' => $car->features->audio_system,
            'navigation_system' => $car->features->navigation_system,
            // Performance & Efficiency
            'fuel_efficiency_city' => $car->features->fuel_efficiency_city,
            'fuel_efficiency_highway' => $car->features->fuel_efficiency_highway,
            'fuel_efficiency_combined' => $car->features->fuel_efficiency_combined,
            'fuel_tank_capacity' => $car->features->fuel_tank_capacity,
            'acceleration_0_100' => $car->features->acceleration_0_100,
            'top_speed' => $car->features->top_speed,
        ] : null;
        
        // Seller relationship (with all fields)
        $formattedCar['seller'] = $car->seller ? [
            'id' => $car->seller->id,
            'seller_type' => $car->seller->seller_type,
            'business_name' => $car->seller->business_name,
            'license_number' => $car->seller->license_number,
            'business_address' => $car->seller->business_address,
            'city' => $car->seller->city,
            'state_province' => $car->seller->state_province,
            'postal_code' => $car->seller->postal_code,
            'country' => $car->seller->country,
            'primary_contact_person' => $car->seller->primary_contact_person,
            'primary_phone' => $car->seller->primary_phone,
            'secondary_phone' => $car->seller->secondary_phone,
            'email' => $car->seller->email,
            'website' => $car->seller->website,
            'whatsapp_number' => $car->seller->whatsapp_number,
            'years_in_business' => $car->seller->years_in_business,
            'total_inventory' => $car->seller->total_inventory,
            'specializations' => $car->seller->specializations,
            'certifications' => $car->seller->certifications,
            'latitude' => $car->seller->latitude,
            'longitude' => $car->seller->longitude,
            'operating_hours' => $car->seller->operating_hours,
            'showroom_visit_available' => $car->seller->showroom_visit_available,
            'home_test_drive_available' => $car->seller->home_test_drive_available,
            'delivery_available' => $car->seller->delivery_available,
            'delivery_charges' => $car->seller->delivery_charges,
            'delivery_radius_km' => $car->seller->delivery_radius_km,
            'average_rating' => $car->seller->average_rating,
            'total_reviews' => $car->seller->total_reviews,
            'cars_sold_last_year' => $car->seller->cars_sold_last_year,
            'verified_seller' => $car->seller->verified_seller,
            'verified_at' => $car->seller->verified_at,
        ] : null;
        
        // Inspections
        $formattedCar['inspections'] = $car->inspections->map(function($inspection) {
            return [
                'id' => $inspection->id,
                'inspection_type' => $inspection->inspection_type,
                'inspector_name' => $inspection->inspector_name,
                'inspector_certification' => $inspection->inspector_certification,
                'inspection_date' => $inspection->inspection_date,
                'inspection_report' => $inspection->inspection_report,
                'inspection_report_url' => $inspection->inspection_report_url,
                'overall_condition' => $inspection->overall_condition,
                'exterior_condition' => $inspection->exterior_condition,
                'interior_condition' => $inspection->interior_condition,
                'engine_condition' => $inspection->engine_condition,
                'transmission_condition' => $inspection->transmission_condition,
                'suspension_condition' => $inspection->suspension_condition,
                'brake_condition' => $inspection->brake_condition,
                'tire_condition' => $inspection->tire_condition,
                'exterior_issues' => $inspection->exterior_issues,
                'interior_issues' => $inspection->interior_issues,
                'mechanical_issues' => $inspection->mechanical_issues,
                'electrical_issues' => $inspection->electrical_issues,
                'immediate_repairs_needed' => $inspection->immediate_repairs_needed,
                'upcoming_maintenance' => $inspection->upcoming_maintenance,
                'estimated_repair_cost' => $inspection->estimated_repair_cost,
            ];
        });
        
        // Warranties
        $formattedCar['warranties'] = $car->warranties->map(function($warranty) {
            return [
                'id' => $warranty->id,
                'warranty_type' => $warranty->warranty_type,
                'warranty_provider' => $warranty->warranty_provider,
                'warranty_duration_months' => $warranty->warranty_duration_months,
                'warranty_mileage_limit' => $warranty->warranty_mileage_limit,
                'warranty_coverage' => $warranty->warranty_coverage,
                'warranty_exclusions' => $warranty->warranty_exclusions,
                'transferable' => $warranty->transferable,
                'warranty_cost' => $warranty->warranty_cost,
                'warranty_start_date' => $warranty->warranty_start_date,
                'warranty_end_date' => $warranty->warranty_end_date,
                'free_service_available' => $warranty->free_service_available,
                'free_service_count' => $warranty->free_service_count,
                'free_service_duration_months' => $warranty->free_service_duration_months,
                'service_package_details' => $warranty->service_package_details,
                'return_policy_available' => $warranty->return_policy_available,
                'return_period_days' => $warranty->return_period_days,
                'return_conditions' => $warranty->return_conditions,
            ];
        });
        
        // Media - Group by type
        $groupedMedia = $car->media->groupBy('media_type');
        $formattedCar['media'] = $car->media->map(function($media) {
            return [
                'id' => $media->id,
                'media_type' => $media->media_type,
                'file_path' => $media->file_path,
                'file_name' => $media->file_name,
                'file_type' => $media->file_type,
                'file_size' => $media->file_size,
                'title' => $media->title,
                'description' => $media->description,
                'view_angle' => $media->view_angle,
                'is_primary' => $media->is_primary,
                'sort_order' => $media->sort_order,
                'width' => $media->width,
                'height' => $media->height,
                'url' => $media->full_url ?? asset('storage/' . $media->file_path),
            ];
        });
        
        $formattedCar['photos'] = $groupedMedia->get('photo', collect())->values();
        $formattedCar['videos'] = $groupedMedia->get('video', collect())->values();
        $formattedCar['documents'] = $groupedMedia->get('document', collect())->values();
        
        // Separate exterior and interior photos
        $photos = $groupedMedia->get('photo', collect());
        $formattedCar['exterior_photos'] = $photos->filter(function($photo) {
            return in_array($photo->view_angle, ['front', 'rear', 'side_left', 'side_right', 'wheel', 'other']);
        })->values();
        
        $formattedCar['interior_photos'] = $photos->filter(function($photo) {
            return in_array($photo->view_angle, ['interior', 'dashboard', 'trunk']);
        })->values();

        return response()->json([
            'success' => true,
            'data' => $formattedCar
        ]);
    }

    /**
     * PUT /admin/used-cars/{id}
     * Update used car and related data
     */
    public function update(Request $request, $id): JsonResponse
    {
        $car = UsedCars::findOrFail($id);
        
        $validator = $this->validateUsedCarData($request, $id);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        DB::beginTransaction();

        try {
            // Update main car record
            $carData = $this->prepareCarData($request);
            $car->update($carData);
            
            // Log the accident history data for debugging
            \Log::info('Updating car accident history', [
                'car_id' => $car->id,
                'accident_history_input' => $request->input('accident_history'),
                'accident_free' => $request->boolean('accident_free'),
                'prepared_accident_history' => $carData['accident_history'] ?? null
            ]);

            // Update related records
            $this->updateFeatures($car, $request);
            $this->updateSeller($car, $request);
            $this->updateInspection($car, $request);
            $this->updateWarranty($car, $request);
            
            // Handle new media uploads (if any)
            $this->handleMediaUploads($car, $request);
            
            // Handle media deletion (if requested)
            if ($request->has('delete_media_ids') && is_array($request->delete_media_ids)) {
                UsedCarMedia::where('used_car_id', $car->id)
                    ->whereIn('id', $request->delete_media_ids)
                    ->each(function($media) {
                        // Delete file from storage
                        if (Storage::disk('public')->exists($media->file_path)) {
                            Storage::disk('public')->delete($media->file_path);
                        }
                        $media->delete();
                    });
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Used car updated successfully',
                'data' => $car->fresh([
                    'brand', 'bodyType', 'features', 'seller', 
                    'latestInspection', 'warranties', 'photos'
                ])
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'success' => false,
                'message' => 'Error updating used car: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * DELETE /admin/used-cars/{id}
     * Delete used car and all related data
     */
    public function destroy($id): JsonResponse
    {
        $car = UsedCars::findOrFail($id);

        DB::beginTransaction();

        try {
            // Delete all media files
            $car->media()->each(function($media) {
                if (Storage::disk('public')->exists($media->file_path)) {
                    Storage::disk('public')->delete($media->file_path);
                }
                $media->delete();
            });

            // Delete all related records (cascading should handle this, but being explicit)
            $car->features()->delete();
            $car->inspections()->delete();
            $car->seller()->delete();
            $car->warranties()->delete();

            // Delete the car itself
            $car->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Used car deleted successfully'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'success' => false,
                'message' => 'Error deleting used car: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * POST /admin/used-cars/{id}/media
     * Upload media files for a used car
     */
    public function uploadMedia(Request $request, $id): JsonResponse
    {
        $car = UsedCars::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'files.*' => 'required|file|max:51200', // 50MB max
            'media_type' => 'required|in:photo,video,document,360_view,virtual_tour',
            'view_angle' => 'nullable|in:front,rear,side_left,side_right,interior,engine,dashboard,trunk,wheel,other',
            'image_type' => 'nullable|in:exterior,interior', // For frontend compatibility
            'titles.*' => 'nullable|string|max:255',
            'descriptions.*' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $uploadedMedia = [];
        $mediaType = $request->input('media_type');
        $viewAngle = $request->input('view_angle');
        $imageType = $request->input('image_type'); // exterior/interior from frontend

        // Auto-determine view_angle from image_type for photos
        if ($mediaType === 'photo' && $imageType && !$viewAngle) {
            $viewAngle = $imageType === 'exterior' ? 'front' : 'interior';
        }

        foreach ($request->file('files') as $index => $file) {
            // Determine storage path based on media type
            $storagePath = "used-cars/{$car->id}/{$mediaType}s";
            $filePath = $file->store($storagePath, 'public');

            // Create media record
            $media = UsedCarMedia::create([
                'used_car_id' => $car->id,
                'media_type' => $mediaType,
                'file_path' => $filePath,
                'file_name' => $file->getClientOriginalName(),
                'file_type' => $file->getClientOriginalExtension(),
                'file_size' => $file->getSize(),
                'title' => $request->input("titles.{$index}") ?: $file->getClientOriginalName(),
                'description' => $request->input("descriptions.{$index}"),
                'view_angle' => $viewAngle,
                'sort_order' => $index,
                'is_primary' => $index === 0 && $mediaType === 'photo', // First photo is primary
            ]);

            // Get image dimensions if it's an image
            if ($media->isImage()) {
                try {
                    $imagePath = storage_path('app/public/' . $filePath);
                    [$width, $height] = getimagesize($imagePath);
                    $media->update(['width' => $width, 'height' => $height]);
                } catch (\Exception $e) {
                    // Ignore if can't get dimensions
                }
            }

            $uploadedMedia[] = $media;
        }

        return response()->json([
            'success' => true,
            'message' => count($uploadedMedia) . ' media files uploaded successfully',
            'data' => $uploadedMedia,
            'metadata' => [
                'media_type' => $mediaType,
                'image_type' => $imageType,
                'view_angle' => $viewAngle
            ]
        ]);
    }

    /**
     * Upload exterior images for a used car 
     * POST /admin/used-cars/{id}/exterior-images
     */
    public function uploadExteriorImages(Request $request, $id): JsonResponse
    {
        return $this->uploadImagesByType($request, $id, 'exterior');
    }

    /**
     * Upload interior images for a used car
     * POST /admin/used-cars/{id}/interior-images  
     */
    public function uploadInteriorImages(Request $request, $id): JsonResponse
    {
        return $this->uploadImagesByType($request, $id, 'interior');
    }

    /**
     * Helper method to upload images by type (exterior/interior)
     */
    private function uploadImagesByType(Request $request, $id, string $imageType): JsonResponse
    {
        $car = UsedCars::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'files.*' => 'required|image|mimes:jpeg,png,jpg,gif|max:10240', // 10MB per image
            'titles.*' => 'nullable|string|max:255',
            'descriptions.*' => 'nullable|string',
            'alt_texts.*' => 'nullable|string|max:255',
            'captions.*' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $uploadedImages = [];
        
        // Determine view_angle based on image type
        $viewAngleMap = [
            'exterior' => ['front', 'rear', 'side_left', 'side_right', 'wheel', 'other'],
            'interior' => ['interior', 'dashboard', 'trunk']
        ];
        $defaultViewAngle = $imageType === 'exterior' ? 'front' : 'interior';

        foreach ($request->file('files') as $index => $file) {
            $imagePath = $file->store("used-cars/{$car->id}/photos", 'public');
            
            // Handle metadata with proper fallbacks
            $title = $request->input("titles.{$index}") ?: "{$car->brand->name} {$car->model} {$imageType} view";
            $altText = $request->input("alt_texts.{$index}") ?: "{$car->model} {$imageType} photo";
            $caption = $request->input("captions.{$index}") ?: ucfirst($imageType) . " view of the vehicle";
            $description = $request->input("descriptions.{$index}") ?: '';
            
            $media = UsedCarMedia::create([
                'used_car_id' => $car->id,
                'media_type' => 'photo',
                'file_path' => $imagePath,
                'file_name' => $file->getClientOriginalName(),
                'file_type' => $file->getClientOriginalExtension(),
                'file_size' => $file->getSize(),
                'title' => $title,
                'description' => $description,
                'alt_text' => $altText,
                'caption' => $caption,
                'view_angle' => $defaultViewAngle,
                'sort_order' => $index,
                'is_primary' => $index === 0 && $imageType === 'exterior', // First exterior image is primary
                'width' => null,
                'height' => null,
                'meta' => [
                    'image_type' => $imageType,
                    'uploaded_via' => 'admin_panel'
                ]
            ]);

            // Get image dimensions
            if ($media->isImage()) {
                try {
                    $imagePath = storage_path('app/public/' . $media->file_path);
                    [$width, $height] = getimagesize($imagePath);
                    $media->update(['width' => $width, 'height' => $height]);
                } catch (\Exception $e) {
                    // Ignore if can't get dimensions
                }
            }

            $uploadedImages[] = [
                'id' => $media->id,
                'url' => $media->file_path,
                'full_url' => $media->full_url,
                'title' => $media->title,
                'type' => $imageType,
                'view_angle' => $media->view_angle,
                'is_primary' => $media->is_primary,
            ];
        }

        return response()->json([
            'success' => true,
            'message' => count($uploadedImages) . " {$imageType} images uploaded successfully",
            'data' => [
                'car_id' => $car->id,
                'image_type' => $imageType,
                'images' => $uploadedImages
            ]
        ]);
    }

    /**
     * Set a specific image as the cover/primary image
     * POST /admin/used-cars/{carId}/set-cover-image
     */
    public function setCoverImage(Request $request, $carId): JsonResponse
    {
        $car = UsedCars::findOrFail($carId);
        
        $validator = Validator::make($request->all(), [
            'media_id' => 'required|integer|exists:used_car_media,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $mediaId = $request->input('media_id');
        
        // Verify the media belongs to this car
        $media = UsedCarMedia::where('id', $mediaId)
            ->where('used_car_id', $carId)
            ->where('media_type', 'photo')
            ->first();

        if (!$media) {
            return response()->json([
                'success' => false,
                'message' => 'Media not found or does not belong to this car'
            ], 404);
        }

        // Remove primary flag from all other images
        UsedCarMedia::where('used_car_id', $carId)
            ->where('media_type', 'photo')
            ->update(['is_primary' => false]);

        // Set the selected image as primary
        $media->update(['is_primary' => true]);

        return response()->json([
            'success' => true,
            'message' => 'Cover image updated successfully',
            'data' => [
                'car_id' => $carId,
                'cover_image_id' => $mediaId,
                'media' => $media
            ]
        ]);
    }

    /**
     * POST /admin/used-cars/{id}/accident-history
     * Update accident history for a used car
     */
    public function updateAccidentHistory(Request $request, $id): JsonResponse
    {
        $car = UsedCars::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'accident_history' => 'nullable',
            'accident_free' => 'required|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $accidentHistory = $this->prepareAccidentHistory($request);
        
        $car->update([
            'accident_history' => $accidentHistory,
            'accident_free' => $request->boolean('accident_free')
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Accident history updated successfully',
            'data' => [
                'car_id' => $car->id,
                'accident_free' => $car->accident_free,
                'accident_history' => $car->fresh()->accident_history
            ]
        ]);
    }

    /**
     * POST /admin/used-cars/{id}/inspection
     * Add inspection report
     */
    public function addInspection(Request $request, $id): JsonResponse
    {
        $car = UsedCars::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'inspection_type' => 'required|in:Pre-Purchase,Dealer,Third-Party,Self-Assessment',
            'inspector_name' => 'nullable|string|max:255',
            'inspection_date' => 'required|date',
            'overall_condition' => 'nullable|integer|min:1|max:10',
            'exterior_condition' => 'nullable|integer|min:1|max:10',
            'interior_condition' => 'nullable|integer|min:1|max:10',
            'engine_condition' => 'nullable|integer|min:1|max:10',
            'transmission_condition' => 'nullable|integer|min:1|max:10',
            'suspension_condition' => 'nullable|integer|min:1|max:10',
            'brake_condition' => 'nullable|integer|min:1|max:10',
            'tire_condition' => 'nullable|integer|min:1|max:10',
            'inspection_report' => 'nullable|string',
            'estimated_repair_cost' => 'nullable|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $inspection = UsedCarInspection::create([
            'used_car_id' => $car->id,
            ...$validator->validated()
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Inspection report added successfully',
            'data' => $inspection
        ]);
    }

    /**
     * GET /admin/used-cars/{id}/media
     * Get all media for a used car
     */
    public function getMedia($id): JsonResponse
    {
        $car = UsedCars::findOrFail($id);
        
        $media = UsedCarMedia::where('used_car_id', $car->id)
            ->orderBy('sort_order')
            ->orderBy('created_at')
            ->get();
        
        $groupedMedia = $media->groupBy('media_type')->map(function($items) {
            return $items->map(function($item) {
                return [
                    'id' => $item->id,
                    'url' => $item->full_url,
                    'file_path' => $item->file_path,
                    'title' => $item->title,
                    'view_angle' => $item->view_angle,
                    'is_primary' => $item->is_primary,
                    'sort_order' => $item->sort_order,
                    'file_size' => $item->formatted_size,
                    'dimensions' => $item->width && $item->height ? "{$item->width}x{$item->height}" : null,
                    'created_at' => $item->created_at,
                ];
            });
        });

        return response()->json([
            'success' => true,
            'data' => [
                'car_id' => $car->id,
                'total_media' => $media->count(),
                'media_by_type' => $groupedMedia,
                'photos' => $groupedMedia->get('photo', collect()),
                'videos' => $groupedMedia->get('video', collect()),
                'documents' => $groupedMedia->get('document', collect()),
            ]
        ]);
    }

    /**
     * DELETE /admin/used-cars/{carId}/media/{mediaId}
     * Delete a specific media file
     */
    public function deleteMedia($carId, $mediaId): JsonResponse
    {
        $car = UsedCars::findOrFail($carId);
        $media = UsedCarMedia::where('used_car_id', $carId)
            ->where('id', $mediaId)
            ->firstOrFail();
        
        // Delete file from storage
        if (Storage::disk('public')->exists($media->file_path)) {
            Storage::disk('public')->delete($media->file_path);
        }
        
        // If this was the primary image, make the next image primary
        if ($media->is_primary) {
            $nextPrimary = UsedCarMedia::where('used_car_id', $carId)
                ->where('media_type', 'photo')
                ->where('id', '!=', $mediaId)
                ->orderBy('sort_order')
                ->first();
            
            if ($nextPrimary) {
                $nextPrimary->update(['is_primary' => true]);
            }
        }
        
        $media->delete();

        return response()->json([
            'success' => true,
            'message' => 'Media deleted successfully',
            'deleted_media_id' => $mediaId
        ]);
    }

    /**
     * GET /admin/used-cars/stats
     * Get comprehensive stats
     */
    public function stats(): JsonResponse
    {
        $stats = [
            'total' => UsedCars::count(),
            'available' => UsedCars::available()->count(),
            'verified' => UsedCars::verified()->count(),
            'great_deals' => UsedCars::greatDeals()->count(),
            
            'by_type' => UsedCars::selectRaw('seller_type, COUNT(*) as count')
                                 ->join('used_car_sellers', 'used_cars.id', '=', 'used_car_sellers.used_car_id')
                                 ->groupBy('seller_type')
                                 ->pluck('count', 'seller_type'),
            
            'by_fuel_type' => UsedCars::selectRaw('fuel_type, COUNT(*) as count')
                                     ->whereNotNull('fuel_type')
                                     ->groupBy('fuel_type')
                                     ->pluck('count', 'fuel_type'),
            
            'price_ranges' => [
                'under_1m' => UsedCars::where('asking_price', '<', 1000000)->count(),
                '1m_to_3m' => UsedCars::whereBetween('asking_price', [1000000, 3000000])->count(),
                '3m_to_5m' => UsedCars::whereBetween('asking_price', [3000000, 5000000])->count(),
                'above_5m' => UsedCars::where('asking_price', '>', 5000000)->count(),
            ],
            
            'this_month' => UsedCars::whereMonth('created_at', now()->month)->count(),
            'avg_price' => UsedCars::avg('asking_price'),
            'avg_mileage' => UsedCars::avg('odometer_reading'),
        ];

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    // ===== PRIVATE HELPER METHODS =====

    private function validateUsedCarData(Request $request, $id = null)
    {
        $rules = [
            // Basic vehicle data
            'brand_id' => 'required|exists:brands,id',
            'model' => 'required|string|max:255',
            'variant' => 'nullable|string|max:255',
            'manufacture_year' => 'required|integer|min:1990|max:' . (date('Y') + 1),
            'registration_year' => 'required|integer|min:1990|max:' . date('Y'),
            'registration_province' => 'required|string|max:255',
            'registration_number' => 'required|string|max:255|unique:used_cars,registration_number' . ($id ? ',' . $id : ''),
            'exterior_color' => 'required|string|max:100',
            'interior_color' => 'nullable|string|max:100',
            'body_type_id' => 'required|exists:body_types,id',
            'fuel_type' => 'required|in:Petrol,Diesel,Electric,Hybrid,Plug-in Hybrid,CNG,LPG',
            'transmission_type' => 'required|in:Manual,Automatic,CVT,Semi-Automatic,Dual-Clutch',
            'odometer_reading' => 'required|integer|min:0',
            'number_of_owners' => 'required|integer|min:1|max:10',
            'asking_price' => 'required|numeric|min:0',
            
            // Vehicle history
            'accident_history' => 'nullable',
            'accidentHistory' => 'nullable',
            'accident_details' => 'nullable',
            'accidents' => 'nullable',
            'service_history' => 'nullable',
            'accident_free' => 'nullable|boolean',
            'flood_damaged' => 'nullable|boolean',
            'fire_damaged' => 'nullable|boolean',
            
            // Financing
            'finance_partners' => 'nullable|json',
            
            // Seller information
            'seller.seller_type' => 'required|in:Individual,Dealer,Showroom,Franchise,Multi-Brand',
            'seller.primary_contact_person' => 'required|string|max:255',
            'seller.primary_phone' => 'required|string|max:20',
            'seller.email' => 'nullable|email|max:255',
            'seller.city' => 'required|string|max:255',
            'seller.state_province' => 'required|string|max:255',
        ];

        // Add conditional validation for business address
        $sellerType = $request->input('seller.seller_type');
        if ($sellerType && $sellerType !== 'Individual') {
            $rules['seller.business_address'] = 'required|string|max:1000';
            $rules['seller.business_name'] = 'required|string|max:255';
        }

        return Validator::make($request->all(), $rules);
    }

    private function prepareCarData(Request $request)
    {
        $brand = Brand::find($request->brand_id);
        
        // Generate unique slug
        $baseSlug = Str::slug($brand->name . ' ' . $request->model . ' ' . $request->variant);
        $slug = $baseSlug;
        $counter = 1;
        while (UsedCars::where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }

        return array_filter([
            'brand_id' => $request->brand_id,
            'model' => $request->model,
            'variant' => $request->variant,
            'trim_level' => $request->trim_level,
            'slug' => $slug,
            'vin' => $request->vin,
            'stock_number' => $request->stock_number,
            'manufacture_year' => $request->manufacture_year,
            'registration_year' => $request->registration_year,
            'registration_province' => $request->registration_province,
            'registration_number' => $request->registration_number,
            'exterior_color' => $request->exterior_color,
            'interior_color' => $request->interior_color,
            'body_type_id' => $request->body_type_id,
            'fuel_type' => $request->fuel_type,
            'transmission_type' => $request->transmission_type,
            'transmission_details' => $request->transmission_details,
            'drivetrain' => $request->drivetrain,
            'engine_displacement' => $request->engine_displacement,
            'engine_power_hp' => $request->engine_power_hp,
            'engine_torque_nm' => $request->engine_torque_nm,
            'engine_code' => $request->engine_code,
            'odometer_reading' => $request->odometer_reading,
            'odometer_unit' => $request->odometer_unit ?? 'km',
            'odometer_verified' => $request->boolean('odometer_verified'),
            'number_of_owners' => $request->number_of_owners,
            'ownership_type' => $request->ownership_type ?? 'Individual',
            'asking_price' => $request->asking_price,
            'market_value' => $request->market_value,
            'trade_in_value' => $request->trade_in_value,
            'retail_value' => $request->retail_value,
            'price_rating' => $request->price_rating,
            'depreciation_rate' => $request->depreciation_rate,
            'negotiable' => $request->boolean('negotiable', true),
            'minimum_acceptable_price' => $request->minimum_acceptable_price,
            'booking_amount' => $request->booking_amount,
            'payment_mode' => $request->payment_mode ?? 'Both',
            'loan_available' => $request->boolean('loan_available'),
            'finance_partners' => $this->prepareJsonField($request->finance_partners),
            'loan_amount' => $request->loan_amount,
            'emi_starts_from' => $request->emi_starts_from,
            'loan_tenure_max' => $request->loan_tenure_max,
            'interest_rate_from' => $request->interest_rate_from,
            'exchange_offer' => $request->boolean('exchange_offer'),
            'exchange_details' => $request->exchange_details,
            'exchange_bonus' => $request->exchange_bonus,
            'accident_free' => $request->boolean('accident_free', true),
            'flood_damaged' => $request->boolean('flood_damaged', false),
            'fire_damaged' => $request->boolean('fire_damaged', false),
            'service_history' => $this->prepareJsonField($request->service_history),
            'accident_history' => $this->prepareAccidentHistory($request),
            'vehicle_history_report' => $request->vehicle_history_report,
            'history_report_url' => $request->history_report_url,
            'last_service_date' => $request->last_service_date,
            'service_intervals_followed' => $request->service_intervals_followed,
            'insurance_validity' => $request->insurance_validity,
            'insurance_company' => $request->insurance_company,
            'insurance_type' => $request->insurance_type,
            'road_tax_validity' => $request->road_tax_validity,
            'fitness_certificate_validity' => $request->fitness_certificate_validity,
            'pollution_certificate_validity' => $request->pollution_certificate_validity,
            'billbook_available' => $request->boolean('billbook_available'),
            'noc_available' => $request->boolean('noc_available'),
            'original_key_available' => $request->boolean('original_key_available', true),
            'keys_count' => $request->keys_count ?? 2,
            'status' => $request->status ?? 'active',
        ], function($value) { return $value !== null; });
    }

    private function createFeatures(UsedCars $car, Request $request)
    {
        if ($request->has('features')) {
            $featuresData = $request->input('features', []);
            
            // Ensure all feature categories exist for frontend compatibility
            $featuresData['safety_features'] = $this->parseFeatureArray($featuresData['airbags'] ?? []) + 
                                              $this->parseFeatureArray($featuresData['active_safety'] ?? []) + 
                                              $this->parseFeatureArray($featuresData['adas_features'] ?? []);
            
            $featuresData['comfort_features'] = $this->parseFeatureArray($featuresData['ac_features'] ?? []) + 
                                               $this->parseFeatureArray($featuresData['seating_features'] ?? []);
            
            $featuresData['technology_features'] = $this->parseFeatureArray($featuresData['infotainment_system'] ?? []) + 
                                                  $this->parseFeatureArray($featuresData['connectivity'] ?? []) + 
                                                  $this->parseFeatureArray($featuresData['navigation_system'] ?? []);
            
            $featuresData['exterior_features'] = $this->parseFeatureArray($featuresData['exterior_features'] ?? []);
            $featuresData['interior_features'] = $this->parseFeatureArray($featuresData['interior_features'] ?? []);
            
            $featuresData['performance_features'] = [];
            if (!empty($featuresData['fuel_efficiency_city'])) {
                $featuresData['performance_features'][] = "City: {$featuresData['fuel_efficiency_city']} km/l";
            }
            if (!empty($featuresData['fuel_efficiency_highway'])) {
                $featuresData['performance_features'][] = "Highway: {$featuresData['fuel_efficiency_highway']} km/l";
            }
            
            UsedCarFeature::create([
                'used_car_id' => $car->id,
                ...$featuresData
            ]);
        }
    }
    
    /**
     * Parse feature array from various input formats
     */
    private function parseFeatureArray($features): array
    {
        if (is_array($features)) {
            return array_filter($features);
        }
        
        if (is_string($features)) {
            $decoded = json_decode($features, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return array_filter($decoded);
            }
            // If not JSON, split by comma
            return array_filter(array_map('trim', explode(',', $features)));
        }
        
        return [];
    }

    private function createSeller(UsedCars $car, Request $request)
    {
        if ($request->has('seller')) {
            $sellerData = $request->input('seller', []);
            
            // Set required defaults for all seller types
            $sellerData['business_address'] = $sellerData['business_address'] ?? 'Address not provided';
            $sellerData['email'] = $sellerData['email'] ?? 'seller@example.com';
            $sellerData['country'] = $sellerData['country'] ?? 'Nepal';
            $sellerData['verified_seller'] = $sellerData['verified_seller'] ?? false;
            $sellerData['average_rating'] = $sellerData['average_rating'] ?? 0;
            $sellerData['total_reviews'] = $sellerData['total_reviews'] ?? 0;
            $sellerData['showroom_visit_available'] = $sellerData['showroom_visit_available'] ?? true;
            $sellerData['home_test_drive_available'] = $sellerData['home_test_drive_available'] ?? false;
            $sellerData['delivery_available'] = $sellerData['delivery_available'] ?? false;
            $sellerData['delivery_charges'] = $sellerData['delivery_charges'] ?? null;
            $sellerData['delivery_radius_km'] = $sellerData['delivery_radius_km'] ?? null;
            $sellerData['years_in_business'] = $sellerData['years_in_business'] ?? null;
            $sellerData['total_inventory'] = $sellerData['total_inventory'] ?? null;
            $sellerData['specializations'] = $sellerData['specializations'] ?? null;
            $sellerData['website'] = $sellerData['website'] ?? null;
            $sellerData['whatsapp_number'] = $sellerData['whatsapp_number'] ?? null;
            $sellerData['secondary_phone'] = $sellerData['secondary_phone'] ?? null;
            $sellerData['postal_code'] = $sellerData['postal_code'] ?? null;
            $sellerData['latitude'] = $sellerData['latitude'] ?? null;
            $sellerData['longitude'] = $sellerData['longitude'] ?? null;
            
            // Create display_name for frontend
            $sellerData['display_name'] = $sellerData['business_name'] ?: $sellerData['primary_contact_person'];
            
            UsedCarSeller::create([
                'used_car_id' => $car->id,
                ...$sellerData
            ]);
        }
    }

    private function createInspection(UsedCars $car, Request $request)
    {
        $inspectionData = $request->input('inspection', []);
        
        // Only create inspection if we have the required inspection_type field
        if (!empty($inspectionData) && !empty($inspectionData['inspection_type'])) {
            UsedCarInspection::create([
                'used_car_id' => $car->id,
                ...$inspectionData
            ]);
        }
    }

    private function createWarranty(UsedCars $car, Request $request)
    {
        $warrantyData = $request->input('warranty', []);
        
        // Only create warranty if we have the required warranty_type field
        if (!empty($warrantyData) && !empty($warrantyData['warranty_type'])) {
            UsedCarWarranty::create([
                'used_car_id' => $car->id,
                ...$warrantyData
            ]);
        }
    }

    private function updateFeatures(UsedCars $car, Request $request)
    {
        if ($request->has('features')) {
            $featuresData = $request->input('features', []);
            
            // Ensure all feature categories exist for frontend compatibility
            $featuresData['safety_features'] = $this->parseFeatureArray($featuresData['airbags'] ?? []) + 
                                              $this->parseFeatureArray($featuresData['active_safety'] ?? []) + 
                                              $this->parseFeatureArray($featuresData['adas_features'] ?? []);
            
            $featuresData['comfort_features'] = $this->parseFeatureArray($featuresData['ac_features'] ?? []) + 
                                               $this->parseFeatureArray($featuresData['seating_features'] ?? []);
            
            $featuresData['technology_features'] = $this->parseFeatureArray($featuresData['infotainment_system'] ?? []) + 
                                                  $this->parseFeatureArray($featuresData['connectivity'] ?? []) + 
                                                  $this->parseFeatureArray($featuresData['navigation_system'] ?? []);
            
            $featuresData['exterior_features'] = $this->parseFeatureArray($featuresData['exterior_features'] ?? []);
            $featuresData['interior_features'] = $this->parseFeatureArray($featuresData['interior_features'] ?? []);
            
            $featuresData['performance_features'] = [];
            if (!empty($featuresData['fuel_efficiency_city'])) {
                $featuresData['performance_features'][] = "City: {$featuresData['fuel_efficiency_city']} km/l";
            }
            if (!empty($featuresData['fuel_efficiency_highway'])) {
                $featuresData['performance_features'][] = "Highway: {$featuresData['fuel_efficiency_highway']} km/l";
            }
            
            $car->features()->updateOrCreate(
                ['used_car_id' => $car->id],
                $featuresData
            );
        }
    }

    private function updateSeller(UsedCars $car, Request $request)
    {
        if ($request->has('seller')) {
            $sellerData = $request->input('seller', []);
            
            // For Individual sellers, set default values for required fields if not provided
            if (($sellerData['seller_type'] ?? '') === 'Individual') {
                $sellerData['business_address'] = $sellerData['business_address'] ?? 'N/A - Individual Seller';
                $sellerData['email'] = $sellerData['email'] ?: 'individual@example.com';
            }
            
            // Ensure email is not empty for any seller type
            if (empty($sellerData['email'])) {
                $sellerData['email'] = 'seller@example.com';
            }
            
            // Ensure all frontend-expected fields are present
            $sellerData['delivery_available'] = $sellerData['delivery_available'] ?? false;
            $sellerData['delivery_charges'] = $sellerData['delivery_charges'] ?? null;
            $sellerData['delivery_radius_km'] = $sellerData['delivery_radius_km'] ?? null;
            $sellerData['years_in_business'] = $sellerData['years_in_business'] ?? null;
            $sellerData['total_inventory'] = $sellerData['total_inventory'] ?? null;
            $sellerData['specializations'] = $sellerData['specializations'] ?? null;
            $sellerData['website'] = $sellerData['website'] ?? null;
            $sellerData['whatsapp_number'] = $sellerData['whatsapp_number'] ?? null;
            $sellerData['secondary_phone'] = $sellerData['secondary_phone'] ?? null;
            $sellerData['postal_code'] = $sellerData['postal_code'] ?? null;
            $sellerData['latitude'] = $sellerData['latitude'] ?? null;
            $sellerData['longitude'] = $sellerData['longitude'] ?? null;
            $sellerData['verified_seller'] = $sellerData['verified_seller'] ?? false;
            $sellerData['average_rating'] = $sellerData['average_rating'] ?? 0;
            $sellerData['total_reviews'] = $sellerData['total_reviews'] ?? 0;
            $sellerData['showroom_visit_available'] = $sellerData['showroom_visit_available'] ?? true;
            $sellerData['home_test_drive_available'] = $sellerData['home_test_drive_available'] ?? false;
            
            // Update display_name for frontend
            $sellerData['display_name'] = $sellerData['business_name'] ?: $sellerData['primary_contact_person'];
            
            $car->seller()->updateOrCreate(
                ['used_car_id' => $car->id],
                $sellerData
            );
        }
    }

    private function updateInspection(UsedCars $car, Request $request)
    {
        if ($request->has('inspection')) {
            // Always create new inspection records for audit trail
            UsedCarInspection::create([
                'used_car_id' => $car->id,
                ...$request->input('inspection', [])
            ]);
        }
    }

    private function updateWarranty(UsedCars $car, Request $request)
    {
        if ($request->has('warranty')) {
            // Update the most recent warranty or create new one
            $latestWarranty = $car->warranties()->latest()->first();
            
            if ($latestWarranty && $request->input('warranty.update_existing')) {
                $latestWarranty->update($request->input('warranty', []));
            } else {
                UsedCarWarranty::create([
                    'used_car_id' => $car->id,
                    ...$request->input('warranty', [])
                ]);
            }
        }
    }

    private function handleMediaUploads(UsedCars $car, Request $request)
    {
        // Handle multiple photo upload field names
        $photoFields = ['photos', 'files', 'images', 'exterior_images', 'interior_images'];
        $uploadedCount = 0;
        
        foreach ($photoFields as $fieldName) {
            if ($request->hasFile($fieldName)) {
                $files = is_array($request->file($fieldName)) ? $request->file($fieldName) : [$request->file($fieldName)];
                
                foreach ($files as $index => $photo) {
                    if ($photo && $photo->isValid()) {
                        $filePath = $photo->store("used-cars/{$car->id}/photos", 'public');
                        
                        // Determine view_angle based on field name
                        $viewAngle = $this->getViewAngleFromFieldName($fieldName, $index);
                        
                        $media = UsedCarMedia::create([
                            'used_car_id' => $car->id,
                            'media_type' => 'photo',
                            'file_path' => $filePath,
                            'file_name' => $photo->getClientOriginalName(),
                            'file_type' => $photo->getClientOriginalExtension(),
                            'file_size' => $photo->getSize(),
                            'title' => $request->input("titles.{$uploadedCount}") ?: $photo->getClientOriginalName(),
                            'description' => $request->input("descriptions.{$uploadedCount}"),
                            'alt_text' => $request->input("alt_texts.{$uploadedCount}"),
                            'caption' => $request->input("captions.{$uploadedCount}"),
                            'view_angle' => $viewAngle,
                            'sort_order' => $uploadedCount,
                            'is_primary' => $uploadedCount === 0, // First uploaded image becomes primary
                            'meta' => [
                                'upload_field' => $fieldName,
                                'uploaded_via' => 'admin_create_form'
                            ]
                        ]);

                        // Get image dimensions
                        if ($media->isImage()) {
                            try {
                                $fullPath = storage_path('app/public/' . $filePath);
                                [$width, $height] = getimagesize($fullPath);
                                $media->update(['width' => $width, 'height' => $height]);
                            } catch (\Exception $e) {
                                \Log::warning("Could not get dimensions for image: {$filePath}");
                            }
                        }
                        
                        $uploadedCount++;
                    }
                }
            }
        }
        
        // Log successful upload
        if ($uploadedCount > 0) {
            \Log::info("Uploaded {$uploadedCount} images for used car ID: {$car->id}");
        }
    }
    
    /**
     * Determine view angle based on upload field name
     */
    private function getViewAngleFromFieldName(string $fieldName, int $index): string
    {
        $viewAngleMap = [
            'exterior_images' => ['front', 'rear', 'side_left', 'side_right'],
            'interior_images' => ['interior', 'dashboard', 'trunk'],
        ];
        
        if (isset($viewAngleMap[$fieldName])) {
            $angles = $viewAngleMap[$fieldName];
            return $angles[$index % count($angles)];
        }
        
        // Default progression for generic uploads
        $defaultProgression = ['front', 'rear', 'side_left', 'side_right', 'interior', 'dashboard', 'engine', 'other'];
        return $defaultProgression[$index % count($defaultProgression)];
    }

    /**
     * Prepare JSON field data for database storage
     */
    private function prepareJsonField($data)
    {
        if (is_null($data) || $data === '' || $data === 'null') {
            return null;
        }
        
        if (is_string($data)) {
            // Handle empty strings and whitespace
            $trimmed = trim($data);
            if (empty($trimmed)) {
                return null;
            }
            
            // Try to decode if it's already JSON string
            $decoded = json_decode($trimmed, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                return $decoded;
            }
            
            // If not valid JSON, create structured data
            return [
                'description' => $trimmed,
                'created_at' => now()->toISOString()
            ];
        }
        
        if (is_array($data)) {
            // Ensure array is not empty
            return !empty($data) ? $data : null;
        }
        
        // For other types, convert to structured format
        return [
            'description' => (string) $data,
            'created_at' => now()->toISOString()
        ];
    }

    /**
     * Prepare accident history data specifically
     */
    private function prepareAccidentHistory(Request $request)
    {
        // Check multiple possible field names for accident history
        $accidentData = $request->input('accident_history') 
                     ?? $request->input('accidentHistory') 
                     ?? $request->input('accident_details')
                     ?? $request->input('accidents');
        
        // If no direct accident history, check if accident_free is false and create default entry
        if (!$accidentData && $request->boolean('accident_free') === false) {
            return [
                [
                    'type' => 'unknown',
                    'description' => 'Vehicle has accident history - details to be updated',
                    'date' => null,
                    'severity' => 'unknown',
                    'repaired' => true,
                    'created_at' => now()->toISOString()
                ]
            ];
        }
        
        // If accident_free is true, return null (no accidents)
        if ($request->boolean('accident_free') === true) {
            return null;
        }
        
        // Process the accident data
        return $this->prepareJsonField($accidentData);
    }

    private function applyFilters($query, Request $request)
    {
        if ($request->has('brand_id') && $request->brand_id) {
            $query->byBrand($request->brand_id);
        }

        if ($request->has('fuel_type') && $request->fuel_type) {
            $query->byFuelType($request->fuel_type);
        }

        if ($request->has('transmission') && $request->transmission) {
            $query->byTransmission($request->transmission);
        }

        if ($request->has('min_price') || $request->has('max_price')) {
            $minPrice = $request->get('min_price', 0);
            $maxPrice = $request->get('max_price', 999999999);
            $query->byPriceRange($minPrice, $maxPrice);
        }

        if ($request->has('min_year') || $request->has('max_year')) {
            $minYear = $request->get('min_year', 1990);
            $maxYear = $request->get('max_year', date('Y'));
            $query->byYearRange($minYear, $maxYear);
        }

        if ($request->has('max_mileage') && $request->max_mileage) {
            $query->byMileageRange($request->max_mileage);
        }

        if ($request->has('province') && $request->province) {
            $query->byLocation($request->province);
        }

        if ($request->boolean('verified_only')) {
            $query->verified();
        }

        if ($request->boolean('accident_free_only')) {
            $query->accidentFree();
        }

        if ($request->boolean('single_owner_only')) {
            $query->singleOwner();
        }

        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('model', 'LIKE', "%{$search}%")
                  ->orWhere('variant', 'LIKE', "%{$search}%")
                  ->orWhere('registration_number', 'LIKE', "%{$search}%")
                  ->orWhereHas('brand', function($br) use ($search) {
                      $br->where('name', 'LIKE', "%{$search}%");
                  });
            });
        }
    }
}