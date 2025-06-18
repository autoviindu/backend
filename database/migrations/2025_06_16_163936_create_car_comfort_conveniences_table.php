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
        Schema::create('car_comfort_conveniences', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('car_id');

            $table->boolean('power_windows_front')->default(false);
            $table->boolean('power_windows_rear')->default(false);
            $table->string('air_conditioning')->nullable(); // Manual / Automatic
            $table->boolean('remote_central_locking')->default(false);
            $table->string('steering_adjustment')->nullable(); // Tilt / Telescopic / Both
            $table->boolean('electric_orvm')->default(false);
            $table->boolean('rear_defogger')->default(false);
            $table->boolean('cabin_lamps')->default(false);
            $table->boolean('adjustable_headrests')->default(false);
            $table->boolean('split_folding_seat_60_40')->default(false);

            $table->timestamps();

            $table->foreign('car_id')->references('id')->on('new_cars')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('car_comfort_conveniences');
    }
};
