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
        Schema::create('hybrid_battery_ranges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('variant_id')->constrained('car_variants')->onDelete('cascade');

            $table->string('battery_type')->nullable();           // e.g., Lithium-ion, LFP, NMC
            $table->float('battery_capacity_kwh')->nullable();    // e.g., 1.4 (typical hybrid batteries are smaller)
            $table->integer('electric_only_range_km')->nullable(); // e.g., 50 km electric-only
            $table->string('plug_in_charging_time')->nullable();  // e.g., "2 hours"
            $table->string('charging_port')->nullable();          // e.g., "Type 1", "Type 2"
            $table->boolean('regenerative_braking')->default(false);
            $table->string('battery_warranty')->nullable();       // e.g., "8 yrs / 160,000 km"

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hybrid_battery_ranges');
    }
};
