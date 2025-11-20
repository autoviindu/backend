<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('vehicle_id')->nullable()->constrained()->onDelete('set null');
            $table->enum('service_type', ['maintenance', 'parts', 'insurance', 'other', 'finance']);
            $table->enum('status', ['new', 'in_review', 'approved', 'completed', 'rejected'])->default('new');
            $table->enum('preferred_contact', ['phone', 'email', 'whatsapp']);
            $table->boolean('pickup_required')->default(false);
            $table->enum('delivery_method', ['home', 'pickup'])->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_requests');
    }
};
