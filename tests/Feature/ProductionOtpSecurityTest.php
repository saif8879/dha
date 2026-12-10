<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Auth\OtpDeliveryService;
use App\Services\Auth\WebAuthenticationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Mockery;
use Tests\TestCase;

class ProductionOtpSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function productionUser(): User
    {
        $this->app->instance('env', 'production');
        config(['auth_otp.temporary_enabled' => true, 'auth_otp.temporary_code' => '123456']);

        return User::create(['public_id' => (string) Str::ulid(), 'name' => 'OTP Test',
            'email' => 'otp-security@example.test', 'timezone' => 'Asia/Kolkata',
            'platform_role' => 'user', 'status' => 'pending']);
    }

    public function test_production_ignores_temporary_code_and_requires_the_issued_code(): void
    {
        $user = $this->productionUser();
        // Outside random_int's range: a deterministic assertion without flaky randomness checks.
        config(['auth_otp.temporary_code' => '000000']);
        $issued = null;
        $delivery = Mockery::mock(OtpDeliveryService::class);
        $delivery->shouldReceive('send')->once()->withArgs(function ($channel, $destination, $code, $purpose) use (&$issued) {
            $issued = $code;
            return $channel === 'email' && $purpose === 'login' && preg_match('/^[1-9][0-9]{5}$/', $code);
        });
        $service = new WebAuthenticationService($delivery);
        $result = $service->requestOtp($user, 'email', $user->email, 'login', Request::create('/login'));
        $this->assertNull($result['debug_otp']);
        $this->assertFalse($service->verifyOtp($user, 'login', '000000', 'email'));
        $this->assertTrue($service->verifyOtp($user, 'login', $issued, 'email'));
        $this->assertFalse($service->verifyOtp($user, 'login', $issued, 'email'));
    }

    public function test_static_code_cannot_bypass_missing_expired_or_exhausted_request(): void
    {
        $user = $this->productionUser();
        $service = app(WebAuthenticationService::class);
        $this->assertFalse($service->verifyOtp($user, 'login', '123456', 'email'));
        $id = DB::table('otp_requests')->insertGetId([
            'public_id' => (string) Str::ulid(), 'user_id' => $user->id, 'channel' => 'email',
            'destination' => $user->email, 'purpose' => 'login', 'otp_hash' => Hash::make('123456'),
            'attempts' => 0, 'max_attempts' => 5, 'expires_at' => now()->subMinute(),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->assertFalse($service->verifyOtp($user, 'login', '123456', 'email'));
        DB::table('otp_requests')->where('id', $id)->update(['expires_at' => now()->addMinutes(5), 'attempts' => 5]);
        $this->assertFalse($service->verifyOtp($user, 'login', '123456', 'email'));
    }

    public function test_registration_has_no_static_code_fallback(): void
    {
        $user = $this->productionUser();
        // Production env disables Laravel's automatic test-only CSRF exemption.
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class);
        $this->withSession(['registration_user_id' => $user->id])
            ->post('/admin/registration-onboarding/verify-email-and-mobile', ['channel' => 'email', 'otp' => '123456'])
            ->assertRedirect()
            ->assertSessionHasErrors('otp');
        $this->assertNull($user->fresh()->email_verified_at);
    }
}
