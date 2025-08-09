<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\UsedCars;
use App\Models\Brand;
use App\Models\BodyType;
use Illuminate\Support\Str;

class UsedCarSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get all brands and body types
        $brands = Brand::all();
        $bodyTypes = BodyType::all();

        if ($brands->isEmpty() || $bodyTypes->isEmpty()) {
            $this->command->warn('Please seed brands and body types first!');
            return;
        }

        $usedCars = [
            [
                'brand_name' => 'Toyota',
                'model' => 'Corolla',
                'variant' => 'Altis Grande CVT',
                'manufacture_year' => 2019,
                'registration_year' => 2019,
                'registration_province' => 'Bagmati',
                'registration_number' => 'BA 2 PA 1234',
                'color' => 'Pearl White',
                'body_type_name' => 'Sedan',
                'powertrain' => 'FWD',
                'transmission' => 'CVT',
                'fuel_type' => 'Petrol',
                'odometer_reading' => 45000,
                'number_of_owners' => 1,
                'asking_price' => 4200000,
                'negotiable' => true,
                'payment_mode' => 'Both',
                'loan_available' => true,
                'exchange_offer' => true,
                'seller_type' => 'Dealer',
                'location_details' => 'Kathmandu, Nepal',
                'contact_person' => 'Ram Sharma',
                'contact_phone' => '+977-9841234567',
                'contact_email' => 'ram@example.com',
                'verified_seller' => true,
                'is_verified' => true,
                'description' => 'Well maintained Toyota Corolla in excellent condition. Single owner, regularly serviced.',
                'status' => 'published',
                'is_featured' => true,
            ],
            [
                'brand_name' => 'Honda',
                'model' => 'Civic',
                'variant' => 'VTi Oriel',
                'manufacture_year' => 2018,
                'registration_year' => 2018,
                'registration_province' => 'Bagmati',
                'registration_number' => 'BA 3 CHA 5678',
                'color' => 'Metallic Blue',
                'body_type_name' => 'Sedan',
                'powertrain' => 'FWD',
                'transmission' => 'CVT',
                'fuel_type' => 'Petrol',
                'odometer_reading' => 58000,
                'number_of_owners' => 2,
                'asking_price' => 3800000,
                'negotiable' => true,
                'payment_mode' => 'Both',
                'loan_available' => true,
                'exchange_offer' => false,
                'seller_type' => 'Individual',
                'location_details' => 'Lalitpur, Nepal',
                'contact_person' => 'Sita Gurung',
                'contact_phone' => '+977-9851234567',
                'contact_email' => 'sita@example.com',
                'verified_seller' => false,
                'is_verified' => false,
                'description' => 'Honda Civic in good condition. Minor scratches but mechanically sound.',
                'status' => 'published',
                'is_featured' => false,
            ],
            [
                'brand_name' => 'Hyundai',
                'model' => 'Creta',
                'variant' => 'SX Plus',
                'manufacture_year' => 2020,
                'registration_year' => 2020,
                'registration_province' => 'Gandaki',
                'registration_number' => 'GA 1 JA 9876',
                'color' => 'Phantom Black',
                'body_type_name' => 'SUV',
                'powertrain' => 'FWD',
                'transmission' => 'Manual',
                'fuel_type' => 'Diesel',
                'odometer_reading' => 32000,
                'number_of_owners' => 1,
                'asking_price' => 4800000,
                'negotiable' => true,
                'payment_mode' => 'Both',
                'loan_available' => true,
                'exchange_offer' => true,
                'seller_type' => 'Showroom',
                'location_details' => 'Pokhara, Nepal',
                'contact_person' => 'Auto House Pokhara',
                'contact_phone' => '+977-9861234567',
                'contact_email' => 'info@autohouse.com',
                'verified_seller' => true,
                'is_verified' => true,
                'description' => 'Almost new Hyundai Creta with full service history. Excellent condition.',
                'status' => 'published',
                'is_featured' => true,
            ],
            [
                'brand_name' => 'Maruti Suzuki',
                'model' => 'Swift',
                'variant' => 'VXI',
                'manufacture_year' => 2017,
                'registration_year' => 2017,
                'registration_province' => 'Lumbini',
                'registration_number' => 'LU 2 PA 1111',
                'color' => 'Fire Red',
                'body_type_name' => 'Hatchback',
                'powertrain' => 'FWD',
                'transmission' => 'Manual',
                'fuel_type' => 'Petrol',
                'odometer_reading' => 72000,
                'number_of_owners' => 1,
                'asking_price' => 2100000,
                'negotiable' => true,
                'payment_mode' => 'Cash',
                'loan_available' => false,
                'exchange_offer' => true,
                'seller_type' => 'Individual',
                'location_details' => 'Butwal, Nepal',
                'contact_person' => 'Hari Thapa',
                'contact_phone' => '+977-9871234567',
                'contact_email' => 'hari@example.com',
                'verified_seller' => false,
                'is_verified' => false,
                'description' => 'Well-maintained Swift, great fuel economy. Perfect for city driving.',
                'status' => 'published',
                'is_featured' => false,
            ],
            [
                'brand_name' => 'Mahindra',
                'model' => 'Scorpio',
                'variant' => 'S11',
                'manufacture_year' => 2016,
                'registration_year' => 2016,
                'registration_province' => 'Karnali',
                'registration_number' => 'KA 1 PA 2222',
                'color' => 'Getaway Orange',
                'body_type_name' => 'SUV',
                'powertrain' => '4WD',
                'transmission' => 'Manual',
                'fuel_type' => 'Diesel',
                'odometer_reading' => 95000,
                'number_of_owners' => 2,
                'asking_price' => 2800000,
                'negotiable' => true,
                'payment_mode' => 'Both',
                'loan_available' => true,
                'exchange_offer' => true,
                'seller_type' => 'Dealer',
                'location_details' => 'Nepalgunj, Nepal',
                'contact_person' => 'Mountain Motors',
                'contact_phone' => '+977-9881234567',
                'contact_email' => 'info@mountainmotors.com',
                'verified_seller' => true,
                'is_verified' => false,
                'description' => 'Powerful Scorpio SUV, perfect for rough terrains. Well maintained.',
                'status' => 'published',
                'is_featured' => false,
            ],
            [
                'brand_name' => 'Tata',
                'model' => 'Nexon',
                'variant' => 'XZ Plus',
                'manufacture_year' => 2021,
                'registration_year' => 2021,
                'registration_province' => 'Province 1',
                'registration_number' => 'PR 1 JA 3333',
                'color' => 'Foliage Green',
                'body_type_name' => 'SUV',
                'powertrain' => 'FWD',
                'transmission' => 'Manual',
                'fuel_type' => 'Petrol',
                'odometer_reading' => 18000,
                'number_of_owners' => 1,
                'asking_price' => 3200000,
                'negotiable' => false,
                'payment_mode' => 'Finance',
                'loan_available' => true,
                'exchange_offer' => false,
                'seller_type' => 'Showroom',
                'location_details' => 'Biratnagar, Nepal',
                'contact_person' => 'Eastern Auto',
                'contact_phone' => '+977-9891234567',
                'contact_email' => 'sales@easternauto.com',
                'verified_seller' => true,
                'is_verified' => true,
                'description' => 'Almost brand new Tata Nexon with warranty remaining. Excellent build quality.',
                'status' => 'published',
                'is_featured' => true,
            ],
        ];

        foreach ($usedCars as $carData) {
            // Find brand
            $brand = $brands->where('name', $carData['brand_name'])->first();
            if (!$brand) {
                $this->command->warn("Brand '{$carData['brand_name']}' not found. Skipping car: {$carData['model']}");
                continue;
            }

            // Find body type
            $bodyType = $bodyTypes->where('type', $carData['body_type_name'])->first();
            if (!$bodyType) {
                $this->command->warn("Body type '{$carData['body_type_name']}' not found. Skipping car: {$carData['model']}");
                continue;
            }

            // Generate slug
            $baseSlug = Str::slug($carData['brand_name'] . ' ' . $carData['model'] . ' ' . $carData['variant']);
            $slug = $baseSlug;
            $counter = 1;
            while (UsedCars::where('slug', $slug)->exists()) {
                $slug = $baseSlug . '-' . $counter;
                $counter++;
            }

            // Sample features
            $sampleFeatures = [
                'ac_features' => [
                    'automatic_climate_control' => true,
                    'rear_ac_vents' => true,
                    'air_quality_control' => false,
                ],
                'infotainment_features' => [
                    'touchscreen_display' => '7 inch',
                    'android_auto' => true,
                    'apple_carplay' => true,
                    'bluetooth' => true,
                    'usb_ports' => 2,
                ],
                'steering_features' => [
                    'power_steering' => true,
                    'steering_mounted_controls' => true,
                    'adjustable_steering' => true,
                ],
                'safety_features' => [
                    'ABS',
                    'EBD',
                    'Dual Airbags',
                    'Reverse Parking Sensors',
                    'Central Locking',
                ],
                'comfort_convenience_features' => [
                    'Power Windows',
                    'Electric ORVMs',
                    'Keyless Entry',
                    'Push Button Start',
                    'Cruise Control',
                ],
                'service_history' => [
                    [
                        'date' => '2023-06-15',
                        'type' => 'Regular Service',
                        'odometer' => 40000,
                        'description' => 'Oil change, filter replacement, general checkup',
                        'cost' => 8500,
                    ],
                    [
                        'date' => '2023-12-20',
                        'type' => 'Major Service',
                        'odometer' => 45000,
                        'description' => 'Brake pad replacement, transmission service',
                        'cost' => 15000,
                    ],
                ],
                'finance_partners' => [
                    [
                        'name' => 'Nepal Investment Bank',
                        'interest_rate' => 12.5,
                        'max_tenure' => 7,
                    ],
                    [
                        'name' => 'Nabil Bank',
                        'interest_rate' => 13.0,
                        'max_tenure' => 5,
                    ],
                ],
                'photos' => [
                    'used-cars/sample-1.jpg',
                    'used-cars/sample-2.jpg',
                    'used-cars/sample-3.jpg',
                ],
            ];

            // Create the used car
            UsedCars::create([
                'brand_id' => $brand->id,
                'brand' => $brand->name,
                'model' => $carData['model'],
                'variant' => $carData['variant'],
                'slug' => $slug,
                'manufacture_year' => $carData['manufacture_year'],
                'registration_year' => $carData['registration_year'],
                'registration_province' => $carData['registration_province'],
                'registration_number' => $carData['registration_number'],
                'color' => $carData['color'],
                'body_type_id' => $bodyType->id,
                'powertrain' => $carData['powertrain'],
                'transmission' => $carData['transmission'],
                'fuel_type' => $carData['fuel_type'],
                'odometer_reading' => $carData['odometer_reading'],
                'number_of_owners' => $carData['number_of_owners'],
                'asking_price' => $carData['asking_price'],
                'negotiable' => $carData['negotiable'],
                'payment_mode' => $carData['payment_mode'],
                'loan_available' => $carData['loan_available'],
                'exchange_offer' => $carData['exchange_offer'],
                'seller_type' => $carData['seller_type'],
                'location_details' => $carData['location_details'],
                'contact_person' => $carData['contact_person'],
                'contact_phone' => $carData['contact_phone'],
                'contact_email' => $carData['contact_email'],
                'verified_seller' => $carData['verified_seller'],
                'is_verified' => $carData['is_verified'],
                'verified_at' => $carData['is_verified'] ? now() : null,
                'description' => $carData['description'],
                'status' => $carData['status'],
                'is_featured' => $carData['is_featured'],
                'published_at' => now(),
                'insurance_validity' => now()->addYear(),
                'road_tax_validity' => now()->addMonths(6),
                'billbook_available' => true,
                'noc_available' => true,
                'test_drive_available' => true,
                'showroom_visit_available' => $carData['seller_type'] !== 'Individual',
                'home_test_drive_available' => $carData['seller_type'] === 'Showroom',
                'booking_amount' => $carData['asking_price'] * 0.1, // 10% of price
                'ac_features' => $sampleFeatures['ac_features'],
                'infotainment_features' => $sampleFeatures['infotainment_features'],
                'steering_features' => $sampleFeatures['steering_features'],
                'safety_features' => $sampleFeatures['safety_features'],
                'comfort_convenience_features' => $sampleFeatures['comfort_convenience_features'],
                'service_history' => $sampleFeatures['service_history'],
                'finance_partners' => $sampleFeatures['finance_partners'],
                'photos' => $sampleFeatures['photos'],
                'view_count' => rand(50, 500),
                'inquiry_count' => rand(5, 25),
                'average_rating' => rand(35, 50) / 10, // 3.5 to 5.0
                'total_reviews' => rand(3, 15),
            ]);

            $this->command->info("Created used car: {$brand->name} {$carData['model']} {$carData['variant']}");
        }

        $this->command->info('Used cars seeded successfully!');
    }
}