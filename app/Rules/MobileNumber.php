<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Mobile numbers have 10 digits in India and 7 to 15 digits in other countries. */
class MobileNumber implements ValidationRule
{
    /** $saved is the number the record already has. An old short number must not block other changes to that record. */
    public function __construct(private readonly ?string $countryCode, private readonly ?string $saved = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $number = (string) $value;
        if (($this->saved !== null && $number === $this->saved) || self::valid($this->countryCode, $number)) {
            return;
        }
        $fail(self::india($this->countryCode) ? 'Enter a 10-digit mobile number.' : 'Enter a mobile number with 7 to 15 digits.');
    }

    public static function valid(?string $countryCode, string $number): bool
    {
        return preg_match(self::india($countryCode) ? '/^[0-9]{10}$/D' : '/^[0-9]{7,15}$/D', $number) === 1;
    }

    private static function india(?string $countryCode): bool
    {
        return in_array(trim((string) $countryCode), ['', '+91', '91'], true);
    }
}
