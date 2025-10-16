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
        Schema::create('accessory_categories', function (Blueprint $table) {
            $table->id(); // This creates a bigint primary key
            $table->string('name', 100); // Category name (e.g. Exterior)
            $table->string('slug', 100); // URL-friendly string
            $table->timestamps(); // This creates created_at and updated_at timestamp columns
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('accessory_categories');
    }
};