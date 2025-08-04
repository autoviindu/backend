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

class NewCarsSeeder extends Seeder
{
    public function run(): void
    {
        $brands = ['Ford', 'Hyundai', 'Tata', 'Toyota', 'Mahindra'];
        $bodyTypes = ['SUV', 'Sedan', 'Hatchback', 'MPV', 'Pickup'];
        $powertrains = ['Petrol', 'Diesel', 'Electric', 'Hybrid'];
        $carTypes = ['ICE', 'Electric', 'Hybrid'];

        foreach ($bodyTypes as $bt)
            BodyType::firstOrCreate(['type' => $bt]);
        foreach ($powertrains as $pt)
            Powertrain::firstOrCreate(['fuel_type' => $pt]);

        $bodyTypeIds = BodyType::pluck('id')->toArray();
        $powertrainIds = Powertrain::pluck('id')->toArray();
        
        // Get brand IDs from the brands table
        $brandIds = Brand::whereIn('name', $brands)->pluck('id', 'name')->toArray();

        // --- Premium Features ---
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

            // Warranties
            if ($carType == 'ICE') {
                IceWarrantyAndAssistance::create([
                    'car_id' => $car->id,
                    'standard_vehicle_warranty' => '3 years / 100,000 km',
                    'roadside_assistance' => rand(0, 1) ? 1 : 0,
                ]);
            } elseif ($carType == 'Electric') {
                ElectricWarrantyService::create([
                    'car_id' => $car->id,
                    'standard_warranty' => '3 years / 100,000 km',
                    'battery_warranty' => '8 years / 160,000 km',
                    'roadside_assistance_available' => rand(0, 1),
                    'roadside_assistance_duration' => '3 years',
                    'free_service_count' => rand(2, 5),
                ]);
            } elseif ($carType == 'Hybrid') {
                HybridWarrantyService::create([
                    'car_id' => $car->id,
                    'vehicle_warranty' => '3 years / 100,000 km',
                    'battery_warranty' => '8 years / 160,000 km',
                    'charging_system_warranty' => '5 years / 100,000 km',
                ]);
            }

            // Showcase Image (is_primary)
            Images::create([
                'car_id' => $car->id,
                'variant_id' => null,
                'color_id' => null,
                'type' => 'showcase',
                'url' => "new-cars/pramary-car-showcase/primary_main.jpg",
                'is_primary' => true,
                'alt_text' => "Showcase image for $brandName $model",
            ]);

            // -- Variants for each car --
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
                                "text" => "Feature Highlight #$i for $model",
                                "level" => 2
                            ]
                        ],
                        [
                            "type" => "paragraph",
                            "data" => [
                                "text" => "This is a detailed description for highlight $i of the $brandName $model."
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
                    'title' => "Highlight $i: $brandName $model",
                    'content' => $editorJsContent,
                    'video_url' => null,
                    'display_order' => $i,
                ]);
                
            }

            CarContent::create([
                    'car_id' => $car->id,
                    'type' => 'video',
                    'title' => "Video: $brandName $model",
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

                // Spec Tables (by Variant)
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

                // ICE/Electric/Hybrid specific tables
                if ($carType == 'ICE') {
                    IceEngineAndPerformance::create([
                        'variant_id' => $variant->id,
                        'engine_type' => 'Inline-4',
                        'displacement_cc' => rand(1200, 2000),
                        'max_power' => rand(75, 150) . ' kW',
                        'max_torque' => rand(120, 250) . ' Nm',
                        'fuel_system' => 'MPFI',
                        'drive_modes' => 'Eco,Sport',
                    ]);
                    IceFuelAndEmission::create([
                        'variant_id' => $variant->id,
                        'fuel_type' => 'Petrol',
                        'fuel_tank_capacity' => rand(40, 55),
                        'mileage' => rand(13, 22),
                        'emission_standard' => 'BS6',
                    ]);
                    IceTransmissionAndDrivetrain::create([
                        'variant_id' => $variant->id,
                        'transmission_type' => 'Manual',
                        'number_of_gears' => rand(5, 6),
                        'drivetrain_type' => 'FWD',
                        'steering_type' => 'Electric',
                    ]);
                } elseif ($carType == 'Electric') {
                    ElectricMotorPerformance::create([
                        'variant_id' => $variant->id,
                        'motor_type' => 'PMSM',
                        'max_power' => rand(100, 150) . ' kW',
                        'max_torque' => rand(220, 360) . ' Nm',
                        'acceleration_0_100' => rand(6, 12),
                        'drive_type' => 'FWD',
                        'top_speed' => rand(140, 180),
                    ]);
                    ElectricBatteryRange::create([
                        'variant_id' => $variant->id,
                        'battery_type' => 'Lithium-ion',
                        'battery_capacity_kwh' => rand(30, 60),
                        'certified_range_km' => rand(250, 500),
                        'real_world_range_km' => rand(200, 450),
                    ]);
                    AdasFeature::create([
                        'variant_id' => $variant->id,
                        'lane_departure_warning' => rand(0, 1),
                        'adaptive_cruise_control' => rand(0, 1),
                        'forward_collision_warning' => rand(0, 1),
                    ]);
                } elseif ($carType == 'Hybrid') {
                    HybridEngineMotorPerformance::create([
                        'variant_id' => $variant->id,
                        'engine_type' => 'Petrol',
                        'engine_displacement_cc' => rand(1200, 1600),
                        'max_engine_power' => rand(70, 90) . ' kW',
                        'max_engine_torque' => rand(120, 160) . ' Nm',
                        'electric_motor_type' => 'BLDC',
                        'max_motor_power' => rand(40, 60) . ' kW',
                        'max_motor_torque' => rand(120, 150) . ' Nm',
                        'combined_output' => rand(100, 150) . ' kW',
                        'drive_type' => 'FWD',
                        'acceleration_0_100_kmh' => rand(7, 12),
                        'drive_modes' => 'Eco,Sport',
                        'hybrid_vehicle_type' => 'Mild Hybrid',
                    ]);
                    HybridBatteryRange::create([
                        'variant_id' => $variant->id,
                        'battery_type' => 'Lithium-ion',
                        'battery_capacity_kwh' => rand(1, 2),
                        'electric_only_range_km' => rand(30, 50),
                        'plug_in_charging_time' => '2 hours',
                        'charging_port' => 'Type 2',
                        'regenerative_braking' => rand(0, 1),
                        'battery_warranty' => '8 years / 160,000 km',
                    ]);
                }

                // --- Premium Feature values for each variant
                foreach ($premiumFeatures as $pf) {
                    CarPremiumFeatureValue::create([
                        'variant_id' => $variant->id,
                        'premium_feature_id' => $pf->id,
                        'value' => rand(0, 1),
                    ]);
                }

                // --- IMAGES ---
                // Exterior & Interior (variant-wise, not primary)
                foreach (['exterior', 'interior'] as $type) {
                    $count = $type === 'exterior' ? 3 : 2;
                    for ($img = 1; $img <= $count; $img++) {
                        Images::create([
                            'car_id' => $car->id,
                            'type' => $type,
                            'url' => "/new-cars/cars/car_img{$count}.jpg",
                            'is_primary' => false,
                            'alt_text' => "Variant $variantName, $type image $img",
                        ]);
                        Images::create([
                            'car_id' => $car->id,
                            'type' => 'video',
                            'url' => "https://www.youtube.com/watch?v=MGwiCtsbB6k&list=RDMGwiCtsbB6k&start_radio=1",
                            'is_primary' => false,
                            'alt_text' => "Video",
                        ]);
                    }
                }

                // Colors for each variant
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
                            'alt_text' => "Variant $variantName, color $color, image $img",
                        ]);
                    }
                }
            }
        }
    }
}