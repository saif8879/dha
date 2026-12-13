<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\WebParityStagingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/** The old platform pages must show saved records of all businesses, or say that there are none. */
class PlatformRecordPagesTest extends TestCase
{
    use RefreshDatabase;

    private const PAGES = [
        'masters/lead-statuses', 'whatsapp-meta-ops/template-monitor', 'whatsapp-meta-ops/automation-monitor', 'whatsapp-meta-ops/social-accounts-monitor',
        'whatsapp-meta-ops/ad-accounts-monitor', 'whatsapp-meta-ops/campaign-sync-monitor', 'whatsapp-meta-ops/ad-lead-event-failures', 'whatsapp-meta-ops/provider-health',
    ];

    private const INVENTED = ['Dhanode AI Corp', 'act_1029384756', 'form_887123', '12,450', '99.8%', '58 Days', 'festive_offer_v2', 'waba_98712345', '142 ad campaigns', '92ms', '+18%', 'TIER_1K', 'GREEN / HIGH'];

    private User $admin;

    private int $business;

    private string $businessName;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([DatabaseSeeder::class, WebParityStagingSeeder::class]);
        $this->admin = User::where('email', 'parity.owner@example.test')->firstOrFail();
        $this->business = (int) DB::table('businesses')->where('slug', 'web-parity-north')->value('id');
        $this->businessName = DB::table('businesses')->where('id', $this->business)->value('name');
    }

    public function test_business_owners_cannot_open_the_platform_pages(): void
    {
        foreach ([...self::PAGES, 'whatsapp-meta-ops/whatsapp-accounts-monitor'] as $page) {
            $this->actingAs($this->admin)->get('/super-admin/'.$page)->assertForbidden();
        }
    }

    public function test_pages_without_records_open_and_show_nothing_invented(): void
    {
        $this->actAsPlatformAdmin();
        foreach (['whatsapp_templates', 'whatsapp_automation_rules', 'ad_lead_events', 'ad_campaigns', 'ad_accounts', 'social_accounts'] as $table) {
            $this->assertSame(0, DB::table($table)->count(), $table);
        }
        foreach ([...self::PAGES, 'platform-dashboard/platform-overview-dashboard'] as $page) {
            $response = $this->get('/super-admin/'.$page)->assertOk();
            foreach (self::INVENTED as $text) {
                $response->assertDontSee($text);
            }
        }
        $this->get('/super-admin/masters/lead-statuses')->assertSee(DB::table('lead_statuses')->whereNull('business_id')->orderBy('sort_order')->value('name'));
        $this->get('/super-admin/whatsapp-meta-ops/whatsapp-accounts-monitor')->assertRedirect('/admin/whatsapp-accounts');
    }

    public function test_pages_list_saved_records_and_never_tokens_or_answers(): void
    {
        $this->actAsPlatformAdmin();
        $id = fn () => (string) Str::ulid();
        $base = ['business_id' => $this->business];
        $now = ['created_at' => now(), 'updated_at' => now()];
        $whatsapp = DB::table('whatsapp_accounts')->insertGetId($base + $now + ['public_id' => $id(), 'provider' => 'evolution', 'waba_id' => 'w-1', 'phone_number_id' => 'p-1', 'display_phone_number' => '+91 90000 11111', 'access_token_encrypted' => 'SECRET-TOKEN', 'token_expires_at' => '2020-01-05 00:00:00', 'connection_status' => 'connected', 'connected_by' => $this->admin->id]);
        DB::table('whatsapp_templates')->insert($base + $now + ['whatsapp_account_id' => $whatsapp, 'name' => 'diwali_note', 'language_code' => 'en', 'category' => 'MARKETING', 'body_text' => 'Body', 'status' => 'REJECTED', 'rejection_reason' => 'Wrong format']);
        DB::table('whatsapp_automation_rules')->insert($base + $now + ['name' => 'Greet buyers', 'trigger_type' => 'new_message', 'conditions' => '{}', 'actions' => '{}', 'priority' => 1, 'is_active' => true, 'created_by' => $this->admin->id]);
        $social = DB::table('social_accounts')->insertGetId($base + $now + ['public_id' => $id(), 'provider' => 'meta', 'provider_account_id' => 'fb-77', 'account_name' => 'North Page', 'access_token_encrypted' => 'SECRET-TOKEN', 'token_expires_at' => '2999-02-03 00:00:00', 'status' => 'connected', 'connected_by' => $this->admin->id]);
        $ad = DB::table('ad_accounts')->insertGetId($base + $now + ['social_account_id' => $social, 'provider_ad_account_id' => 'act_55', 'name' => 'North Ads', 'currency' => 'INR', 'status' => 'active']);
        $campaign = fn (string $name, ?string $meta) => DB::table('ad_campaigns')->insertGetId($base + $now + ['public_id' => $id(), 'ad_account_id' => $ad, 'name' => $name, 'status' => 'draft', 'provider_campaign_id' => $meta, 'created_by' => $this->admin->id]);
        $stuck = $campaign('Stuck campaign', null);
        $sent = $campaign('Sent campaign', 'cmp-9');
        foreach ([[$stuck, 'failed', 'Reconnect Facebook.'], [$sent, 'failed', 'Old problem solved'], [$sent, 'completed', null]] as [$campaignId, $status, $error]) {
            DB::table('meta_operations')->insert($base + $now + ['public_id' => $id(), 'campaign_id' => $campaignId, 'operation' => 'publish', 'idempotency_key' => $id(), 'status' => $status, 'error_message' => $error]);
        }
        foreach ([['failed', $this->business, 'Set up a pipeline.'], ['pending_mapping', null, null], ['processed', $this->business, 'Fine event']] as [$status, $business, $error]) {
            DB::table('ad_lead_events')->insert(['business_id' => $business, 'provider' => 'meta', 'provider_form_id' => 'form-'.$status, 'payload' => '{"phone":"PRIVATE-ANSWER"}', 'processing_status' => $status, 'received_at' => now(), 'error_message' => $error]);
        }

        $expected = [
            'template-monitor' => ['diwali_note', 'Rejected', 'Wrong format'],
            'automation-monitor' => ['Greet buyers', 'New message', 'On'],
            'social-accounts-monitor' => ['North Page', 'fb-77', 'Until 03 Feb 2999'],
            'ad-accounts-monitor' => ['North Ads', 'act_55', 'Active'],
            'campaign-sync-monitor' => ['Stuck campaign', 'Not sent to Meta', 'Reconnect Facebook.', 'cmp-9'],
            'ad-lead-event-failures' => ['form-failed', 'Set up a pipeline.', 'form-pending_mapping', 'This form is not linked to a business.'],
            'provider-health' => ['+91 90000 11111', 'Expired on 05 Jan 2020', 'Evolution'],
        ];
        foreach ($expected as $page => $texts) {
            $response = $this->get('/super-admin/whatsapp-meta-ops/'.$page)->assertOk()->assertSee($this->businessName)->assertDontSee('SECRET-TOKEN')->assertDontSee('PRIVATE-ANSWER');
            foreach ($texts as $text) {
                $response->assertSee($text);
            }
        }
        $this->get('/super-admin/whatsapp-meta-ops/campaign-sync-monitor')->assertDontSee('Old problem solved');
        $this->get('/super-admin/whatsapp-meta-ops/ad-lead-event-failures')->assertDontSee('Fine event')->assertViewHas('reportMetrics', ['Failed' => 1, 'Form not linked' => 1]);
        $this->get('/admin/whatsapp-accounts')->assertOk()->assertSee('+91 90000 11111')->assertDontSee('TIER_1K')->assertDontSee('SECRET-TOKEN');
        $this->get('/admin/whatsapp-accounts/'.$whatsapp)->assertOk()->assertSee('Not recorded')->assertDontSee('GREEN / HIGH');
    }

    private function actAsPlatformAdmin(): void
    {
        $this->admin->forceFill(['platform_role' => 'super_admin'])->save();
        $this->actingAs($this->admin);
    }
}
