<?php

namespace App\Services\WhatsApp;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Acceptable Use Policy: every marketing message must be easy to stop, and every opt-out is honoured at once.
 * A customer who replies STOP (or UNSUBSCRIBE) is added to the business's opt-out list; START adds them back.
 * Bulk WhatsApp campaigns skip numbers on the list, and numbers a team member marked "opted out" on the customer.
 */
final class WhatsAppOptOuts
{
    /** Whole-message replies that mean "stop messaging me". Any case, with or without punctuation. */
    public const STOP_WORDS = ['stop', 'stop all', 'unsubscribe', 'opt out', 'optout', 'opt-out'];

    /** Whole-message replies that mean "you may message me again". */
    public const START_WORDS = ['start', 'subscribe', 'opt in', 'optin', 'opt-in'];

    /** Shown to the business when it tries to message a number on the list. */
    public const BLOCKED_MESSAGE = 'This customer asked to stop getting WhatsApp messages from you, so the message was not sent. They can reply START to get messages again.';

    /** Full international digits, for example 919876543210. A 10-digit number gets the default country code. */
    public static function normalize(?string $phone, string $countryCode = '+91'): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone) ?: '';
        if (strlen($digits) === 10) {
            $digits = (preg_replace('/\D+/', '', $countryCode) ?: '91').$digits;
        }

        return strlen($digits) >= 8 && strlen($digits) <= 15 ? $digits : '';
    }

    /** "stop", "start" or null for any other message. */
    public static function keyword(?string $text): ?string
    {
        $word = Str::of((string) $text)->lower()->replaceMatches('/[^\pL\pN\s-]+/u', '')->squish()->value();

        return match (true) {
            in_array($word, self::STOP_WORDS, true) => 'stop',
            in_array($word, self::START_WORDS, true) => 'start',
            default => null,
        };
    }

    /**
     * Acts on an incoming message. Returns "stop" or "start" when the message changed the person's choice,
     * so the caller does not send an AI reply to it.
     */
    public function handleIncoming(int $businessId, ?string $phone, ?string $text): ?string
    {
        $keyword = self::keyword($text);
        $number = self::normalize($phone);
        if (! $keyword || $number === '') {
            return null;
        }
        $keyword === 'stop' ? $this->optOut($businessId, $number, 'reply', Str::limit(trim((string) $text), 40, '')) : $this->optIn($businessId, $number);

        return $keyword;
    }

    public function optOut(int $businessId, string $phone, string $source, ?string $keyword = null): void
    {
        $number = self::normalize($phone);
        if ($number === '') {
            return;
        }
        DB::table('whatsapp_opt_outs')->updateOrInsert(['business_id' => $businessId, 'phone' => $number],
            ['source' => $source, 'keyword' => $keyword, 'opted_out_at' => now(), 'updated_at' => now(), 'created_at' => now()]);
        $this->customers($businessId, $number)->update(['whatsapp_opt_in' => false, 'whatsapp_opt_out_at' => now(), 'updated_at' => now()]);
    }

    public function optIn(int $businessId, string $phone): void
    {
        $number = self::normalize($phone);
        DB::table('whatsapp_opt_outs')->where('business_id', $businessId)->where('phone', $number)->delete();
        $this->customers($businessId, $number)->update(['whatsapp_opt_in' => true, 'whatsapp_opt_in_at' => now(), 'whatsapp_opt_out_at' => null, 'updated_at' => now()]);
    }

    /** Whether this business must not send campaign messages to the number. */
    public function isOptedOut(int $businessId, ?string $phone): bool
    {
        $number = self::normalize($phone);
        if ($number === '') {
            return false;
        }

        return DB::table('whatsapp_opt_outs')->where('business_id', $businessId)->where('phone', $number)->exists()
            || $this->customers($businessId, $number)->whereNotNull('whatsapp_opt_out_at')->exists();
    }

    /** The business's customers with this number, saved with or without the country code. */
    private function customers(int $businessId, string $number)
    {
        return DB::table('customers')->where('business_id', $businessId)->whereNull('deleted_at')
            ->whereIn('mobile', array_unique([$number, substr($number, -10)]));
    }
}
