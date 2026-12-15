<?php

namespace App\Console\Commands;

use App\Services\AI\Video\VideoOutputVerifier;
use Illuminate\Console\Command;

/** Shows which programs check generated videos on this server. Run it as the user of the website and the queue worker. */
final class VideoCheckTools extends Command
{
    protected $signature = 'video:check-tools';

    protected $description = 'Show whether ffprobe and ffmpeg run for the video output check (without them the built-in MP4 reader is used)';

    public function handle(VideoOutputVerifier $verifier): int
    {
        VideoOutputVerifier::forgetTools();
        if (! config('services.video_post_processing.enabled', true)) {
            $this->line('VIDEO_POST_PROCESSING_ENABLED is false: ffprobe and ffmpeg are not used.');
        }
        foreach (['ffprobe', 'ffmpeg'] as $tool) {
            $path = $verifier->tool($tool);
            $this->line(str_pad($tool, 9).($path !== null ? 'OK   '.$path : 'not found: the built-in MP4 reader is used for MP4 and MOV files'));
        }
        $this->line('PATH  '.(getenv('PATH') ?: '(empty)'));
        $this->line('Run this as the user of the website and the queue worker, for example: sudo -u www-data php artisan video:check-tools');

        return self::SUCCESS;
    }
}
