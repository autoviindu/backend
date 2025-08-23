<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Role;

class RoleSeeder extends Seeder
{
    public function run(): void
   {
       // Only create staff role in seeder since others are created in migration
       $roles = [
           [
               'role' => 'staff',
               'abilities' => ['view', 'dotm:manage'],  // staff can view and manage assigned DOTM requests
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
