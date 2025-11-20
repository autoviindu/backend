<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('brand');
            $table->string('model');
            $table->string('variant')->nullable();
            $table->integer('year');
            $table->enum('fuel_type', ['petrol', 'diesel', 'ev', 'hybrid']);
            $table->string('plate_number')->nullable();
            $table->boolean('is_major_accident')->default(false);
            $table->string('accident_doc')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
