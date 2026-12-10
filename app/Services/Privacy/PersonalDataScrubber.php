<?php

namespace App\Services\Privacy;

/**
 * Removes personal details from records that must be kept (payments, invoices, audit logs).
 *
 * Two rules, applied to JSON columns:
 *  1. A key whose name says it holds personal data (name, email, phone, address, buyer, ip ...)
 *     is removed together with everything under it.
 *  2. Any remaining text that contains one of the known details of the erased account
 *     (its email, mobile number, name ...) is replaced with "[erased]".
 * Amounts, ids, dates and statuses are left alone.
 */
final class PersonalDataScrubber
{
    public const ERASED = '[erased]';

    /** Words that mark a key as personal, matched against the words of the key name. */
    private const PERSONAL_KEY_WORDS = [
        'name', 'firstname', 'lastname', 'fullname', 'username', 'nickname',
        'email', 'emails', 'mail', 'mobile', 'phone', 'phones', 'tel', 'telephone', 'whatsapp',
        'contact', 'contacts', 'address', 'addr', 'street', 'pincode', 'postcode', 'postal', 'zip',
        'buyer', 'payer', 'payee', 'vpa', 'upi', 'ip', 'agent', 'dob', 'birthdate', 'birthday',
        'anniversary', 'gender', 'avatar', 'pan', 'aadhaar', 'aadhar', 'latitude', 'longitude',
    ];

    /** @var list<string> lower-case details of the erased account, longest first */
    private array $identifiers;

    /** @param array<int, string|null> $identifiers known details of the erased account */
    public function __construct(array $identifiers = [])
    {
        $clean = [];
        foreach ($identifiers as $identifier) {
            $identifier = mb_strtolower(trim((string) $identifier));
            // Very short values (a 2-letter name) would match far too much ordinary text.
            if (mb_strlen($identifier) >= 4) {
                $clean[$identifier] = true;
            }
        }
        $this->identifiers = array_keys($clean);
        usort($this->identifiers, fn (string $a, string $b) => mb_strlen($b) <=> mb_strlen($a));
    }

    /** Scrub a JSON column value. Returns the value unchanged when there is nothing to remove. */
    public function scrubJson(?string $json): ?string
    {
        if ($json === null || $json === '') {
            return $json;
        }
        $decoded = json_decode($json, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            // Not valid JSON: treat it as plain text so a stray email cannot survive in it.
            return $this->redactText($json);
        }
        if (is_string($decoded)) {
            return json_encode($this->redactText($decoded), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }
        if (! is_array($decoded)) {
            return $json;
        }
        $scrubbed = $this->scrubArray($decoded);
        if ($scrubbed === $decoded) {
            return $json;
        }
        // An emptied object must stay an object ("{}"), not turn into a list ("[]").
        $wasObject = $decoded !== [] && ! array_is_list($decoded);

        return json_encode($scrubbed === [] && $wasObject ? new \stdClass : $scrubbed, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    public function scrubArray(array $data): array
    {
        $isList = array_is_list($data);
        $result = [];
        foreach ($data as $key => $value) {
            if (! $isList && is_string($key) && $this->isPersonalKey($key)) {
                continue;
            }
            if (is_array($value)) {
                $value = $this->scrubArray($value);
            } elseif (is_string($value)) {
                $value = $this->redactText($value);
            }
            $result[$key] = $value;
        }

        return $result;
    }

    /** Replace a text value that contains a known detail of the erased account. */
    public function redactText(?string $text): ?string
    {
        if ($text === null || $text === '' || $this->identifiers === []) {
            return $text;
        }
        $haystack = mb_strtolower($text);
        foreach ($this->identifiers as $identifier) {
            if (str_contains($haystack, $identifier)) {
                return self::ERASED;
            }
        }

        return $text;
    }

    public function isPersonalKey(string $key): bool
    {
        // "buyerName", "buyer_name" and "buyer-name" all become the words "buyer" and "name".
        $spaced = preg_replace('/(?<=[a-z0-9])(?=[A-Z])/', ' ', $key) ?? $key;
        $words = preg_split('/[^a-z0-9]+/', strtolower($spaced), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_intersect($words, self::PERSONAL_KEY_WORDS) !== [];
    }
}
