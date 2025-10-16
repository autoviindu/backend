<?php

namespace Database\Seeders;

use App\Models\Images;
use Illuminate\Database\Seeder;
use App\Models\NewCars;
use App\Models\CarVarient;
use App\Models\CarVarientColors;
use App\Models\BodyType;
use App\Models\Powertrain;
use App\Models\Brand;
use App\Models\CarDimension;
use App\Models\CarChassisSpec;
use App\Models\CarSafetyFeature;
use App\Models\CarComfortConvenience;
use App\Models\CarExteriorInterior;
use App\Models\CarTechnologyInfotainment;
use App\Models\PremiumFeature;
use App\Models\CarPremiumFeatureValue;
use App\Models\ElectricBatteryRange;
use App\Models\ElectricMotorPerformance;
use App\Models\ElectricWarrantyService;
use App\Models\HybridBatteryRange;
use App\Models\HybridEngineMotorPerformance;
use App\Models\HybridWarrantyService;
use App\Models\IceEngineAndPerformance;
use App\Models\IceFuelAndEmission;
use App\Models\IceTransmissionAndDrivetrain;
use App\Models\IceWarrantyAndAssistance;
use App\Models\AdasFeature;
use App\Models\CarContent;
use Illuminate\Database\Eloquent\Collection;

class NewCarsSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedBodyTypes();
        $this->seedPowertrains();
        $this->seedPremiumFeatures();
        $this->seedCars();
    }

    private function seedBodyTypes(): void
    {
        $bodyTypes = [
            ['type' => 'SUV', 'slug' => 'suv'],
            ['type' => 'Sedan', 'slug' => 'sedan'],
            ['type' => 'Hatchback', 'slug' => 'hatchback'],
            ['type' => 'MPV', 'slug' => 'mpv'],
            ['type' => 'Pickup', 'slug' => 'pickup'],
        ];
        foreach ($bodyTypes as $bt) {
            BodyType::firstOrCreate(
                ['type' => $bt['type']],
                array_merge($bt, [
                    'description' => ucfirst($bt['type']) . ' body type',
                    'is_active' => true,
                    'status' => 'active'
                ])
            );
        }
    }

    private function seedPowertrains(): void
    {
        $powertrains = [
            ['fuel_type' => 'Petrol', 'display_name' => 'Petrol', 'engine_category' => 'ICE'],
            ['fuel_type' => 'Diesel', 'display_name' => 'Diesel', 'engine_category' => 'ICE'],
            ['fuel_type' => 'Electric', 'display_name' => 'Electric', 'engine_category' => 'Electric'],
            ['fuel_type' => 'Hybrid', 'display_name' => 'Hybrid', 'engine_category' => 'Hybrid'],
        ];
        foreach ($powertrains as $pt) {
            Powertrain::firstOrCreate(
                ['fuel_type' => $pt['fuel_type']],
                array_merge($pt, [
                    'description' => $pt['fuel_type'] . ' powertrain',
                    'is_active' => true
                ])
            );
        }
    }

    private function seedPremiumFeatures(): void
    {
        $featureDefs = [
            [
                'category' => 'Safety',
                'feature_name' => 'Blind Spot',
                'data_type' => 'boolean',
                'svg_image_location' => 'svgFiles/svg_image_location1.jpg'
            ],
            [
                'category' => 'Tech',
                'feature_name' => 'Heads Up Display',
                'data_type' => 'boolean',
                'svg_image_location' => 'svgFiles/svg_image_location2.jpg'
            ],
            [
                'category' => 'Comfort',
                'feature_name' => 'Massage Seats',
                'data_type' => 'boolean',
                'svg_image_location' => 'svgFiles/svg_image_location3.jpg'
            ],
        ];
        foreach ($featureDefs as $def) {
            PremiumFeature::firstOrCreate([
                'category' => $def['category'],
                'feature_name' => $def['feature_name'],
            ], [
                'data_type' => $def['data_type'],
                'svg_image_location' => $def['svg_image_location']
            ]);
        }
    }

    private function seedCars(): void
    {
        $brands = ['Ford', 'Hyundai', 'Tata', 'Toyota', 'Mahindra'];
        $carTypes = ['ICE', 'Electric', 'Hybrid'];
        $brandIds = Brand::whereIn('name', $brands)->pluck('id', 'name')->toArray();
        $bodyTypeIds = BodyType::pluck('id')->toArray();
        $powertrainIds = Powertrain::pluck('id')->toArray();
        $premiumFeatures = PremiumFeature::all();

        $allPairs = [];
        for ($i = 1; $i <= 100; $i++) {
            foreach ($brands as $brand) {
                $allPairs[] = [$brand, "Model-" . $i];
            }
        }
        shuffle($allPairs); // Randomize order

        // Pick up to N cars (if you want 100 cars):
        $totalCars = 100;
        $pickedPairs = array_slice($allPairs, 0, $totalCars);

        foreach ($pickedPairs as [$brandName, $model]) {
            $slug = strtolower("$brandName-$model");
            $carType = $carTypes[array_rand($carTypes)];
            
            // Get the brand_id from the brandIds array
            $brandId = $brandIds[$brandName] ?? null;
            
            // Skip if brand doesn't exist in database
            if (!$brandId) {
                continue;
            }
            
            $car = NewCars::create([
                'brand_id' => $brandId,
                'model' => $model,
                'slug' => $slug,
                'body_type_id' => $bodyTypeIds[array_rand($bodyTypeIds)],
                'car_type' => $carType,
                'manufacture_year' => rand(2020, 2024),
                'manufacture_company' => $brandName . " Motors",
                'descriptions' => 'Sample car for seeding.',
                'warranty_period' => rand(2, 5) . ' years / 100,000 km',
                'payment_mode' => 'Cash',
                'brochure' => null,
                'is_upcoming' => rand(0, 1),
                'launch_date' => now()->addDays(rand(1, 100)),
                'popularity_score' => rand(1000, 9999),
                'is_featured' => rand(0, 1),
            ]);

            $this->seedWarranties($car, $carType);
            $this->seedShowcaseImage($car);
            $this->seedVariants($car, $carType, $powertrainIds, $premiumFeatures);
        }
    }

    private function seedWarranties(NewCars $car, string $carType): void
    {
        // Note: Warranties are now associated with variants, not cars directly
        // This method is kept for backward compatibility but doesn't create warranty records directly
    }

    private function seedShowcaseImage(NewCars $car): void
    {
        Images::create([
            'car_id' => $car->id,
            'variant_id' => null,
            'color_id' => null,
            'type' => 'showcase',
            'url' => "new-cars/primary-car-showcase/primary_main.jpg",
            'is_primary' => true,
            'alt_text' => "Showcase image for {$car->brand->name} {$car->model}",
        ]);
    }

    private function seedVariants(NewCars $car, string $carType, array $powertrainIds, Collection $premiumFeatures): void
    {
        $basePrice = rand(2000000, 2300000);
        $midPrice = $basePrice + rand(100000, 400000);
        $topPrice = $midPrice + rand(100000, 400000);
        $variantNames = ['Base', 'Mid', 'Top'];
        $variantPrices = [$basePrice, $midPrice, $topPrice];

        for ($i = 1; $i <= 5; $i++) {
            $editorJsContent = json_encode([
                "blocks" => [
                    [
                        "type" => "header",
                        "data" => [
                            "text" => "Feature Highlight #$i for {$car->model}",
                            "level" => 2
                        ]
                    ],
                    [
                        "type" => "paragraph",
                        "data" => [
                            "text" => "This is a detailed description for highlight $i of the {$car->brand->name} {$car->model}."
                        ]
                    ],
                    [
                        "type" => "image",
                        "data" => [
                            "file" => [
                                "url" => "/storage/new-cars/car-content/image-car.jpg"
                            ],
                            "caption" => "Highlight $i image"
                        ]
                    ]
                ]
            ]);
            CarContent::create([
                'car_id' => $car->id,
                'type' => 'text',
                'title' => "Highlight $i: {$car->brand->name} {$car->model}",
                'content' => $editorJsContent,
                'video_url' => null,
                'display_order' => $i,
            ]);
        }

        CarContent::create([
            'car_id' => $car->id,
            'type' => 'video',
            'title' => "Video: {$car->brand->name} {$car->model}",
            'content' => null,
            'video_url' => "https://www.youtube.com/watch?v=MGwiCtsbB6k&list=RDMGwiCtsbB6k&start_radio=1",
            'display_order' => 6,
        ]);

        foreach ($variantNames as $vIndex => $variantName) {
            $variant = CarVarient::create([
                'car_id' => $car->id,
                'variant_name' => $variantName,
                'price' => $variantPrices[$vIndex],
                'is_available_in_nepal' => rand(0, 1),
                'powertrain_id' => $powertrainIds[array_rand($powertrainIds)],
            ]);

            $this->seedSpecTables($variant);
            $this->seedPremiumFeatureValues($variant, $premiumFeatures);
            $this->seedImages($variant);
            $this->seedColors($variant);
        }
    }

    private function seedSpecTables(CarVarient $variant): void
    {
        CarDimension::create([
            'variant_id' => $variant->id,
            'overall_length' => rand(4000, 4700),
            'overall_width' => rand(1700, 1900),
            'overall_height' => rand(1500, 1750),
            'wheelbase' => rand(2500, 2700),
            'ground_clearance' => rand(170, 210),
            'boot_space' => rand(340, 500),
            'seating_capacity' => rand(5, 7),
            'kerb_weight' => rand(1100, 1600),
            'turning_radius' => rand(5, 6),
            'gross_vehicle_weight' => rand(1500, 2200),
        ]);
        CarChassisSpec::create([
            'variant_id' => $variant->id,
            'front_suspension' => 'MacPherson Strut',
            'rear_suspension' => 'Torsion Beam',
            'front_brake_type' => 'Disc',
            'rear_brake_type' => 'Drum',
            'tyre_size' => '205/65 R16',
            'wheel_type' => 'Alloy',
            'spare_tyre' => 'Space Saver',
        ]);
        CarSafetyFeature::create([
            'variant_id' => $variant->id,
            'airbags_count' => rand(2, 6),
            'abs_ebd' => rand(0, 1),
            'rear_parking_sensors' => rand(0, 1),
            'isofix_child_seat_mounts' => rand(0, 1),
            'seat_belt_reminder' => rand(0, 1) ? 'All' : 'Front',
            'central_locking' => rand(0, 1),
            'safety_rating' => rand(3, 5),
        ]);
        CarComfortConvenience::create([
            'variant_id' => $variant->id,
            'power_windows_front' => rand(0, 1),
            'power_windows_rear' => rand(0, 1),
            'air_conditioning' => rand(0, 1) ? 'Automatic' : 'Manual',
            'remote_central_locking' => rand(0, 1),
            'steering_adjustment' => rand(0, 1) ? 'Tilt' : 'Telescopic',
            'electric_orvm' => rand(0, 1),
            'rear_defogger' => rand(0, 1),
            'cabin_lamps' => rand(0, 1),
            'adjustable_headrests' => rand(0, 1),
            'split_folding_seat_60_40' => rand(0, 1),
        ]);
        CarExteriorInterior::create([
            'variant_id' => $variant->id,
            'headlamps' => rand(0, 1) ? 'LED' : 'Halogen',
            'tail_lamps' => rand(0, 1) ? 'LED' : 'Conventional',
            'interior_color_scheme' => rand(0, 1) ? 'Black' : 'Beige',
            'fabric_upholstery' => rand(0, 1),
        ]);
        CarTechnologyInfotainment::create([
            'variant_id' => $variant->id,
            'touchscreen_display_size' => rand(7, 10),
            'audio_system_speakers' => rand(4, 8),
            'bluetooth_usb_aux' => rand(0, 1),
            'android_auto_apple_carplay' => rand(0, 1) ? 'Wired' : 'Wireless',
            'digital_instrument_cluster' => rand(0, 1) ? 'Semi Digital' : 'Full Digital',
        ]);
    }

    private function seedPremiumFeatureValues(CarVarient $variant, Collection $premiumFeatures): void
    {
        foreach ($premiumFeatures as $pf) {
            CarPremiumFeatureValue::create([
                'variant_id' => $variant->id,
                'premium_feature_id' => $pf->id,
                'value' => rand(0, 1),
            ]);
        }
    }

    private function seedImages(CarVarient $variant): void
    {
        foreach (['exterior', 'interior'] as $type) {
            $count = $type === 'exterior' ? 3 : 2;
            for ($img = 1; $img <= $count; $img++) {
                Images::create([
                    'car_id' => $variant->car_id,
                    'variant_id' => $variant->id,
                    'color_id' => null,
                    'type' => $type,
                    'url' => "/new-cars/cars/{$variant->id}_{$type}_img{$img}.jpg",
                    'is_primary' => false,
                    'alt_text' => "Variant {$variant->variant_name}, $type image $img",
                ]);
            }
        }

        Images::create([
            'car_id' => $variant->car_id,
            'variant_id' => $variant->id,
            'color_id' => null,
            'type' => 'video',
            'url' => 'https://www.youtube.com/watch?v=example',
        ]);
    }

    private function seedColors(CarVarient $variant): void
    {
        $colorOptions = [
            '#FF0000', // Red
            '#0000FF', // Blue
            '#FFFFFF', // White
            '#000000', // Black
            '#FFFF00', // Yellow
        ];
        $colorCount = rand(1, 2);
        $pickedColors = array_rand(array_flip($colorOptions), $colorCount);
        if (!is_array($pickedColors))
            $pickedColors = [$pickedColors];

        foreach ($pickedColors as $color) {
            $colorRow = CarVarientColors::create([
                'variant_id' => $variant->id,
                'color_code' => json_encode([$color]), // One color per row
            ]);
            for ($img = 1; $img <= 2; $img++) {
                Images::create([
                    'variant_id' => $variant->id,
                    'color_id' => $colorRow->id,
                    'type' => 'color',
                    'url' => "new-cars/colors/{$variant->id}_color_" . str_replace('#', '', $color) . "_$img.jpg",
                    'is_primary' => false,
                    'alt_text' => "Variant {$variant->variant_name}, color $color, image $img",
                ]);
            }
        }
    }
}
