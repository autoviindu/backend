<?php

namespace Database\Seeders\DOTM;

use Illuminate\Database\Seeder;

class DotmMainSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->call([
            DotmServiceCategorySeeder::class,
            DotmServiceSeeder::class,
            DotmSystemSettingsSeeder::class,
        ]);
    }
}