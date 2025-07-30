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
        Schema::create('premium_features', function (Blueprint $table) {
        $table->id();
        $table->string('category'); // e.g., 'safety', 'comfort', 'technology', etc.
        $table->string('feature_name');
        $table->string('data_type'); // 'boolean', 'string', 'integer', etc.
        $table->string('svg_image_location')->nullable();
        $table->timestamps();
    });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('premium_features');
    }
};
