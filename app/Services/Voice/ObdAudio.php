<?php

namespace App\Services\Voice;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Process;

class ObdAudio
{
    public function duration(UploadedFile $file): float
    {
        $duration = $this->probe($file->getRealPath());
        if ($duration === null) {
            throw ValidationException::withMessages(['audio' => 'Unable to verify this audio. Upload a valid MP3 or WAV recording.']);
        }
        $max = self::maxSeconds();
        if ($duration <= 0 || $duration > $max) {
            throw ValidationException::withMessages(['audio' => "Audio must be between 0 and $max seconds."]);
        }

        return $duration;
    }

    public static function maxSeconds(): int
    {
        return max(5, (int) config('obd.max_audio_seconds', 30));
    }

    /** Seconds of audio in the file, or null when it cannot be read. ffprobe first; a WAV header needs no tool. */
    public function probe(string $path): ?float
    {
        $process = new Process([(string) config('obd.ffprobe'), '-v', 'error', '-show_entries', 'format=duration',
            '-of', 'default=noprint_wrappers=1:nokey=1', $path]);
        $process->setTimeout(20);
        try {
            $process->mustRun();
            $duration = (float) trim($process->getOutput());
            if ($duration > 0) {
                return $duration;
            }
        } catch (\Throwable) {
            // ffprobe missing or the file is not a media file: fall through to the WAV reader.
        }

        return self::wavDuration($path);
    }

    /** Duration of a PCM WAV file from its header: data chunk size divided by the byte rate. */
    public static function wavDuration(string $path): ?float
    {
        $handle = @fopen($path, 'rb');
        if (! $handle) {
            return null;
        }
        try {
            $riff = fread($handle, 12);
            if (strlen($riff) < 12 || substr($riff, 0, 4) !== 'RIFF' || substr($riff, 8, 4) !== 'WAVE') {
                return null;
            }
            $byteRate = null;
            while (! feof($handle)) {
                $header = fread($handle, 8);
                if (strlen($header) < 8) {
                    break;
                }
                $id = substr($header, 0, 4);
                $size = unpack('V', substr($header, 4, 4))[1];
                if ($id === 'fmt ') {
                    $fmt = fread($handle, $size);
                    if (strlen($fmt) < 16) {
                        return null;
                    }
                    $byteRate = unpack('V', substr($fmt, 8, 4))[1];
                } elseif ($id === 'data') {
                    if (! $byteRate) {
                        return null;
                    }
                    if ($size === 0 || $size === 0xFFFFFFFF) {
                        // Streamed WAV without a final size: measure the rest of the file.
                        $start = ftell($handle);
                        fseek($handle, 0, SEEK_END);
                        $size = ftell($handle) - $start;
                    }

                    return $size > 0 ? round($size / $byteRate, 3) : null;
                } else {
                    fseek($handle, $size + ($size % 2), SEEK_CUR);
                }
            }

            return null;
        } finally {
            fclose($handle);
        }
    }

    /** Wraps raw 16-bit little-endian PCM samples in a WAV container. */
    public static function pcmToWav(string $pcm, int $sampleRate = 24000, int $channels = 1, int $bitsPerSample = 16): string
    {
        $byteRate = $sampleRate * $channels * $bitsPerSample / 8;
        $blockAlign = $channels * $bitsPerSample / 8;

        return 'RIFF'.pack('V', 36 + strlen($pcm)).'WAVEfmt '
            .pack('VvvVVvv', 16, 1, $channels, $sampleRate, (int) $byteRate, (int) $blockAlign, $bitsPerSample)
            .'data'.pack('V', strlen($pcm)).$pcm;
    }
}
