<?php

namespace Tests\Feature;

use App\AI\AiProviderManager;
use App\AI\Contracts\AiProvider;
use App\AI\Data\ChatRequest;
use App\AI\Data\ChatResult;
use App\Jobs\PublishLinkedInPost;
use App\Models\Business;
use App\Models\LinkedInConnection;
use App\Models\LinkedInDestination;
use App\Models\LinkedInPost;
use App\Models\LinkedInSchedule;
use App\Models\User;
use App\Services\LinkedIn\LinkedInPublisher;
use App\Services\LinkedIn\LinkedInScheduler;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** LinkedIn integration. Every LinkedIn call is faked: these tests never reach linkedin.com. */
class LinkedInIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Http::preventStrayRequests();
        Storage::fake('local');
        Storage::fake('public');
        config(['linkedin.enabled' => true, 'linkedin.client_id' => 'test-client', 'linkedin.client_secret' => 'test-secret',
            'linkedin.redirect_uri' => 'https://dhanode.test/api/v1/linkedin/callback', 'linkedin.api_version' => '202611',
            'linkedin.organization_enabled' => false, 'linkedin.analytics_enabled' => false, 'linkedin.ai_credits_per_post' => 0]);
    }

    // ---- helpers ------------------------------------------------------------------------------

    private function tenant(string $role = 'business_owner'): array
    {
        $user = User::create(['public_id' => (string) Str::ulid(), 'name' => 'LinkedIn '.$role, 'email' => Str::random(8).'@example.test', 'mobile_country_code' => '+91', 'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active']);
        $id = DB::table('businesses')->insertGetId(['public_id' => (string) Str::ulid(), 'owner_user_id' => $user->id, 'category_id' => DB::table('business_categories')->value('id'), 'name' => 'Test Business', 'slug' => Str::random(12), 'default_language_id' => DB::table('languages')->value('id'), 'timezone' => 'Asia/Kolkata', 'currency_code' => 'INR', 'date_format' => 'd-m-Y', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('business_user')->insert(['business_id' => $id, 'user_id' => $user->id, 'role_id' => DB::table('roles')->where('code', 'business_owner')->value('id'), 'employment_status' => 'active', 'joined_at' => now(), 'is_primary' => true]);
        Sanctum::actingAs($user);

        return [$user, Business::findOrFail($id), '/api/v1/businesses/'.DB::table('businesses')->where('id', $id)->value('public_id').'/linkedin'];
    }

    private function member(Business $business, string $role): User
    {
        $user = User::create(['public_id' => (string) Str::ulid(), 'name' => 'Member '.$role, 'email' => Str::random(8).'@example.test', 'mobile_country_code' => '+91', 'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active']);
        DB::table('business_user')->insert(['business_id' => $business->id, 'user_id' => $user->id, 'role_id' => DB::table('roles')->where('code', $role)->value('id'), 'employment_status' => 'active', 'joined_at' => now(), 'is_primary' => false]);

        return $user;
    }

    private function connection(User $user, Business $business, array $extra = []): LinkedInConnection
    {
        $connection = LinkedInConnection::create(array_merge(['public_id' => (string) Str::ulid(), 'business_id' => $business->id, 'user_id' => $user->id,
            'member_sub' => 'abc123', 'member_urn' => 'urn:li:person:abc123', 'name' => 'Asha Member', 'access_token' => 'secret-linkedin-access',
            'expires_at' => now()->addDays(50), 'scopes' => ['openid', 'profile', 'w_member_social'], 'status' => 'connected'], $extra));
        LinkedInDestination::create(['public_id' => (string) Str::ulid(), 'business_id' => $business->id, 'connection_id' => $connection->id,
            'type' => 'person', 'urn' => $connection->member_urn, 'name' => $connection->name, 'role' => 'MEMBER', 'is_active' => true]);

        return $connection;
    }

    private function destination(LinkedInConnection $c): LinkedInDestination
    {
        return LinkedInDestination::where('connection_id', $c->id)->firstOrFail();
    }

    private function draft(string $base, LinkedInConnection $c, array $data = []): array
    {
        return $this->postJson($base.'/posts', array_merge(['commentary' => "Hello LinkedIn #Growth\nनमस्ते 🚀", 'destination_id' => $this->destination($c)->public_id], $data))
            ->assertCreated()->json('data');
    }

    /** Overrides for the faked LinkedIn API; replaced on each fakeLinkedIn() call. */
    private array $linkedInOverrides = [];

    private bool $linkedInFaked = false;

    /**
     * Routes faked LinkedIn calls by URL. Http::fake stacks stubs and the first match wins, so the stub is
     * registered once and later calls only swap the overrides it reads.
     */
    private function fakeLinkedIn(array $overrides = []): void
    {
        $this->linkedInOverrides = $overrides;
        if ($this->linkedInFaked) {
            return;
        }
        $this->linkedInFaked = true;
        Http::fake(function (HttpRequest $request) {
            foreach ($this->linkedInOverrides as $pattern => $response) {
                if (Str::is($pattern, $request->url())) {
                    return is_callable($response) ? $response($request) : $response;
                }
            }
            $url = $request->url();

            return match (true) {
                str_contains($url, '/rest/images?action=initializeUpload') => Http::response(['value' => ['uploadUrl' => 'https://www.linkedin.com/dms-uploads/img1', 'image' => 'urn:li:image:C1']]),
                str_contains($url, '/rest/documents?action=initializeUpload') => Http::response(['value' => ['uploadUrl' => 'https://www.linkedin.com/dms-uploads/doc1', 'document' => 'urn:li:document:D1']]),
                str_contains($url, '/rest/videos?action=initializeUpload') => Http::response(['value' => ['video' => 'urn:li:video:V1', 'uploadToken' => 'tok',
                    'uploadInstructions' => [['firstByte' => 0, 'lastByte' => 49999, 'uploadUrl' => 'https://www.linkedin.com/dms-uploads/v1/p1'], ['firstByte' => 50000, 'lastByte' => 102399, 'uploadUrl' => 'https://www.linkedin.com/dms-uploads/v1/p2']]]]),
                str_contains($url, '/rest/videos?action=finalizeUpload') => Http::response([], 200),
                str_contains($url, 'dms-uploads') => Http::response('', 201, ['ETag' => 'etag-'.md5($url)]),
                str_contains($url, '/rest/images/') || str_contains($url, '/rest/videos/') || str_contains($url, '/rest/documents/') => Http::response(['status' => 'AVAILABLE']),
                str_contains($url, '/rest/posts') => Http::response('', 201, ['x-restli-id' => 'urn:li:share:7000000000000000001']),
                default => Http::response(['message' => 'unexpected '.$url], 500),
            };
        });
    }

    // ---- configuration and OAuth --------------------------------------------------------------

    public function test_missing_credentials_show_setup_required_and_connect_is_refused(): void
    {
        config(['linkedin.client_secret' => '']);
        [, , $base] = $this->tenant();
        $this->getJson($base)->assertOk()->assertJsonPath('data.configured', false)->assertJsonPath('data.summary.impressions', null);
        $this->postJson($base.'/connect')->assertStatus(422)->assertJsonPath('error.code', 'LINKEDIN_NOT_CONFIGURED');
        Http::assertNothingSent();
    }

    public function test_oauth_connection_stores_encrypted_tokens_and_never_returns_them(): void
    {
        [$user, $business, $base] = $this->tenant();
        $url = $this->postJson($base.'/connect', ['client' => 'mobile'])->assertOk()->json('data.url');
        $this->assertStringStartsWith('https://www.linkedin.com/oauth/v2/authorization?', $url);
        parse_str(parse_url($url, PHP_URL_QUERY), $query);
        $this->assertSame('openid profile w_member_social', $query['scope']);
        $this->assertSame('https://dhanode.test/api/v1/linkedin/callback', $query['redirect_uri']);
        Http::fake([
            'https://www.linkedin.com/oauth/v2/accessToken' => Http::response(['access_token' => 'secret-linkedin-access', 'expires_in' => 5184000, 'scope' => 'openid,profile,w_member_social']),
            'https://api.linkedin.com/v2/userinfo' => Http::response(['sub' => 'abc123', 'name' => 'Asha Member', 'picture' => 'https://media.licdn.com/p.jpg', 'email' => 'asha@example.test']),
        ]);
        $this->get('/api/v1/linkedin/callback?state='.$query['state'].'&code=auth-code')->assertOk()->assertSee('LinkedIn connected');
        Http::assertSent(fn ($r) => $r->url() === 'https://www.linkedin.com/oauth/v2/accessToken' && $r['grant_type'] === 'authorization_code' && $r['code'] === 'auth-code');
        $stored = DB::table('linkedin_connections')->where('business_id', $business->id)->first();
        $this->assertNotSame('secret-linkedin-access', $stored->access_token);
        $this->assertSame('secret-linkedin-access', LinkedInConnection::first()->access_token);
        $this->assertSame((int) $user->id, (int) $stored->user_id);
        $this->assertDatabaseHas('linkedin_destinations', ['urn' => 'urn:li:person:abc123', 'type' => 'person']);
        $overview = $this->getJson($base)->assertOk();
        $this->assertStringNotContainsString('secret-linkedin-access', $overview->getContent());
        $overview->assertJsonPath('data.connections.0.name', 'Asha Member')->assertJsonPath('data.connections.0.token_state', 'valid')->assertJsonPath('data.connections.0.auto_refresh', false);
        $this->assertDatabaseHas('audit_logs', ['event' => 'linkedin.account.connected']);
    }

    public function test_invalid_expired_and_replayed_state_never_exchange_a_code(): void
    {
        [, , $base] = $this->tenant();
        $this->get('/api/v1/linkedin/callback?state=short&code=x')->assertStatus(400);
        $this->get('/api/v1/linkedin/callback?state='.str_repeat('a', 64).'&code=x')->assertStatus(410);
        $url = $this->postJson($base.'/connect')->json('data.url');
        parse_str(parse_url($url, PHP_URL_QUERY), $query);
        Http::fake(['https://www.linkedin.com/oauth/v2/accessToken' => Http::response(['access_token' => 't', 'scope' => 'openid,profile,w_member_social']),
            'https://api.linkedin.com/v2/userinfo' => Http::response(['sub' => 'abc123', 'name' => 'A'])]);
        $this->get('/api/v1/linkedin/callback?state='.$query['state'].'&code=first')->assertOk();
        $this->get('/api/v1/linkedin/callback?state='.$query['state'].'&code=replay')->assertStatus(410);
        Http::assertSentCount(2); // only the first callback talked to LinkedIn
        $this->travel(11)->minutes();
        $url = $this->postJson($base.'/connect')->json('data.url');
        parse_str(parse_url($url, PHP_URL_QUERY), $later);
        $this->travel(11)->minutes();
        $this->get('/api/v1/linkedin/callback?state='.$later['state'].'&code=late')->assertStatus(410);
        Http::assertSentCount(2);
    }

    public function test_cancelled_or_scope_less_authorization_saves_nothing(): void
    {
        [, , $base] = $this->tenant();
        $state = fn () => tap([], function (&$q) use ($base) { parse_str(parse_url($this->postJson($base.'/connect', ['client' => 'web'])->json('data.url'), PHP_URL_QUERY), $q); });
        $q = $state();
        $this->get('/api/v1/linkedin/callback?state='.$q['state'].'&error=user_cancelled_authorize')->assertRedirect()->assertRedirectContains('linkedin=cancelled');
        $q = $state();
        Http::fake(['https://www.linkedin.com/oauth/v2/accessToken' => Http::response(['access_token' => 't', 'scope' => 'openid,profile'])]);
        $this->get('/api/v1/linkedin/callback?state='.$q['state'].'&code=c')->assertRedirectContains('linkedin=error');
        $this->assertDatabaseCount('linkedin_connections', 0);
    }

    // ---- publishing ---------------------------------------------------------------------------

    public function test_text_post_publishes_with_documented_headers_and_escaped_commentary(): void
    {
        [$user, $business, $base] = $this->tenant();
        $c = $this->connection($user, $business);
        $post = $this->draft($base, $c);
        $this->fakeLinkedIn();
        $this->postJson($base.'/posts/'.$post['id'].'/publish', ['confirm' => true])->assertStatus(202);
        $fresh = LinkedInPost::firstOrFail();
        $this->assertSame('published', $fresh->status);
        $this->assertSame('urn:li:share:7000000000000000001', $fresh->linkedin_post_urn);
        $this->assertSame('https://www.linkedin.com/feed/update/urn:li:share:7000000000000000001/', $fresh->linkedin_post_url);
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/rest/posts') && $r->hasHeader('Linkedin-Version', '202611') && $r->hasHeader('X-Restli-Protocol-Version', '2.0.0')
            && $r['author'] === 'urn:li:person:abc123' && $r['commentary'] === "Hello LinkedIn {hashtag|\\#|Growth}\nनमस्ते 🚀" && $r['lifecycleState'] === 'PUBLISHED' && ! isset($r['content']));
        $this->assertDatabaseHas('linkedin_publish_attempts', ['outcome' => 'published', 'http_status' => 201]);
    }

    public function test_image_multi_image_video_and_document_posts_upload_media_first(): void
    {
        [$user, $business, $base] = $this->tenant();
        $c = $this->connection($user, $business);
        $this->fakeLinkedIn();
        // Two images: a multi-image post.
        $post = $this->draft($base, $c);
        $this->post($base.'/posts/'.$post['id'].'/media', ['file' => UploadedFile::fake()->image('one.png', 400, 300), 'alt_text' => 'Our shop'], ['Accept' => 'application/json'])->assertCreated();
        $this->post($base.'/posts/'.$post['id'].'/media', ['file' => UploadedFile::fake()->image('two.jpg', 400, 300)], ['Accept' => 'application/json'])->assertCreated()->assertJsonPath('data.post.post_type', 'multi_image');
        $this->postJson($base.'/posts/'.$post['id'].'/publish', ['confirm' => true])->assertStatus(202);
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/rest/posts') && count($r['content']['multiImage']['images'] ?? []) === 2 && $r['content']['multiImage']['images'][0]['altText'] === 'Our shop');
        $this->assertSame('published', LinkedInPost::where('public_id', $post['id'])->value('status'));

        // A file whose stored bytes are empty is refused before anything is sent to LinkedIn.
        $empty = $this->draft($base, $c, ['commentary' => 'Broken video']);
        $this->post($base.'/posts/'.$empty['id'].'/media', ['file' => UploadedFile::fake()->create('broken.mp4', 100, 'video/mp4')], ['Accept' => 'application/json'])->assertCreated();
        $this->postJson($base.'/posts/'.$empty['id'].'/publish', ['confirm' => true])->assertStatus(202);
        $this->assertSame(['failed', 'LINKEDIN_MEDIA_MISSING'], array_values(LinkedInPost::where('public_id', $empty['id'])->first(['status', 'error_code'])->toArray()));
        Http::assertNotSent(fn ($r) => str_contains($r->url(), '/rest/videos'));

        // Video: multipart upload in the byte ranges LinkedIn gave, ETags in order, finalize.
        $mp4 = "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom".str_repeat("\x00", 102400 - 24);
        $video = $this->draft($base, $c, ['commentary' => 'Video post']);
        $this->post($base.'/posts/'.$video['id'].'/media', ['file' => UploadedFile::fake()->createWithContent('clip.mp4', $mp4)], ['Accept' => 'application/json'])->assertCreated()->assertJsonPath('data.post.post_type', 'video');
        $this->postJson($base.'/posts/'.$video['id'].'/publish', ['confirm' => true])->assertStatus(202);
        Http::assertSent(fn ($r) => str_contains($r->url(), 'initializeUpload') && str_contains($r->url(), 'videos') && $r['initializeUploadRequest']['fileSizeBytes'] === 102400);
        Http::assertSent(fn ($r) => $r->url() === 'https://www.linkedin.com/dms-uploads/v1/p1' && $r->method() === 'PUT' && strlen($r->body()) === 50000);
        Http::assertSent(fn ($r) => $r->url() === 'https://www.linkedin.com/dms-uploads/v1/p2' && $r->method() === 'PUT' && strlen($r->body()) === 52400);
        Http::assertSent(fn ($r) => str_contains($r->url(), 'finalizeUpload') && $r['finalizeUploadRequest']['uploadedPartIds'] === ['etag-'.md5('https://www.linkedin.com/dms-uploads/v1/p1'), 'etag-'.md5('https://www.linkedin.com/dms-uploads/v1/p2')]);
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/rest/posts') && ($r['content']['media']['id'] ?? null) === 'urn:li:video:V1');

        // Document (PDF).
        $doc = $this->draft($base, $c, ['commentary' => 'Our brochure']);
        $this->post($base.'/posts/'.$doc['id'].'/media', ['file' => UploadedFile::fake()->createWithContent('brochure.pdf', "%PDF-1.4\n".str_repeat('0', 4000)."\n%%EOF")], ['Accept' => 'application/json'])->assertCreated();
        $this->postJson($base.'/posts/'.$doc['id'].'/publish', ['confirm' => true])->assertStatus(202);
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/rest/posts') && ($r['content']['media']['id'] ?? null) === 'urn:li:document:D1' && $r['content']['media']['title'] === 'brochure.pdf');
        $this->assertSame(3, LinkedInPost::where('status', 'published')->count());
    }

    public function test_media_validation_rejects_wrong_types_mixes_and_spoofed_content(): void
    {
        [$user, $business, $base] = $this->tenant();
        $post = $this->draft($base, $this->connection($user, $business));
        $this->post($base.'/posts/'.$post['id'].'/media', ['file' => UploadedFile::fake()->create('run.exe', 10, 'application/x-msdownload')], ['Accept' => 'application/json'])->assertStatus(422);
        $this->post($base.'/posts/'.$post['id'].'/media', ['file' => UploadedFile::fake()->create('fake.png', 10, 'text/html')], ['Accept' => 'application/json'])->assertStatus(422);
        $this->post($base.'/posts/'.$post['id'].'/media', ['file' => UploadedFile::fake()->create('tiny.mp4', 10, 'video/mp4')], ['Accept' => 'application/json'])->assertStatus(422);
        $this->post($base.'/posts/'.$post['id'].'/media', ['file' => UploadedFile::fake()->image('a.png')], ['Accept' => 'application/json'])->assertCreated();
        $this->post($base.'/posts/'.$post['id'].'/media', ['file' => UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf')], ['Accept' => 'application/json'])->assertStatus(422);
        Http::assertNothingSent();
    }

    public function test_article_link_gets_campaign_tracking(): void
    {
        [$user, $business, $base] = $this->tenant();
        $post = $this->draft($base, $this->connection($user, $business), ['post_type' => 'article', 'article_url' => 'https://example.com/offer?ref=1', 'article_title' => 'Our offer']);
        $this->fakeLinkedIn();
        $this->postJson($base.'/posts/'.$post['id'].'/publish', ['confirm' => true])->assertStatus(202);
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/rest/posts') && str_starts_with($r['content']['article']['source'], 'https://example.com/offer?ref=1&utm_source=linkedin&utm_medium=social&utm_campaign=') && $r['content']['article']['title'] === 'Our offer');
        $this->postJson($base.'/posts', ['commentary' => 'x', 'post_type' => 'article', 'article_url' => 'http://127.0.0.1/admin'])->assertStatus(422);
    }

    public function test_timeout_after_sending_needs_verification_and_is_never_sent_twice(): void
    {
        [$user, $business, $base] = $this->tenant();
        $post = $this->draft($base, $this->connection($user, $business));
        $sends = 0;
        $this->fakeLinkedIn(['https://api.linkedin.com/rest/posts' => function () use (&$sends) { $sends++; throw new ConnectionException('timed out'); }]);
        $this->postJson($base.'/posts/'.$post['id'].'/publish', ['confirm' => true])->assertStatus(202);
        $fresh = LinkedInPost::firstOrFail();
        $this->assertSame('verification_required', $fresh->status);
        $this->assertNotNull($fresh->post_request_sent_at);
        // A duplicate job run must not create a second post.
        $fresh->update(['status' => 'queued']);
        (new PublishLinkedInPost($fresh->id))->handle(app(\App\Services\LinkedIn\LinkedInOAuthService::class), app(\App\Services\LinkedIn\LinkedInMediaUploader::class), app(LinkedInPublisher::class), app(\App\Services\LinkedIn\LinkedInEntitlements::class));
        $this->assertSame(1, $sends);
        $this->assertSame('verification_required', $fresh->fresh()->status);
        $this->postJson($base.'/posts/'.$post['id'].'/retry')->assertStatus(422);
        // A person checked LinkedIn and confirms it is there.
        $this->postJson($base.'/posts/'.$post['id'].'/verify', ['outcome' => 'published', 'url' => 'https://www.linkedin.com/feed/update/urn:li:share:123/'])->assertOk()->assertJsonPath('data.status', 'published');
        $this->assertSame('urn:li:share:123', $fresh->fresh()->linkedin_post_urn);
    }

    public function test_rate_limit_and_server_error_before_creation_are_retried_with_backoff(): void
    {
        [$user, $business, $base] = $this->tenant();
        $post = $this->draft($base, $this->connection($user, $business));
        $this->fakeLinkedIn(['https://api.linkedin.com/rest/posts' => Http::response(['message' => 'Too many requests'], 429, ['Retry-After' => '120'])]);
        $this->postJson($base.'/posts/'.$post['id'].'/publish', ['confirm' => true])->assertStatus(202);
        $fresh = LinkedInPost::firstOrFail();
        $this->assertSame('queued', $fresh->status);
        $this->assertNull($fresh->post_request_sent_at);
        $this->assertSame('LINKEDIN_RATE_LIMITED', $fresh->error_code);
        $this->assertDatabaseHas('linkedin_publish_attempts', ['outcome' => 'retry', 'http_status' => 429]);
    }

    public function test_bounded_retries_then_failure_and_manual_retry(): void
    {
        [$user, $business, $base] = $this->tenant();
        $post = $this->draft($base, $this->connection($user, $business));
        $this->fakeLinkedIn(['https://api.linkedin.com/rest/posts' => Http::response([], 429)]);
        $this->postJson($base.'/posts/'.$post['id'].'/publish', ['confirm' => true]);
        $id = LinkedInPost::firstOrFail()->id;
        $run = fn () => (new PublishLinkedInPost($id))->handle(app(\App\Services\LinkedIn\LinkedInOAuthService::class), app(\App\Services\LinkedIn\LinkedInMediaUploader::class), app(LinkedInPublisher::class), app(\App\Services\LinkedIn\LinkedInEntitlements::class));
        for ($i = 0; $i < PublishLinkedInPost::MAX_RETRIES + 1; $i++) {
            $run();
        }
        $this->assertSame('failed', LinkedInPost::find($id)->status);
        $this->assertSame(PublishLinkedInPost::MAX_RETRIES, DB::table('linkedin_publish_attempts')->where('outcome', 'retry')->count());
        $this->fakeLinkedIn();
        // The first queued run was released for a later retry, so its uniqueness lock is still held; a real
        // worker would run it again. Here the job was driven by hand, so let the lock go before the person retries.
        Cache::lock(\Illuminate\Bus\UniqueLock::getKey(new PublishLinkedInPost($id)))->forceRelease();
        $this->postJson($base.'/posts/'.$post['id'].'/retry')->assertStatus(202);
        $this->assertSame('published', LinkedInPost::find($id)->status);
    }

    public function test_revoked_token_marks_account_for_reconnection(): void
    {
        [$user, $business, $base] = $this->tenant();
        $c = $this->connection($user, $business);
        $post = $this->draft($base, $c);
        $this->fakeLinkedIn(['https://api.linkedin.com/rest/posts' => Http::response(['message' => 'Invalid token'], 401)]);
        $this->postJson($base.'/posts/'.$post['id'].'/publish', ['confirm' => true]);
        $this->assertSame('failed', LinkedInPost::firstOrFail()->status);
        $this->assertSame('LINKEDIN_TOKEN_INVALID', LinkedInPost::firstOrFail()->error_code);
        $this->assertSame('reconnect_required', $c->fresh()->status);
    }

    public function test_expired_token_without_refresh_requires_reconnect_and_sends_nothing(): void
    {
        [$user, $business, $base] = $this->tenant();
        $c = $this->connection($user, $business);
        $post = $this->draft($base, $c);
        $this->postJson($base.'/posts/'.$post['id'].'/approve')->assertOk();
        $c->update(['expires_at' => now()->subMinute()]);
        Http::fake();
        LinkedInPost::firstOrFail()->update(['status' => 'queued']);
        PublishLinkedInPost::dispatchSync(LinkedInPost::firstOrFail()->id);
        Http::assertNothingSent();
        $this->assertSame('reconnect_required', $c->fresh()->status);
        $this->assertSame('failed', LinkedInPost::firstOrFail()->status);
    }

    public function test_changed_content_after_approval_is_not_published(): void
    {
        [$user, $business, $base] = $this->tenant();
        $post = $this->draft($base, $this->connection($user, $business));
        $this->postJson($base.'/posts/'.$post['id'].'/schedule', ['scheduled_at' => now()->addHour()->toIso8601String()])->assertOk();
        DB::table('linkedin_posts')->update(['commentary' => 'Changed behind the approval', 'status' => 'queued']);
        Http::fake();
        PublishLinkedInPost::dispatchSync(LinkedInPost::firstOrFail()->id);
        Http::assertNothingSent();
        $this->assertSame('LINKEDIN_NOT_APPROVED', LinkedInPost::firstOrFail()->error_code);
    }

    // ---- scheduling ---------------------------------------------------------------------------

    public function test_schedule_window_timezone_and_single_reservation(): void
    {
        [$user, $business, $base] = $this->tenant();
        $post = $this->draft($base, $this->connection($user, $business));
        $this->postJson($base.'/posts/'.$post['id'].'/schedule', ['scheduled_at' => now()->subMinute()->toIso8601String()])->assertStatus(422);
        $this->postJson($base.'/posts/'.$post['id'].'/schedule', ['scheduled_at' => now()->addDays(31)->toIso8601String()])->assertStatus(422);
        $local = now('Asia/Kolkata')->addDay()->setTime(9, 30)->format('Y-m-d H:i');
        $this->postJson($base.'/posts/'.$post['id'].'/schedule', ['scheduled_at' => $local, 'timezone' => 'Asia/Kolkata'])->assertOk()->assertJsonPath('data.scheduled_local', $local);
        $this->assertSame(Carbon::parse($local, 'Asia/Kolkata')->utc()->format('Y-m-d H:i'), LinkedInPost::firstOrFail()->scheduled_at->utc()->format('Y-m-d H:i'));
        Queue::fake();
        $this->travelTo(Carbon::parse($local, 'Asia/Kolkata')->addMinute());
        app(LinkedInScheduler::class)->run();
        app(LinkedInScheduler::class)->run();
        Queue::assertPushed(PublishLinkedInPost::class, 1);
        $this->assertSame('queued', LinkedInPost::firstOrFail()->status);
    }

    public function test_paused_automation_holds_posts_and_late_posts_need_rescheduling(): void
    {
        [$user, $business, $base] = $this->tenant();
        $post = $this->draft($base, $this->connection($user, $business));
        $this->postJson($base.'/posts/'.$post['id'].'/schedule', ['scheduled_at' => now()->addHour()->toIso8601String()])->assertOk();
        $this->postJson($base.'/automation/pause')->assertOk();
        Queue::fake();
        $this->travel(2)->hours();
        app(LinkedInScheduler::class)->run();
        Queue::assertNothingPushed();
        $this->travel(2)->days();
        app(LinkedInScheduler::class)->run();
        $this->assertSame('LINKEDIN_MISSED_WINDOW', LinkedInPost::firstOrFail()->error_code);
    }

    public function test_cancel_and_reschedule(): void
    {
        [$user, $business, $base] = $this->tenant();
        $post = $this->draft($base, $this->connection($user, $business));
        $this->postJson($base.'/posts/'.$post['id'].'/schedule', ['scheduled_at' => now()->addHour()->toIso8601String()])->assertOk();
        $this->postJson($base.'/posts/'.$post['id'].'/schedule', ['scheduled_at' => now()->addHours(3)->toIso8601String()])->assertOk();
        $this->assertSame(1, LinkedInPost::count());
        $this->postJson($base.'/posts/'.$post['id'].'/cancel')->assertOk()->assertJsonPath('data.status', 'cancelled');
        $this->postJson($base.'/posts/'.$post['id'].'/cancel')->assertStatus(422);
    }

    public function test_recurring_schedule_publishes_queue_in_order_and_skips_empty_slots(): void
    {
        [$user, $business, $base] = $this->tenant();
        $c = $this->connection($user, $business);
        $schedule = $this->postJson($base.'/schedules', ['name' => 'Weekday mornings', 'destination_id' => $this->destination($c)->public_id, 'frequency' => 'weekly', 'weekdays' => [1, 3, 5], 'time_of_day' => '10:00', 'timezone' => 'Asia/Kolkata'])
            ->assertCreated()->json('data');
        $next = Carbon::parse($schedule['next_run_at'])->setTimezone('Asia/Kolkata');
        $this->assertContains($next->dayOfWeekIso, [1, 3, 5]);
        $this->assertSame('10:00', $next->format('H:i'));
        $first = $this->draft($base, $c, ['commentary' => 'First in queue']);
        $second = $this->draft($base, $c, ['commentary' => 'Second in queue']);
        $this->postJson($base.'/posts/'.$first['id'].'/queue', ['schedule_id' => $schedule['id']])->assertOk()->assertJsonPath('data.status', 'in_queue');
        $this->travel(1)->seconds();
        $this->postJson($base.'/posts/'.$second['id'].'/queue', ['schedule_id' => $schedule['id']])->assertOk();
        Queue::fake();
        $this->travelTo($next->copy()->addMinute());
        app(LinkedInScheduler::class)->run();
        Queue::assertPushed(PublishLinkedInPost::class, 1);
        $this->assertSame('queued', LinkedInPost::where('public_id', $first['id'])->value('status'));
        $this->assertSame('in_queue', LinkedInPost::where('public_id', $second['id'])->value('status'));
        $this->assertTrue(LinkedInSchedule::firstOrFail()->next_run_at->gt(now()));

        $monthly = new LinkedInSchedule(['frequency' => 'monthly', 'day_of_month' => 31, 'time_of_day' => '18:00', 'timezone' => 'Asia/Kolkata']);
        $this->assertSame('2027-02-28 18:00', LinkedInScheduler::nextRun($monthly, Carbon::parse('2027-02-01 00:00', 'Asia/Kolkata'))->setTimezone('Asia/Kolkata')->format('Y-m-d H:i'));
        $daily = new LinkedInSchedule(['frequency' => 'daily', 'time_of_day' => '09:00', 'timezone' => 'Asia/Kolkata']);
        $next = LinkedInScheduler::nextRun($daily, Carbon::parse('2027-01-01 09:00', 'Asia/Kolkata'));
        $this->assertSame('2027-01-02 03:30', $next->copy()->utc()->format('Y-m-d H:i'));
        $this->assertSame(config('app.timezone'), $next->getTimezone()->getName(), 'returned in the app time zone, ready to save');
    }

    public function test_disconnect_cancels_scheduled_posts_and_blocks_future_publishing(): void
    {
        [$user, $business, $base] = $this->tenant();
        $c = $this->connection($user, $business);
        $post = $this->draft($base, $c);
        $this->postJson($base.'/posts/'.$post['id'].'/schedule', ['scheduled_at' => now()->addHour()->toIso8601String()])->assertOk();
        $this->postJson($base.'/accounts/'.$c->public_id.'/disconnect')->assertOk()->assertJsonPath('data.cancelled_posts', 1);
        $this->assertSame('cancelled', LinkedInPost::firstOrFail()->status);
        $this->assertSame('', $c->fresh()->access_token);
        $other = $this->draft($base, $c);
        $this->postJson($base.'/posts/'.$other['id'].'/publish', ['confirm' => true])->assertStatus(422);
        Http::assertNothingSent();
    }

    // ---- access control -----------------------------------------------------------------------

    public function test_other_business_cannot_read_or_change_posts(): void
    {
        [$user, $business, $base] = $this->tenant();
        $post = $this->draft($base, $this->connection($user, $business));
        [, , $otherBase] = $this->tenant();
        $this->getJson($otherBase.'/posts/'.$post['id'])->assertNotFound();
        $this->postJson($otherBase.'/posts/'.$post['id'].'/publish', ['confirm' => true])->assertNotFound();
        $this->getJson($base.'/posts')->assertForbidden();
        $this->assertSame('draft', LinkedInPost::firstOrFail()->status);
    }

    public function test_roles_and_personal_profile_ownership_are_enforced(): void
    {
        [$owner, $business, $base] = $this->tenant();
        $c = $this->connection($owner, $business);
        $post = $this->draft($base, $c);
        Sanctum::actingAs($this->member($business, 'viewer'));
        $this->getJson($base.'/posts')->assertOk();
        $this->postJson($base.'/posts', ['commentary' => 'nope'])->assertForbidden();
        $this->postJson($base.'/connect')->assertForbidden();
        Sanctum::actingAs($this->member($business, 'marketing_employee'));
        $this->postJson($base.'/posts', ['commentary' => 'Marketing draft'])->assertCreated();
        // A colleague's personal profile cannot be used by someone else.
        $this->postJson($base.'/posts/'.$post['id'].'/approve')->assertStatus(422)->assertJsonValidationErrors('destination_id', 'error.fields');
        $this->postJson($base.'/accounts/'.$c->public_id.'/disconnect')->assertForbidden();
        Sanctum::actingAs($this->member($business, 'sales_employee'));
        $this->getJson($base)->assertForbidden();
    }

    public function test_plan_rules_limit_publishing_and_accounts(): void
    {
        [$user, $business, $base] = $this->tenant();
        $c = $this->connection($user, $business);
        $planId = DB::table('plans')->value('id') ?? DB::table('plans')->insertGetId(['code' => 'test', 'name' => 'Test', 'price_minor' => 0, 'currency' => 'INR', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('subscriptions')->insert(['public_id' => (string) Str::ulid(), 'business_id' => $business->id, 'plan_id' => $planId, 'status' => 'active', 'starts_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        DB::table('plan_features')->insert(['plan_id' => $planId, 'feature_id' => DB::table('features')->where('code', 'linkedin_publishing')->value('id'), 'is_enabled' => '0', 'limit_value' => null]);
        $post = $this->draft($base, $c);
        $this->postJson($base.'/posts/'.$post['id'].'/publish', ['confirm' => true])->assertStatus(422)->assertJsonValidationErrors('plan', 'error.fields');
        DB::table('plan_features')->where('plan_id', $planId)->update(['is_enabled' => '1', 'limit_value' => 0]);
        $this->postJson($base.'/posts/'.$post['id'].'/publish', ['confirm' => true])->assertStatus(422);
        DB::table('plan_features')->insert(['plan_id' => $planId, 'feature_id' => DB::table('features')->where('code', 'linkedin_accounts')->value('id'), 'is_enabled' => '1', 'limit_value' => 1]);
        $this->postJson($base.'/connect')->assertStatus(422)->assertJsonValidationErrors('plan', 'error.fields');
        Http::assertNothingSent();
    }

    // ---- AI, analytics, calendar --------------------------------------------------------------

    public function test_ai_plan_creates_editable_unapproved_drafts(): void
    {
        [$user, $business, $base] = $this->tenant();
        $this->connection($user, $business);
        $driver = new class implements AiProvider
        {
            public ?ChatRequest $last = null;

            public function chat(ChatRequest $request): ChatResult
            {
                $this->last = $request;

                return new ChatResult(json_encode(['posts' => collect(range(1, 7))->map(fn ($d) => ['title' => "Day $d", 'hook' => "Hook $d", 'body' => 'Body', 'cta' => 'Visit us', 'hashtags' => ['SmallBusiness', '#India'], 'day' => $d])->all()]), 100, 200, 50);
            }
        };
        $this->mock(AiProviderManager::class, function ($mock) use ($driver) {
            $mock->shouldReceive('configured')->andReturn(true);
            $mock->shouldReceive('driver')->andReturn($driver);
        });
        $result = $this->postJson($base.'/ai/generate', ['mode' => 'plan', 'days' => 7, 'tone' => 'founder', 'language' => 'Hinglish', 'topic' => 'Diwali offers'])->assertOk()->json('data');
        $this->assertCount(7, $result['drafts']);
        $this->assertSame(7, LinkedInPost::where('source', 'ai')->where('status', 'draft')->whereNull('approved_at')->count());
        $this->assertStringContainsString("#SmallBusiness #India", $result['drafts'][0]['commentary']);
        $this->assertStringContainsString('Never invent customers, testimonials', $driver->last->systemPrompt);
        $this->assertStringContainsString('Hinglish', $driver->last->systemPrompt);
        $this->assertDatabaseHas('ai_generations', ['generation_type' => 'linkedin_post', 'status' => 'completed']);
        Http::assertNothingSent();
    }

    public function test_analytics_never_shows_unavailable_linkedin_numbers_as_zero(): void
    {
        [$user, $business, $base] = $this->tenant();
        $post = $this->draft($base, $this->connection($user, $business));
        $this->fakeLinkedIn();
        $this->postJson($base.'/posts/'.$post['id'].'/publish', ['confirm' => true]);
        $summary = $this->getJson($base.'/analytics?period=7d')->assertOk();
        $summary->assertJsonPath('data.local.published', 1)->assertJsonPath('data.local.success_rate', 100)->assertJsonPath('data.linkedin.totals', null)->assertJsonPath('data.linkedin.availability.available', false);
        $trend = $summary->json('data.local_trend');
        $this->assertCount(7, $trend, 'every day of the period is listed');
        $this->assertSame(1, array_sum($trend));
        $this->getJson($base.'/analytics?period=custom&from=2025-01-01&to=2026-12-01')->assertStatus(422);
        $this->postJson($base.'/analytics/sync')->assertStatus(422);
        $csv = $this->get($base.'/analytics/export?period=30d')->assertOk();
        $this->assertStringContainsString('LinkedIn impressions', $csv->getContent());

        config(['linkedin.analytics_enabled' => true]);
        LinkedInConnection::firstOrFail()->update(['scopes' => ['openid', 'profile', 'w_member_social', 'r_member_postAnalytics']]);
        $this->fakeLinkedIn(['https://api.linkedin.com/rest/memberCreatorPostAnalytics*' => fn ($r) => Http::response(['elements' => [['count' => str_contains($r->url(), 'IMPRESSION') ? 250 : 5, 'metricType' => 'X']]])]);
        app(\App\Services\LinkedIn\LinkedInAnalyticsService::class)->sync($business->id);
        Http::assertSent(fn ($r) => str_contains($r->url(), 'q=entity&entity=(share:urn%3Ali%3Ashare%3A7000000000000000001)&queryType=IMPRESSION'));
        $this->getJson($base.'/analytics?period=7d')->assertJsonPath('data.linkedin.totals.impressions', 250)->assertJsonPath('data.linkedin.totals.clicks', null);
    }

    public function test_calendar_lists_posts_on_local_dates(): void
    {
        [$user, $business, $base] = $this->tenant();
        $post = $this->draft($base, $this->connection($user, $business));
        $at = now('Asia/Kolkata')->addDays(2)->setTime(23, 45);
        $this->postJson($base.'/posts/'.$post['id'].'/schedule', ['scheduled_at' => $at->format('Y-m-d H:i'), 'timezone' => 'Asia/Kolkata'])->assertOk();
        $this->getJson($base.'/calendar?from='.now('Asia/Kolkata')->toDateString().'&to='.now('Asia/Kolkata')->addDays(7)->toDateString())
            ->assertOk()->assertJsonPath('data.posts.0.calendar_date', $at->toDateString())->assertJsonPath('data.posts.0.calendar_time', '23:45');
    }

    public function test_duplicate_and_delete_draft(): void
    {
        [$user, $business, $base] = $this->tenant();
        $post = $this->draft($base, $this->connection($user, $business));
        $this->post($base.'/posts/'.$post['id'].'/media', ['file' => UploadedFile::fake()->image('a.png')], ['Accept' => 'application/json'])->assertCreated();
        $copy = $this->postJson($base.'/posts/'.$post['id'].'/duplicate')->assertCreated()->json('data');
        $this->assertCount(1, $copy['media']);
        $this->deleteJson($base.'/posts/'.$post['id'])->assertOk();
        $this->assertSame(1, LinkedInPost::count());
        $this->assertCount(1, Storage::disk('local')->allFiles('linkedin'));
    }

    public function test_commentary_escaping_keeps_text_and_makes_hashtags(): void
    {
        $this->assertSame('Price \\(50% off\\) \\@team \\[link\\] {hashtag|\\#|Sale} \\_x\\_ a\\#b', LinkedInPublisher::commentary('Price (50% off) @team [link] #Sale _x_ a#b'));
        $this->assertSame("हिंदी पोस्ट\n{hashtag|\\#|भारत}", LinkedInPublisher::commentary("हिंदी पोस्ट\r\n#भारत"));
    }

    public function test_scheduler_heartbeat_is_recorded(): void
    {
        app(LinkedInScheduler::class)->run();
        $this->assertNotNull(Cache::get(LinkedInScheduler::HEARTBEAT_KEY));
    }
}
