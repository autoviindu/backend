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
use App\Models\CarContent;
use Illuminate\Database\Eloquent\Collection;

class SingleTestCarSeeder extends Seeder
{
    public function run(): void
    {
        // Get required IDs
        $brand = Brand::where('name', 'Toyota')->first();
        $bodyType = BodyType::where('type', 'SUV')->first();
        $powertrains = Powertrain::all();
        $premiumFeatures = PremiumFeature::all();

        if (!$brand || !$bodyType) {
            $this->command->error('Required brand or body type not found!');
            return;
        }

        // Create the main car
        $car = NewCars::create([
            'brand_id' => $brand->id,
            'model' => 'Test Model X1',
            'slug' => 'toyota-test-model-x1-' . time(),
            'body_type_id' => $bodyType->id,
            'car_type' => 'ICE',
            'manufacture_year' => 2024,
            'manufacture_company' => 'Test Motors',
            'descriptions' => 'This is a comprehensive test car with all features for testing our system.',
            'warranty_period' => '5 Years/100,000 km',
            'payment_mode' => 'Cash, Finance, Lease',
            'brochure' => null,
            'is_upcoming' => false,
            'launch_date' => now(),
            'popularity_score' => 85,
            'is_featured' => true,
            'status' => 'published',
        ]);

        $this->command->info("Created car: {$car->brand->name} {$car->model}");

        // Create showcase image
        Images::create([
            'car_id' => $car->id,
            'variant_id' => null,
            'color_id' => null,
            'type' => 'showcase',
            'url' => "new-cars/primary-car-showcase/test-car-main.jpg",
            'is_primary' => true,
            'alt_text' => "Showcase image for {$car->brand->name} {$car->model}",
        ]);

        // Create variants
        $this->createVariants($car, $powertrains, $premiumFeatures);

        $this->command->info('Single test car seeded successfully!');
    }

    private function createVariants(NewCars $car, Collection $powertrains, Collection $premiumFeatures): void
    {
        $variant = CarVarient::create([
            'car_id' => $car->id,
            'variant_name' => 'Premium Variant',
            'price' => 3500000,
            'is_available_in_nepal' => true,
            'powertrain_id' => $powertrains->where('fuel_type', 'Petrol')->first()->id,
        ]);

        $this->command->info("Created variant: {$variant->variant_name}");

        // Create specifications
        $this->createSpecifications($variant);

        // Create premium feature values
        foreach ($premiumFeatures as $pf) {
            CarPremiumFeatureValue::create([
                'variant_id' => $variant->id,
                'premium_feature_id' => $pf->id,
                'value' => rand(0, 1),
            ]);
        }

        // Create images
        $this->createImages($variant);

        // Create colors
        $this->createColors($variant);

        // Create content
        $this->createContent($car);
    }

    private function createSpecifications(CarVarient $variant): void
    {
        CarDimension::create([
            'variant_id' => $variant->id,
            'overall_length' => 4200,
            'overall_width' => 1800,
            'overall_height' => 1600,
            'wheelbase' => 2650,
            'ground_clearance' => 180,
            'boot_space' => 500,
            'seating_capacity' => 5,
            'kerb_weight' => 1450,
            'turning_radius' => 5.5,
            'gross_vehicle_weight' => 1950,
        ]);

        CarChassisSpec::create([
            'variant_id' => $variant->id,
            'front_suspension' => 'MacPherson Strut',
            'rear_suspension' => 'Multi-link',
            'front_brake_type' => 'Ventilated Disc',
            'rear_brake_type' => 'Disc',
            'tyre_size' => '205/65 R16',
            'wheel_type' => 'Alloy',
            'spare_tyre' => 'Space Saver',
        ]);

        CarSafetyFeature::create([
            'variant_id' => $variant->id,
            'airbags_count' => 6,
            'abs_ebd' => true,
            'rear_parking_sensors' => true,
            'isofix_child_seat_mounts' => true,
            'seat_belt_reminder' => 'All',
            'central_locking' => true,
            'safety_rating' => 5,
        ]);

        CarComfortConvenience::create([
            'variant_id' => $variant->id,
            'power_windows_front' => true,
            'power_windows_rear' => true,
            'air_conditioning' => 'Automatic',
            'remote_central_locking' => true,
            'steering_adjustment' => 'Tilt',
            'electric_orvm' => true,
            'rear_defogger' => true,
            'cabin_lamps' => true,
            'adjustable_headrests' => true,
            'split_folding_seat_60_40' => true,
        ]);

        CarExteriorInterior::create([
            'variant_id' => $variant->id,
            'headlamps' => 'LED',
            'tail_lamps' => 'LED',
            'interior_color_scheme' => 'Black',
            'fabric_upholstery' => false,
        ]);

        CarTechnologyInfotainment::create([
            'variant_id' => $variant->id,
            'touchscreen_display_size' => 8,
            'audio_system_speakers' => 6,
            'bluetooth_usb_aux' => true,
            'android_auto_apple_carplay' => 'Wired',
            'digital_instrument_cluster' => 'Semi Digital',
        ]);
    }

    private function createImages(CarVarient $variant): void
    {
        $imageTypes = ['exterior', 'interior'];
        foreach ($imageTypes as $type) {
            $count = $type === 'exterior' ? 3 : 2;
            for ($img = 1; $img <= $count; $img++) {
                Images::create([
                    'car_id' => $variant->car_id,
                    'variant_id' => $variant->id,
                    'color_id' => null,
                    'type' => $type,
                    'url' => "new-cars/cars/{$variant->id}_{$type}_img{$img}.jpg",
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

    private function createColors(CarVarient $variant): void
    {
        $colorOptions = [
            '#FF0000', // Red
            '#0000FF', // Blue
            '#FFFFFF', // White
            '#000000', // Black
        ];

        foreach ($colorOptions as $color) {
            $colorRow = CarVarientColors::create([
                'variant_id' => $variant->id,
                'color_code' => json_encode([$color]),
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

    private function createContent(NewCars $car): void
    {
        $contentData = [
            [
                'type' => 'text',
                'title' => 'Overview',
                'content' => 'Complete overview of the Test Model X1 with comprehensive features',
                'display_order' => 1,
            ],
            [
                'type' => 'text',
                'title' => 'Performance',
                'content' => 'Outstanding performance with advanced engine technology',
                'display_order' => 2,
            ],
            [
                'type' => 'text',
                'title' => 'Safety',
                'content' => 'Top-tier safety features for maximum protection',
                'display_order' => 3,
            ],
        ];

        foreach ($contentData as $content) {
            CarContent::create([
                'car_id' => $car->id,
                'type' => $content['type'],
                'title' => $content['title'],
                'content' => $content['content'],
                'video_url' => null,
                'display_order' => $content['display_order'],
            ]);
        }
    }
}