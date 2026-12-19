<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\LinkedInConnection;
use App\Models\LinkedInDestination;
use App\Models\LinkedInPost;
use App\Models\LinkedInSchedule;
use App\Models\LinkedInSetting;
use App\Services\Auth\RbacService;
use App\Services\LinkedIn\LinkedInAnalyticsService;
use App\Services\LinkedIn\LinkedInApiException;
use App\Services\LinkedIn\LinkedInAudit;
use App\Services\LinkedIn\LinkedInContentGenerator;
use App\Services\LinkedIn\LinkedInEntitlements;
use App\Services\LinkedIn\LinkedInNotifier;
use App\Services\LinkedIn\LinkedInOAuthService;
use App\Services\LinkedIn\LinkedInPresenter;
use App\Services\LinkedIn\LinkedInScheduler;
use App\Support\ApiResponse;
use App\Support\AppLinks;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/** LinkedIn accounts, settings and the OAuth callback. Posts are in LinkedInPostController. */
class LinkedInController extends Controller
{
    public function __construct(private readonly LinkedInOAuthService $oauth, private readonly LinkedInEntitlements $entitlements) {}

    /** Business id after checking the member's LinkedIn permission (owners and admins have all). */
    public static function authorizeLinkedIn(Request $r, string $permission): int
    {
        abort_unless(app(RbacService::class)->allows($r->attributes->get('business_permissions', []), $permission), 403, 'Your role does not allow this LinkedIn action.');

        return (int) $r->attributes->get('business')->id;
    }

    public function overview(Request $r)
    {
        $bid = self::authorizeLinkedIn($r, 'linkedin.view');
        $permissions = $r->attributes->get('business_permissions', []);
        $rbac = app(RbacService::class);
        $settings = LinkedInSetting::forBusiness($bid);
        $connections = LinkedInConnection::with(['destinations', 'user'])->where('business_id', $bid)->where('status', '!=', 'disconnected')->orderBy('id')->get();
        $posts = LinkedInPost::where('business_id', $bid);
        $published = (clone $posts)->where('status', 'published')->count();
        $failed = (clone $posts)->where('status', 'failed')->count();
        $analytics = app(LinkedInAnalyticsService::class)->availability($bid);
        $impressions = $analytics['available'] ? DB::table('linkedin_analytics_snapshots')->where('business_id', $bid)->where('metric', 'impressions')->sum('value') : null;
        $engagement = $analytics['available'] ? DB::table('linkedin_analytics_snapshots')->where('business_id', $bid)->whereIn('metric', ['reactions', 'comments', 'reshares', 'clicks'])->sum('value') : null;
        $hasSnapshots = $analytics['available'] && DB::table('linkedin_analytics_snapshots')->where('business_id', $bid)->exists();

        return ApiResponse::success([
            'configured' => LinkedInOAuthService::configured(),
            'setup_message' => LinkedInOAuthService::configured() ? null : 'LinkedIn posting is not available yet. We\'ll switch it on soon.',
            'capabilities' => [
                'profile_posting' => true, 'company_pages' => (bool) config('linkedin.organization_enabled'), 'analytics' => (bool) config('linkedin.analytics_enabled'),
                'lead_forms' => (bool) config('linkedin.lead_forms_enabled'), 'refresh_tokens' => 'only_for_approved_partners',
                'api_version' => config('linkedin.api_version'),
            ],
            'plan' => $this->entitlements->for($bid), 'usage' => $this->entitlements->usage($bid),
            'permissions' => collect(['view', 'create', 'update', 'delete', 'manage'])->mapWithKeys(fn ($a) => [$a => $rbac->allows($permissions, 'linkedin.'.$a)]),
            'connections' => $connections->map(fn ($c) => LinkedInPresenter::connection($c, $r->user()->id))->values(),
            'destinations' => LinkedInDestination::with('connection')->where('business_id', $bid)->where('is_active', true)->whereHas('connection', fn ($q) => $q->where('status', 'connected'))
                ->get()->filter(fn ($d) => $d->type === 'organization' || (int) $d->connection->user_id === (int) $r->user()->id)->map(fn ($d) => LinkedInPresenter::destination($d))->values(),
            'summary' => [
                'connected_accounts' => $connections->where('status', 'connected')->count(), 'published' => $published, 'failed' => $failed,
                'drafts' => (clone $posts)->where('status', 'draft')->count(), 'scheduled' => (clone $posts)->whereIn('status', ['scheduled', 'in_queue', 'queued'])->count(),
                'verification_required' => (clone $posts)->where('status', 'verification_required')->count(),
                'upcoming_7_days' => (clone $posts)->where('status', 'scheduled')->whereBetween('scheduled_at', [now(), now()->addDays(7)])->count(),
                'success_rate' => $published + $failed ? round($published * 100 / ($published + $failed), 1) : null,
                // LinkedIn numbers: null means "not available", never zero.
                'impressions' => $hasSnapshots ? (int) $impressions : null, 'engagement' => $hasSnapshots ? (int) $engagement : null, 'followers' => null,
            ],
            'upcoming' => (clone $posts)->with(['destination', 'media'])->whereIn('status', ['scheduled', 'queued'])->orderBy('scheduled_at')->limit(5)->get()->map(fn ($p) => LinkedInPresenter::post($p))->values(),
            'analytics' => $analytics,
            'settings' => ['automation_paused' => $settings->automation_paused, 'paused_at' => $settings->paused_at?->toIso8601String(), 'timezone' => $settings->timezone,
                'utm_tracking' => $settings->utm_tracking, 'utm_campaign' => $settings->utm_campaign, 'reminder_minutes' => $settings->reminder_minutes],
            'scheduler' => LinkedInScheduler::status(),
            // Posts waiting for the background worker longer than a few minutes: shown so a stopped worker is noticed.
            'queue' => ['stuck' => (clone $posts)->whereIn('status', ['queued', 'publishing'])->where('updated_at', '<', now()->subMinutes(5))->count()],
            'lead_source_id' => DB::table('lead_sources')->whereNull('business_id')->where('code', 'linkedin')->value('id'),
            'templates' => LinkedInContentGenerator::TEMPLATES, 'tones' => LinkedInContentGenerator::TONES, 'languages' => LinkedInContentGenerator::LANGUAGES,
            'limits' => ['commentary_max' => (int) config('linkedin.commentary_max'), 'schedule_max_days' => (int) config('linkedin.schedule_max_days'), 'max_images' => (int) config('linkedin.media.max_images'),
                'image_max_mb' => config('linkedin.media.image.max_kb') / 1024, 'video_max_mb' => config('linkedin.media.video.max_kb') / 1024, 'document_max_mb' => config('linkedin.media.document.max_kb') / 1024],
        ]);
    }

