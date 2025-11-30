<?php

namespace App\Services\UsedCar;

use App\Models\UsedCars;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Used Car Data Transformer Service
 * Handles all data transformation and formatting for API responses
 */
class UsedCarTransformerService
{
    /**
     * Transform car data for listing views (grid/card view)
     */
    public function transformForListing(UsedCars $car): array
    {
        return [
            'id' => $car->id,
            'slug' => $car->slug,
            'brand' => $car->brand,
            'brand_id' => $car->brand_id,
            'model' => $car->model,
            'variant' => $car->variant,
            'manufacture_year' => $car->manufacture_year,
            'color' => $car->color,
            
            // Pricing
            'asking_price' => $car->asking_price,
            'formatted_price' => $this->formatPrice($car->asking_price),
            'negotiable' => $car->negotiable,
            
            // Vehicle specs
            'fuel_type' => $car->fuel_type,
            'transmission' => $car->transmission,
            'odometer_reading' => $car->odometer_reading,
            'formatted_mileage' => $this->formatMileage($car->odometer_reading),
            'number_of_owners' => $car->number_of_owners,
            
            // Body type relationship
            'body_type' => $car->bodyType ? [
                'id' => $car->bodyType->id,
                'type' => $car->bodyType->type,
            ] : null,
            
            // Location
            'registration_province' => $car->registration_province,
            'location_details' => $car->location_details,
            
            // Features
            'test_drive_available' => $car->test_drive_available,
            'loan_available' => $car->loan_available,
            'exchange_offer' => $car->exchange_offer,
            'verified_seller' => $car->verified_seller,
            
            // Images
            'primary_image_url' => $this->getPrimaryImageUrl($car),
            'images_count' => $this->getImagesCount($car),
            
            // Metadata
            'view_count' => $car->view_count,
            'is_featured' => $car->is_featured,
            'age_in_years' => $this->calculateAgeInYears($car->manufacture_year),
            'posted_date' => $car->created_at ? $car->created_at->format('Y-m-d') : null,
            'posted_ago' => $car->created_at ? $car->created_at->diffForHumans() : null,
            
            // SEO URL
            'seo_url' => $this->generateSeoUrl($car),
        ];
    }

    /**
     * Transform car data for card views (similar cars, featured cars)
     */
    public function transformForCard(UsedCars $car): array
    {
        return [
            'id' => $car->id,
            'slug' => $car->slug,
            'brand' => $car->brand,
            'model' => $car->model,
            'variant' => $car->variant,
            'manufacture_year' => $car->manufacture_year,
            'asking_price' => $car->asking_price,
            'formatted_price' => $this->formatPrice($car->asking_price),
            'odometer_reading' => $car->odometer_reading,
            'formatted_mileage' => $this->formatMileage($car->odometer_reading),
            'fuel_type' => $car->fuel_type,
            'transmission' => $car->transmission,
            'location_details' => $car->location_details,
            'primary_image_url' => $this->getPrimaryImageUrl($car),
            'seo_url' => $this->generateSeoUrl($car),
            'verified_seller' => $car->verified_seller,
            'view_count' => $car->view_count,
        ];
    }

    /**
     * Transform car data for detailed single car view (alias for consistency)
     */
    public function transformForDetailedView(UsedCars $car): array
    {
        return $this->transformForDetails($car);
    }

