<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Nepal Payment Gateway Services
    |--------------------------------------------------------------------------
    |
    | Configuration for Nepal-based payment gateways including eSewa, Khalti,
    | and IME Pay. These are commonly used for NPR transactions.
    |
    */

    'esewa' => [
        'merchant_code' => env('ESEWA_MERCHANT_CODE', 'EPAYTEST'),
        'secret_key' => env('ESEWA_SECRET_KEY'),
        'service_url' => env('ESEWA_SERVICE_URL', 'https://uat.esewa.com.np/epay/main'),
        'verification_url' => env('ESEWA_VERIFICATION_URL', 'https://uat.esewa.com.np/epay/transrec'),
        'environment' => env('ESEWA_ENVIRONMENT', 'test'), // test or production
    ],

    'khalti' => [
        'public_key' => env('KHALTI_PUBLIC_KEY'),
        'secret_key' => env('KHALTI_SECRET_KEY'),
        'live_public_key' => env('KHALTI_LIVE_PUBLIC_KEY'),
        'live_secret_key' => env('KHALTI_LIVE_SECRET_KEY'),
        'environment' => env('KHALTI_ENVIRONMENT', 'test'), // test or live
    ],

    'ime_pay' => [
        'merchant_code' => env('IME_PAY_MERCHANT_CODE'),
        'merchant_name' => env('IME_PAY_MERCHANT_NAME'),
        'user_name' => env('IME_PAY_USERNAME'),
        'password' => env('IME_PAY_PASSWORD'),
        'service_url' => env('IME_PAY_SERVICE_URL', 'https://stg.imepay.com.np:7979/WebCheckout/CheckOut'),
        'environment' => env('IME_PAY_ENVIRONMENT', 'test'), // test or production
    ],

    /*
    |--------------------------------------------------------------------------
    | DOTM Service Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration specific to DOTM services.
    |
    */

    'dotm' => [
        'auto_assign_requests' => env('DOTM_AUTO_ASSIGN', true),
        'notification_channels' => [
            'email' => env('DOTM_EMAIL_NOTIFICATIONS', true),
            'sms' => env('DOTM_SMS_NOTIFICATIONS', false),
            'push' => env('DOTM_PUSH_NOTIFICATIONS', true),
        ],
        'delivery' => [
            'kathmandu_base_fee' => 500,
            'valley_additional_fee' => 200,
            'outside_valley_fee' => 1000,
            'express_surcharge' => 500,
            'supported_areas' => [
                'Kathmandu', 'Lalitpur', 'Bhaktapur', 'Pokhara', 'Chitwan', 'Dharan'
            ],
        ],
        'processing_times' => [
            'express_reduction_percentage' => 50,
            'reminder_days_before_due' => 2,
            'overdue_notification_interval_hours' => 24,
        ],
    ],

];
