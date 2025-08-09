<?php

namespace Database\Seeders\DOTM;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DotmSystemSettingsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $settings = [
            [
                'setting_key' => 'site_name',
                'setting_value' => 'DOTM Services Platform',
                'setting_type' => 'string',
                'description' => 'Website name for DOTM services',
                'is_public' => true,
                'category' => 'general',
            ],
            [
                'setting_key' => 'max_file_upload_size',
                'setting_value' => '10485760',
                'setting_type' => 'number',
                'description' => 'Maximum file upload size in bytes (10MB)',
                'is_public' => false,
                'category' => 'uploads',
            ],
            [
                'setting_key' => 'allowed_file_types',
                'setting_value' => '["jpg","jpeg","png","pdf","doc","docx"]',
                'setting_type' => 'json',
                'description' => 'Allowed file types for document uploads',
                'is_public' => false,
                'category' => 'uploads',
            ],
            [
                'setting_key' => 'default_processing_time',
                'setting_value' => '7',
                'setting_type' => 'number',
                'description' => 'Default processing time in days for services',
                'is_public' => true,
                'category' => 'services',
            ],
            [
                'setting_key' => 'enable_sms_notifications',
                'setting_value' => 'true',
                'setting_type' => 'boolean',
                'description' => 'Enable SMS notifications to customers',
                'is_public' => false,
                'category' => 'notifications',
            ],
            [
                'setting_key' => 'enable_email_notifications',
                'setting_value' => 'true',
                'setting_type' => 'boolean',
                'description' => 'Enable email notifications to customers',
                'is_public' => false,
                'category' => 'notifications',
            ],
            [
                'setting_key' => 'maintenance_mode',
                'setting_value' => 'false',
                'setting_type' => 'boolean',
                'description' => 'Enable maintenance mode for DOTM services',
                'is_public' => true,
                'category' => 'system',
            ],
            [
                'setting_key' => 'customer_support_phone',
                'setting_value' => '+977-1-4444444',
                'setting_type' => 'string',
                'description' => 'Customer support phone number',
                'is_public' => true,
                'category' => 'contact',
            ],
            [
                'setting_key' => 'customer_support_email',
                'setting_value' => 'support@dotmservices.com',
                'setting_type' => 'string',
                'description' => 'Customer support email address',
                'is_public' => true,
                'category' => 'contact',
            ],
            [
                'setting_key' => 'office_hours',
                'setting_value' => 'Sunday to Friday: 10:00 AM - 5:00 PM',
                'setting_type' => 'string',
                'description' => 'Office hours for customer support',
                'is_public' => true,
                'category' => 'contact',
            ],
            [
                'setting_key' => 'auto_assign_requests',
                'setting_value' => 'true',
                'setting_type' => 'boolean',
                'description' => 'Automatically assign new requests to available staff',
                'is_public' => false,
                'category' => 'requests',
            ],
            [
                'setting_key' => 'max_requests_per_staff',
                'setting_value' => '10',
                'setting_type' => 'number',
                'description' => 'Maximum concurrent requests per staff member',
                'is_public' => false,
                'category' => 'requests',
            ],
            [
                'setting_key' => 'expedite_fee_percentage',
                'setting_value' => '50',
                'setting_type' => 'number',
                'description' => 'Additional fee percentage for express processing',
                'is_public' => true,
                'category' => 'pricing',
            ],
            [
                'setting_key' => 'payment_gateway_enabled',
                'setting_value' => 'true',
                'setting_type' => 'boolean',
                'description' => 'Enable online payment gateway',
                'is_public' => false,
                'category' => 'payments',
            ],
            [
                'setting_key' => 'accepted_payment_methods',
                'setting_value' => '["esewa","khalti","ime_pay","bank_transfer"]',
                'setting_type' => 'json',
                'description' => 'Accepted payment methods',
                'is_public' => true,
                'category' => 'payments',
            ],
            [
                'setting_key' => 'document_retention_days',
                'setting_value' => '730',
                'setting_type' => 'number',
                'description' => 'Document retention period in days (2 years)',
                'is_public' => false,
                'category' => 'documents',
            ],
            [
                'setting_key' => 'notification_email_from',
                'setting_value' => 'noreply@dotmservices.com',
                'setting_type' => 'string',
                'description' => 'From email address for notifications',
                'is_public' => false,
                'category' => 'notifications',
            ],
            [
                'setting_key' => 'service_areas',
                'setting_value' => '["Kathmandu Valley","Pokhara","Chitwan","Dharan","Butwal"]',
                'setting_type' => 'json',
                'description' => 'Service coverage areas',
                'is_public' => true,
                'category' => 'services',
            ],
        ];

        foreach ($settings as $setting) {
            DB::table('dotm_system_settings')->updateOrInsert(
                ['setting_key' => $setting['setting_key']],
                array_merge($setting, [
                    'created_at' => now(),
                    'updated_at' => now(),
                ])
            );
        }

        $this->command->info('DOTM system settings seeded successfully.');
    }
}