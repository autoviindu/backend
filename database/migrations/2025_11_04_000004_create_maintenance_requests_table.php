<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenance_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_request_id')->constrained()->onDelete('cascade');
            $table->enum('workshop_type', ['authorized', 'independent']);
            $table->enum('service_category', ['general', 'ev-hybrid', 'mechanical', 'electrical-battery', 'ac-cooling']);
            $table->text('address');
            $table->boolean('need_pickup_drop')->default(false);
            $table->boolean('agreement_signed')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_requests');
    }
};
