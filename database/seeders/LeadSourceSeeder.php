<?php

namespace Database\Seeders;

use App\Models\LeadSource;
use Illuminate\Database\Seeder;

class LeadSourceSeeder extends Seeder
{
    public function run(): void
    {
        $sources = [
            ['name' => 'Cold visit', 'sort_order' => 10],
            ['name' => 'Referral', 'sort_order' => 20],
            ['name' => 'Ads', 'sort_order' => 30],
            ['name' => 'Existing mill contact', 'sort_order' => 40],
            ['name' => 'Trade show', 'sort_order' => 50],
            ['name' => 'Other', 'sort_order' => 100],
        ];

        foreach ($sources as $source) {
            LeadSource::query()->updateOrCreate(
                ['name' => $source['name']],
                ['sort_order' => $source['sort_order'], 'is_active' => true]
            );
        }
    }
}
