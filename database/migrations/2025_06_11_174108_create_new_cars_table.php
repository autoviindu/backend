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
        Schema::create('new_cars', function (Blueprint $table) {
            $table->id();

            $table->string('brand');
            $table->string('model');
            $table->string('variant')->nullable();
            $table->decimal('price', 10, 2);

            $table->year('manufacture_year');
            $table->string('manufacture_company');
        
            $table->string('warranty_period')->nullable();
            $table->string('payment_mode')->nullable();
            
            $table->string('brochure')->nullable();
            $table->string('descriptions')->nullable(); 
            $table->enum('car_type', ['ICE', 'Electric', 'Hybrid'])->nullable();
            $table->foreignId('powertrain_id')->constrained('powertrains')->onDelete('cascade');
            $table->foreignId('body_type_id')->constrained('body_types')->onDelete('cascade');
             $table->boolean('is_upcoming')->default(false);
            $table->date('launch_date')->nullable();
            $table->boolean('is_featured')->nullable(); // e.g., Petrol, Diesel, Electric, Hybrid

            // Popularity metric
            $table->unsignedBigInteger('popularity_score')->default(0);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('new_car');
    }
};
