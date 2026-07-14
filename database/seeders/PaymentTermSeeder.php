<?php

namespace Database\Seeders;

use App\Models\PaymentTerm;
use Illuminate\Database\Seeder;

class PaymentTermSeeder extends Seeder
{
    public function run(): void
    {
        $terms = [
            ['label' => '100% Advance', 'credit_days' => 0, 'advance_pct' => 100, 'description' => 'Full payment before dispatch'],
            ['label' => '30 Days', 'credit_days' => 30, 'advance_pct' => 0, 'description' => 'Net 30 days from invoice'],
            ['label' => '45 Days', 'credit_days' => 45, 'advance_pct' => 0, 'description' => 'Net 45 days from invoice'],
            ['label' => '60 Days', 'credit_days' => 60, 'advance_pct' => 0, 'description' => 'Net 60 days from invoice'],
            ['label' => '90 Days', 'credit_days' => 90, 'advance_pct' => 0, 'description' => 'Net 90 days from invoice'],
            ['label' => '50% Advance / Balance on Delivery', 'credit_days' => 0, 'advance_pct' => 50, 'description' => '50% advance, balance against delivery'],
            ['label' => '70% Advance / Balance 15 Days', 'credit_days' => 15, 'advance_pct' => 70, 'description' => '70% advance, balance in 15 days'],
            ['label' => 'LC', 'credit_days' => 0, 'advance_pct' => 0, 'description' => 'Letter of Credit'],
            ['label' => 'PDC', 'credit_days' => 0, 'advance_pct' => 0, 'description' => 'Post-dated cheque'],
        ];

        foreach ($terms as $term) {
            PaymentTerm::updateOrCreate(['label' => $term['label']], $term);
        }
    }
}
