<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ActiveSessionFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_only_valid_database_sessions_are_listed_and_other_sessions_can_be_revoked(): void
    {
        $user = User::create(['public_id' => (string) Str::ulid(), 'name' => 'Session User', 'email' => 'sessions@example.test', 'mobile_country_code' => '+91', 'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active']);
        $current = $user->createToken('android-current', ['*'], now()->addHour());
        $web = $user->createToken('web-session', ['*'], now()->addHour());
        $expired = $user->createToken('expired', ['*'], now()->subMinute());
        $this->insertSession($user, $current->accessToken->id, 'Pixel Android', 'android', now()->addHour());
        $this->insertSession($user, $web->accessToken->id, 'Chrome Web', 'web', now()->addHour());
        $this->insertSession($user, $expired->accessToken->id, 'Old Device', 'android', now()->subMinute());

        $this->withToken($current->plainTextToken)->getJson('/api/v1/me/sessions')->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('meta.active_count', 2)->assertJsonPath('data.0.is_active', true);
        $this->withToken($current->plainTextToken)->deleteJson('/api/v1/me/sessions/others')->assertOk()->assertJsonPath('data.revoked_count', 1);
        $this->assertDatabaseHas('user_sessions', ['token_id' => (string) $web->accessToken->id]);
        $this->assertNotNull(DB::table('user_sessions')->where('token_id', (string) $web->accessToken->id)->value('revoked_at'));
        $this->assertDatabaseHas('personal_access_tokens', ['id' => $current->accessToken->id]);
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $web->accessToken->id]);
    }

    public function test_logout_revokes_current_session_record(): void
    {
        $user = User::create(['public_id' => (string) Str::ulid(), 'name' => 'Logout User', 'email' => 'logout-session@example.test', 'mobile_country_code' => '+91', 'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active']);
        $token = $user->createToken('android', ['*'], now()->addHour());
        $this->insertSession($user, $token->accessToken->id, 'Android', 'android', now()->addHour());
        $this->withToken($token->plainTextToken)->postJson('/api/v1/auth/logout')->assertOk();
        $this->assertNotNull(DB::table('user_sessions')->where('token_id', (string) $token->accessToken->id)->value('revoked_at'));
    }

    private function insertSession(User $user, int $tokenId, string $name, string $platform, $expires): void
    {
        DB::table('user_sessions')->insert(['user_id' => $user->id, 'token_id' => (string) $tokenId, 'device_name' => $name, 'device_type' => $platform, 'platform' => $platform, 'ip_address' => '127.0.0.1', 'last_activity_at' => now(), 'expires_at' => $expires, 'created_at' => now(), 'updated_at' => now()]);
    }
}
