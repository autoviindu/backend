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
        Schema::create('car_color_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('car_variant_color_id')->constrained('car_varient_colors')->onDelete('cascade');
            $table->string('image_path'); // Path to the color image
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('car_color_images');
    }
};
