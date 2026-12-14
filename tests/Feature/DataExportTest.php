<?php

namespace Tests\Feature;

use App\Jobs\BuildDataExport;
use App\Models\DataExport;
use App\Models\User;
use App\Services\Privacy\DataExportBuilder;
use App\Services\Privacy\DataExportService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Tests\TestCase;
use ZipArchive;

/**
 * Part 3 of the privacy features: the self-service data export (one ZIP, 7-day download).
 */
class DataExportTest extends TestCase
{
    use RefreshDatabase;

    /** Every secret planted by these tests contains this marker; no file of a ZIP may contain it. */
    private const SECRET = 'PLANTED-SECRET';

    private string $workPath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
        $this->workPath = storage_path('framework/testing/privacy-exports-'.Str::lower((string) Str::ulid()));
        config()->set('privacy.export_work_path', $this->workPath);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->workPath);
        parent::tearDown();
    }

    public function test_request_needs_login_and_an_idempotency_key(): void
    {
        $this->postJson('/api/v1/data-exports')->assertUnauthorized();

        $this->actingUser();
        $this->postJson('/api/v1/data-exports')->assertStatus(422)->assertJsonPath('error.code', 'IDEMPOTENCY_KEY_REQUIRED');
        $this->assertSame(0, DB::table('data_exports')->count());
    }

    public function test_only_one_export_can_be_active_at_a_time(): void
    {
        Queue::fake();
        $user = $this->actingUser();

        $first = $this->requestExport('key-1')->assertStatus(202)
            ->assertJsonPath('data.export.status', 'queued')
            ->assertJsonPath('data.export.scope', 'personal')
            ->assertJsonPath('data.export.download_url', null);
        $id = $first->json('data.export.id');
        $this->assertSame(26, strlen($id));
        // Safe shape only: no internal ids, no path.
        $this->assertSame(
            ['id', 'status', 'scope', 'include_security_log', 'created_at', 'completed_at', 'expires_at', 'failure_reason', 'download_url', 'download_url_expires_at'],
            array_keys($first->json('data.export'))
        );

        // A second request (other key) and a retried one (same key) both return the running export.
        $this->requestExport('key-2')->assertOk()->assertJsonPath('data.export.id', $id);
        $this->requestExport('key-1')->assertOk()->assertJsonPath('data.export.id', $id);

        $this->assertSame(1, DB::table('data_exports')->where('requested_by', $user->id)->count());
        Queue::assertPushed(BuildDataExport::class, 1);
        $this->assertDatabaseHas('audit_logs', ['user_id' => $user->id, 'event' => 'data_export.requested', 'auditable_id' => $id]);

        // Once it is finished, the same key still answers with that export instead of starting a new one.
        DB::table('data_exports')->where('public_id', $id)->update(['status' => 'failed']);
        $this->requestExport('key-1')->assertOk()->assertJsonPath('data.export.id', $id);
        $this->assertSame(1, DB::table('data_exports')->count());
    }

    public function test_daily_cap_returns_429(): void
    {
        Queue::fake();
        $user = $this->actingUser();

        foreach (['a', 'b', 'c'] as $key) {
            $this->requestExport($key)->assertStatus(202);
            DB::table('data_exports')->where('requested_by', $user->id)->update(['status' => 'ready']);
        }
        $this->requestExport('d')->assertStatus(429)->assertJsonPath('error.code', 'RATE_LIMITED');
        $this->assertSame(3, DB::table('data_exports')->count());

        // Another user is not affected, and the cap frees up after 24 hours.
        $this->actingUser();
        $this->requestExport('a')->assertStatus(202);
        Sanctum::actingAs($user);
        $this->travel(25)->hours();
        $this->requestExport('e')->assertStatus(202);
    }

    public function test_plain_user_gets_a_zip_with_personal_files_only(): void
    {
        $user = $this->actingUser(['name' => 'Riya Plain']);
        $this->personalRows($user);
        $other = $this->makeUser(['name' => 'Someone Else']);
        $this->personalRows($other);
        // Staff member of somebody else's business: that business must not be in the ZIP.
        $foreign = $this->makeBusiness($this->makeUser(), 'Foreign Traders', $user);

        // The queue is "sync" in tests, so the ZIP is built during the request.
        $id = $this->requestExport()->assertStatus(202)->assertJsonPath('data.export.status', 'ready')->json('data.export.id');

        $row = DataExport::query()->where('public_id', $id)->first();
        $this->assertSame('personal', $row->scope);
        $this->assertNull($row->business_id);
        $this->assertSame("privacy-exports/$id.zip", $row->file_path);
        $this->assertNotNull($row->started_at);
        $this->assertEqualsWithDelta(7 * 86400, $row->completed_at->diffInSeconds($row->expires_at), 5);

        $files = $this->zipFiles($row);
        foreach (['README.txt', 'manifest.json', 'personal/profile.csv', 'personal/login_sessions.csv', 'personal/devices.csv', 'personal/notifications.csv', 'personal/business_memberships.csv', 'personal/data_exports.csv', 'personal/activity_log.csv'] as $expected) {
            $this->assertArrayHasKey($expected, $files);
        }
        $this->assertSame([], array_values(array_filter(array_keys($files), fn (string $name): bool => str_starts_with($name, 'business-'))), 'A plain user must get no business folder.');

        $this->assertStringContainsString('Riya Plain', $files['personal/profile.csv']);
        $this->assertStringContainsString($user->email, $files['personal/profile.csv']);
        // The membership is listed with the business name, but nothing from inside that business.
        $this->assertStringContainsString('Foreign Traders', $files['personal/business_memberships.csv']);
        $all = implode("\n", $files);
        $this->assertStringNotContainsString('Someone Else', $all);
        $this->assertStringNotContainsString($other->email, $all);
        $this->assertStringNotContainsString($foreign['lead_name'], $all);
        $this->assertStringNotContainsString(self::SECRET, $all);
        // Every file in the ZIP is listed in the README.
        foreach (array_keys($files) as $name) {
            if (! in_array($name, ['README.txt', 'manifest.json'], true)) {
                $this->assertStringContainsString($name, $files['README.txt']);
            }
        }
        $this->assertFalse(File::isDirectory($this->workPath.'/'.$id), 'The work folder must be removed.');
    }

    public function test_owner_gets_personal_and_business_files_without_secrets_or_other_businesses(): void
    {
        $owner = $this->actingUser(['name' => 'Asha Owner']);
        $this->personalRows($owner);
        $staff = $this->makeUser(['name' => 'Staff Member']);
        $mine = $this->makeBusiness($owner, 'Asha Bakery', $staff);
        $second = $this->makeBusiness($owner, 'Asha Cafe');
        $foreign = $this->makeBusiness($this->makeUser(['name' => 'Other Owner']), 'Rival Sweets');
        // A business the owner already deleted is left out.
        $deleted = $this->makeBusiness($owner, 'Closed Shop');
        DB::table('businesses')->where('id', $deleted['id'])->update(['deleted_at' => now()]);

        $id = $this->requestExport()->assertStatus(202)->assertJsonPath('data.export.status', 'ready')
            ->assertJsonPath('data.export.scope', 'personal_and_business')->json('data.export.id');
        $row = DataExport::query()->where('public_id', $id)->first();
        $this->assertSame($mine['id'], $row->business_id);

        $files = $this->zipFiles($row);
        $folder = 'business-'.$mine['public_id'];
        $expected = [
            'personal/profile.csv', "$folder/profile/business.csv", "$folder/profile/branches.csv", "$folder/team/members.csv",
            "$folder/leads/leads.csv", "$folder/leads/activities.csv", "$folder/customers/customers.csv",
            "$folder/whatsapp/accounts.csv", "$folder/whatsapp/contacts.csv", "$folder/whatsapp/conversations.csv", "$folder/whatsapp/messages.csv",
            "$folder/marketing/social_accounts.csv", "$folder/marketing/connected_apps.csv", "$folder/marketing/youtube_connections.csv",
            "$folder/marketing/webhook_endpoints.csv", "$folder/billing/payments.csv", "$folder/leads/lead_tag_links.csv",
            'business-'.$second['public_id'].'/leads/leads.csv',
        ];
        foreach ($expected as $name) {
            $this->assertArrayHasKey($name, $files);
        }

        // The business data is really there.
        $this->assertStringContainsString('Asha Bakery', $files["$folder/profile/business.csv"]);
        $this->assertStringContainsString($mine['lead_name'], $files["$folder/leads/leads.csv"]);
        $this->assertStringContainsString('Hi, this is '.$mine['lead_name'], $files["$folder/whatsapp/messages.csv"]);
        $this->assertStringContainsString('Staff Member', $files["$folder/team/members.csv"]);
        $this->assertStringContainsString('919999900000', $files["$folder/whatsapp/accounts.csv"]);
        // Harmless parts of a JSON value stay, secret keys inside it go.
        $this->assertStringContainsString('""greeting"":""Namaste""', $files["$folder/profile/settings.csv"]);

        $all = implode("\n", $files);
        // No secrets anywhere, in any file.
        $this->assertStringNotContainsString(self::SECRET, $all);
        $manifest = json_decode($files['manifest.json'], true);
        $this->assertSame('personal_and_business', $manifest['scope']);
        foreach ($manifest['files'] as $file) {
            $header = str_getcsv(strtok($files[$file['path']], "\n"), ',', '"', '');
            foreach ($header as $column) {
                $this->assertDoesNotMatchRegularExpression('/password|secret|token|hash|api_key|credential|encrypted|recovery|otp/i', $column, "{$file['path']} exports column $column");
            }
        }
        // Nothing of another business, nothing of a deleted one.
        $this->assertStringNotContainsString('Rival Sweets', $all);
        $this->assertStringNotContainsString($foreign['lead_name'], $all);
        $this->assertStringNotContainsString($foreign['public_id'], $all);
        $this->assertStringNotContainsString('Other Owner', $all);
        $this->assertStringNotContainsString('business-'.$deleted['public_id'], $all);
        $this->assertStringNotContainsString($deleted['lead_name'], $all);
        // Internal notes of the support team stay internal.
        $this->assertStringContainsString('Please help with billing', $files["$folder/support/ticket_messages.csv"]);
        $this->assertStringNotContainsString('internal note about this customer', $all);
        // A cell that looks like a formula is written as text.
        $this->assertStringContainsString("'=HYPERLINK", $files["$folder/leads/leads.csv"]);
        $this->assertStringNotContainsString(',=HYPERLINK', $files["$folder/leads/leads.csv"]);
    }

    public function test_large_tables_are_read_in_steps_and_capped_to_the_newest_rows(): void
    {
        $owner = $this->actingUser();
        $business = $this->makeBusiness($owner, 'Busy Shop');
        $conversation = DB::table('whatsapp_conversations')->where('business_id', $business['id'])->first();
        $rows = [];
        for ($i = 1; $i <= 2300; $i++) {
            $rows[] = ['public_id' => (string) Str::ulid(), 'business_id' => $business['id'], 'conversation_id' => $conversation->id, 'whatsapp_account_id' => $conversation->whatsapp_account_id, 'provider_message_id' => 'bulk-'.$i, 'direction' => 'inbound', 'sender_type' => 'customer', 'message_type' => 'text', 'text_body' => 'bulk message '.$i.'.', 'status' => 'received', 'created_at' => now(), 'updated_at' => now()];
        }
        foreach (array_chunk($rows, 100) as $chunk) {
            DB::table('whatsapp_messages')->insert($chunk);
        }
        $messages = 'business-'.$business['public_id'].'/whatsapp/messages.csv';

        $id = $this->requestExport('full')->assertStatus(202)->json('data.export.id');
        $files = $this->zipFiles(DataExport::query()->where('public_id', $id)->first());
        $this->assertSame(2302 + 1, substr_count($files[$messages], "\n"), 'All 2,302 messages plus the header line.');

        config()->set('privacy.export_max_rows_per_file', 1500);
        $id = $this->requestExport('capped')->assertStatus(202)->json('data.export.id');
        $files = $this->zipFiles(DataExport::query()->where('public_id', $id)->first());
        $this->assertSame(1500 + 1, substr_count($files[$messages], "\n"));
        $this->assertStringContainsString('bulk message 2300.', $files[$messages]);
        $this->assertStringNotContainsString('bulk message 1.', $files[$messages]);
        $this->assertStringContainsString('newest rows only', $files['README.txt']);
    }

    public function test_only_the_requester_can_see_an_export(): void
    {
        $this->actingUser();
        $id = $this->requestExport()->assertStatus(202)->json('data.export.id');

        $this->getJson("/api/v1/data-exports/$id")->assertOk()
            ->assertJsonPath('data.export.id', $id)->assertJsonPath('data.export.status', 'ready');
        $this->getJson('/api/v1/data-exports/'.Str::ulid())->assertNotFound();
        $this->getJson('/api/v1/me/privacy')->assertOk()
            ->assertJsonPath('data.data_exports', 1)->assertJsonPath('data.latest_export.id', $id);

        $this->actingUser();
        $this->getJson("/api/v1/data-exports/$id")->assertNotFound()->assertJsonPath('error.code', 'RESOURCE_NOT_FOUND');
        $this->getJson('/api/v1/me/privacy')->assertOk()->assertJsonPath('data.latest_export', null);
    }

    public function test_signed_download_works_and_bad_links_are_refused(): void
    {
        $user = $this->actingUser();
        $id = $this->requestExport()->assertStatus(202)->json('data.export.id');

        $response = $this->getJson("/api/v1/data-exports/$id")->assertOk();
        $url = $response->json('data.export.download_url');
        $this->assertStringContainsString("/api/v1/data-exports/$id/download?expires=", $url);
        $this->assertStringNotContainsString('privacy-exports', json_encode($response->json()));
        // Each call makes a fresh link.
        $this->travel(2)->seconds();
        $this->assertNotSame($url, $this->getJson("/api/v1/data-exports/$id")->json('data.export.download_url'));

        // The link works without a login (it is opened in a browser) and sends the ZIP.
        $this->app['auth']->forgetGuards();
        $download = $this->get($url)->assertOk()->assertHeader('Content-Type', 'application/zip');
        $this->assertStringContainsString('attachment; filename=dhanode-data-export-', $download->headers->get('Content-Disposition'));
        $this->assertStringContainsString('no-store', $download->headers->get('Cache-Control'));
        $this->assertSame(Storage::disk('local')->get("privacy-exports/$id.zip"), $download->streamedContent());
        $this->assertDatabaseHas('audit_logs', ['user_id' => $user->id, 'event' => 'data_export.downloaded', 'auditable_id' => $id]);

        // The signature covers the path, so the same link also works when the proxy changes the scheme or host.
        $this->get(str_replace('http://localhost', 'https://app.dhanode.test', $url))->assertOk();

        // No signature, a changed signature, a changed expiry, another export id: all refused.
        $this->getJson("/api/v1/data-exports/$id/download")->assertForbidden();
        $this->getJson(substr($url, 0, -4).'0000')->assertForbidden();
        $this->getJson(preg_replace('/expires=\d+/', 'expires='.now()->addYear()->getTimestamp(), $url))->assertForbidden();
        $this->getJson(str_replace($id, (string) Str::ulid(), $url))->assertForbidden();

        // After 15 minutes the link itself is dead.
        $this->travel(16)->minutes();
        $this->getJson($url)->assertForbidden();
    }

    public function test_download_is_refused_when_the_export_is_not_ready_or_past_its_seven_days(): void
    {
        $user = $this->actingUser();
        $id = $this->requestExport()->assertStatus(202)->json('data.export.id');
        $link = fn (): string => URL::temporarySignedRoute('api.v1.data-exports.download', now()->addMinutes(5), ['export' => $id], false);

        $this->get($link())->assertOk();

        // Not ready.
        DB::table('data_exports')->where('public_id', $id)->update(['status' => 'processing']);
        $this->getJson($link())->assertNotFound();
        DB::table('data_exports')->where('public_id', $id)->update(['status' => 'ready']);

        // The requester was suspended.
        DB::table('users')->where('id', $user->id)->update(['status' => 'suspended']);
        $this->getJson($link())->assertNotFound();
        DB::table('users')->where('id', $user->id)->update(['status' => 'active']);

        // The file is gone: 404, and the answer never names a path.
        Storage::disk('local')->move("privacy-exports/$id.zip", 'kept.zip');
        $missing = $this->getJson($link())->assertNotFound();
        $this->assertStringNotContainsString('privacy-exports', $missing->getContent());
        Storage::disk('local')->move('kept.zip', "privacy-exports/$id.zip");

        // Past the 7 days: a correctly signed link is still refused, and the API offers no link.
        $this->travel(7)->days();
        $this->travel(1)->minutes();
        $this->getJson($link())->assertNotFound();
        Sanctum::actingAs($user);
        $this->getJson("/api/v1/data-exports/$id")->assertOk()
            ->assertJsonPath('data.export.status', 'expired')->assertJsonPath('data.export.download_url', null);
    }

    public function test_expiry_deletes_the_file_every_day_without_the_retention_switch(): void
    {
        config()->set('launch.retention_enabled', false);
        $this->actingUser();
        $old = $this->requestExport('old')->assertStatus(202)->json('data.export.id');
        $this->travel(3)->days();
        $new = $this->requestExport('new')->assertStatus(202)->json('data.export.id');
        // A stuck export, a file without a row and a work folder left by a killed build.
        $this->actingUser();
        Queue::fake();
        $stuck = $this->requestExport('stuck')->assertStatus(202)->json('data.export.id');
        Storage::disk('local')->put('privacy-exports/ORPHAN.zip', 'left behind');
        File::makeDirectory($this->workPath.'/LEFTOVER', 0700, true);

        $this->travel(4)->days();
        $this->travel(1)->hours();
        $this->artisan('privacy:prune-exports')->assertSuccessful();

        Storage::disk('local')->assertMissing("privacy-exports/$old.zip");
        $this->assertDatabaseHas('data_exports', ['public_id' => $old, 'status' => 'expired', 'file_path' => null]);
        Storage::disk('local')->assertExists("privacy-exports/$new.zip");
        $this->assertDatabaseHas('data_exports', ['public_id' => $new, 'status' => 'ready']);
        $this->assertDatabaseHas('data_exports', ['public_id' => $stuck, 'status' => 'failed', 'failure_reason' => DataExportService::FAILURE_TIMEOUT]);
        Storage::disk('local')->assertMissing('privacy-exports/ORPHAN.zip');
        $this->assertFalse(File::isDirectory($this->workPath.'/LEFTOVER'));

        // Running it again changes nothing.
        $this->artisan('privacy:prune-exports')->assertSuccessful();
        Storage::disk('local')->assertExists("privacy-exports/$new.zip");

        // It is scheduled daily, with no condition attached.
        $event = collect(app(Schedule::class)->events())->first(fn ($event) => str_contains($event->command, 'privacy:prune-exports'));
        $this->assertNotNull($event);
        $this->assertSame('45 3 * * *', $event->expression);
        $this->assertTrue($event->filtersPass($this->app));
    }

    public function test_retention_command_also_deletes_the_file_and_never_shortens_the_seven_days(): void
    {
        $this->actingUser();
        $id = $this->requestExport()->assertStatus(202)->json('data.export.id');
        // Requested 8 days ago, but finished late: its 7 days are not over yet.
        DB::table('data_exports')->where('public_id', $id)->update(['created_at' => now()->subDays(8), 'expires_at' => now()->addDay()]);

        $this->artisan('platform:retention', ['--execute' => true])->assertSuccessful();
        Storage::disk('local')->assertExists("privacy-exports/$id.zip");
        $this->assertDatabaseHas('data_exports', ['public_id' => $id, 'status' => 'ready']);

        DB::table('data_exports')->where('public_id', $id)->update(['expires_at' => now()->subMinute()]);
        $this->artisan('platform:retention')->assertSuccessful();
        Storage::disk('local')->assertExists("privacy-exports/$id.zip");

        $this->artisan('platform:retention', ['--execute' => true])->assertSuccessful();
        Storage::disk('local')->assertMissing("privacy-exports/$id.zip");
        $this->assertDatabaseHas('data_exports', ['public_id' => $id, 'status' => 'expired', 'file_path' => null]);
    }

    public function test_a_failing_build_is_marked_failed_and_leaves_no_partial_file(): void
    {
        $user = $this->actingUser(['email' => 'private-person@example.test']);
        $workPath = $this->workPath;
        $this->app->bind(DataExportBuilder::class, fn () => new class extends DataExportBuilder
        {
            public function build(User $user, array $businesses, string $workDir, bool $includeSecurityLog = false): string
            {
                file_put_contents($workDir.'/export.zip', 'half a file');
                Storage::disk('local')->put('privacy-exports/'.basename($workDir).'.zip', 'half a file');
                throw new RuntimeException('SQLSTATE: insert failed for private-person@example.test');
            }
        });

        $response = $this->requestExport()->assertStatus(202)->assertJsonPath('data.export.status', 'failed');
        $id = $response->json('data.export.id');

        $row = DB::table('data_exports')->where('public_id', $id)->first();
        $this->assertSame('failed', $row->status);
        $this->assertNull($row->file_path);
        $this->assertNull($row->expires_at);
        // A short neutral reason: never the error text, which can quote personal data.
        $this->assertSame(DataExportService::FAILURE_GENERAL, $row->failure_reason);
        $this->assertStringNotContainsString('private-person', (string) $row->failure_reason);
        $this->assertSame([], Storage::disk('local')->allFiles('privacy-exports'));
        $this->assertFalse(File::isDirectory($workPath.'/'.$id));

        $this->getJson("/api/v1/data-exports/$id")->assertOk()
            ->assertJsonPath('data.export.failure_reason', DataExportService::FAILURE_GENERAL)
            ->assertJsonPath('data.export.download_url', null);
        // A failed export does not block the next request.
        $this->app->forgetInstance(DataExportBuilder::class);
        $this->app->bind(DataExportBuilder::class);
        $this->app->forgetInstance(DataExportService::class);
        $this->requestExport('again')->assertStatus(202)->assertJsonPath('data.export.status', 'ready');
        $this->assertSame(2, DB::table('data_exports')->where('requested_by', $user->id)->count());
    }

    public function test_job_stopped_by_the_worker_and_exports_of_inactive_accounts_end_as_failed(): void
    {
        Queue::fake();
        $user = $this->actingUser();
        $first = $this->requestExport('one')->assertStatus(202)->json('data.export.id');
        $firstId = (int) DB::table('data_exports')->where('public_id', $first)->value('id');

        // The worker killed the job (time limit): failed() cleans up.
        DB::table('data_exports')->where('id', $firstId)->update(['status' => 'processing']);
        Storage::disk('local')->put("privacy-exports/$first.zip", 'half a file');
        (new BuildDataExport($firstId))->failed(new RuntimeException('timeout'));
        $this->assertDatabaseHas('data_exports', ['id' => $firstId, 'status' => 'failed', 'failure_reason' => DataExportService::FAILURE_TIMEOUT]);
        Storage::disk('local')->assertMissing("privacy-exports/$first.zip");

        // A job delivered a second time does nothing.
        app(DataExportService::class)->process($firstId);
        $this->assertDatabaseHas('data_exports', ['id' => $firstId, 'status' => 'failed']);

        // The account was closed before the job ran: nothing is built.
        $second = $this->requestExport('two')->assertStatus(202)->json('data.export.id');
        DB::table('users')->where('id', $user->id)->update(['status' => 'suspended']);
        app(DataExportService::class)->process((int) DB::table('data_exports')->where('public_id', $second)->value('id'));
        $this->assertDatabaseHas('data_exports', ['public_id' => $second, 'status' => 'failed', 'failure_reason' => DataExportService::FAILURE_ACCOUNT]);
        $this->assertSame([], Storage::disk('local')->allFiles('privacy-exports'));
    }

    // ---------------------------------------------------------------------------------------

    public function test_owner_chooses_whether_the_business_security_log_is_included(): void
    {
        $owner = $this->actingUser(['name' => 'Asha Owner']);
        $business = $this->makeBusiness($owner, 'Asha Bakery');
        $folder = 'business-'.$business['public_id'];
        DB::table('audit_logs')->insert([
            'business_id' => $business['id'], 'user_id' => $owner->id, 'event' => 'lead.updated',
            'auditable_type' => 'lead', 'auditable_id' => '1', 'new_values' => json_encode(['note' => self::SECRET.'-changed']),
            'ip_address' => '203.0.113.77', 'user_agent' => 'StaffPhone', 'created_at' => now(),
        ]);

        // Off by default.
        $off = $this->requestExport('key-off')->assertStatus(202)->assertJsonPath('data.export.include_security_log', false)->json('data.export.id');
        $this->assertArrayNotHasKey("$folder/security/audit_log.csv", $this->zipFiles(DataExport::query()->where('public_id', $off)->first()));

        // On when the owner turns it on: IP address included, changed values never.
        $on = $this->postJson('/api/v1/data-exports', ['include_security_log' => true], ['Idempotency-Key' => 'key-on'])
            ->assertStatus(202)->assertJsonPath('data.export.include_security_log', true)->json('data.export.id');
        $files = $this->zipFiles(DataExport::query()->where('public_id', $on)->first());
        $this->assertArrayHasKey("$folder/security/audit_log.csv", $files);
        $this->assertStringContainsString('203.0.113.77', $files["$folder/security/audit_log.csv"]);
        $this->assertStringContainsString('Asha Owner', $files["$folder/security/audit_log.csv"]);
        foreach ($files as $content) {
            $this->assertStringNotContainsString(self::SECRET.'-changed', $content);
        }

        // A user without a business cannot turn it on.
        $this->actingUser();
        $this->postJson('/api/v1/data-exports', ['include_security_log' => true], ['Idempotency-Key' => 'key-plain'])
            ->assertStatus(202)->assertJsonPath('data.export.include_security_log', false);
        $this->postJson('/api/v1/data-exports', ['include_security_log' => 'maybe'], ['Idempotency-Key' => 'key-bad'])->assertStatus(422);
    }

    private function requestExport(string $key = 'export-key')
    {
        return $this->postJson('/api/v1/data-exports', [], ['Idempotency-Key' => $key]);
    }

    private function actingUser(array $extra = []): User
    {
        $user = $this->makeUser($extra);
        Sanctum::actingAs($user);

        return $user;
    }

    private function makeUser(array $extra = []): User
    {
        $user = User::create(array_merge([
            'public_id' => (string) Str::ulid(), 'name' => 'Test Person', 'email' => Str::lower((string) Str::ulid()).'@example.test',
            'mobile_country_code' => '+91', 'mobile' => '98'.random_int(10000000, 99999999), 'timezone' => 'Asia/Kolkata',
            'platform_role' => 'user', 'status' => 'active', 'email_verified_at' => now(),
        ], $extra));
        // Written directly so the exact values can be searched for in the ZIP.
        DB::table('users')->where('id', $user->id)->update([
            'password' => self::SECRET.'-password-hash', 'remember_token' => self::SECRET.'-remember',
            'two_factor_secret' => self::SECRET.'-2fa', 'two_factor_recovery_codes' => self::SECRET.'-recovery', 'two_factor_confirmed_at' => now(),
        ]);

        return $user;
    }

    /** Personal rows, each with a secret planted in every column that can hold one. */
    private function personalRows(User $user): void
    {
        $now = now();
        $stamp = ['created_at' => $now, 'updated_at' => $now];
        DB::table('personal_access_tokens')->insert($stamp + ['tokenable_type' => User::class, 'tokenable_id' => $user->id, 'name' => 'app', 'token' => self::SECRET.'-pat-'.Str::random(8), 'abilities' => '["*"]']);
        DB::table('api_refresh_tokens')->insert($stamp + ['user_id' => $user->id, 'token_hash' => self::SECRET.'-refresh-'.Str::random(8), 'device_name' => 'phone', 'ip_address' => '203.0.113.9', 'expires_at' => $now->copy()->addDays(30)]);
        DB::table('user_sessions')->insert($stamp + ['user_id' => $user->id, 'token_id' => self::SECRET.'-session-'.Str::random(8), 'device_name' => 'Chrome on Mac', 'ip_address' => '203.0.113.9']);
        DB::table('user_devices')->insert($stamp + ['user_id' => $user->id, 'device_uuid' => (string) Str::uuid(), 'fcm_token' => self::SECRET.'-fcm-'.Str::random(8), 'platform' => 'android', 'notification_enabled' => true]);
        DB::table('otp_requests')->insert($stamp + ['public_id' => (string) Str::ulid(), 'user_id' => $user->id, 'channel' => 'email', 'destination' => $user->email, 'purpose' => 'login', 'otp_hash' => self::SECRET.'-otp']);
        DB::table('api_idempotency_keys')->insert($stamp + ['user_id' => $user->id, 'key' => self::SECRET.'-idem-'.Str::random(8), 'request_hash' => 'x', 'response_body' => json_encode(['body' => self::SECRET.'-body']), 'expires_at' => $now->copy()->addDay()]);
        DB::table('registration_profiles')->insert($stamp + ['user_id' => $user->id, 'organization_name' => 'Riya Studio', 'onboarding_step' => 3]);
        DB::table('user_ui_preferences')->insert($stamp + ['user_id' => $user->id, 'layout_density' => 'comfortable', 'sidebar_mode' => 'expanded', 'theme' => 'light']);
        DB::table('notifications')->insert($stamp + ['id' => (string) Str::uuid(), 'type' => 'lead', 'notifiable_type' => User::class, 'notifiable_id' => (string) $user->id, 'data' => json_encode(['title' => 'Hello', 'access_token' => self::SECRET.'-in-json'])]);
        DB::table('audit_logs')->insert(['user_id' => $user->id, 'event' => 'profile.updated', 'old_values' => json_encode(['note' => self::SECRET.'-old-value']), 'ip_address' => '203.0.113.9', 'created_at' => $now]);
    }

    /** A small business with CRM, chats and connections; every connection holds planted secrets. */
    private function makeBusiness(User $owner, string $name, ?User $staff = null): array
    {
        $now = now();
        $publicId = (string) Str::ulid();
        $leadName = 'Lead'.Str::upper(Str::random(8));
        $id = (int) DB::table('businesses')->insertGetId([
            'public_id' => $publicId, 'owner_user_id' => $owner->id, 'category_id' => DB::table('business_categories')->value('id'),
            'name' => $name, 'slug' => Str::slug($name).'-'.Str::lower(Str::random(6)), 'email' => 'hello@'.Str::slug($name).'.test',
            'pan_number_encrypted' => self::SECRET.'-pan', 'default_language_id' => DB::table('languages')->value('id'),
            'timezone' => 'Asia/Kolkata', 'currency_code' => 'INR', 'date_format' => 'd-m-Y', 'status' => 'active',
            'created_by' => $owner->id, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $stamp = ['created_at' => $now, 'updated_at' => $now];
        $scoped = ['business_id' => $id] + $stamp;
        $role = fn (string $code) => DB::table('roles')->where('code', $code)->value('id');

        // Team and set-up
        DB::table('business_user')->insert($scoped + ['user_id' => $owner->id, 'role_id' => $role('business_owner'), 'employment_status' => 'active', 'joined_at' => $now, 'is_primary' => true]);
        $branch = (int) DB::table('branches')->insertGetId($scoped + ['public_id' => (string) Str::ulid(), 'code' => 'HO', 'name' => $name.' Head Office', 'timezone' => 'Asia/Kolkata', 'status' => 'active', 'created_by' => $owner->id]);
        DB::table('business_settings')->insert($scoped + ['default_assignment_mode' => 'manual', 'settings' => json_encode(['greeting' => 'Namaste', 'provider' => ['api_key' => self::SECRET.'-nested-key', 'webhook_secret' => self::SECRET.'-nested']])]);
        DB::table('employee_invitations')->insert($scoped + ['public_id' => (string) Str::ulid(), 'name' => 'Invited Person', 'email' => 'invited@example.test', 'role_id' => $role('sales_employee'), 'invitation_token_hash' => self::SECRET.'-invite', 'invited_by' => $owner->id, 'expires_at' => $now->copy()->addDays(7), 'status' => 'pending']);
        if ($staff) {
            DB::table('business_user')->insert($scoped + ['user_id' => $staff->id, 'role_id' => $role('sales_employee'), 'employment_status' => 'active', 'joined_at' => $now, 'is_primary' => true]);
        }

        // CRM
        $status = DB::table('lead_statuses')->where('code', 'new')->value('id');
        $source = DB::table('lead_sources')->whereNull('business_id')->value('id')
            ?? DB::table('lead_sources')->insertGetId($stamp + ['business_id' => null, 'code' => 'manual', 'name' => 'Manual', 'source_type' => 'manual', 'is_system' => true, 'is_active' => true]);
        $pipeline = (int) DB::table('lead_pipelines')->insertGetId($scoped + ['public_id' => (string) Str::ulid(), 'name' => 'Sales', 'is_default' => true, 'status' => 'active']);
        $stage = (int) DB::table('lead_pipeline_stages')->insertGetId($stamp + ['pipeline_id' => $pipeline, 'lead_status_id' => $status, 'name' => 'New', 'code' => 'new', 'sort_order' => 1, 'win_probability' => 0, 'is_won' => false, 'is_lost' => false]);
        $customer = (int) DB::table('customers')->insertGetId($scoped + ['public_id' => (string) Str::ulid(), 'first_name' => $leadName, 'email' => Str::lower($leadName).'@customer.test', 'mobile_country_code' => '+91', 'mobile' => '9000000001', 'lifecycle_status' => 'active']);
        $lead = (int) DB::table('leads')->insertGetId($scoped + ['public_id' => (string) Str::ulid(), 'branch_id' => $branch, 'pipeline_id' => $pipeline, 'stage_id' => $stage, 'status_id' => $status, 'source_id' => $source, 'customer_id' => $customer, 'created_by' => $owner->id, 'first_name' => $leadName, 'company_name' => '=HYPERLINK("http://bad.test","click")', 'mobile_country_code' => '+91', 'mobile' => '9000000001', 'requirement' => 'Wants a quote', 'currency' => 'INR', 'priority' => 'NORMAL', 'ai_score' => 50, 'final_score' => 50]);
        DB::table('lead_activities')->insert($scoped + ['public_id' => (string) Str::ulid(), 'lead_id' => $lead, 'actor_user_id' => $owner->id, 'activity_type' => 'created', 'subject' => 'Lead created']);
        $tag = (int) DB::table('lead_tags')->insertGetId($scoped + ['name' => 'Hot', 'color' => '#ff0000']);
        DB::table('lead_tag')->insert(['lead_id' => $lead, 'tag_id' => $tag]);
        $form = (int) DB::table('feedback_forms')->insertGetId($scoped + ['name' => 'After service', 'trigger_type' => 'manual', 'questions' => json_encode([])]);
        DB::table('feedback_requests')->insert($scoped + ['public_id' => (string) Str::ulid(), 'customer_id' => $customer, 'feedback_form_id' => $form, 'token_hash' => self::SECRET.'-feedback', 'channel' => 'whatsapp', 'status' => 'pending']);

        // WhatsApp
        $account = (int) DB::table('whatsapp_accounts')->insertGetId($scoped + ['public_id' => (string) Str::ulid(), 'provider' => 'evolution', 'waba_id' => 'waba-'.$publicId, 'phone_number_id' => 'phone-'.$publicId, 'display_phone_number' => '919999900000', 'business_account_name' => $name.' WhatsApp', 'access_token_encrypted' => self::SECRET.'-wa-token', 'webhook_secret_encrypted' => self::SECRET.'-wa-hook', 'connection_status' => 'connected', 'connected_by' => $owner->id, 'connected_at' => $now, 'settings' => json_encode(['instance_name' => 'x', 'apikey' => self::SECRET.'-wa-settings'])]);
        $contact = (int) DB::table('whatsapp_contacts')->insertGetId($scoped + ['whatsapp_account_id' => $account, 'customer_id' => $customer, 'lead_id' => $lead, 'wa_id' => '919000000001', 'profile_name' => $leadName, 'mobile' => '919000000001', 'is_blocked' => false]);
        $conversation = (int) DB::table('whatsapp_conversations')->insertGetId($scoped + ['public_id' => (string) Str::ulid(), 'whatsapp_account_id' => $account, 'whatsapp_contact_id' => $contact, 'customer_id' => $customer, 'lead_id' => $lead, 'status' => 'open', 'handling_mode' => 'human', 'ai_enabled' => false]);
        DB::table('whatsapp_messages')->insert($scoped + ['public_id' => (string) Str::ulid(), 'conversation_id' => $conversation, 'whatsapp_account_id' => $account, 'provider_message_id' => 'in-'.$id, 'direction' => 'inbound', 'sender_type' => 'customer', 'message_type' => 'text', 'text_body' => 'Hi, this is '.$leadName, 'status' => 'received', 'provider_payload' => json_encode(['apikey' => self::SECRET.'-payload'])]);
        DB::table('whatsapp_messages')->insert($scoped + ['public_id' => (string) Str::ulid(), 'conversation_id' => $conversation, 'whatsapp_account_id' => $account, 'provider_message_id' => 'out-'.$id, 'direction' => 'outbound', 'sender_type' => 'user', 'sender_user_id' => $owner->id, 'message_type' => 'image', 'media_url' => '/storage/whatsapp/'.self::SECRET.'/pic.jpg', 'status' => 'sent']);
        DB::table('whatsapp_webhook_events')->insert($stamp + ['provider' => 'evolution', 'event_id' => hash('sha256', $publicId), 'phone_number_id' => 'phone-'.$publicId, 'event_type' => 'messages.upsert', 'signature_valid' => true, 'payload' => json_encode(['apikey' => self::SECRET.'-webhook-event', 'instance' => 'x']), 'processing_status' => 'processed', 'attempts' => 1]);

        // Connections: every one of these holds a key that must never be exported.
        DB::table('social_accounts')->insert($scoped + ['public_id' => (string) Str::ulid(), 'provider' => 'facebook', 'provider_account_id' => 'fb-'.$id, 'account_name' => $name.' Page', 'access_token_encrypted' => self::SECRET.'-fb', 'status' => 'connected', 'connected_by' => $owner->id, 'metadata' => json_encode(['page_token' => self::SECRET.'-fb-meta'])]);
        DB::table('integration_connections')->insert($scoped + ['public_id' => (string) Str::ulid(), 'provider' => 'sheets', 'connection_name' => 'Sheets', 'credentials_encrypted' => self::SECRET.'-creds', 'status' => 'connected', 'connected_by' => $owner->id, 'settings' => json_encode(['key' => self::SECRET.'-settings'])]);
        DB::table('youtube_connections')->insert($scoped + ['user_id' => $owner->id, 'channel_id' => 'UC'.$id, 'channel_title' => $name.' Channel', 'access_token' => self::SECRET.'-yt-access', 'refresh_token' => self::SECRET.'-yt-refresh', 'status' => 'connected']);
        DB::table('msgking_integrations')->insert($scoped + ['read_api_key_encrypted' => self::SECRET.'-mk-read', 'reply_api_key_encrypted' => self::SECRET.'-mk-reply', 'webhook_secret_encrypted' => self::SECRET.'-mk-hook', 'status' => 'active']);
        DB::table('webhook_endpoints')->insert($scoped + ['name' => 'CRM hook', 'url' => 'https://hooks.example.test/in', 'secret_encrypted' => self::SECRET.'-endpoint', 'events' => json_encode(['lead.created']), 'is_active' => true]);
        $provider = DB::table('ai_providers')->value('id');
        DB::table('ai_provider_credentials')->insert($scoped + ['provider_id' => $provider, 'credential_name' => 'Own key', 'credentials_encrypted' => self::SECRET.'-ai', 'status' => 'active', 'created_by' => $owner->id]);

        // Billing and support
        $order = (int) DB::table('orders')->insertGetId($scoped + ['public_id' => (string) Str::ulid(), 'user_id' => $owner->id, 'order_number' => 'ORD-'.$id, 'order_type' => 'credits', 'subtotal_minor' => 100000, 'tax_minor' => 18000, 'discount_minor' => 0, 'total_minor' => 118000, 'currency' => 'INR', 'status' => 'paid']);
        DB::table('payments')->insert($scoped + ['public_id' => (string) Str::ulid(), 'order_id' => $order, 'provider' => 'instamojo', 'provider_payment_id' => 'MOJO'.$id, 'amount_minor' => 118000, 'currency' => 'INR', 'status' => 'paid', 'provider_payload' => json_encode(['mac' => self::SECRET.'-gateway'])]);
        $ticket = (int) DB::table('support_tickets')->insertGetId($scoped + ['public_id' => (string) Str::ulid(), 'user_id' => $owner->id, 'ticket_number' => 'T-'.$id, 'category' => 'billing', 'subject' => 'Billing question', 'description' => 'Please help', 'priority' => 'normal', 'status' => 'open']);
        DB::table('support_ticket_messages')->insert($stamp + ['ticket_id' => $ticket, 'sender_user_id' => $owner->id, 'message' => 'Please help with billing', 'is_internal' => false]);
        DB::table('support_ticket_messages')->insert($stamp + ['ticket_id' => $ticket, 'sender_user_id' => $owner->id, 'message' => 'internal note about this customer', 'is_internal' => true]);

        return ['id' => $id, 'public_id' => $publicId, 'lead_name' => $leadName];
    }

    /** @return array<string, string> entry name => contents */
    private function zipFiles(DataExport $export): array
    {
        $this->assertSame('ready', $export->status);
        Storage::disk('local')->assertExists($export->file_path);
        $zip = new ZipArchive;
        $this->assertTrue($zip->open(Storage::disk('local')->path($export->file_path)));
        $files = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $files[$zip->getNameIndex($i)] = (string) $zip->getFromIndex($i);
        }
        $zip->close();

        return $files;
    }
}
