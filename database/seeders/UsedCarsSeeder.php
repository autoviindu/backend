<?php

namespace Database\Seeders;

use App\Models\Images;
use App\Models\User;
use Illuminate\Database\Seeder;
use App\Models\UsedCars;
use App\Models\UsedCarSeller;
use App\Models\UsedCarFeature;
use App\Models\UsedCarMedia;
use App\Models\UsedCarInspection;
use App\Models\UsedCarWarranty;
use App\Models\BodyType;
use App\Models\Brand;
use Faker\Factory as Faker;

class UsedCarsSeeder extends Seeder
{
    public function run(): void
    {
        $faker = Faker::create();

        // Create prerequisite data if it doesn't exist
        $this->createPrerequisiteData();

        // Get existing brands and body types
        $brands = Brand::all();
        $bodyTypes = BodyType::all();

        if ($brands->isEmpty() || $bodyTypes->isEmpty()) {
            $this->command->error('Please run Brand and BodyType seeders first');
            return;
        }

        $this->command->info('Creating comprehensive used car data with 80-120 vehicles...');

        // Create 80-120 used cars with comprehensive data
        $carCount = $faker->numberBetween(80, 120);
        for ($i = 1; $i <= $carCount; $i++) {
            // Define arrays for each iteration to avoid scope issues
            $fuelTypes = ['Petrol', 'Diesel', 'Electric', 'Hybrid'];
            $transmissions = ['Manual', 'Automatic', 'CVT', 'Semi-Automatic'];
            $powertrains = ['FWD', 'RWD', 'AWD', '4WD'];
            $sellerTypes = ['Individual', 'Dealer', 'Showroom', 'Multi-Brand'];
            $provinces = [
                'Province 1', 'Madhesh Province', 'Bagmati Province',
                'Gandaki Province', 'Lumbini Province', 'Karnali Province',
                'Sudurpashchim Province'
            ];
            $colors = [
                'White', 'Black', 'Silver', 'Red', 'Blue', 'Grey', 'Brown', 'Green', 'Yellow', 'Orange'
            ];
            // Select random brand and model
            $brand = $brands->random();
            $brandModels = $this->getModelsForBrand($brand->name);
            $model = $faker->randomElement($brandModels);
            $bodyType = $bodyTypes->random();

            // Generate realistic car data
            $carData = $this->generateRealisticCarData($faker, $brand, $model, $bodyType, $i);

            // Create the used car record
            $usedCar = UsedCars::create($carData['car']);

            // Create related records
            $this->createCarSeller($usedCar, $carData['seller'], $faker);
            $this->createCarFeatures($usedCar, $carData['features'], $faker);
            $this->createCarMedia($usedCar, $i, $faker);
            $this->createCarInspection($usedCar, $carData['inspection'], $faker);
            $this->createCarWarranty($usedCar, $carData['warranty'], $faker);

        }

        $this->command->info("Successfully created {$carCount} used cars with comprehensive data!");
    }

    /**
     * Create prerequisite data if it doesn't exist
     */
    private function createPrerequisiteData(): void
    {
        $this->command->info('Checking and creating prerequisite data...');

        // Create users if they don't exist
        if (User::count() < 10) {
            $this->createUsers();
        }

        // Create additional brands if needed
        if (Brand::count() < 5) {
            $this->createAdditionalBrands();
        }

        // Create body types if they don't exist
        if (BodyType::count() == 0) {
            $this->createBodyTypes();
        }

        $this->command->info('Prerequisite data ready!');
    }

    /**
     * Create sample users for sellers
     */
    private function createUsers(): void
    {
        $faker = Faker::create();

        $userTypes = ['Individual', 'Dealer', 'Showroom'];
        $nepalCities = [
            'Kathmandu', 'Pokhara', 'Lalitpur', 'Biratnagar', 'Bharatpur',
            'Birgunj', 'Butwal', 'Dharan', 'Nepalgunj', 'Hetauda'
        ];

        for ($i = 1; $i <= 15; $i++) {
            $userType = $faker->randomElement($userTypes);
            $city = $faker->randomElement($nepalCities);

            User::firstOrCreate(
                ['email' => "seller{$i}@example.com"],
                [
                    'name' => $faker->company . ' ' . $userType,
                    'email' => "seller{$i}@example.com",
                    'username' => "seller{$i}",
                    'phone_number' => $faker->phoneNumber,
                    'password' => bcrypt('password'),
                    'email_verified_at' => now(),
                ]
            );
        }

        $this->command->info('Created sample users for sellers');
    }

