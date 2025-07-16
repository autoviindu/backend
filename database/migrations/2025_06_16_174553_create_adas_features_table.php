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
        Schema::create('adas_features', function (Blueprint $table) {
            $table->id();
            $table->foreignId('variant_id')->constrained('car_varients')->onDelete('cascade');

            // Essential ADAS features as boolean (Yes/No)
            $table->boolean('lane_departure_warning')->default(false);
            $table->boolean('adaptive_cruise_control')->default(false);
            $table->boolean('forward_collision_warning')->default(false);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('adas_features');
    }
};