    /**
     * Transform car data for detailed single car view
     */
    public function transformForDetails(UsedCars $car): array
    {
        return [
            'id' => $car->id,
            'slug' => $car->slug,
            
            // Basic Information - properly formatted brand with fallback
            'brand' => $car->brandRelation ? [
                'id' => $car->brandRelation->id,
                'name' => $car->brandRelation->name,
                'logo_path' => $car->brandRelation->logo_path,
            ] : [
                'name' => is_string($car->brand) ? $car->brand : 'Unknown Brand'
            ],
            'brand_id' => $car->brand_id,
            'model' => $car->model,
            'variant' => $car->variant,
            'manufacture_year' => $car->manufacture_year,
            'registration_year' => $car->registration_year,
            'color' => $car->color,
            
            // Body type with full details
            'body_type' => $car->bodyType ? [
                'id' => $car->bodyType->id,
                'type' => $car->bodyType->type,
            ] : null,
            
            // Brand details
            'brand_details' => $car->brandRelation ? [
                'id' => $car->brandRelation->id,
                'name' => $car->brandRelation->name,
                'description' => $car->brandRelation->description,
                'country' => $car->brandRelation->country_of_origin,
                'logo_url' => $car->brandRelation->logo_url ?? ($car->brandRelation->logo_path ? asset('storage/' . $car->brandRelation->logo_path) : null),
            ] : null,
            
            // Engine & Performance
            'fuel_type' => $car->fuel_type,
            'transmission' => $car->transmission_type,
            'transmission_details' => $car->transmission_details,
            'engine_displacement' => $car->engine_displacement,
            'engine_power_hp' => $car->engine_power_hp,
            'engine_torque_nm' => $car->engine_torque_nm,
            'engine_code' => $car->engine_code,
            'acceleration_0_100' => $car->features->acceleration_0_100 ?? null,
            'top_speed' => $car->features->top_speed ?? null,
            'acceleration_0_100' => $car->features->acceleration_0_100 ?? null,
            'top_speed' => $car->features->top_speed ?? null,
            
            // Condition & Usage
            'odometer_reading' => $car->odometer_reading,
            'formatted_mileage' => $this->formatMileage($car->odometer_reading),
            'number_of_owners' => $car->number_of_owners,
            'age_in_years' => $this->calculateAgeInYears($car->manufacture_year),
            
            // Service & History
            'service_history' => $car->service_history,
            'accident_history' => $car->accident_history,
            
            // Registration & Documentation
            'registration_province' => $car->registration_province,
            'registration_number' => $car->registration_number,
            'registration_year' => $car->registration_year,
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
            
            // Pricing & Purchase
            'asking_price' => $car->asking_price,
            'formatted_price' => $this->formatPrice($car->asking_price),
            'market_value' => $car->market_value,
            'trade_in_value' => $car->trade_in_value,
            'retail_value' => $car->retail_value,
            'price_rating' => $car->price_rating,
            'depreciation_rate' => $car->depreciation_rate,
            'negotiable' => $car->negotiable,
            'minimum_acceptable_price' => $car->minimum_acceptable_price,
            'booking_amount' => $car->booking_amount,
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
            
            // Vehicle Characteristics
            'exterior_color' => $car->exterior_color,
            'interior_color' => $car->interior_color,
            'drivetrain' => $car->drivetrain,
            'trim_level' => $car->trim_level,
            'vin' => $car->vin,
            'stock_number' => $car->stock_number,
            
            // Condition & History
            'odometer_unit' => $car->odometer_unit,
            'odometer_verified' => $car->odometer_verified,
            'ownership_type' => $car->ownership_type,
            'flood_damaged' => $car->flood_damaged,
            'fire_damaged' => $car->fire_damaged,
            'history_report_url' => $car->history_report_url,
            'last_service_date' => $car->last_service_date,
            'service_intervals_followed' => $car->service_intervals_followed,
            
            // Media - comprehensive media data
            'media' => $this->formatComprehensiveMedia($car),
            'photos' => $this->formatImages($car->photos),
            'images' => $this->formatImages($car->photos), // Alias for consistency
            'primary_image_url' => $this->getPrimaryImageUrl($car),
            'video_url' => $car->video_url,
            'documents' => $car->documents,
            'brochure_url' => $car->brochure_url,
            
            // Seller Information (from relationship) - Complete structure
            'seller' => $car->seller ? [
                'seller_type' => $car->seller->seller_type,
                'business_name' => $car->seller->business_name,
                'display_name' => $car->seller->business_name ?: $car->seller->primary_contact_person,
                'primary_contact_person' => $car->seller->primary_contact_person,
                'primary_phone' => $car->seller->primary_phone,
                'secondary_phone' => $car->seller->secondary_phone,
                'email' => $car->seller->email,
                'website' => $car->seller->website,
                'whatsapp_number' => $car->seller->whatsapp_number,
                'city' => $car->seller->city,
                'state_province' => $car->seller->state_province,
                'postal_code' => $car->seller->postal_code,
                'country' => $car->seller->country ?? 'Nepal',
                'business_address' => $car->seller->business_address,
                'verified_seller' => (bool) $car->seller->verified_seller,
                'average_rating' => (float) ($car->seller->average_rating ?? 0),
                'total_reviews' => (int) ($car->seller->total_reviews ?? 0),
                'years_in_business' => $car->seller->years_in_business ?? null,
                'total_inventory' => $car->seller->total_inventory ?? null,
                'specializations' => $car->seller->specializations ?? null,
                'showroom_visit_available' => (bool) ($car->seller->showroom_visit_available ?? true),
                'home_test_drive_available' => (bool) ($car->seller->home_test_drive_available ?? false),
                'delivery_available' => (bool) ($car->seller->delivery_available ?? false),
                'delivery_charges' => $car->seller->delivery_charges ?? null,
                'delivery_radius_km' => $car->seller->delivery_radius_km ?? null,
                'latitude' => $car->seller->latitude,
                'longitude' => $car->seller->longitude,
            ] : null,
            
            // Features (from relationship) - Complete structure matching frontend expectations
            'features' => $this->getComprehensiveFeatures($car),
            
            // Inspection Information - Complete structure
            'latest_inspection' => $car->latestInspection ? [
                'overall_condition' => (int) $car->latestInspection->overall_condition,
                'condition_grade' => $car->latestInspection->condition_grade ?? $this->getConditionGrade($car),
                'inspection_date' => $car->latestInspection->inspection_date,
                'inspection_report' => $car->latestInspection->inspection_report,
                'inspector_name' => $car->latestInspection->inspector_name,
                'inspection_type' => $car->latestInspection->inspection_type,
            ] : null,
            
            // Warranty Information - Complete structure  
            'active_warranty' => $car->activeWarranty ? [
                'warranty_type' => $car->activeWarranty->warranty_type,
                'warranty_status' => $car->activeWarranty->warranty_status ?? 'Active',
                'warranty_provider' => $car->activeWarranty->warranty_provider,
                'warranty_end_date' => $car->activeWarranty->warranty_end_date,
                'remaining_days' => $car->activeWarranty->warranty_end_date ? 
                    now()->diffInDays($car->activeWarranty->warranty_end_date, false) : null,
                'warranty_duration_months' => $car->activeWarranty->warranty_duration_months,
            ] : null,
            
            // Additional Information
            'vehicle_history_report' => $car->vehicle_history_report,
            'status' => $car->status,
            
            // Metadata
            'status' => $car->status,
            'is_featured' => $car->is_featured,
            'view_count' => $car->view_count,
            'inquiry_count' => $car->inquiry_count,
            'featured_until' => $car->featured_until,
            'published_at' => $car->published_at,
            'created_at' => $car->created_at,
            'updated_at' => $car->updated_at,
            
            // Computed fields
            'is_published' => $car->is_published,
            'seo_url' => $this->generateSeoUrl($car),
            'posted_ago' => $car->created_at->diffForHumans(),
            
            // Similar cars (will be added by controller)
            'similar_cars' => [],
        ];
    }

