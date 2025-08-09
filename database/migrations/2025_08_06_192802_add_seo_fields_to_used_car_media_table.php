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
        Schema::table('used_car_media', function (Blueprint $table) {
            // Add fields to match new car Images table structure
            $table->string('alt_text', 255)->nullable()->after('description');
            $table->string('caption', 255)->nullable()->after('alt_text');
            $table->json('meta')->nullable()->after('height'); // For additional metadata like new cars
            
            // Add index for better performance (matching new cars)
            $table->index(['used_car_id', 'is_primary']);
            $table->index(['media_type', 'view_angle']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('used_car_media', function (Blueprint $table) {
            // Drop indexes first
            $table->dropIndex(['used_car_id', 'is_primary']);
            $table->dropIndex(['media_type', 'view_angle']);
            
            // Drop columns
            $table->dropColumn(['alt_text', 'caption', 'meta']);
        });
    }
};