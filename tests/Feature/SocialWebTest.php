<?php

namespace Tests\Feature;

use App\Models\SocialConnection;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\WebParityStagingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

/** The Instagram, Threads and Social Media web pages, the platform monitor and social:check. Meta is never called. */
class SocialWebTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([DatabaseSeeder::class, WebParityStagingSeeder::class]);
        Http::preventStrayRequests();
    }

    private function owner(): User
    {
        return User::where('email', 'parity.owner@example.test')->firstOrFail();
    }

    private function connection(int $businessId, string $provider, array $extra = []): SocialConnection
    {
        return SocialConnection::create($extra + ['public_id' => (string) Str::ulid(), 'business_id' => $businessId, 'user_id' => $this->owner()->id, 'provider' => $provider,
            'provider_user_id' => (string) random_int(1000, 999999), 'username' => 'parity.shop', 'name' => 'Parity Shop', 'access_token' => 'never-show-this-social-token',
            'expires_at' => now()->addDays(50), 'scopes' => ['instagram_business_basic', 'instagram_business_content_publish'], 'status' => 'connected']);
    }

    public function test_pages_load_for_owner_with_every_tab_and_no_secrets(): void
    {
        config(['instagram.enabled' => false, 'instagram.app_secret' => 'never-show-this-ig-secret', 'threads.app_secret' => 'never-show-this-threads-secret']);
        $this->actingAs($this->owner());

        $this->get('/admin/instagram')->assertOk()->assertSee('social-workspace.js')->assertSee('data-provider="instagram"', false)
            ->assertSeeInOrder(['Dashboard', 'Accounts', 'Posts', 'Reels', 'Stories', 'Messages', 'Comments', 'AI Automation', 'Lead Ads', 'Insights', 'Settings'])
            ->assertSee('data-so-goto="posts" data-so-create', false)->assertDontSee('never-show-this-ig-secret');
        $this->get('/admin/threads')->assertOk()->assertSee('data-provider="threads"', false)
            ->assertSeeInOrder(['Dashboard', 'Accounts', 'Create Thread', 'Posts', 'Replies', 'Analytics', 'Settings'])->assertDontSee('never-show-this-threads-secret');
        $this->get('/admin/social')->assertOk()->assertSee('data-provider="all"', false)
            ->assertSeeInOrder(['Overview', 'Connected Accounts', 'Create Post', 'Content Calendar', 'Scheduled Posts', 'Drafts', 'Publishing History', 'Media Library', 'Analytics']);

        // Instagram and Threads have no app keys here, so the menu leaves them out until they are added.
        $this->get('/admin/leads/lead-list')->assertOk()->assertSee('/admin/social', false)->assertDontSee('data-nav-key="instagram"', false)->assertDontSee('data-nav-key="threads"', false)->assertDontSee('Setup required');
        $this->assertFileExists(public_path('admin/assets/js/social-workspace.js'));
    }

    public function test_callback_result_and_deep_links_reach_the_page_safely(): void
    {
        $this->actingAs($this->owner());
        $this->get('/admin/instagram?social=connected&message='.urlencode('<script>alert(1)</script> connected').'&tab=messages&conversation=01ABC')
            ->assertOk()->assertSee('data-result="connected"', false)->assertSee('data-tab="messages"', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_facebook_publishing_enables_the_shared_composer(): void
    {
        config([
            'instagram.enabled' => false, 'threads.enabled' => false,
            'facebook.enabled' => true, 'facebook.app_id' => 'test-app',
            'facebook.app_secret' => 'never-show-this-facebook-secret',
            'facebook.redirect_uri' => 'https://dhanode.test/api/v1/facebook/callback',
        ]);
        $this->actingAs($this->owner());

        $this->get('/admin/social')->assertOk()->assertSee('data-so-goto="compose" data-so-create', false)
            ->assertDontSee('data-so-not-ready', false)->assertDontSee('never-show-this-facebook-secret');
        $this->get('/admin/marketing')->assertOk()->assertSee('Facebook Pages');
    }

    public function test_roles_without_social_access_cannot_open_the_pages(): void
    {
        $employee = User::where('email', 'parity.employee@example.test')->firstOrFail();
        // Sales staff may answer the Instagram inbox.
        $this->actingAs($employee)->get('/admin/instagram')->assertOk();
        $support = DB::table('roles')->where('code', 'support_employee')->value('id');
        DB::table('business_user')->where('user_id', $employee->id)->update(['role_id' => $support]);
        $this->actingAs($employee);
        foreach (['/admin/instagram', '/admin/threads', '/admin/social'] as $page) {
            $this->get($page)->assertForbidden();
        }
        $this->get('/admin/leads/lead-list')->assertOk()->assertDontSee('/admin/instagram', false);
    }

    public function test_platform_monitor_shows_health_without_tokens_and_is_closed_to_businesses(): void
    {
        $owner = $this->owner();
        $business = (int) DB::table('business_user')->where('user_id', $owner->id)->value('business_id');
        $ig = $this->connection($business, 'instagram', ['expires_at' => now()->addDays(3), 'webhook_error' => 'Subscription refused', 'last_error' => 'Token checked']);
        $this->connection($business, 'threads', ['username' => 'parity.threads', 'scopes' => ['threads_basic', 'threads_content_publish']]);
        DB::table('social_webhook_events')->insert(['provider' => 'instagram', 'event_key' => hash('sha256', 'evt-1'), 'account_id' => $ig->provider_user_id, 'field' => 'messages',
            'payload' => json_encode(['text' => 'private customer message']), 'status' => 'failed', 'error' => 'Account not found', 'received_at' => now()]);
        DB::table('social_audit_logs')->insert(['business_id' => $business, 'user_id' => $owner->id, 'provider' => 'instagram', 'action' => 'account_connected',
            'details' => json_encode(['token' => 'never-show-this-social-token']), 'created_at' => now()]);

        $page = '/super-admin/operations-support/social-monitor';
        $this->actingAs($owner)->get($page)->assertForbidden();
        $admin = User::create(['public_id' => (string) Str::ulid(), 'name' => 'Platform', 'email' => 'platform@example.test', 'status' => 'active', 'platform_role' => 'super_admin']);
        $this->actingAs($admin);
        $this->get($page)->assertOk()->assertSee('Instagram &amp; Threads', false)->assertSee('Access ends within 7 days')->assertSee('Webhook events failed (7 days)')
            ->assertSee('Not running: add the schedule:run cron')->assertDontSee('never-show-this-social-token');
        $this->get($page.'?view=webhooks')->assertOk()->assertSee('Account not found')->assertDontSee('private customer message');
        $this->get($page.'?view=accounts')->assertOk()->assertSee('parity.shop')->assertSee('parity.threads')->assertDontSee('never-show-this-social-token');
        $this->get($page.'?view=businesses')->assertOk()->assertSee('Parity North Retail');
        $this->get($page.'?view=audit')->assertOk()->assertSee('Account connected')->assertDontSee('never-show-this-social-token');
        $this->get('/super-admin/operations-support/linkedin-monitor')->assertOk()->assertSee('/super-admin/operations-support/social-monitor', false);
    }

    public function test_social_check_reports_setup_without_printing_secrets(): void
    {
        config(['instagram.enabled' => true, 'instagram.app_id' => '123', 'instagram.app_secret' => 'never-print-this-secret', 'instagram.webhook_verify_token' => 'never-print-this-token',
            'threads.enabled' => false, 'app.url' => 'https://dhanode.test']);
        $this->artisan('social:check')
            ->expectsOutputToContain('OK   Instagram app ID, app secret and redirect URL are set')
            ->expectsOutputToContain('FAIL Threads switched on (THREADS_ENABLED)')
            ->expectsOutputToContain('FAIL Laravel scheduler (cron) ran in the last 5 minutes')
            ->expectsOutputToContain('artisan schedule:run')
            ->doesntExpectOutputToContain('never-print-this-secret')
            ->doesntExpectOutputToContain('never-print-this-token')
            ->assertFailed();
    }
}
