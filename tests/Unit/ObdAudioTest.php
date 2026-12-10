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
}
