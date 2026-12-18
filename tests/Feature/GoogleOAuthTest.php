<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\WebParityStagingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleOAuthTest extends TestCase
{
    use RefreshDatabase;

    private const LOGIN = '/login';

    private const DEMOS = '/super-admin/operations-support/demo-requests';

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->seed([DatabaseSeeder::class, WebParityStagingSeeder::class]);
        $this->owner = User::where('email', 'parity.owner@example.test')->firstOrFail();
        foreach (['login', 'visitor', 'calendar', 'sheets', 'ads'] as $flow) {
            config(["google.$flow.client_id" => $flow.'-client', "google.$flow.client_secret" => 'test-secret']);
        }
    }

    private function authorize(string $url, string $flow, string $callback): string
    {
        $location = $this->get($url)->assertRedirect()->headers->get('Location');
        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/v2/auth?', $location);
        parse_str(parse_url($location, PHP_URL_QUERY), $query);
        $this->assertSame($flow.'-client', $query['client_id']);
        $this->assertSame($callback, parse_url($query['redirect_uri'], PHP_URL_PATH));
        $this->assertSame('S256', $query['code_challenge_method']);
        $this->assertStringNotContainsString('test-secret', $location);
        $this->assertStringContainsString(config("google.$flow.scope") ?? 'openid email', $query['scope']);

        return $callback.'?code=test-code&state='.$query['state'];
    }

    private function google(string $flow, array $profile = [], ?string $scope = null): void
    {
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'private-access', 'refresh_token' => 'private-refresh',
                'scope' => $scope ?? config("google.$flow.scope") ?? 'openid email',
            ]),
            'https://openidconnect.googleapis.com/v1/userinfo' => Http::response($profile + [
                'sub' => 'account-123', 'email' => $this->owner->email, 'email_verified' => true, 'hd' => 'example.test',
            ]),
            'https://www.googleapis.com/calendar/v3/calendars/primary/events' => Http::response(['id' => 'event']),
        ]);
    }

    public function test_login_uses_the_exact_callback_and_creates_a_tracked_session(): void
    {
        $this->google('login');
        $this->get(self::LOGIN)->assertOk()->assertSee('Continue with Google');
        $url = $this->authorize('/auth/google/login', 'login', '/auth/google/callback');
        $this->get($url)->assertRedirect('/admin/dashboard/owner-dashboard')->assertSessionHas('web_session_token');
        $this->assertAuthenticatedAs($this->owner);
        $this->assertDatabaseHas('user_sessions', ['user_id' => $this->owner->id]);
        Http::assertSent(fn (Request $r) => $r->url() === 'https://oauth2.googleapis.com/token'
            && $r['client_id'] === 'login-client' && $r['redirect_uri'] === config('google.login.redirect_uri')
            && $r['code'] === 'test-code' && strlen($r['code_verifier']) === 64);
    }

    public function test_google_sign_in_moves_to_the_callback_host_before_creating_state(): void
    {
        $this->google('login');
        $callback = 'https://example.test/auth/google/callback';
        config(['google.login.redirect_uri' => $callback]);

        $this->get('https://www.example.test/auth/google/login')->assertRedirect('https://example.test/auth/google/login')
            ->assertSessionMissing('google_oauth.login');
        $url = $this->authorize('https://example.test/auth/google/login', 'login', '/auth/google/callback');
        $this->get('https://example.test'.$url)->assertRedirect('/admin/dashboard/owner-dashboard');
        $this->assertAuthenticatedAs($this->owner);
        Http::assertSent(fn (Request $r) => $r->url() === 'https://oauth2.googleapis.com/token' && $r['redirect_uri'] === $callback);
    }

    public function test_wrong_state_expiry_cancellation_and_replay_do_not_exchange_a_code(): void
    {
        $this->google('login');
        $this->get('/auth/google/callback')->assertRedirect(self::LOGIN)->assertSessionHas('google_error');
        $url = $this->authorize('/auth/google/login', 'login', '/auth/google/callback');
        $this->get($url.'bad')->assertRedirect(self::LOGIN);
        $this->get($url.'&error=access_denied')->assertRedirect(self::LOGIN);
        $this->get($url)->assertRedirect(self::LOGIN);
        $url = $this->authorize('/auth/google/login', 'login', '/auth/google/callback');
        $this->travel(11)->minutes();
        $this->get($url)->assertRedirect(self::LOGIN);
        $this->assertGuest();
        Http::assertNothingSent();
    }

    public function test_google_cannot_bypass_two_factor_or_sign_in_platform_or_suspended_users(): void
    {
        $this->google('login');
        foreach ([['two_factor_confirmed_at' => now()], ['two_factor_confirmed_at' => null, 'platform_role' => 'super_admin'],
            ['platform_role' => 'user', 'status' => 'suspended']] as $changes) {
            $this->owner->forceFill($changes)->save();
            $this->get($this->authorize('/auth/google/login', 'login', '/auth/google/callback'))->assertRedirect(self::LOGIN);
            $this->assertGuest();
        }
    }

    public function test_an_external_mailbox_needs_the_existing_sign_in_challenge(): void
    {
        $this->google('login', ['hd' => null]);
        $this->get($this->authorize('/auth/google/login', 'login', '/auth/google/callback'))->assertRedirect(self::LOGIN);
        $this->assertGuest();
    }

    public function test_no_credentials_or_unverified_email_cannot_sign_in(): void
    {
        $this->google('login', ['email_verified' => false]);
        $this->get($this->authorize('/auth/google/login', 'login', '/auth/google/callback'))->assertSessionHas('google_error');
        config(['google.login.client_secret' => '']);
        $this->get(self::LOGIN)->assertDontSee('Continue with Google');
        $this->get('/auth/google/login')->assertRedirect(self::LOGIN);
        $this->assertGuest();
    }

    public function test_pausing_ads_blocks_new_authorizations_and_in_flight_callbacks_but_keeps_sheets(): void
    {
        Http::fake();
        $business = DB::table('businesses')->where('slug', 'web-parity-north')->value('id');
        $this->actingAs($this->owner)->withSession(['active_business_id' => $business]);
        config(['google.ads_enabled' => true]);
        $callback = $this->authorize('/integrations/google-ads/redirect', 'ads', '/integrations/google-ads/callback');
        config(['google.ads_enabled' => false]);
        $connect = route('admin.integrations-system.connect-integration');
        $this->get($callback)->assertRedirect($connect);
        $this->get('/integrations/google-ads/redirect')->assertRedirect($connect);
        $this->get($connect)->assertOk()->assertDontSee('Connect Google Ads')->assertSee('Connect Google Sheets');
        $this->authorize('/integrations/google-sheets/redirect', 'sheets', '/integrations/google-sheets/callback');
        Http::assertNothingSent();
    }

    public function test_sheets_and_ads_require_permission_and_save_only_encrypted_credentials(): void
    {
        config(['google.ads_enabled' => true]);
        $this->google('ads', [], config('google.ads.scope').' '.config('google.sheets.scope'));
        $business = DB::table('businesses')->where('slug', 'web-parity-north')->value('id');
        $this->actingAs($this->owner)->withSession(['active_business_id' => $business]);
        foreach (['ads', 'sheets', 'ads'] as $flow) {
            $base = '/integrations/google-'.$flow;
            $url = $this->authorize($base.'/redirect', $flow, $base.'/callback');
            $this->get($url)->assertRedirect('/admin/integrations-system/integration-connections')->assertSessionHas('success');
            $rows = DB::table('integration_connections')->where('provider', 'google_'.$flow)->get();
            $this->assertCount(1, $rows);
            $this->assertEquals($business, $rows[0]->business_id);
            $this->assertStringNotContainsString('private-refresh', $rows[0]->credentials_encrypted);
            $this->assertStringContainsString('private-refresh', Crypt::decryptString($rows[0]->credentials_encrypted));
        }
        $this->actingAs(User::where('email', 'parity.employee@example.test')->firstOrFail());
        $this->get('/integrations/google-ads/redirect')->assertForbidden();
    }

    public function test_a_different_business_or_missing_scope_cannot_connect(): void
    {
        config(['google.ads_enabled' => true]);
        $this->google('ads', [], 'openid email');
        $this->actingAs($this->owner);
        $url = $this->authorize('/integrations/google-ads/redirect', 'ads', '/integrations/google-ads/callback');
        $other = DB::table('business_user')->where('user_id', $this->owner->id)
            ->where('business_id', '!=', session('active_business_id'))->value('business_id');
        $this->withSession(['active_business_id' => $other])->get($url)->assertSessionHas('error');
        Http::assertNothingSent();
        $url = $this->authorize('/integrations/google-ads/redirect', 'ads', '/integrations/google-ads/callback');
        $this->get($url)->assertSessionHas('error');
        $this->assertDatabaseMissing('integration_connections', ['provider' => 'google_ads']);
    }

    public function test_a_failed_token_exchange_does_not_expose_provider_details(): void
    {
        Http::fake(['https://oauth2.googleapis.com/token' => Http::response(['error' => 'private-details'], 400)]);
        $url = $this->authorize('/auth/google/login', 'login', '/auth/google/callback');
        $this->get($url)->assertRedirect(self::LOGIN)->assertSessionHas('google_error');
        $this->get(self::LOGIN)->assertDontSee('private-details')->assertSee('Please try again');
        $this->assertGuest();
        Http::assertSentCount(1);
    }

    public function test_only_a_platform_admin_can_connect_the_demo_calendar(): void
    {
        $this->google('calendar');
        $this->actingAs($this->owner)->get('/admin/demo-bookings/google/connect')->assertForbidden();
        $this->owner->forceFill(['platform_role' => 'super_admin'])->save();
        $url = $this->authorize('/admin/demo-bookings/google/connect', 'calendar', '/admin/demo-bookings/google/callback');
        $this->get($url)->assertRedirect(self::DEMOS)->assertSessionHas('success');
        $this->assertDatabaseHas('google_calendar_connections', ['user_id' => $this->owner->id]);
        $this->assertStringNotContainsString('private-refresh', DB::table('google_calendar_connections')->value('credentials_encrypted'));
    }

    public function test_only_a_recent_demo_can_request_a_one_time_private_reminder(): void
    {
        $this->google('visitor');
        $this->get('/website/demo/google/connect')->assertSessionHas('error');
        config(['services.website.leads_business_id' => null, 'mail.website_enquiry_address' => null]);
        $this->withSession(['website_demo_verified' => ['phone' => '+919876543210', 'until' => now()->addMinutes(5)->timestamp]]);
        $link = $this->postJson('/website/demo/request', [
            'cc' => '91', 'phone' => '9876543210', 'industry' => 'Retail', 'name' => 'Test Visitor',
        ])->assertOk()->json('calendar');
        $this->assertStringStartsWith('/website/demo/google/connect?request=', $link);
        $this->get('/website/demo/google/connect?request=other')->assertSessionHas('error');
        $url = $this->authorize($link, 'visitor', '/website/demo/google/callback');
        $this->get($url)->assertRedirect('/website/demo/google/result')->assertSessionHas('success')->assertSessionMissing('demo_calendar');
        $this->get('/website/demo/google/result')->assertOk()->assertSee('Your follow-up reminder');
        $this->get($url)->assertSessionHas('error');
        Http::assertSentCount(2);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/primary/events')
            && $r['visibility'] === 'private' && ! isset($r['attendees']));
        $this->assertDatabaseCount('google_calendar_connections', 0);
    }
}
