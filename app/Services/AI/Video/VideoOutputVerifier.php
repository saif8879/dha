<?php

namespace App\Services\AI\Video;

use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * Validate real media, never label requested settings as measured output.
 * Audio OFF only removes the audio track; the video stream is copied unchanged.
 */
class VideoOutputVerifier
{
    public function assertAvailable(bool $includeAudio): void
    {
        $this->run([$this->binary('ffprobe'), '-version']);
        if (! $includeAudio) {
            $this->run([$this->binary('ffmpeg'), '-version']);
        }
    }

    public function verify(string $bytes, int $duration, string $ratio, bool $includeAudio, ?string $resolution = null): array
    {
        $input = tempnam(sys_get_temp_dir(), 'dhanode-check-');
        $output = tempnam(sys_get_temp_dir(), 'dhanode-silent-');
        if ($input === false || $output === false) {
            throw new RuntimeException('Video verification storage is unavailable.');
        }
        try {
            if (file_put_contents($input, $bytes) === false) {
                throw new RuntimeException('Video could not be prepared for verification.');
            }
            $info = $this->probe($input);
            $actual = (float) ($info['format']['duration'] ?? 0);
            $video = collect($info['streams'] ?? [])->firstWhere('codec_type', 'video');
            $width = (int) ($video['width'] ?? 0);
            $height = (int) ($video['height'] ?? 0);
            if ($width < 1 || $height < 1 || $actual <= 0) {
                throw new RuntimeException('Provider returned an invalid video file.');
            }
            if ($duration !== -1 && abs($actual - $duration) > 0.15) {
                throw new RuntimeException("Provider returned {$actual}s instead of the requested {$duration}s. No credits were charged.");
            }
            if ($duration === -1 && ($actual < 3.85 || $actual > 30.15)) {
                throw new RuntimeException('Provider returned a video outside the Auto duration range (4–30s).');
            }
            $quality = ['360p' => 360, '480p' => 480, '720p' => 720, '768p' => 768, '1080p' => 1080, '4k' => 2160][$resolution ?? ''] ?? null;
            if ($quality && min($width, $height) < $quality * 0.98) {
                throw new RuntimeException("Provider output {$width}x{$height} is below requested {$resolution} quality. No credits were charged.");
            }
            if ($ratio !== 'adaptive' && preg_match('/^(\d+):(\d+)$/', $ratio, $matches)) {
                $expected = (int) $matches[1] / (int) $matches[2];
                if (abs(($width / $height) - $expected) / $expected > 0.02) {
                    throw new RuntimeException("Provider returned {$width}x{$height} instead of {$ratio}. No credits were charged.");
                }
            }
            $muted = false;
            if (! $includeAudio && collect($info['streams'] ?? [])->contains('codec_type', 'audio')) {
                $this->run([$this->binary('ffmpeg'), '-hide_banner', '-loglevel', 'error',
                    '-y', '-i', $input, '-map', '0:v:0', '-c:v', 'copy', '-an',
                    '-movflags', '+faststart', '-f', 'mp4', $output]);
                if (collect($this->probe($output)['streams'] ?? [])->contains('codec_type', 'audio')) {
                    throw new RuntimeException('The silent video could not be verified.');
                }
                $bytes = file_get_contents($output);
                if (! is_string($bytes) || $bytes === '') {
                    throw new RuntimeException('The silent video could not be saved.');
                }
                $muted = true;
            }

            return ['bytes' => $bytes, 'duration_seconds' => $actual, 'width' => $width,
                'height' => $height, 'audio_removed' => $muted];
        } finally {
            @unlink($input);
            @unlink($output);
        }
    }

    private function probe(string $path): array
    {
        return json_decode($this->run([$this->binary('ffprobe'), '-v', 'error',
            '-show_streams', '-show_format', '-of', 'json', $path]), true, 512, JSON_THROW_ON_ERROR);
    }

    private function binary(string $name): string
    {
        return (string) config('services.video_post_processing.'.$name.'_binary', $name);
    }

    private function run(array $arguments): string
    {
        $process = new Process($arguments);
        $process->setTimeout(120);
        try {
            $process->mustRun();
        } catch (\Throwable $error) {
            throw new RuntimeException('Video output verification is unavailable. Please contact support.', 0, $error);
        }

        return $process->getOutput();
    }
}
