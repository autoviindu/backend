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
        Schema::create('ice_transmission_and_drivetrains', function (Blueprint $table) {
            $table->id();
            $table->foreignId('variant_id')->constrained('car_variants')->onDelete('cascade');

            // Essential Fields
            $table->string('transmission_type');        // Manual / Automatic / CVT / DCT
            $table->unsignedTinyInteger('number_of_gears');
            $table->string('drivetrain_type');          // FWD / RWD / AWD
            $table->string('steering_type');            // Electric / Hydraulic / Manual

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ice_transmission_and_drivetrains');
    }
};
