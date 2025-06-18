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
        Schema::create('hybrid_warranty_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('car_id')->constrained('new_cars')->onDelete('cascade');

            $table->string('vehicle_warranty')->nullable();          // e.g., "3 yrs / 100,000 km"
            $table->string('battery_warranty')->nullable();          // e.g., "8 yrs / 160,000 km"
            $table->string('charging_system_warranty')->nullable();  // e.g., "5 yrs / 60,000 km"

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hybrid_warranty_services');
    }
};
