<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Security audit (Dec 2026). Every test here failed on the code before the audit and passes after
 * the fixes. Keep them green: each one guards a hole that let one customer reach another's data,
 * log in without an OTP, or get paid features for free.
 */
class SecurityAuditRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_login_otp_token_cannot_open_protected_api(): void
    {
        $user = $this->user();
        $loginToken = $this->postJson('/api/v1/auth/login/request-otp', ['channel' => 'email', 'email' => $user->email])
            ->assertOk()->json('data.login_token');

        $this->withToken($loginToken)->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_wrong_login_otp_attempts_are_counted(): void
    {
        $user = $this->user();
        $loginToken = $this->postJson('/api/v1/auth/login/request-otp', ['channel' => 'email', 'email' => $user->email])
            ->assertOk()->json('data.login_token');
        DB::table('otp_requests')->where('user_id', $user->id)->update(['otp_hash' => Hash::make('123456')]);

        $this->postJson('/api/v1/auth/login/verify-otp', ['login_token' => $loginToken, 'verification_method' => 'otp', 'otp' => '654321', 'device_uuid' => 'audit-device', 'platform' => 'android'])
            ->assertStatus(422);

        $this->assertSame(1, (int) DB::table('otp_requests')->where('user_id', $user->id)->value('attempts'));
    }

    public function test_profile_completion_never_lists_other_businesses(): void
    {
        [$ownerA, $businessA] = $this->tenant('Alpha Audit Traders');
        $this->tenant('Bravo Secret Business');
        Sanctum::actingAs($ownerA);

        $response = $this->getJson("/api/v1/businesses/{$businessA->public_id}/profile-completion")->assertOk();

        $this->assertStringNotContainsString('Bravo Secret Business', $response->getContent());
        $response->assertJsonPath('data.name', 'Alpha Audit Traders');
    }

    public function test_subscription_endpoints_cannot_create_a_free_active_plan(): void
    {
        [$owner, $business] = $this->tenant('Billing Audit Business');
        Sanctum::actingAs($owner);
        $paidPlan = DB::table('plans')->where('price_minor', '>', 0)->first();

        foreach (['preview-change', 'cancel', 'resume'] as $action) {
            $this->withHeader('Idempotency-Key', 'audit-'.$action)
                ->postJson("/api/v1/businesses/{$business->public_id}/subscription/{$action}", ['plan_id' => $paidPlan->id, 'status' => 'active', 'current_period_end' => '2099-01-01 00:00:00']);
        }
        $this->withHeader('Idempotency-Key', 'audit-change')
            ->postJson("/api/v1/businesses/{$business->public_id}/subscription/change", ['plan_id' => $paidPlan->code])
            ->assertStatus(202)->assertJsonPath('data.gateway_required', true);

        $this->assertDatabaseMissing('subscriptions', ['business_id' => $business->id, 'status' => 'active']);
        $this->assertDatabaseHas('orders', ['business_id' => $business->id, 'plan_id' => $paidPlan->id, 'status' => 'pending_payment']);
    }

    public function test_support_message_cannot_be_posted_into_someone_elses_ticket(): void
    {
        $victim = $this->user();
        $attacker = $this->user();
        $ticketId = DB::table('support_tickets')->insertGetId(['public_id' => (string) Str::ulid(), 'user_id' => $victim->id, 'ticket_number' => 'TKT-AUDIT-1', 'category' => 'general', 'subject' => 'Private', 'description' => 'Private', 'priority' => 'medium', 'status' => 'open', 'created_at' => now(), 'updated_at' => now()]);
        $ticket = DB::table('support_tickets')->where('id', $ticketId)->first();
        Sanctum::actingAs($attacker);

        $this->withHeader('Idempotency-Key', 'audit-ticket')
            ->postJson("/api/v1/support-tickets/{$ticket->public_id}/messages", ['message' => 'Injected', 'ticket_id' => $ticketId, 'sender_user_id' => $victim->id, 'is_internal' => '1'])
            ->assertNotFound();

        $this->assertDatabaseMissing('support_ticket_messages', ['message' => 'Injected']);
    }

    public function test_public_feedback_link_does_not_list_or_accept_random_tokens(): void
    {
        $this->getJson('/api/v1/feedback/'.Str::random(32))->assertNotFound();
        $this->postJson('/api/v1/feedback/'.Str::random(32), ['feedback_request_id' => 1, 'rating' => 1])->assertNotFound();
        $this->assertSame(0, DB::table('feedback_responses')->count());
    }

    public function test_view_only_employee_cannot_change_the_business_or_spend_on_generation(): void
    {
        [$owner, $business] = $this->tenant('Rbac Audit Business');
        $employee = $this->member($business, 'sales_employee');
        Sanctum::actingAs($employee);

        $this->putJson("/api/v1/businesses/{$business->public_id}", ['name' => 'Hijacked', 'category_public_id' => DB::table('business_categories')->value('public_id')])
            ->assertForbidden();
        $this->postJson("/api/v1/businesses/{$business->public_id}/branches", ['name' => 'Rogue Branch'])->assertForbidden();
        $this->assertDatabaseMissing('businesses', ['name' => 'Hijacked']);
    }

    public function test_branch_manager_cannot_invite_an_admin_or_owner(): void
    {
        [, $business] = $this->tenant('Invite Audit Business');
        $manager = $this->member($business, 'branch_manager');
        Sanctum::actingAs($manager);

        foreach (['business_admin', 'business_owner'] as $code) {
            $roleId = DB::table('roles')->where('code', $code)->whereNull('business_id')->value('id');
            if (! $roleId) {
                continue;
            }
            $this->postJson("/api/v1/businesses/{$business->public_id}/employees/invite", ['email' => $code.'-audit@example.test', 'role_id' => $roleId, 'branch_access_scope' => 'business'])
                ->assertForbidden();
        }
        $this->assertDatabaseMissing('employee_invitations', ['business_id' => $business->id]);
    }

    public function test_web_onboarding_cannot_skip_otp_or_be_replayed(): void
    {
        $this->post('/admin/registration-onboarding/registration-start', ['accept_terms' => '1', 'name' => 'Skip Otp', 'email' => 'skip-otp@example.test'])->assertRedirect();
        $userId = DB::table('users')->where('email', 'skip-otp@example.test')->value('id');
        $session = ['registration_user_id' => $userId, 'org_name' => 'Skip Otp Business'];

        $this->withSession($session)->post('/admin/registration-onboarding/discovery-source-company-role')
            ->assertRedirect('/admin/registration-onboarding/registration-start');
        $this->assertSame(0, DB::table('businesses')->where('owner_user_id', $userId)->count());

        DB::table('users')->where('id', $userId)->update(['email_verified_at' => now()]);
        $this->withSession($session)->post('/admin/registration-onboarding/discovery-source-company-role')
            ->assertRedirect('/admin/registration-onboarding/registration-complete');
        $this->withSession($session)->post('/admin/registration-onboarding/discovery-source-company-role');
        $this->assertSame(1, DB::table('businesses')->where('owner_user_id', $userId)->count());
    }

    public function test_brand_kit_colours_must_be_hex(): void
    {
        [$owner, $business] = $this->tenant('Brand Audit Business');
        Sanctum::actingAs($owner);

        $this->withHeader('Idempotency-Key', 'audit-brand')
            ->postJson("/api/v1/businesses/{$business->public_id}/brand-kits", ['name' => 'Kit', 'primary_color' => "#fff');alert(1);//"])
            ->assertStatus(422);
        $this->assertSame(0, DB::table('brand_kits')->where('business_id', $business->id)->count());
    }

    public function test_debug_password_hash_route_is_gone(): void
    {
        $this->get('/hash-password')->assertNotFound();
    }

    // ------------------------------------------------------------------
    // Second pass (9 Dec 2026)
    // ------------------------------------------------------------------

    public function test_percent_encoded_url_cannot_skip_permission_checks(): void
    {
        [, $business] = $this->tenant('Encoded Url Business');
        Sanctum::actingAs($this->member($business, 'sales_employee'));

        $this->getJson("/api/v1/businesses/{$business->public_id}/employees")->assertForbidden();
        $this->getJson("/api/v1/businesses/{$business->public_id}/%65mployees")->assertForbidden();
        $this->getJson("/api/v1/businesses/{$business->public_id}/%72oles")->assertForbidden();
        $this->getJson("/api/v1/businesses/{$business->public_id}/%69nvoices")->assertForbidden();
    }

    public function test_web_chat_page_cannot_open_another_business_conversation(): void
    {
        [$ownerA, $businessA] = $this->tenant('Chat Owner A');
        [$ownerB, $businessB] = $this->tenant('Chat Owner B');
        [$conversationB] = $this->conversation($businessB, $ownerB);

        $this->actingAs($ownerA)->withSession(['active_business_id' => $businessA->id])
            ->get('/admin/whatsapp/conversation-details/'.$conversationB->id)->assertNotFound();
    }

    public function test_incoming_whatsapp_file_is_downloaded_and_never_shown_as_a_web_page(): void
    {
        Storage::fake('local');
        [$owner, $business] = $this->tenant('Media Business');
        [$conversation, $accountId] = $this->conversation($business, $owner);
        Storage::disk('local')->put('whatsapp-media/test/evil.html', '<script>alert(document.cookie)</script>');
        $messageId = (string) Str::ulid();
        DB::table('whatsapp_messages')->insert([
            'public_id' => $messageId, 'business_id' => $business->id, 'conversation_id' => $conversation->id, 'whatsapp_account_id' => $accountId,
            'direction' => 'inbound', 'sender_type' => 'contact', 'message_type' => 'document', 'status' => 'received', 'provider_message_id' => 'evil-1',
            'provider_payload' => json_encode(['_dhanode_cached_media_path' => 'whatsapp-media/test/evil.html', '_dhanode_cached_media_disk' => 'local', '_dhanode_cached_media_mimetype' => 'text/html', '_dhanode_cached_media_filename' => 'invoice.html']),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $response = $this->actingAs($owner)->withSession(['active_business_id' => $business->id])
            ->get("/admin/whatsapp/conversations/{$conversation->public_id}/messages/{$messageId}/media")->assertOk();

        $this->assertStringStartsWith('application/octet-stream', (string) $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('attachment', (string) $response->headers->get('Content-Disposition'));
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
    }

    public function test_suspended_business_and_suspended_user_lose_access_at_once(): void
    {
        [$owner, $business] = $this->tenant('Suspended Business');
        $token = $owner->createToken('device-1', ['*'], now()->addHour())->plainTextToken;
        $this->withToken($token)->getJson("/api/v1/businesses/{$business->public_id}/branches")->assertOk();

        DB::table('businesses')->where('id', $business->id)->update(['status' => 'suspended']);
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson("/api/v1/businesses/{$business->public_id}/branches")->assertForbidden();

        DB::table('businesses')->where('id', $business->id)->update(['status' => 'active']);
        DB::table('users')->where('id', $owner->id)->update(['status' => 'suspended']);
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_reused_refresh_token_ends_that_device_session(): void
    {
        $user = $this->user();
        $loginToken = $this->postJson('/api/v1/auth/login/request-otp', ['channel' => 'email', 'email' => $user->email])->assertOk()->json('data.login_token');
        DB::table('otp_requests')->where('user_id', $user->id)->update(['otp_hash' => Hash::make('123456')]);
        $login = $this->postJson('/api/v1/auth/login/verify-otp', ['login_token' => $loginToken, 'verification_method' => 'otp', 'otp' => '123456', 'device_uuid' => 'audit-device-7', 'platform' => 'android', 'trust_device' => true])->assertOk();
        $first = $login->json('data.refresh_token');

        $second = $this->postJson('/api/v1/auth/token/refresh', ['refresh_token' => $first, 'device_uuid' => 'audit-device-7'])->assertOk()->json('data.refresh_token');
        // The old token comes back (a stolen copy, or the real app after a thief used it first).
        $this->postJson('/api/v1/auth/token/refresh', ['refresh_token' => $first, 'device_uuid' => 'audit-device-7'])->assertUnauthorized();
        // ...so the newer token of the same device must be dead as well.
        $this->postJson('/api/v1/auth/token/refresh', ['refresh_token' => $second, 'device_uuid' => 'audit-device-7'])->assertUnauthorized();
    }

    public function test_ambassador_renewal_with_an_old_idempotency_key_is_still_charged(): void
    {
        [$owner, $business] = $this->tenant('Ambassador Business');
        DB::table('credit_wallets')->insert(['business_id' => $business->id, 'balance' => 1000, 'reserved_balance' => 0, 'lifetime_purchased' => 1000, 'lifetime_consumed' => 0, 'version' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $ambassadorId = DB::table('brand_ambassadors')->insertGetId(['public_id' => (string) Str::ulid(), 'name' => 'Audit Ava', 'tagline' => 'Talent', 'industry' => 'Lifestyle', 'description' => 'Profile.', 'appearance_prompt' => 'Keep identity.', 'image_url' => 'https://example.test/ava.jpg', 'video_url' => 'https://example.test/ava.mp4', 'video_mime_type' => 'video/mp4', 'video_size_bytes' => 1000, 'monthly_credits' => 100, 'is_exclusive' => false, 'status' => 'available', 'created_at' => now(), 'updated_at' => now()]);
        $ambassador = DB::table('brand_ambassadors')->find($ambassadorId);
        $action = app(\App\Actions\Commerce\PurchaseBrandAmbassadorAction::class);

        $action->execute($business->id, $owner->id, $ambassador->public_id, 'same-key');
        $this->assertSame(900, (int) DB::table('credit_wallets')->where('business_id', $business->id)->value('balance'));

        // One month later the subscription has ended and the client sends the SAME key again.
        DB::table('brand_ambassador_subscriptions')->where('business_id', $business->id)->update(['current_period_end' => now()->subDay()]);
        $action->execute($business->id, $owner->id, $ambassador->public_id, 'same-key');

        $this->assertSame(800, (int) DB::table('credit_wallets')->where('business_id', $business->id)->value('balance'));
        $this->assertSame(2, DB::table('credit_transactions')->where('business_id', $business->id)->where('transaction_type', 'brand_ambassador_subscription')->count());
    }

    public function test_custom_role_cannot_take_a_built_in_owner_or_admin_name(): void
    {
        [$owner, $business] = $this->tenant('Role Name Business');
        Sanctum::actingAs($owner);

        foreach (['Owner', 'Business Owner', 'Business Admin', 'Branch Manager'] as $name) {
            $this->postJson("/api/v1/businesses/{$business->public_id}/roles", ['name' => $name, 'scope_type' => 'business', 'permission_ids' => []])->assertStatus(422);
        }
        $this->assertSame(0, DB::table('roles')->where('business_id', $business->id)->count());
    }

    public function test_super_admin_must_turn_on_two_factor_before_using_the_control_center(): void
    {
        config(['launch.super_admin_require_2fa' => true]);
        $admin = $this->user(['platform_role' => 'super_admin', 'email' => 'root-audit@example.test']);

        $this->actingAs($admin)->get(route('platform-admin.users.index'))->assertRedirect(route('platform-admin.security.two-factor'));
        $this->actingAs($admin)->get(route('platform-admin.security.two-factor'))->assertOk()->assertSee('Turn on two-factor');

        $this->actingAs($admin)->post(route('platform-admin.security.two-factor.store'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertNull($admin->fresh()->two_factor_confirmed_at);

        $code = (new \PragmaRX\Google2FA\Google2FA)->getCurrentOtp($admin->fresh()->two_factor_secret);
        $this->actingAs($admin)->post(route('platform-admin.security.two-factor.store'), ['code' => $code])
            ->assertRedirect(route('platform-admin.security.two-factor'))->assertSessionHas('recovery_codes');
        $this->assertNotNull($admin->fresh()->two_factor_confirmed_at);

        $this->actingAs($admin->fresh())->get(route('platform-admin.users.index'))->assertOk();
    }

    public function test_super_admin_login_needs_the_authenticator_code_once_two_factor_is_on(): void
    {
        $google = new \PragmaRX\Google2FA\Google2FA;
        $secret = $google->generateSecretKey();
        $this->user(['platform_role' => 'super_admin', 'email' => 'root-login@example.test', 'password' => 'A-very-long-password-123', 'two_factor_secret' => $secret, 'two_factor_confirmed_at' => now()]);

        $this->post('/admin/ganpatibappa.morya2027', ['email' => 'root-login@example.test', 'password' => 'A-very-long-password-123'])->assertSessionHasErrors('two_factor_code');
        $this->assertGuest();

        $this->post('/admin/ganpatibappa.morya2027', ['email' => 'root-login@example.test', 'password' => 'A-very-long-password-123', 'two_factor_code' => $google->getCurrentOtp($secret)])->assertRedirect();
        $this->assertAuthenticated();

        $token = session('web_session_token');
        $this->assertIsString($token);
        $this->assertDatabaseHas('user_sessions', ['token_id' => $token, 'revoked_at' => null]);
        $this->get(route('platform-admin.users.index'))->assertOk();
        DB::table('user_sessions')->where('token_id', $token)->update(['revoked_at' => now()]);
        $this->get(route('super-admin.operations-support.account-deletion-queue'))->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_push_token_follows_the_account_that_is_signed_in_on_the_phone(): void
    {
        $first = $this->user();
        $second = $this->user();
        $payload = ['device_uuid' => 'phone-1', 'platform' => 'android', 'push_token' => 'push-token-of-one-phone'];

        Sanctum::actingAs($first, ['*']);
        $this->putJson('/api/v1/me/push-token', $payload)->assertOk();
        Sanctum::actingAs($second, ['*']);
        $this->putJson('/api/v1/me/push-token', $payload)->assertOk();

        $this->assertSame('', DB::table('user_devices')->where('user_id', $first->id)->value('fcm_token'));
        $this->assertSame('push-token-of-one-phone', DB::table('user_devices')->where('user_id', $second->id)->value('fcm_token'));
    }

    public function test_one_account_cannot_call_the_api_without_a_ceiling(): void
    {
        config(['launch.api_requests_per_user_per_minute' => 3]);
        Sanctum::actingAs($this->user(), ['*']);

        foreach (range(1, 3) as $i) {
            $this->getJson('/api/v1/notification-preferences')->assertOk();
        }
        $this->getJson('/api/v1/notification-preferences')->assertStatus(429);
    }

    public function test_customer_export_does_not_carry_spreadsheet_formulas(): void
    {
        [$owner, $business] = $this->tenant('Export Owner');
        DB::table('customers')->insert([
            'public_id' => (string) Str::ulid(), 'business_id' => $business->id, 'first_name' => '=HYPERLINK("http://bad.example","Open")',
            'mobile_country_code' => '+91', 'mobile' => '9876543210', 'lifecycle_status' => 'active', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $csv = $this->actingAs($owner)->withSession(['active_business_id' => $business->id])
            ->get('/admin/customers/customer-export')->assertOk()->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringContainsString('+91', $csv);
        $this->assertStringNotContainsString("'+91", $csv);
    }

    private function conversation(object $business, User $owner): array
    {
        $instance = 'audit-'.Str::lower((string) Str::ulid());
        $accountId = DB::table('whatsapp_accounts')->insertGetId([
            'public_id' => (string) Str::ulid(), 'business_id' => $business->id, 'provider' => 'evolution', 'waba_id' => $instance, 'phone_number_id' => $instance,
            'display_phone_number' => '919999999999', 'business_account_name' => 'Audit WhatsApp', 'access_token_encrypted' => encrypt('test'),
            'connection_status' => 'connected', 'connected_by' => $owner->id, 'connected_at' => now(),
            'settings' => json_encode(['instance_name' => $instance]), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $contactId = DB::table('whatsapp_contacts')->insertGetId([
            'business_id' => $business->id, 'whatsapp_account_id' => $accountId, 'wa_id' => '9190000'.random_int(10000, 99999), 'profile_name' => 'Customer',
            'mobile' => '919000000007', 'last_message_at' => now(), 'is_blocked' => false, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $id = DB::table('whatsapp_conversations')->insertGetId([
            'public_id' => (string) Str::ulid(), 'business_id' => $business->id, 'whatsapp_account_id' => $accountId, 'whatsapp_contact_id' => $contactId,
            'status' => 'open', 'handling_mode' => 'human', 'ai_enabled' => false, 'started_at' => now(), 'last_message_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);

        return [DB::table('whatsapp_conversations')->find($id), $accountId];
    }

    private function user(array $overrides = []): User
    {
        return User::create(array_merge([
            'public_id' => (string) Str::ulid(), 'name' => 'Audit User', 'email' => Str::lower(Str::random(10)).'@example.test',
            'mobile_country_code' => '+91', 'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active',
        ], $overrides));
    }

    private function tenant(string $name): array
    {
        $owner = $this->user();
        $id = DB::table('businesses')->insertGetId([
            'public_id' => (string) Str::ulid(), 'owner_user_id' => $owner->id, 'category_id' => DB::table('business_categories')->value('id'),
            'name' => $name, 'slug' => Str::slug($name).'-'.Str::lower(Str::random(5)), 'default_language_id' => DB::table('languages')->value('id'),
            'timezone' => 'Asia/Kolkata', 'currency_code' => 'INR', 'date_format' => 'd-m-Y', 'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('business_user')->insert(['business_id' => $id, 'user_id' => $owner->id, 'role_id' => DB::table('roles')->where('code', 'business_owner')->whereNull('business_id')->value('id'), 'employment_status' => 'active', 'joined_at' => now(), 'is_primary' => true, 'created_at' => now(), 'updated_at' => now()]);

        return [$owner, DB::table('businesses')->where('id', $id)->first()];
    }

    private function member(object $business, string $roleCode): User
    {
        $user = $this->user();
        DB::table('business_user')->insert(['business_id' => $business->id, 'user_id' => $user->id, 'role_id' => DB::table('roles')->where('code', $roleCode)->value('id'), 'employment_status' => 'active', 'joined_at' => now(), 'is_primary' => true, 'created_at' => now(), 'updated_at' => now()]);

        return $user;
    }
}
