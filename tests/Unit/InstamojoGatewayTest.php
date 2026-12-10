<?php

namespace Tests\Unit;

use App\Services\Payments\InstamojoGateway;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class InstamojoGatewayTest extends TestCase
{
    public function test_it_falls_back_to_v1_when_v2_payment_requests_are_not_enabled(): void
    {
        config()->set('services.instamojo', [
            'api_version' => 'auto',
            'client_id' => 'v2-client',
            'client_secret' => 'v2-secret',
            'api_key' => 'v1-key',
            'auth_token' => 'v1-token',
            'auth_url' => 'https://api.instamojo.test/oauth2/token/',
            'base_url' => 'https://api.instamojo.test/v2',
            'legacy_base_url' => 'https://www.instamojo.test/api/1.1',
        ]);
        Cache::clear();
        Http::fake([
            'api.instamojo.test/oauth2/token/' => Http::response(['access_token' => 'access-token'], 200),
            'api.instamojo.test/v2/payment_requests/' => Http::response([
                'success' => false,
                'message' => 'Payment Requests are not enabled for your account.',
            ], 403),
            'www.instamojo.test/api/1.1/payment-requests/' => Http::response([
                'success' => true,
                'payment_request' => [
                    'id' => 'legacy-request-1',
                    'longurl' => 'https://www.instamojo.test/pay/legacy-request-1',
                ],
            ], 201),
        ]);

        $result = app(InstamojoGateway::class)->createPaymentRequest([
            'amount' => '99.00',
            'purpose' => 'Dhanode AI Credits',
        ]);

        $this->assertSame('legacy-request-1', $result['id']);
        $this->assertSame('https://www.instamojo.test/pay/legacy-request-1', $result['longurl']);
        Http::assertSent(fn ($request) => $request->url() === 'https://www.instamojo.test/api/1.1/payment-requests/'
            && $request->hasHeader('X-Api-Key', 'v1-key')
            && $request->hasHeader('X-Auth-Token', 'v1-token'));
    }
}
