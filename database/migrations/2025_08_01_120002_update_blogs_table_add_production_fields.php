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
        // First, update existing data to compatible values
        DB::statement("UPDATE blogs SET type = 'article' WHERE type NOT IN ('article', 'news', 'review', 'guide', 'video')");
        DB::statement("UPDATE blogs SET status = 'draft' WHERE status NOT IN ('draft', 'published', 'scheduled', 'archived')");
        
        Schema::table('blogs', function (Blueprint $table) {
            // Update existing columns
            $table->text('excerpt')->nullable()->change(); // Change from string to text
            $table->enum('type', ['article', 'news', 'review', 'guide', 'video'])->default('article')->change();
            $table->enum('status', ['draft', 'published', 'scheduled', 'archived'])->default('draft')->change();
            
            // Add new columns
            $table->timestamp('published_at')->nullable()->after('status');
            $table->boolean('featured')->default(false)->after('published_at');
            $table->unsignedInteger('view_count')->default(0)->after('featured');
            $table->string('author_name')->nullable()->after('view_count');
            $table->string('seo_title')->nullable()->after('author_name');
            $table->text('seo_description')->nullable()->after('seo_title');
            $table->string('seo_keywords')->nullable()->after('seo_description');
            $table->unsignedInteger('reading_time')->nullable()->after('seo_keywords'); // in minutes
            $table->unsignedInteger('sort_order')->default(0)->after('reading_time');
            
            // Add indexes for better performance
            $table->index(['status', 'published_at']);
            $table->index(['featured']);
            $table->index(['type']);
            $table->index(['user_id']);
            $table->index(['car_id']);
            $table->index(['slug']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('blogs', function (Blueprint $table) {
            // Drop added columns
            $table->dropColumn([
                'published_at',
                'featured',
                'view_count',
                'author_name',
                'seo_title',
                'seo_description',
                'seo_keywords',
                'reading_time',
                'sort_order'
            ]);
            
            // Drop indexes
            $table->dropIndex(['status', 'published_at']);
            $table->dropIndex(['featured']);
            $table->dropIndex(['type']);
            $table->dropIndex(['user_id']);
            $table->dropIndex(['car_id']);
            $table->dropIndex(['slug']);
            
            // Revert enum changes
            $table->enum('type', ['article', 'video', 'external'])->default('article')->change();
            $table->enum('status', ['draft', 'published'])->default('draft')->change();
            $table->string('excerpt')->nullable()->change();
        });
    }
};