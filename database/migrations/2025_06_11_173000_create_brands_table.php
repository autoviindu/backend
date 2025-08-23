<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Enhanced Brands table with comprehensive support for New Cars and Used Cars
     */
    public function up(): void
    {
        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            
            // === Core Brand Information ===
            $table->string('name')->unique(); // Brand name like "Toyota", "BMW", "Tesla"
            $table->string('slug')->unique(); // URL-friendly version for routing
            $table->text('description')->nullable(); // Detailed brand description
            $table->text('short_description')->nullable(); // Brief tagline/motto
            
            // === Brand Assets ===
            $table->string('logo_path')->nullable(); // Primary logo path
            $table->string('logo_alt_text')->nullable(); // Alt text for accessibility
            $table->string('banner_image_path')->nullable(); // Brand banner/hero image
            $table->string('favicon_path')->nullable(); // Brand-specific favicon
            
            // === Geographic & Market Information ===
            $table->string('country_of_origin')->nullable(); // e.g., "Japan", "Germany", "USA"
            $table->string('headquarters_location')->nullable(); // City, Country
            $table->integer('founded_year')->nullable(); // Year brand was established
            $table->json('market_presence')->nullable(); // Countries/regions where active
            
            // === Brand Categories & Positioning ===
            $table->json('vehicle_categories')->nullable(); // ["luxury", "economy", "electric", "sports"]
            $table->enum('market_segment', ['luxury', 'premium', 'mainstream', 'budget', 'commercial', 'electric'])->default('mainstream');
            $table->decimal('price_range_min', 12, 2)->nullable(); // Minimum price point
            $table->decimal('price_range_max', 12, 2)->nullable(); // Maximum price point
            
            // === Digital Presence & Contact ===
            $table->string('official_website')->nullable(); // Brand's official website
            $table->string('nepal_distributor_website')->nullable(); // Local distributor site
            $table->json('social_media_links')->nullable(); // Facebook, Instagram, YouTube, etc.
            $table->string('customer_care_phone')->nullable(); // Support contact
            $table->string('customer_care_email')->nullable(); // Support email
            
            // === Business Information ===
            $table->string('nepal_authorized_distributor')->nullable(); // Official distributor name
            $table->text('distributor_address')->nullable(); // Distributor office address
            $table->json('service_centers')->nullable(); // Service center locations
            $table->boolean('has_showrooms')->default(false); // Physical showroom presence
            $table->integer('showroom_count')->nullable(); // Number of showrooms
            
            // === SEO & Marketing ===
            $table->string('meta_title')->nullable(); // SEO title
            $table->text('meta_description')->nullable(); // SEO description
            $table->json('meta_keywords')->nullable(); // SEO keywords
            $table->integer('popularity_score')->default(0); // For sorting/ranking
            $table->boolean('is_featured')->default(false); // Featured brand status
            
            // === System Status ===
            $table->boolean('is_active')->default(true); // Active status
            $table->boolean('is_verified')->default(false); // Verification status
            $table->enum('status', ['active', 'inactive', 'pending', 'discontinued'])->default('active');
            
            // === Analytics & Statistics (for admin insights) ===
            $table->unsignedInteger('total_new_cars')->default(0); // Cached count
            $table->unsignedInteger('total_used_cars')->default(0); // Cached count
            $table->unsignedInteger('total_views')->default(0); // Page views
            $table->unsignedInteger('total_inquiries')->default(0); // Lead count
            $table->decimal('avg_new_car_price', 12, 2)->nullable(); // Cached average
            $table->decimal('avg_used_car_price', 12, 2)->nullable(); // Cached average
            
            $table->timestamps();
            
            // === Performance Indexes for Fast Queries ===
            $table->index('is_active');
            $table->index('name');
            $table->index('slug');
            $table->index('country_of_origin');
            $table->index('market_segment');
            $table->index(['is_active', 'is_featured'], 'brands_active_featured_idx');
            $table->index(['is_active', 'popularity_score'], 'brands_active_popularity_idx');
            $table->index(['status', 'is_verified'], 'brands_status_verified_idx');
            
            // === Full-text Search ===
            $table->fullText(['name', 'description', 'short_description'], 'brands_fulltext_search');
        });
   }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('brands');
    }
};