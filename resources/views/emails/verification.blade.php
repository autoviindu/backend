<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Your Auto Viindu Account</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f8f9fa;
            color: #333;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .header {
            background: #116338;
            padding: 40px 30px;
            text-align: center;
            color: white;
        }
        .header h1 {
            margin: 0;
            font-size: 28px;
            font-weight: 600;
        }
        .header p {
            margin: 8px 0 0 0;
            font-size: 16px;
            opacity: 0.9;
        }
        .content {
            padding: 40px 30px;
            text-align: center;
        }
        .title {
            font-size: 24px;
            font-weight: 600;
            color: #1a1a1a;
            margin-bottom: 16px;
        }
        .subtitle {
            font-size: 16px;
            color: #555;
            margin-bottom: 30px;
            line-height: 1.5;
        }
        .button {
            display: inline-block;
            background: white;
            color: #0d4d26;
            padding: 16px 32px;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 16px;
            margin: 20px 0;
            border: 2px solid #0d4d26;
        }
        .button:hover {
            background: #f8f9fa;
            border-color: #0d4d26;
        }
        .notice {
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 6px;
            padding: 20px;
            margin: 30px 0;
            text-align: left;
        }
        .notice h3 {
            color: #1a1a1a;
            font-size: 14px;
            font-weight: 600;
            margin: 0 0 8px 0;
        }
        .notice p {
            color: #555;
            font-size: 14px;
            margin: 0;
            line-height: 1.4;
        }
        .link-section {
            margin-top: 30px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 6px;
            text-align: left;
        }
        .link-section p {
            font-size: 14px;
            color: #555;
            margin: 0 0 8px 0;
        }
        .link-section a {
            color: #116338;
            word-break: break-all;
            font-size: 13px;
        }
        .footer {
            background: #f8f9fa;
            padding: 30px;
            text-align: center;
            border-top: 1px solid #e9ecef;
        }
        .footer p {
            margin: 0 0 8px 0;
            font-size: 14px;
            color: #666;
        }
        .footer .brand {
            font-weight: 600;
            color: #1a1a1a;
        }
        .footer .copyright {
            font-size: 12px;
            color: #999;
            margin-top: 16px;
        }
        @media (max-width: 600px) {
            .container { margin: 10px; }
            .header { padding: 30px 20px; }
            .content { padding: 30px 20px; }
            .title { font-size: 22px; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>AUTO VIINDU</h1>
            <p>Your Trust, Our Commitment</p>
        </div>
        
        <div class="content">
            <h2 class="title">Welcome, {{ $userName }}!</h2>
            <p class="subtitle">
                Thank you for joining Auto Viindu. To complete your registration and secure your account, please verify your email address.
            </p>
            
            <a href="{{ $verificationUrl }}" class="button">
                Verify Email Address
            </a>
            
            <div class="notice">
                <h3>Security Notice</h3>
                <p>
                    This verification link expires in 24 hours. If you didn't create an account with Auto Viindu, please ignore this email.
                </p>
            </div>
            
            <div class="link-section">
                <p><strong>Having trouble with the button?</strong></p>
                <p>Copy and paste this link:</p>
                <a href="{{ $verificationUrl }}">{{ $verificationUrl }}</a>
            </div>
        </div>
        
        <div class="footer">
            <p class="brand">Auto Viindu Team</p>
            <p>Your Trust, Our Commitment</p>
            <p class="copyright">© {{ $currentYear }} Auto Viindu. All rights reserved.</p>
        </div>
    </div>
</body>
</html>