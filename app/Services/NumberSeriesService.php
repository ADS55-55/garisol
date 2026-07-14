<?php

namespace App\Services;

use App\Models\NumberSeries;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class NumberSeriesService
{
    public function next(string $key): string
    {
        return DB::transaction(function () use ($key) {
            $series = NumberSeries::query()
                ->where('key', $key)
                ->lockForUpdate()
                ->first();

            if (! $series) {
                throw new RuntimeException("Number series [{$key}] is not configured.");
            }

            $number = (int) $series->next_number;
            $formatted = $series->prefix.str_pad((string) $number, (int) $series->pad_length, '0', STR_PAD_LEFT);

            $series->next_number = $number + 1;
            $series->save();

            return $formatted;
        });
    }
}
