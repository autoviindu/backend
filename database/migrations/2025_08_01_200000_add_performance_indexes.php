<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations for performance optimization
     */
    public function up(): void
    {
        Schema::table('new_cars', function (Blueprint $table) {
            // Composite index for brand-model filtering (most common query)
            $table->index(['brand_id', 'model'], 'idx_brand_model');
            
            // Individual indexes for filtering
            $table->index('car_type', 'idx_car_type');
            $table->index('status', 'idx_status');
            $table->index('is_featured', 'idx_featured');
            $table->index('popularity_score', 'idx_popularity');
            
            // Composite index for year and date sorting
            $table->index(['manufacture_year', 'created_at'], 'idx_year_created');
            
            // Index for body type filtering
            $table->index('body_type_id', 'idx_body_type');
        });

        Schema::table('car_varients', function (Blueprint $table) {
            // Index for powertrain filtering (fuel type queries)
            $table->index('powertrain_id', 'idx_powertrain');
            
            // Composite index for car variants
            $table->index(['car_id', 'is_available_in_nepal'], 'idx_car_available');
        });

        Schema::table('brands', function (Blueprint $table) {
            // Index for active brands
            $table->index('is_active', 'idx_active');
            
            // Index for brand name searches
            $table->index('name', 'idx_name');
        });

        Schema::table('powertrains', function (Blueprint $table) {
            // Index for fuel type filtering
            $table->index('fuel_type', 'idx_fuel_type');
        });

        Schema::table('images', function (Blueprint $table) {
            // Composite index for car images
            $table->index(['car_id', 'is_primary'], 'idx_car_primary');
            
            // Composite index for variant images
            $table->index(['variant_id', 'type'], 'idx_variant_type');
        });
    }

    /**
     * Reverse the migrations
     */
    public function down(): void
    {
        Schema::table('new_cars', function (Blueprint $table) {
            $table->dropIndex('idx_brand_model');
            $table->dropIndex('idx_car_type');
            $table->dropIndex('idx_status');
            $table->dropIndex('idx_featured');
            $table->dropIndex('idx_popularity');
            $table->dropIndex('idx_year_created');
            $table->dropIndex('idx_body_type');
        });

        Schema::table('car_varients', function (Blueprint $table) {
            $table->dropIndex('idx_powertrain');
            $table->dropIndex('idx_car_available');
        });

        Schema::table('brands', function (Blueprint $table) {
            $table->dropIndex('idx_active');
            $table->dropIndex('idx_name');
        });

        Schema::table('powertrains', function (Blueprint $table) {
            $table->dropIndex('idx_fuel_type');
        });

        Schema::table('images', function (Blueprint $table) {
            $table->dropIndex('idx_car_primary');
            $table->dropIndex('idx_variant_type');
        });
    }
};