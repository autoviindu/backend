<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_requests', function (Blueprint $table) {
            $table->dropColumn('service_type');
        });
        
        Schema::table('service_requests', function (Blueprint $table) {
            $table->enum('service_type', ['maintenance', 'parts', 'insurance', 'other', 'finance'])->after('vehicle_id');
        });
    }

    public function down(): void
    {
        Schema::table('service_requests', function (Blueprint $table) {
            $table->dropColumn('service_type');
        });
        
        Schema::table('service_requests', function (Blueprint $table) {
            $table->enum('service_type', ['maintenance', 'parts', 'insurance', 'other'])->after('vehicle_id');
        });
    }
};