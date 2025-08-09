<?php

namespace Database\Seeders\DOTM;

use App\Models\DOTM\DotmServiceCategory;
use Illuminate\Database\Seeder;

class DotmServiceCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Vehicle Registration',
                'slug' => 'vehicle-registration',
                'description' => 'All vehicle registration related services including new registration, ownership transfer, and document renewals',
                'icon' => 'car',
                'sort_order' => 1,
                'is_active' => true,
            ],
            [
                'name' => 'Licensing Services',
                'slug' => 'licensing-services',
                'description' => 'Driving license and professional license services including new applications, renewals, and international permits',
                'icon' => 'id-card',
                'sort_order' => 2,
                'is_active' => true,
            ],
            [
                'name' => 'Documentation & Compliance',
                'slug' => 'documentation-compliance',
                'description' => 'Legal documents and compliance services including route permits, fitness certificates, and tax payments',
                'icon' => 'file-text',
                'sort_order' => 3,
                'is_active' => true,
            ],
            [
                'name' => 'Value-Added Services',
                'slug' => 'value-added-services',
                'description' => 'Premium and additional services including express processing, document delivery, and consultation',
                'icon' => 'star',
                'sort_order' => 4,
                'is_active' => true,
            ],
            [
                'name' => 'Business Services',
                'slug' => 'business-services',
                'description' => 'Commercial and bulk services for businesses, fleet operators, and transport companies',
                'icon' => 'briefcase',
                'sort_order' => 5,
                'is_active' => true,
            ],
            [
                'name' => 'Educational Services',
                'slug' => 'educational-services',
                'description' => 'Training, seminars, and educational content related to traffic rules and vehicle management',
                'icon' => 'book',
                'sort_order' => 6,
                'is_active' => true,
            ],
        ];

        foreach ($categories as $category) {
            DotmServiceCategory::updateOrCreate(
                ['slug' => $category['slug']],
                $category
            );
        }

        $this->command->info('DOTM service categories seeded successfully.');
    }
}