<?php

namespace App\Services\Reports;

use Illuminate\Support\Carbon;

class PeriodRange
{
    /**
     * @return array{0:string,1:string,2:string}
     */
    public static function resolve(string $preset, ?string $from = null, ?string $to = null): array
    {
        $today = now()->startOfDay();

        [$start, $end, $label] = match ($preset) {
            'today' => [$today->copy(), $today->copy(), 'Today'],
            'yesterday' => [$today->copy()->subDay(), $today->copy()->subDay(), 'Yesterday'],
            'this_week' => [$today->copy()->startOfWeek(), $today->copy()->endOfWeek(), 'This week'],
            'last_week' => [$today->copy()->subWeek()->startOfWeek(), $today->copy()->subWeek()->endOfWeek(), 'Last week'],
            'last_month' => [$today->copy()->subMonth()->startOfMonth(), $today->copy()->subMonth()->endOfMonth(), 'Last month'],
            'this_quarter' => [$today->copy()->firstOfQuarter(), $today->copy()->lastOfQuarter(), 'This quarter'],
            'this_fy' => self::fy($today),
            'custom' => [
                Carbon::parse($from ?: $today)->startOfDay(),
                Carbon::parse($to ?: $today)->startOfDay(),
                'Custom range',
            ],
            'mtd', 'this_month' => [$today->copy()->startOfMonth(), $today->copy(), 'This month'],
            'qtd' => [$today->copy()->firstOfQuarter(), $today->copy(), 'This quarter'],
            'fy' => self::fy($today, true),
            default => [$today->copy()->startOfMonth(), $today->copy(), 'This month'],
        };

        if ($end->lt($start)) {
            $end = $start->copy();
        }

        return [$start->toDateString(), $end->toDateString(), $label.' · '.$start->format('d M').' – '.$end->format('d M Y')];
    }

    /**
     * @return array{0:Carbon,1:Carbon,2:string}
     */
    private static function fy(Carbon $today, bool $toToday = false): array
    {
        $startYear = $today->month >= 4 ? $today->year : $today->year - 1;
        $start = Carbon::create($startYear, 4, 1)->startOfDay();
        $end = $toToday ? $today->copy() : Carbon::create($startYear + 1, 3, 31)->startOfDay();

        return [$start, $end, 'This FY'];
    }
}
