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
        Schema::create('electric_warranty_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('car_id')->constrained('new_cars')->onDelete('cascade');

            // Essential warranty & service fields
            $table->string('standard_warranty'); // e.g., "3 yrs / 100,000 km"
            $table->string('battery_warranty');  // e.g., "8 yrs / 160,000 km"
            $table->boolean('roadside_assistance_available')->default(false);
            $table->string('roadside_assistance_duration')->nullable(); // e.g., "3 years"
            $table->integer('free_service_count')->default(0); // e.g., 3 services

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('electric_warranty_services');
    }
};
