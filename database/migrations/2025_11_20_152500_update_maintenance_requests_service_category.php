<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('maintenance_requests', function (Blueprint $table) {
            $table->dropColumn('service_category');
        });
        
        Schema::table('maintenance_requests', function (Blueprint $table) {
            $table->enum('service_category', ['general_servicing', 'ev_hybrid_check', 'mechanical_repairs', 'electrical_battery', 'ac_cooling'])->after('workshop_type');
        });
    }

    public function down(): void
    {
        Schema::table('maintenance_requests', function (Blueprint $table) {
            $table->dropColumn('service_category');
        });
        
        Schema::table('maintenance_requests', function (Blueprint $table) {
            $table->enum('service_category', ['general', 'ev-hybrid', 'mechanical', 'electrical-battery', 'ac-cooling'])->after('workshop_type');
        });
    }
};