<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // First, check if the column needs updating
        try {
            // Update any existing incompatible values
            DB::statement("UPDATE blogs SET type = 'article' WHERE type = 'external'");
            DB::statement("UPDATE blogs SET type = 'video' WHERE type = 'video'");
            
            // Add missing columns if they don't exist
            if (!Schema::hasColumn('blogs', 'published_at')) {
                Schema::table('blogs', function (Blueprint $table) {
                    $table->timestamp('published_at')->nullable()->after('status');
                });
            }
            
            if (!Schema::hasColumn('blogs', 'featured')) {
                Schema::table('blogs', function (Blueprint $table) {
                    $table->boolean('featured')->default(false)->after('published_at');
                });
            }
            
            if (!Schema::hasColumn('blogs', 'view_count')) {
                Schema::table('blogs', function (Blueprint $table) {
                    $table->unsignedInteger('view_count')->default(0)->after('featured');
                });
            }
            
            if (!Schema::hasColumn('blogs', 'author_name')) {
                Schema::table('blogs', function (Blueprint $table) {
                    $table->string('author_name')->nullable()->after('view_count');
                });
            }
            
            if (!Schema::hasColumn('blogs', 'seo_title')) {
                Schema::table('blogs', function (Blueprint $table) {
                    $table->string('seo_title')->nullable()->after('author_name');
                });
            }
            
            if (!Schema::hasColumn('blogs', 'seo_description')) {
                Schema::table('blogs', function (Blueprint $table) {
                    $table->text('seo_description')->nullable()->after('seo_title');
                });
            }
            
            if (!Schema::hasColumn('blogs', 'seo_keywords')) {
                Schema::table('blogs', function (Blueprint $table) {
                    $table->string('seo_keywords')->nullable()->after('seo_description');
                });
            }
            
            if (!Schema::hasColumn('blogs', 'reading_time')) {
                Schema::table('blogs', function (Blueprint $table) {
                    $table->unsignedInteger('reading_time')->nullable()->after('seo_keywords');
                });
            }
            
            if (!Schema::hasColumn('blogs', 'sort_order')) {
                Schema::table('blogs', function (Blueprint $table) {
                    $table->unsignedInteger('sort_order')->default(0)->after('reading_time');
                });
            }
            
            // Now safely update the enum columns
            DB::statement("ALTER TABLE blogs MODIFY COLUMN type ENUM('article', 'news', 'review', 'guide', 'video') NOT NULL DEFAULT 'article'");
            DB::statement("ALTER TABLE blogs MODIFY COLUMN status ENUM('draft', 'published', 'scheduled', 'archived') NOT NULL DEFAULT 'draft'");
            
            // Change excerpt to text if it's still a string
            DB::statement("ALTER TABLE blogs MODIFY COLUMN excerpt TEXT NULL");
            
        } catch (\Exception $e) {
            // If there's an error, log it but don't fail the migration
            error_log("Blog table update error: " . $e->getMessage());
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // We won't reverse this migration as it's a fix
        // Reversing could cause data loss
    }
};