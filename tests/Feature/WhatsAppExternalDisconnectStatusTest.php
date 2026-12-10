<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class WhatsAppExternalDisconnectStatusTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        config()->set('services.evolution.enabled', true);
        config()->set('services.evolution.base_url', 'https://evolution.test');
        config()->set('services.evolution.api_key', 'server-secret');
        config()->set('services.evolution.webhook_secret', 'webhook-secret');
    }

    public function test_connection_update_webhook_marks_device_logout_disconnected(): void
    {
        [$user, $businessPublicId, $businessId] = $this->tenant();
        $accountId = $this->account($user, $businessId, 'device-logout');

        $this->postJson('/api/v1/webhooks/whatsapp/evolution?secret=webhook-secret', [
            'event' => 'connection.update',
            'instance' => 'device-logout',
            'data' => ['state' => 'close', 'statusReason' => 401],
        ])->assertAccepted()->assertJsonPath('data.accepted', true);

        $this->assertDatabaseHas('whatsapp_accounts', [
            'id' => $accountId,
            'connection_status' => 'disconnected',
        ]);
        $this->assertNotNull(DB::table('whatsapp_accounts')->where('id', $accountId)->value('disconnected_at'));

        $this->postJson('/api/v1/webhooks/whatsapp/evolution?secret=webhook-secret', [
            'event' => 'CONNECTION_UPDATE',
            'instance' => 'device-logout',
            'data' => ['instance' => ['state' => 'open']],
        ])->assertAccepted();

        $this->assertDatabaseHas('whatsapp_accounts', [
            'id' => $accountId,
            'connection_status' => 'connected',
            'disconnected_at' => null,
        ]);
        $this->assertSame($businessPublicId, DB::table('businesses')->where('id', $businessId)->value('public_id'));
    }

    public function test_account_list_rechecks_provider_as_webhook_fallback(): void
    {
        [$user, $businessPublicId, $businessId] = $this->tenant();
        $accountId = $this->account($user, $businessId, 'fallback-check');
        Http::fake([
            'evolution.test/instance/connectionState/fallback-check' => Http::response([
                'instance' => ['state' => 'close'],
            ]),
        ]);

        $this->withToken($user->createToken('status-check')->plainTextToken)
            ->withHeader('X-Business-Id', $businessPublicId)
            ->getJson("/api/v1/businesses/$businessPublicId/whatsapp/accounts?business_level=1")
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->assertDatabaseHas('whatsapp_accounts', [
            'id' => $accountId,
            'connection_status' => 'disconnected',
        ]);
        Http::assertSentCount(1);
    }

    public function test_all_number_lists_exclude_unconnected_and_deleted_accounts(): void
    {
        config(['services.evolution.enabled' => false]);
        [$user, $publicId, $businessId] = $this->tenant();
        $liveId = $this->account($user, $businessId, 'visible-connected');
        foreach (['pending', 'qr_pending', 'disconnected', 'error'] as $status) {
            $id = $this->account($user, $businessId, 'hidden-'.$status);
            DB::table('whatsapp_accounts')->where('id', $id)->update(['connection_status' => $status]);
        }
        $deletedId = $this->account($user, $businessId, 'hidden-deleted');
        DB::table('whatsapp_accounts')->where('id', $deletedId)->update(['deleted_at' => now()]);
        [$otherUser, , $otherBusinessId] = $this->tenant();
        $this->account($otherUser, $otherBusinessId, 'other-business');
        $this->withToken($user->createToken('connected-list')->plainTextToken)
            ->withHeader('X-Business-Id', $publicId)
            ->getJson("/api/v1/businesses/$publicId/whatsapp/accounts?status=qr_pending")
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.connection_status', 'connected');
        $this->actingAs($user)->withSession(['active_business_id' => $businessId])
            ->get('/admin/whatsapp/whatsapp-accounts?status=qr_pending')
            ->assertOk()->assertViewHas('accounts', fn ($accounts) => $accounts->total() === 1 && $accounts->first()->id === $liveId);
        $this->get('/admin/whatsapp/whatsapp-inbox')->assertOk()
            ->assertViewHas('accounts', fn ($accounts) => $accounts->count() === 1 && $accounts->first()->id === $liveId);
        $this->assertSame(6, DB::table('whatsapp_accounts')->where('business_id', $businessId)->count());
    }

    private function tenant(): array
    {
        $user = User::create([
            'public_id' => (string) Str::ulid(),
            'name' => 'WhatsApp Owner',
            'email' => 'wa-status-'.Str::lower(Str::random(8)).'@example.test',
            'mobile_country_code' => '+91',
            'timezone' => 'Asia/Kolkata',
            'platform_role' => 'user',
            'status' => 'active',
        ]);
        $businessPublicId = (string) Str::ulid();
        $businessId = DB::table('businesses')->insertGetId([
            'public_id' => $businessPublicId,
            'owner_user_id' => $user->id,
            'category_id' => DB::table('business_categories')->value('id'),
            'name' => 'WhatsApp Status Test',
            'slug' => 'wa-status-'.Str::lower(Str::random(6)),
            'default_language_id' => DB::table('languages')->value('id'),
            'timezone' => 'Asia/Kolkata',
            'currency_code' => 'INR',
            'date_format' => 'd-m-Y',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('business_user')->insert([
            'business_id' => $businessId,
            'user_id' => $user->id,
            'role_id' => DB::table('roles')->where('code', 'business_owner')->value('id'),
            'employment_status' => 'active',
            'joined_at' => now(),
            'is_primary' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$user, $businessPublicId, $businessId];
    }

    private function account(User $user, int $businessId, string $instance): int
    {
        return DB::table('whatsapp_accounts')->insertGetId([
            'public_id' => (string) Str::ulid(),
            'business_id' => $businessId,
            'branch_id' => null,
            'provider' => 'evolution',
            'waba_id' => $instance,
            'phone_number_id' => $instance,
            'display_phone_number' => '+918007299085',
            'access_token_encrypted' => 'managed-by-server',
            'connection_status' => 'connected',
            'connected_by' => $user->id,
            'connected_at' => now(),
            'settings' => json_encode(['instance_name' => $instance]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
