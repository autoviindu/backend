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
            // Add missing columns that are referenced in the model but don't exist
            if (!Schema::hasColumn('new_cars', 'brand')) {
                $table->string('brand')->nullable()->after('brand_id'); // Temporary for migration
            }
            
            if (!Schema::hasColumn('new_cars', 'price')) {
                $table->decimal('price', 12, 2)->nullable()->after('model'); // Base price for the car
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('new_cars', function (Blueprint $table) {
            if (Schema::hasColumn('new_cars', 'brand')) {
                $table->dropColumn('brand');
            }
            
            if (Schema::hasColumn('new_cars', 'price')) {
                $table->dropColumn('price');
            }
        });
    }
};