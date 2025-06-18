<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\NewCars;
use App\Models\NewCarImages;
use App\Models\Powertrain;
use App\Models\BodyType;
use App\Models\CarDimension;
use App\Models\CarChassisSpec;
use App\Models\CarSafetyFeature;
use App\Models\CarComfortConvenience;
use App\Models\CarExteriorInterior;
use App\Models\CarTechnologyInfotainment;
use App\Models\CarVariantColor;
use App\Models\PremiumFeature;
use App\Models\CarPremiumFeatureValue;

class NewCarsSeeder extends Seeder
{
    public function run(): void
    {
        // Create base data for powertrains and body types
        $powertrains = ['Petrol', 'Diesel', 'Electric'];
        foreach ($powertrains as $type) {
            Powertrain::firstOrCreate(['type' => $type]);
        }

        $bodyTypes = ['SUV', 'Sedan', 'Hatchback'];
        foreach ($bodyTypes as $type) {
            BodyType::firstOrCreate(['type' => $type]);
        }

        $powertrainIds = Powertrain::pluck('id')->toArray();
        $bodyTypeIds = BodyType::pluck('id')->toArray();
        $carTypes = ['ICE', 'electric', 'hybrid'];

        // Sample pools for specs (simplified for demo)
        $dimensionsSample = [
            'length' => [4000, 4800],      // mm
            'width' => [1700, 2000],       // mm
            'height' => [1400, 1800],      // mm
            'wheelbase' => [2500, 3000],   // mm
            'ground_clearance' => [150, 220], // mm
            'boot_space' => [300, 600],    // liters
            'seating_capacity' => [4, 7],
            'kerb_weight' => [1200, 2200], // kg
            'turning_radius' => [5, 6.5],  // m
            'gross_vehicle_weight' => [1800, 3000], // kg
        ];

        // Sample suspensions
        $suspensionSamples = [
            'front_suspension' => ['MacPherson Strut', 'Double Wishbone'],
            'rear_suspension' => ['Torsion Beam', 'Multi-link'],
            'brakes' => ['Disc/Disc', 'Disc/Drum'],
            'tyre_size' => ['215/55 R17', '225/60 R16'],
            'wheel_type' => ['Steel', 'Alloy'],
            'spare_tyre' => ['Full-size', 'Space Saver'],
        ];

        // Safety feature samples
        $safetySamples = [
        'dual_front_airbags' => [2, 4],
        'abs_ebd' => [true, false],
        'rear_parking_sensors' => [true, false],
        'isofix_child_seat_mounts' => [true, false],
        'seat_belt_reminder' => ['Front', 'All Seats', 'None'],
        'central_locking' => [true, false],
        'safety_rating' => [3, 4, 5], // stars
    ];


        // Comfort & Convenience samples
        $comfortSamples = [
            // For power windows, we use descriptive strings that we interpret in seeder code
            'power_windows' => ['Front Only', 'Front & Rear'], 
            
            // Air conditioning can be Manual or Automatic (string)
            'air_conditioning' => ['Manual', 'Automatic'], 
            
            // These are yes/no values, which we convert to boolean in seeder
            'remote_central_locking' => ['Yes', 'No'], 
            
            // Steering adjustment options (string)
            'steering_adjustment' => ['Tilt', 'Telescopic', 'Both'], 
            
            // Yes/No boolean fields
            'electric_orvm' => ['Yes', 'No'], 
            'rear_defogger' => ['Yes', 'No'], 
            'cabin_lamps' => ['Yes', 'No'], 
            'adjustable_headrests' => ['Yes', 'No'], 
            
            // Split folding rear seat yes/no boolean
            'split_folding_rear_seat' => ['Yes', 'No'],
        ];

        // Exterior samples
        $exteriorSamples = [
            'headlamps' => ['Halogen', 'LED', 'Projector'],
            'tail_lamps' => ['Conventional', 'LED'],
            'interior_color' => ['Beige', 'Black', 'Dual-tone'],
            'fabric_upholstery' => ['Yes', 'No'],
        ];

        // Technology / Infotainment samples
        $technologySamples = [
            'touchscreen_display_size' => [7, 8, 10], // inches as float/int
            'audio_system_speakers' => [4, 6],        // integer
            'bluetooth_usb_aux' => ['Yes', 'No'],     // will convert to boolean
            'android_auto_apple_carplay' => ['Wired', 'Wireless', 'No'],
            'digital_instrument_cluster' => ['Semi Digital', 'Full Digital'],
        ];

        $variantSamples = [
            'variant_name' => ['Base', 'Mid', 'Top'],           // singular key matching column
            'body_color_type' => ['Solid', 'Metallic', 'Dual-tone'],
        ];

        // Premium features
        $premiumFeatureSamples = [
            ['category' => 'safety', 'feature_name' => 'Blind Spot Detection', 'data_type' => 'boolean'],
            ['category' => 'comfort', 'feature_name' => 'Massage Seats', 'data_type' => 'boolean'],
            ['category' => 'technology', 'feature_name' => 'Head-Up Display', 'data_type' => 'boolean'],
            ['category' => 'safety', 'feature_name' => 'Night Vision', 'data_type' => 'boolean'],
        ];

        // Create premium features once
        foreach ($premiumFeatureSamples as $pf) {
            PremiumFeature::firstOrCreate([
                'category' => $pf['category'],
                'feature_name' => $pf['feature_name'],
            ], [
                'data_type' => $pf['data_type']
            ]);
        }

        $premiumFeatures = PremiumFeature::all();

        // Create 20 cars
        for ($i = 1; $i <= 1000; $i++) {
            $carType = $carTypes[array_rand($carTypes)];

    // Randomly decide if the car is upcoming or not
            $isUpcoming = (bool)rand(0, 1);

            // If upcoming, set a launch date in the near future, else null
            $launchDate = $isUpcoming ? now()->addDays(rand(10, 180))->toDateString() : null;

            // Popularity score between 1000 and 10000
            $popularityScore = rand(1000, 10000);

            $car = NewCars::create([
                'brand' => 'Brand' . rand(1, 5),
                'model' => 'Model' . $i,
                'variant' => 'V' . rand(1, 3),
                'price' => rand(700000, 3000000),
                'powertrain_id' => $powertrainIds[array_rand($powertrainIds)],
                'body_type_id' => $bodyTypeIds[array_rand($bodyTypeIds)],
                'car_type' => $carType,
                'manufacture_year' => rand(2018, 2024),
                'manufacture_company' => 'Company' . rand(1, 5),
                'descriptions' => 'This is a versatile car with great features.',
                'warranty_period' => rand(2, 5) . ' years / 100,000 km',
                'payment_mode' => ['Cash', 'Finance', 'Lease'][array_rand(['Cash', 'Finance', 'Lease'])],
                'brochure' => 'brochures/car_' . $i . '.pdf',
                'is_upcoming' => $isUpcoming,
                'launch_date' => $launchDate,
                'popularity_score' => $popularityScore,
                'is_featured' => false,
            ]);

            // Images (2–3 per car)
            $imageCount = rand(2, 3);
            for ($j = 1; $j <= $imageCount; $j++) {
                NewCarImages::create([
                    'car_id' => $car->id,
                    'image_path' => 'cars/images/car_' . $i . '_img' . $j . '.jpg',
                ]);
            }

            // Dimensions & Weight (common for all)
            CarDimension::create([
                'car_id' => $car->id,
                'overall_length' => rand($dimensionsSample['length'][0], $dimensionsSample['length'][1]),
                'overall_width' => rand($dimensionsSample['width'][0], $dimensionsSample['width'][1]),
                'overall_height' => rand($dimensionsSample['height'][0], $dimensionsSample['height'][1]),
                'wheelbase' => rand($dimensionsSample['wheelbase'][0], $dimensionsSample['wheelbase'][1]),
                'ground_clearance' => rand($dimensionsSample['ground_clearance'][0], $dimensionsSample['ground_clearance'][1]),
                'boot_space' => rand($dimensionsSample['boot_space'][0], $dimensionsSample['boot_space'][1]),
                'seating_capacity' => rand($dimensionsSample['seating_capacity'][0], $dimensionsSample['seating_capacity'][1]),
                'kerb_weight' => rand($dimensionsSample['kerb_weight'][0], $dimensionsSample['kerb_weight'][1]),
                'turning_radius' => rand($dimensionsSample['turning_radius'][0] * 10, $dimensionsSample['turning_radius'][1] * 10) / 10,
                'gross_vehicle_weight' => rand($dimensionsSample['gross_vehicle_weight'][0], $dimensionsSample['gross_vehicle_weight'][1]),
            ]);

            // Suspension, brakes, tyres (common)
            CarChassisSpec::create([
                'car_id' => $car->id,
                'front_suspension' => 'MacPherson Strut',
                'rear_suspension' => 'Multi-link',
                'front_brake_type' => 'Disc',       // <-- use front_brake_type
                'rear_brake_type' => 'Disc',        // <-- use rear_brake_type
                'tyre_size' => '215/55 R17',
                'wheel_type' => 'Alloy',
                'spare_tyre' => 'Full-size',
            ]);

            // Safety features (common)
            CarSafetyFeature::create([
            'car_id' => $car->id,
            'airbags_count' => $safetySamples['dual_front_airbags'][array_rand($safetySamples['dual_front_airbags'])],
            'abs_ebd' => $safetySamples['abs_ebd'][array_rand($safetySamples['abs_ebd'])],
            'rear_parking_sensors' => $safetySamples['rear_parking_sensors'][array_rand($safetySamples['rear_parking_sensors'])],
            'isofix_child_seat_mounts' => $safetySamples['isofix_child_seat_mounts'][array_rand($safetySamples['isofix_child_seat_mounts'])],
            'seat_belt_reminder' => $safetySamples['seat_belt_reminder'][array_rand($safetySamples['seat_belt_reminder'])],
            'central_locking' => $safetySamples['central_locking'][array_rand($safetySamples['central_locking'])],
            'safety_rating' => $safetySamples['safety_rating'][array_rand($safetySamples['safety_rating'])],
        ]);


        $powerWindowsSample = $comfortSamples['power_windows'][array_rand($comfortSamples['power_windows'])];
            $power_windows_front = false;
            $power_windows_rear = false;

            if ($powerWindowsSample === 'Front Only') {
                $power_windows_front = true;
            } elseif ($powerWindowsSample === 'Front & Rear') {
                $power_windows_front = true;
                $power_windows_rear = true;
            }

            // Comfort & Convenience (common)
            CarComfortConvenience::create([
                'car_id' => $car->id,

                'power_windows_front' => $power_windows_front,
                'power_windows_rear' => $power_windows_rear,

                'air_conditioning' => $comfortSamples['air_conditioning'][array_rand($comfortSamples['air_conditioning'])],

                'remote_central_locking' => $comfortSamples['remote_central_locking'][array_rand($comfortSamples['remote_central_locking'])] === 'Yes' ? true : false,

                'steering_adjustment' => $comfortSamples['steering_adjustment'][array_rand($comfortSamples['steering_adjustment'])],

                'electric_orvm' => $comfortSamples['electric_orvm'][array_rand($comfortSamples['electric_orvm'])] === 'Yes' ? true : false,

                'rear_defogger' => $comfortSamples['rear_defogger'][array_rand($comfortSamples['rear_defogger'])] === 'Yes' ? true : false,

                'cabin_lamps' => $comfortSamples['cabin_lamps'][array_rand($comfortSamples['cabin_lamps'])] === 'Yes' ? true : false,

                'adjustable_headrests' => $comfortSamples['adjustable_headrests'][array_rand($comfortSamples['adjustable_headrests'])] === 'Yes' ? true : false,

                'split_folding_seat_60_40' => $comfortSamples['split_folding_rear_seat'][array_rand($comfortSamples['split_folding_rear_seat'])] === 'Yes' ? true : false,
            ]);

            // Exterior & Interior (common)
            CarExteriorInterior::create([
                'car_id' => $car->id,
                'headlamps' => $exteriorSamples['headlamps'][array_rand($exteriorSamples['headlamps'])],
                'tail_lamps' => $exteriorSamples['tail_lamps'][array_rand($exteriorSamples['tail_lamps'])],
                'interior_color_scheme' => $exteriorSamples['interior_color'][array_rand($exteriorSamples['interior_color'])],
                // Convert 'Yes'/'No' to boolean true/false
                'fabric_upholstery' => $exteriorSamples['fabric_upholstery'][array_rand($exteriorSamples['fabric_upholstery'])] === 'Yes' ? true : false,
            ]);

            // Technology / Infotainment (common)
            CarTechnologyInfotainment::create([
                'car_id' => $car->id,
                'touchscreen_display_size' => $technologySamples['touchscreen_display_size'][array_rand($technologySamples['touchscreen_display_size'])],
                'audio_system_speakers' => $technologySamples['audio_system_speakers'][array_rand($technologySamples['audio_system_speakers'])],
                'bluetooth_usb_aux' => $technologySamples['bluetooth_usb_aux'][array_rand($technologySamples['bluetooth_usb_aux'])] === 'Yes' ? true : false,
                'android_auto_apple_carplay' => $technologySamples['android_auto_apple_carplay'][array_rand($technologySamples['android_auto_apple_carplay'])],
                'digital_instrument_cluster' => $technologySamples['digital_instrument_cluster'][array_rand($technologySamples['digital_instrument_cluster'])],
            ]);

            // Variants & Colors (common)
            CarVariantColor::create([
                'car_id' => $car->id,
                'variant_name' => $variantSamples['variant_name'][array_rand($variantSamples['variant_name'])],
                'body_color_type' => $variantSamples['body_color_type'][array_rand($variantSamples['body_color_type'])],
            ]);

            // Premium feature values (common)
            foreach ($premiumFeatures as $pf) {
                CarPremiumFeatureValue::create([
                    'car_id' => $car->id,
                    'premium_feature_id' => $pf->id,
                    'value' => (string) rand(0, 1), // boolean as string "0" or "1"
                ]);
            }

            // --- Now conditional seeding based on car_type ---

            if ($carType === 'ICE') {
                // Engine specs + Fuel & Emission + Performance
                $this->seedIceSpecs($car->id);
            } elseif ($carType === 'electric') {
                // Electric Motor + Battery & Range + Performance
                $this->seedElectricSpecs($car->id);
            } elseif ($carType === 'hybrid') {
                // Both Engine & Motor + Battery + Hybrid specific
                $this->seedHybridSpecs($car->id);
            }
        }
    }