    public function connect(Request $r)
    {
        $bid = self::authorizeLinkedIn($r, 'linkedin.manage');
        if (! LinkedInOAuthService::configured()) {
            return ApiResponse::error('LinkedIn posting is not available yet. We\'ll switch it on soon.', 'LINKEDIN_NOT_CONFIGURED', 422);
        }
        $data = $r->validate(['client' => 'nullable|in:web,mobile']);
        // Someone who already has a connection may be reconnecting it (an expired sign-in): that is not a new account.
        $this->entitlements->assertCanConnect($bid, renewingUserId: (int) $r->user()->id);

        return ApiResponse::success(['url' => $this->oauth->authorizationUrl($bid, $r->user()->id, $data['client'] ?? 'mobile'),
            'expires_in_minutes' => LinkedInOAuthService::STATE_TTL_MINUTES, 'scopes' => $this->oauth->requestedScopes()]);
    }

    /** LinkedIn sends the member back here. Nothing is trusted except the single-use state saved at connect time. */
    public function callback(Request $r)
    {
        $state = (string) $r->query('state', '');
        if (strlen($state) !== 64 || ! ctype_alnum($state)) {
            return $this->finish(null, 'error', 'This LinkedIn sign-in link is not valid. Start again from Dhanode.', 400);
        }
        $identity = $this->oauth->consumeState($state);
        if (! $identity) {
            return $this->finish(null, 'error', 'This LinkedIn sign-in expired or was already used. Start again from Dhanode.', 410);
        }
        if ($r->filled('error') || ! $r->filled('code')) {
            $message = $r->query('error') === 'user_cancelled_login' || $r->query('error') === 'user_cancelled_authorize'
                ? 'LinkedIn connection was cancelled. Nothing was changed.' : 'LinkedIn did not allow the connection. Nothing was changed.';

            return $this->finish($identity, 'cancelled', $message, 200);
        }
        $member = DB::table('business_user')->where('business_id', $identity['business_id'])->where('user_id', $identity['user_id'])->where('employment_status', 'active')->first();
        $rbac = app(RbacService::class);
        $allowed = $member && ($rbac->isBusinessAdmin($identity['user_id'], $identity['business_id']) || $rbac->allows($rbac->effectivePermissions($identity['user_id'], $identity['business_id'], $member->role_id), 'linkedin.manage'));
        if (! $allowed || ! LinkedInOAuthService::configured()) {
            return $this->finish($identity, 'error', 'You can no longer connect LinkedIn for this business.', 403);
        }
        try {
            $token = $this->oauth->exchangeCode((string) $r->query('code'));
            $scopes = preg_split('/[\s,]+/', (string) ($token['scope'] ?? '')) ?: [];
            if (! in_array('w_member_social', $scopes, true)) {
                return $this->finish($identity, 'error', 'Posting permission was not granted. Connect again and allow Dhanode to post on your behalf.', 422);
            }
            $profile = $this->oauth->userInfo($token['access_token']);
            $this->entitlements->assertCanConnect($identity['business_id'], $profile['sub']);
            $connection = $this->oauth->storeConnection($identity['business_id'], $identity['user_id'], $token, $profile);
            LinkedInAudit::record($identity['business_id'], $identity['user_id'], 'account.connected', 'linkedin_connection', $connection->public_id, ['scopes' => $connection->scopes]);
            LinkedInNotifier::connection($connection, 'connected', 'LinkedIn connected', $connection->name.' is connected to Dhanode.');

            return $this->finish($identity, 'connected', 'LinkedIn connected as '.$connection->name.'.', 200);
        } catch (ValidationException $e) {
            return $this->finish($identity, 'error', (string) collect($e->errors())->flatten()->first(), 422);
        } catch (LinkedInApiException $e) {
            Log::warning('LinkedIn connection failed', ['code' => $e->errorCode, 'status' => $e->status, 'business_id' => $identity['business_id']]);

            return $this->finish($identity, 'error', 'LinkedIn connection failed. Start again from Dhanode.', 502);
        }
    }

