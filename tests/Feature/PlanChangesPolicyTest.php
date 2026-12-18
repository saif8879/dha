<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Billing\BillingCycles;
use App\Services\Billing\BundleCheckout;
use App\Services\Billing\OrderSettlementService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Tests\Fixtures\BundleAccounts;
use Tests\TestCase;

/** Refund and Cancellation Policy, sections 1 and 2: cancel, upgrade, downgrade and add-on removal. */
class PlanChangesPolicyTest extends TestCase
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

    public function test_an_upgrade_starts_at_once_and_takes_the_unused_days_off_the_price(): void
    {
        $start = Carbon::parse('2026-12-01 00:00:00');
        $id = $this->bundleSubscribe($this->business, 'launch', 'INR', $start);
        $built = app(BundleCheckout::class)->packageOrder($this->business, 'grow', 'INR', [], 'up1');
        $lines = json_decode($built['order']['line_items'], true);

        $expected = intdiv(99900 * ($start->copy()->addMonth()->getTimestamp() - now()->getTimestamp()), $start->copy()->addMonth()->getTimestamp() - $start->getTimestamp());
        $this->assertSame(['base', 'credit', 'tax', 'tax'], array_column($lines, 'type'));
        $this->assertSame(-$expected, $lines[1]['amount_minor']);
        $this->assertSame(249900 - $expected, $built['order']['subtotal_minor']);
        $this->assertSame($built['order']['subtotal_minor'] + $built['order']['tax_minor'], $built['order']['total_minor']);
        $this->assertSame('upgrade', $built['meta']['change']);

        $this->settle($built);
        $subscription = DB::table('subscriptions')->find($id);
        $this->assertSame('grow', DB::table('plans')->where('id', $subscription->plan_id)->value('code'));
        $this->assertTrue(Carbon::parse($subscription->current_period_start)->equalTo(now()));
        $change = DB::table('subscription_changes')->where('subscription_id', $id)->latest('id')->first();
        $this->assertSame(['upgrade', $expected], [$change->change_type, (int) $change->proration_amount_minor]);
    }

    public function test_a_downgrade_waits_for_the_next_billing_date(): void
    {
        $id = $this->bundleSubscribe($this->business, 'grow', 'INR', Carbon::parse('2026-12-10 00:00:00'));
        $built = app(BundleCheckout::class)->packageOrder($this->business, 'launch', 'INR', [], 'down1');
        $this->assertSame(['base', 'tax', 'tax'], array_column(json_decode($built['order']['line_items'], true), 'type'));
        $this->assertSame('downgrade', $built['meta']['change']);

        $this->settle($built);
        $this->assertSame('grow', $this->planOf($id));
        $this->assertSame('launch', DB::table('plans')->where('id', json_decode(DB::table('subscriptions')->where('id', $id)->value('metadata'), true)['next_cycle']['plan_id'])->value('code'));
        // Only one cycle can wait in line from checkout.
        $this->assertThrows(fn () => app(BundleCheckout::class)->packageOrder($this->business, 'launch', 'INR', [], 'down2'), ValidationException::class);

        $this->travelTo(Carbon::parse('2027-01-10 00:30:00'));
        app(BillingCycles::class)->closeEndedCycles();
        $this->assertSame('launch', $this->planOf($id));
        $this->assertSame('active', DB::table('subscriptions')->where('id', $id)->value('status'));
    }

    public function test_a_second_paid_cycle_never_replaces_the_first(): void
    {
        $id = $this->bundleSubscribe($this->business, 'grow', 'INR', Carbon::parse('2026-12-10 00:00:00'));
        $cycles = app(BillingCycles::class);
        $cycles->queue(DB::table('subscriptions')->find($id), DB::table('plans')->where('code', 'grow')->value('id'), 'INR', [], $this->owner->id, 'SUB-A');
        $cycles->queue(DB::table('subscriptions')->find($id), DB::table('plans')->where('code', 'launch')->value('id'), 'INR', [], $this->owner->id, 'SUB-B');

        $this->travelTo(Carbon::parse('2027-01-10 00:30:00'));
        $cycles->closeEndedCycles();
        $this->assertSame('grow', $this->planOf($id));
        $this->travelTo(Carbon::parse('2027-02-10 00:30:00'));
        $cycles->closeEndedCycles();
        $this->assertSame('launch', $this->planOf($id));
        $this->assertSame('active', DB::table('subscriptions')->where('id', $id)->value('status'));
    }

    public function test_the_owner_can_cancel_and_keeps_the_package_until_the_paid_period_ends(): void
    {
        $id = $this->bundleSubscribe($this->business, 'launch', 'INR', Carbon::parse('2026-12-10 00:00:00'));
        $this->web()->get(route('admin.billing-credits.current-plan'))->assertOk()->assertSee('Cancel package');

        $member = $this->bundleUser('Team Member');
        DB::table('business_user')->insert(['business_id' => $this->business, 'user_id' => $member->id, 'role_id' => DB::table('roles')->whereNull('business_id')->where('code', 'branch_manager')->value('id'), 'employment_status' => 'active', 'joined_at' => now(), 'is_primary' => false, 'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs($member)->withSession(['active_business_id' => $this->business])->post(route('admin.billing-credits.cancel'))->assertForbidden();

        $this->web()->post(route('admin.billing-credits.cancel'), ['reason' => 'Trying another tool'])->assertSessionHas('success');
        $subscription = DB::table('subscriptions')->find($id);
        $this->assertNotNull($subscription->cancelled_at);
        $this->assertTrue(Carbon::parse($subscription->ends_at)->equalTo(Carbon::parse('2027-01-10 00:00:00')));
        $this->web()->get(route('admin.billing-credits.current-plan'))->assertOk()->assertSee('Package cancelled')->assertSee('Keep my package');

        // Changing their mind before the end keeps it going.
        $this->web()->post(route('admin.billing-credits.resume'))->assertSessionHas('success');
        $this->assertNull(DB::table('subscriptions')->where('id', $id)->value('cancelled_at'));

        $this->web()->post(route('admin.billing-credits.cancel'));
        $this->travelTo(Carbon::parse('2027-01-10 00:30:00'));
        app(BillingCycles::class)->closeEndedCycles();
        $this->assertSame('expired', DB::table('subscriptions')->where('id', $id)->value('status'));
    }

    public function test_paying_a_renewal_undoes_a_cancellation(): void
    {
        $id = $this->bundleSubscribe($this->business, 'launch', 'INR', Carbon::parse('2026-12-10 00:00:00'));
        $this->web()->post(route('admin.billing-credits.cancel'));
        $this->settle(app(BundleCheckout::class)->packageOrder($this->business, 'launch', 'INR', [], 'renew1'));

        $this->assertNull(DB::table('subscriptions')->where('id', $id)->value('cancelled_at'));
        $this->assertNotNull(json_decode(DB::table('subscriptions')->where('id', $id)->value('metadata'), true)['next_cycle'] ?? null);
    }

    public function test_add_ons_removed_now_drop_from_the_next_billing_date(): void
    {
        $this->bundleSubscribe($this->business, 'grow', 'INR', Carbon::parse('2026-12-10 00:00:00'), ['users' => 2, 'branches' => 1]);
        $this->web()->get(route('admin.billing-credits.current-plan'))->assertOk()->assertSee('Remove add-ons from your next billing date');

        $this->web()->post(route('admin.billing-credits.add-ons.remove'), ['keep' => ['users' => 0, 'branches' => 1]])->assertSessionHas('success');
        // This cycle keeps what was paid for.
        $this->assertSame(2, \App\Services\Billing\BillingAccount::forBusiness($this->business)->addOns()['users']);
        // The renewal offers the lower number.
        $this->web()->get(route('admin.billing-credits.plan-comparison'))->assertOk()
            ->assertSee('id="grow-users" class="form-control form-control-sm" type="number" min="0" max="500" value="0"', false)
            ->assertSee('id="grow-branches" class="form-control form-control-sm" type="number" min="0" max="500" value="1"', false);
    }

    public function test_the_app_can_cancel_and_resume_too(): void
    {
        $id = $this->bundleSubscribe($this->business, 'launch', 'INR', Carbon::parse('2026-12-10 00:00:00'));
        Sanctum::actingAs($this->owner);
        $base = '/api/v1/businesses/'.DB::table('businesses')->where('id', $this->business)->value('public_id');

        $this->postJson($base.'/subscription/cancel', ['reason' => 'Busy season over'])->assertOk()->assertJsonPath('data.ends_at', fn ($value) => $value !== null);
        $this->assertNotNull(DB::table('subscriptions')->where('id', $id)->value('cancelled_at'));
        $this->postJson($base.'/subscription/resume')->assertOk();
        $this->assertNull(DB::table('subscriptions')->where('id', $id)->value('cancelled_at'));
    }

    private function settle(array $built): void
    {
        DB::table('orders')->insert($built['order'] + ['public_id' => (string) Str::ulid(), 'business_id' => $this->business, 'user_id' => $this->owner->id, 'tax_minor' => 0, 'status' => 'paid', 'created_at' => now(), 'updated_at' => now()]);
        $plan = DB::table('plans')->where('id', $built['order']['plan_id'])->first();
        $addOns = collect(json_decode($built['order']['line_items'], true))->where('type', 'add_on')->mapWithKeys(fn ($line) => [$line['resource'] => $line['quantity']])->all();
        app(OrderSettlementService::class)->activatePlan($this->business, $plan, $this->owner->id, 'paid_order', $built['order']['currency'], $addOns, $built['order']['order_number']);
    }

    private function planOf(int $subscriptionId): string
    {
        return (string) DB::table('plans')->where('id', DB::table('subscriptions')->where('id', $subscriptionId)->value('plan_id'))->value('code');
    }

    private function web(): static
    {
        return $this->actingAs($this->owner)->withSession(['active_business_id' => $this->business]);
    }
}
