<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $services = [
            // Vehicle Registration Services (1-7)
            [
                'service_code' => 'REG_NEW',
                'service_name' => 'New Vehicle Registration Assistance',
                'service_category' => 'registration',
                'description' => 'Complete assistance with new vehicle registration including form filling, document verification, and submission to DOTM office.',
                'estimated_duration_days' => 3,
                'base_fee' => 2500.00,
            ],
            [
                'service_code' => 'REG_TRANSFER',
                'service_name' => 'Vehicle Ownership Transfer',
                'service_category' => 'registration',
                'description' => 'Assistance with vehicle ownership transfer when buying or selling used cars, including all necessary documentation and DOTM processing.',
                'estimated_duration_days' => 5,
                'base_fee' => 3500.00,
            ],
            [
                'service_code' => 'REG_DUPLICATE',
                'service_name' => 'Duplicate Registration Certificate',
                'service_category' => 'registration',
                'description' => 'Processing and issuance of duplicate vehicle registration certificate in case of loss or damage.',
                'estimated_duration_days' => 7,
                'base_fee' => 2000.00,
            ],
            [
                'service_code' => 'REG_RENEWAL',
                'service_name' => 'Vehicle Registration Renewal',
                'service_category' => 'registration',
                'description' => 'Complete assistance with vehicle registration renewal including document preparation and submission.',
                'estimated_duration_days' => 2,
                'base_fee' => 1800.00,
            ],
            [
                'service_code' => 'REG_PLATE',
                'service_name' => 'Vehicle Number Plate Arrangement',
                'service_category' => 'registration',
                'description' => 'Arrangement and procurement of new or replacement vehicle number plates through DOTM.',
                'estimated_duration_days' => 10,
                'base_fee' => 3000.00,
            ],
            [
                'service_code' => 'REG_ADDRESS',
                'service_name' => 'Registration Address Change',
                'service_category' => 'registration',
                'description' => 'Processing address change in vehicle registration documents and updating DOTM records.',
                'estimated_duration_days' => 4,
                'base_fee' => 1500.00,
            ],
            [
                'service_code' => 'REG_COMMERCIAL',
                'service_name' => 'Commercial Vehicle Registration',
                'service_category' => 'registration',
                'description' => 'Specialized assistance for commercial vehicle registration including taxi, bus, and goods carrier registration.',
                'estimated_duration_days' => 7,
                'base_fee' => 4500.00,
            ],

            // Licensing Services (8-12)
            [
                'service_code' => 'LIC_NEW',
                'service_name' => 'Driving License Application Processing',
                'service_category' => 'licensing',
                'description' => 'Complete processing of new driving license applications including form preparation, document verification, and test scheduling.',
                'estimated_duration_days' => 15,
                'base_fee' => 3000.00,
            ],
            [
                'service_code' => 'LIC_RENEWAL',
                'service_name' => 'License Renewal Assistance',
                'service_category' => 'licensing',
                'description' => 'Assistance with driving license renewal including medical checkup coordination and document submission.',
                'estimated_duration_days' => 3,
                'base_fee' => 2000.00,
            ],
            [
                'service_code' => 'LIC_INTERNATIONAL',
                'service_name' => 'International Driving Permit Applications',
                'service_category' => 'licensing',
                'description' => 'Processing of international driving permit applications for overseas travel and vehicle rental.',
                'estimated_duration_days' => 5,
                'base_fee' => 2500.00,
            ],
            [
                'service_code' => 'LIC_DUPLICATE',
                'service_name' => 'Duplicate License Issuance',
                'service_category' => 'licensing',
                'description' => 'Processing and issuance of duplicate driving license in case of loss, theft, or damage.',
                'estimated_duration_days' => 7,
                'base_fee' => 1800.00,
            ],
            [
                'service_code' => 'LIC_UPGRADE',
                'service_name' => 'License Category Upgrades',
                'service_category' => 'licensing',
                'description' => 'Assistance with upgrading license categories from two-wheeler to four-wheeler or adding commercial vehicle endorsements.',
                'estimated_duration_days' => 10,
                'base_fee' => 2800.00,
            ],

            // Documentation and Compliance (13-17)
            [
                'service_code' => 'DOC_FITNESS',
                'service_name' => 'Vehicle Fitness Certificate (Pollution Test)',
                'service_category' => 'documentation',
                'description' => 'Arrangement and coordination of vehicle fitness certificate including pollution test and emission compliance.',
                'estimated_duration_days' => 2,
                'base_fee' => 1200.00,
            ],
            [
                'service_code' => 'DOC_INSURANCE',
                'service_name' => 'Insurance Documentation Verification',
                'service_category' => 'documentation',
                'description' => 'Verification and validation of vehicle insurance documents for compliance with DOTM requirements.',
                'estimated_duration_days' => 1,
                'base_fee' => 800.00,
            ],
            [
                'service_code' => 'DOC_TAX',
                'service_name' => 'Tax Clearance Assistance',
                'service_category' => 'documentation',
                'description' => 'Assistance with obtaining tax clearance certificates and road tax payment for vehicle registration.',
                'estimated_duration_days' => 3,
                'base_fee' => 1500.00,
            ],
            [
                'service_code' => 'DOC_PERMIT',
                'service_name' => 'Route Permit Applications',
                'service_category' => 'documentation',
                'description' => 'Processing of route permit applications for commercial vehicles including inter-state and intra-state permits.',
                'estimated_duration_days' => 8,
                'base_fee' => 4000.00,
            ],
            [
                'service_code' => 'DOC_RELEASE',
                'service_name' => 'Bank Vehicle Release Letter Processing',
                'service_category' => 'documentation',
                'description' => 'Support for processing bank release letters for vehicles under loan or hypothecation.',
                'estimated_duration_days' => 5,
                'base_fee' => 2200.00,
            ],

            // Value-Added Services (18-22)
            [
                'service_code' => 'VAS_PICKUP',
                'service_name' => 'Document Pickup and Delivery',
                'service_category' => 'value_added',
                'description' => 'Convenient document pickup from customer locations and delivery of processed documents.',
                'estimated_duration_days' => 1,
                'base_fee' => 500.00,
            ],
            [
                'service_code' => 'VAS_FASTTRACK',
                'service_name' => 'Fast-track Processing',
                'service_category' => 'value_added',
                'description' => 'Expedited processing service for urgent cases with priority handling at DOTM offices.',
                'estimated_duration_days' => 1,
                'base_fee' => 2000.00,
            ],
            [
                'service_code' => 'VAS_PAPERWORK',
                'service_name' => 'Complete Paperwork Handling',
                'service_category' => 'value_added',
                'description' => 'End-to-end paperwork management with minimal customer involvement and maximum convenience.',
                'estimated_duration_days' => 1,
                'base_fee' => 1500.00,
            ],
            [
                'service_code' => 'VAS_UPDATES',
                'service_name' => 'SMS/Email Status Updates',
                'service_category' => 'value_added',
                'description' => 'Regular SMS and email notifications about application status and important updates.',
                'estimated_duration_days' => 1,
                'base_fee' => 300.00,
            ],
            [
                'service_code' => 'VAS_CONSULTATION',
                'service_name' => 'DOTM Requirements Consultation',
                'service_category' => 'value_added',
                'description' => 'Expert consultation on DOTM requirements, procedures, and documentation needs.',
                'estimated_duration_days' => 1,
                'base_fee' => 800.00,
            ],
        ];

        foreach ($services as $service) {
            DB::table('dotm_services')->insert([
                'service_code' => $service['service_code'],
                'service_name' => $service['service_name'],
                'service_category' => $service['service_category'],
                'description' => $service['description'],
                'estimated_duration_days' => $service['estimated_duration_days'],
                'base_fee' => $service['base_fee'],
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('dotm_services')->whereIn('service_code', [
            'REG_NEW', 'REG_TRANSFER', 'REG_DUPLICATE', 'REG_RENEWAL', 'REG_PLATE',
            'REG_ADDRESS', 'REG_COMMERCIAL', 'LIC_NEW', 'LIC_RENEWAL', 'LIC_INTERNATIONAL',
            'LIC_DUPLICATE', 'LIC_UPGRADE', 'DOC_FITNESS', 'DOC_INSURANCE', 'DOC_TAX',
            'DOC_PERMIT', 'DOC_RELEASE', 'VAS_PICKUP', 'VAS_FASTTRACK', 'VAS_PAPERWORK',
            'VAS_UPDATES', 'VAS_CONSULTATION'
        ])->delete();
    }
};