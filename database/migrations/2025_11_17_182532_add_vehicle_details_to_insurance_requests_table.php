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
        Schema::table('insurance_requests', function (Blueprint $table) {
            $table->string('vehicle_brand')->after('vehicle_type');
            $table->string('vehicle_model')->after('vehicle_brand');
            $table->string('model_year')->nullable()->after('vehicle_model');
            $table->string('registration_number')->nullable()->after('model_year');
        });
    }

    public function down(): void
    {
        Schema::table('insurance_requests', function (Blueprint $table) {
            $table->dropColumn(['vehicle_brand', 'vehicle_model', 'model_year', 'registration_number']);
        });
    }
};
