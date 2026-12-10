<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EmployeeLeadVisibilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function fixture(): array
    {
        [$owner, $business, $a, $b, $pipeline, $stage, $status, $source] = $this->tenant();
        $employee = $this->employee($business, $a);
        $other = $this->employee($business, $a);
        $ids = [];
        foreach ([['Mine', $a, $employee->id], ['Other', $a, $other->id], ['Unassigned', $a, null], ['WrongBranch', $b, $employee->id]] as [$name, $branch, $assignee]) {
            $id = $this->lead($business, $branch, $pipeline, $stage, $status, $source, $name, '9000000001');
            DB::table('leads')->where('id', $id)->update(['assigned_to' => $assignee]);
            $ids[$name] = DB::table('leads')->where('id', $id)->value('public_id');
        }
        $url = '/api/v1/businesses/'.DB::table('businesses')->where('id', $business)->value('public_id').'/leads';

        return [$owner, $employee, $business, $a, $b, $ids, $url];
    }

    public function test_employee_list_counts_search_and_duplicates_only_include_assigned_leads(): void
    {
        [, $employee, , , , $ids, $url] = $this->fixture();
        Sanctum::actingAs($employee);
        $this->getJson($url)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $ids['Mine'])
            ->assertJsonPath('meta.summary.total', 1)->assertJsonPath('meta.summary.unassigned', 0)
            ->assertJsonPath('meta.summary.can_view_unassigned', false);
        $this->getJson($url.'?unassigned=1')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson($url.'?search=Other')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson($url.'/'.$ids['Mine'])->assertOk()->assertJsonCount(0, 'data.possible_duplicates');
        $this->getJson(substr($url, 0, -6).'/lead-dashboard')->assertOk()->assertJsonPath('data.total', 1)->assertJsonPath('data.unassigned', 0);
    }

    public function test_direct_urls_and_mutations_cannot_access_another_or_unassigned_lead(): void
    {
        [, $employee, , , , $ids, $url] = $this->fixture();
        DB::table('permission_role')->insertOrIgnore([
            'role_id' => DB::table('roles')->where('code', 'sales_employee')->value('id'),
            'permission_id' => DB::table('permissions')->where('code', 'leads.manage')->value('id'),
        ]);
        Sanctum::actingAs($employee);
        foreach (['Other', 'Unassigned', 'WrongBranch'] as $name) {
            $this->getJson($url.'/'.$ids[$name])->assertNotFound();
            $this->getJson($url.'/'.$ids[$name].'/activities')->assertNotFound();
            $this->putJson($url.'/'.$ids[$name], ['first_name' => 'Changed'])->assertNotFound();
            $this->postJson($url.'/'.$ids[$name].'/remarks', ['remark' => 'Not allowed'])->assertNotFound();
        }
        $this->postJson($url.'/'.$ids['Mine'].'/merge', ['target_lead_id' => $ids['Other']])->assertNotFound();
        $this->assertDatabaseMissing('leads', ['first_name' => 'Changed']);
        $this->assertDatabaseCount('lead_remarks', 0);
    }

    public function test_owner_sees_all_and_manager_sees_only_assigned_branch_including_unassigned(): void
    {
        [$owner, $employee, $business, , $b, , $url] = $this->fixture();
        Sanctum::actingAs($owner);
        $this->getJson($url)->assertOk()->assertJsonCount(4, 'data')->assertJsonPath('meta.summary.can_view_unassigned', true);
        DB::table('business_user')->where('business_id', $business)->where('user_id', $employee->id)
            ->update(['role_id' => DB::table('roles')->where('code', 'branch_manager')->value('id')]);
        Sanctum::actingAs($employee);
        $this->getJson($url)->assertOk()->assertJsonCount(3, 'data')->assertJsonPath('meta.summary.unassigned', 1);
        $this->getJson($url.'?unassigned=1')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson($url.'?branch_id='.DB::table('branches')->where('id', $b)->value('public_id'))
            ->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_whole_business_employee_still_only_sees_their_own_leads(): void
    {
        [, $employee, , , , , $url] = $this->fixture();
        DB::table('branch_user')->where('user_id', $employee->id)->delete();
        Sanctum::actingAs($employee);
        $this->getJson($url)->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('meta.summary.unassigned', 0);
    }

    public function test_web_directory_and_direct_detail_have_the_same_visibility(): void
    {
        [, $employee, $business, , , $ids] = $this->fixture();
        $this->actingAs($employee)->withSession(['active_business_id' => $business])
            ->get('/admin/leads/lead-list')->assertOk()->assertSee('Mine')->assertDontSee('WrongBranch')->assertDontSee('Other');
        $this->get('/admin/leads/lead-details/'.$ids['Other'])->assertNotFound();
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
