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
        Schema::table('car_variants', function (Blueprint $table) {
            $table->decimal('price', 15, 2)->unsigned()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('car_variants', function (Blueprint $table) {
            $table->decimal('price', 12, 2)->unsigned()->change();
        });
    }
};
