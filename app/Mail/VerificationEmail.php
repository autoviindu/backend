<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use App\Models\User;

class VerificationEmail extends Mailable
{
    use Queueable, SerializesModels;

    public $user;
    public $verificationUrl;

    public function __construct(User $user, string $verificationToken)
    {
        $this->user = $user;
        $baseUrl = env('APP_FRONTEND_URL', 'https://dev.autoviindu.com');
        $this->verificationUrl = "{$baseUrl}/verify-email?token={$verificationToken}";
    }

    public function build()
    {
        return $this->subject('Verify your Auto Viindu account')
                    ->view('emails.verification')
                    ->with([
                        'userName' => $this->user->name,
                        'verificationUrl' => $this->verificationUrl,
                        'currentYear' => date('Y')
                    ]);
    }

    private function buildHtml()
    {
        $userName = htmlspecialchars($this->user->name);
        $verificationUrl = htmlspecialchars($this->verificationUrl);
        $currentYear = date('Y');
        
        return '
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Your Auto Viindu Account</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            padding: 20px;
        }
        .email-container {
            max-width: 600px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
        }
        .header {
            background: linear-gradient(135deg, #116338 0%, #1a7a4a 100%);
            padding: 40px 30px;
            text-align: center;
            color: white;
            position: relative;
        }
        .header::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url("data:image/svg+xml,%3Csvg width="60" height="60" viewBox="0 0 60 60" xmlns="http://www.w3.org/2000/svg"%3E%3Cg fill="none" fill-rule="evenodd"%3E%3Cg fill="%23ffffff" fill-opacity="0.05"%3E%3Ccircle cx="30" cy="30" r="4"/%3E%3C/g%3E%3C/g%3E%3C/svg%3E") repeat;
        }
        .logo {
            width: 80px;
            height: 80px;
            background: rgba(255,255,255,0.15);
            border-radius: 20px;
            margin: 0 auto 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            font-weight: bold;
            position: relative;
            z-index: 1;
        }
        .header h1 {
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 8px;
            position: relative;
            z-index: 1;
        }
        .header p {
            font-size: 16px;
            opacity: 0.9;
            position: relative;
            z-index: 1;
        }
        .content {
            padding: 50px 40px;
            text-align: center;
        }
        .welcome-title {
            font-size: 28px;
            font-weight: 700;
            color: #2d3748;
            margin-bottom: 16px;
        }
        .welcome-subtitle {
            font-size: 18px;
            color: #4a5568;
            margin-bottom: 32px;
            line-height: 1.5;
        }
        .verify-button {
            display: inline-block;
            background: linear-gradient(135deg, #116338 0%, #1a7a4a 100%);
            color: white;
            padding: 16px 32px;
            text-decoration: none;
            border-radius: 50px;
            font-weight: 600;
            font-size: 16px;
            margin: 24px 0;
            transition: all 0.3s ease;
            box-shadow: 0 8px 25px rgba(17, 99, 56, 0.3);
        }
        .verify-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 35px rgba(17, 99, 56, 0.4);
        }
        .security-notice {
            background: linear-gradient(135deg, #f7fafc 0%, #edf2f7 100%);
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 24px;
            margin: 32px 0;
            text-align: left;
        }
        .security-notice h3 {
            color: #2d3748;
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
        }
        .security-notice p {
            color: #4a5568;
            font-size: 14px;
            line-height: 1.5;
        }
        .link-fallback {
            margin-top: 32px;
            padding: 20px;
            background: #f8fafc;
            border-radius: 8px;
            border-left: 4px solid #116338;
        }
        .link-fallback p {
            font-size: 14px;
            color: #4a5568;
            margin-bottom: 8px;
        }
        .link-fallback a {
            color: #116338;
            word-break: break-all;
            font-size: 13px;
        }
        .footer {
            background: #f8fafc;
            padding: 32px;
            text-align: center;
            border-top: 1px solid #e2e8f0;
        }
        .footer-brand {
            font-size: 18px;
            font-weight: 600;
            color: #2d3748;
            margin-bottom: 8px;
        }
        .footer-tagline {
            font-size: 14px;
            color: #718096;
            margin-bottom: 16px;
        }
        .footer-copyright {
            font-size: 12px;
            color: #a0aec0;
        }
        .divider {
            height: 1px;
            background: linear-gradient(90deg, transparent, #e2e8f0, transparent);
            margin: 24px 0;
        }
        @media (max-width: 600px) {
            .email-container { margin: 10px; border-radius: 12px; }
            .header { padding: 30px 20px; }
            .content { padding: 40px 24px; }
            .welcome-title { font-size: 24px; }
            .welcome-subtitle { font-size: 16px; }
        }
    </style>
</head>
<body>
    <div class="email-container">
        <div class="header">
            <div class="logo">🚗</div>
            <h1>AUTO VIINDU</h1>
            <p>Your Trusted Automotive Partner</p>
        </div>
        
        <div class="content">
            <h2 class="welcome-title">Welcome to Auto Viindu, ' . $userName . '!</h2>
            <p class="welcome-subtitle">
                Thank you for joining our automotive community. We\'re excited to have you on board! 
                To complete your registration and secure your account, please verify your email address.
            </p>
            
            <a href="' . $verificationUrl . '" class="verify-button">
                ✅ Verify My Email Address
            </a>
            
            <div class="security-notice">
                <h3>🔒 Security Notice</h3>
                <p>
                    This verification link will expire in <strong>24 hours</strong> for your security. 
                    If you didn\'t create an account with Auto Viindu, please ignore this email and no action is required.
                </p>
            </div>
            
            <div class="divider"></div>
            
            <div class="link-fallback">
                <p><strong>Button not working?</strong></p>
                <p>Copy and paste this link into your browser:</p>
                <a href="' . $verificationUrl . '">' . $verificationUrl . '</a>
            </div>
        </div>
        
        <div class="footer">
            <div class="footer-brand">Auto Viindu Team</div>
            <div class="footer-tagline">Connecting you with your perfect vehicle</div>
            <div class="footer-copyright">
                © ' . $currentYear . ' Auto Viindu. All rights reserved.
            </div>
        </div>
    </div>
</body>
</html>';
    }

    private function buildText()
    {
        return "🚗 Welcome to Auto Viindu, {$this->user->name}!\n\n" .
               "Thank you for joining our automotive community!\n\n" .
               "To complete your registration, please verify your email address by visiting:\n" .
               "{$this->verificationUrl}\n\n" .
               "🔒 This verification link will expire in 24 hours for your security.\n\n" .
               "If you didn't create an account with Auto Viindu, please ignore this email.\n\n" .
               "Best regards,\n" .
               "Auto Viindu Team\n" .
               "Your Trusted Automotive Partner";
    }
}