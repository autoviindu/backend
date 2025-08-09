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
        Schema::table('brands', function (Blueprint $table) {
            // Add missing fields from the comprehensive Brand structure
            $table->string('slug')->nullable()->after('name');
            $table->text('short_description')->nullable()->after('description');
            $table->string('logo_alt_text')->nullable()->after('logo_path');
            $table->string('banner_image_path')->nullable()->after('logo_alt_text');
            $table->string('favicon_path')->nullable()->after('banner_image_path');
            $table->string('headquarters_location')->nullable()->after('country_of_origin');
            $table->integer('founded_year')->nullable()->after('headquarters_location');
            $table->json('market_presence')->nullable()->after('founded_year');
            $table->json('vehicle_categories')->nullable()->after('market_presence');
            $table->string('market_segment')->nullable()->after('vehicle_categories');
            $table->decimal('price_range_min', 12, 2)->nullable()->after('market_segment');
            $table->decimal('price_range_max', 12, 2)->nullable()->after('price_range_min');
            $table->string('official_website')->nullable()->after('price_range_max');
            $table->string('nepal_distributor_website')->nullable()->after('official_website');
            $table->json('social_media_links')->nullable()->after('nepal_distributor_website');
            $table->string('customer_care_phone')->nullable()->after('social_media_links');
            $table->string('customer_care_email')->nullable()->after('customer_care_phone');
            $table->string('nepal_authorized_distributor')->nullable()->after('customer_care_email');
            $table->text('distributor_address')->nullable()->after('nepal_authorized_distributor');
            $table->json('service_centers')->nullable()->after('distributor_address');
            $table->boolean('has_showrooms')->default(false)->after('service_centers');
            $table->integer('showroom_count')->default(0)->after('has_showrooms');
            $table->string('meta_title')->nullable()->after('showroom_count');
            $table->text('meta_description')->nullable()->after('meta_title');
            $table->json('meta_keywords')->nullable()->after('meta_description');
            $table->integer('popularity_score')->default(0)->after('meta_keywords');
            $table->boolean('is_featured')->default(false)->after('popularity_score');
            $table->boolean('is_verified')->default(false)->after('is_featured');
            $table->enum('status', ['active', 'inactive', 'pending'])->default('active')->after('is_verified');
            
            // Analytics & Statistics (for filtering with counts)
            $table->unsignedInteger('total_new_cars')->default(0)->after('status');
            $table->unsignedInteger('total_used_cars')->default(0)->after('total_new_cars');
            $table->unsignedInteger('total_views')->default(0)->after('total_used_cars');
            $table->unsignedInteger('total_inquiries')->default(0)->after('total_views');
            $table->decimal('avg_new_car_price', 12, 2)->nullable()->after('total_inquiries');
            $table->decimal('avg_used_car_price', 12, 2)->nullable()->after('avg_new_car_price');
            
            // Indexes for performance
            $table->index('slug');
            $table->index(['is_active', 'is_featured'], 'brands_active_featured_idx');
            $table->index(['is_active', 'popularity_score'], 'brands_active_popularity_idx');
            $table->index(['status'], 'brands_status_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('brands', function (Blueprint $table) {
            $table->dropColumn([
                'slug', 'short_description', 'logo_alt_text', 'banner_image_path', 'favicon_path',
                'headquarters_location', 'founded_year', 'market_presence', 'vehicle_categories',
                'market_segment', 'price_range_min', 'price_range_max', 'official_website',
                'nepal_distributor_website', 'social_media_links', 'customer_care_phone',
                'customer_care_email', 'nepal_authorized_distributor', 'distributor_address',
                'service_centers', 'has_showrooms', 'showroom_count', 'meta_title', 'meta_description',
                'meta_keywords', 'popularity_score', 'is_featured', 'is_verified', 'status',
                'total_new_cars', 'total_used_cars', 'total_views', 'total_inquiries',
                'avg_new_car_price', 'avg_used_car_price'
            ]);
        });
    }
};
