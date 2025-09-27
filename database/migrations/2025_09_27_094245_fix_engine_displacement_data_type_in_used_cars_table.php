<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Fix engine_displacement column data type from DECIMAL(4,1) to SMALLINT UNSIGNED
     * to accommodate engine displacement values in cubic centimeters (cc) like 1200cc.
     */
    public function up(): void
    {
        Schema::table('used_cars_v2', function (Blueprint $table) {
            // Change engine_displacement from DECIMAL(4,1) to SMALLINT UNSIGNED
            // DECIMAL(4,1) can only hold up to 999.9, but engine displacement in cc
            // can be 1200, 1500, 2000, etc. SMALLINT UNSIGNED (0-65535) is sufficient.
            $table->smallInteger('engine_displacement', false, true)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('used_cars_v2', function (Blueprint $table) {
            // Revert back to DECIMAL(4,1) for engine displacement in liters
            $table->decimal('engine_displacement', 4, 1)->nullable()->change();
        });
    }
};
