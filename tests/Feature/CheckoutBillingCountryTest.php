<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Billing\BillingCountry;
use App\Services\Billing\MonthlyBundle;
use App\Services\Billing\PackageGst;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\Fixtures\BundleAccounts;
use Tests\TestCase;

/**
 * Checkout rules: a business billed in India pays the package price in rupees plus 18% GST; a business billed
 * outside India pays the US-dollar equivalent (no markup, rounded up to a whole dollar) without Indian GST.
 * The billing address decides, then a GSTIN, and only without either the country the person browses from.
 */
class CheckoutBillingCountryTest extends TestCase
{
    use BundleAccounts, RefreshDatabase;

    private User $owner;

    private int $business;

    private string $base;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->travelTo(Carbon::parse('2026-12-19 10:00:00'));
        $this->owner = $this->bundleUser();
        $this->business = $this->bundleBusiness($this->owner);
        $this->base = '/api/v1/businesses/'.DB::table('businesses')->where('id', $this->business)->value('public_id');
    }

    public function test_the_example_500_rupees_is_590_in_india_and_its_dollar_equivalent_abroad(): void
    {
        $this->assertSame(59000, PackageGst::withGst(50000));
        // ₹500 at the reference rate of ₹92 = $1 is $5.43, rounded up to $6. No markup is added.
        $this->assertSame(0, MonthlyBundle::data()['usd_rule']['markup_percent']);
        $this->assertSame(600, MonthlyBundle::usdFromInr(50000));
        $this->assertSame(1100, MonthlyBundle::price('launch', 'USD'), '₹999 is $10.86, so $11.');
    }

    public function test_an_indian_billing_address_pays_rupees_with_gst_even_from_abroad(): void
    {
        $this->address('IN', 'Maharashtra');
        $this->actingAs($this->owner, 'sanctum');
        $abroad = ['REMOTE_ADDR' => '173.245.48.1', 'HTTP_CF_CONNECTING_IP' => '8.8.8.8', 'HTTP_CF_IPCOUNTRY' => 'US'];

        $this->withServerVariables($abroad)->getJson($this->base.'/credits')->assertOk()
            ->assertJsonPath('data.billing', ['country' => 'IN', 'currency' => 'INR', 'gst_percent' => 18]);
        $this->withServerVariables($abroad)->postJson($this->base.'/subscription/preview-change', ['plan_id' => 'launch'])->assertOk()
            ->assertJsonPath('data.currency', 'INR')->assertJsonPath('data.taxable_minor', 99900)
            ->assertJsonPath('data.tax_minor', 17982)->assertJsonPath('data.total_minor', 117882)
            ->assertJsonPath('data.tax_lines.0.name', 'CGST (9%)')->assertJsonPath('data.tax_lines.1.name', 'SGST (9%)');

        // An older app that still lets people pick dollars is told why, and nothing is ordered.
        $this->postJson($this->base.'/subscription/preview-change', ['plan_id' => 'launch', 'currency' => 'USD'])
            ->assertUnprocessable()->assertJsonValidationErrors('currency', 'error.fields');
        $this->postJson($this->base.'/subscription/change', ['plan_id' => 'launch', 'currency' => 'USD', 'idempotency_key' => 'usd-from-india'])
            ->assertUnprocessable();
        $this->assertSame(0, DB::table('orders')->count());
    }

    public function test_a_billing_address_outside_india_pays_dollars_without_gst_even_with_a_gstin(): void
    {
        DB::table('businesses')->where('id', $this->business)->update(['gst_number' => '27ABCDE1234F1Z5']);
        $this->address('US', 'Texas');
        $this->actingAs($this->owner, 'sanctum');
        $inIndia = ['REMOTE_ADDR' => '173.245.48.1', 'HTTP_CF_CONNECTING_IP' => '49.36.1.1', 'HTTP_CF_IPCOUNTRY' => 'IN'];

        $this->withServerVariables($inIndia)->getJson($this->base.'/credits')->assertOk()
            ->assertJsonPath('data.billing', ['country' => 'US', 'currency' => 'USD', 'gst_percent' => 0]);
        $this->withServerVariables($inIndia)->postJson($this->base.'/subscription/preview-change', ['plan_id' => 'launch'])->assertOk()
            ->assertJsonPath('data.currency', 'USD')->assertJsonPath('data.taxable_minor', 1100)
            ->assertJsonPath('data.tax_minor', 0)->assertJsonPath('data.tax_lines', [])->assertJsonPath('data.total_minor', 1100);
        $this->postJson($this->base.'/subscription/preview-change', ['plan_id' => 'launch', 'currency' => 'INR'])
            ->assertUnprocessable()->assertJsonValidationErrors('currency', 'error.fields');
    }

    public function test_without_an_address_a_gstin_means_india_and_otherwise_the_visitor_country_decides(): void
    {
        $this->assertNull(BillingCountry::of($this->business));
        $this->actingAs($this->owner, 'sanctum');
        $this->withServerVariables(['REMOTE_ADDR' => '173.245.48.1', 'HTTP_CF_CONNECTING_IP' => '8.8.8.8', 'HTTP_CF_IPCOUNTRY' => 'GB'])
            ->getJson($this->base.'/credits')->assertJsonPath('data.billing', ['country' => null, 'currency' => 'USD', 'gst_percent' => 0]);
        $this->withServerVariables(['REMOTE_ADDR' => '173.245.48.1', 'HTTP_CF_CONNECTING_IP' => '49.36.1.1', 'HTTP_CF_IPCOUNTRY' => 'IN'])
            ->getJson($this->base.'/credits')->assertJsonPath('data.billing', ['country' => null, 'currency' => 'INR', 'gst_percent' => 18]);

        DB::table('businesses')->where('id', $this->business)->update(['gst_number' => '29ABCDE1234F1Z5']);
        $this->assertSame('IN', BillingCountry::of($this->business));
        $this->withServerVariables(['REMOTE_ADDR' => '173.245.48.1', 'HTTP_CF_CONNECTING_IP' => '8.8.8.8', 'HTTP_CF_IPCOUNTRY' => 'GB'])
            ->postJson($this->base.'/subscription/preview-change', ['plan_id' => 'launch'])->assertOk()
            ->assertJsonPath('data.currency', 'INR')->assertJsonPath('data.tax_lines.0.name', 'IGST (18%)')->assertJsonPath('data.total_minor', 117882);
    }

    public function test_dollar_orders_never_carry_indian_gst(): void
    {
        $this->address('IN', 'Maharashtra');
        $this->assertSame([], app(PackageGst::class)->lines($this->business, 'USD', 1100));
        $this->assertCount(2, app(PackageGst::class)->lines($this->business, 'INR', 99900));
    }

    public function test_the_web_package_pages_follow_the_billing_address(): void
    {
        $this->address('US', 'Texas');
        $web = $this->actingAs($this->owner)->withSession(['active_business_id' => $this->business])
            ->withServerVariables(['REMOTE_ADDR' => '173.245.48.1', 'HTTP_CF_CONNECTING_IP' => '49.36.1.1', 'HTTP_CF_IPCOUNTRY' => 'IN']);
        $web->get(route('admin.billing-credits.plan-comparison'))->assertOk()
            ->assertSee('$11')->assertSee('per month · no GST')->assertSee('no Indian GST is charged')->assertDontSee('₹999');
        $planId = DB::table('plans')->where('code', 'launch')->value('id');
        $web->get(route('admin.billing-credits.package-checkout', ['plan_id' => $planId]))->assertOk()
            ->assertSeeInOrder(['Base price', '$11', 'GST', 'Not charged', 'Total payable', '$11']);
    }

    private function address(string $iso2, string $state): void
    {
        DB::table('business_addresses')->insert(['business_id' => $this->business, 'address_type' => 'billing', 'is_primary' => true,
            'country_id' => DB::table('countries')->where('iso2', $iso2)->value('id'), 'line1' => 'Billing office',
            'city_name' => $iso2 === 'IN' ? 'Mumbai' : 'Austin', 'state_name' => $state]);
    }
}
