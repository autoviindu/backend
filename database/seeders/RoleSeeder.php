<?php

namespace Database\Seeders;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            'admin' => ['*'],
            'moderator'  => ['update', 'view'],
            'basic'      => ['view'],
        ];

        foreach ($data as $role => $abilities) {
            Role::updateOrCreate(
                ['role' => $role],                  
                ['abilities' => $abilities]         
            );
        }
    }
}
