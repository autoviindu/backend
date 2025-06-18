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
        Schema::create('car_variant_colors', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('car_id'); // Foreign key to new_cars

            $table->string('variant_name')->nullable();   // Base / Mid / Top
            $table->string('body_color_type')->nullable(); // Solid / Metallic / Dual-tone

            $table->timestamps();

            $table->foreign('car_id')->references('id')->on('new_cars')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('car_variant_colors');
    }
};
