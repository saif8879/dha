<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Auth\OtpDeliveryService;
use App\Services\Website\ContactMessageService;
use Database\Seeders\BillingPlanSeeder;
use Database\Seeders\LanguageSeeder;
use Database\Seeders\LeadConfigurationSeeder;
use Database\Seeders\RegistrationMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Mockery;
use Tests\TestCase;

class PublicWebsiteTest extends TestCase
{
    use RefreshDatabase;

    private const PHONE = ['cc' => '91', 'phone' => '9876543210'];

    private ?string $code = null;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.website.leads_business_id' => null, 'mail.website_enquiry_address' => null]);
    }

    public function test_the_pricing_page_shows_the_monthly_bundle_in_both_currencies(): void
    {
        $this->withoutVite()->get('/pricing')->assertOk()->assertInertia(fn ($page) => $page->component('Website/Pricing')
            ->where('bundle.currency', 'USD')
            ->has('bundle.packages', 4)
            ->where('bundle.packages.0.code', 'launch')->where('bundle.packages.0.name_hi', 'लॉन्च')
            ->where('bundle.packages.0.price.INR', '₹999')->where('bundle.packages.0.price.USD', '$11')->where('bundle.packages.0.credits', '250')
            ->where('bundle.packages.1.featured', true)->where('bundle.packages.2.price.USD', '$66')->where('bundle.packages.2.limits.customer_records', '1,00,000')
            ->where('bundle.packages.3.code', 'empire')->where('bundle.packages.3.custom_quote', true)->where('bundle.packages.3.price', null)
            ->where('bundle.add_ons.0.price.INR', '₹199')->where('bundle.add_ons.2.price.USD', '$6')
            ->where('bundle.rates.0.credits', '0.25')->where('bundle.rates.0.price.USD', '$0.003125')->where('bundle.rates.1.price.USD', '$0.10')
            ->where('bundle.trial.credits', '62.50')->where('bundle.trial.replies', 250));
    }

    public function test_public_pricing_uses_country_from_a_trusted_proxy_or_ip_lookup(): void
    {
        Http::fake([
            'https://ipapi.co/8.8.8.8/country/' => Http::response('US'),
            'https://ipapi.co/49.36.1.1/country/' => Http::response('IN'),
            'https://ipapi.co/1.1.1.1/country/' => Http::failedConnection(),
        ]);
        Http::preventStrayRequests();
        $this->withoutVite()->withHeaders(['Accept-Language' => 'hi-IN']);

        $this->withServerVariables(['REMOTE_ADDR' => '173.245.48.1', 'HTTP_CF_CONNECTING_IP' => '49.36.1.1', 'HTTP_CF_IPCOUNTRY' => 'IN'])
            ->get('/pricing')->assertOk()->assertHeaderContains('Cache-Control', 'no-store')
            ->assertInertia(fn ($page) => $page->where('bundle.currency', 'INR'));
        $this->withServerVariables(['REMOTE_ADDR' => '8.8.8.8', 'HTTP_CF_IPCOUNTRY' => 'IN'])
            ->get('/pricing?currency=INR')->assertInertia(fn ($page) => $page->where('bundle.currency', 'USD'));
        $this->withServerVariables(['REMOTE_ADDR' => '49.36.1.1'])
            ->get('/pricing')->assertInertia(fn ($page) => $page->where('bundle.currency', 'INR'));
        $this->get('/pricing')->assertInertia(fn ($page) => $page->where('bundle.currency', 'INR'));
        $this->withServerVariables(['REMOTE_ADDR' => '1.1.1.1'])
            ->get('/pricing')->assertInertia(fn ($page) => $page->where('bundle.currency', 'USD'));
        Http::assertSentCount(3);
    }

    /**
     * Cloudflare's email hiding turns any address it finds into "[email protected]" until a script runs.
     * Every address on the server-made website pages sits inside <!--email_off--> so it always shows.
     */
    public function test_every_email_on_the_website_pages_is_kept_readable_behind_cloudflare(): void
    {
        $addresses = array_unique(array_filter([config('company.email'), config('legal.grievance_officer.email')]));
        $this->assertNotEmpty($addresses);
        $pages = ['/privacy-policy', '/terms', '/cookie-policy', '/acceptable-use-policy', '/refund-and-cancellation-policy',
            '/copyright-and-takedown-policy', '/grievance-redressal-policy', '/resources', '/a-page-that-does-not-exist'];

        foreach ($pages as $page) {
            $html = $this->get($page)->getContent();
            $shown = substr_count($html, '<!--email_off-->');
            $this->assertSame($shown, substr_count($html, '<!--/email_off-->'), "$page: every email_off is closed");
            $outside = preg_replace('#<!--email_off-->.*?<!--/email_off-->#s', '', $html);
            $this->assertStringNotContainsString('mailto:', $outside, "$page has a mailto link Cloudflare would hide");
            foreach ($addresses as $address) {
                $this->assertStringNotContainsString($address, $outside, "$page shows $address where Cloudflare would hide it");
            }
            $this->assertGreaterThan(0, $shown, "$page shows at least one protected address");
        }
    }

    public function test_the_home_page_no_longer_carries_the_price_list(): void
    {
        $this->seed(BillingPlanSeeder::class);

        $this->withoutVite()->get('/')->assertOk()->assertInertia(fn ($page) => $page->component('Website/Home')->missing('plans')->has('ready'));
        $this->assertStringNotContainsString('Pricing', file_get_contents(resource_path('js/website/App.jsx')));
        $this->assertStringContainsString("href: '/pricing'", file_get_contents(resource_path('js/website/data/content.js')));
    }

    public function test_the_contact_page_lists_the_topics_and_works_without_javascript(): void
    {
        $this->withoutVite()->get('/contact')->assertOk()
            ->assertInertia(fn ($page) => $page->component('Website/Contact')->has('topics', count(ContactMessageService::TOPICS))->where('topics.0.code', 'sales'))
            ->assertSee('<noscript>', false)->assertSee(config('company.phone'))->assertSee(config('company.email'));
    }

    public function test_a_contact_message_is_kept_for_the_team(): void
    {
        $message = ['name' => ' Priya Sharma ', 'email' => 'priya@example.test', 'phone' => '+91 98765 43210', 'business' => 'Asha Homes',
            'topic' => 'sales', 'message' => 'We get 300 leads a month from Meta ads. Which plan fits?'];

        $this->postJson('/contact', $message)->assertOk()->assertJson(['ok' => true]);

        $this->assertDatabaseHas('website_contact_messages', ['name' => 'Priya Sharma', 'email' => 'priya@example.test', 'phone' => '+91 98765 43210', 'topic' => 'sales']);

        $inbox = '/super-admin/operations-support/contact-messages';
        $user = User::create(['public_id' => (string) Str::ulid(), 'name' => 'Viewer', 'email' => 'viewer@example.test', 'status' => 'active']);
        $this->actingAs($user)->get($inbox)->assertForbidden();
        $user->update(['platform_role' => 'super_admin']);
        $this->actingAs($user)->get($inbox)->assertOk()->assertSee('Priya Sharma')->assertSee('priya@example.test')
            ->assertSee('Sales and pricing')->assertSee('We get 300 leads a month from Meta ads. Which plan fits?');
    }

    public function test_a_contact_message_is_emailed_with_a_reply_address_when_mail_is_set_up(): void
    {
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.transport' => 'smtp', 'mail.website_enquiry_address' => 'sales@example.test']);
        $body = null;
        Mail::shouldReceive('raw')->once()->andReturnUsing(function (string $text, callable $build) use (&$body) {
            $body = $text;
            $mail = Mockery::mock();
            $mail->shouldReceive('to')->once()->with('sales@example.test')->andReturnSelf();
            $mail->shouldReceive('replyTo')->once()->with('ravi@example.test', 'Ravi')->andReturnSelf();
            $mail->shouldReceive('subject')->once()->with('Dhanode website message: Help with my account')->andReturnSelf();
            $build($mail);

            return true;
        });

        $this->postJson('/contact', ['name' => 'Ravi', 'email' => 'ravi@example.test', 'topic' => 'support', 'message' => 'I cannot find the Support page.'])->assertOk();

        $this->assertStringContainsString('I cannot find the Support page.', $body);
        $this->assertDatabaseHas('website_contact_messages', ['email' => 'ravi@example.test', 'phone' => null, 'business' => null]);
    }

    public function test_a_contact_message_needs_valid_details(): void
    {
        $this->postJson('/contact', ['name' => 'P', 'email' => 'not-an-email', 'phone' => 'call me', 'topic' => 'jobs', 'message' => 'Hi'])
            ->assertJsonValidationErrors(['name', 'email', 'phone', 'topic', 'message']);
        $this->assertDatabaseCount('website_contact_messages', 0);
    }

    public function test_a_contact_message_from_a_bot_is_dropped_quietly(): void
    {
        $this->postJson('/contact', ['name' => 'Bot', 'email' => 'bot@example.test', 'topic' => 'sales', 'message' => 'Buy cheap followers now!', 'website' => 'https://spam.example'])
            ->assertOk();
        $this->assertDatabaseCount('website_contact_messages', 0);
    }

    public function test_contact_messages_are_limited_per_network(): void
    {
        $message = ['name' => 'Ravi', 'email' => 'ravi@example.test', 'topic' => 'other', 'message' => 'Just checking how this works.'];
        foreach (range(1, 5) as $try) {
            $this->postJson('/contact', $message)->assertOk();
        }
        $this->postJson('/contact', $message)->assertTooManyRequests();
        $this->assertDatabaseCount('website_contact_messages', 5);
    }

    public function test_a_contact_message_that_cannot_be_kept_or_emailed_is_refused(): void
    {
        DB::listen(function ($query): void {
            if (str_contains($query->sql, 'website_contact_messages')) {
                throw new \RuntimeException('Inbox unavailable');
            }
        });

        $this->postJson('/contact', ['name' => 'Ravi', 'email' => 'ravi@example.test', 'topic' => 'other', 'message' => 'Just checking how this works.'])
            ->assertStatus(503)->assertJson(['message' => 'We could not send your message. Please try again, or write to us by email.']);
    }

    public function test_old_page_links_go_to_the_matching_page_or_section(): void
    {
        foreach (['features' => '/#features', 'pricing' => '/pricing', 'about' => '/', 'blogs' => '/', 'contact' => '/contact', 'demo' => '/#demo'] as $page => $target) {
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
        $this->assertDatabaseCount('website_demo_requests', 0);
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

    public function test_no_sms_is_sent_for_a_wrong_number(): void
    {
        $this->expectCode(0);
        $this->postJson('/website/demo/send-otp', ['cc' => '91', 'phone' => '12345'])->assertJsonValidationErrors('phone');
        $this->postJson('/website/demo/send-otp', ['cc' => '1', 'phone' => '9876543210'])->assertJsonValidationErrors('cc');
    }

    public function test_demo_sms_rejection_allows_an_immediate_retry_and_verification(): void
    {
        $this->useSmsGateway();
        Http::fake(['sms.test/*' => Http::sequence()
            ->push([['responseCode' => 'Invalid Sender ID']])
            ->push([['responseCode' => 'Message SuccessFully Submitted'], ['msgid' => 'demo-test']])]);

        $this->postJson('/website/demo/send-otp', self::PHONE)->assertStatus(503)
            ->assertJsonPath('message', 'Unable to deliver OTP right now. Please try again.');
        $this->assertDatabaseCount('otp_requests', 0);

        $this->postJson('/website/demo/send-otp', self::PHONE)->assertOk()->assertJsonMissingPath('otp');
        Http::assertSentCount(2);
        $sms = Http::recorded()->last()[0];
        $this->assertSame('DHANOD', $sms['sendername']);
        $this->assertSame(self::PHONE['phone'], $sms['numbers']);
        $this->assertSame(1, preg_match('/^Your Dhanode login OTP is (\d{6})\./', $sms['message'], $matches));
        $this->postJson('/website/demo/verify-otp', self::PHONE + ['code' => $matches[1]])->assertOk();
    }

    public function test_demo_gateway_connection_failure_does_not_log_the_sms_url(): void
    {
        $this->useSmsGateway();
        Log::spy();
        Http::fake(['sms.test/*' => Http::failedConnection()]);

        $response = $this->postJson('/website/demo/send-otp', self::PHONE)->assertStatus(503);
        $response->assertDontSee('test-key')->assertDontSee(self::PHONE['phone']);
        $this->assertDatabaseCount('otp_requests', 0);
        Log::shouldHaveReceived('error')->once()->with('OTP provider connection failed', [
            'channel' => 'mobile', 'purpose' => 'website_demo',
        ]);
        Log::shouldHaveReceived('error')->once();
    }

    public function test_network_sms_limit_returns_a_retry_time_instead_of_a_gateway_outage(): void
    {
        $this->freezeTime();
        $this->useSmsGateway();
        config(['auth_otp.max_sms_sends_per_ip_per_hour' => 1]);
        Http::fake(['sms.test/*' => Http::response('success')]);

        $this->postJson('/website/demo/send-otp', self::PHONE)->assertOk();
        $second = ['cc' => '91', 'phone' => '9876543211'];
        $this->postJson('/website/demo/send-otp', $second)->assertTooManyRequests()->assertHeader('Retry-After', '3600');
        Http::assertSentCount(1);
        $this->assertDatabaseCount('otp_requests', 1);
        $this->travel(61)->minutes();
        $this->postJson('/website/demo/send-otp', $second)->assertOk();
    }

    private function useSmsGateway(): void
    {
        Http::preventStrayRequests();
        config(['auth_otp.delivery_mode' => 'provider', 'auth_otp.temporary_enabled' => false,
            'services.hspsms' => ['url' => 'https://sms.test/sendSMS', 'username' => 'demo-test',
                'api_key' => 'test-key', 'sender' => 'DHANOD', 'type' => 'TRANS']]);
    }

    public function test_without_crm_or_email_verified_requests_reach_only_the_platform_inbox(): void
    {
        $this->expectCode();
        $this->postJson('/website/demo/send-otp', self::PHONE)->assertOk();
        $this->postJson('/website/demo/request', $this->details())->assertUnprocessable();
        $this->assertDatabaseCount('website_demo_requests', 0);
        $this->postJson('/website/demo/verify-otp', self::PHONE + ['code' => $this->code])->assertOk();
        $this->postJson('/website/demo/request', $this->details())->assertOk()->assertJson(['ok' => true]);
        $this->postJson('/website/demo/request', $this->details())->assertUnprocessable();
        $this->assertDatabaseCount('website_demo_requests', 1);
        $this->assertDatabaseCount('leads', 0);

        $inbox = '/super-admin/operations-support/demo-requests';
        $this->get($inbox)->assertRedirect('/admin/ganpatibappa.morya2027');
        $user = User::create(['public_id' => (string) Str::ulid(), 'name' => 'Viewer', 'email' => 'viewer@example.test', 'status' => 'active']);
        $this->actingAs($user)->get($inbox)->assertForbidden();
        $user->update(['platform_role' => 'super_admin']);
        $this->actingAs($user)->get($inbox)->assertOk()->assertSee('Priya  Sharma Rao')
            ->assertSee('+919876543210')->assertSee('Asha Homes')->assertSee('Real estate');
    }

    public function test_invalid_crm_and_failed_email_still_save_the_verified_number(): void
    {
        config(['services.website.leads_business_id' => (string) Str::ulid(),
            'mail.default' => 'smtp', 'mail.website_enquiry_address' => 'sales@example.test']);
        Mail::shouldReceive('raw')->once()->andThrow(new \RuntimeException('SMTP unavailable'));
        $this->expectCode();
        $phone = ['cc' => '971', 'phone' => '501234567'];
        $this->postJson('/website/demo/send-otp', $phone)->assertOk();
        $this->postJson('/website/demo/verify-otp', $phone + ['code' => $this->code])->assertOk();
        $this->postJson('/website/demo/request', $phone + ['business' => null] + $this->details())->assertOk();
        $this->assertDatabaseHas('website_demo_requests', ['mobile' => '+971501234567', 'business' => null]);
    }

    public function test_a_failed_crm_transaction_rolls_back_and_uses_the_inbox(): void
    {
        $this->leadsBusiness();
        $this->expectCode();
        $this->postJson('/website/demo/send-otp', self::PHONE)->assertOk();
        $this->postJson('/website/demo/verify-otp', self::PHONE + ['code' => $this->code])->assertOk();
        DB::connection()->beforeExecuting(function (string $query) {
            if (str_contains($query, 'lead_activities')) {
                throw new \RuntimeException('Activity unavailable');
            }
        });
        $this->postJson('/website/demo/request', $this->details())->assertOk();
        $this->assertDatabaseCount('leads', 0);
        $this->assertDatabaseHas('website_demo_requests', ['mobile' => '+919876543210']);
    }

    public function test_failed_storage_does_not_confirm_a_lost_booking_or_consume_verification(): void
    {
        $this->expectCode();
        $this->postJson('/website/demo/send-otp', self::PHONE)->assertOk();
        $this->postJson('/website/demo/verify-otp', self::PHONE + ['code' => $this->code])->assertOk();
        $failOnce = true;
        DB::connection()->beforeExecuting(function (string $query) use (&$failOnce) {
            if ($failOnce && str_contains($query, 'website_demo_requests')) {
                $failOnce = false;
                throw new \RuntimeException('Inbox unavailable');
            }
        });
        $this->postJson('/website/demo/request', $this->details())->assertStatus(503);
        $this->postJson('/website/demo/request', $this->details())->assertOk();
        $this->assertDatabaseCount('website_demo_requests', 1);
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
