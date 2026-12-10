<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\User;
use App\Notifications\InternalFollowupReminder;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class InternalFollowupsTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private int $business;

    private string $base;

    private Lead $lead;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->travelTo(Carbon::parse('2026-09-13 10:00:00', 'Asia/Kolkata'));
        Http::preventStrayRequests();
        Notification::fake();
        $this->owner = $this->user();
        Sanctum::actingAs($this->owner);
        $public = $this->postJson('/api/v1/businesses', ['name' => 'Followup test', 'category_public_id' => DB::table('business_categories')->value('public_id'), 'language_code' => 'en'])->assertCreated()->json('data.public_id');
        $this->business = DB::table('businesses')->where('public_id', $public)->value('id');
        $this->base = '/api/v1/businesses/'.$public;
        $id = $this->postJson($this->base.'/leads', ['first_name' => 'Customer', 'mobile' => '9876543210', 'requirement' => 'Product enquiry'])->assertCreated()->json('data.id');
        $this->lead = Lead::where('public_id', $id)->firstOrFail();
    }

    private function user(): User
    {
        return User::create(['public_id' => (string) Str::ulid(), 'name' => 'Employee', 'email' => Str::random(12).'@example.test', 'platform_role' => 'user', 'status' => 'active']);
    }

    private function employee(string $role = 'sales_employee', ?int $branch = null): User
    {
        $u = $this->user();
        $m = DB::table('business_user')->insertGetId(['business_id' => $this->business, 'user_id' => $u->id, 'role_id' => DB::table('roles')->where('code', $role)->value('id'), 'employment_status' => 'active', 'is_primary' => true]);
        if ($branch) {
            DB::table('branch_user')->insert(['business_user_id' => $m, 'user_id' => $u->id, 'branch_id' => $branch, 'is_primary' => true, 'assigned_at' => now()]);
        }

        return $u;
    }

    private function url(): string
    {
        return $this->base.'/leads/'.$this->lead->public_id.'/followups';
    }

    private function fields(array $extra = []): array
    {
        return array_merge(['followup_type' => 'call', 'scheduled_at' => '2026-09-13T11:00:00+05:30', 'notes' => 'Confirm quantity'], $extra);
    }

    public function test_create_defaults_owner_preserves_multiple_next_action_and_is_internal_only(): void
    {
        $e = $this->employee();
        $this->lead->update(['assigned_to' => $e->id]);
        Sanctum::actingAs($e);
        $this->getJson($this->url())->assertOk()->assertJsonPath('data.default_assigned_to', $e->id);
        $id = $this->postJson($this->url(), $this->fields(['request_key' => 'one', 'auto_reply_enabled' => true]))->assertCreated()->assertJsonPath('data.assigned_to', $e->id)->json('data.id');
        $this->postJson($this->url(), $this->fields(['request_key' => 'one']))->assertCreated()->assertJsonPath('data.id', $id);
        $this->postJson($this->url(), $this->fields(['scheduled_at' => '2026-09-14T11:00:00+05:30', 'followup_type' => 'meeting']))->assertCreated();
        $this->assertDatabaseCount('lead_followups', 2);
        $f = DB::table('lead_followups')->find($id);
        $this->assertFalse((bool) $f->auto_reply_enabled);
        $this->assertSame('2026-09-13 10:45:00', Carbon::parse($f->reminder_at)->timezone('Asia/Kolkata')->format('Y-m-d H:i:s'));
        $this->getJson($this->base.'/leads/'.$this->lead->public_id)->assertOk()->assertJsonPath('data.next_followup.action', 'call');
        $this->getJson($this->base.'/followups')->assertOk()->assertJsonPath('data.counts.today', 1)->assertJsonPath('data.counts.upcoming', 1);
        Http::assertNothingSent();
    }

    public function test_reschedule_keeps_old_record_and_completion_recalculates_next(): void
    {
        $id = $this->postJson($this->url(), $this->fields())->assertCreated()->json('data.id');
        $this->putJson($this->base.'/followups/'.$id, ['action' => 'done'])->assertUnprocessable();
        $new = $this->putJson($this->base.'/followups/'.$id, ['action' => 'reschedule', 'scheduled_at' => '2026-09-14T12:00:00+05:30', 'result_note' => 'Customer requested tomorrow'])->assertOk()->json('data.id');
        $this->assertDatabaseHas('lead_followups', ['id' => $id, 'status' => 'rescheduled', 'notes' => 'Confirm quantity', 'result_note' => 'Customer requested tomorrow']);
        $this->assertDatabaseHas('lead_followups', ['id' => $new, 'rescheduled_from_id' => $id, 'status' => 'pending']);
        $this->putJson($this->base.'/followups/'.$id, ['action' => 'reschedule', 'scheduled_at' => '2026-09-14T12:00:00+05:30', 'result_note' => 'Customer requested tomorrow'])->assertOk()->assertJsonPath('data.id', $new);
        $this->assertDatabaseCount('lead_followups', 2);
        $this->putJson($this->base.'/followups/'.$new, ['action' => 'done', 'result_note' => 'Interested; send quotation'])->assertOk();
        $this->putJson($this->base.'/followups/'.$new, ['action' => 'done', 'result_note' => 'Interested; send quotation'])->assertOk();
        $this->assertNull(DB::table('leads')->where('id', $this->lead->id)->value('next_followup_at'));
        $this->getJson($this->url().'?tab=history')->assertOk()->assertJsonCount(2, 'data.items.data');
        $this->putJson($this->base.'/followups/'.$new, ['action' => 'reschedule', 'result_note' => 'No'])->assertConflict();
    }

    public function test_employee_delegation_exposes_only_assigned_task_not_other_lead_data(): void
    {
        $a = $this->employee();
        $b = $this->employee();
        $other = $this->employee();
        $this->lead->update(['assigned_to' => $a->id]);
        Sanctum::actingAs($a);
        $id = $this->postJson($this->url(), $this->fields(['assigned_to' => $b->id]))->assertCreated()->json('data.id');
        Sanctum::actingAs($b);
        $this->getJson($this->base.'/followups')->assertOk()->assertJsonCount(1, 'data.items.data');
        $this->getJson($this->base.'/leads/'.$this->lead->public_id)->assertNotFound();
        $this->putJson($this->base.'/followups/'.$id, ['action' => 'done', 'result_note' => 'Called'])->assertOk();
        Sanctum::actingAs($other);
        $this->getJson($this->base.'/followups?tab=all')->assertOk()->assertJsonCount(0, 'data.items.data');
        $this->putJson($this->base.'/followups/'.$id, ['action' => 'done', 'result_note' => 'Fake'])->assertNotFound();
        $this->postJson($this->url(), $this->fields())->assertNotFound();
    }

    public function test_validation_permissions_and_cross_tenant_assignment(): void
    {
        $this->postJson($this->url(), $this->fields(['assigned_to' => $this->user()->id]))->assertUnprocessable();
        $this->postJson($this->url(), $this->fields(['scheduled_at' => '2026-09-12 12:00']))->assertUnprocessable();
        $this->postJson($this->url(), $this->fields(['followup_type' => 'email']))->assertUnprocessable();
        $this->postJson($this->url(), $this->fields(['reminder_minutes' => 0]))->assertUnprocessable();
        $e = $this->employee();
        $this->lead->update(['assigned_to' => $e->id]);
        Sanctum::actingAs($e);
        DB::table('user_permission_overrides')->insert(['business_id' => $this->business, 'user_id' => $e->id, 'permission_id' => DB::table('permissions')->where('code', 'leads.followups')->value('id'), 'effect' => 'deny', 'created_by' => $this->owner->id]);
        $this->getJson($this->base.'/followups')->assertOk();
        $this->postJson($this->url(), $this->fields())->assertForbidden();
        $this->assertDatabaseCount('lead_followups', 0);
    }

    public function test_reminders_once_before_time_and_overdue_counts_change_without_editing_history(): void
    {
        $e = $this->employee();
        $this->lead->update(['assigned_to' => $e->id]);
        $id = $this->postJson($this->url(), $this->fields())->assertCreated()->json('data.id');
        $this->artisan('leads:send-followup-reminders')->assertSuccessful();
        Notification::assertNothingSent();
        $this->travelTo(Carbon::parse('2026-09-13 10:45', 'Asia/Kolkata'));
        $this->artisan('leads:send-followup-reminders')->assertSuccessful();
        $this->artisan('leads:send-followup-reminders')->assertSuccessful();
        Notification::assertSentToTimes($e, InternalFollowupReminder::class, 1);
        $this->assertSame(1, DB::table('notifications')->where('type', 'lead_followup_reminder')->count());
        $this->assertNotNull(DB::table('lead_followups')->find($id)->reminder_sent_at);
        $this->travelTo(Carbon::parse('2026-09-13 11:01', 'Asia/Kolkata'));
        $this->getJson($this->base.'/followups?tab=overdue')->assertOk()->assertJsonPath('data.counts.today', 0)->assertJsonPath('data.counts.overdue', 1)->assertJsonPath('data.items.data.0.display_status', 'overdue');
        Http::assertNothingSent();
    }

    public function test_web_has_same_creation_completion_history_and_no_auto_message_controls(): void
    {
        $this->actingAs($this->owner)->withSession(['active_business_id' => $this->business]);
        $url = '/admin/leads/follow-up-calendar?lead='.$this->lead->public_id;
        $this->get($url)->assertOk()->assertSee('Schedule Follow-up')->assertSee('Responsible employee')->assertDontSee('Send WhatsApp message automatically');
        $this->post('/admin/leads/lead-details/'.$this->lead->public_id.'/followups', $this->fields())->assertRedirect();
        $id = DB::table('lead_followups')->value('id');
        $this->post('/admin/leads/followups/'.$id, ['action' => 'done', 'result_note' => 'Met customer'])->assertRedirect();
        $this->get($url.'&tab=history')->assertOk()->assertSee('Met customer');
        $this->get('/admin/leads/lead-details/'.$this->lead->public_id)->assertOk()->assertSee('Schedule Follow-up / History')->assertDontSee('followupAutoReply');
    }

    public function test_manager_branch_scope_inactive_assignee_and_pagination(): void
    {
        $branches = [];
        foreach (['Pune', 'Mumbai'] as $name) {
            $branches[] = DB::table('branches')->insertGetId(['public_id' => (string) Str::ulid(), 'business_id' => $this->business, 'name' => $name, 'code' => $name, 'timezone' => 'Asia/Kolkata', 'status' => 'active', 'created_by' => $this->owner->id]);
        }
        $manager = $this->employee('branch_manager', $branches[0]);
        $employee = $this->employee('sales_employee', $branches[0]);
        $wrong = $this->employee('sales_employee', $branches[1]);
        $this->lead->update(['branch_id' => $branches[0], 'assigned_to' => $employee->id]);
        $this->postJson($this->url(), $this->fields(['assigned_to' => $wrong->id]))->assertUnprocessable();
        $id = $this->postJson($this->url(), $this->fields())->assertCreated()->json('data.id');
        $row = (array) DB::table('lead_followups')->find($id);
        unset($row['id']);
        for ($i = 0; $i < 20; $i++) {
            DB::table('lead_followups')->insert($row);
        }
        Sanctum::actingAs($manager);
        $this->getJson($this->base.'/followups')->assertOk()->assertJsonCount(20, 'data.items.data')->assertJsonPath('data.items.total', 21);
        $this->getJson($this->base.'/followups?page=2')->assertOk()->assertJsonCount(1, 'data.items.data');
        $this->lead->update(['branch_id' => $branches[1]]);
        $this->getJson($this->base.'/followups')->assertOk()->assertJsonCount(0, 'data.items.data')->assertJsonPath('data.counts.today', 0);
        $this->putJson($this->base.'/followups/'.$id, ['action' => 'done', 'result_note' => 'No access'])->assertNotFound();
        Sanctum::actingAs($this->owner);
        $this->lead->update(['branch_id' => $branches[0]]);
        DB::table('business_user')->where('user_id', $employee->id)->update(['employment_status' => 'inactive']);
        $this->postJson($this->url(), $this->fields())->assertUnprocessable();
        $this->travelTo(Carbon::parse('2026-09-13 10:50', 'Asia/Kolkata'));
        $this->artisan('leads:send-followup-reminders')->assertSuccessful();
        Notification::assertNothingSent();
    }

    public function test_completed_and_rescheduled_old_record_never_send_stale_reminders(): void
    {
        $id = $this->postJson($this->url(), $this->fields())->assertCreated()->json('data.id');
        $new = $this->putJson($this->base.'/followups/'.$id, ['action' => 'reschedule', 'scheduled_at' => '2026-09-14T12:00:00+05:30', 'result_note' => 'Tomorrow'])->assertOk()->json('data.id');
        $this->travelTo(Carbon::parse('2026-09-13 10:50', 'Asia/Kolkata'));
        $this->artisan('leads:send-followup-reminders')->assertSuccessful();
        Notification::assertNothingSent();
        $this->putJson($this->base.'/followups/'.$new,['action' => 'done', 'result_note' => 'Done early'])->assertOk();
        $this->travelTo(Carbon::parse('2026-09-14 12:00','Asia/Kolkata'));
        $this->artisan('leads:send-followup-reminders')->assertSuccessful();
        Notification::assertNothingSent();
    }
}
