<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seeder aman dijalankan ulang; data yang sudah ada tidak ditimpa.
     */
    public function run(): void
    {
        $this->call([
            RbacSeeder::class,
            SystemSettingsSeeder::class,
            OwnerSeeder::class,
        ]);

        if (app()->isLocal()) {
            $this->call([DemoUserSeeder::class, DemoCatalogSeeder::class]);
        }
    }
}
