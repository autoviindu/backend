<?php

namespace Database\Seeders;

use App\Models\Images;
use Illuminate\Database\Seeder;
use App\Models\UsedCars;
use App\Models\BodyType;
use App\Models\Brand;
use Faker\Factory as Faker;

class UsedCarsSeeder extends Seeder
{
    public function run(): void
    {
        $faker = Faker::create();
        
        // Get existing brands and body types
        $brands = Brand::all();
        $bodyTypes = BodyType::all();
        
        if ($brands->isEmpty() || $bodyTypes->isEmpty()) {
            $this->command->error('Please run Brand and BodyType seeders first');
            return;
        }

        $fuelTypes = ['Petrol', 'Diesel', 'Electric', 'Hybrid'];
        $transmissions = ['Manual', 'Automatic', 'CVT', 'Semi-Automatic'];
        $powertrains = ['FWD', 'RWD', 'AWD', '4WD'];
        $sellerTypes = ['Individual', 'Dealer', 'Showroom'];
        $provinces = [
            'Province 1', 'Madhesh Province', 'Bagmati Province', 
            'Gandaki Province', 'Lumbini Province', 'Karnali Province', 
            'Sudurpashchim Province'
        ];
        
        $models = [
            'Toyota' => ['Corolla', 'Camry', 'Prius', 'RAV4', 'Highlander', 'Innova', 'Fortuner'],
            'Honda' => ['Civic', 'Accord', 'CR-V', 'Pilot', 'City', 'Jazz', 'BR-V'],
            'Hyundai' => ['Elantra', 'Sonata', 'Tucson', 'Santa Fe', 'i20', 'Creta', 'Venue'],
            'Tata' => ['Nexon', 'Harrier', 'Safari', 'Altroz', 'Tigor', 'Punch', 'Tiago'],
            'Mahindra' => ['XUV700', 'Scorpio', 'Thar', 'Bolero', 'XUV300', 'Marazzo'],
        ];

        $colors = [
            'White', 'Black', 'Silver', 'Red', 'Blue', 'Grey', 'Brown', 'Green', 'Yellow', 'Orange'
        ];

        $this->command->info('Creating 150 used cars...');

        // Create 150 used cars
        for ($i = 1; $i <= 150; $i++) {
            $brand = $brands->random();
            $brandModels = $models[$brand->name] ?? ['Model ' . $i];
            $model = $faker->randomElement($brandModels);
            $bodyType = $bodyTypes->random();
            $fuelType = $faker->randomElement($fuelTypes);
            $transmission = $faker->randomElement($transmissions);
            $powertrain = $faker->randomElement($powertrains);
            $sellerType = $faker->randomElement($sellerTypes);
            $province = $faker->randomElement($provinces);
            $color = $faker->randomElement($colors);
            
            // Generate realistic years (2015-2023 for used cars)
            $manufactureYear = $faker->numberBetween(2015, 2023);
            $registrationYear = $faker->numberBetween($manufactureYear, 2024);
            
            // Generate realistic mileage based on car age
            $carAge = 2024 - $manufactureYear;
            $baseKmPerYear = $faker->numberBetween(10000, 25000);
            $odometerReading = $carAge * $baseKmPerYear + $faker->numberBetween(-5000, 10000);
            $odometerReading = max(1000, $odometerReading); // Minimum 1000 km
            
            // Generate realistic pricing based on brand, year, and mileage
            $basePrice = $this->getBasePriceForBrand($brand->name, $bodyType->type);
            $depreciationFactor = 1 - ($carAge * 0.12); // 12% depreciation per year
            $mileageFactor = 1 - ($odometerReading / 500000 * 0.1); // Slight reduction for high mileage
            $askingPrice = $basePrice * $depreciationFactor * $mileageFactor;
            $askingPrice = max(300000, $askingPrice); // Minimum price
            $askingPrice = round($askingPrice, -3); // Round to nearest thousand
            
            $numberOfOwners = $faker->numberBetween(1, min(4, $carAge + 1));
            
            $slug = strtolower($brand->name . '-' . str_replace(' ', '-', $model) . '-' . $manufactureYear . '-' . $i);
            
            // Generate service history
            $serviceHistory = [];
            $serviceCount = $faker->numberBetween(1, min(8, $carAge * 2));
            for ($s = 0; $s < $serviceCount; $s++) {
                $serviceHistory[] = [
                    'date' => $faker->dateTimeBetween('-' . $carAge . ' years', 'now')->format('Y-m-d'),
                    'type' => $faker->randomElement(['Regular Service', 'Major Service', 'Oil Change', 'Brake Service', 'Engine Tune-up']),
                    'mileage' => $faker->numberBetween(1000, $odometerReading),
                    'cost' => $faker->numberBetween(2000, 25000),
                    'service_center' => $faker->company . ' Service Center'
                ];
            }
            
            // Generate accident history (30% chance of having accidents)
            $accidentHistory = [];
            if ($faker->boolean(30)) {
                $accidentCount = $faker->numberBetween(1, 2);
                for ($a = 0; $a < $accidentCount; $a++) {
                    $accidentHistory[] = [
                        'date' => $faker->dateTimeBetween('-' . $carAge . ' years', 'now')->format('Y-m-d'),
                        'type' => $faker->randomElement(['Minor', 'Moderate', 'Major']),
                        'description' => $faker->sentence(),
                        'repair_cost' => $faker->numberBetween(5000, 100000),
                        'insurance_claim' => $faker->boolean(70)
                    ];
                }
            }
            
            // Generate features
            $safetyFeatures = $faker->randomElements([
                'ABS', 'EBD', 'Airbags', 'Parking Sensors', 'Reverse Camera', 
                'ESP', 'Hill Hold Control', 'ISOFIX', 'Seatbelt Reminder'
            ], $faker->numberBetween(2, 6));
            
            $comfortFeatures = $faker->randomElements([
                'Power Windows', 'Central Locking', 'Power Steering', 'Air Conditioning',
                'Music System', 'Bluetooth', 'USB Charging', 'Alloy Wheels',
                'Leather Seats', 'Sunroof', 'Cruise Control'
            ], $faker->numberBetween(3, 8));
            
            $financePartners = [];
            if ($faker->boolean(70)) { // 70% have finance options
                $partnerCount = $faker->numberBetween(1, 3);
                $allPartners = ['Nepal Bank', 'Rastriya Banijya Bank', 'NIC Asia Bank', 'Everest Bank', 'Standard Chartered', 'Himalayan Bank'];
                $financePartners = $faker->randomElements($allPartners, $partnerCount);
            }
            
            $usedCar = UsedCars::create([
                'brand_id' => $brand->id,
                'brand' => $brand->name,
                'model' => $model,
                'variant' => $faker->optional(0.7)->randomElement(['Base', 'Mid', 'Top', 'Limited', 'Sport']),
                'slug' => $slug,
                'manufacture_year' => $manufactureYear,
                'registration_year' => $registrationYear,
                'registration_province' => $province,
                'registration_number' => $faker->unique()->regexify('[A-Z]{2}[0-9]{2}[A-Z]{2}[0-9]{4}'),
                'color' => $color,
                'body_type_id' => $bodyType->id,
                'powertrain' => $powertrain,
                'transmission' => $transmission,
                'fuel_type' => $fuelType,
                'odometer_reading' => $odometerReading,
                'service_history' => $serviceHistory,
                'accident_history' => $accidentHistory,
                'number_of_owners' => $numberOfOwners,
                'insurance_validity' => $faker->dateTimeBetween('now', '+2 years'),
                'road_tax_validity' => $faker->dateTimeBetween('now', '+1 year'),
                'billbook_available' => $faker->boolean(85),
                'noc_available' => $faker->boolean(90),
                'test_drive_available' => $faker->boolean(80),
                'asking_price' => $askingPrice,
                'negotiable' => $faker->boolean(75),
                'payment_mode' => $faker->randomElement(['Cash', 'Finance', 'Both']),
                'loan_available' => !empty($financePartners),
                'finance_partners' => $financePartners,
                'booking_amount' => $faker->optional(0.6)->numberBetween(10000, 100000),
                'exchange_offer' => $faker->boolean(40),
                'exchange_details' => $faker->optional(0.4)->sentence(),
                'ac_features' => [
                    'type' => $faker->randomElement(['Manual', 'Automatic', 'Climate Control']),
                    'cooling' => $faker->boolean(95),
                    'heating' => $faker->boolean(60),
                    'rear_ac' => $faker->boolean(30)
                ],
                'infotainment_features' => [
                    'touchscreen' => $faker->boolean(70),
                    'screen_size' => $faker->optional(0.7)->randomElement(['7 inch', '8 inch', '9 inch', '10 inch']),
                    'bluetooth' => $faker->boolean(85),
                    'usb' => $faker->boolean(90),
                    'aux' => $faker->boolean(80),
                    'android_auto' => $faker->boolean(50),
                    'apple_carplay' => $faker->boolean(45)
                ],
                'steering_features' => [
                    'type' => $faker->randomElement(['Manual', 'Power', 'Electric']),
                    'adjustment' => $faker->randomElement(['Tilt', 'Tilt & Telescopic', 'Fixed']),
                    'controls' => $faker->boolean(60)
                ],
                'safety_features' => $safetyFeatures,
                'comfort_convenience_features' => $comfortFeatures,
                'photos' => [
                    "used-cars/car-{$i}/exterior-1.jpg",
                    "used-cars/car-{$i}/exterior-2.jpg",
                    "used-cars/car-{$i}/interior-1.jpg",
                    "used-cars/car-{$i}/interior-2.jpg",
                ],
                'video_url' => $faker->optional(0.3)->url(),
                'documents' => [
                    "used-cars/car-{$i}/registration.pdf",
                    "used-cars/car-{$i}/insurance.pdf",
                ],
                'brochure_url' => $faker->optional(0.4)->url(),
                'seller_type' => $sellerType,
                'location_details' => $faker->address,
                'contact_person' => $faker->name,
                'contact_phone' => $faker->phoneNumber,
                'contact_email' => $faker->optional(0.8)->email,
                'showroom_visit_available' => $sellerType !== 'Individual',
                'home_test_drive_available' => $faker->boolean(20),
                'latitude' => $faker->latitude(26.0, 30.5), // Nepal latitude range
                'longitude' => $faker->longitude(80.0, 88.5), // Nepal longitude range
                'average_rating' => $faker->optional(0.6)->randomFloat(2, 3.0, 5.0),
                'total_reviews' => $faker->optional(0.6)->numberBetween(0, 25),
                'verified_seller' => $faker->boolean(60),
                'is_verified' => $faker->boolean(30), // AutoViindu verified
                'verified_at' => $faker->optional(0.3)->dateTimeBetween('-1 year', 'now'),
                'verification_badge_url' => $faker->optional(0.3)->imageUrl(200, 100, 'business', true, 'Verified'),
                'vehicle_history_report' => $faker->optional(0.4)->paragraph(),
                'description' => $faker->paragraphs(3, true),
                'status' => $faker->randomElement(['published', 'published', 'published', 'draft']), // 75% published
                'is_featured' => $faker->boolean(15), // 15% featured
                'view_count' => $faker->numberBetween(0, 500),
                'inquiry_count' => $faker->numberBetween(0, 25),
                'featured_until' => $faker->optional(0.15)->dateTimeBetween('now', '+3 months'),
                'published_at' => $faker->dateTimeBetween('-2 years', 'now'),
            ]);

            // Create images for the used car (similar to new cars structure)
            // Primary showcase image
            Images::create([
                'car_id' => $usedCar->id,
                'variant_id' => null,
                'color_id' => null,
                'type' => 'used',
                'url' => "used-cars/car-{$i}/showcase.jpg",
                'is_primary' => true,
                'alt_text' => "Showcase image for {$brand->name} {$model}",
            ]);

            // Additional exterior images
            for ($img = 1; $img <= 3; $img++) {
                Images::create([
                    'car_id' => $usedCar->id,
                    'variant_id' => null,
                    'color_id' => null,
                    'type' => 'used',
                    'url' => "used-cars/car-{$i}/exterior-{$img}.jpg",
                    'is_primary' => false,
                    'alt_text' => "{$brand->name} {$model} exterior image {$img}",
                ]);
            }

            // Interior images
            for ($img = 1; $img <= 2; $img++) {
                Images::create([
                    'car_id' => $usedCar->id,
                    'variant_id' => null,
                    'color_id' => null,
                    'type' => 'used',
                    'url' => "used-cars/car-{$i}/interior-{$img}.jpg",
                    'is_primary' => false,
                    'alt_text' => "{$brand->name} {$model} interior image {$img}",
                ]);
            }

            if ($i % 10 == 0) {
                $this->command->info("Created {$i} used cars...");
            }
        }

        $this->command->info('Successfully created 150 used cars with realistic data!');
    }

    /**
     * Get base price for different brand and body type combinations
     */
    private function getBasePriceForBrand(string $brandName, string $bodyType): int
    {
        $brandMultipliers = [
            'Toyota' => 1.2,
            'Honda' => 1.15,
            'Hyundai' => 1.0,
            'Tata' => 0.85,
            'Mahindra' => 0.9,
        ];

        $bodyTypeBasePrices = [
            'SUV' => 3500000,
            'Sedan' => 2800000,
            'Hatchback' => 2200000,
            'MPV' => 3200000,
            'Pickup' => 2800000,
            'Coupe' => 3800000,
            'Crossover' => 3300000,
        ];

        $brandMultiplier = $brandMultipliers[$brandName] ?? 1.0;
        $basePrice = $bodyTypeBasePrices[$bodyType] ?? 2500000;

        return (int) ($basePrice * $brandMultiplier);
    }
}