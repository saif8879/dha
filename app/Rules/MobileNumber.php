<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Mobile numbers have 10 digits in India, 9 digits in the UAE and 7 to 15 digits in other countries. */
class MobileNumber implements ValidationRule
{
    /** Exact number of digits (without the country code) for countries we know. Forms read this list too. */
    public const DIGITS = ['+91' => 10, '+971' => 9];

    /** $saved is the number the record already has. An old short number must not block other changes to that record. */
    public function __construct(private readonly ?string $countryCode, private readonly ?string $saved = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $number = (string) $value;
        if (($this->saved !== null && $number === $this->saved) || self::valid($this->countryCode, $number)) {
            return;
        }
        $digits = self::digits($this->countryCode);
        $fail($digits ? "Enter a {$digits}-digit mobile number." : 'Enter a mobile number with 7 to 15 digits.');
    }

    public static function valid(?string $countryCode, string $number): bool
    {
        $digits = self::digits($countryCode);

        return preg_match($digits ? '/^[0-9]{'.$digits.'}$/D' : '/^[0-9]{7,15}$/D', $number) === 1;
    }

    /** Short help text for the mobile box, for example "10-digit number". */
    public static function hint(?string $countryCode): string
    {
        $digits = self::digits($countryCode);

        return $digits ? "{$digits}-digit number" : 'Mobile number without the country code';
    }

    /** Exact digits for the country, or null when any 7 to 15 digits are fine. No country code means India. */
    private static function digits(?string $countryCode): ?int
    {
        $code = ltrim(trim((string) $countryCode), '+');

        return self::DIGITS['+'.($code === '' ? '91' : $code)] ?? null;
    }
}
