<?php

namespace App\Support;

/** Writes numbers with Indian digit groups: 1248000 becomes 12,48,000. */
class IndianNumber
{
    public static function format(int|float $value): string
    {
        $digits = (string) abs((int) round($value));
        $tail = substr($digits, -3);
        $head = substr($digits, 0, -3);

        return ($value < 0 ? '-' : '').($head === '' ? '' : preg_replace('/\B(?=(\d{2})+$)/', ',', $head).',').$tail;
    }
}
