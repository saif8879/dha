<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\WebParityStagingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/** The Meta, automation and integration pages show saved records of this business only, never sample rows or secrets. */
class ConnectionRecordPagesTest extends TestCase
{
    use RefreshDatabase;

    private const PAGES = ['meta-ads/ad-accounts', 'meta-ads/ad-creatives', 'meta-ads/lead-forms-mapping', 'meta-ads/ad-lead-events', 'whatsapp/whatsapp-automation-rules',
        'integrations-system/integration-connections', 'integrations-system/outgoing-webhooks', 'integrations-system/webhook-deliveries'];

    private User $owner;

    private object $business;

    private object $other;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([DatabaseSeeder::class, WebParityStagingSeeder::class]);
        $this->owner = User::where('email', 'parity.owner@example.test')->firstOrFail();
        $this->business = DB::table('businesses')->where('slug', 'web-parity-north')->first();
        $this->other = DB::table('businesses')->where('id', '!=', $this->business->id)->first();
    }

    private function open(string $page)
    {
        return $this->actingAs($this->owner)->withSession(['active_business_id' => $this->business->id])->get('/admin/'.$page)->assertOk();
    }

    public function test_pages_of_a_new_business_are_empty_and_have_no_sample_rows(): void
    {
        foreach (self::PAGES as $page) {
            $this->open($page)->assertSee('No records found')
                ->assertDontSee('Dhanode AI Primary')->assertDontSee('Festival_Automation')->assertDontSee('Neha Kapoor')->assertDontSee('Lead_Form_Automation')
                ->assertDontSee('Welcome Greeting')->assertDontSee('Auto-Export')->assertDontSee('external-crm');
        }
        // Apps that are not set up on the server show "Coming soon" instead of a button that fails.
        config(['services.evolution.enabled' => true, 'services.evolution.base_url' => 'https://wa.example.test', 'services.evolution.api_key' => 'test']);
        $this->open('integrations-system/connect-integration')->assertSee('Connect WhatsApp')->assertSee('Coming soon')->assertDontSee('Connect Shopify');
    }

    public function test_pages_show_saved_records_of_this_business_only(): void
    {
        foreach ([[$this->business, 'Mine'], [$this->other, 'Foreign']] as [$business, $name]) {
            $this->records((int) $business->id, $name);
        }
        $seen = ['meta-ads/ad-accounts' => 'Mine ad account', 'meta-ads/ad-creatives' => 'Mine creative', 'meta-ads/lead-forms-mapping' => 'Mine form', 'meta-ads/ad-lead-events' => 'Mine form',
            'whatsapp/whatsapp-automation-rules' => 'Mine rule', 'integrations-system/integration-connections' => 'Mine sheet', 'integrations-system/outgoing-webhooks' => 'Mine hook', 'integrations-system/webhook-deliveries' => 'https://mine.example.test/…'];
        foreach ($seen as $page => $text) {
            $this->open($page)->assertSee($text)->assertDontSee('Foreign')->assertDontSee('foreign.example.test')->assertDontSee('top-secret');
        }
        $this->open('whatsapp/whatsapp-automation-rules')->assertSee('do not send messages yet');
        $this->open('integrations-system/integration-connections')->assertSee('Mine page');
        $this->open('meta-ads/social-accounts')->assertSee('Mine page')->assertSee('1 active ad accounts')->assertSee('Shop page')->assertDontSee('Foreign');
    }

    public function test_lead_events_hide_leads_an_employee_may_not_see(): void
    {
        $this->records((int) $this->business->id, 'Mine');
        $this->open('meta-ads/ad-lead-events')->assertSee('Mine lead');

        $employee = User::where('email', 'parity.employee@example.test')->firstOrFail();
        $role = DB::table('business_user')->where('business_id', $this->business->id)->where('user_id', $employee->id)->value('role_id');
        DB::table('permission_role')->insertOrIgnore(['role_id' => $role, 'permission_id' => DB::table('permissions')->where('code', 'meta.view')->value('id')]);
        $this->actingAs($employee)->withSession(['active_business_id' => $this->business->id])->get('/admin/meta-ads/ad-lead-events')
            ->assertOk()->assertSee('Mine form')->assertSee('Not available to you')->assertDontSee('Mine lead');
    }

    private function records(int $business, string $name): void
    {
        $now = ['created_at' => now(), 'updated_at' => now()];
        $user = $this->owner->id;
        $social = DB::table('social_accounts')->insertGetId($now + ['public_id' => (string) Str::ulid(), 'business_id' => $business, 'provider' => 'meta', 'provider_account_id' => $name, 'account_name' => "$name page", 'access_token_encrypted' => 'top-secret', 'metadata' => '{"pages":[{"id":"1","name":"Shop page"}]}', 'status' => 'connected', 'connected_by' => $user, 'connected_at' => now()]);
        DB::table('ad_accounts')->insert($now + ['business_id' => $business, 'social_account_id' => $social, 'provider_ad_account_id' => "act_$name", 'name' => "$name ad account", 'currency' => 'INR', 'status' => 'active']);
        DB::table('ad_creatives')->insert($now + ['business_id' => $business, 'name' => "$name creative", 'headline' => 'Headline', 'primary_text' => 'Text', 'call_to_action' => 'LEARN_MORE']);
        DB::table('ad_lead_forms')->insert($now + ['business_id' => $business, 'social_account_id' => $social, 'provider_form_id' => "form-$name", 'name' => "$name form", 'field_mapping' => '{}', 'status' => 'active']);
        DB::table('whatsapp_automation_rules')->insert($now + ['business_id' => $business, 'name' => "$name rule", 'trigger_type' => 'keyword', 'conditions' => '{}', 'actions' => '{}', 'is_active' => true, 'created_by' => $user]);
        DB::table('integration_connections')->insert($now + ['public_id' => (string) Str::ulid(), 'business_id' => $business, 'provider' => 'google_sheets', 'connection_name' => "$name sheet", 'credentials_encrypted' => 'top-secret', 'status' => 'connected', 'connected_by' => $user]);
        $hook = DB::table('webhook_endpoints')->insertGetId($now + ['business_id' => $business, 'name' => "$name hook", 'url' => 'https://user:top-secret@'.Str::lower($name).'.example.test/in/top-secret?key=top-secret', 'secret_encrypted' => 'top-secret', 'events' => '["lead.created"]', 'is_active' => 'true']);
        DB::table('webhook_deliveries')->insert($now + ['webhook_endpoint_id' => $hook, 'event_type' => 'lead.created', 'payload' => '{"x":"top-secret"}', 'status' => 'failed', 'response_code' => '500', 'attempts' => '1']);
        $pipeline = DB::table('lead_pipelines')->insertGetId($now + ['public_id' => (string) Str::ulid(), 'business_id' => $business, 'name' => 'Meta', 'is_default' => false, 'status' => 'active']);
        $stage = DB::table('lead_pipeline_stages')->insertGetId($now + ['pipeline_id' => $pipeline, 'name' => 'New', 'code' => 'new', 'sort_order' => 1, 'win_probability' => 10, 'is_won' => false, 'is_lost' => false]);
        $source = DB::table('lead_sources')->insertGetId($now + ['business_id' => $business, 'code' => 'meta', 'name' => 'Meta', 'source_type' => 'meta', 'is_system' => false, 'is_active' => true]);
        $lead = DB::table('leads')->insertGetId($now + ['public_id' => (string) Str::ulid(), 'business_id' => $business, 'pipeline_id' => $pipeline, 'stage_id' => $stage, 'status_id' => DB::table('lead_statuses')->value('id'), 'source_id' => $source,
            'first_name' => "$name lead", 'mobile_country_code' => '+91', 'mobile' => '9876500021', 'currency' => 'INR', 'priority' => 'NORMAL', 'ai_score' => 0, 'final_score' => 0]);
        DB::table('ad_lead_events')->insert(['business_id' => $business, 'provider' => 'meta', 'provider_event_id' => "event-$name", 'provider_form_id' => "form-$name", 'provider_lead_id' => "lead-$name", 'payload' => '{"x":"top-secret"}', 'processing_status' => 'processed', 'lead_id' => $lead, 'received_at' => now()]);
    }
}
