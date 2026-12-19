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
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** The Marketing overview API for the mobile app: the website's numbers, for the same roles. Nothing outside Dhanode is called. */
class MarketingOverviewApiTest extends TestCase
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

    private function employee(): User
    {
        return User::where('email', 'parity.employee@example.test')->firstOrFail();
    }

    private function businessId(): int
    {
        return (int) DB::table('business_user')->where('user_id', $this->owner()->id)->value('business_id');
    }

    private function url(string $query = ''): string
    {
        return '/api/v1/businesses/'.DB::table('businesses')->where('id', $this->businessId())->value('public_id').'/marketing/overview'.$query;
    }

    private function role(User $user, string $code): void
    {
        DB::table('business_user')->where('user_id', $user->id)->update(['role_id' => DB::table('roles')->where('code', $code)->value('id')]);
    }

    public function test_owner_gets_the_websites_numbers_with_app_targets_and_no_tokens(): void
    {
        $bid = $this->businessId();
        $connection = SocialConnection::create(['public_id' => (string) Str::ulid(), 'business_id' => $bid, 'user_id' => $this->owner()->id, 'provider' => 'instagram',
            'provider_user_id' => '1784', 'username' => 'parity.shop', 'name' => 'Parity Shop', 'access_token' => 'never-show-this-social-token',
            'expires_at' => now()->addDays(3), 'followers_count' => 1250, 'status' => 'connected']);
        $published = DB::table('social_posts')->insertGetId(['public_id' => (string) Str::ulid(), 'business_id' => $bid, 'caption' => 'Diwali offer is live',
            'status' => 'published', 'published_at' => now()->subDay(), 'created_at' => now()->subDays(2), 'updated_at' => now()->subDay()]);
        DB::table('social_post_destinations')->insert(['public_id' => (string) Str::ulid(), 'business_id' => $bid, 'post_id' => $published, 'connection_id' => $connection->id,
            'provider' => 'instagram', 'format' => 'feed', 'status' => 'published', 'published_at' => now()->subDay(), 'created_at' => now()->subDays(2), 'updated_at' => now()->subDay()]);
        $scheduled = DB::table('social_posts')->insertGetId(['public_id' => (string) Str::ulid(), 'business_id' => $bid, 'title' => 'Weekend sale teaser',
            'status' => 'scheduled', 'scheduled_at' => now()->addDays(2), 'created_at' => now(), 'updated_at' => now()]);
        DB::table('social_post_destinations')->insert(['public_id' => (string) Str::ulid(), 'business_id' => $bid, 'post_id' => $scheduled, 'connection_id' => $connection->id,
            'provider' => 'instagram', 'format' => 'feed', 'status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);

        Sanctum::actingAs($this->owner());
        $response = $this->getJson($this->url())->assertOk()
            ->assertJsonPath('data.period.key', '30d')
            ->assertJsonPath('data.period.label', 'Last 30 days')
            ->assertJsonPath('data.can.social', true)
            ->assertJsonPath('data.can.meta_create', true)
            ->assertJsonPath('data.totals.followers', 1250)
            ->assertJsonPath('data.totals.published', 1)
            ->assertJsonPath('data.totals.scheduled', 1)
            ->assertJsonPath('data.upcoming.0.title', 'Weekend sale teaser')
            ->assertJsonPath('data.upcoming.0.target', 'social.calendar')
            ->assertJsonPath('data.chart.total', 1)
            ->assertJsonPath('data.ads.results', null);
        $this->assertStringNotContainsString('never-show-this-social-token', $response->getContent());

        $data = $response->json('data');
        $this->assertSame(['Instagram', 'Threads', 'Facebook Pages', 'LinkedIn', 'YouTube', 'FB & Insta Ads'], array_column($data['channels'], 'name'));
        $instagram = collect($data['channels'])->firstWhere('key', 'instagram');
        $this->assertSame('instagram', $instagram['target']);
        $this->assertSame([['label' => 'Published', 'value' => 1], ['label' => 'Scheduled', 'value' => 1], ['label' => 'Followers', 'value' => 1250]], $instagram['stats']);
        $this->assertSame('meta.campaigns', collect($data['channels'])->firstWhere('key', 'meta')['target']);
        $expiring = collect($data['attention'])->first(fn ($a) => str_starts_with($a['text'], 'Instagram access for @parity.shop ends'));
        $this->assertNotNull($expiring);
        $this->assertSame(['warn', 'Reconnect', 'social.accounts'], [$expiring['tone'], $expiring['action'], $expiring['target']]);
        $this->assertMatchesRegularExpression('/^(Today|Tomorrow|\w{3} \d{1,2} \w{3}), \d{1,2}:\d{2} (AM|PM)$/', $data['upcoming'][0]['when']);
        // One bar per day for 30 days, oldest first.
        $this->assertCount(30, $data['chart']['buckets']);
        $this->assertSame($data['period']['from'], $data['chart']['buckets'][0]['date']);
    }

    public function test_dates_follow_the_chosen_range_and_bad_input_falls_back_like_the_website(): void
    {
        Sanctum::actingAs($this->owner());
        $this->getJson($this->url('?range=7d'))->assertOk()->assertJsonPath('data.period.label', 'Last 7 days')->assertJsonPath('data.period.days', 7);
        $this->getJson($this->url('?range=today'))->assertOk()->assertJsonPath('data.period.key', 'today');
        $from = now()->subDays(10)->toDateString();
        $to = now()->subDays(3)->toDateString();
        $this->getJson($this->url("?range=custom&from={$from}&to={$to}"))->assertOk()
            ->assertJsonPath('data.period.key', 'custom')->assertJsonPath('data.period.days', 8);
        foreach (["?range=custom&from={$to}&to={$from}", '?range=custom&from=2020-01-01&to='.now()->toDateString(), '?range=custom&from=2026-02-31&to=nope', '?range[]=7d&from[]=x'] as $bad) {
            $this->getJson($this->url($bad))->assertOk()->assertJsonPath('data.period.key', '30d');
        }
    }

    public function test_each_role_gets_only_the_channels_it_can_open(): void
    {
        $employee = $this->employee();

        // Sales staff: Instagram and Threads, no LinkedIn and no ads.
        $this->role($employee, 'sales_employee');
        Sanctum::actingAs($employee);
        $data = $this->getJson($this->url())->assertOk()->assertJsonPath('data.can.meta', false)->assertJsonPath('data.ads', null)->json('data');
        $this->assertContains('Instagram', array_column($data['channels'], 'name'));
        $this->assertNotContains('LinkedIn', array_column($data['channels'], 'name'));

        // Marketing staff: ads as well.
        $this->role($employee, 'marketing_employee');
        $this->getJson($this->url())->assertOk()->assertJsonPath('data.can.meta', true)->assertJsonPath('data.ads.connected', false);

        // Support staff can open no marketing channel: refused, as on the website.
        $this->role($employee, 'support_employee');
        $this->getJson($this->url())->assertForbidden()->assertJsonPath('error.code', 'ROLE_PERMISSION_DENIED');
    }

    public function test_someone_outside_the_business_never_sees_its_numbers(): void
    {
        // An employee who has left the business.
        $employee = $this->employee();
        DB::table('business_user')->where('user_id', $employee->id)->update(['employment_status' => 'inactive']);
        Sanctum::actingAs($employee);
        $this->getJson($this->url())->assertForbidden()->assertJsonPath('error.code', 'TENANT_ACCESS_DENIED');
    }

    public function test_menu_item_reaches_only_apps_with_the_screen_and_roles_that_can_open_a_channel(): void
    {
        Sanctum::actingAs($this->owner());
        $old = $this->withHeader('X-App-Version', '1.1.64')->getJson('/api/v1/me/navigation')->assertOk()->json('data.items');
        $this->assertNotContains('more_marketing_overview', array_column($old, 'code'));
        $new = $this->withHeader('X-App-Version', '1.1.65')->getJson('/api/v1/me/navigation')->assertOk()->json('data.items');
        $item = collect($new)->firstWhere('code', 'more_marketing_overview');
        $this->assertSame(['Marketing', '/marketing/overview'], [$item['section'] ?? null, $item['route'] ?? null]);

        $employee = $this->employee();
        $this->role($employee, 'support_employee');
        Sanctum::actingAs($employee);
        $support = $this->withHeader('X-App-Version', '1.1.65')->getJson('/api/v1/me/navigation')->assertOk()->json('data.items');
        $this->assertNotContains('more_marketing_overview', array_column($support, 'code'));
    }
}
