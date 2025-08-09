<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Enhanced Body Types table with comprehensive support for New Cars and Used Cars
     */
    public function up(): void
    {
        Schema::create('body_types', function (Blueprint $table) {
            $table->id();
            
            // === Core Body Type Information ===
            $table->string('type')->unique(); // e.g., SUV, Sedan, Hatchback, Convertible
            $table->string('slug')->unique(); // URL-friendly version for routing
            $table->text('description')->nullable(); // Detailed description of body type
            $table->text('short_description')->nullable(); // Brief description
            
            // === Visual & UI ===
            $table->string('icon')->nullable(); // Icon class or SVG path
            $table->string('image_path')->nullable(); // Representative image
            $table->string('color_code')->nullable(); // Brand color for UI consistency
            $table->integer('sort_order')->default(0); // Order for display
            
            // === SEO & Marketing ===
            $table->string('meta_title')->nullable(); // SEO title
            $table->text('meta_description')->nullable(); // SEO description
            $table->json('meta_keywords')->nullable(); // SEO keywords
            $table->integer('popularity_score')->default(0); // For sorting/ranking
            $table->boolean('is_featured')->default(false); // Featured body type
            
            // === System Status ===
            $table->boolean('is_active')->default(true); // Active status
            $table->enum('status', ['active', 'inactive', 'pending'])->default('active');
            
            // === Analytics & Statistics (for filtering with counts) ===
            $table->unsignedInteger('total_new_cars')->default(0); // Cached count for new cars
            $table->unsignedInteger('total_used_cars')->default(0); // Cached count for used cars
            $table->unsignedInteger('total_views')->default(0); // Page views
            $table->unsignedInteger('total_searches')->default(0); // Search count
            $table->decimal('avg_new_car_price', 12, 2)->nullable(); // Average price for new cars
            $table->decimal('avg_used_car_price', 12, 2)->nullable(); // Average price for used cars
            
            // === Vehicle Characteristics ===
            $table->json('typical_features')->nullable(); // Common features for this body type
            $table->json('target_audience')->nullable(); // Target market segments
            $table->integer('typical_seating_capacity')->nullable(); // Common seating capacity
            $table->json('common_use_cases')->nullable(); // Family, Business, Sports, etc.
            
            $table->timestamps();
            
            // === Performance Indexes for Fast Queries ===
            $table->index('is_active');
            $table->index('type');
            $table->index('slug');
            $table->index('sort_order');
            $table->index(['is_active', 'is_featured'], 'body_types_active_featured_idx');
            $table->index(['is_active', 'popularity_score'], 'body_types_active_popularity_idx');
            $table->index(['status', 'sort_order'], 'body_types_status_order_idx');
            
            // === Full-text Search ===
            $table->fullText(['type', 'description', 'short_description'], 'body_types_fulltext_search');
        });

        // === Insert Popular Body Types with Enhanced Data ===
        DB::table('body_types')->insert([
            [
                'type' => 'SUV',
                'slug' => 'suv',
                'description' => 'Sport Utility Vehicle - Versatile vehicles with higher ground clearance, spacious interiors, and often all-wheel drive capability.',
                'short_description' => 'Spacious, versatile, high ground clearance',
                'icon' => 'suv-icon',
                'color_code' => '#2E7D32',
                'sort_order' => 1,
                'meta_title' => 'SUV Cars in Nepal - Best Sport Utility Vehicles',
                'meta_description' => 'Browse SUV cars in Nepal. Find new and used Sport Utility Vehicles with spacious interiors and all-terrain capability.',
                'meta_keywords' => json_encode(['SUV', 'Sport Utility Vehicle', 'Family Car', 'Off-road', 'Spacious']),
                'popularity_score' => 95,
                'is_featured' => true,
                'is_active' => true,
                'status' => 'active',
                'typical_features' => json_encode(['All-wheel drive', 'High ground clearance', 'Spacious cargo', '7-seater options']),
                'target_audience' => json_encode(['Families', 'Adventure enthusiasts', 'Business executives']),
                'typical_seating_capacity' => 7,
                'common_use_cases' => json_encode(['Family trips', 'Off-road adventures', 'Daily commuting', 'Business travel']),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'type' => 'Sedan',
                'slug' => 'sedan',
                'description' => 'Classic four-door passenger car with a separate trunk compartment, offering comfort and elegance for daily driving.',
                'short_description' => 'Classic comfort, separate trunk, elegant',
                'icon' => 'sedan-icon',
                'color_code' => '#1565C0',
                'sort_order' => 2,
                'meta_title' => 'Sedan Cars in Nepal - Comfortable & Elegant',
                'meta_description' => 'Discover sedan cars in Nepal. Find comfortable and elegant four-door vehicles perfect for daily driving.',
                'meta_keywords' => json_encode(['Sedan', 'Four-door', 'Comfortable', 'Elegant', 'Daily driving']),
                'popularity_score' => 85,
                'is_featured' => true,
                'is_active' => true,
                'status' => 'active',
                'typical_features' => json_encode(['Separate trunk', 'Comfortable seating', 'Smooth ride', 'Fuel efficient']),
                'target_audience' => json_encode(['Professionals', 'Families', 'Daily commuters']),
                'typical_seating_capacity' => 5,
                'common_use_cases' => json_encode(['Daily commuting', 'Business meetings', 'City driving', 'Long distance travel']),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'type' => 'Hatchback',
                'slug' => 'hatchback',
                'description' => 'Compact car with a rear door that swings upward, offering practicality and efficiency for urban driving.',
                'short_description' => 'Compact, practical, urban-friendly',
                'icon' => 'hatchback-icon',
                'color_code' => '#F57C00',
                'sort_order' => 3,
                'meta_title' => 'Hatchback Cars in Nepal - Compact & Efficient',
                'meta_description' => 'Browse hatchback cars in Nepal. Find compact and fuel-efficient vehicles perfect for city driving.',
                'meta_keywords' => json_encode(['Hatchback', 'Compact', 'Fuel efficient', 'City car', 'Urban driving']),
                'popularity_score' => 80,
                'is_featured' => true,
                'is_active' => true,
                'status' => 'active',
                'typical_features' => json_encode(['Rear hatch door', 'Compact size', 'Fuel efficient', 'Easy parking']),
                'target_audience' => json_encode(['Young professionals', 'Students', 'Urban dwellers', 'First-time buyers']),
                'typical_seating_capacity' => 5,
                'common_use_cases' => json_encode(['City driving', 'Daily commuting', 'Shopping trips', 'Parking in tight spaces']),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'type' => 'Pickup',
                'slug' => 'pickup',
                'description' => 'Light truck with an open cargo area, ideal for both personal use and commercial applications.',
                'short_description' => 'Open cargo bed, versatile, work-ready',
                'icon' => 'pickup-icon',
                'color_code' => '#5D4037',
                'sort_order' => 4,
                'meta_title' => 'Pickup Trucks in Nepal - Versatile Work Vehicles',
                'meta_description' => 'Find pickup trucks in Nepal. Versatile vehicles with cargo beds perfect for work and personal use.',
                'meta_keywords' => json_encode(['Pickup', 'Truck', 'Cargo bed', 'Commercial', 'Work vehicle']),
                'popularity_score' => 70,
                'is_featured' => false,
                'is_active' => true,
                'status' => 'active',
                'typical_features' => json_encode(['Open cargo bed', '4WD capability', 'Towing capacity', 'Rugged build']),
                'target_audience' => json_encode(['Business owners', 'Contractors', 'Farmers', 'Adventure enthusiasts']),
                'typical_seating_capacity' => 5,
                'common_use_cases' => json_encode(['Cargo transport', 'Construction work', 'Farming', 'Off-road adventures']),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'type' => 'Convertible',
                'slug' => 'convertible',
                'description' => 'Car with a roof structure that can be folded or removed, offering open-air driving experience.',
                'short_description' => 'Foldable roof, open-air driving, luxury',
                'icon' => 'convertible-icon',
                'color_code' => '#E91E63',
                'sort_order' => 5,
                'meta_title' => 'Convertible Cars in Nepal - Open-Air Luxury',
                'meta_description' => 'Discover convertible cars in Nepal. Experience luxury open-air driving with foldable roof vehicles.',
                'meta_keywords' => json_encode(['Convertible', 'Open-air', 'Luxury', 'Foldable roof', 'Sports car']),
                'popularity_score' => 40,
                'is_featured' => false,
                'is_active' => true,
                'status' => 'active',
                'typical_features' => json_encode(['Foldable roof', 'Premium interior', 'Sports performance', 'Luxury features']),
                'target_audience' => json_encode(['Luxury buyers', 'Sports car enthusiasts', 'Weekend drivers']),
                'typical_seating_capacity' => 4,
                'common_use_cases' => json_encode(['Weekend drives', 'Leisure trips', 'Special occasions', 'Sports driving']),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'type' => 'Coupe',
                'slug' => 'coupe',
                'description' => 'Two-door car with a fixed roof, typically sporty in design and performance-oriented.',
                'short_description' => 'Two-door, sporty, performance-focused',
                'icon' => 'coupe-icon',
                'color_code' => '#9C27B0',
                'sort_order' => 6,
                'meta_title' => 'Coupe Cars in Nepal - Sporty Two-Door Vehicles',
                'meta_description' => 'Browse coupe cars in Nepal. Find sporty two-door vehicles with performance-focused design.',
                'meta_keywords' => json_encode(['Coupe', 'Two-door', 'Sporty', 'Performance', 'Sports car']),
                'popularity_score' => 50,
                'is_featured' => false,
                'is_active' => true,
                'status' => 'active',
                'typical_features' => json_encode(['Two doors', 'Sporty design', 'Performance engine', 'Premium interior']),
                'target_audience' => json_encode(['Sports car enthusiasts', 'Performance drivers', 'Style-conscious buyers']),
                'typical_seating_capacity' => 4,
                'common_use_cases' => json_encode(['Sports driving', 'Weekend trips', 'Personal enjoyment', 'Style statement']),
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
        Schema::dropIfExists('body_types');
    }
};
