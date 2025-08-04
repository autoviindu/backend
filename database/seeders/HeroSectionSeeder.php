<?php

namespace Database\Seeders;

use App\Models\HeroSection;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class HeroSectionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $heroSections = [
            [
                'title' => 'Find Your Perfect Car',
                'subtitle' => 'Discover the best deals on new and used vehicles',
                'cta_text' => 'Start Your Search',
                'image_path' => 'sliderImages/slider1.jpg',
                'image_alt' => 'Modern cars in showroom',
                'is_active' => true,
                'display_order' => 1,
                'link_type' => 'page',
                'link_value' => '/cars',
                'gradient_overlay' => [
                    'from' => 'from-black/70',
                    'via' => 'via-black/40', 
                    'to' => 'to-black/20'
                ],
                'description' => 'Browse through our extensive collection of new and pre-owned vehicles from trusted dealers.'
            ],
            [
                'title' => 'Premium Car Experience',
                'subtitle' => 'Quality vehicles with unmatched service',
                'cta_text' => 'Explore Premium',
                'image_path' => 'sliderImages/slider2.jpg',
                'image_alt' => 'Luxury car interior',
                'is_active' => true,
                'display_order' => 2,
                'link_type' => 'url',
                'link_value' => '/cars?price_min=2000000',
                'gradient_overlay' => [
                    'from' => 'from-black/70',
                    'via' => 'via-black/40',
                    'to' => 'to-black/20'
                ],
                'description' => 'Experience luxury and comfort with our premium vehicle collection.'
            ],
            [
                'title' => 'Your Dream Car Awaits',
                'subtitle' => 'Browse thousands of cars from trusted dealers',
                'cta_text' => 'Browse Cars',
                'image_path' => 'sliderImages/slider3.jpg',
                'image_alt' => 'Car dealership exterior',
                'is_active' => true,
                'display_order' => 3,
                'link_type' => 'page',
                'link_value' => '/cars',
                'gradient_overlay' => [
                    'from' => 'from-black/70',
                    'via' => 'via-black/40',
                    'to' => 'to-black/20'
                ],
                'description' => 'Find your dream car from our vast inventory of quality vehicles.'
            ]
        ];

        foreach ($heroSections as $heroSection) {
            HeroSection::create($heroSection);
        }
    }
}
