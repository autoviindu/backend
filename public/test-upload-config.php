<?php
// Test script to check PHP upload configuration
// Remove this file after testing for security

header('Content-Type: application/json');

$config = [
    'upload_max_filesize' => ini_get('upload_max_filesize'),
    'post_max_size' => ini_get('post_max_size'),
    'max_execution_time' => ini_get('max_execution_time'),
    'max_input_time' => ini_get('max_input_time'),
    'memory_limit' => ini_get('memory_limit'),
    'max_file_uploads' => ini_get('max_file_uploads'),
    'max_input_vars' => ini_get('max_input_vars'),
];

// Convert to bytes for comparison
function convertToBytes($value) {
    $unit = strtolower(substr($value, -1));
    $value = (int) $value;
    
    switch ($unit) {
        case 'g': $value *= 1024;
        case 'm': $value *= 1024;
        case 'k': $value *= 1024;
    }
    
    return $value;
}

$status = [
    'upload_max_filesize_bytes' => convertToBytes($config['upload_max_filesize']),
    'post_max_size_bytes' => convertToBytes($config['post_max_size']),
    'recommended' => [
        'upload_max_filesize' => '100M',
        'post_max_size' => '100M',
        'max_execution_time' => '300',
        'memory_limit' => '256M'
    ]
];

echo json_encode([
    'current_config' => $config,
    'analysis' => $status,
    'issues' => [
        'post_too_small' => convertToBytes($config['post_max_size']) < 100 * 1024 * 1024,
        'upload_too_small' => convertToBytes($config['upload_max_filesize']) < 100 * 1024 * 1024,
    ]
], JSON_PRETTY_PRINT);
?>