    protected function seedIceSpecs(int $carId)
    {
        // Example: seed ICE specific data to your relevant models (create appropriate models and tables)
        // Simplified example for engine and fuel

        // Engine specs table (you should have a model like CarEngineSpec)
        \DB::table('ice_engine_and_performances')->insert([
            'car_id' => $carId,

            'engine_type' => ['Inline-4', 'V6', 'V8', 'Boxer'][array_rand([0, 1, 2, 3])],
            'displacement_cc' => rand(1000, 2500),

            'max_power' => rand(90, 160) . ' PS / ' . rand(66, 120) . ' kW @ ' . rand(5000, 7000) . ' RPM',
            'max_torque' => rand(120, 300) . ' Nm @ ' . rand(1500, 4500) . ' RPM',

            'fuel_system' => ['MPFI', 'CRDI', 'Direct Injection'][array_rand([0, 1, 2])],
            'drive_modes' => ['Eco', 'Sport', 'Comfort', 'Normal'][array_rand([0, 1, 2, 3])],

            'created_at' => now(),
            'updated_at' => now(),
        ]);


        // Fuel & Emission table (example)
        \DB::table('ice_transmission_and_drivetrains')->insert([
            'car_id' => $carId,

            'transmission_type' => ['Manual', 'Automatic', 'CVT', 'DCT'][array_rand(['Manual', 'Automatic', 'CVT', 'DCT'])],
            'number_of_gears' => rand(5, 8),  // typical range for passenger cars
            'drivetrain_type' => ['FWD', 'RWD', 'AWD'][array_rand(['FWD', 'RWD', 'AWD'])],
            'steering_type' => ['Electric', 'Hydraulic', 'Manual'][array_rand(['Electric', 'Hydraulic', 'Manual'])],

            'created_at' => now(),
            'updated_at' => now(),
        ]);


        // Performance table (example)
        \DB::table('ice_fuel_and_emissions')->insert([
            'car_id' => $carId,

            'fuel_type' => ['Petrol', 'Diesel', 'CNG'][array_rand(['Petrol', 'Diesel', 'CNG'])],
            'fuel_tank_capacity' => round(rand(30, 60) + rand(0, 9)/10, 1), // 30.0 to 60.9 litres
            'mileage' => round(rand(100, 250) / 10, 1), // 10.0 to 25.0 km/litre approx.
            'emission_standard' => ['BS4', 'BS6', 'Euro 5', 'Euro 6'][array_rand(['BS4', 'BS6', 'Euro 5', 'Euro 6'])],

            'created_at' => now(),
            'updated_at' => now(),
        ]);

        \DB::table('warranty_and_assistances')->insert([
            'car_id' => $carId,

            'standard_vehicle_warranty' => ['2 years / 50,000 km', '3 years / 100,000 km', '5 years / 150,000 km'][array_rand(['2 years / 50,000 km', '3 years / 100,000 km', '5 years / 150,000 km'])],
            'roadside_assistance' => (bool)rand(0, 1),

            'created_at' => now(),
            'updated_at' => now(),
        ]);


    }

