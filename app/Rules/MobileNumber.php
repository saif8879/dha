<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Mobile numbers of leads and customers have 10 digits in India and 7 to 15 digits in other countries. */
class MobileNumber implements ValidationRule
{
    /** $saved is the number the record already has. An old short number must not block other changes to that record. */
    public function __construct(private readonly ?string $countryCode, private readonly ?string $saved = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $number = (string) $value;
        if ($this->saved !== null && $number === $this->saved) {
            return;
        }
        if (in_array(trim((string) $this->countryCode), ['', '+91', '91'], true)) {
            if (! preg_match('/^[0-9]{10}$/', $number)) {
                $fail('Enter a 10-digit mobile number.');
            }
        } elseif (! preg_match('/^[0-9]{7,15}$/', $number)) {
            $fail('Enter a mobile number with 7 to 15 digits.');
        }
    }
}
