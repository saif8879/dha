<?php

namespace App\Services\Voice;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * AI voice: turns a call script into the recording the provider plays. OpenAI or Gemini text-to-speech,
 * whichever key the server has. The result is a WAV file on the public disk, measured before it is kept.
 */
class ObdSpeech
{
    public const LANGUAGES = [
        'en' => 'English', 'hi' => 'Hindi', 'hinglish' => 'Hinglish', 'gu' => 'Gujarati', 'mr' => 'Marathi',
        'ta' => 'Tamil', 'te' => 'Telugu', 'kn' => 'Kannada', 'bn' => 'Bengali', 'ml' => 'Malayalam', 'pa' => 'Punjabi',
    ];

    private const OPENAI_VOICES = [
        'alloy' => 'Alloy · balanced', 'ash' => 'Ash · confident', 'ballad' => 'Ballad · calm', 'coral' => 'Coral · warm',
        'echo' => 'Echo · clear', 'fable' => 'Fable · expressive', 'nova' => 'Nova · friendly', 'onyx' => 'Onyx · deep',
        'sage' => 'Sage · gentle', 'shimmer' => 'Shimmer · bright', 'verse' => 'Verse · lively',
    ];

    private const GEMINI_VOICES = [
        'Kore' => 'Kore · firm', 'Puck' => 'Puck · upbeat', 'Charon' => 'Charon · informative', 'Aoede' => 'Aoede · breezy',
        'Leda' => 'Leda · youthful', 'Orus' => 'Orus · firm', 'Zephyr' => 'Zephyr · bright', 'Fenrir' => 'Fenrir · excitable',
        'Callirrhoe' => 'Callirrhoe · easy-going', 'Despina' => 'Despina · smooth', 'Achird' => 'Achird · friendly', 'Sulafat' => 'Sulafat · warm',
    ];

    /** "openai", "gemini" or null when no text-to-speech key is configured. */
    public function provider(): ?string
    {
        $wanted = (string) config('obd.speech.provider', 'auto');
        $openai = filled(config('services.openai.api_key'));
        $gemini = filled(config('services.gemini.api_key'));

        return match ($wanted) {
            'openai' => $openai ? 'openai' : null,
            'gemini' => $gemini ? 'gemini' : null,
            default => $openai ? 'openai' : ($gemini ? 'gemini' : null),
        };
    }

    public function configured(): bool
    {
        return $this->provider() !== null;
    }

    /** @return list<array{id: string, label: string}> */
    public function voices(): array
    {
        $voices = match ($this->provider()) {
            'openai' => self::OPENAI_VOICES, 'gemini' => self::GEMINI_VOICES, default => [],
        };

        return collect($voices)->map(fn ($label, $id) => ['id' => $id, 'label' => $label])->values()->all();
    }

    public function defaultVoice(): ?string
    {
        return $this->voices()[0]['id'] ?? null;
    }

    public function model(): ?string
    {
        return match ($this->provider()) {
            'openai' => (string) config('obd.speech.openai_model'), 'gemini' => (string) config('obd.speech.gemini_model'), default => null,
        };
    }

    /**
     * Speaks the script and stores the recording for the business.
     *
     * @return array{path: string, duration: float, provider: string, model: string, voice: string}
     */
    public function record(int $businessId, string $text, ?string $voice, string $language): array
    {
        $provider = $this->provider() ?? throw new RuntimeException('AI voice is not configured on this server.');
        $voices = array_column($this->voices(), 'id');
        $voice = in_array($voice, $voices, true) ? $voice : $voices[0];
        $text = trim(preg_replace('/\s+/u', ' ', $text));
        if ($text === '') {
            throw ValidationException::withMessages(['script' => ['Write the script before generating the voice.']]);
        }
        $wav = $provider === 'openai' ? $this->openai($text, $voice, $language) : $this->gemini($text, $voice, $language);
        $temp = tempnam(sys_get_temp_dir(), 'obd');
        try {
            file_put_contents($temp, $wav);
            $duration = ObdAudio::wavDuration($temp);
        } finally {
            @unlink($temp);
        }
        if (! $duration || $duration <= 0) {
            throw new RuntimeException('The voice provider returned audio that could not be read.');
        }
        $max = ObdAudio::maxSeconds();
        if ($duration > $max) {
            $words = max(10, (int) floor(str_word_count($text) * $max / $duration) - 3);
            throw ValidationException::withMessages(['script' => [sprintf('This recording is %.1f seconds; the call may play at most %d seconds. Shorten the script to about %d words and try again.', $duration, $max, $words)]]);
        }
        $path = 'obd-audio/'.$businessId.'/ai-'.Str::lower((string) Str::ulid()).'.wav';
        if (! Storage::disk('public')->put($path, $wav)) {
            throw new RuntimeException('Unable to store the recording.');
        }

        return ['path' => $path, 'duration' => round($duration, 3), 'provider' => $provider, 'model' => (string) $this->model(), 'voice' => $voice];
    }

    private function openai(string $text, string $voice, string $language): string
    {
        $response = Http::baseUrl((string) config('services.openai.base_url'))->withToken((string) config('services.openai.api_key'))
            ->timeout((int) config('obd.speech.timeout', 90))->retry(1, 1000)->post('/audio/speech', [
                'model' => (string) config('obd.speech.openai_model'), 'input' => $text, 'voice' => $voice, 'response_format' => 'wav',
                'instructions' => 'This is an outbound phone message for customers of a small business in India. Speak '
                    .(self::LANGUAGES[$language] ?? 'the script\'s language').' naturally and clearly at a calm, friendly pace, as a real person would on a phone call. Pronounce names and numbers carefully.',
            ]);
        $response->throw();
        $body = $response->body();
        if (strlen($body) < 44 || ! str_starts_with($body, 'RIFF')) {
            throw new RuntimeException('OpenAI returned no WAV audio.');
        }

        return $body;
    }

    private function gemini(string $text, string $voice, string $language): string
    {
        $model = (string) config('obd.speech.gemini_model');
        $response = Http::baseUrl((string) config('services.gemini.base_url'))->withQueryParameters(['key' => config('services.gemini.api_key')])
            ->acceptJson()->timeout((int) config('obd.speech.timeout', 90))->retry(1, 1000)->post("/models/{$model}:generateContent", [
                'contents' => [['parts' => [['text' => 'Read this phone message for customers in '.(self::LANGUAGES[$language] ?? 'its own language')
                    .' naturally and clearly, at a calm friendly pace, like a real person on a call. Read only the message itself: '.$text]]]],
                'generationConfig' => ['responseModalities' => ['AUDIO'], 'speechConfig' => ['voiceConfig' => ['prebuiltVoiceConfig' => ['voiceName' => $voice]]]],
            ]);
        $response->throw();
        $part = collect(data_get($response->json(), 'candidates.0.content.parts', []))->first(fn ($part) => isset($part['inlineData']['data']));
        if (! $part) {
            throw new RuntimeException('Gemini returned no audio.');
        }
        $pcm = base64_decode((string) $part['inlineData']['data'], true);
        if ($pcm === false || $pcm === '') {
            throw new RuntimeException('Gemini returned unreadable audio.');
        }
        $mime = (string) ($part['inlineData']['mimeType'] ?? 'audio/L16;codec=pcm;rate=24000');
        if (str_starts_with($pcm, 'RIFF')) {
            return $pcm;
        }
        preg_match('/rate=(\d+)/', $mime, $rate);

        return ObdAudio::pcmToWav($pcm, (int) ($rate[1] ?? 24000));
    }
}
