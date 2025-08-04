<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Category;
use Illuminate\Support\Str;

class ExpoCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Check if expo category already exists
        $existingCategory = Category::where('slug', 'expo')->first();
        
        if (!$existingCategory) {
            Category::create([
                'name' => 'Expo',
                'slug' => 'expo',
                'description' => 'Automotive exhibitions, trade shows, and industry events',
                'color' => '#FF6B35', // Orange color for expo events
                'icon' => 'calendar', // Icon for events
                'sort_order' => 10,
                'is_active' => true,
            ]);
            
            $this->command->info('Expo category created successfully.');
        } else {
            $this->command->info('Expo category already exists.');
        }
    }
}