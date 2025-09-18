<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('car_variants', function (Blueprint $table) {
            $table->string('fuel_type')->nullable()->after('powertrain_id');
            $table->string('powertrain_name')->nullable()->after('fuel_type');
            $table->index('fuel_type');
            $table->index('powertrain_name');
        });
    }

    public function down(): void
    {
        Schema::table('car_variants', function (Blueprint $table) {
            $table->dropColumn(['fuel_type', 'powertrain_name']);
        });
    }
};