    protected function seedElectricSpecs(int $carId)
    {
        // Motor & Performance
        \DB::table('electric_motor_performances')->insert([
            'car_id' => $carId,

            'motor_type' => ['Permanent Magnet Synchronous', 'Induction', 'BLDC'][array_rand(['Permanent Magnet Synchronous', 'Induction', 'BLDC'])],
            'max_power' => rand(100, 200) . ' kW',
            'max_torque' => rand(250, 500) . ' Nm',
            'acceleration_0_100' => round(rand(30, 80) / 10, 1), // 3.0 to 8.0 sec
            'drive_type' => ['FWD', 'RWD', 'AWD'][array_rand(['FWD', 'RWD', 'AWD'])],
            'top_speed' => rand(140, 220), // km/h

            'created_at' => now(),
            'updated_at' => now(),
        ]);


        // Battery & Range
        \DB::table('electric_battery_ranges')->insert([
            'car_id' => $carId,

            'battery_type' => ['Lithium-ion', 'LFP', 'NMC'][array_rand(['Lithium-ion', 'LFP', 'NMC'])],
            'battery_capacity_kwh' => round(rand(300, 800) / 10, 1), // 30.0 to 80.0 kWh
            'certified_range_km' => rand(250, 520), // e.g., WLTP/ARAI rating
            'real_world_range_km' => rand(200, 480), // Practical range

            'created_at' => now(),
            'updated_at' => now(),
        ]);

        \DB::table('adas_features')->insert([
            'car_id' => $carId,

            'lane_departure_warning' => (bool) rand(0, 1),
            'adaptive_cruise_control' => (bool) rand(0, 1),
            'forward_collision_warning' => (bool) rand(0, 1),

            'created_at' => now(),
            'updated_at' => now(),
        ]);



        \DB::table('electric_warranty_services')->insert([
            'car_id' => $carId,

            'standard_warranty' => ['3 yrs / 100,000 km', '4 yrs / 120,000 km', '5 yrs / 150,000 km'][array_rand([0, 1, 2])],
            'battery_warranty' => ['8 yrs / 160,000 km', '10 yrs / 200,000 km'][array_rand([0, 1])],

            'roadside_assistance_available' => $hasAssistance = (bool) rand(0, 1),
            'roadside_assistance_duration' => $hasAssistance ? ['2 years', '3 years', '5 years'][array_rand([0, 1, 2])] : null,

            'free_service_count' => rand(2, 5),

            'created_at' => now(),
            'updated_at' => now(),
        ]);

    }

