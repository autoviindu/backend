<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Fix acceleration_0_100 column data type from DECIMAL(4,2) to DECIMAL(5,2)
     * to accommodate larger acceleration values that might be entered.
     */
    public function up(): void
    {
        Schema::table('used_car_features', function (Blueprint $table) {
            // Change acceleration_0_100 from DECIMAL(4,2) to DECIMAL(5,2)
            // DECIMAL(4,2) can only hold up to 99.99, but we need to allow larger values
            // DECIMAL(5,2) allows up to 999.99 which should be sufficient
            $table->decimal('acceleration_0_100', 5, 2)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('used_car_features', function (Blueprint $table) {
            // Revert back to DECIMAL(4,2)
            $table->decimal('acceleration_0_100', 4, 2)->nullable()->change();
        });
    }
};