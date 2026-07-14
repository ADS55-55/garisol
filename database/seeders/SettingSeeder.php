<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        Setting::updateOrCreate(
            ['key' => 'company_profile'],
            [
                'value' => [
                    'name' => config('garrisol.company.name'),
                    'legal_name' => config('garrisol.company.legal_name'),
                    'state_code' => config('garrisol.company.state_code'),
                    'state_name' => config('garrisol.company.state_name'),
                    'gstin' => config('garrisol.company.gstin'),
                    'address' => config('garrisol.company.address'),
                ],
            ],
        );

        Setting::updateOrCreate(
            ['key' => 'approval_chain'],
            [
                'value' => [
                    'mode' => config('garrisol.approval.mode'),
                    'escalation_hours' => config('garrisol.approval.escalation_hours'),
                    'auto_approve_clean' => config('garrisol.approval.auto_approve_clean'),
                ],
            ],
        );
    }
}
