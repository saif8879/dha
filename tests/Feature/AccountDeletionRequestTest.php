<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AccountDeletionRequestTest extends TestCase
{
    use RefreshDatabase;

    private const OTP = '246810';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        // Fixed test code: the OTP service only allows this in local/testing.
        config()->set('auth_otp.temporary_enabled', true);
        config()->set('auth_otp.temporary_code', self::OTP);
        config()->set('auth_otp.delivery_mode', 'log');
    }

    public function test_first_call_sends_an_otp_and_schedules_nothing(): void
    {
        $user = $this->actingUser();

        $this->postJson('/api/v1/account-deletion-requests', ['channel' => 'email'])
            ->assertStatus(202)
            ->assertJsonPath('data.otp_sent', true)
            ->assertJsonPath('data.confirmation_phrase', 'DELETE MY ACCOUNT');

        $this->assertDatabaseHas('otp_requests', ['user_id' => $user->id, 'purpose' => 'account_deletion', 'channel' => 'email']);
        $this->assertSame(0, DB::table('account_deletion_requests')->count());
    }

    public function test_wrong_otp_or_wrong_phrase_does_not_schedule_deletion(): void
    {
        $this->actingUser();
        $this->postJson('/api/v1/account-deletion-requests', ['channel' => 'email'])->assertStatus(202);

        $this->postJson('/api/v1/account-deletion-requests', ['channel' => 'email', 'otp' => '111111', 'confirmation' => 'DELETE MY ACCOUNT'])
            ->assertStatus(422);
        $this->postJson('/api/v1/account-deletion-requests', ['channel' => 'email', 'otp' => self::OTP, 'confirmation' => 'delete it'])
            ->assertStatus(422);
        $this->postJson('/api/v1/account-deletion-requests', ['channel' => 'email', 'otp' => self::OTP])
            ->assertStatus(422);

        $this->assertSame(0, DB::table('account_deletion_requests')->count());
    }

    public function test_valid_request_is_scheduled_after_thirty_days_and_is_not_duplicated(): void
    {
        $user = $this->actingUser();
        $this->postJson('/api/v1/account-deletion-requests', ['channel' => 'email'])->assertStatus(202);

        $response = $this->postJson('/api/v1/account-deletion-requests', [
            'channel' => 'email', 'otp' => self::OTP, 'confirmation' => 'delete my account', 'reason' => 'Not using it',
        ])->assertStatus(201)
            ->assertJsonPath('data.request.status', 'scheduled')
            ->assertJsonPath('data.request.scope', 'account');

        $row = DB::table('account_deletion_requests')->where('user_id', $user->id)->first();
        $this->assertSame($response->json('data.request.id'), $row->public_id);
        $days = now()->diffInDays(\Illuminate\Support\Carbon::parse($row->scheduled_deletion_at));
        $this->assertTrue($days > 29.9 && $days <= 30, "Expected 30 days, got $days");
        $this->assertDatabaseHas('audit_logs', ['user_id' => $user->id, 'event' => 'account_deletion.scheduled']);

        // Asking again returns the same schedule instead of creating a second one.
        $this->postJson('/api/v1/account-deletion-requests', ['channel' => 'email'])
            ->assertOk()->assertJsonPath('data.otp_sent', false)
            ->assertJsonPath('data.request.id', $row->public_id);
        $this->assertSame(1, DB::table('account_deletion_requests')->count());

        // The user still works normally during the grace period.
        $this->assertSame('active', $user->fresh()->status);
    }

    public function test_owner_request_covers_their_business(): void
    {
        $user = $this->actingUser();
        $businessId = $this->businessOwnedBy($user);
        $this->postJson('/api/v1/account-deletion-requests', ['channel' => 'email'])->assertStatus(202);

        $this->postJson('/api/v1/account-deletion-requests', ['channel' => 'email', 'otp' => self::OTP, 'confirmation' => 'DELETE MY ACCOUNT'])
            ->assertStatus(201)
            ->assertJsonPath('data.request.scope', 'account_and_businesses');

        $this->assertSame($businessId, (int) DB::table('account_deletion_requests')->value('business_id'));
    }

    public function test_user_can_cancel_only_their_own_scheduled_request(): void
    {
        $user = $this->actingUser();
        $this->postJson('/api/v1/account-deletion-requests', ['channel' => 'email'])->assertStatus(202);
        $id = $this->postJson('/api/v1/account-deletion-requests', ['channel' => 'email', 'otp' => self::OTP, 'confirmation' => 'DELETE MY ACCOUNT'])
            ->assertStatus(201)->json('data.request.id');

        Sanctum::actingAs($this->makeUser());
        $this->deleteJson("/api/v1/account-deletion-requests/$id")->assertNotFound();

        Sanctum::actingAs($user);
        $this->deleteJson("/api/v1/account-deletion-requests/$id")
            ->assertOk()->assertJsonPath('data.request.status', 'cancelled');
        $this->assertNotNull(DB::table('account_deletion_requests')->value('cancelled_at'));
        $this->deleteJson("/api/v1/account-deletion-requests/$id")->assertStatus(409);
    }

    public function test_super_admin_cannot_self_delete(): void
    {
        $this->actingUser(['platform_role' => 'super_admin']);

        $this->postJson('/api/v1/account-deletion-requests', ['channel' => 'email'])->assertForbidden();
        $this->assertSame(0, DB::table('otp_requests')->where('purpose', 'account_deletion')->count());
    }

    public function test_privacy_summary_hides_internal_ids(): void
    {
        $user = $this->actingUser();
        $this->postJson('/api/v1/account-deletion-requests', ['channel' => 'email'])->assertStatus(202);
        $this->postJson('/api/v1/account-deletion-requests', ['channel' => 'email', 'otp' => self::OTP, 'confirmation' => 'DELETE MY ACCOUNT'])->assertStatus(201);

        $data = $this->getJson('/api/v1/me/privacy')->assertOk()->json('data.deletion_request');
        $this->assertSame('scheduled', $data['status']);
        $this->assertArrayNotHasKey('user_id', $data);
        $this->assertArrayNotHasKey('business_id', $data);
        $this->assertSame(26, strlen($data['id']));
    }

    private function actingUser(array $extra = []): User
    {
        $user = $this->makeUser($extra);
        Sanctum::actingAs($user);

        return $user;
    }

    private function makeUser(array $extra = []): User
    {
        return User::create(array_merge([
            'public_id' => (string) Str::ulid(), 'name' => 'Privacy User',
            'email' => Str::lower((string) Str::ulid()).'@example.test', 'mobile_country_code' => '+91', 'mobile' => null,
            'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active', 'onboarding_completed_at' => now(),
        ], $extra));
    }

    private function businessOwnedBy(User $user): int
    {
        return (int) DB::table('businesses')->insertGetId([
            'public_id' => (string) Str::ulid(), 'owner_user_id' => $user->id,
            'category_id' => DB::table('business_categories')->value('id'), 'name' => 'Owner Co',
            'slug' => 'owner-co-'.Str::lower(Str::random(6)), 'default_language_id' => DB::table('languages')->value('id'),
            'timezone' => 'Asia/Kolkata', 'currency_code' => 'INR', 'date_format' => 'd-m-Y',
            'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
