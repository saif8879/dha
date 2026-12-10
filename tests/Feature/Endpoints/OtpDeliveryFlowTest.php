<?php

namespace Tests\Feature\Endpoints;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class OtpDeliveryFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        config()->set('auth_otp.delivery_mode', 'provider');
        config()->set('auth_otp.temporary_enabled', true);
        config()->set('auth_otp.temporary_code', '123456');
        config()->set('services.sendgrid.key', 'test-sendgrid-key');
        config()->set('services.hspsms', [
            'url' => 'https://sms.test/sendSMS',
            'username' => 'test-user',
            'api_key' => 'test-key',
            'sender' => 'DHANOD',
            'type' => 'TRANS',
        ]);
        Http::preventStrayRequests();
    }

    public function test_registration_dispatches_only_sms_without_leaking_code(): void
    {
        Http::fake([
            'https://api.sendgrid.com/*' => Http::response('', 202),
            'https://sms.test/*' => Http::response([
                ['responseCode' => 'Message SuccessFully Submitted'], ['msgid' => 'sms-registration-fixture'],
            ]),
        ]);

        $response = $this->postJson('/api/v1/auth/register/start', [
            'name' => 'Provider Test',
            'email' => 'provider@example.test',
            'mobile_country_code' => '+91',
            'mobile' => '9000000001',
            'terms_accepted' => true,
        ])->assertCreated();

        $this->assertStringNotContainsString('123456', $response->getContent());
        Http::assertSentCount(1);
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'sendgrid.com'));
        Http::assertSent(fn ($request) => str_contains($request->url(), 'sms.test')
            && $request['sendername'] === 'DHANOD'
            && $request['numbers'] === '9000000001'
            && $request['smstype'] === 'TRANS'
            && $request['message'] === 'Your Dhanode login OTP is 123456. Valid for 5 minutes. Anyone asking you for this code is trying to enter your account. Do not share it. - Dhanode');
    }

    public function test_registration_still_sends_sms_when_email_provider_fails(): void
    {
        Http::fake([
            'api.sendgrid.com/*' => Http::response('', 401),
            'sms.test/*' => Http::response(['ErrorCode' => '000', 'ErrorMessage' => 'Success']),
        ]);

        $start = $this->postJson('/api/v1/auth/register/start', $this->registrationPayload())
            ->assertCreated()
            ->assertJsonMissingPath('data.otp_delivery.email')
            ->assertJsonPath('data.otp_delivery.mobile', 'sent');

        $this->assertDatabaseMissing('otp_requests', ['channel' => 'email']);
        Http::assertSentCount(1);
        $this->postJson('/api/v1/auth/register/verify-mobile', [
            'registration_token' => $start->json('data.registration_token'), 'otp' => '123456',
        ])->assertOk()->assertJsonPath('data.verification_requirement_met', true);
    }

    public function test_registration_resend_defaults_to_mobile_sms(): void
    {
        Http::fake(['sms.test/*' => Http::response([
            ['responseCode' => 'Message SuccessFully Submitted'], ['msgid' => 'sms-resend-fixture'],
        ])]);

        $start = $this->postJson('/api/v1/auth/register/start', $this->registrationPayload())->assertCreated();
        $this->travel(61)->seconds();
        $this->postJson('/api/v1/auth/register/resend-otp', [
            'registration_token' => $start->json('data.registration_token'),
        ])->assertOk();

        Http::assertSentCount(2);
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'sendgrid.com'));
        $this->assertDatabaseCount('otp_requests', 2);
        $this->assertDatabaseMissing('otp_requests', ['channel' => 'email']);
        $this->postJson('/api/v1/auth/register/verify-mobile', [
            'registration_token' => $start->json('data.registration_token'), 'otp' => '123456',
        ])->assertOk()->assertJsonPath('data.mobile_verified', true);
    }

    public function test_mobile_login_dispatches_the_accepted_hsp_template_without_email(): void
    {
        User::create([
            'public_id' => (string) Str::ulid(), 'name' => 'SMS Login',
            'email' => 'sms-login@example.test', 'mobile_country_code' => '+91', 'mobile' => '9000000002',
            'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active',
        ]);
        Http::fake(['sms.test/*' => Http::response([
            ['responseCode' => 'Message SuccessFully Submitted'], ['msgid' => 'sms-login-fixture'],
        ])]);

        $this->postJson('/api/v1/auth/login/request-otp', [
            'channel' => 'mobile', 'country_code' => '+91', 'mobile' => '9000000002',
        ])->assertOk()->assertJsonPath('data.current_method', 'mobile');

        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request['numbers'] === '9000000002'
            && $request['sendername'] === 'DHANOD'
            && str_contains($request['message'], 'Your Dhanode login OTP is 123456.'));
        $this->assertDatabaseHas('otp_requests', ['channel' => 'mobile', 'purpose' => 'login']);
        $this->assertDatabaseMissing('otp_requests', ['channel' => 'email']);
    }

    public function test_sms_failure_is_reported_and_registration_can_retry_without_email(): void
    {
        Http::fake([
            'api.sendgrid.com/*' => Http::response('', 202),
            'sms.test/*' => Http::sequence()
                ->push(['ErrorCode' => '105', 'ErrorMessage' => 'Template mismatch'])
                ->push(['error_code' => 0, 'message' => 'Accepted']),
        ]);

        $this->postJson('/api/v1/auth/register/start', $this->registrationPayload())
            ->assertStatus(503);

        $this->assertDatabaseMissing('otp_requests', ['channel' => 'mobile']);
        $this->assertDatabaseCount('personal_access_tokens', 0);

        $start = $this->postJson('/api/v1/auth/register/start', $this->registrationPayload())
            ->assertCreated()->assertJsonPath('data.otp_delivery.mobile', 'sent');
        $this->postJson('/api/v1/auth/register/verify-mobile', [
            'registration_token' => $start->json('data.registration_token'), 'otp' => '123456',
        ])->assertOk();
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'sendgrid.com'));
    }

    public function test_registration_reports_failure_when_no_code_was_sent_and_allows_retry(): void
    {
        Http::fake([
            'api.sendgrid.com/*' => Http::sequence()->push('', 401)->push('', 401)->push('', 202),
            'sms.test/*' => Http::sequence()->push('Invalid API key')->push('success'),
        ]);

        $this->postJson('/api/v1/auth/register/start', $this->registrationPayload())
            ->assertStatus(503)
            ->assertJsonPath('message', 'Unable to deliver OTP right now. Please try again.');
        $this->assertDatabaseCount('otp_requests', 0);
        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->postJson('/api/v1/auth/register/start', $this->registrationPayload())->assertCreated();
    }

    public function test_mobile_only_registration_reports_sms_provider_failure(): void
    {
        Http::fake(['sms.test/*' => Http::response('Invalid sender')]);
        $payload = $this->registrationPayload();
        unset($payload['email']);

        $this->postJson('/api/v1/auth/register/start', $payload)->assertStatus(503);
        $this->assertDatabaseCount('otp_requests', 0);
        $this->assertDatabaseCount('personal_access_tokens', 0);
        Http::assertSentCount(1);
    }

    public function test_email_only_api_registration_remains_supported(): void
    {
        Http::fake(['api.sendgrid.com/*' => Http::response('', 202)]);
        $payload = $this->registrationPayload();
        unset($payload['mobile']);
        $start = $this->postJson('/api/v1/auth/register/start', $payload)
            ->assertCreated()->assertJsonPath('data.otp_delivery.email', 'sent');
        $this->postJson('/api/v1/auth/register/verify-email', [
            'registration_token' => $start->json('data.registration_token'), 'otp' => '123456',
        ])->assertOk();
        Http::assertSentCount(1);
    }

    public function test_editing_unverified_registration_keeps_sms_as_the_channel(): void
    {
        Http::fake([
            'sms.test/*' => Http::response('success'),
            'api.sendgrid.com/*' => Http::response('', 401),
        ]);
        $payload = $this->registrationPayload();
        $start = $this->postJson('/api/v1/auth/register/start', $payload)->assertCreated();
        $this->travel(61)->seconds();
        $payload['email'] = 'updated@example.test';
        $payload['registration_token'] = $start->json('data.registration_token');
        $this->putJson('/api/v1/auth/register/account', $payload)->assertOk()
            ->assertJsonPath('data.email_verified', false);
        $this->postJson('/api/v1/auth/register/verify-mobile', [
            'registration_token' => $payload['registration_token'], 'otp' => '123456',
        ])->assertOk();
        Http::assertSentCount(2);
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'sendgrid.com'));
    }

    private function registrationPayload(): array
    {
        return ['name' => 'Delivery Test', 'email' => 'delivery@example.test',
            'mobile_country_code' => '+91', 'mobile' => '9000000001', 'terms_accepted' => true];
    }

    public function test_registration_cannot_complete_before_required_steps(): void
    {
        config()->set('auth_otp.delivery_mode', 'log');

        $start = $this->postJson('/api/v1/auth/register/start', [
            'name' => 'Incomplete Test',
            'email' => 'incomplete@example.test',
            'mobile_country_code' => '+91',
            'terms_accepted' => true,
        ])->assertCreated();

        $this->postJson('/api/v1/auth/register/complete', [
            'registration_token' => $start->json('data.registration_token'),
        ])->assertUnprocessable();
    }
}
