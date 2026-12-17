<?php

namespace Tests\Feature;

use App\Actions\Tenant\CreateBusinessAction;
use App\Models\User;
use App\Services\Auth\GoogleSignIn;
use App\Services\Auth\OtpDeliveryService;
use App\Services\Auth\WebAuthenticationService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\WebParityStagingSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Mockery;
use Tests\TestCase;

/**
 * Google sign-in for existing email-code users and brand-new users.
 * The eight scenarios of the Google sign-in fix, plus the account-takeover guards.
 */
class GoogleSignInTest extends TestCase
{
    use RefreshDatabase;

    private const LOGIN = '/login';

    private const DASHBOARD = '/admin/dashboard/owner-dashboard';

    private const OTP_PAGE = '/admin/authentication/otp-verification';

    /** What Google's userinfo answers; "sub" is Google's stable account id. */
    private array $profile = [];

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        // The first fake registered for a URL wins, so the profile is read when Google is called.
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'private-access', 'scope' => 'openid email profile']),
            'https://openidconnect.googleapis.com/v1/userinfo' => fn () => Http::response($this->profile + ['email_verified' => true]),
        ]);
        $this->seed(DatabaseSeeder::class);
        config(['google.login.client_id' => 'login-client', 'google.login.client_secret' => 'test-secret']);
    }

    private function google(array $profile): void
    {
        $this->profile = $profile;
    }

    /** Clicks "Continue with Google" and comes back from Google. */
    private function continueWithGoogle(): TestResponse
    {
        $location = $this->get('/auth/google/login')->assertRedirect()->headers->get('Location');
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        $this->assertSame('openid email profile', $query['scope']);

        return $this->get('/auth/google/callback?code=test-code&state='.$query['state']);
    }

    private function account(string $email, array $attributes = []): User
    {
        $user = User::create($attributes + [
            'public_id' => (string) Str::ulid(), 'name' => 'Existing Person', 'email' => $email,
            'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active', 'onboarding_completed_at' => now(),
        ]);
        app(CreateBusinessAction::class)->execute($user->id, ['name' => 'Existing Shop', 'category_id' => DB::table('business_categories')->value('id')]);

        return $user;
    }

    private function deliverCodes(int $times): void
    {
        $delivery = Mockery::mock(OtpDeliveryService::class);
        $delivery->shouldReceive('send')->times($times);
        $this->app->instance(OtpDeliveryService::class, $delivery);
    }

    private function enterEmailCode(User $user): TestResponse
    {
        DB::table('otp_requests')->where('user_id', $user->id)->update(['otp_hash' => Hash::make('123456')]);

        return $this->post(self::OTP_PAGE, ['otp' => '123456']);
    }

    // 1. ------------------------------------------------------------------------------------------

    public function test_an_existing_email_code_user_signs_in_with_google_to_the_same_account(): void
    {
        // Signed up with a mobile number, so only the mobile was verified; signs in with email codes.
        $user = $this->account('otp.person@gmail.com', ['mobile' => '9000000101', 'mobile_verified_at' => now()]);
        $this->deliverCodes(1);
        $this->post(self::LOGIN, ['login' => 'otp.person@gmail.com'])->assertRedirect(self::OTP_PAGE);
        $this->enterEmailCode($user)->assertRedirect(self::DASHBOARD);
        $this->assertNotNull($user->fresh()->email_verified_at, 'An email code proves the address, so it is verified now.');
        $this->post('/logout')->assertRedirect(self::LOGIN);
        $users = User::count();

        $this->google(['sub' => 'google-otp-person', 'email' => 'OTP.Person@gmail.com', 'name' => 'Someone Else']);
        $this->continueWithGoogle()->assertRedirect(self::DASHBOARD)->assertSessionHas('web_session_token');

        $this->assertAuthenticatedAs($user);
        $this->assertSame($users, User::count());
        $this->assertSame('Existing Person', $user->fresh()->name, 'The Google name never replaces the account name.');
        $this->assertDatabaseHas('user_oauth_identities', ['user_id' => $user->id, 'provider' => 'google', 'provider_user_id' => 'google-otp-person', 'email' => 'otp.person@gmail.com']);
        $this->assertSame(1, DB::table('otp_requests')->where('user_id', $user->id)->count(), 'Google sends no code.');
    }

    // 2. ------------------------------------------------------------------------------------------

    public function test_a_new_user_gets_a_ready_account_with_consent_and_lands_on_the_dashboard(): void
    {
        $this->google(['sub' => 'google-new', 'email' => 'new.person@gmail.com', 'name' => 'New Person']);
        $this->continueWithGoogle()->assertRedirect(self::DASHBOARD);

        $user = User::where('email', 'new.person@gmail.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame(['New Person', 'active', 'user'], [$user->name, $user->status, $user->platform_role]);
        $this->assertNotNull($user->email_verified_at);
        $this->assertNotNull($user->onboarding_completed_at);
        // The 18+ / Terms / Privacy confirmation shown next to the button, stored on the account.
        $this->assertNotNull($user->terms_accepted_at);
        $this->assertSame(config('legal.version'), $user->terms_version);
        $this->assertSame('google_oauth', $user->terms_accepted_via);

        $business = DB::table('businesses')->where('owner_user_id', $user->id)->first();
        $this->assertSame("New Person's Business", $business->name);
        $owner = DB::table('roles')->whereNull('business_id')->where('code', 'business_owner')->value('id');
        $this->assertDatabaseHas('business_user', ['business_id' => $business->id, 'user_id' => $user->id, 'role_id' => $owner, 'employment_status' => 'active', 'is_primary' => 1]);
        $this->assertDatabaseHas('credit_wallets', ['business_id' => $business->id, 'balance' => 0]);
        $this->assertNotNull(DB::table('registration_profiles')->where('user_id', $user->id)->value('completed_at'));
        $this->assertDatabaseHas('user_oauth_identities', ['user_id' => $user->id, 'provider_user_id' => 'google-new']);
        $this->assertDatabaseCount('otp_requests', 0);

        // No sign-up page, no code page, no onboarding screen: the dashboard opens.
        $this->get(self::DASHBOARD)->assertOk();
    }

    public function test_the_sign_in_and_sign_up_pages_offer_google_with_the_consent_notice(): void
    {
        foreach ([self::LOGIN, '/admin/registration-onboarding/registration-start'] as $page) {
            $this->get($page)->assertOk()->assertSee('Continue with Google')
                ->assertSee('you confirm you are 18 or older and agree to the')
                ->assertSee(route('website.terms'))->assertSee(route('website.privacy'));
        }
    }

    // 3. ------------------------------------------------------------------------------------------

    public function test_a_returning_google_user_gets_the_same_account_and_keeps_the_first_consent(): void
    {
        $this->google(['sub' => 'google-back', 'email' => 'back@gmail.com', 'name' => 'Back Again']);
        $this->continueWithGoogle()->assertRedirect(self::DASHBOARD);
        $user = User::where('email', 'back@gmail.com')->firstOrFail();
        $first = now()->subMonth()->startOfSecond();
        $user->forceFill(['terms_accepted_at' => $first, 'terms_version' => '0.9'])->save();
        $this->post('/logout');

        $this->travel(5)->minutes();
        $this->continueWithGoogle()->assertRedirect(self::DASHBOARD);

        $this->assertAuthenticatedAs($user);
        $this->assertSame(1, User::where('email', 'back@gmail.com')->count());
        $this->assertSame(1, DB::table('businesses')->where('owner_user_id', $user->id)->count(), 'No second business.');
        $this->assertDatabaseCount('user_oauth_identities', 1);
        $this->assertEquals($first, $user->fresh()->terms_accepted_at);
        $this->assertSame('0.9', $user->fresh()->terms_version);
        $this->assertTrue(now()->subMinute()->lessThan(DB::table('user_oauth_identities')->value('last_used_at')));
    }

    // 4. ------------------------------------------------------------------------------------------

    public function test_an_unverified_google_email_gets_a_clear_error_and_no_account(): void
    {
        $this->google(['sub' => 'google-unverified', 'email' => 'unverified@gmail.com', 'email_verified' => false]);
        $this->continueWithGoogle()->assertRedirect(self::LOGIN)->assertSessionHas('google_error', GoogleSignIn::UNVERIFIED);

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'unverified@gmail.com']);
        $this->assertDatabaseCount('user_oauth_identities', 0);
        $this->get(self::LOGIN)->assertSee(GoogleSignIn::UNVERIFIED);
    }

    // 5. ------------------------------------------------------------------------------------------

    public function test_a_repeated_callback_or_retry_never_creates_a_second_account(): void
    {
        $this->google(['sub' => 'google-twice', 'email' => 'twice@gmail.com', 'name' => 'Twice']);
        $location = $this->get('/auth/google/login')->headers->get('Location');
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        $callback = '/auth/google/callback?code=test-code&state='.$query['state'];
        $this->get($callback)->assertRedirect(self::DASHBOARD);
        $this->get($callback)->assertRedirect(); // signed in already: the guest-only callback sends them on
        $this->assertSame(1, User::where('email', 'twice@gmail.com')->count());

        // A retry that reaches the service again (another tab, a second request) signs in to the same account.
        $account = ['sub' => 'google-twice', 'email' => 'twice@gmail.com', 'hd' => null, 'email_verified' => true, 'name' => 'Twice'];
        $first = app(GoogleSignIn::class)->resolve($account);
        $second = app(GoogleSignIn::class)->resolve($account);
        $this->assertSame('login', $second['status']);
        $this->assertTrue($first['user']->is($second['user']));
        $this->assertSame(1, User::where('email', 'twice@gmail.com')->count());
        $this->assertDatabaseCount('user_oauth_identities', 1);
        $this->assertSame(1, DB::table('businesses')->where('owner_user_id', $first['user']->id)->count());
    }

    public function test_the_database_refuses_duplicate_accounts_and_duplicate_google_links(): void
    {
        $user = $this->account('unique@gmail.com', ['email_verified_at' => now()]);
        DB::table('user_oauth_identities')->insert(['user_id' => $user->id, 'provider' => 'google', 'provider_user_id' => 'sub-1', 'created_at' => now(), 'updated_at' => now()]);

        $attempts = [
            // Same email with other capital letters.
            fn () => DB::table('users')->insert(['public_id' => (string) Str::ulid(), 'name' => 'Copy', 'email' => 'UNIQUE@gmail.com', 'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active']),
            // The same Google account for another user.
            fn () => DB::table('user_oauth_identities')->insert(['user_id' => $this->account('other@gmail.com')->id, 'provider' => 'google', 'provider_user_id' => 'sub-1', 'created_at' => now(), 'updated_at' => now()]),
            // A second Google account for the same user.
            fn () => DB::table('user_oauth_identities')->insert(['user_id' => $user->id, 'provider' => 'google', 'provider_user_id' => 'sub-2', 'created_at' => now(), 'updated_at' => now()]),
        ];
        foreach ($attempts as $index => $attempt) {
            try {
                DB::transaction($attempt);
                $this->fail("Attempt $index should break a unique key.");
            } catch (UniqueConstraintViolationException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    // 6. ------------------------------------------------------------------------------------------

    public function test_an_account_with_an_unverified_email_confirms_one_code_then_google_is_linked(): void
    {
        // Signed up with mobile only verified, never signed in with an email code.
        $user = $this->account('mobile.first@gmail.com', ['mobile' => '9000000102', 'mobile_verified_at' => now()]);
        $this->deliverCodes(1);
        $this->google(['sub' => 'google-mobile-first', 'email' => 'mobile.first@gmail.com', 'name' => 'Mobile First']);

        $this->continueWithGoogle()->assertRedirect(self::OTP_PAGE)->assertSessionHas('status');
        $this->assertGuest();
        $this->assertDatabaseCount('user_oauth_identities', 0);

        $this->enterEmailCode($user)->assertRedirect(self::DASHBOARD);
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertDatabaseHas('user_oauth_identities', ['user_id' => $user->id, 'provider_user_id' => 'google-mobile-first']);

        // From now on Google signs in directly (the mock allows only the one code above).
        $this->post('/logout');
        $this->continueWithGoogle()->assertRedirect(self::DASHBOARD);
        $this->assertAuthenticatedAs($user);
    }

    public function test_google_cannot_take_over_an_account_it_does_not_own(): void
    {
        // An address outside Gmail / Workspace: Google is not the authority for it.
        $outside = $this->account('person@outside-mail.test', ['email_verified_at' => now()]);
        $this->google(['sub' => 'google-outside', 'email' => 'person@outside-mail.test']);
        $this->continueWithGoogle()->assertRedirect(self::LOGIN)->assertSessionHas('google_error', GoogleSignIn::NOT_AUTHORITATIVE);
        $this->google(['sub' => 'google-outside-new', 'email' => 'new@outside-mail.test']);
        $this->continueWithGoogle()->assertSessionHas('google_error', GoogleSignIn::NOT_AUTHORITATIVE);
        $this->assertDatabaseMissing('users', ['email' => 'new@outside-mail.test']);

        // An account already linked to another Google account.
        $linked = $this->account('linked@gmail.com', ['email_verified_at' => now()]);
        DB::table('user_oauth_identities')->insert(['user_id' => $linked->id, 'provider' => 'google', 'provider_user_id' => 'google-original', 'created_at' => now(), 'updated_at' => now()]);
        $this->google(['sub' => 'google-imposter', 'email' => 'linked@gmail.com']);
        $this->continueWithGoogle()->assertSessionHas('google_error', GoogleSignIn::OTHER_GOOGLE);

        // A code offer for one account is never used to link another.
        $other = $this->account('someone@gmail.com', ['email_verified_at' => now()]);
        $this->withSession(['google_link' => ['user_id' => $outside->id, 'sub' => 'google-x', 'email' => 'person@outside-mail.test', 'until' => now()->addMinutes(5)->timestamp]]);
        $this->deliverCodes(1);
        $this->post(self::LOGIN, ['login' => 'someone@gmail.com']);
        $this->enterEmailCode($other)->assertRedirect(self::DASHBOARD);

        $this->assertDatabaseMissing('user_oauth_identities', ['provider_user_id' => 'google-x']);
        $this->assertDatabaseMissing('user_oauth_identities', ['provider_user_id' => 'google-outside']);
        $this->assertDatabaseMissing('user_oauth_identities', ['provider_user_id' => 'google-imposter']);
    }

    public function test_a_half_finished_sign_up_is_completed_without_keeping_contacts_nobody_verified(): void
    {
        // Someone typed this Gmail address with their own mobile number and never verified the email.
        $pending = User::create(['public_id' => (string) Str::ulid(), 'name' => 'Typed By Someone', 'email' => 'half@gmail.com', 'mobile' => '9000000103',
            'mobile_verified_at' => now(), 'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'pending']);
        DB::table('registration_profiles')->insert(['user_id' => $pending->id, 'organization_name' => 'Not Theirs', 'onboarding_step' => 3, 'created_at' => now(), 'updated_at' => now()]);
        $this->google(['sub' => 'google-half', 'email' => 'half@gmail.com', 'name' => 'Real Owner']);

        $this->continueWithGoogle()->assertRedirect(self::DASHBOARD);

        $user = $pending->fresh();
        $this->assertAuthenticatedAs($user);
        $this->assertSame(1, User::where('email', 'half@gmail.com')->count());
        $this->assertSame(['Real Owner', 'active', null, null], [$user->name, $user->status, $user->mobile, $user->mobile_verified_at]);
        $this->assertSame('google_oauth', $user->terms_accepted_via);
        $this->assertSame("Real Owner's Business", DB::table('businesses')->where('owner_user_id', $user->id)->value('name'));
    }

    public function test_suspended_platform_and_two_step_accounts_are_refused_with_a_reason(): void
    {
        $user = $this->account('guarded@gmail.com', ['email_verified_at' => now()]);
        $this->google(['sub' => 'google-guarded', 'email' => 'guarded@gmail.com']);
        foreach ([[['two_factor_confirmed_at' => now()], GoogleSignIn::TWO_FACTOR],
            [['two_factor_confirmed_at' => null, 'status' => 'suspended'], GoogleSignIn::UNAVAILABLE],
            [['status' => 'active', 'platform_role' => 'super_admin'], GoogleSignIn::UNAVAILABLE]] as [$changes, $message]) {
            $user->forceFill($changes)->save();
            $this->continueWithGoogle()->assertRedirect(self::LOGIN)->assertSessionHas('google_error', $message);
            $this->assertGuest();
        }
        $this->assertDatabaseCount('user_oauth_identities', 0);
    }

    // 7. ------------------------------------------------------------------------------------------

    public function test_subscription_credits_content_and_settings_stay_exactly_as_they_were(): void
    {
        $this->seed(WebParityStagingSeeder::class);
        $owner = User::where('email', 'parity.owner@example.test')->firstOrFail();
        $business = DB::table('businesses')->where('slug', 'web-parity-north')->value('id');
        $plan = DB::table('plans')->value('id');
        $provider = DB::table('ai_providers')->value('id');
        $model = DB::table('ai_models')->value('id');
        $this->assertNotNull($plan);
        $this->assertNotNull($model);
        DB::table('credit_wallets')->insert(['business_id' => $business, 'balance' => 750, 'reserved_balance' => 0, 'lifetime_purchased' => 1000, 'lifetime_consumed' => 250, 'version' => 3, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('subscriptions')->insert(['public_id' => (string) Str::ulid(), 'business_id' => $business, 'plan_id' => $plan, 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('ai_generations')->insert(['public_id' => (string) Str::ulid(), 'business_id' => $business, 'provider_id' => $provider, 'model_id' => $model, 'generation_type' => 'image', 'status' => 'completed', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('user_ui_preferences')->insert(['user_id' => $owner->id, 'layout_density' => 'compact', 'sidebar_mode' => 'collapsed', 'theme' => 'dark', 'created_at' => now(), 'updated_at' => now()]);
        $snapshot = fn (): array => [
            'user' => Str::of(json_encode(DB::table('users')->where('id', $owner->id)->first()))->toString(),
            'wallet' => DB::table('credit_wallets')->where('business_id', $business)->first(),
            'subscription' => DB::table('subscriptions')->where('business_id', $business)->first(),
            'content' => DB::table('ai_generations')->where('business_id', $business)->get(),
            'settings' => DB::table('user_ui_preferences')->where('user_id', $owner->id)->first(),
            'memberships' => DB::table('business_user')->where('user_id', $owner->id)->orderBy('id')->get(),
            'businesses' => DB::table('businesses')->orderBy('id')->get(),
        ];
        $before = $snapshot();
        $users = User::count();

        $this->google(['sub' => 'google-parity', 'email' => 'parity.owner@example.test', 'hd' => 'example.test']);
        $this->continueWithGoogle()->assertRedirect(self::DASHBOARD);

        $this->assertAuthenticatedAs($owner);
        $this->assertSame($users, User::count());
        $after = $snapshot();
        // Signing in only moves the last-sign-in time.
        $strip = fn (string $json): array => array_diff_key(json_decode($json, true), array_flip(['last_login_at', 'last_login_ip', 'updated_at']));
        $this->assertSame($strip($before['user']), $strip($after['user']));
        unset($before['user'], $after['user']);
        $this->assertEquals($before, $after);
        $this->assertNull($owner->fresh()->terms_accepted_at, 'An existing account\'s consent record is never written by Google sign-in.');
    }

    // 8. ------------------------------------------------------------------------------------------

    public function test_signing_out_and_back_in_with_google_opens_a_new_session_for_the_same_account(): void
    {
        $this->google(['sub' => 'google-again', 'email' => 'again@gmail.com', 'name' => 'Again']);
        $this->continueWithGoogle()->assertRedirect(self::DASHBOARD);
        $user = User::where('email', 'again@gmail.com')->firstOrFail();

        $this->post('/logout')->assertRedirect(self::LOGIN);
        $this->assertGuest();
        $this->get(self::DASHBOARD)->assertRedirect(self::LOGIN);

        $this->continueWithGoogle()->assertRedirect(self::DASHBOARD);
        $this->assertAuthenticatedAs($user);
        $this->get(self::DASHBOARD)->assertOk();
        $this->assertSame(1, DB::table('user_sessions')->where('user_id', $user->id)->whereNotNull('revoked_at')->count());
        $this->assertSame(1, DB::table('user_sessions')->where('user_id', $user->id)->whereNull('revoked_at')->count());
        $this->assertSame(1, User::where('email', 'again@gmail.com')->count());
    }

    // Root cause -----------------------------------------------------------------------------------

    public function test_the_release_marks_emails_verified_only_where_a_code_to_that_address_was_entered(): void
    {
        $proven = $this->account('proven@gmail.com');
        $changed = $this->account('changed@gmail.com');
        $unproven = $this->account('unproven@gmail.com');
        $row = fn (User $user, string $destination, ?string $verified) => DB::table('otp_requests')->insert([
            'public_id' => (string) Str::ulid(), 'user_id' => $user->id, 'channel' => 'email', 'destination' => $destination,
            'purpose' => 'login', 'otp_hash' => 'x', 'verified_at' => $verified, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $row($proven, 'Proven@gmail.com', now()->subDay()->toDateTimeString());
        $row($changed, 'old-address@gmail.com', now()->subDay()->toDateTimeString());
        $row($unproven, 'unproven@gmail.com', null);

        (require database_path('migrations/2026_12_17_130100_mark_emails_verified_by_email_codes.php'))->up();

        $this->assertNotNull($proven->fresh()->email_verified_at);
        $this->assertNull($changed->fresh()->email_verified_at);
        $this->assertNull($unproven->fresh()->email_verified_at);
    }

    public function test_a_correct_code_marks_only_the_contact_it_was_sent_to(): void
    {
        $auth = app(WebAuthenticationService::class);
        $user = $this->account('contact@gmail.com', ['mobile' => '9000000104']);
        $auth->markContactVerified($user, 'email', 'someone-else@gmail.com');
        $auth->markContactVerified($user, 'mobile', '9000000999');
        $this->assertNull($user->fresh()->email_verified_at);
        $this->assertNull($user->fresh()->mobile_verified_at);

        $auth->markContactVerified($user, 'email', ' Contact@Gmail.com ');
        $auth->markContactVerified($user, 'mobile', '90000-00104');
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertNotNull($user->fresh()->mobile_verified_at);
    }
}
