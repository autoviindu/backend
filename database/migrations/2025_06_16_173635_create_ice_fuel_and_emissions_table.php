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
        Schema::create('ice_fuel_and_emissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('variant_id')->constrained('car_variants')->onDelete('cascade');

            // Essential Fields
            $table->string('fuel_type'); // Petrol / Diesel / CNG
            $table->float('fuel_tank_capacity'); // In Litres
            $table->float('mileage'); // Claimed mileage (ARAI or user-defined)
            $table->string('emission_standard'); // e.g., BS6

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ice_fuel_and_emissions');
    }
};
