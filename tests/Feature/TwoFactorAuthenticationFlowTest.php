<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TwoFactorAuthenticationFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_authenticator_qr_setup_activation_and_login_challenge_work_end_to_end(): void
    {
        $user = User::create(['public_id' => (string) Str::ulid(), 'name' => '2FA User', 'email' => 'two-factor@example.test', 'mobile_country_code' => '+91', 'mobile' => '9000000022', 'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active']);
        $token = $user->createToken('test')->plainTextToken;
        $setup = $this->withToken($token)->postJson('/api/v1/me/2fa/setup')->assertOk()->assertJsonStructure(['data' => ['secret', 'otpauth_url', 'recovery_codes']]);
        $secret = $setup->json('data.secret');
        $this->assertStringStartsWith('otpauth://totp/', $setup->json('data.otpauth_url'));
        $totp = (new Google2FA)->getCurrentOtp($secret);
        $this->withToken($token)->postJson('/api/v1/me/2fa/verify', ['code' => $totp])->assertOk()->assertJsonPath('data.enabled', true);

        $login = $this->postJson('/api/v1/auth/login/request-otp', ['channel' => 'email', 'email' => $user->email])->assertOk()->assertJsonPath('data.two_factor_required', true);
        DB::table('otp_requests')->where('user_id', $user->id)->where('purpose', 'login')->update(['otp_hash' => Hash::make('123456')]);
        $this->postJson('/api/v1/auth/login/verify-otp', ['login_token' => $login->json('data.login_token'), 'otp' => '123456', 'two_factor_code' => (new Google2FA)->getCurrentOtp($secret), 'device_uuid' => '2fa-device', 'platform' => 'android'])->assertOk()->assertJsonStructure(['data' => ['access_token', 'refresh_token']]);
    }

    public function test_enabled_account_cannot_login_without_authenticator_otp(): void
    {
        $google2fa = new Google2FA;
        $user = User::create(['public_id' => (string) Str::ulid(), 'name' => 'Protected User', 'email' => 'protected@example.test', 'mobile_country_code' => '+91', 'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active', 'two_factor_secret' => $google2fa->generateSecretKey(), 'two_factor_confirmed_at' => now()]);
        $login = $this->postJson('/api/v1/auth/login/request-otp', ['channel' => 'email', 'email' => $user->email])->assertOk();
        DB::table('otp_requests')->where('user_id', $user->id)->where('purpose', 'login')->update(['otp_hash' => Hash::make('123456')]);
        $this->postJson('/api/v1/auth/login/verify-otp', ['login_token' => $login->json('data.login_token'), 'otp' => '123456', 'device_uuid' => 'missing-2fa', 'platform' => 'android'])->assertUnprocessable();
        $this->assertDatabaseCount('user_sessions', 0);
    }

    public function test_cooldown_resumes_existing_otp_without_sending_or_extending_it(): void
    {
        $user = User::create(['public_id' => (string) Str::ulid(), 'name' => 'OTP User', 'email' => 'reuse@example.test', 'mobile_country_code' => '+91', 'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active']);
        $payload = ['channel' => 'email', 'email' => $user->email];
        $this->postJson('/api/v1/auth/login/request-otp', $payload)->assertOk();
        $row = DB::table('otp_requests')->where('user_id', $user->id)->first();
        DB::table('otp_requests')->where('id', $row->id)->update(['otp_hash' => Hash::make('123456')]);
        $resume = $this->postJson('/api/v1/auth/login/request-otp', $payload)->assertOk()->assertJsonPath('data.otp_reused', true);
        $this->assertSame(1, DB::table('otp_requests')->where('user_id', $user->id)->count());
        $this->assertSame($row->expires_at, DB::table('otp_requests')->where('id', $row->id)->value('expires_at'));
        $this->postJson('/api/v1/auth/login/verify-otp', ['login_token' => $resume->json('data.login_token'), 'otp' => '123456', 'device_uuid' => 'resume-device', 'platform' => 'android'])->assertOk();
    }

    public function test_new_app_otp_login_also_needs_the_authenticator_code_when_two_factor_is_on(): void
    {
        // SECURITY FIX: with two-factor on, an SMS/email OTP alone no longer logs in.
        $google2fa = new Google2FA;
        $secret = $google2fa->generateSecretKey();
        $user = User::create(['public_id' => (string) Str::ulid(), 'name' => 'OTP Choice User', 'email' => 'otp-choice@example.test', 'mobile_country_code' => '+91', 'mobile' => '9000000031', 'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active', 'two_factor_secret' => $secret, 'two_factor_confirmed_at' => now()]);
        $login = $this->postJson('/api/v1/auth/login/request-otp', ['channel' => 'email', 'email' => $user->email])
            ->assertOk()
            ->assertJsonPath('data.current_method', 'email')
            ->assertJsonPath('data.available_methods.0', 'email')
            ->assertJsonPath('data.available_methods.1', 'mobile')
            ->assertJsonPath('data.available_methods.2', 'authenticator');
        DB::table('otp_requests')->where('user_id', $user->id)->where('purpose', 'login')->update(['otp_hash' => Hash::make('123456')]);

        $this->postJson('/api/v1/auth/login/verify-otp', [
            'login_token' => $login->json('data.login_token'),
            'verification_method' => 'otp',
            'otp' => '123456',
            'device_uuid' => 'otp-choice-device',
            'platform' => 'android',
        ])->assertStatus(422);

        $this->postJson('/api/v1/auth/login/verify-otp', [
            'login_token' => $login->json('data.login_token'),
            'verification_method' => 'otp',
            'otp' => '123456',
            'two_factor_code' => $google2fa->getCurrentOtp($secret),
            'device_uuid' => 'otp-choice-device',
            'platform' => 'android',
        ])->assertOk()->assertJsonStructure(['data' => ['access_token', 'refresh_token']]);
    }

    public function test_new_app_can_login_with_authenticator_as_the_only_selected_method(): void
    {
        $google2fa = new Google2FA;
        $secret = $google2fa->generateSecretKey();
        $user = User::create(['public_id' => (string) Str::ulid(), 'name' => 'Authenticator Choice User', 'email' => 'auth-choice@example.test', 'mobile_country_code' => '+91', 'mobile' => '9000000032', 'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active', 'two_factor_secret' => $secret, 'two_factor_confirmed_at' => now()]);
        $login = $this->postJson('/api/v1/auth/login/request-otp', ['channel' => 'email', 'email' => $user->email])->assertOk();

        $this->postJson('/api/v1/auth/login/verify-otp', [
            'login_token' => $login->json('data.login_token'),
            'verification_method' => 'authenticator',
            'two_factor_code' => $google2fa->getCurrentOtp($secret),
            'device_uuid' => 'auth-choice-device',
            'platform' => 'android',
        ])->assertOk()->assertJsonStructure(['data' => ['access_token', 'refresh_token']]);
    }

    public function test_login_challenge_can_switch_from_email_to_registered_mobile(): void
    {
        $user = User::create(['public_id' => (string) Str::ulid(), 'name' => 'Channel Switch User', 'email' => 'channel-switch@example.test', 'mobile_country_code' => '+91', 'mobile' => '9000000033', 'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active']);
        $emailChallenge = $this->postJson('/api/v1/auth/login/request-otp', ['channel' => 'email', 'email' => $user->email])->assertOk();

        $mobileChallenge = $this->postJson('/api/v1/auth/login/request-otp', [
            'channel' => 'mobile',
            'login_token' => $emailChallenge->json('data.login_token'),
        ])->assertOk()
            ->assertJsonPath('data.current_method', 'mobile')
            ->assertJsonPath('data.masked_destinations.email', 'c***@example.test')
            ->assertJsonPath('data.masked_destinations.mobile', '*********0033');

        $this->assertNotSame($emailChallenge->json('data.login_token'), $mobileChallenge->json('data.login_token'));
        $this->postJson('/api/v1/auth/login/verify-otp', [
            'login_token' => $emailChallenge->json('data.login_token'),
            'verification_method' => 'otp',
            'otp' => '123456',
            'device_uuid' => 'old-challenge-device',
            'platform' => 'android',
        ])->assertUnauthorized();
    }

    public function test_android_trusted_device_refresh_is_valid_for_thirty_days_and_bound_to_that_device(): void
    {
        $now = now()->startOfSecond();
        Carbon::setTestNow($now);
        $user = User::create(['public_id' => (string) Str::ulid(), 'name' => 'Trusted Android User', 'email' => 'trusted-android@example.test', 'mobile_country_code' => '+91', 'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active']);
        $login = $this->postJson('/api/v1/auth/login/request-otp', ['channel' => 'email', 'email' => $user->email])->assertOk();
        DB::table('otp_requests')->where('user_id', $user->id)->where('purpose', 'login')->update(['otp_hash' => Hash::make('123456')]);

        $verified = $this->postJson('/api/v1/auth/login/verify-otp', [
            'login_token' => $login->json('data.login_token'),
            'verification_method' => 'otp',
            'otp' => '123456',
            'device_uuid' => 'trusted-android-device',
            'platform' => 'android',
            'trust_device' => true,
        ])->assertOk()
            ->assertJsonPath('data.trusted_device', true)
            ->assertJsonPath('data.trusted_device_until', $now->copy()->addDays(30)->toIso8601String());

        $refreshToken = $verified->json('data.refresh_token');
        $row = DB::table('api_refresh_tokens')->where('token_hash', hash('sha256', $refreshToken))->first();
        $this->assertSame('trusted-android-device', $row->device_name);
        $this->assertTrue(Carbon::parse($row->expires_at)->equalTo($now->copy()->addDays(30)));

        $rotated = $this->postJson('/api/v1/auth/token/refresh', [
            'refresh_token' => $refreshToken,
            'device_uuid' => 'trusted-android-device',
        ])->assertOk();
        $rotatedToken = $rotated->json('data.refresh_token');
        $rotatedRow = DB::table('api_refresh_tokens')->where('token_hash', hash('sha256', $rotatedToken))->first();
        $this->assertTrue(Carbon::parse($rotatedRow->expires_at)->equalTo($now->copy()->addDays(30)));

        $this->postJson('/api/v1/auth/token/refresh', [
            'refresh_token' => $rotatedToken,
            'device_uuid' => 'different-android-device',
        ])->assertUnauthorized();
        $this->assertNull(DB::table('api_refresh_tokens')->where('id', $rotatedRow->id)->value('revoked_at'));

        Carbon::setTestNow();
    }

    public function test_android_login_without_device_trust_does_not_create_a_thirty_day_session(): void
    {
        $now = now()->startOfSecond();
        Carbon::setTestNow($now);
        $user = User::create(['public_id' => (string) Str::ulid(), 'name' => 'Untrusted Android User', 'email' => 'untrusted-android@example.test', 'mobile_country_code' => '+91', 'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active']);
        $login = $this->postJson('/api/v1/auth/login/request-otp', ['channel' => 'email', 'email' => $user->email])->assertOk();
        DB::table('otp_requests')->where('user_id', $user->id)->where('purpose', 'login')->update(['otp_hash' => Hash::make('123456')]);

        $verified = $this->postJson('/api/v1/auth/login/verify-otp', [
            'login_token' => $login->json('data.login_token'),
            'verification_method' => 'otp',
            'otp' => '123456',
            'device_uuid' => 'untrusted-android-device',
            'platform' => 'android',
            'trust_device' => false,
        ])->assertOk()->assertJsonPath('data.trusted_device', false);

        $row = DB::table('api_refresh_tokens')->where('token_hash', hash('sha256', $verified->json('data.refresh_token')))->first();
        $this->assertTrue(Carbon::parse($row->expires_at)->equalTo($now->copy()->addHour()));

        Carbon::setTestNow();
    }
}
