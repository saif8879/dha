<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WhatsappAccount;
use App\Models\WhatsappConversation;
use App\Models\WhatsappKycRequest;
use App\Services\WhatsApp\ConversationService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/** The official WhatsApp Business API (Meta Cloud API): Embedded Signup, webhooks, sending and media. */
class WhatsAppCloudApiTest extends TestCase
{
    use RefreshDatabase;

    private const GRAPH = 'https://graph.facebook.com/v23.0';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        config(['services.whatsapp_cloud' => ['app_id' => '123456', 'app_secret' => 'app-secret', 'config_id' => '777', 'graph_version' => 'v23.0', 'webhook_verify_token' => 'verify-me']]);
    }

    private function tenant(): array
    {
        $user = User::create(['public_id' => (string) Str::ulid(), 'name' => 'Owner', 'email' => Str::ulid().'@example.test', 'mobile_country_code' => '+91', 'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active']);
        $businessId = DB::table('businesses')->insertGetId(['public_id' => (string) Str::ulid(), 'owner_user_id' => $user->id, 'category_id' => DB::table('business_categories')->value('id'),
            'name' => 'Cloud Shop', 'slug' => 'cloud-shop-'.Str::lower(Str::random(6)), 'default_language_id' => DB::table('languages')->value('id'),
            'timezone' => 'Asia/Kolkata', 'currency_code' => 'INR', 'date_format' => 'd-m-Y', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('business_user')->insert(['business_id' => $businessId, 'user_id' => $user->id, 'role_id' => DB::table('roles')->where('code', 'business_owner')->value('id'),
            'employment_status' => 'active', 'joined_at' => now(), 'is_primary' => true, 'created_at' => now(), 'updated_at' => now()]);

        return [$user, $businessId];
    }

    private function metaAccount(int $businessId, int $userId, array $extra = []): WhatsappAccount
    {
        return WhatsappAccount::create(array_merge(['public_id' => (string) Str::ulid(), 'business_id' => $businessId, 'provider' => 'meta', 'waba_id' => '555', 'phone_number_id' => '999',
            'display_phone_number' => '+919900112233', 'business_account_name' => 'Cloud Shop', 'access_token_encrypted' => encrypt('biz-token'), 'connection_status' => 'connected',
            'connected_by' => $userId, 'connected_at' => now()->subDay(), 'is_default' => true, 'settings' => ['mode' => 'cloud_api']], $extra));
    }

    private function signedWebhook(array $payload)
    {
        $body = json_encode($payload);

        return $this->call('POST', '/api/v1/webhooks/whatsapp/meta', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $body, 'app-secret')], $body);
    }

    private function approveKyc(int $businessId, int $userId): void
    {
        WhatsappKycRequest::create(['public_id' => (string) Str::ulid(), 'business_id' => $businessId, 'status' => 'approved', 'legal_name' => 'Cloud Shop Pvt Ltd', 'contact_name' => 'Owner', 'contact_phone' => '+919900000000',
            'documents' => [], 'submitted_by' => $userId, 'submitted_at' => now()->subDay(), 'reviewed_by' => $userId, 'reviewed_at' => now()]);
    }

    public function test_official_whatsapp_is_unlocked_only_after_dhanode_approves_the_kyc(): void
    {
        Storage::fake('local');
        [$user, $businessId] = $this->tenant();
        [$otherUser, $otherBusinessId] = $this->tenant();
        $admin = User::create(['public_id' => (string) Str::ulid(), 'name' => 'Platform Admin', 'email' => 'kyc-admin@example.test', 'mobile_country_code' => '+91', 'timezone' => 'Asia/Kolkata', 'platform_role' => 'super_admin', 'status' => 'active']);
        $web = fn () => $this->actingAs($user)->withSession(['active_business_id' => $businessId]);
        $staff = fn () => $this->actingAs($admin);

        // 1. No KYC yet: the page asks for documents; the sidebar and the QR page point here; Meta signup is locked.
        $web()->get('/admin/whatsapp/official')->assertOk()->assertSee('data-kyc-form', false)->assertSee('Send your business documents')->assertDontSee('Continue with Facebook')->assertSee('Official WhatsApp');
        $web()->get('/admin/whatsapp/connect-whatsapp-account')->assertOk()->assertSee('data-official-whatsapp-link', false)->assertDontSee('Continue with Facebook');
        $web()->postJson('/admin/whatsapp/cloud/complete', ['code' => 'c', 'waba_id' => '555', 'phone_number_id' => '999'])->assertStatus(403);

        // 2. The business sends its documents.
        $form = ['legal_name' => 'Cloud Shop Pvt Ltd', 'business_type' => 'Private limited company', 'registration_number' => '27AAAAA0000A1Z5', 'contact_name' => 'Owner', 'contact_phone' => '+91 99000 00000', 'consent' => '1',
            'document_registration' => \Illuminate\Http\UploadedFile::fake()->create('gst.pdf', 120, 'application/pdf'), 'document_identity' => \Illuminate\Http\UploadedFile::fake()->image('aadhaar.jpg')];
        $web()->post('/admin/whatsapp/official/kyc', ['legal_name' => 'x'])->assertSessionHasErrors(['contact_name', 'document_registration', 'document_identity', 'consent']);
        $web()->post('/admin/whatsapp/official/kyc', $form)->assertRedirect('/admin/whatsapp/official')->assertSessionHas('success');
        $kyc = WhatsappKycRequest::where('business_id', $businessId)->firstOrFail();
        $this->assertSame(['pending', 'Cloud Shop Pvt Ltd', 2], [$kyc->status, $kyc->legal_name, count($kyc->documents)]);
        Storage::disk('local')->assertExists($kyc->documents[0]['path']);
        $this->assertStringStartsWith('whatsapp-kyc/', $kyc->documents[0]['path']);
        $this->assertSame(1, DB::table('notifications')->where('notifiable_id', $admin->id)->where('type', 'whatsapp_kyc_submitted')->count(), 'Dhanode staff get an alert');
        $web()->get('/admin/whatsapp/official')->assertOk()->assertSee('data-kyc-pending', false)->assertSee('being checked')->assertDontSee('data-kyc-form', false);
        $web()->post('/admin/whatsapp/official/kyc', $form)->assertRedirect()->assertSessionHas('error');
        $this->assertSame(1, WhatsappKycRequest::where('business_id', $businessId)->count());

        // 3. Only the business itself and Dhanode staff can open the files.
        $web()->get("/admin/whatsapp/official/kyc/{$kyc->public_id}/documents/0")->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->actingAs($otherUser)->withSession(['active_business_id' => $otherBusinessId])->get("/admin/whatsapp/official/kyc/{$kyc->public_id}/documents/0")->assertNotFound();
        $web()->get("/admin/whatsapp-kyc/{$kyc->public_id}/documents/0")->assertForbidden();
        $staff()->get("/admin/whatsapp-kyc/{$kyc->public_id}/documents/1")->assertOk()->assertHeader('Content-Type', 'image/jpeg');

        // 4. Dhanode rejects with a note: the owner is told and can send again.
        $web()->post("/admin/whatsapp-kyc/{$kyc->public_id}/decide", ['decision' => 'approved'])->assertForbidden();
        $staff()->get('/admin/whatsapp-kyc')->assertOk()->assertSee('Cloud Shop Pvt Ltd')->assertSee('27AAAAA0000A1Z5');
        $staff()->post("/admin/whatsapp-kyc/{$kyc->public_id}/decide", ['decision' => 'rejected'])->assertSessionHasErrors('note');
        $staff()->post("/admin/whatsapp-kyc/{$kyc->public_id}/decide", ['decision' => 'rejected', 'note' => 'The GST certificate is cut off. Please upload the full page.'])->assertRedirect()->assertSessionHas('success');
        $this->assertSame('rejected', $kyc->fresh()->status);
        $this->assertSame(1, DB::table('notifications')->where('notifiable_id', $user->id)->where('type', 'whatsapp_kyc_decided')->count());
        $this->assertSame(1, DB::table('audit_logs')->where('event', 'platform.whatsapp_kyc.rejected')->count());
        $web()->get('/admin/whatsapp/official')->assertOk()->assertSee('data-kyc-rejected', false)->assertSee('The GST certificate is cut off')->assertSee('data-kyc-form', false);
        $web()->post('/admin/whatsapp/official/kyc', $form)->assertRedirect('/admin/whatsapp/official')->assertSessionHas('success');
        $second = WhatsappKycRequest::latestFor($businessId);
        $this->assertSame('pending', $second->status);
        $staff()->post("/admin/whatsapp-kyc/{$kyc->public_id}/decide", ['decision' => 'approved'])->assertStatus(422);

        // 5. Approved: the Meta sign-up card appears (with the Facebook SDK allowed by the CSP), or a waiting note when Meta is not set up yet.
        $staff()->post("/admin/whatsapp-kyc/{$second->public_id}/decide", ['decision' => 'approved'])->assertRedirect()->assertSessionHas('success');
        $this->assertTrue(WhatsappKycRequest::approvedFor($businessId));
        $page = $web()->get('/admin/whatsapp/official')->assertOk()->assertSee('data-kyc-approved', false)->assertSee('Continue with Facebook')->assertSee('connect.facebook.net/en_US/sdk.js')->assertDontSee('data-kyc-form', false);
        $this->assertStringContainsString('https://connect.facebook.net', (string) $page->headers->get('Content-Security-Policy'));
        $staff()->get('/admin/whatsapp-kyc?status=approved')->assertOk()->assertSee('Cloud Shop Pvt Ltd');
        config(['services.whatsapp_cloud.config_id' => null]);
        $web()->get('/admin/whatsapp/official')->assertOk()->assertDontSee('Continue with Facebook')->assertSee('data-cloud-not-ready', false);
        $web()->post('/admin/whatsapp/cloud/complete', ['code' => 'x', 'waba_id' => '1', 'phone_number_id' => '2'])->assertStatus(503);
    }

    public function test_embedded_signup_saves_the_number_with_its_meta_status(): void
    {
        [$user, $businessId] = $this->tenant();
        $this->approveKyc($businessId, $user->id);
        Http::fake([
            self::GRAPH.'/oauth/access_token*' => Http::response(['access_token' => 'biz-token', 'token_type' => 'bearer']),
            // Http::fake() stubs add up within a test, so the later "refresh" answers are queued here as sequences.
            self::GRAPH.'/999?*' => Http::sequence()
                ->push(['display_phone_number' => '+91 99001 12233', 'verified_name' => 'Cloud Shop', 'quality_rating' => 'GREEN', 'code_verification_status' => 'VERIFIED', 'name_status' => 'APPROVED', 'messaging_limit_tier' => 'TIER_250', 'id' => '999'])
                ->push(['display_phone_number' => '+91 99001 12233', 'verified_name' => 'Cloud Shop', 'quality_rating' => 'GREEN', 'name_status' => 'APPROVED', 'messaging_limit_tier' => 'TIER_1K']),
            self::GRAPH.'/555?*' => Http::response(['name' => 'Cloud Shop WABA', 'account_review_status' => 'APPROVED', 'owner_business_info' => ['id' => '4242', 'name' => 'Cloud Shop Pvt Ltd'], 'id' => '555']),
            self::GRAPH.'/4242?*' => Http::sequence()->push(['verification_status' => 'not_verified', 'id' => '4242'])->push(['verification_status' => 'verified']),
            self::GRAPH.'/555/subscribed_apps' => Http::response(['success' => true]),
            self::GRAPH.'/999/register' => Http::sequence()->push(['error' => ['message' => 'Two step verification PIN mismatch', 'code' => 133005]], 400)->push(['success' => true]),
        ]);

        $response = $this->actingAs($user)->withSession(['active_business_id' => $businessId])
            ->postJson('/admin/whatsapp/cloud/complete', ['code' => 'AQ-one-time-code', 'waba_id' => '555', 'phone_number_id' => '999', 'make_default' => 1])
            ->assertStatus(201)->assertJsonPath('data.display_phone_number', '+919900112233')->assertJsonPath('data.business_verification_status', 'not_verified')->assertJsonPath('data.registered', false);

        $account = WhatsappAccount::where('public_id', $response->json('data.account_public_id'))->firstOrFail();
        $this->assertSame(['meta', '555', '999', 'connected', 'Cloud Shop', 'GREEN', 'TIER_250', true],
            [$account->provider, $account->waba_id, $account->phone_number_id, $account->connection_status, $account->business_account_name, $account->quality_rating, $account->messaging_limit, $account->is_default]);
        $this->assertSame('biz-token', decrypt($account->access_token_encrypted));
        $this->assertSame('not_verified', data_get($account->settings, 'business_verification_status'));
        $this->assertSame('approved', data_get($account->settings, 'account_review_status'));
        $this->assertSame('4242', data_get($account->settings, 'owner_business_id'));
        $this->assertFalse(data_get($account->settings, 'registered'));
        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/oauth/access_token') && $request['code'] === 'AQ-one-time-code' && $request['client_secret'] === 'app-secret');
        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/555/subscribed_apps') && $request->hasHeader('Authorization', 'Bearer biz-token'));
        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/999/register') && preg_match('/^\d{6}$/', (string) $request['pin']) === 1);

        // The Numbers page explains the verification state in plain words and offers a refresh.
        $this->actingAs($user)->withSession(['active_business_id' => $businessId])->get('/admin/whatsapp/whatsapp-accounts')->assertOk()
            ->assertSee('Official WhatsApp Business API')->assertSee('Not verified yet')->assertSee('250 customers a day')->assertSee('Complete Meta business verification (KYC)')->assertSee('Refresh')->assertSee('Not registered for sending yet');

        // Refresh: Meta now says verified, so the help box goes away.
        $this->actingAs($user)->withSession(['active_business_id' => $businessId])->post("/admin/whatsapp/accounts/{$account->public_id}/refresh-status")->assertRedirect()->assertSessionHas('success');
        $this->assertSame('verified', data_get($account->fresh()->settings, 'business_verification_status'));
        $this->assertSame('TIER_1K', $account->fresh()->messaging_limit);
        $this->assertTrue(data_get($account->fresh()->settings, 'registered'), 'the refresh retries the registration with the saved PIN');
        Http::assertSentCount(10); // signup: token, phone, waba, subscribe, register, verification; refresh: phone, waba, register again, verification
        $this->actingAs($user)->withSession(['active_business_id' => $businessId])->get('/admin/whatsapp/whatsapp-accounts')->assertOk()
            ->assertSee('Business verified')->assertSee('1,000 customers a day')->assertDontSee('Complete Meta business verification (KYC)')->assertDontSee('Not registered for sending yet');
    }

    public function test_embedded_signup_reports_meta_errors_and_refuses_a_number_of_another_business(): void
    {
        [$user, $businessId] = $this->tenant();
        [$otherUser, $otherBusinessId] = $this->tenant();
        $this->approveKyc($businessId, $user->id);
        $this->metaAccount($otherBusinessId, $otherUser->id);
        $web = fn () => $this->actingAs($user)->withSession(['active_business_id' => $businessId]);

        $web()->postJson('/admin/whatsapp/cloud/complete', ['code' => 'c', 'waba_id' => '555', 'phone_number_id' => '999'])->assertStatus(422);

        Http::fake([self::GRAPH.'/oauth/access_token*' => Http::response(['error' => ['message' => 'Invalid verification code format.', 'code' => 100]], 400)]);
        $web()->postJson('/admin/whatsapp/cloud/complete', ['code' => 'bad', 'waba_id' => '556', 'phone_number_id' => '998'])
            ->assertStatus(422)->assertJsonPath('message', 'WhatsApp: Invalid verification code format.');
        $this->assertSame(0, WhatsappAccount::where('business_id', $businessId)->count());
    }

    public function test_webhook_verification_and_signature(): void
    {
        $this->get('/api/v1/webhooks/whatsapp/meta?hub_mode=subscribe&hub_verify_token=verify-me&hub_challenge=12345')->assertOk()->assertSee('12345')->assertHeader('Content-Type', 'text/plain; charset=UTF-8');
        $this->get('/api/v1/webhooks/whatsapp/meta?hub_mode=subscribe&hub_verify_token=wrong&hub_challenge=12345')->assertStatus(403);
        $this->get('/api/v1/webhooks/whatsapp/meta/verify?hub_mode=subscribe&hub_verify_token=verify-me&hub_challenge=777')->assertOk()->assertSee('777');

        $body = json_encode(['object' => 'whatsapp_business_account', 'entry' => []]);
        $this->call('POST', '/api/v1/webhooks/whatsapp/meta', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE_256' => 'sha256=deadbeef'], $body)->assertStatus(401);
        $this->call('POST', '/api/v1/webhooks/whatsapp/meta', [], [], [], ['CONTENT_TYPE' => 'application/json'], $body)->assertStatus(401);
        $this->signedWebhook(['object' => 'whatsapp_business_account', 'entry' => []])->assertStatus(202);
    }

    public function test_webhook_imports_messages_statuses_and_media_and_is_idempotent(): void
    {
        [$user, $businessId] = $this->tenant();
        $account = $this->metaAccount($businessId, $user->id);
        Storage::fake('local');
        Http::fake([
            self::GRAPH.'/media-1' => Http::response(['url' => 'https://lookaside.fbsbx.com/whatsapp_business/attachments/?mid=media-1', 'mime_type' => 'image/jpeg', 'id' => 'media-1']),
            'https://lookaside.fbsbx.com/*' => Http::response('jpeg-bytes', 200, ['Content-Type' => 'image/jpeg']),
        ]);
        $payload = ['object' => 'whatsapp_business_account', 'entry' => [['id' => '555', 'changes' => [['field' => 'messages', 'value' => [
            'messaging_product' => 'whatsapp', 'metadata' => ['display_phone_number' => '919900112233', 'phone_number_id' => '999'],
            'contacts' => [['profile' => ['name' => 'Asha Customer'], 'wa_id' => '919811122233']],
            'messages' => [
                ['from' => '919811122233', 'id' => 'wamid.text1', 'timestamp' => (string) now()->timestamp, 'type' => 'text', 'text' => ['body' => 'Hello, do you deliver to Pune?']],
                ['from' => '919811122233', 'id' => 'wamid.img1', 'timestamp' => (string) now()->timestamp, 'type' => 'image', 'image' => ['id' => 'media-1', 'mime_type' => 'image/jpeg', 'sha256' => 'x', 'caption' => 'My order']],
            ],
        ]]]]]];

        $this->signedWebhook($payload)->assertStatus(202)->assertJsonPath('data.imported', 2);
        $this->signedWebhook($payload)->assertStatus(202)->assertJsonPath('data.duplicate', true);

        $contact = DB::table('whatsapp_contacts')->where('whatsapp_account_id', $account->id)->first();
        $this->assertSame(['919811122233', 'Asha Customer', '919811122233'], [$contact->wa_id, $contact->profile_name, $contact->mobile]);
        $this->assertSame(1, DB::table('whatsapp_conversations')->where('whatsapp_account_id', $account->id)->count());
        $messages = DB::table('whatsapp_messages')->where('whatsapp_account_id', $account->id)->orderBy('id')->get();
        $this->assertCount(2, $messages);
        $this->assertSame(['inbound', 'customer', 'text', 'Hello, do you deliver to Pune?', 'received'], [$messages[0]->direction, $messages[0]->sender_type, $messages[0]->message_type, $messages[0]->text_body, $messages[0]->status]);
        $this->assertSame(['image', 'My order', 'media-1'], [$messages[1]->message_type, $messages[1]->text_body, $messages[1]->media_id]);
        $cached = json_decode($messages[1]->provider_payload, true);
        $this->assertSame('image/jpeg', $cached['_dhanode_cached_media_mimetype']);
        Storage::disk('local')->assertExists($cached['_dhanode_cached_media_path']);
        $this->assertSame(1, DB::table('whatsapp_webhook_events')->where('provider', 'meta')->where('processing_status', 'processed')->count());

        // The admin can open the picture from the inbox; it comes from the archived copy.
        $conversation = WhatsappConversation::where('whatsapp_account_id', $account->id)->firstOrFail();
        $this->actingAs($user)->withSession(['active_business_id' => $businessId])
            ->get("/admin/whatsapp/conversations/{$conversation->public_id}/messages/{$messages[1]->public_id}/media")->assertOk()->assertHeader('Content-Type', 'image/jpeg');

        // Delivery statuses for a message sent from here.
        DB::table('whatsapp_messages')->insert(['public_id' => (string) Str::ulid(), 'business_id' => $businessId, 'conversation_id' => $conversation->id, 'whatsapp_account_id' => $account->id,
            'provider_message_id' => 'wamid.out1', 'direction' => 'outbound', 'sender_type' => 'human', 'message_type' => 'text', 'text_body' => 'Yes, we do.', 'status' => 'sent', 'sent_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        $statuses = fn (array $status) => ['object' => 'whatsapp_business_account', 'entry' => [['id' => '555', 'changes' => [['field' => 'messages', 'value' => [
            'messaging_product' => 'whatsapp', 'metadata' => ['display_phone_number' => '919900112233', 'phone_number_id' => '999'], 'statuses' => [$status]]]]]]];
        $this->signedWebhook($statuses(['id' => 'wamid.out1', 'status' => 'read', 'timestamp' => (string) now()->timestamp, 'recipient_id' => '919811122233']))->assertStatus(202);
        $this->assertSame('read', DB::table('whatsapp_messages')->where('provider_message_id', 'wamid.out1')->value('status'));
        $this->signedWebhook($statuses(['id' => 'wamid.out1', 'status' => 'delivered', 'timestamp' => (string) now()->addSecond()->timestamp, 'recipient_id' => '919811122233']))->assertStatus(202);
        $this->assertSame('read', DB::table('whatsapp_messages')->where('provider_message_id', 'wamid.out1')->value('status'), 'a late "delivered" must not undo "read"');
        $this->signedWebhook($statuses(['id' => 'wamid.out1', 'status' => 'failed', 'timestamp' => (string) now()->addSeconds(2)->timestamp, 'recipient_id' => '919811122233',
            'errors' => [['code' => 131047, 'title' => 'Re-engagement message', 'error_data' => ['details' => 'Message failed to send because more than 24 hours have passed']]]]))->assertStatus(202);
        $failed = DB::table('whatsapp_messages')->where('provider_message_id', 'wamid.out1')->first();
        $this->assertSame(['failed', '131047'], [$failed->status, $failed->failure_code]);
        $this->assertNotNull($failed->failed_at);

        // A number that is not linked here is ignored quietly.
        $other = $payload;
        $other['entry'][0]['changes'][0]['value']['metadata']['phone_number_id'] = '1';
        $this->signedWebhook($other)->assertStatus(202)->assertJsonPath('data.imported', 0);
    }

    public function test_account_update_webhooks_change_the_saved_status(): void
    {
        [$user, $businessId] = $this->tenant();
        $account = $this->metaAccount($businessId, $user->id, ['messaging_limit' => 'TIER_250']);
        $change = fn (string $field, array $value) => ['object' => 'whatsapp_business_account', 'entry' => [['id' => '555', 'changes' => [['field' => $field, 'value' => $value]]]]];

        $this->signedWebhook($change('phone_number_quality_update', ['display_phone_number' => '919900112233', 'event' => 'UPGRADE', 'current_limit' => 'TIER_1K']))->assertStatus(202);
        $this->assertSame('TIER_1K', $account->fresh()->messaging_limit);
        $this->signedWebhook($change('account_review_update', ['decision' => 'APPROVED']))->assertStatus(202);
        $this->assertSame('approved', data_get($account->fresh()->settings, 'account_review_status'));
        $this->signedWebhook($change('account_update', ['phone_number' => '919900112233', 'event' => 'DISABLED_UPDATE', 'ban_info' => ['waba_ban_state' => 'DISABLE']]))->assertStatus(202);
        $this->assertSame('disconnected', $account->fresh()->connection_status);
    }

    public function test_sending_text_and_media_goes_through_the_cloud_api(): void
    {
        [$user, $businessId] = $this->tenant();
        $account = $this->metaAccount($businessId, $user->id);
        $contactId = DB::table('whatsapp_contacts')->insertGetId(['business_id' => $businessId, 'whatsapp_account_id' => $account->id, 'wa_id' => '919811122233', 'profile_name' => 'Asha', 'mobile' => '919811122233', 'created_at' => now(), 'updated_at' => now()]);
        $conversation = WhatsappConversation::create(['public_id' => (string) Str::ulid(), 'business_id' => $businessId, 'whatsapp_account_id' => $account->id, 'whatsapp_contact_id' => $contactId, 'status' => 'open', 'handling_mode' => 'human', 'ai_enabled' => false, 'started_at' => now(), 'last_message_at' => now()]);
        Http::fake([self::GRAPH.'/999/messages' => Http::sequence()
            ->push(['messaging_product' => 'whatsapp', 'contacts' => [['input' => '919811122233', 'wa_id' => '919811122233']], 'messages' => [['id' => 'wamid.sent1']]])
            ->push(['error' => ['message' => '(#131047) Re-engagement message', 'code' => 131047]], 400)
            ->push(['messages' => [['id' => 'wamid.media1']]])]);

        $message = app(ConversationService::class)->sendText($conversation, 'Yes, we deliver to Pune.', null, $user);
        $this->assertSame(['wamid.sent1', 'outbound', 'sent'], [$message->provider_message_id, $message->direction, $message->status]);
        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/999/messages') && $request->hasHeader('Authorization', 'Bearer biz-token')
            && $request['to'] === '919811122233' && $request['type'] === 'text' && $request['text']['body'] === 'Yes, we deliver to Pune.');

        try {
            app(ConversationService::class)->sendText($conversation, 'Still there?', null, $user);
            $this->fail('A Cloud API error must surface.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('More than 24 hours have passed', $e->getMessage());
        }
        $this->assertSame(1, DB::table('whatsapp_messages')->where('conversation_id', $conversation->id)->count());

        Storage::fake('public');
        $file = \Illuminate\Http\UploadedFile::fake()->create('price-list.pdf', 20, 'application/pdf');
        $media = app(ConversationService::class)->sendMedia($conversation, $file, 'Our price list', $user);
        $this->assertSame(['wamid.media1', 'document', 'Our price list'], [$media->provider_message_id, $media->message_type, $media->text_body]);
        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/999/messages') && $request['type'] === 'document'
            && $request['document']['filename'] === 'price-list.pdf' && $request['document']['caption'] === 'Our price list' && str_starts_with($request['document']['link'], 'http'));
    }

    public function test_disconnecting_an_official_number_keeps_its_token_for_reconnecting(): void
    {
        [$user, $businessId] = $this->tenant();
        $account = $this->metaAccount($businessId, $user->id);
        Http::fake();

        $this->actingAs($user)->withSession(['active_business_id' => $businessId])->post("/admin/whatsapp/accounts/{$account->public_id}/disconnect", ['confirmation' => 1])->assertRedirect();
        $fresh = $account->fresh();
        $this->assertSame(['disconnected', false], [$fresh->connection_status, $fresh->is_default]);
        $this->assertSame('biz-token', decrypt($fresh->access_token_encrypted));
        Http::assertNothingSent();
        $this->actingAs($user)->withSession(['active_business_id' => $businessId])->get('/admin/whatsapp/whatsapp-accounts?status=disconnected')->assertOk()->assertSee('Reconnect')->assertSee('bi-facebook', false);
    }
}
