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
        Schema::create('new_cars', function (Blueprint $table) {
            $table->id();
            
            // Brand relationship (required)
            $table->foreignId('brand_id')->constrained('brands')->onDelete('cascade');
            
            $table->string('model');
            $table->string('slug')->unique();
            $table->year('manufacture_year');
            $table->string('manufacture_company');  
            $table->string('warranty_period')->nullable();
            $table->string('payment_mode')->nullable();        
            $table->string('brochure')->nullable();
            $table->string('cover_image')->nullable(); // For cover image
            $table->text('descriptions')->nullable(); // Changed to text for longer descriptions
            $table->enum('car_type', ['ICE', 'Electric', 'Hybrid'])->nullable();
            $table->foreignId('body_type_id')->constrained('body_types')->onDelete('cascade');
            $table->boolean('is_upcoming')->default(false);
            $table->date('launch_date')->nullable();
            $table->boolean('is_featured')->default(false); // Changed to default false
            $table->enum('status', ['editing', 'published'])->default('published');

            // Popularity metric
            $table->unsignedBigInteger('popularity_score')->default(0);

            $table->timestamps();
            
            // Performance indexes
            $table->index(['status', 'is_featured']);
            $table->index(['brand_id', 'status']);
            $table->index(['body_type_id', 'status']);
            $table->index(['car_type', 'status']);
            $table->index(['is_upcoming', 'launch_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('new_cars');
    }
};
