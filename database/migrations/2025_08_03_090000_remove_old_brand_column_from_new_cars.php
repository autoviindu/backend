<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * This migration should be run AFTER all data has been migrated 
     * from the 'brand' column to 'brand_id' column.
     */
    public function up(): void
    {
        Schema::table('new_cars', function (Blueprint $table) {
            // Only drop the brand column if brand_id exists and is populated
            if (Schema::hasColumn('new_cars', 'brand') && Schema::hasColumn('new_cars', 'brand_id')) {
                // Check if all records have brand_id populated (optional safety check)
                $recordsWithoutBrandId = \DB::table('new_cars')
                    ->whereNull('brand_id')
                    ->whereNotNull('brand')
                    ->count();
                
                if ($recordsWithoutBrandId === 0) {
                    $table->dropColumn('brand');
                } else {
                    // Log warning if there are still records without brand_id
                    \Log::warning("Cannot drop 'brand' column: {$recordsWithoutBrandId} records still have null brand_id");
                }
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('new_cars', function (Blueprint $table) {
            // Re-add the brand column if it doesn't exist
            if (!Schema::hasColumn('new_cars', 'brand')) {
                $table->string('brand')->nullable()->after('brand_id');
            }
            
            // Repopulate brand column from brands table
            \DB::statement('
                UPDATE new_cars 
                SET brand = (
                    SELECT name 
                    FROM brands 
                    WHERE brands.id = new_cars.brand_id
                ) 
                WHERE brand_id IS NOT NULL
            ');
        });
    }
};