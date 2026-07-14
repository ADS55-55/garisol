<?php

namespace Database\Seeders;

use App\Models\UnitOfMeasure;
use Illuminate\Database\Seeder;

class UnitOfMeasureSeeder extends Seeder
{
    public function run(): void
    {
        $units = [
            ['code' => 'KG', 'name' => 'Kilogram', 'base_factor' => 1],
            ['code' => 'G', 'name' => 'Gram', 'base_factor' => 0.001],
            ['code' => 'LTR', 'name' => 'Litre', 'base_factor' => 1],
            ['code' => 'ML', 'name' => 'Millilitre', 'base_factor' => 0.001],
            ['code' => 'PCS', 'name' => 'Pieces', 'base_factor' => 1],
            ['code' => 'DRUM', 'name' => 'Drum', 'base_factor' => 1],
        ];

        foreach ($units as $unit) {
            UnitOfMeasure::query()->updateOrCreate(
                ['code' => $unit['code']],
                [...$unit, 'is_active' => true]
            );
        }
    }
}
