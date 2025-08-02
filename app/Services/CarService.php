<?php

namespace App\Services;

use App\Models\NewCars as Car;
use App\Models\Brand;
use App\Models\CarVarient;
use App\Models\Images;
use App\Models\CarContent;
use App\Models\CarDimension;
use App\Models\CarChassisSpec;
use App\Models\CarSafetyFeature;
use App\Models\CarComfortConvenience;
use App\Models\CarExteriorInterior;
use App\Models\CarTechnologyInfotainment;
use App\Models\IceEngineAndPerformance;
use App\Models\IceTransmissionAndDrivetrain;
use App\Models\IceFuelAndEmission;
use App\Models\IceWarrantyAndAssistance;
use App\Models\ElectricMotorPerformance;
use App\Models\ElectricBatteryRange;
use App\Models\ElectricWarrantyService;
use App\Models\HybridEngineMotorPerformance;
use App\Models\HybridBatteryRange;
use App\Models\HybridWarrantyService;
use App\Models\AdasFeature;
use App\Models\CarPremiumFeatureValue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class CarService
{
    /**
     * Create a new car with all related data
     */
    public function createCar(array $validatedData, $request)
    {
        DB::beginTransaction();
        
        try {
            // Handle file uploads
            $brochurePath = $this->handleBrochureUpload($request);
            $coverImagePath = $this->handleCoverImageUpload($request);

            // Generate unique slug
            $brand = Brand::findOrFail($validatedData['brand_id']);
            $slug = $this->generateUniqueSlug($brand->name, $validatedData['model']);

            // Create the car
            $car = $this->createCarRecord($validatedData, $brand, $slug, $brochurePath);

            // Create variants with all related data
            if (isset($validatedData['variants'])) {
                $this->createCarVariants($car, $validatedData['variants'], $validatedData['engine_type'], $request, $brand);
            }

            // Handle car images
            $this->handleCarImages($car, $request, $brand);

            // Set cover image as primary
            if ($coverImagePath) {
                $this->createCoverImage($car, $coverImagePath, $brand);
            }

            // Create car contents
            if (isset($validatedData['car_contents'])) {
                $this->createCarContents($car->id, $request);
            }

            DB::commit();

            return $car->load(['bodyType', 'carVarients', 'images']);

        } catch (\Exception $e) {
            DB::rollBack();
            
            // Clean up uploaded files on error
            if ($brochurePath) {
                Storage::disk('public')->delete($brochurePath);
            }
            if ($coverImagePath) {
                Storage::disk('public')->delete($coverImagePath);
            }

            throw $e;
        }
    }

    /**
     * Generate unique slug for car
     */
    private function generateUniqueSlug(string $brandName, string $model): string
    {
        $baseSlug = Str::slug($brandName . '-' . $model);
        $slug = $baseSlug;
        $counter = 1;
        
        while (Car::where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }
        
        return $slug;
    }

    /**
     * Handle brochure file upload
     */
    private function handleBrochureUpload($request): ?string
    {
        if ($request->hasFile('brochure')) {
            return $request->file('brochure')->store('new-cars/brochures', 'public');
        }
        return null;
    }

    /**
     * Handle cover image upload
     */
    private function handleCoverImageUpload($request): ?string
    {
        if ($request->hasFile('cover_image')) {
            return $request->file('cover_image')->store('new-cars/covers', 'public');
        }
        return null;
    }

    /**
     * Create the main car record
     */
    private function createCarRecord(array $data, Brand $brand, string $slug, ?string $brochurePath): Car
    {
        return Car::create([
            'model' => $data['model'],
            'brand_id' => $data['brand_id'],
            'brand' => $brand->name,
            'slug' => $slug,
            'manufacture_year' => $data['manufacture_year'],
            'manufacture_company' => $data['manufacture_company'],
            'warranty_period' => $data['warranty_period'],
            'payment_mode' => $data['payment_mode'],
            'descriptions' => $data['descriptions'],
            'car_type' => $data['engine_type'],
            'body_type_id' => $data['body_type_id'],
            'is_upcoming' => $data['is_upcoming'] ?? false,
            'launch_date' => $data['launch_date'],
            'is_featured' => $data['is_featured'] ?? false,
            'status' => $data['status'],
            'popularity_score' => $data['popularity_score'] ?? 0,
            'brochure' => $brochurePath,
        ]);
    }

    /**
     * Create car variants with all related data
     */
    private function createCarVariants(Car $car, string $variantsJson, string $engineType, $request, Brand $brand): void
    {
        $variants = json_decode($variantsJson, true);
        
        foreach ($variants as $variantData) {
            if (empty($variantData['powertrain_id'])) {
                throw new \Exception("Powertrain ID is required for variant: {$variantData['variant_name']}");
            }

            $variant = CarVarient::create([
                'car_id' => $car->id,
                'variant_name' => $variantData['variant_name'],
                'powertrain_id' => $variantData['powertrain_id'],
                'price' => $variantData['price'],
                'is_available_in_nepal' => (bool)$variantData['is_available_in_nepal'],
            ]);

            // Create all variant-related data
            $this->createVariantRelatedData($variant, $variantData, $engineType);
            $this->handleVariantColorImages($variant->id, $request, $variantData, $brand->name, $car->model);
        }
    }

    /**
     * Create all variant-related data
     */
    private function createVariantRelatedData(CarVarient $variant, array $variantData, string $engineType): void
    {
        // Create dimensions
        if (isset($variantData['dimensions'])) {
            $this->createIfNotEmpty(CarDimension::class, $variant->id, $variantData['dimensions']);
        }

        // Create chassis specs
        if (isset($variantData['chassisSpecs'])) {
            $this->createIfNotEmpty(CarChassisSpec::class, $variant->id, $variantData['chassisSpecs']);
        }

        // Create safety features
        if (isset($variantData['safetyFeatures'])) {
            $this->createIfNotEmpty(CarSafetyFeature::class, $variant->id, $variantData['safetyFeatures']);
        }

        // Create comfort features
        if (isset($variantData['comfortConveniences'])) {
            $this->createIfNotEmpty(CarComfortConvenience::class, $variant->id, $variantData['comfortConveniences']);
        }

        // Create exterior/interior features
        if (isset($variantData['exteriorInteriors'])) {
            $this->createIfNotEmpty(CarExteriorInterior::class, $variant->id, $variantData['exteriorInteriors']);
        }

        // Create technology features
        if (isset($variantData['technologyInfotainment'])) {
            $this->createIfNotEmpty(CarTechnologyInfotainment::class, $variant->id, $variantData['technologyInfotainment']);
        }

        // Create engine-specific data
        $this->createEngineSpecificData($variant->id, $engineType, $variantData);

        // Create ADAS features
        if (isset($variantData['adas_features'])) {
            $this->createIfNotEmpty(AdasFeature::class, $variant->id, $variantData['adas_features']);
        }

        // Create premium features
        if (isset($variantData['premiumFeatures'])) {
            $this->createPremiumFeatures($variant->id, $variantData['premiumFeatures']);
        }
    }

    /**
     * Helper method to create records only if data is not empty
     */
    private function createIfNotEmpty(string $modelClass, int $variantId, array $data): void
    {
        $filteredData = array_filter($data, function($value) {
            return $value !== null && $value !== '';
        });

        if (!empty($filteredData)) {
            $modelClass::create(array_merge(['variant_id' => $variantId], $filteredData));
        }
    }

    /**
     * Create engine-specific data based on type
     */
    private function createEngineSpecificData(int $variantId, string $engineType, array $variantData): void
    {
        switch ($engineType) {
            case 'ICE':
                $this->createIceEngineData($variantId, $variantData);
                break;
            case 'Electric':
                $this->createElectricMotorData($variantId, $variantData);
                break;
            case 'Hybrid':
                $this->createHybridEngineData($variantId, $variantData);
                break;
        }
    }

    /**
     * Create ICE engine data
     */
    private function createIceEngineData(int $variantId, array $variantData): void
    {
        if (isset($variantData['iceFields']['engine_performance'])) {
            $this->createIfNotEmpty(IceEngineAndPerformance::class, $variantId, $variantData['iceFields']['engine_performance']);
        }

        if (isset($variantData['iceFields']['transmission_drivetrain'])) {
            $this->createIfNotEmpty(IceTransmissionAndDrivetrain::class, $variantId, $variantData['iceFields']['transmission_drivetrain']);
        }

        if (isset($variantData['iceFields']['fuel_emissions'])) {
            $this->createIfNotEmpty(IceFuelAndEmission::class, $variantId, $variantData['iceFields']['fuel_emissions']);
        }

        if (isset($variantData['iceFields']['warranty_assistance'])) {
            $this->createIfNotEmpty(IceWarrantyAndAssistance::class, $variantId, $variantData['iceFields']['warranty_assistance']);
        }
    }

    /**
     * Create electric motor data
     */
    private function createElectricMotorData(int $variantId, array $variantData): void
    {
        if (isset($variantData['electricFields']['motor_performance'])) {
            $this->createIfNotEmpty(ElectricMotorPerformance::class, $variantId, $variantData['electricFields']['motor_performance']);
        }

        if (isset($variantData['electricFields']['battery_range'])) {
            $this->createIfNotEmpty(ElectricBatteryRange::class, $variantId, $variantData['electricFields']['battery_range']);
        }

        if (isset($variantData['electricFields']['warranty_services'])) {
            $this->createIfNotEmpty(ElectricWarrantyService::class, $variantId, $variantData['electricFields']['warranty_services']);
        }
    }

    /**
     * Create hybrid engine data
     */
    private function createHybridEngineData(int $variantId, array $variantData): void
    {
        if (isset($variantData['hybridFields']['engine_motor_performance'])) {
            $this->createIfNotEmpty(HybridEngineMotorPerformance::class, $variantId, $variantData['hybridFields']['engine_motor_performance']);
        }

        if (isset($variantData['hybridFields']['battery_range'])) {
            $this->createIfNotEmpty(HybridBatteryRange::class, $variantId, $variantData['hybridFields']['battery_range']);
        }

        if (isset($variantData['hybridFields']['warranty_services'])) {
            $this->createIfNotEmpty(HybridWarrantyService::class, $variantId, $variantData['hybridFields']['warranty_services']);
        }
    }

    /**
     * Create premium features
     */
    private function createPremiumFeatures(int $variantId, array $premiumFeatures): void
    {
        foreach ($premiumFeatures as $featureId => $value) {
            if ($value !== null && $value !== '') {
                CarPremiumFeatureValue::create([
                    'variant_id' => $variantId,
                    'premium_feature_id' => $featureId,
                    'value' => $value
                ]);
            }
        }
    }

    /**
     * Handle car images
     */
    private function handleCarImages(Car $car, $request, Brand $brand): void
    {
        if ($request->has('image_metadata')) {
            $imageMetadata = json_decode($request->image_metadata, true);
            foreach ($imageMetadata as $metadata) {
                $index = $metadata['index'];
                $fileKey = "car_images.{$index}";
                
                if ($request->hasFile($fileKey)) {
                    $file = $request->file($fileKey);
                    $imagePath = $file->store('new-cars/cars', 'public');
                    
                    $imageType = $metadata['type'];
                    
                    if (in_array($imageType, ['exterior', 'interior'])) {
                        Images::create([
                            'car_id' => $car->id,
                            'variant_id' => null,
                            'url' => $imagePath,
                            'type' => $imageType,
                            'alt_text' => $metadata['alt_text'] ?? $brand->name . ' ' . $car->model,
                            'caption' => $metadata['caption'] ?? ucfirst($imageType) . ' View',
                            'is_primary' => false,
                        ]);
                    }
                }
            }
        }
    }

    /**
     * Create cover image
     */
    private function createCoverImage(Car $car, string $coverImagePath, Brand $brand): void
    {
        Images::create([
            'car_id' => $car->id,
            'variant_id' => null,
            'url' => $coverImagePath,
            'type' => 'exterior',
            'alt_text' => $brand->name . ' ' . $car->model,
            'caption' => 'Cover Image',
            'is_primary' => true,
        ]);
    }

    /**
     * Handle car contents creation
     */
    private function createCarContents(int $carId, $request): void
    {
        $carContents = json_decode($request->car_contents, true);
        
        foreach ($carContents as $contentIndex => $contentData) {
            $content = CarContent::create([
                'car_id' => $carId,
                'type' => $contentData['type'],
                'title' => $contentData['title'],
                'content' => $contentData['description'] ?? null,
                'video_url' => $contentData['video_url'] ?? null,
                'display_order' => $contentData['display_order'] ?? 0,
            ]);

            $this->handleContentImages($content, $request, $contentIndex, $contentData);
        }
    }

    /**
     * Handle content images
     */
    private function handleContentImages(CarContent $content, $request, int $contentIndex, array $contentData): void
    {
        $contentImageKey = "content_images.{$contentIndex}";
        if ($request->has($contentImageKey)) {
            $contentImages = [];
            foreach ($request->file($contentImageKey) as $imageIndex => $imageFile) {
                $imagePath = $imageFile->store('new-cars/car-content', 'public');
                $contentImages[] = [
                    'url' => $imagePath,
                    'alt_text' => $contentData['title'] ?? 'Content image',
                ];
            }
            
            $content->update([
                'content' => array_merge($content->content ?? [], ['images' => $contentImages])
            ]);
        }
    }

    /**
     * Handle variant color images
     */
    private function handleVariantColorImages(int $variantId, $request, array $variantData, string $brandName, string $carModel): void
    {
        // Handle color images specific to this variant
        if (isset($variantData['color_images']) && is_array($variantData['color_images'])) {
            foreach ($variantData['color_images'] as $colorImageIndex => $colorImageData) {
                $fileKey = "variant_color_images.{$variantId}.{$colorImageIndex}";
                
                if ($request->hasFile($fileKey)) {
                    $file = $request->file($fileKey);
                    $imagePath = $file->store('new-cars/variants/colors', 'public');
                    
                    Images::create([
                        'car_id' => null,
                        'variant_id' => $variantId,
                        'url' => $imagePath,
                        'type' => 'color',
                        'alt_text' => $colorImageData['alt_text'] ?? $brandName . ' ' . $carModel . ' Color',
                        'caption' => $colorImageData['caption'] ?? 'Color Option',
                        'is_primary' => false,
                    ]);
                }
            }
        }
    }
}