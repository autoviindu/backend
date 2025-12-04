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
        Schema::table('electric_warranty_services', function (Blueprint $table) {
            $table->string('free_service_count')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('electric_warranty_services', function (Blueprint $table) {
            $table->integer('free_service_count')->default(0)->change();
        });
    }
};
