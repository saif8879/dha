<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Privacy\AccountErasureService;
use App\Services\Privacy\ErasureCleanupRunner;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Part 2 of account deletion: the daily job that really erases an account once its
 * 30-day grace period is over.
 */
class AccountErasureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        config()->set('auth_otp.delivery_mode', 'log');
        Storage::fake('public');
        Storage::fake('local');
        // No test may reach a real provider.
        Http::preventStrayRequests();
        Http::fake(['oauth2.googleapis.com/*' => Http::response([], 200)]);
    }

    public function test_requests_that_are_not_due_or_were_cancelled_are_left_alone(): void
    {
        $notDue = $this->makeUser('Not Due');
        $cancelled = $this->makeUser('Cancelled');
        $this->deletionRequest($notDue, ['scheduled_deletion_at' => now()->addDays(3)]);
        $this->deletionRequest($cancelled, ['status' => 'cancelled', 'cancelled_at' => now()->subDays(40)]);

        $this->artisan('privacy:process-deletions')->assertExitCode(0);

        foreach ([$notDue, $cancelled] as $user) {
            $fresh = DB::table('users')->where('id', $user->id)->first();
            $this->assertSame('active', $fresh->status);
            $this->assertSame($user->email, $fresh->email);
            $this->assertNull($fresh->deleted_at);
        }
        $this->assertSame(['cancelled', 'scheduled'], DB::table('account_deletion_requests')->orderBy('status')->pluck('status')->all());
        $this->assertSame(0, DB::table('audit_logs')->where('event', 'like', 'account_deletion.%')->count());
    }

    public function test_a_due_user_is_scrubbed_locked_out_and_can_register_again(): void
    {
        $user = $this->makeUser('Riya Sharma', ['mobile' => '9876500011', 'avatar_path' => 'avatars/riya.jpg', 'last_login_ip' => '203.0.113.9']);
        $email = $user->email;
        Storage::disk('public')->put('avatars/riya.jpg', 'face');
        $plainToken = $user->createToken('phone')->plainTextToken;
        $this->personalRows($user);
        $request = $this->deletionRequest($user, ['reason' => 'I am Riya and I am moving on']);

        $this->artisan('privacy:process-deletions')->assertExitCode(0);

        $row = DB::table('users')->where('id', $user->id)->first();
        $this->assertSame('Deleted user', $row->name);
        $this->assertSame('deleted', $row->status);
        $this->assertNotNull($row->deleted_at);
        foreach (['email', 'mobile', 'password', 'avatar_path', 'last_login_ip', 'last_login_at', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at', 'email_verified_at'] as $column) {
            $this->assertNull($row->{$column}, "users.$column must be empty");
        }
        Storage::disk('public')->assertMissing('avatars/riya.jpg');

        // Nothing that could let the person back in, and no purely personal rows, are left.
        $this->assertSame(0, DB::table('personal_access_tokens')->where('tokenable_id', $user->id)->count());
        foreach (['api_refresh_tokens', 'user_sessions', 'user_devices', 'otp_requests', 'registration_profiles', 'user_ui_preferences', 'notification_preferences'] as $table) {
            $this->assertSame(0, DB::table($table)->where('user_id', $user->id)->count(), "$table must be empty for the user");
        }
        $this->assertSame(0, DB::table('otp_requests')->where('destination', $email)->count());
        $this->assertSame(0, DB::table('notifications')->where('notifiable_id', (string) $user->id)->count());

        $done = DB::table('account_deletion_requests')->where('id', $request)->first();
        $this->assertSame('completed', $done->status);
        $this->assertNotNull($done->completed_at);
        $this->assertNull($done->reason);
        $this->assertNull($done->failure_reason);

        // Audit lines exist and carry no personal data.
        $audit = DB::table('audit_logs')->whereIn('event', ['account_deletion.erased', 'account_deletion.completed'])->get();
        $this->assertSame(2, $audit->count());
        foreach ($audit as $line) {
            $this->assertStringNotContainsStringIgnoringCase('riya', json_encode($line));
            $this->assertStringNotContainsString($email, json_encode($line));
            $this->assertNull($line->ip_address);
        }

        // Login is refused on the API and on the web, and the old token is dead.
        $this->postJson('/api/v1/auth/login/request-otp', ['channel' => 'email', 'email' => $email])
            ->assertStatus(404)->assertJsonPath('error.code', 'ACCOUNT_UNAVAILABLE');
        $this->postJson('/api/v1/auth/login/request-otp', ['channel' => 'mobile', 'country_code' => '+91', 'mobile' => '9876500011'])
            ->assertStatus(404);
        // The web form gives the same answer for every contact, but no code is created and no code can work.
        $codes = DB::table('otp_requests')->count();
        $this->post('/authentication/login-email-or-mobile', ['login' => $email])->assertRedirect('/admin/authentication/otp-verification');
        $this->assertSame($codes, DB::table('otp_requests')->count());
        $this->post('/admin/authentication/otp-verification', ['otp' => '123456'])->assertSessionHasErrors('otp');
        $this->assertGuest();
        $this->withToken($plainToken)->getJson('/api/v1/me/privacy')->assertUnauthorized();

        // The same email and mobile can sign up again as a brand-new account.
        $this->postJson('/api/v1/auth/register/start', [
            'name' => 'Riya Again', 'email' => $email, 'mobile_country_code' => '+91', 'mobile' => '9876500011', 'terms_accepted' => true,
        ])->assertStatus(201);
        $new = DB::table('users')->where('email', $email)->first();
        $this->assertNotNull($new);
        $this->assertNotSame($user->id, $new->id);
        $this->assertSame('pending', $new->status);
    }

    public function test_a_due_owner_loses_the_whole_business_but_tax_records_stay_without_personal_details(): void
    {
        $owner = $this->makeUser('Arjun Mehta', ['mobile' => '9811100022']);
        $staff = $this->makeUser('Staff Member');
        $other = $this->makeUser('Other Owner');
        $target = $this->makeBusiness($owner, 'Mehta Traders', $staff);
        $control = $this->makeBusiness($other, 'Untouched Co');
        $controlCounts = $this->businessCounts($control['id']);
        $request = $this->deletionRequest($owner, ['business_id' => $target['id'], 'scope' => 'account_and_businesses']);

        $this->artisan('privacy:process-deletions')->assertExitCode(0);

        // The business row stays as an empty shell that is marked deleted.
        $business = DB::table('businesses')->where('id', $target['id'])->first();
        $this->assertSame('deleted', $business->status);
        $this->assertNotNull($business->deleted_at);
        $this->assertSame('Deleted business', $business->name);
        foreach (['legal_name', 'email', 'phone', 'gst_number', 'logo_path', 'website_url', 'description'] as $column) {
            $this->assertNull($business->{$column}, "businesses.$column must be empty");
        }
        $this->assertStringStartsWith('deleted-', $business->slug);

        // Leads, customers, chats and everything else of the business are gone.
        foreach ([
            'leads', 'lead_activities', 'lead_followups', 'lead_pipelines', 'customers', 'customer_consents',
            'whatsapp_contacts', 'whatsapp_conversations', 'whatsapp_messages', 'knowledge_sources', 'ai_generations',
            'generated_assets', 'content_projects', 'social_accounts', 'integration_connections', 'youtube_connections',
            'employee_invitations', 'employee_profiles', 'branches', 'business_user', 'business_settings',
            'social_connections', 'social_posts', 'social_post_destinations', 'social_media', 'social_conversations', 'social_messages',
            'social_comments', 'social_automation_rules', 'social_settings', 'social_analytics_snapshots', 'social_audit_logs',
        ] as $table) {
            $this->assertSame(0, DB::table($table)->where('business_id', $target['id'])->count(), "$table must be empty for the deleted business");
        }
        $this->assertSame(0, DB::table('social_publish_attempts')->count() - DB::table('social_publish_attempts')->whereIn('destination_id', DB::table('social_post_destinations')->pluck('id'))->count());
        $this->assertSame(1, DB::table('social_conversation_notes')->count(), 'only the other business keeps its chat note');
        $this->assertSame(0, DB::table('social_webhook_events')->where('account_id', $target['igAccount'])->count());
        $this->assertSame(1, DB::table('social_webhook_events')->where('account_id', $control['igAccount'])->count());
        $this->assertSame(0, DB::table('lead_pipeline_stages')->where('pipeline_id', $target['pipeline'])->count());
        $this->assertSame(0, DB::table('content_prompts')->where('content_project_id', $target['project'])->count());
        $this->assertSame(0, DB::table('branch_user')->where('branch_id', $target['branch'])->count());

        // The raw webhook history of this business is gone; another business keeps its own.
        $this->assertSame(0, DB::table('whatsapp_webhook_events')->where('payload->instance', $target['instance'])->count());
        $this->assertSame(1, DB::table('whatsapp_webhook_events')->where('payload->instance', $control['instance'])->count());

        // The WhatsApp number is disconnected with no token left.
        $account = DB::table('whatsapp_accounts')->where('id', $target['whatsapp_account'])->first();
        $this->assertSame('disconnected', $account->connection_status);
        $this->assertSame('', $account->access_token_encrypted);
        $this->assertNull($account->webhook_secret_encrypted);
        $this->assertNotNull($account->deleted_at);
        $this->assertStringNotContainsString($target['instance'], json_encode($account));
        $this->assertStringNotContainsString('919999900000', json_encode($account));

        // Staff lose access to the business but keep their own account.
        $this->assertSame('active', DB::table('users')->where('id', $staff->id)->value('status'));
        $this->assertNotNull(DB::table('users')->where('id', $staff->id)->value('email'));
        $this->assertSame(0, DB::table('business_user')->where('user_id', $staff->id)->count());
        $this->assertSame(0, DB::table('notifications')->where('notifiable_id', (string) $staff->id)->count());

        // Tax records: rows and amounts stay.
        $order = DB::table('orders')->where('business_id', $target['id'])->first();
        $this->assertSame(118000, (int) $order->total_minor);
        $payment = DB::table('payments')->where('business_id', $target['id'])->first();
        $this->assertSame(118000, (int) $payment->amount_minor);
        $payload = json_decode($payment->provider_payload, true);
        $this->assertSame('500', (string) $payload['credits']);
        $this->assertSame('MOJO123', $payload['webhook']['payment_id']);
        $this->assertArrayNotHasKey('buyer_name', $payload['webhook']);
        $this->assertArrayNotHasKey('buyer', $payload['webhook']);
        $this->assertArrayNotHasKey('buyer_phone', $payload['webhook']);

        $invoice = DB::table('invoices')->where('business_id', $target['id'])->first();
        $this->assertSame(118000, (int) $invoice->total_minor);
        $this->assertNull($invoice->file_path);
        $details = json_decode($invoice->billing_details, true);
        $this->assertSame('27ABCDE1234F1Z5', $details['gst_number']);
        $this->assertSame('MOJO123', $details['payment_id']);
        foreach (['business_name', 'legal_name', 'email', 'phone', 'address', 'user_name', 'user_email', 'user_phone'] as $key) {
            $this->assertArrayNotHasKey($key, $details);
        }

        $transaction = DB::table('credit_transactions')->where('business_id', $target['id'])->first();
        $this->assertSame(500, (int) $transaction->credits);
        $this->assertSame(500, (int) $transaction->balance_after);
        $this->assertSame('[erased]', $transaction->description);
        $this->assertSame(500, (int) DB::table('credit_wallets')->where('business_id', $target['id'])->value('balance'));
        $this->assertSame('cancelled', DB::table('subscriptions')->where('business_id', $target['id'])->value('status'));

        // No kept row of the business or of the owner still shows the personal details.
        $kept = json_encode([
            DB::table('orders')->where('business_id', $target['id'])->get(),
            DB::table('payments')->where('business_id', $target['id'])->get(),
            DB::table('invoices')->where('business_id', $target['id'])->get(),
            DB::table('credit_transactions')->where('business_id', $target['id'])->get(),
            DB::table('subscriptions')->where('business_id', $target['id'])->get(),
            DB::table('audit_logs')->where('business_id', $target['id'])->get(),
            DB::table('audit_logs')->where('user_id', $owner->id)->get(),
            DB::table('users')->where('id', $owner->id)->get(),
            DB::table('businesses')->where('id', $target['id'])->get(),
            DB::table('account_deletion_requests')->where('id', $request)->get(),
        ]);
        foreach (['Arjun', 'Mehta', $owner->email, '9811100022', 'Lalit', '9000000001', 'lalit@customer.test'] as $needle) {
            $this->assertStringNotContainsStringIgnoringCase($needle, $kept, "\"$needle\" must not survive in kept records");
        }
        // The audit line itself is kept as the security record.
        $this->assertSame(1, DB::table('audit_logs')->where('business_id', $target['id'])->where('event', 'customer.updated')->count());

        $this->assertSame('completed', DB::table('account_deletion_requests')->where('id', $request)->value('status'));
        $this->assertSame('deleted', DB::table('users')->where('id', $owner->id)->value('status'));

        // Another business and its owner are not touched at all.
        $this->assertSame($controlCounts, $this->businessCounts($control['id']));
        $this->assertSame('Untouched Co', DB::table('businesses')->where('id', $control['id'])->value('name'));
        $this->assertSame('active', DB::table('users')->where('id', $other->id)->value('status'));
        $this->assertSame('connected', DB::table('whatsapp_accounts')->where('id', $control['whatsapp_account'])->value('connection_status'));
    }

    public function test_stored_files_of_the_business_are_deleted_and_shared_files_are_not(): void
    {
        $owner = $this->makeUser('File Owner');
        $other = $this->makeUser('Other Owner');
        $target = $this->makeBusiness($owner, 'File Co');
        $control = $this->makeBusiness($other, 'Untouched Co');
        Storage::disk('public')->put('creative-collections/images/shared.jpg', 'platform file');
        // A stored value that points at a shared platform file or outside storage must never be followed.
        DB::table('brand_kits')->insert(['business_id' => $target['id'], 'name' => 'Kit', 'logo_path' => 'creative-collections/images/shared.jpg', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('brand_kits')->insert(['business_id' => $target['id'], 'name' => 'Kit 2', 'logo_path' => '../../.env', 'created_at' => now(), 'updated_at' => now()]);
        $this->deletionRequest($owner);

        foreach ($target['files'] as [$disk, $path]) {
            Storage::disk($disk)->assertExists($path);
        }

        $this->artisan('privacy:process-deletions')->assertExitCode(0);

        foreach ($target['files'] as [$disk, $path]) {
            Storage::disk($disk)->assertMissing($path);
        }
        foreach ($control['files'] as [$disk, $path]) {
            Storage::disk($disk)->assertExists($path);
        }
        Storage::disk('public')->assertExists('creative-collections/images/shared.jpg');
        $this->assertSame(0, $this->pendingCleanupTasks());
        // The owner's Google token was revoked at Google.
        Http::assertSent(fn ($sent) => str_contains($sent->url(), 'oauth2.googleapis.com/revoke') && $sent['token'] === 'google-refresh-'.$target['id']);
    }

    public function test_running_the_command_again_changes_nothing(): void
    {
        $owner = $this->makeUser('Twice Owner');
        $this->makeBusiness($owner, 'Twice Co');
        $this->deletionRequest($owner);

        $this->artisan('privacy:process-deletions')->assertExitCode(0);
        $before = $this->snapshot();

        $this->travel(2)->hours();
        $this->artisan('privacy:process-deletions')->assertExitCode(0);
        $this->artisan('privacy:process-deletions --retry-failed')->assertExitCode(0);

        $this->assertSame($before, $this->snapshot());
    }

    public function test_one_failing_request_is_marked_failed_and_the_next_one_is_still_processed(): void
    {
        // Promoted to super admin during the grace period: must never be erased automatically.
        $blocked = $this->makeUser('Blocked Admin');
        $normal = $this->makeUser('Normal User');
        $first = $this->deletionRequest($blocked, ['scheduled_deletion_at' => now()->subDays(2)]);
        $second = $this->deletionRequest($normal, ['scheduled_deletion_at' => now()->subDay()]);
        DB::table('users')->where('id', $blocked->id)->update(['platform_role' => 'super_admin']);

        $this->artisan('privacy:process-deletions')->assertExitCode(1);

        $failed = DB::table('account_deletion_requests')->where('id', $first)->first();
        $this->assertSame('failed', $failed->status);
        $this->assertNotEmpty($failed->failure_reason);
        $this->assertStringNotContainsString($blocked->email, $failed->failure_reason);
        $this->assertNull($failed->completed_at);
        $this->assertSame('active', DB::table('users')->where('id', $blocked->id)->value('status'));
        $this->assertSame($blocked->email, DB::table('users')->where('id', $blocked->id)->value('email'));

        $this->assertSame('completed', DB::table('account_deletion_requests')->where('id', $second)->value('status'));
        $this->assertSame('deleted', DB::table('users')->where('id', $normal->id)->value('status'));
    }

    public function test_an_error_in_the_middle_rolls_everything_back(): void
    {
        $owner = $this->makeUser('Rollback Owner');
        $target = $this->makeBusiness($owner, 'Rollback Co');
        $request = $this->deletionRequest($owner);
        $counts = $this->businessCounts($target['id']);
        // A foreign key the erasure does not expect: a lead of ANOTHER business using this business's pipeline.
        $other = $this->makeBusiness($this->makeUser('Other Owner'), 'Other Co');
        DB::table('leads')->where('id', $other['lead'])->update(['pipeline_id' => $target['pipeline'], 'stage_id' => $target['stage']]);

        $this->artisan('privacy:process-deletions')->assertExitCode(1);

        $row = DB::table('account_deletion_requests')->where('id', $request)->first();
        $this->assertSame('failed', $row->status);
        $this->assertStringContainsString('QueryException', $row->failure_reason);
        $this->assertSame($counts, $this->businessCounts($target['id']));
        $this->assertSame('active', DB::table('users')->where('id', $owner->id)->value('status'));
        $this->assertSame('Rollback Co', DB::table('businesses')->where('id', $target['id'])->value('name'));
        $this->assertSame(0, DB::table('account_deletion_cleanup_tasks')->count());
        foreach ($target['files'] as [$disk, $path]) {
            Storage::disk($disk)->assertExists($path);
        }

        // Once the cause is fixed, the retry finishes the job.
        DB::table('leads')->where('id', $other['lead'])->update(['pipeline_id' => $other['pipeline'], 'stage_id' => $other['stage']]);
        $this->artisan('privacy:process-deletions --retry-failed')->assertExitCode(0);
        $this->assertSame('completed', DB::table('account_deletion_requests')->where('id', $request)->value('status'));
        $this->assertSame('deleted', DB::table('users')->where('id', $owner->id)->value('status'));
    }

    public function test_a_storage_problem_keeps_the_request_open_until_the_files_are_really_gone(): void
    {
        $owner = $this->makeUser('Storage Owner');
        $target = $this->makeBusiness($owner, 'Storage Co');
        $request = $this->deletionRequest($owner);

        $broken = \Mockery::mock(Filesystem::class);
        $broken->shouldReceive('delete')->andReturn(false);
        $broken->shouldReceive('exists')->andReturn(true);
        $broken->shouldReceive('deleteDirectory')->andReturn(false);
        $broken->shouldReceive('directoryExists')->andReturn(true);
        Storage::set('local', $broken);

        $this->artisan('privacy:process-deletions')->assertExitCode(1);

        $row = DB::table('account_deletion_requests')->where('id', $request)->first();
        $this->assertSame('failed', $row->status);
        $this->assertStringContainsString('cleanup', $row->failure_reason);
        $this->assertNull($row->completed_at);
        // The database part is done, the list of files still to remove is kept.
        $this->assertSame('deleted', DB::table('users')->where('id', $owner->id)->value('status'));
        $this->assertGreaterThan(0, DB::table('account_deletion_cleanup_tasks')->where('disk', 'local')->count());
        $this->assertSame(0, DB::table('account_deletion_cleanup_tasks')->where('disk', 'public')->count());

        // Storage works again: the next run removes what was left and completes the request.
        Storage::forgetDisk('local');
        Storage::fake('local');
        Storage::disk('local')->put('knowledge/'.$target['public_id'].'/doc.pdf', 'left over');
        $this->artisan('privacy:process-deletions --retry-failed')->assertExitCode(0);

        Storage::disk('local')->assertMissing('knowledge/'.$target['public_id'].'/doc.pdf');
        $this->assertSame(0, $this->pendingCleanupTasks());
        $this->assertSame('completed', DB::table('account_deletion_requests')->where('id', $request)->value('status'));
    }

    public function test_rows_written_late_for_an_erased_account_are_removed_by_the_next_runs(): void
    {
        $owner = $this->makeUser('Late Owner');
        $target = $this->makeBusiness($owner, 'Late Co');
        $request = $this->deletionRequest($owner);
        $this->artisan('privacy:process-deletions')->assertExitCode(0);
        $this->assertSame('completed', DB::table('account_deletion_requests')->where('id', $request)->value('status'));

        // A WhatsApp message and a staff click that were already on their way while the
        // account was erased finish a moment later and write new rows.
        $stamp = ['created_at' => now(), 'updated_at' => now()];
        $scoped = ['business_id' => $target['id']] + $stamp;
        DB::table('customers')->insert($scoped + ['public_id' => (string) Str::ulid(), 'first_name' => 'Late', 'mobile' => '9000000009', 'lifecycle_status' => 'active']);
        $contact = DB::table('whatsapp_contacts')->insertGetId($scoped + ['whatsapp_account_id' => $target['whatsapp_account'], 'wa_id' => '919000000009', 'profile_name' => 'Late Person', 'mobile' => '919000000009']);
        $conversation = DB::table('whatsapp_conversations')->insertGetId($scoped + ['public_id' => (string) Str::ulid(), 'whatsapp_account_id' => $target['whatsapp_account'], 'whatsapp_contact_id' => $contact, 'status' => 'open', 'handling_mode' => 'human']);
        DB::table('whatsapp_messages')->insert($scoped + ['public_id' => (string) Str::ulid(), 'conversation_id' => $conversation, 'whatsapp_account_id' => $target['whatsapp_account'], 'direction' => 'inbound', 'sender_type' => 'customer', 'message_type' => 'text', 'text_body' => 'late message', 'status' => 'received']);
        DB::table('whatsapp_webhook_events')->insert($stamp + ['provider' => 'evolution', 'event_id' => 'late-event', 'event_type' => 'messages.upsert', 'signature_valid' => true, 'payload' => json_encode(['event' => 'messages.upsert', 'instance' => $target['instance'], 'data' => ['pushName' => 'Late Person']]), 'processing_status' => 'failed', 'attempts' => 1]);
        DB::table('user_sessions')->insert($stamp + ['user_id' => $owner->id, 'token_id' => 'late-session', 'ip_address' => '203.0.113.50']);

        $this->travel(1)->days();
        $this->artisan('privacy:process-deletions')->expectsOutputToContain('late row(s)')->assertExitCode(0);

        foreach (['customers', 'whatsapp_contacts', 'whatsapp_conversations', 'whatsapp_messages'] as $table) {
            $this->assertSame(0, DB::table($table)->where('business_id', $target['id'])->count(), "$table: late rows must be removed");
        }
        $this->assertSame(0, DB::table('whatsapp_webhook_events')->where('event_id', 'late-event')->count());
        $this->assertSame(0, DB::table('user_sessions')->where('user_id', $owner->id)->count());
        $this->assertSame(1, DB::table('audit_logs')->where('event', 'account_deletion.swept')->count());
        // Kept records are not touched by the sweep.
        $this->assertSame(1, DB::table('orders')->where('business_id', $target['id'])->count());
        $this->assertSame('completed', DB::table('account_deletion_requests')->where('id', $request)->value('status'));

        // After the sweep period the saved WhatsApp instance name is dropped as well.
        $this->assertSame(1, DB::table('account_deletion_cleanup_tasks')->where('kind', ErasureCleanupRunner::SWEEP_REFERENCE)->count());
        $this->travel(5)->days();
        $this->artisan('privacy:process-deletions')->assertExitCode(0);
        $this->assertSame(0, DB::table('account_deletion_cleanup_tasks')->count());
    }

    public function test_dry_run_changes_nothing(): void
    {
        $owner = $this->makeUser('Dry Owner');
        $target = $this->makeBusiness($owner, 'Dry Co');
        $this->deletionRequest($owner);
        $before = $this->snapshot();

        $this->artisan('privacy:process-deletions --dry-run')
            ->expectsOutputToContain('businesses to delete: 1')
            ->expectsOutputToContain('delete leads: 1')
            ->expectsOutputToContain('Nothing was changed')
            ->assertExitCode(0);

        $this->assertSame($before, $this->snapshot());
        $this->assertSame('scheduled', DB::table('account_deletion_requests')->value('status'));
        foreach ($target['files'] as [$disk, $path]) {
            Storage::disk($disk)->assertExists($path);
        }
    }

    public function test_a_deleted_staff_member_leaves_other_businesses_but_their_work_history_stays(): void
    {
        $owner = $this->makeUser('Shop Owner');
        $staff = $this->makeUser('Leaving Staff', ['mobile' => '9822200033']);
        $business = $this->makeBusiness($owner, 'Shop Co', $staff);
        DB::table('leads')->where('id', $business['lead'])->update(['assigned_to' => $staff->id]);
        DB::table('lead_remarks')->insert(['business_id' => $business['id'], 'lead_id' => $business['lead'], 'user_id' => $staff->id, 'remark' => 'Called the customer', 'is_pinned' => false, 'visibility' => 'team', 'created_at' => now(), 'updated_at' => now()]);
        $counts = $this->businessCounts($business['id']);
        $this->deletionRequest($staff);

        $this->artisan('privacy:process-deletions')->assertExitCode(0);

        $this->assertSame('deleted', DB::table('users')->where('id', $staff->id)->value('status'));
        $this->assertSame(0, DB::table('business_user')->where('user_id', $staff->id)->count());
        $this->assertSame(0, DB::table('branch_user')->where('user_id', $staff->id)->count());
        $this->assertSame(0, DB::table('employee_profiles')->where('user_id', $staff->id)->count());
        // The lead goes back to "unassigned"; the note stays and now belongs to "Deleted user".
        $this->assertNull(DB::table('leads')->where('id', $business['lead'])->value('assigned_to'));
        $this->assertSame(1, DB::table('lead_remarks')->where('user_id', $staff->id)->count());
        // The business itself and its owner are untouched.
        $this->assertSame('active', DB::table('businesses')->where('id', $business['id'])->value('status'));
        $this->assertSame('active', DB::table('users')->where('id', $owner->id)->value('status'));
        $after = $this->businessCounts($business['id']);
        $this->assertSame($counts['leads'], $after['leads']);
        $this->assertSame($counts['customers'], $after['customers']);
        $this->assertSame($counts['whatsapp_messages'], $after['whatsapp_messages']);
        $this->assertSame($counts['business_user'] - 1, $after['business_user']);
    }

    public function test_a_request_cancelled_after_it_was_listed_is_not_processed(): void
    {
        $user = $this->makeUser('Late Cancel');
        $id = $this->deletionRequest($user);
        $service = app(AccountErasureService::class);
        $listed = $service->dueRequests()->firstWhere('id', $id);
        $this->assertNotNull($listed);

        // The user cancels between the listing and the erasing.
        DB::table('account_deletion_requests')->where('id', $id)->update(['status' => 'cancelled', 'cancelled_at' => now()]);

        $this->assertNull($service->process($listed));
        $this->assertSame('cancelled', DB::table('account_deletion_requests')->where('id', $id)->value('status'));
        $this->assertSame('active', DB::table('users')->where('id', $user->id)->value('status'));
        $this->assertSame($user->email, DB::table('users')->where('id', $user->id)->value('email'));
    }

    public function test_the_daily_job_is_scheduled_and_can_be_paused(): void
    {
        $this->artisan('schedule:list')->assertExitCode(0);
        $event = collect(app(Schedule::class)->events())
            ->first(fn ($event) => str_contains((string) $event->command, 'privacy:process-deletions'));

        $this->assertNotNull($event, 'privacy:process-deletions must be scheduled');
        $this->assertSame('15 3 * * *', $event->expression);
        $this->assertTrue($event->withoutOverlapping);
        $this->assertTrue($event->filtersPass($this->app));
        config()->set('privacy.deletion_processing_enabled', false);
        $this->assertFalse($event->filtersPass($this->app));
    }

    // ---------------------------------------------------------------------------------------
    // Fixtures
    // ---------------------------------------------------------------------------------------

    private function makeUser(string $name, array $extra = []): User
    {
        return User::create(array_merge([
            'public_id' => (string) Str::ulid(), 'name' => $name,
            'email' => Str::lower((string) Str::ulid()).'@example.test', 'mobile_country_code' => '+91', 'mobile' => null,
            'password' => 'secret-password', 'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active',
            'email_verified_at' => now(), 'onboarding_completed_at' => now(), 'last_login_at' => now(),
        ], $extra));
    }

    private function deletionRequest(User $user, array $extra = []): int
    {
        return (int) DB::table('account_deletion_requests')->insertGetId(array_merge([
            'public_id' => (string) Str::ulid(), 'user_id' => $user->id, 'business_id' => null, 'scope' => 'account',
            'status' => 'scheduled', 'requested_at' => now()->subDays(31), 'scheduled_deletion_at' => now()->subDay(),
            'created_at' => now()->subDays(31), 'updated_at' => now()->subDays(31),
        ], $extra));
    }

    /** Rows that exist only because of this person. */
    private function personalRows(User $user): void
    {
        $now = now();
        DB::table('api_refresh_tokens')->insert(['user_id' => $user->id, 'token_hash' => hash('sha256', Str::random(20)), 'device_name' => 'phone', 'ip_address' => '203.0.113.9', 'expires_at' => $now->copy()->addDays(30), 'created_at' => $now, 'updated_at' => $now]);
        DB::table('user_sessions')->insert(['user_id' => $user->id, 'token_id' => Str::random(20), 'device_name' => 'Chrome', 'ip_address' => '203.0.113.9', 'created_at' => $now, 'updated_at' => $now]);
        DB::table('user_devices')->insert(['user_id' => $user->id, 'device_uuid' => (string) Str::uuid(), 'fcm_token' => 'fcm-token', 'platform' => 'android', 'notification_enabled' => true, 'created_at' => $now, 'updated_at' => $now]);
        DB::table('otp_requests')->insert(['public_id' => (string) Str::ulid(), 'user_id' => $user->id, 'channel' => 'email', 'destination' => $user->email, 'purpose' => 'login', 'otp_hash' => 'x', 'created_at' => $now, 'updated_at' => $now]);
        // A code requested before the account was matched to a user.
        DB::table('otp_requests')->insert(['public_id' => (string) Str::ulid(), 'user_id' => null, 'channel' => 'email', 'destination' => $user->email, 'purpose' => 'login', 'otp_hash' => 'x', 'created_at' => $now, 'updated_at' => $now]);
        DB::table('registration_profiles')->insert(['user_id' => $user->id, 'organization_name' => 'Riya Studio', 'onboarding_step' => 3, 'created_at' => $now, 'updated_at' => $now]);
        DB::table('user_ui_preferences')->insert(['user_id' => $user->id, 'layout_density' => 'comfortable', 'sidebar_mode' => 'expanded', 'theme' => 'light', 'created_at' => $now, 'updated_at' => $now]);
        DB::table('notification_preferences')->insert(['user_id' => $user->id, 'business_id' => null, 'notification_type' => 'all', 'created_at' => $now, 'updated_at' => $now]);
        DB::table('notifications')->insert(['id' => (string) Str::uuid(), 'type' => 'lead', 'notifiable_type' => User::class, 'notifiable_id' => (string) $user->id, 'data' => json_encode(['title' => 'Hello Riya']), 'created_at' => $now, 'updated_at' => $now]);
    }

    /** A realistic small business: team, CRM, chats, connections, AI content, files and billing. */
    private function makeBusiness(User $owner, string $name, ?User $staff = null): array
    {
        $now = now();
        $publicId = (string) Str::ulid();
        $id = (int) DB::table('businesses')->insertGetId([
            'public_id' => $publicId, 'owner_user_id' => $owner->id, 'category_id' => DB::table('business_categories')->value('id'),
            'name' => $name, 'legal_name' => $name.' Private Limited', 'slug' => Str::slug($name).'-'.Str::lower(Str::random(6)),
            'logo_path' => "businesses/$publicId/logo/logo.png", 'description' => 'About '.$name, 'website_url' => 'https://'.Str::slug($name).'.test',
            'email' => 'hello@'.Str::slug($name).'.test', 'phone_country_code' => '+91', 'phone' => '22'.random_int(10000000, 99999999),
            'gst_number' => '27'.Str::upper(Str::random(13)), 'default_language_id' => DB::table('languages')->value('id'),
            'timezone' => 'Asia/Kolkata', 'currency_code' => 'INR', 'date_format' => 'd-m-Y', 'status' => 'active',
            'created_by' => $owner->id, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $stamp = ['created_at' => $now, 'updated_at' => $now];
        $scoped = ['business_id' => $id] + $stamp;

        // Team
        $ownerRole = DB::table('roles')->where('code', 'business_owner')->value('id');
        DB::table('business_user')->insert($scoped + ['user_id' => $owner->id, 'role_id' => $ownerRole, 'employment_status' => 'active', 'joined_at' => $now, 'is_primary' => true]);
        $branch = (int) DB::table('branches')->insertGetId($scoped + ['public_id' => (string) Str::ulid(), 'code' => 'HO', 'name' => $name.' Head Office', 'email' => 'branch@'.Str::slug($name).'.test', 'timezone' => 'Asia/Kolkata', 'status' => 'active', 'created_by' => $owner->id]);
        DB::table('business_settings')->insert($scoped + ['default_assignment_mode' => 'manual']);
        DB::table('employee_invitations')->insert($scoped + ['public_id' => (string) Str::ulid(), 'name' => 'Invited Person', 'email' => 'invited@example.test', 'role_id' => DB::table('roles')->where('code', 'sales_employee')->value('id'), 'invitation_token_hash' => hash('sha256', Str::random(20)), 'invited_by' => $owner->id, 'expires_at' => $now->copy()->addDays(7), 'status' => 'pending']);
        if ($staff) {
            $membership = DB::table('business_user')->insertGetId($scoped + ['user_id' => $staff->id, 'role_id' => DB::table('roles')->where('code', 'sales_employee')->value('id'), 'employment_status' => 'active', 'joined_at' => $now, 'is_primary' => true]);
            DB::table('branch_user')->insert($stamp + ['branch_id' => $branch, 'user_id' => $staff->id, 'business_user_id' => $membership, 'is_primary' => true, 'assigned_at' => $now]);
            DB::table('employee_profiles')->insert($scoped + ['user_id' => $staff->id, 'employee_code' => 'E'.$staff->id, 'designation' => 'Sales', 'availability_status' => 'available', 'status' => 'active']);
            DB::table('notifications')->insert(['id' => (string) Str::uuid(), 'type' => 'lead_assigned', 'notifiable_type' => User::class, 'notifiable_id' => (string) $staff->id, 'data' => json_encode(['title' => 'New lead', 'message' => 'Lalit Kulkarni: wants a quote', 'business_id' => $publicId]), 'created_at' => $now, 'updated_at' => $now]);
        }

        // CRM
        $status = DB::table('lead_statuses')->where('code', 'new')->value('id');
        $source = DB::table('lead_sources')->whereNull('business_id')->value('id')
            ?? DB::table('lead_sources')->insertGetId($stamp + ['business_id' => null, 'code' => 'manual', 'name' => 'Manual', 'source_type' => 'manual', 'is_system' => true, 'is_active' => true]);
        $pipeline = (int) DB::table('lead_pipelines')->insertGetId($scoped + ['public_id' => (string) Str::ulid(), 'name' => 'Sales', 'is_default' => true, 'status' => 'active']);
        $stage = (int) DB::table('lead_pipeline_stages')->insertGetId($stamp + ['pipeline_id' => $pipeline, 'lead_status_id' => $status, 'name' => 'New', 'code' => 'new', 'sort_order' => 1, 'win_probability' => 0, 'is_won' => false, 'is_lost' => false]);
        $customer = (int) DB::table('customers')->insertGetId($scoped + ['public_id' => (string) Str::ulid(), 'first_name' => 'Lalit', 'last_name' => 'Kulkarni', 'email' => 'lalit@customer.test', 'mobile_country_code' => '+91', 'mobile' => '9000000001', 'lifecycle_status' => 'active']);
        DB::table('customer_consents')->insert($scoped + ['customer_id' => $customer, 'channel' => 'whatsapp', 'consent_type' => 'marketing', 'status' => 'granted', 'source' => 'manual', 'ip_address' => '198.51.100.7']);
        $lead = (int) DB::table('leads')->insertGetId($scoped + ['public_id' => (string) Str::ulid(), 'branch_id' => $branch, 'pipeline_id' => $pipeline, 'stage_id' => $stage, 'status_id' => $status, 'source_id' => $source, 'customer_id' => $customer, 'created_by' => $owner->id, 'first_name' => 'Lalit', 'mobile_country_code' => '+91', 'mobile' => '9000000001', 'requirement' => 'Wants a quote', 'currency' => 'INR', 'priority' => 'NORMAL', 'ai_score' => 50, 'final_score' => 50]);
        DB::table('lead_activities')->insert($scoped + ['public_id' => (string) Str::ulid(), 'lead_id' => $lead, 'actor_user_id' => $owner->id, 'activity_type' => 'created', 'subject' => 'Lead created for Lalit']);
        DB::table('lead_followups')->insert($scoped + ['lead_id' => $lead, 'assigned_to' => $owner->id, 'created_by' => $owner->id, 'followup_type' => 'call', 'scheduled_at' => $now, 'status' => 'pending']);

        // WhatsApp
        $instance = 'dhanode-'.$publicId.'-'.Str::lower(Str::random(8));
        $account = (int) DB::table('whatsapp_accounts')->insertGetId($scoped + ['public_id' => (string) Str::ulid(), 'provider' => 'evolution', 'waba_id' => $instance, 'phone_number_id' => $instance, 'display_phone_number' => '919999900000', 'business_account_name' => $name.' WhatsApp', 'access_token_encrypted' => encrypt('secret-token'), 'webhook_secret_encrypted' => encrypt('hook'), 'connection_status' => 'connected', 'connected_by' => $owner->id, 'connected_at' => $now, 'settings' => json_encode(['instance_name' => $instance])]);
        $contact = (int) DB::table('whatsapp_contacts')->insertGetId($scoped + ['whatsapp_account_id' => $account, 'customer_id' => $customer, 'lead_id' => $lead, 'wa_id' => '919000000001', 'profile_name' => 'Lalit Kulkarni', 'mobile' => '919000000001', 'is_blocked' => false]);
        $conversationPublicId = (string) Str::ulid();
        $conversation = (int) DB::table('whatsapp_conversations')->insertGetId($scoped + ['public_id' => $conversationPublicId, 'whatsapp_account_id' => $account, 'whatsapp_contact_id' => $contact, 'customer_id' => $customer, 'lead_id' => $lead, 'status' => 'open', 'handling_mode' => 'human', 'ai_enabled' => false]);
        DB::table('whatsapp_messages')->insert($scoped + ['public_id' => (string) Str::ulid(), 'conversation_id' => $conversation, 'whatsapp_account_id' => $account, 'provider_message_id' => 'in-'.$id, 'direction' => 'inbound', 'sender_type' => 'customer', 'message_type' => 'text', 'text_body' => 'Hi, this is Lalit', 'status' => 'received']);
        DB::table('whatsapp_messages')->insert($scoped + ['public_id' => (string) Str::ulid(), 'conversation_id' => $conversation, 'whatsapp_account_id' => $account, 'provider_message_id' => 'out-'.$id, 'direction' => 'outbound', 'sender_type' => 'user', 'sender_user_id' => $owner->id, 'message_type' => 'image', 'media_url' => "/storage/whatsapp/outbound/$conversationPublicId/pic.jpg", 'status' => 'sent']);
        DB::table('whatsapp_webhook_events')->insert($stamp + ['provider' => 'evolution', 'event_id' => hash('sha256', $instance), 'event_type' => 'messages.upsert', 'signature_valid' => true, 'payload' => json_encode(['event' => 'messages.upsert', 'instance' => $instance, 'data' => ['pushName' => 'Lalit Kulkarni', 'message' => ['conversation' => 'Hi, this is Lalit']]]), 'processing_status' => 'processed', 'attempts' => 1]);

        // Connections
        DB::table('social_accounts')->insert($scoped + ['public_id' => (string) Str::ulid(), 'provider' => 'facebook', 'provider_account_id' => 'fb-'.$id, 'account_name' => $name.' Page', 'access_token_encrypted' => encrypt('fb-token'), 'status' => 'connected', 'connected_by' => $owner->id]);
        DB::table('integration_connections')->insert($scoped + ['public_id' => (string) Str::ulid(), 'provider' => 'sheets', 'connection_name' => 'Sheets', 'credentials_encrypted' => encrypt('creds'), 'status' => 'connected', 'connected_by' => $owner->id]);
        DB::table('youtube_connections')->insert($scoped + ['user_id' => $owner->id, 'channel_id' => 'UC'.$id, 'channel_title' => $name.' Channel', 'access_token' => Crypt::encryptString('google-access'), 'refresh_token' => Crypt::encryptString('google-refresh-'.$id), 'status' => 'connected']);

        // Instagram and Threads
        $igAccount = 'ig-'.$id;
        $igConnection = (int) DB::table('social_connections')->insertGetId($scoped + ['public_id' => (string) Str::ulid(), 'user_id' => $owner->id, 'provider' => 'instagram', 'provider_user_id' => $igAccount, 'alt_user_id' => 'igalt-'.$id, 'username' => Str::slug($name), 'access_token' => Crypt::encryptString('ig-token-'.$id), 'status' => 'connected']);
        $socialPost = (int) DB::table('social_posts')->insertGetId($scoped + ['public_id' => (string) Str::ulid(), 'created_by' => $owner->id, 'caption' => 'New stock at '.$name, 'status' => 'published']);
        $destination = (int) DB::table('social_post_destinations')->insertGetId($scoped + ['public_id' => (string) Str::ulid(), 'post_id' => $socialPost, 'connection_id' => $igConnection, 'provider' => 'instagram', 'format' => 'image', 'status' => 'published', 'provider_post_id' => 'm-'.$id]);
        DB::table('social_publish_attempts')->insert(['destination_id' => $destination, 'attempt' => 1, 'stage' => 'publish', 'outcome' => 'published', 'created_at' => $now]);
        DB::table('social_media')->insert($scoped + ['public_id' => (string) Str::ulid(), 'post_id' => $socialPost, 'uploaded_by' => $owner->id, 'kind' => 'image', 'disk' => 'local', 'path' => "social/$id/post/photo.jpg", 'mime' => 'image/jpeg', 'size_bytes' => 7]);
        $socialChat = (int) DB::table('social_conversations')->insertGetId($scoped + ['public_id' => (string) Str::ulid(), 'connection_id' => $igConnection, 'provider' => 'instagram', 'channel' => 'instagram_dm', 'participant_id' => 'igsid-'.$id, 'participant_username' => 'lalit.k', 'participant_name' => 'Lalit Kulkarni', 'lead_id' => $lead, 'assigned_to' => $staff?->id]);
        DB::table('social_messages')->insert($scoped + ['public_id' => (string) Str::ulid(), 'conversation_id' => $socialChat, 'direction' => 'inbound', 'sender_type' => 'customer', 'text' => 'Hi, price please']);
        DB::table('social_conversation_notes')->insert($stamp + ['conversation_id' => $socialChat, 'user_id' => $owner->id, 'body' => 'Call Lalit back']);
        DB::table('social_comments')->insert($scoped + ['public_id' => (string) Str::ulid(), 'connection_id' => $igConnection, 'provider' => 'instagram', 'provider_comment_id' => 'c-'.$id, 'author_username' => 'lalit.k', 'text' => 'PRICE', 'assigned_to' => $staff?->id]);
        DB::table('social_automation_rules')->insert($scoped + ['public_id' => (string) Str::ulid(), 'created_by' => $owner->id, 'provider' => 'instagram', 'trigger' => 'comment_keyword', 'action' => 'comment_reply', 'keywords' => json_encode(['price'])]);
        DB::table('social_settings')->insert($scoped + ['provider' => 'instagram', 'settings' => json_encode(['auto_reply' => true])]);
        DB::table('social_analytics_snapshots')->insert(['business_id' => $id, 'connection_id' => $igConnection, 'provider' => 'instagram', 'scope' => 'account', 'captured_on' => $now->toDateString(), 'metrics' => json_encode(['reach' => 10]), 'captured_at' => $now]);
        DB::table('social_audit_logs')->insert(['business_id' => $id, 'user_id' => $owner->id, 'provider' => 'instagram', 'action' => 'connected', 'created_at' => $now]);
        DB::table('social_webhook_events')->insert(['provider' => 'instagram', 'event_key' => hash('sha256', 'ig-event-'.$id), 'account_id' => $igAccount, 'field' => 'messages', 'payload' => json_encode(['text' => 'Hi, price please']), 'status' => 'processed', 'received_at' => $now]);

        // AI and content
        $model = DB::table('ai_models')->first();
        $generation = (int) DB::table('ai_generations')->insertGetId($scoped + ['public_id' => (string) Str::ulid(), 'user_id' => $owner->id, 'conversation_id' => $conversation, 'lead_id' => $lead, 'provider_id' => $model->provider_id, 'model_id' => $model->id, 'generation_type' => 'image', 'currency' => 'INR', 'status' => 'completed']);
        $project = (int) DB::table('content_projects')->insertGetId($scoped + ['public_id' => (string) Str::ulid(), 'created_by' => $owner->id, 'title' => 'Diwali offer']);
        $prompt = (int) DB::table('content_prompts')->insertGetId($stamp + ['content_project_id' => $project, 'prompt' => 'A festive banner', 'created_by' => $owner->id, 'ai_generation_id' => $generation]);
        DB::table('generated_assets')->insert($scoped + ['public_id' => (string) Str::ulid(), 'content_project_id' => $project, 'content_prompt_id' => $prompt, 'asset_type' => 'image', 'provider_id' => $model->provider_id, 'model_id' => $model->id, 'file_path' => "generated-assets/$publicId/banner.png", 'thumbnail_path' => "generated-assets/posters/$publicId.svg", 'status' => 'ready', 'ai_generation_id' => $generation]);
        DB::table('knowledge_sources')->insert($scoped + ['public_id' => (string) Str::ulid(), 'source_type' => 'file', 'title' => 'Price list', 'file_path' => "knowledge/$publicId/prices.pdf", 'status' => 'processed', 'uploaded_by' => $owner->id]);

        // Billing (kept for tax law)
        $order = (int) DB::table('orders')->insertGetId($scoped + ['public_id' => (string) Str::ulid(), 'user_id' => $owner->id, 'order_number' => 'ORD-'.$id, 'order_type' => 'credits', 'subtotal_minor' => 100000, 'tax_minor' => 18000, 'discount_minor' => 0, 'total_minor' => 118000, 'currency' => 'INR', 'status' => 'paid']);
        DB::table('payments')->insert($scoped + ['public_id' => (string) Str::ulid(), 'order_id' => $order, 'provider' => 'instamojo', 'provider_payment_id' => 'MOJO123', 'amount_minor' => 118000, 'currency' => 'INR', 'status' => 'paid', 'provider_payload' => json_encode(['credits' => 500, 'webhook' => ['payment_id' => 'MOJO123', 'amount' => '1180.00', 'buyer' => $owner->email, 'buyer_name' => $owner->name, 'buyer_phone' => '+91'.$owner->mobile, 'status' => 'Credit']])]);
        DB::table('invoices')->insert($scoped + ['public_id' => (string) Str::ulid(), 'order_id' => $order, 'invoice_number' => 'INV-'.$id, 'subtotal_minor' => 100000, 'tax_minor' => 18000, 'total_minor' => 118000, 'currency' => 'INR', 'file_path' => "invoices/INV-$id.pdf", 'status' => 'paid', 'billing_details' => json_encode([
            'business_name' => $name, 'legal_name' => $name.' Private Limited', 'gst_number' => '27ABCDE1234F1Z5', 'email' => $owner->email,
            'phone' => '+91 '.$owner->mobile, 'address' => '12 MG Road, Pune', 'user_name' => $owner->name, 'user_email' => $owner->email,
            'user_phone' => $owner->mobile, 'payment_provider' => 'instamojo', 'payment_id' => 'MOJO123', 'payment_method' => 'upi',
        ])]);
        $wallet = (int) DB::table('credit_wallets')->insertGetId($scoped + ['balance' => 500, 'reserved_balance' => 0, 'lifetime_purchased' => 500, 'lifetime_consumed' => 0, 'version' => 1]);
        DB::table('credit_transactions')->insert(['public_id' => (string) Str::ulid(), 'business_id' => $id, 'wallet_id' => $wallet, 'transaction_type' => 'purchase', 'direction' => 'credit', 'credits' => 500, 'balance_before' => 0, 'balance_after' => 500, 'idempotency_key' => 'purchase-'.$id, 'description' => 'Credits bought by '.$owner->name, 'created_by' => $owner->id, 'metadata' => json_encode(['order_number' => 'ORD-'.$id, 'buyer_email' => $owner->email]), 'created_at' => $now]);
        DB::table('subscriptions')->insert($scoped + ['public_id' => (string) Str::ulid(), 'plan_id' => DB::table('plans')->value('id'), 'provider' => 'direct', 'status' => 'active', 'auto_renew' => true]);
        DB::table('audit_logs')->insert(['business_id' => $id, 'user_id' => $owner->id, 'event' => 'customer.updated', 'auditable_type' => 'customer', 'auditable_id' => (string) $customer, 'old_values' => json_encode(['first_name' => 'Lalit', 'email' => 'lalit@customer.test', 'mobile' => '9000000001', 'lifecycle_status' => 'active']), 'new_values' => json_encode(['first_name' => 'Lalit', 'lifecycle_status' => 'blocked', 'note' => 'asked by '.$owner->name]), 'url' => 'https://app.test/admin/customers?search='.$owner->email, 'ip_address' => '203.0.113.9', 'created_at' => $now]);

        // Files
        $files = [
            ['public', "businesses/$publicId/logo/logo.png"],
            ['public', "generated-assets/$publicId/banner.png"],
            ['public', "generated-assets/$publicId/video-references/ref.mp4"],
            ['public', "generated-assets/posters/$publicId.svg"],
            ['public', "catalog-products/$id/item.jpg"],
            ['public', "whatsapp/outbound/$conversationPublicId/pic.jpg"],
            ['local', "knowledge/$publicId/prices.pdf"],
            ['local', 'whatsapp-media/'.DB::table('whatsapp_accounts')->where('id', $account)->value('public_id').'/in-'.$id.'.jpg'],
            ['local', "original-videos/$publicId/video.mp4"],
            ['local', "social/$id/post/photo.jpg"],
            ['local', "invoices/INV-$id.pdf"],
        ];
        foreach ($files as [$disk, $path]) {
            Storage::disk($disk)->put($path, 'content');
        }

        return compact('id', 'instance', 'pipeline', 'stage', 'lead', 'customer', 'branch', 'project', 'files', 'igAccount') + ['public_id' => $publicId, 'whatsapp_account' => $account];
    }

    /** Cleanup work still to do (the saved WhatsApp instance names for later sweeps are not work). */
    private function pendingCleanupTasks(): int
    {
        return DB::table('account_deletion_cleanup_tasks')->where('kind', '!=', ErasureCleanupRunner::SWEEP_REFERENCE)->count();
    }

    /** Row counts per table for one business. */
    private function businessCounts(int $businessId): array
    {
        $counts = [];
        foreach ([
            'leads', 'lead_activities', 'lead_followups', 'lead_pipelines', 'customers', 'customer_consents', 'whatsapp_accounts',
            'whatsapp_contacts', 'whatsapp_conversations', 'whatsapp_messages', 'social_accounts', 'integration_connections',
            'youtube_connections', 'ai_generations', 'generated_assets', 'content_projects', 'knowledge_sources', 'branches',
            'business_user', 'employee_invitations', 'orders', 'payments', 'invoices', 'credit_transactions', 'subscriptions', 'audit_logs',
            'social_connections', 'social_posts', 'social_conversations', 'social_messages', 'social_comments', 'social_audit_logs',
        ] as $table) {
            $counts[$table] = DB::table($table)->where('business_id', $businessId)->count();
        }

        return $counts;
    }

    /** Everything that an erasure could change, to prove a second run is a no-op. */
    private function snapshot(): array
    {
        $tables = ['users', 'businesses', 'account_deletion_requests', 'audit_logs', 'whatsapp_accounts', 'orders', 'payments', 'invoices',
            'credit_transactions', 'subscriptions', 'leads', 'customers', 'business_user', 'account_deletion_cleanup_tasks', 'personal_access_tokens'];
        $snapshot = [];
        foreach ($tables as $table) {
            $snapshot[$table] = DB::table($table)->orderBy('id')->get()->map(fn ($row) => (array) $row)->all();
        }
        $snapshot['files'] = [Storage::disk('public')->allFiles(), Storage::disk('local')->allFiles()];

        return $snapshot;
    }
}
