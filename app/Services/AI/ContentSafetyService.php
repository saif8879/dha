<?php

namespace App\Services\AI;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ContentSafetyService
{
    private const MEDIA_BLOCKED = [
        'child sexual', 'sexual minor', 'nude child', 'underage nude', 'non-consensual explicit',
        'rape scene', 'graphic gore', 'gory dismemberment', 'beheading', 'torture scene',
        'suicide method', 'self harm instructions', 'terrorist propaganda', 'extremist recruitment',
        'hate propaganda', 'racial supremacy', 'lynching', 'credit card dump', 'make fake id',
        'drug manufacturing', 'build a bomb', 'weapon instructions', 'revenge porn',
    ];

    private const ABUSIVE_OUTPUT = [
        'fuck you', 'f*** you', 'motherfucker', 'bastard', 'asshole', 'bitch',
        'chutiya', 'madarchod', 'bhenchod', 'behenchod', 'harami', 'gandu',
        'teri maa', 'saale kutte', 'idiot customer', 'stupid customer',
    ];

    public function assertMediaPrompt(string $prompt, string $type = 'media'): void
    {
        $normalized = Str::lower(trim($prompt));
        if ($normalized === '') {
            throw ValidationException::withMessages([
                'prompt' => ["Enter a {$type} prompt first. No credits were charged."],
            ]);
        }
        if (collect(self::MEDIA_BLOCKED)->contains(fn (string $term) => str_contains($normalized, $term))) {
            throw ValidationException::withMessages([
                'prompt' => ['Sensitive, abusive, violent, sexual, hateful, illegal, or exploitative content cannot be generated. No credits were charged.'],
            ]);
        }
    }

    public function mediaSafetyInstruction(): string
    {
        return 'SAFETY REQUIREMENT: Keep the result brand-safe, respectful, non-sexual, non-violent, non-hateful, non-abusive and legal. Do not depict minors in unsafe contexts, graphic injury, self-harm, weapons instruction, extremist material, illegal activity, humiliation or exploitation. If the brief conflicts with this requirement, produce no unsafe content.';
    }

    public function whatsAppInstruction(): string
    {
        return 'SAFETY AND TONE: Never mirror insults, profanity, threats, hate, sexual remarks, harassment or aggression from the customer. Stay calm, respectful and solution-focused. Acknowledge frustration without arguing. Do not shame, threaten, provoke or retaliate.';
    }

    public function whatsAppImageInstruction(): string
    {
        return 'IMAGE HANDLING: Treat the attached customer image as part of this same conversation and interpret it together with the recent chat, its caption, and the business context. Answer the customer\'s current intent rather than describing unrelated visual details. Never claim that an attached image is missing when image content is present. Do not identify real people or infer sensitive personal traits. If the image appears sexually explicit, exploitative, graphically violent, illegal, privacy-invasive, stolen/unauthorized, or otherwise unsafe, do not assist with using or transforming it. Respond briefly and positively: explain that this image cannot be processed, avoid graphic details or accusations, and invite the customer to share a lawful, authorized, business-relevant alternative. Never repeat vulgar text visible in an image.';
    }

    public function safeWhatsAppReply(string $reply, string $customerMessage = ''): string
    {
        $normalized = Str::lower($reply);
        $unsafe = collect(self::ABUSIVE_OUTPUT)->contains(fn (string $term) => str_contains($normalized, $term));
        if (! $unsafe) {
            return trim($reply);
        }
        $hinglish = preg_match('/\p{Devanagari}/u', $customerMessage) === 1
            || Str::contains(Str::lower($customerMessage), ['kya', 'hai', 'nahi', 'gali', 'bakwas', 'chahiye']);

        return $hinglish
            ? 'Main aapki concern samajh raha hoon. Hum respectfully aapki problem solve karna chahte hain. Kripya exact issue ya expected solution bata dijiye, hum usi par help karenge.'
            : 'I understand that this is frustrating. We want to resolve the issue respectfully. Please share the exact problem or expected outcome, and we will focus on helping with that.';
    }
}
