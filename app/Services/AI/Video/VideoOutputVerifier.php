<?php

namespace App\Services\AI\Video;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Validate real media, never label requested settings as measured output.
 * Audio OFF only removes the audio track; the video stream is copied unchanged.
 *
 * ffprobe and ffmpeg are used when they run on this server. They are looked up on the PATH and in the
 * usual install folders, because PHP-FPM, cron and queue workers often get a shorter PATH than a login
 * shell. Without them, the built-in MP4 reader (Mp4Inspector) measures the file instead, so a missing
 * program never stops video generation.
 */
class VideoOutputVerifier
{
    /** Folders where ffmpeg is often installed but missing from the PATH of PHP-FPM, cron or queue workers. */
    public const TOOL_FOLDERS = ['/usr/local/bin', '/usr/bin', '/bin', '/opt/homebrew/bin', '/opt/local/bin', '/snap/bin', '/opt/ffmpeg/bin'];

    /** @var array<string, string|null> Looked up once per process. */
    private static array $tools = [];

    /** Never stops a generation: the built-in MP4 reader stands in for missing programs. Logs once when they are missing. */
    public function assertAvailable(bool $includeAudio): void
    {
        $this->tool('ffprobe');
        if (! $includeAudio) {
            $this->tool('ffmpeg');
        }
    }

    public function verify(string $bytes, int $duration, string $ratio, bool $includeAudio, ?string $resolution = null): array
    {
        $input = $this->tempFile('dhanode-check-', $bytes);
        $output = null;
        try {
            $info = $this->probe($input, $bytes);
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
                $output = $this->tempFile('dhanode-silent-', '');
                $silent = $this->withoutAudio($input, $output, $bytes);
                if ($output !== null && file_put_contents($output, $silent) === false) {
                    $output = null;
                }
                if (collect($this->probe($output, $silent)['streams'] ?? [])->contains('codec_type', 'audio')) {
                    throw new RuntimeException('The silent video could not be verified.');
                }
                $bytes = $silent;
                $muted = true;
            }

            return ['bytes' => $bytes, 'duration_seconds' => $actual, 'width' => $width,
                'height' => $height, 'audio_removed' => $muted];
        } finally {
            foreach ([$input, $output] as $path) {
                if ($path !== null) {
                    @unlink($path);
                }
            }
        }
    }

    /**
     * The path of a working ffmpeg or ffprobe, or null when none runs here (or VIDEO_POST_PROCESSING_ENABLED is false).
     * FFMPEG_BINARY / FFPROBE_BINARY are tried first, then the PATH and TOOL_FOLDERS.
     */
    public function tool(string $name): ?string
    {
        if (! config('services.video_post_processing.enabled', true)) {
            return null;
        }
        $configured = trim((string) config('services.video_post_processing.'.$name.'_binary', $name)) ?: $name;
        $key = $name.'|'.$configured;
        if (array_key_exists($key, self::$tools)) {
            return self::$tools[$key];
        }
        $finder = new ExecutableFinder;
        $candidates = [$configured];
        foreach (array_unique([basename($configured), $name]) as $program) {
            $candidates[] = rescue(fn () => $finder->find($program, null, self::TOOL_FOLDERS), null, false);
        }
        foreach (array_unique(array_filter($candidates)) as $candidate) {
            if ($this->runs($candidate)) {
                return self::$tools[$key] = $candidate;
            }
        }
        Log::warning("Video check: {$name} cannot run on this server, so the built-in MP4 reader is used. Install ffmpeg or set ".strtoupper($name).'_BINARY to its full path.', ['configured' => $configured]);

        return self::$tools[$key] = null;
    }

    /** Forget the programs found, for example after installing ffmpeg in a long-running worker or in tests. */
    public static function forgetTools(): void
    {
        self::$tools = [];
    }

    /** ffprobe's measurement when it works, otherwise the built-in MP4 reader's. */
    private function probe(?string $path, string $bytes): array
    {
        $ffprobe = $path === null ? null : $this->tool('ffprobe');
        if ($ffprobe !== null) {
            try {
                return json_decode($this->run([$ffprobe, '-v', 'error', '-show_streams', '-show_format', '-of', 'json', $path]), true, 512, JSON_THROW_ON_ERROR);
            } catch (Throwable $error) {
                Log::warning('Video check: ffprobe could not read the video, trying the built-in MP4 reader.', ['error' => Str::limit($error->getMessage(), 300)]);
            }
        }

        return Mp4Inspector::probe($bytes)
            ?? throw new RuntimeException('The provider returned a video that could not be checked (damaged or not an MP4 file). No credits were charged.');
    }

    /** The video without its sound: ffmpeg copies the video stream when it runs, otherwise the MP4 reader drops the audio track. */
    private function withoutAudio(?string $input, ?string $output, string $bytes): string
    {
        $ffmpeg = $input === null || $output === null ? null : $this->tool('ffmpeg');
        if ($ffmpeg !== null) {
            try {
                $this->run([$ffmpeg, '-hide_banner', '-loglevel', 'error',
                    '-y', '-i', $input, '-map', '0:v:0', '-c:v', 'copy', '-an',
                    '-movflags', '+faststart', '-f', 'mp4', $output]);
                $silent = file_get_contents($output);
                if (is_string($silent) && $silent !== '') {
                    return $silent;
                }
            } catch (Throwable $error) {
                Log::warning('Video check: ffmpeg could not remove the sound, trying the built-in MP4 reader.', ['error' => Str::limit($error->getMessage(), 300)]);
            }
        }

        return Mp4Inspector::withoutAudio($bytes)
            ?? throw new RuntimeException('The sound could not be removed from this video. No credits were charged.');
    }

    private function runs(string $binary): bool
    {
        try {
            $process = new Process([$binary, '-version']);
            $process->setTimeout(10);
            $process->run();

            return $process->isSuccessful();
        } catch (Throwable) {
            return false;
        }
    }

    private function run(array $arguments): string
    {
        $process = new Process($arguments);
        $process->setTimeout((float) config('services.video_post_processing.timeout', 180));
        $process->mustRun();

        return $process->getOutput();
    }

    /** A temporary file with the given bytes, or null when the server cannot write one (the MP4 reader needs none). */
    private function tempFile(string $prefix, string $bytes): ?string
    {
        $path = @tempnam(sys_get_temp_dir(), $prefix);
        if ($path === false) {
            return null;
        }
        if (file_put_contents($path, $bytes) === false) {
            @unlink($path);

            return null;
        }

        return $path;
    }
}
