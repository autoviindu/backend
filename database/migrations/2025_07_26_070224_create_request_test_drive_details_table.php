<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('request_test_drive_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('car_id')->constrained('new_cars')->onDelete('cascade');
            $table->string('full_name', 191);
            $table->string('email');
            $table->string('phone', 30);
            $table->date('preferred_date');
            $table->string('address')->nullable(); // Added address field
            $table->enum('status', ['pending', 'approved', 'rejected', 'complete', 'cancelled'])->default('pending');
            $table->string('requestType')->nullable(); // Changed to string for consistency
            $table->text('message')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('request_test_drive_details');
    }
};
