<?php

// Simple script to run the expo category seeder
require_once __DIR__ . '/vendor/autoload.php';

use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\DB;
use App\Models\Category;

// Initialize Laravel
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

try {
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
        
        echo "✅ Expo category created successfully.\n";
    } else {
        echo "ℹ️ Expo category already exists.\n";
    }
    
    // Also create a few sample categories if they don't exist
    $categories = [
        [
            'name' => 'News',
            'slug' => 'news',
            'description' => 'Latest automotive news and updates',
            'color' => '#3B82F6',
            'icon' => 'newspaper',
            'sort_order' => 1,
        ],
        [
            'name' => 'Reviews',
            'slug' => 'reviews',
            'description' => 'Professional car reviews and ratings',
            'color' => '#EF4444',
            'icon' => 'star',
            'sort_order' => 2,
        ],
        [
            'name' => 'Guides',
            'slug' => 'guides',
            'description' => 'Buying guides and helpful tips',
            'color' => '#10B981',
            'icon' => 'book',
            'sort_order' => 3,
        ]
    ];
    
    foreach ($categories as $categoryData) {
        $existing = Category::where('slug', $categoryData['slug'])->first();
        if (!$existing) {
            Category::create(array_merge($categoryData, ['is_active' => true]));
            echo "✅ {$categoryData['name']} category created.\n";
        }
    }
    
    echo "🎉 All categories are ready!\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}