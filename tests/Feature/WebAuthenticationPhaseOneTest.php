<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Auth\OtpDeliveryService;
use App\Services\Auth\WebAuthenticationService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Mockery;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class WebAuthenticationPhaseOneTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        RateLimiter::clear('unused');
    }

    public function test_registration_can_continue_after_verifying_only_email(): void
    {
        $delivery = Mockery::mock(OtpDeliveryService::class);
        $delivery->shouldReceive('send')->once()->with('email', 'phase1@example.test', Mockery::pattern('/^\d{6}$/'), 'registration');
        $this->app->instance(OtpDeliveryService::class, $delivery);
        $this->post('/admin/registration-onboarding/registration-start', ['accept_terms' => '1', 'name' => 'Phase One', 'email' => 'phase1@example.test'])
            ->assertRedirect('/admin/registration-onboarding/verify-email-and-mobile');
        $this->get('/admin/registration-onboarding/verify-email-and-mobile')->assertOk()
            ->assertSee('Enter the six-digit code sent to your email address.')
            ->assertSee('<option value="email">', false)
            ->assertDontSee('<option value="mobile">', false)
            ->assertSee('id="resend-channel" type="hidden" name="channel" value="email"', false);
        $user = User::where('email', 'phase1@example.test')->firstOrFail();
        DB::table('otp_requests')->where('user_id', $user->id)->update(['otp_hash' => Hash::make('123456')]);
        $this->post('/admin/registration-onboarding/verify-email-and-mobile', ['channel' => 'email', 'otp' => '123456'])
            ->assertRedirect('/admin/registration-onboarding/organization-setup');
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertNull($user->fresh()->mobile_verified_at);
    }

    public function test_signup_posts_to_the_browser_origin_and_rejects_a_stale_form(): void
    {
        $this->app->instance(PreventRequestForgery::class, new class($this->app, $this->app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        });
        $delivery = Mockery::mock(OtpDeliveryService::class);
        $delivery->shouldReceive('send')->once()->with('email', 'signup@example.test', Mockery::pattern('/^\d{6}$/'), 'registration');
        $this->app->instance(OtpDeliveryService::class, $delivery);

        $start = '/admin/registration-onboarding/registration-start';
        $verify = '/admin/registration-onboarding/verify-email-and-mobile';
        // The origin server sees HTTP even if the browser is using HTTPS through a proxy.
        $origin = 'http://www.example.test';
        $form = $this->get($origin.$start)->assertOk()->assertSee('action="'.$start.'"', false);
        $this->assertTrue($form->headers->hasCacheControlDirective('no-store'));
        $cookie = $form->getCookie(config('session.cookie'), false);
        $this->withUnencryptedCookie($cookie->getName(), $cookie->getValue());
        $details = ['name' => 'Signup User', 'email' => 'signup@example.test', 'accept_terms' => '1'];

        $this->post($origin.$start, $details + ['_token' => 'stale-token'])->assertStatus(419)
            ->assertSee('href="'.$start.'">Open signup form', false)
            // Cloudflare must leave the support address readable (QA 19 Dec saw "[email protected]").
            ->assertSee('<!--email_off--><a href="mailto:'.config('company.email').'">'.config('company.email').'</a><!--/email_off-->', false);
        $this->assertDatabaseMissing('users', ['email' => $details['email']]);

        $fresh = $this->get($origin.$start)->assertOk();
        $cookie = $fresh->getCookie(config('session.cookie'), false);
        $this->withUnencryptedCookie($cookie->getName(), $cookie->getValue());
        $token = $this->app['session.store']->token();
        $this->post($origin.$start, $details + ['_token' => $token])->assertRedirect()
            ->assertHeader('Location', $verify);

        $verification = $this->get($origin.$verify)->assertOk()
            ->assertSee('action="'.$verify.'"', false)->assertSee('action="'.$verify.'/resend"', false);
        $this->assertTrue($verification->headers->hasCacheControlDirective('no-store'));
    }

    public function test_login_and_legacy_submissions_use_the_same_origin_otp_flow(): void
    {
        $form = $this->get('/login')->assertOk()->assertSee('action="/login"', false);
        $this->assertTrue($form->headers->hasCacheControlDirective('no-store'));
        $verify = '/admin/authentication/otp-verification';

        foreach (['/login', '/authentication/login-email-or-mobile', '/admin/authentication/login-email-or-mobile'] as $path) {
            $this->post($path, ['login' => Str::random(12).'@example.test'])
                ->assertRedirect()->assertHeader('Location', $verify);
        }

        $verification = $this->get($verify)->assertOk()
            ->assertSee('action="'.$verify.'"', false)->assertSee('action="'.$verify.'/resend"', false);
        $this->assertTrue($verification->headers->hasCacheControlDirective('no-store'));
    }

    public function test_registration_can_continue_after_verifying_only_mobile(): void
    {
        $delivery = Mockery::mock(OtpDeliveryService::class);
        $delivery->shouldReceive('send')->once()->with('mobile', '9000000011', Mockery::pattern('/^\d{6}$/'), 'registration');
        $this->app->instance(OtpDeliveryService::class, $delivery);
        $this->post('/admin/registration-onboarding/registration-start', ['accept_terms' => '1', 'name' => 'Mobile User', 'mobile_country_code' => '+91', 'mobile' => '9000000011'])
            ->assertRedirect('/admin/registration-onboarding/verify-email-and-mobile');
        $user = User::where('mobile', '9000000011')->firstOrFail();
        DB::table('otp_requests')->where('user_id', $user->id)->update(['otp_hash' => Hash::make('654321')]);
        $this->post('/admin/registration-onboarding/verify-email-and-mobile', ['channel' => 'mobile', 'otp' => '654321'])
            ->assertRedirect('/admin/registration-onboarding/organization-setup');
        $this->assertNotNull($user->fresh()->mobile_verified_at);
    }

    public function test_registration_with_email_and_mobile_uses_only_sms(): void
    {
        $delivery = Mockery::mock(OtpDeliveryService::class);
        $delivery->shouldReceive('send')->once()->with('mobile', '9000000012', Mockery::pattern('/^\d{6}$/'), 'registration');
        $this->app->instance(OtpDeliveryService::class, $delivery);

        $this->post('/admin/registration-onboarding/registration-start', ['accept_terms' => '1', 
            'name' => 'SMS First', 'email' => 'sms-first@example.test',
            'mobile_country_code' => '+91', 'mobile' => '9000000012',
        ])->assertRedirect('/admin/registration-onboarding/verify-email-and-mobile');

        $user = User::where('mobile', '9000000012')->firstOrFail();
        $this->assertDatabaseHas('otp_requests', ['user_id' => $user->id, 'channel' => 'mobile']);
        $this->assertDatabaseMissing('otp_requests', ['user_id' => $user->id, 'channel' => 'email']);
        $this->get('/admin/registration-onboarding/verify-email-and-mobile')->assertOk()
            ->assertSee('Enter the six-digit SMS code sent to your mobile number.')
            ->assertSee('<option value="mobile">', false)
            ->assertDontSee('<option value="email">', false)
            ->assertSee('id="resend-channel" type="hidden" name="channel" value="mobile"', false);

        DB::table('otp_requests')->where('user_id', $user->id)->update(['otp_hash' => Hash::make('654321')]);
        $this->post('/admin/registration-onboarding/verify-email-and-mobile', [
            'channel' => 'mobile', 'otp' => '654321',
        ])->assertRedirect('/admin/registration-onboarding/organization-setup');
        $this->assertNotNull($user->fresh()->mobile_verified_at);
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_local_business_code_is_scoped_to_admin_login_and_requires_an_issued_otp(): void
    {
        config([
            'auth_otp.temporary_enabled' => true,
            'auth_otp.temporary_code' => '987654',
            'auth_otp.business_login_code' => '123456',
            'auth_otp.delivery_mode' => 'log',
        ]);
        $admin = $this->user(['mobile' => '9000000013']);
        $business = DB::table('businesses')->insertGetId([
            'public_id' => (string) Str::ulid(), 'owner_user_id' => $admin->id,
            'category_id' => DB::table('business_categories')->value('id'),
            'name' => 'OTP Test', 'slug' => 'otp-test', 'status' => 'active',
            'default_language_id' => DB::table('languages')->value('id'),
            'timezone' => 'Asia/Kolkata', 'currency_code' => 'INR', 'date_format' => 'd-m-Y',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $admin->memberships()->create([
            'business_id' => $business, 'employment_status' => 'active', 'joined_at' => now(),
            'role_id' => DB::table('roles')->where('code', 'business_admin')->value('id'),
        ]);
        $auth = app(WebAuthenticationService::class);
        $this->assertFalse($auth->verifyOtp($admin, 'login', '123456'));
        $this->post('/login', ['login' => $this->user()->email])
            ->assertSessionHas('debug_otp', '987654');
        $registration = $auth->requestOtp($admin, 'email', $admin->email, 'registration', request());
        $this->assertSame('987654', $registration['debug_otp']);
        $this->post('/login', ['login' => $admin->mobile])
            ->assertSessionHas('debug_otp', '123456');
        $this->post('/admin/authentication/otp-verification', ['otp' => '123456'])
            ->assertRedirect('/admin/dashboard/owner-dashboard');
        $this->assertAuthenticatedAs($admin);
        $this->assertFalse($auth->verifyOtp($admin, 'login', '123456'));
    }

    public function test_login_cannot_bypass_enabled_second_factor(): void
    {
        $google = new Google2FA;
        $user = $this->user(['two_factor_secret' => $google->generateSecretKey(), 'two_factor_confirmed_at' => now()]);
        $delivery = Mockery::mock(OtpDeliveryService::class);
        $delivery->shouldReceive('send')->once();
        $this->app->instance(OtpDeliveryService::class, $delivery);
        $this->post('/login', ['login' => $user->email]);
        DB::table('otp_requests')->where('user_id', $user->id)->update(['otp_hash' => Hash::make('123456')]);
        $this->post('/admin/authentication/otp-verification', ['otp' => '123456'])->assertSessionHasErrors('two_factor_code');
        $this->assertGuest();
        $this->assertDatabaseCount('user_sessions', 0);
    }

    public function test_valid_otp_and_authenticator_create_browser_session(): void
    {
        $google = new Google2FA;
        $secret = $google->generateSecretKey();
        $user = $this->user(['two_factor_secret' => $secret, 'two_factor_confirmed_at' => now()]);
        $delivery = Mockery::mock(OtpDeliveryService::class);
        $delivery->shouldReceive('send')->once();
        $this->app->instance(OtpDeliveryService::class, $delivery);
        $this->post('/login', ['login' => $user->email]);
        DB::table('otp_requests')->where('user_id', $user->id)->update(['otp_hash' => Hash::make('123456')]);
        $this->post('/admin/authentication/otp-verification', ['otp' => '123456', 'two_factor_code' => $google->getCurrentOtp($secret)])
            ->assertRedirect('/admin/dashboard/owner-dashboard');
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('user_sessions', ['user_id' => $user->id, 'platform' => 'web', 'revoked_at' => null]);
    }

    public function test_login_otp_remains_valid_after_two_minutes_and_uses_a_five_minute_expiry(): void
    {
        $user = $this->user();
        $delivery = Mockery::mock(OtpDeliveryService::class);
        $delivery->shouldReceive('send')->once();
        $this->app->instance(OtpDeliveryService::class, $delivery);

        $this->post('/login', ['login' => $user->email])
            ->assertRedirect('/admin/authentication/otp-verification');
        $otp = DB::table('otp_requests')->where('user_id', $user->id)->latest('id')->first();
        $this->assertEqualsWithDelta(300, now()->diffInSeconds($otp->expires_at, false), 1);
        DB::table('otp_requests')->where('id', $otp->id)->update(['otp_hash' => Hash::make('123456')]);

        $this->travel(2)->minutes();
        $this->post('/admin/authentication/otp-verification', ['otp' => '123456'])
            ->assertRedirect('/admin/dashboard/owner-dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_super_admin_without_a_business_lands_on_the_control_center_not_a_403(): void
    {
        $admin = $this->user(['platform_role' => 'super_admin']);
        $delivery = Mockery::mock(OtpDeliveryService::class);
        $delivery->shouldReceive('send')->once();
        $this->app->instance(OtpDeliveryService::class, $delivery);

        // A business page saved as the "intended" address must not send them back to the 403.
        $this->get('/admin/dashboard/owner-dashboard')->assertRedirect();
        $this->post('/login', ['login' => $admin->email]);
        DB::table('otp_requests')->where('user_id', $admin->id)->update(['otp_hash' => Hash::make('123456')]);
        $this->post('/admin/authentication/otp-verification', ['otp' => '123456'])
            ->assertRedirect('/admin/dashboard');
        $this->assertAuthenticatedAs($admin);

        // Already signed in: the sign-in page and business pages open the control center too.
        $this->get('/login')->assertRedirect('/admin/dashboard');
        $this->get('/admin/dashboard/owner-dashboard')->assertRedirect('/admin/dashboard');
        $this->get('/admin/leads/lead-list')->assertRedirect('/admin/dashboard');
        // Data calls and forms keep the plain 403.
        $this->getJson('/admin/dashboard/owner-dashboard/metrics')->assertForbidden();
        $this->post('/admin/business-setup/business-profile', [])->assertForbidden();
    }

    public function test_super_admin_who_is_a_business_member_still_opens_the_business_panel(): void
    {
        $admin = $this->user(['platform_role' => 'super_admin']);
        $business = DB::table('businesses')->insertGetId([
            'public_id' => (string) Str::ulid(), 'owner_user_id' => $admin->id, 'name' => 'Admin Own Business', 'slug' => 'admin-own-business',
            'category_id' => DB::table('business_categories')->value('id'), 'status' => 'active',
            'default_language_id' => DB::table('languages')->value('id'),
            'timezone' => 'Asia/Kolkata', 'currency_code' => 'INR', 'date_format' => 'd-m-Y',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $admin->memberships()->create([
            'business_id' => $business, 'employment_status' => 'active', 'joined_at' => now(),
            'role_id' => DB::table('roles')->where('code', 'business_owner')->value('id'),
        ]);

        $this->actingAs($admin)->get('/login')->assertRedirect('/admin/dashboard/owner-dashboard');
        $this->actingAs($admin)->get('/admin/dashboard/owner-dashboard')->assertOk();
    }

    public function test_web_login_resend_is_blocked_for_sixty_seconds_then_sends_a_new_code(): void
    {
        $user = $this->user();
        $delivery = Mockery::mock(OtpDeliveryService::class);
        $delivery->shouldReceive('send')->twice();
        $this->app->instance(OtpDeliveryService::class, $delivery);

        $this->post('/login', ['login' => $user->email]);
        $this->post('/admin/authentication/otp-verification/resend')
            ->assertSessionHasErrors('otp');
        $this->assertSame(1, DB::table('otp_requests')->where('user_id', $user->id)->count());

        $this->travel(61)->seconds();
        $this->post('/admin/authentication/otp-verification/resend')
            ->assertSessionHasNoErrors()->assertSessionHas('status');
        $this->assertSame(2, DB::table('otp_requests')->where('user_id', $user->id)->count());
    }

    public function test_web_registration_resend_uses_the_selected_channel_after_sixty_seconds(): void
    {
        $delivery = Mockery::mock(OtpDeliveryService::class);
        $delivery->shouldReceive('send')->twice()->with(
            'email',
            'resend-registration@example.test',
            Mockery::pattern('/^\d{6}$/'),
            'registration'
        );
        $this->app->instance(OtpDeliveryService::class, $delivery);

        $this->post('/admin/registration-onboarding/registration-start', ['accept_terms' => '1', 
            'name' => 'Registration Resend',
            'email' => 'resend-registration@example.test',
        ]);
        $this->post('/admin/registration-onboarding/verify-email-and-mobile/resend', ['channel' => 'email'])
            ->assertSessionHasErrors('otp');

        $this->travel(61)->seconds();
        $this->post('/admin/registration-onboarding/verify-email-and-mobile/resend', ['channel' => 'email'])
            ->assertSessionHasNoErrors()->assertSessionHas('status');
        $this->assertSame(2, DB::table('otp_requests')->where('destination', 'resend-registration@example.test')->count());
    }

    public function test_onboarding_allows_two_businesses_to_share_the_same_display_name(): void
    {
        $existingOwner = $this->user(['email' => 'existing-owner@example.test']);
        // The onboarding steps now require a verified email or mobile OTP (security fix), as in the real flow.
        $newOwner = $this->user(['email' => 'new-owner@example.test', 'status' => 'pending', 'onboarding_completed_at' => null, 'email_verified_at' => now()]);
        $categoryId = DB::table('business_categories')->value('id');
        $languageId = DB::table('languages')->value('id');
        DB::table('businesses')->insert([
            'public_id' => (string) Str::ulid(), 'owner_user_id' => $existingOwner->id,
            'category_id' => $categoryId, 'name' => 'Sharma Traders',
            'slug' => 'sharma-traders-existing', 'default_language_id' => $languageId,
            'timezone' => 'Asia/Kolkata', 'currency_code' => 'INR', 'date_format' => 'd-m-Y',
            'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('registration_profiles')->insert([
            'user_id' => $newOwner->id, 'organization_name' => 'Sharma Traders',
            'onboarding_step' => 7, 'completed_steps' => json_encode([]),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->withSession(['registration_user_id' => $newOwner->id, 'org_name' => 'Sharma Traders'])
            ->post('/admin/registration-onboarding/discovery-source-company-role')
            ->assertRedirect('/admin/registration-onboarding/registration-complete')
            ->assertSessionHasNoErrors();

        $this->assertSame(2, DB::table('businesses')->where('name', 'Sharma Traders')->count());
        $this->assertSame(2, DB::table('businesses')->where('name', 'Sharma Traders')->distinct()->count('slug'));
    }

    // QA 19 Dec: the finished sign-up promised "100 AI credits" (a new account has none) and the Activity Log stayed empty.
    public function test_signup_tells_the_truth_about_credits_and_signup_and_sign_in_show_in_the_activity_log(): void
    {
        $owner = $this->user(['email' => 'qa-owner@example.test', 'status' => 'pending', 'onboarding_completed_at' => null, 'email_verified_at' => now()]);
        DB::table('registration_profiles')->insert(['user_id' => $owner->id, 'organization_name' => 'QA Traders', 'onboarding_step' => 7,
            'completed_steps' => json_encode([]), 'created_at' => now(), 'updated_at' => now()]);
        $this->withSession(['registration_user_id' => $owner->id, 'org_name' => 'QA Traders'])
            ->post('/admin/registration-onboarding/discovery-source-company-role')
            ->assertRedirect('/admin/registration-onboarding/registration-complete');
        $business = DB::table('businesses')->where('owner_user_id', $owner->id)->first();
        $this->assertSame(0, (int) DB::table('credit_wallets')->where('business_id', $business->id)->value('balance'));

        $B = \App\Services\Billing\MonthlyBundle::class;
        $this->get('/admin/registration-onboarding/registration-complete')->assertOk()
            ->assertDontSee('100 AI credits')->assertDontSee('starter plan')->assertDontSee('A confirmation message has been sent')
            ->assertSee('Your wallet starts at 0 credits.')
            ->assertSee('Start free trial</b> to get '.$B::credits($B::trialUnits()).' credits for '.$B::trialDays().' days', false);
        $this->assertDatabaseHas('audit_logs', ['business_id' => $business->id, 'user_id' => $owner->id, 'event' => 'business.created']);

        // A business the owner only helps in (not their primary one) never sees their sign-ins.
        $elsewhere = DB::table('businesses')->insertGetId(['public_id' => (string) Str::ulid(), 'owner_user_id' => $this->user()->id, 'category_id' => $business->category_id,
            'name' => 'AAA Elsewhere', 'slug' => 'aaa-elsewhere', 'default_language_id' => $business->default_language_id, 'timezone' => 'Asia/Kolkata',
            'currency_code' => 'INR', 'date_format' => 'd-m-Y', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('business_user')->insert(['business_id' => $elsewhere, 'user_id' => $owner->id, 'role_id' => DB::table('roles')->value('id'),
            'employment_status' => 'active', 'joined_at' => now(), 'is_primary' => false, 'created_at' => now(), 'updated_at' => now()]);

        $delivery = Mockery::mock(OtpDeliveryService::class);
        $delivery->shouldReceive('send')->once();
        $this->app->instance(OtpDeliveryService::class, $delivery);
        $this->post('/login', ['login' => 'qa-owner@example.test'])->assertRedirect('/admin/authentication/otp-verification');
        DB::table('otp_requests')->where('user_id', $owner->id)->where('purpose', 'login')->update(['otp_hash' => Hash::make('123456')]);
        $this->post('/admin/authentication/otp-verification', ['otp' => '123456'])->assertRedirect('/admin/dashboard/owner-dashboard');
        $this->assertAuthenticatedAs($owner);
        $this->assertSame(1, DB::table('audit_logs')->where('business_id', $business->id)->where('event', 'auth.signed_in.website')->count());
        $this->assertSame(0, DB::table('audit_logs')->where('business_id', $elsewhere)->count());

        $this->withSession(['active_business_id' => $business->id])->get(route('admin.integrations-system.activity-log'))->assertOk()
            ->assertSeeInOrder(['Signed in on the website', 'Signed up and created the business'])->assertSee('Sign-ins and sign-up');
        $this->withSession(['active_business_id' => $business->id])->get(route('admin.integrations-system.activity-log', ['kind' => 'access']))->assertOk()
            ->assertSee('Signed in on the website')->assertSee('Signed up and created the business');
        $this->withSession(['active_business_id' => $business->id])->get(route('admin.integrations-system.activity-log', ['kind' => 'leads']))->assertOk()
            ->assertDontSee('Signed in on the website');
    }

    public function test_revoked_browser_session_is_blocked_immediately(): void
    {
        $user = $this->user();
        $token = hash('sha256', 'known-session');
        DB::table('user_sessions')->insert(['user_id' => $user->id, 'token_id' => $token, 'platform' => 'web', 'last_activity_at' => now(), 'expires_at' => now()->addHour(), 'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs($user)->withSession(['web_session_token' => $token]);
        DB::table('user_sessions')->where('token_id', $token)->update(['revoked_at' => now()]);
        $this->get('/app')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_two_factor_recovery_code_is_single_use(): void
    {
        $user = $this->user();
        $service = app(WebAuthenticationService::class);
        $setup = $service->beginTwoFactor($user);
        $user->forceFill(['two_factor_confirmed_at' => now()])->save();
        $code = $setup['recovery_codes'][0];
        $this->assertTrue($service->verifySecondFactor($user->fresh(), $code));
        $this->assertFalse($service->verifySecondFactor($user->fresh(), $code));
    }

    public function test_registration_flow_uses_static_otp_in_local_or_testing(): void
    {
        config()->set('auth_otp.temporary_enabled', true);
        config()->set('auth_otp.temporary_code', '123456');

        $this->post('/admin/registration-onboarding/registration-start', ['accept_terms' => '1', 
            'name' => 'Static OTP User',
            'email' => 'static-otp@example.test',
        ])->assertRedirect('/admin/registration-onboarding/verify-email-and-mobile')
            ->assertSessionHas('debug_registration_otps', ['email' => '123456']);

        $user = User::where('email', 'static-otp@example.test')->firstOrFail();

        // Check that verifyForm pre-populates or passes staticOtp
        $this->withSession(['registration_user_id' => $user->id])
            ->get('/admin/registration-onboarding/verify-email-and-mobile')
            ->assertOk()
            ->assertSee('123456');

        // Verify directly using static OTP 123456
        $this->withSession(['registration_user_id' => $user->id])
            ->post('/admin/registration-onboarding/verify-email-and-mobile', [
                'channel' => 'email',
                'otp' => '123456',
            ])->assertRedirect('/admin/registration-onboarding/organization-setup');

        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    private function user(array $extra = []): User
    {
        return User::create(array_merge(['public_id' => (string) Str::ulid(), 'name' => 'Phase One User', 'email' => Str::lower((string) Str::ulid()).'@example.test', 'mobile_country_code' => '+91', 'mobile' => null, 'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active', 'onboarding_completed_at' => now()], $extra));
    }
}
