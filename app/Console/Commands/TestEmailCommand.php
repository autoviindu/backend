<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use App\Mail\VerificationEmail;
use App\Models\User;
use Illuminate\Support\Str;

class TestEmailCommand extends Command
{
    protected $signature = 'test:email {email}';
    protected $description = 'Test email sending functionality';

    public function handle()
    {
        $email = $this->argument('email');
        
        // Create a test user object
        $testUser = new User();
        $testUser->name = 'Test User';
        $testUser->email = $email;
        
        // Generate a test token
        $testToken = Str::random(64);
        
        try {
            $this->info("Sending test verification email to: {$email}");
            
            Mail::to($email)->send(new VerificationEmail($testUser, $testToken));
            
            $this->info("✅ Email sent successfully!");
            $this->info("Check your inbox at: {$email}");
            
        } catch (\Exception $e) {
            $this->error("❌ Failed to send email: " . $e->getMessage());
            $this->error("Error details: " . $e->getTraceAsString());
        }
    }
}