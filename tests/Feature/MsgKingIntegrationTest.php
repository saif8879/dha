<?php

namespace Tests\Feature;

use App\Jobs\LaunchMsgKingBulkCampaign;
use App\Jobs\SendMsgKingBulkRecipient;
use App\Models\MsgKingBulkCampaign;
use App\Models\MsgKingIntegration;
use App\Models\User;
use App\Services\WhatsApp\MsgKingApiGateway;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class MsgKingIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Http::preventStrayRequests();
        config()->set('services.msgking.business_public_id', '');
        config()->set('services.msgking.access_key', null);
        config()->set('services.msgking.webhook_secret', null);
        config()->set('services.msgking.base_url', 'https://msgking.test/api/v1');
        config()->set('services.msgking.read_key', 'read-secret');
        config()->set('services.msgking.reply_key', 'reply-secret');
        config()->set('services.msgking.allowed_waba_ids', ['waba-1']);
    }

    public function test_gateway_uses_server_side_keys_idempotency_and_waba_scope(): void
    {
        [$owner, $business] = $this->tenant();
        $this->integration($business, ['waba-1']);
        Http::fake(['msgking.test/api/v1/messages/send' => Http::response(['message_id' => 'provider-1'])]);

        $response = app(MsgKingApiGateway::class)->sendMessage($business, 'waba-1', '919876543210', 'Hello', 'idem-1');
        $this->assertSame('provider-1', $response['message_id']);
        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer reply-secret')
            && $request->hasHeader('Idempotency-Key', 'idem-1')
            && $request['waba_id'] === 'waba-1');

        $this->expectException(RuntimeException::class);
        app(MsgKingApiGateway::class)->sendMessage($business, 'other-waba', '919876543210', 'Hello', 'idem-2');
    }

    public function test_owner_can_queue_a_normalized_bulk_campaign(): void
    {
        Queue::fake();
        [$owner, $business] = $this->tenant();
        $this->integration($business, ['waba-1']);

        $response = $this->actingAs($owner)->withSession(['active_business_id' => $business])->post('/admin/whatsapp/msgking/bulk', [
            'name' => 'September customers',
            'waba_id' => 'waba-1',
            'message' => 'Your requested update is ready.',
            'recipients' => "9876543210\n919812345678\n9876543210",
            'consent_confirmed' => '1',
            'session_confirmed' => '1',
        ]);

        $campaign = DB::table('msgking_bulk_campaigns')->where('business_id', $business)->first();
        $response->assertRedirect(route('admin.whatsapp.msgking.campaign', $campaign->public_id));
        $this->assertSame(2, $campaign->total_recipients);
        $this->assertDatabaseHas('msgking_bulk_recipients', ['campaign_id' => $campaign->id, 'phone_number' => '919876543210']);
        Queue::assertPushed(LaunchMsgKingBulkCampaign::class, fn ($job) => $job->campaignId === $campaign->id);
    }

    public function test_signed_webhook_is_deduplicated_and_bad_signature_is_rejected(): void
    {
        [, $business] = $this->tenant();
        $this->integration($business, ['waba-1']);
        $payload = json_encode(['event' => 'message.status', 'waba_id' => 'waba-1', 'data' => ['message_id' => 'provider-1', 'status' => 'delivered']], JSON_UNESCAPED_SLASHES);
        $timestamp = (string) now()->timestamp;
        $signature = hash_hmac('sha256', $timestamp.'.'.$payload, 'webhook-secret-123456');
        $server = [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_MESSAGEKING_EVENT_ID' => 'event-1',
            'HTTP_X_MESSAGEKING_TIMESTAMP' => $timestamp,
            'HTTP_X_MESSAGEKING_SIGNATURE' => $signature,
        ];

        $this->call('POST', '/api/v1/webhooks/msgking', [], [], [], $server, $payload)->assertOk()->assertJson(['received' => true]);
        $this->call('POST', '/api/v1/webhooks/msgking', [], [], [], $server, $payload)->assertOk();
        $this->assertSame(1, DB::table('msgking_webhook_events')->where('event_id', 'event-1')->count());

        $server['HTTP_X_MESSAGEKING_EVENT_ID'] = 'event-2';
        $server['HTTP_X_MESSAGEKING_SIGNATURE'] = str_repeat('0', 64);
        $this->call('POST', '/api/v1/webhooks/msgking', [], [], [], $server, $payload)->assertUnauthorized();
    }

    public function test_direct_send_creates_a_recipient_level_audit_record(): void
    {
        [$owner, $business] = $this->tenant();
        $this->integration($business, ['waba-1']);
        Http::fake(['msgking.test/api/v1/messages/send' => Http::response(['message_id' => 'direct-provider-1'])]);

        $this->actingAs($owner)->withSession(['active_business_id' => $business])->post('/admin/whatsapp/msgking/send', [
            'waba_id' => 'waba-1',
            'to' => '9876543210',
            'message' => 'Hello from the direct composer.',
            'session_confirmed' => '1',
        ])->assertRedirect(route('admin.whatsapp.msgking', ['tab' => 'send', 'waba_id' => 'waba-1']));

        $this->assertDatabaseHas('msgking_bulk_campaigns', ['business_id' => $business, 'status' => 'completed', 'sent_count' => 1]);
        $this->assertDatabaseHas('msgking_bulk_recipients', ['phone_number' => '919876543210', 'provider_message_id' => 'direct-provider-1', 'status' => 'sent']);
    }

    public function test_dashboard_only_requests_assigned_waba_reports(): void
    {
        [$owner, $business] = $this->tenant();
        $this->integration($business, ['waba-1']);
        Http::fake([
            'msgking.test/api/v1/wabas' => Http::response(['data' => [['id' => 'waba-1', 'name' => 'Primary'], ['id' => 'waba-2', 'name' => 'Other']]]),
            'msgking.test/api/v1/campaigns*' => Http::response(['data' => [['name' => 'Launch', 'status' => 'completed', 'sent' => 12]]]),
        ]);

        $this->actingAs($owner)->withSession(['active_business_id' => $business])
            ->get('/admin/whatsapp/msgking?tab=overview&waba_id=waba-1')
            ->assertOk()
            ->assertSee('WhatsApp Broadcast')
            ->assertSee('Launch')
            ->assertDontSee('Other');
        Http::assertSent(fn ($request) => ! str_contains($request->url(), '/campaigns') || str_contains($request->url(), 'waba_id=waba-1'));
    }

    public function test_settings_ui_is_hidden_when_credentials_are_environment_managed(): void
    {
        [$owner, $business] = $this->tenant();
        Http::fake(['msgking.test/api/v1/wabas' => Http::response(['data' => [['id' => 'waba-1', 'name' => 'Primary']]])]);

        $this->actingAs($owner)->withSession(['active_business_id' => $business])
            ->get('/admin/whatsapp/msgking?tab=settings')
            ->assertOk()
            ->assertSee('WhatsApp Broadcast')
            ->assertDontSee('Secure API connection')
            ->assertDontSee('Read API key');

        $this->actingAs($owner)->withSession(['active_business_id' => $business])
            ->post('/admin/whatsapp/msgking/settings', [])->assertNotFound();
    }

    public function test_mobile_api_returns_the_scoped_workspace_and_dynamic_navigation(): void
    {
        [$owner, $business] = $this->tenant();
        $businessPublicId = DB::table('businesses')->where('id', $business)->value('public_id');
        $this->integration($business, ['waba-1']);
        Http::fake([
            'msgking.test/api/v1/wabas' => Http::response(['data' => [['id' => 'waba-1', 'name' => 'Primary'], ['id' => 'waba-2', 'name' => 'Other']]]),
            'msgking.test/api/v1/campaigns*' => Http::response(['data' => []]),
        ]);
        $token = $owner->createToken('mobile')->plainTextToken;

        $this->withToken($token)->withHeader('X-Business-Id', $businessPublicId)
            ->getJson("/api/v1/businesses/$businessPublicId/msgking")
            ->assertOk()->assertJsonPath('data.configured', true)
            ->assertJsonPath('data.can_manage', true)
            ->assertJsonCount(1, 'data.wabas')
            ->assertJsonPath('data.wabas.0.id', 'waba-1');
        $this->withToken($token)->withHeader('X-Business-Id', $businessPublicId)
            ->getJson('/api/v1/me/navigation')->assertOk()
            ->assertJsonFragment(['code' => 'more_msgking', 'route' => '/whatsapp/msgking']);
    }

    public function test_mobile_overview_loads_reports_for_the_selected_allowed_waba(): void
    {
        [$owner, $business] = $this->tenant();
        config()->set('services.msgking.allowed_waba_ids', ['waba-1', 'waba-2']);
        $businessPublicId = DB::table('businesses')->where('id', $business)->value('public_id');
        $this->integration($business, ['waba-1', 'waba-2']);
        Http::fake([
            'msgking.test/api/v1/wabas' => Http::response(['data' => [
                ['id' => 'waba-1', 'name' => 'Primary'],
                ['id' => 'waba-2', 'name' => 'Secondary'],
            ]]),
            'msgking.test/api/v1/campaigns*' => Http::response(['data' => [
                ['name' => 'Selected account report', 'status' => 'completed'],
            ]]),
        ]);
        $token = $owner->createToken('mobile')->plainTextToken;

        $this->withToken($token)->withHeader('X-Business-Id', $businessPublicId)
            ->getJson("/api/v1/businesses/$businessPublicId/msgking?waba_id=waba-2")
            ->assertOk()
            ->assertJsonPath('data.selected_waba_id', 'waba-2')
            ->assertJsonPath('data.provider_campaigns.0.name', 'Selected account report');

        Http::assertSent(fn ($request) => ! str_contains($request->url(), '/campaigns')
            || str_contains($request->url(), 'waba_id=waba-2'));

        $this->withToken($token)->withHeader('X-Business-Id', $businessPublicId)
            ->getJson("/api/v1/businesses/$businessPublicId/msgking?waba_id=not-assigned")
            ->assertForbidden()
            ->assertJsonPath('error.code', 'WABA_ACCESS_DENIED');
    }

    public function test_mobile_employee_with_view_permission_cannot_send(): void
    {
        [, $business] = $this->tenant();
        $businessPublicId = DB::table('businesses')->where('id', $business)->value('public_id');
        $employee = User::create(['public_id' => (string) Str::ulid(), 'name' => 'Employee', 'email' => Str::lower((string) Str::ulid()).'@example.test', 'mobile_country_code' => '+91', 'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active']);
        DB::table('business_user')->insert(['business_id' => $business, 'user_id' => $employee->id, 'role_id' => DB::table('roles')->where('code', 'sales_employee')->value('id'), 'employment_status' => 'active', 'joined_at' => now(), 'is_primary' => true, 'created_at' => now(), 'updated_at' => now()]);
        $this->integration($business, ['waba-1']);
        $token = $employee->createToken('mobile')->plainTextToken;

        $this->withToken($token)->withHeader('X-Business-Id', $businessPublicId)
            ->postJson("/api/v1/businesses/$businessPublicId/msgking/send", [
                'waba_id' => 'waba-1', 'to' => '9876543210', 'message' => 'Blocked', 'session_confirmed' => true,
            ])->assertForbidden()->assertJsonPath('error.code', 'ROLE_PERMISSION_DENIED');
        Http::assertNothingSent();
    }

    public function test_mobile_campaign_audit_can_be_exported_as_csv(): void
    {
        [$owner, $business] = $this->tenant();
        $businessPublicId = DB::table('businesses')->where('id', $business)->value('public_id');
        $this->integration($business, ['waba-1']);
        $campaignId = DB::table('msgking_bulk_campaigns')->insertGetId([
            'public_id' => 'mobile-export-1', 'business_id' => $business,
            'created_by' => $owner->id, 'waba_id' => 'waba-1', 'name' => 'Mobile export',
            'message_body' => 'Hello', 'status' => 'completed', 'total_recipients' => 1,
            'sent_count' => 1, 'scheduled_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('msgking_bulk_recipients')->insert([
            'campaign_id' => $campaignId, 'phone_number' => '919876543210', 'status' => 'sent',
            'attempts' => 1, 'idempotency_key' => 'mobile-export-key',
            'provider_message_id' => 'provider-export-1', 'sent_at' => now(),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $token = $owner->createToken('mobile')->plainTextToken;

        $this->assertDatabaseHas('msgking_bulk_campaigns', [
            'public_id' => 'mobile-export-1', 'business_id' => $business,
        ]);
        $this->withToken($token)->withHeader('X-Business-Id', $businessPublicId)
            ->getJson("/api/v1/businesses/$businessPublicId/msgking/campaigns/mobile-export-1")
            ->assertOk();
        $response = $this->withToken($token)->withHeader('X-Business-Id', $businessPublicId)
            ->get("/api/v1/businesses/$businessPublicId/msgking/campaigns/mobile-export-1/export");
        $response->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $csv = $response->streamedContent();
        $this->assertStringContainsString('919876543210', $csv);
        $this->assertStringContainsString('provider-export-1', $csv);
    }

    public function test_environment_key_and_account_are_scoped_to_the_selected_business(): void
    {
        [$owner, $business] = $this->tenant();
        [$otherOwner, $other] = $this->tenant();
        config()->set('services.msgking.business_public_id', DB::table('businesses')->where('id', $business)->value('public_id'));
        config()->set('services.msgking.read_key', '');
        config()->set('services.msgking.reply_key', '');
        config()->set('services.msgking.access_key', 'combined-key');
        Http::fake(['msgking.test/api/v1/wabas' => Http::response(['data' => [
            ['id' => 'waba-1', 'name' => 'Assigned account'], ['id' => 'waba-2', 'name' => 'Other account'],
        ]])]);
        $this->actingAs($otherOwner)->withSession(['active_business_id' => $other])
            ->get('/admin/whatsapp/msgking?tab=send')->assertOk()->assertSee('is being set up for your account')->assertDontSee('Assigned account')
            ->assertDontSee('MSGKING_BUSINESS_PUBLIC_ID');
        Http::assertNothingSent();
        $this->actingAs($owner)->withSession(['active_business_id' => $business])
            ->get('/admin/whatsapp/msgking?tab=send')->assertOk()->assertSee('Broadcast to many customers')
            ->assertSee('Assigned account')->assertDontSee('Other account')->assertDontSee('combined-key');
        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer combined-key'));
        $this->expectException(RuntimeException::class);
        app(MsgKingApiGateway::class)->sendMessage($other, 'waba-1', '919876543210', 'Blocked', 'blocked');
    }

    public function test_read_only_credentials_do_not_queue_web_or_mobile_campaigns(): void
    {
        Queue::fake();
        [$owner, $business] = $this->tenant();
        $this->integration($business, ['waba-1']);
        config()->set('services.msgking.reply_key', '');
        $payload = [
            'name' => 'Blocked', 'message' => 'Update', 'recipients' => '9876543210',
            'waba_id' => 'waba-1', 'consent_confirmed' => true, 'session_confirmed' => true,
        ];
        $id = DB::table('businesses')->where('id', $business)->value('public_id');
        $this->withToken($owner->createToken('mobile')->plainTextToken)->withHeader('X-Business-Id', $id)
            ->postJson("/api/v1/businesses/$id/msgking/bulk", $payload)
            ->assertUnprocessable()->assertJsonPath('error.code', 'MSGKING_NOT_CONFIGURED');
        $this->actingAs($owner)->withSession(['active_business_id' => $business])
            ->post('/admin/whatsapp/msgking/bulk', $payload)->assertSessionHasErrors('waba_id');
        $this->assertDatabaseCount('msgking_bulk_campaigns', 0);
        Queue::assertNotPushed(LaunchMsgKingBulkCampaign::class);
        Http::assertNothingSent();
    }

    public function test_environment_webhook_requires_matching_signature_and_assigned_account(): void
    {
        [, $business] = $this->tenant();
        config()->set('services.msgking.business_public_id', DB::table('businesses')->where('id', $business)->value('public_id'));
        config()->set('services.msgking.webhook_secret', 'environment-secret');
        config()->set('services.msgking.allowed_waba_ids', ['101']);
        $timestamp = (string) now()->timestamp;
        foreach ([102, 101] as $id) {
            $body = json_encode(['event_type' => 'message.status', 'waba' => ['id' => $id, 'phone_number_id' => '555']]);
            $headers = [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_MESSAGEKING_EVENT_ID' => 'event-'.$id,
                'HTTP_X_MESSAGEKING_TIMESTAMP' => $timestamp,
                'HTTP_X_MESSAGEKING_SIGNATURE' => hash_hmac('sha256', $timestamp.'.'.$body, 'environment-secret'),
            ];
            $this->call('POST', '/api/v1/webhooks/msgking', [], [], [], $headers, $body)
                ->assertStatus($id === 101 ? 200 : 401);
        }
        $this->assertDatabaseCount('msgking_webhook_events', 1);
        $this->assertDatabaseHas('msgking_webhook_events', [
            'business_id' => $business,
            'waba_id' => '101',
            'event_type' => 'message.status',
        ]);
    }

    public function test_bulk_jobs_space_sends_and_finish_after_a_failure_followed_by_success(): void
    {
        Queue::fake();
        $this->freezeTime();
        [$owner, $business] = $this->tenant();
        $this->integration($business, ['waba-1']);
        config()->set('services.msgking.bulk_per_minute', 30);
        $this->actingAs($owner)->withSession(['active_business_id' => $business])
            ->post('/admin/whatsapp/msgking/bulk', [
                'name' => 'Updates', 'waba_id' => 'waba-1', 'message' => 'Requested update',
                'recipients' => '9876543210,9876543211', 'consent_confirmed' => true, 'session_confirmed' => true,
            ])->assertSessionHasNoErrors();
        $campaign = MsgKingBulkCampaign::sole();
        $launch = new LaunchMsgKingBulkCampaign($campaign->id);
        $launch->handle();
        $launch->handle();
        Queue::assertPushed(SendMsgKingBulkRecipient::class, 2);
        Queue::assertPushed(SendMsgKingBulkRecipient::class, fn ($job) => $job->delay->equalTo(now()->addSeconds(2)) && $job->connection === 'database');
        [$first, $second] = $campaign->recipients()->orderBy('id')->get();
        Http::fake(['msgking.test/api/v1/messages/send' => Http::sequence()
            ->pushStatus(503)->pushStatus(503)->push(['message_id' => 'provider-ok'])]);
        $gateway = app(MsgKingApiGateway::class);
        $job = new SendMsgKingBulkRecipient($first->id);
        try {
            $job->handle($gateway);
            $this->fail('Expected provider failure');
        } catch (RuntimeException $exception) {
            $this->assertSame('retrying', $first->fresh()->status);
            $this->assertSame('sending', $campaign->fresh()->status);
            $job->failed($exception);
        }
        $next = new SendMsgKingBulkRecipient($second->id);
        $next->handle($gateway);
        $next->handle($gateway);
        Http::assertSentCount(3);
        $this->assertDatabaseHas('msgking_bulk_campaigns', [
            'id' => $campaign->id, 'status' => 'completed_with_errors', 'sent_count' => 1, 'failed_count' => 1,
        ]);
    }

    private function tenant(): array
    {
        $owner = User::create(['public_id' => (string) Str::ulid(), 'name' => 'Owner', 'email' => Str::lower((string) Str::ulid()).'@example.test', 'mobile_country_code' => '+91', 'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active']);
        $business = DB::table('businesses')->insertGetId(['public_id' => (string) Str::ulid(), 'owner_user_id' => $owner->id, 'category_id' => DB::table('business_categories')->value('id'), 'name' => 'MsgKing Tenant', 'slug' => 'msgking-'.Str::lower(Str::random(6)), 'default_language_id' => DB::table('languages')->value('id'), 'timezone' => 'Asia/Kolkata', 'currency_code' => 'INR', 'date_format' => 'd-m-Y', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('business_user')->insert(['business_id' => $business, 'user_id' => $owner->id, 'role_id' => DB::table('roles')->where('code', 'business_owner')->value('id'), 'employment_status' => 'active', 'joined_at' => now(), 'is_primary' => true, 'created_at' => now(), 'updated_at' => now()]);

        return [$owner, $business];
    }

    private function integration(int $business, array $wabas): MsgKingIntegration
    {
        return MsgKingIntegration::create([
            'business_id' => $business,
            'read_api_key_encrypted' => encrypt('read-secret'),
            'reply_api_key_encrypted' => encrypt('reply-secret'),
            'webhook_secret_encrypted' => encrypt('webhook-secret-123456'),
            'allowed_waba_ids' => $wabas,
            'status' => 'active',
        ]);
    }
}
