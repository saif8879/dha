<?php

namespace App\Jobs;

use App\Models\GeneratedAsset;
use App\Models\YouTubeConnection;
use App\Models\YouTubePost;
use App\Services\Auth\RbacService;
use App\Services\YouTube\YouTubePublisher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PublishYouTubeVideo implements ShouldQueue
{
    use Queueable;

    /**
     * Uploads have their own queue. A worker for "youtube" (or the scheduler's short worker, see
     * routes/console.php) runs them; before this they waited on "default", which a server may not run.
     */
    public const QUEUE = 'youtube';

    /** Statuses that still need this job. Anything else (failed, cancelled, uploaded) is left alone. */
    public const PENDING = ['queued', 'uploading'];

    public int $tries = 3;

    /** A 200 MB video in 8 MB pieces can take longer than five minutes on a slow link. */
    public int $timeout = 900;

    public function backoff(): array
    {
        return [30, 120];
    }

    public function __construct(public int $postId)
    {
        $this->onQueue(self::QUEUE);
    }

    public function handle(YouTubePublisher $publisher): void
    {
        // Longer than the job timeout, so a second copy of this job never uploads the same video at the same time.
        $lock = Cache::lock('youtube-post-'.$this->postId, $this->timeout + 60);
        if (! $lock->get()) {
            // Another copy is uploading it. Releasing would use up this copy's tries and then mark a
            // working upload as failed; youtube:recover-uploads sends it again if that copy stops.
            return;
        }
        try {
            $post = YouTubePost::find($this->postId);
            if (! $post || $post->youtube_video_id || ! in_array($post->status, self::PENDING, true)) {
                return;
            }
            $connection = YouTubeConnection::whereKey($post->connection_id)->where('business_id', $post->business_id)->where('user_id', $post->user_id)->where('channel_id', $post->channel_id)->where('status', 'connected')->first();
            $member = DB::table('business_user')->where('business_id', $post->business_id)->where('user_id', $post->user_id)->where('employment_status', 'active')->first();
            if (! $connection || ! $member) {
                $post->update(['status' => 'failed', 'error_message' => 'Channel connection or business membership is no longer active.']);

                return;
            }
            $role = DB::table('roles')->where('id', $member->role_id)->first();
            $owner = $role && $role->is_system && in_array($role->code, ['business_owner', 'business_admin', 'owner', 'admin'], true);
            $rbac = app(RbacService::class);
            if (! $owner && ! $rbac->allows($rbac->effectivePermissions($post->user_id, $post->business_id, $member->role_id), 'videos.create')) {
                $post->update(['status' => 'failed', 'error_message' => 'Publishing permission was removed.']);

                return;
            }
            $asset = GeneratedAsset::find($post->asset_id);
            if (! $owner && (! $asset?->contentProject?->branch_id || ! DB::table('branch_user')->where('user_id', $post->user_id)->where('branch_id', $asset->contentProject->branch_id)->exists())) {
                $post->update(['status' => 'failed', 'error_message' => 'Video branch access was removed.']);

                return;
            }
            $post->update(['status' => 'uploading', 'error_message' => null]);
            $publisher->upload($post, $connection);
        } finally {
            $lock->release();
        }
    }

    public function failed(?\Throwable $error): void
    {
        YouTubePost::whereKey($this->postId)->whereNull('youtube_video_id')->update(['status' => 'failed', 'error_message' => 'YouTube upload could not finish. Reconnect if required, then retry this upload.']);
    }
}
