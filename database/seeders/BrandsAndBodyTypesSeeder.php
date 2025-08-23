<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Brand;
use App\Models\BodyType;

class BrandsAndBodyTypesSeeder extends Seeder
{
    public function run()
    {
        // Popular car brands in Nepal
        $brands = [
            ['name' => 'Toyota', 'country_of_origin' => 'Japan', 'is_active' => true],
            ['name' => 'Honda', 'country_of_origin' => 'Japan', 'is_active' => true],
            ['name' => 'Hyundai', 'country_of_origin' => 'South Korea', 'is_active' => true],
            ['name' => 'Maruti Suzuki', 'country_of_origin' => 'India', 'is_active' => true],
            ['name' => 'Tata', 'country_of_origin' => 'India', 'is_active' => true],
            ['name' => 'Mahindra', 'country_of_origin' => 'India', 'is_active' => true],
            ['name' => 'Nissan', 'country_of_origin' => 'Japan', 'is_active' => true],
            ['name' => 'Mitsubishi', 'country_of_origin' => 'Japan', 'is_active' => true],
            ['name' => 'Ford', 'country_of_origin' => 'USA', 'is_active' => true],
            ['name' => 'Volkswagen', 'country_of_origin' => 'Germany', 'is_active' => true],
            ['name' => 'Skoda', 'country_of_origin' => 'Czech Republic', 'is_active' => true],
            ['name' => 'Kia', 'country_of_origin' => 'South Korea', 'is_active' => true],
            ['name' => 'Chevrolet', 'country_of_origin' => 'USA', 'is_active' => true],
            ['name' => 'Isuzu', 'country_of_origin' => 'Japan', 'is_active' => true],
            ['name' => 'Bajaj', 'country_of_origin' => 'India', 'is_active' => true],
            ['name' => 'Ashok Leyland', 'country_of_origin' => 'India', 'is_active' => true],
            ['name' => 'Eicher', 'country_of_origin' => 'India', 'is_active' => true],
            ['name' => 'Force', 'country_of_origin' => 'India', 'is_active' => true],
            ['name' => 'Daewoo', 'country_of_origin' => 'South Korea', 'is_active' => true],
            ['name' => 'Fiat', 'country_of_origin' => 'Italy', 'is_active' => true],
        ];

        foreach ($brands as $brandData) {
            Brand::firstOrCreate(
                ['name' => $brandData['name']],
                $brandData
            );
        }

        // Common body types for cars
        $bodyTypes = [
            ['type' => 'Sedan'],
            ['type' => 'SUV'],
            ['type' => 'Hatchback'],
            ['type' => 'MPV'],
            ['type' => 'Crossover'],
            ['type' => 'Pickup'],
            ['type' => 'Coupe'],
            ['type' => 'Convertible'],
            ['type' => 'Wagon'],
            ['type' => 'Van'],
            ['type' => 'Truck'],
            ['type' => 'Bus'],
            ['type' => 'Micro Bus'],
            ['type' => 'Three Wheeler'],
            ['type' => 'Two Wheeler'],
            ['type' => 'Electric'],
        ];

        foreach ($bodyTypes as $bodyTypeData) {
            // Generate slug from type if not provided
            if (!isset($bodyTypeData['slug'])) {
                $bodyTypeData['slug'] = \Illuminate\Support\Str::slug($bodyTypeData['type']);
            }
            
            BodyType::firstOrCreate(
                ['type' => $bodyTypeData['type']],
                $bodyTypeData
            );
        }

        $this->command->info('Brands and Body Types seeded successfully!');
    }
}