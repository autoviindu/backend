<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Check if index exists
     */
    private function indexExists(string $table, string $indexName): bool
    {
        try {
            $indexes = DB::select("SHOW INDEX FROM {$table} WHERE Key_name = ?", [$indexName]);
            return !empty($indexes);
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Run the migrations for additional performance optimization
     */
    public function up(): void
    {
        // Only add indexes if they don't exist
        if (!$this->indexExists('blogs', 'idx_blogs_view_count')) {
            Schema::table('blogs', function (Blueprint $table) {
                $table->index('view_count', 'idx_blogs_view_count');
            });
        }

        if (!$this->indexExists('blogs', 'idx_blogs_reading_time')) {
            Schema::table('blogs', function (Blueprint $table) {
                $table->index('reading_time', 'idx_blogs_reading_time');
            });
        }

        // Categories table optimizations
        if (!$this->indexExists('categories', 'idx_categories_active')) {
            Schema::table('categories', function (Blueprint $table) {
                $table->index('is_active', 'idx_categories_active');
            });
        }

        // Users table optimizations
        if (!$this->indexExists('users', 'idx_users_verified')) {
            Schema::table('users', function (Blueprint $table) {
                $table->index('email_verified_at', 'idx_users_verified');
            });
        }

        // Hero sections table optimizations
        if (!$this->indexExists('hero_sections', 'idx_hero_active_order')) {
            Schema::table('hero_sections', function (Blueprint $table) {
                $table->index(['is_active', 'display_order'], 'idx_hero_active_order');
            });
        }

        // Car variants price optimization
        if (!$this->indexExists('car_varients', 'idx_variants_price')) {
            Schema::table('car_varients', function (Blueprint $table) {
                $table->index('price', 'idx_variants_price');
            });
        }
    }

    /**
     * Reverse the migrations
     */
    public function down(): void
    {
        // Drop indexes safely
        try {
            Schema::table('blogs', function (Blueprint $table) {
                $table->dropIndex('idx_blogs_view_count');
                $table->dropIndex('idx_blogs_reading_time');
            });
        } catch (\Exception $e) {
            // Ignore if doesn't exist
        }

        try {
            Schema::table('categories', function (Blueprint $table) {
                $table->dropIndex('idx_categories_active');
            });
        } catch (\Exception $e) {
            // Ignore if doesn't exist
        }

        try {
            Schema::table('users', function (Blueprint $table) {
                $table->dropIndex('idx_users_verified');
            });
        } catch (\Exception $e) {
            // Ignore if doesn't exist
        }

        try {
            Schema::table('hero_sections', function (Blueprint $table) {
                $table->dropIndex('idx_hero_active_order');
            });
        } catch (\Exception $e) {
            // Ignore if doesn't exist
        }

        try {
            Schema::table('car_varients', function (Blueprint $table) {
                $table->dropIndex('idx_variants_price');
            });
        } catch (\Exception $e) {
            // Ignore if doesn't exist
        }
    }
};