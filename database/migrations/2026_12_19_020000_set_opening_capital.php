<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;

return new class extends Migration
{
    public function up(): void
    {
        Setting::query()->updateOrCreate(
            ['key' => 'opening_capital'],
            ['value' => ['amount' => 200000, 'from' => '2026-04-01']],
        );
        Cache::forget('garrisol.setting.opening_capital');
    }

    public function down(): void
    {
        Setting::query()->where('key', 'opening_capital')->delete();
        Cache::forget('garrisol.setting.opening_capital');
    }
};
