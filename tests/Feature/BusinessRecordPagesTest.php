<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\WebParityStagingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Feedback, lead setup, brand and activity pages show saved records of this business only, never sample rows. */
class BusinessRecordPagesTest extends TestCase
{
    use RefreshDatabase;

    /** Page => text of the saved record. */
    private const PAGES = [
        'ai-content/brand-kits' => 'Mine kit', 'feedback-re-engagement/feedback-forms' => 'Mine survey', 'feedback-re-engagement/feedback-requests' => 'Mine customer',
        'feedback-re-engagement/re-engagement-scores' => 'Mine customer', 'feedback-re-engagement/re-engagement-campaigns' => 'Mine winback', 'feedback-re-engagement/campaign-customer-status' => 'Mine customer',
        'feedback-re-engagement/greeting-automations' => 'Mine greeting', 'leads/custom-fields' => 'Mine field', 'leads/lead-tags' => 'Mine tag', 'leads/lead-import' => 'Mine.csv', 'leads/import-mapping-validation' => 'Mine.csv',
        'integrations-system/audit-logs' => 'Mine event', 'integrations-system/scheduled-jobs' => 'AI video', 'team-access/employee-schedules' => '09:15 AM – 06:45 PM', 'whatsapp/template-approval-status' => 'Mine reason',
    ];

    private const SAMPLES = ['Primary Business Brand Kit', 'Post-Service CSAT', 'Birthday Celebration', 'Lapsed', 'Annual Budget', 'Enterprise Account', 'All Assigned Staff', 'Rohan Malhotra', 'Rahul Sharma', 'Sanjay Verma', 'ROLE_UPDATE', 'process-queue', 'welcome_greeting_v1', 'newGreetingModal', 'addFieldModal', 'newTagModal', 'action="#"'];

    private User $owner;

    private object $business;

    private object $other;

