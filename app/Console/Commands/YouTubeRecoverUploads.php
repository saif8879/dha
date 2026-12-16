<?php

namespace App\Console\Commands;

use App\Jobs\PublishYouTubeVideo;
use App\Models\YouTubePost;
use Illuminate\Console\Command;

/**
 * Sends uploads that are still waiting back to the "youtube" queue. This also moves uploads
 * queued before the "youtube" queue existed, which may wait on "default" forever.
 * Safe to repeat: the job skips a post another copy is uploading, and resumes an upload
 * YouTube already started instead of creating a second video.
 */
final class YouTubeRecoverUploads extends Command
{
    /** A queued upload no worker started within this time is sent again. */
    public const QUEUED_MINUTES = 10;

    /** Longer than the job timeout (15 minutes), so a running upload is never sent twice. */
    public const UPLOADING_MINUTES = 30;

    protected $signature = 'youtube:recover-uploads';

    protected $description = 'Send YouTube uploads that are still waiting back to the "youtube" queue';

    public function handle(): int
    {
        $sent = 0;
        YouTubePost::query()
            ->whereNull('youtube_video_id')
            ->where(fn ($query) => $query
                ->where(fn ($queued) => $queued->where('status', 'queued')->where('updated_at', '<', now()->subMinutes(self::QUEUED_MINUTES)))
                ->orWhere(fn ($uploading) => $uploading->where('status', 'uploading')->where('updated_at', '<', now()->subMinutes(self::UPLOADING_MINUTES))))
            ->orderBy('id')
            ->limit(50)
            ->get()
            ->each(function (YouTubePost $post) use (&$sent): void {
                // Moves updated_at, so the same upload is sent again only after another wait.
                $post->touch();
                PublishYouTubeVideo::dispatch($post->id);
                $sent++;
            });
        $this->line($sent ? "Sent {$sent} waiting YouTube upload(s) to the \"".PublishYouTubeVideo::QUEUE.'" queue.' : 'No YouTube upload is waiting.');

        return self::SUCCESS;
    }
}