    /**
     * Create additional brands for more variety
     */
    private function createAdditionalBrands(): void
    {
        $additionalBrands = [
            [
                'name' => 'Suzuki',
                'slug' => 'suzuki',
                'description' => 'Suzuki Motor Corporation is a Japanese multinational corporation known for motorcycles and automobiles.',
                'country_of_origin' => 'Japan',
                'is_active' => true,
            ],
            [
                'name' => 'Mitsubishi',
                'slug' => 'mitsubishi',
                'description' => 'Mitsubishi Motors Corporation is a Japanese multinational automotive manufacturer.',
                'country_of_origin' => 'Japan',
                'is_active' => true,
            ],
            [
                'name' => 'Isuzu',
                'slug' => 'isuzu',
                'description' => 'Isuzu Motors Ltd. is a Japanese commercial vehicle and diesel engine manufacturing company.',
                'country_of_origin' => 'Japan',
                'is_active' => true,
            ],
            [
                'name' => 'Kia',
                'slug' => 'kia',
                'description' => 'Kia Corporation is a South Korean multinational automotive manufacturer.',
                'country_of_origin' => 'South Korea',
                'is_active' => true,
            ],
            [
                'name' => 'MG',
                'slug' => 'mg',
                'description' => 'MG Motor is a British automotive company owned by Chinese SAIC Motor.',
                'country_of_origin' => 'United Kingdom',
                'is_active' => true,
            ],
        ];

        foreach ($additionalBrands as $brandData) {
            Brand::firstOrCreate(
                ['name' => $brandData['name']],
                $brandData
            );
        }

        $this->command->info('Created additional brands');
    }

    /**
     * Create body types if they don't exist
     */
    private function createBodyTypes(): void
    {
        $bodyTypes = [
            ['type' => 'SUV', 'description' => 'Sport Utility Vehicle'],
            ['type' => 'Sedan', 'description' => 'Passenger car with four doors'],
            ['type' => 'Hatchback', 'description' => 'Car with a rear door that opens upwards'],
            ['type' => 'MPV', 'description' => 'Multi-Purpose Vehicle'],
            ['type' => 'Pickup', 'description' => 'Light truck with an open rear cargo area'],
            ['type' => 'Coupe', 'description' => 'Two-door car with a fixed roof'],
            ['type' => 'Crossover', 'description' => 'Vehicle built on car platform with SUV styling'],
            ['type' => 'Wagon', 'description' => 'Car with a roof that extends to the rear'],
            ['type' => 'Convertible', 'description' => 'Car with a retractable roof'],
            ['type' => 'Van', 'description' => 'Large vehicle for transporting goods or people'],
        ];

        foreach ($bodyTypes as $bodyTypeData) {
            BodyType::firstOrCreate(
                ['type' => $bodyTypeData['type']],
                $bodyTypeData
            );
        }

        $this->command->info('Created body types');
    }

