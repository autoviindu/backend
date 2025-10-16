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
        Schema::create('car_accessories', function (Blueprint $table) {
            $table->id(); // Auto-incrementing bigint primary key
            $table->foreignId('car_id')->constrained('new_cars')->onDelete('cascade'); // Foreign key to new_cars table (assuming this is what you meant by cars.id)
            $table->foreignId('accessory_id')->constrained('accessories')->onDelete('cascade'); // Foreign key to accessories table
            $table->string('image_url', 255)->nullable(); // Car-specific image for that accessory
            $table->text(column: 'description')->nullable(); 
            $table->timestamps(); // created_at and updated_at timestamp columns

            // Ensure a car can't have the same accessory twice
            $table->unique(['car_id', 'accessory_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('car_accessories');
    }
};