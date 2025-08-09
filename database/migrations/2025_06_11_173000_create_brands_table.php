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

        // === Insert Popular Brands with Enhanced Data ===
        DB::table('brands')->insert([
            [
                'name' => 'Toyota',
                'slug' => 'toyota',
                'description' => 'Toyota Motor Corporation is a Japanese multinational automotive manufacturer known for reliability, fuel efficiency, and innovative hybrid technology.',
                'short_description' => 'Quality, Durability, Reliability',
                'country_of_origin' => 'Japan',
                'headquarters_location' => 'Toyota City, Japan',
                'founded_year' => 1937,
                'market_presence' => json_encode(['Nepal', 'Asia', 'Global']),
                'vehicle_categories' => json_encode(['sedan', 'suv', 'hybrid', 'commercial']),
                'market_segment' => 'mainstream',
                'price_range_min' => 2500000.00,
                'price_range_max' => 15000000.00,
                'official_website' => 'https://www.toyota.com',
                'nepal_authorized_distributor' => 'United Traders Syndicate Pvt. Ltd.',
                'has_showrooms' => true,
                'showroom_count' => 12,
                'meta_title' => 'Toyota Cars in Nepal - New & Used Toyota Vehicles',
                'meta_description' => 'Discover Toyota cars in Nepal. Find new and used Toyota vehicles with official warranty and service support.',
                'popularity_score' => 95,
                'is_featured' => true,
                'is_active' => true,
                'is_verified' => true,
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Honda',
                'slug' => 'honda',
                'description' => 'Honda Motor Co., Ltd. is a Japanese public multinational conglomerate manufacturer known for reliable engines and innovative engineering.',
                'short_description' => 'The Power of Dreams',
                'country_of_origin' => 'Japan',
                'headquarters_location' => 'Tokyo, Japan',
                'founded_year' => 1948,
                'market_presence' => json_encode(['Nepal', 'Asia', 'Global']),
                'vehicle_categories' => json_encode(['sedan', 'hatchback', 'suv', 'motorcycle']),
                'market_segment' => 'mainstream',
                'price_range_min' => 2200000.00,
                'price_range_max' => 8500000.00,
                'official_website' => 'https://www.honda.com',
                'nepal_authorized_distributor' => 'Syakar Trading Company Pvt. Ltd.',
                'has_showrooms' => true,
                'showroom_count' => 8,
                'meta_title' => 'Honda Cars in Nepal - Authorized Honda Dealer',
                'meta_description' => 'Official Honda cars in Nepal. Browse new Honda vehicles with genuine parts and service.',
                'popularity_score' => 88,
                'is_featured' => true,
                'is_active' => true,
                'is_verified' => true,
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Hyundai',
                'slug' => 'hyundai',
                'description' => 'Hyundai Motor Company is a South Korean multinational automotive manufacturer known for modern design, advanced features, and excellent warranty.',
                'short_description' => 'New Thinking. New possibilities.',
                'country_of_origin' => 'South Korea',
                'headquarters_location' => 'Seoul, South Korea',
                'founded_year' => 1967,
                'market_presence' => json_encode(['Nepal', 'Asia', 'Global']),
                'vehicle_categories' => json_encode(['sedan', 'suv', 'hatchback', 'electric']),
                'market_segment' => 'mainstream',
                'price_range_min' => 2800000.00,
                'price_range_max' => 12000000.00,
                'official_website' => 'https://www.hyundai.com',
                'nepal_authorized_distributor' => 'Laxmi Intercontinental Pvt. Ltd.',
                'has_showrooms' => true,
                'showroom_count' => 6,
                'meta_title' => 'Hyundai Cars in Nepal - Latest Models & Prices',
                'meta_description' => 'Explore Hyundai cars in Nepal with modern features and advanced technology.',
                'popularity_score' => 82,
                'is_featured' => true,
                'is_active' => true,
                'is_verified' => true,
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Mahindra',
                'slug' => 'mahindra',
                'description' => 'Mahindra & Mahindra is an Indian multinational automotive manufacturing corporation known for robust SUVs and commercial vehicles.',
                'short_description' => 'Rise',
                'country_of_origin' => 'India',
                'headquarters_location' => 'Mumbai, India',
                'founded_year' => 1945,
                'market_presence' => json_encode(['Nepal', 'India', 'Asia']),
                'vehicle_categories' => json_encode(['suv', 'pickup', 'commercial', 'electric']),
                'market_segment' => 'mainstream',
                'price_range_min' => 3500000.00,
                'price_range_max' => 9500000.00,
                'official_website' => 'https://www.mahindra.com',
                'nepal_authorized_distributor' => 'Agni Incorporated Pvt. Ltd.',
                'has_showrooms' => true,
                'showroom_count' => 4,
                'meta_title' => 'Mahindra Cars in Nepal - SUVs & Commercial Vehicles',
                'meta_description' => 'Discover Mahindra SUVs and commercial vehicles in Nepal with robust build quality.',
                'popularity_score' => 75,
                'is_featured' => false,
                'is_active' => true,
                'is_verified' => true,
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Tata',
                'slug' => 'tata',
                'description' => 'Tata Motors is an Indian multinational automotive manufacturing company known for innovative design and value for money vehicles.',
                'short_description' => 'Connecting Aspirations',
                'country_of_origin' => 'India',
                'headquarters_location' => 'Mumbai, India',
                'founded_year' => 1945,
                'market_presence' => json_encode(['Nepal', 'India', 'Asia']),
                'vehicle_categories' => json_encode(['hatchback', 'sedan', 'suv', 'commercial', 'electric']),
                'market_segment' => 'mainstream',
                'price_range_min' => 2000000.00,
                'price_range_max' => 8000000.00,
                'official_website' => 'https://www.tatamotors.com',
                'nepal_authorized_distributor' => 'Sipradi Trading Pvt. Ltd.',
                'has_showrooms' => true,
                'showroom_count' => 5,
                'meta_title' => 'Tata Cars in Nepal - Affordable & Feature-Rich',
                'meta_description' => 'Browse Tata cars in Nepal offering great value and modern features.',
                'popularity_score' => 70,
                'is_featured' => false,
                'is_active' => true,
                'is_verified' => true,
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('brands');
    }
};