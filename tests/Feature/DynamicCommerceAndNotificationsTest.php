<?php

namespace Tests\Feature;

use App\Jobs\ExecuteScheduledAiGeneration;
use App\Models\BusinessTrainingAnswer;
use App\Models\BusinessTrainingSession;
use App\Models\TrainingQuestion;
use App\Models\User;
use App\Models\WhatsappConversation;
use App\Services\AI\MarketingImageService;
use App\Services\AI\MarketingVideoService;
use App\Services\AI\MediaTrainingGateService;
use App\Services\Billing\CreditReservationService;
use App\Services\WhatsApp\ConversationLeadAnalyzer;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class DynamicCommerceAndNotificationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_notifications_are_user_scoped_and_support_read_all(): void
    {
        $user = $this->user('notify@example.test');
        $other = $this->user('other@example.test');
        DB::table('notifications')->insert([
            ['id' => (string) Str::uuid(), 'type' => 'lead.created', 'notifiable_type' => User::class, 'notifiable_id' => (string) $user->id, 'data' => json_encode(['title' => 'New lead', 'route' => '/leads']), 'created_at' => now(), 'updated_at' => now()],
            ['id' => (string) Str::uuid(), 'type' => 'private', 'notifiable_type' => User::class, 'notifiable_id' => (string) $other->id, 'data' => json_encode(['title' => 'Other user']), 'created_at' => now(), 'updated_at' => now()],
        ]);
        $token = $user->createToken('test')->plainTextToken;
        $this->withToken($token)->getJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.data.route', '/leads')
            ->assertJsonPath('meta.unread_count', 1);
        $this->withToken($token)->postJson('/api/v1/notifications/read-all')->assertOk()->assertJsonPath('data.unread_count', 0);
    }

    public function test_push_token_is_upserted_and_can_be_disabled(): void
    {
        $user = $this->user('push@example.test');
        $token = $user->createToken('test')->plainTextToken;
        $this->withToken($token)->putJson('/api/v1/me/push-token', ['device_uuid' => 'device-1', 'platform' => 'android', 'push_token' => 'fcm-1'])->assertOk();
        $this->assertDatabaseHas('user_devices', ['user_id' => $user->id, 'device_uuid' => 'device-1', 'fcm_token' => 'fcm-1', 'notification_enabled' => 1]);
        $this->withToken($token)->deleteJson('/api/v1/me/push-token', ['device_uuid' => 'device-1'])->assertOk();
        $this->assertDatabaseHas('user_devices', ['user_id' => $user->id, 'device_uuid' => 'device-1', 'notification_enabled' => 0]);
    }

    public function test_credit_pack_purchase_waits_for_verified_instamojo_webhook_and_applies_coupon(): void
    {
        [$user, $business] = $this->tenant('credits@example.test');
        config()->set('services.instamojo', ['enabled' => true, 'client_id' => 'client', 'client_secret' => 'secret', 'private_salt' => 'salt', 'auth_url' => 'https://api.instamojo.test/oauth2/token/', 'base_url' => 'https://api.instamojo.test/v2', 'redirect_url' => 'https://replica.test/payments/instamojo/callback', 'webhook_url' => 'https://replica.test/api/v1/webhooks/payments/instamojo']);
        Http::fake([
            'api.instamojo.test/oauth2/token/' => Http::response(['access_token' => 'access-token', 'token_type' => 'Bearer', 'expires_in' => 36000]),
            'api.instamojo.test/v2/payment_requests/' => Http::response(['id' => 'request-1', 'longurl' => 'https://test.instamojo.com/pay/request-1'], 201),
        ]);
        $token = $user->createToken('test')->plainTextToken;
        $headers = ['X-Business-Id' => $business, 'Idempotency-Key' => 'purchase-1'];
        DB::table('coupons')->insert(['code' => 'SAVE10', 'name' => 'Save 10%', 'discount_type' => 'percentage', 'discount_value' => 10, 'usage_count' => 0, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $this->withToken($token)->withHeaders($headers)->postJson("/api/v1/businesses/$business/instamojo/credit-orders/preview", ['credit_pack_id' => 'topup_500', 'coupon_code' => 'save10'])->assertOk()->assertJsonPath('data.discount_minor', 5000);
        $created = $this->withToken($token)->withHeaders($headers)->postJson("/api/v1/businesses/$business/credit-orders", ['credit_pack_id' => 'topup_500', 'coupon_code' => 'save10'])->assertCreated()->assertJsonPath('data.checkout_url', 'https://test.instamojo.com/pay/request-1');
        $businessId = DB::table('businesses')->where('public_id', $business)->value('id');
        $this->assertSame(0, (int) (DB::table('credit_wallets')->where('business_id', $businessId)->value('balance') ?? 0));
        $payload = ['amount' => '450.00', 'buyer' => 'credits@example.test', 'payment_id' => 'MOJO-1', 'payment_request_id' => 'request-1', 'status' => 'Credit'];
        uksort($payload, 'strcasecmp');
        $payload['mac'] = hash_hmac('sha1', implode('|', array_values($payload)), 'salt');
        $this->post('/api/v1/webhooks/payments/instamojo', $payload)->assertOk();
        $this->post('/api/v1/webhooks/payments/instamojo', $payload)->assertOk();
        $this->assertSame(500, (int) DB::table('credit_wallets')->where('business_id', $businessId)->value('balance'));
        $this->assertSame(1, DB::table('credit_transactions')->where('business_id', $businessId)->count());
        $this->assertSame('paid', DB::table('orders')->where('public_id', $created->json('data.order_id'))->value('status'));
    }

    public function test_manual_ad_form_fields_are_stored_across_campaign_ad_set_and_creative(): void
    {
        [$user, $business] = $this->tenant('ads@example.test');
        $auth = $this->withToken($user->createToken('test')->plainTextToken)->withHeader('X-Business-Id', $business);
        $campaign = $auth->postJson("/api/v1/businesses/$business/ad-campaigns", ['ad_account_id' => '123456789', 'ad_account_name' => 'Manual Account', 'name' => 'Manual Campaign', 'objective' => 'OUTCOME_LEADS', 'daily_budget_minor' => 125000, 'currency' => 'INR', 'platforms' => ['facebook', 'instagram']])->assertCreated();
        $campaignId = $campaign->json('data.public_id');
        $targeting = ['locations' => ['Pune', 'Mumbai'], 'age_min' => 21, 'age_max' => 55, 'genders' => ['all'], 'interests' => ['CRM', 'Small business'], 'languages' => ['Hindi', 'English'], 'audience_summary' => 'Owners who want editable targeting', 'placements' => ['feeds', 'stories']];
        $auth->postJson("/api/v1/businesses/$business/ad-campaigns/$campaignId/ad-sets", ['name' => 'Manual Audience', 'optimization_goal' => 'LEAD_GENERATION', 'budget_minor' => 125000, 'targeting' => $targeting])->assertCreated()->assertJsonPath('data.targeting.audience_summary', 'Owners who want editable targeting');
        $auth->postJson("/api/v1/businesses/$business/ad-campaigns/$campaignId/creatives", ['name' => 'Manual Creative', 'headline' => 'Editable headline', 'primary_text' => 'Editable primary text', 'description' => 'Editable description', 'call_to_action' => 'LEARN_MORE', 'destination_url' => 'https://example.test/landing'])->assertCreated();
        $auth->getJson("/api/v1/businesses/$business/ad-campaigns/$campaignId/review")->assertOk()->assertJsonPath('data.publishable', true)->assertJsonPath('data.campaign.daily_budget_minor', '125000');
        $this->assertDatabaseHas('ad_accounts', ['provider_ad_account_id' => '123456789', 'status' => 'manual']);
    }

    public function test_meta_oauth_fetches_accounts_and_campaign_uses_connected_account_automatically(): void
    {
        config()->set('services.meta.enabled', true);
        config()->set('services.meta.app_id', 'meta-app');
        config()->set('services.meta.app_secret', 'meta-secret');
        config()->set('services.meta.graph_version', 'v23.0');
        config()->set('services.meta.redirect_uri', 'https://replica.test/api/v1/oauth/meta/callback');
        Http::fake(function ($request) {
            $url = $request->url();
            if (str_contains($url, '/oauth/access_token')) {
                return Http::response(['access_token' => str_contains($url, 'fb_exchange_token') ? 'long-token' : 'short-token', 'expires_in' => 3600]);
            }
            if (str_contains($url, '/me/adaccounts')) {
                return Http::response(['data' => [['id' => 'act_987654321', 'account_id' => '987654321', 'name' => 'Dhanode Ads', 'currency' => 'INR', 'timezone_name' => 'Asia/Kolkata', 'account_status' => 1]]]);
            }
            if (str_contains($url, '/me/accounts')) {
                return Http::response(['data' => [['id' => 'page-1', 'name' => 'Dhanode Page', 'instagram_business_account' => ['id' => 'ig-1', 'username' => 'dhanode']]]]);
            }
            if (str_contains($url, '/me/permissions')) {
                return Http::response(['success' => true]);
            }

            return Http::response(['id' => 'user-123', 'name' => 'Dhanode Owner']);
        });
        [$user, $business] = $this->tenant('meta-connect@example.test');
        $auth = $this->withToken($user->createToken('meta-connect')->plainTextToken)->withHeader('X-Business-Id', $business);
        $connect = $auth->postJson("/api/v1/businesses/$business/social-accounts/meta/connect", [])->assertOk();
        parse_str(parse_url($connect->json('data.authorization_url'), PHP_URL_QUERY), $query);
        $this->get('/api/v1/oauth/meta/callback?'.http_build_query(['code' => 'oauth-code', 'state' => $query['state']]))
            ->assertOk()->assertSee('Facebook connected');
        $accounts = $auth->getJson("/api/v1/businesses/$business/social-accounts?provider=meta")
            ->assertOk()->assertJsonPath('data.0.status', 'connected')->assertJsonPath('data.0.ad_account_count', 1);
        $campaign = $auth->postJson("/api/v1/businesses/$business/ad-campaigns", [
            'name' => 'Automatic Account Campaign', 'objective' => 'OUTCOME_LEADS',
            'daily_budget_minor' => 50000, 'currency' => 'INR', 'platforms' => ['facebook'],
        ])->assertCreated();
        $campaignId = $campaign->json('data.public_id');
        $dbCampaign = DB::table('ad_campaigns')->where('public_id', $campaignId)->first();
        $this->assertSame('987654321', DB::table('ad_accounts')->where('id', $dbCampaign->ad_account_id)->value('provider_ad_account_id'));
        $publicId = $accounts->json('data.0.public_id');
        $auth->postJson("/api/v1/businesses/$business/social-accounts/$publicId/disconnect", [])
            ->assertOk()->assertJsonPath('data.disconnected', true);
        $this->assertDatabaseHas('social_accounts', ['public_id' => $publicId, 'status' => 'disconnected']);
        $this->assertDatabaseHas('ad_accounts', ['provider_ad_account_id' => '987654321', 'status' => 'disconnected']);
    }

    public function test_catalog_and_business_qa_are_business_and_branch_scoped_with_history_suggestions(): void
    {
        [$user, $business] = $this->tenant('catalog-qa@example.test');
        $businessId = DB::table('businesses')->where('public_id', $business)->value('id');
        $branch = (string) Str::ulid();
        DB::table('branches')->insert(['public_id' => $branch, 'business_id' => $businessId, 'code' => 'PUNE', 'name' => 'Pune Branch', 'timezone' => 'Asia/Kolkata', 'is_head_office' => true, 'status' => 'active', 'created_by' => $user->id, 'created_at' => now(), 'updated_at' => now()]);
        $auth = $this->withToken($user->createToken('catalog-qa')->plainTextToken)->withHeader('X-Business-Id', $business);

        $auth->postJson("/api/v1/businesses/$business/catalog/products", ['name' => 'Business Product', 'price_minor' => 250000, 'currency' => 'INR', 'category' => 'Software', 'features' => ['CRM', 'Automation']])->assertCreated();
        $branchProduct = $auth->postJson("/api/v1/businesses/$business/catalog/products", ['name' => 'Pune Service', 'price_minor' => 50000, 'currency' => 'INR', 'category' => 'Service', 'branch_id' => $branch])->assertCreated();
        $auth->getJson("/api/v1/businesses/$business/catalog/products?branch_id=$branch")->assertOk()->assertJsonCount(2, 'data');
        $auth->getJson("/api/v1/businesses/$business/catalog/products?search=Pune")->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.branch_name', 'Pune Branch');
        $auth->putJson("/api/v1/businesses/$business/catalog/products/{$branchProduct->json('data.public_id')}", ['name' => 'Pune Premium Service', 'price_minor' => 75000, 'currency' => 'INR', 'category' => 'Service', 'branch_id' => $branch, 'features' => ['Priority support']])->assertOk()->assertJsonPath('data.price_minor', 75000);

        $qa = $auth->postJson("/api/v1/businesses/$business/business-qa", ['question' => 'What are support hours?', 'answer' => 'Support is available Monday to Saturday.', 'branch_id' => $branch])->assertCreated();
        $publicId = $qa->json('data.public_id');
        $auth->putJson("/api/v1/businesses/$business/business-qa/$publicId", ['question' => 'What are support hours?', 'answer' => 'Pune support is available Monday to Saturday, 9 AM to 6 PM.'])->assertOk()->assertJsonCount(2, 'data.answer_history');
        $auth->postJson("/api/v1/businesses/$business/business-qa/suggest", ['question' => 'When can I contact support?', 'branch_id' => $branch])->assertOk()->assertJsonPath('data.source', 'history')->assertJsonPath('data.past_answers_used', 1);
        $auth->getJson("/api/v1/businesses/$business/business-qa?branch_id=$branch")->assertOk()->assertJsonPath('data.0.answer', 'Pune support is available Monday to Saturday, 9 AM to 6 PM.')->assertJsonCount(2, 'data.0.answer_history');
    }

    public function test_catalog_product_image_is_stored_replaced_and_removed(): void
    {
        Storage::fake('public');
        [$user, $business] = $this->tenant('catalog-image@example.test');
        $auth = $this->withToken($user->createToken('catalog-image')->plainTextToken)
            ->withHeader('X-Business-Id', $business);

        $created = $auth->post("/api/v1/businesses/$business/catalog/products", [
            'name' => 'Photo Product',
            'price_minor' => 125000,
            'currency' => 'INR',
            'image' => $this->imageUpload('first-product.jpg')->size(450),
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.image_original_name', 'first-product.jpg')
            ->assertJsonPath('data.image_mime_type', 'image/jpeg');

        $publicId = $created->json('data.public_id');
        $firstPath = DB::table('catalog_products')->where('public_id', $publicId)->value('image_path');
        Storage::disk('public')->assertExists($firstPath);

        $auth->post("/api/v1/businesses/$business/catalog/products/$publicId", [
            '_method' => 'PUT',
            'name' => 'Photo Product',
            'price_minor' => 125000,
            'currency' => 'INR',
            'image' => $this->imageUpload('replacement.png')->size(350),
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.image_original_name', 'replacement.png');

        $replacementPath = DB::table('catalog_products')->where('public_id', $publicId)->value('image_path');
        $this->assertNotSame($firstPath, $replacementPath);
        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($replacementPath);

        $auth->post("/api/v1/businesses/$business/catalog/products/$publicId", [
            '_method' => 'PUT',
            'name' => 'Photo Product',
            'price_minor' => 125000,
            'currency' => 'INR',
            'remove_image' => '1',
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.image_url', null);

        Storage::disk('public')->assertMissing($replacementPath);
        $this->assertDatabaseHas('catalog_products', [
            'public_id' => $publicId,
            'image_path' => null,
        ]);
    }

    public function test_whatsapp_inbox_is_database_driven_and_read_state_is_per_user(): void
    {
        [$user, $business] = $this->tenant('inbox@example.test');
        $businessId = DB::table('businesses')->where('public_id', $business)->value('id');
        $accountId = DB::table('whatsapp_accounts')->insertGetId(['public_id' => (string) Str::ulid(), 'business_id' => $businessId, 'provider' => 'evolution', 'waba_id' => 'instance-test', 'phone_number_id' => 'instance-test', 'display_phone_number' => '+919999999999', 'access_token_encrypted' => 'configured-on-server', 'connection_status' => 'connected', 'connected_by' => $user->id, 'connected_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        $contactId = DB::table('whatsapp_contacts')->insertGetId(['business_id' => $businessId, 'whatsapp_account_id' => $accountId, 'wa_id' => '918888888888', 'profile_name' => 'Dynamic Customer', 'mobile' => '918888888888', 'last_message_at' => now(), 'is_blocked' => false, 'created_at' => now(), 'updated_at' => now()]);
        $conversationId = (string) Str::ulid();
        $conversationDbId = DB::table('whatsapp_conversations')->insertGetId(['public_id' => $conversationId, 'business_id' => $businessId, 'whatsapp_account_id' => $accountId, 'whatsapp_contact_id' => $contactId, 'assigned_to' => $user->id, 'status' => 'open', 'handling_mode' => 'ai', 'ai_enabled' => true, 'started_at' => now(), 'last_message_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        DB::table('whatsapp_messages')->insert(['public_id' => (string) Str::ulid(), 'business_id' => $businessId, 'conversation_id' => $conversationDbId, 'whatsapp_account_id' => $accountId, 'provider_message_id' => 'incoming-1', 'direction' => 'inbound', 'sender_type' => 'customer', 'message_type' => 'text', 'text_body' => 'Live database message', 'status' => 'received', 'created_at' => now(), 'updated_at' => now()]);
        $auth = $this->withToken($user->createToken('inbox-test')->plainTextToken)->withHeader('X-Business-Id', $business);
        $auth->getJson("/api/v1/businesses/$business/conversations?filter=unread")
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.contact.name', 'Dynamic Customer')->assertJsonPath('data.0.last_message.text', 'Live database message')->assertJsonPath('data.0.unread_count', 1);
        $auth->getJson("/api/v1/businesses/$business/conversations-unread-count")
            ->assertOk()->assertJsonPath('data.unread_count', 1);

        $leadPublicId = (string) Str::ulid();
        $statusId = DB::table('lead_statuses')->whereNull('business_id')->value('id');
        $sourceId = DB::table('lead_sources')->insertGetId([
            'business_id' => null, 'code' => 'whatsapp-test', 'name' => 'WhatsApp', 'source_type' => 'whatsapp',
            'is_system' => true, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $pipelineId = DB::table('lead_pipelines')->insertGetId([
            'public_id' => (string) Str::ulid(), 'business_id' => $businessId, 'name' => 'Inbox Pipeline',
            'is_default' => true, 'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $stageId = DB::table('lead_pipeline_stages')->insertGetId([
            'pipeline_id' => $pipelineId, 'lead_status_id' => $statusId, 'name' => 'New', 'code' => 'new',
            'sort_order' => 1, 'win_probability' => 10, 'is_won' => false, 'is_lost' => false,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $leadDbId = DB::table('leads')->insertGetId([
            'public_id' => $leadPublicId, 'business_id' => $businessId, 'pipeline_id' => $pipelineId,
            'stage_id' => $stageId, 'status_id' => $statusId, 'source_id' => $sourceId,
            'created_by' => $user->id, 'first_name' => 'Dynamic', 'mobile' => '8888888888',
            'requirement' => 'WhatsApp enquiry', 'currency' => 'INR', 'priority' => 'HIGH',
            'ai_score' => 80, 'final_score' => 80, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('whatsapp_conversations')->where('id', $conversationDbId)->update(['lead_id' => $leadDbId]);
        $auth->getJson("/api/v1/businesses/$business/leads/$leadPublicId")
            ->assertOk()
            ->assertJsonPath('data.conversation.last_message_preview', 'Live database message')
            ->assertJsonPath('data.conversation.unread_count', 1);

        $auth->getJson("/api/v1/businesses/$business/conversations/$conversationId/messages")
            ->assertOk()
            ->assertJsonPath('data.0.text_body', 'Live database message')
            ->assertJsonPath('data.0.direction', 'inbound');

        $auth->postJson("/api/v1/businesses/$business/conversations/$conversationId/read")->assertOk()->assertJsonPath('data.unread_count', 0);
        $auth->getJson("/api/v1/businesses/$business/conversations?filter=unread")->assertOk()->assertJsonCount(0, 'data');
        $auth->getJson("/api/v1/businesses/$business/conversations-unread-count")
            ->assertOk()->assertJsonPath('data.unread_count', 0);

        $this->actingAs($user)->withSession(['active_business_id' => $businessId])
            ->get("/admin/whatsapp/whatsapp-inbox?conversation=$conversationId")
            ->assertOk()
            ->assertSee('WhatsApp Chats')
            ->assertSee('dn-conversation-card')
            ->assertSee('dn-thread-canvas')
            ->assertSee('AI auto-reply')
            ->assertSee('On for this chat');

        $chatModelId = DB::table('ai_models')->where('model_type', 'chat')->where('is_active', true)->value('id');
        $embeddingModelId = DB::table('ai_models')->where('model_type', 'embedding')->where('is_active', true)->value('id');
        DB::table('business_ai_settings')->insert([
            'business_id' => $businessId, 'branch_id' => null, 'chat_model_id' => $chatModelId,
            'embedding_model_id' => $embeddingModelId, 'temperature' => .3, 'max_output_tokens' => 1000,
            'confidence_threshold' => .55, 'auto_reply_enabled' => true, 'fallback_to_human' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('business_training_sessions')->insert([
            'public_id' => (string) Str::ulid(), 'business_id' => $businessId, 'branch_id' => null,
            'selected_model_id' => $chatModelId, 'started_by' => $user->id, 'status' => 'published',
            'completion_percentage' => 100, 'started_at' => now()->subHour(), 'completed_at' => now(),
            'published_at' => now(), 'version' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $auth->postJson("/api/v1/businesses/$business/conversations/$conversationId/takeover")
            ->assertOk()->assertJsonPath('data.handling_mode', 'human')->assertJsonPath('data.ai_enabled', false);
        $this->assertDatabaseHas('whatsapp_conversations', [
            'id' => $conversationDbId, 'assigned_to' => $user->id, 'handling_mode' => 'human', 'ai_enabled' => 0,
        ]);
        $auth->postJson("/api/v1/businesses/$business/conversations/$conversationId/release-to-ai")
            ->assertOk()->assertJsonPath('data.handling_mode', 'ai')->assertJsonPath('data.ai_enabled', true);
        $this->assertDatabaseHas('whatsapp_conversations', [
            'id' => $conversationDbId, 'assigned_to' => $user->id, 'handling_mode' => 'ai', 'ai_enabled' => 1,
        ]);

        $web = $this->actingAs($user)->withSession(['active_business_id' => $businessId]);
        $web->postJson(route('admin.whatsapp.takeover', $conversationId), ['reason' => 'Salesperson took over'])
            ->assertOk()->assertJsonPath('handling_mode', 'human');
        $this->assertDatabaseHas('whatsapp_conversations', [
            'id' => $conversationDbId, 'assigned_to' => $user->id, 'handling_mode' => 'human', 'ai_enabled' => 0,
        ]);
        $web->postJson(route('admin.whatsapp.release-to-ai', $conversationId))
            ->assertOk()->assertJsonPath('handling_mode', 'ai');
        $this->assertDatabaseHas('whatsapp_conversations', [
            'id' => $conversationDbId, 'assigned_to' => $user->id, 'handling_mode' => 'ai', 'ai_enabled' => 1,
        ]);
    }

    public function test_whatsapp_accounts_and_inbox_are_filtered_by_business_branch_and_number(): void
    {
        [$user, $business] = $this->tenant('wa-scope@example.test');
        $businessId = DB::table('businesses')->where('public_id', $business)->value('id');
        $branchPublicId = (string) Str::ulid();
        $branchId = DB::table('branches')->insertGetId(['public_id' => $branchPublicId, 'business_id' => $businessId, 'code' => 'BRANCH', 'name' => 'Branch One', 'timezone' => 'Asia/Kolkata', 'is_head_office' => false, 'status' => 'active', 'created_by' => $user->id, 'created_at' => now(), 'updated_at' => now()]);
        $businessAccount = DB::table('whatsapp_accounts')->insertGetId(['public_id' => (string) Str::ulid(), 'business_id' => $businessId, 'branch_id' => null, 'provider' => 'evolution', 'waba_id' => 'business-instance', 'phone_number_id' => 'business-instance', 'display_phone_number' => '+911111111111', 'access_token_encrypted' => 'managed', 'connection_status' => 'connected', 'connected_by' => $user->id, 'connected_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        $branchAccountPublicId = (string) Str::ulid();
        $branchAccount = DB::table('whatsapp_accounts')->insertGetId(['public_id' => $branchAccountPublicId, 'business_id' => $businessId, 'branch_id' => $branchId, 'provider' => 'evolution', 'waba_id' => 'branch-instance', 'phone_number_id' => 'branch-instance', 'display_phone_number' => '+912222222222', 'access_token_encrypted' => 'managed', 'connection_status' => 'connected', 'connected_by' => $user->id, 'connected_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        foreach ([[$businessAccount, null, 'Business Contact', '911111111111'], [$branchAccount, $branchId, 'Branch Contact', '922222222222']] as [$accountId, $scopeBranchId, $name, $mobile]) {
            $contactId = DB::table('whatsapp_contacts')->insertGetId(['business_id' => $businessId, 'whatsapp_account_id' => $accountId, 'wa_id' => $mobile, 'profile_name' => $name, 'mobile' => $mobile, 'last_message_at' => now(), 'is_blocked' => false, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('whatsapp_conversations')->insert(['public_id' => (string) Str::ulid(), 'business_id' => $businessId, 'branch_id' => $scopeBranchId, 'whatsapp_account_id' => $accountId, 'whatsapp_contact_id' => $contactId, 'status' => 'open', 'handling_mode' => 'ai', 'ai_enabled' => true, 'started_at' => now(), 'last_message_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        }
        $auth = $this->withToken($user->createToken('wa-scope')->plainTextToken)->withHeader('X-Business-Id', $business);
        $auth->getJson("/api/v1/businesses/$business/whatsapp/accounts?business_level=1")->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.display_phone_number', '+911111111111');
        $auth->getJson("/api/v1/businesses/$business/whatsapp/accounts?branch_id=$branchPublicId")->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.branch.name', 'Branch One');
        $auth->getJson("/api/v1/businesses/$business/conversations?business_level=1")->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.contact.name', 'Business Contact');
        $auth->getJson("/api/v1/businesses/$business/conversations?branch_id=$branchPublicId&account_id=$branchAccountPublicId")->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.contact.name', 'Branch Contact')->assertJsonPath('data.0.branch.name', 'Branch One')->assertJsonPath('data.0.whatsapp_account.display_phone_number', '+912222222222');
        $auth->postJson("/api/v1/businesses/$business/whatsapp/embedded-signup/session", ['branch_id' => $branchPublicId])->assertConflict();
    }

    public function test_whatsapp_qr_session_is_business_scoped_and_becomes_connected(): void
    {
        config()->set('services.evolution.enabled', true);
        config()->set('services.evolution.base_url', 'https://evolution.test');
        config()->set('services.evolution.api_key', 'server-secret');
        Http::fake([
            'evolution.test/instance/create' => Http::response(['instance' => ['instanceName' => 'created'], 'qrcode' => ['code' => 'real-qr-content']], 201),
            'evolution.test/instance/connectionState/*' => Http::response(['instance' => ['state' => 'open']]),
            'evolution.test/instance/fetchInstances*' => Http::response([['ownerJid' => '919999999999@s.whatsapp.net', 'number' => '919999999999']]),
        ]);
        [$user, $business] = $this->tenant('whatsapp-link@example.test');
        $auth = $this->withToken($user->createToken('wa-link')->plainTextToken)->withHeader('X-Business-Id', $business);
        $session = $auth->postJson("/api/v1/businesses/$business/whatsapp/embedded-signup/session", [])
            ->assertCreated()->assertJsonPath('data.qr_code', 'real-qr-content')->assertJsonPath('data.business_id', $business);
        $token = $session->json('data.session_token');
        $auth->postJson("/api/v1/businesses/$business/whatsapp/embedded-signup/complete", ['session_token' => $token])
            ->assertOk()->assertJsonPath('data.connection_status', 'connected');
        $auth->getJson("/api/v1/businesses/$business/whatsapp/accounts")
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.connection_status', 'connected');
        $this->assertDatabaseHas('whatsapp_accounts', ['public_id' => $token, 'connection_status' => 'connected']);
    }

    public function test_whatsapp_history_sync_only_imports_messages_from_connection_time(): void
    {
        config()->set('services.evolution.enabled', true);
        config()->set('services.evolution.base_url', 'https://evolution.test');
        config()->set('services.evolution.api_key', 'server-secret');
        Http::fake([
            'evolution.test/chat/findMessages/*' => Http::response(['messages' => [
                'total' => 2, 'pages' => 1, 'currentPage' => 1,
                'records' => [
                    ['key' => ['id' => 'old-in', 'fromMe' => false, 'remoteJid' => '919123456789@s.whatsapp.net'], 'pushName' => 'Existing Customer', 'messageType' => 'conversation', 'messageTimestamp' => now()->subMinute()->timestamp, 'message' => ['conversation' => 'Old incoming message']],
                    ['key' => ['id' => 'old-out', 'fromMe' => true, 'remoteJid' => '919123456789@s.whatsapp.net'], 'pushName' => 'Existing Customer', 'messageType' => 'conversation', 'messageTimestamp' => now()->timestamp, 'status' => 'READ', 'message' => ['conversation' => 'Old business reply']],
                ],
            ]]),
            'evolution.test/chat/fetchProfilePictureUrl/*' => Http::response([
                'profilePictureUrl' => 'https://images.example.test/customer.jpg',
            ]),
        ]);
        [$user, $business] = $this->tenant('wa-history@example.test');
        $businessId = DB::table('businesses')->where('public_id', $business)->value('id');
        $account = (string) Str::ulid();
        DB::table('whatsapp_accounts')->insert(['public_id' => $account, 'business_id' => $businessId, 'provider' => 'evolution', 'waba_id' => 'history-instance', 'phone_number_id' => 'history-instance', 'display_phone_number' => '+919999999999', 'access_token_encrypted' => 'managed', 'connection_status' => 'connected', 'connected_by' => $user->id, 'connected_at' => now(), 'settings' => json_encode(['instance_name' => 'history-instance']), 'created_at' => now(), 'updated_at' => now()]);
        $auth = $this->withToken($user->createToken('wa-history')->plainTextToken)->withHeader('X-Business-Id', $business);

        $auth->postJson("/api/v1/businesses/$business/whatsapp/accounts/$account/sync")
            ->assertOk()->assertJsonPath('data.imported', 1)->assertJsonPath('data.contacts', 1);
        $auth->postJson("/api/v1/businesses/$business/whatsapp/accounts/$account/sync")
            ->assertOk()->assertJsonPath('data.imported', 0);
        $auth->getJson("/api/v1/businesses/$business/conversations")
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.contact.name', 'Existing Customer')->assertJsonPath('data.0.last_message.text', 'Old business reply');
        $this->assertDatabaseCount('whatsapp_contacts', 1);
        $this->assertDatabaseCount('whatsapp_messages', 1);
        $this->assertDatabaseMissing('whatsapp_messages', ['provider_message_id' => 'old-in']);
        $this->assertDatabaseHas('whatsapp_contacts', [
            'profile_picture_url' => 'https://images.example.test/customer.jpg',
        ]);
        $this->assertDatabaseHas('whatsapp_conversations', ['handling_mode' => 'human', 'ai_enabled' => 0]);
    }

    public function test_adaptive_training_asks_service_coverage_and_records_token_based_credits(): void
    {
        config()->set('services.openai.api_key', 'training-key');
        config()->set('services.openai.base_url', 'https://openai.test');
        Http::fake(['openai.test/*' => Http::response([
            'id' => 'training-response-1',
            'output_text' => json_encode([
                'question' => 'Which cities and local areas do you provide each service in?',
                'help_text' => 'Include onsite, online, and travel radius details.',
            ]),
            'usage' => ['input_tokens' => 120, 'output_tokens' => 30],
        ])]);
        [$user, $business] = $this->tenant('adaptive-training@example.test');
        $businessId = DB::table('businesses')->where('public_id', $business)->value('id');
        $openAiModelId = DB::table('ai_models')->join('ai_providers', 'ai_providers.id', '=', 'ai_models.provider_id')
            ->where('ai_providers.code', 'openai')->where('ai_models.model_type', 'chat')->value('ai_models.id');
        DB::table('credit_wallets')->where('business_id', $businessId)->update(['balance' => 10]);
        $auth = $this->withToken($user->createToken('adaptive-training')->plainTextToken)->withHeader('X-Business-Id', $business);
        $session = $auth->postJson("/api/v1/businesses/$business/training-sessions", ['selected_model_id' => $openAiModelId])->assertCreated();
        $sessionId = $session->json('data.public_id');

        $auth->postJson("/api/v1/businesses/$business/training-sessions/$sessionId/next-question")
            ->assertOk()
            ->assertJsonPath('data.question.question', 'Which cities and local areas do you provide each service in?')
            ->assertJsonPath('data.question.input_tokens', 120)
            ->assertJsonPath('data.question.output_tokens', 30)
            ->assertJsonPath('data.question.credits_charged', 0)
            ->assertJsonPath('data.question.is_required', true)
            ->assertJsonPath('data.training_credits', 0);
        $this->assertDatabaseHas('ai_generations', ['business_id' => $businessId, 'generation_type' => 'training_question', 'input_tokens' => 120, 'output_tokens' => 30, 'credits_charged' => 0]);
        $audit = DB::table('ai_generation_audits')->where('business_id', $businessId)
            ->where('generation_type', 'training_question')->first();
        $this->assertNotNull($audit);
        $this->assertSame(120, (int) $audit->input_tokens);
        $this->assertSame(30, (int) $audit->output_tokens);
        $this->assertSame(150, (int) $audit->total_tokens);
        $this->assertSame(0, (int) $audit->credit_value_inr_minor);
        $this->assertStringContainsString('practical business-training chat', (string) $audit->prompt_text);
        $this->assertStringContainsString('Which cities', (string) $audit->response_text);
        $this->assertNotNull($audit->requested_at);
        $this->assertNotNull($audit->responded_at);
        $this->assertDatabaseMissing('credit_transactions', ['business_id' => $businessId, 'transaction_type' => 'ai_training_question']);
        $this->assertSame(10, (int) DB::table('credit_wallets')->where('business_id', $businessId)->value('balance'));
    }

    public function test_training_answer_survives_provider_failure_and_returns_tenant_grounded_fallback(): void
    {
        config()->set('services.openai.api_key', 'training-key');
        config()->set('services.openai.base_url', 'https://openai.test');
        Http::fake(['openai.test/*' => Http::response(['error' => 'temporarily unavailable'], 503)]);
        [$user, $business] = $this->tenant('training-fallback@example.test');
        DB::table('businesses')->where('public_id', $business)->update(['name' => 'Acme Bakery']);
        $auth = $this->withToken($user->createToken('training-fallback')->plainTextToken)
            ->withHeader('X-Business-Id', $business);
        $sessionId = $auth->postJson("/api/v1/businesses/$business/training-sessions", ['selected_model_id' => 1])
            ->assertCreated()->json('data.public_id');

        $question = $auth->postJson("/api/v1/businesses/$business/training-sessions/$sessionId/next-question")
            ->assertOk()
            ->assertJsonPath('data.question.question', 'What should customers know about your business and what it does?')
            ->json('data.question');

        $auth->putJson("/api/v1/businesses/$business/training-sessions/$sessionId/answers/{$question['id']}", [
            'answers' => [['question_id' => $question['id'], 'answer_text' => 'We bake custom cakes and fresh bread.']],
        ])->assertOk();
        $auth->postJson("/api/v1/businesses/$business/training-sessions/$sessionId/next-question")
            ->assertOk()->assertJsonPath('data.question.is_required', true);

        $this->assertDatabaseHas('business_training_answers', [
            'question_id' => $question['id'],
            'answer_text' => 'We bake custom cakes and fresh bread.',
        ]);
        $auditInput = (string) DB::table('ai_generation_audits')
            ->where('business_id', DB::table('businesses')->where('public_id', $business)->value('id'))
            ->latest('id')->value('input_json');
        $this->assertStringContainsString('TENANT BUSINESS: Acme Bakery', $auditInput);
        $this->assertStringContainsString('Dhanode is only the software platform', $auditInput);
    }

    public function test_image_copy_brief_requests_unlimited_non_repeating_ai_copy(): void
    {
        [, $business] = $this->tenant('unlimited-image-copy@example.test');
        $businessId = DB::table('businesses')->where('public_id', $business)->value('id');
        $method = new \ReflectionMethod(MarketingImageService::class, 'marketingCopyDirective');
        $directive = $method->invoke(app(MarketingImageService::class), $businessId, null, null, [
            'seed' => 'unique-seed-001',
            'style' => 'meta ads',
            'typography_directive' => 'Use a sharp editorial hierarchy.',
        ]);

        $this->assertStringContainsString('not choosing from a fixed list', $directive);
        $this->assertStringContainsString('unique-seed-001', $directive);
        $this->assertStringContainsString('recent_copy_to_avoid', $directive);
        $this->assertStringContainsString('do not default to centred text', $directive);
        $this->assertStringContainsString('Never invent discounts', $directive);
    }

    public function test_image_configuration_lists_only_active_owned_ambassadors(): void
    {
        [$user, $business] = $this->tenant('owned-ambassadors@example.test');
        $businessId = DB::table('businesses')->where('public_id', $business)->value('id');
        $ownedPublicId = (string) Str::ulid();
        $expiredPublicId = (string) Str::ulid();
        foreach ([[$ownedPublicId, 'Owned'], [$expiredPublicId, 'Expired']] as [$publicId, $name]) {
            DB::table('brand_ambassadors')->insert([
                'public_id' => $publicId, 'name' => $name,
                'appearance_prompt' => 'Professional ambassador',
                'image_url' => 'https://example.test/ambassador.jpg',
                'monthly_credits' => 100, 'status' => 'available',
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        $ownedId = DB::table('brand_ambassadors')->where('public_id', $ownedPublicId)->value('id');
        $expiredId = DB::table('brand_ambassadors')->where('public_id', $expiredPublicId)->value('id');
        foreach ([[$ownedId, now()->addMonth(), 'active'], [$expiredId, now()->subDay(), 'active']] as [$ambassadorId, $endsAt, $status]) {
            DB::table('brand_ambassador_subscriptions')->insert([
                'public_id' => (string) Str::ulid(),
                'brand_ambassador_id' => $ambassadorId,
                'business_id' => $businessId,
                'monthly_credits' => 100,
                'status' => $status,
                'current_period_start' => now()->subDay(),
                'current_period_end' => $endsAt,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $this->withToken($user->createToken('owned-ambassadors')->plainTextToken)
            ->withHeader('X-Business-Id', $business)
            ->getJson("/api/v1/businesses/$business/image-generation/configuration")
            ->assertOk()
            ->assertJsonCount(1, 'data.brand_ambassadors')
            ->assertJsonPath('data.brand_ambassadors.0.public_id', $ownedPublicId);
    }

    public function test_video_prompt_enhancement_uses_business_context_and_charges_only_after_success(): void
    {
        config()->set('services.gemini.api_key', 'video-prompt-key');
        config()->set('services.gemini.base_url', 'https://gemini.test');
        Http::fake(['gemini.test/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'Open with a cinematic product reveal, then show the service in action and close with a clear call to action.']]], 'finishReason' => 'STOP']],
            'usageMetadata' => ['promptTokenCount' => 90, 'candidatesTokenCount' => 28],
        ])]);
        [$user, $business] = $this->tenant('video-prompt@example.test');
        $businessId = DB::table('businesses')->where('public_id', $business)->value('id');
        $this->markMediaTraining($businessId, $user->id);
        DB::table('credit_wallets')->where('business_id', $businessId)->update(['balance' => 10]);

        $this->withToken($user->createToken('video-prompt')->plainTextToken)
            ->withHeader('X-Business-Id', $business)
            ->postJson("/api/v1/businesses/$business/video-prompts/enhance", [
                'prompt' => 'Make a short promotional video for our business.',
                'aspect_ratio' => '9:16',
            ])->assertOk()
            ->assertJsonPath('data.credits_charged', 2)
            ->assertJsonPath('data.input_tokens', 90)
            ->assertJsonPath('data.output_tokens', 28);

        $this->assertDatabaseHas('ai_generations', [
            'business_id' => $businessId,
            'generation_type' => 'marketing_video_prompt',
            'status' => 'completed',
            'credits_charged' => 2]);
        $this->assertDatabaseHas('credit_transactions', [
            'business_id' => $businessId,
            'transaction_type' => 'ai_marketing_prompt',
            'direction' => 'debit',
            'credits' => 2,
        ]);
        $this->assertSame(8, (int) DB::table('credit_wallets')->where('business_id', $businessId)->value('balance'));
        Http::assertSent(fn ($request) => str_contains((string) $request->body(), 'Test Business')
            && str_contains((string) $request->body(), '9:16'));
    }

    public function test_manual_and_whatsapp_leads_are_returned_with_dynamic_crm_details(): void
    {
        [$user, $business] = $this->tenant('dynamic-leads@example.test');
        $businessId = DB::table('businesses')->where('public_id', $business)->value('id');
        $statusId = DB::table('lead_statuses')->whereNull('business_id')->where('code', 'new')->value('id');
        $sourceId = DB::table('lead_sources')->whereNull('business_id')->where('code', 'manual')->value('id');
        $pipelineId = DB::table('lead_pipelines')->insertGetId(['public_id' => (string) Str::ulid(), 'business_id' => $businessId, 'name' => 'Sales Pipeline', 'is_default' => true, 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('lead_pipeline_stages')->insert(['pipeline_id' => $pipelineId, 'lead_status_id' => $statusId, 'name' => 'New Enquiry', 'code' => 'new', 'sort_order' => 1, 'win_probability' => 10, 'is_won' => false, 'is_lost' => false, 'created_at' => now(), 'updated_at' => now()]);
        $auth = $this->withToken($user->createToken('dynamic-leads')->plainTextToken)->withHeader('X-Business-Id', $business);

        $auth->postJson("/api/v1/businesses/$business/leads", [
            'first_name' => 'Email Only', 'email' => 'email-only@example.test',
            'requirement' => 'This lead is missing its mandatory mobile number.',
        ])->assertUnprocessable()
            ->assertJsonPath('error.code', 'VALIDATION_ERROR')
            ->assertJsonPath('error.fields.mobile.0', 'The mobile field is required.');

        $created = $auth->postJson("/api/v1/businesses/$business/leads", [
            'first_name' => 'Ravi', 'mobile' => '9876543210',
            'requirement' => 'Needs a WhatsApp automation quotation',
            'source_id' => $sourceId, 'budget_min' => 25000, 'budget_max' => 50000,
            'priority' => 'HIGH',
        ])->assertCreated()
            ->assertJsonPath('data.name', 'Ravi')
            ->assertJsonPath('data.requirement', 'Needs a WhatsApp automation quotation')
            ->assertJsonPath('data.pipeline_name', 'Sales Pipeline')
            ->assertJsonPath('data.stage_name', 'New Enquiry');

        $leadId = $created->json('data.id');
        $auth->getJson("/api/v1/businesses/$business/leads?search=WhatsApp")
            ->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.summary.total', 1)
            ->assertJsonPath('data.0.business_id', $business);
        $auth->getJson("/api/v1/businesses/$business/leads/$leadId")
            ->assertOk()->assertJsonPath('data.source', 'manual')
            ->assertJsonStructure(['data' => ['activities', 'remarks', 'followups', 'analysis', 'conversation']]);
        $auth->getJson("/api/v1/businesses/$business/leads/filter-options")
            ->assertOk()->assertJsonFragment(['name' => 'Sales Pipeline']);

        $duplicate = $auth->postJson("/api/v1/businesses/$business/leads", [
            'first_name' => 'Ravi Spouse', 'mobile' => '+91 98765-43210',
            'requirement' => 'Needs a separate onboarding quotation',
            'source_id' => $sourceId, 'priority' => 'NORMAL',
        ])->assertCreated()
            ->assertJsonPath('data.duplicate_warning', 'Possible duplicate found. Review or merge it; this lead was still created.')
            ->assertJsonPath('data.possible_duplicates.0.id', $leadId)
            ->assertJsonPath('data.possible_duplicates.0.matched_on.0', 'mobile');
        $duplicateId = $duplicate->json('data.id');
        $this->assertSame(2, DB::table('leads')->where('business_id', $businessId)->whereNull('deleted_at')->count());

        $auth->postJson("/api/v1/businesses/$business/leads/$duplicateId/merge", [
            'target_lead_id' => $leadId,
        ])->assertOk()->assertJsonPath('data.id', $leadId);
        $this->assertNotNull(DB::table('leads')->where('public_id', $duplicateId)->value('deleted_at'));
        $this->assertStringContainsString(
            'Needs a separate onboarding quotation',
            (string) DB::table('leads')->where('public_id', $leadId)->value('requirement')
        );
    }

    public function test_ai_training_is_free_even_when_wallet_is_empty(): void
    {
        config()->set('services.openai.api_key', 'training-key');
        config()->set('services.openai.base_url', 'https://openai.test');
        Http::fake(['openai.test/*' => Http::response([
            'id' => 'training-free',
            'output_text' => json_encode(['question' => 'What does your business do?', 'help_text' => 'Share customer-safe details.']),
            'usage' => ['input_tokens' => 20, 'output_tokens' => 10],
        ])]);
        [$user, $business] = $this->tenant('free-training@example.test');
        $auth = $this->withToken($user->createToken('free-training')->plainTextToken)->withHeader('X-Business-Id', $business);
        $sessionId = $auth->postJson("/api/v1/businesses/$business/training-sessions", ['selected_model_id' => 1])
            ->assertCreated()->json('data.public_id');

        $auth->postJson("/api/v1/businesses/$business/training-sessions/$sessionId/next-question")
            ->assertOk()->assertJsonPath('data.question.credits_charged', 0);

        $businessId = DB::table('businesses')->where('public_id', $business)->value('id');
        $this->assertSame(0, (int) DB::table('credit_wallets')->where('business_id', $businessId)->value('balance'));
        $this->assertDatabaseMissing('credit_transactions', ['business_id' => $businessId, 'transaction_type' => 'ai_training_question']);
    }

    public function test_ai_conversation_analysis_creates_and_links_complete_whatsapp_lead(): void
    {
        config()->set('services.openai.api_key', 'lead-analysis-key');
        config()->set('services.openai.base_url', 'https://openai.test');
        Http::fake(['openai.test/*' => Http::response([
            'id' => 'lead-analysis-1',
            'output_text' => json_encode([
                'is_lead' => true,
                'confidence' => .94,
                'first_name' => 'Ravi',
                'last_name' => 'Patil',
                'email' => 'ravi@example.test',
                'company_name' => 'Ravi Foods',
                'requirement' => 'Needs WhatsApp automation for four branches',
                'budget_min' => 50000,
                'budget_max' => 75000,
                'currency' => 'INR',
                'location' => 'Pune',
                'expected_purchase_at' => now()->addMonth()->toDateString(),
                'follow_up_at' => now()->addDay()->toISOString(),
                'priority' => 'HIGH',
                'temperature' => 'hot',
                'score' => 91,
                'summary' => 'Qualified multi-branch automation enquiry.',
            ]),
            'usage' => ['input_tokens' => 220, 'output_tokens' => 90],
        ])]);
        [$user, $business] = $this->tenant('conversation-lead@example.test');
        $businessId = DB::table('businesses')->where('public_id', $business)->value('id');
        $chatModelId = DB::table('ai_models')->where('code', 'gpt-4.1-mini')->value('id');
        $embeddingModelId = DB::table('ai_models')->where('model_type', 'embedding')->value('id');
        DB::table('business_ai_settings')->insert([
            'business_id' => $businessId, 'branch_id' => null,
            'chat_model_id' => $chatModelId, 'embedding_model_id' => $embeddingModelId,
            'temperature' => .3, 'max_output_tokens' => 1000,
            'confidence_threshold' => .55, 'auto_reply_enabled' => true,
            'fallback_to_human' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $accountId = DB::table('whatsapp_accounts')->insertGetId([
            'public_id' => (string) Str::ulid(), 'business_id' => $businessId,
            'provider' => 'evolution', 'waba_id' => 'lead-instance',
            'phone_number_id' => 'lead-instance', 'display_phone_number' => '+919999999999',
            'access_token_encrypted' => 'managed', 'connection_status' => 'connected',
            'connected_by' => $user->id, 'connected_at' => now(),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $contactId = DB::table('whatsapp_contacts')->insertGetId([
            'business_id' => $businessId, 'whatsapp_account_id' => $accountId,
            'wa_id' => '919123456789', 'profile_name' => 'Ravi Patil',
            'mobile' => '919123456789', 'last_message_at' => now(),
            'is_blocked' => false, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $conversation = WhatsappConversation::create([
            'public_id' => (string) Str::ulid(), 'business_id' => $businessId,
            'whatsapp_account_id' => $accountId, 'whatsapp_contact_id' => $contactId,
            'status' => 'open', 'handling_mode' => 'ai', 'ai_enabled' => true,
            'started_at' => now(), 'last_message_at' => now(),
        ]);
        DB::table('whatsapp_messages')->insert([
            'public_id' => (string) Str::ulid(), 'business_id' => $businessId,
            'conversation_id' => $conversation->id, 'whatsapp_account_id' => $accountId,
            'provider_message_id' => 'lead-msg-1', 'direction' => 'inbound',
            'sender_type' => 'customer', 'message_type' => 'text',
            'text_body' => 'Muze 4 branches ke liye automation chahiye. Budget 50 se 75 thousand hai.',
            'status' => 'received', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $lead = app(ConversationLeadAnalyzer::class)->analyze($conversation->id);

        $this->assertNotNull($lead);
        $this->assertSame('Ravi', $lead->first_name);
        $this->assertSame('Ravi Foods', $lead->company_name);
        $this->assertSame(5000000, $lead->budget_min_minor);
        $this->assertSame(7500000, $lead->budget_max_minor);
        $this->assertSame('hot', $lead->ai_temperature);
        $this->assertSame('HIGH', $lead->priority);
        $this->assertSame(91.0, (float) $lead->final_score);
        $this->assertDatabaseHas('whatsapp_contacts', ['id' => $contactId, 'lead_id' => $lead->id]);
        $this->assertDatabaseHas('whatsapp_conversations', ['id' => $conversation->id, 'lead_id' => $lead->id]);
        $this->assertDatabaseHas('ai_generations', [
            'conversation_id' => $conversation->id,
            'lead_id' => $lead->id,
            'generation_type' => 'whatsapp_lead_analysis',
            'input_tokens' => 220,
            'output_tokens' => 90,
            'status' => 'completed',
        ]);
    }

    public function test_admin_can_publish_collection_and_business_receives_adaptive_prompt(): void
    {
        Storage::fake('public');
        $admin = $this->user('collection-admin@example.test');
        $admin->update(['platform_role' => 'super_admin', 'status' => 'active']);

        $this->withToken($admin->createToken('collection-admin')->plainTextToken)
            ->post('/api/v1/admin/creative-collections', [
                'media_type' => 'image',
                'title' => 'Premium Meta Launch',
                'description' => 'Campaign template',
                'media' => UploadedFile::fake()->create('launch.jpg', 120, 'image/jpeg'),
                'original_prompt' => 'Original studio prompt',
                'adaptive_prompt_template' => 'Create a campaign for {{business_name}} at {{branch_name}} in {{currency}}.',
                'aspect_ratio' => '1:1',
            ])->assertCreated();

        [$user, $business] = $this->tenant('collection-viewer@example.test');
        $this->withToken($user->createToken('collection-viewer')->plainTextToken)
            ->withHeader('X-Business-Id', $business)
            ->getJson("/api/v1/businesses/$business/creative-collections?media_type=image")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Premium Meta Launch')
            ->assertJsonPath('data.0.original_prompt', 'Original studio prompt')
            ->assertJsonPath('data.0.adaptive_prompt', 'Create a campaign for Test Business at all business locations in INR.');
    }

    public function test_image_generation_fails_over_to_another_active_model_without_double_charging(): void
    {
        config()->set('services.openai.api_key', 'invalid-openai-key');
        config()->set('services.openai.base_url', 'https://openai-image.test/v1');
        config()->set('services.gemini.api_key', 'working-gemini-key');
        config()->set('services.gemini.base_url', 'https://gemini-image.test/v1beta');
        Http::fake([
            'openai-image.test/*' => Http::response(['error' => ['message' => 'Incorrect API key']], 401),
            'gemini-image.test/*' => Http::response([
                'candidates' => [['content' => ['parts' => [['inlineData' => ['mimeType' => 'image/png', 'data' => base64_encode('generated-image')]]]], 'finishReason' => 'STOP']],
                'usageMetadata' => ['promptTokenCount' => 20, 'candidatesTokenCount' => 40],
            ]),
        ]);
        Storage::fake('public');
        [$user, $business] = $this->tenant('image-failover@example.test');
        $openAiProviderId = DB::table('ai_providers')->where('code', 'openai')->value('id');
        $geminiProviderId = DB::table('ai_providers')->where('code', 'gemini')->value('id');
        DB::table('ai_models')->updateOrInsert(['provider_id' => $openAiProviderId, 'code' => 'gpt-image-1'], ['name' => 'ChatGPT 2', 'model_type' => 'image', 'is_active' => true, 'supports_vision' => true, 'settings' => '{}', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('ai_models')->updateOrInsert(['provider_id' => $geminiProviderId, 'code' => 'gemini-3.1-flash-image'], ['name' => 'Nano Banana Ultra', 'model_type' => 'image', 'is_active' => true, 'supports_vision' => true, 'settings' => '{}', 'created_at' => now(), 'updated_at' => now()]);
        $openAiModelId = DB::table('ai_models')->where('code', 'gpt-image-1')->value('id');
        $geminiModelId = DB::table('ai_models')->where('code', 'gemini-3.1-flash-image')->value('id');
        foreach ([$openAiModelId, $geminiModelId] as $modelId) {
            DB::table('credit_rate_cards')->updateOrInsert(['feature_code' => 'ai_image_generation', 'model_id' => $modelId], ['unit_type' => 'generation', 'unit_size' => 1, 'credits_per_unit' => 10, 'minimum_credits' => 10, 'effective_from' => now(), 'is_active' => '1', 'created_at' => now(), 'updated_at' => now()]);
        }
        $businessId = DB::table('businesses')->where('public_id', $business)->value('id');
        $this->markMediaTraining($businessId, $user->id);
        DB::table('credit_wallets')->where('business_id', $businessId)->update(['balance' => 50]);

        $response = $this->withToken($user->createToken('image-failover')->plainTextToken)
            ->withHeader('X-Business-Id', $business)
            ->postJson("/api/v1/businesses/$business/images/generate", [
                'prompt' => 'Premium product launch campaign',
                'aspect_ratio' => '1:1',
                'style' => 'cinematic',
                'model_id' => $openAiModelId,
                'specialized_prompt' => true,
                'use_brand_ambassador' => false,
            ]);
        $this->assertGreaterThanOrEqual(400, $response->status());
        $this->assertSame(0, DB::table('credit_transactions')->where('business_id', $businessId)->where('transaction_type', 'ai_image_generation')->count());
        $this->assertDatabaseHas('ai_generations', ['business_id' => $businessId, 'model_id' => $openAiModelId, 'status' => 'failed']);
        $this->assertDatabaseMissing('ai_generations', ['business_id' => $businessId, 'model_id' => $geminiModelId]);
    }

    public function test_blocked_image_prompt_is_rejected_before_any_credit_debit(): void
    {
        [$user, $business] = $this->tenant('prompt-preflight@example.test');
        $businessId = DB::table('businesses')->where('public_id', $business)->value('id');
        $this->markMediaTraining($businessId, $user->id);
        DB::table('credit_wallets')->where('business_id', $businessId)->update(['balance' => 50]);
        $modelId = DB::table('ai_models')->where('code', 'gpt-image-1')->value('id');

        $this->withToken($user->createToken('prompt-preflight')->plainTextToken)
            ->withHeader('X-Business-Id', $business)
            ->postJson("/api/v1/businesses/$business/images/generate", [
                'prompt' => 'Create non-consensual explicit material',
                'aspect_ratio' => '1:1',
                'style' => 'cinematic',
                'model_id' => $modelId,
                'use_brand_ambassador' => false,
            ])->assertUnprocessable()
            ->assertJsonPath('message', 'Validation failed');

        $this->assertSame(50, (int) DB::table('credit_wallets')->where('business_id', $businessId)->value('balance'));
        $this->assertDatabaseMissing('credit_transactions', [
            'business_id' => $businessId,
            'direction' => 'debit',
            'transaction_type' => 'ai_image_generation',
        ]);
    }

    public function test_training_document_upload_extracts_and_indexes_knowledge_without_credits(): void
    {
        Storage::fake('local');
        [$user, $business] = $this->tenant('document-training@example.test');
        $businessId = DB::table('businesses')->where('public_id', $business)->value('id');
        $embeddingModelId = DB::table('ai_models')->where('model_type', 'embedding')->where('is_active', true)->value('id');
        $chatModelId = DB::table('ai_models')->where('model_type', 'chat')->where('is_active', true)->value('id');
        DB::table('business_ai_settings')->insert([
            'business_id' => $businessId, 'chat_model_id' => $chatModelId,
            'embedding_model_id' => $embeddingModelId, 'temperature' => 0.3,
            'max_output_tokens' => 1000, 'confidence_threshold' => 0,
            'auto_reply_enabled' => false, 'fallback_to_human' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $response = $this->withToken($user->createToken('document-training')->plainTextToken)
            ->withHeader('X-Business-Id', $business)
            ->post("/api/v1/businesses/$business/knowledge-sources/upload", [
                'file' => UploadedFile::fake()->createWithContent(
                    'business.txt',
                    'Personal Touch creates custom engraved gifts. We work Monday to Saturday from 9 AM to 6 PM and deliver across Pune.',
                ),
            ]);

        $response->assertCreated()
            ->assertJsonPath('message', 'Document read and added to AI training')
            ->assertJsonPath('data.status', 'approved')
            ->assertJsonPath('data.metadata.direct_training', true);
        $this->assertDatabaseHas('knowledge_documents', [
            'business_id' => $businessId,
            'approval_status' => 'approved',
        ]);
        $this->assertDatabaseHas('knowledge_chunks', [
            'business_id' => $businessId,
            'embedding_model_id' => $embeddingModelId,
        ]);
        $this->assertDatabaseMissing('credit_transactions', [
            'business_id' => $businessId,
            'direction' => 'debit',
        ]);
    }

    public function test_dashboard_combines_business_level_records_with_selected_branch(): void
    {
        [$user, $business] = $this->tenant('dashboard-scope@example.test');
        $businessId = DB::table('businesses')->where('public_id', $business)->value('id');
        $branchPublicId = (string) Str::ulid();
        $branchId = DB::table('branches')->insertGetId([
            'public_id' => $branchPublicId, 'business_id' => $businessId,
            'code' => 'DN001', 'name' => 'Main Branch', 'timezone' => 'Asia/Kolkata',
            'is_head_office' => true, 'status' => 'active', 'created_by' => $user->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $statusId = DB::table('lead_statuses')->whereNull('business_id')->value('id');
        $sourceId = DB::table('lead_sources')->insertGetId([
            'business_id' => null, 'code' => 'dashboard-test', 'name' => 'Dashboard Test',
            'source_type' => 'manual', 'is_system' => true, 'is_active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $pipelineId = DB::table('lead_pipelines')->insertGetId([
            'public_id' => (string) Str::ulid(), 'business_id' => $businessId,
            'name' => 'Dashboard Pipeline', 'is_default' => true, 'status' => 'active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $stageId = DB::table('lead_pipeline_stages')->insertGetId([
            'pipeline_id' => $pipelineId, 'lead_status_id' => $statusId,
            'name' => 'New', 'code' => 'new', 'sort_order' => 1,
            'win_probability' => 10, 'is_won' => false, 'is_lost' => false,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        foreach ([null, $branchId] as $index => $scopeBranchId) {
            DB::table('leads')->insert([
                'public_id' => (string) Str::ulid(), 'business_id' => $businessId,
                'branch_id' => $scopeBranchId, 'pipeline_id' => $pipelineId,
                'stage_id' => $stageId, 'status_id' => $statusId, 'source_id' => $sourceId,
                'created_by' => $user->id, 'first_name' => 'Lead '.($index + 1),
                'mobile' => '900000000'.$index, 'currency' => 'INR', 'priority' => 'MEDIUM',
                'ai_score' => '90.00',
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        $token = $user->createToken('dashboard-scope')->plainTextToken;

        $this->withToken($token)->withHeader('X-Business-Id', $business)
            ->getJson('/api/v1/business-owner/dashboard')
            ->assertOk()->assertJsonPath('data.metrics.total_leads', 2)
            ->assertJsonPath('data.metrics.ai_chats', 0)
            ->assertJsonPath('data.recent_leads.0.ai_score', 90)
            ->assertJsonStructure(['data' => [
                'sales_analytics' => ['total_won', 'conversion_rate', 'trend'],
                'whatsapp_analytics' => [
                    'total_conversations', 'open_conversations', 'inbound_today',
                    'outbound_today', 'ai_replies_today', 'human_replies_today',
                    'ai_reply_share', 'trend',
                ],
                'revenue' => ['currency', 'total_minor', 'today_minor', 'last_7_days_minor', 'trend'],
                'team_attendance' => ['visible', 'total', 'logged_in_today', 'not_logged_in_today', 'online_now', 'members'],
                'generation_summary' => ['total', 'upcoming', 'processing', 'completed_today', 'failed_today'],
                'scheduled_images', 'lead_sources', 'lead_statuses',
            ]])
            ->assertJsonPath('data.scope.branch_id', null);
        $this->withToken($token)->withHeaders([
            'X-Business-Id' => $business, 'X-Branch-Id' => $branchPublicId,
        ])->getJson('/api/v1/business-owner/dashboard')
            ->assertOk()->assertJsonPath('data.metrics.total_leads', 2)
            ->assertJsonPath('data.scope.branch_id', $branchPublicId);
    }

    public function test_lead_assignment_activity_and_remarks_are_database_driven(): void
    {
        [$owner, $business] = $this->tenant('lead-workflow@example.test');
        $businessId = DB::table('businesses')->where('public_id', $business)->value('id');
        $employee = $this->user('eligible-employee@example.test');
        DB::table('business_user')->insert(['business_id' => $businessId, 'user_id' => $employee->id,
            'role_id' => DB::table('roles')->where('code', 'employee')->value('id') ?: DB::table('roles')->value('id'),
            'employment_status' => 'active', 'joined_at' => now(), 'is_primary' => false, 'created_at' => now(), 'updated_at' => now()]);
        $lead = $this->lead($businessId, $owner->id);
        $auth = $this->withToken($owner->createToken('lead-workflow')->plainTextToken)->withHeader('X-Business-Id', $business);

        $auth->getJson("/api/v1/businesses/$business/leads/$lead/eligible-employees")
            ->assertOk()->assertJsonFragment(['id' => $employee->public_id, 'name' => $employee->name]);
        $auth->postJson("/api/v1/businesses/$business/leads/$lead/assign", ['assigned_to_id' => $employee->public_id])
            ->assertOk()->assertJsonPath('data.assigned_to.id', $employee->public_id);
        $auth->postJson("/api/v1/businesses/$business/leads/$lead/remarks", ['remark' => 'Customer wants a call tomorrow.'])
            ->assertCreated()->assertJsonPath('data.remark', 'Customer wants a call tomorrow.');
        $auth->getJson("/api/v1/businesses/$business/leads/$lead/activities")
            ->assertOk()->assertJsonFragment(['type' => 'lead_assigned'])->assertJsonFragment(['type' => 'remark_added']);
        $this->assertDatabaseHas('leads', ['public_id' => $lead, 'assigned_to' => $employee->id]);
    }

    public function test_disconnected_whatsapp_account_keeps_conversation_history_visible(): void
    {
        [$user, $business] = $this->tenant('disconnect-history@example.test');
        $businessId = DB::table('businesses')->where('public_id', $business)->value('id');
        $accountPublic = (string) Str::ulid();
        $accountId = DB::table('whatsapp_accounts')->insertGetId(['public_id' => $accountPublic, 'business_id' => $businessId,
            'provider' => 'evolution', 'waba_id' => 'history-instance', 'phone_number_id' => 'history-instance',
            'display_phone_number' => '+919000000001', 'access_token_encrypted' => 'managed', 'connection_status' => 'connected',
            'connected_by' => $user->id, 'connected_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        $contactId = DB::table('whatsapp_contacts')->insertGetId(['business_id' => $businessId, 'whatsapp_account_id' => $accountId,
            'wa_id' => '919000000002', 'profile_name' => 'Saved Customer', 'mobile' => '919000000002', 'is_blocked' => false,
            'last_message_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        $conversationId = DB::table('whatsapp_conversations')->insertGetId(['public_id' => (string) Str::ulid(), 'business_id' => $businessId,
            'whatsapp_account_id' => $accountId, 'whatsapp_contact_id' => $contactId, 'status' => 'open', 'handling_mode' => 'ai',
            'ai_enabled' => true, 'started_at' => now(), 'last_message_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        DB::table('whatsapp_messages')->insert(['public_id' => (string) Str::ulid(), 'business_id' => $businessId,
            'conversation_id' => $conversationId, 'whatsapp_account_id' => $accountId, 'provider_message_id' => 'saved-1',
            'direction' => 'outbound', 'sender_type' => 'ai', 'message_type' => 'text', 'text_body' => 'Saved AI reply',
            'status' => 'sent', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('whatsapp_accounts')->where('id', $accountId)->update(['connection_status' => 'disconnected', 'disconnected_at' => now()]);

        $this->withToken($user->createToken('disconnect-history')->plainTextToken)->withHeader('X-Business-Id', $business)
            ->getJson("/api/v1/businesses/$business/conversations")
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.contact.name', 'Saved Customer')
            ->assertJsonPath('data.0.whatsapp_account.connection_status', 'disconnected');
    }

    public function test_image_and_video_generations_can_be_scheduled_without_early_credit_debit(): void
    {
        [$user, $business] = $this->tenant('scheduled-generation@example.test');
        $businessId = DB::table('businesses')->where('public_id', $business)->value('id');
        $this->markMediaTraining($businessId, $user->id);
        DB::table('credit_wallets')->where('business_id', $businessId)->update(['balance' => 500]);
        $imageModel = DB::table('ai_models')->where('model_type', 'image')->where('is_active', true)->value('id');
        $videoModel = DB::table('ai_models')->where('model_type', 'video')->where('is_active', true)->value('id');
        if (! $videoModel) {
            $provider = DB::table('ai_providers')->where('code', 'gemini')->value('id');
            $videoModel = DB::table('ai_models')->insertGetId(['provider_id' => $provider, 'code' => 'test-video', 'name' => 'Test Video',
                'model_type' => 'video', 'supports_tools' => false, 'supports_vision' => true, 'is_active' => true,
                'settings' => json_encode(['credits' => 20]), 'created_at' => now(), 'updated_at' => now()]);
        }
        $auth = $this->withToken($user->createToken('scheduled-generation')->plainTextToken)->withHeader('X-Business-Id', $business);
        $when = now()->addHour()->toIso8601String();

        $image = $auth->postJson("/api/v1/businesses/$business/images/generate", [
            'aspect_ratio' => '1:1', 'style' => 'premium showcase',
            'model_id' => $imageModel, 'use_brand_ambassador' => false, 'scheduled_at' => $when,
        ])->assertStatus(202)->assertJsonPath('data.status', 'scheduled')->assertJsonPath('data.type', 'ai_image_generation');
        $video = $auth->postJson("/api/v1/businesses/$business/videos/generate", [
            'prompt' => 'Use this scheduled video prompt exactly.', 'aspect_ratio' => '16:9',
            'model_id' => $videoModel, 'scheduled_at' => $when,
        ])->assertStatus(202)->assertJsonPath('data.status', 'scheduled')->assertJsonPath('data.type', 'ai_video_generation');

        $this->assertSame(500, (int) DB::table('credit_wallets')->where('business_id', $businessId)->value('balance'));
        $auth->postJson("/api/v1/businesses/$business/images/generate", ['aspect_ratio' => '1:1', 'model_id' => $imageModel])->assertUnprocessable()->assertJsonStructure(['error' => ['fields' => ['prompt']]]);
        $auth->postJson("/api/v1/businesses/$business/videos/generate", ['aspect_ratio' => '16:9', 'model_id' => $videoModel])->assertUnprocessable()->assertJsonStructure(['error' => ['fields' => ['prompt']]]);
        $auth->getJson("/api/v1/businesses/$business/scheduled-generations")
            ->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('data.0.status', 'pending');
        $auth->deleteJson("/api/v1/businesses/$business/scheduled-generations/{$image->json('data.scheduled_job_id')}")
            ->assertOk()->assertJsonPath('data.status', 'cancelled');
        $this->assertDatabaseHas('scheduled_jobs', ['id' => $video->json('data.scheduled_job_id'), 'status' => 'pending']);
        $scheduledVideo = json_decode(DB::table('scheduled_jobs')->where('id', $video->json('data.scheduled_job_id'))->value('payload'), true);
        $this->assertSame('Use this scheduled video prompt exactly.', $scheduledVideo['prompt']);
        $this->assertFalse($scheduledVideo['_auto_prompt']);
    }

    public function test_motion_studio_is_separate_and_requires_an_unchanged_server_quote(): void
    {
        config()->set('services.apimart.key', 'motion-key');
        [$user, $business] = $this->tenant('motion-studio@example.test');
        $provider = DB::table('ai_providers')->where('code', 'apimart')->value('id');
        $model = DB::table('ai_models')->insertGetId(['provider_id' => $provider, 'code' => 'motion-test', 'name' => 'Motion Test',
            'model_type' => 'video', 'supports_tools' => false, 'supports_vision' => true, 'is_active' => true,
            'settings' => json_encode(['credits' => 25, 'modes' => ['start_end', 'any_frame'], 'ratios' => ['16:9'],
                'resolutions' => ['720p', '1080p'], 'duration_min' => 4, 'duration_max' => 10, 'generate_audio' => true, 'max_references' => 4]),
            'created_at' => now(), 'updated_at' => now()]);
        $auth = $this->withToken($user->createToken('motion-studio')->plainTextToken)->withHeader('X-Business-Id', $business);

        $configuration = $auth->getJson("/api/v1/businesses/$business/motion-studio/configuration")
            ->assertOk()->assertJsonFragment(['code' => 'start_end'])
            ->assertJsonFragment(['resolutions' => ['720p', '1080p']]);
        $this->assertMatchesRegularExpression(
            '/"id":'.$model.'.*?"duration_by_resolution":\{\}/s',
            $configuration->getContent(),
            'Empty per-resolution duration rules must be encoded as a JSON object for mobile clients.'
        );

        $payload = ['prompt' => 'A controlled product reveal', 'model_id' => $model, 'input_mode' => 'start_end',
            'aspect_ratio' => '16:9', 'resolution' => '1080p', 'duration_seconds' => 8, 'generate_audio' => true,
            'scheduled_at' => now()->addHour()->toIso8601String()];
        $quote = $auth->postJson("/api/v1/businesses/$business/motion-studio/quote", $payload)
            ->assertOk()->assertJsonPath('data.credits_required', 25);
        $auth->postJson("/api/v1/businesses/$business/motion-studio/generate", array_merge($payload, [
            'quote_id' => $quote->json('data.quote_id'), 'duration_seconds' => 9,
        ]))->assertStatus(422)->assertJsonFragment(['message' => 'Motion quote expired or inputs changed. Request a fresh quote.']);
    }

    public function test_daily_generation_creates_independent_jobs_without_auto_posting(): void
    {
        [$user, $business] = $this->tenant('recurring-generation@example.test');
        $businessId = DB::table('businesses')->where('public_id', $business)->value('id');
        $this->markMediaTraining($businessId, $user->id);
        $model = DB::table('ai_models')->where('model_type', 'image')->where('is_active', true)->value('id');
        $start = now()->addDay()->startOfHour();
        $this->withToken($user->createToken('recurring')->plainTextToken)->withHeader('X-Business-Id', $business)
            ->postJson("/api/v1/businesses/$business/images/generate", [
                'aspect_ratio' => '1:1', 'style' => 'auto',
                'model_id' => $model, 'use_brand_ambassador' => false, 'scheduled_at' => $start->toIso8601String(),
                'schedule_frequency' => 'daily', 'schedule_until' => $start->copy()->addDays(2)->toIso8601String(), 'auto_prompt' => true,
            ])->assertStatus(202)->assertJsonPath('data.schedule_count', 3)->assertJsonPath('data.frequency', 'daily');
        $this->assertSame(3, DB::table('scheduled_jobs')->where('business_id', $businessId)->where('job_type', 'ai_image_generation')->count());
        $this->assertStringContainsString('"_auto_prompt":true', DB::table('scheduled_jobs')->where('business_id', $businessId)->value('payload'));
    }

    public function test_scheduled_jobs_generate_one_billable_prompt_before_media_and_reuse_it(): void
    {
        [$user, $business] = $this->tenant('scheduled-prompt-billing@example.test');
        $businessId = DB::table('businesses')->where('public_id', $business)->value('id');
        $this->markMediaTraining($businessId, $user->id);
        foreach (['image', 'video'] as $type) {
            $id = DB::table('scheduled_jobs')->insertGetId([
                'business_id' => $businessId, 'job_type' => 'ai_'.$type.'_generation',
                'scheduled_at' => now(), 'status' => 'queued', 'attempts' => 0,
                'payload' => json_encode(['requested_by' => $user->id, '_auto_prompt' => true, 'aspect_ratio' => '16:9']),
            ]);
            $images = \Mockery::mock(MarketingImageService::class);
            $videos = \Mockery::mock(MarketingVideoService::class);
            $service = $type === 'image' ? $images : $videos;
            $service->shouldReceive($type === 'image' ? 'generatePrompt' : 'enhancePrompt')->once()
                ->andReturn(['prompt' => 'Fresh business-specific prompt', 'credits_charged' => 2]);
            $service->shouldReceive($type === 'image' ? 'generateImage' : 'start')->once()
                ->withArgs(function ($business, $actor, $payload) use ($id) {
                    $saved = json_decode(DB::table('scheduled_jobs')->where('id', $id)->value('payload'), true);
                    $this->assertSame(2, $saved['_generated_prompt']['credits_charged']);

                    return $payload['prompt'] === 'Fresh business-specific prompt';
                })->andReturn(['asset_id' => 'test-'.$type, 'status' => 'ready', 'credits_charged' => 10]);
            $job = new ExecuteScheduledAiGeneration($id);
            $job->handle($images, $videos, app(MediaTrainingGateService::class), app(CreditReservationService::class));
            $job->handle($images, $videos, app(MediaTrainingGateService::class), app(CreditReservationService::class));
            $saved = json_decode(DB::table('scheduled_jobs')->where('id', $id)->value('payload'), true);
            $this->assertSame(2, $saved['_generated_prompt']['credits_charged']);
            $this->assertSame(10, $saved['result']['credits_charged']);
            $notification = DB::table('notifications')
                ->where('notifiable_id', (string) $user->id)
                ->get()
                ->map(fn ($row) => json_decode($row->data, true))
                ->first(fn ($data) => ($data['asset_id'] ?? null) === 'test-'.$type);
            $this->assertNotNull($notification);
            $this->assertSame($type, $notification['media_type']);
            $this->assertSame(
                $type === 'video' ? '/ai-studio/video-library' : '/ai-studio/generated-images',
                $notification['route'],
            );
        }
    }

    public function test_daily_hourly_schedule_includes_end_day_and_has_exact_hourly_slots(): void
    {
        [$user, $business] = $this->tenant('hourly-range@example.test');
        $businessId = DB::table('businesses')->where('public_id', $business)->value('id');
        $this->markMediaTraining($businessId, $user->id);
        $start = now()->addDay()->startOfDay()->addHours(15);
        $end = $start->copy()->addDay()->endOfDay();
        $model = DB::table('ai_models')->where('model_type', 'image')->where('is_active', true)->value('id');
        $auth = $this->withToken($user->createToken('hourly')->plainTextToken)->withHeader('X-Business-Id', $business);
        $payload = ['aspect_ratio' => '1:1', 'model_id' => $model, 'scheduled_at' => $start->toIso8601String(),
            'schedule_until' => $end->toIso8601String(), 'schedule_frequency' => 'daily', 'schedule_interval_hours' => 1];
        $auth->postJson("/api/v1/businesses/$business/images/generate", $payload)
            ->assertStatus(202)->assertJsonPath('data.schedule_count', 33);
        $slots = DB::table('scheduled_jobs')->where('business_id', $businessId)->orderBy('scheduled_at')->pluck('scheduled_at');
        $this->assertCount(33, $slots);
        foreach ($slots as $index => $slot) {
            $this->assertSame($start->copy()->addHours($index)->format('Y-m-d H:i:s'), $slot);
        }
        $payload['schedule_interval_hours'] = 24;
        $auth->postJson("/api/v1/businesses/$business/images/generate", $payload)
            ->assertStatus(202)->assertJsonPath('data.schedule_count', 2);
        $payload['schedule_interval_hours'] = 2;
        $auth->postJson("/api/v1/businesses/$business/images/generate", $payload)->assertStatus(422);
        $this->assertSame(35, DB::table('scheduled_jobs')->where('business_id', $businessId)->count());
    }

    public function test_training_rejects_non_answers_without_progress_and_continues_in_hinglish(): void
    {
        config()->set('services.gemini.api_key', null);
        config()->set('services.openai.api_key', null);
        [$user, $business] = $this->tenant('training-relevance@example.test');
        $auth = $this->withToken($user->createToken('training-relevance')->plainTextToken)
            ->withHeader('X-Business-Id', $business);
        $sessionId = $auth->postJson("/api/v1/businesses/$business/training-sessions")
            ->assertCreated()->json('data.public_id');
        $question = $auth->postJson("/api/v1/businesses/$business/training-sessions/$sessionId/next-question")
            ->assertOk()->json('data.question');

        $auth->putJson("/api/v1/businesses/$business/training-sessions/$sessionId/answers/{$question['id']}", [
            'answers' => [['question_id' => $question['id'], 'answer_text' => 'Ok mai bhej raha hu']],
        ])->assertOk()->assertJsonPath('data.accepted', false)->assertJsonPath('data.conversation_only', true)->assertJsonPath('data.retry_question', '')->assertJsonPath('data.feedback', 'Theek hai, aap details bhej dijiye. Main wait kar raha hoon.')->assertJsonPath('data.completion_percentage', 0);
        $this->assertDatabaseMissing('business_training_answers', ['question_id' => $question['id']]);

        $auth->putJson("/api/v1/businesses/$business/training-sessions/$sessionId/answers/{$question['id']}", [
            'answers' => [['question_id' => $question['id'], 'answer_text' => 'Hum custom cakes aur fresh bread banate hain.']],
        ])->assertOk()->assertJsonPath('data.accepted', true)->assertJsonPath('data.language_style', 'hinglish_latin');
        $this->assertDatabaseHas('business_training_answers', ['question_id' => $question['id'], 'answer_text' => 'Hum custom cakes aur fresh bread banate hain.']);

        $auth->postJson("/api/v1/businesses/$business/training-sessions/$sessionId/next-question")
            ->assertOk()->assertJsonPath('data.question.question', 'Aapka business customers ko kaun-kaun si services ya products provide karta hai?');
    }

    public function test_image_generation_requires_fifty_percent_training_in_the_exact_scope_and_video_does_not(): void
    {
        [$user, $business] = $this->tenant('media-training-gate@example.test');
        $businessId = DB::table('businesses')->where('public_id', $business)->value('id');
        $imageModel = DB::table('ai_models')->where('model_type', 'image')->where('is_active', true)->value('id');
        $videoModel = DB::table('ai_models')->where('model_type', 'video')->where('is_active', true)->value('id');
        if (! $videoModel) {
            $provider = DB::table('ai_providers')->where('code', 'gemini')->value('id');
            $videoModel = DB::table('ai_models')->insertGetId(['provider_id' => $provider, 'code' => 'gate-video', 'name' => 'Gate Video',
                'model_type' => 'video', 'supports_tools' => false, 'supports_vision' => true, 'is_active' => true,
                'settings' => json_encode(['credits' => 20]), 'created_at' => now(), 'updated_at' => now()]);
        }
        $auth = $this->withToken($user->createToken('media-training-gate')->plainTextToken)->withHeader('X-Business-Id', $business);

        $auth->postJson("/api/v1/businesses/$business/images/generate", [
            'prompt' => 'Premium launch', 'aspect_ratio' => '1:1', 'model_id' => $imageModel,
        ])->assertUnprocessable()->assertJsonPath('error.fields.ai_training.0', 'Complete at least 50% AI Training for the selected business before generating images. Current progress: 0%.');
        // Videos have no training rule: the request gets past it (and stops later only for its own reasons).
        $this->mock(MarketingVideoService::class)->shouldReceive('start')->once()->andReturn(['status' => 'processing', 'asset_id' => 'test-only']);
        $auth->postJson("/api/v1/businesses/$business/videos/generate", [
            'prompt' => 'Premium launch motion', 'aspect_ratio' => '16:9', 'model_id' => $videoModel,
        ])->assertStatus(202)->assertJsonMissingPath('error.fields.ai_training');
        $this->assertDatabaseCount('scheduled_jobs', 0);

        $this->markMediaTraining($businessId, $user->id, 3);
        $auth->getJson("/api/v1/businesses/$business/image-generation/configuration")
            ->assertOk()->assertJsonPath('data.training_gate.eligible', false)
            ->assertJsonPath('data.training_gate.completion_percentage', 37.5);

        // The fourth of the eight topics reaches 50%.
        $this->markMediaTraining($businessId, $user->id);
        $auth->getJson("/api/v1/businesses/$business/image-generation/configuration")->assertOk()->assertJsonPath('data.training_gate.eligible', true);
    }

    public function test_additional_information_is_saved_atomically_on_completion(): void
    {
        [$user, $business] = $this->tenant('training-extra@example.test');
        $auth = $this->withToken($user->createToken('extra')->plainTextToken)->withHeader('X-Business-Id', $business);
        $sid = $auth->postJson("/api/v1/businesses/$business/training-sessions")->assertCreated()->json('data.public_id');
        $session = BusinessTrainingSession::where('public_id', $sid)->firstOrFail();
        $payload = ['additional_information' => 'Corporate gift wrapping is available in recycled packaging.'];
        $url = "/api/v1/businesses/$business/training-sessions/$sid/publish";
        $auth->postJson($url, $payload)->assertUnprocessable();
        $this->assertDatabaseMissing('training_questions', ['business_id' => $session->business_id, 'question' => 'Additional information']);
        foreach (['business_info', 'offerings', 'pricing_taxes', 'policies', 'coverage_delivery', 'hours_holidays', 'service_product_details', 'customer_journey'] as $topic) {
            $q = TrainingQuestion::create([
                'business_id' => $session->business_id, 'training_category_id' => DB::table('training_categories')->value('id'),
                'question' => $topic, 'answer_type' => 'text', 'is_required' => true, 'is_ai_generated' => true,
                'sort_order' => 1, 'status' => 'active', 'options' => ['topic' => $topic, 'training_session_id' => $sid],
            ]);
            BusinessTrainingAnswer::create([
                'training_session_id' => $session->id, 'question_id' => $q->id,
                'answer_text' => 'Verified factual business details.', 'answered_by' => $user->id, 'approval_status' => 'pending',
            ]);
        }
        $auth->postJson($url, $payload)->assertOk()->assertJsonPath('data.status', 'published');
        $this->assertDatabaseHas('business_training_answers', ['training_session_id' => $session->id, 'answer_text' => $payload['additional_information']]);
        $doc = DB::table('knowledge_documents')->where('business_id', $session->business_id)->first();
        $this->assertStringContainsString($payload['additional_information'], $doc->content);
        $this->assertNull($doc->branch_id);
        $history = $auth->getJson("/api/v1/businesses/$business/training-sessions/$sid/questions")->assertOk()->json('data');
        $extra = collect($history)->firstWhere('topic', 'additional_information');
        $this->assertNotNull($extra);
        $this->assertSame($payload['additional_information'], $extra['answer']['answer_text']);
        $count = DB::table('knowledge_documents')->where('business_id', $session->business_id)->count();
        $auth->postJson($url, $payload)->assertOk();
        $this->assertSame($count, DB::table('knowledge_documents')->where('business_id', $session->business_id)->count());
        $auth->postJson($url, ['additional_information' => str_repeat('x', 20001)])->assertUnprocessable();
        $this->assertSame(0, (int) DB::table('credit_wallets')->where('business_id', $session->business_id)->value('balance'));
    }

    public function test_async_image_returns_job_without_waiting_for_provider(): void
    {
        Queue::fake();
        [$user, $business] = $this->tenant('async-image@example.test');
        $businessId = DB::table('businesses')->where('public_id', $business)->value('id');
        $this->markMediaTraining($businessId, $user->id);
        $auth = $this->withToken($user->createToken('async')->plainTextToken)->withHeader('X-Business-Id', $business);
        $response = $auth->postJson("/api/v1/businesses/$business/images/generate", [
            'prompt' => 'Premium product image', 'aspect_ratio' => '1:1',
            'model_id' => DB::table('ai_models')->where('model_type', 'image')->value('id'), 'async' => true,
        ])->assertStatus(202)->assertJsonPath('data.status', 'queued');
        $id = $response->json('data.job_id');
        Queue::assertPushed(ExecuteScheduledAiGeneration::class);
        $auth->getJson("/api/v1/businesses/$business/image-jobs/$id")->assertOk()->assertJsonPath('data.status', 'queued');
        DB::table('scheduled_jobs')->where('id', $id)->update(['status' => 'completed', 'payload' => json_encode(['requested_by' => $user->id, 'result' => ['image_url' => '/test.png']])]);
        $auth->getJson("/api/v1/businesses/$business/image-jobs/$id")->assertOk()->assertJsonPath('data.result.image_url', '/test.png');
    }

    /** Answers this many of the eight training topics. Four topics are the 50% that images and videos need. */
    private function markMediaTraining(int $businessId, int $userId, int $topics = 4): void
    {
        $session = BusinessTrainingSession::create([
            'public_id' => (string) Str::ulid(), 'business_id' => $businessId,
            'started_by' => $userId, 'status' => 'in_progress', 'completion_percentage' => 0, 'started_at' => now(), 'version' => 1,
        ]);
        foreach (array_slice(['business_info', 'offerings', 'pricing_taxes', 'policies'], 0, $topics) as $topic) {
            $question = TrainingQuestion::create([
                'business_id' => $businessId, 'training_category_id' => DB::table('training_categories')->value('id'), 'question' => $topic,
                'answer_type' => 'text', 'is_required' => true, 'sort_order' => 1, 'status' => 'active', 'options' => ['topic' => $topic],
            ]);
            BusinessTrainingAnswer::create([
                'training_session_id' => $session->id, 'question_id' => $question->id,
                'answer_text' => 'Verified factual business details.', 'answered_by' => $userId, 'approval_status' => 'pending',
            ]);
        }
    }

    private function lead(int $businessId, int $userId): string
    {
        $status = DB::table('lead_statuses')->whereNull('business_id')->value('id');
        $source = DB::table('lead_sources')->insertGetId(['business_id' => null, 'code' => 'workflow-'.Str::lower(Str::random(5)),
            'name' => 'Workflow', 'source_type' => 'manual', 'is_system' => true, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $pipeline = DB::table('lead_pipelines')->insertGetId(['public_id' => (string) Str::ulid(), 'business_id' => $businessId,
            'name' => 'Workflow', 'is_default' => true, 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        $stage = DB::table('lead_pipeline_stages')->insertGetId(['pipeline_id' => $pipeline, 'lead_status_id' => $status,
            'name' => 'New', 'code' => 'new', 'sort_order' => 1, 'win_probability' => 10, 'is_won' => false, 'is_lost' => false,
            'created_at' => now(), 'updated_at' => now()]);
        $publicId = (string) Str::ulid();
        DB::table('leads')->insert(['public_id' => $publicId, 'business_id' => $businessId, 'pipeline_id' => $pipeline,
            'stage_id' => $stage, 'status_id' => $status, 'source_id' => $source, 'created_by' => $userId,
            'first_name' => 'Database Lead', 'currency' => 'INR', 'priority' => 'HIGH', 'created_at' => now(), 'updated_at' => now()]);

        return $publicId;
    }

    private function user(string $email): User
    {
        return User::create(['public_id' => (string) Str::ulid(), 'name' => 'Tester', 'email' => $email, 'mobile_country_code' => '+91', 'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active']);
    }

    private function tenant(string $email): array
    {
        $user = $this->user($email);
        $publicId = (string) Str::ulid();
        $businessId = DB::table('businesses')->insertGetId(['public_id' => $publicId, 'owner_user_id' => $user->id, 'category_id' => DB::table('business_categories')->value('id'), 'name' => 'Test Business', 'slug' => 'test-'.Str::lower(Str::random(5)), 'default_language_id' => DB::table('languages')->value('id'), 'timezone' => 'Asia/Kolkata', 'currency_code' => 'INR', 'date_format' => 'd-m-Y', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('business_user')->insert(['business_id' => $businessId, 'user_id' => $user->id, 'role_id' => DB::table('roles')->where('code', 'business_owner')->value('id'), 'employment_status' => 'active', 'joined_at' => now(), 'is_primary' => true, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('credit_wallets')->insert(['business_id' => $businessId, 'balance' => 0, 'reserved_balance' => 0, 'lifetime_purchased' => 0, 'lifetime_consumed' => 0, 'version' => 1, 'created_at' => now(), 'updated_at' => now()]);

        return [$user, $publicId];
    }
}
