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
        Schema::table('other_service_requests', function (Blueprint $table) {
            $table->enum('vehicle_type', ['private', 'commercial', 'government', 'rental'])->nullable()->after('custom_service_name');
            $table->string('vehicle_brand')->nullable()->after('vehicle_type');
            $table->string('vehicle_model')->nullable()->after('vehicle_brand');
            $table->string('manufacture_year')->nullable()->after('vehicle_model');
            $table->enum('fuel_type', ['petrol', 'diesel', 'ev', 'hybrid'])->nullable()->after('manufacture_year');
            $table->string('registration_number')->nullable()->after('fuel_type');
            $table->string('alternative_number')->nullable()->after('registration_number');
            $table->string('province')->nullable()->after('alternative_number');
        });
    }

    public function down(): void
    {
        Schema::table('other_service_requests', function (Blueprint $table) {
            $table->dropColumn(['vehicle_type', 'vehicle_brand', 'vehicle_model', 'manufacture_year', 'fuel_type', 'registration_number', 'alternative_number', 'province']);
        });
    }
};