    /**
     * Format price with proper currency and formatting
     */
    private function formatPrice(float $price): string
    {
        if ($price >= 10000000) { // 1 Crore
            return 'NPR ' . number_format($price / 10000000, 2) . ' Cr';
        } elseif ($price >= 100000) { // 1 Lakh
            return 'NPR ' . number_format($price / 100000, 2) . ' L';
        } else {
            return 'NPR ' . number_format($price, 0);
        }
    }

    /**
     * Format mileage with proper units
     */
    private function formatMileage(int $mileage): string
    {
        if ($mileage >= 100000) {
            return number_format($mileage / 1000, 0) . 'K km';
        } else {
            return number_format($mileage) . ' km';
        }
    }

    /**
     * Calculate age in years from manufacture year
     */
    private function calculateAgeInYears(int $manufactureYear): int
    {
        return Carbon::now()->year - $manufactureYear;
    }

    /**
     * Get images count
     */
    private function getImagesCount(UsedCars $car): int
    {
        // Check photos relationship first (correct relationship name)
        if ($car->relationLoaded('photos')) {
            return $car->photos->count();
        }
        
        // Check media relationship 
        if ($car->relationLoaded('media')) {
            return $car->media->where('media_type', 'photo')->count();
        }
        
        // Check images relationship (backup)
        if ($car->relationLoaded('images')) {
            return $car->images->count();
        }
        
        return 1; // Default image count
    }

