<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Powertrain;

class EnhancedPowertrainSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $powertrains = [
            // ICE Powertrains
            [
                'fuel_type' => 'Petrol',
                'display_name' => '1.0L Petrol Manual',
                'engine_category' => 'ICE',
                'displacement' => '1.0L',
                'transmission_type' => 'Manual',
                'description' => 'Efficient 1.0L petrol engine with manual transmission',
                'is_active' => true
            ],
            [
                'fuel_type' => 'Petrol',
                'display_name' => '1.2L Petrol Automatic',
                'engine_category' => 'ICE',
                'displacement' => '1.2L',
                'transmission_type' => 'Automatic',
                'description' => 'Smooth 1.2L petrol engine with automatic transmission',
                'is_active' => true
            ],
            [
                'fuel_type' => 'Petrol',
                'display_name' => '1.5L Petrol CVT',
                'engine_category' => 'ICE',
                'displacement' => '1.5L',
                'transmission_type' => 'CVT',
                'description' => 'Advanced 1.5L petrol engine with CVT transmission',
                'is_active' => true
            ],
            [
                'fuel_type' => 'Diesel',
                'display_name' => '1.5L Diesel Manual',
                'engine_category' => 'ICE',
                'displacement' => '1.5L',
                'transmission_type' => 'Manual',
                'description' => 'Fuel-efficient 1.5L diesel engine with manual transmission',
                'is_active' => true
            ],
            [
                'fuel_type' => 'Diesel',
                'display_name' => '2.0L Diesel Automatic',
                'engine_category' => 'ICE',
                'displacement' => '2.0L',
                'transmission_type' => 'Automatic',
                'description' => 'Powerful 2.0L diesel engine with automatic transmission',
                'is_active' => true
            ],

            // Electric Powertrains
            [
                'fuel_type' => 'Electric',
                'display_name' => 'Single Motor Electric',
                'engine_category' => 'Electric',
                'displacement' => null,
                'transmission_type' => 'Single-Speed',
                'description' => 'Single electric motor with single-speed transmission',
                'is_active' => true
            ],
            [
                'fuel_type' => 'Electric',
                'display_name' => 'Dual Motor Electric AWD',
                'engine_category' => 'Electric',
                'displacement' => null,
                'transmission_type' => 'Single-Speed',
                'description' => 'Dual electric motors with all-wheel drive capability',
                'is_active' => true
            ],

            // Hybrid Powertrains
            [
                'fuel_type' => 'Hybrid',
                'display_name' => '1.5L Hybrid CVT',
                'engine_category' => 'Hybrid',
                'displacement' => '1.5L',
                'transmission_type' => 'CVT',
                'description' => 'Efficient 1.5L petrol-electric hybrid with CVT',
                'is_active' => true
            ],
            [
                'fuel_type' => 'Hybrid',
                'display_name' => '2.0L Strong Hybrid',
                'engine_category' => 'Hybrid',
                'displacement' => '2.0L',
                'transmission_type' => 'CVT',
                'description' => 'Advanced 2.0L strong hybrid system with CVT',
                'is_active' => true
            ],
            [
                'fuel_type' => 'Plug-in Hybrid',
                'display_name' => '1.4L PHEV',
                'engine_category' => 'Hybrid',
                'displacement' => '1.4L',
                'transmission_type' => 'Automatic',
                'description' => 'Plug-in hybrid with 1.4L engine and electric motor',
                'is_active' => true
            ],

            // CNG/Alternative Fuels
            [
                'fuel_type' => 'CNG',
                'display_name' => '1.2L CNG Manual',
                'engine_category' => 'ICE',
                'displacement' => '1.2L',
                'transmission_type' => 'Manual',
                'description' => 'Eco-friendly 1.2L CNG engine with manual transmission',
                'is_active' => true
            ]
        ];

        foreach ($powertrains as $powertrain) {
            // Check if powertrain already exists to avoid duplicates
            $existing = Powertrain::where('fuel_type', $powertrain['fuel_type'])
                ->where('display_name', $powertrain['display_name'])
                ->first();

            if (!$existing) {
                Powertrain::create($powertrain);
                $this->command->info("Created powertrain: {$powertrain['display_name']}");
            } else {
                // Update existing with new fields
                $existing->update(array_filter($powertrain, fn($value) => $value !== null));
                $this->command->info("Updated powertrain: {$powertrain['display_name']}");
            }
        }

        $this->command->info('Enhanced powertrain seeding completed!');
    }
}