    /** Web: back to the LinkedIn page. App: a short page asking the person to return to the app (no tokens in any URL). */
    private function finish(?array $identity, string $result, string $message, int $status)
    {
        if (($identity['client'] ?? null) === 'web') {
            return redirect('/admin/linkedin?'.http_build_query(['linkedin' => $result, 'message' => $message]));
        }

        // On Android the page offers a button back to the app's LinkedIn screen (an App Link).
        $appReturn = AppLinks::offersReturn(request()->userAgent())
            ? AppLinks::integrationReturn('linkedin', $result, $identity['business_id'] ?? null) : null;

        return response()->view('linkedin.callback', ['result' => $result, 'message' => $message, 'appReturn' => $appReturn], $status)
            ->header('Cache-Control', 'no-store')->header('Referrer-Policy', 'no-referrer');
    }

    public function accounts(Request $r)
    {
        $bid = self::authorizeLinkedIn($r, 'linkedin.view');

        return ApiResponse::success(LinkedInConnection::with(['destinations', 'user'])->where('business_id', $bid)->orderByRaw("CASE WHEN status = 'disconnected' THEN 1 ELSE 0 END")
            ->orderByDesc('id')->limit(50)->get()->map(fn ($c) => LinkedInPresenter::connection($c, $r->user()->id))->values());
    }

    /** Health check: asks LinkedIn whether the sign-in is still active and refreshes the company page list. */
    public function check(Request $r)
    {
        $bid = self::authorizeLinkedIn($r, 'linkedin.manage');
        $connection = LinkedInConnection::where('business_id', $bid)->where('public_id', $r->route('connection'))->firstOrFail();
        abort_if($connection->status === 'disconnected', 422, 'This account is disconnected. Connect it again.');
        try {
            $result = $this->oauth->healthCheck($connection);
            if ($result['active']) {
                $this->oauth->syncOrganizations($connection->fresh());
            } else {
                LinkedInNotifier::connection($connection, 'reconnect', 'LinkedIn reconnection required', $connection->fresh()->last_error ?? 'Reconnect the LinkedIn account.');
            }
        } catch (LinkedInApiException $e) {
            return ApiResponse::error($e->getMessage(), $e->errorCode, $e->status === 429 ? 429 : 502);
        }

        return ApiResponse::success(LinkedInPresenter::connection($connection->fresh(['destinations', 'user']), $r->user()->id), $result['active'] ? 'LinkedIn connection is healthy.' : 'LinkedIn connection needs to be reconnected.');
    }

