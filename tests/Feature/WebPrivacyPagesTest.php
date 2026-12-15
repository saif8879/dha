<?php

namespace Tests\Feature;

use App\Jobs\BuildDataExport;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Account deletion and data export on the website (business panel) and the read-only
 * privacy pages of the super admin panel.
 */
class WebPrivacyPagesTest extends TestCase
{
    use RefreshDatabase;

    private const OTP = '246810';

    private const DELETION = '/admin/integrations-system/account-deletion-request';

    private const EXPORTS = '/admin/integrations-system/data-exports';

    private const PRIVACY = '/admin/integrations-system/privacy-data-controls';

    private const SUPER_ADMIN_PAGES = [
        '/super-admin/operations-support/account-deletion-queue',
        '/super-admin/operations-support/data-export-monitor',
    ];

    private string $workPath;

    public function test_super_admin_master_catalogues_render_persisted_data(): void
    {
        $admin = $this->makeUser(['platform_role' => 'super_admin']);
        DB::table('languages')->insert([
            'code' => 'x-test',
            'name' => 'A Test Language',
            'native_name' => 'Test',
        ]);
        $this->actingAs($admin)->get('/super-admin/masters/languages')->assertOk()->assertSee('A Test Language');
        foreach (['countries', 'states', 'cities', 'business-categories', 'customer-sources', 'dhanode-tools',
            'acquisition-sources', 'company-roles', 'lead-sources', 'lead-lost-reasons'] as $catalogue) {
            $this->get('/super-admin/masters/'.$catalogue)->assertOk();
        }
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
        $this->workPath = storage_path('framework/testing/privacy-exports-'.Str::lower((string) Str::ulid()));
        config()->set('privacy.export_work_path', $this->workPath);
        // Fixed test code: the OTP service only allows this in local/testing.
        config()->set('auth_otp.temporary_enabled', true);
        config()->set('auth_otp.temporary_code', self::OTP);
        config()->set('auth_otp.delivery_mode', 'log');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->workPath);
        parent::tearDown();
    }

    // ---- Who may open the business panel pages ---------------------------------------------

    public function test_guests_are_sent_to_login_on_every_privacy_page_and_action(): void
    {
        foreach ([self::DELETION, self::EXPORTS, self::PRIVACY, self::EXPORTS.'/'.Str::ulid().'/download'] as $page) {
            $this->get($page)->assertRedirect('/login');
        }
        foreach ([self::DELETION.'/send-otp', self::DELETION, self::DELETION.'/'.Str::ulid().'/cancel', self::EXPORTS] as $action) {
            $this->post($action, ['channel' => 'email'])->assertRedirect('/login');
        }
        $this->assertSame(0, DB::table('otp_requests')->count());
        $this->assertSame(0, DB::table('data_exports')->count());
    }

    public function test_any_member_can_open_their_own_privacy_pages_without_a_settings_permission(): void
    {
        [$owner, $staff] = $this->tenant();

        // The staff role cannot open the settings module ...
        $this->actingAs($staff)->get('/admin/integrations-system/integration-connections')->assertForbidden();
        // ... but the pages about a person's own account are open to every member.
        $this->actingAs($staff)->get(self::PRIVACY)->assertOk()
            ->assertSee(self::EXPORTS)->assertSee(self::DELETION);
        $this->actingAs($staff)->get(self::DELETION)->assertOk()
            ->assertSee('Send OTP')->assertSee('30-day grace period')
            ->assertDontSee('Your whole business will be deleted too');
        $this->actingAs($staff)->get(self::EXPORTS)->assertOk()
            ->assertSee('Request export')->assertDontSee('Include business security log');

        $this->actingAs($owner)->get(self::DELETION)->assertOk()
            ->assertSee('Your whole business will be deleted too')->assertSee('Privacy Web Co')
            ->assertSee('30 days after you confirm');
        $this->actingAs($owner)->get(self::EXPORTS)->assertOk()
            ->assertSee('Include business security log (staff IP addresses)')
            // Off by default.
            ->assertDontSee('name="include_security_log" value="1" checked', false);
    }

    public function test_user_without_a_business_can_use_personal_privacy_pages(): void
    {
        $user = $this->makeUser();
        Queue::fake();

        $this->actingAs($user)->get(self::DELETION)->assertOk();
        $this->get(self::PRIVACY)->assertOk();
        $this->get(self::EXPORTS)->assertOk();
        $this->post(self::EXPORTS, ['request_key' => (string) Str::uuid()])->assertRedirect(self::EXPORTS);
        $this->assertDatabaseHas('data_exports', ['requested_by' => $user->id]);
        $this->post('/admin/authentication/logout')->assertRedirect('/authentication/login-email-or-mobile');
        $this->assertGuest();
    }

    public function test_actions_are_protected_by_csrf_login_session_and_throttle_middleware(): void
    {
        $names = [
            'admin.integrations-system.account-deletion-request.send-otp' => 'throttle:5,1,account-deletion-otp',
            'admin.integrations-system.account-deletion-request.store' => 'throttle:10,1,account-deletion-confirm',
            'admin.integrations-system.account-deletion-request.cancel' => 'throttle:10,1,account-deletion-cancel',
            'admin.integrations-system.data-exports.store' => 'throttle:10,1,data-export-request',
            'admin.integrations-system.data-exports.download' => 'throttle:30,1,data-export-download',
        ];
        foreach ($names as $name => $throttle) {
            $middleware = Route::getRoutes()->getByName($name)->gatherMiddleware();
            foreach (['web', 'auth', 'web.session', $throttle] as $expected) {
                $this->assertContains($expected, $middleware, "$name is missing $expected");
            }
        }
        // The "web" group is what checks the CSRF token, and none of these URLs is exempt.
        $this->assertContains(PreventRequestForgery::class, app('router')->getMiddlewareGroups()['web']);
        $this->assertSame([], app(PreventRequestForgery::class)->getExcludedPaths());

        // Every form on the pages carries the token.
        [$owner] = $this->tenant();
        $this->actingAs($owner)->post(self::DELETION.'/send-otp', ['channel' => 'email']);
        foreach ([self::DELETION, self::EXPORTS] as $page) {
            $html = $this->actingAs($owner)->get($page)->assertOk()->getContent();
            $this->assertSame(substr_count($html, 'method="POST"'), substr_count($html, 'name="_token"'), "$page has a form without a CSRF token");
        }
    }

    // ---- Account deletion ---------------------------------------------------------------

    public function test_send_otp_remembers_the_channel_and_schedules_nothing(): void
    {
        [, $staff] = $this->tenant();

        $this->actingAs($staff)->post(self::DELETION.'/send-otp', ['channel' => 'sms'])->assertSessionHasErrors('channel');
        $this->actingAs($staff)->post(self::DELETION.'/send-otp', ['channel' => 'email'])
            ->assertRedirect(self::DELETION)->assertSessionHas('success')->assertSessionHas('account_deletion_otp_channel', 'email');

        $this->assertDatabaseHas('otp_requests', ['user_id' => $staff->id, 'purpose' => 'account_deletion', 'channel' => 'email']);
        $this->assertSame(0, DB::table('account_deletion_requests')->count());
        // The full address and the code are never put on the page or in the message.
        $this->assertStringNotContainsString($staff->email, (string) session('success'));
        $this->actingAs($staff)->get(self::DELETION)->assertOk()
            ->assertSee('Schedule Account Deletion')->assertDontSee(self::OTP)->assertDontSee($staff->email);

        // No mobile number on the account: that channel is refused with a message, not a crash.
        $this->actingAs($staff)->post(self::DELETION.'/send-otp', ['channel' => 'mobile'])
            ->assertRedirect(self::DELETION)->assertSessionHas('error', 'Mobile OTP is not available for this account.');
    }

    public function test_wrong_otp_wrong_phrase_or_no_otp_sent_does_not_schedule_deletion(): void
    {
        [, $staff] = $this->tenant();
        $good = ['otp' => self::OTP, 'confirmation' => 'DELETE MY ACCOUNT'];

        // Nothing was sent yet.
        $this->actingAs($staff)->post(self::DELETION, $good)
            ->assertRedirect(self::DELETION)->assertSessionHas('error', 'Please send a confirmation code first.');

        $this->actingAs($staff)->post(self::DELETION.'/send-otp', ['channel' => 'email'])->assertSessionHas('success');
        $this->actingAs($staff)->post(self::DELETION, ['otp' => '111111', 'confirmation' => 'DELETE MY ACCOUNT'])
            ->assertRedirect(self::DELETION)->assertSessionHas('error', 'Invalid OTP.');
        $this->actingAs($staff)->post(self::DELETION, ['otp' => self::OTP, 'confirmation' => 'delete it'])
            ->assertRedirect(self::DELETION)->assertSessionHas('error', 'Please type DELETE MY ACCOUNT to confirm.');
        $this->actingAs($staff)->post(self::DELETION, ['otp' => '12', 'confirmation' => ''])
            ->assertSessionHasErrors(['otp', 'confirmation']);
        // A channel sent in the form is ignored: only the one the code went to counts.
        $this->actingAs($staff)->post(self::DELETION, ['otp' => '12345', 'confirmation' => 'DELETE MY ACCOUNT', 'channel' => 'mobile'])
            ->assertSessionHasErrors('otp');

        $this->assertSame(0, DB::table('account_deletion_requests')->count());
        $this->assertSame('active', $staff->fresh()->status);
    }

    public function test_owner_schedules_deletion_sees_the_date_and_can_cancel(): void
    {
        [$owner, , $businessId] = $this->tenant();

        $this->actingAs($owner)->post(self::DELETION.'/send-otp', ['channel' => 'email'])->assertSessionHas('success');
        $this->actingAs($owner)->post(self::DELETION, ['otp' => self::OTP, 'confirmation' => 'delete my account', 'reason' => 'Closing the shop'])
            ->assertRedirect(self::DELETION)->assertSessionHas('success')->assertSessionMissing('account_deletion_otp_channel');

        $row = DB::table('account_deletion_requests')->where('user_id', $owner->id)->first();
        $this->assertSame('scheduled', $row->status);
        $this->assertSame('account_and_businesses', $row->scope);
        $this->assertSame($businessId, (int) $row->business_id);
        $this->assertSame('Closing the shop', $row->reason);
        $days = now()->diffInDays(Carbon::parse($row->scheduled_deletion_at));
        $this->assertTrue($days > 29.9 && $days <= 30, "Expected 30 days, got $days");
        $this->assertDatabaseHas('audit_logs', ['user_id' => $owner->id, 'event' => 'account_deletion.scheduled']);

        $date = Carbon::parse($row->scheduled_deletion_at)->timezone('Asia/Kolkata')->format('d M Y, h:i A');
        $this->actingAs($owner)->get(self::DELETION)->assertOk()
            ->assertSee('Account deletion is scheduled')->assertSee($date)->assertSee('Cancel deletion')
            ->assertSee('Your whole business will be deleted too')
            ->assertDontSee('Send OTP');
        // A second OTP is not sent while one deletion is scheduled.
        $this->actingAs($owner)->post(self::DELETION.'/send-otp', ['channel' => 'email'])
            ->assertSessionHas('error', 'Account deletion is already scheduled.');
        $this->assertSame(1, DB::table('otp_requests')->where('user_id', $owner->id)->count());

        $this->actingAs($owner)->post(self::DELETION.'/'.$row->public_id.'/cancel')
            ->assertRedirect(self::DELETION)->assertSessionHas('success');
        $this->assertDatabaseHas('account_deletion_requests', ['id' => $row->id, 'status' => 'cancelled']);
        $this->assertDatabaseHas('audit_logs', ['user_id' => $owner->id, 'event' => 'account_deletion.cancelled']);
        $this->actingAs($owner)->get(self::DELETION)->assertOk()->assertSee('Send OTP')->assertDontSee('Cancel deletion');
        // Cancelling twice is refused with a message.
        $this->actingAs($owner)->post(self::DELETION.'/'.$row->public_id.'/cancel')
            ->assertSessionHas('error', 'This deletion request can no longer be cancelled.');
    }

    public function test_a_member_cannot_cancel_or_see_another_members_deletion(): void
    {
        [$owner, $staff] = $this->tenant();
        $this->actingAs($staff)->post(self::DELETION.'/send-otp', ['channel' => 'email']);
        $this->actingAs($staff)->post(self::DELETION, ['otp' => self::OTP, 'confirmation' => 'DELETE MY ACCOUNT'])->assertSessionHas('success');
        $id = DB::table('account_deletion_requests')->where('user_id', $staff->id)->value('public_id');
        $this->assertSame('account', DB::table('account_deletion_requests')->where('public_id', $id)->value('scope'));

        $this->flushSession();
        $this->actingAs($owner)->post(self::DELETION."/$id/cancel")
            ->assertRedirect(self::DELETION)->assertSessionHas('error', 'Deletion request not found.');
        $this->assertDatabaseHas('account_deletion_requests', ['public_id' => $id, 'status' => 'scheduled']);
        $this->actingAs($owner)->get(self::DELETION)->assertOk()->assertDontSee($id)->assertDontSee('Cancel deletion');
    }

    public function test_super_admin_cannot_delete_their_own_account_from_the_business_panel(): void
    {
        $admin = $this->makeUser(['platform_role' => 'super_admin']);
        $this->makeBusiness($admin, 'Admin Owned Co');

        $this->actingAs($admin)->get(self::DELETION)->assertOk()
            ->assertSee('Super admin accounts cannot be self-deleted')->assertDontSee('Send OTP');
        $this->actingAs($admin)->post(self::DELETION.'/send-otp', ['channel' => 'email'])
            ->assertRedirect(self::DELETION)->assertSessionHas('error', 'Super admin accounts cannot be self-deleted.');
        $this->assertSame(0, DB::table('otp_requests')->count());
    }

    public function test_otp_sending_is_throttled(): void
    {
        [, $staff] = $this->tenant();

        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($staff)->post(self::DELETION.'/send-otp', ['channel' => 'email'])->assertRedirect(self::DELETION);
        }
        $this->actingAs($staff)->post(self::DELETION.'/send-otp', ['channel' => 'email'])->assertStatus(429);
        // The OTP service's own "wait before asking again" rule held as well: one code only.
        $this->assertSame(1, DB::table('otp_requests')->where('user_id', $staff->id)->count());
    }

    // ---- Data export ----------------------------------------------------------------------

    public function test_request_export_lists_it_and_reports_the_limits(): void
    {
        Queue::fake();
        [, $staff] = $this->tenant();

        $this->actingAs($staff)->post(self::EXPORTS, [])->assertSessionHasErrors('request_key');
        $key = (string) Str::uuid();
        $this->actingAs($staff)->post(self::EXPORTS, ['request_key' => $key])
            ->assertRedirect(self::EXPORTS)->assertSessionHas('success');
        // The same form sent twice (double click, back button) is one export and not an error.
        $this->actingAs($staff)->post(self::EXPORTS, ['request_key' => $key])->assertSessionHas('success');
        $this->assertSame(1, DB::table('data_exports')->where('requested_by', $staff->id)->count());
        Queue::assertPushed(BuildDataExport::class, 1);
        $this->assertDatabaseHas('audit_logs', ['user_id' => $staff->id, 'event' => 'data_export.requested']);

        $this->actingAs($staff)->get(self::EXPORTS)->assertOk()
            ->assertSee('QUEUED')->assertSee('Personal data')->assertSee('An export is already being prepared')
            ->assertDontSee('/download');

        // One at a time.
        $this->actingAs($staff)->post(self::EXPORTS, ['request_key' => (string) Str::uuid()])
            ->assertRedirect(self::EXPORTS)
            ->assertSessionHas('error', 'An export is already being prepared. You can request another one when it is finished.');
        $this->assertSame(1, DB::table('data_exports')->count());

        // Daily cap: three in 24 hours.
        DB::table('data_exports')->update(['status' => 'failed', 'failure_reason' => 'The export could not be created. Please request it again.']);
        $this->actingAs($staff)->post(self::EXPORTS, ['request_key' => (string) Str::uuid()])->assertSessionHas('success');
        DB::table('data_exports')->update(['status' => 'failed']);
        $this->actingAs($staff)->post(self::EXPORTS, ['request_key' => (string) Str::uuid()])->assertSessionHas('success');
        DB::table('data_exports')->update(['status' => 'failed']);
        $this->actingAs($staff)->post(self::EXPORTS, ['request_key' => (string) Str::uuid()])
            ->assertRedirect(self::EXPORTS)
            ->assertSessionHas('error', 'You can request up to 3 data exports in 24 hours. Please try again later.');
        $this->assertSame(3, DB::table('data_exports')->count());
        $this->actingAs($staff)->get(self::EXPORTS)->assertOk()->assertSee('FAILED')->assertSee('The export could not be created. Please request it again.');
    }

    public function test_security_log_toggle_only_works_for_the_business_owner(): void
    {
        Queue::fake();
        [$owner, $staff] = $this->tenant();

        $this->actingAs($staff)->post(self::EXPORTS, ['request_key' => (string) Str::uuid(), 'include_security_log' => '1'])->assertSessionHas('success');
        $this->assertFalse($this->filters($staff)['include_security_log']);
        $this->assertSame('personal', DB::table('data_exports')->where('requested_by', $staff->id)->value('scope'));

        // Owner: off unless asked ...
        $this->actingAs($owner)->post(self::EXPORTS, ['request_key' => (string) Str::uuid(), 'include_security_log' => '0'])->assertSessionHas('success');
        $this->assertFalse($this->filters($owner)['include_security_log']);
        DB::table('data_exports')->where('requested_by', $owner->id)->update(['status' => 'failed']);
        // ... and on when the switch is on.
        $this->actingAs($owner)->post(self::EXPORTS, ['request_key' => (string) Str::uuid(), 'include_security_log' => '1'])->assertSessionHas('success');
        $this->assertTrue($this->filters($owner)['include_security_log']);
        $this->assertSame('personal_and_business', DB::table('data_exports')->where('requested_by', $owner->id)->latest('id')->value('scope'));
        $this->actingAs($owner)->get(self::EXPORTS)->assertOk()->assertSee('with security log')->assertSee('Personal and business data');

        $this->actingAs($owner)->post(self::EXPORTS, ['request_key' => (string) Str::uuid(), 'include_security_log' => 'maybe'])
            ->assertSessionHasErrors('include_security_log');
    }

    public function test_download_only_works_for_the_person_who_requested_the_export(): void
    {
        [$owner, $staff] = $this->tenant();

        // The queue runs at once in tests: the ZIP is really built on the (fake) private disk.
        $this->actingAs($staff)->post(self::EXPORTS, ['request_key' => (string) Str::uuid()])->assertSessionHas('success');
        $export = DB::table('data_exports')->where('requested_by', $staff->id)->first();
        $this->assertSame('ready', $export->status);
        $download = self::EXPORTS.'/'.$export->public_id.'/download';

        $page = $this->actingAs($staff)->get(self::EXPORTS)->assertOk()->assertSee('READY')->assertSee($download);
        // Neither the file's place on the server nor a public signed link is on the page.
        $page->assertDontSee($export->file_path)->assertDontSee('privacy-exports')->assertDontSee('signature=');

        $response = $this->actingAs($staff)->get($download)->assertOk();
        $this->assertStringContainsString('attachment', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('dhanode-data-export-', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertStringStartsWith('PK', $response->streamedContent());
        $this->assertDatabaseHas('audit_logs', ['user_id' => $staff->id, 'event' => 'data_export.downloaded', 'auditable_id' => $export->public_id]);

        // The business owner, another member and a guest all get nothing.
        $this->actingAs($owner)->get($download)->assertNotFound();
        $this->actingAs($owner)->get(self::EXPORTS)->assertOk()->assertDontSee($export->public_id)->assertSee('You have not requested a data export yet.');
        auth()->logout();
        $this->flushSession();
        $this->get($download)->assertRedirect('/login');
        $this->assertSame(1, DB::table('audit_logs')->where('event', 'data_export.downloaded')->count());

        // After its 7 days the export is shown as expired and the download is refused.
        DB::table('data_exports')->where('id', $export->id)->update(['expires_at' => now()->subMinute()]);
        $this->actingAs($staff)->get($download)->assertRedirect(self::EXPORTS)->assertSessionHas('error');
        $this->actingAs($staff)->get(self::EXPORTS)->assertOk()->assertSee('EXPIRED')->assertDontSee($download);
        $this->actingAs($staff)->get(self::EXPORTS.'/'.Str::ulid().'/download')->assertNotFound();
    }

    // ---- Super admin panel ----------------------------------------------------------------

    public function test_super_admin_pages_load_for_a_super_admin_and_show_only_safe_fields(): void
    {
        [$owner, $staff, $businessId] = $this->tenant();
        $admin = $this->makeUser(['platform_role' => 'super_admin', 'name' => 'Platform Admin']);
        $erased = $this->makeUser(['name' => 'Deleted user', 'email' => null, 'status' => 'deleted']);
        $now = now();

        DB::table('account_deletion_requests')->insert([
            ['public_id' => '01DELETIONOWNER00000000000', 'user_id' => $owner->id, 'business_id' => $businessId, 'scope' => 'account_and_businesses', 'reason' => 'PRIVATE-REASON-TEXT', 'status' => 'scheduled', 'requested_at' => $now, 'scheduled_deletion_at' => $now->copy()->addDays(30), 'completed_at' => null, 'failure_reason' => null, 'created_at' => $now, 'updated_at' => $now],
            ['public_id' => '01DELETIONSTAFF00000000000', 'user_id' => $staff->id, 'business_id' => null, 'scope' => 'account', 'reason' => null, 'status' => 'failed', 'requested_at' => $now->copy()->subDays(31), 'scheduled_deletion_at' => $now->copy()->subDay(), 'completed_at' => null, 'failure_reason' => 'Erasing stopped with an error (QueryException). It is safe to run again.', 'created_at' => $now, 'updated_at' => $now],
            ['public_id' => '01DELETIONERASED0000000000', 'user_id' => $erased->id, 'business_id' => null, 'scope' => 'account', 'reason' => null, 'status' => 'completed', 'requested_at' => $now->copy()->subDays(40), 'scheduled_deletion_at' => $now->copy()->subDays(10), 'completed_at' => $now->copy()->subDays(10), 'failure_reason' => null, 'created_at' => $now, 'updated_at' => $now],
        ]);
        DB::table('data_exports')->insert([
            ['public_id' => '01EXPORTOWNER0000000000000', 'business_id' => $businessId, 'requested_by' => $owner->id, 'export_type' => 'privacy', 'scope' => 'personal_and_business', 'filters' => json_encode(['request_key' => 'FINGERPRINT-OF-KEY', 'include_security_log' => true]), 'status' => 'ready', 'file_path' => 'privacy-exports/SECRET-FILE-NAME.zip', 'failure_reason' => null, 'expires_at' => $now->copy()->addDays(7), 'completed_at' => $now, 'created_at' => $now, 'updated_at' => $now],
            ['public_id' => '01EXPORTSTAFF0000000000000', 'business_id' => null, 'requested_by' => $staff->id, 'export_type' => 'privacy', 'scope' => 'personal', 'filters' => json_encode(['request_key' => 'FINGERPRINT-OF-KEY']), 'status' => 'ready', 'file_path' => 'privacy-exports/SECRET-FILE-NAME-2.zip', 'failure_reason' => null, 'expires_at' => $now->copy()->subDay(), 'completed_at' => $now->copy()->subDays(8), 'created_at' => $now, 'updated_at' => $now],
        ]);
        DB::table('otp_requests')->insert(['public_id' => (string) Str::ulid(), 'user_id' => $owner->id, 'channel' => 'email', 'destination' => $owner->email, 'purpose' => 'account_deletion', 'otp_hash' => 'OTP-HASH-VALUE', 'attempts' => 0, 'max_attempts' => 5, 'expires_at' => $now->copy()->addMinutes(5), 'created_at' => $now, 'updated_at' => $now]);

        $queue = $this->actingAs($admin)->get(self::SUPER_ADMIN_PAGES[0])->assertOk()
            ->assertSee('Account Deletion Queue')
            ->assertSeeInOrder(['01DELETIONERASED0000000000', '01DELETIONSTAFF00000000000', '01DELETIONOWNER00000000000'])
            ->assertSee($owner->email)->assertSee('Account and businesses')->assertSee('Privacy Web Co')
            ->assertSee('SCHEDULED')->assertSee('FAILED')->assertSee('COMPLETED')
            ->assertSee('Erasing stopped with an error (QueryException). It is safe to run again.')
            ->assertSee('Deleted user');
        $monitor = $this->actingAs($admin)->get(self::SUPER_ADMIN_PAGES[1])->assertOk()
            ->assertSee('Data Export Monitor')
            ->assertSee('01EXPORTOWNER0000000000000')->assertSee('01EXPORTSTAFF0000000000000')
            ->assertSee($staff->email)->assertSee('with security log')->assertSee('READY')->assertSee('EXPIRED');
        $businessExports = $this->actingAs($admin)->get("/super-admin/business-management/business-data-export/$businessId")->assertOk()
            ->assertSee('Privacy Web Co')->assertSee('01EXPORTOWNER0000000000000')->assertDontSee('01EXPORTSTAFF0000000000000');
        $businessDeletions = $this->actingAs($admin)->get("/super-admin/business-management/business-deletion-anonymization/$businessId")->assertOk()
            ->assertSee('Privacy Web Co')->assertSee('01DELETIONOWNER00000000000')->assertDontSee('01DELETIONSTAFF00000000000');

        // No file path, no key fingerprint, no OTP, no free-text reason, and nothing to click that acts.
        foreach ([$queue, $monitor, $businessExports, $businessDeletions] as $page) {
            $page->assertDontSee('SECRET-FILE-NAME')->assertDontSee('privacy-exports')->assertDontSee('FINGERPRINT-OF-KEY')
                ->assertDontSee('OTP-HASH-VALUE')->assertDontSee('PRIVATE-REASON-TEXT')
                ->assertDontSee('/download')->assertDontSee('signature=');
            // The only form on these pages is the layout's sign-out button.
            $this->assertSame(1, substr_count($page->getContent(), '<form'));
        }

        // The business can also be opened by its public id; an unknown one is "not found", not a crash.
        $publicId = DB::table('businesses')->where('id', $businessId)->value('public_id');
        $this->actingAs($admin)->get("/super-admin/business-management/business-data-export/$publicId")->assertOk()->assertSee('01EXPORTOWNER0000000000000');
        $this->actingAs($admin)->get('/super-admin/business-management/business-data-export/999999')->assertNotFound();
        $this->actingAs($admin)->get('/super-admin/business-management/business-deletion-anonymization/999999')->assertNotFound();

        // A super admin cannot download a user's export, cancel or start a deletion for them.
        $this->actingAs($admin)->get(self::EXPORTS.'/01EXPORTOWNER0000000000000/download')->assertNotFound();
        foreach ([...self::SUPER_ADMIN_PAGES, "/super-admin/business-management/business-data-export/$businessId", "/super-admin/business-management/business-deletion-anonymization/$businessId"] as $page) {
            $this->actingAs($admin)->post($page)->assertStatus(405);
        }
        $this->assertDatabaseHas('account_deletion_requests', ['public_id' => '01DELETIONSTAFF00000000000', 'status' => 'failed']);
        $this->assertSame(0, DB::table('audit_logs')->where('event', 'data_export.downloaded')->count());
    }

    public function test_super_admin_pages_refuse_guests_and_ordinary_users(): void
    {
        [$owner, , $businessId] = $this->tenant();
        $pages = [
            ...self::SUPER_ADMIN_PAGES,
            "/super-admin/business-management/business-data-export/$businessId",
            "/super-admin/business-management/business-deletion-anonymization/$businessId",
        ];

        foreach ($pages as $page) {
            $this->get($page)->assertRedirect('/admin/ganpatibappa.morya2027');
        }
        // Not even the owner of the business itself.
        foreach ($pages as $page) {
            $this->actingAs($owner)->get($page)->assertForbidden();
        }
        // A suspended super admin is refused too.
        $suspended = $this->makeUser(['platform_role' => 'super_admin', 'status' => 'suspended']);
        foreach ($pages as $page) {
            $this->actingAs($suspended)->get($page)->assertForbidden();
        }
        foreach ($pages as $page) {
            $this->assertContains('super-admin', Route::getRoutes()->match(request()->create($page))->gatherMiddleware());
        }
    }

    public function test_super_admin_lists_are_paginated(): void
    {
        $admin = $this->makeUser(['platform_role' => 'super_admin']);
        $user = $this->makeUser();
        $now = now();
        for ($i = 1; $i <= 27; $i++) {
            DB::table('account_deletion_requests')->insert(['public_id' => sprintf('01PAGEDREQUEST%012d', $i), 'user_id' => $user->id, 'scope' => 'account', 'status' => 'cancelled', 'requested_at' => $now, 'scheduled_deletion_at' => $now, 'cancelled_at' => $now, 'created_at' => $now, 'updated_at' => $now]);
        }

        $this->actingAs($admin)->get(self::SUPER_ADMIN_PAGES[0])->assertOk()
            ->assertSee(sprintf('01PAGEDREQUEST%012d', 27))->assertSee(sprintf('01PAGEDREQUEST%012d', 3))
            ->assertDontSee(sprintf('01PAGEDREQUEST%012d', 2));
        $this->actingAs($admin)->get(self::SUPER_ADMIN_PAGES[0].'?page=2')->assertOk()
            ->assertSee(sprintf('01PAGEDREQUEST%012d', 2))->assertSee(sprintf('01PAGEDREQUEST%012d', 1))
            ->assertDontSee(sprintf('01PAGEDREQUEST%012d', 3));
    }

    // ---- Fixtures ---------------------------------------------------------------------------

    /** @return array{0: User, 1: User, 2: int} owner, staff member without settings rights, business id */
    private function tenant(): array
    {
        $owner = $this->makeUser(['name' => 'Olivia Owner']);
        $staff = $this->makeUser(['name' => 'Sam Staff']);
        $businessId = $this->makeBusiness($owner, 'Privacy Web Co', $staff);

        return [$owner, $staff, $businessId];
    }

    private function makeUser(array $extra = []): User
    {
        return User::create(array_merge([
            'public_id' => (string) Str::ulid(), 'name' => 'Privacy User',
            'email' => Str::lower((string) Str::ulid()).'@example.test', 'mobile_country_code' => '+91', 'mobile' => null,
            'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active', 'onboarding_completed_at' => now(),
        ], $extra));
    }

    private function makeBusiness(User $owner, string $name, ?User $staff = null): int
    {
        $now = now();
        $id = (int) DB::table('businesses')->insertGetId([
            'public_id' => (string) Str::ulid(), 'owner_user_id' => $owner->id,
            'category_id' => DB::table('business_categories')->value('id'), 'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(6)), 'default_language_id' => DB::table('languages')->value('id'),
            'timezone' => 'Asia/Kolkata', 'currency_code' => 'INR', 'date_format' => 'd-m-Y', 'status' => 'active',
            'created_by' => $owner->id, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $member = fn (User $user, string $role): array => [
            'business_id' => $id, 'user_id' => $user->id, 'role_id' => DB::table('roles')->where('code', $role)->value('id'),
            'employment_status' => 'active', 'joined_at' => $now, 'is_primary' => true, 'created_at' => $now, 'updated_at' => $now,
        ];
        DB::table('business_user')->insert($member($owner, 'business_owner'));
        if ($staff) {
            DB::table('business_user')->insert($member($staff, 'sales_employee'));
        }

        return $id;
    }

    private function filters(User $user): array
    {
        return json_decode((string) DB::table('data_exports')->where('requested_by', $user->id)->latest('id')->value('filters'), true);
    }
}