    protected function seedHybridSpecs(int $carId)
    {
        // Engine specs part (smaller engine)
        \DB::table('hybrid_engine_motor_performances')->insert([
        'car_id' => $carId,
        
        // Engine
        'engine_type' => ['Petrol', 'Diesel'][array_rand(['Petrol', 'Diesel'])],
        'engine_displacement_cc' => rand(1200, 1800),
        'max_engine_power' => rand(70, 120) . ' kW / ' . rand(95, 160) . ' PS',
        'max_engine_torque' => rand(120, 200) . ' Nm',

        // Motor
        'electric_motor_type' => ['BLDC', 'Permanent Magnet Synchronous'][array_rand(['BLDC', 'Permanent Magnet Synchronous'])],
        'max_motor_power' => rand(40, 80) . ' kW / ' . rand(54, 108) . ' PS',
        'max_motor_torque' => rand(120, 220) . ' Nm',

        // Combined specs
        'combined_output' => rand(120, 180) . ' kW / ' . rand(160, 245) . ' PS',
        'drive_type' => ['FWD', 'RWD', 'AWD'][array_rand(['FWD', 'RWD', 'AWD'])],
        'acceleration_0_100_kmh' => round(rand(60, 100) / 10, 1), // e.g., 6.0 – 10.0 sec

        'drive_modes' => ['Eco, Sport', 'Eco, Power', 'Normal, Sport'][array_rand(['Eco, Sport', 'Eco, Power', 'Normal, Sport'])],
        'hybrid_vehicle_type' => ['Mild Hybrid', 'Full Hybrid', 'Plug-in Hybrid'][array_rand(['Mild Hybrid', 'Full Hybrid', 'Plug-in Hybrid'])],

        'created_at' => now(),
        'updated_at' => now(),
    ]);


        // Electric Motor specs
        \DB::table('hybrid_battery_ranges')->insert([
        'car_id' => $carId,

        'battery_type' => ['Lithium-ion', 'LFP', 'NMC'][array_rand(['Lithium-ion', 'LFP', 'NMC'])],
        'battery_capacity_kwh' => round(rand(10, 25) / 10, 1), // e.g., 1.0 to 2.5 kWh
        'electric_only_range_km' => rand(30, 60), // Hybrids typically support up to ~50 km in EV mode

        'plug_in_charging_time' => ['1.5 hours', '2 hours', '2.5 hours'][array_rand(['1.5 hours', '2 hours', '2.5 hours'])],
        'charging_port' => ['Type 1', 'Type 2'][array_rand(['Type 1', 'Type 2'])],
        'regenerative_braking' => (bool)rand(0, 1),

        'battery_warranty' => ['8 yrs / 160,000 km', '6 yrs / 120,000 km', '10 yrs / 200,000 km'][array_rand(['8 yrs / 160,000 km', '6 yrs / 120,000 km', '10 yrs / 200,000 km'])],

        'created_at' => now(),
        'updated_at' => now(),
    ]);



       \DB::table('hybrid_warranty_services')->insert([
        'car_id' => $carId,

        'vehicle_warranty' => ['3 yrs / 100,000 km', '4 yrs / 120,000 km', '5 yrs / 150,000 km'][array_rand(['3 yrs / 100,000 km', '4 yrs / 120,000 km', '5 yrs / 150,000 km'])],
        'battery_warranty' => ['8 yrs / 160,000 km', '6 yrs / 120,000 km', '10 yrs / 200,000 km'][array_rand(['8 yrs / 160,000 km', '6 yrs / 120,000 km', '10 yrs / 200,000 km'])],
        'charging_system_warranty' => ['3 yrs / 60,000 km', '5 yrs / 80,000 km', '6 yrs / 100,000 km'][array_rand(['3 yrs / 60,000 km', '5 yrs / 80,000 km', '6 yrs / 100,000 km'])],

        'created_at' => now(),
        'updated_at' => now(),
    ]);


    
    }
}
