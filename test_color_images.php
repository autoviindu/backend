<?php
// Test script to check if color images exist in the database
require_once 'vendor/autoload.php';

// Load Laravel's bootstrap file
require_once 'bootstrap/app.php';

use Illuminate\Support\Facades\DB;

// Check if images exist for color IDs 461 and 462
$colorIds = [461, 462];

foreach ($colorIds as $colorId) {
    $images = DB::table('images')
        ->where('color_id', $colorId)
        ->get();
    
    echo "Color ID: $colorId\n";
    echo "Images found: " . $images->count() . "\n";
    
    foreach ($images as $image) {
        echo "  - Image ID: $image->id, URL: $image->url, Type: $image->type\n";
    }
    
    echo "\n";
}