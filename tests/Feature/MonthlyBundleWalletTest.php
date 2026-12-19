<?php

namespace Tests\Feature;

use App\Exceptions\InsufficientCreditsException;
use App\Services\Billing\BundleWallet;
use App\Services\Billing\CreditLedgerService;
use App\Services\Billing\MonthlyBundle;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\Fixtures\BundleAccounts;
use Tests\TestCase;

/** Monthly Bundle v1.1, pages 4, 6, 7 and 8: the wallet and the acceptance examples. */
class MonthlyBundleWalletTest extends TestCase
{
    use BundleAccounts, RefreshDatabase;

    private BundleWallet $wallet;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->travelTo(Carbon::parse('2026-12-16 10:00:00'));
        $this->wallet = app(BundleWallet::class);
    }

    public function test_launch_allowance_1000_ai_replies_use_250_credits(): void
    {
        $business = $this->account('launch');
        $this->replies($business, 1000);

        $this->assertSame('250.00', $this->used($business));
        $this->assertSame(0, $this->wallet->balance($business)['included']);
    }

    public function test_two_ai_replies_and_one_manual_reply_use_half_a_credit(): void
    {
        $business = $this->account('launch');
        $this->replies($business, 2, perEvent: true);
        // A manual reply costs 0.00 credit, so nothing is taken.
        $this->assertSame(0, MonthlyBundle::rateUnits('manual_reply'));

        $this->assertSame('0.50', $this->used($business));
        $this->assertSame(2, DB::table('credit_transactions')->where('transaction_type', 'ai_reply')->count());
    }

    public function test_grow_allowance_covers_2400_replies_and_50_images(): void
    {
        $business = $this->account('grow');
        $this->replies($business, 2400);
        $this->images($business, 50);

        $this->assertSame('1,000.00', $this->used($business));
        $this->assertSame(0, $this->wallet->balance($business)['available']);
        $this->assertSame('₹2,499', MonthlyBundle::money(MonthlyBundle::price('grow', 'INR'), 'INR'));
        $this->assertSame('$28', MonthlyBundle::money(MonthlyBundle::price('grow', 'USD'), 'USD'));
    }

    public function test_grow_extra_usage_asks_for_200_rupees_or_two_and_a_half_dollars(): void
    {
        foreach (['INR' => ['₹200', '₹2,699'], 'USD' => ['$2.50', '$30.50']] as $currency => [$topUp, $total]) {
            $business = $this->account('grow', $currency);
            $this->spendCredits($business, 1000);
            $gap = $this->shortfall(fn () => $this->spendCredits($business, 200, 'extra'));
            $pay = MonthlyBundle::topUpForGap($gap, $currency);
            $this->assertSame($topUp, MonthlyBundle::money($pay, $currency));
            $this->assertSame($total, MonthlyBundle::money(MonthlyBundle::price('grow', $currency) + $pay, $currency));

            $this->topUp($business, $pay, $currency);
            $this->spendCredits($business, 200, 'extra');
            $this->assertSame('1,200.00', $this->used($business));
            $this->assertSame(0, $this->wallet->balance($business)['available']);
        }
    }

    public function test_grow_with_200_credits_already_bought_needs_no_top_up(): void
    {
        $business = $this->account('grow');
        $this->topUp($business, 20000, 'INR');
        $this->spendCredits($business, 1200);

        $this->assertSame(0, $this->wallet->balance($business)['available']);
        $this->assertSame('₹2,499', MonthlyBundle::money(MonthlyBundle::price('grow', 'INR'), 'INR'));
    }

    public function test_one_reply_after_the_scale_allowance_costs_a_quarter_rupee_or_one_cent_and_keeps_055(): void
    {
        foreach (['INR' => ['₹0.25', '₹5,999.25', 0], 'USD' => ['$0.01', '$66.01', 55]] as $currency => [$topUp, $total, $left]) {
            $business = $this->account('scale', $currency);
            $this->spendCredits($business, 3125);
            $gap = $this->shortfall(fn () => $this->replies($business, 1, perEvent: true, tag: 'over'));
            $this->assertSame(25, $gap);
            $pay = MonthlyBundle::topUpForGap($gap, $currency);
            $this->assertSame($topUp, MonthlyBundle::money($pay, $currency));
            $this->assertSame($total, MonthlyBundle::money(MonthlyBundle::price('scale', $currency) + $pay, $currency));

            $this->topUp($business, $pay, $currency);
            $this->replies($business, 1, perEvent: true, tag: 'over');
            $this->assertSame($left, $this->wallet->balance($business)['purchased'], $currency);
        }
    }

    public function test_grow_wallet_example_and_renewal(): void
    {
        $business = $this->account('grow');
        $this->assertSame(100000, $this->wallet->balance($business)['included']);
        $this->topUp($business, 625, 'USD'); // $6.25 x 80 = 500 credits, the same as ₹500 x 1.
        $this->replies($business, 2, perEvent: true);
        $this->images($business, 5);
        $this->replies($business, 1, perEvent: true, tag: 'more');

        $balance = $this->wallet->balance($business);
        $this->assertSame(['959.25', '500.00', '1,459.25'], [MonthlyBundle::credits($balance['included']), MonthlyBundle::credits($balance['purchased']), MonthlyBundle::credits($balance['available'])]);

        // Renewal: the unused 959.25 included credits expire, 1,000 fresh credits arrive and the 500 bought credits stay.
        $this->travel(32)->days();
        $this->bundleSubscribe($business, 'grow', 'INR');
        $balance = $this->wallet->balance($business);
        $this->assertSame([100000, 50000], [$balance['included'], $balance['purchased']]);
        $expired = DB::table('credit_transactions')->where('transaction_type', 'allowance_expired')->first();
        $this->assertSame([95925, -95925], [(int) $expired->units, (int) $expired->included_change]);
        $this->assertSame(2, DB::table('credit_transactions')->where('transaction_type', 'allowance_granted')->count());
    }

    public function test_a_repeated_event_returns_the_saved_result_and_charges_once(): void
    {
        $business = $this->account('launch');
        $ledger = app(CreditLedgerService::class);
        $first = $ledger->debitUnits($business, null, null, 25, 'ai_reply', 'whatsapp_message', 'msg-1', 'AI reply');
        $second = $ledger->debitUnits($business, null, null, 25, 'ai_reply', 'whatsapp_message', 'msg-1', 'AI reply');

        $this->assertSame($first, $second);
        $this->assertSame('0.25', $this->used($business));
        $event = DB::table('credit_transactions')->find($first);
        $this->assertSame([1, 25, -25, 0, 24975, 0], [(int) $event->quantity, (int) $event->rate_units, (int) $event->included_change, (int) $event->purchased_change, (int) $event->included_after, (int) $event->purchased_after]);
        $this->assertNotNull($event->cycle_key);
    }

    public function test_the_owner_is_told_at_80_and_100_percent_once_per_cycle(): void
    {
        $business = $this->account('launch');
        $this->spendCredits($business, 199);
        $this->assertSame(0, $this->alerts());
        $this->spendCredits($business, 1, 'a');
        $this->spendCredits($business, 10, 'b');
        $this->assertSame(1, $this->alerts());
        $this->spendCredits($business, 40, 'c');
        $this->assertSame(2, $this->alerts());
        $this->assertStringContainsString('250.00 of 250.00', DB::table('notifications')->where('type', 'credit_allowance_used')->pluck('data')->implode(' '));
    }

    public function test_the_trial_gives_62_50_credits_once_for_250_replies(): void
    {
        $business = $this->account('trial');
        $this->assertSame(6250, $this->wallet->balance($business)['included']);
        $this->replies($business, 250);
        $this->assertSame(0, $this->wallet->balance($business)['available']);
        $this->assertSame(1, DB::table('credit_transactions')->where('transaction_type', 'trial_credits')->count());
    }

    public function test_all_businesses_of_an_account_share_one_wallet(): void
    {
        $owner = $this->bundleUser();
        $first = $this->bundleBusiness($owner, 'First');
        $second = $this->bundleBusiness($owner, 'Second');
        $this->bundleSubscribe($first, 'scale');
        $this->replies($second, 4, perEvent: true);

        $this->assertSame($this->wallet->balance($first)['included'], $this->wallet->balance($second)['included']);
        $this->assertSame(312400, $this->wallet->balance($first)['included']);
        $this->assertSame(1, DB::table('credit_wallets')->count());
        $this->assertSame(4, DB::table('credit_transactions')->where('transaction_type', 'ai_reply')->where('business_id', $second)->count());
    }

    public function test_reserved_credits_are_charged_from_included_first_and_released_holds_return(): void
    {
        $business = $this->account('launch');
        $this->topUp($business, 100000, 'INR');
        $hold = $this->wallet->reserve($business, 80000, 'video', 'job', 'j1', 'hold-1');
        $this->assertSame(25000 + 100000 - 80000, $this->wallet->balance($business)['available']);
        $this->wallet->consume($hold->id, 80000, ['key' => 'video-j1', 'type' => 'ai_video_generation', 'description' => 'Video']);
        $balance = $this->wallet->balance($business);
        $this->assertSame([0, 45000, 0], [$balance['included'], $balance['purchased'], $balance['reserved']]);

        $second = $this->wallet->reserve($business, 1000, 'video', 'job', 'j2', 'hold-2');
        $this->wallet->release($second->id);
        $this->assertSame(45000, $this->wallet->balance($business)['available']);
    }

    private function account(string $code, string $currency = 'INR'): int
    {
        $business = $this->bundleBusiness($this->bundleUser());
        $this->bundleSubscribe($business, $code, $currency);

        return $business;
    }

    private function replies(int $business, int $count, bool $perEvent = false, string $tag = 'r'): void
    {
        $rate = MonthlyBundle::rateUnits('ai_reply');
        $ledger = app(CreditLedgerService::class);
        if (! $perEvent) {
            $ledger->debitUnits($business, null, null, $rate * $count, 'ai_reply', 'test_batch', $tag.'-'.$business.'-batch-'.$count, $count.' AI replies', [], $count, $rate);

            return;
        }
        for ($i = 1; $i <= $count; $i++) {
            $ledger->debitUnits($business, null, null, $rate, 'ai_reply', 'whatsapp_message', $tag.'-'.$business.'-'.$i, 'AI reply');
        }
    }

    private function images(int $business, int $count): void
    {
        $rate = MonthlyBundle::rateUnits('ai_image');
        app(CreditLedgerService::class)->debitUnits($business, null, null, $rate * $count, 'ai_image_generation', 'test_batch', 'img-'.$business.'-'.$count, $count.' AI images', [], $count, $rate);
    }

    private function spendCredits(int $business, int $credits, string $tag = 'use'): void
    {
        app(CreditLedgerService::class)->debit($business, null, 1, $credits, 'test_usage', 'test', $tag.'-'.$business.'-'.$credits, 'Usage');
    }

    private function topUp(int $business, int $minor, string $currency): void
    {
        $this->wallet->add($business, MonthlyBundle::unitsForPayment($minor, $currency), ['key' => 'top-up-'.$business.'-'.$minor.'-'.$currency, 'type' => 'top_up', 'description' => 'Top-up']);
    }

    private function shortfall(callable $action): int
    {
        try {
            $action();
        } catch (InsufficientCreditsException $e) {
            return $e->gapUnits();
        }
        $this->fail('The wallet should have asked for a top-up.');
    }

    private function used(int $business): string
    {
        $units = (int) DB::table('credit_transactions')->where('direction', 'debit')->where('transaction_type', '!=', 'allowance_expired')
            ->whereIn('wallet_id', DB::table('credit_wallets')->where('business_id', $business)->pluck('id'))->sum('units');

        return MonthlyBundle::credits($units);
    }

    private function alerts(): int
    {
        return DB::table('notifications')->where('type', 'credit_allowance_used')->count();
    }
}
