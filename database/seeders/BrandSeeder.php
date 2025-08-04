<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Brand;

class BrandSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $brands = [
            [
                'name' => 'Toyota',
                'description' => 'Toyota Motor Corporation is a Japanese multinational automotive manufacturer known for reliability and innovation.',
                'country_of_origin' => 'Japan',
                'is_active' => true,
            ],
            [
                'name' => 'Honda',
                'description' => 'Honda Motor Co., Ltd. is a Japanese public multinational conglomerate known for automobiles, motorcycles, and power equipment.',
                'country_of_origin' => 'Japan',
                'is_active' => true,
            ],
            [
                'name' => 'Hyundai',
                'description' => 'Hyundai Motor Company is a South Korean multinational automotive manufacturer known for quality and value.',
                'country_of_origin' => 'South Korea',
                'is_active' => true,
            ],
            [
                'name' => 'Maruti Suzuki',
                'description' => 'Maruti Suzuki India Limited is an Indian automobile manufacturer, known for affordable and fuel-efficient cars.',
                'country_of_origin' => 'India',
                'is_active' => true,
            ],
            [
                'name' => 'Tata',
                'description' => 'Tata Motors Limited is an Indian multinational automotive manufacturing company, known for commercial vehicles and passenger cars.',
                'country_of_origin' => 'India',
                'is_active' => true,
            ],
            [
                'name' => 'Mahindra',
                'description' => 'Mahindra & Mahindra Limited is an Indian multinational automotive manufacturing corporation known for SUVs and utility vehicles.',
                'country_of_origin' => 'India',
                'is_active' => true,
            ],
            [
                'name' => 'BMW',
                'description' => 'Bayerische Motoren Werke AG is a German multinational manufacturer of luxury vehicles and motorcycles.',
                'country_of_origin' => 'Germany',
                'is_active' => true,
            ],
            [
                'name' => 'Mercedes-Benz',
                'description' => 'Mercedes-Benz is a German luxury automotive brand known for high-quality vehicles, buses, coaches, and trucks.',
                'country_of_origin' => 'Germany',
                'is_active' => true,
            ],
            [
                'name' => 'Audi',
                'description' => 'Audi AG is a German automotive manufacturer of luxury vehicles known for innovative technology and design.',
                'country_of_origin' => 'Germany',
                'is_active' => true,
            ],
            [
                'name' => 'Ford',
                'description' => 'Ford Motor Company is an American multinational automobile manufacturer known for innovation and mass production.',
                'country_of_origin' => 'United States',
                'is_active' => true,
            ],
            [
                'name' => 'Chevrolet',
                'description' => 'Chevrolet is an American automobile division of General Motors known for affordable and reliable vehicles.',
                'country_of_origin' => 'United States',
                'is_active' => true,
            ],
            [
                'name' => 'Volkswagen',
                'description' => 'Volkswagen AG is a German motor vehicle manufacturer known for the iconic Beetle and quality engineering.',
                'country_of_origin' => 'Germany',
                'is_active' => true,
            ],
            [
                'name' => 'Nissan',
                'description' => 'Nissan Motor Co., Ltd. is a Japanese multinational automobile manufacturer known for innovation and technology.',
                'country_of_origin' => 'Japan',
                'is_active' => true,
            ],
            [
                'name' => 'Kia',
                'description' => 'Kia Corporation is a South Korean multinational automotive manufacturer known for stylish design and warranty.',
                'country_of_origin' => 'South Korea',
                'is_active' => true,
            ],
            [
                'name' => 'Renault',
                'description' => 'Renault S.A. is a French multinational automobile manufacturer known for innovation and European design.',
                'country_of_origin' => 'France',
                'is_active' => true,
            ],
        ];

        foreach ($brands as $brandData) {
            Brand::firstOrCreate(
                ['name' => $brandData['name']],
                $brandData
            );
        }

        $this->command->info('Brands seeded successfully!');
    }
}