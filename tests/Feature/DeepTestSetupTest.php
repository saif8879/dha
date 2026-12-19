<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Crm\LeadCaptureService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\WebParityStagingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Deep test report, setup pages: lead capture, connected apps, WhatsApp numbers, AI settings, FAQs, business details, branches and staff. */
class DeepTestSetupTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private object $business;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([DatabaseSeeder::class, WebParityStagingSeeder::class]);
        Http::preventStrayRequests();
        $this->owner = User::where('email', 'parity.owner@example.test')->firstOrFail();
        $this->business = DB::table('businesses')->where('slug', 'web-parity-north')->first();
    }

    private function web(?User $user = null): static
    {
        return $this->actingAs($user ?? $this->owner)->withSession(['active_business_id' => $this->business->id]);
    }

    /** @return array<string, string> lead capture addresses of the test business */
    private function captureUrls(): array
    {
        $capture = app(LeadCaptureService::class);

        return $capture->urls($capture->enable((int) $this->business->id, (int) $this->owner->id));
    }

    private function lead(string $source): ?object
    {
        return DB::table('leads')->join('lead_sources', 'lead_sources.id', '=', 'leads.source_id')->where('leads.business_id', $this->business->id)
            ->where('leads.external_source', $source)->latest('leads.id')->first(['leads.*', 'lead_sources.code as source_code']);
    }

    // DN-13 (b): lead capture

    public function test_a_website_form_sends_a_lead_as_form_data_or_json(): void
    {
        $url = $this->captureUrls()['website'];
        $this->post($url, ['name' => 'Asha Verma', 'mobile' => '+91 98765 43210', 'email' => 'Asha@Example.test', 'message' => 'Need 20 chairs'], ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('success', true)->assertJsonPath('data.new', 1)->assertJsonMissingPath('data.lead');
        $lead = $this->lead('website_form');
        $this->assertSame('website_form', $lead->source_code);
        $this->assertSame(['Asha', 'Verma', '+91', '9876543210', 'asha@example.test', 'Need 20 chairs'],
            [$lead->first_name, $lead->last_name, $lead->mobile_country_code, $lead->mobile, $lead->email, $lead->requirement]);
        $this->assertNull($lead->branch_id);
        $this->assertSame(1, DB::table('lead_activities')->where('lead_id', $lead->id)->where('activity_type', 'lead_created')->count());

        $this->postJson($url, ['name' => 'Ravi', 'phone' => '09812345678'])->assertOk()->assertJsonPath('data.new', 1);
        $this->assertSame('9812345678', $this->lead('website_form')->mobile);
        // A filled hidden "_gotcha" box means a spam robot: nothing is saved.
        $this->postJson($url, ['name' => 'Bot', 'mobile' => '9800000000', '_gotcha' => 'http://spam.test'])->assertOk()->assertJsonPath('data.received', 0);
        $this->assertSame(2, DB::table('leads')->where('business_id', $this->business->id)->where('external_source', 'website_form')->count());
    }

    public function test_google_ads_lead_forms_need_the_business_key(): void
    {
        $url = $this->captureUrls()['google-ads'];
        $key = app(LeadCaptureService::class)->secret(app(LeadCaptureService::class)->endpoint((int) $this->business->id));
        $payload = ['lead_id' => 'gads-1', 'form_id' => 99, 'campaign_id' => 7, 'is_test' => true, 'user_column_data' => [
            ['column_id' => 'FULL_NAME', 'string_value' => 'Meena Shah'], ['column_id' => 'PHONE_NUMBER', 'string_value' => '+919811122233'],
            ['column_id' => 'EMAIL', 'string_value' => 'meena@example.test'], ['column_name' => 'Which product?', 'string_value' => 'Sofa'],
        ]];
        $this->postJson($url, $payload + ['google_key' => 'wrong-key'])->assertForbidden();
        $this->assertNull($this->lead('google_ads'));

        $this->postJson($url, $payload + ['google_key' => $key])->assertOk()->assertJsonPath('data.new', 1);
        $lead = $this->lead('google_ads');
        $this->assertSame(['google_ads', 'Meena', 'Shah', '9811122233', 'gads-1'], [$lead->source_code, $lead->first_name, $lead->last_name, $lead->mobile, $lead->external_lead_id]);
        $this->assertStringContainsString('Which product?: Sofa', $lead->requirement);
        // Google sends a lead again when it gets no answer: the same lead is not saved twice.
        $this->postJson($url, $payload + ['google_key' => $key])->assertOk()->assertJsonPath('data.new', 0);
        $this->assertSame(1, DB::table('leads')->where('business_id', $this->business->id)->where('external_source', 'google_ads')->count());
    }

    public function test_indiamart_push_api_leads_are_saved(): void
    {
        $url = $this->captureUrls()['indiamart'];
        $this->postJson($url, ['CODE' => 200, 'STATUS' => 'SUCCESS', 'RESPONSE' => [
            'UNIQUE_QUERY_ID' => '2771234', 'QUERY_TYPE' => 'W', 'SENDER_NAME' => 'Kiran Traders', 'SENDER_MOBILE' => '+91-9822001122',
            'SENDER_EMAIL' => 'kiran@example.test', 'SUBJECT' => 'Requirement for Steel Almirah', 'SENDER_COMPANY' => 'Kiran Traders Pvt Ltd',
            'SENDER_CITY' => 'Pune', 'SENDER_STATE' => 'Maharashtra', 'QUERY_PRODUCT_NAME' => 'Steel Almirah', 'QUERY_MESSAGE' => 'Need 10 pieces<br>Please share price',
        ]])->assertOk()->assertJsonPath('data.new', 1);
        $lead = $this->lead('indiamart');
        $this->assertSame(['indiamart', '9822001122', 'Kiran Traders Pvt Ltd', '2771234'], [$lead->source_code, $lead->mobile, $lead->company_name, $lead->external_lead_id]);
        $this->assertStringContainsString('Need 10 pieces', $lead->requirement);
        $this->assertStringNotContainsString('<br>', $lead->requirement);
        $this->assertStringContainsString('Pune', (string) $lead->location_text);
    }

    public function test_justdial_leads_are_saved_from_a_post_or_a_link(): void
    {
        $url = $this->captureUrls()['justdial'];
        $this->post($url, ['leadid' => 'jd-1', 'name' => 'Sunil', 'mobile' => '9898989898', 'category' => 'Interior Designers', 'area' => 'Andheri', 'city' => 'Mumbai'], ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('data.new', 1);
        $lead = $this->lead('justdial');
        $this->assertSame(['justdial', 'Sunil', '9898989898'], [$lead->source_code, $lead->first_name, $lead->mobile]);
        $this->assertStringContainsString('Interior Designers', $lead->requirement);
        $this->getJson($url.'?'.http_build_query(['leadid' => 'jd-2', 'name' => 'Farah', 'mobile' => '9797979797']))->assertOk()->assertJsonPath('data.new', 1);
        $this->assertSame(2, DB::table('leads')->where('business_id', $this->business->id)->where('external_source', 'justdial')->count());
    }

    public function test_wrong_or_old_keys_get_404_and_bad_leads_get_422(): void
    {
        $url = $this->captureUrls()['website'];
        $this->postJson(Str::replaceLast('/website', 'x/website', $url), ['mobile' => '9876543210'])->assertNotFound();
        $this->postJson('/api/v1/lead-capture/not-a-key/website', ['mobile' => '9876543210'])->assertNotFound();
        $this->postJson(str_replace('/website', '/facebook', $url), ['mobile' => '9876543210'])->assertNotFound();

        $this->postJson($url, ['name' => 'No contact'])->assertUnprocessable()->assertJsonPath('success', false);
        $this->postJson($url, ['name' => 'Bad email', 'email' => 'not-an-email'])->assertUnprocessable();
        $this->postJson($url, ['name' => 'Bad mobile', 'mobile' => '12'])->assertUnprocessable();
        $this->postJson($this->captureUrls()['indiamart'], ['STATUS' => 'SUCCESS'])->assertUnprocessable();
        $this->assertSame(0, DB::table('leads')->where('business_id', $this->business->id)->whereIn('external_source', ['website_form', 'indiamart'])->count());

        // A new link turns the old one off at once; turning lead capture off turns every link off.
        $capture = app(LeadCaptureService::class);
        $capture->regenerate((int) $this->business->id, (int) $this->owner->id);
        $this->postJson($url, ['mobile' => '9876543210'])->assertNotFound();
        $newUrl = $this->captureUrls()['website'];
        $this->postJson($newUrl, ['mobile' => '9876543210'])->assertOk();
        $capture->disable((int) $this->business->id);
        $this->postJson($newUrl, ['mobile' => '9876543211'])->assertNotFound();
    }

    public function test_the_connect_page_offers_lead_capture_to_the_owner_only(): void
    {
        $this->web()->get('/admin/integrations-system/connect-integration')->assertOk()->assertSee('Lead capture')->assertSee('Turn on lead capture');
        $this->web()->post('/admin/integrations-system/lead-capture')->assertRedirect();
        $endpoint = app(LeadCaptureService::class)->endpoint((int) $this->business->id);
        $this->assertNotNull($endpoint);
        $this->assertStringNotContainsString(app(LeadCaptureService::class)->secret($endpoint), (string) $endpoint->credentials_encrypted);
        $urls = app(LeadCaptureService::class)->urls($endpoint);
        $this->web()->get('/admin/integrations-system/connect-integration')->assertOk()
            ->assertSee($urls['website'], false)->assertSee($urls['indiamart'], false)->assertSee('Push API URL')->assertSee('account manager')
            ->assertSee('Webhook URL')->assertSee('dhanode-enquiry')->assertSee('Get new links');

        $employee = User::where('email', 'parity.employee@example.test')->firstOrFail();
        $this->web($employee)->post('/admin/integrations-system/lead-capture/new-link')->assertForbidden();
        $this->web()->post('/admin/integrations-system/lead-capture/new-link')->assertRedirect();
        $this->assertNotSame($urls['website'], app(LeadCaptureService::class)->urls(app(LeadCaptureService::class)->endpoint((int) $this->business->id))['website']);
        $this->web()->delete('/admin/integrations-system/lead-capture')->assertRedirect();
        $this->assertNull(app(LeadCaptureService::class)->endpoint((int) $this->business->id));
    }

    // DN-13 (a): apps without server keys are not offered

    public function test_apps_without_server_keys_show_coming_soon(): void
    {
        config(['instagram.enabled' => false, 'threads.enabled' => false, 'linkedin.enabled' => false,
            'services.evolution.enabled' => false, 'services.meta.enabled' => false]);
        $this->web()->get('/admin/integrations-system/connect-integration')->assertOk()
            ->assertSee('Coming soon')->assertDontSee('Connect Instagram')->assertDontSee('Connect Threads')->assertDontSee('Connect LinkedIn')
            ->assertDontSee('Connect WhatsApp')->assertDontSee('Connect Facebook and Instagram ads')->assertSee('Publish and schedule posts on your LinkedIn');
    }

    // QA 19 Dec: "Connect an App" said WhatsApp was coming soon while "Add WhatsApp Number" offered a QR code.

    public function test_add_whatsapp_number_agrees_with_connect_an_app_when_whatsapp_is_not_set_up(): void
    {
        config(['services.evolution.enabled' => true, 'services.evolution.base_url' => null, 'services.evolution.api_key' => 'secret']);
        $this->web()->get('/admin/integrations-system/connect-integration')->assertOk()->assertDontSee('Connect WhatsApp');
        $this->web()->get('/admin/whatsapp/connect-whatsapp-account')->assertOk()->assertSee('Add WhatsApp Number')
            ->assertSee('data-whatsapp-not-ready', false)->assertSee('Coming soon')->assertSee('It is not ready to connect yet.')
            ->assertDontSee('Generate QR Code')->assertDontSee('id="qrForm"', false);

        config(['services.evolution.base_url' => 'https://evolution.test']);
        $this->web()->get('/admin/integrations-system/connect-integration')->assertOk()->assertSee('Connect WhatsApp');
        $this->web()->get('/admin/whatsapp/connect-whatsapp-account')->assertOk()
            ->assertSee('Generate QR Code')->assertDontSee('data-whatsapp-not-ready', false);
    }

    // DN-12: one source of truth for WhatsApp numbers

    public function test_settings_lists_only_connected_whatsapp_numbers_and_old_scans_are_cleared(): void
    {
        $row = fn (string $status, string $number, $updated) => DB::table('whatsapp_accounts')->insertGetId(['public_id' => (string) Str::ulid(), 'business_id' => $this->business->id,
            'provider' => 'evolution', 'waba_id' => 'i-'.$status, 'phone_number_id' => 'i-'.$status, 'display_phone_number' => $number, 'access_token_encrypted' => 'managed-by-server',
            'connection_status' => $status, 'connected_by' => $this->owner->id, 'connected_at' => $status === 'connected' ? now() : null,
            'settings' => '{}', 'created_at' => $updated, 'updated_at' => $updated]);
        $old = $row('qr_pending', 'Pending QR scan', now()->subHours(2));
        $this->web()->get('/admin/integrations-system/integration-connections')->assertOk()->assertDontSee('Pending QR scan')->assertDontSee('Qr Pending');
        $this->web()->get('/admin/whatsapp/whatsapp-accounts')->assertOk()->assertSee('WhatsApp Numbers')->assertSee('No records found');
        $row('connected', '+919900112233', now());
        $this->web()->get('/admin/integrations-system/integration-connections')->assertOk()->assertSee('+919900112233')->assertSee('Settings');
        $this->web()->get('/admin/whatsapp/whatsapp-accounts')->assertOk()->assertSee('+919900112233')->assertSee('QR code from your phone')->assertDontSee('Evolution');

        // Starting a new scan puts away scans that were left unfinished.
        DB::table('whatsapp_accounts')->where('connection_status', 'connected')->update(['connection_status' => 'disconnected']);
        config(['services.evolution.enabled' => true, 'services.evolution.base_url' => 'https://evolution.test', 'services.evolution.api_key' => 'secret']);
        Http::fake(['https://evolution.test/instance/create' => Http::response(['qrcode' => ['base64' => 'iVBORw0KGgo=']])]);
        $this->web()->postJson(route('admin.whatsapp.qr-session'))->assertCreated();
        $this->assertNotNull(DB::table('whatsapp_accounts')->where('id', $old)->value('deleted_at'));
    }

    // DN-23: plain wording and the QR warning

    public function test_add_whatsapp_number_page_is_plain_and_warns_about_bans(): void
    {
        config(['services.evolution.enabled' => true, 'services.evolution.base_url' => 'http://127.0.0.1:9', 'services.evolution.api_key' => 'secret']);
        $this->web()->get('/admin/whatsapp/connect-whatsapp-account')->assertOk()->assertSee('Add WhatsApp Number')
            ->assertDontSee('Evolution')->assertSee('Do not send bulk or spam messages')->assertSee('warm up')->assertSee('WhatsApp can ban it');
        Http::fake(fn () => throw new \Illuminate\Http\Client\ConnectionException('down'));
        $message = $this->web()->postJson(route('admin.whatsapp.qr-session'))->assertStatus(503)->json('message');
        $this->assertStringNotContainsString('Evolution', $message);
        $this->assertStringNotContainsString('127.0.0.1', $message);
    }

    // DN-14: AI Settings in plain words

    public function test_ai_settings_hide_supplier_names_and_model_codes(): void
    {
        $provider = function (string $code, string $name) {
            DB::table('ai_providers')->updateOrInsert(['code' => $code], ['name' => $name, 'provider_type' => 'api', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);

            return DB::table('ai_providers')->where('code', $code)->value('id');
        };
        $model = function (int $providerId, string $code, string $name, string $type, array $settings = []) {
            $id = DB::table('ai_models')->insertGetId(['provider_id' => $providerId, 'code' => $code, 'name' => $name, 'model_type' => $type, 'is_active' => true,
                'settings' => json_encode($settings), 'created_at' => now(), 'updated_at' => now()]);
            if ($type !== 'chat') {
                DB::table('credit_rate_cards')->insert(['feature_code' => $type === 'image' ? 'ai_image_generation' : 'ai_video_generation', 'model_id' => $id, 'unit_type' => 'item',
                    'unit_size' => 1, 'credits_per_unit' => 10, 'minimum_credits' => 10, 'is_active' => '1', 'created_at' => now(), 'updated_at' => now()]);
            }
        };
        $apimart = $provider('deeptest-apimart', 'APIMart');
        $model($apimart, 'deeptest-seedream-lite', 'Seedream 5.0 Pro', 'image', ['api_model' => 'seedream-5-0-pro']);
        $model($apimart, 'deeptest-hailuo-a', 'MiniMax Hailuo 2.3', 'video');
        $model($provider('deeptest-minimax', 'MiniMax'), 'deeptest-hailuo-b', 'MiniMax Hailuo 2.3', 'video');
        $model($provider('deeptest-ollama', 'Ollama (Local)'), 'deeptest-llama', 'Llama 3.1 (Local)', 'chat');

        $page = $this->web()->get('/admin/ai-training/ai-provider-settings')->assertOk()->assertSee('AI Settings')->assertSee('Seedream 5.0 Pro')->assertSee('High quality')
            ->assertDontSee('APIMart')->assertDontSee('Ollama')->assertDontSee('deeptest-')->assertDontSee('(Local)')->assertDontSee('Model ID')->assertDontSee('AI Model Setup');
        $this->assertSame(1, substr_count(strip_tags($page->getContent()), 'MiniMax Hailuo 2.3'));
    }

    // DN-21: FAQs search and empty states

    public function test_faqs_show_an_empty_state_and_search_without_caring_about_capitals(): void
    {
        $this->web()->get('/admin/ai-training/business-qa')->assertOk()->assertSee('FAQs')->assertSee('No questions yet')->assertSee('novalidate', false);
        $this->web()->from('/admin/ai-training/business-qa')->followingRedirects()->post('/admin/ai-training/business-qa', ['branch_id' => 'business', 'question' => '', 'answer' => ''])
            ->assertOk()->assertSee('Please type the customer&#039;s question.', false)->assertSee('Please type your answer.');
        $this->web()->post('/admin/ai-training/business-qa', ['branch_id' => 'business', 'question' => 'What is the Price of delivery?', 'answer' => 'Delivery is free above 500.'])
            ->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->web()->get('/admin/ai-training/business-qa?search=PRICE')->assertOk()->assertSee('What is the Price of delivery?')->assertDontSee('Nothing found');
        $this->web()->get('/admin/ai-training/business-qa?search=zzzz')->assertOk()->assertSee('Nothing found')->assertSee('zzzz')->assertDontSee('No questions yet');
    }

    // DN-22: Business Details

    public function test_business_details_prefill_contacts_and_save_gst_address_and_logo(): void
    {
        Storage::fake('public');
        DB::table('users')->where('id', $this->owner->id)->update(['mobile' => '9822334455', 'mobile_country_code' => '+91']);
        DB::table('businesses')->where('id', $this->business->id)->update(['email' => null, 'phone' => null, 'gst_number' => null]);
        $this->web()->get('/admin/business-setup/business-profile')->assertOk()->assertSee('Business Details')->assertSee('parity.owner@example.test')
            ->assertSee('9822334455')->assertSee('GSTIN')->assertSee('Address line 1')->assertSee('Upload logo')->assertSee('novalidate', false);

        $form = ['name' => 'Parity North Retail', 'category_id' => $this->business->category_id, 'phone_country_code' => '+91', 'phone' => '9822334455', 'email' => 'shop@example.test'];
        $this->web()->from('/admin/business-setup/business-profile')->post('/admin/business-setup/business-profile', $form + ['gst_number' => '27ABCDE1234F1Z', 'line1' => 'Shop 4', 'postal_code' => '41'])
            ->assertSessionHasErrors(['gst_number' => 'Enter a valid 15-character GSTIN, like 27ABCDE1234F1Z5.', 'city_name' => 'Please enter the city.', 'postal_code' => 'The PIN code has 6 digits.']);
        $this->web()->from('/admin/business-setup/business-profile')->post('/admin/business-setup/business-profile', ['name' => ''] + $form)
            ->assertSessionHasErrors(['name' => 'Please enter your brand name.']);

        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');
        $this->web()->from('/admin/business-setup/business-profile')->post('/admin/business-setup/business-profile', $form + ['gst_number' => '27abcde1234f1z5', 'line1' => 'Shop 4, MG Road',
            'city_name' => 'Pune', 'state_name' => 'Maharashtra', 'postal_code' => '411001', 'logo' => UploadedFile::fake()->createWithContent('logo.png', $png)])
            ->assertSessionHasNoErrors()->assertSessionHas('success');
        $business = DB::table('businesses')->where('id', $this->business->id)->first();
        $this->assertSame(['27ABCDE1234F1Z5', 'shop@example.test', '9822334455', '+91'], [$business->gst_number, $business->email, $business->phone, $business->phone_country_code]);
        Storage::disk('public')->assertExists($business->logo_path);
        $address = DB::table('business_addresses')->where('business_id', $this->business->id)->where('is_primary', true)->first();
        $this->assertSame(['Shop 4, MG Road', 'Pune', 'Maharashtra', '411001'], [$address->line1, $address->city_name, $address->state_name, $address->postal_code]);

        $other = DB::table('businesses')->where('slug', 'web-parity-south')->value('id');
        DB::table('businesses')->where('id', $other)->update(['gst_number' => '29ABCDE1234F1Z5']);
        $this->web()->from('/admin/business-setup/business-profile')->post('/admin/business-setup/business-profile', $form + ['gst_number' => '29ABCDE1234F1Z5'])
            ->assertSessionHasErrors(['gst_number' => 'This GSTIN is already used by another business on Dhanode.']);
    }

    // DN-17: branch form

    public function test_branch_form_marks_required_fields_and_uses_friendly_messages(): void
    {
        $this->web()->get('/admin/branches/create-branch')->assertOk()->assertSee('Branch name <span class="text-danger">*</span>', false);
        $this->web()->from('/admin/branches/create-branch')->followingRedirects()->post('/admin/branches/create-branch', ['name' => '', 'email' => 'wrong', 'line1' => str_repeat('a', 300)])
            ->assertOk()->assertSee('Please enter the branch name.')->assertSee('Enter a valid email address, like name@example.com.')->assertSee('Address line 1 is too long.')
            ->assertDontSee('field is required')->assertDontSee('must be a valid email');
    }

    // DN-18: staff invitation

    public function test_invite_form_shows_friendly_inline_errors(): void
    {
        $this->web()->get('/admin/team-access/invite-employee')->assertOk()->assertSee('novalidate', false)->assertSee('Email <span class="text-danger">*</span>', false)->assertDontSee(' required>', false);
        $this->web()->from('/admin/team-access/invite-employee')->followingRedirects()->post('/admin/team-access/invite-employee', [])
            ->assertOk()->assertSee('Please correct the marked fields.')->assertSee('Please enter the staff member&#039;s name.', false)
            ->assertSee('Please enter their email address.')->assertSee('Please choose a role.')->assertSee('id="email-error"', false);
        $owner = DB::table('roles')->where('code', 'business_owner')->value('id');
        $foreignBranch = DB::table('branches')->where('business_id', '!=', $this->business->id)->value('id');
        $this->web()->from('/admin/team-access/invite-employee')->post('/admin/team-access/invite-employee', ['name' => 'Neel', 'email' => 'neel@example.test', 'role_id' => $owner, 'branch_ids' => [$foreignBranch]])
            ->assertSessionHasErrors(['role_id' => 'Please choose a role from the list.', 'branch_ids.0' => 'Please choose branches from the list.']);
    }

    // DN-19: staff profile

    public function test_staff_profile_shows_role_branches_and_recent_work(): void
    {
        $employee = User::where('email', 'parity.employee@example.test')->firstOrFail();
        $this->captureUrls();
        $this->postJson($this->captureUrls()['website'], ['name' => 'Work Lead', 'mobile' => '9811111111'])->assertOk();
        $lead = $this->lead('website_form');
        DB::table('lead_activities')->insert(['public_id' => (string) Str::ulid(), 'business_id' => $this->business->id, 'lead_id' => $lead->id, 'actor_user_id' => $employee->id,
            'activity_type' => 'status_changed', 'subject' => 'Status changed to Contacted', 'activity_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        DB::table('audit_logs')->insert(['business_id' => $this->business->id, 'user_id' => $employee->id, 'event' => 'customer.updated', 'created_at' => now()->toDateTimeString()]);

        $this->web()->get('/admin/team-access/employee-details/'.$employee->id)->assertOk()
            ->assertSee('Role and branches')->assertSee('Sales')->assertSee('Parity North Retail B')->assertSee('Recent work')
            ->assertSee('Status changed to Contacted')->assertSee('Customer Updated')->assertDontSee('Work Lead')->assertDontSee('RBAC');
        $this->web()->get('/admin/team-access/employee-details/'.$this->owner->id)->assertOk()->assertSee('Owner (full access)')->assertSee('All branches')->assertSee('No work recorded yet');
    }
}
