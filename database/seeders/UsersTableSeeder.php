<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Role;

class UsersTableSeeder extends Seeder
{
    public function run(): void
    {
        // demo superadmin (all roles)
        $super = User::updateOrCreate(
            ['email' => 'super@demo.com'],
            [
                'name'     => 'Super Admin',
                'username' => 'super',
                'password' => Hash::make('password123'),   // ≥ 8 chars
            ]
        );
        $super->roles()->sync(Role::whereIn('role', ['superadmin'])->pluck('id'));         // attach ALL roles

        // demo admin (admin + basic)
        $admin = User::updateOrCreate(
            ['email' => 'admin@demo.com'],
            [
                'name'     => 'Site Admin',
                'username' => 'admin',
                'password' => Hash::make('password123'),
            ]
        );
        $admin->roles()->sync(Role::whereIn('role', ['admin'])->pluck('id'));

        // demo basic user
        $basic = User::updateOrCreate(
            ['email' => 'user@demo.com'],
            [
                'name'     => 'Regular User',
                'username' => 'basicuser',
                'password' => Hash::make('password123'),
            ]
        );
        $basic->roles()->sync(Role::where('role', 'basic')->pluck('id'));
    }
}
