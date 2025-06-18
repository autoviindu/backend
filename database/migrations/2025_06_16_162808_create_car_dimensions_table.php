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
        Schema::create('car_dimensions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('car_id')->constrained('new_cars')->onDelete('cascade'); // Foreign key
            $table->integer('overall_length')->nullable();         // mm
            $table->integer('overall_width')->nullable();          // mm
            $table->integer('overall_height')->nullable();         // mm
            $table->integer('wheelbase')->nullable();              // mm
            $table->integer('ground_clearance')->nullable();       // mm
            $table->integer('boot_space')->nullable();             // litres
            $table->integer('seating_capacity')->nullable();       // seats
            $table->integer('kerb_weight')->nullable();            // kg
            $table->decimal('turning_radius', 6, 2)->nullable();   // meters
            $table->integer('gross_vehicle_weight')->nullable();   // kg
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('car_dimensions');
    }
};
