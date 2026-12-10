<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LeadNotificationTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private int $business;

    private string $base;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Http::preventStrayRequests();
        $this->owner = $this->user();
        Sanctum::actingAs($this->owner);
        $publicId = $this->postJson('/api/v1/businesses', ['name' => 'Lead alerts', 'category_public_id' => DB::table('business_categories')->value('public_id'), 'language_code' => 'en'])->assertCreated()->json('data.public_id');
        $this->business = DB::table('businesses')->where('public_id', $publicId)->value('id');
        $this->base = '/api/v1/businesses/'.$publicId.'/leads';
    }

    private function user(): User
    {
        return User::create(['public_id' => (string) Str::ulid(), 'name' => 'Alert user', 'email' => Str::random(12).'@example.test', 'mobile_country_code' => '+91', 'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active']);
    }

    private function employee(string $role = 'sales_employee', ?int $branch = null): User
    {
        $user = $this->user();
        $member = DB::table('business_user')->insertGetId(['business_id' => $this->business, 'user_id' => $user->id, 'role_id' => DB::table('roles')->where('code', $role)->value('id'), 'employment_status' => 'active', 'is_primary' => true]);
        if ($branch) {
            DB::table('branch_user')->insert(['branch_id' => $branch, 'user_id' => $user->id, 'business_user_id' => $member, 'is_primary' => true, 'assigned_at' => now()]);
        }

        return $user;
    }

    private function lead(array $extra = []): Lead
    {
        $id = $this->postJson($this->base, array_merge(['first_name' => 'Test Lead', 'mobile' => '9876543210', 'requirement' => 'Product enquiry'], $extra))->assertCreated()->json('data.id');

        return Lead::where('public_id', $id)->firstOrFail();
    }

    private function alerts(User $user, string $type): int
    {
        return DB::table('notifications')->where('notifiable_id', (string) $user->id)->where('type', $type)->count();
    }

    public function test_create_and_assign_notify_only_owner_manager_and_assignee(): void
    {
        $employee = $this->employee();
        $other = $this->employee();
        $manager = $this->employee('branch_manager');
        $lead = $this->lead();
        $this->assertSame(1, $this->alerts($this->owner, 'new_lead'));
        $this->assertSame(1, $this->alerts($manager, 'new_lead'));
        $this->assertSame(0, $this->alerts($employee, 'new_lead'));
        $this->postJson($this->base.'/'.$lead->public_id.'/assign', ['assigned_to' => $employee->public_id])->assertOk();
        $this->assertSame(1, $this->alerts($employee, 'lead_assigned'));
        $this->assertSame(0, $this->alerts($other, 'lead_assigned'));
        $this->postJson($this->base.'/'.$lead->public_id.'/assign', ['assigned_to' => $employee->public_id])->assertOk();
        $this->assertSame(1, $this->alerts($employee, 'lead_assigned'));
        $data = json_decode(DB::table('notifications')->where('notifiable_id', (string) $employee->id)->first()->data, true);
        $this->assertSame('/leads/detail/'.$lead->public_id, $data['route']);
        $this->assertSame($lead->public_id, $data['lead_id']);
    }

    public function test_temperature_changes_honor_preferences_and_noop_saves_do_not_repeat(): void
    {
        $lead = $this->lead();
        $this->putJson('/api/v1/notification-preferences', ['preferences' => [['notification_type' => 'warm_lead', 'in_app_enabled' => false]]])->assertOk();
        foreach (['hot', 'warm', 'cold'] as $temperature) {
            $lead->update(['ai_temperature' => $temperature]);
        }
        $lead->update(['requirement' => 'Updated note']);
        $lead->update(['ai_temperature' => 'cold']);
        $this->assertSame(1, $this->alerts($this->owner, 'hot_lead'));
        $this->assertSame(0, $this->alerts($this->owner, 'warm_lead'));
        $this->assertSame(1, $this->alerts($this->owner, 'cold_lead'));
        $this->getJson('/api/v1/notification-preferences')->assertOk()->assertJsonFragment(['notification_type' => 'warm_lead', 'in_app_enabled' => '0']);
        Http::assertNothingSent();
    }

    public function test_status_and_won_alerts_and_transaction_rollback(): void
    {
        $lead = $this->lead();
        $status = DB::table('lead_statuses')->where('code', '!=', 'new')->where('is_final', false)->whereNotIn('code', ['hot', 'warm', 'cold'])->first();
        $this->postJson($this->base.'/'.$lead->public_id.'/status', ['status' => $status->code])->assertOk();
        $this->assertSame(1, $this->alerts($this->owner, 'lead_status_changed'));
        DB::beginTransaction();
        $lead->refresh()->update(['ai_temperature' => 'hot']);
        DB::rollBack();
        $this->assertSame(0, $this->alerts($this->owner, 'hot_lead'));
        $this->postJson($this->base.'/'.$lead->public_id.'/convert', ['deal_value' => 100])->assertOk();
        $this->assertSame(1, $this->alerts($this->owner, 'lead_won'));
        Http::assertNothingSent();
    }

    public function test_manager_from_another_branch_gets_no_lead_alert(): void
    {
        $branches = [];
        foreach (['Pune', 'Mumbai'] as $city) {
            $branches[] = DB::table('branches')->insertGetId(['public_id' => (string) Str::ulid(), 'business_id' => $this->business, 'code' => $city, 'name' => $city, 'timezone' => 'Asia/Kolkata', 'status' => 'active', 'created_by' => $this->owner->id]);
        }
        $allowed = $this->employee('branch_manager', $branches[0]);
        $other = $this->employee('branch_manager', $branches[1]);
        $this->lead(['branch_id' => DB::table('branches')->where('id', $branches[0])->value('public_id')]);
        $this->assertSame(1, $this->alerts($allowed, 'new_lead'));
        $this->assertSame(0, $this->alerts($other, 'new_lead'));
    }
}
