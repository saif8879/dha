<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\YouTubeConnection;
use App\Models\YouTubePost;
use App\Services\Auth\RbacService;
use App\Services\Auth\WebTenantAccessService;
use App\Services\YouTube\YouTubePublishing;
use App\Support\ApiResponse;
use App\Support\AppLinks;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class YouTubeController extends Controller
{
    public function __construct(private readonly YouTubePublishing $publishing) {}

    private function business(Request $r): int
    {
        abort_unless(app(RbacService::class)->allows($r->attributes->get('business_permissions', []), 'videos.create'), 403, 'Your role cannot publish videos.');

        return $r->attributes->get('business')->id;
    }

    public function overview(Request $r)
    {
        $bid = $this->business($r);

        return ApiResponse::success(['configured' => $this->publishing->configured(),
            'connection' => YouTubeConnection::where('business_id', $bid)->where('user_id', $r->user()->id)->first(),
            'posts' => YouTubePost::where('business_id', $bid)->where('user_id', $r->user()->id)->latest()->limit(50)->get()]);
    }

    public function connect(Request $r)
    {
        return ApiResponse::success(['url' => $this->publishing->authorizationUrl($this->business($r), $r->user()->id)]);
    }

    public function callback(Request $r)
    {
        $r->validate(['state' => 'required|string|size:64', 'code' => 'nullable|string|max:4000']);
        $key = 'youtube-oauth-'.hash('sha256', $r->state);
        $identity = Cache::lock($key.'-lock', 10)->block(3, fn () => Cache::pull($key));
        abort_unless($identity, 410, 'Connection request expired. Return to the app and connect again.');
        // Only web-initiated requests return to a fixed admin route. Never accept a redirect URL from the callback.
        $web = $identity['web'] ?? null;
        unset($identity['web']);
        if ($web !== null) {
            // A web grant must finish in the same signed-in business session that initiated it.
            $user = $r->user('web');
            abort_unless($user && $user->id === $identity['user_id']
                && (int) $r->session()->get('active_business_id') === $identity['business_id']
                && hash_equals($web['session'], hash('sha256', $r->session()->token())), 403);
            app(WebTenantAccessService::class)->authorize($user, 'videos.create', $identity['business_id']);
        }
        $finish = static function (string $message, int $status, string $result) use ($web, $identity, $r) {
            if ($web !== null) {
                return redirect()->route('admin.youtube.index', array_filter([
                    'asset' => $web['asset'] ?? null, 'result' => $result,
                ]))->header('Referrer-Policy', 'no-referrer');
            }
            // Started in the app: a short page, with a button back to the app's YouTube screen on Android.
            $appReturn = AppLinks::offersReturn($r->userAgent())
                ? AppLinks::integrationReturn('youtube', $result, $identity['business_id'] ?? null) : null;

            return response()->view('app-links.oauth-result', ['label' => 'YouTube', 'result' => $result, 'message' => $message, 'appReturn' => $appReturn], $status)
                ->header('Cache-Control', 'no-store')->header('Referrer-Policy', 'no-referrer');
        };
        if ($r->filled('error') || ! $r->filled('code')) {
            return $finish('YouTube connection cancelled. Return to Dhanode.', 200, 'cancelled');
        }
        abort_unless(DB::table('business_user')->where($identity)->where('employment_status', 'active')->exists(), 403);
        try {
            $token = Http::asForm()->timeout(20)->post('https://oauth2.googleapis.com/token', ['code' => $r->code, 'client_id' => config('youtube.client_id'), 'client_secret' => config('youtube.client_secret'), 'redirect_uri' => config('youtube.redirect_uri'), 'grant_type' => 'authorization_code'])->throw()->json();
            $scopes = explode(' ', $token['scope'] ?? '');
            if (! in_array('https://www.googleapis.com/auth/youtube.upload', $scopes, true)) {
                return $finish('Upload permission was not granted. Reconnect and allow video uploads.', 422, 'permissions');
            }
            if (! in_array('https://www.googleapis.com/auth/youtube.readonly', $scopes, true)) {
                return $finish('Channel permission was not granted. Reconnect and allow channel access.', 422, 'permissions');
            }
            $channels = Http::withToken($token['access_token'])->timeout(20)->get('https://www.googleapis.com/youtube/v3/channels', ['part' => 'snippet', 'mine' => 'true'])->throw()->json('items', []);
            if (count($channels) !== 1 || empty($token['refresh_token'])) {
                return $finish('No unique YouTube channel/offline permission found. Create or select your channel, then reconnect from Dhanode.', 422, 'channel');
            }
            YouTubeConnection::updateOrCreate($identity, ['channel_id' => $channels[0]['id'], 'channel_title' => $channels[0]['snippet']['title'], 'access_token' => $token['access_token'], 'refresh_token' => $token['refresh_token'], 'expires_at' => now()->addSeconds($token['expires_in'] ?? 3600), 'status' => 'connected']);

            return $finish('YouTube connected. Return to Dhanode and tap Refresh connection.', 200, 'connected');
        } catch (\Throwable $e) {
            return $finish('YouTube connection failed. Return to Dhanode and try connecting again.', 502, 'failed');
        }
    }

    public function disconnect(Request $r)
    {
        $this->publishing->disconnect($this->business($r), $r->user()->id);

        return ApiResponse::success(null, 'Disconnected. Existing YouTube videos/schedules must be managed in YouTube Studio.');
    }

    public function store(Request $r)
    {
        $post = $this->publishing->queue(
            $this->business($r), $r->user()->id, $r->attributes->get('business_permissions', []),
            $r->attributes->get('branch')?->id, $r->validate($this->publishing->rules())
        );

        return $post->wasRecentlyCreated
            ? ApiResponse::success($post, 'Upload queued. Scheduling is confirmed only after YouTube accepts the upload.', 202)
            : ApiResponse::success($post, 'Existing upload request');
    }

    public function retry(Request $r)
    {
        $post = YouTubePost::where('business_id', $this->business($r))->where('user_id', $r->user()->id)->where('public_id', $r->route('post'))->firstOrFail();
        $this->publishing->retry($post);

        return ApiResponse::success($post->fresh());
    }
}
