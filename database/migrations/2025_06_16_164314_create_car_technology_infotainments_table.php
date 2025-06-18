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
        Schema::create('car_technology_infotainments', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('car_id'); // FK to new_cars

            $table->float('touchscreen_display_size')->nullable();   // e.g., 8.0 (inches)
            $table->unsignedTinyInteger('audio_system_speakers')->nullable();  // e.g., 4 or 6
            $table->boolean('bluetooth_usb_aux')->default(false);    // Yes / No
            $table->string('android_auto_apple_carplay')->nullable(); // Wired / Wireless / None
            $table->string('digital_instrument_cluster')->nullable(); // Semi / Full Digital / None

            $table->timestamps();

            $table->foreign('car_id')->references('id')->on('new_cars')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('car_technology_infotainments');
    }
};
