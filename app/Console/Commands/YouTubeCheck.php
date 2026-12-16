<?php

namespace App\Console\Commands;

use App\Jobs\PublishYouTubeVideo;
use App\Models\YouTubePost;
use App\Services\Platform\SchedulerHeartbeat;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

/** Shows why YouTube uploads would wait. Never calls Google and never prints tokens or secrets. */
final class YouTubeCheck extends Command
{
    protected $signature = 'youtube:check';

    protected $description = 'Check that this server can run YouTube uploads, without calling YouTube';

    public function handle(): int
    {
        $driver = (string) config('queue.connections.'.config('queue.default').'.driver');
        $checks = [
            'YouTube client ID and secret are set' => filled(config('youtube.client_id')) && filled(config('youtube.client_secret')),
            'Queue driver is database or redis ('.$driver.')' => in_array($driver, ['database', 'redis'], true),
            'Laravel scheduler (cron) ran in the last 5 minutes' => SchedulerHeartbeat::running(),
        ];
        foreach ($checks as $label => $ok) {
            $this->line(($ok ? 'OK   ' : 'FAIL ').$label);
        }

        $size = fn (string $queue) => rescue(fn () => Queue::size($queue), null, false);
        $show = fn ($count) => $count === null ? 'unknown' : $count.' job(s)';
        $this->line('Queue "'.PublishYouTubeVideo::QUEUE.'"          '.$show($size(PublishYouTubeVideo::QUEUE)).' waiting');
        $this->line('Queue "default"          '.$show($size('default')).' waiting (uploads queued before this fix may sit here)');
        $this->line('Uploads queued           '.YouTubePost::where('status', 'queued')->whereNull('youtube_video_id')->count()
            .' (waiting over '.YouTubeRecoverUploads::QUEUED_MINUTES.' min: '
            .YouTubePost::where('status', 'queued')->whereNull('youtube_video_id')->where('created_at', '<', now()->subMinutes(YouTubeRecoverUploads::QUEUED_MINUTES))->count().')');
        $this->line('Uploads uploading        '.YouTubePost::where('status', 'uploading')->whereNull('youtube_video_id')->count());
        $failed = rescue(fn () => DB::table((string) config('queue.failed.table', 'failed_jobs'))->where('payload', 'like', '%PublishYouTubeVideo%')->count(), null, false);
        $this->line('Failed upload jobs       '.($failed ?? 'unknown').' (see: php artisan queue:failed)');
        $last = YouTubePost::whereIn('status', ['failed'])->whereNotNull('error_message')->latest('updated_at')->value('error_message');
        if ($last) {
            $this->line('Last upload error        '.$last);
        }
        $this->line('Scheduler last ran       '.(SchedulerHeartbeat::lastRun()?->diffForHumans() ?? 'never'));

        if (! SchedulerHeartbeat::running()) {
            $this->line('Nothing starts the YouTube worker without the scheduler. Add this line to the crontab of the user that runs the website:');
            $this->line('  * * * * * cd '.base_path().' && '.PHP_BINARY.' artisan schedule:run >> /dev/null 2>&1');
        }
        $this->line('A dedicated worker uploads at once instead of within a minute: php artisan queue:work --queue='.PublishYouTubeVideo::QUEUE.' --timeout=900');
        $this->line('Send waiting uploads again now: php artisan youtube:recover-uploads');

        return in_array(false, $checks, true) ? self::FAILURE : self::SUCCESS;
    }
}
