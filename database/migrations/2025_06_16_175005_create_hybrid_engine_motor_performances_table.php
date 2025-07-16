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
        Schema::create('hybrid_engine_motor_performances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('variant_id')->constrained('car_varients')->onDelete('cascade');

            // Engine specs
            $table->string('engine_type')->nullable();
            $table->integer('engine_displacement_cc')->nullable();
            $table->string('max_engine_power')->nullable(); // e.g., "150 kW / 204 PS"
            $table->string('max_engine_torque')->nullable(); // e.g., "300 Nm"

            // Electric motor specs
            $table->string('electric_motor_type')->nullable();
            $table->string('max_motor_power')->nullable(); // e.g., "100 kW / 136 PS"
            $table->string('max_motor_torque')->nullable(); // e.g., "250 Nm"

            // Combined specs
            $table->string('combined_output')->nullable(); // e.g., "250 kW / 340 PS"
            $table->string('drive_type')->nullable(); // FWD, RWD, AWD
            $table->float('acceleration_0_100_kmh')->nullable(); // seconds

            $table->string('drive_modes')->nullable(); // e.g., "Eco, Sport"
            $table->string('hybrid_vehicle_type')->nullable(); // e.g., "Mild Hybrid", "Full Hybrid", "Plug-in Hybrid"

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hybrid_engine_motor_performances');
    }
};
