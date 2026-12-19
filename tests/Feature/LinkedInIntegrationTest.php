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
use App\Services\Platform\SchedulerHeartbeat;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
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
        $this->postJson($base.'/posts/'.$post['id'].'/publish', ['confirm' => true])->assertOk()->assertJsonPath('data.status', 'published')->assertJsonPath('message', 'Published on LinkedIn.');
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
        $this->postJson($base.'/posts/'.$post['id'].'/publish', ['confirm' => true])->assertOk();
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/rest/posts') && count($r['content']['multiImage']['images'] ?? []) === 2 && $r['content']['multiImage']['images'][0]['altText'] === 'Our shop');
        $this->assertSame('published', LinkedInPost::where('public_id', $post['id'])->value('status'));

        // A file whose stored bytes are empty is refused before anything is sent to LinkedIn.
        $empty = $this->draft($base, $c, ['commentary' => 'Broken video']);
        $this->post($base.'/posts/'.$empty['id'].'/media', ['file' => UploadedFile::fake()->create('broken.mp4', 100, 'video/mp4')], ['Accept' => 'application/json'])->assertCreated();
        $this->postJson($base.'/posts/'.$empty['id'].'/publish', ['confirm' => true])->assertOk();
        $this->assertSame(['failed', 'LINKEDIN_MEDIA_MISSING'], array_values(LinkedInPost::where('public_id', $empty['id'])->first(['status', 'error_code'])->toArray()));
        Http::assertNotSent(fn ($r) => str_contains($r->url(), '/rest/videos'));

        // Video: multipart upload in the byte ranges LinkedIn gave, ETags in order, finalize.
        $mp4 = "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom".str_repeat("\x00", 102400 - 24);
        $video = $this->draft($base, $c, ['commentary' => 'Video post']);
        $this->post($base.'/posts/'.$video['id'].'/media', ['file' => UploadedFile::fake()->createWithContent('clip.mp4', $mp4)], ['Accept' => 'application/json'])->assertCreated()->assertJsonPath('data.post.post_type', 'video');
        $this->postJson($base.'/posts/'.$video['id'].'/publish', ['confirm' => true])->assertOk();
        Http::assertSent(fn ($r) => str_contains($r->url(), 'initializeUpload') && str_contains($r->url(), 'videos') && $r['initializeUploadRequest']['fileSizeBytes'] === 102400);
        Http::assertSent(fn ($r) => $r->url() === 'https://www.linkedin.com/dms-uploads/v1/p1' && $r->method() === 'PUT' && strlen($r->body()) === 50000);
        Http::assertSent(fn ($r) => $r->url() === 'https://www.linkedin.com/dms-uploads/v1/p2' && $r->method() === 'PUT' && strlen($r->body()) === 52400);
        Http::assertSent(fn ($r) => str_contains($r->url(), 'finalizeUpload') && $r['finalizeUploadRequest']['uploadedPartIds'] === ['etag-'.md5('https://www.linkedin.com/dms-uploads/v1/p1'), 'etag-'.md5('https://www.linkedin.com/dms-uploads/v1/p2')]);
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/rest/posts') && ($r['content']['media']['id'] ?? null) === 'urn:li:video:V1');

        // Document (PDF).
        $doc = $this->draft($base, $c, ['commentary' => 'Our brochure']);
        $this->post($base.'/posts/'.$doc['id'].'/media', ['file' => UploadedFile::fake()->createWithContent('brochure.pdf', "%PDF-1.4\n".str_repeat('0', 4000)."\n%%EOF")], ['Accept' => 'application/json'])->assertCreated();
        $this->postJson($base.'/posts/'.$doc['id'].'/publish', ['confirm' => true])->assertOk();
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
        $this->postJson($base.'/posts/'.$post['id'].'/publish', ['confirm' => true])->assertOk();
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/rest/posts') && str_starts_with($r['content']['article']['source'], 'https://example.com/offer?ref=1&utm_source=linkedin&utm_medium=social&utm_campaign=') && $r['content']['article']['title'] === 'Our offer');
        $this->postJson($base.'/posts', ['commentary' => 'x', 'post_type' => 'article', 'article_url' => 'http://127.0.0.1/admin'])->assertStatus(422);
    }

    public function test_timeout_after_sending_needs_verification_and_is_never_sent_twice(): void
    {
        [$user, $business, $base] = $this->tenant();
        $post = $this->draft($base, $this->connection($user, $business));
        $sends = 0;
        $this->fakeLinkedIn(['https://api.linkedin.com/rest/posts' => function () use (&$sends) { $sends++; throw new ConnectionException('timed out'); }]);
        $this->postJson($base.'/posts/'.$post['id'].'/publish', ['confirm' => true])->assertOk()->assertJsonPath('data.status', 'verification_required');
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
        $this->postJson($base.'/posts/'.$post['id'].'/retry')->assertOk()->assertJsonPath('data.status', 'published');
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
        // A colleague without a LinkedIn connection would add a second account.
        Sanctum::actingAs($this->member($business, 'business_admin'));
        $this->postJson($base.'/connect')->assertStatus(422)->assertJsonValidationErrors('plan', 'error.fields');
        Http::assertNothingSent();
    }

    public function test_a_full_plan_lets_a_person_reconnect_their_own_account_but_not_add_another(): void
    {
        [$user, $business, $base] = $this->tenant();
        $c = $this->connection($user, $business, ['status' => 'reconnect_required', 'expires_at' => now()->subDay(),
            'last_error' => 'The LinkedIn sign-in expired after 60 days. Reconnect the account to keep publishing.']);
        $planId = DB::table('plans')->value('id') ?? DB::table('plans')->insertGetId(['code' => 'test', 'name' => 'Test', 'price_minor' => 0, 'currency' => 'INR', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('subscriptions')->insert(['public_id' => (string) Str::ulid(), 'business_id' => $business->id, 'plan_id' => $planId, 'status' => 'active', 'starts_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        DB::table('plan_features')->insert(['plan_id' => $planId, 'feature_id' => DB::table('features')->where('code', 'linkedin_accounts')->value('id'), 'is_enabled' => '1', 'limit_value' => 1]);
        $this->getJson($base)->assertJsonPath('data.usage.accounts', 1)->assertJsonPath('data.plan.accounts', 1);

        // The person whose sign-in expired can start LinkedIn sign-in again although the plan is full...
        $state = function () use ($base) {
            parse_str(parse_url($this->postJson($base.'/connect', ['client' => 'mobile'])->assertOk()->json('data.url'), PHP_URL_QUERY), $q);

            return $q['state'];
        };
        $signIn = fn (string $sub) => $this->fakeLinkedIn([
            'https://www.linkedin.com/oauth/v2/accessToken' => Http::response(['access_token' => 'fresh-linkedin-access', 'expires_in' => 5184000, 'scope' => 'openid,profile,w_member_social']),
            'https://api.linkedin.com/v2/userinfo' => Http::response(['sub' => $sub, 'name' => 'Asha Member']),
        ]);

        // ...but signing in as a different LinkedIn member would be a second account: refused, nothing stored.
        $other = $state();
        $signIn('someone-else');
        $this->get('/api/v1/linkedin/callback?state='.$other.'&code=other')->assertStatus(422)->assertSee('Your plan allows 1 connected LinkedIn account(s)');
        $this->assertSame(1, LinkedInConnection::where('business_id', $business->id)->count());
        $this->assertSame('reconnect_required', $c->fresh()->status);

        // Signing in as the same member renews the existing connection.
        $same = $state();
        $signIn('abc123');
        $this->get('/api/v1/linkedin/callback?state='.$same.'&code=again')->assertOk()->assertSee('LinkedIn connected');
        $this->assertSame('connected', $c->fresh()->status);
        $this->assertSame('fresh-linkedin-access', $c->fresh()->access_token);
        $this->assertSame(1, LinkedInConnection::where('business_id', $business->id)->count());
        $this->getJson($base)->assertJsonPath('data.connections.0.token_state', 'valid');

        // A colleague with no LinkedIn connection still cannot add one.
        Sanctum::actingAs($this->member($business, 'business_admin'));
        $this->postJson($base.'/connect')->assertStatus(422)->assertJsonValidationErrors('plan', 'error.fields');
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

    public function test_scheduler_status_tells_a_missing_cron_from_a_stopped_or_failing_linkedin_step(): void
    {
        [, , $base] = $this->tenant();

        // Nothing has run: no cron starts "php artisan schedule:run".
        $this->getJson($base)->assertOk()->assertJsonPath('data.scheduler.state', 'not_running')->assertJsonPath('data.scheduler.healthy', false)
            ->assertJsonPath('data.scheduler.platform_last_run_at', null);
        $this->artisan('linkedin:check')->expectsOutputToContain('FAIL Laravel scheduler (cron) ran in the last 5 minutes')
            ->expectsOutputToContain('artisan schedule:run >> /dev/null 2>&1')->run();

        // The cron runs, but not the LinkedIn step (for example an older copy of Dhanode in the cron's folder).
        SchedulerHeartbeat::beat();
        $this->getJson($base)->assertJsonPath('data.scheduler.state', 'linkedin_stopped')->assertJsonPath('data.scheduler.healthy', false);

        // The LinkedIn step runs: "running" everywhere, and no cron hint.
        $this->artisan('linkedin:dispatch')->assertSuccessful();
        $this->getJson($base)->assertJsonPath('data.scheduler.state', 'running')->assertJsonPath('data.scheduler.healthy', true);
        $this->artisan('linkedin:check')->expectsOutputToContain('OK   LinkedIn step of the scheduler ran in the last 5 minutes')
            ->doesntExpectOutputToContain('schedule:run >>')->run();

        // A failing step is kept for linkedin:check (the scheduler sends command output nowhere), never shown to the business.
        $this->mock(LinkedInScheduler::class, fn ($m) => $m->shouldReceive('run')->andThrow(new \RuntimeException('Table linkedin_settings is missing')));
        try {
            $this->artisan('linkedin:dispatch')->run();
            $this->fail('The error must still reach the scheduler.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Table linkedin_settings is missing', $e->getMessage());
        }
        $failing = $this->getJson($base)->assertJsonPath('data.scheduler.state', 'failing');
        $this->assertNotNull($failing->json('data.scheduler.error_at'));
        $this->assertStringNotContainsString('linkedin_settings is missing', $failing->getContent());
        $this->artisan('linkedin:check')->expectsOutputToContain('FAIL LinkedIn step did not fail last time')
            ->expectsOutputToContain('RuntimeException: Table linkedin_settings is missing')->run();

        // The next run that works clears the error.
        $this->forgetMock(LinkedInScheduler::class);
        $this->artisan('linkedin:dispatch')->assertSuccessful();
        $this->assertNull(Cache::get(LinkedInScheduler::ERROR_KEY));
        $this->getJson($base)->assertJsonPath('data.scheduler.state', 'running');

        // Both heartbeats go stale when the cron stops.
        $this->travel(6)->minutes();
        $stale = $this->getJson($base)->assertJsonPath('data.scheduler.state', 'not_running');
        $this->assertNotNull($stale->json('data.scheduler.platform_last_run_at'));
    }

    // ---- Publish Now: every post type, real LinkedIn answers, no queue worker needed --------------

    /** Uploads a file to a draft the way the composer does and returns the post data from the answer. */
    private function attach(string $base, string $postId, UploadedFile $file, array $extra = []): array
    {
        return $this->post($base.'/posts/'.$postId.'/media', ['file' => $file] + $extra, ['Accept' => 'application/json'])->assertCreated()->json('data.post');
    }

    private function runQueuedJob(int $postId): void
    {
        app()->call([new PublishLinkedInPost($postId), 'handle']);
    }

    private function postsSent(): int
    {
        return Http::recorded(fn ($r) => $r->url() === 'https://api.linkedin.com/rest/posts')->count();
    }

    public function test_publish_now_publishes_text_link_photo_photos_and_document_without_a_queue_worker(): void
    {
        Queue::fake(); // nothing below may depend on a background worker
        [$user, $business, $base] = $this->tenant();
        $c = $this->connection($user, $business);
        $this->fakeLinkedIn();
        $publish = fn (array $post) => $this->postJson($base.'/posts/'.$post['id'].'/publish', ['confirm' => true])
            ->assertOk()->assertJsonPath('data.status', 'published')->assertJsonPath('message', 'Published on LinkedIn.')
            ->assertJsonPath('data.linkedin_post_url', 'https://www.linkedin.com/feed/update/urn:li:share:7000000000000000001/');

        // Text with line breaks, emoji, Hindi and a hashtag.
        $publish($this->draft($base, $c));
        Http::assertSent(fn ($r) => $r->url() === 'https://api.linkedin.com/rest/posts' && ! isset($r['content']) && str_contains($r['commentary'], '{hashtag|\\#|Growth}'));

        // Link with a thumbnail image chosen in Dhanode (LinkedIn does not read the page for API posts).
        $link = $this->draft($base, $c, ['post_type' => 'article', 'article_url' => 'https://example.com/launch', 'article_title' => 'Launch day', 'article_description' => 'What is new']);
        $this->assertSame('article', $this->attach($base, $link['id'], UploadedFile::fake()->image('cover.jpg', 1200, 627))['post_type']);
        $publish($link);
        Http::assertSent(fn ($r) => $r->url() === 'https://api.linkedin.com/rest/posts' && ($r['content']['article']['thumbnail'] ?? null) === 'urn:li:image:C1'
            && $r['content']['article']['title'] === 'Launch day' && $r['content']['article']['description'] === 'What is new');

        // One photo, chosen as "Photo" before the file was added.
        $photo = $this->draft($base, $c, ['post_type' => 'image']);
        $this->assertSame('image', $this->getJson($base.'/posts/'.$photo['id'])->json('data.post_type'));
        $this->attach($base, $photo['id'], UploadedFile::fake()->image('shop.png', 800, 600), ['alt_text' => 'Our shop front']);
        $publish($photo);
        Http::assertSent(fn ($r) => $r->url() === 'https://api.linkedin.com/rest/posts' && ($r['content']['media']['id'] ?? null) === 'urn:li:image:C1' && $r['content']['media']['altText'] === 'Our shop front');

        // Three photos, chosen as "Several photos".
        $gallery = $this->draft($base, $c, ['post_type' => 'multi_image', 'commentary' => 'Gallery']);
        foreach (['a.jpg', 'b.jpg', 'c.png'] as $name) {
            $data = $this->attach($base, $gallery['id'], UploadedFile::fake()->image($name, 600, 600));
        }
        $this->assertSame('multi_image', $data['post_type']);
        $this->assertCount(3, $data['media']);
        $publish($gallery);
        Http::assertSent(fn ($r) => $r->url() === 'https://api.linkedin.com/rest/posts' && count($r['content']['multiImage']['images'] ?? []) === 3);

        // A Word document.
        $doc = $this->draft($base, $c, ['post_type' => 'document', 'commentary' => 'Our price list']);
        $this->attach($base, $doc['id'], UploadedFile::fake()->createWithContent('prices.docx', "PK\x03\x04".str_repeat('0', 5000)));
        $publish($doc);
        Http::assertSent(fn ($r) => $r->url() === 'https://api.linkedin.com/rest/posts' && ($r['content']['media']['id'] ?? null) === 'urn:li:document:D1' && $r['content']['media']['title'] === 'prices.docx');

        // Photos and documents go to LinkedIn's upload URL with the token, as LinkedIn documents.
        Http::assertSent(fn ($r) => $r->url() === 'https://www.linkedin.com/dms-uploads/img1' && $r->method() === 'PUT' && $r->hasHeader('Authorization', 'Bearer secret-linkedin-access'));
        Http::assertSent(fn ($r) => $r->url() === 'https://www.linkedin.com/dms-uploads/doc1' && $r->method() === 'PUT' && $r->hasHeader('Authorization', 'Bearer secret-linkedin-access'));
        $this->assertSame(5, LinkedInPost::where('status', 'published')->count());
        $this->assertSame(5, $this->postsSent());
        Queue::assertNotPushed(PublishLinkedInPost::class);
    }

    public function test_video_publishes_in_the_background_on_the_linkedin_queue_after_processing(): void
    {
        Queue::fake();
        [$user, $business, $base] = $this->tenant();
        $c = $this->connection($user, $business);
        $video = $this->draft($base, $c, ['post_type' => 'video', 'commentary' => 'Video post']);
        $mp4 = "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom".str_repeat("\x00", 102400 - 24);
        $this->assertSame('video', $this->attach($base, $video['id'], UploadedFile::fake()->createWithContent('clip.mp4', $mp4))['post_type']);
        $checks = 0;
        $this->fakeLinkedIn(['https://api.linkedin.com/rest/videos/*' => function () use (&$checks) {
            return Http::response(['status' => ++$checks === 1 ? 'PROCESSING' : 'AVAILABLE']);
        }]);

        // The request answers at once: a video is never uploaded inside the web request.
        $this->postJson($base.'/posts/'.$video['id'].'/publish', ['confirm' => true])->assertStatus(202)->assertJsonPath('data.status', 'queued');
        Http::assertNothingSent();
        Queue::assertPushedOn(PublishLinkedInPost::QUEUE, PublishLinkedInPost::class);
        $id = LinkedInPost::where('public_id', $video['id'])->value('id');

        // First run: uploads in LinkedIn's byte ranges, LinkedIn is still processing, the post waits without failing.
        $this->runQueuedJob($id);
        $post = LinkedInPost::find($id);
        $this->assertSame('queued', $post->status);
        $this->assertStringContainsString('LinkedIn is processing the video', $post->last_error);
        $this->assertNull($post->post_request_sent_at);
        $this->assertSame(0, $this->postsSent());
        // The signed part URLs get no Authorization header (LinkedIn's documented sample sends none).
        Http::assertSent(fn ($r) => $r->url() === 'https://www.linkedin.com/dms-uploads/v1/p1' && $r->method() === 'PUT' && ! $r->hasHeader('Authorization'));
        Http::assertSent(fn ($r) => str_contains($r->url(), 'finalizeUpload') && count($r['finalizeUploadRequest']['uploadedPartIds']) === 2);

        // Second run: the video is ready; it is not uploaded again and the post is created once.
        $this->runQueuedJob($id);
        $this->assertSame('published', LinkedInPost::find($id)->status);
        $this->assertSame(1, Http::recorded(fn ($r) => str_contains($r->url(), 'videos?action=initializeUpload'))->count());
        $this->assertSame(1, $this->postsSent());
        Http::assertSent(fn ($r) => $r->url() === 'https://api.linkedin.com/rest/posts' && ($r['content']['media']['id'] ?? null) === 'urn:li:video:V1');
        $this->assertDatabaseHas('linkedin_publish_attempts', ['post_id' => $id, 'outcome' => 'waiting_media']);
    }

    public function test_document_status_hidden_from_member_tokens_publishes_after_the_processing_window(): void
    {
        // LinkedIn may refuse GET on media for apps with only w_member_social. Dhanode then waits a short window.
        Queue::fake();
        [$user, $business, $base] = $this->tenant();
        $c = $this->connection($user, $business);
        $doc = $this->draft($base, $c, ['post_type' => 'document', 'commentary' => 'Brochure']);
        $this->attach($base, $doc['id'], UploadedFile::fake()->createWithContent('brochure.pdf', "%PDF-1.4\n".str_repeat('0', 4000)."\n%%EOF"));
        $this->fakeLinkedIn(['https://api.linkedin.com/rest/documents/*' => Http::response(['status' => 403, 'message' => 'Not enough permissions to access: documents.GET'], 403)]);

        $this->postJson($base.'/posts/'.$doc['id'].'/publish', ['confirm' => true])->assertStatus(202)
            ->assertJsonPath('data.status', 'queued')->assertJsonPath('message', 'LinkedIn is processing the document. Dhanode publishes the post automatically when it is ready.');
        Queue::assertPushedOn(PublishLinkedInPost::QUEUE, PublishLinkedInPost::class, fn ($job) => $job->delay !== null);
        $this->assertSame(0, $this->postsSent());

        $this->travel(3)->minutes();
        $this->runQueuedJob(LinkedInPost::where('public_id', $doc['id'])->value('id'));
        $this->assertSame('published', LinkedInPost::where('public_id', $doc['id'])->value('status'));
        $this->assertSame(1, Http::recorded(fn ($r) => str_contains($r->url(), 'documents?action=initializeUpload'))->count());
        $this->assertSame(1, $this->postsSent());
    }

    public function test_linkedin_refusal_shows_linkedins_own_message_and_logs_it_without_tokens(): void
    {
        Log::spy();
        [$user, $business, $base] = $this->tenant();
        $post = $this->draft($base, $this->connection($user, $business));
        $this->fakeLinkedIn(['https://api.linkedin.com/rest/posts' => Http::response(['status' => 403, 'serviceErrorCode' => 100, 'code' => 'ACCESS_DENIED',
            'message' => 'Not enough permissions to access: partnerApiPostsExternal.CREATE.20261101'], 403, ['x-li-uuid' => 'req-123'])]);

        $response = $this->postJson($base.'/posts/'.$post['id'].'/publish', ['confirm' => true])->assertOk()->assertJsonPath('data.status', 'failed');
        $this->assertStringContainsString('LinkedIn said: "Not enough permissions to access: partnerApiPostsExternal.CREATE.20261101" (HTTP 403)', $response->json('message'));
        $fresh = LinkedInPost::firstOrFail();
        $this->assertSame('LINKEDIN_PERMISSION_DENIED', $fresh->error_code);
        $this->assertNull($fresh->linkedin_post_urn);
        $this->assertNull($fresh->published_at);
        $this->assertSame(1, $this->postsSent()); // refused, so it is not tried again
        $this->assertDatabaseHas('linkedin_publish_attempts', ['outcome' => 'failed', 'http_status' => 403]);
        $this->assertStringContainsString('partnerApiPostsExternal', (string) DB::table('linkedin_publish_attempts')->where('outcome', 'failed')->value('message'));
        Log::shouldHaveReceived('warning')->withArgs(fn ($message, $context = []) => $message === 'LinkedIn API error' && $context['status'] === 403
            && $context['code'] === 'ACCESS_DENIED' && $context['request_id'] === 'req-123' && ! str_contains(json_encode($context), 'secret-linkedin-access'));
    }

    public function test_linkedin_error_text_is_cleaned_of_secrets_and_duplicates_are_not_retried(): void
    {
        [$user, $business, $base] = $this->tenant();
        $c = $this->connection($user, $business);
        $leaky = $this->draft($base, $c);
        $this->fakeLinkedIn(['https://api.linkedin.com/rest/posts' => Http::response(['message' => "Bad request\nBearer AQXsecretvalue access_token=abc123 ".str_repeat('Z', 48)], 400)]);
        $this->postJson($base.'/posts/'.$leaky['id'].'/publish', ['confirm' => true])->assertOk()->assertJsonPath('data.status', 'failed');
        $error = LinkedInPost::where('public_id', $leaky['id'])->value('last_error');
        $this->assertStringContainsString('Bearer [hidden]', $error);
        $this->assertStringContainsString('access_token=[hidden]', $error);
        foreach (['AQXsecretvalue', 'abc123', str_repeat('Z', 48), "\n"] as $secret) {
            $this->assertStringNotContainsString($secret, $error);
        }

        $dup = $this->draft($base, $c, ['commentary' => 'Same text again']);
        $this->fakeLinkedIn(['https://api.linkedin.com/rest/posts' => Http::response(['status' => 422, 'message' => 'Content is a duplicate of urn:li:share:7000000000000000009'], 422)]);
        $this->postJson($base.'/posts/'.$dup['id'].'/publish', ['confirm' => true])->assertOk()->assertJsonPath('data.status', 'failed')->assertJsonPath('data.error_code', 'LINKEDIN_DUPLICATE');
    }

    public function test_outdated_api_version_is_reported_to_the_administrator(): void
    {
        [$user, $business, $base] = $this->tenant();
        $post = $this->draft($base, $this->connection($user, $business));
        $this->fakeLinkedIn(['https://api.linkedin.com/rest/posts' => Http::response(['status' => 426, 'code' => 'NONEXISTENT_VERSION', 'message' => 'Requested version 20261101 is not active'], 426)]);
        $response = $this->postJson($base.'/posts/'.$post['id'].'/publish', ['confirm' => true])->assertOk()->assertJsonPath('data.status', 'failed')->assertJsonPath('data.error_code', 'LINKEDIN_VERSION');
        $this->assertStringContainsString('LINKEDIN_API_VERSION', $response->json('message'));
        $this->assertStringContainsString('Requested version 20261101 is not active', $response->json('message'));
    }

    public function test_revoked_access_blocks_publishing_until_reconnected_then_retry_publishes(): void
    {
        [$user, $business, $base] = $this->tenant();
        $c = $this->connection($user, $business);
        $post = $this->draft($base, $c);
        $this->fakeLinkedIn(['https://api.linkedin.com/rest/posts' => Http::response(['status' => 401, 'code' => 'REVOKED_ACCESS_TOKEN', 'message' => 'The token used in the request has been revoked by the user'], 401)]);
        $this->postJson($base.'/posts/'.$post['id'].'/publish', ['confirm' => true])->assertOk()->assertJsonPath('data.status', 'failed')->assertJsonPath('data.error_code', 'LINKEDIN_TOKEN_INVALID');
        $this->getJson($base)->assertJsonPath('data.connections.0.token_state', 'reconnect_required');

        // While the account needs reconnecting nothing is sent.
        $this->postJson($base.'/posts/'.$post['id'].'/retry')->assertStatus(422);
        $this->assertSame(1, $this->postsSent());

        // The person reconnects the same LinkedIn member; the same destination is used again.
        parse_str(parse_url($this->postJson($base.'/connect', ['client' => 'web'])->json('data.url'), PHP_URL_QUERY), $q);
        $this->fakeLinkedIn([
            'https://www.linkedin.com/oauth/v2/accessToken' => Http::response(['access_token' => 'fresh-linkedin-access', 'expires_in' => 5184000, 'scope' => 'openid,profile,w_member_social']),
            'https://api.linkedin.com/v2/userinfo' => Http::response(['sub' => 'abc123', 'name' => 'Asha Member']),
        ]);
        $this->get('/api/v1/linkedin/callback?state='.$q['state'].'&code=again')->assertRedirectContains('linkedin=connected');
        $this->assertSame('connected', $c->fresh()->status);
        $this->assertSame(1, LinkedInDestination::where('business_id', $business->id)->count());

        $this->postJson($base.'/posts/'.$post['id'].'/retry')->assertOk()->assertJsonPath('data.status', 'published');
        Http::assertSent(fn ($r) => $r->url() === 'https://api.linkedin.com/rest/posts' && $r->hasHeader('Authorization', 'Bearer fresh-linkedin-access'));
    }

    public function test_double_publish_and_a_running_copy_never_send_the_post_twice(): void
    {
        Queue::fake();
        [$user, $business, $base] = $this->tenant();
        $post = $this->draft($base, $this->connection($user, $business));
        $id = LinkedInPost::where('public_id', $post['id'])->value('id');
        $this->fakeLinkedIn();

        // A background run is already working on this post: the click queues it and sends nothing itself.
        $lock = Cache::lock(PublishLinkedInPost::lockKey($id), 60);
        $this->assertTrue($lock->get());
        $this->postJson($base.'/posts/'.$post['id'].'/publish', ['confirm' => true])->assertStatus(202)->assertJsonPath('data.status', 'queued');
        // A second click while it is queued is refused.
        $this->postJson($base.'/posts/'.$post['id'].'/publish', ['confirm' => true])->assertStatus(422)->assertJsonPath('error.fields.status.0', fn ($m) => str_contains($m, 'queued'));
        Http::assertNothingSent();
        Queue::assertPushedOn(PublishLinkedInPost::QUEUE, PublishLinkedInPost::class);
        // Without a running worker the dashboard says so after 5 minutes.
        $this->getJson($base)->assertJsonPath('data.queue.stuck', 0);
        $this->travel(6)->minutes();
        $this->getJson($base)->assertJsonPath('data.queue.stuck', 1);

        $lock->release();
        $this->runQueuedJob($id);
        $this->runQueuedJob($id); // a duplicate delivery of the job
        $this->assertSame('published', LinkedInPost::find($id)->status);
        $this->assertSame(1, $this->postsSent());
        $this->postJson($base.'/posts/'.$post['id'].'/publish', ['confirm' => true])->assertStatus(422);
        $this->assertSame(1, $this->postsSent());
    }

    public function test_company_page_publishing_uses_the_organization_and_needs_the_feature(): void
    {
        config(['linkedin.organization_enabled' => true]);
        [$user, $business, $base] = $this->tenant();
        $c = $this->connection($user, $business, ['scopes' => ['openid', 'profile', 'w_member_social', 'w_organization_social', 'r_organization_social', 'rw_organization_admin']]);
        $page = LinkedInDestination::create(['public_id' => (string) Str::ulid(), 'business_id' => $business->id, 'connection_id' => $c->id,
            'type' => 'organization', 'urn' => 'urn:li:organization:5515715', 'name' => 'Dhanode Test Page', 'role' => 'ADMINISTRATOR', 'is_active' => true]);
        $this->fakeLinkedIn();
        $post = $this->draft($base, $c, ['destination_id' => $page->public_id, 'commentary' => 'From our company page']);
        $this->postJson($base.'/posts/'.$post['id'].'/publish', ['confirm' => true])->assertOk()->assertJsonPath('data.status', 'published');
        Http::assertSent(fn ($r) => $r->url() === 'https://api.linkedin.com/rest/posts' && $r['author'] === 'urn:li:organization:5515715');

        // Without LinkedIn's company page approval switched on, nothing is sent for a page.
        $again = $this->draft($base, $c, ['destination_id' => $page->public_id, 'commentary' => 'Second page post']);
        config(['linkedin.organization_enabled' => false]);
        $this->postJson($base.'/posts/'.$again['id'].'/publish', ['confirm' => true])->assertStatus(422);
        $this->assertSame(1, $this->postsSent());
    }

    public function test_chosen_post_type_is_saved_checked_and_kept_when_a_file_is_replaced(): void
    {
        [$user, $business, $base] = $this->tenant();
        $c = $this->connection($user, $business);

        // A video post without its video is saved as a draft but cannot be published.
        $video = $this->draft($base, $c, ['post_type' => 'video']);
        $this->assertSame('video', $this->getJson($base.'/posts/'.$video['id'])->json('data.post_type'));
        $this->postJson($base.'/posts/'.$video['id'].'/publish', ['confirm' => true])->assertStatus(422)->assertJsonFragment(['A video post needs exactly one MP4 video.']);
        $this->postJson($base.'/posts', ['commentary' => 'x', 'post_type' => 'multi_image', 'destination_id' => $this->destination($c)->public_id])->assertCreated();

        // A photo post cannot become a video post while the photo is attached.
        $photo = $this->draft($base, $c, ['post_type' => 'image']);
        $media = $this->attach($base, $photo['id'], UploadedFile::fake()->image('one.png'))['media'];
        $this->putJson($base.'/posts/'.$photo['id'], ['commentary' => 'Still a photo', 'post_type' => 'video'])->assertStatus(422)->assertJsonPath('error.fields.post_type.0', fn ($m) => str_contains($m, 'Remove the attached files first'));
        // Removing the photo to replace it keeps the chosen type.
        $after = $this->deleteJson($base.'/posts/'.$photo['id'].'/media/'.$media[0]['id'])->assertOk()->json('data');
        $this->assertSame('image', $after['post_type']);
        $this->assertSame([], $after['media']);
        $this->attach($base, $photo['id'], UploadedFile::fake()->image('two.png'));

        // The mobile app calls several photos "image": the server stores it as a multi-image post.
        $this->attach($base, $photo['id'], UploadedFile::fake()->image('three.png'));
        $this->putJson($base.'/posts/'.$photo['id'], ['commentary' => 'Two photos', 'post_type' => 'image'])->assertOk()->assertJsonPath('data.post_type', 'multi_image');
        // A wrong file for the chosen type is refused before anything reaches LinkedIn.
        $doc = $this->draft($base, $c, ['post_type' => 'document']);
        $this->post($base.'/posts/'.$doc['id'].'/media', ['file' => UploadedFile::fake()->image('x.png')], ['Accept' => 'application/json'])->assertStatus(422);
        Http::assertNothingSent();
    }

    public function test_uploaded_photo_preview_is_served_only_to_its_business(): void
    {
        [$user, $business, $base] = $this->tenant();
        $post = $this->draft($base, $this->connection($user, $business), ['post_type' => 'image']);
        $media = $this->attach($base, $post['id'], UploadedFile::fake()->image('shop.png', 40, 30))['media'][0];
        $url = $base.'/posts/'.$post['id'].'/media/'.$media['id'].'/file';
        $file = $this->get($url, ['Accept' => 'application/json'])->assertOk();
        $this->assertSame('image/png', $file->headers->get('Content-Type'));
        $this->assertSame('nosniff', $file->headers->get('X-Content-Type-Options'));

        [, , $otherBase] = $this->tenant();
        $this->get($otherBase.'/posts/'.$post['id'].'/media/'.$media['id'].'/file', ['Accept' => 'application/json'])->assertNotFound();
        $this->assertContains($this->get($url, ['Accept' => 'application/json'])->status(), [403, 404]);
    }

    public function test_linkedin_jobs_use_their_own_queue_and_the_scheduler_runs_a_worker_for_it(): void
    {
        $this->assertSame('linkedin', (new PublishLinkedInPost(1))->queue);
        $this->assertSame('linkedin', (new \App\Jobs\SyncLinkedInAnalytics(1))->queue);
        $event = collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events())->first(fn ($e) => $e->description === 'work-linkedin-queue');
        $this->assertNotNull($event);
        $this->assertStringContainsString('queue:work', $event->command);
        $this->assertStringContainsString('--queue=linkedin', $event->command);
        $this->assertStringContainsString('--stop-when-empty-for=', $event->command);
        $this->assertSame('* * * * *', $event->expression);
    }
}
