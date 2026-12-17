<?php

namespace Tests\Feature;

use App\Models\LinkedInConnection;
use App\Models\User;
use App\Rules\LinkedInProfileUrl;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\WebParityStagingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

/** The LinkedIn web dashboard, the CRM LinkedIn fields and the platform monitor. LinkedIn is never called. */
class LinkedInWebTest extends TestCase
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

    public function test_dashboard_page_loads_for_owner_without_secrets_and_shows_setup_required(): void
    {
        config(['linkedin.enabled' => false, 'linkedin.client_secret' => 'never-show-this-linkedin-secret']);
        $this->actingAs($this->owner());
        $this->get('/admin/linkedin')->assertOk()->assertSee('linkedin-workspace.js')->assertSee('Connect LinkedIn, write posts with AI')
            ->assertSee('Create Post')->assertSee('Needs attention')->assertDontSee('never-show-this-linkedin-secret')
            // Every post type can be chosen; the file picker follows the chosen type.
            ->assertSee('<option value="image">Photo</option>', false)->assertSee('<option value="multi_image">', false)
            ->assertSee('<option value="video">Video</option>', false)->assertSee('<option value="document">', false)
            ->assertDontSee('(add media)')->assertSee('id="liDrop"', false)->assertSee('id="liComposeResult"', false);
        // LinkedIn has no app keys here, so the menu leaves it out until they are added.
        $this->get('/admin/leads/lead-list')->assertOk()->assertDontSee('data-nav-key="linkedin"', false)->assertDontSee('Setup required');
        $this->get('/automation/linkedin')->assertRedirect('/admin/linkedin');
        $this->get('/admin/integrations-system/connect-integration')->assertOk()->assertSee('Publish and schedule posts on your LinkedIn');
    }

    public function test_dashboard_is_closed_to_roles_without_linkedin_access(): void
    {
        $this->actingAs(User::where('email', 'parity.employee@example.test')->firstOrFail());
        $this->get('/admin/linkedin')->assertForbidden();
        $this->get('/admin/leads/lead-list')->assertOk()->assertDontSee('LinkedIn Automation');
    }

    public function test_connected_apps_list_shows_linkedin_without_tokens(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);
        $this->get('/admin/linkedin')->assertOk();
        $business = (int) session('active_business_id');
        LinkedInConnection::create(['public_id' => (string) Str::ulid(), 'business_id' => $business, 'user_id' => $owner->id, 'member_sub' => 'm1', 'member_urn' => 'urn:li:person:m1',
            'name' => 'Owner On LinkedIn', 'access_token' => 'secret-token-value', 'expires_at' => now()->addDays(30), 'scopes' => ['w_member_social'], 'status' => 'connected']);
        $this->get('/admin/integrations-system/integration-connections')->assertOk()->assertSee('Owner On LinkedIn')->assertDontSee('secret-token-value');
    }

    public function test_platform_monitor_counts_linkedin_activity_and_never_shows_tokens(): void
    {
        $owner = $this->owner();
        $business = DB::table('business_user')->where('user_id', $owner->id)->value('business_id');
        LinkedInConnection::create(['public_id' => (string) Str::ulid(), 'business_id' => $business, 'user_id' => $owner->id, 'member_sub' => 'm2', 'member_urn' => 'urn:li:person:m2',
            'name' => 'Monitor Person', 'access_token' => 'monitor-secret-token', 'expires_at' => now()->addDays(3), 'scopes' => ['w_member_social'], 'status' => 'connected']);
        $page = '/super-admin/operations-support/linkedin-monitor';
        $this->actingAs($owner)->get($page)->assertForbidden();
        $admin = User::create(['public_id' => (string) Str::ulid(), 'name' => 'Platform', 'email' => 'platform@example.test', 'status' => 'active', 'platform_role' => 'super_admin']);
        $this->actingAs($admin)->get($page)->assertOk()->assertSee('LinkedIn Publishing')->assertSee('Access ends within 7 days')->assertDontSee('monitor-secret-token')
            ->assertSee('Not running: the Laravel scheduler never ran on this server');
    }

    public function test_leads_store_linkedin_profile_and_find_duplicates_by_it(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);
        $this->get('/admin/leads/create-lead?source=linkedin')->assertOk()->assertSee('linkedin_profile_url', false);
        $this->post('/admin/leads/create-lead', ['first_name' => 'Ravi', 'mobile' => '9876500011', 'requirement' => 'Wants a demo', 'priority' => 'NORMAL',
            'linkedin_profile_url' => 'linkedin.com/in/ravi-kumar/'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('leads', ['first_name' => 'Ravi', 'linkedin_profile_url' => 'https://www.linkedin.com/in/ravi-kumar']);
        $this->post('/admin/leads/create-lead', ['first_name' => 'Bad', 'mobile' => '9876500012', 'requirement' => 'x', 'priority' => 'NORMAL',
            'linkedin_profile_url' => 'https://evil.example.com/in/ravi'])->assertSessionHasErrors('linkedin_profile_url');

        $business = DB::table('businesses')->where('id', session('active_business_id'))->value('public_id');
        $this->actingAs($owner, 'sanctum');
        $created = $this->withHeaders(['X-Business-Id' => $business])->postJson('/api/v1/businesses/'.$business.'/leads', ['first_name' => 'Ravi', 'last_name' => 'K', 'mobile' => '9876500099',
            'requirement' => 'From LinkedIn', 'linkedin_profile_url' => 'https://in.linkedin.com/in/ravi-kumar?trk=abc'], ['Idempotency-Key' => (string) Str::uuid()]);
        $created->assertCreated()->assertJsonPath('data.linkedin_profile_url', 'https://www.linkedin.com/in/ravi-kumar');
        $this->assertNotEmpty($created->json('data.possible_duplicates'));
    }

    public function test_profile_url_rule_accepts_profiles_and_pages_only(): void
    {
        $this->assertSame('https://www.linkedin.com/company/dhanode', LinkedInProfileUrl::normalize('http://LinkedIn.com/company/dhanode/'));
        $ok = fn ($url) => validator(['u' => LinkedInProfileUrl::normalize($url)], ['u' => [new LinkedInProfileUrl]])->passes();
        $this->assertTrue($ok('https://www.linkedin.com/in/asha-patel-12ab'));
        $this->assertTrue($ok('www.linkedin.com/company/acme-pvt-ltd'));
        $this->assertFalse($ok('https://www.linkedin.com/feed/'));
        $this->assertFalse($ok('https://linkedin.com.evil.test/in/x'));
        $this->assertFalse($ok('javascript:alert(1)'));
    }
}
