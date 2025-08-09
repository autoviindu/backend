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
        Schema::create('ice_engine_and_performances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('variant_id')->constrained('car_variants')->onDelete('cascade');

            // Essential ICE Fields
            $table->string('engine_type');
            $table->integer('displacement_cc');
            $table->string('max_power'); // e.g., "120 PS / 88 kW @ 6000 RPM"
            $table->string('max_torque'); // e.g., "150 Nm @ 4000 RPM"
            $table->string('fuel_system'); // MPFI / CRDI
            $table->string('drive_modes')->nullable(); // Eco, Sport

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ice_engine_and_performances');
    }
};
