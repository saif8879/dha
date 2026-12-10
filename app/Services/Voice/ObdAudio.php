<?php

namespace App\Services\Voice;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Process;

class ObdAudio
{
    public function duration(UploadedFile $file): float
    {
        $process = new Process([(string) config('obd.ffprobe'), '-v', 'error', '-show_entries', 'format=duration',
            '-of', 'default=noprint_wrappers=1:nokey=1', $file->getRealPath()]);
        $process->setTimeout(20);
        try {
            $process->mustRun();
        } catch (\Throwable) {
            throw ValidationException::withMessages(['audio' => 'Unable to verify this audio. Upload a valid MP3 or WAV recording.']);
        }
        $duration = (float) trim($process->getOutput());
        if ($duration <= 0 || $duration > 30) {
            throw ValidationException::withMessages(['audio' => 'Audio must be between 0 and 30 seconds.']);
        }

        return $duration;
    }
}
