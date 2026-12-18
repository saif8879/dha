<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Billing\CheckoutService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\WebParityStagingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class RazorpayCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private const URL = 'https://api.razorpay.com/v1/payment_links';
    private const HOOK = '/api/v1/webhooks/payments/razorpay';
    private const LINK = 'https://rzp.io/i/example';

    private object $business;
    private User $owner;
    private string $base;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Storage::fake('local');
        $this->seed([DatabaseSeeder::class, WebParityStagingSeeder::class]);
        $this->owner = User::where('email', 'parity.owner@example.test')->firstOrFail();
        $this->business = DB::table('businesses')->where('slug', 'web-parity-north')->first();
        $this->base = '/api/v1/businesses/'.$this->business->public_id;
        config(['app.url' => 'https://shop.example.test', 'services.payment_gateway' => 'auto',
            'services.razorpay' => ['key_id' => 'rzp_test_checkout', 'key_secret' => 'test-secret',
                'webhook_secret' => 'hook-secret', 'base_url' => 'https://api.razorpay.com']]);
    }

    private function fakeGateway(): void
    {
        Http::fake([
            self::URL => fn ($request) => Http::response([
                'id' => 'plink_123', 'status' => 'created', 'short_url' => self::LINK,
                'reference_id' => $request['reference_id'], 'currency' => $request['currency'], 'amount' => $request['amount'],
            ]),
            self::URL.'/plink_123/cancel' => Http::response(['id' => 'plink_123', 'status' => 'cancelled']),
        ]);
    }

    private function purchase(): TestResponse
    {
        return $this->actingAs($this->owner, 'sanctum')->withHeader('Idempotency-Key', 'unique-buy')
            ->postJson($this->base.'/credit-orders', ['credit_pack_id' => 'topup_500', 'amount' => 1]);
    }

    private function event(string $status = 'paid'): array
    {
        $payment = DB::table('payments')->where('provider', 'razorpay')->sole();
        $amount = (int) $payment->amount_minor;

        return ['event' => 'payment_link.'.$status, 'payload' => [
            'payment_link' => ['entity' => ['reference_id' => $payment->public_id, 'id' => 'plink_123',
                'order_id' => 'order_123', 'amount' => $amount, 'amount_paid' => $amount, 'currency' => 'INR', 'status' => $status]],
            'payment' => ['entity' => ['id' => 'pay_123', 'order_id' => 'order_123', 'amount' => $amount, 'currency' => 'INR',
                'status' => 'captured', 'captured' => true, 'email' => 'private@example.test']],
        ]];
    }

    private function sendEvent(array $event, string $key = 'hook-secret'): TestResponse
    {
        $body = json_encode($event, JSON_PRETTY_PRINT);

        return $this->call('POST', self::HOOK, [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $body, $key),
        ], $body);
    }

    public function test_credit_checkout_reuses_the_link_and_delivers_once_after_signed_capture(): void
    {
        $this->fakeGateway();
        $order = $this->purchase()->assertCreated()->assertJsonPath('data.checkout_url', self::LINK)
            ->assertJsonPath('data.provider', 'razorpay')->json('data.order_id');
        $this->purchase()->assertCreated()->assertJsonPath('data.order_id', $order);
        $this->postJson($this->base.'/orders/'.$order.'/payment-session')->assertOk()->assertJsonPath('data.checkout_url', self::LINK);
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Basic '.base64_encode('rzp_test_checkout:test-secret'))
            && $request['amount'] === 50000 && $request['currency'] === 'INR' && $request['accept_partial'] === false
            && $request['callback_url'] === 'https://shop.example.test/payments/razorpay/callback');
        $this->get('/payments/razorpay/callback?razorpay_payment_link_status=paid')->assertOk()->assertDontSee('Payment received');
        $this->getJson($this->base.'/orders/'.$order)->assertOk()->assertJsonPath('data.completed', false);
        $event = $this->event();
        $this->sendEvent($event)->assertOk();
        $this->sendEvent($event)->assertOk();
        $this->sendEvent($this->event('expired'))->assertOk();
        $this->getJson($this->base.'/orders/'.$order)->assertOk()->assertJsonPath('data.completed', true);
        $this->assertSame(1, DB::table('credit_transactions')->where('idempotency_key', 'razorpay:pay_123')->where('credits', 500)->count());
        $payment = DB::table('payments')->where('provider_payment_id', 'pay_123')->sole();
        $this->assertStringNotContainsString('private@example.test', $payment->provider_payload);
        $this->assertSame(1, DB::table('invoices')->where('order_id', $payment->order_id)->count());
    }

    public function test_forged_partial_or_unrelated_payments_cannot_deliver_credits(): void
    {
        $this->fakeGateway();
        $this->purchase()->assertCreated();
        $this->sendEvent($this->event(), 'wrong-key')->assertUnauthorized();
        foreach (['amount' => 1, 'currency' => 'USD', 'order_id' => 'other', 'captured' => false, 'amount_refunded' => 100] as $field => $value) {
            $event = $this->event();
            $event['payload']['payment']['entity'][$field] = $value;
            $this->sendEvent($event)->assertUnprocessable();
        }
        $event = $this->event();
        $event['payload']['payment_link']['entity']['reference_id'] = 'other';
        $this->sendEvent($event)->assertNotFound();
        $this->sendEvent(['event' => 'payment.authorized'])->assertOk();
        $this->assertDatabaseHas('payments', ['provider' => 'razorpay', 'status' => 'initiated']);
        $this->assertDatabaseMissing('credit_transactions', ['idempotency_key' => 'razorpay:pay_123']);
    }

    public function test_cancel_revokes_the_link_and_cannot_reopen_a_closed_checkout(): void
    {
        $this->fakeGateway();
        $order = $this->purchase()->assertCreated()->json('data.order_id');
        $this->postJson($this->base.'/instamojo/credit-orders/'.$order.'/cancel')->assertOk();
        Http::assertSent(fn ($request) => $request->url() === self::URL.'/plink_123/cancel');
        $this->getJson($this->base.'/orders/'.$order)->assertJsonPath('data.order_status', 'cancelled');
        $this->purchase()->assertStatus(409);
    }

    public function test_web_checkout_redirects_to_razorpay_and_expiry_closes_the_order(): void
    {
        $this->fakeGateway();
        $this->actingAs($this->owner)->withSession(['active_business_id' => $this->business->id])
            ->post(route('admin.billing-credits.buy-credit-pack.store'), [
                'credit_pack_id' => DB::table('credit_packs')->where('code', 'topup_500')->value('id'), 'idempotency_key' => 'web-1',
            ])->assertRedirect(self::LINK);
        $this->sendEvent($this->event('expired'))->assertOk();
        $this->assertDatabaseHas('orders', ['order_number' => 'CR-WEB-1', 'status' => 'expired']);
    }

    public function test_plan_is_activated_only_by_webhook(): void
    {
        $this->fakeGateway();
        $plan = DB::table('plans')->where('code', 'launch')->sole();
        DB::table('subscriptions')->where('business_id', $this->business->id)->delete();
        DB::table('businesses')->where('id', $this->business->id)->update(['gst_number' => '27ABCDE1234F1Z5']);
        $coupon = DB::table('coupons')->insertGetId(['code' => 'LAUNCH10', 'discount_type' => 'percentage', 'discount_value' => 10,
            'config' => json_encode(['scope' => 'package']), 'is_active' => true, 'usage_count' => 0]);
        $selection = ['plan_id' => $plan->code, 'coupon_code' => 'LAUNCH10'];
        $quote = $this->actingAs($this->owner, 'sanctum')->postJson($this->base.'/subscription/preview-change', $selection)
            ->assertOk()->assertJsonPath('data.total_minor', 106094)->json('data.quote');
        $this->withHeader('Idempotency-Key', 'plan-change')
            ->postJson($this->base.'/subscription/change', $selection + ['quote' => $quote])
            ->assertAccepted()->assertJsonPath('data.checkout_url', self::LINK);
        Http::assertSent(fn ($request) => $request['amount'] === 106094 && $request['currency'] === 'INR');
        $this->assertDatabaseMissing('subscriptions', ['business_id' => $this->business->id]);
        $event = $this->event();
        $this->sendEvent($event)->assertOk();
        $this->sendEvent($event)->assertOk();
        $this->assertDatabaseHas('subscriptions', ['business_id' => $this->business->id, 'plan_id' => $plan->id, 'status' => 'active']);
        $this->assertSame(1, DB::table('coupon_uses')->where('coupon_id', $coupon)->count());
        $this->assertDatabaseHas('invoices', ['business_id' => $this->business->id, 'subtotal_minor' => 99900,
            'tax_minor' => 16184, 'total_minor' => 106094]);
    }

    public function test_only_super_admins_see_gateway_configuration_without_secrets(): void
    {
        $url = route('super-admin.plans-revenue.payment-gateway-health');
        $this->actingAs($this->owner)->get($url)->assertForbidden();
        $this->owner->update(['platform_role' => 'super_admin']);
        $this->actingAs($this->owner)->get($url)->assertOk()->assertSee('Selected for checkout')
            ->assertSee(self::HOOK)->assertDontSee('hook-secret')->assertDontSee('test-secret');
        config(['services.razorpay.key_secret' => null, 'services.instamojo.enabled' => false]);
        $this->get($url)->assertOk()->assertSee('Setup incomplete')->assertDontSee('Selected for checkout');
    }

    public function test_preflight_distinguishes_test_keys_and_checks_access_without_creating_payments(): void
    {
        $this->artisan('billing:razorpay-check --live')
            ->expectsOutputToContain('FAIL Live key required')->assertFailed();
        Http::assertNothingSent();
        Http::fake([self::URL.'*' => Http::sequence()
            ->push(['payment_links' => []])
            ->push(['error' => ['description' => 'Access denied']], 400)]);
        $this->artisan('billing:razorpay-check --verify-api')
            ->expectsOutputToContain('Payment Links read access verified.')->assertSuccessful();
        config(['services.razorpay.key_id' => 'rzp_live_fixture', 'services.razorpay.webhook_secret' => '']);
        $this->artisan('billing:razorpay-check --live --verify-api')
            ->expectsOutputToContain('FAIL RAZORPAY_WEBHOOK_SECRET')
            ->expectsOutputToContain('Razorpay denied Payment Links access (HTTP 400)')
            ->assertFailed();
        Http::assertSentCount(2);
        Http::assertNotSent(fn ($request) => $request->method() !== 'GET');
    }

    public function test_razorpay_rejects_an_invalid_key_or_a_reused_secret(): void
    {
        config(['services.payment_gateway' => 'razorpay', 'services.razorpay.key_id' => 'invalid']);
        $this->purchase()->assertStatus(503);
        config(['services.razorpay.key_id' => 'rzp_test_checkout', 'services.razorpay.webhook_secret' => 'test-secret']);
        $this->purchase()->assertStatus(503);
        $this->sendEvent(['event' => 'payment.authorized'], 'test-secret')->assertUnauthorized();
        Http::assertNothingSent();
    }

    public function test_missing_secret_and_provider_failure_do_not_confirm_orders(): void
    {
        config(['services.razorpay.webhook_secret' => null, 'services.instamojo.enabled' => true]);
        $this->assertSame('instamojo', app(CheckoutService::class)->provider());
        config(['services.payment_gateway' => 'razorpay']);
        $this->purchase()->assertStatus(503);
        $this->sendEvent([], '')->assertUnauthorized();
        Http::assertNothingSent();
        config(['services.razorpay.webhook_secret' => 'hook-secret']);
        Http::fake([self::URL => Http::response(['error' => 'sensitive-provider-data'], 401)]);
        $this->purchase()->assertStatus(502)->assertDontSee('sensitive-provider-data');
        $this->assertDatabaseHas('payments', ['provider' => 'razorpay', 'status' => 'initiated', 'provider_order_id' => null]);
    }
}
