<?php

namespace Database\Seeders;

use App\Models\NumberSeries;
use Illuminate\Database\Seeder;

class NumberSeriesSeeder extends Seeder
{
    public function run(): void
    {
        $fy = config('garrisol.fy_label', '26-27');

        $series = [
            'SO' => "GAR/SO/{$fy}/",
            'INVOICE' => "GAR/INV/{$fy}/",
            'CASH_INVOICE' => "GAR/CINV/{$fy}/",
            'GRN' => "GAR/GRN/{$fy}/",
            'CN' => "GAR/CN/{$fy}/",
            'DN' => "GAR/DN/{$fy}/",
            'CUSTOMER' => "GAR/CUST/{$fy}/",
            'RECEIPT' => "GAR/RCP/{$fy}/",
            'DISPATCH' => "GAR/DSP/{$fy}/",
        ];

        foreach ($series as $key => $prefix) {
            NumberSeries::updateOrCreate(
                ['key' => $key],
                [
                    'prefix' => $prefix,
                    'fy_label' => $fy,
                    'next_number' => 1,
                    'pad_length' => 4,
                ],
            );
        }
    }
}
