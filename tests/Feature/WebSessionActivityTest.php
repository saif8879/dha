<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\WebParityStagingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** A website sign-in ends after the session lifetime without activity, not a fixed time after signing in. */
class WebSessionActivityTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([DatabaseSeeder::class, WebParityStagingSeeder::class]);
        config(['session.lifetime' => 120]);
        $this->owner = User::where('email', 'parity.owner@example.test')->firstOrFail();
        DB::table('user_sessions')->insert(['user_id' => $this->owner->id, 'token_id' => 'web-sign-in', 'device_name' => 'Chrome', 'device_type' => 'desktop',
            'platform' => 'web', 'last_activity_at' => now(), 'expires_at' => now()->addMinutes(120), 'created_at' => now(), 'updated_at' => now()]);
    }

    private function signedIn(): static
    {
        return $this->actingAs($this->owner)->withSession(['web_session_token' => 'web-sign-in']);
    }

    private function fromWebsite(): static
    {
        return $this->signedIn()->withHeaders(['Referer' => 'http://localhost/admin/social']);
    }

    private function socialApi(): string
    {
        return '/api/v1/businesses/'.DB::table('businesses')->where('id', DB::table('business_user')->where('user_id', $this->owner->id)->value('business_id'))->value('public_id').'/social';
    }

    public function test_an_active_sign_in_keeps_going_past_the_lifetime_and_an_idle_one_ends(): void
    {
        $this->travel(100)->minutes();
        $this->signedIn()->get('/admin/social')->assertOk();
        $this->assertTrue(now()->addMinutes(119)->lessThan(DB::table('user_sessions')->where('token_id', 'web-sign-in')->value('expires_at')));

        // 200 minutes after signing in, but used 100 minutes ago: still signed in (this used to sign people out, e.g. on return from Instagram).
        $this->travel(100)->minutes();
        $this->signedIn()->get('/admin/instagram')->assertOk();

        // Unused for longer than the lifetime: signed out.
        $this->travel(121)->minutes();
        $this->signedIn()->get('/admin/social')->assertRedirect('/login')->assertSessionHasErrors(['login' => 'This session was revoked or expired. Please sign in again.']);
        $this->assertGuest();
    }

    public function test_the_websites_own_api_calls_count_as_activity_and_a_revoked_sign_in_gets_a_json_answer(): void
    {
        $url = $this->socialApi();
        $this->travel(100)->minutes();
        $this->fromWebsite()->getJson($url)->assertOk();
        $this->assertTrue(now()->addMinutes(119)->lessThan(DB::table('user_sessions')->where('token_id', 'web-sign-in')->value('expires_at')));

        DB::table('user_sessions')->where('token_id', 'web-sign-in')->update(['revoked_at' => now()]);
        $this->fromWebsite()->getJson($url)->assertStatus(401)
            ->assertJsonPath('message', 'This session was revoked or expired. Please sign in again.')->assertJsonPath('error.code', 'SESSION_ENDED');
    }

    public function test_mobile_app_token_calls_are_not_affected(): void
    {
        DB::table('user_sessions')->where('token_id', 'web-sign-in')->update(['revoked_at' => now()]);
        Sanctum::actingAs($this->owner, ['*']);
        $this->getJson($this->socialApi())->assertOk();
    }
}
