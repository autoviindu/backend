<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('roles')
            ->where('role', 'admin')
            ->update([
                'abilities' => json_encode(value: [
                    'create', 'update', 'delete', 'view',
                    'view_premium_features', 'create_premium_features', 
                    'update_premium_features', 'delete_premium_features'
                ])
            ]);
    }

    public function down(): void
    {
        DB::table('roles')
            ->where('role', 'admin')
            ->update([
                'abilities' => json_encode(['create', 'update', 'delete', 'view'])
            ]);
    }
};