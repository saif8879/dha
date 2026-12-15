<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** A public LinkedIn profile or company page link typed in by a person. Dhanode never opens or reads it. */
class LinkedInProfileUrl implements ValidationRule
{
    private const PATTERN = '#^https://([a-z]{2,3}\.)?(www\.)?linkedin\.com/(in|company|pub|school)/[A-Za-z0-9\-_%.~]{2,100}/?$#i';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }
        if (! is_string($value) || mb_strlen($value) > 300 || ! preg_match(self::PATTERN, self::normalize($value) ?? '')) {
            $fail('Enter a LinkedIn profile or company page link, for example https://www.linkedin.com/in/your-name.');
        }
    }

    /** One spelling per profile, so the same person is found as a duplicate whatever form of the link was typed. */
    public static function normalize(?string $url): ?string
    {
        $url = trim((string) $url);
        if ($url === '') {
            return null;
        }
        if (! preg_match('#^https?://#i', $url)) {
            $url = 'https://'.$url;
        }
        $parts = parse_url($url);
        if (! $parts || empty($parts['host']) || empty($parts['path'])) {
            return $url;
        }
        $host = strtolower($parts['host']);
        if (preg_match('/^([a-z]{2,3}\.)?(www\.)?linkedin\.com$/', $host)) {
            $host = 'www.linkedin.com';
        }

        return 'https://'.$host.rtrim($parts['path'], '/');
    }
}
