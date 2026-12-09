<?php

namespace App\Enums;

enum ScoringType: string
{
    case RATING_1_5 = 'rating_1_5';
    case MARKS_10 = 'marks_10';
    case PASS_FAIL = 'pass_fail';

    public function label(): string
    {
        return match ($this) {
            self::RATING_1_5 => 'Rating 1–5',
            self::MARKS_10 => 'Marks out of 10',
            self::PASS_FAIL => 'Pass / Fail',
        };
    }
}
