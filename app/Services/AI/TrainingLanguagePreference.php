<?php

namespace App\Services\AI;

class TrainingLanguagePreference
{
    public static function detect(string $text): ?string
    {
        $text = mb_strtolower(trim($text));
        if (mb_strlen($text) > 140) {
            return null;
        }
        if (! preg_match('/(?:speak|talk|continue|switch|change|language|reply|ask|baat|bolo|boliye|karo|kijiye|chahiye|बात|बोल|भाषा|जवाब)/u', $text)) {
            return null;
        }
        // A preference-only utterance must not be mixed with factual business content.
        if (preg_match('/(?:customer|service|product|price|offer|staff|employee|हमारे|ग्राहक|कीमत|कर्मचारी)/u', $text)) {
            return null;
        }
        foreach (['Hinglish' => '/\bhinglish\b/u', 'Hindi' => '/\bhindi\b|हिंदी|हिन्दी/u', 'English' => '/\benglish\b|अंग्रेजी|अंग्रेज़ी/u'] as $name => $pattern) {
            if (preg_match($pattern, $text)) {
                return $name;
            }
        }

        return null;
    }
}
