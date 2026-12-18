<?php

namespace Tests\Feature;

use App\Actions\Tenant\CreateBranchAction;
use App\Actions\Tenant\CreateBusinessAction;
use App\Models\User;
use App\Services\Billing\AccountLimits;
use App\Services\Billing\BundleCheckout;
use App\Services\Billing\BundleWallet;
use App\Services\Billing\InvoiceService;
use App\Services\Billing\OrderSettlementService;
use App\Services\Crm\LeadVisibility;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\Fixtures\BundleAccounts;
use Tests\TestCase;

/** Monthly Bundle v1.1, pages 2, 3, 5 and 7: checkout lines, Empire by quote, account limits and team access. */
class MonthlyBundleCheckoutAndLimitsTest extends TestCase
{
    use BundleAccounts, RefreshDatabase;

    private User $owner;

    private int $business;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->travelTo(Carbon::parse('2026-12-16 10:00:00'));
        $this->owner = $this->bundleUser();
        $this->business = $this->bundleBusiness($this->owner);
    }

    public function test_grow_with_add_ons_bills_each_line_apart_in_its_own_currency(): void
    {
        // Page 5: Grow with 12 users, 4 numbers and 4 branches = 2 + 1 + 1 extra.
        $extra = ['users' => 2, 'whatsapp_numbers' => 1, 'branches' => 1];
        $inr = app(BundleCheckout::class)->packageOrder($this->business, 'grow', 'INR', $extra, 'k1')['order'];
        $usd = app(BundleCheckout::class)->packageOrder($this->business, 'grow', 'USD', $extra, 'k2')['order'];

        $this->assertSame([379500, 68310, 447810, 'INR'], [$inr['subtotal_minor'], $inr['tax_minor'], $inr['total_minor'], $inr['currency']]);
        $this->assertSame([4700, 'USD'], [$usd['total_minor'], $usd['currency']]);
        $lines = json_decode($inr['line_items'], true);
        $this->assertSame([249900, 39800, 39900, 49900, 34155, 34155], array_column($lines, 'amount_minor'));
        $this->assertSame(['base', 'add_on', 'add_on', 'add_on', 'tax', 'tax'], array_column($lines, 'type'));
        $this->assertSame([3000, 600, 500, 600], array_column(json_decode($usd['line_items'], true), 'amount_minor'));
    }

    public function test_web_package_payment_reviews_gst_and_applies_a_super_admin_coupon(): void
    {
        $this->withServerVariables([
            'REMOTE_ADDR' => '173.245.48.1', 'HTTP_CF_CONNECTING_IP' => '49.36.1.1', 'HTTP_CF_IPCOUNTRY' => 'IN',
        ]);
        $admin = $this->bundleUser('Platform administrator');
        $admin->update(['platform_role' => 'super_admin']);
        $this->actingAs($admin)->post(route('super-admin.plans-revenue.coupons.store'), [
            'code' => 'launch10', 'name' => 'Launch offer', 'scope' => 'package', 'discount_value' => 10,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $coupon = DB::table('coupons')->where('code', 'LAUNCH10')->sole();
        $this->actingAs($admin)->get(route('super-admin.plans-revenue.coupons'))->assertOk()->assertSee('LAUNCH10');
        $planId = DB::table('plans')->where('code', 'launch')->value('id');
        $input = ['plan_id' => $planId, 'currency' => 'INR'];
        $review = route('admin.billing-credits.package-checkout', $input);

        $this->web()->get(route('admin.billing-credits.plan-comparison'))->assertOk()->assertSee('₹999')->assertDontSee('CGST (9%)');
        $this->web()->get($review)->assertOk()->assertSeeInOrder(['₹999', 'CGST (9%)', 'SGST (9%)', '₹1,178.82']);
        $this->web()->post($review, ['coupon_code' => 'missing'])->assertOk()->assertSee('Coupon is invalid or expired.');
        $response = $this->web()->post($review, ['coupon_code' => 'launch10'])->assertOk()
            ->assertSeeInOrder(['Discount (LAUNCH10)', 'CGST (9%)', 'SGST (9%)', '₹1,060.94']);
        $summary = $response->viewData('summary');

        $this->web()->post(route('admin.billing-credits.subscription-change'), $input + [
            'coupon_code' => 'LAUNCH10', 'quote' => $summary['quote'], 'idempotency_key' => 'discounted-launch',
        ])->assertRedirect(route('admin.billing-credits.orders'));
        $this->assertDatabaseHas('orders', ['coupon_id' => $coupon->id, 'subtotal_minor' => 99900,
            'discount_minor' => 9990, 'tax_minor' => 16184, 'total_minor' => 106094, 'status' => 'pending_payment']);
        $this->web()->from($review)->post(route('admin.billing-credits.subscription-change'), $input + [
            'coupon_code' => 'LAUNCH10', 'quote' => $summary['quote'], 'idempotency_key' => 'second-launch',
        ])->assertRedirect($review)->assertSessionHasErrors('coupon_code');
    }

    public function test_api_package_quote_preserves_igst_and_rejects_a_changed_selection(): void
    {
        DB::table('businesses')->where('id', $this->business)->update(['gst_number' => '29ABCDE1234F1Z5']);
        $base = '/api/v1/businesses/'.DB::table('businesses')->where('id', $this->business)->value('public_id');
        $this->actingAs($this->owner, 'sanctum');
        $quote = $this->postJson($base.'/subscription/preview-change', ['plan_id' => 'launch'])
            ->assertOk()->assertJsonPath('data.total_minor', 117882)->assertJsonPath('data.tax_lines.0.name', 'IGST (18%)')
            ->assertJsonPath('data.tax_lines.0.place_of_supply', 'Karnataka')->json('data.quote');
        $this->postJson($base.'/subscription/change', ['plan_id' => 'grow', 'quote' => $quote, 'idempotency_key' => 'changed-plan'])
            ->assertUnprocessable();
        $this->assertSame(0, DB::table('orders')->count());
        $this->postJson($base.'/subscription/change', ['plan_id' => 'launch', 'quote' => $quote, 'idempotency_key' => 'original-plan'])
            ->assertAccepted()->assertJsonPath('data.total_minor', 117882);
        $this->assertSame('IGST (18%)', InvoiceService::taxLines(DB::table('orders')->sole())[0]['name']);
    }

    public function test_empire_is_never_sold_online_or_started_for_free(): void
    {
        $empire = DB::table('plans')->where('code', 'empire')->first();
        $this->assertNotNull($empire);

        $this->assertThrows(fn () => app(BundleCheckout::class)->packageOrder($this->business, 'empire', 'INR', [], 'k'), ValidationException::class);
        $this->assertThrows(fn () => app(OrderSettlementService::class)->activatePlan($this->business, $empire, $this->owner->id, 'direct'), ValidationException::class);
        $this->web()->post(route('admin.billing-credits.subscription-change'), ['plan_id' => $empire->id, 'idempotency_key' => 'e1'])->assertSessionHasErrors('plan_id');
        $this->assertSame(0, DB::table('subscriptions')->count());

        // "Request a quote" goes to the sales inbox.
        $this->web()->post(route('admin.billing-credits.request-quote'), ['message' => 'We have 40 branches.'])->assertSessionHas('success');
        $this->assertSame('quote', DB::table('website_contact_messages')->value('topic'));
    }

    public function test_users_numbers_and_branches_stop_at_the_limit_and_offer_the_add_on(): void
    {
        $this->bundleSubscribe($this->business, 'launch');
        $limits = app(AccountLimits::class);
        // Launch: 3 users with the owner, 1 WhatsApp number, 1 branch.
        $this->member('branch_manager');
        $this->member('sales_employee');
        try {
            $limits->assertCanAdd($this->business, 'users');
            $this->fail('A fourth user was allowed on Launch.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('₹199 a month', $e->getMessage());
        }

        app(CreateBranchAction::class)->execute($this->business, $this->owner->id, ['name' => 'Main']);
        $this->assertThrows(fn () => app(CreateBranchAction::class)->execute($this->business, $this->owner->id, ['name' => 'Second']), ValidationException::class);
        $this->connectWhatsapp();
        $this->assertThrows(fn () => $limits->assertCanAdd($this->business, 'whatsapp_numbers'), ValidationException::class);

        // A bought add-on raises the limit for this cycle.
        DB::table('subscriptions')->update(['add_ons' => json_encode(['users' => 1, 'branches' => 1])]);
        $limits->assertCanAdd($this->business, 'users');
        app(CreateBranchAction::class)->execute($this->business, $this->owner->id, ['name' => 'Second']);
        $this->assertSame(2, DB::table('branches')->where('business_id', $this->business)->count());
    }

    public function test_an_account_without_a_package_is_not_blocked(): void
    {
        foreach (['One', 'Two', 'Three'] as $name) {
            app(CreateBranchAction::class)->execute($this->business, $this->owner->id, ['name' => $name]);
        }
        $this->assertSame(3, DB::table('branches')->where('business_id', $this->business)->count());
    }

    public function test_a_business_above_the_limit_is_reviewed_and_never_blocked(): void
    {
        $this->bundleSubscribe($this->business, 'grow');
        $second = app(CreateBusinessAction::class)->execute($this->owner->id, ['name' => 'Second shop', 'category_id' => DB::table('business_categories')->value('id')]);

        $this->assertGreaterThan(0, $second);
        $review = DB::table('account_limit_reviews')->where('owner_user_id', $this->owner->id)->sole();
        $this->assertSame(['businesses', 'open', 1, 2], [$review->resource, $review->status, (int) $review->limit_value, (int) $review->usage_value]);
        $this->assertSame(1, DB::table('notifications')->where('type', 'account_review')->count());
        // Both businesses share the one package and the one wallet.
        $this->assertSame(app(BundleWallet::class)->balance($second)['included'], app(BundleWallet::class)->balance($this->business)['included']);
    }

    public function test_launch_shows_each_person_only_their_assigned_leads(): void
    {
        $manager = $this->member('branch_manager');
        $request = Request::create('/');
        $request->setUserResolver(fn () => $manager);
        $visibility = new LeadVisibility;

        $this->bundleSubscribe($this->business, 'grow');
        $this->assertTrue($visibility->context($request, $this->business)['manager']);

        DB::table('subscriptions')->update(['plan_id' => DB::table('plans')->where('code', 'launch')->value('id')]);
        $request = Request::create('/');
        $request->setUserResolver(fn () => $manager);
        $this->assertFalse($visibility->context($request, $this->business)['manager']);

        // The owner always sees everything.
        $request = Request::create('/');
        $request->setUserResolver(fn () => $this->owner);
        $this->assertTrue($visibility->context($request, $this->business)['manager']);
    }

    public function test_the_hourly_job_starts_a_paid_next_cycle_or_ends_the_package(): void
    {
        $paid = $this->bundleSubscribe($this->business, 'grow', 'INR', now()->subMonth()->subHour());
        DB::table('subscriptions')->where('id', $paid)->update(['metadata' => json_encode(['next_cycle' => [
            'plan_id' => DB::table('plans')->where('code', 'scale')->value('id'), 'currency' => 'USD', 'add_ons' => [], 'order' => 'SUB-1', 'paid_by' => $this->owner->id,
        ]])]);
        $other = $this->bundleBusiness($this->bundleUser('Second owner'));
        $unpaid = $this->bundleSubscribe($other, 'launch', 'INR', now()->subMonth()->subHour());

        $this->artisan('billing:roll-cycles')->assertSuccessful();

        $renewed = DB::table('subscriptions')->find($paid);
        $this->assertSame(['active', 'USD'], [$renewed->status, $renewed->currency]);
        $this->assertSame((int) DB::table('plans')->where('code', 'scale')->value('id'), (int) $renewed->plan_id);
        $this->assertTrue(Carbon::parse($renewed->current_period_end)->isFuture());
        $this->assertSame(312500, app(BundleWallet::class)->balance($this->business)['included']);
        $this->assertSame('expired', DB::table('subscriptions')->where('id', $unpaid)->value('status'));
        $this->assertSame(0, app(BundleWallet::class)->balance($other)['included']);
    }

    public function test_a_usd_top_up_order_keeps_exact_credits_and_its_bill_line(): void
    {
        $this->web()->post(route('admin.billing-credits.top-up'), ['amount' => '2.50', 'currency' => 'USD', 'idempotency_key' => 'top-1'])->assertRedirect();

        $order = DB::table('orders')->where('order_type', 'credit_top_up')->sole();
        $this->assertSame(['USD', 250], [$order->currency, (int) $order->total_minor]);
        $line = json_decode($order->line_items, true)[0];
        // $2.50 buys 200.00 credits = 20,000 wallet units.
        $this->assertSame(['top_up', 20000], [$line['type'], $line['units']]);
        $this->assertSame('Wallet top-up: 200.00 credits', InvoiceService::lines($order, null, (object) ['subtotal_minor' => 250, 'total_minor' => 250])[0]['name']);
    }

    public function test_a_shortfall_is_rounded_to_the_cent_and_the_gateway_minimum_applies(): void
    {
        $gap = app(BundleCheckout::class)->topUpForShortfall(25, 'USD');
        $this->assertSame([1, 100], [$gap['needed_minor'], $gap['charge_minor']]);
        config(['billing.minimum_top_up_minor.USD' => 1]);
        $this->assertSame(1, app(BundleCheckout::class)->topUpForShortfall(25, 'USD')['charge_minor']);
    }

    public function test_billing_pages_show_the_packages_in_both_currencies(): void
    {
        $this->bundleSubscribe($this->business, 'grow');

        $this->web()->get(route('admin.billing-credits.current-plan'))->assertOk()->assertSee('Grow')->assertSee('ग्रो')->assertSee('1,000.00');
        $this->web()->get(route('admin.billing-credits.plan-comparison', ['currency' => 'INR']))->assertOk()
            ->assertSeeInOrder(['Launch', '$12', 'Grow', '$30', 'Scale', '$72', 'Empire', 'Custom quote', 'Request a quote']);
        $this->web()->get(route('admin.billing-credits.credit-wallet'))->assertOk()->assertSee('Standard AI reply')->assertSee('0.25');
        $this->web()->get(route('admin.billing-credits.buy-credit-pack'))->assertOk()->assertSee('$1 buys 80 credits')->assertDontSee('₹1 buys 1 credit');
    }

    private function web(): static
    {
        return $this->actingAs($this->owner)->withSession(['active_business_id' => $this->business]);
    }

    private function member(string $role): User
    {
        $user = $this->bundleUser(Str::headline($role));
        DB::table('business_user')->insert(['business_id' => $this->business, 'user_id' => $user->id, 'role_id' => DB::table('roles')->whereNull('business_id')->where('code', $role)->value('id'),
            'employment_status' => 'active', 'joined_at' => now(), 'is_primary' => false, 'created_at' => now(), 'updated_at' => now()]);

        return $user;
    }

    private function connectWhatsapp(): void
    {
        DB::table('whatsapp_accounts')->insert(['public_id' => (string) Str::ulid(), 'business_id' => $this->business, 'provider' => 'evolution', 'waba_id' => 'w', 'phone_number_id' => 'p',
            'display_phone_number' => '919999999999', 'business_account_name' => 'Shop', 'access_token_encrypted' => encrypt('x'), 'connected_by' => $this->owner->id,
            'connected_at' => now(), 'settings' => '{}', 'connection_status' => 'connected', 'created_at' => now(), 'updated_at' => now()]);
    }
}
