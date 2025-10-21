<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
   public function run()
   {
       $this->call([
           RoleSeeder::class,
           BrandSeeder::class,
           UsersTableSeeder::class,
           NewCarsSeeder::class,
           BlogSeeder::class,
           ExpoCategorySeeder::class,
           UsedCarsSeeder::class, // Comprehensive used car seeder with all related models
       ]);
   }
}
