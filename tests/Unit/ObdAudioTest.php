<?php

namespace Tests\Unit;

use App\Services\Voice\ObdAudio;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ObdAudioTest extends TestCase
{
    private function wav(int $seconds): UploadedFile
    {
        $data = str_repeat(chr(128), 8000 * $seconds);
        $wav = 'RIFF'.pack('V', 36 + strlen($data)).'WAVEfmt '.pack('VvvVVvv', 16, 1, 1, 8000, 8000, 1, 8)
            .'data'.pack('V', strlen($data)).$data;

        return UploadedFile::fake()->createWithContent('recording.wav', $wav);
    }

    public function test_real_audio_probe_accepts_a_thirty_second_recording(): void
    {
        $this->assertEqualsWithDelta(30, (new ObdAudio)->duration($this->wav(30)), .01);
    }

    public function test_real_audio_probe_rejects_a_recording_over_thirty_seconds(): void
    {
        $this->expectException(ValidationException::class);
        (new ObdAudio)->duration($this->wav(31));
    }

    public function test_the_limit_follows_the_configured_maximum(): void
    {
        config(['obd.max_audio_seconds' => 45]);
        $this->assertSame(45, ObdAudio::maxSeconds());
        $this->assertEqualsWithDelta(40, (new ObdAudio)->duration($this->wav(40)), .01);
    }

    public function test_wav_header_reader_handles_pcm_wrapped_by_the_speech_service(): void
    {
        $pcm = str_repeat("\0", 24000 * 2 * 7); // 7 seconds of 16-bit mono at 24 kHz, as Gemini returns it
        $wav = ObdAudio::pcmToWav($pcm, 24000, 1, 16);
        $this->assertStringStartsWith('RIFF', $wav);
        $this->assertSame(44 + strlen($pcm), strlen($wav));
        $path = tempnam(sys_get_temp_dir(), 'wav');
        file_put_contents($path, $wav);
        try {
            $this->assertEqualsWithDelta(7.0, ObdAudio::wavDuration($path), .001);
            file_put_contents($path, 'not a wav file at all');
            $this->assertNull(ObdAudio::wavDuration($path));
        } finally {
            @unlink($path);
        }
    }
}