    /**
     * Format photos array
     */
    private function formatPhotos(?array $photos): array
    {
        if (empty($photos)) {
            return [asset('images/default-car.jpg')];
        }
        
        return array_map(function ($photo) {
            return is_string($photo) ? $photo : (is_array($photo) ? $photo['url'] ?? '' : '');
        }, $photos);
    }

    /**
     * Format images relationship
     */
    private function formatImages($images): array
    {
        if (!$images) {
            return [];
        }
        
        return $images->map(function ($image) {
            return [
                'id' => $image->id,
                'url' => $image->full_url ?? $image->url,
                'alt' => $image->alt_text ?? $image->alt ?? '',
                'title' => $image->title ?? '',
                'view_angle' => $image->view_angle ?? '',
                'is_primary' => $image->is_primary ?? false,
                'sort_order' => $image->sort_order ?? 0,
            ];
        })->toArray();
    }

    /**
     * Format comprehensive media data for detailed view
     */
    public function formatComprehensiveMedia(UsedCars $car): array
    {
        if (!$car->relationLoaded('media') || $car->media->isEmpty()) {
            return [
                'all' => [],
                'exterior' => [],
                'interior' => [],
                'engine' => [],
                'features' => [],
                'documents' => [],
                'videos' => []
            ];
        }

        $media = $car->media->sortBy('sort_order');
        
        return [
            'all' => $media->where('media_type', 'photo')->map(function ($photo) {
                return [
                    'id' => $photo->id,
                    'url' => $photo->full_url,
                    'title' => $photo->title,
                    'view_angle' => $photo->view_angle,
                    'is_primary' => $photo->is_primary,
                ];
            })->values(),
            'exterior' => $media->where('media_type', 'photo')
                ->whereIn('view_angle', ['front', 'rear', 'side_left', 'side_right', 'wheel', 'other'])
                ->map(function ($photo) {
                    return [
                        'id' => $photo->id,
                        'url' => $photo->full_url,
                        'title' => $photo->title,
                        'view_angle' => $photo->view_angle,
                        'is_primary' => $photo->is_primary,
                    ];
                })->values(),
            'interior' => $media->where('media_type', 'photo')
                ->whereIn('view_angle', ['interior', 'dashboard', 'trunk'])
                ->map(function ($photo) {
                    return [
                        'id' => $photo->id,
                        'url' => $photo->full_url,
                        'title' => $photo->title,
                        'view_angle' => $photo->view_angle,
                        'is_primary' => $photo->is_primary,
                    ];
                })->values(),
            'engine' => $media->where('media_type', 'photo')
                ->where('view_angle', 'engine')
                ->map(function ($photo) {
                    return [
                        'id' => $photo->id,
                        'url' => $photo->full_url,
                        'title' => $photo->title,
                        'view_angle' => $photo->view_angle,
                        'is_primary' => $photo->is_primary,
                    ];
                })->values(),
            'features' => $media->where('media_type', 'photo')
                ->where('view_angle', 'features')
                ->map(function ($photo) {
                    return [
                        'id' => $photo->id,
                        'url' => $photo->full_url,
                        'title' => $photo->title,
                        'view_angle' => $photo->view_angle,
                        'is_primary' => $photo->is_primary,
                    ];
                })->values(),
            'documents' => $media->where('media_type', 'document')
                ->map(function ($doc) {
                    return [
                        'id' => $doc->id,
                        'url' => $doc->full_url,
                        'title' => $doc->title,
                        'file_name' => $doc->file_name,
                        'file_size' => $doc->formatted_size,
                    ];
                })->values(),
            'videos' => $media->where('media_type', 'video')
                ->map(function ($video) {
                    return [
                        'id' => $video->id,
                        'url' => $video->full_url,
                        'title' => $video->title,
                        'file_size' => $video->formatted_size,
                    ];
                })->values()
        ];
    }

