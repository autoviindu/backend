<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use App\Models\Brand;
use App\Models\NewCars;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Get distinct brand names from new_cars table
        $distinctBrands = NewCars::distinct()->pluck('brand')->filter();
        
        // Insert brands into brands table and get mapping
        $brandMapping = [];
        foreach ($distinctBrands as $brandName) {
            $brand = Brand::firstOrCreate(
                ['name' => $brandName],
                [
                    'description' => null,
                    'logo_path' => null,
                    'country_of_origin' => null,
                    'is_active' => true,
                ]
            );
            $brandMapping[$brandName] = $brand->id;
        }
        
        // Update new_cars table with brand_id
        foreach ($brandMapping as $brandName => $brandId) {
            NewCars::where('brand', $brandName)->update(['brand_id' => $brandId]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Clear brand_id from new_cars
        NewCars::whereNotNull('brand_id')->update(['brand_id' => null]);
        
        // Delete all brands
        Brand::truncate();
    }
};
