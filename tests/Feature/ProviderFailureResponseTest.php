<?php

namespace Tests\Feature;

use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ProviderFailureResponseTest extends TestCase
{
    public function test_provider_billing_failure_is_safe_actionable_and_not_app_wallet_error(): void
    {
        Http::fake(['provider.test/*' => Http::response(['error' => ['message' => 'Your prepayment credits are depleted. secret-provider-detail']], 429)]);
        Route::get('/api/provider-failure-test', fn () => Http::get('https://provider.test/generate')->throw());
        $this->getJson('/api/provider-failure-test')->assertStatus(503)
            ->assertJsonPath('error.code', 'AI_PROVIDER_QUOTA_EXHAUSTED')
            ->assertDontSee('secret-provider-detail')->assertSee('Adding app credits will not');
    }

    public function test_temporary_rate_limit_has_retry_guidance(): void
    {
        Http::fake(['provider.test/*' => Http::response(['error' => 'Too many requests'], 429)]);
        Route::get('/api/provider-failure-test', fn () => Http::get('https://provider.test/generate')->throw());
        $this->getJson('/api/provider-failure-test')->assertStatus(429)
            ->assertHeader('Retry-After', '60')->assertJsonPath('error.code', 'AI_PROVIDER_RATE_LIMITED');
    }

    public function test_provider_ip_allowlist_failure_is_actionable_without_leaking_provider_details(): void
    {
        Http::fake(['provider.test/*' => Http::response(['error' => ['message' => 'Your IP is not in the allowed list for this API key. request id secret']], 403)]);
        Route::get('/api/provider-failure-test', fn () => Http::get('https://provider.test/generate')->throw());

        $this->getJson('/api/provider-failure-test')->assertStatus(503)
            ->assertJsonPath('error.code', 'AI_PROVIDER_IP_NOT_ALLOWED')
            ->assertSee('APIMart key IP allowlist')
            ->assertDontSee('request id secret');
    }
}
