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
        Schema::create('hero_sections', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('subtitle')->nullable();
            $table->string('cta_text')->default('Start Your Search');
            $table->string('image_path');
            $table->string('image_alt')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('display_order')->default(0);
            $table->enum('link_type', ['none', 'car', 'url', 'page'])->default('none');
            $table->string('link_value')->nullable(); // car_id, URL, or page path
            $table->json('gradient_overlay')->nullable(); // Store gradient settings as JSON
            $table->text('description')->nullable(); // Optional longer description
            $table->timestamps();
            
            // Performance index
            $table->index(['is_active', 'display_order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hero_sections');
    }
};
