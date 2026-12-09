<?php

namespace App\Services;

use App\Models\Holiday;
use Illuminate\Support\Carbon;

class HrCalendarService
{
    /**
     * Calendar days minus Sundays and HR holidays.
     */
    public function workingDays(Carbon $from, Carbon $to): int
    {
        $from = $from->copy()->startOfDay();
        $to = $to->copy()->startOfDay();
        if ($to->lt($from)) {
            return 0;
        }

        $holidays = Holiday::query()
            ->whereBetween('holiday_date', [$from->toDateString(), $to->toDateString()])
            ->pluck('holiday_date')
            ->map(fn ($date) => $date->toDateString())
            ->all();

        $count = 0;
        for ($cursor = $from->copy(); $cursor->lte($to); $cursor->addDay()) {
            if ($cursor->isSunday() || in_array($cursor->toDateString(), $holidays, true)) {
                continue;
            }
            $count++;
        }

        return $count;
    }
}
