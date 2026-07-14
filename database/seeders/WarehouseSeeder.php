<?php

namespace Database\Seeders;

use App\Enums\HazardClass;
use App\Models\StorageLocation;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class WarehouseSeeder extends Seeder
{
    public function run(): void
    {
        $warehouse = Warehouse::updateOrCreate(
            ['name' => 'Garrisol Main Warehouse'],
            ['address' => 'SIDCO Industrial Estate, Coimbatore, Tamil Nadu 641021'],
        );

        $locations = [
            ['zone' => 'GENERAL-A', 'bin_code' => 'GEN-A-01', 'hazard_class' => HazardClass::NONE],
            ['zone' => 'GENERAL-B', 'bin_code' => 'GEN-B-01', 'hazard_class' => HazardClass::NONE],
            ['zone' => 'FLAMMABLE', 'bin_code' => 'FLM-01', 'hazard_class' => HazardClass::FLAMMABLE],
            ['zone' => 'CORROSIVE', 'bin_code' => 'COR-01', 'hazard_class' => HazardClass::CORROSIVE],
            ['zone' => 'OXIDIZER', 'bin_code' => 'OXI-01', 'hazard_class' => HazardClass::OXIDIZER],
            ['zone' => 'TOXIC', 'bin_code' => 'TOX-01', 'hazard_class' => HazardClass::TOXIC],
        ];

        foreach ($locations as $location) {
            StorageLocation::updateOrCreate(
                [
                    'warehouse_id' => $warehouse->id,
                    'bin_code' => $location['bin_code'],
                ],
                [
                    'zone' => $location['zone'],
                    'hazard_class' => $location['hazard_class'],
                ],
            );
        }
    }
}