    /**
     * Generate SEO-friendly URL
     */
    private function generateSeoUrl(UsedCars $car): string
    {
        $brandSlug = strtolower(str_replace([' ', '&'], ['-', 'and'], $car->brand));
        $modelSlug = strtolower(str_replace([' ', '&'], ['-', 'and'], $car->model));
        
        return "/used-car/{$brandSlug}/{$modelSlug}/{$car->manufacture_year}/{$car->slug}";
    }

    /**
     * Get all image URLs for the car
     */
    private function getAllImageUrls(UsedCars $car): array
    {
        $imageUrls = [];
        
        // Get all photos from media relationship
        if ($car->relationLoaded('media') && $car->media->isNotEmpty()) {
            $photos = $car->media->where('media_type', 'photo')->sortBy('sort_order');
            foreach ($photos as $photo) {
                $imageUrls[] = $photo->full_url;
            }
        }
        
        // Fallback to photos relationship
        if (empty($imageUrls) && $car->relationLoaded('photos') && $car->photos->isNotEmpty()) {
            foreach ($car->photos->sortBy('sort_order') as $photo) {
                $imageUrls[] = $photo->full_url;
            }
        }
        
        // If no images found, return primary image or placeholder
        if (empty($imageUrls)) {
            $primaryUrl = $this->getPrimaryImageUrl($car);
            if ($primaryUrl && $primaryUrl !== asset('images/default-car.jpg')) {
                $imageUrls[] = $primaryUrl;
            } else {
                // Return placeholder
                $imageUrls[] = '/placeholder-used-car.jpg';
            }
        }
        
        return $imageUrls;
    }

    /**
     * Get primary image URL
     */
    private function getPrimaryImageUrl(UsedCars $car): string
    {
        // Check for primaryPhoto relationship first
        if ($car->relationLoaded('primaryPhoto') && $car->primaryPhoto) {
            return $car->primaryPhoto->full_url;
        }
        
        // Check for primaryImage relationship
        if ($car->relationLoaded('primaryImage') && $car->primaryImage) {
            return $car->primaryImage->full_url;
        }
        
        // Check for photos relationship
        if ($car->relationLoaded('photos') && $car->photos->isNotEmpty()) {
            $primaryPhoto = $car->photos->where('is_primary', true)->first() ?? $car->photos->first();
            return $primaryPhoto->full_url ?? asset('images/default-car.jpg');
        }
        
        // Check for images relationship (backup)
        if ($car->relationLoaded('images') && $car->images->isNotEmpty()) {
            $primaryImage = $car->images->where('is_primary', true)->first() ?? $car->images->first();
            return $primaryImage->full_url ?? asset('images/default-car.jpg');
        }
        
        // Use accessor from model
        if (method_exists($car, 'getPrimaryImageUrlAttribute')) {
            return $car->primary_image_url;
        }
        
        return asset('images/default-car.jpg');
    }

