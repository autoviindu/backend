<?php

namespace Database\Seeders\DOTM;

use App\Models\DOTM\DotmService;
use App\Models\DOTM\DotmServiceCategory;
use Illuminate\Database\Seeder;

class DotmServiceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $services = [
            // Vehicle Registration Services
            [
                'category_slug' => 'vehicle-registration',
                'name' => 'New Vehicle Registration',
                'slug' => 'new-vehicle-registration',
                'description' => 'Complete registration process for newly purchased vehicles',
                'detailed_description' => 'This service handles the complete registration of newly purchased vehicles including all documentation, verification, and bluebook issuance. Our team manages the entire DOTM process from start to finish.',
                'required_documents' => [
                    'citizenship',
                    'purchase_invoice',
                    'customs_clearance',
                    'insurance_policy',
                    'pollution_certificate',
                    'technical_inspection'
                ],
                'processing_time_days' => 7,
                'government_fee' => 3000.00,
                'service_fee' => 1500.00,
                'total_estimated_cost' => 4500.00,
                'prerequisites' => 'Vehicle must be physically present for inspection',
                'important_notes' => 'All documents must be original. Processing time may vary during peak seasons.',
                'difficulty_level' => 'medium',
                'requires_physical_visit' => true,
                'can_be_expedited' => true,
                'popularity_score' => 95,
            ],
            [
                'category_slug' => 'vehicle-registration',
                'name' => 'Vehicle Ownership Transfer',
                'slug' => 'vehicle-ownership-transfer',
                'description' => 'Transfer vehicle ownership between parties',
                'detailed_description' => 'Complete ownership transfer service including name transfer, bluebook update, and all legal documentation. Handles both individual and business transfers.',
                'required_documents' => [
                    'original_bluebook',
                    'sale_deed',
                    'buyer_citizenship',
                    'seller_citizenship',
                    'tax_clearance',
                    'insurance_transfer'
                ],
                'processing_time_days' => 5,
                'government_fee' => 1500.00,
                'service_fee' => 1000.00,
                'total_estimated_cost' => 2500.00,
                'prerequisites' => 'All taxes and fines must be cleared',
                'important_notes' => 'Both buyer and seller must be present or provide authorized letters',
                'difficulty_level' => 'medium',
                'requires_physical_visit' => true,
                'can_be_expedited' => true,
                'popularity_score' => 85,
            ],
            [
                'category_slug' => 'vehicle-registration',
                'name' => 'Duplicate Bluebook',
                'slug' => 'duplicate-bluebook',
                'description' => 'Issue duplicate bluebook for lost or damaged documents',
                'detailed_description' => 'Complete process for obtaining duplicate bluebook including police verification, newspaper publication, and DOTM documentation.',
                'required_documents' => [
                    'police_report',
                    'citizenship',
                    'affidavit',
                    'newspaper_publication',
                    'vehicle_photos'
                ],
                'processing_time_days' => 10,
                'government_fee' => 2000.00,
                'service_fee' => 1000.00,
                'total_estimated_cost' => 3000.00,
                'prerequisites' => 'Police FIR must be filed for lost documents',
                'important_notes' => 'Process requires newspaper publication which adds to timeline',
                'difficulty_level' => 'hard',
                'requires_physical_visit' => true,
                'can_be_expedited' => false,
                'popularity_score' => 65,
            ],

            // Licensing Services
            [
                'category_slug' => 'licensing-services',
                'name' => 'New Driving License',
                'slug' => 'new-driving-license',
                'description' => 'Complete new driving license application and processing',
                'detailed_description' => 'Full driving license service including trial booking, documentation, and license card issuance. Covers all vehicle categories from A to E.',
                'required_documents' => [
                    'citizenship',
                    'medical_certificate',
                    'photos',
                    'eye_test_report'
                ],
                'processing_time_days' => 14,
                'government_fee' => 2000.00,
                'service_fee' => 1500.00,
                'total_estimated_cost' => 3500.00,
                'prerequisites' => 'Must pass written and practical driving tests',
                'important_notes' => 'Trial dates subject to DOTM scheduling. Preparation materials provided.',
                'difficulty_level' => 'medium',
                'requires_physical_visit' => true,
                'can_be_expedited' => false,
                'popularity_score' => 90,
                'meta_data' => [
                    'license_categories' => ['A', 'B', 'C', 'D', 'E'],
                    'includes_trial_booking' => true,
                    'theory_test_required' => true,
                    'practical_test_required' => true
                ],
            ],
            [
                'category_slug' => 'licensing-services',
                'name' => 'License Renewal',
                'slug' => 'license-renewal',
                'description' => 'Renew expired or expiring driving license',
                'detailed_description' => 'Quick and efficient license renewal service for all categories. Includes medical check for senior citizens and updated photo capture.',
                'required_documents' => [
                    'original_license',
                    'citizenship',
                    'medical_certificate',
                    'photos'
                ],
                'processing_time_days' => 3,
                'government_fee' => 1000.00,
                'service_fee' => 500.00,
                'total_estimated_cost' => 1500.00,
                'prerequisites' => 'License must not be expired for more than 1 year',
                'important_notes' => 'Medical certificate required for applicants over 65 years',
                'difficulty_level' => 'easy',
                'requires_physical_visit' => false,
                'can_be_expedited' => true,
                'popularity_score' => 80,
            ],
            [
                'category_slug' => 'licensing-services',
                'name' => 'International Driving Permit',
                'slug' => 'international-driving-permit',
                'description' => 'International driving permit for overseas travel',
                'detailed_description' => 'Official international driving permit recognized worldwide. Required for driving in most countries abroad.',
                'required_documents' => [
                    'valid_nepal_license',
                    'passport',
                    'visa_documents',
                    'photos'
                ],
                'processing_time_days' => 7,
                'government_fee' => 3000.00,
                'service_fee' => 1500.00,
                'total_estimated_cost' => 4500.00,
                'prerequisites' => 'Must have valid Nepal driving license for minimum 1 year',
                'important_notes' => 'Valid for 1 year from issue date. Travel documents required.',
                'difficulty_level' => 'medium',
                'requires_physical_visit' => true,
                'can_be_expedited' => true,
                'popularity_score' => 70,
            ],

            // Documentation & Compliance
            [
                'category_slug' => 'documentation-compliance',
                'name' => 'Route Permit',
                'slug' => 'route-permit',
                'description' => 'Route permit for public transport vehicles',
                'detailed_description' => 'Complete route permit processing for buses, microbuses, and other public transport vehicles including route survey and documentation.',
                'required_documents' => [
                    'vehicle_registration',
                    'fitness_certificate',
                    'insurance_policy',
                    'route_survey',
                    'business_registration'
                ],
                'processing_time_days' => 21,
                'government_fee' => 15000.00,
                'service_fee' => 5000.00,
                'total_estimated_cost' => 20000.00,
                'prerequisites' => 'Vehicle must pass fitness test and route survey',
                'important_notes' => 'Route availability subject to DOTM approval and traffic analysis',
                'difficulty_level' => 'hard',
                'requires_physical_visit' => true,
                'can_be_expedited' => false,
                'popularity_score' => 45,
            ],
            [
                'category_slug' => 'documentation-compliance',
                'name' => 'Vehicle Tax Payment',
                'slug' => 'vehicle-tax-payment',
                'description' => 'Annual vehicle tax payment and token issuance',
                'detailed_description' => 'Convenient vehicle tax payment service with immediate token issuance. Handles all vehicle categories with proper calculation.',
                'required_documents' => [
                    'vehicle_registration',
                    'previous_tax_receipt',
                    'insurance_policy'
                ],
                'processing_time_days' => 1,
                'government_fee' => 0.00, // Variable based on vehicle
                'service_fee' => 300.00,
                'total_estimated_cost' => 300.00,
                'prerequisites' => 'No outstanding fines or penalties',
                'important_notes' => 'Tax amount varies by vehicle type and engine capacity',
                'difficulty_level' => 'easy',
                'requires_physical_visit' => false,
                'can_be_expedited' => true,
                'popularity_score' => 95,
                'meta_data' => [
                    'variable_government_fee' => true,
                    'calculation_based_on' => ['vehicle_type', 'engine_capacity', 'age'],
                    'immediate_processing' => true
                ],
            ],

            // Value-Added Services
            [
                'category_slug' => 'value-added-services',
                'name' => 'Express Processing',
                'slug' => 'express-processing',
                'description' => 'Fast-track processing for urgent requirements',
                'detailed_description' => 'Express processing service that reduces normal processing time by 50%. Available for most services subject to document completeness.',
                'required_documents' => [], // Depends on base service
                'processing_time_days' => 0, // Reduces base service time
                'government_fee' => 0.00,
                'service_fee' => 0.00, // 50% surcharge on base service
                'total_estimated_cost' => 0.00,
                'prerequisites' => 'All documents must be complete and accurate',
                'important_notes' => 'Available as add-on to eligible services. 50% surcharge applies.',
                'difficulty_level' => 'easy',
                'requires_physical_visit' => false,
                'can_be_expedited' => false,
                'popularity_score' => 75,
                'meta_data' => [
                    'addon_service' => true,
                    'surcharge_percentage' => 50,
                    'time_reduction' => 50
                ],
            ],
            [
                'category_slug' => 'value-added-services',
                'name' => 'Document Collection & Delivery',
                'slug' => 'document-delivery',
                'description' => 'Document collection and home delivery service',
                'detailed_description' => 'Convenient document pickup and delivery service covering Kathmandu Valley and major cities. Secure and tracked delivery.',
                'required_documents' => [],
                'processing_time_days' => 1,
                'government_fee' => 0.00,
                'service_fee' => 1000.00,
                'total_estimated_cost' => 1000.00,
                'prerequisites' => 'Valid delivery address within service area',
                'important_notes' => 'Delivery charges vary by location. Same-day delivery available in Kathmandu.',
                'difficulty_level' => 'easy',
                'requires_physical_visit' => false,
                'can_be_expedited' => true,
                'popularity_score' => 85,
                'meta_data' => [
                    'service_areas' => ['Kathmandu Valley', 'Pokhara', 'Chitwan', 'Dharan'],
                    'same_day_available' => true,
                    'tracking_provided' => true
                ],
            ],

            // Business Services
            [
                'category_slug' => 'business-services',
                'name' => 'Fleet Registration',
                'slug' => 'fleet-registration',
                'description' => 'Bulk vehicle registration for fleet operators',
                'detailed_description' => 'Specialized service for registering multiple vehicles simultaneously. Dedicated support and discounted rates for 5+ vehicles.',
                'required_documents' => [
                    'business_registration',
                    'vehicle_documents',
                    'bulk_insurance',
                    'fleet_list'
                ],
                'processing_time_days' => 21,
                'government_fee' => 0.00, // Variable per vehicle
                'service_fee' => 0.00, // Bulk pricing
                'total_estimated_cost' => 0.00,
                'prerequisites' => 'Minimum 5 vehicles, valid business registration',
                'important_notes' => 'Custom pricing available. Dedicated account manager assigned.',
                'difficulty_level' => 'medium',
                'requires_physical_visit' => true,
                'can_be_expedited' => true,
                'popularity_score' => 60,
                'meta_data' => [
                    'minimum_vehicles' => 5,
                    'bulk_discount' => true,
                    'dedicated_support' => true,
                    'custom_pricing' => true
                ],
            ],

            // Educational Services  
            [
                'category_slug' => 'educational-services',
                'name' => 'Traffic Rules Seminar',
                'slug' => 'traffic-rules-seminar',
                'description' => 'Educational seminar on traffic rules and regulations',
                'detailed_description' => 'Comprehensive seminar covering latest traffic rules, road safety, and legal requirements. Available in online and offline formats.',
                'required_documents' => [],
                'processing_time_days' => 0, // Scheduled sessions
                'government_fee' => 0.00,
                'service_fee' => 1000.00,
                'total_estimated_cost' => 1000.00,
                'prerequisites' => 'No prerequisites required',
                'important_notes' => 'Certificate provided upon completion. Regular sessions scheduled monthly.',
                'difficulty_level' => 'easy',
                'requires_physical_visit' => false,
                'can_be_expedited' => false,
                'popularity_score' => 55,
                'meta_data' => [
                    'formats' => ['online', 'offline'],
                    'duration_hours' => 4,
                    'certificate_provided' => true,
                    'group_discounts' => true
                ],
            ],
        ];

        foreach ($services as $serviceData) {
            $category = DotmServiceCategory::where('slug', $serviceData['category_slug'])->first();
            
            if ($category) {
                unset($serviceData['category_slug']);
                $serviceData['category_id'] = $category->id;
                
                DotmService::updateOrCreate(
                    ['slug' => $serviceData['slug']],
                    $serviceData
                );
            }
        }

        $this->command->info('DOTM services seeded successfully.');
    }
}