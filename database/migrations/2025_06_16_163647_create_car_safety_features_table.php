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
        Schema::create('car_safety_features', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('car_id'); // FK to new_cars

            $table->unsignedTinyInteger('airbags_count')->nullable();               // e.g., 2
            $table->boolean('abs_ebd')->default(false);                             // ABS with EBD
            $table->boolean('rear_parking_sensors')->default(false);               // Yes/No
            $table->boolean('isofix_child_seat_mounts')->default(false);           // Yes/No
            $table->string('seat_belt_reminder')->nullable();                      // Front / All Seats / None
            $table->boolean('central_locking')->default(false);                    // Yes/No
            $table->string('safety_rating')->nullable();                           // e.g., 4-Star Global NCAP

            $table->timestamps();

            $table->foreign('car_id')->references('id')->on('new_cars')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('car_safety_features');
    }
};
