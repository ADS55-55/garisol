<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            AdminSeeder::class,
            NumberSeriesSeeder::class,
            PaymentTermSeeder::class,
            WarehouseSeeder::class,
            UnitOfMeasureSeeder::class,
            SettingSeeder::class,
            LeadSourceSeeder::class,
            ControlWorkspaceSeeder::class,
            DemoSeeder::class,
        ]);
    }
}
