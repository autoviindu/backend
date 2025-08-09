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
        Schema::create('used_cars', function (Blueprint $table) {
            $table->id();

            // Basic Details (reuse from new cars)
            $table->foreignId('brand_id')->constrained('brands')->onDelete('cascade');
            $table->string('brand'); // Keep for backward compatibility
            $table->string('model');
            $table->string('variant')->nullable();
            $table->string('slug')->unique();
            $table->year('manufacture_year');
            $table->year('registration_year');
            $table->string('registration_province');
            $table->string('registration_number')->unique();
            $table->string('color');
            $table->foreignId('body_type_id')->constrained('body_types')->onDelete('cascade');
            $table->enum('powertrain', ['FWD', 'RWD', 'AWD', '4WD'])->nullable();
            $table->enum('transmission', ['Manual', 'Automatic', 'CVT', 'Semi-Automatic'])->nullable();
            $table->enum('fuel_type', ['Petrol', 'Diesel', 'Electric', 'Hybrid'])->nullable();

            // Condition & Usage (new for used cars)
            $table->unsignedInteger('odometer_reading'); // in km
            $table->json('service_history')->nullable(); // JSON array of service records
            $table->json('accident_history')->nullable(); // JSON array of accident records
            $table->unsignedTinyInteger('number_of_owners')->default(1);
            $table->date('insurance_validity')->nullable();
            $table->date('road_tax_validity')->nullable();
            $table->boolean('billbook_available')->default(false);
            $table->boolean('noc_available')->default(false);
            $table->boolean('test_drive_available')->default(true);

            // Pricing & Purchase Info
            $table->decimal('asking_price', 12, 2);
            $table->boolean('negotiable')->default(true);
            $table->enum('payment_mode', ['Cash', 'Finance', 'Both'])->default('Both');
            $table->boolean('loan_available')->default(false);
            $table->json('finance_partners')->nullable(); // JSON array of partner institutions
            $table->decimal('booking_amount', 10, 2)->nullable();
            $table->boolean('exchange_offer')->default(false);
            $table->text('exchange_details')->nullable();

            // Features & Specifications (reuse from new cars)
            $table->json('ac_features')->nullable(); // JSON object for AC details
            $table->json('infotainment_features')->nullable(); // JSON object
            $table->json('steering_features')->nullable(); // JSON object
            $table->json('safety_features')->nullable(); // JSON array
            $table->json('comfort_convenience_features')->nullable(); // JSON array

            // Media & Documentation
            $table->json('photos')->nullable(); // JSON array of photo URLs
            $table->string('video_url')->nullable(); // YouTube/video URL
            $table->json('documents')->nullable(); // JSON array of document URLs
            $table->string('brochure_url')->nullable();

            // Location & Contact
            $table->enum('seller_type', ['Individual', 'Dealer', 'Showroom'])->default('Dealer');
            $table->text('location_details');
            $table->string('contact_person');
            $table->string('contact_phone');
            $table->string('contact_email')->nullable();
            $table->boolean('showroom_visit_available')->default(true);
            $table->boolean('home_test_drive_available')->default(false);
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();

            // Additional Features
            $table->decimal('average_rating', 3, 2)->default(0);
            $table->unsignedInteger('total_reviews')->default(0);
            $table->boolean('verified_seller')->default(false);
            $table->text('vehicle_history_report')->nullable();
            $table->text('description')->nullable();
            
            // AutoViindu verification fields
            $table->boolean('is_verified')->default(false)->comment('AutoViindu verified car');
            $table->timestamp('verified_at')->nullable()->comment('When car was verified by AutoViindu');
            $table->string('verification_badge_url')->nullable()->comment('URL to verification badge image');

            // Status and metadata
            $table->enum('status', ['draft', 'published', 'sold', 'archived'])->default('draft');
            $table->boolean('is_featured')->default(false);
            $table->unsignedInteger('view_count')->default(0);
            $table->unsignedInteger('inquiry_count')->default(0);
            $table->timestamp('featured_until')->nullable();
            $table->timestamp('published_at')->nullable();

            $table->timestamps();

            // Indexes for better performance
            $table->index(['status', 'published_at']);
            $table->index(['brand_id', 'status']);
            $table->index(['body_type_id', 'status']);
            $table->index(['asking_price', 'status']);
            $table->index(['manufacture_year', 'status']);
            $table->index(['fuel_type', 'status']);
            $table->index(['is_featured', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('used_cars');
    }
};