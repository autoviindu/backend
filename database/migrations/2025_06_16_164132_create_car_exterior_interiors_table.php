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
        Schema::create('car_exterior_interiors', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('car_id'); // FK to new_cars

            $table->string('headlamps')->nullable();                // Halogen / LED / Projector
            $table->string('tail_lamps')->nullable();               // Conventional / LED
            $table->string('interior_color_scheme')->nullable();    // Beige / Black / Dual-tone
            $table->boolean('fabric_upholstery')->default(false);   // Yes / No

            $table->timestamps();

            $table->foreign('car_id')->references('id')->on('new_cars')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('car_exterior_interiors');
    }
};
