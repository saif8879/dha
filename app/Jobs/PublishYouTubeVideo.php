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

    public int $tries = 3;

    public int $timeout = 300;

    public function backoff(): array
    {
        return [30, 120];
    }

    public function __construct(public int $postId) {}

    public function handle(YouTubePublisher $publisher): void
    {
        $lock = Cache::lock('youtube-post-'.$this->postId, 360);
        if (! $lock->get()) {
            $this->release(30);

            return;
        }
        try {
            $post = YouTubePost::find($this->postId);
            if (! $post || $post->youtube_video_id || $post->status === 'cancelled') {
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
