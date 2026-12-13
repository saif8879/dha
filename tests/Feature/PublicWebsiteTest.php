<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Auth\OtpDeliveryService;
use Database\Seeders\BillingPlanSeeder;
use Database\Seeders\LanguageSeeder;
use Database\Seeders\LeadConfigurationSeeder;
use Database\Seeders\RegistrationMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Mockery;
use Tests\TestCase;

class PublicWebsiteTest extends TestCase
{
    use RefreshDatabase;

    private const PHONE = ['cc' => '91', 'phone' => '9876543210'];

    private ?string $code = null;

    public function test_home_page_shows_the_paid_plans_from_the_plans_table(): void
    {
        $this->seed(BillingPlanSeeder::class);
        DB::table('plans')->where('code', 'starter')->update(['price_minor' => 123450]);

        $this->withoutVite()->get('/')->assertOk()->assertInertia(fn ($page) => $page->component('Website/Home')
            ->has('plans', 3)
            ->where('plans.0.code', 'starter')->where('plans.0.symbol', '₹')->where('plans.0.amount', 1234.5)
            ->where('plans.1.featured', true)->has('plans.1.features.0'));
    }

    public function test_old_page_links_go_to_the_matching_section(): void
    {
        foreach (['features' => '/#features', 'pricing' => '/#pricing', 'about' => '/', 'blogs' => '/', 'contact' => '/#contact', 'demo' => '/#demo'] as $page => $target) {
            $this->assertStringEndsWith($target, (string) $this->get('/website/'.$page)->assertRedirect()->headers->get('Location'));
        }
    }

    public function test_a_verified_visitor_becomes_one_lead_in_the_dhanode_crm(): void
    {
        $businessId = $this->leadsBusiness();
        $this->expectCode();

        $this->postJson('/website/demo/send-otp', self::PHONE)->assertOk()->assertJson(['ok' => true, 'resend_after' => config('auth_otp.resend_after_seconds')]);
        $this->postJson('/website/demo/verify-otp', self::PHONE + ['code' => $this->code])->assertOk();
        $this->postJson('/website/demo/request', $this->details())->assertOk();

        $lead = DB::table('leads')->where('business_id', $businessId)->sole();
        $this->assertSame(['Priya', 'Sharma Rao', '+91', '9876543210', 'Asha Homes'], [$lead->first_name, $lead->last_name, $lead->mobile_country_code, $lead->mobile, $lead->company_name]);
        $this->assertSame('Website demo form', DB::table('lead_sources')->where('id', $lead->source_id)->value('name'));
        $this->assertSame('new', DB::table('lead_statuses')->where('id', $lead->status_id)->value('code'));
        $this->assertDatabaseHas('lead_activities', ['lead_id' => $lead->id, 'activity_type' => 'lead_created']);
        $this->assertDatabaseMissing('otp_requests', ['otp_hash' => $this->code]);

        // The same verification cannot be used for a second request.
        $this->postJson('/website/demo/request', $this->details())->assertUnprocessable();
        $this->assertSame(1, DB::table('leads')->count());
    }

    public function test_a_request_needs_the_verified_number_within_ten_minutes(): void
    {
        $this->leadsBusiness();
        $this->expectCode();
        $this->postJson('/website/demo/request', $this->details())->assertUnprocessable();

        $this->postJson('/website/demo/send-otp', self::PHONE)->assertOk();
        $this->postJson('/website/demo/verify-otp', self::PHONE + ['code' => $this->code])->assertOk();
        $this->postJson('/website/demo/request', ['phone' => '9876543211'] + $this->details())->assertUnprocessable();
        $this->travel(11)->minutes();
        $this->postJson('/website/demo/request', $this->details())->assertUnprocessable();
        $this->assertSame(0, DB::table('leads')->count());
    }

    public function test_wrong_codes_are_refused_and_the_code_stops_working_after_five_tries(): void
    {
        $this->leadsBusiness();
        $this->expectCode();
        $this->postJson('/website/demo/send-otp', self::PHONE)->assertOk();
        $wrong = $this->code === '123456' ? '654321' : '123456';
        foreach (range(1, 5) as $try) {
            $this->postJson('/website/demo/verify-otp', self::PHONE + ['code' => $wrong])->assertUnprocessable();
        }
        $this->postJson('/website/demo/verify-otp', self::PHONE + ['code' => $this->code])->assertTooManyRequests();
    }

    public function test_codes_are_limited_per_number_and_per_network(): void
    {
        $this->leadsBusiness();
        $this->expectCode(4);
        $this->postJson('/website/demo/send-otp', self::PHONE)->assertOk();
        $this->postJson('/website/demo/send-otp', self::PHONE)->assertTooManyRequests();
        foreach (['9876543211', '9876543212', '9876543213'] as $phone) {
            $this->postJson('/website/demo/send-otp', ['cc' => '91', 'phone' => $phone])->assertOk();
        }
        $this->postJson('/website/demo/send-otp', ['cc' => '91', 'phone' => '9876543214'])->assertTooManyRequests()->assertHeader('Retry-After');
    }

    public function test_no_sms_is_sent_for_a_wrong_number_or_when_requests_have_nowhere_to_go(): void
    {
        $this->expectCode(0);
        $this->postJson('/website/demo/send-otp', ['cc' => '91', 'phone' => '12345'])->assertJsonValidationErrors('phone');
        $this->postJson('/website/demo/send-otp', ['cc' => '1', 'phone' => '9876543210'])->assertJsonValidationErrors('cc');
        $this->postJson('/website/demo/send-otp', self::PHONE)->assertStatus(503);
    }

    private function details(): array
    {
        return self::PHONE + ['name' => ' Priya  Sharma Rao ', 'business' => 'Asha Homes', 'industry' => 'Real estate'];
    }

    private function expectCode(int $times = 1): void
    {
        $delivery = Mockery::mock(OtpDeliveryService::class);
        $delivery->shouldReceive('send')->times($times)->andReturnUsing(function (string $channel, string $destination, string $code): void {
            $this->code = $code;
        });
        $this->app->instance(OtpDeliveryService::class, $delivery);
    }

    private function leadsBusiness(): int
    {
        $owner = User::create(['public_id' => (string) Str::ulid(), 'name' => 'Dhanode Sales', 'email' => 'sales@example.test', 'status' => 'active', 'platform_role' => 'user', 'timezone' => 'Asia/Kolkata']);
        $publicId = (string) Str::ulid();
        $this->seed([LanguageSeeder::class, RegistrationMasterSeeder::class]);
        $id = DB::table('businesses')->insertGetId([
            'public_id' => $publicId, 'owner_user_id' => $owner->id, 'category_id' => DB::table('business_categories')->value('id'),
            'default_language_id' => DB::table('languages')->value('id'), 'name' => 'Dhanode', 'slug' => 'dhanode',
            'timezone' => 'Asia/Kolkata', 'currency_code' => 'INR', 'date_format' => 'd-m-Y', 'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->seed(LeadConfigurationSeeder::class);
        config(['services.website.leads_business_id' => $publicId]);

        return $id;
    }
}