    /**
     * Transform car data for comprehensive API listing (similar to controller's complex formatting)
     */
    public function transformForComprehensiveApi(UsedCars $car, Request $request = null): array
    {
        // Get primary image using proper relationship
        $primaryImage = $car->primaryPhoto ?? $car->primaryImage ?? $car->photos?->first();
        $imageUrl = $primaryImage ? $primaryImage->full_url : '/placeholder-used-car.jpg';

        // Enhanced pricing info for used cars
        $askingPrice = $car->asking_price;
        $isNegotiable = $car->negotiable;

        // Calculate deal quality and priority score
        $dealQuality = $this->calculateDealQuality($car);
        $priorityScore = $this->calculatePriorityScore($car);

        return [
            'id' => $car->id,
            'slug' => $car->slug,
            'brand' => $car->brandRelation?->name ?? $car->brand ?? 'Unknown Brand',
            'model' => $car->model,
            'variant' => $car->variant,
            'year' => $car->manufacture_year,
            'manufacture_year' => $car->manufacture_year,
            'registrationYear' => $car->registration_year,
            
            // Enhanced pricing display similar to new cars
            'price' => $askingPrice, // Main asking price
            'asking_price' => $askingPrice,
            'formatted_price' => "NPR " . number_format($askingPrice, 0, '.', ','),
            'negotiable' => $isNegotiable,
            'pricingInfo' => [
                'mainPrice' => "NPR " . number_format($askingPrice, 0, '.', ','),
                'negotiableText' => $isNegotiable ? "Price Negotiable" : "Fixed Price",
                'priceType' => "Asking Price",
                'currency' => "NPR"
            ],

            'bodyType' => $car->bodyType?->type ?? '',
            'fuel_type' => $car->fuel_type ?? '',
            'fuelType' => $car->fuel_type ?? '',
            'transmission_type' => $car->transmission ?? '',
            'transmission' => $car->transmission ?? '',
            'exterior_color' => $car->exterior_color,
            'condition' => 'used',
            'odometer_reading' => $car->odometer_reading,
            'odometer' => $car->odometer_reading,
            'odometerText' => $car->odometer_reading ? number_format($car->odometer_reading) . ' km' : 'Not specified',
            'number_of_owners' => $car->number_of_owners,
            'owners' => $car->number_of_owners,
            'ownersText' => $car->number_of_owners ? $car->number_of_owners . ' owner' . ($car->number_of_owners > 1 ? 's' : '') : 'Not specified',
            'accident_free' => (bool) $car->accident_free,
            
            // Comprehensive quality and priority data
            'deal_quality' => $dealQuality,
            'priority_score' => $priorityScore,
            'condition_grade' => $this->getConditionGrade($car),
            'market_position' => $this->getMarketPosition($car),
            
            // Inspection data
            'latest_inspection' => $car->latestInspection ? [
                'id' => $car->latestInspection->id,
                'overall_condition' => $car->latestInspection->overall_condition,
                'condition_grade' => $car->latestInspection->condition_grade ?? $this->getConditionGrade($car),
                'inspection_date' => $car->latestInspection->inspection_date,
            ] : null,
            'inspection_status' => $car->latestInspection ? 'Inspected' : 'Not Inspected',
            
            // Warranty data
            'active_warranty' => $car->activeWarranty ? [
                'id' => $car->activeWarranty->id,
                'warranty_type' => $car->activeWarranty->warranty_type,
                'warranty_status' => $car->activeWarranty->warranty_status,
                'warranty_end_date' => $car->activeWarranty->warranty_end_date,
            ] : null,
            'warranty_status' => $car->activeWarranty ? 'Active' : 'No Warranty',
            
            'images' => $this->getAllImageUrls($car),
            'primary_image_url' => $imageUrl,
            'location' => $car->registration_province ?? 'Not specified',
            'status' => $car->status ?? 'active',
            
            // Seller comprehensive data
            'seller' => $car->seller ? [
                'id' => $car->seller->id,
                'seller_type' => $car->seller->seller_type,
                'primary_contact_person' => $car->seller->primary_contact_person,
                'primary_phone' => $car->seller->primary_phone,
                'city' => $car->seller->city,
                'state_province' => $car->seller->state_province,
                'verified_seller' => (bool) $car->seller->verified_seller ?? false,
            ] : [
                'seller_type' => $car->seller_type ?? 'individual',
                'primary_contact_person' => $car->contact_person,
                'verified_seller' => (bool) $car->verified_seller,
            ],
            
            // Unique used car features
            'verifiedSeller' => (bool) ($car->seller->verified_seller ?? $car->verified_seller ?? false),
            'autoViinduVerified' => (bool) $car->is_verified,
            'isFeatured' => (bool) $car->is_featured,
            'testDriveAvailable' => (bool) $car->test_drive_available,
            'loanAvailable' => (bool) $car->loan_available,
            'loan_available' => (bool) $car->loan_available,
            'exchangeOffer' => (bool) $car->exchange_offer,
            'exchange_offer' => (bool) $car->exchange_offer,
            
            // Seller info (backward compatibility)
            'sellerType' => $car->seller?->seller_type ?? $car->seller_type ?? 'individual',
            'contactPerson' => $car->seller?->primary_contact_person ?? $car->contact_person,
            
            // Additional info
            'viewCount' => $car->view_count ?? 0,
            'inquiryCount' => $car->inquiry_count ?? 0,
            'publishedAt' => $car->published_at?->format('M d, Y'),
            'created_at' => $car->created_at->toISOString(),
        ];
    }

