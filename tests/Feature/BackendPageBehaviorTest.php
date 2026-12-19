<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class BackendPageBehaviorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_customer_360_page_returns_related_backend_data(): void
    {
        [$user, $business] = $this->businessMember();
        $customerPublicId = (string) Str::ulid();
        $customerId = DB::table('customers')->insertGetId([
            'public_id' => $customerPublicId,
            'business_id' => $business->id,
            'first_name' => 'Nitesh',
            'mobile_country_code' => '+91',
            'mobile' => '9876543210',
            'lifecycle_status' => 'active',
            'whatsapp_opt_in' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('customer_preferences')->insert([
            'customer_id' => $customerId,
            'preferred_contact_channel' => 'whatsapp',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->withToken($user->createToken('test')->plainTextToken)
            ->getJson("/api/v1/businesses/{$business->public_id}/customers/$customerPublicId")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.customer.public_id', $customerPublicId)
            ->assertJsonPath('data.preferences.preferred_contact_channel', 'whatsapp')
            ->assertJsonStructure(['data' => ['customer', 'preferences', 'consents', 'special_dates', 'services', 'feedback']]);
    }

    public function test_customer_directory_returns_real_search_segments_and_metrics(): void
    {
        [$user, $business] = $this->businessMember();
        $vipPublicId = (string) Str::ulid();
        $vipId = DB::table('customers')->insertGetId([
            'public_id' => $vipPublicId,
            'business_id' => $business->id,
            'first_name' => 'Asha',
            'last_name' => 'Patil',
            'email' => 'asha@example.test',
            'mobile_country_code' => '+91',
            'mobile' => '9876500001',
            'lifecycle_status' => 'active',
            'engagement_score' => 92,
            'whatsapp_opt_in' => true,
            'last_interaction_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('customers')->insert([
            'public_id' => (string) Str::ulid(),
            'business_id' => $business->id,
            'first_name' => 'Ravi',
            'mobile' => '9876500002',
            'lifecycle_status' => 'at_risk',
            'engagement_score' => 15,
            'whatsapp_opt_in' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('customer_services')->insert([
            'business_id' => $business->id,
            'customer_id' => $vipId,
            'service_name' => 'Premium consultation',
            'amount_minor' => 250000,
            'currency' => 'INR',
            'completed_at' => now(),
            'status' => 'completed',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $auth = $this->withToken($user->createToken('customer-directory')->plainTextToken)
            ->withHeader('X-Business-Id', $business->public_id);

        $auth->getJson("/api/v1/businesses/{$business->public_id}/customers?directory=1&search=asha")
            ->assertOk()
            ->assertJsonPath('data.items.0.public_id', $vipPublicId)
            ->assertJsonPath('data.items.0.name', 'Asha Patil')
            ->assertJsonPath('data.items.0.segment', 'vip')
            ->assertJsonPath('data.items.0.completed_services', 1)
            ->assertJsonPath('data.items.0.total_spent_minor', 250000)
            ->assertJsonPath('data.summary.total_customers', 2)
            ->assertJsonPath('data.summary.total_revenue_minor', 250000)
            ->assertJsonPath('data.summary.vip_customers', 1)
            ->assertJsonPath('data.summary.at_risk_customers', 1)
            ->assertJsonCount(1, 'data.items');

        $auth->getJson("/api/v1/businesses/{$business->public_id}/customers?directory=1&segment=at_risk")
            ->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.name', 'Ravi')
            ->assertJsonPath('data.items.0.segment', 'at_risk');
    }

    public function test_product_training_page_can_create_and_read_bookings(): void
    {
        [$user, $business] = $this->businessMember();
        $token = $user->createToken('test')->plainTextToken;

        $created = $this->withToken($token)
            ->postJson("/api/v1/businesses/{$business->public_id}/product-trainings", [
                'slot_id' => now('Asia/Kolkata')->addDay()->format('Ymd').'1200',
                'topic' => 'AI onboarding',
            ])
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->json('data.public_id');

        $this->withToken($token)
            ->getJson("/api/v1/businesses/{$business->public_id}/product-trainings/$created")
            ->assertOk()
            ->assertJsonPath('data.public_id', $created)
            ->assertJsonPath('data.status', 'booked');
    }

    public function test_connected_apps_page_returns_real_connection_groups(): void
    {
        [$user, $business] = $this->businessMember();
        DB::table('integration_connections')->insert([
            'public_id' => (string) Str::ulid(),
            'business_id' => $business->id,
            'provider' => 'zapier',
            'connection_name' => 'Zapier',
            'credentials_encrypted' => 'encrypted',
            'status' => 'connected',
            'connected_by' => $user->id,
            'connected_at' => now()->toDateTimeString(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->withToken($user->createToken('test')->plainTextToken)
            ->getJson("/api/v1/businesses/{$business->public_id}/connected-apps")
            ->assertOk()
            ->assertJsonPath('data.integrations.0.provider', 'zapier')
            ->assertJsonStructure(['data' => ['integrations', 'whatsapp', 'social_accounts', 'ai_settings']]);
    }

    public function test_ad_campaign_review_page_returns_readiness_checks(): void
    {
        [$user, $business] = $this->businessMember();
        $socialId = DB::table('social_accounts')->insertGetId([
            'public_id' => (string) Str::ulid(),
            'business_id' => $business->id,
            'provider' => 'meta',
            'account_name' => 'Meta',
            'access_token_encrypted' => 'encrypted',
            'status' => 'connected',
            'connected_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $adAccountId = DB::table('ad_accounts')->insertGetId([
            'business_id' => $business->id,
            'social_account_id' => $socialId,
            'name' => 'Main Ad Account',
            'currency' => 'INR',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $campaignPublicId = (string) Str::ulid();
        $campaignId = DB::table('ad_campaigns')->insertGetId([
            'public_id' => $campaignPublicId,
            'business_id' => $business->id,
            'ad_account_id' => $adAccountId,
            'name' => 'Lead campaign',
            'objective' => 'LEADS',
            'status' => 'draft',
            'daily_budget_minor' => '10000',
            'currency' => 'INR',
            'created_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('ad_sets')->insert([
            'campaign_id' => $campaignId,
            'name' => 'Local audience',
            'targeting' => json_encode(['city' => 'Indore']),
            'status' => 'draft',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->withToken($user->createToken('test')->plainTextToken)
            ->getJson("/api/v1/businesses/{$business->public_id}/ad-campaigns/$campaignPublicId/review")
            ->assertOk()
            ->assertJsonPath('data.campaign.public_id', $campaignPublicId)
            ->assertJsonPath('data.readiness.checks.ad_sets', true)
            ->assertJsonPath('data.readiness.checks.creatives', false);
    }

    public function test_provider_backed_page_actions_queue_when_provider_is_not_configured(): void
    {
        [$user, $business] = $this->businessMember();
        config(['services.ai.enabled' => false]);

        $this->withToken($user->createToken('test')->plainTextToken)
            ->withHeader('Idempotency-Key', (string) Str::ulid())
            ->postJson("/api/v1/businesses/{$business->public_id}/content/prompts/generate", [
                'topic' => 'festival offer',
                'channel' => 'whatsapp',
            ])
            ->assertAccepted()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'pending_provider_configuration')
            ->assertJsonPath('data.provider', 'ai')
            ->assertJsonPath('data.provider_configured', false);
    }

    public function test_admin_whatsapp_qr_session_generates_qr_and_creates_pending_account(): void
    {
        [$user, $business] = $this->businessMember();
        config([
            'services.evolution.enabled' => true,
            'services.evolution.base_url' => 'https://evolution.test',
            'services.evolution.api_key' => 'secret',
        ]);
        Http::fake([
            'https://evolution.test/instance/create' => Http::response([
                'qrcode' => ['base64' => 'iVBORw0KGgo='],
            ]),
        ]);

        $this->actingAs($user)->withSession(['active_business_id' => $business->id])
            ->postJson(route('admin.whatsapp.qr-session'))
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'qr_pending')
            ->assertJsonPath('data.qr_code_image', 'data:image/png;base64,iVBORw0KGgo=');

        $this->assertDatabaseHas('whatsapp_accounts', [
            'business_id' => $business->id,
            'provider' => 'evolution',
            'connection_status' => 'qr_pending',
            'display_phone_number' => 'Pending QR scan',
        ]);
    }

    public function test_admin_whatsapp_qr_session_renders_raw_qr_without_node_subprocess(): void
    {
        [$user, $business] = $this->businessMember();
        config([
            'services.evolution.enabled' => true,
            'services.evolution.base_url' => 'https://evolution.test',
            'services.evolution.api_key' => 'secret',
        ]);
        Http::fake([
            'https://evolution.test/instance/create' => Http::response([
                'qrcode' => ['code' => 'https://wa.me/settings/linked_devices#test-qr-code'],
            ]),
        ]);

        $response = $this->actingAs($user)->withSession(['active_business_id' => $business->id])
            ->postJson(route('admin.whatsapp.qr-session'))
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'qr_pending')
            ->assertJson(fn ($json) => $json->where('success', true)
                ->where('data.qr_code', 'https://wa.me/settings/linked_devices#test-qr-code')
                ->whereType('data.qr_code_image', 'string')
                ->etc());

        $this->assertStringStartsWith(
            'data:image/svg+xml;base64,',
            $response->json('data.qr_code_image')
        );
    }

    public function test_admin_whatsapp_qr_session_returns_clear_error_when_provider_is_offline(): void
    {
        [$user, $business] = $this->businessMember();
        config([
            'services.evolution.enabled' => true,
            'services.evolution.base_url' => 'http://127.0.0.1:8080',
            'services.evolution.api_key' => 'secret',
        ]);
        Http::fake(fn () => throw new ConnectionException('Could not connect to server'));

        $this->actingAs($user)->withSession(['active_business_id' => $business->id])
            ->postJson(route('admin.whatsapp.qr-session'))
            ->assertStatus(503)
            ->assertJsonPath('success', false)
            ->assertJsonPath('error.code', 'WHATSAPP_PROVIDER_UNREACHABLE');
    }

    public function test_admin_whatsapp_qr_session_returns_clear_error_when_provider_does_not_issue_qr(): void
    {
        [$user, $business] = $this->businessMember();
        config([
            'services.evolution.enabled' => true,
            'services.evolution.base_url' => 'https://evolution.test',
            'services.evolution.api_key' => 'secret',
        ]);
        Http::fake([
            'https://evolution.test/instance/create' => Http::response([
                'instance' => ['state' => 'close'],
                'error' => 'WebSocket Error ()',
            ]),
            'https://evolution.test/instance/connect/*' => Http::response([
                'instance' => ['state' => 'close'],
                'error' => 'WebSocket Error ()',
            ]),
        ]);

        $this->actingAs($user)->withSession(['active_business_id' => $business->id])
            ->postJson(route('admin.whatsapp.qr-session'))
            ->assertStatus(503)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'WebSocket Error ()')
            ->assertJsonPath('error.code', 'WHATSAPP_PROVIDER_NOT_READY');
    }

    public function test_admin_whatsapp_qr_status_marks_account_connected_after_scan(): void
    {
        [$user, $business] = $this->businessMember();
        config([
            'services.evolution.enabled' => true,
            'services.evolution.base_url' => 'https://evolution.test',
            'services.evolution.api_key' => 'secret',
        ]);
        Http::fake([
            'https://evolution.test/instance/connectionState/dhanode-test' => Http::response([
                'instance' => ['state' => 'open'],
            ]),
            'https://evolution.test/instance/fetchInstances*' => Http::response([['name' => 'dhanode-test', 'ownerJid' => '919900112233@s.whatsapp.net', 'profileName' => 'Sharma Sweets']]),
        ]);

        DB::table('whatsapp_accounts')->insert([
            'public_id' => (string) Str::ulid(),
            'business_id' => $business->id,
            'provider' => 'evolution',
            'waba_id' => 'dhanode-test',
            'phone_number_id' => 'dhanode-test',
            'display_phone_number' => 'Pending QR scan',
            'business_account_name' => $business->name,
            'access_token_encrypted' => encrypt('secret'),
            'connection_status' => 'qr_pending',
            'connected_by' => DB::table('businesses')->where('id', $business->id)->value('owner_user_id'),
            'settings' => json_encode(['instance_name' => 'dhanode-test']),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($user)->withSession(['active_business_id' => $business->id])
            ->getJson(route('admin.whatsapp.qr-session.status', ['instance' => 'dhanode-test']))
            ->assertOk()
            ->assertJsonPath('data.status', 'connected')
            ->assertJsonPath('data.provider_state', 'open');

        // The real number replaces "Pending QR scan", and the first connected number becomes the current one.
        $this->assertDatabaseHas('whatsapp_accounts', [
            'business_id' => $business->id,
            'phone_number_id' => 'dhanode-test',
            'connection_status' => 'connected',
            'display_phone_number' => '+919900112233',
            'business_account_name' => 'Sharma Sweets',
            'is_default' => true,
        ]);
    }

    public function test_admin_whatsapp_qr_status_asks_for_a_fresh_qr_when_the_state_has_none(): void
    {
        [$user, $business] = $this->businessMember();
        config(['services.evolution.enabled' => true, 'services.evolution.base_url' => 'https://evolution.test', 'services.evolution.api_key' => 'secret']);
        // Real Evolution: connectionState has no QR; the current QR comes from /instance/connect.
        Http::fake([
            'https://evolution.test/instance/connectionState/dhanode-rotate' => Http::response(['instance' => ['state' => 'connecting']]),
            'https://evolution.test/instance/connect/dhanode-rotate' => Http::response(['code' => 'https://wa.me/settings/linked_devices#rotated-qr']),
        ]);
        DB::table('whatsapp_accounts')->insert([
            'public_id' => (string) Str::ulid(), 'business_id' => $business->id, 'provider' => 'evolution',
            'waba_id' => 'dhanode-rotate', 'phone_number_id' => 'dhanode-rotate', 'display_phone_number' => 'Pending QR scan',
            'business_account_name' => $business->name, 'access_token_encrypted' => encrypt('secret'), 'connection_status' => 'qr_pending',
            'connected_by' => DB::table('businesses')->where('id', $business->id)->value('owner_user_id'),
            'settings' => json_encode(['instance_name' => 'dhanode-rotate']), 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($user)->withSession(['active_business_id' => $business->id])
            ->getJson(route('admin.whatsapp.qr-session.status', ['instance' => 'dhanode-rotate']))
            ->assertOk()->assertJsonPath('data.status', 'qr_pending')
            ->assertJsonPath('data.qr_code', 'https://wa.me/settings/linked_devices#rotated-qr')
            ->assertJson(fn ($json) => $json->whereType('data.qr_code_image', 'string')->etc());
    }

    public function test_admin_whatsapp_qr_status_returns_refreshed_qr_while_waiting(): void
    {
        [$user, $business] = $this->businessMember();
        config([
            'services.evolution.enabled' => true,
            'services.evolution.base_url' => 'https://evolution.test',
            'services.evolution.api_key' => 'secret',
        ]);
        Http::fake([
            'https://evolution.test/instance/connectionState/dhanode-refresh' => Http::response([
                'instance' => ['state' => 'connecting'],
                'qrcode' => ['code' => 'https://wa.me/settings/linked_devices#fresh-qr-code'],
            ]),
        ]);

        DB::table('whatsapp_accounts')->insert([
            'public_id' => (string) Str::ulid(),
            'business_id' => $business->id,
            'provider' => 'evolution',
            'waba_id' => 'dhanode-refresh',
            'phone_number_id' => 'dhanode-refresh',
            'display_phone_number' => 'Pending QR scan',
            'business_account_name' => $business->name,
            'access_token_encrypted' => encrypt('secret'),
            'connection_status' => 'qr_pending',
            'connected_by' => DB::table('businesses')->where('id', $business->id)->value('owner_user_id'),
            'settings' => json_encode(['instance_name' => 'dhanode-refresh']),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($user)->withSession(['active_business_id' => $business->id])
            ->getJson(route('admin.whatsapp.qr-session.status', ['instance' => 'dhanode-refresh']))
            ->assertOk()
            ->assertJsonPath('data.status', 'qr_pending')
            ->assertJsonPath('data.provider_state', 'connecting')
            ->assertJsonPath('data.qr_code', 'https://wa.me/settings/linked_devices#fresh-qr-code')
            ->assertJson(fn ($json) => $json->whereType('data.qr_code_image', 'string')->etc());
    }

    private function businessMember(): array
    {
        $user = User::create([
            'public_id' => (string) Str::ulid(),
            'name' => 'Tester',
            'email' => Str::ulid().'@example.test',
            'mobile_country_code' => '+91',
            'timezone' => 'Asia/Kolkata',
            'platform_role' => 'user',
            'status' => 'active',
        ]);
        $business = (object) [
            'public_id' => (string) Str::ulid(),
            'id' => null,
            'name' => 'Backend Test Business',
        ];
        $business->id = DB::table('businesses')->insertGetId([
            'public_id' => $business->public_id,
            'owner_user_id' => $user->id,
            'category_id' => DB::table('business_categories')->value('id'),
            'name' => $business->name,
            'slug' => 'backend-test-business-'.Str::lower(Str::random(6)),
            'default_language_id' => DB::table('languages')->value('id'),
            'timezone' => 'Asia/Kolkata',
            'currency_code' => 'INR',
            'date_format' => 'd-m-Y',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('business_user')->insert([
            'business_id' => $business->id,
            'user_id' => $user->id,
            'role_id' => DB::table('roles')->where('code', 'business_owner')->value('id'),
            'employment_status' => 'active',
            'joined_at' => now(),
            'is_primary' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$user, $business];
    }
}
