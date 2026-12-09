<?php

if (! function_exists('format_inr')) {
    function format_inr(int|float|string|null $amount, bool $withSymbol = true): string
    {
        $value = (float) ($amount ?? 0);
        $negative = $value < 0;
        $value = abs($value);

        $formatted = number_format($value, 2, '.', '');
        [$rupees, $paise] = array_pad(explode('.', $formatted, 2), 2, '00');

        $lastThree = substr($rupees, -3);
        $rest = substr($rupees, 0, -3);

        if ($rest !== '' && $rest !== false) {
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
            $rupees = $rest.','.$lastThree;
        } else {
            $rupees = $lastThree;
        }

        $result = $rupees.'.'.$paise;

        if ($withSymbol) {
            $result = '₹'.$result;
        }

        return $negative ? '-'.$result : $result;
    }
}

if (! function_exists('format_inr_short')) {
    function format_inr_short(int|float|string|null $amount): string
    {
        $value = (float) ($amount ?? 0);
        $negative = $value < 0;
        $value = abs($value);

        if ($value >= 10000000) {
            $short = rtrim(rtrim(number_format($value / 10000000, 2, '.', ''), '0'), '.').'Cr';
        } elseif ($value >= 100000) {
            $short = rtrim(rtrim(number_format($value / 100000, 1, '.', ''), '0'), '.').'L';
        } else {
            return format_inr($negative ? -$value : $value);
        }

        return ($negative ? '-₹' : '₹').$short;
    }
}

if (! function_exists('amount_in_words')) {
    function amount_in_words(int|float|string|null $amount): string
    {
        $value = round((float) ($amount ?? 0), 2);
        $negative = $value < 0;
        $value = abs($value);

        $rupees = (int) floor($value);
        $paise = (int) round(($value - $rupees) * 100);

        $words = indian_number_to_words($rupees).' Rupees';

        if ($paise > 0) {
            $words .= ' and '.indian_number_to_words($paise).' Paise';
        }

        $words .= ' Only';

        return $negative ? 'Minus '.$words : $words;
    }
}

if (! function_exists('indian_number_to_words')) {
    function indian_number_to_words(int $number): string
    {
        if ($number === 0) {
            return 'Zero';
        }

        $ones = [
            '', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine',
            'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen',
            'Seventeen', 'Eighteen', 'Nineteen',
        ];

        $tens = [
            '', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety',
        ];

        $convertHundreds = static function (int $num) use ($ones, $tens): string {
            $result = '';

            if ($num > 99) {
                $result .= $ones[(int) floor($num / 100)].' Hundred';
                $num %= 100;
                if ($num > 0) {
                    $result .= ' ';
                }
            }

            if ($num > 19) {
                $result .= $tens[(int) floor($num / 10)];
                $num %= 10;
                if ($num > 0) {
                    $result .= ' '.$ones[$num];
                }
            } elseif ($num > 0) {
                $result .= $ones[$num];
            }

            return $result;
        };

        $parts = [];

        $crore = (int) floor($number / 10000000);
        $number %= 10000000;
        if ($crore > 0) {
            $parts[] = $convertHundreds($crore).' Crore';
        }

        $lakh = (int) floor($number / 100000);
        $number %= 100000;
        if ($lakh > 0) {
            $parts[] = $convertHundreds($lakh).' Lakh';
        }

        $thousand = (int) floor($number / 1000);
        $number %= 1000;
        if ($thousand > 0) {
            $parts[] = $convertHundreds($thousand).' Thousand';
        }

        if ($number > 0) {
            $parts[] = $convertHundreds($number);
        }

        return implode(' ', array_filter($parts));
    }
}

if (! function_exists('gated_route')) {
    function gated_route(?string $permission, string $name, array $parameters = []): ?string
    {
        $user = auth()->user();
        if (! $user) {
            return null;
        }
        if ($permission) {
            $allowed = false;
            foreach (explode('|', $permission) as $one) {
                if ($user->can(trim($one))) {
                    $allowed = true;
                    break;
                }
            }
            if (! $allowed) {
                return null;
            }
        }

        return route($name, $parameters);
    }
}
