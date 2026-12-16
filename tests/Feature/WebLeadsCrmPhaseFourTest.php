<?php

namespace Tests\Feature;

use App\Jobs\SendLeadFollowupAutoReply;
use App\Models\User;
use App\Services\WhatsApp\ConversationService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

class WebLeadsCrmPhaseFourTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_lead_list_search_and_branch_filter_use_scoped_database_rows(): void
    {
        [$owner, $business, $branchA, $branchB, $pipeline, $stage, $status, $source] = $this->tenant();
        $this->lead($business, $branchA, $pipeline, $stage, $status, $source, 'Asha', '9000000001');
        $this->lead($business, $branchB, $pipeline, $stage, $status, $source, 'Bina', '9000000002');

        $this->actingAs($owner)->withSession(['active_business_id' => $business])
            ->get('/admin/leads/lead-list?branch_id='.$branchA.'&search=Asha')
            ->assertOk()->assertSee('Asha')->assertDontSee('Bina');
        $this->actingAs($owner)->withSession(['active_business_id' => $business, 'active_branch_id' => $branchA])
            ->get('/admin/dashboard/owner-dashboard')->assertOk()->assertSee('Hot leads')->assertSee('Asha')
            ->assertSee('Sales Analytics')->assertSee('Conversations')->assertSee('Open conversation inbox');
    }

    public function test_assignment_remarks_activity_and_followups_are_dynamic_and_scoped(): void
    {
        [$owner, $business, $branch, , $pipeline, $stage, $status, $source] = $this->tenant();
        $employee = $this->employee($business, $branch);
        $lead = $this->lead($business, $branch, $pipeline, $stage, $status, $source, 'Dynamic', '9000000003');
        $session = ['active_business_id' => $business, 'active_branch_id' => $branch];

        $this->actingAs($owner)->withSession($session)->get('/admin/leads/lead-details/'.$lead)->assertOk()->assertSee($employee->name);
        $this->actingAs($owner)->withSession($session)->post('/admin/leads/lead-details/'.$lead.'/remarks', ['remark' => ''])->assertSessionHasErrors('remark');
        $this->actingAs($owner)->withSession($session)->post('/admin/leads/lead-details/'.$lead.'/remarks', ['remark' => 'Customer requested a demo'])->assertSessionHasNoErrors();
        $this->actingAs($owner)->withSession($session)->post('/admin/leads/lead-details/'.$lead.'/assign', ['employee_id' => $employee->id])->assertSessionHasNoErrors();
        $this->actingAs($owner)->withSession($session)->post('/admin/leads/lead-details/'.$lead.'/activities', ['activity_type' => 'call', 'subject' => 'Discovery call'])->assertSessionHasNoErrors();
        $this->actingAs($owner)->withSession($session)->post('/admin/leads/lead-details/'.$lead.'/followups', ['followup_type' => 'call', 'scheduled_at' => now()->addDay()->format('Y-m-d H:i:s'), 'assigned_to' => $employee->id])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('lead_remarks', ['lead_id' => $lead, 'remark' => 'Customer requested a demo']);
        $this->assertDatabaseHas('leads', ['id' => $lead, 'assigned_to' => $employee->id]);
        $this->assertDatabaseHas('lead_activities', ['lead_id' => $lead, 'subject' => 'Discovery call']);
        $this->assertDatabaseHas('lead_followups', ['lead_id' => $lead, 'assigned_to' => $employee->id]);
    }

    public function test_terminal_status_is_idempotent_and_hides_mutating_actions(): void
    {
        [$owner, $business, $branch, , $pipeline, $stage, $status, $source] = $this->tenant();
        $lead = $this->lead($business, $branch, $pipeline, $stage, $status, $source, 'Closing', '9000000004');
        $session = ['active_business_id' => $business, 'active_branch_id' => $branch];
        $url = '/admin/leads/lead-details/'.$lead.'/status';

        $this->actingAs($owner)->withSession($session)->post($url, ['status' => 'won', 'deal_value' => 1500])->assertSessionHasNoErrors();
        $this->actingAs($owner)->withSession($session)->post($url, ['status' => 'won'])->assertSessionHasNoErrors();
        $this->actingAs($owner)->withSession($session)->post($url, ['status' => 'rejected'])->assertSessionHasErrors('status');
        $this->actingAs($owner)->withSession($session)->get('/admin/leads/lead-details/'.$lead)->assertOk()->assertSee('This lead is closed')->assertDontSee('Assign lead')->assertDontSee('Close lead');
        $this->assertNotNull(DB::table('leads')->where('id', $lead)->value('converted_at'));
    }

    public function test_employee_schedules_internal_followup_in_ist_even_with_legacy_auto_message_payload(): void
    {
        Queue::fake();
        [$owner, $business, $branch, , $pipeline, $stage, $status, $source] = $this->tenant();
        $employee = $this->employee($business, $branch);
        $lead = $this->lead($business, $branch, $pipeline, $stage, $status, $source, 'Followup', '9000000005');
        DB::table('leads')->where('id', $lead)->update(['assigned_to' => $employee->id]);
        $this->conversation($business, $branch, $lead, $owner->id);
        $scheduledLocal = now('Asia/Kolkata')->addDay()->startOfMinute();

        $this->actingAs($employee)->withSession(['active_business_id' => $business, 'active_branch_id' => $branch])
            ->post('/admin/leads/lead-details/'.$lead.'/followups', [
                'followup_type' => 'call',
                'scheduled_at' => $scheduledLocal->format('Y-m-d\TH:i'),
                'assigned_to' => $employee->id,
                'notes' => 'Discuss final quotation',
                'auto_reply_enabled' => '1',
                'auto_reply_message' => 'Hi Followup, checking in regarding your quotation.',
            ])->assertSessionHasNoErrors();

        $followup = DB::table('lead_followups')->where('lead_id', $lead)->latest('id')->first();
        $this->assertFalse((bool) $followup->auto_reply_enabled);
        $this->assertNull($followup->auto_reply_status);
        $this->assertNotNull($followup->reminder_at);
        $this->assertSame(
            $scheduledLocal->format('Y-m-d H:i:s'),
            Carbon::parse($followup->scheduled_at, config('app.timezone'))->timezone('Asia/Kolkata')->format('Y-m-d H:i:s')
        );
        Queue::assertNotPushed(SendLeadFollowupAutoReply::class);
    }

    public function test_internal_followup_does_not_require_a_connected_whatsapp_chat(): void
    {
        Queue::fake();
        [$owner, $business, $branch, , $pipeline, $stage, $status, $source] = $this->tenant();
        $lead = $this->lead($business, $branch, $pipeline, $stage, $status, $source, 'Unlinked', '9000000006');

        $this->actingAs($owner)->withSession(['active_business_id' => $business, 'active_branch_id' => $branch])
            ->post('/admin/leads/lead-details/'.$lead.'/followups', [
                'followup_type' => 'whatsapp',
                'scheduled_at' => now('Asia/Kolkata')->addDay()->format('Y-m-d\TH:i'),
                'auto_reply_enabled' => '1',
                'auto_reply_message' => 'Scheduled follow-up',
            ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('lead_followups', ['lead_id' => $lead, 'auto_reply_enabled' => false]);
        Queue::assertNothingPushed();
    }

    public function test_due_auto_followup_sends_and_records_the_whatsapp_message_once(): void
    {
        [$owner, $business, $branch, , $pipeline, $stage, $status, $source] = $this->tenant();
        $employee = $this->employee($business, $branch);
        $lead = $this->lead($business, $branch, $pipeline, $stage, $status, $source, 'Due', '9000000007');
        $conversation = $this->conversation($business, $branch, $lead, $owner->id);
        $followup = DB::table('lead_followups')->insertGetId([
            'business_id' => $business, 'branch_id' => $branch, 'lead_id' => $lead,
            'assigned_to' => $employee->id, 'created_by' => $owner->id, 'followup_type' => 'whatsapp',
            'scheduled_at' => now()->subMinute(), 'status' => 'pending', 'notes' => 'Automated reminder',
            'auto_reply_enabled' => true, 'auto_reply_message' => 'Your scheduled follow-up message.',
            'auto_reply_status' => 'scheduled', 'auto_reply_attempts' => 0,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        config(['services.evolution.enabled' => true, 'services.evolution.base_url' => 'https://evolution.test', 'services.evolution.api_key' => 'test-key']);
        Http::fake(['https://evolution.test/message/sendText/*' => Http::response(['key' => ['id' => 'followup-provider-1']])]);

        $job = new SendLeadFollowupAutoReply($followup);
        $job->handle(app(ConversationService::class));
        $job->handle(app(ConversationService::class));

        $this->assertDatabaseHas('lead_followups', ['id' => $followup, 'auto_reply_status' => 'sent', 'auto_reply_attempts' => 1]);
        $this->assertDatabaseHas('whatsapp_messages', ['conversation_id' => $conversation, 'provider_message_id' => 'followup-provider-1', 'text_body' => 'Your scheduled follow-up message.']);
        $this->assertDatabaseHas('lead_activities', ['lead_id' => $lead, 'subject' => 'Automatic follow-up message sent']);
        Http::assertSentCount(1);
    }

    private function tenant(): array
    {
        $owner = User::create(['public_id' => (string) Str::ulid(), 'name' => 'CRM Owner', 'email' => Str::lower((string) Str::ulid()).'@example.test', 'mobile_country_code' => '+91', 'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active']);
        $business = DB::table('businesses')->insertGetId(['public_id' => (string) Str::ulid(), 'owner_user_id' => $owner->id, 'category_id' => DB::table('business_categories')->value('id'), 'name' => 'CRM Business', 'slug' => 'crm-'.Str::lower(Str::random(5)), 'default_language_id' => DB::table('languages')->value('id'), 'timezone' => 'Asia/Kolkata', 'currency_code' => 'INR', 'date_format' => 'd-m-Y', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('business_user')->insert(['business_id' => $business, 'user_id' => $owner->id, 'role_id' => DB::table('roles')->where('code', 'business_owner')->value('id'), 'employment_status' => 'active', 'joined_at' => now(), 'is_primary' => true, 'created_at' => now(), 'updated_at' => now()]);
        $branchA = $this->branch($business, $owner->id, 'Pune', 'DN001');
        $branchB = $this->branch($business, $owner->id, 'Mumbai', 'DN002');
        $status = DB::table('lead_statuses')->where('code', 'new')->value('id');
        $source = DB::table('lead_sources')->insertGetId(['business_id' => null, 'code' => 'manual', 'name' => 'Manual', 'source_type' => 'manual', 'is_system' => true, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $pipeline = DB::table('lead_pipelines')->insertGetId(['public_id' => (string) Str::ulid(), 'business_id' => $business, 'branch_id' => null, 'name' => 'Sales', 'is_default' => true, 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        $stage = DB::table('lead_pipeline_stages')->insertGetId(['pipeline_id' => $pipeline, 'lead_status_id' => $status, 'name' => 'New', 'code' => 'new', 'sort_order' => 1, 'win_probability' => 0, 'is_won' => false, 'is_lost' => false, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('lead_pipeline_stages')->insert(['pipeline_id' => $pipeline, 'lead_status_id' => DB::table('lead_statuses')->where('code', 'converted')->value('id'), 'name' => 'Won', 'code' => 'won', 'sort_order' => 90, 'win_probability' => 100, 'is_won' => true, 'is_lost' => false, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('lead_pipeline_stages')->insert(['pipeline_id' => $pipeline, 'lead_status_id' => DB::table('lead_statuses')->where('code', 'rejected')->value('id'), 'name' => 'Lost', 'code' => 'lost', 'sort_order' => 100, 'win_probability' => 0, 'is_won' => false, 'is_lost' => true, 'created_at' => now(), 'updated_at' => now()]);

        return [$owner, $business, $branchA, $branchB, $pipeline, $stage, $status, $source];
    }

    private function branch(int $business, int $actor, string $name, string $code): int
    {
        return DB::table('branches')->insertGetId(['public_id' => (string) Str::ulid(), 'business_id' => $business, 'code' => $code, 'name' => $name, 'timezone' => 'Asia/Kolkata', 'status' => 'active', 'created_by' => $actor, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function employee(int $business, int $branch): User
    {
        $user = User::create(['public_id' => (string) Str::ulid(), 'name' => 'Eligible Employee', 'email' => Str::lower((string) Str::ulid()).'@example.test', 'mobile_country_code' => '+91', 'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active']);
        $businessUser = DB::table('business_user')->insertGetId(['business_id' => $business, 'user_id' => $user->id, 'role_id' => DB::table('roles')->where('code', 'sales_employee')->value('id'), 'employment_status' => 'active', 'joined_at' => now(), 'is_primary' => true, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('branch_user')->insert(['branch_id' => $branch, 'user_id' => $user->id, 'business_user_id' => $businessUser, 'is_primary' => true, 'assigned_at' => now(), 'created_at' => now(), 'updated_at' => now()]);

        return $user;
    }

    private function conversation(int $business, int $branch, int $lead, int $owner): int
    {
        $instance = 'followup-'.Str::lower((string) Str::ulid());
        $account = DB::table('whatsapp_accounts')->insertGetId([
            'public_id' => (string) Str::ulid(), 'business_id' => $business, 'branch_id' => $branch,
            'provider' => 'evolution', 'waba_id' => $instance, 'phone_number_id' => $instance,
            'display_phone_number' => '919999999999', 'business_account_name' => 'CRM WhatsApp',
            'access_token_encrypted' => encrypt('test'), 'connection_status' => 'connected',
            'connected_by' => $owner, 'connected_at' => now(),
            'settings' => json_encode(['instance_name' => $instance]), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $contact = DB::table('whatsapp_contacts')->insertGetId([
            'business_id' => $business, 'whatsapp_account_id' => $account, 'lead_id' => $lead,
            'wa_id' => '919000000007', 'profile_name' => 'Lead', 'mobile' => '919000000007',
            'last_message_at' => now(), 'is_blocked' => false, 'created_at' => now(), 'updated_at' => now(),
        ]);

        return DB::table('whatsapp_conversations')->insertGetId([
            'public_id' => (string) Str::ulid(), 'business_id' => $business, 'branch_id' => $branch,
            'whatsapp_account_id' => $account, 'whatsapp_contact_id' => $contact, 'lead_id' => $lead,
            'status' => 'open', 'handling_mode' => 'human', 'ai_enabled' => false,
            'started_at' => now(), 'last_message_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function lead(int $business, int $branch, int $pipeline, int $stage, int $status, int $source, string $name, string $mobile): int
    {
        return DB::table('leads')->insertGetId(['public_id' => (string) Str::ulid(), 'business_id' => $business, 'branch_id' => $branch, 'pipeline_id' => $pipeline, 'stage_id' => $stage, 'status_id' => $status, 'source_id' => $source, 'first_name' => $name, 'mobile_country_code' => '+91', 'mobile' => $mobile, 'requirement' => 'Website enquiry', 'currency' => 'INR', 'priority' => 'NORMAL', 'ai_temperature' => 'hot', 'ai_score' => 88, 'final_score' => 88, 'last_activity_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
    }
}
