<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use App\Models\User;

class OtpEmail extends Mailable
{
    use Queueable, SerializesModels;

    public $user;
    public $otp;
    public $type;

    public function __construct(User $user, $otp, $type = 'password_change')
    {
        $this->user = $user;
        $this->otp = $otp;
        $this->type = $type;
    }

    public function envelope(): Envelope
    {
        $subject = match($this->type) {
            'password_change' => 'Your Password Change OTP - Auto Viindu',
            'email_verification' => 'Your Email Verification OTP - Auto Viindu',
            default => 'Your OTP Code - Auto Viindu'
        };

        return new Envelope(
            subject: $subject,
        );
    }

    public function content(): Content
    {
        return new Content(
            htmlString: $this->getHtmlContent(),
            textString: $this->getTextContent()
        );
    }

    public function attachments(): array
    {
        return [];
    }

    private function getHtmlContent(): string
    {
        $title = match($this->type) {
            'password_change' => 'Password Change Verification',
            'email_verification' => 'Email Verification',
            default => 'Verification Code'
        };

        $message = match($this->type) {
            'password_change' => 'You requested to change your password. Please use the OTP code below to verify your identity and proceed with the password change.',
            'email_verification' => 'Please use the OTP code below to verify your email address.',
            default => 'Please use the OTP code below to complete your verification.'
        };

        return "
        <!DOCTYPE html>
        <html lang='en'>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>{$title}</title>
            <style>
                body { 
                    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
                    margin: 0; 
                    padding: 0; 
                    background: linear-gradient(135deg, #fafcfa 0%, #f3faf6 100%);
                }
                .container { 
                    max-width: 600px; 
                    margin: 0 auto; 
                    background: white; 
                    border-radius: 24px; 
                    overflow: hidden;
                    box-shadow: 0 20px 40px rgba(17, 99, 56, 0.1);
                }
                .header { 
                    background: linear-gradient(135deg, #116338 0%, #d4af37 100%); 
                    padding: 40px 30px; 
                    text-align: center; 
                    color: white; 
                }
                .logo { 
                    width: 80px; 
                    height: 80px; 
                    background: rgba(255, 255, 255, 0.1);
                    border-radius: 16px;
                    margin: 0 auto 20px;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    font-size: 24px;
                    font-weight: bold;
                }
                .content { 
                    padding: 40px 30px; 
                    text-align: center; 
                }
                .title { 
                    color: #172b16; 
                    font-size: 28px; 
                    font-weight: bold; 
                    margin-bottom: 16px; 
                }
                .subtitle { 
                    color: #6dd78e; 
                    font-size: 16px; 
                    margin-bottom: 30px; 
                    line-height: 1.5;
                }
                .otp-box {
                    background: linear-gradient(135deg, #f8fcf9 0%, #e9f5ef 100%);
                    border: 2px solid #d4af37;
                    border-radius: 16px;
                    padding: 30px;
                    margin: 30px 0;
                    text-align: center;
                }
                .otp-code {
                    font-size: 36px;
                    font-weight: bold;
                    color: #116338;
                    letter-spacing: 8px;
                    font-family: 'Courier New', monospace;
                    margin: 0;
                    text-shadow: 2px 2px 4px rgba(0,0,0,0.1);
                }
                .otp-label {
                    color: #6dd78e;
                    font-size: 14px;
                    margin-top: 10px;
                    font-weight: bold;
                }
                .footer { 
                    background: #f8fcf9; 
                    padding: 30px; 
                    text-align: center; 
                    color: #6dd78e; 
                    font-size: 14px; 
                    border-top: 1px solid #e9f5ef;
                }
                .security-note {
                    background: #fff3cd;
                    border: 1px solid #ffeaa7;
                    border-radius: 12px;
                    padding: 20px;
                    margin: 30px 0;
                    color: #856404;
                    font-size: 14px;
                    line-height: 1.5;
                }
                .expiry-notice {
                    background: #f8d7da;
                    border: 1px solid #f5c6cb;
                    border-radius: 12px;
                    padding: 20px;
                    margin: 30px 0;
                    color: #721c24;
                    font-size: 14px;
                    line-height: 1.5;
                }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <div class='logo'>AV</div>
                    <h1 style='margin: 0; font-size: 32px;'>AUTO VIINDU</h1>
                    <p style='margin: 10px 0 0 0; opacity: 0.9;'>Your Automotive Partner</p>
                </div>
                
                <div class='content'>
                    <h2 class='title'>{$title}</h2>
                    <p class='subtitle'>
                        Hello {$this->user->name},<br><br>
                        {$message}
                    </p>
                    
                    <div class='otp-box'>
                        <div class='otp-code'>{$this->otp}</div>
                        <div class='otp-label'>YOUR OTP CODE</div>
                    </div>
                    
                    <div class='security-note'>
                        <strong>🔒 Security Notice:</strong><br>
                        Never share this OTP with anyone. Auto Viindu staff will never ask you for your OTP code.
                    </div>
                    
                    <div class='expiry-notice'>
                        <strong>⏰ Important:</strong><br>
                        This OTP will expire in 10 minutes for your security. If you didn't request this, please ignore this email.
                    </div>
                </div>
                
                <div class='footer'>
                    <p><strong>Auto Viindu Team</strong></p>
                    <p>Your trusted automotive marketplace</p>
                    <p style='margin-top: 20px; font-size: 12px; opacity: 0.8;'>
                        © " . date('Y') . " Auto Viindu. All rights reserved.
                    </p>
                </div>
            </div>
        </body>
        </html>";
    }

    private function getTextContent(): string
    {
        $title = match($this->type) {
            'password_change' => 'Password Change Verification',
            'email_verification' => 'Email Verification',
            default => 'Verification Code'
        };

        $message = match($this->type) {
            'password_change' => 'You requested to change your password. Please use the OTP code below to verify your identity and proceed with the password change.',
            'email_verification' => 'Please use the OTP code below to verify your email address.',
            default => 'Please use the OTP code below to complete your verification.'
        };

        return "
        {$title} - Auto Viindu
        
        Hello {$this->user->name},
        
        {$message}
        
        Your OTP Code: {$this->otp}
        
        SECURITY NOTICE:
        - Never share this OTP with anyone
        - This OTP will expire in 10 minutes
        - If you didn't request this, please ignore this email
        
        Best regards,
        Auto Viindu Team
        ";
    }
}