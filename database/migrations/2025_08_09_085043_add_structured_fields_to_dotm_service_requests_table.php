<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('dotm_service_requests', function (Blueprint $table) {
            // Structured service fields
            $table->string('service_category', 100)->nullable()->after('service_data');
            $table->string('other_service_category', 200)->nullable()->after('service_category');
            
            // Vehicle Information
            $table->enum('vehicle_type', ['private', 'commercial', 'government', 'rental'])->nullable()->after('other_service_category');
            $table->string('vehicle_brand_model', 200)->nullable()->after('vehicle_type');
            $table->year('vehicle_manufacture_year')->nullable()->after('vehicle_brand_model');
            $table->enum('vehicle_fuel_type', ['petrol', 'diesel', 'ev', 'hybrid'])->nullable()->after('vehicle_manufacture_year');
            $table->string('vehicle_registration_number', 50)->nullable()->after('vehicle_fuel_type');
            
            // Personal Details (additional fields)
            $table->string('customer_alt_phone', 20)->nullable()->after('customer_citizenship');
            $table->string('province_municipality', 200)->nullable()->after('customer_alt_phone');
            
            // Service Preferences
            $table->boolean('needs_document_pickup_dropoff')->default(false)->after('province_municipality');
            $table->boolean('wants_appointment_assistance')->default(false)->after('needs_document_pickup_dropoff');
            $table->boolean('wants_sms_phone_updates')->default(false)->after('wants_appointment_assistance');
            
            // Confirmation checkboxes
            $table->boolean('info_confirmed')->default(false)->after('wants_sms_phone_updates');
            $table->boolean('terms_agreed')->default(false)->after('info_confirmed');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('dotm_service_requests', function (Blueprint $table) {
            $table->dropColumn([
                'service_category',
                'other_service_category',
                'vehicle_type',
                'vehicle_brand_model',
                'vehicle_manufacture_year',
                'vehicle_fuel_type',
                'vehicle_registration_number',
                'customer_alt_phone',
                'province_municipality',
                'needs_document_pickup_dropoff',
                'wants_appointment_assistance',
                'wants_sms_phone_updates',
                'info_confirmed',
                'terms_agreed'
            ]);
        });
    }
};