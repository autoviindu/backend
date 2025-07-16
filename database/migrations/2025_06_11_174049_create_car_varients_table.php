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
        Schema::create('car_varients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('car_id')->constrained('new_cars')->onDelete('cascade');
            $table->foreignId('powertrain_id')->constrained('powertrains')->onDelete('cascade');
            $table->string('variant_name'); // e.g., "VXi", "ZXi", "ZDi"
            $table->boolean('is_available_in_nepal')->default(true);
            $table->decimal('price', 12, 2)->unsigned();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('car_varients');
    }
};
