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
        Schema::create('accessories', function (Blueprint $table) {
            $table->id(); // Auto-incrementing bigint primary key
            $table->foreignId('category_id')->constrained('accessory_categories')->onDelete('cascade'); // Foreign key to accessory_categories table
            $table->string('name', length: 150); // Accessory name (e.g. Alloy Wheel)
            $table->timestamps(); // created_at and updated_at timestamp columns
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('accessories');
    }
};