    /**
     * Calculate deal quality based on market analysis
     */
    private function calculateDealQuality($car): string
    {
        if (!$car->asking_price || !$car->manufacture_year) {
            return 'Fair Deal';
        }

        $age = now()->year - $car->manufacture_year;
        $expectedPrice = $this->getExpectedPrice($car);
        
        if ($expectedPrice <= 0) {
            return 'Fair Deal';
        }

        $priceRatio = $car->asking_price / $expectedPrice;
        
        if ($priceRatio <= 0.85) return 'Great Deal';
        if ($priceRatio <= 0.95) return 'Good Deal';
        if ($priceRatio <= 1.05) return 'Fair Deal';
        if ($priceRatio <= 1.15) return 'High Price';
        return 'Overpriced';
    }

    /**
     * Calculate priority score (1-100) based on multiple factors
     */
    private function calculatePriorityScore($car): int
    {
        $score = 50; // Base score
        
        // Age factor (newer cars get higher scores)
        $age = now()->year - ($car->manufacture_year ?? now()->year);
        if ($age <= 2) $score += 20;
        elseif ($age <= 5) $score += 15;
        elseif ($age <= 8) $score += 10;
        elseif ($age <= 12) $score += 5;
        else $score -= 10;
        
        // Mileage factor
        if ($car->odometer_reading) {
            $avgMileagePerYear = $age > 0 ? $car->odometer_reading / $age : 0;
            if ($avgMileagePerYear < 10000) $score += 15;
            elseif ($avgMileagePerYear < 15000) $score += 10;
            elseif ($avgMileagePerYear < 20000) $score += 5;
            elseif ($avgMileagePerYear > 30000) $score -= 10;
        }
        
        // Ownership factor
        if ($car->number_of_owners == 1) $score += 15;
        elseif ($car->number_of_owners == 2) $score += 10;
        elseif ($car->number_of_owners >= 4) $score -= 10;
        
        // Accident history
        if ($car->accident_free) $score += 10;
        
        // Features and services
        if ($car->is_verified) $score += 10;
        if ($car->test_drive_available) $score += 5;
        if ($car->loan_available) $score += 5;
        if ($car->exchange_offer) $score += 5;
        
        // Inspection data
        if ($car->latestInspection) {
            $condition = $car->latestInspection->overall_condition ?? 5;
            $score += ($condition - 5) * 2; // Scale inspection score
        }
        
        return min(max($score, 1), 100); // Clamp between 1-100
    }

    /**
     * Get condition grade based on inspection and car details
     */
    private function getConditionGrade($car): string
    {
        if ($car->latestInspection && $car->latestInspection->condition_grade) {
            return $car->latestInspection->condition_grade;
        }
        
        // Calculate grade based on age and mileage
        $age = now()->year - ($car->manufacture_year ?? now()->year);
        $mileage = $car->odometer_reading ?? 0;
        
        $score = 10; // Start with perfect score
        
        // Age penalty
        if ($age <= 2) $score -= 0;
        elseif ($age <= 5) $score -= 1;
        elseif ($age <= 8) $score -= 2;
        elseif ($age <= 12) $score -= 3;
        else $score -= 4;
        
        // Mileage penalty (per 50k km)
        $mileagePenalty = floor($mileage / 50000);
        $score -= $mileagePenalty;
        
        // Accident penalty
        if (!$car->accident_free) $score -= 2;
        
        // Ownership penalty
        if ($car->number_of_owners > 2) $score -= 1;
        
        $score = max($score, 1); // Minimum score of 1
        
        if ($score >= 9) return 'A+';
        if ($score >= 8) return 'A';
        if ($score >= 7) return 'B+';
        if ($score >= 6) return 'B';
        if ($score >= 5) return 'C+';
        if ($score >= 4) return 'C';
        return 'D';
    }

    /**
     * Get market position
     */
    private function getMarketPosition($car): string
    {
        $dealQuality = $this->calculateDealQuality($car);
        
        switch ($dealQuality) {
            case 'Great Deal':
                return 'Below Market';
            case 'Good Deal':
                return 'Competitive';
            case 'Fair Deal':
                return 'Market Price';
            case 'High Price':
                return 'Above Market';
            case 'Overpriced':
                return 'Overpriced';
            default:
                return 'Market Price';
        }
    }

