<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use App\Models\User;

class VerificationEmail extends Mailable
{
    use Queueable, SerializesModels;

    public $user;
    public $verificationToken;
    public $verificationUrl;

    /**
     * Create a new message instance.
     */
    public function __construct(User $user, string $verificationToken)
    {
        $this->user = $user;
        $this->verificationToken = $verificationToken;
        $this->verificationUrl = $this->generateVerificationUrl($verificationToken);
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Verify your Auto Viindu account',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            htmlString: $this->getHtmlContent(),
            textString: $this->getTextContent()
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }

    private function generateVerificationUrl(string $token): string
    {
        $baseUrl = config('app.frontend_url', 'http://localhost:3000');
        return "{$baseUrl}/verify-email?token={$token}";
    }

    private function getHtmlContent(): string
    {
        return "
        <!DOCTYPE html>
        <html lang='en'>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>Verify Your Email</title>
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
                .button { 
                    display: inline-block; 
                    background: linear-gradient(135deg, #116338 0%, #d4af37 100%); 
                    color: white; 
                    padding: 16px 32px; 
                    text-decoration: none; 
                    border-radius: 12px; 
                    font-weight: bold; 
                    font-size: 16px;
                    margin: 20px 0;
                    transition: transform 0.2s ease;
                }
                .button:hover { 
                    transform: translateY(-2px); 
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
                    background: #f8fcf9;
                    border: 1px solid #e9f5ef;
                    border-radius: 12px;
                    padding: 20px;
                    margin: 30px 0;
                    color: #6dd78e;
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
                    <h2 class='title'>Welcome to Auto Viindu, {$this->user->name}!</h2>
                    <p class='subtitle'>
                        Thank you for joining our automotive community. To complete your registration and secure your account, please verify your email address.
                    </p>
                    
                    <a href='{$this->verificationUrl}' class='button'>
                        Verify My Email Address
                    </a>
                    
                    <div class='security-note'>
                        <strong>🔒 Security Notice:</strong><br>
                        This verification link will expire in 24 hours for your security. If you didn't create an account with Auto Viindu, please ignore this email.
                    </div>
                    
                    <p style='color: #6dd78e; font-size: 14px; margin-top: 30px;'>
                        If the button doesn't work, copy and paste this link into your browser:<br>
                        <a href='{$this->verificationUrl}' style='color: #d4af37; word-break: break-all;'>{$this->verificationUrl}</a>
                    </p>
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
        return "
        Welcome to Auto Viindu, {$this->user->name}!
        
        Thank you for joining our automotive community. To complete your registration and secure your account, please verify your email address by clicking the link below:
        
        {$this->verificationUrl}
        
        This verification link will expire in 24 hours for your security.
        
        If you didn't create an account with Auto Viindu, please ignore this email.
        
        Best regards,
        Auto Viindu Team
        ";
    }
}