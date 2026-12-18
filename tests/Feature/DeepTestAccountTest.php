<?php

namespace Tests\Feature;

use App\Http\Middleware\PreventPrivatePageCaching;
use App\Models\User;
use App\Services\Billing\BillingAccount;
use App\Services\Billing\CreditLedgerService;
use App\Support\IndiaTime;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\WebParityStagingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Fixes from the deep test report: account, billing, wallet, alerts, help and privacy pages. */
class DeepTestAccountTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private object $business;

    private object $other;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([DatabaseSeeder::class, WebParityStagingSeeder::class]);
        $this->owner = User::where('email', 'parity.owner@example.test')->firstOrFail();
        $this->business = DB::table('businesses')->where('slug', 'web-parity-north')->first();
        $this->other = DB::table('businesses')->where('slug', 'web-parity-south')->first();
    }

    private function web(?User $user = null, array $session = []): static
    {
        return $this->actingAs($user ?? $this->owner)->withSession($session + ['active_business_id' => $this->business->id]);
    }

    private function user(string $key): User
    {
        return User::where('email', "parity.$key@example.test")->firstOrFail();
    }

    private function alerts(string $type, ?User $user = null): int
    {
        return DB::table('notifications')->where('notifiable_id', (string) ($user ?? $this->owner)->id)->where('type', $type)->count();
    }

    /** An empty wallet row for the account, so the ledger starts from zero. */
    private function emptyWallet(): CreditLedgerService
    {
        DB::table('credit_wallets')->updateOrInsert(['business_id' => $this->business->id], ['balance' => 0, 'reserved_balance' => 0, 'lifetime_purchased' => 0, 'lifetime_consumed' => 0, 'version' => 1, 'created_at' => now(), 'updated_at' => now()]);

        return app(CreditLedgerService::class);
    }

    private function walletUnits(): int
    {
        $wallet = DB::table('credit_wallets')->where('business_id', BillingAccount::forBusiness((int) $this->business->id)->mainBusinessId)->first();

        return $wallet ? (int) $wallet->included_units + (int) $wallet->purchased_units : 0;
    }

    private function lead(int $business, string $name): int
    {
        $now = ['created_at' => now(), 'updated_at' => now()];
        $pipeline = DB::table('lead_pipelines')->insertGetId($now + ['public_id' => (string) Str::ulid(), 'business_id' => $business, 'name' => 'Sales', 'is_default' => false, 'status' => 'active']);
        $stage = DB::table('lead_pipeline_stages')->insertGetId($now + ['pipeline_id' => $pipeline, 'name' => 'New', 'code' => 'new', 'sort_order' => 1, 'win_probability' => 10, 'is_won' => false, 'is_lost' => false]);
        $source = DB::table('lead_sources')->insertGetId($now + ['business_id' => $business, 'code' => 'test-'.Str::lower(Str::random(8)), 'name' => 'Walk-in', 'source_type' => 'manual', 'is_system' => false, 'is_active' => true]);

        return DB::table('leads')->insertGetId($now + ['public_id' => (string) Str::ulid(), 'business_id' => $business, 'pipeline_id' => $pipeline, 'stage_id' => $stage, 'status_id' => DB::table('lead_statuses')->value('id'), 'source_id' => $source,
            'first_name' => $name, 'mobile_country_code' => '+91', 'mobile' => (string) random_int(9000000000, 9999999999), 'currency' => 'INR', 'priority' => 'NORMAL', 'ai_score' => 0, 'final_score' => 0]);
    }

    // DN-05
    public function test_activity_log_shows_only_this_business_newest_first_with_filters(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-17 20:00:00', 'Asia/Kolkata'));
        $at = fn (string $time) => Carbon::parse('2026-12-17 '.$time, 'Asia/Kolkata')->timezone(config('app.timezone'));
        $audit = fn (int $business, string $id, ?int $branch = null) => DB::table('audit_logs')->insert(['business_id' => $business, 'branch_id' => $branch, 'user_id' => $this->owner->id,
            'event' => 'customer.updated', 'auditable_type' => 'customer', 'auditable_id' => $id, 'created_at' => $at('18:00:00')->format('Y-m-d H:i:s')]);
        $audit($this->business->id, 'NORTH-77');
        $audit($this->other->id, 'SOUTH-99');
        $northLead = $this->lead($this->business->id, 'Asha');
        $southLead = $this->lead($this->other->id, 'Ravi');
        foreach ([[$this->business->id, $northLead, 'Called back about the order'], [$this->other->id, $southLead, 'South private note']] as [$business, $lead, $subject]) {
            DB::table('lead_activities')->insert(['public_id' => (string) Str::ulid(), 'business_id' => $business, 'lead_id' => $lead, 'actor_user_id' => $this->owner->id,
                'activity_type' => 'note', 'subject' => $subject, 'activity_at' => $at('19:00:00'), 'created_at' => $at('19:00:00'), 'updated_at' => $at('19:00:00')]);
        }

        $page = $this->web()->get(route('admin.integrations-system.activity-log'))->assertOk()
            ->assertSee('Activity Log')->assertSee('Parity Business Owner')->assertSee('Thu 17 Dec, 6:00 PM')
            ->assertSeeInOrder(['Called back about the order', 'NORTH-77'])
            ->assertDontSee('SOUTH-99')->assertDontSee('South private note');
        $this->assertSame(2, $page->viewData('rows')->total());

        $this->web()->get(route('admin.integrations-system.activity-log', ['kind' => 'customers']))->assertOk()->assertSee('NORTH-77')->assertDontSee('Called back about the order');
        $this->web()->get(route('admin.integrations-system.activity-log', ['person' => $this->user('manager')->id]))->assertOk()->assertDontSee('NORTH-77')->assertSee('Nothing matches these filters.');
        $this->web()->get(route('admin.integrations-system.activity-log', ['from' => '2026-12-18']))->assertOk()->assertDontSee('NORTH-77');
        $this->web()->get(route('admin.integrations-system.activity-log', ['from' => '2026-12-17', 'to' => '2026-12-17']))->assertOk()->assertSee('NORTH-77');
        // Another business's records never show, even when asked for by person or type.
        $this->web()->get(route('admin.integrations-system.activity-log', ['person' => $this->owner->id, 'kind' => 'leads']))->assertOk()->assertDontSee('South private note');

        // With a branch chosen, only that branch's records show.
        $branches = DB::table('branches')->where('business_id', $this->business->id)->orderBy('id')->pluck('id');
        $audit($this->business->id, 'BRANCH-TWO', $branches[1]);
        $this->web(null, ['active_branch_id' => $branches[0]])->get(route('admin.integrations-system.activity-log'))->assertOk()->assertDontSee('BRANCH-TWO');
        $this->web(null, ['active_branch_id' => $branches[1]])->get(route('admin.integrations-system.activity-log'))->assertOk()->assertSee('BRANCH-TWO')->assertDontSee('NORTH-77');
        Carbon::setTestNow();
    }

    // DN-11
    public function test_my_plan_offers_the_free_trial_once(): void
    {
        DB::table('subscriptions')->whereIn('business_id', [$this->business->id, $this->other->id])->delete();
        $trial = DB::table('plans')->where('code', 'trial')->where('is_active', true)->value('id');
        $this->assertNotNull($trial);

        $this->web()->get(route('admin.billing-credits.current-plan'))->assertOk()->assertSee('My Plan')->assertSee('Start free trial');
        $this->web()->post(route('admin.billing-credits.subscription-change'), ['plan_id' => $trial, 'idempotency_key' => (string) Str::ulid()])
            ->assertRedirect(route('admin.billing-credits.current-plan'))->assertSessionHasNoErrors();
        $this->assertTrue(DB::table('subscriptions')->whereIn('business_id', [$this->business->id, $this->other->id])->exists());
        $this->web()->get(route('admin.billing-credits.current-plan'))->assertOk()->assertDontSee('Start free trial');

        // A second try is refused with a message, not an error page.
        $this->web()->post(route('admin.billing-credits.subscription-change'), ['plan_id' => $trial, 'idempotency_key' => (string) Str::ulid()])->assertSessionHasErrors('plan_id');
    }

    // DN-44
    public function test_top_up_amount_is_checked_on_the_page_and_on_the_server(): void
    {
        $this->web()->get(route('admin.billing-credits.buy-credit-pack'))->assertOk()->assertSee('data-amount-error', false)->assertSee('data-topup-submit', false);
        $orders = DB::table('orders')->count();
        foreach (['-100', '0', 'abc', '99999999'] as $amount) {
            $this->web()->from(route('admin.billing-credits.buy-credit-pack'))
                ->post(route('admin.billing-credits.top-up'), ['amount' => $amount, 'currency' => 'INR', 'idempotency_key' => (string) Str::ulid()])
                ->assertSessionHasErrors('amount');
        }
        $this->assertSame($orders, DB::table('orders')->count());
    }

    // DN-44
    public function test_online_top_up_pays_through_razorpay_and_credits_the_wallet_once(): void
    {
        $this->withServerVariables([
            'REMOTE_ADDR' => '173.245.48.1', 'HTTP_CF_CONNECTING_IP' => '49.36.1.1', 'HTTP_CF_IPCOUNTRY' => 'IN',
        ]);
        Http::preventStrayRequests();
        config(['app.url' => 'https://shop.example.test', 'services.payment_gateway' => 'auto',
            'services.razorpay' => ['key_id' => 'rzp_test_checkout', 'key_secret' => 'test-secret', 'webhook_secret' => 'hook-secret', 'base_url' => 'https://api.razorpay.com']]);
        Http::fake([
            'https://api.razorpay.com/v1/payment_links' => fn ($request) => Http::response(['id' => 'plink_123', 'status' => 'created', 'short_url' => 'https://rzp.io/i/example',
                'reference_id' => $request['reference_id'], 'currency' => $request['currency'], 'amount' => $request['amount']]),
            'https://api.razorpay.com/v1/payments/pay_123' => Http::response(['id' => 'pay_123', 'entity' => 'payment', 'status' => 'captured', 'captured' => true,
                'order_id' => 'order_123', 'amount' => 50000, 'currency' => 'INR', 'amount_refunded' => 0]),
        ]);
        $before = $this->walletUnits();

        $this->web()->post(route('admin.billing-credits.top-up'), ['amount' => '500', 'currency' => 'INR', 'idempotency_key' => 'deep-topup-1'])->assertRedirect('https://rzp.io/i/example');
        $payment = DB::table('payments')->where('provider', 'razorpay')->sole();
        $this->assertSame(50000, (int) $payment->amount_minor);

        // Coming back without Razorpay's signature proves nothing.
        $this->get('/payments/razorpay/callback?razorpay_payment_link_status=paid')->assertOk()->assertDontSee('Payment received');
        $query = ['razorpay_payment_id' => 'pay_123', 'razorpay_payment_link_id' => 'plink_123', 'razorpay_payment_link_reference_id' => $payment->public_id, 'razorpay_payment_link_status' => 'paid'];
        $this->get('/payments/razorpay/callback?'.http_build_query($query + ['razorpay_signature' => 'forged']))->assertOk()->assertDontSee('Payment received');
        $this->assertSame($before, $this->walletUnits());

        // The signed return adds the credits at once.
        $signature = hash_hmac('sha256', 'plink_123|'.$payment->public_id.'|paid|pay_123', 'test-secret');
        $this->get('/payments/razorpay/callback?'.http_build_query($query + ['razorpay_signature' => $signature]))->assertOk()
            ->assertSee('Payment received')->assertSee('The credits are already in your wallet');
        $this->assertSame($before + 50000, $this->walletUnits());
        $this->assertSame('paid', DB::table('payments')->where('id', $payment->id)->value('status'));

        // Coming back again, and the webhook that follows, add nothing more.
        $this->get('/payments/razorpay/callback?'.http_build_query($query + ['razorpay_signature' => $signature]))->assertOk()->assertSee('Payment received');
        $event = ['event' => 'payment_link.paid', 'payload' => [
            'payment_link' => ['entity' => ['reference_id' => $payment->public_id, 'id' => 'plink_123', 'order_id' => 'order_123', 'amount' => 50000, 'amount_paid' => 50000, 'currency' => 'INR', 'status' => 'paid']],
            'payment' => ['entity' => ['id' => 'pay_123', 'order_id' => 'order_123', 'amount' => 50000, 'currency' => 'INR', 'status' => 'captured', 'captured' => true]],
        ]];
        $body = json_encode($event);
        $this->call('POST', '/api/v1/webhooks/payments/razorpay', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $body, 'hook-secret')], $body)->assertSuccessful();
        $this->assertSame($before + 50000, $this->walletUnits());
    }

    // DN-45
    public function test_low_credit_and_top_up_needed_alerts_fire_once_per_crossing(): void
    {
        $ledger = $this->emptyWallet();
        $spend = fn (int $credits, string $key) => $ledger->debit((int) $this->business->id, null, $this->owner->id, $credits, 'ai_image_generation', 'test', $key, 'Test use');
        $ledger->adjust((int) $this->business->id, 1000, $this->owner->id, 'Opening credits', 'deep-open');

        $spend(700, 'a');
        $this->assertSame([0, 0], [$this->alerts('low_credit_balance'), $this->alerts('credit_top_up_needed')]);
        $spend(150, 'b'); // 150 left: below the low mark (20% of 1000).
        $spend(50, 'c');
        $this->assertSame([1, 0], [$this->alerts('low_credit_balance'), $this->alerts('credit_top_up_needed')]);
        $spend(100, 'd'); // Empty: AI replies pause.
        $this->assertSame([1, 1], [$this->alerts('low_credit_balance'), $this->alerts('credit_top_up_needed')]);
        $alert = DB::table('notifications')->where('type', 'credit_top_up_needed')->where('notifiable_id', (string) $this->owner->id)->first();
        $this->assertStringContainsString('buy-credit-pack', $alert->data);
        $this->assertStringContainsString('Top-up needed', $alert->data);
        // Only the owner and admins hear about money.
        $this->assertSame(0, $this->alerts('credit_top_up_needed', $this->user('employee')));

        // A top-up resets the alerts; the next fall alerts again, once.
        $ledger->adjust((int) $this->business->id, 1000, $this->owner->id, 'Top-up', 'deep-refill');
        $spend(900, 'e');
        $spend(100, 'f');
        $this->assertSame([2, 2], [$this->alerts('low_credit_balance'), $this->alerts('credit_top_up_needed')]);

        // The open-page reminder does not repeat an alert sent in the last 24 hours.
        Cache::flush();
        $this->web()->get(route('admin.integrations-system.notifications'))->assertOk()->assertSee('Top-up needed');
        $this->assertSame(2, $this->alerts('credit_top_up_needed'));
    }

    // DN-45
    public function test_credit_alerts_follow_each_persons_setting_and_a_quick_refill_sends_none(): void
    {
        $ledger = $this->emptyWallet();
        $ledger->adjust((int) $this->business->id, 100, $this->owner->id, 'Opening credits', 'deep-open');
        DB::table('notification_preferences')->insert(['user_id' => $this->owner->id, 'business_id' => null, 'notification_type' => 'credit_top_up_needed', 'in_app_enabled' => '0', 'created_at' => now(), 'updated_at' => now()]);
        $ledger->debit((int) $this->business->id, null, $this->owner->id, 100, 'ai_image_generation', 'test', 'all', 'Test use');
        $this->assertSame(0, $this->alerts('credit_top_up_needed'));

        // Emptied and refilled in one step (like a new monthly cycle): no false "Top-up needed".
        DB::table('notification_preferences')->delete();
        $ledger->adjust((int) $this->business->id, 100, $this->owner->id, 'Refill', 'deep-refill');
        DB::transaction(function () use ($ledger): void {
            $ledger->debit((int) $this->business->id, null, $this->owner->id, 100, 'ai_image_generation', 'test', 'all-again', 'Test use');
            $ledger->adjust((int) $this->business->id, 100, $this->owner->id, 'New cycle', 'deep-cycle');
        });
        $this->assertSame(0, $this->alerts('credit_top_up_needed'));
    }

    // DN-45
    public function test_opening_a_page_with_an_already_empty_wallet_sends_one_top_up_alert_a_day(): void
    {
        $ledger = $this->emptyWallet();
        $ledger->adjust((int) $this->business->id, 10, $this->owner->id, 'Trial credits', 'deep-trial');
        $ledger->debit((int) $this->business->id, null, $this->owner->id, 10, 'ai_image_generation', 'test', 'used', 'Test use');
        // A wallet that became empty before alerts existed: no alert and no saved level.
        DB::table('notifications')->delete();
        DB::table('credit_wallets')->update(['credit_alert_level' => 0]);

        $this->web()->get(route('admin.integrations-system.notifications'))->assertOk()->assertSee('Top-up needed')->assertSee('Top up');
        $this->assertSame(1, $this->alerts('credit_top_up_needed'));
        Cache::flush();
        $this->web()->get(route('admin.billing-credits.credit-wallet'))->assertOk();
        $this->assertSame(1, $this->alerts('credit_top_up_needed'));

        $this->travel(25)->hours();
        Cache::flush();
        $this->web()->get(route('admin.billing-credits.credit-wallet'))->assertOk();
        $this->assertSame(2, $this->alerts('credit_top_up_needed'));
    }

    // DN-46
    public function test_wallet_page_is_named_wallet_and_lists_every_kind_of_credit_use(): void
    {
        $ledger = $this->emptyWallet();
        $ledger->adjust((int) $this->business->id, 5000, $this->owner->id, 'Opening credits', 'deep-open');
        foreach (['ai_video_generation' => 40, 'linkedin_ai_post' => 2, 'social_ai_caption' => 1, 'brand_ambassador_subscription' => 300, 'ai_marketing_prompt' => 2, 'new_feature_charge' => 3] as $type => $credits) {
            $ledger->debit((int) $this->business->id, null, $this->owner->id, $credits, $type, 'test', $type, 'Test use');
        }

        $this->web()->get(route('admin.billing-credits.credit-wallet'))->assertOk()
            ->assertSee('Wallet')->assertDontSee('AI wallet')
            ->assertSeeInOrder(['AI replies', 'Image generation', 'AI prompt writing', 'Video generation', 'AI captions for Instagram and Threads', 'AI LinkedIn posts', 'Brand ambassadors', 'New Feature Charge'])
            ->assertSee('300.00');
    }

    // DN-47
    public function test_training_slots_show_indian_dates_without_stray_text(): void
    {
        $page = $this->web()->get(route('admin.integrations-system.product-training'))->assertOk()->assertDontSeeText('+05:30');
        $first = $page->viewData('trainingSlots')->first();
        $this->assertMatchesRegularExpression('/^(Mon|Tue|Wed|Thu|Fri|Sat|Sun) \d{1,2} [A-Z][a-z]{2}( \d{4})?, \d{1,2}:\d{2} (AM|PM)$/', $first['label']);
        $page->assertSee($first['label']);

        $this->web()->post(route('admin.integrations-system.product-training.store'), ['topic' => 'WhatsApp inbox', 'scheduled_at' => $first['value']])->assertSessionHasNoErrors();
        $this->web()->get(route('admin.integrations-system.product-training'))->assertOk()->assertSee($first['label'])->assertSee('WhatsApp inbox')->assertDontSeeText('+05:30');
    }

    // DN-48
    public function test_private_pages_are_not_kept_by_the_browser_and_logout_clears_the_cache(): void
    {
        $page = $this->web()->get(route('admin.integrations-system.notifications'))->assertOk();
        foreach (['no-store', 'no-cache', 'must-revalidate', 'private'] as $directive) {
            $this->assertStringContainsString($directive, (string) $page->headers->get('Cache-Control'));
        }
        $this->assertSame('no-cache', $page->headers->get('Pragma'));
        $this->assertSame('0', $page->headers->get('Expires'));

        // Downloads and JSON answers keep their own headers.
        $middleware = new PreventPrivatePageCaching;
        $request = Request::create('/admin/anything');
        $request->setUserResolver(fn () => $this->owner);
        $json = $middleware->handle($request, fn () => response()->json(['ok' => true]));
        $this->assertStringNotContainsString('no-store', (string) $json->headers->get('Cache-Control'));
        $csv = $middleware->handle($request, fn () => response('a,b', 200, ['Content-Type' => 'text/csv', 'Content-Disposition' => 'attachment; filename="x.csv"']));
        $this->assertStringNotContainsString('no-store', (string) $csv->headers->get('Cache-Control'));
        $stream = $middleware->handle($request, fn () => response()->streamDownload(fn () => print ('x'), 'x.txt'));
        $this->assertStringNotContainsString('no-store', (string) $stream->headers->get('Cache-Control'));

        $this->web()->post(route('logout'))->assertRedirect(route('login'))->assertHeader('Clear-Site-Data', '"cache"');
        $this->assertGuest();
        $this->get(route('admin.integrations-system.notifications'))->assertRedirect();
    }

    // DN-49
    public function test_sign_out_all_other_devices_keeps_only_this_one(): void
    {
        foreach (['this-device', 'other-laptop', 'other-phone'] as $token) {
            DB::table('user_sessions')->insert(['user_id' => $this->owner->id, 'token_id' => $token, 'device_name' => $token, 'device_type' => 'web', 'platform' => 'web',
                'last_activity_at' => now(), 'expires_at' => now()->addDay(), 'created_at' => now(), 'updated_at' => now()]);
        }
        $this->owner->createToken('Android phone');
        $session = ['web_session_token' => 'this-device'];

        $this->web(null, $session)->get(route('admin.authentication.session-device-management'))->assertOk()
            ->assertSee('Logged-in Devices')->assertSee('Sign out all other devices')->assertSee('Yes, sign them out');
        $this->web(null, $session)->post(route('admin.authentication.session-device-management.revoke-others'))
            ->assertRedirect(route('admin.authentication.session-device-management'))->assertSessionHas('success');

        $this->assertNull(DB::table('user_sessions')->where('token_id', 'this-device')->value('revoked_at'));
        $this->assertSame(2, DB::table('user_sessions')->whereIn('token_id', ['other-laptop', 'other-phone'])->whereNotNull('revoked_at')->count());
        $this->assertSame(0, DB::table('personal_access_tokens')->where('tokenable_id', $this->owner->id)->count());
        // This device is still signed in.
        $this->web(null, $session)->get(route('admin.authentication.session-device-management'))->assertOk();
    }

    // DN-50
    public function test_changing_the_login_email_needs_a_code_sent_to_the_new_email(): void
    {
        $old = $this->owner->email;
        $this->web()->get(route('admin.authentication.profile-security'))->assertOk()->assertSee('My Profile')->assertSee('Turn on two-factor');

        $this->web()->post('/admin/authentication/profile-security', ['name' => 'Parity Business Owner', 'email' => 'new.owner@example.test'])
            ->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->assertSame($old, $this->owner->fresh()->email);
        $otp = DB::table('otp_requests')->where('purpose', 'contact_change')->sole();
        $this->assertSame(['email', 'new.owner@example.test'], [$otp->channel, $otp->destination]);
        DB::table('otp_requests')->where('id', $otp->id)->update(['otp_hash' => Hash::make('123456')]);
        $this->web()->get(route('admin.authentication.profile-security'))->assertOk()->assertSee('n***@example.test');

        $this->web()->post(route('admin.authentication.profile-security.verify-contact'), ['otp' => '000000'])->assertSessionHasErrors('otp');
        $this->assertSame($old, $this->owner->fresh()->email);
        $this->web()->post(route('admin.authentication.profile-security.verify-contact'), ['otp' => '123456'])->assertSessionHasNoErrors();
        $this->assertSame('new.owner@example.test', $this->owner->fresh()->email);
        $this->assertNotNull($this->owner->fresh()->email_verified_at);
    }

    // DN-50
    public function test_contact_change_says_so_when_the_code_cannot_be_sent_and_the_two_factor_reminder_can_be_hidden(): void
    {
        config(['auth_otp.delivery_mode' => 'provider', 'auth_otp.temporary_enabled' => false, 'services.sendgrid.key' => null]);
        $this->web()->post('/admin/authentication/profile-security', ['name' => 'Parity Business Owner', 'email' => 'other.owner@example.test'])
            ->assertSessionHasErrors(['email' => 'We could not send a code to this email right now, so it was not changed. Please try again later or contact support.']);
        $this->assertSame('parity.owner@example.test', $this->owner->fresh()->email);

        $this->web()->post(route('admin.authentication.2fa.reminder.dismiss'))->assertSessionHas('success');
        $this->web()->get(route('admin.authentication.profile-security'))->assertOk()->assertDontSee('data-two-factor-reminder', false);
        $this->travel(31)->days();
        $this->web()->get(route('admin.authentication.profile-security'))->assertOk()->assertSee('data-two-factor-reminder', false);
        // Not owners: no reminder.
        $this->web($this->user('employee'))->get(route('admin.authentication.profile-security'))->assertOk()->assertDontSee('data-two-factor-reminder', false);
    }

    public function test_owner_dashboard_and_profile_open_before_reminder_migration_is_applied(): void
    {
        DB::table('user_ui_preferences')->updateOrInsert(['user_id' => $this->owner->id], ['updated_at' => now()]);
        Schema::dropColumns('user_ui_preferences', ['two_factor_reminder_dismissed_at']);

        $this->web()->get(route('admin.dashboard.owner-dashboard'))->assertOk()
            ->assertSee('CRM Dashboard')->assertDontSee('data-two-factor-reminder', false);
        $this->web()->get(route('admin.authentication.profile-security'))->assertOk()
            ->assertSee('My Profile')->assertDontSee('data-two-factor-reminder', false);

        $this->web()->from(route('admin.authentication.profile-security'))
            ->post(route('admin.authentication.2fa.reminder.dismiss'))
            ->assertRedirect(route('admin.authentication.profile-security'))->assertSessionHas('error');
    }

    // DN-51
    public function test_support_ticket_form_uses_plain_labels_and_links_the_grievance_policy(): void
    {
        $this->web()->get(route('admin.integrations-system.create-support-ticket'))->assertOk()
            ->assertSee('>WhatsApp<', false)->assertSee('>AI<', false)->assertSeeInOrder(['>Low<', '>Medium<', '>High<', '>Urgent<'], false)
            ->assertDontSee('>Whatsapp<', false)->assertDontSee('>Ai<', false)->assertSee(route('website.grievance'));
        $this->web()->post(route('admin.integrations-system.support-tickets.store'), ['subject' => 'Replies stopped', 'category' => 'ai', 'priority' => 'normal', 'description' => 'AI does not reply.'])->assertSessionHasNoErrors();
        $this->web()->get(route('admin.integrations-system.support-tickets'))->assertOk()->assertSee('Replies stopped')->assertSee('>AI<', false)->assertSee('>Medium<', false)
            ->assertSee(route('website.grievance'));
    }

    // DN-52
    public function test_account_pages_use_the_short_names_and_languages_show_once(): void
    {
        $this->web()->get(route('admin.authentication.display-preferences'))->assertOk()->assertSee('Language')->assertDontSee('Language & Layout')
            ->assertSee('>हिन्दी<', false)->assertSee('>English<', false)->assertDontSee('Hindi · हिन्दी')->assertDontSee('English · English');
        DB::table('businesses')->where('id', $this->business->id)->update(['name' => 'Dhanode']);
        $this->web(null, ['active_business_name' => 'Dhanode'])->get('/admin/authentication/notification-preferences')->assertOk()
            ->assertSee('Notification Settings')->assertDontSee('in Dhanode for Dhanode');
        $this->web()->get(route('admin.integrations-system.privacy-data-controls'))->assertOk()->assertSee('Privacy')->assertDontSee('Privacy &amp; Your Data', false);
        $this->web()->get(route('admin.integrations-system.data-exports'))->assertOk()->assertSee('Download My Data');
        $this->web()->get(route('admin.integrations-system.account-deletion-request'))->assertOk()->assertSee('Delete Account');
        $this->web()->get(route('admin.billing-credits.current-plan'))->assertOk()->assertSee('My Plan');
    }

    // DN-66
    public function test_opening_an_alert_marks_it_read_and_goes_only_to_its_page_inside_the_app(): void
    {
        $note = function (User $user, string $type, array $data): string {
            $id = (string) Str::uuid();
            DB::table('notifications')->insert(['id' => $id, 'type' => $type, 'notifiable_type' => User::class, 'notifiable_id' => (string) $user->id,
                'data' => json_encode($data + ['title' => 'Alert '.$type, 'message' => 'Test']), 'read_at' => null, 'created_at' => now(), 'updated_at' => now()]);

            return $id;
        };
        $lead = $note($this->owner, 'lead_assigned', ['category' => 'lead', 'lead_id' => 'LEADPUBLIC1', 'business_id' => $this->business->public_id]);
        $odd = $note($this->owner, 'something_new', ['url' => 'https://evil.example/steal', 'web_path' => '//evil.example']);
        $theirs = $note($this->user('manager'), 'lead_assigned', ['category' => 'lead', 'lead_id' => 'LEADPUBLIC2']);

        $this->web()->get(route('admin.integrations-system.notifications'))->assertOk()
            ->assertSee(route('admin.integrations-system.notifications.open', $lead))->assertSee('View lead');
        $this->web()->get(route('admin.integrations-system.notifications.open', $lead))->assertRedirect(route('admin.leads.lead-details', 'LEADPUBLIC1'));
        $this->assertNotNull(DB::table('notifications')->where('id', $lead)->value('read_at'));

        $this->web()->get(route('admin.integrations-system.notifications.open', $odd))->assertRedirect(route('admin.integrations-system.notifications'));
        $this->web()->get(route('admin.integrations-system.notifications.open', $theirs))->assertNotFound();
        $this->assertNull(DB::table('notifications')->where('id', $theirs)->value('read_at'));
    }
}
