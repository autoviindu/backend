<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Modern 2025 Used Car Platform with CarGurus/AutoTrader level features
     */
    public function up(): void
    {
        // === Core Vehicle Information ===
        if (!Schema::hasTable('used_cars_v2')) {
    Schema::create('used_cars_v2', function (Blueprint $table) {
            $table->id();
            
            // === Basic Vehicle Identity ===
            $table->string('vin', 17)->unique()->nullable(); // Vehicle Identification Number
            $table->string('stock_number')->unique()->nullable(); // Dealer stock number
            $table->foreignId('brand_id')->constrained('brands')->onDelete('cascade');
            $table->string('model');
            $table->string('variant')->nullable();
            $table->string('trim_level')->nullable(); // LX, EX, Sport, etc.
            $table->string('slug')->unique();
            
            // === Year & Registration ===
            $table->year('manufacture_year');
            $table->year('registration_year');
            $table->string('registration_province');
            $table->string('registration_number')->unique();
            
            // === Physical Characteristics ===
            $table->string('exterior_color');
            $table->string('interior_color')->nullable();
            $table->foreignId('body_type_id')->constrained('body_types')->onDelete('cascade');
            $table->enum('drivetrain', ['FWD', 'RWD', 'AWD', '4WD'])->nullable();
            $table->enum('transmission_type', ['Manual', 'Automatic', 'CVT', 'Semi-Automatic', 'Dual-Clutch'])->nullable();
            $table->string('transmission_details')->nullable(); // 6-speed, 8-speed, etc.
            $table->enum('fuel_type', ['Petrol', 'Diesel', 'Electric', 'Hybrid', 'Plug-in Hybrid', 'CNG', 'LPG'])->nullable();
            
            // === Engine Specifications ===
            $table->decimal('engine_displacement', 4, 1)->nullable(); // 2.0, 1.8, etc.
            $table->integer('engine_power_hp')->nullable(); // Horsepower
            $table->integer('engine_torque_nm')->nullable(); // Newton meters
            $table->string('engine_code')->nullable(); // K20A, etc.
            
            // === Condition & Usage ===
            $table->unsignedInteger('odometer_reading'); // in km
            $table->enum('odometer_unit', ['km', 'miles'])->default('km');
            $table->boolean('odometer_verified')->default(false);
            $table->unsignedTinyInteger('number_of_owners')->default(1);
            $table->enum('ownership_type', ['Individual', 'Company', 'Lease', 'Fleet'])->default('Individual');
            
            // === Vehicle History & Reports ===
            $table->json('service_history')->nullable(); // Detailed service records
            $table->json('accident_history')->nullable(); // Accident reports
            $table->boolean('accident_free')->default(true);
            $table->boolean('flood_damaged')->default(false);
            $table->boolean('fire_damaged')->default(false);
            $table->text('vehicle_history_report')->nullable(); // CarFax-like report
            $table->string('history_report_url')->nullable();
            $table->timestamp('last_service_date')->nullable();
            $table->integer('service_intervals_followed')->nullable(); // percentage
            
            // === Legal Documentation ===
            $table->date('insurance_validity')->nullable();
            $table->string('insurance_company')->nullable();
            $table->enum('insurance_type', ['Comprehensive', 'Third Party', 'Zero Depreciation'])->nullable();
            $table->date('road_tax_validity')->nullable();
            $table->date('fitness_certificate_validity')->nullable();
            $table->date('pollution_certificate_validity')->nullable();
            $table->boolean('billbook_available')->default(false);
            $table->boolean('noc_available')->default(false);
            $table->boolean('original_key_available')->default(true);
            $table->integer('keys_count')->default(2);
            
            // === Pricing & Market Analysis ===
            $table->decimal('asking_price', 12, 2);
            $table->decimal('market_value', 12, 2)->nullable(); // CarGurus IMV equivalent
            $table->decimal('trade_in_value', 12, 2)->nullable();
            $table->decimal('retail_value', 12, 2)->nullable();
            $table->enum('price_rating', ['Great Deal', 'Good Deal', 'Fair Deal', 'High Price', 'Overpriced'])->nullable();
            $table->decimal('depreciation_rate', 5, 2)->nullable(); // percentage
            $table->boolean('negotiable')->default(true);
            $table->decimal('minimum_acceptable_price', 12, 2)->nullable();
            $table->decimal('booking_amount', 10, 2)->nullable();
            
            // === Financing & Payment ===
            $table->enum('payment_mode', ['Cash', 'Finance', 'Both', 'Lease'])->default('Both');
            $table->boolean('loan_available')->default(false);
            $table->json('finance_partners')->nullable(); // Bank/NBFC partners
            $table->decimal('loan_amount', 12, 2)->nullable();
            $table->decimal('emi_starts_from', 8, 2)->nullable();
            $table->integer('loan_tenure_max')->nullable(); // months
            $table->decimal('interest_rate_from', 5, 2)->nullable(); // percentage
            $table->boolean('exchange_offer')->default(false);
            $table->text('exchange_details')->nullable();
            $table->decimal('exchange_bonus', 8, 2)->nullable();
            
            $table->timestamps();
            });
}

        // === Vehicle Features & Equipment ===
        if (!Schema::hasTable('used_car_features')) {
    Schema::create('used_car_features', function (Blueprint $table) {
            $table->id();
            $table->foreignId('used_car_id')->constrained('used_cars_v2')->onDelete('cascade');
            
            // === Safety Features ===
            $table->json('airbags')->nullable(); // Driver, Passenger, Side, Curtain, etc.
            $table->json('active_safety')->nullable(); // ABS, ESP, Traction Control, etc.
            $table->json('passive_safety')->nullable(); // Seatbelts, ISOFIX, etc.
            $table->json('adas_features')->nullable(); // Advanced Driver Assistance
            $table->integer('safety_rating')->nullable(); // NCAP rating out of 5
            
            // === Comfort & Convenience ===
            $table->json('ac_features')->nullable(); // Climate control details
            $table->json('seating_features')->nullable(); // Leather, heated, power adjustment
            $table->json('interior_features')->nullable(); // Sunroof, ambient lighting, etc.
            $table->json('exterior_features')->nullable(); // Alloy wheels, fog lamps, etc.
            
            // === Technology & Infotainment ===
            $table->json('infotainment_system')->nullable(); // Screen size, features, connectivity
            $table->json('connectivity')->nullable(); // Bluetooth, Android Auto, Apple CarPlay
            $table->json('audio_system')->nullable(); // Brand, speakers, etc.
            $table->json('navigation_system')->nullable();
            
            // === Performance & Efficiency ===
            $table->decimal('fuel_efficiency_city', 5, 2)->nullable(); // km/l or mpg
            $table->decimal('fuel_efficiency_highway', 5, 2)->nullable();
            $table->decimal('fuel_efficiency_combined', 5, 2)->nullable();
            $table->integer('fuel_tank_capacity')->nullable(); // liters
            $table->decimal('acceleration_0_100', 4, 2)->nullable(); // seconds
            $table->integer('top_speed')->nullable(); // km/h
            
            $table->timestamps();
            });
}

        // === Inspection & Condition Reports ===
        if (!Schema::hasTable('used_car_inspections')) {
    Schema::create('used_car_inspections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('used_car_id')->constrained('used_cars_v2')->onDelete('cascade');
            
            $table->enum('inspection_type', ['Pre-Purchase', 'Dealer', 'Third-Party', 'Self-Assessment']);
            $table->string('inspector_name')->nullable();
            $table->string('inspector_certification')->nullable();
            $table->date('inspection_date');
            $table->text('inspection_report')->nullable();
            $table->string('inspection_report_url')->nullable();
            
            // === Condition Ratings (1-10 scale) ===
            $table->integer('overall_condition')->nullable();
            $table->integer('exterior_condition')->nullable();
            $table->integer('interior_condition')->nullable();
            $table->integer('engine_condition')->nullable();
            $table->integer('transmission_condition')->nullable();
            $table->integer('suspension_condition')->nullable();
            $table->integer('brake_condition')->nullable();
            $table->integer('tire_condition')->nullable();
            
            // === Specific Issues ===
            $table->json('exterior_issues')->nullable(); // Scratches, dents, rust, etc.
            $table->json('interior_issues')->nullable(); // Wear, tears, stains, etc.
            $table->json('mechanical_issues')->nullable(); // Engine, transmission problems
            $table->json('electrical_issues')->nullable(); // Lights, electronics problems
            
            // === Maintenance Requirements ===
            $table->json('immediate_repairs_needed')->nullable();
            $table->json('upcoming_maintenance')->nullable();
            $table->decimal('estimated_repair_cost', 10, 2)->nullable();
            
            $table->timestamps();
            });
}

        // === Media & Documentation ===
        if (!Schema::hasTable('used_car_media')) {
    Schema::create('used_car_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('used_car_id')->constrained('used_cars_v2')->onDelete('cascade');
            
            $table->enum('media_type', ['photo', 'video', 'document', '360_view', 'virtual_tour']);
            $table->string('file_path');
            $table->string('file_name');
            $table->string('file_type'); // jpg, mp4, pdf, etc.
            $table->integer('file_size')->nullable(); // bytes
            $table->string('title')->nullable();
            $table->text('description')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_primary')->default(false);
            $table->boolean('is_featured')->default(false);
            
            // === Photo/Video specific ===
            $table->enum('view_angle', ['front', 'rear', 'side_left', 'side_right', 'interior', 'engine', 'dashboard', 'trunk', 'wheel', 'other'])->nullable();
            $table->integer('width')->nullable();
            $table->integer('height')->nullable();
            
            $table->timestamps();
            });
}

        // === Seller Information ===
        if (!Schema::hasTable('used_car_sellers')) {
    Schema::create('used_car_sellers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('used_car_id')->constrained('used_cars_v2')->onDelete('cascade');
            
            $table->enum('seller_type', ['Individual', 'Dealer', 'Showroom', 'Franchise', 'Multi-Brand']);
            $table->string('business_name')->nullable();
            $table->string('license_number')->nullable();
            $table->text('business_address');
            $table->string('city');
            $table->string('state_province');
            $table->string('postal_code')->nullable();
            $table->string('country')->default('Nepal');
            
            // === Contact Information ===
            $table->string('primary_contact_person');
            $table->string('primary_phone');
            $table->string('secondary_phone')->nullable();
            $table->string('email');
            $table->string('website')->nullable();
            $table->string('whatsapp_number')->nullable();
            
            // === Business Details ===
            $table->integer('years_in_business')->nullable();
            $table->integer('total_inventory')->nullable();
            $table->text('specializations')->nullable(); // Luxury, Sports, Electric, etc.
            $table->json('certifications')->nullable(); // Authorized dealer badges
            
            // === Location & Services ===
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();
            $table->json('operating_hours')->nullable();
            $table->boolean('showroom_visit_available')->default(true);
            $table->boolean('home_test_drive_available')->default(false);
            $table->boolean('delivery_available')->default(false);
            $table->decimal('delivery_charges', 8, 2)->nullable();
            $table->integer('delivery_radius_km')->nullable();
            
            // === Ratings & Reviews ===
            $table->decimal('average_rating', 3, 2)->default(0);
            $table->unsignedInteger('total_reviews')->default(0);
            $table->unsignedInteger('cars_sold_last_year')->nullable();
            $table->boolean('verified_seller')->default(false);
            $table->timestamp('verified_at')->nullable();
            $table->string('verification_badge_url')->nullable();
            
            $table->timestamps();
            });
}

        // === Warranty & After-Sales ===
        if (!Schema::hasTable('used_car_warranties')) {
    Schema::create('used_car_warranties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('used_car_id')->constrained('used_cars_v2')->onDelete('cascade');
            
            $table->enum('warranty_type', ['Manufacturer', 'Extended', 'Dealer', 'Third-Party', 'None']);
            $table->string('warranty_provider')->nullable();
            $table->integer('warranty_duration_months')->nullable();
            $table->integer('warranty_mileage_limit')->nullable();
            $table->text('warranty_coverage')->nullable();
            $table->json('warranty_exclusions')->nullable();
            $table->boolean('transferable')->default(true);
            $table->decimal('warranty_cost', 8, 2)->nullable();
            $table->date('warranty_start_date')->nullable();
            $table->date('warranty_end_date')->nullable();
            
            // === Service Packages ===
            $table->boolean('free_service_available')->default(false);
            $table->integer('free_service_count')->nullable();
            $table->integer('free_service_duration_months')->nullable();
            $table->text('service_package_details')->nullable();
            
            // === Return Policy ===
            $table->boolean('return_policy_available')->default(false);
            $table->integer('return_period_days')->nullable();
            $table->text('return_conditions')->nullable();
            
            $table->timestamps();
            });
}

        // === Performance Indexes for Fast Queries ===
        Schema::table('used_cars_v2', function (Blueprint $table) {
            // === Search & Filter Indexes ===
            if (!Schema::hasIndex('used_cars_v2', 'used_cars_v2_brand_id_asking_price_manufacture_year_index')) {
    $table->index(['brand_id', 'asking_price', 'manufacture_year'], 'used_cars_v2_brand_id_asking_price_manufacture_year_index');
}
            if (!Schema::hasIndex('used_cars_v2', 'used_cars_v2_body_type_id_fuel_type_transmission_type_index')) {
    $table->index(['body_type_id', 'fuel_type', 'transmission_type'], 'used_cars_v2_body_type_id_fuel_type_transmission_type_index');
}
            if (!Schema::hasIndex('used_cars_v2', 'used_car_v2_asking_odometer_owners_idx')) {
    $table->index(['asking_price', 'odometer_reading', 'number_of_owners'], 'used_car_v2_asking_odometer_owners_idx');
}
            if (!Schema::hasIndex('used_cars_v2', 'used_cars_v2_exterior_color_manufacture_year_index')) {
    $table->index(['exterior_color', 'manufacture_year'], 'used_cars_v2_exterior_color_manufacture_year_index');
}
            if (!Schema::hasIndex('used_cars_v2', 'used_cars_v2_registration_province_asking_price_index')) {
    $table->index(['registration_province', 'asking_price'], 'used_cars_v2_registration_province_asking_price_index');
}
            
            // === Location-based Searches ===
            if (!Schema::hasIndex('used_cars_v2', 'used_cars_v2_registration_province_index')) {
    $table->index(['registration_province'], 'used_cars_v2_registration_province_index'); // Will be used with seller location
}
            
            // === Status & Visibility ===
            if (!Schema::hasIndex('used_cars_v2', 'used_cars_v2_created_at_asking_price_index')) {
    $table->index(['created_at', 'asking_price'], 'used_cars_v2_created_at_asking_price_index'); // Latest cars
}
            if (!Schema::hasIndex('used_cars_v2', 'used_cars_v2_odometer_reading_asking_price_index')) {
    $table->index(['odometer_reading', 'asking_price'], 'used_cars_v2_odometer_reading_asking_price_index'); // Low mileage cars
}
            if (!Schema::hasIndex('used_cars_v2', 'used_cars_v2_price_rating_index')) {
    $table->index(['price_rating'], 'used_cars_v2_price_rating_index'); // Deal quality
}
            
            // === Full-text Search ===
            if (!Schema::hasIndex('used_cars_v2', 'used_cars_v2_fulltext_model_variant_trim_level')) {
    $table->fullText(['model', 'variant', 'trim_level'], 'used_cars_v2_fulltext_model_variant_trim_level'); // For search functionality
}
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('used_car_warranties');
        Schema::dropIfExists('used_car_sellers');
        Schema::dropIfExists('used_car_media');
        Schema::dropIfExists('used_car_inspections');
        Schema::dropIfExists('used_car_features');
        Schema::dropIfExists('used_cars_v2');
    }
};
