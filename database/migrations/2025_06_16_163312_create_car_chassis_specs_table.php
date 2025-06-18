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
        Schema::create('car_chassis_specs', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('car_id'); // Foreign key to cars table
            $table->string('front_suspension')->nullable();      // e.g., MacPherson Strut
            $table->string('rear_suspension')->nullable();       // e.g., Torsion Beam / Multi-link
            $table->string('front_brake_type')->nullable();      // e.g., Disc
            $table->string('rear_brake_type')->nullable();       // e.g., Drum
            $table->string('tyre_size')->nullable();             // e.g., 215/55 R17
            $table->string('wheel_type')->nullable();            // Steel / Alloy
            $table->string('spare_tyre')->nullable();            // Full-size / Space Saver

            $table->timestamps();

            $table->foreign('car_id')->references('id')->on('new_cars')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('car_chassis_specs');
    }
};
