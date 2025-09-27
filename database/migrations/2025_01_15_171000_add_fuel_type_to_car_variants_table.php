<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('car_variants', function (Blueprint $table) {
            if (!Schema::hasColumn('car_variants', 'fuel_type')) {
                $table->string('fuel_type')->nullable()->after('powertrain_id');
            }
            if (!Schema::hasColumn('car_variants', 'powertrain_name')) {
                $table->string('powertrain_name')->nullable()->after('fuel_type');
            }
            if (!Schema::hasColumn('car_variants', 'fuel_type')) {
                $table->index('fuel_type');
            }
            if (!Schema::hasColumn('car_variants', 'powertrain_name')) {
                $table->index('powertrain_name');
            }
        });
    }

    public function down(): void
    {
        Schema::table('car_variants', function (Blueprint $table) {
            $table->dropColumn(['fuel_type', 'powertrain_name']);
        });
    }
};