<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\AppLinks;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Android App Links: /.well-known/assetlinks.json, the /open/ website fallback and "Return to Dhanode" after sign-in. */
class AppLinksTest extends TestCase
{
    use RefreshDatabase;

    private const APP_SHA = 'AA:BB:CC:DD:EE:FF:00:11:22:33:44:55:66:77:88:99:AA:BB:CC:DD:EE:FF:00:11:22:33:44:55:66:77:88:99';

    private const OTHER_SHA = '12:34:56:78:9A:BC:DE:F0:12:34:56:78:9A:BC:DE:F0:12:34:56:78:9A:BC:DE:F0:12:34:56:78:9A:BC:DE:F0';

    private const ANDROID = 'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Mobile Safari/537.36';

    private const IPHONE = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.1 Mobile/15E148 Safari/604.1';

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config(['app_links.host' => 'dhanode.com']);
    }

    public function test_assetlinks_lists_each_app_with_its_play_signing_certificate(): void
    {
        // Lower case is accepted and normalised; a bad package or fingerprint is left out instead of published.
        config(['app_links.android' => 'com.dhanode.app='.strtolower(self::APP_SHA).','.self::APP_SHA.' ; com.dhanode.second='.self::OTHER_SHA
            .';not a package='.self::APP_SHA.';com.dhanode.bad=AA:BB']);

        $response = $this->get('/.well-known/assetlinks.json');

        $response->assertOk()->assertHeader('Content-Type', 'application/json');
        $this->assertSame([
            ['relation' => ['delegate_permission/common.handle_all_urls'],
                'target' => ['namespace' => 'android_app', 'package_name' => 'com.dhanode.app', 'sha256_cert_fingerprints' => [self::APP_SHA]]],
            ['relation' => ['delegate_permission/common.handle_all_urls'],
                'target' => ['namespace' => 'android_app', 'package_name' => 'com.dhanode.second', 'sha256_cert_fingerprints' => [self::OTHER_SHA]]],
        ], $response->json());
        // Served directly: no redirect, no session cookie, cacheable.
        $this->assertEmpty($response->headers->getCookies());
        $this->assertStringContainsString('public', (string) $response->headers->get('Cache-Control'));
    }

    public function test_assetlinks_is_an_empty_list_until_an_app_is_configured(): void
    {
        config(['app_links.android' => '']);

        $this->get('/.well-known/assetlinks.json')->assertOk()->assertHeader('Content-Type', 'application/json')->assertExactJson([]);
        $this->assertFalse(AppLinks::offersReturn(self::ANDROID));
    }

    public function test_open_links_show_the_same_page_on_the_website_without_the_app(): void
    {
        $this->get('/open/integrations/linkedin?result=connected')->assertRedirect('/admin/linkedin');
        $this->get('/open/integrations/instagram')->assertRedirect('/admin/instagram');
        $this->get('/open/integrations/facebook')->assertRedirect('/admin/social');
        $this->get('/open/integrations/youtube')->assertRedirect('/admin/youtube');
        $this->get('/open/integrations/meta-ads')->assertRedirect('/admin/meta-ads/social-accounts');
        $this->get('/open')->assertRedirect('/dashboard');
        // Only known destinations: never an open redirect.
        $this->get('/open/integrations/unknown')->assertNotFound();
        $this->get('/open/https:/evil.example')->assertNotFound();
    }

    public function test_app_links_are_built_on_the_claimed_host_only_for_known_destinations(): void
    {
        $this->assertSame('https://dhanode.com/open/integrations/threads?result=cancelled', AppLinks::integrationReturn('threads', 'cancelled'));
        $this->assertSame('https://dhanode.com/open/integrations/linkedin?result=error', AppLinks::integrationReturn('linkedin', 'anything-else'));
        $this->assertNull(AppLinks::url('integrations/unknown'));
        config(['app_links.android' => 'com.dhanode.app='.self::APP_SHA]);
        $this->assertTrue(AppLinks::offersReturn(self::ANDROID));
        $this->assertFalse(AppLinks::offersReturn(self::IPHONE));
        $this->assertFalse(AppLinks::offersReturn(null));
    }

    public function test_youtube_sign_in_from_the_app_offers_return_to_the_app_on_android(): void
    {
        $this->seed(DatabaseSeeder::class);
        config(['app_links.android' => 'com.dhanode.app='.self::APP_SHA]);
        [$businessId, $publicId, $userId] = $this->business();

        $state = Str::random(64);
        Cache::put('youtube-oauth-'.hash('sha256', $state), ['business_id' => $businessId, 'user_id' => $userId], now()->addMinutes(10));
        $page = $this->withHeader('User-Agent', self::ANDROID)->get('/api/v1/youtube/callback?state='.$state.'&error=access_denied');

        $page->assertOk()->assertSee('Connection cancelled')->assertSee('Return to Dhanode');
        $page->assertSee('https://dhanode.com/open/integrations/youtube?result=cancelled&amp;business='.$publicId, false);
        $this->assertStringContainsString('no-store', (string) $page->headers->get('Cache-Control'));

        // iPhone (no verified links): no button, the page asks the person to switch back.
        $state = Str::random(64);
        Cache::put('youtube-oauth-'.hash('sha256', $state), ['business_id' => $businessId, 'user_id' => $userId], now()->addMinutes(10));
        $this->withHeader('User-Agent', self::IPHONE)->get('/api/v1/youtube/callback?state='.$state.'&error=access_denied')
            ->assertOk()->assertDontSee('/open/integrations/youtube', false)->assertSee('You can close this page and return to the Dhanode app.');
    }

    public function test_meta_ads_result_page_offers_return_to_the_app_on_android(): void
    {
        config(['app_links.android' => 'com.dhanode.app='.self::APP_SHA]);

        $this->withHeader('User-Agent', self::ANDROID)->get('/api/v1/oauth/meta/callback?error=access_denied&error_description=Cancelled')
            ->assertStatus(400)->assertSee('Return to Dhanode')
            ->assertSee('https://dhanode.com/open/integrations/meta-ads?result=error', false);
    }

    /** @return array{int, string, int} */
    private function business(): array
    {
        $user = User::create(['public_id' => (string) Str::ulid(), 'name' => 'Owner', 'email' => Str::random(8).'@example.test', 'mobile_country_code' => '+91',
            'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active']);
        $publicId = (string) Str::ulid();
        $id = DB::table('businesses')->insertGetId(['public_id' => $publicId, 'owner_user_id' => $user->id, 'category_id' => DB::table('business_categories')->value('id'),
            'name' => 'App Links Business', 'slug' => Str::random(12), 'default_language_id' => DB::table('languages')->value('id'), 'timezone' => 'Asia/Kolkata',
            'currency_code' => 'INR', 'date_format' => 'd-m-Y', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);

        return [$id, $publicId, $user->id];
    }
}
