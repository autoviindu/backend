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
        Schema::create('car_premium_feature_values', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('car_id');
        $table->unsignedBigInteger('premium_feature_id');
        $table->string('value')->nullable();
        $table->timestamps();

        $table->foreign('car_id')->references('id')->on('new_cars')->onDelete('cascade');
        $table->foreign('premium_feature_id')->references('id')->on('premium_features')->onDelete('cascade');
    });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('car_premium_feature_values');
    }
};
