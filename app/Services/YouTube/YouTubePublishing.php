<?php

namespace App\Services\YouTube;

use App\Jobs\PublishYouTubeVideo;
use App\Models\GeneratedAsset;
use App\Models\YouTubeConnection;
use App\Models\YouTubePost;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class YouTubePublishing
{
    public function configured(): bool
    {
        return filled(config('youtube.client_id')) && filled(config('youtube.client_secret'));
    }

    public function authorizationUrl(int $businessId, int $userId, ?array $web = null): string
    {
        abort_unless($this->configured(), 422, 'YouTube connection is not configured by the administrator.');
        $state = Str::random(64);
        Cache::put('youtube-oauth-'.hash('sha256', $state), [
            'business_id' => $businessId, 'user_id' => $userId, 'web' => $web,
        ], now()->addMinutes(10));

        return 'https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id' => config('youtube.client_id'), 'redirect_uri' => config('youtube.redirect_uri'),
            'response_type' => 'code', 'access_type' => 'offline', 'prompt' => 'consent', 'state' => $state,
            'scope' => 'https://www.googleapis.com/auth/youtube.upload https://www.googleapis.com/auth/youtube.readonly',
        ]);
    }

    public function disconnect(int $businessId, int $userId): void
    {
        $connection = YouTubeConnection::where('business_id', $businessId)->where('user_id', $userId)->firstOrFail();
        $token = $connection->refresh_token;
        $connection->update(['status' => 'disconnected', 'access_token' => '', 'refresh_token' => '']);
        YouTubePost::where('connection_id', $connection->id)->where('status', 'queued')->update(['status' => 'cancelled']);
        try {
            Http::asForm()->timeout(10)->post('https://oauth2.googleapis.com/revoke', ['token' => $token]);
        } catch (\Throwable) {
            // Local access is already removed, even when Google cannot be reached.
        }
    }

    public function videos(int $businessId, int $userId, array $permissions, ?int $branchId): Builder
    {
        $videos = GeneratedAsset::where('business_id', $businessId)->where('asset_type', 'video')->where('status', 'ready');
        if ($branchId || ! in_array('*', $permissions, true)) {
            $videos->whereHas('contentProject', function ($project) use ($businessId, $branchId, $userId, $permissions) {
                $project->where('business_id', $businessId);
                if ($branchId) {
                    $project->where('branch_id', $branchId);
                }
                if (! in_array('*', $permissions, true)) {
                    $project->whereIn('branch_id', DB::table('branch_user')->select('branch_id')->where('user_id', $userId));
                }
            });
        }

        return $videos;
    }

    public function rules(): array
    {
        return [
            'asset_id' => 'required|string|max:26',
            'title' => 'required|string|max:100|not_regex:/[<>]/',
            'description' => 'nullable|string|max:5000|not_regex:/[<>]/',
            'privacy_status' => 'required|in:private,unlisted,public',
            'made_for_kids' => 'required|boolean',
            'publish_at' => 'nullable|date|after:'.now()->addMinutes(10)->toIso8601String(),
            'idempotency_key' => 'required|string|max:100',
        ];
    }

    public function queue(int $businessId, int $userId, array $permissions, ?int $branchId, array $data): YouTubePost
    {
        $identity = ['business_id' => $businessId, 'user_id' => $userId];
        $key = $identity + ['idempotency_key' => $data['idempotency_key']];
        if ($existing = YouTubePost::where($key)->first()) {
            return $existing;
        }

        $connection = YouTubeConnection::where($identity)->where('status', 'connected')
            ->when(isset($data['channel_id']), fn ($query) => $query->where('channel_id', $data['channel_id']))
            ->firstOrFail();
        $asset = $this->videos($businessId, $userId, $permissions, $branchId)
            ->where('public_id', $data['asset_id'])->firstOrFail();
        $post = YouTubePost::firstOrCreate($key, [
            'public_id' => (string) Str::ulid(), 'connection_id' => $connection->id,
            'channel_id' => $connection->channel_id, 'asset_id' => $asset->id,
            'title' => $data['title'], 'description' => $data['description'] ?? '',
            'privacy_status' => $data['privacy_status'], 'made_for_kids' => $data['made_for_kids'],
            'publish_at' => ! empty($data['publish_at']) ? Carbon::parse($data['publish_at'])->setTimezone(config('app.timezone')) : null,
        ]);
        if ($post->wasRecentlyCreated) {
            PublishYouTubeVideo::dispatch($post->id)->afterCommit();
        }

        return $post;
    }

    /** Try a failed upload again. A video YouTube already has is never uploaded twice. */
    public function retry(YouTubePost $post): bool
    {
        if ($post->status !== 'failed' || $post->youtube_video_id) {
            return false;
        }
        $post->update(['status' => 'queued', 'error_message' => null]);
        PublishYouTubeVideo::dispatch($post->id)->afterCommit();

        return true;
    }
}
