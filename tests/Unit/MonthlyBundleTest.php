<?php

namespace Tests\Unit;

use App\Services\Billing\MonthlyBundle;
use Tests\TestCase;

/** The price list must match the Monthly Bundle handoff v1.1 (15 Dec 2026), page by page. */
class MonthlyBundleTest extends TestCase
{
    public function test_package_names_prices_credits_and_limits_match_the_handoff(): void
    {
        $this->assertSame(['launch', 'grow', 'scale'], MonthlyBundle::checkoutCodes());
        $this->assertSame(['Launch', 'Grow', 'Scale', 'Empire'], array_column(MonthlyBundle::packages(), 'name'));
        $expected = [
            'launch' => [99900, 1100, '250.00', [3, 1, 1, 1, 5000]],
            'grow' => [249900, 2800, '1,000.00', [10, 3, 1, 3, 25000]],
            'scale' => [599900, 6600, '3,125.00', [25, 6, 3, 10, 100000]],
        ];
        foreach ($expected as $code => [$inr, $usd, $credits, $limits]) {
            $this->assertSame($inr, MonthlyBundle::price($code, 'INR'));
            $this->assertSame($usd, MonthlyBundle::price($code, 'USD'));
            $this->assertSame($credits, MonthlyBundle::credits(MonthlyBundle::includedUnits($code)));
            $this->assertSame(array_combine(MonthlyBundle::RESOURCES, $limits), MonthlyBundle::limits($code));
        }
        $this->assertTrue(MonthlyBundle::isCustomQuote('empire'));
        $this->assertNull(MonthlyBundle::limits('empire'));
        $this->expectException(\InvalidArgumentException::class);
        MonthlyBundle::price('empire', 'INR');
    }

    public function test_every_usd_price_is_the_rupee_price_at_92_with_no_markup_rounded_up(): void
    {
        $this->assertSame(0, MonthlyBundle::data()['usd_rule']['markup_percent']);
        $this->assertSame(600, MonthlyBundle::usdFromInr(50000), '₹500 is $5.43, rounded up to $6.');
        foreach (MonthlyBundle::checkoutCodes() as $code) {
            $this->assertSame(MonthlyBundle::usdFromInr(MonthlyBundle::price($code, 'INR')), MonthlyBundle::price($code, 'USD'), $code);
        }
        foreach (array_keys(MonthlyBundle::addOns()) as $resource) {
            $this->assertSame(MonthlyBundle::usdFromInr(MonthlyBundle::addOnPrice($resource, 'INR')), MonthlyBundle::addOnPrice($resource, 'USD'), $resource);
        }
    }

    public function test_add_ons_cover_users_numbers_and_branches_only(): void
    {
        $this->assertSame(['users' => [19900, 300], 'whatsapp_numbers' => [39900, 500], 'branches' => [49900, 600]],
            array_map(fn ($a) => [$a['price_minor']['INR'], $a['price_minor']['USD']], MonthlyBundle::addOns()));
        $this->assertFalse(MonthlyBundle::isAddOn('businesses'));
        $this->assertFalse(MonthlyBundle::isAddOn('customer_records'));
    }

    public function test_wallet_units_rates_trial_and_top_up_rounding(): void
    {
        $this->assertSame(25, MonthlyBundle::rateUnits('ai_reply'));
        $this->assertSame(800, MonthlyBundle::rateUnits('ai_image'));
        $this->assertSame(0, MonthlyBundle::rateUnits('manual_reply'));
        $this->assertSame(6250, MonthlyBundle::trialUnits());
        $this->assertSame(14, MonthlyBundle::trialDays());
        // ₹100 adds 100 credits, $1 adds 80 credits.
        $this->assertSame(10000, MonthlyBundle::unitsForPayment(10000, 'INR'));
        $this->assertSame(8000, MonthlyBundle::unitsForPayment(100, 'USD'));
        // A gap of 0.25 credit: ₹0.25, or $0.01 which buys 0.80 credit.
        $this->assertSame(25, MonthlyBundle::topUpForGap(25, 'INR'));
        $this->assertSame(1, MonthlyBundle::topUpForGap(25, 'USD'));
        $this->assertSame(80, MonthlyBundle::unitsForPayment(1, 'USD'));
        // A gap of 200 credits: ₹200 or $2.50.
        $this->assertSame(20000, MonthlyBundle::topUpForGap(20000, 'INR'));
        $this->assertSame(250, MonthlyBundle::topUpForGap(20000, 'USD'));
    }

    public function test_numbers_are_written_as_in_the_handoff(): void
    {
        $this->assertSame('₹2,499', MonthlyBundle::money(249900, 'INR'));
        $this->assertSame('₹5,999.25', MonthlyBundle::money(599925, 'INR'));
        $this->assertSame('$72.01', MonthlyBundle::money(7201, 'USD'));
        $this->assertSame('$32.50', MonthlyBundle::money(3250, 'USD'));
        $this->assertSame('1,00,000', MonthlyBundle::count(100000));
        $this->assertSame('1,459.25', MonthlyBundle::credits(145925));
        $this->assertSame('62.50', MonthlyBundle::credits(6250));
    }
}
