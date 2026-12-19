<?php

namespace Tests\Feature\Endpoints;

use Database\Seeders\DatabaseSeeder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class RegistrationFlowCompatibilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_mobile_app_registration_payload_completes_onboarding(): void
    {
        $email = 'mobile-flow@example.test';
        $mobile = '7574748383';

        $start = $this->postJson('/api/v1/auth/register/start', [
            'name' => 'Nitesh',
            'email' => $email,
            'mobile_country_code' => '+91',
            'mobile' => $mobile,
            'terms_accepted' => true,
        ])->assertCreated();

        $registrationToken = $start->json('data.registration_token');

        DB::table('otp_requests')
            ->whereIn('destination', [$email, '+91'.$mobile])
            ->update(['otp_hash' => Hash::make('123456')]);

        $this->postJson('/api/v1/auth/register/verify-mobile', [
            'registration_token' => $registrationToken,
            'otp' => '123456',
        ])->assertOk();

        $this->putJson('/api/v1/auth/register/organization', [
            'registration_token' => $registrationToken,
            'business_name' => 'Apex Auto Services',
            'industry' => 'Retail & E-commerce',
            'team_size' => '1-10 Employees',
        ])->assertOk();

        $this->putJson('/api/v1/auth/register/customer-sources', [
            'registration_token' => $registrationToken,
            'sources' => ['WhatsApp Direct', 'Meta Ads (Facebook / IG)'],
        ])->assertOk();

        $this->putJson('/api/v1/auth/register/tools', [
            'registration_token' => $registrationToken,
            'tools' => ['ChatGPT / OpenAI', 'WhatsApp Business App'],
        ])->assertOk();

        $this->putJson('/api/v1/auth/register/discovery', [
            'registration_token' => $registrationToken,
            'source' => 'Instagram / Facebook Ad',
        ])->assertOk();

        $this->putJson('/api/v1/auth/register/role', [
            'registration_token' => $registrationToken,
            'role' => 'owner',
        ])->assertOk();

        $complete = $this->postJson('/api/v1/auth/register/complete', [
            'registration_token' => $registrationToken,
        ])
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.status', 'active')
            ->assertJsonPath('data.business.status', 'active')
            ->assertJsonStructure(['data' => ['user', 'business', 'access_token', 'refresh_token']]);

        $this->assertNotEmpty($complete->json('data.access_token'));
        $this->assertNotEmpty($complete->json('data.refresh_token'));
        $this->assertDatabaseHas('users', [
            'email' => $email,
            'status' => 'active',
        ]);
        $this->assertDatabaseHas('businesses', [
            'name' => 'Apex Auto Services',
            'status' => 'active',
        ]);
        // The new business's Activity Log starts with the sign-up.
        $this->assertDatabaseHas('audit_logs', [
            'business_id' => DB::table('businesses')->where('name', 'Apex Auto Services')->value('id'),
            'user_id' => User::where('email', $email)->value('id'), 'event' => 'business.created', 'new_values' => '{"via":"app"}',
        ]);

        // Signing in on the app later is recorded there too.
        $user = User::where('email', $email)->firstOrFail();
        $login = $this->postJson('/api/v1/auth/login/request-otp', ['channel' => 'email', 'email' => $email])->assertOk();
        DB::table('otp_requests')->where('user_id', $user->id)->where('purpose', 'login')->update(['otp_hash' => Hash::make('123456')]);
        $this->postJson('/api/v1/auth/login/verify-otp', ['login_token' => $login->json('data.login_token'), 'otp' => '123456', 'device_uuid' => 'qa-device', 'platform' => 'android'])->assertOk();
        $this->assertDatabaseHas('audit_logs', ['business_id' => DB::table('businesses')->where('name', 'Apex Auto Services')->value('id'), 'user_id' => $user->id, 'event' => 'auth.signed_in.app']);
    }

    public function test_restarting_pending_registration_reuses_account_instead_of_server_error(): void
    {
        $payload = ['name' => 'Retry User', 'email' => 'retry@example.test', 'mobile_country_code' => '+91', 'mobile' => '7488542520', 'terms_accepted' => true];
        $first = $this->postJson('/api/v1/auth/register/start', $payload)->assertCreated();
        $second = $this->postJson('/api/v1/auth/register/start', $payload)->assertCreated();

        $this->assertSame(1, User::where('email', 'retry@example.test')->count());
        $this->assertNotSame($first->json('data.registration_token'), $second->json('data.registration_token'));
        $this->assertSame(1, DB::table('personal_access_tokens')->where('name', 'registration')->count());
    }

    public function test_registration_with_email_and_mobile_from_different_accounts_returns_conflict(): void
    {
        User::create(['public_id' => (string) Str::ulid(), 'name' => 'Email User', 'email' => 'split@example.test', 'mobile_country_code' => '+91', 'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'pending']);
        User::create(['public_id' => (string) Str::ulid(), 'name' => 'Mobile User', 'mobile_country_code' => '+91', 'mobile' => '7488542521', 'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'pending']);

        $this->postJson('/api/v1/auth/register/start', ['name' => 'Conflict', 'email' => 'split@example.test', 'mobile_country_code' => '+91', 'mobile' => '7488542521', 'terms_accepted' => true])->assertConflict();
    }

    public function test_review_account_edit_preserves_completed_onboarding_steps(): void
    {
        $email = 'review-edit@example.test';
        $mobile = '7488542522';
        $start = $this->postJson('/api/v1/auth/register/start', [
            'name' => 'Original Name',
            'email' => $email,
            'mobile_country_code' => '+91',
            'mobile' => $mobile,
            'terms_accepted' => true,
        ])->assertCreated();
        $registrationToken = $start->json('data.registration_token');

        DB::table('otp_requests')->where('destination', '+91'.$mobile)
            ->update(['otp_hash' => Hash::make('123456')]);
        $this->postJson('/api/v1/auth/register/verify-mobile', [
            'registration_token' => $registrationToken,
            'otp' => '123456',
        ])->assertOk();
        $this->putJson('/api/v1/auth/register/organization', [
            'registration_token' => $registrationToken,
            'business_name' => 'Review Business',
            'industry' => 'Retail & E-commerce',
            'team_size' => '2-10',
        ])->assertOk();
        $this->putJson('/api/v1/auth/register/role', [
            'registration_token' => $registrationToken,
            'role' => 'Owner / Founder',
        ])->assertOk();

        $this->putJson('/api/v1/auth/register/account', [
            'registration_token' => $registrationToken,
            'name' => 'Edited Name',
            'email' => $email,
            'mobile_country_code' => '+91',
            'mobile' => $mobile,
        ])
            ->assertOk()
            ->assertJsonPath('data.mobile_verified', true)
            ->assertJsonPath('data.email_verified', false)
            ->assertJsonPath('data.verification_requirement_met', true);

        $user = User::where('email', $email)->firstOrFail();
        $steps = json_decode((string) DB::table('registration_profiles')
            ->where('user_id', $user->id)->value('completed_steps'), true);

        $this->assertSame('Edited Name', $user->name);
        $this->assertSame('Review Business', data_get($steps, 'organization.organization_name'));
        $this->assertNotEmpty(data_get($steps, 'organization.business_category_id'));
        $this->assertNotEmpty(data_get($steps, 'role.company_role_id'));
    }
    public function test_mobile_app_login_payload_creates_session(): void
    {
        $user = User::create([
            'public_id' => (string) Str::ulid(),
            'name' => 'Nitesh',
            'email' => 'login-flow@example.test',
            'mobile_country_code' => '+91',
            'mobile' => '7574748383',
            'timezone' => 'Asia/Kolkata',
            'platform_role' => 'user',
            'status' => 'active',
        ]);

        $request = $this->postJson('/api/v1/auth/login/request-otp', [
            'channel' => 'mobile',
            'country_code' => '+91',
            'mobile' => '7574748383',
        ])
            ->assertOk()
            ->assertJsonPath('success', true);

        DB::table('otp_requests')
            ->where('user_id', $user->id)
            ->update(['otp_hash' => Hash::make('123456')]);

        $this->postJson('/api/v1/auth/login/verify-otp', [
            'login_token' => $request->json('data.login_token'),
            'otp' => '123456',
            'device_uuid' => 'test-device',
            'platform' => 'android',
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['user', 'access_token', 'refresh_token']]);
    }

    public function test_mobile_app_access_help_payload_is_accepted(): void
    {
        $this->postJson('/api/v1/auth/access-help', [
            'email' => 'help@example.test',
            'mobile' => '7574748383',
            'message' => 'Changed phone number and cannot receive OTP.',
        ])
            ->assertAccepted()
            ->assertJsonPath('data.submitted', true);
    }
}
