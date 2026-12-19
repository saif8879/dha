<?php

namespace App\Services\Voice;

/**
 * What a finished call meant. The provider reports a status, the answer time, the billed seconds and the
 * key the person pressed; the campaign says what each key means. Together they give one outcome per call.
 */
final class ObdOutcomes
{
    public const OUTCOMES = ['interested', 'callback', 'opt_out', 'answered', 'not_answered', 'failed'];

    /** Outcomes a keypress may be mapped to. "answered" is a neutral acknowledgement (for example "press 1 to confirm"). */
    public const KEY_OUTCOMES = ['interested', 'callback', 'opt_out', 'answered'];

    public const DEFAULT_KEY_ACTIONS = [
        ['key' => '1', 'label' => 'Interested', 'outcome' => 'interested'],
        ['key' => '2', 'label' => 'Call me back', 'outcome' => 'callback'],
        ['key' => '9', 'label' => 'Do not call again', 'outcome' => 'opt_out'],
    ];

    public const LABELS = [
        'interested' => 'Interested', 'callback' => 'Wants a call back', 'opt_out' => 'Asked not to be called',
        'answered' => 'Answered', 'not_answered' => 'Not answered', 'failed' => 'Failed',
    ];

    /** @return list<array{key: string, label: string, outcome: string}> */
    public static function sanitizeKeyActions(?array $actions): array
    {
        $clean = [];
        foreach ((array) $actions as $action) {
            if (! is_array($action)) {
                continue;
            }
            $key = trim((string) ($action['key'] ?? ''));
            $outcome = (string) ($action['outcome'] ?? 'answered');
            if (! preg_match('/^[0-9*#]$/', $key) || isset($clean[$key]) || ! in_array($outcome, self::KEY_OUTCOMES, true)) {
                continue;
            }
            $label = mb_substr(trim((string) ($action['label'] ?? '')), 0, 40) ?: self::LABELS[$outcome];
            $clean[$key] = ['key' => $key, 'label' => $label, 'outcome' => $outcome];
            if (count($clean) === 12) {
                break;
            }
        }

        return array_values($clean);
    }

    public static function label(?string $outcome): string
    {
        return self::LABELS[$outcome] ?? 'Awaiting report';
    }

    public static function isAnswered(?string $customerStatus, int $billSec, ?string $answerTime): bool
    {
        if ($billSec > 0 || filled($answerTime)) {
            return true;
        }
        $status = self::normalizeStatus($customerStatus);

        return $status !== '' && str_contains($status, 'answer') && ! preg_match('/\b(no|not|un)/', $status);
    }

    /** The outcome of one reported call, given the campaign's keypress meanings. */
    public static function resolve(?string $customerStatus, ?string $userInput, int $billSec, ?string $answerTime, array $keyActions): string
    {
        $answered = self::isAnswered($customerStatus, $billSec, $answerTime);
        $key = trim((string) $userInput);
        if ($key !== '') {
            foreach ($keyActions as $action) {
                if ((string) ($action['key'] ?? '') === $key) {
                    return $action['outcome'];
                }
            }

            return 'answered';
        }
        if ($answered) {
            return 'answered';
        }
        $status = self::normalizeStatus($customerStatus);
        if (preg_match('/fail|invalid|reject|error|congest|dnd|blacklist|barred|not exist|does not exist/', $status)) {
            return 'failed';
        }

        return 'not_answered';
    }

    private static function normalizeStatus(?string $status): string
    {
        return trim(preg_replace('/[\s_-]+/', ' ', mb_strtolower((string) $status)));
    }
}
