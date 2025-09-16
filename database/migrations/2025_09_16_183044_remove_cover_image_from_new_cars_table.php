<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // First, migrate existing cover_image data to images table
        $carsWithCoverImages = DB::table('new_cars')
            ->whereNotNull('cover_image')
            ->where('cover_image', '!=', '')
            ->get();

        foreach ($carsWithCoverImages as $car) {
            // Check if primary image already exists
            $existingPrimary = DB::table('images')
                ->where('car_id', $car->id)
                ->where('is_primary', true)
                ->first();

            if (!$existingPrimary) {
                // Create primary image record from cover_image
                DB::table('images')->insert([
                    'car_id' => $car->id,
                    'variant_id' => null,
                    'url' => $car->cover_image,
                    'type' => 'exterior',
                    'alt_text' => 'Cover Image',
                    'caption' => 'Cover Image',
                    'is_primary' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        // Now remove the cover_image column
        Schema::table('new_cars', function (Blueprint $table) {
            if (Schema::hasColumn('new_cars', 'cover_image')) {
                $table->dropColumn('cover_image');
            }
        });
    }

    public function down(): void
    {
        // Add back the cover_image column
        Schema::table('new_cars', function (Blueprint $table) {
            if (!Schema::hasColumn('new_cars', 'cover_image')) {
                $table->string('cover_image')->nullable()->after('brochure');
            }
        });

        // Migrate primary images back to cover_image column
        $primaryImages = DB::table('images')
            ->where('is_primary', true)
            ->whereNotNull('car_id')
            ->get();

        foreach ($primaryImages as $image) {
            DB::table('new_cars')
                ->where('id', $image->car_id)
                ->update(['cover_image' => $image->url]);
        }
    }
};