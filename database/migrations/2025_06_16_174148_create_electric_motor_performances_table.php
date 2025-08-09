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
        Schema::create('electric_motor_performances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('variant_id')->constrained('car_variants')->onDelete('cascade');

            // Essential Fields
            $table->string('motor_type'); // e.g. "Permanent Magnet Synchronous", "Induction", "BLDC"
            $table->string('max_power'); // kW or PS as string e.g. "150 kW"
            $table->string('max_torque'); // e.g. "300 Nm"
            $table->float('acceleration_0_100'); // seconds, e.g., 7.8
            $table->string('drive_type'); // FWD, RWD, AWD
            $table->integer('top_speed'); // km/h

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('electric_motor_performances');
    }
};
