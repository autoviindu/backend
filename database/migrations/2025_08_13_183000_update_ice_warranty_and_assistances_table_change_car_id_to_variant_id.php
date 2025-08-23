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
        Schema::table('ice_warranty_and_assistances', function (Blueprint $table) {
            // Rename car_id column to variant_id
            $table->renameColumn('car_id', 'variant_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ice_warranty_and_assistances', function (Blueprint $table) {
            // Rename variant_id column back to car_id
            $table->renameColumn('variant_id', 'car_id');
        });
    }
};