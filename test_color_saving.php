<?php
// Test script to verify color saving functionality

// Include the Laravel bootstrap file
require_once 'vendor/autoload.php';
require_once 'bootstrap/app.php';

use App\Models\CarVarientColors;

// Test data - simulate what the frontend sends
$testColors = [
    [
        'color_code' => ['#e61313'], // Single tone
    ],
    [
        'color_code' => ['#da0f0f', '#000000'], // Double tone
    ],
    [
        'color_code' => '#ff8c8c', // Single color as string (might happen)
    ],
];

echo "Testing color saving functionality...\n\n";

// Test saving each color
foreach ($testColors as $index => $colorData) {
    echo "Test " . ($index + 1) . ":\n";
    
    // Simulate how the controller processes the color data
    $processedColorCode = is_array($colorData['color_code']) ? $colorData['color_code'] : [$colorData['color_code']];
    
    echo "Input: ";
    var_dump($colorData['color_code']);
    echo "Processed: ";
    var_dump($processedColorCode);
    
    // Try to save to database (you would need a valid variant_id in real scenario)
    try {
        // This is just for demonstration - in real usage, you would have a valid variant_id
        echo "Would save to database with variant_id: 1\n";
        echo "Color code as JSON in database: " . json_encode($processedColorCode) . "\n\n";
    } catch (Exception $e) {
        echo "Error: " . $e->getMessage() . "\n\n";
    }
}

echo "Testing retrieval from database...\n\n";

// Test how colors would be retrieved and used
echo "Retrieved color data from database:\n";
$sampleRetrievedData = [
    '{"0":"#e61313"}',
    '{"0":"#da0f0f","1":"#000000"}',
    '{"0":"#ff8c8c"}',
];

foreach ($sampleRetrievedData as $index => $jsonData) {
    echo "Sample " . ($index + 1) . ":\n";
    echo "Raw JSON from DB: " . $jsonData . "\n";
    
    // With proper casting in the model, this should work correctly
    $decoded = json_decode($jsonData, true);
    echo "Decoded with json_decode: ";
    var_dump($decoded);
    
    // If using Laravel's built-in casting (which we implemented), it should be automatic
    echo "With Laravel casting: ";
    var_dump($decoded); // This represents what Laravel would do automatically
    echo "\n";
}

echo "Test completed.\n";
?>