    /**
     * Get expected market price for comparison
     */
    private function getExpectedPrice($car): float
    {
        // This is a simplified calculation
        // In reality, you'd want a more sophisticated pricing model
        
        $basePrice = $car->asking_price; // Start with asking price
        $age = now()->year - ($car->manufacture_year ?? now()->year);
        
        // Depreciation rate: 15% per year for first 5 years, then 10%
        $depreciationRate = $age <= 5 ? 0.15 : 0.10;
        $totalDepreciation = min($age * $depreciationRate, 0.80); // Max 80% depreciation
        
        $marketPrice = $basePrice * (1 - $totalDepreciation);
        
        // Adjust for mileage (rough estimate)
        if ($car->odometer_reading > 0) {
            $avgMileagePerYear = $age > 0 ? $car->odometer_reading / $age : 0;
            if ($avgMileagePerYear > 20000) {
                $marketPrice *= 0.9; // 10% reduction for high mileage
            }
        }
        
        return max($marketPrice, $basePrice * 0.2); // Minimum 20% of original value
    }

    /**
     * Parse feature array from JSON or string format
     */
    private function parseFeatureArray($features): array
    {
        if (is_array($features)) {
            return $features;
        }
        
        if (is_string($features)) {
            $decoded = json_decode($features, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return $decoded;
            }
            // If not JSON, split by comma or newline
            return array_filter(array_map('trim', preg_split('/[,\n]/', $features)));
        }
        
        return [];
    }

    /**
     * Get comprehensive feature structure for frontend
     */
    private function getComprehensiveFeatures($car): ?array
    {
        if (!$car->features) {
            return [
                'safety_features' => [],
                'comfort_features' => [],
                'technology_features' => [],
                'exterior_features' => [],
                'interior_features' => [],
                'performance_features' => []
            ];
        }

        $features = $car->features;
        
        // Check if features are already in the expected format
        if (isset($features->safety_features)) {
            return [
                'safety_features' => $this->parseFeatureArray($features->safety_features ?? []),
                'comfort_features' => $this->parseFeatureArray($features->comfort_features ?? []),
                'technology_features' => $this->parseFeatureArray($features->technology_features ?? []),
                'exterior_features' => $this->parseFeatureArray($features->exterior_features ?? []),
                'interior_features' => $this->parseFeatureArray($features->interior_features ?? []),
                'performance_features' => $this->parseFeatureArray($features->performance_features ?? [])
            ];
        }
        
        // Legacy format - convert to new structure
        return [
            'safety_features' => array_merge(
                $this->parseFeatureArray($features->airbags ?? []),
                $this->parseFeatureArray($features->active_safety ?? []),
                $this->parseFeatureArray($features->adas_features ?? [])
            ),
            'comfort_features' => array_merge(
                $this->parseFeatureArray($features->ac_features ?? []),
                $this->parseFeatureArray($features->seating_features ?? [])
            ),
            'technology_features' => array_merge(
                $this->parseFeatureArray($features->infotainment_system ?? []),
                $this->parseFeatureArray($features->connectivity ?? []),
                $this->parseFeatureArray($features->navigation_system ?? [])
            ),
            'exterior_features' => $this->parseFeatureArray($features->exterior_features ?? []),
            'interior_features' => $this->parseFeatureArray($features->interior_features ?? []),
            'performance_features' => array_filter(array_merge(
                $this->parseFeatureArray($features->adas_features ?? []),
                $features->fuel_efficiency_city ? ["City: {$features->fuel_efficiency_city} km/l"] : [],
                $features->fuel_efficiency_highway ? ["Highway: {$features->fuel_efficiency_highway} km/l"] : [],
                $features->fuel_efficiency_combined ? ["Combined: {$features->fuel_efficiency_combined} km/l"] : [],
                $features->acceleration_0_100 ? ["0-100 km/h: {$features->acceleration_0_100}s"] : [],
                $features->top_speed ? ["Top Speed: {$features->top_speed} km/h"] : [],
                $features->fuel_tank_capacity ? ["Fuel Tank: {$features->fuel_tank_capacity}L"] : []
            ))
        ];
    }
}