    /**
     * Stops all future publishing through this account at once. Already published LinkedIn posts stay on LinkedIn.
     * LinkedIn offers members no API to revoke an app; the tokens are deleted here and the member can also remove
     * the app at linkedin.com > Settings > Data privacy > Permitted services.
     */
    public function disconnect(Request $r)
    {
        $bid = self::authorizeLinkedIn($r, 'linkedin.manage');
        $connection = LinkedInConnection::where('business_id', $bid)->where('public_id', $r->route('connection'))->firstOrFail();
        $cancelled = DB::transaction(function () use ($connection) {
            $connection->update(['status' => 'disconnected', 'access_token' => '', 'refresh_token' => null, 'expires_at' => null, 'refresh_expires_at' => null]);
            $destinations = LinkedInDestination::where('connection_id', $connection->id)->pluck('id');
            LinkedInDestination::whereIn('id', $destinations)->update(['is_active' => false]);
            LinkedInSchedule::whereIn('destination_id', $destinations)->where('status', '!=', 'cancelled')->update(['status' => 'paused']);

            return LinkedInPost::whereIn('destination_id', $destinations)->whereIn('status', ['scheduled', 'in_queue', 'queued'])->whereNull('post_request_sent_at')
                ->update(['status' => 'cancelled', 'error_code' => 'LINKEDIN_DISCONNECTED', 'last_error' => 'Cancelled because the LinkedIn account was disconnected.', 'updated_at' => now()]);
        });
        LinkedInAudit::record($bid, $r->user()->id, 'account.disconnected', 'linkedin_connection', $connection->public_id, ['cancelled_posts' => $cancelled]);
        LinkedInNotifier::connection($connection, 'disconnected', 'LinkedIn disconnected', $connection->name.' was disconnected. '.$cancelled.' scheduled post(s) were cancelled.');

        return ApiResponse::success(['cancelled_posts' => $cancelled], 'LinkedIn disconnected. Scheduled posts for it were cancelled. Published posts stay on LinkedIn.');
    }

    public function settings(Request $r)
    {
        $bid = self::authorizeLinkedIn($r, 'linkedin.manage');
        $data = $r->validate(['timezone' => 'nullable|timezone:all', 'utm_tracking' => 'nullable|boolean', 'utm_campaign' => 'nullable|string|max:100|regex:/^[A-Za-z0-9._-]*$/',
            'reminder_minutes' => 'nullable|integer|min:0|max:1440']);
        $settings = LinkedInSetting::forBusiness($bid);
        $settings->update(array_filter($data, fn ($v) => $v !== null));
        LinkedInAudit::record($bid, $r->user()->id, 'settings.updated', 'linkedin_settings', (string) $settings->id, array_keys($data));

        return ApiResponse::success($settings->fresh()->only(['automation_paused', 'timezone', 'utm_tracking', 'utm_campaign', 'reminder_minutes']), 'LinkedIn settings saved.');
    }

    public function pause(Request $r)
    {
        return $this->setPaused($r, true);
    }

    public function resume(Request $r)
    {
        return $this->setPaused($r, false);
    }

    private function setPaused(Request $r, bool $paused)
    {
        $bid = self::authorizeLinkedIn($r, 'linkedin.manage');
        LinkedInSetting::forBusiness($bid)->update(['automation_paused' => $paused, 'paused_by' => $paused ? $r->user()->id : null, 'paused_at' => $paused ? now() : null]);
        LinkedInAudit::record($bid, $r->user()->id, $paused ? 'automation.paused' : 'automation.resumed', 'linkedin_settings', (string) $bid);
        LinkedInNotifier::business($bid, 'linkedin_automation', $paused ? 'LinkedIn automation paused' : 'LinkedIn automation resumed',
            $paused ? 'Scheduled LinkedIn posts will not go out until automation is resumed.' : 'Scheduled LinkedIn posts will go out again. Posts more than 24 hours late must be rescheduled.');

        return ApiResponse::success(['automation_paused' => $paused], $paused ? 'Automation paused. No scheduled post will be published.' : 'Automation resumed.');
    }
}