    /**
     * Get province for a given city in Nepal
     */
    private function getProvinceForCity(string $city): string
    {
        $provinceMapping = [
            'Kathmandu' => 'Bagmati Province',
            'Lalitpur' => 'Bagmati Province',
            'Pokhara' => 'Gandaki Province',
            'Biratnagar' => 'Province 1',
            'Bharatpur' => 'Bagmati Province',
            'Birgunj' => 'Madhesh Province',
            'Butwal' => 'Lumbini Province',
            'Dharan' => 'Province 1',
            'Nepalgunj' => 'Lumbini Province',
            'Hetauda' => 'Bagmati Province',
        ];

        return $provinceMapping[$city] ?? 'Bagmati Province';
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

    /**
     * Get models for a specific brand
     */
    private function getModelsForBrand(string $brandName): array
    {
        $models = [
            'Toyota' => ['Corolla', 'Camry', 'Prius', 'RAV4', 'Highlander', 'Innova', 'Fortuner', 'Yaris', 'Vios', 'Rush'],
            'Honda' => ['Civic', 'Accord', 'CR-V', 'Pilot', 'City', 'Jazz', 'BR-V', 'HR-V', 'WR-V', 'Amaze'],
            'Hyundai' => ['Elantra', 'Sonata', 'Tucson', 'Santa Fe', 'i20', 'Creta', 'Venue', 'i10', 'Verna', 'Kona'],
            'Tata' => ['Nexon', 'Harrier', 'Safari', 'Altroz', 'Tigor', 'Punch', 'Tiago', 'Tigor EV', 'Nexon EV'],
            'Mahindra' => ['XUV700', 'Scorpio', 'Thar', 'Bolero', 'XUV300', 'Marazzo', 'XUV500', 'KUV100', 'TUV300'],
            'Suzuki' => ['Swift', 'Baleno', 'Vitara Brezza', 'Dzire', 'Ciaz', 'Ertiga', 'S-Cross', 'Ignis'],
            'Mitsubishi' => ['Pajero', 'Outlander', 'ASX', 'Eclipse Cross', 'L200', 'Montero', 'Strada'],
            'Isuzu' => ['D-Max', 'MU-X', 'MUX', 'V-Cross', 'S-Cab', 'Hi-Lander'],
            'Kia' => ['Seltos', 'Sonet', 'Carnival', 'Sportage', 'Sorento', 'Rio', 'Picanto'],
            'MG' => ['Hector', 'ZS EV', 'Gloster', 'Astor', 'Hector Plus', 'ZS'],
            'BMW' => ['3 Series', '5 Series', 'X1', 'X3', 'X5', 'i3', 'i8', '2 Series'],
            'Mercedes-Benz' => ['C-Class', 'E-Class', 'A-Class', 'GLA', 'GLC', 'GLE', 'S-Class'],
            'Audi' => ['A3', 'A4', 'A6', 'Q3', 'Q5', 'Q7', 'A5', 'TT'],
            'Ford' => ['Figo', 'Aspire', 'EcoSport', 'Endeavour', 'Mustang', 'Ranger', 'Explorer'],
            'Chevrolet' => ['Beat', 'Spark', 'Sail', 'Cruze', 'Captiva', 'Trailblazer', 'Colorado'],
            'Volkswagen' => ['Polo', 'Vento', 'Jetta', 'Tiguan', 'Passat', 'Ameo', 'Taigun'],
            'Nissan' => ['Micra', 'Sunny', 'Terrano', 'Kicks', 'Magnite', 'X-Trail', 'Patrol'],
            'Renault' => ['Kwid', 'Triber', 'Duster', 'Captur', 'Lodgy', 'Kiger', 'Arkana'],
        ];

        return $models[$brandName] ?? ['Model ' . rand(100, 999)];
    }

    /**
     * Generate realistic car data
     */
    private function generateRealisticCarData($faker, $brand, $model, $bodyType, $index): array
    {
        // Generate realistic years (2015-2024 for used cars)
        $manufactureYear = $faker->numberBetween(2015, 2024);
        $registrationYear = $faker->numberBetween($manufactureYear, 2024);

        // Generate realistic mileage based on car age
        $carAge = 2024 - $manufactureYear;
        $baseKmPerYear = $faker->numberBetween(8000, 25000);
        $odometerReading = $carAge * $baseKmPerYear + $faker->numberBetween(-3000, 8000);
        $odometerReading = max(500, $odometerReading); // Minimum 500 km

        // Generate realistic pricing based on brand, year, and mileage
        $basePrice = $this->getBasePriceForBrand($brand->name, $bodyType->type);
        $depreciationFactor = 1 - ($carAge * 0.15); // 15% depreciation per year
        $mileageFactor = 1 - ($odometerReading / 400000 * 0.12); // Reduction for high mileage
        $askingPrice = $basePrice * $depreciationFactor * $mileageFactor;
        $askingPrice = max(200000, $askingPrice); // Minimum price
        $askingPrice = round($askingPrice, -3); // Round to nearest thousand

        // Calculate market value (slightly different from asking price)
        $marketValue = $askingPrice * $faker->randomFloat(2, 0.85, 1.15);
        $marketValue = round($marketValue, -3);

        $numberOfOwners = $faker->numberBetween(1, min(4, $carAge + 1));

        // Generate VIN and stock number
        $vin = $faker->regexify('[A-HJ-NPR-Z0-9]{17}'); // Valid VIN format
        $stockNumber = 'STK' . $faker->numberBetween(10000, 99999);

        $slug = strtolower($brand->name . '-' . str_replace(' ', '-', $model) . '-' . $manufactureYear . '-' . $index);

        // Generate car data
        $carData = [
            'car' => [
                'vin' => $vin,
                'stock_number' => $stockNumber,
                'brand_id' => $brand->id,
                'model' => $model,
                'variant' => $faker->optional(0.7)->randomElement(['Base', 'Mid', 'Top', 'Limited', 'Sport', 'Premium']),
                'trim_level' => $faker->optional(0.6)->randomElement(['L', 'LE', 'SE', 'XLE', 'Limited', 'Sport', 'Premium']),
                'slug' => $slug,
                'manufacture_year' => $manufactureYear,
                'registration_year' => $registrationYear,
                'registration_province' => $faker->randomElement([
                    'Province 1', 'Madhesh Province', 'Bagmati Province',
                    'Gandaki Province', 'Lumbini Province', 'Karnali Province',
                    'Sudurpashchim Province'
                ]),
                'registration_number' => $faker->unique()->regexify('[A-Z]{2}[0-9]{2}[A-Z]{2}[0-9]{4}'),
                'exterior_color' => $faker->randomElement(['White', 'Black', 'Silver', 'Red', 'Blue', 'Grey', 'Brown']),
                'interior_color' => $faker->randomElement(['Black', 'Beige', 'Grey', 'Brown', 'White']),
                'body_type_id' => $bodyType->id,
                'drivetrain' => $faker->randomElement(['FWD', 'RWD', 'AWD', '4WD']),
                'transmission_type' => $faker->randomElement(['Manual', 'Automatic', 'CVT', 'Semi-Automatic', 'Dual-Clutch']),
                'transmission_details' => $faker->optional(0.8)->randomElement(['5-Speed', '6-Speed', '7-Speed', '8-Speed', 'CVT', 'DSG']),
                'fuel_type' => $faker->randomElement(['Petrol', 'Diesel', 'Electric', 'Hybrid', 'Plug-in Hybrid', 'CNG', 'LPG']),
                'engine_displacement' => $faker->optional(0.9)->numberBetween(800, 5000),
                'engine_power_hp' => $faker->optional(0.9)->numberBetween(60, 400),
                'engine_torque_nm' => $faker->optional(0.9)->numberBetween(80, 600),
                'engine_code' => $faker->optional(0.7)->regexify('[A-Z0-9]{3,8}'),
                'odometer_reading' => $odometerReading,
                'odometer_unit' => 'km',
                'odometer_verified' => $faker->boolean(70),
                'number_of_owners' => $numberOfOwners,
                'ownership_type' => $faker->randomElement(['Individual', 'Company', 'Lease', 'Fleet']),
                'service_history' => $this->generateServiceHistory($faker, $carAge, $odometerReading),
                'accident_history' => $this->generateAccidentHistory($faker, $carAge),
                'accident_free' => $faker->boolean(75),
                'flood_damaged' => $faker->boolean(5),
                'fire_damaged' => $faker->boolean(2),
                'vehicle_history_report' => $faker->optional(0.6)->paragraph(),
                'history_report_url' => $faker->optional(0.4)->url(),
                'last_service_date' => $faker->dateTimeBetween('-6 months', 'now'),
                'service_intervals_followed' => $faker->numberBetween(1, 10),
                'insurance_validity' => $faker->dateTimeBetween('now', '+1 year'),
                'insurance_company' => $faker->optional(0.8)->randomElement(['Nepal Insurance', 'Shikhar Insurance', 'Premier Insurance', 'Everest Insurance']),
                'insurance_type' => $faker->optional(0.8)->randomElement(['Comprehensive', 'Third Party', 'Zero Depreciation']),
                'road_tax_validity' => $faker->dateTimeBetween('now', '+1 year'),
                'fitness_certificate_validity' => $faker->dateTimeBetween('now', '+1 year'),
                'pollution_certificate_validity' => $faker->dateTimeBetween('now', '+6 months'),
                'billbook_available' => $faker->boolean(90),
                'noc_available' => $faker->boolean(85),
                'original_key_available' => $faker->boolean(95),
                'keys_count' => $faker->numberBetween(1, 3),
                'asking_price' => $askingPrice,
                'market_value' => $marketValue,
                'trade_in_value' => round($marketValue * 0.85, -3),
                'retail_value' => round($marketValue * 1.05, -3),
                'price_rating' => $this->calculatePriceRating($askingPrice, $marketValue),
                'depreciation_rate' => 0.15,
                'negotiable' => $faker->boolean(80),
                'minimum_acceptable_price' => $faker->optional(0.7)->numberBetween($askingPrice * 0.8, $askingPrice * 0.95),
                'booking_amount' => $faker->optional(0.6)->numberBetween(10000, 100000),
                'payment_mode' => $faker->randomElement(['Cash', 'Finance', 'Both', 'Lease']),
                'loan_available' => $faker->boolean(60),
                'finance_partners' => $this->generateFinancePartners($faker),
                'loan_amount' => $faker->optional(0.6)->numberBetween(50000, $askingPrice * 0.8),
                'emi_starts_from' => $faker->optional(0.6)->numberBetween(5000, 25000),
                'loan_tenure_max' => $faker->optional(0.6)->numberBetween(12, 84),
                'interest_rate_from' => $faker->optional(0.6)->randomFloat(2, 7.5, 15.0),
                'exchange_offer' => $faker->boolean(45),
                'exchange_details' => $faker->optional(0.45)->sentence(),
                'exchange_bonus' => $faker->optional(0.3)->numberBetween(10000, 50000),
            ],
            'seller' => $this->generateSellerData($faker, $brand, $model),
            'features' => $this->generateFeatureData($faker),
            'inspection' => $this->generateInspectionData($faker, $carAge),
            'warranty' => $this->generateWarrantyData($faker),
        ];

        return $carData;
    }

    /**
     * Generate service history
     */
    private function generateServiceHistory($faker, $carAge, $odometerReading): array
    {
        $serviceHistory = [];
        $serviceCount = $faker->numberBetween(1, min(10, $carAge * 2));

        for ($s = 0; $s < $serviceCount; $s++) {
            $serviceHistory[] = [
                'date' => $faker->dateTimeBetween('-' . $carAge . ' years', 'now')->format('Y-m-d'),
                'type' => $faker->randomElement(['Regular Service', 'Major Service', 'Oil Change', 'Brake Service', 'Engine Tune-up', 'Transmission Service']),
                'mileage' => $faker->numberBetween(1000, $odometerReading),
                'cost' => $faker->numberBetween(2000, 35000),
                'service_center' => $faker->company . ' Service Center'
            ];
        }

        return $serviceHistory;
    }

    /**
     * Generate accident history
     */
    private function generateAccidentHistory($faker, $carAge): array
    {
        $accidentHistory = [];

        if ($faker->boolean(25)) { // 25% chance of having accidents
            $accidentCount = $faker->numberBetween(1, 3);
            for ($a = 0; $a < $accidentCount; $a++) {
                $accidentHistory[] = [
                    'date' => $faker->dateTimeBetween('-' . $carAge . ' years', 'now')->format('Y-m-d'),
                    'type' => $faker->randomElement(['Minor', 'Moderate', 'Major']),
                    'description' => $faker->sentence(),
                    'repair_cost' => $faker->numberBetween(10000, 200000),
                    'insurance_claim' => $faker->boolean(70)
                ];
            }
        }

        return $accidentHistory;
    }

    /**
     * Generate seller data
     */
    private function generateSellerData($faker, $brand, $model): array
    {
        $sellerTypes = ['Individual', 'Dealer', 'Showroom', 'Multi-Brand'];
        $sellerType = $faker->randomElement($sellerTypes);

        $nepalCities = [
            'Kathmandu', 'Pokhara', 'Lalitpur', 'Biratnagar', 'Bharatpur',
            'Birgunj', 'Butwal', 'Dharan', 'Nepalgunj', 'Hetauda'
        ];

        $city = $faker->randomElement($nepalCities);
        $province = $this->getProvinceForCity($city);

        return [
            'seller_type' => $sellerType,
            'business_name' => $sellerType === 'Individual' ? null : $faker->company . ' ' . $sellerType,
            'license_number' => $faker->optional(0.8)->regexify('[0-9]{6,10}'),
            'business_address' => $faker->address,
            'city' => $city,
            'state_province' => $province,
            'postal_code' => $faker->optional(0.7)->numberBetween(10000, 99999),
            'country' => 'Nepal',
            'primary_contact_person' => $faker->name,
            'primary_phone' => $faker->phoneNumber,
            'secondary_phone' => $faker->optional(0.5)->phoneNumber,
            'email' => $faker->email,
            'website' => $faker->optional(0.4)->url,
            'whatsapp_number' => $faker->optional(0.6)->phoneNumber,
            'years_in_business' => $sellerType === 'Individual' ? null : $faker->numberBetween(1, 25),
            'total_inventory' => $sellerType === 'Individual' ? null : $faker->numberBetween(5, 100),
            'specializations' => $faker->optional(0.7)->randomElement(['Luxury Cars', 'Budget Cars', 'SUVs', 'Sedans', 'Electric Vehicles']),
            'certifications' => $faker->optional(0.5)->randomElements(['Authorized Dealer', 'Certified Pre-Owned', 'ASI Certified'], $faker->numberBetween(1, 2)),
            'latitude' => $faker->latitude(26.0, 30.5),
            'longitude' => $faker->longitude(80.0, 88.5),
            'operating_hours' => $this->generateOperatingHours($faker),
            'showroom_visit_available' => $sellerType !== 'Individual',
            'home_test_drive_available' => $faker->boolean(30),
            'delivery_available' => $faker->boolean(40),
            'delivery_charges' => $faker->optional(0.4)->numberBetween(500, 5000),
            'delivery_radius_km' => $faker->optional(0.4)->numberBetween(10, 100),
            'average_rating' => $faker->randomFloat(2, 3.0, 5.0),
            'total_reviews' => $faker->numberBetween(0, 50),
            'cars_sold_last_year' => $faker->numberBetween(5, 200),
            'verified_seller' => $faker->boolean(60),
            'verified_at' => $faker->optional(0.6)->dateTimeBetween('-2 years', 'now'),
            'verification_badge_url' => $faker->optional(0.6)->imageUrl(200, 100, 'business', true, 'Verified'),
        ];
    }

    /**
     * Generate feature data
     */
    private function generateFeatureData($faker): array
    {
        return [
            'airbags' => $faker->randomElements(['driver_airbag', 'passenger_airbag', 'side_airbags', 'curtain_airbags'], $faker->numberBetween(2, 4)),
            'active_safety' => $faker->randomElements(['abs', 'ebd', 'esp', 'traction_control', 'hill_start_assist'], $faker->numberBetween(1, 4)),
            'passive_safety' => $faker->randomElements(['seatbelt_reminder', 'isofix', 'child_lock', 'speed_sensing_lock'], $faker->numberBetween(1, 3)),
            'adas_features' => $faker->randomElements(['lane_departure_warning', 'parking_sensors', 'rearview_camera'], $faker->numberBetween(0, 3)),
            'safety_rating' => $faker->optional(0.7)->numberBetween(3, 5),
            'ac_features' => $faker->randomElements(['manual_ac', 'automatic_climate_control', 'rear_ac'], $faker->numberBetween(1, 3)),
            'seating_features' => $faker->randomElements(['adjustable_seats', 'lumbar_support', 'heated_seats'], $faker->numberBetween(0, 3)),
            'interior_features' => $faker->randomElements(['leather_seats', 'fabric_seats', 'wood_trim', 'ambient_lighting'], $faker->numberBetween(1, 4)),
            'exterior_features' => $faker->randomElements(['alloy_wheels', 'sunroof', 'roof_rails', 'fog_lights'], $faker->numberBetween(1, 4)),
            'infotainment_system' => $faker->randomElements(['touchscreen', 'bluetooth', 'usb_ports', 'aux_input'], $faker->numberBetween(2, 4)),
            'connectivity' => $faker->randomElements(['android_auto', 'apple_carplay', 'wifi_hotspot'], $faker->numberBetween(0, 3)),
            'audio_system' => $faker->randomElements(['premium_speakers', 'subwoofer', 'amplifier'], $faker->numberBetween(0, 3)),
            'navigation_system' => $faker->randomElements(['gps_navigation', 'voice_guidance'], $faker->numberBetween(0, 2)),
            'fuel_efficiency_city' => $faker->optional(0.8)->randomFloat(2, 8.0, 20.0),
            'fuel_efficiency_highway' => $faker->optional(0.8)->randomFloat(2, 10.0, 25.0),
            'fuel_efficiency_combined' => $faker->optional(0.8)->randomFloat(2, 9.0, 22.0),
            'fuel_tank_capacity' => $faker->optional(0.9)->numberBetween(35, 80),
            'acceleration_0_100' => $faker->optional(0.7)->randomFloat(2, 8.0, 18.0),
            'top_speed' => $faker->optional(0.7)->numberBetween(140, 220),
        ];
    }

    /**
     * Generate inspection data
     */
    private function generateInspectionData($faker, $carAge): array
    {
        $overallCondition = $faker->numberBetween(5, 10);

        return [
            'inspection_type' => $faker->randomElement(['Pre-Purchase', 'Dealer', 'Third-Party']),
            'inspector_name' => $faker->name,
            'inspector_certification' => $faker->randomElement(['ASE Certified', 'Manufacturer Certified', 'Independent Inspector']),
            'inspection_date' => $faker->dateTimeBetween('-3 months', 'now'),
            'inspection_report' => $faker->paragraph(),
            'inspection_report_url' => $faker->optional(0.5)->url(),
            'overall_condition' => $overallCondition,
            'exterior_condition' => $faker->numberBetween(max(1, $overallCondition - 2), 10),
            'interior_condition' => $faker->numberBetween(max(1, $overallCondition - 1), 10),
            'engine_condition' => $faker->numberBetween(max(1, $overallCondition - 2), 10),
            'transmission_condition' => $faker->numberBetween(max(1, $overallCondition - 1), 10),
            'suspension_condition' => $faker->numberBetween(max(1, $overallCondition - 2), 10),
            'brake_condition' => $faker->numberBetween(max(1, $overallCondition - 1), 10),
            'tire_condition' => $faker->numberBetween(max(1, $overallCondition - 2), 10),
            'exterior_issues' => $faker->optional(0.3)->randomElements(['Minor scratches', 'Small dents', 'Paint fade', 'Rust spots'], $faker->numberBetween(1, 3)),
            'interior_issues' => $faker->optional(0.2)->randomElements(['Seat wear', 'Dashboard cracks', 'Carpet stains'], $faker->numberBetween(1, 3)),
            'mechanical_issues' => $faker->optional(0.15)->randomElements(['Oil leak', 'Brake noise', 'Engine noise'], $faker->numberBetween(1, 3)),
            'electrical_issues' => $faker->optional(0.1)->randomElements(['Battery weak', 'Light malfunction', 'Wiring issues'], $faker->numberBetween(1, 3)),
            'immediate_repairs_needed' => $faker->optional(0.2)->randomElements(['Brake pads', 'Tires', 'Battery', 'Filters'], $faker->numberBetween(1, 3)),
            'upcoming_maintenance' => $faker->optional(0.4)->randomElements(['Oil change', 'Filter replacement', 'Brake fluid'], $faker->numberBetween(1, 3)),
            'estimated_repair_cost' => $faker->optional(0.2)->numberBetween(5000, 50000),
        ];
    }

    /**
     * Generate warranty data
     */
    private function generateWarrantyData($faker): array
    {
        $warrantyTypes = ['Manufacturer', 'Extended', 'Dealer', 'Third-Party', 'None'];
        $warrantyType = $faker->randomElement($warrantyTypes);

        if ($warrantyType === 'None') {
            return ['warranty_type' => 'None'];
        }

        return [
            'warranty_type' => $warrantyType,
            'warranty_provider' => $faker->company,
            'warranty_duration_months' => $faker->numberBetween(6, 48),
            'warranty_mileage_limit' => $faker->numberBetween(10000, 100000),
            'warranty_coverage' => implode(', ', $faker->randomElements(['Engine', 'Transmission', 'Electrical', 'Major Components'], $faker->numberBetween(1, 4))),
            'warranty_exclusions' => implode(', ', $faker->randomElements(['Wear Items', 'Accident Damage', 'Maintenance'], $faker->numberBetween(1, 3))),
            'transferable' => $faker->boolean(60),
            'warranty_cost' => $faker->optional(0.7)->numberBetween(10000, 100000),
            'warranty_start_date' => $faker->dateTimeBetween('-2 years', 'now'),
            'warranty_end_date' => $faker->dateTimeBetween('now', '+3 years'),
            'free_service_available' => $faker->boolean(50),
            'free_service_count' => $faker->optional(0.5)->numberBetween(2, 8),
            'free_service_duration_months' => $faker->optional(0.5)->numberBetween(12, 36),
            'service_package_details' => $faker->optional(0.5)->sentence(),
            'return_policy_available' => $faker->boolean(30),
            'return_period_days' => $faker->optional(0.3)->numberBetween(3, 7),
            'return_conditions' => $faker->optional(0.3)->sentence(),
        ];
    }

    /**
     * Generate operating hours for seller
     */
    private function generateOperatingHours($faker): array
    {
        $days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
        $hours = [];

        foreach ($days as $day) {
            if ($faker->boolean(85)) { // 85% chance of being open
                $hours[$day] = [
                    'open' => $faker->randomElement(['09:00', '09:30', '10:00']),
                    'close' => $faker->randomElement(['17:00', '17:30', '18:00', '18:30']),
                ];
            } else {
                $hours[$day] = 'closed';
            }
        }

        return $hours;
    }

    /**
     * Generate finance partners
     */
    private function generateFinancePartners($faker): array
    {
        if (!$faker->boolean(70)) {
            return [];
        }

        $partners = ['Nepal Bank', 'Rastriya Banijya Bank', 'NIC Asia Bank', 'Everest Bank', 'Standard Chartered', 'Himalayan Bank'];
        return $faker->randomElements($partners, $faker->numberBetween(1, 4));
    }

    /**
     * Calculate price rating based on asking price vs market value
     */
    private function calculatePriceRating($askingPrice, $marketValue): string
    {
        if (!$marketValue) {
            return 'Unknown';
        }

        $priceDiff = (($askingPrice - $marketValue) / $marketValue) * 100;

        if ($priceDiff <= -15) return 'Great Deal';
        if ($priceDiff <= -5) return 'Good Deal';
        if ($priceDiff <= 5) return 'Fair Deal';
        if ($priceDiff <= 15) return 'High Price';
        return 'Overpriced';
    }

    /**
     * Create car seller record
     */
    private function createCarSeller($usedCar, $sellerData, $faker): void
    {
        UsedCarSeller::create(array_merge($sellerData, [
            'used_car_id' => $usedCar->id,
        ]));
    }

    /**
     * Create car features record
     */
    private function createCarFeatures($usedCar, $featureData, $faker): void
    {
        UsedCarFeature::create(array_merge($featureData, [
            'used_car_id' => $usedCar->id,
        ]));
    }

    /**
     * Create car media records
     */
    private function createCarMedia($usedCar, $index, $faker): void
    {
        $mediaTypes = ['photo', 'video', 'document'];
        $viewAngles = ['front', 'rear', 'side_left', 'side_right', 'interior', 'engine', 'dashboard', 'trunk'];

        // Create primary photo
        UsedCarMedia::create([
            'used_car_id' => $usedCar->id,
            'media_type' => 'photo',
            'file_path' => "used-cars/car-{$index}/showcase.jpg",
            'file_name' => "showcase.jpg",
            'file_type' => 'jpg',
            'file_size' => $faker->numberBetween(50000, 500000),
            'title' => "Showcase image for {$usedCar->brand->name} {$usedCar->model}",
            'alt_text' => "Showcase image for {$usedCar->brand->name} {$usedCar->model}",
            'sort_order' => 1,
            'is_primary' => true,
            'is_featured' => true,
            'view_angle' => 'front',
            'width' => 1200,
            'height' => 800,
        ]);

        // Create additional photos
        for ($i = 1; $i <= 5; $i++) {
            UsedCarMedia::create([
                'used_car_id' => $usedCar->id,
                'media_type' => 'photo',
                'file_path' => "used-cars/car-{$index}/photo-{$i}.jpg",
                'file_name' => "photo-{$i}.jpg",
                'file_type' => 'jpg',
                'file_size' => $faker->numberBetween(50000, 500000),
                'title' => "{$usedCar->brand->name} {$usedCar->model} - View {$i}",
                'alt_text' => "{$usedCar->brand->name} {$usedCar->model} photo {$i}",
                'sort_order' => $i + 1,
                'is_primary' => false,
                'is_featured' => $faker->boolean(20),
                'view_angle' => $faker->randomElement($viewAngles),
                'width' => 1200,
                'height' => 800,
            ]);
        }

        // Create video if applicable
        if ($faker->boolean(30)) {
            UsedCarMedia::create([
                'used_car_id' => $usedCar->id,
                'media_type' => 'video',
                'file_path' => "used-cars/car-{$index}/video.mp4",
                'file_name' => "video.mp4",
                'file_type' => 'mp4',
                'file_size' => $faker->numberBetween(5000000, 50000000),
                'title' => "{$usedCar->brand->name} {$usedCar->model} - Video Review",
                'alt_text' => "Video review of {$usedCar->brand->name} {$usedCar->model}",
                'sort_order' => 10,
                'is_primary' => false,
                'is_featured' => true,
                'view_angle' => null,
                'width' => 1920,
                'height' => 1080,
            ]);
        }

        // Create documents
        $documents = ['registration.pdf', 'insurance.pdf', 'service_history.pdf'];
        foreach ($documents as $index => $document) {
            if ($faker->boolean(80)) {
                UsedCarMedia::create([
                    'used_car_id' => $usedCar->id,
                    'media_type' => 'document',
                    'file_path' => "used-cars/car-{$index}/{$document}",
                    'file_name' => $document,
                    'file_type' => 'pdf',
                    'file_size' => $faker->numberBetween(10000, 100000),
                    'title' => ucfirst(str_replace('_', ' ', basename($document, '.pdf'))),
                    'alt_text' => "Document: " . ucfirst(str_replace('_', ' ', basename($document, '.pdf'))),
                    'sort_order' => 20 + $index,
                    'is_primary' => false,
                    'is_featured' => false,
                    'view_angle' => null,
                ]);
            }
        }
    }

    /**
     * Create car inspection record
     */
    private function createCarInspection($usedCar, $inspectionData, $faker): void
    {
        UsedCarInspection::create(array_merge($inspectionData, [
            'used_car_id' => $usedCar->id,
        ]));
    }

    /**
     * Create car warranty record
     */
    private function createCarWarranty($usedCar, $warrantyData, $faker): void
    {
        if ($warrantyData['warranty_type'] === 'None') {
            return;
        }

        UsedCarWarranty::create(array_merge($warrantyData, [
            'used_car_id' => $usedCar->id,
        ]));
    }
}