<?php

namespace App\Support;

/**
 * SECURITY (second pass): cells that start with = + - @ are run as formulas when a CSV is opened in Excel or
 * Google Sheets. Names, addresses and error texts in our exports come from outside people (leads, WhatsApp
 * contacts, providers), so such cells get a leading apostrophe and are shown as plain text instead.
 * Plain numbers and phone numbers (for example +91 98765 43210 or -12.5) are left as they are.
 */
class CsvSafe
{
    public static function cell(mixed $value): mixed
    {
        if (! is_string($value) || $value === '') {
            return $value;
        }
        $first = $value[0];
        if (in_array($first, ['=', '@', "\t", "\r", "\n"], true)) {
            return "'".$value;
        }
        if (($first === '+' || $first === '-') && ! preg_match('/^[+-][0-9][0-9 .,()\-]*$/', $value)) {
            return "'".$value;
        }

        return $value;
    }

    public static function row(array $cells): array
    {
        return array_map([self::class, 'cell'], $cells);
    }
}
