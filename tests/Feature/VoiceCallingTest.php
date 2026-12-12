<?php

namespace Tests\Feature;

use App\Jobs\SendObdBatch;
use App\Models\User;
use App\Services\Voice\ObdAudio;
use App\Services\Voice\ObdGateway;
use App\Services\Voice\ObdReports;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class VoiceCallingTest extends TestCase
{
    use RefreshDatabase;

    private string $business;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('public');
        Http::preventStrayRequests();
        Queue::fake();
        config(['obd.key' => 'test-key', 'obd.username' => 'test-user',
            'obd.push_url' => 'https://v.hspsms.com/api/confirmed-test-push', 'obd.webhook_secret' => 'test-secret']);
        $this->owner = User::create(['public_id' => (string) Str::ulid(), 'name' => 'Voice owner',
            'email' => 'voice-owner@example.test', 'mobile_country_code' => '+91', 'timezone' => 'Asia/Kolkata',
            'platform_role' => 'user', 'status' => 'active']);
        Sanctum::actingAs($this->owner);
        $category = DB::table('business_categories')->where('is_active', true)->first();
        $this->business = $this->postJson('/api/v1/businesses', ['name' => 'Voice Test',
            'category_public_id' => $category->public_id, 'language_code' => 'en'])->assertCreated()->json('data.public_id');
    }

    private function path(string $suffix = ''): string
    {
        return "/api/v1/businesses/{$this->business}/voice-calling{$suffix}";
    }

    private function template(bool $approve = true): string
    {
        $this->mock(ObdAudio::class)->shouldReceive('duration')->andReturn(20.0);
        $id = $this->postJson($this->path('/templates'), ['name' => 'Greeting',
            'audio' => UploadedFile::fake()->create('greeting.wav', 10, 'audio/wav')])
            ->assertCreated()->json('data.public_id');
        if ($approve) {
            $this->postJson($this->path("/templates/$id/review"), ['status' => 'approved'])->assertOk();
        }

        return $id;
    }

    private function campaign(): string
    {
        return $this->postJson($this->path('/campaigns'), ['name' => 'Campaign', 'template_id' => $this->template(),
            'is_dtmf' => true, 'start_date' => now()->toDateString(), 'end_date' => now()->addDay()->toDateString(),
            'start_time' => '12:00:00', 'additional_params' => ['source' => 'dhanode']])->assertCreated()->json('data.public_id');
    }

    public function test_template_review_and_registration_match_the_documented_payload(): void
    {
        Http::fake(['https://v.hspsms.com/*' => Http::response(['code' => 200, 'status' => 'success', 'data' => ['campaign_id' => 'provider-1']])]);
        $id = $this->campaign();
        $this->postJson($this->path("/campaigns/$id/register"))->assertOk()->assertJsonPath('data.provider_campaign_id', 'provider-1');
        $this->postJson($this->path("/campaigns/$id/register"))->assertOk();
        Http::assertSentCount(1);
        Http::assertSent(fn ($r) => $r->hasHeader('api-key', 'test-key') && $r['username'] === 'test-user'
            && $r['is_dtmf'] === 1 && str_ends_with($r['audio_path'], '.wav') && $r['start_time'] === '12:00:00'
            && $r['additional_params']['source'] === 'dhanode');
    }

    public function test_501_recipients_are_batched_and_repeated_submission_is_idempotent(): void
    {
        $id = $this->campaign();
        DB::table('obd_campaigns')->where('public_id', $id)->update(['status' => 'ready', 'provider_campaign_id' => 'provider-1']);
        $numbers = array_map(fn ($i) => (string) (9000000000 + $i), range(1, 501));
        $payload = ['numbers' => implode(',', $numbers).',+91'.$numbers[0], 'request_key' => (string) Str::uuid(), 'consent_confirmed' => true];
        $batch = $this->postJson($this->path("/campaigns/$id/push"), $payload)->assertAccepted()->json('data.id');
        $this->postJson($this->path("/campaigns/$id/push"), $payload)->assertAccepted()->assertJsonPath('data.id', $batch);
        $this->assertDatabaseCount('obd_recipients', 501);
        Http::fake(function ($r) {
            $numbers = explode(',', $r['numbers']);
            $this->assertLessThanOrEqual(500, count($numbers));

            return Http::response(['code' => 200, 'status' => 'success', 'data' => array_map(fn ($n) => ['mobile' => $n, 'tracking_id' => 'track-'.$n], $numbers)]);
        });
        (new SendObdBatch($batch))->handle(app(ObdGateway::class), app(ObdReports::class));
        $this->assertSame(500, DB::table('obd_recipients')->where('status', 'accepted')->count());
        $this->assertDatabaseHas('obd_batches', ['id' => $batch, 'status' => 'queued']);
        (new SendObdBatch($batch))->handle(app(ObdGateway::class), app(ObdReports::class));
        (new SendObdBatch($batch))->handle(app(ObdGateway::class), app(ObdReports::class));
        Http::assertSentCount(2);
        $this->assertSame(501, DB::table('obd_recipients')->where('status', 'accepted')->count());
    }

    public function test_authenticated_dlr_is_deduplicated_and_updates_reports(): void
    {
        $id = $this->campaign();
        $campaign = DB::table('obd_campaigns')->where('public_id', $id)->first();
        DB::table('obd_campaigns')->where('id', $campaign->id)->update(['status' => 'ready', 'provider_campaign_id' => 'provider-1']);
        $batch = $this->postJson($this->path("/campaigns/$id/push"), ['numbers' => '9000000001', 'request_key' => (string) Str::uuid(), 'consent_confirmed' => true])->assertAccepted()->json('data.id');
        $report = ['phone' => '919000000001', 'tracking_id' => 'track-1', 'campaign_id' => 'provider-1',
            'customer_status' => 'ANSWERED', 'user_input' => '1', 'bill_sec' => 30, 'total_credit' => '1.5', 'source' => 'dhanode',
            'call_time' => now()->format('Y-m-d H:i:s'), 'customer_answer_time' => now()->format('Y-m-d H:i:s'), 'hangup_time' => now()->addSeconds(30)->format('Y-m-d H:i:s')];
        $this->postJson('/api/v1/webhooks/obd', $report)->assertForbidden();
        // A callback arriving before the push response must be replayed later.
        $this->postJson('/api/v1/webhooks/obd', $report, ['X-OBD-Secret' => 'test-secret'])->assertOk();
        DB::table('obd_recipients')->where('batch_id', $batch)->update(['tracking_id' => 'track-1', 'status' => 'accepted']);
        app(ObdReports::class)->reconcile($campaign->id);
        $this->postJson('/api/v1/webhooks/obd', $report, ['X-OBD-Secret' => 'test-secret'])->assertOk();
        $this->assertDatabaseCount('obd_dlr_events', 1);
        $this->assertSame('dhanode', json_decode(DB::table('obd_recipients')->where('batch_id', $batch)->value('additional_params'), true)['source']);
        $this->getJson($this->path('/reports'))->assertOk()->assertJsonPath('data.data.0.user_input', '1')->assertJsonPath('data.data.0.status', 'reported');
        $this->getJson($this->path())->assertOk()->assertJsonPath('data.stats.answered', 1);
        $this->get($this->path('/reports/export'))->assertOk()->assertDownload('voice-call-reports.csv');
    }

    public function test_missing_configuration_blocks_provider_requests_and_hides_credentials(): void
    {
        config(['obd.username' => null]);
        $id = $this->campaign();
        $this->postJson($this->path("/campaigns/$id/register"))->assertUnprocessable();
        $response = $this->getJson($this->path())->assertOk()->assertJsonPath('data.configured', false);
        $this->assertStringNotContainsString('test-key', $response->getContent());
        Http::assertNothingSent();
    }

    public function test_unapproved_template_cannot_be_used_and_other_business_is_denied(): void
    {
        $template = $this->template(false);
        $this->postJson($this->path('/campaigns'), ['name' => 'Blocked', 'template_id' => $template,
            'is_dtmf' => false, 'start_date' => now()->toDateString(), 'end_date' => now()->toDateString(), 'start_time' => '12:00:00'])->assertUnprocessable();
        $other = User::create(['public_id' => (string) Str::ulid(), 'name' => 'Other', 'email' => 'other-voice@example.test',
            'mobile_country_code' => '+91', 'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active']);
        Sanctum::actingAs($other);
        $this->getJson($this->path('/templates'))->assertForbidden();
        $this->getJson($this->path('/reports'))->assertForbidden();
    }

    public function test_queued_batch_can_be_cancelled_without_sending_calls(): void
    {
        $id = $this->campaign();
        DB::table('obd_campaigns')->where('public_id', $id)->update(['status' => 'ready', 'provider_campaign_id' => 'provider-1']);
        $batch = $this->postJson($this->path("/campaigns/$id/push"), ['numbers' => '9000000001', 'request_key' => (string) Str::uuid(), 'consent_confirmed' => true])->assertAccepted()->json('data');
        $this->postJson($this->path("/campaigns/$id/batches/{$batch['public_id']}/cancel"))->assertOk();
        (new SendObdBatch($batch['id']))->handle(app(ObdGateway::class), app(ObdReports::class));
        Http::assertNothingSent();
    }

    public function test_employee_sees_only_own_assigned_branch_campaigns_and_cannot_self_approve_with_manage(): void
    {
        $ownerCampaign = $this->campaign();
        $this->postJson("/api/v1/businesses/{$this->business}/branches", ['name' => 'Voice branch'])->assertCreated();
        $businessId = DB::table('businesses')->where('public_id', $this->business)->value('id');
        $branch = DB::table('branches')->where('business_id', $businessId)->first();
        $this->assertNotNull($branch);
        $copy = (array) $branch;
        unset($copy['id']);
        $copy['public_id'] = (string) Str::ulid();
        $copy['code'] = 'VOICE-OTHER';
        $otherBranch = DB::table('branches')->insertGetId($copy);
        $employee = User::create(['public_id' => (string) Str::ulid(), 'name' => 'Voice employee', 'email' => 'voice-agent@example.test',
            'mobile_country_code' => '+91', 'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active']);
        $role = DB::table('roles')->insertGetId(['business_id' => $businessId, 'code' => 'voice_test_role', 'name' => 'Voice agent', 'scope_type' => 'business', 'is_system' => false]);
        DB::table('permission_role')->insert(['role_id' => $role, 'permission_id' => DB::table('permissions')->where('code', 'voice.manage')->value('id')]);
        $membership = DB::table('business_user')->insertGetId(['business_id' => $businessId, 'user_id' => $employee->id, 'role_id' => $role, 'employment_status' => 'active']);
        DB::table('branch_user')->insert(['branch_id' => $branch->id, 'user_id' => $employee->id, 'business_user_id' => $membership]);
        $campaign = (array) DB::table('obd_campaigns')->where('public_id', $ownerCampaign)->first();
        unset($campaign['id']);
        $campaign['created_by'] = $employee->id;
        $campaign['branch_id'] = $branch->id;
        $campaign['public_id'] = (string) Str::ulid();
        DB::table('obd_campaigns')->insert($campaign);
        $campaign['branch_id'] = $otherBranch;
        $campaign['public_id'] = (string) Str::ulid();
        DB::table('obd_campaigns')->insert($campaign);
        Sanctum::actingAs($employee);
        $this->getJson($this->path('/campaigns'))->assertOk()->assertJsonCount(1, 'data.data');
        $this->getJson($this->path())->assertOk()->assertJsonPath('data.can_approve', false);
        $this->postJson($this->path("/campaigns/$ownerCampaign/register"))->assertNotFound();
        $this->withHeader('X-Branch-Id', $copy['public_id'])->getJson($this->path('/reports'))->assertForbidden();
    }

    public function test_uncertain_provider_response_is_not_automatically_sent_again(): void
    {
        $id = $this->campaign();
        DB::table('obd_campaigns')->where('public_id', $id)->update(['status' => 'ready', 'provider_campaign_id' => 'provider-1']);
        $batch = $this->postJson($this->path("/campaigns/$id/push"), ['numbers' => '9000000001', 'request_key' => (string) Str::uuid(), 'consent_confirmed' => true])->assertAccepted()->json('data.id');
        Http::fake(['https://v.hspsms.com/*' => Http::response([], 502)]);
        (new SendObdBatch($batch))->handle(app(ObdGateway::class), app(ObdReports::class));
        (new SendObdBatch($batch))->handle(app(ObdGateway::class), app(ObdReports::class));
        Http::assertSentCount(1);
        $this->assertDatabaseHas('obd_batches', ['id' => $batch, 'status' => 'needs_review']);
        $this->assertDatabaseHas('obd_recipients', ['batch_id' => $batch, 'status' => 'unknown']);
    }

    public function test_cancelling_remaining_queue_preserves_already_accepted_calls(): void
    {
        $id = $this->campaign();
        DB::table('obd_campaigns')->where('public_id', $id)->update(['status' => 'ready', 'provider_campaign_id' => 'provider-1']);
        $batch = $this->postJson($this->path("/campaigns/$id/push"), ['numbers' => '9000000001,9000000002', 'request_key' => (string) Str::uuid(), 'consent_confirmed' => true])->assertAccepted()->json('data');
        DB::table('obd_recipients')->where('batch_id', $batch['id'])->where('phone', '9000000001')->update(['status' => 'accepted', 'tracking_id' => 'accepted-before-cancel']);
        $this->postJson($this->path("/campaigns/$id/batches/{$batch['public_id']}/cancel"))->assertOk();
        $this->assertDatabaseHas('obd_recipients', ['batch_id' => $batch['id'], 'phone' => '9000000001', 'status' => 'accepted']);
        $this->assertDatabaseHas('obd_recipients', ['batch_id' => $batch['id'], 'phone' => '9000000002', 'status' => 'cancelled']);
    }
}
