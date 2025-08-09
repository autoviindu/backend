<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('images', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('title')->nullable();
            $table->foreignId('car_id')->nullable()->constrained('new_cars')->nullOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained('car_variants')->nullOnDelete();
            $table->foreignId('color_id')->nullable()->constrained('car_varient_colors')->nullOnDelete();
            $table->string('type', 32)->nullable()->index();
            $table->string('url');
            $table->boolean('is_primary')->default(false)->index();
            $table->string('alt_text', 255)->nullable();
            $table->string('caption', 255)->nullable();
            $table ->string('descriptions', 255)->nullable();
            $table->json('meta')->nullable(); // For extra SEO or attributes
            $table->timestamps();

            $table->index(['car_id', 'variant_id', 'color_id']);
            $table->index(['car_id', 'is_primary']);
            $table->index(['variant_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('images');
    }
};
