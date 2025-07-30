<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Role;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'role' => 'superadmin',
                'abilities' => ['*'],            // full access
            ],
            [
                'role' => 'admin',
                'abilities' => ['create', 'update', 'delete', 'view'],
            ],
            [
                'role' => 'moderator',
                'abilities' => ['create', 'view'],
            ],
            [
                'role' => 'basic',
                'abilities' => [], // <--- NO 'view' ability for basic users!
            ],
        ];

        foreach ($roles as $data) {
            Role::updateOrCreate(
                ['role' => $data['role']],
                ['abilities' => $data['abilities']]
            );
        }
    }
}
