<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Jobs\PublishYouTubeVideo;
use App\Models\GeneratedAsset;
use App\Models\YouTubeConnection;
use App\Models\YouTubePost;
use App\Services\Auth\RbacService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class YouTubeController extends Controller
{
    private function business(Request $r): int
    {
        abort_unless(app(RbacService::class)->allows($r->attributes->get('business_permissions', []), 'videos.create'), 403, 'Your role cannot publish videos.');

        return $r->attributes->get('business')->id;
    }

    public function overview(Request $r)
    {
        $bid = $this->business($r);

        return ApiResponse::success(['configured' => filled(config('youtube.client_id')) && filled(config('youtube.client_secret')),
            'connection' => YouTubeConnection::where('business_id', $bid)->where('user_id', $r->user()->id)->first(),
            'posts' => YouTubePost::where('business_id', $bid)->where('user_id', $r->user()->id)->latest()->limit(50)->get()]);
    }

    public function connect(Request $r)
    {
        $bid = $this->business($r);
        abort_unless(filled(config('youtube.client_id')) && filled(config('youtube.client_secret')), 422, 'YouTube connection is not configured by the administrator.');
        $state = Str::random(64);
        Cache::put('youtube-oauth-'.hash('sha256', $state), ['business_id' => $bid, 'user_id' => $r->user()->id], now()->addMinutes(10));

        return ApiResponse::success(['url' => 'https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id' => config('youtube.client_id'), 'redirect_uri' => config('youtube.redirect_uri'), 'response_type' => 'code',
            'scope' => 'https://www.googleapis.com/auth/youtube.upload https://www.googleapis.com/auth/youtube.readonly',
            'access_type' => 'offline', 'prompt' => 'consent', 'state' => $state,
        ])]);
    }

    public function callback(Request $r)
    {
        $r->validate(['state' => 'required|string|size:64', 'code' => 'nullable|string|max:4000']);
        $key = 'youtube-oauth-'.hash('sha256', $r->state);
        $identity = Cache::lock($key.'-lock', 10)->block(3, fn () => Cache::pull($key));
        abort_unless($identity, 410, 'Connection request expired. Return to the app and connect again.');
        if ($r->filled('error') || ! $r->filled('code')) {
            return response('YouTube connection cancelled. Return to Dhanode.', 200)->header('Content-Type', 'text/plain');
        }
        abort_unless(DB::table('business_user')->where($identity)->where('employment_status', 'active')->exists(), 403);
        try {
            $token = Http::asForm()->timeout(20)->post('https://oauth2.googleapis.com/token', ['code' => $r->code, 'client_id' => config('youtube.client_id'), 'client_secret' => config('youtube.client_secret'), 'redirect_uri' => config('youtube.redirect_uri'), 'grant_type' => 'authorization_code'])->throw()->json();
            if (! in_array('https://www.googleapis.com/auth/youtube.upload', explode(' ', $token['scope'] ?? ''), true)) {
                return response('Upload permission was not granted. Reconnect and allow video uploads.', 422)->header('Content-Type', 'text/plain');
            }
            $channels = Http::withToken($token['access_token'])->timeout(20)->get('https://www.googleapis.com/youtube/v3/channels', ['part' => 'snippet', 'mine' => 'true'])->throw()->json('items', []);
            if (count($channels) !== 1 || empty($token['refresh_token'])) {
                return response('No unique YouTube channel/offline permission found. Create or select your channel, then reconnect from Dhanode.', 422)->header('Content-Type', 'text/plain');
            }
            YouTubeConnection::updateOrCreate($identity, ['channel_id' => $channels[0]['id'], 'channel_title' => $channels[0]['snippet']['title'], 'access_token' => $token['access_token'], 'refresh_token' => $token['refresh_token'], 'expires_at' => now()->addSeconds($token['expires_in'] ?? 3600), 'status' => 'connected']);

            return response('YouTube connected. Return to Dhanode and tap Refresh connection.', 200)->header('Content-Type', 'text/plain');
        } catch (\Throwable $e) {
            return response('YouTube connection failed. Return to Dhanode and try connecting again.', 502)->header('Content-Type', 'text/plain');
        }
    }

    public function disconnect(Request $r)
    {
        $bid = $this->business($r);
        $c = YouTubeConnection::where('business_id', $bid)->where('user_id', $r->user()->id)->firstOrFail();
        // Local revocation immediately prevents new jobs; do not delete already uploaded videos.
        $token = $c->refresh_token;
        $c->update(['status' => 'disconnected', 'access_token' => '', 'refresh_token' => '']);
        YouTubePost::where('connection_id', $c->id)->where('status', 'queued')->update(['status' => 'cancelled']);
        try {
            Http::asForm()->timeout(10)->post('https://oauth2.googleapis.com/revoke', ['token' => $token]);
        } catch (\Throwable $e) {
        }

        return ApiResponse::success(null, 'Disconnected. Existing YouTube videos/schedules must be managed in YouTube Studio.');
    }

    public function store(Request $r)
    {
        $bid = $this->business($r);
        $d = $r->validate(['asset_id' => 'required|string|max:26', 'title' => 'required|string|max:100|not_regex:/[<>]/', 'description' => 'nullable|string|max:5000|not_regex:/[<>]/', 'privacy_status' => 'required|in:private,unlisted,public', 'made_for_kids' => 'required|boolean', 'publish_at' => 'nullable|date|after:'.now()->addMinutes(10)->toIso8601String(), 'idempotency_key' => 'required|string|max:100']);
        $existing = YouTubePost::where('business_id', $bid)->where('user_id', $r->user()->id)->where('idempotency_key', $d['idempotency_key'])->first();
        if ($existing) {
            return ApiResponse::success($existing, 'Existing upload request');
        }
        $c = YouTubeConnection::where('business_id', $bid)->where('user_id', $r->user()->id)->where('status', 'connected')->firstOrFail();
        $asset = GeneratedAsset::where('business_id', $bid)->where('public_id', $d['asset_id'])->where('asset_type', 'video')->where('status', 'ready')->firstOrFail();
        $branchId = $asset->contentProject?->branch_id;
        if (! in_array('*', $r->attributes->get('business_permissions', []), true)) {
            abort_unless($branchId && DB::table('branch_user')->where('user_id', $r->user()->id)->where('branch_id', $branchId)->exists(), 403);
        }
        if ($r->attributes->get('branch')) {
            abort_unless($branchId === $r->attributes->get('branch')->id, 404);
        }
        $post = YouTubePost::firstOrCreate(['business_id' => $bid, 'user_id' => $r->user()->id, 'idempotency_key' => $d['idempotency_key']], ['public_id' => (string) Str::ulid(), 'business_id' => $bid, 'user_id' => $r->user()->id, 'connection_id' => $c->id, 'channel_id' => $c->channel_id, 'asset_id' => $asset->id,
            'idempotency_key' => $d['idempotency_key'], 'title' => $d['title'], 'description' => $d['description'] ?? '', 'privacy_status' => $d['privacy_status'], 'made_for_kids' => $d['made_for_kids'], 'publish_at' => ! empty($d['publish_at']) ? Carbon::parse($d['publish_at'])->setTimezone(config('app.timezone')) : null]);
        if ($post->wasRecentlyCreated) {
            PublishYouTubeVideo::dispatch($post->id)->afterCommit();
        }

        return ApiResponse::success($post, 'Upload queued. Scheduling is confirmed only after YouTube accepts the upload.', 202);
    }

    public function retry(Request $r)
    {
        $post = YouTubePost::where('business_id', $this->business($r))->where('user_id', $r->user()->id)->where('public_id', $r->route('post'))->firstOrFail();
        if ($post->status === 'failed' && ! $post->youtube_video_id) {
            $post->update(['status' => 'queued']);
            PublishYouTubeVideo::dispatch($post->id);
        }

        return ApiResponse::success($post);
    }
}
