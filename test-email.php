<?php

require_once 'vendor/autoload.php';

use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Mail;
use App\Mail\VerificationEmail;
use App\Models\User;

// Bootstrap Laravel
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

try {
    // Test mail configuration
    echo "Testing mail configuration...\n";
    echo "Mail Driver: " . config('mail.default') . "\n";
    echo "Mail Host: " . config('mail.mailers.smtp.host') . "\n";
    echo "Mail Port: " . config('mail.mailers.smtp.port') . "\n";
    echo "Mail From: " . config('mail.from.address') . "\n";
    
    // Create a test user
    $testUser = new User();
    $testUser->name = 'Test User';
    $testUser->email = 'test@example.com'; // Change this to your email
    
    // Send test email
    echo "\nSending test verification email...\n";
    Mail::to($testUser->email)->send(new VerificationEmail($testUser, 'test-token-123'));
    
    echo "Email sent successfully!\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Trace: " . $e->getTraceAsString() . "\n";
}