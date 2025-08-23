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
   }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('body_types');
    }
};
