<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Auth\OtpDeliveryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Mockery;
use Tests\TestCase;

/** The business login once accepted '123456' for every account. Only the code that was sent may log anyone in. */
class WebLoginFixedCodeTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_fixed_code_never_logs_anyone_in_but_the_sent_code_does(): void
    {
        $user = User::create([
            'public_id' => (string) Str::ulid(), 'name' => 'Login Owner', 'email' => 'login-owner@example.test',
            'mobile_country_code' => '+91', 'mobile' => '9876500011', 'status' => 'active', 'platform_role' => 'user',
            'timezone' => 'Asia/Kolkata', 'onboarding_completed_at' => now(),
        ]);
        $sent = null;
        $delivery = Mockery::mock(OtpDeliveryService::class);
        $delivery->shouldReceive('send')->once()->andReturnUsing(function (string $channel, string $destination, string $code) use (&$sent): void {
            $sent = $code;
        });
        $this->app->instance(OtpDeliveryService::class, $delivery);

        $this->post('/admin/authentication/login-email-or-mobile', ['login' => $user->email])
            ->assertRedirect('/admin/authentication/otp-verification');
        $this->assertMatchesRegularExpression('/^\d{6}$/', (string) $sent);

        // At most four wrong tries: the fifth one uses up the request.
        foreach (array_diff(['123456', '000000', '111111', '654321'], [$sent]) as $fixed) {
            $this->post('/admin/authentication/otp-verification', ['otp' => $fixed])->assertSessionHasErrors('otp');
            $this->assertGuest();
        }

        $this->post('/admin/authentication/otp-verification', ['otp' => $sent])->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($user);
    }
}
