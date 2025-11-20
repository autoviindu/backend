<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('insurance_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_request_id')->constrained()->onDelete('cascade');
            $table->enum('insurance_type', ['third_party', 'comprehensive', 'claim_assistance', 'renewal_reminder']);
            $table->enum('vehicle_type', ['ev', 'ice', 'hybrid']);
            $table->enum('vehicle_condition', ['new', 'used']);
            $table->string('current_provider')->nullable();
            $table->date('policy_expiry')->nullable();
            $table->boolean('compare_quotes')->default(false);
            $table->date('preferred_start')->nullable();
            $table->json('documents')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('insurance_requests');
    }
};
