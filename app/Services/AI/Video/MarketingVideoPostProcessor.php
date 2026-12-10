<?php

namespace App\Services\AI\Video;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

final class MarketingVideoPostProcessor
{
    public function process(string $videoBytes, int $businessId, bool $includeAudio): array
    {
        $ffmpeg = (string) config('services.video_post_processing.ffmpeg_binary', 'ffmpeg');
        $ffprobe = (string) config('services.video_post_processing.ffprobe_binary', 'ffprobe');
        if (! config('services.video_post_processing.enabled', true) || ! $this->available($ffmpeg)) {
            return ['bytes' => $videoBytes, 'branding_applied' => false, 'fallback_audio_applied' => false];
        }

        $input = tempnam(sys_get_temp_dir(), 'dhanode-video-in-').'.mp4';
        $output = tempnam(sys_get_temp_dir(), 'dhanode-video-out-').'.mp4';
        file_put_contents($input, $videoBytes);

        try {
            $info = $this->probe($ffprobe, $input);
            $logo = $this->logoPath($businessId);
            $hasAudio = $this->hasAudio($ffprobe, $input);
            if (! $logo && ($hasAudio || ! $includeAudio)) {
                return ['bytes' => $videoBytes, 'branding_applied' => false, 'fallback_audio_applied' => false];
            }

            $duration = max(1.0, (float) ($info['duration'] ?? 8));
            $width = max(320, (int) ($info['width'] ?? 1280));
            $endStart = max(0.0, $duration - min(2.0, max(1.0, $duration * 0.2)));
            $args = [$ffmpeg, '-hide_banner', '-loglevel', 'error', '-y', '-i', $input];
            $logoInput = null;
            if ($logo) {
                $logoInput = 1;
                array_push($args, '-i', $logo);
            }
            $musicInput = null;
            if ($includeAudio && ! $hasAudio) {
                $musicInput = $logo ? 2 : 1;
                $music = 'aevalsrc=0.018*(sin(2*PI*220*t)+sin(2*PI*277.18*t)+sin(2*PI*329.63*t))*(0.72+0.28*sin(2*PI*0.5*t)):s=48000:d='.number_format($duration, 3, '.', '');
                array_push($args, '-f', 'lavfi', '-i', $music);
            }

            if ($logoInput !== null) {
                $smallWidth = max(72, (int) round($width * 0.13));
                $endWidth = max(180, (int) round($width * 0.30));
                $filter = "[{$logoInput}:v]format=rgba,split=2[lsrc][esrc];"
                    ."[lsrc]scale={$smallWidth}:-1[lcorner];"
                    .'[0:v][lcorner]overlay=W-w-W*0.03:H-h-H*0.04:format=auto[branded];'
                    ."[esrc]scale={$endWidth}:-1[lend];"
                    ."[branded]drawbox=x=0:y=0:w=iw:h=ih:color=black@0.48:t=fill:enable='gte(t,{$endStart})'[shade];"
                    ."[shade][lend]overlay=(W-w)/2:(H-h)/2:enable='gte(t,{$endStart})'[vout]";
                array_push($args, '-filter_complex', $filter, '-map', '[vout]');
            } else {
                array_push($args, '-map', '0:v:0');
            }

            if ($hasAudio) {
                array_push($args, '-map', '0:a:0');
            } elseif ($musicInput !== null) {
                $fadeOut = max(0.0, $duration - 1.0);
                array_push($args, '-map', "{$musicInput}:a:0", '-af', "afade=t=in:st=0:d=0.6,afade=t=out:st={$fadeOut}:d=1.0");
            }

            if ($logoInput !== null) {
                array_push($args, '-c:v', 'libx264', '-preset', 'veryfast', '-crf', '20', '-pix_fmt', 'yuv420p');
            } else {
                array_push($args, '-c:v', 'copy');
            }
            if ($hasAudio || $musicInput !== null) {
                array_push($args, '-c:a', 'aac', '-b:a', '160k');
            }
            array_push($args, '-movflags', '+faststart', '-shortest', $output);

            $process = new Process($args);
            $process->setTimeout((float) config('services.video_post_processing.timeout', 180));
            $process->mustRun();
            $processed = file_get_contents($output);
            if (! is_string($processed) || $processed === '') {
                throw new \RuntimeException('FFmpeg produced an empty marketing video.');
            }

            return [
                'bytes' => $processed,
                'branding_applied' => $logo !== null,
                'fallback_audio_applied' => $musicInput !== null,
            ];
        } catch (\Throwable $error) {
            Log::warning('Marketing video post-processing failed; preserving provider output.', [
                'business_id' => $businessId,
                'error' => $error->getMessage(),
            ]);

            return ['bytes' => $videoBytes, 'branding_applied' => false, 'fallback_audio_applied' => false];
        } finally {
            @unlink($input);
            @unlink($output);
        }
    }

    private function available(string $binary): bool
    {
        $process = new Process([$binary, '-version']);
        $process->setTimeout(5);
        $process->run();

        return $process->isSuccessful();
    }

    private function probe(string $ffprobe, string $path): array
    {
        $process = new Process([$ffprobe, '-v', 'error', '-select_streams', 'v:0', '-show_entries', 'stream=width,height:format=duration', '-of', 'json', $path]);
        $process->setTimeout(15);
        $process->mustRun();
        $data = json_decode($process->getOutput(), true) ?: [];

        return [
            'width' => data_get($data, 'streams.0.width'),
            'height' => data_get($data, 'streams.0.height'),
            'duration' => data_get($data, 'format.duration'),
        ];
    }

    private function hasAudio(string $ffprobe, string $path): bool
    {
        $process = new Process([$ffprobe, '-v', 'error', '-select_streams', 'a:0', '-show_entries', 'stream=index', '-of', 'csv=p=0', $path]);
        $process->setTimeout(15);
        $process->run();

        return $process->isSuccessful() && trim($process->getOutput()) !== '';
    }

    private function logoPath(int $businessId): ?string
    {
        $path = DB::table('businesses')->where('id', $businessId)->value('logo_path')
            ?: DB::table('brand_kits')->where('business_id', $businessId)->orderByDesc('is_default')->value('logo_path');
        if (! is_string($path) || $path === '' || str_starts_with($path, 'http')) {
            return null;
        }
        $path = ltrim(preg_replace('#^/?storage/#', '', $path), '/');

        return Storage::disk('public')->exists($path) ? Storage::disk('public')->path($path) : null;
    }
}
