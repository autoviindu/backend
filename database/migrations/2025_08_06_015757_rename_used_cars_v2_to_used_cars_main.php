<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Consolidate used cars systems: Keep V2 as main, remove V1
     */
    public function up(): void
    {
        // Step 1: Backup any existing data from used_cars (V1) table
        if (Schema::hasTable('used_cars')) {
            // Rename old table to backup
            Schema::rename('used_cars', 'used_cars_v1_backup');
        }

        // Step 2: Rename used_cars_v2 to used_cars (main table)
        if (Schema::hasTable('used_cars_v2')) {
            Schema::rename('used_cars_v2', 'used_cars');
        }

        // Note: Any data migration between V1 and V2 structures would need
        // to be done manually due to significant schema differences
        
        echo "Used cars system consolidated: V2 is now the main system\n";
        echo "V1 backup table: used_cars_v1_backup (review and remove manually)\n";
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Reverse the process
        if (Schema::hasTable('used_cars')) {
            Schema::rename('used_cars', 'used_cars_v2');
        }

        if (Schema::hasTable('used_cars_v1_backup')) {
            Schema::rename('used_cars_v1_backup', 'used_cars');
        }
    }
};