    private int $answer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([DatabaseSeeder::class, WebParityStagingSeeder::class]);
        $this->owner = User::where('email', 'parity.owner@example.test')->firstOrFail();
        $this->business = DB::table('businesses')->where('slug', 'web-parity-north')->first();
        $this->other = DB::table('businesses')->where('id', '!=', $this->business->id)->first();
    }

    private function as(User $user): static
    {
        return $this->actingAs($user)->withSession(['active_business_id' => $this->business->id]);
    }

    public function test_pages_have_no_sample_rows_or_dead_buttons(): void
    {
        foreach ([...array_keys(self::PAGES), 'feedback-re-engagement/customer-re-engagement-segments', 'ai-content/create-edit-brand-kit'] as $page) {
            $response = $this->as($this->owner)->get('/admin/'.$page)->assertOk();
            foreach (self::SAMPLES as $sample) {
                $response->assertDontSee($sample, false);
            }
        }
        $this->get('/admin/feedback-re-engagement/create-campaign')->assertRedirect('/admin/feedback-re-engagement/re-engagement-campaigns');
        $this->get('/admin/feedback-re-engagement/create-feedback-form')->assertRedirect('/admin/feedback-re-engagement/feedback-forms');
    }

    public function test_pages_show_saved_records_of_this_business_only(): void
    {
        $this->records((int) $this->other->id, 'Foreign');
        $foreignAnswer = $this->answer;
        $this->records((int) $this->business->id, 'Mine');
        foreach (self::PAGES as $page => $text) {
            $this->as($this->owner)->get('/admin/'.$page)->assertOk()->assertSee($text)->assertDontSee('Foreign');
        }
        $this->get('/admin/feedback-re-engagement/feedback-forms')->assertSee('4.5');
        $this->get('/admin/leads/lead-import')->assertSee('Phone → mobile')->assertSee('cannot be imported from a file yet');
        $this->get('/admin/feedback-re-engagement/feedback-response-details/'.$this->answer)->assertOk()->assertSee('Mine customer')->assertSee('Mine comment')->assertSee('Quick reply');
        $this->get('/admin/feedback-re-engagement/feedback-response-details/'.$foreignAnswer)->assertNotFound();
    }

    public function test_employee_sees_only_feedback_of_own_customers(): void
    {
        $this->records((int) $this->business->id, 'Mine');
        $employee = User::where('email', 'parity.employee@example.test')->firstOrFail();
        $role = DB::table('business_user')->where('business_id', $this->business->id)->where('user_id', $employee->id)->value('role_id');
        DB::table('permission_role')->insertOrIgnore(['role_id' => $role, 'permission_id' => DB::table('permissions')->where('code', 'customers.view')->value('id')]);
        $this->as($employee)->get('/admin/feedback-re-engagement/feedback-requests')->assertOk()->assertDontSee('Mine customer');
        $this->get('/admin/feedback-re-engagement/feedback-response-details/'.$this->answer)->assertNotFound();
    }

    public function test_inactive_customers_are_counted_by_last_activity(): void
    {
        DB::table('customers')->where('business_id', $this->business->id)->update(['deleted_at' => now()]);
        $old = $this->customer((int) $this->business->id, 'Old', 100);
        $this->customer((int) $this->business->id, 'Quiet', 70);
        $this->customer((int) $this->business->id, 'New', 1);
        $groups = fn () => collect($this->as($this->owner)->get('/admin/feedback-re-engagement/customer-re-engagement-segments')->assertOk()->viewData('reportRows'))->pluck('customers')->all();
        $this->assertSame([1, 0, 1, 1], $groups());
        DB::table('customer_services')->insert(['business_id' => $this->business->id, 'customer_id' => $old, 'service_name' => 'Repair', 'amount_minor' => 100, 'currency' => 'INR', 'status' => 'completed', 'completed_at' => now()->subDays(40), 'created_at' => now()->subDays(95), 'updated_at' => now()]);
        $this->assertSame([1, 1, 1, 0], $groups());
    }

    public function test_owner_creates_and_changes_a_brand_kit(): void
    {
        Storage::fake('public');
        $logo = UploadedFile::fake()->createWithContent('logo.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
        $this->as($this->owner)->post('/admin/ai-content/brand-kits', ['name' => 'First kit', 'primary_color' => '#112233', 'brand_rules' => "No red\nKeep it simple", 'logo_file' => $logo])->assertRedirect('/admin/ai-content/brand-kits');
        $first = DB::table('brand_kits')->where('business_id', $this->business->id)->where('name', 'First kit')->first();
        $this->assertSame('1', (string) $first->is_default);
        $this->assertSame(['No red', 'Keep it simple'], json_decode($first->brand_rules, true));
        Storage::disk('public')->assertExists(Str::after($first->logo_path, '/storage/'));
        $this->get('/admin/ai-content/create-edit-brand-kit/'.$first->id)->assertOk()->assertSee('#112233')->assertSee('A logo is saved');

        $this->post('/admin/ai-content/brand-kits', ['name' => 'Second kit', 'is_default' => '1'])->assertSessionHasNoErrors();
        $this->assertSame(['Second kit'], DB::table('brand_kits')->where('business_id', $this->business->id)->where('is_default', '1')->pluck('name')->all());
        $this->post('/admin/ai-content/brand-kits/'.$first->id, ['name' => 'Renamed kit', 'primary_color' => '#445566'])->assertSessionHasNoErrors();
        $changed = DB::table('brand_kits')->where('id', $first->id)->first();
        $this->assertSame(['Renamed kit', '#445566', $first->logo_path], [$changed->name, $changed->primary_color, $changed->logo_path]);

        $this->post('/admin/ai-content/brand-kits', ['name' => 'Bad', 'primary_color' => 'red;}'])->assertSessionHasErrors('primary_color');
        $foreign = DB::table('brand_kits')->insertGetId(['business_id' => $this->other->id, 'name' => 'Foreign kit', 'is_default' => '1', 'created_at' => now(), 'updated_at' => now()]);
        $this->get('/admin/ai-content/create-edit-brand-kit/'.$foreign)->assertNotFound();
        $this->post('/admin/ai-content/brand-kits/'.$foreign, ['name' => 'Taken'])->assertNotFound();
        $this->assertSame('1', (string) DB::table('brand_kits')->where('id', $foreign)->where('name', 'Foreign kit')->value('is_default'));
    }

    public function test_lead_export_holds_only_visible_leads_and_is_recorded(): void
    {
        $mine = $this->lead((int) $this->business->id, 'मोहन', ['last_name' => '=1+1']);
        $this->lead((int) $this->business->id, 'Older', ['created_at' => now()->subDays(40)]);
        $this->lead((int) $this->other->id, 'Foreign');
        $this->as($this->owner)->get('/admin/leads/lead-export')->assertOk()->assertDontSee('action="#"', false);

        $csv = $this->get('/admin/leads/lead-export/download?from='.now()->subDay()->format('Y-m-d').'&to='.now()->format('Y-m-d'))->assertOk()->streamedContent();
        $this->assertStringContainsString('मोहन', $csv);
        $this->assertStringContainsString("'=1+1", $csv);
        $this->assertStringNotContainsString('Older', $csv);
        $all = $this->get('/admin/leads/lead-export/download')->streamedContent();
        $this->assertStringContainsString('Older', $all);
        $this->assertStringNotContainsString('Foreign', $all);
        $this->assertSame(2, DB::table('audit_logs')->where('business_id', $this->business->id)->where('event', 'leads.exported')->count());
        $this->get('/admin/leads/lead-export/download?from=2026-05-02&to=2026-05-01')->assertSessionHasErrors('to');
        $this->get('/admin/leads/lead-export/download?to=2026-05-01')->assertOk();

        $employee = User::where('email', 'parity.employee@example.test')->firstOrFail();
        DB::table('leads')->where('id', $mine)->update(['assigned_to' => $this->owner->id]);
        $role = DB::table('business_user')->where('business_id', $this->business->id)->where('user_id', $employee->id)->value('role_id');
        DB::table('permission_role')->insertOrIgnore(['role_id' => $role, 'permission_id' => DB::table('permissions')->where('code', 'leads.view')->value('id')]);
        $this->assertStringNotContainsString('मोहन', $this->as($employee)->get('/admin/leads/lead-export/download')->assertOk()->streamedContent());
    }

    public function test_lead_remarks_page_shows_and_saves_real_remarks(): void
    {
        $lead = $this->lead((int) $this->business->id, 'Mohan');
        $page = '/admin/leads/lead-remarks/'.$lead;
        $this->as($this->owner)->get($page)->assertOk()->assertSee('No remarks yet')->assertDontSee('Amit Sharma')->assertDontSee('Priya Patel');
        $this->from($page)->post('/admin/leads/lead-details/'.$lead.'/remarks', ['remark' => 'Wants a visit', 'is_pinned' => '1'])->assertRedirect($page);
        $this->get($page)->assertSee('Wants a visit')->assertSee('Pinned')->assertSee($this->owner->name);
        $this->get('/admin/leads/lead-remarks/'.$this->lead((int) $this->other->id, 'Foreign'))->assertNotFound();
    }

    public function test_indian_number_that_starts_with_91_is_saved_whole(): void
    {
        foreach (['9123456701' => '9123456701', '+91 91234 56702' => '9123456702', '919876500033' => '9876500033'] as $typed => $saved) {
            $this->as($this->owner)->post('/admin/leads/create-lead', ['first_name' => 'Mohan', 'mobile' => (string) $typed, 'requirement' => 'AC repair', 'priority' => 'NORMAL'])->assertSessionHasNoErrors();
            $this->assertSame($saved, DB::table('leads')->where('business_id', $this->business->id)->latest('id')->value('mobile'));
        }
        $publicId = DB::table('businesses')->where('id', $this->business->id)->value('public_id');
        $request = \App\Http\Requests\Lead\StoreLeadRequest::create('/api/v1/businesses/'.$publicId.'/leads', 'POST', ['mobile' => '9123456704', 'mobile_country_code' => '+91']);
        (fn () => $this->prepareForValidation())->call($request);
        $this->assertSame('9123456704', $request->input('mobile'));
    }

    public function test_branch_performance_opens_and_counts_leads(): void
    {
        $branch = DB::table('branches')->where('business_id', $this->business->id)->value('id');
        $won = DB::table('lead_statuses')->where('category', 'won')->value('id');
        $this->lead((int) $this->business->id, 'Won', ['branch_id' => $branch, 'status_id' => $won]);
        $this->lead((int) $this->business->id, 'Open', ['branch_id' => $branch, 'status_id' => DB::table('lead_statuses')->where('category', '!=', 'won')->value('id')]);
        $response = $this->as($this->owner)->get('/admin/branches/branch-performance/'.$branch)->assertOk();
        $this->assertSame([2, 50.0], [$response->viewData('leadCount'), $response->viewData('conversionRate')]);
    }

    public function test_customer_page_and_receipt_print_only_saved_details(): void
    {
        $customer = $this->customer((int) $this->business->id, 'Meena');
        $this->as($this->owner)->get('/admin/customers/customer-details/'.$customer)->assertOk()->assertSee('Not recorded')->assertDontSee('john@example.com');
        $this->get('/admin/leads/lead-activity-timeline/'.($lead = $this->lead((int) $this->business->id, 'Mohan')))->assertRedirect('/admin/leads/lead-details/'.$lead);

        $service = DB::table('customer_services')->insertGetId(['business_id' => $this->business->id, 'customer_id' => $customer, 'service_name' => 'AC repair', 'amount_minor' => 118000, 'currency' => 'INR', 'status' => 'completed', 'created_at' => now(), 'updated_at' => now()]);
        $html = view('admin.customers.pdf-service-receipt', ['service' => DB::table('customer_services')->find($service), 'customer' => DB::table('customers')->find($customer), 'business' => (object) ['name' => 'Parity', 'email' => null, 'phone' => null], 'businessAddress' => null, 'amountInWords' => 'One'])->render();
        $this->assertStringContainsString('1,180.00', $html);
        foreach (['98765', 'dhanode.com', 'GST', 'Razorpay', 'Provisioning', 'enterprise'] as $invented) {
            $this->assertStringNotContainsString($invented, $html);
        }
    }

    public function test_old_whatsapp_pages_lead_to_the_working_ones(): void
    {
        [$mine, $foreign] = [$this->conversation((int) $this->business->id, 'Mine'), $this->conversation((int) $this->other->id, 'Foreign')];
        $this->as($this->owner)->get('/admin/whatsapp/conversation-details/'.$mine->id)->assertRedirect('/admin/whatsapp/whatsapp-inbox?conversation='.$mine->public_id);
        $this->get('/admin/whatsapp/whatsapp-inbox?conversation='.$mine->public_id)->assertOk()->assertSee('Mine chat')->assertDontSee('Rahul Sharma');
        $this->get('/admin/whatsapp/conversation-details/'.$foreign->id)->assertNotFound();
        $this->get('/admin/whatsapp/message-composer')->assertRedirect('/admin/whatsapp/msgking?tab=send');
        $this->get('/admin/whatsapp/msgking?tab=send')->assertOk();
        $this->get('/admin/whatsapp/create-edit-template')->assertRedirect('/admin/whatsapp/template-list');
        $this->get('/admin/whatsapp/template-list')->assertOk()->assertSee('Templates cannot be created here yet');
    }

    private function lead(int $business, string $name, array $values = []): int
    {
        $now = ['created_at' => now(), 'updated_at' => now()];
        $pipeline = DB::table('lead_pipelines')->insertGetId($now + ['public_id' => (string) Str::ulid(), 'business_id' => $business, 'name' => 'Sales', 'is_default' => false, 'status' => 'active']);
        $stage = DB::table('lead_pipeline_stages')->insertGetId($now + ['pipeline_id' => $pipeline, 'name' => 'New', 'code' => 'new', 'sort_order' => 1, 'win_probability' => 10, 'is_won' => false, 'is_lost' => false]);
        $source = DB::table('lead_sources')->insertGetId($now + ['business_id' => $business, 'code' => 'test-'.Str::lower(Str::random(8)), 'name' => 'Walk-in', 'source_type' => 'manual', 'is_system' => false, 'is_active' => true]);

        return DB::table('leads')->insertGetId($values + $now + ['public_id' => (string) Str::ulid(), 'business_id' => $business, 'pipeline_id' => $pipeline, 'stage_id' => $stage, 'status_id' => DB::table('lead_statuses')->value('id'), 'source_id' => $source,
            'first_name' => $name, 'mobile_country_code' => '+91', 'mobile' => (string) random_int(9000000000, 9999999999), 'currency' => 'INR', 'priority' => 'NORMAL', 'ai_score' => 0, 'final_score' => 0]);
    }

    public function test_reverb_inbox_limits_private_chats_to_authorized_business_and_branch_members(): void
    {
        config([
            'broadcasting.default' => 'reverb',
            'broadcasting.connections.reverb.app_id' => '100001',
            'broadcasting.connections.reverb.key' => 'inbox-test-key',
            'broadcasting.connections.reverb.secret' => 'inbox-test-secret',
        ]);
        // PHPUnit boots the application with the null broadcaster.
        require base_path('routes/channels.php');
        $chat = $this->conversation($this->business->id, 'Local');
        $foreign = $this->conversation($this->other->id, 'Other');
        // The staging owner starts with membership in both businesses.
        DB::table('business_user')->where('business_id', $this->other->id)
            ->where('user_id', $this->owner->id)->delete();
        $payload = fn ($id) => ['socket_id' => '100.200', 'channel_name' => 'private-whatsapp.conversation.'.$id];
        $auth = '/api/v1/broadcasting/auth';
        $this->postJson($auth, $payload($chat->public_id))->assertUnauthorized();
        $this->as($this->owner)->get('/admin/whatsapp/whatsapp-inbox?conversation='.$chat->public_id)
            ->assertOk()->assertSee('whatsapp-realtime.js')->assertSee('inbox-test-key')
            ->assertSee('private-whatsapp.conversation.'.$chat->public_id)->assertDontSee('inbox-test-secret');
        $this->postJson($auth, $payload($chat->public_id))->assertOk()->assertJsonStructure(['auth']);
        $this->postJson($auth, $payload($foreign->public_id))->assertForbidden();
        DB::table('business_user')->where('business_id', $this->business->id)
            ->where('user_id', $this->owner->id)->update(['employment_status' => 'inactive']);
        $this->postJson($auth, $payload($chat->public_id))->assertForbidden();

        $manager = User::where('email', 'parity.manager@example.test')->firstOrFail();
        $branch = DB::table('branches')->where('business_id', $this->business->id)->value('id');
        DB::table('whatsapp_conversations')->where('id', $chat->id)->update(['branch_id' => $branch]);
        $this->as($manager)->postJson($auth, $payload($chat->public_id))->assertOk();
        DB::table('branch_user')->where('branch_id', $branch)->where('user_id', $manager->id)->delete();
        $this->postJson($auth, $payload($chat->public_id))->assertForbidden();
    }

    private function conversation(int $business, string $name): object
    {
        $own = ['business_id' => $business, 'public_id' => (string) Str::ulid(), 'created_at' => now(), 'updated_at' => now()];
        $account = DB::table('whatsapp_accounts')->insertGetId($own + ['provider' => 'meta', 'waba_id' => "c-$name", 'phone_number_id' => "c-$name", 'display_phone_number' => '+91 9000000001', 'access_token_encrypted' => 'x', 'connection_status' => 'connected', 'connected_by' => $this->owner->id]);
        $contact = DB::table('whatsapp_contacts')->insertGetId(['whatsapp_account_id' => $account, 'wa_id' => "91$business", 'mobile' => '9000000002', 'profile_name' => "$name chat"] + array_diff_key($own, ['public_id' => 1]));
        $id = DB::table('whatsapp_conversations')->insertGetId($own + ['whatsapp_account_id' => $account, 'whatsapp_contact_id' => $contact, 'status' => 'open', 'handling_mode' => 'human', 'last_message_at' => now()]);

        return DB::table('whatsapp_conversations')->where('id', $id)->first();
    }

    private function customer(int $business, string $name, int $daysAgo = 0): int
    {
        return DB::table('customers')->insertGetId(['public_id' => (string) Str::ulid(), 'business_id' => $business, 'first_name' => $name, 'last_name' => 'customer', 'mobile_country_code' => '+91', 'mobile' => (string) random_int(9000000000, 9999999999), 'lifecycle_status' => 'active', 'created_at' => now()->subDays($daysAgo), 'updated_at' => now()]);
    }

    private function records(int $business, string $name): void
    {
        $now = ['created_at' => now(), 'updated_at' => now()];
        $own = $now + ['business_id' => $business];
        $id = fn () => ['public_id' => (string) Str::ulid()];
        $user = $this->owner->id;
        $customer = $this->customer($business, $name);
        DB::table('brand_kits')->insert($own + ['name' => "$name kit", 'primary_color' => '#112233', 'is_default' => '1']);
        $form = DB::table('feedback_forms')->insertGetId($own + ['name' => "$name survey", 'questions' => '[]', 'is_active' => '1']);
        $request = DB::table('feedback_requests')->insertGetId($own + $id() + ['customer_id' => $customer, 'feedback_form_id' => $form, 'channel' => 'whatsapp', 'status' => 'completed', 'sent_at' => now()]);
        $this->answer = DB::table('feedback_responses')->insertGetId($now + ['feedback_request_id' => $request, 'rating' => 4.5, 'response_data' => '{"Best part":"Quick reply"}', 'comment' => "$name comment", 'submitted_at' => now()]);
        DB::table('reengagement_scores')->insert($own + ['customer_id' => $customer, 'score' => 42, 'segment' => 'at_risk', 'calculation_factors' => '{}']);
        DB::table('reengagement_campaigns')->insert($own + $id() + ['name' => "$name winback", 'segment_conditions' => '{}', 'message_strategy' => '{}', 'status' => 'draft', 'created_by' => $user]);
        $campaign = DB::table('ad_campaigns')->insertGetId($own + $id() + ['name' => 'Ads', 'ad_account_id' => DB::table('ad_accounts')->insertGetId($own + ['name' => 'Ads']), 'created_by' => $user]);
        DB::table('reengagement_campaign_customers')->insert($now + ['campaign_id' => $campaign, 'customer_id' => $customer, 'status' => 'sent']);
        DB::table('greeting_automations')->insert($own + ['name' => "$name greeting", 'event_type' => 'birthday', 'send_time' => '09:00:00', 'days_before' => 0, 'is_active' => '1']);
        DB::table('lead_custom_fields')->insert($own + ['name' => "$name field", 'field_key' => 'field', 'field_type' => 'text', 'status' => 'active']);
        DB::table('lead_tags')->insert($own + ['name' => "$name tag"]);
        DB::table('lead_imports')->insert($own + $id() + ['uploaded_by' => $user, 'file_path' => 'x', 'original_filename' => "$name.csv", 'status' => 'pending', 'column_mapping' => '{"Phone":"mobile"}']);
        DB::table('audit_logs')->insert(['business_id' => $business, 'user_id' => $user, 'event' => "$name event", 'auditable_type' => 'customer', 'auditable_id' => '1', 'created_at' => now()]);
        DB::table('scheduled_jobs')->insert($own + ['job_type' => $name === 'Mine' ? 'ai_video_generation' : 'Foreign', 'status' => 'pending', 'scheduled_at' => now()]);
        $branch = DB::table('branches')->where('business_id', $business)->value('id') ?? DB::table('branches')->value('id');
        DB::table('employee_schedules')->insert($own + ['branch_id' => $branch, 'user_id' => $user, 'day_of_week' => 0, 'shift_start' => $name === 'Mine' ? '09:15:00' : '03:33:00', 'shift_end' => '18:45:00', 'is_working_day' => true]);
        $account = DB::table('whatsapp_accounts')->insertGetId($own + $id() + ['provider' => 'meta', 'waba_id' => "w-$name", 'phone_number_id' => "p-$name", 'display_phone_number' => '+91 9000000000', 'access_token_encrypted' => 'x', 'connection_status' => 'connected', 'connected_by' => $user]);
        DB::table('whatsapp_templates')->insert($own + ['whatsapp_account_id' => $account, 'name' => "$name template", 'language_code' => 'en', 'category' => 'UTILITY', 'body_text' => 'Hi', 'status' => 'rejected', 'rejection_reason' => "$name reason"]);
    }
}
