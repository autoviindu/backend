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
        Schema::table('electric_battery_ranges', function (Blueprint $table) {
            $table->decimal('battery_capacity_kwh', 8, 2)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('electric_battery_ranges', function (Blueprint $table) {
            $table->float('battery_capacity_kwh')->change();
        });
    }
};
