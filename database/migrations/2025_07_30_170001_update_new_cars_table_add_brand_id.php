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
        Schema::table('new_cars', function (Blueprint $table) {
            // Add brand_id foreign key
            $table->foreignId('brand_id')->nullable()->after('id')->constrained('brands')->onDelete('cascade');
            
            // Keep the old brand column for migration purposes (will be removed later)
            // $table->string('brand')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('new_cars', function (Blueprint $table) {
            $table->dropForeign(['brand_id']);
            $table->dropColumn('brand_id');
        });
    }
};