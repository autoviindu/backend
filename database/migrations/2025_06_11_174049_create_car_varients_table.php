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
        Schema::create('car_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('car_id')->constrained('new_cars')->onDelete('cascade');
            $table->foreignId('powertrain_id')->constrained('powertrains')->onDelete('cascade');
            $table->string('variant_name'); // e.g., "VXi", "ZXi", "ZDi"
            $table->string('sku')->nullable(); // Stock Keeping Unit
            $table->integer('sort_order')->default(0); // For frontend ordering
            $table->boolean('is_available_in_nepal')->default(true);
            $table->boolean('is_active')->default(true);
            $table->decimal('price', 12, 2)->unsigned();
            $table->text('variant_description')->nullable();
            $table->timestamps();
            
            // Performance indexes
            $table->index(['car_id', 'is_active']);
            $table->index(['powertrain_id', 'is_active']);
            $table->index(['is_available_in_nepal', 'is_active']);
            $table->index(['car_id', 'sort_order']);
            $table->index('powertrain_id');
            $table->index(['car_id', 'is_available_in_nepal']);
            $table->index('price');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('car_variants');
    }
};
