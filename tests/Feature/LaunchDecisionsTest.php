<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Auth\OtpDeliveryService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Owner decisions of 10 Dec 2026: no free sign-up credits; Dhanode wording in the OTP email. */
class LaunchDecisionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_web_sign_up_gives_zero_free_credits(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::factory()->create(['public_id' => (string) Str::ulid(), 'platform_role' => 'user', 'status' => 'pending', 'email_verified_at' => now()]);

        $this->withSession(['registration_user_id' => $user->id, 'org_name' => 'Zero Credit Co'])
            ->post('/admin/registration-onboarding/discovery-source-company-role')
            ->assertRedirect();

        $businessId = DB::table('businesses')->where('owner_user_id', $user->id)->value('id');
        $this->assertNotNull($businessId);
        $wallet = DB::table('credit_wallets')->where('business_id', $businessId)->first();
        $this->assertSame(0, (int) $wallet->balance);
        $this->assertSame(0, (int) $wallet->lifetime_purchased);
    }

    public function test_otp_email_uses_dhanode_wording(): void
    {
        config()->set('auth_otp.delivery_mode', 'live');
        config()->set('auth_otp.max_email_sends_per_ip_per_hour', 0);
        config()->set('services.sendgrid.key', 'test-key');
        Http::fake(['api.sendgrid.com/*' => Http::response([], 202)]);

        app(OtpDeliveryService::class)->send('email', 'owner@example.test', '123456', 'login');

        Http::assertSent(function (Request $request) {
            $text = $request['content'][0]['value'] ?? '';

            return str_contains($text, 'This message is from Dhanode.') && ! str_contains($text, 'GuestRAR');
        });
    }
}
