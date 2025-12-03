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
        Schema::create('electric_battery_ranges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('variant_id')->constrained('car_variants')->onDelete('cascade');

            // Essential fields
            $table->string('battery_type'); // e.g., Lithium-ion, LFP, NMC
            $table->decimal('battery_capacity_kwh', 8, 2); // e.g., 39.2, max 999999.99
            $table->integer('certified_range_km'); // e.g., ARAI/WLTP/EPA range
            $table->integer('real_world_range_km'); // Approximate real-world range

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('electric_battery_ranges');
    }
};
