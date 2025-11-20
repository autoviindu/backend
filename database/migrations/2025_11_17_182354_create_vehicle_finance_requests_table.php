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
        Schema::create('vehicle_finance_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_request_id')->constrained()->onDelete('cascade');
            $table->enum('finance_type', ['vehicle_loan', 'refinance', 'lease']);
            $table->enum('employment_type', ['salaried', 'self_employed', 'business_owner', 'other']);
            $table->enum('monthly_income', ['below_40k', '40k_80k', '80k_150k', 'above_150k']);
            $table->string('vehicle_brand');
            $table->string('vehicle_model');
            $table->string('model_year')->nullable();
            $table->decimal('on_road_price', 12, 2);
            $table->decimal('down_payment', 12, 2)->nullable();
            $table->enum('loan_provider', ['class_a', 'class_b', 'class_c', 'class_d']);
            $table->decimal('desired_loan_amount', 12, 2);
            $table->string('preferred_tenure');
            $table->enum('interest_type', ['fixed', 'variable']);
            $table->boolean('need_insurance_bundle')->default(false);
            $table->json('documents')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vehicle_finance_requests');
    }
};
