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

/** The Marketing overview page and the Marketing section of the menu. Nothing outside Dhanode is called. */
class MarketingOverviewTest extends TestCase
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

    private function businessId(): int
    {
        return (int) DB::table('business_user')->where('user_id', $this->owner()->id)->value('business_id');
    }

    private function role(User $user, string $code): void
    {
        DB::table('business_user')->where('user_id', $user->id)->update(['role_id' => DB::table('roles')->where('code', $code)->value('id')]);
    }

    public function test_owner_sees_every_channel_with_real_numbers_and_no_tokens(): void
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

        $page = $this->actingAs($this->owner())->get('/admin/marketing')->assertOk()
            ->assertSee('dhanode-marketing.css')
            ->assertSeeInOrder(['Connected accounts', 'Followers', 'Published', 'Scheduled', 'Failed'])
            ->assertSee('1,250')
            ->assertSee('Weekend sale teaser')
            ->assertSee('Instagram access for @parity.shop ends')
            ->assertSee('Publishing activity')
            ->assertSee('Advertising')
            ->assertSee('Ad results are not available in Dhanode yet')
            ->assertSee('TikTok, X, LinkedIn Ads and YouTube Ads are not connected yet')
            ->assertDontSee('never-show-this-social-token');
        foreach (['Instagram', 'Threads', 'LinkedIn', 'YouTube', 'FB &amp; Insta Ads'] as $channel) {
            $page->assertSee('<p class="mkt-channel-name">'.$channel.'</p>', false);
        }
        // The menu lists the overview first in its own Marketing section, and highlights it on this page.
        $page->assertSee('data-nav-key="marketing-overview"', false);
    }

    public function test_dates_follow_the_chosen_range_and_bad_input_falls_back(): void
    {
        $this->actingAs($this->owner());
        $this->get('/admin/marketing')->assertOk()->assertSee('Last 30 days');
        $this->get('/admin/marketing?range=7d')->assertOk()->assertSee('Last 7 days');
        $this->get('/admin/marketing?range=today')->assertOk()->assertSee('Nothing published today');
        $from = now()->subDays(10)->toDateString();
        $to = now()->subDays(3)->toDateString();
        $this->get("/admin/marketing?range=custom&from={$from}&to={$to}")->assertOk()
            ->assertSee(now()->subDays(10)->format('j M Y').' – '.now()->subDays(3)->format('j M Y'));
        // Reversed, too long, malformed or array input never breaks the page: it shows the last 30 days.
        $this->get("/admin/marketing?range=custom&from={$to}&to={$from}")->assertOk()->assertSee('Last 30 days');
        $this->get('/admin/marketing?range=custom&from=2020-01-01&to='.now()->toDateString())->assertOk()->assertSee('Last 30 days');
        $this->get('/admin/marketing?range=custom&from=2026-02-31&to=nope')->assertOk()->assertSee('Last 30 days');
        $this->get('/admin/marketing?range[]=7d&from[]=x')->assertOk()->assertSee('Last 30 days');
    }

    public function test_each_role_sees_only_the_channels_it_can_open(): void
    {
        $employee = User::where('email', 'parity.employee@example.test')->firstOrFail();

        // Sales staff can open Instagram and Threads but not ads: no Advertising panel and no ads menu item.
        $this->role($employee, 'sales_employee');
        $this->actingAs($employee)->get('/admin/marketing')->assertOk()
            ->assertSee('<p class="mkt-channel-name">Instagram</p>', false)
            ->assertDontSee('<p class="mkt-channel-name">LinkedIn</p>', false)
            ->assertDontSee('mktAdsTitle', false)
            ->assertDontSee('data-nav-key="meta-ads"', false);

        // Marketing staff can open ads as well.
        $this->role($employee, 'marketing_employee');
        $this->actingAs($employee)->get('/admin/marketing')->assertOk()->assertSee('mktAdsTitle', false)->assertSee('data-nav-key="meta-ads"', false);

        // Support staff can open no marketing channel: no page and no menu item.
        $this->role($employee, 'support_employee');
        $this->actingAs($employee)->get('/admin/marketing')->assertForbidden();
        $this->get('/admin/leads/lead-list')->assertOk()->assertDontSee('data-nav-key="marketing-overview"', false);
    }
}
