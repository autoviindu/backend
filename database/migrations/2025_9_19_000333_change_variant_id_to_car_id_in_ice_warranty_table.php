<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ice_warranty_and_assistances', function (Blueprint $table) {
            $table->renameColumn('variant_id', 'car_id');
        });
    }

    public function down(): void
    {
        Schema::table('ice_warranty_and_assistances', function (Blueprint $table) {
            $table->renameColumn('car_id', 'variant_id');
        });
    }
};