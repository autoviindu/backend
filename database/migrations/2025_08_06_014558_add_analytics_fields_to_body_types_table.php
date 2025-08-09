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
        Schema::table('body_types', function (Blueprint $table) {
            // Add missing fields from the comprehensive BodyType structure
            $table->string('slug')->nullable()->after('type');
            $table->text('description')->nullable()->after('slug');
            $table->text('short_description')->nullable()->after('description');
            $table->string('icon')->nullable()->after('short_description');
            $table->string('image_path')->nullable()->after('icon');
            $table->string('color_code')->nullable()->after('image_path');
            $table->integer('sort_order')->default(0)->after('color_code');
            $table->string('meta_title')->nullable()->after('sort_order');
            $table->text('meta_description')->nullable()->after('meta_title');
            $table->json('meta_keywords')->nullable()->after('meta_description');
            $table->integer('popularity_score')->default(0)->after('meta_keywords');
            $table->boolean('is_featured')->default(false)->after('popularity_score');
            $table->boolean('is_active')->default(true)->after('is_featured');
            $table->enum('status', ['active', 'inactive', 'pending'])->default('active')->after('is_active');
            
            // Analytics & Statistics (for filtering with counts)
            $table->unsignedInteger('total_new_cars')->default(0)->after('status');
            $table->unsignedInteger('total_used_cars')->default(0)->after('total_new_cars');
            $table->unsignedInteger('total_views')->default(0)->after('total_used_cars');
            $table->unsignedInteger('total_searches')->default(0)->after('total_views');
            $table->decimal('avg_new_car_price', 12, 2)->nullable()->after('total_searches');
            $table->decimal('avg_used_car_price', 12, 2)->nullable()->after('avg_new_car_price');
            
            // Vehicle Characteristics
            $table->json('typical_features')->nullable()->after('avg_used_car_price');
            $table->json('target_audience')->nullable()->after('typical_features');
            $table->integer('typical_seating_capacity')->nullable()->after('target_audience');
            $table->json('common_use_cases')->nullable()->after('typical_seating_capacity');
            
            // Indexes for performance
            $table->index('is_active');
            $table->index('slug');
            $table->index('sort_order');
            $table->index(['is_active', 'is_featured'], 'body_types_active_featured_idx');
            $table->index(['is_active', 'popularity_score'], 'body_types_active_popularity_idx');
            $table->index(['status', 'sort_order'], 'body_types_status_order_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('body_types', function (Blueprint $table) {
            $table->dropColumn([
                'slug', 'description', 'short_description', 'icon', 'image_path', 'color_code',
                'sort_order', 'meta_title', 'meta_description', 'meta_keywords', 'popularity_score',
                'is_featured', 'is_active', 'status', 'total_new_cars', 'total_used_cars',
                'total_views', 'total_searches', 'avg_new_car_price', 'avg_used_car_price',
                'typical_features', 'target_audience', 'typical_seating_capacity', 'common_use_cases'
            ]);
        });
    }
};
