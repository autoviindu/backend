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
        Schema::create('ice_warranty_and_assistances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('car_id')->constrained('new_cars')->onDelete('cascade');

            // Essential fields
            $table->string('standard_vehicle_warranty'); // e.g., "3 years / 100,000 km"
            $table->boolean('roadside_assistance')->default(false); // RSA available or not

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ice_warranty_and_assistances');
    }
};
