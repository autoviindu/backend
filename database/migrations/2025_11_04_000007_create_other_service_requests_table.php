<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('other_service_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_request_id')->constrained()->onDelete('cascade');
            $table->enum('service_category', ['cosmetic', 'workshop_special', 'roadside', 'telematics', 'other']);
            $table->string('custom_service_name')->nullable();
            $table->boolean('need_appointment')->default(false);
            $table->boolean('pickup_required')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('other_service_requests');
    }
};
