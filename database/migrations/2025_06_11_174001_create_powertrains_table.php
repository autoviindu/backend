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
        Schema::create('powertrains', function (Blueprint $table) {
            $table->id();
            $table->string('fuel_type'); // e.g., Petrol, Diesel, Hybrid
            $table->string('display_name')->nullable(); // e.g., "1.5L Petrol Manual"
            $table->enum('engine_category', ['ICE', 'Electric', 'Hybrid'])->nullable();
            $table->string('displacement')->nullable(); // e.g., "1.5L", "2.0L"
            $table->enum('transmission_type', ['Manual', 'Automatic', 'CVT', 'AMT', 'Single-Speed'])->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('description')->nullable();
            $table->timestamps();
            
            // Performance indexes
            $table->index(['engine_category', 'is_active']);
            $table->index(['fuel_type', 'is_active']);
            $table->index('fuel_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('powertrains');
    }
};
