<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('blogs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('car_id')->nullable()->constrained('new_cars')->nullOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('cover_image')->nullable();
            $table->text('excerpt')->nullable(); // Changed to text for longer excerpts
            $table->json('content_blocks')->nullable(); // for Editor.js, Tiptap, etc.
            $table->string('external_url')->nullable(); // for external links
            $table->json('media')->nullable();          // store multiple images/videos/embeds
            $table->json('meta')->nullable();
            $table->enum('type', ['article', 'news', 'review', 'guide', 'video', 'external'])->default('article');
            $table->enum('status', ['draft', 'published', 'scheduled', 'archived'])->default('draft');
            
            // Production fields
            $table->timestamp('published_at')->nullable();
            $table->boolean('featured')->default(false);
            $table->unsignedInteger('view_count')->default(0);
            $table->string('author_name')->nullable();
            $table->string('seo_title')->nullable();
            $table->text('seo_description')->nullable();
            $table->string('seo_keywords')->nullable();
            $table->unsignedInteger('reading_time')->nullable(); // in minutes
            $table->unsignedInteger('sort_order')->default(0);
            
            $table->timestamps();
            
            // Performance indexes
            $table->index(['status', 'published_at']);
            $table->index('featured');
            $table->index('type');
            $table->index('user_id');
            $table->index('car_id');
            $table->index('slug');
            $table->index('view_count');
            $table->index('reading_time');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('blogs');
    }
};
